/* سامانهٔ پیامک، متن پیامک‌ها، نمای کلی و گزارش */
import { useState, useEffect, useRef } from 'react';
import { useApp, Icon, PageHead, Card, Note, Field, Text, Toggle, Seg, Result, Empty, fa, ago, fullDate, store, cx } from './ui';

export const SUGGEST = {
	login_otp: 'کد ورود شما به {site_name}: {code}',
	register_otp: 'کد تأیید ثبت‌نام در {site_name}: {code}',
	reset_otp: 'کد بازیابی رمز عبور {site_name}: {code}',
	change_otp: 'کد تأیید تغییر شماره در {site_name}: {code}',
	welcome_register: '{first_name} عزیز، به {site_name} خوش آمدید.',
	welcome_login: 'ورود به حساب شما در {site_name} — ساعت {time}',
	admin_new_user: 'کاربر جدید در {site_name}: {phone}',
};
const bracket = ( s ) => String( s || '' ).replace( /\{/g, '[' ).replace( /\}/g, ']' );

/* ---------------- منطق آمادگی ---------------- */

export function logic( app ) {
	const { D, state, secrets, log, GW, EV } = app;
	const gwReady = ( id ) => {
		const g = GW[ id ];
		if ( ! g ) {
			return false;
		}
		const c = state.sms.gateways[ id ] || {};
		return g.fields.every( ( f ) => {
			if ( f.optional || f.type === 'checkbox' ) {
				return true;
			}
			if ( f.type === 'secret' ) {
				return !! c[ f.key ] || !! ( secrets[ id ] && secrets[ id ][ f.key ] );
			}
			return String( c[ f.key ] || '' ).trim() !== '';
		} );
	};
	const eventReady = ( id, ev ) => {
		const g = GW[ id ];
		if ( ! g ) {
			return false;
		}
		const c = state.sms.gateways[ id ] || {};
		const row = ( c.events || {} )[ ev ] || {};
		if ( g.mode === 'text' ) {
			return ( EV[ ev ].otp && !! c.otp_service ) || String( row.text || '' ).trim() !== '';
		}
		return String( row.pattern || '' ).trim() !== '';
	};
	const eventOn = ( ev ) => {
		const e = EV[ ev ];
		if ( e.otp ) {
			if ( ev === 'reset_otp' ) {
				return state.auth.login_method !== 'code';
			}
			if ( ev === 'change_otp' ) {
				return !! D.woo && !! state.auth.woo_phone_change;
			}
			return true;
		}
		return !! state.auth[ e.flag ];
	};
	const steps = () => {
		const gw = state.sms.gateway;
		const evs = D.events.filter( ( e ) => eventOn( e.id ) ).map( ( e ) => e.id );
		const missing = gw ? evs.filter( ( e ) => ! eventReady( gw, e ) ) : evs;
		const adminPhone = ! state.auth.admin_notify || String( state.auth.admin_phone || '' ).trim() !== '';
		return [
			{ label: 'انتخاب سامانهٔ پیامک', desc: gw ? 'سامانهٔ اصلی: ' + GW[ gw ].label : 'سامانه‌ای که حساب کاربری‌اش را دارید', done: !! gw, go: 'gateways' },
			{ label: 'اطلاعات اتصال', desc: gw && gwReady( gw ) ? 'کامل است' : 'نام کاربری، رمز یا کلید API پنل', done: !! gw && gwReady( gw ), go: 'gateways' },
			{ label: 'متن پیامک‌ها', desc: missing.length ? fa( missing.length ) + ' پیامک تنظیم نشده: ' + missing.map( ( e ) => EV[ e ].label ).join( '، ' ) : 'همهٔ پیامک‌های فعال آماده‌اند', done: !! gw && ! missing.length && adminPhone, go: 'messages' },
			{ label: 'جای فرم ورود', desc: D.loginPageUrl || state.auth.login_page ? 'صفحهٔ ورود تعیین شده' : 'یک برگه برای ورود انتخاب کنید یا فرم را در صفحه‌ای بگذارید', done: !! Number( state.auth.login_page ), go: 'display' },
			{ label: 'یک ارسال آزمایشی موفق', desc: 'مطمئن شوید پیامک واقعاً می‌رسد', done: log.some( ( r ) => r.ok ), go: 'messages' },
		];
	};
	const readiness = () => {
		const s = steps();
		return { done: s.filter( ( x ) => x.done ).length, total: s.length, critical: s.slice( 0, 3 ).every( ( x ) => x.done ) };
	};
	return { gwReady, eventReady, eventOn, steps, readiness };
}

/* ---------------- نمای کلی ---------------- */

function days( stats, n ) {
	const out = [];
	const d = new Date();
	for ( let i = n - 1; i >= 0; i-- ) {
		const x = new Date( d.getFullYear(), d.getMonth(), d.getDate() - i );
		const key = x.getFullYear() + '-' + String( x.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( x.getDate() ).padStart( 2, '0' );
		const row = stats[ key ] || [ 0, 0 ];
		out.push( { key, date: x, ok: row[ 0 ], fail: row[ 1 ] } );
	}
	return out;
}

function Chart( { stats } ) {
	const list = days( stats, 14 );
	const max = Math.max( 4, ...list.map( ( d ) => d.ok + d.fail ) );
	return (
		<div className="dvz-chart" role="img" aria-label="ارسال‌های ۱۴ روز اخیر">
			{ list.map( ( d, i ) => {
				const label = d.date.toLocaleDateString( 'fa-IR', { month: 'short', day: 'numeric' } );
				return (
					<div key={ d.key } className="dvz-bar" style={ { width: 100 / list.length + '%' } } title={ label + ' — ' + fa( d.ok ) + ' موفق، ' + fa( d.fail ) + ' ناموفق' }>
						<div className="dvz-bar-stack">
							{ d.ok + d.fail ? (
								<>
									<i className="is-fail" style={ { height: ( d.fail / max ) * 100 + '%' } }></i>
									<i className="is-ok" style={ { height: ( d.ok / max ) * 100 + '%' } }></i>
								</>
							) : (
								<i className="is-zero"></i>
							) }
						</div>
						<span>{ i % 2 === 1 ? '' : label }</span>
					</div>
				);
			} ) }
		</div>
	);
}

function Tile( { label, value, sub, icon, cls } ) {
	return (
		<div className={ cx( 'dvz-tile', cls ) }>
			<span className="dvz-tile-icon">
				<Icon name={ icon } />
			</span>
			<small>{ label }</small>
			<strong>{ value }</strong>
			<em>{ sub }</em>
		</div>
	);
}

function MiniLog( { r } ) {
	const { EV } = useApp();
	return (
		<li>
			<span className={ 'dvz-status-dot ' + ( r.ok ? 'is-ok' : 'is-bad' ) }></span>
			<div>
				<strong>{ EV[ r.e ] ? EV[ r.e ].label : r.e }</strong>
				<small dir="ltr">{ r.p }</small>
			</div>
			<time title={ fullDate( r.t ) }>{ ago( r.t ) }</time>
		</li>
	);
}

export function Overview() {
	const app = useApp();
	const { state, stats, log, GW, go, D } = app;
	const L = logic( app );
	const s = L.steps();
	const r = L.readiness();
	const list = days( stats, 30 );
	let sent = 0;
	let fail = 0;
	list.forEach( ( d ) => {
		sent += d.ok;
		fail += d.fail;
	} );
	const today = list[ list.length - 1 ];
	const rate = sent + fail ? Math.round( ( sent / ( sent + fail ) ) * 100 ) : null;
	const gw = state.sms.gateway ? GW[ state.sms.gateway ] : null;
	const backup = state.sms.backup ? GW[ state.sms.backup ] : null;
	const pct = Math.round( ( r.done / r.total ) * 100 );

	return (
		<>
			<PageHead title="نمای کلی" desc="وضعیت راه‌اندازی و ارسال پیامک‌ها" aside={ D.loginPageUrl && (
				<a className="dvz-btn is-ghost" href={ D.loginPageUrl } target="_blank" rel="noopener noreferrer">
					<Icon name="external" />
					دیدن صفحهٔ ورود
				</a>
			) } />
			{ D.problems && D.problems.length > 0 && D.problems.map( ( p, i ) => <Note key={ i } kind="warn" icon="alert">{ p }</Note> ) }
			<Card cls="is-setup">
				<div className="dvz-setup">
					<div className="dvz-ring" style={ { '--p': pct } }>
						<svg viewBox="0 0 36 36">
							<circle cx="18" cy="18" r="15.9" />
							<circle className="is-val" cx="18" cy="18" r="15.9" pathLength="100" />
						</svg>
						<b>
							{ fa( r.done ) }
							<small>از { fa( r.total ) }</small>
						</b>
					</div>
					<div className="dvz-setup-text">
						<h2>{ r.done === r.total ? 'همه‌چیز آماده است' : r.critical ? 'تقریباً تمام است' : 'راه‌اندازی دروازه' }</h2>
						<p>{ r.done === r.total ? 'کاربران با کد پیامکی وارد می‌شوند و ثبت‌نام می‌کنند. وضعیت ارسال‌ها را اینجا ببینید.' : 'چند قدم کوتاه تا اینکه کاربران با شمارهٔ موبایل وارد سایت شوند.' }</p>
					</div>
				</div>
				<ol className="dvz-steps">
					{ s.map( ( st, i ) => (
						<li key={ i } className={ st.done ? 'is-done' : '' }>
							<span className="dvz-step-mark">{ st.done ? <Icon name="check" /> : fa( i + 1 ) }</span>
							<div>
								<strong>{ st.label }</strong>
								<small>{ st.desc }</small>
							</div>
							{ ! st.done && (
								<button type="button" className="dvz-btn is-soft is-sm" onClick={ () => go( st.go ) }>
									انجام بده
								</button>
							) }
						</li>
					) ) }
				</ol>
			</Card>
			<div className="dvz-tiles">
				<Tile label="ارسال در ۳۰ روز" value={ fa( sent + fail ) } sub={ fail ? fa( fail ) + ' ناموفق' : 'بدون خطا' } icon="send" />
				<Tile label="نرخ موفقیت" value={ rate === null ? '—' : fa( rate ) + '٪' } sub={ rate === null ? 'هنوز ارسالی نبوده' : rate >= 95 ? 'عالی' : 'بررسی گزارش‌ها' } icon="pulse" cls={ rate !== null && rate < 95 ? 'is-warn' : '' } />
				<Tile label="امروز" value={ fa( today.ok + today.fail ) } sub={ fa( today.ok ) + ' موفق' } icon="bolt" />
				<Tile label="سامانهٔ فعال" value={ gw ? gw.label : '—' } sub={ backup ? 'پشتیبان: ' + backup.label : 'بدون پشتیبان' } icon="antenna" />
			</div>
			<div className="dvz-cols">
				<Card title="ارسال‌های ۱۴ روز اخیر" cls="is-chart">
					<Chart stats={ stats } />
					<div className="dvz-legend">
						<span>
							<i className="is-ok"></i>موفق
						</span>
						<span>
							<i className="is-fail"></i>ناموفق
						</span>
					</div>
				</Card>
				<Card title="آخرین ارسال‌ها" aside={ log.length > 0 && <button type="button" className="dvz-link" onClick={ () => go( 'logs' ) }>همه</button> }>
					{ log.length ? (
						<ul className="dvz-mini-log">
							{ log.slice( 0, 5 ).map( ( r, i ) => <MiniLog key={ i } r={ r } /> ) }
						</ul>
					) : (
						<div className="dvz-empty-sm">هنوز پیامکی فرستاده نشده است.</div>
					) }
				</Card>
			</div>
		</>
	);
}

/* ---------------- سامانه ---------------- */

function hue( id ) {
	let n = 0;
	for ( let i = 0; i < id.length; i++ ) {
		n = ( n * 31 + id.charCodeAt( i ) ) % 360;
	}
	return n;
}
export function Mono( { g, size } ) {
	const letter = g.label.replace( /[^؀-ۿa-zA-Z]/g, '' ).charAt( 0 ).toUpperCase();
	return (
		<span className={ cx( 'dvz-mono', size && 'is-' + size ) } style={ { '--h': hue( g.id ) } }>
			{ letter }
		</span>
	);
}

function Slot( { slot, title, desc, onPick } ) {
	const app = useApp();
	const id = app.state.sms[ slot ];
	const g = id ? app.GW[ id ] : null;
	const ready = g && logic( app ).gwReady( id );
	return (
		<div className={ cx( 'dvz-slot', ! g && 'is-empty' ) }>
			<div className="dvz-slot-head">
				<span>{ title }</span>
				<small>{ desc }</small>
			</div>
			{ g ? (
				<>
					<div className="dvz-slot-main">
						<Mono g={ g } size="lg" />
						<div>
							<strong>{ g.label }</strong>
							<span className={ 'dvz-chip ' + ( ready ? 'is-ok' : 'is-warn' ) }>{ ready ? 'اتصال کامل' : 'اطلاعات اتصال ناقص' }</span>
						</div>
					</div>
					<div className="dvz-slot-actions">
						<button type="button" className="dvz-btn is-soft is-sm" onClick={ () => onPick( slot ) }>
							<Icon name="swap" />
							تغییر
						</button>
						{ slot === 'backup' && (
							<button type="button" className="dvz-icon-btn" title="حذف پشتیبان" aria-label="حذف پشتیبان" onClick={ () => app.set( 'sms.backup', '' ) }>
								<Icon name="x" />
							</button>
						) }
					</div>
				</>
			) : (
				<button type="button" className="dvz-slot-empty" onClick={ () => onPick( slot ) }>
					<Icon name="plus" />
					<span>{ slot === 'gateway' ? 'انتخاب سامانهٔ اصلی' : 'افزودن سامانهٔ پشتیبان' }</span>
				</button>
			) }
		</div>
	);
}

function SecretField( { id, f } ) {
	const { state, secrets, set } = useApp();
	const path = 'sms.gateways.' + id + '.' + f.key;
	const has = secrets[ id ] && secrets[ id ][ f.key ];
	const [ edit, setEdit ] = useState( false );
	const value = state.sms.gateways[ id ][ f.key ] || '';
	const ref = useRef();
	useEffect( () => {
		if ( edit && ref.current ) {
			ref.current.focus();
		}
	}, [ edit ] );
	const editing = edit || ! has || value;
	return (
		<Field label={ f.label } help={ has === 'managed' ? 'از wp-config.php خوانده می‌شود.' : f.desc } as="div">
			{ has === 'managed' ? (
				<div className="dvz-secret">
					<Icon name="lock" />
					<span>در wp-config تعریف شده</span>
				</div>
			) : editing ? (
				<div className="dvz-input-wrap">
					<Icon name="key" />
					<input ref={ ref } className="dvz-input" type="password" dir="ltr" autoComplete="new-password" value={ value } placeholder={ has ? 'مقدار تازه را وارد کنید' : '' } onChange={ ( e ) => set( path, e.target.value ) } />
				</div>
			) : (
				<div className="dvz-secret">
					<Icon name="lock" />
					<span>ذخیره شده</span>
					<button type="button" className="dvz-link" onClick={ () => setEdit( true ) }>
						تغییر
					</button>
				</div>
			) }
		</Field>
	);
}

function Connection( { id, role } ) {
	const { GW, state, api } = useApp();
	const g = GW[ id ];
	const base = 'sms.gateways.' + id + '.';
	const [ res, setRes ] = useState( null );
	const check = () => {
		setRes( { ok: null, msg: 'در حال بررسی…' } );
		api( 'check', { sms: state.sms, gateway: id } )
			.then( ( r ) => setRes( { ok: r.ok, msg: r.message, raw: r.ok ? '' : r.raw } ) )
			.catch( ( e ) => setRes( { ok: false, msg: e.message } ) );
	};
	return (
		<Card
			cls="is-conn"
			title={
				<>
					<Mono g={ g } />
					{ g.label }
					<span className="dvz-role">{ role }</span>
				</>
			}
			desc={ g.mode === 'text' ? 'پیامک متنی — متن هر پیامک را در «متن پیامک‌ها» می‌نویسید.' : 'ارسال با الگو (پترن) از خط خدماتی — مناسب کد تأیید و بدون مشکل لیست سیاه.' }
		>
			<div className="dvz-grid">
				{ g.fields.map( ( f ) => {
					if ( f.type === 'checkbox' ) {
						return (
							<div key={ f.key } className="dvz-span">
								<Toggle path={ base + f.key } label={ f.label } desc={ f.desc } />
							</div>
						);
					}
					if ( f.type === 'secret' ) {
						return <SecretField key={ f.key } id={ id } f={ f } />;
					}
					return (
						<Field key={ f.key } label={ f.label } help={ f.desc }>
							<Text path={ base + f.key } ltr type={ f.type === 'number' ? 'number' : 'text' } />
						</Field>
					);
				} ) }
			</div>
			<div className="dvz-conn-actions">
				{ g.check ? (
					<button type="button" className="dvz-btn is-soft" onClick={ check } disabled={ res && res.ok === null }>
						<Icon name="bolt" />
						بررسی اتصال و اعتبار
					</button>
				) : (
					<span className="dvz-muted">
						<Icon name="info" />
						این سامانه بررسی اعتبار ندارد؛ از ارسال آزمایشی در «متن پیامک‌ها» استفاده کنید.
					</span>
				) }
				{ g.site && (
					<a className="dvz-link" href={ g.site } target="_blank" rel="noopener noreferrer">
						ورود به پنل { g.label }
						<Icon name="external" />
					</a>
				) }
			</div>
			<Result r={ res } />
		</Card>
	);
}

function Picker( { slot, onClose } ) {
	const { D, state, set } = useApp();
	const [ q, setQ ] = useState( '' );
	const other = slot === 'gateway' ? state.sms.backup : state.sms.gateway;
	const list = D.gateways.filter( ( g ) => ! q.trim() || ( g.label + ' ' + g.id + ' ' + g.family ).toLowerCase().includes( q.trim().toLowerCase() ) );
	useEffect( () => {
		document.body.classList.add( 'dvz-lock' );
		const esc = ( e ) => e.key === 'Escape' && onClose();
		document.addEventListener( 'keydown', esc );
		return () => {
			document.body.classList.remove( 'dvz-lock' );
			document.removeEventListener( 'keydown', esc );
		};
	}, [] );
	const choose = ( id ) => {
		set( 'sms.' + slot, id );
		if ( slot === 'gateway' && state.sms.backup === id ) {
			set( 'sms.backup', '' );
		}
		onClose();
	};
	return (
		<div className="dvz-modal" onClick={ ( e ) => e.target === e.currentTarget && onClose() }>
			<div className="dvz-modal-box" role="dialog" aria-modal="true" aria-label="انتخاب سامانه">
				<header>
					<h2>{ slot === 'gateway' ? 'انتخاب سامانهٔ اصلی' : 'انتخاب سامانهٔ پشتیبان' }</h2>
					<button type="button" className="dvz-icon-btn" onClick={ onClose } aria-label="بستن">
						<Icon name="x" />
					</button>
				</header>
				<div className="dvz-search">
					<Icon name="search" />
					<input type="search" placeholder="جستجوی سامانه…" value={ q } onChange={ ( e ) => setQ( e.target.value ) } autoFocus />
				</div>
				<div className="dvz-gw-grid">
					{ list.length ? (
						list.map( ( g ) => {
							const current = state.sms[ slot ] === g.id;
							const taken = other === g.id;
							const meta = [ g.mode === 'text' ? 'پیامک متنی' : 'ارسال با الگو' ];
							if ( g.family ) {
								meta.push( 'بر پایهٔ ' + g.family );
							}
							if ( g.check ) {
								meta.push( 'نمایش اعتبار' );
							}
							return (
								<button key={ g.id } type="button" className={ cx( 'dvz-gw-tile', current && 'is-current' ) } disabled={ taken } onClick={ () => choose( g.id ) }>
									<Mono g={ g } />
									<span>
										<strong>{ g.label }</strong>
										<small>{ meta.join( ' · ' ) }</small>
									</span>
									{ current && <Icon name="check" className="dvz-tile-check" /> }
									{ taken && <em>{ slot === 'gateway' ? 'پشتیبان' : 'اصلی' }</em> }
								</button>
							);
						} )
					) : (
						<div className="dvz-empty-sm">سامانه‌ای پیدا نشد.</div>
					) }
				</div>
				<footer>سامانهٔ شما در فهرست نیست؟ اگر پنلتان بر پایهٔ IPPanel است، «IPPanel» را انتخاب کنید.</footer>
			</div>
		</div>
	);
}

export function Gateways() {
	const { state, D } = useApp();
	const [ picker, setPicker ] = useState( null );
	return (
		<>
			<PageHead title="سامانهٔ پیامک" desc="پنل پیامکی که با آن کد تأیید و پیامک‌ها فرستاده می‌شود." />
			<div className="dvz-slots">
				<Slot slot="gateway" title="سامانهٔ اصلی" desc="همهٔ پیامک‌ها از این سامانه می‌رود" onPick={ setPicker } />
				<Slot slot="backup" title="سامانهٔ پشتیبان" desc="اختیاری — برای وقتی که اصلی کار نکند" onPick={ setPicker } />
			</div>
			{ state.sms.backup && (
				<Card cls="is-flat">
					<Toggle path="sms.failover" label="جایگزینی خودکار" desc="اگر سامانهٔ اصلی خطا داد، همان لحظه با پشتیبان فرستاده شود. دکمهٔ «ارسال دوباره» در هر حال از پشتیبان می‌فرستد." />
				</Card>
			) }
			{ state.sms.gateway && <Connection key={ state.sms.gateway } id={ state.sms.gateway } role="اصلی" /> }
			{ state.sms.backup && <Connection key={ state.sms.backup } id={ state.sms.backup } role="پشتیبان" /> }
			{ ! state.sms.gateway && (
				<Empty icon="antenna" title="هنوز سامانه‌ای انتخاب نشده" desc={ fa( D.gateways.length ) + ' سامانهٔ ایرانی پشتیبانی می‌شود.' }>
					<button type="button" className="dvz-btn is-primary" onClick={ () => setPicker( 'gateway' ) }>
						انتخاب سامانه
					</button>
				</Empty>
			) }
			{ picker && <Picker slot={ picker } onClose={ () => setPicker( null ) } /> }
		</>
	);
}

/* ---------------- متن پیامک‌ها ---------------- */

export function parseParams( str ) {
	return String( str || '' )
		.split( /\r\n|\r|\n|,/ )
		.map( ( l ) => l.trim() )
		.filter( Boolean )
		.map( ( l ) => {
			const i = l.indexOf( '=' );
			return i === -1 ? { remote: l, local: l } : { remote: l.slice( 0, i ).trim(), local: l.slice( i + 1 ).trim().replace( /^[\[{%]+|[\]}%]+$/g, '' ) };
		} );
}
export function serializeParams( rows, style ) {
	return rows
		.filter( ( r ) => r.local )
		.map( ( r ) => {
			if ( style === 'ordered' ) {
				return r.local;
			}
			const remote = ( r.remote || '' ).trim() || r.local;
			return remote === r.local ? r.local : remote + '=' + r.local;
		} )
		.join( '\n' );
}

/** متن پیشنهادی رویداد به نحو الگوی سامانه + ردیف‌های متغیر */
export function suggestion( g, ev ) {
	const text = SUGGEST[ ev ] || '';
	const vars = [];
	text.replace( /\{([a-z_]+)\}/g, ( m, k ) => {
		if ( ! vars.includes( k ) ) {
			vars.push( k );
		}
	} );
	// کد همیشه متغیر اول (توکن اصلی در سامانه‌های جایگاهی)
	vars.sort( ( a, b ) => ( b === 'code' ) - ( a === 'code' ) );
	const rows = vars.map( ( k, i ) => {
		let remote = k;
		if ( g.style === 'slots' ) {
			remote = g.slots[ i ] || k;
		} else if ( g.id === 'sms_ir' ) {
			remote = k.toUpperCase();
		}
		return { remote, local: k };
	} );
	let pattern = '';
	if ( g.syntax[ 0 ] ) {
		pattern = text.replace( /\{([a-z_]+)\}/g, ( m, k ) => {
			const i = vars.indexOf( k );
			return g.style === 'ordered' ? '{' + i + '}' : g.syntax[ 0 ].replace( 'NAME', rows[ i ].remote );
		} );
	}
	return { text, rows, pattern };
}

export function smsParts( text ) {
	const len = Array.from( text ).length;
	const unicode = /[^\x00-\x7F]/.test( text );
	const single = unicode ? 70 : 160;
	const multi = unicode ? 67 : 153;
	return { len, parts: len <= single ? ( len ? 1 : 0 ) : Math.ceil( len / multi ) };
}

function useSample() {
	const { SAMPLE } = useApp();
	return ( text ) => String( text || '' ).replace( /\[([a-z_]+)\]|\{([a-z_]+)\}/g, ( m, a, b ) => ( Object.prototype.hasOwnProperty.call( SAMPLE, a || b ) ? SAMPLE[ a || b ] : m ) );
}

function Mapper( { g, ev } ) {
	const { D, state, set, EV } = useApp();
	const path = 'sms.gateways.' + g.id + '.events.' + ev + '.params';
	const stored = parseParams( state.sms.gateways[ g.id ].events[ ev ].params );
	// ردیف‌های خالی فقط در نمایش‌اند؛ ذخیره نمی‌شوند
	const [ extra, setExtra ] = useState( 0 );
	let rows = stored.length ? stored : parseParams( EV[ ev ].otp ? g.hint : '' );
	rows = rows.concat( Array.from( { length: extra }, () => ( { remote: '', local: '' } ) ) );
	if ( ! rows.length ) {
		rows = [ { remote: '', local: '' } ];
	}
	const commit = ( next ) => {
		const filled = next.filter( ( r ) => r.local ).length;
		setExtra( Math.max( 0, next.length - filled - ( stored.length || filled ? 0 : 1 ) ) );
		set( path, serializeParams( next, g.style ) );
	};
	const update = ( i, key, value ) => {
		const next = rows.map( ( r ) => ( { ...r } ) );
		next[ i ][ key ] = value;
		// انتخاب «مقدار» برای ردیف نام‌دارِ خالی: نام را هم همان بگذار
		if ( key === 'local' && g.style === 'named' && ! next[ i ].remote.trim() ) {
			next[ i ].remote = value;
		}
		commit( next );
	};
	const opts = (
		<>
			<option value="">— متغیر —</option>
			{ D.variables.map( ( v ) => (
				<option key={ v.key } value={ v.key }>
					{ v.label.replace( / \(.+\)$/, '' ) }
				</option>
			) ) }
		</>
	);
	return (
		<div className="dvz-map">
			<div className="dvz-map-head">
				<span>{ g.style === 'ordered' ? 'جایگاه' : 'نام در الگوی پنل' }</span>
				<span>مقدار</span>
			</div>
			{ rows.map( ( r, i ) => {
				const known = ! r.local || D.variables.some( ( v ) => v.key === r.local );
				return (
					<div className="dvz-map-row" key={ i }>
						{ g.style === 'ordered' ? (
							<span className="dvz-map-index" dir="ltr">
								{ '{' + i + '}' }
							</span>
						) : g.style === 'slots' ? (
							<div className="dvz-select">
								<select dir="ltr" value={ r.remote } onChange={ ( e ) => update( i, 'remote', e.target.value ) }>
									{ g.slots.map( ( s ) => (
										<option key={ s }>{ s }</option>
									) ) }
								</select>
							</div>
						) : (
							<input className="dvz-input" dir="ltr" value={ r.remote } placeholder="نام متغیر" onChange={ ( e ) => update( i, 'remote', e.target.value ) } />
						) }
						<span className="dvz-map-arrow">←</span>
						{ known ? (
							<div className="dvz-select">
								<select value={ r.local } onChange={ ( e ) => update( i, 'local', e.target.value ) }>
									{ opts }
								</select>
							</div>
						) : (
							<input className="dvz-input" value={ r.local } title="مقدار ثابت" onChange={ ( e ) => update( i, 'local', e.target.value ) } />
						) }
						<button type="button" className="dvz-icon-btn" aria-label="حذف" onClick={ () => commit( rows.filter( ( x, j ) => j !== i ) ) }>
							<Icon name="trash" />
						</button>
					</div>
				);
			} ) }
			<button
				type="button"
				className="dvz-link"
				onClick={ () => {
					if ( g.style === 'slots' ) {
						const free = g.slots.find( ( s ) => ! rows.some( ( r ) => r.remote === s ) );
						setExtra( extra + ( free ? 1 : 0 ) );
					} else {
						setExtra( extra + 1 );
					}
				} }
			>
				<Icon name="plus" />
				افزودن متغیر
			</button>
		</div>
	);
}

function TestSend( { g, ev } ) {
	const { state, api, D, setLog, EV } = useApp();
	const [ phone, setPhone ] = useState( store( 'testPhone' ) || D.me.phone || '' );
	const [ res, setRes ] = useState( null );
	const send = () => {
		if ( ! phone.trim() ) {
			setRes( { ok: false, msg: 'شمارهٔ موبایل گیرنده را وارد کنید.' } );
			return;
		}
		setRes( { ok: null, msg: 'در حال ارسال…' } );
		api( 'test', { sms: state.sms, auth: state.auth, gateway: g.id, event: ev, phone: phone.trim() } )
			.then( ( r ) => {
				setLog( r.log, r.stats );
				setRes( r.ok ? { ok: true, msg: 'ارسال شد' + ( r.sample_code && EV[ ev ].otp ? ' — کد آزمایشی: ' + r.sample_code : '' ) + '. اگر پیامک نرسید، شماره در لیست سیاه نباشد.' } : { ok: false, msg: r.message, raw: r.raw } );
			} )
			.catch( ( e ) => setRes( { ok: false, msg: e.message } ) );
	};
	return (
		<>
			<div className="dvz-test">
				<div className="dvz-input-wrap">
					<Icon name="phone" />
					<input
						className="dvz-input"
						type="tel"
						dir="ltr"
						placeholder="09xxxxxxxxx"
						value={ phone }
						onChange={ ( e ) => {
							setPhone( e.target.value );
							store( 'testPhone', e.target.value );
						} }
						onKeyDown={ ( e ) => e.key === 'Enter' && send() }
					/>
				</div>
				<button type="button" className="dvz-btn is-primary" onClick={ send } disabled={ res && res.ok === null }>
					<Icon name="send" />
					ارسال آزمایشی
				</button>
			</div>
			<Result r={ res } />
		</>
	);
}

function TextEditor( { g, ev } ) {
	const { state, set, D, EV } = useApp();
	const sample = useSample();
	const path = 'sms.gateways.' + g.id + '.events.' + ev + '.text';
	const value = state.sms.gateways[ g.id ].events[ ev ].text || '';
	const ref = useRef();
	const p = smsParts( sample( value ) );
	const insert = ( key ) => {
		const ta = ref.current;
		const token = '[' + key + ']';
		const s = ta.selectionStart ?? value.length;
		const en = ta.selectionEnd ?? s;
		set( path, value.slice( 0, s ) + token + value.slice( en ) );
		requestAnimationFrame( () => {
			ta.focus();
			ta.setSelectionRange( s + token.length, s + token.length );
		} );
	};
	return (
		<>
			<div className="dvz-field">
				<span className="dvz-label">متن پیامک</span>
				<textarea ref={ ref } className="dvz-input dvz-textarea" rows={ 4 } value={ value } placeholder={ bracket( SUGGEST[ ev ] ) } onChange={ ( e ) => set( path, e.target.value ) } />
				<div className="dvz-text-foot">
					<div className="dvz-var-chips">
						{ D.variables
							.filter( ( v ) => v.key !== 'code' || EV[ ev ].otp )
							.map( ( v ) => (
								<button key={ v.key } type="button" className="dvz-var" title={ v.label } onClick={ () => insert( v.key ) }>
									{ v.label.replace( / \(.+\)$/, '' ) }
								</button>
							) ) }
					</div>
					<span className={ cx( 'dvz-counter', p.parts > 1 && 'is-warn' ) }>
						{ fa( p.len ) } نویسه · { fa( p.parts ) } پیامک
					</span>
				</div>
			</div>
			{ ! value.trim() && (
				<button type="button" className="dvz-btn is-soft is-sm" onClick={ () => set( path, bracket( SUGGEST[ ev ] ) ) }>
					<Icon name="wand" />
					استفاده از متن پیشنهادی
				</button>
			) }
		</>
	);
}

/** نحو متغیر کد در الگوی همین سامانه (برای خط Web OTP) */
function codeToken( g, rows ) {
	const i = rows.findIndex( ( r ) => r.local === 'code' );
	if ( g.style === 'ordered' ) {
		return '{' + Math.max( 0, i ) + '}';
	}
	return g.syntax[ 0 ].replace( 'NAME', i === -1 ? 'code' : rows[ i ].remote );
}

function PatternEditor( { g, ev } ) {
	const { state, set, toast, EV } = useApp();
	const sug = suggestion( g, ev );
	const base = 'sms.gateways.' + g.id + '.events.' + ev + '.';
	const rows = parseParams( state.sms.gateways[ g.id ].events[ ev ].params );
	const copy = () => navigator.clipboard && navigator.clipboard.writeText( sug.pattern ).then( () => toast( 'کپی شد؛ در پنل سامانه الگوی تازه بسازید.' ), () => {} );
	return (
		<>
			<Field label="کد الگو (پترن)" help="شناسه‌ای که پنل پس از تأیید الگو به شما می‌دهد." cls="is-narrow">
				<Text path={ base + 'pattern' } ltr placeholder={ g.id === 'sms_ir' || g.style === 'ordered' ? 'مثلاً 123456' : 'مثلاً abc123xyz' } />
			</Field>
			<div className="dvz-field">
				<span className="dvz-label">متغیرهای الگو</span>
				<small className="dvz-help">{ g.help }</small>
				<Mapper key={ g.id + ev } g={ g } ev={ ev } />
			</div>
			{ sug.pattern && (
				<div className="dvz-suggest">
					<div className="dvz-suggest-head">
						<span>
							<Icon name="wand" />
							متن پیشنهادی برای ساخت الگو در پنل { g.label }
						</span>
						<div>
							<button type="button" className="dvz-btn is-ghost is-sm" onClick={ copy }>
								<Icon name="copy" />
								کپی
							</button>
							{ JSON.stringify( rows ) !== JSON.stringify( sug.rows ) && (
								<button
									type="button"
									className="dvz-btn is-soft is-sm"
									onClick={ () => {
										set( base + 'params', serializeParams( sug.rows, g.style ) );
										toast( 'متغیرها مطابق متن پیشنهادی تنظیم شد.' );
									} }
								>
									متغیرها را مطابق همین پر کن
								</button>
							) }
						</div>
					</div>
					<pre dir="rtl">{ sug.pattern }</pre>
				</div>
			) }
			{ EV[ ev ].otp && g.syntax[ 0 ] && (
				<Note kind="soft">
					برای پر شدن خودکار کد در مرورگر گوشی (Web OTP)، خط آخر الگو را این بگذارید: <code dir="ltr">{ '@' + window.location.hostname + ' #' + codeToken( g, rows.length ? rows : sug.rows ) }</code>
				</Note>
			) }
		</>
	);
}

function Editor( { g, ev } ) {
	const app = useApp();
	const { EV, state, SAMPLE } = app;
	const L = logic( app );
	const sample = useSample();
	const e = EV[ ev ];
	const c = state.sms.gateways[ g.id ];
	const on = L.eventOn( ev );
	const otpService = g.mode === 'text' && e.otp && c.otp_service;

	let preview;
	if ( g.mode === 'text' ) {
		preview = otpService ? { text: 'کد تأیید: ' + SAMPLE.code + '\n' + ( SAMPLE.site_name || '' ), approx: true } : { text: sample( c.events[ ev ].text ), approx: false };
	} else {
		const used = {};
		parseParams( c.events[ ev ].params || ( e.otp ? g.hint : '' ) ).forEach( ( r ) => ( used[ r.local ] = true ) );
		preview = { text: ( SUGGEST[ ev ] || '' ).replace( /\{([a-z_]+)\}/g, ( m, k ) => ( used[ k ] ? SAMPLE[ k ] : '…' ) ), approx: true };
	}

	const recipient = e.otp ? 'گیرنده: کاربری که کد خواسته است' : ev === 'admin_new_user' ? 'گیرنده: مدیر سایت' : 'گیرنده: کاربر';
	return (
		<>
			<div className="dvz-editor-head">
				<div>
					<h2>{ e.label }</h2>
					<p>{ recipient }</p>
				</div>
				{ ! e.otp && <Toggle path={ 'auth.' + e.flag } label="فعال" /> }
				{ e.otp && ! on && <span className="dvz-chip">{ ev === 'reset_otp' ? 'فقط وقتی ورود با رمز فعال است' : 'تغییر شماره در ووکامرس خاموش است' }</span> }
			</div>
			{ ! on && ! e.otp ? (
				<div className="dvz-empty-sm">این پیامک خاموش است. با روشن کردن آن، { ev === 'admin_new_user' ? 'هر ثبت‌نام تازه به مدیر خبر داده می‌شود.' : 'پیامک برای کاربر فرستاده می‌شود.' }</div>
			) : (
				<div className="dvz-editor-body">
					<div className="dvz-editor-main">
						{ ev === 'admin_new_user' && (
							<Field label="شمارهٔ موبایل مدیر">
								<Text path="auth.admin_phone" ltr type="tel" placeholder="09xxxxxxxxx" />
							</Field>
						) }
						{ otpService ? <Note>کدهای تأیید با سرویس OTP همین سامانه و قالب آمادهٔ خودش فرستاده می‌شوند؛ متن لازم نیست.</Note> : g.mode === 'text' ? <TextEditor g={ g } ev={ ev } /> : <PatternEditor g={ g } ev={ ev } /> }
						<div className="dvz-sep"></div>
						<span className="dvz-label">ارسال آزمایشی</span>
						<small className="dvz-help">با تنظیمات همین صفحه، حتی پیش از ذخیره.</small>
						<TestSend g={ g } ev={ ev } />
					</div>
					<div className="dvz-phone">
						<div className="dvz-phone-top">
							<span>{ g.label }</span>
						</div>
						<div className="dvz-bubble">{ preview.text || '…' }</div>
						<div className="dvz-phone-note">{ preview.approx ? 'پیش‌نمایش تقریبی؛ متن نهایی همان الگوی پنل است' : 'پیش‌نمایش با دادهٔ نمونه' }</div>
					</div>
				</div>
			) }
		</>
	);
}

export function Messages() {
	const app = useApp();
	const { state, GW, D, go, ui, setUi } = app;
	const L = logic( app );
	const ids = [ state.sms.gateway, state.sms.backup ].filter( Boolean );
	if ( ! ids.length ) {
		return (
			<>
				<PageHead title="متن پیامک‌ها" />
				<Empty icon="message" title="اول سامانهٔ پیامک را انتخاب کنید" desc="الگو و متن هر پیامک به سامانه بستگی دارد.">
					<button type="button" className="dvz-btn is-primary" onClick={ () => go( 'gateways' ) }>
						انتخاب سامانه
					</button>
				</Empty>
			</>
		);
	}
	const gid = ids.includes( ui.msgGateway ) ? ui.msgGateway : ids[ 0 ];
	const g = GW[ gid ];
	const ev = D.events.some( ( e ) => e.id === ui.msgEvent ) ? ui.msgEvent : 'login_otp';
	const groups = [
		[ 'کدهای تأیید', D.events.filter( ( e ) => e.otp ) ],
		[ 'اطلاع‌رسانی', D.events.filter( ( e ) => ! e.otp ) ],
	];
	return (
		<>
			<PageHead
				title="متن پیامک‌ها"
				desc={ g.mode === 'text' ? 'متن هر پیامک را بنویسید؛ متغیرها خودکار جایگزین می‌شوند.' : 'برای هر پیامک یک الگو در پنل ' + g.label + ' بسازید و پس از تأیید، کد الگو و متغیرهایش را اینجا وارد کنید.' }
				aside={ ids.length > 1 && <Seg tabs value={ gid } onChange={ ( v ) => setUi( { msgGateway: v } ) } options={ ids.map( ( id, i ) => [ id, GW[ id ].label + ( i ? ' (پشتیبان)' : ' (اصلی)' ) ] ) } /> }
			/>
			<div className="dvz-msg">
				<aside className="dvz-ev-list">
					{ groups.map( ( [ label, list ] ) => (
						<div key={ label } style={ { display: 'contents' } }>
							<div className="dvz-ev-group">{ label }</div>
							{ list.map( ( e ) => {
								const on = L.eventOn( e.id );
								const st = ! on ? 'is-off' : L.eventReady( g.id, e.id ) ? 'is-ok' : 'is-warn';
								return (
									<button key={ e.id } type="button" className={ cx( 'dvz-ev', ev === e.id && 'is-active' ) } onClick={ () => setUi( { msgEvent: e.id } ) }>
										<span className={ 'dvz-status-dot ' + st }></span>
										<span>{ e.label }</span>
										<em className={ st }>{ ! on ? 'غیرفعال' : st === 'is-ok' ? 'آماده' : 'تنظیم نشده' }</em>
									</button>
								);
							} ) }
						</div>
					) ) }
				</aside>
				<div className="dvz-msg-editor">
					<Editor key={ g.id + ev } g={ g } ev={ ev } />
				</div>
			</div>
		</>
	);
}

/* ---------------- گزارش ---------------- */

export function Logs() {
	const { log, D, EV, GW, api, setLog, toast } = useApp();
	const [ f, setF ] = useState( 'all' );
	const rows = log.filter( ( r ) => f === 'all' || ( f === 'ok' ? r.ok : ! r.ok ) );
	const ok = log.filter( ( r ) => r.ok ).length;
	const counts = { all: log.length, ok, bad: log.length - ok };
	const clear = () => {
		if ( ! window.confirm( 'همهٔ گزارش‌ها و آمار ارسال پاک شود؟' ) ) {
			return;
		}
		api( 'log/clear' )
			.then( ( r ) => {
				setLog( r.log, r.stats );
				toast( 'گزارش پاک شد.' );
			} )
			.catch( ( e ) => toast( e.message, 'bad' ) );
	};
	return (
		<>
			<PageHead
				title="گزارش ارسال"
				desc={ 'ارسال‌های ' + fa( D.logDays ) + ' روز اخیر. کد تأیید و کلید پنل هرگز ذخیره نمی‌شود و شماره‌ها نیمه‌پنهان‌اند.' }
				aside={ log.length > 0 && (
					<button type="button" className="dvz-btn is-ghost is-danger" onClick={ clear }>
						<Icon name="trash" />
						پاک کردن
					</button>
				) }
			/>
			<Card cls="is-flush">
				<div className="dvz-log-tools">
					<Seg small value={ f } onChange={ setF } options={ [ [ 'all', 'همه ' + fa( counts.all ) ], [ 'ok', 'موفق ' + fa( counts.ok ) ], [ 'bad', 'ناموفق ' + fa( counts.bad ) ] ] } />
				</div>
				{ rows.length ? (
					<div className="dvz-table">
						{ rows.map( ( r, i ) => {
							const g = GW[ r.g ];
							return (
								<details key={ i } className={ cx( 'dvz-log-row', ! r.ok && 'is-bad' ) } data-plain={ r.ok ? '' : undefined }>
									<summary>
										<span className={ 'dvz-status-dot ' + ( r.ok ? 'is-ok' : 'is-bad' ) }></span>
										<span className="dvz-log-ev">{ EV[ r.e ] ? EV[ r.e ].label : r.e }</span>
										<span className="dvz-log-phone" dir="ltr">
											{ r.p }
										</span>
										<span className="dvz-log-gw">
											{ g ? g.label : r.g || '—' }
											{ r.b ? <em className="dvz-chip">پشتیبان</em> : null }
										</span>
										<time title={ fullDate( r.t ) }>{ ago( r.t ) }</time>
									</summary>
									{ ! r.ok && (
										<div className="dvz-log-detail">
											<strong>{ r.m }</strong>
											{ r.r && <code dir="ltr">{ r.r }</code> }
										</div>
									) }
								</details>
							);
						} ) }
					</div>
				) : (
					<div className="dvz-empty-sm">{ log.length ? 'موردی با این فیلتر نیست.' : 'هنوز پیامکی فرستاده نشده است.' }</div>
				) }
			</Card>
		</>
	);
}
