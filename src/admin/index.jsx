/* دربان — اپ تنظیمات پیشخوان (React از خود وردپرس) */
import { useState, useEffect, useRef, useCallback, useMemo } from 'react';
import { createRoot, render as legacyRender } from 'react-dom';
import { Ctx, Icon, clone, getPath, setPath, fa, faText, cx } from './ui';
import { Overview, Gateways, Messages, Logs, logic } from './sms';
import { Login, Display, Appearance, Security, Woo, Advanced } from './views';

const D = window.DBN;

const SECTIONS = [
	{ id: 'overview', label: 'نمای کلی', icon: 'grid', view: Overview },
	{ id: 'gateways', label: 'سامانهٔ پیامک', icon: 'antenna', view: Gateways },
	{ id: 'messages', label: 'متن پیامک‌ها', icon: 'message', view: Messages },
	{ id: 'login', label: 'ورود و ثبت‌نام', icon: 'user', view: Login },
	{ id: 'display', label: 'جای فرم ورود', icon: 'layout', view: Display },
	{ id: 'appearance', label: 'ظاهر فرم', icon: 'brush', view: Appearance },
	{ id: 'security', label: 'امنیت و محدودیت', icon: 'shield', view: Security },
	{ id: 'woo', label: 'ووکامرس', icon: 'cart', view: Woo, when: () => D.woo },
	{ id: 'logs', label: 'گزارش ارسال', icon: 'pulse', view: Logs },
	{ id: 'advanced', label: 'پیشرفته', icon: 'sliders', view: Advanced },
].filter( ( s ) => ! s.when || s.when() );

const index = ( list, key ) => Object.fromEntries( list.map( ( x ) => [ x[ key ], x ] ) );
const GW = index( D.gateways, 'id' );
const EV = index( D.events, 'id' );
const SAMPLE = Object.fromEntries( D.variables.map( ( v ) => [ v.key, v.sample ] ) );

function api( route, body ) {
	return window
		.fetch( D.rest + route, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': D.nonce },
			body: JSON.stringify( body || {} ),
		} )
		.then( ( r ) =>
			r.json().then( ( data ) => {
				if ( ! r.ok ) {
					throw new Error( ( data && data.message ) || 'درخواست انجام نشد.' );
				}
				return data;
			} )
		);
}

const sectionFromHash = () => {
	const s = window.location.hash.slice( 1 );
	return SECTIONS.some( ( x ) => x.id === s ) ? s : 'overview';
};

function App() {
	const [ saved, setSaved ] = useState( () => clone( D.state ) );
	const [ state, setState ] = useState( () => clone( D.state ) );
	const [ secrets, setSecrets ] = useState( D.secrets || {} );
	const [ log, setLogRows ] = useState( D.log || [] );
	const [ stats, setStats ] = useState( D.stats || {} );
	const [ media, setMediaMap ] = useState( D.media || {} );
	const [ section, setSection ] = useState( sectionFromHash );
	const [ ui, setUiState ] = useState( { msgGateway: '', msgEvent: 'login_otp' } );
	const [ toasts, setToasts ] = useState( [] );
	const [ saving, setSaving ] = useState( false );
	const [ epoch, setEpoch ] = useState( 0 ); // با «انصراف» اجزای دارای وضعیت داخلی از نو ساخته شوند

	const dirty = useMemo( () => JSON.stringify( state ) !== JSON.stringify( saved ), [ state, saved ] );

	const toast = useCallback( ( msg, type = 'ok' ) => {
		const id = Math.random();
		setToasts( ( t ) => [ ...t, { id, msg, type } ] );
		setTimeout( () => setToasts( ( t ) => t.map( ( x ) => ( x.id === id ? { ...x, out: true } : x ) ) ), 3200 );
		setTimeout( () => setToasts( ( t ) => t.filter( ( x ) => x.id !== id ) ), 3500 );
	}, [] );

	const set = useCallback( ( path, value ) => {
		setState( ( prev ) => {
			const next = clone( prev );
			setPath( next, path, value );
			return next;
		} );
	}, [] );

	const go = useCallback( ( id ) => {
		setSection( id );
		if ( window.location.hash.slice( 1 ) !== id ) {
			window.history.replaceState( null, '', '#' + id );
		}
		window.scrollTo( 0, 0 );
	}, [] );

	/** پاسخ کامل وضعیت از سرور (ذخیره، ورود فایل، بازیابی) */
	const apply = useCallback( ( r ) => {
		setSaved( clone( r.state ) );
		setState( clone( r.state ) );
		setSecrets( r.secrets );
		setLogRows( r.log );
		setStats( r.stats );
		if ( r.media ) {
			setMediaMap( r.media );
			D.media = r.media;
		}
		if ( 'loginPageUrl' in r ) {
			D.loginPageUrl = r.loginPageUrl;
		}
		if ( 'legacy' in r ) {
			D.legacy = r.legacy;
		}
		setEpoch( ( e ) => e + 1 );
	}, [] );

	const save = useCallback( () => {
		if ( saving ) {
			return;
		}
		setSaving( true );
		api( 'settings', { sms: state.sms, auth: state.auth } )
			.then( ( r ) => {
				apply( r );
				toast( 'تنظیمات ذخیره شد.' );
			} )
			.catch( ( e ) => toast( e.message, 'bad' ) )
			.then( () => setSaving( false ) );
	}, [ state, saving, toast ] );

	const saveRef = useRef( save );
	saveRef.current = save;
	const dirtyRef = useRef( dirty );
	dirtyRef.current = dirty;

	useEffect( () => {
		const key = ( e ) => {
			if ( ( e.ctrlKey || e.metaKey ) && [ 's', 'S', 'س' ].includes( e.key ) ) {
				e.preventDefault();
				if ( dirtyRef.current ) {
					saveRef.current();
				}
			}
		};
		const leave = ( e ) => {
			if ( dirtyRef.current ) {
				e.preventDefault();
				e.returnValue = '';
			}
		};
		const hash = () => setSection( sectionFromHash() );
		document.addEventListener( 'keydown', key );
		window.addEventListener( 'beforeunload', leave );
		window.addEventListener( 'hashchange', hash );
		return () => {
			document.removeEventListener( 'keydown', key );
			window.removeEventListener( 'beforeunload', leave );
			window.removeEventListener( 'hashchange', hash );
		};
	}, [] );

	const app = {
		D,
		GW,
		EV,
		SAMPLE,
		state,
		secrets,
		log,
		stats,
		media,
		ui,
		api,
		apply,
		dirty,
		toast,
		go,
		set,
		get: ( path ) => getPath( state, path ),
		setUi: ( patch ) => setUiState( ( u ) => ( { ...u, ...patch } ) ),
		setLog: ( rows, st ) => {
			setLogRows( rows || [] );
			setStats( st || {} );
		},
		setMedia: ( name, url ) => setMediaMap( ( m ) => ( { ...m, [ name ]: url } ) ),
	};

	const L = logic( app );
	const s = L.steps();
	const r = L.readiness();
	const flags = { gateways: ! s[ 0 ].done || ! s[ 1 ].done, messages: s[ 0 ].done && ! s[ 2 ].done, display: ! s[ 3 ].done };
	const View = ( SECTIONS.find( ( x ) => x.id === section ) || SECTIONS[ 0 ] ).view;

	return (
		<Ctx.Provider value={ app }>
			<header className="dbn-top">
				<div className="dbn-brand">
					<span className="dbn-logo">
						<Icon name="shield" />
					</span>
					<div>
						<strong>دربان</strong>
						<small>ورود و ثبت‌نام با پیامک</small>
					</div>
				</div>
				<button type="button" className={ 'dbn-health ' + ( r.critical ? 'is-ok' : 'is-warn' ) } onClick={ () => go( 'overview' ) }>
					<i></i>
					{ r.critical ? 'فعال و آماده' : fa( r.total - r.done ) + ' قدم تا راه‌اندازی' }
				</button>
			</header>
			<div className="dbn-body">
				<nav className="dbn-nav">
					{ SECTIONS.map( ( sec ) => (
						<a
							key={ sec.id }
							href={ '#' + sec.id }
							className={ section === sec.id ? 'is-active' : '' }
							aria-current={ section === sec.id ? 'page' : undefined }
							onClick={ ( e ) => {
								e.preventDefault();
								go( sec.id );
							} }
						>
							<Icon name={ sec.icon } />
							<span>{ sec.label }</span>
							{ flags[ sec.id ] && <b className="dbn-dot" title="نیاز به تنظیم"></b> }
						</a>
					) ) }
					<div className="dbn-nav-foot">نسخهٔ { faText( D.version ) }</div>
				</nav>
				<main className="dbn-main" tabIndex="-1">
					<div className={ 'dbn-view is-' + section } key={ section + epoch }>
						<View />
					</div>
				</main>
			</div>
			<div className={ cx( 'dbn-savebar', dirty && 'is-on', saving && 'is-busy' ) } role="region" aria-label="ذخیره">
				<span>
					<Icon name="info" />
					تغییرات ذخیره نشده دارید
				</span>
				<div>
					<button
						type="button"
						className="dbn-btn is-ghost"
						onClick={ () => {
							setState( clone( saved ) );
							setMediaMap( D.media || {} );
							setEpoch( ( e ) => e + 1 );
							toast( 'تغییرات برگردانده شد.' );
						} }
					>
						انصراف
					</button>
					<button type="button" className="dbn-btn is-primary" onClick={ save }>
						<span>{ saving ? 'در حال ذخیره…' : 'ذخیره' }</span>
						<kbd>Ctrl S</kbd>
					</button>
				</div>
			</div>
			<div className="dbn-toasts" aria-live="polite">
				{ toasts.map( ( t ) => (
					<div key={ t.id } className={ cx( 'dbn-toast', 'is-' + t.type, t.out && 'is-out' ) }>
						<Icon name={ t.type === 'bad' ? 'alert' : 'check' } />
						<span>{ t.msg }</span>
					</div>
				) ) }
			</div>
		</Ctx.Provider>
	);
}

const root = document.getElementById( 'dbn-app' );
if ( D && root ) {
	root.innerHTML = '';
	if ( createRoot ) {
		createRoot( root ).render( <App /> );
	} else {
		legacyRender( <App />, root );
	}
}
