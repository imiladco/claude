/* اجزای مشترک پیشخوان دربان */
import { createContext, useContext, useState, useEffect, useId } from 'react';

export const Ctx = createContext( null );
export const useApp = () => useContext( Ctx );

/* ---------------- ابزار ---------------- */

export const clone = ( o ) => JSON.parse( JSON.stringify( o ) );
export const fa = ( n ) => Number( n || 0 ).toLocaleString( 'fa-IR' );
export const faText = ( s ) => String( s ).replace( /\d/g, ( d ) => '۰۱۲۳۴۵۶۷۸۹'[ d ] );
export const getPath = ( obj, path ) => path.split( '.' ).reduce( ( o, k ) => ( o == null ? undefined : o[ k ] ), obj );
export function setPath( obj, path, value ) {
	const keys = path.split( '.' );
	let o = obj;
	keys.slice( 0, -1 ).forEach( ( k ) => {
		if ( o[ k ] == null || typeof o[ k ] !== 'object' ) {
			o[ k ] = {};
		}
		o = o[ k ];
	} );
	o[ keys[ keys.length - 1 ] ] = value;
}
export function duration( sec ) {
	sec = Number( sec );
	if ( sec < 60 ) {
		return fa( sec ) + ' ثانیه';
	}
	if ( sec % 3600 === 0 && sec >= 3600 ) {
		return fa( sec / 3600 ) + ' ساعت';
	}
	if ( sec % 60 === 0 ) {
		return fa( sec / 60 ) + ' دقیقه';
	}
	return fa( Math.floor( sec / 60 ) ) + ' دقیقه و ' + fa( sec % 60 ) + ' ثانیه';
}
export function ago( t ) {
	const s = Math.max( 0, Math.floor( Date.now() / 1000 ) - t );
	if ( s < 60 ) {
		return 'همین الان';
	}
	if ( s < 3600 ) {
		return fa( Math.floor( s / 60 ) ) + ' دقیقه پیش';
	}
	if ( s < 86400 ) {
		return fa( Math.floor( s / 3600 ) ) + ' ساعت پیش';
	}
	return fa( Math.floor( s / 86400 ) ) + ' روز پیش';
}
export function fullDate( t ) {
	try {
		return new Date( t * 1000 ).toLocaleString( 'fa-IR', { dateStyle: 'medium', timeStyle: 'short' } );
	} catch ( e ) {
		return '';
	}
}
export function store( key, value ) {
	try {
		if ( value === undefined ) {
			return window.localStorage.getItem( 'dbn.' + key );
		}
		window.localStorage.setItem( 'dbn.' + key, value );
	} catch ( e ) {}
	return null;
}
export const cx = ( ...a ) => a.filter( Boolean ).join( ' ' );

/* ---------------- آیکون ---------------- */

const ICONS = {
	grid: 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
	antenna: [ 'M12 12v9M8.5 8.5a5 5 0 0 1 7 0M5.6 5.6a9 9 0 0 1 12.8 0', [ 'c', 12, 12, 1.5 ] ],
	message: 'M4 5h16v11H9l-5 4zM8 9h8M8 12h5',
	user: [ 'M4 21a8 8 0 0 1 16 0', [ 'c', 12, 8, 4 ] ],
	shield: 'M12 3 5 6v5c0 4.5 3 8.5 7 10 4-1.5 7-5.5 7-10V6zM9 12l2 2 4-4',
	pulse: 'M3 12h4l3-8 4 16 3-8h4',
	sliders: [ 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12', [ 'c', 16, 6, 2 ], [ 'c', 10, 12, 2 ], [ 'c', 18, 18, 2 ] ],
	check: 'm5 12 5 5 9-10',
	x: 'M6 6l12 12M18 6 6 18',
	alert: 'M12 4 2.5 20h19zM12 10v4M12 17v.5',
	search: [ 'm20 20-4.5-4.5', [ 'c', 11, 11, 6 ] ],
	lock: 'M5 12a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2zM8 10V7a4 4 0 0 1 8 0v3',
	external: 'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5',
	copy: 'M10 8h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2zM16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3',
	send: 'M21 3 10 14M21 3l-7 18-4-7-7-4z',
	plus: 'M12 5v14M5 12h14',
	trash: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13',
	wand: 'm4 20 11-11M14 4l1 2 2 1-2 1-1 2-1-2-2-1 2-1zM19 11l.7 1.3L21 13l-1.3.7L19 15l-.7-1.3L17 13l1.3-.7z',
	swap: 'M7 4 3 8l4 4M3 8h14M17 12l4 4-4 4M21 16H7',
	bolt: 'M13 3 5 14h6l-1 7 8-11h-6z',
	phone: 'M9 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zM11 18h2',
	key: [ 'm11 11 9-9M17 5l2 2M15 7l2 2', [ 'c', 8, 14, 4 ] ],
	info: [ 'M12 11v6M12 7.5v.5', [ 'c', 12, 12, 9 ] ],
	brush: 'M14 4l6 6-8 8H6v-6zM4 20c2 0 3-1 3-3',
	layout: 'M4 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1zM4 9h16M10 9v11',
	cart: [ 'M3 4h2l2.5 11h10L20 7H7', [ 'c', 9, 19, 1.5 ], [ 'c', 17, 19, 1.5 ] ],
	monitor: 'M3 5a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zM9 20h6M12 16v4',
	image: [ 'M4 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1zM4 16l5-5 4 4 3-3 4 4', [ 'c', 15, 9, 1.5 ] ],
	refresh: 'M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7',
	code: 'm8 8-4 4 4 4M16 8l4 4-4 4M14 5l-4 14',
	download: 'M12 4v11M7 10l5 5 5-5M5 20h14',
	upload: 'M12 20V9M7 14l5-5 5 5M5 4h14',
};
export function Icon( { name, className } ) {
	const def = ICONS[ name ];
	const parts = Array.isArray( def ) ? def : [ def ];
	return (
		<svg className={ cx( 'dbn-i', className ) } viewBox="0 0 24 24" aria-hidden="true">
			{ parts.map( ( p, i ) => ( typeof p === 'string' ? <path key={ i } d={ p } /> : <circle key={ i } cx={ p[ 1 ] } cy={ p[ 2 ] } r={ p[ 3 ] } /> ) ) }
		</svg>
	);
}

/* ---------------- چیدمان ---------------- */

export function PageHead( { title, desc, aside } ) {
	return (
		<div className="dbn-page-head">
			<div>
				<h1>{ title }</h1>
				{ desc && <p>{ desc }</p> }
			</div>
			{ aside }
		</div>
	);
}

export function Card( { title, desc, aside, cls, children } ) {
	return (
		<section className={ cx( 'dbn-card', cls ) }>
			{ title && (
				<header className="dbn-card-head">
					<div>
						<h2>{ title }</h2>
						{ desc && <p>{ desc }</p> }
					</div>
					{ aside }
				</header>
			) }
			{ children }
		</section>
	);
}

export function Note( { kind, icon = 'info', children } ) {
	return (
		<div className={ cx( 'dbn-note', kind && 'is-' + kind ) }>
			<Icon name={ icon } />
			<span>{ children }</span>
		</div>
	);
}

export function Row( { title, desc, children } ) {
	return (
		<div className="dbn-row">
			<div>
				<strong>{ title }</strong>
				{ desc && <small>{ desc }</small> }
			</div>
			{ children }
		</div>
	);
}

export function Field( { label, help, cls, children, as = 'label' } ) {
	const Tag = as;
	return (
		<Tag className={ cx( 'dbn-field', cls ) }>
			<span className="dbn-label">{ label }</span>
			{ children }
			{ help && <small className="dbn-help">{ help }</small> }
		</Tag>
	);
}

/* ---------------- کنترل‌های متصل به وضعیت ---------------- */

export function Text( { path, type = 'text', ltr, ...rest } ) {
	const { get, set } = useApp();
	const v = get( path );
	return <input className="dbn-input" type={ type } dir={ ltr ? 'ltr' : undefined } value={ v == null ? '' : v } onChange={ ( e ) => set( path, type === 'number' ? Number( e.target.value ) : e.target.value ) } { ...rest } />;
}

export function Area( { path, rows = 3, ...rest } ) {
	const { get, set } = useApp();
	return <textarea className="dbn-input dbn-textarea" rows={ rows } value={ get( path ) || '' } onChange={ ( e ) => set( path, e.target.value ) } { ...rest } />;
}

export function Select( { path, options, onChange } ) {
	const { get, set } = useApp();
	return (
		<div className="dbn-select">
			<select value={ String( get( path ) ?? '' ) } onChange={ ( e ) => ( onChange ? onChange( e.target.value ) : set( path, e.target.value ) ) }>
				{ options.map( ( o ) => (
					<option key={ o[ 0 ] } value={ o[ 0 ] }>
						{ o[ 1 ] }
					</option>
				) ) }
			</select>
		</div>
	);
}

export function Toggle( { path, label, desc } ) {
	const { get, set } = useApp();
	return (
		<label className="dbn-toggle">
			<input type="checkbox" checked={ !! get( path ) } onChange={ ( e ) => set( path, e.target.checked ? '1' : '' ) } />
			<span className="dbn-switch"></span>
			<span className="dbn-toggle-text">
				<strong>{ label }</strong>
				{ desc && <small>{ desc }</small> }
			</span>
		</label>
	);
}

export function Seg( { path, options, small, tabs, value, onChange } ) {
	const app = useApp();
	const name = useId();
	const v = String( value !== undefined ? value : app.get( path ) );
	return (
		<div className={ cx( 'dbn-seg', small && 'is-sm', tabs && 'is-tabs' ) } role="radiogroup">
			{ options.map( ( o ) => (
				<label key={ o[ 0 ] }>
					<input type="radio" name={ name } value={ o[ 0 ] } checked={ String( o[ 0 ] ) === v } onChange={ () => ( onChange ? onChange( o[ 0 ] ) : app.set( path, o[ 0 ] ) ) } />
					<span>{ o[ 1 ] }</span>
				</label>
			) ) }
		</div>
	);
}

export function Options( { path, options } ) {
	const { get, set } = useApp();
	const v = get( path );
	return (
		<div className="dbn-options">
			{ options.map( ( o ) => (
				<label key={ o[ 0 ] } className={ cx( 'dbn-option', o[ 0 ] === v && 'is-on' ) }>
					<input type="radio" checked={ o[ 0 ] === v } onChange={ () => set( path, o[ 0 ] ) } />
					<span className="dbn-option-icon">
						<Icon name={ o[ 3 ] } />
					</span>
					<strong>{ o[ 1 ] }</strong>
					<small>{ o[ 2 ] }</small>
				</label>
			) ) }
		</div>
	);
}

/**
 * عدد با بازهٔ امن: نوار + دکمهٔ کم/زیاد. بازه از طرح‌وارهٔ تنظیمات می‌آید
 * تا پیشخوان هرگز عددی بیرون از چیزی که سرور می‌پذیرد نفرستد.
 */
export function Limit( { name, title, desc, format = fa, step = 1, free } ) {
	const { D, get, set } = useApp();
	const rule = D.schema[ name ];
	const path = 'auth.' + name;
	const v = Number( get( path ) );
	const clamp = ( n ) => Math.min( rule.max, Math.max( rule.min, n ) );
	const pct = ( ( v - rule.min ) / ( rule.max - rule.min ) ) * 100;
	return (
		<div className="dbn-limit">
			<div className="dbn-limit-text">
				<strong>
					{ title }
					{ v !== rule.default && (
						<button type="button" className="dbn-link dbn-reset" onClick={ () => set( path, rule.default ) } title={ 'پیش‌فرض: ' + format( rule.default ) }>
							پیش‌فرض
						</button>
					) }
				</strong>
				{ desc && <small>{ desc }</small> }
			</div>
			<div className="dbn-limit-ctl">
				{ free ? (
					<input className="dbn-input dbn-num" type="number" dir="ltr" min={ rule.min } max={ rule.max } step={ step } value={ v } onChange={ ( e ) => set( path, Number( e.target.value ) ) } onBlur={ () => set( path, clamp( v ) ) } aria-label={ title } />
				) : (
				<input type="range" min={ rule.min } max={ rule.max } step={ step } value={ v } style={ { '--v': pct + '%' } } onChange={ ( e ) => set( path, Number( e.target.value ) ) } aria-label={ title } />
				) }
				{ ! free && (
				<div className="dbn-stepper">
					<button type="button" onClick={ () => set( path, clamp( v - step ) ) } aria-label="کمتر">
						−
					</button>
					<output>{ format( v ) }</output>
					<button type="button" onClick={ () => set( path, clamp( v + step ) ) } aria-label="بیشتر">
						+
					</button>
				</div>
				) }
			</div>
		</div>
	);
}

export function Color( { path, label, fallback } ) {
	const { get, set, D } = useApp();
	const v = get( path ) || '';
	const def = D.schema[ path.split( '.' ).pop() ]?.default ?? '';
	const shown = v || fallback || '#ffffff';
	return (
		<div className={ cx( 'dbn-color', ! v && 'is-auto' ) }>
			<label className="dbn-color-swatch" style={ { background: shown } }>
				<input type="color" value={ /^#[0-9a-f]{6}$/i.test( shown ) ? shown : '#000000' } onChange={ ( e ) => set( path, e.target.value ) } aria-label={ label } />
			</label>
			<div>
				<span>{ label }</span>
				<input className="dbn-color-hex" dir="ltr" value={ v } placeholder={ fallback !== undefined ? 'خودکار' : '' } maxLength={ 7 } onChange={ ( e ) => set( path, e.target.value ) } />
			</div>
			{ v.toLowerCase() !== def && (
				<button type="button" className="dbn-icon-btn" title={ def ? 'رنگ پیش‌فرض' : 'خودکار' } onClick={ () => set( path, def ) }>
					<Icon name="refresh" />
				</button>
			) }
		</div>
	);
}

/** انتخاب تصویر از کتابخانهٔ رسانهٔ وردپرس */
export function Media( { name, label, help } ) {
	const { get, set, media, setMedia } = useApp();
	const id = Number( get( 'auth.' + name ) ) || 0;
	const url = media[ name ] || '';
	const open = () => {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		const frame = window.wp.media( { title: label, library: { type: 'image' }, multiple: false, button: { text: 'انتخاب' } } );
		frame.on( 'select', () => {
			const a = frame.state().get( 'selection' ).first().toJSON();
			setMedia( name, ( a.sizes && a.sizes.medium && a.sizes.medium.url ) || a.url );
			set( 'auth.' + name, a.id );
		} );
		frame.open();
	};
	return (
		<Field label={ label } help={ help } as="div">
			<div className={ cx( 'dbn-media', id && 'has-img' ) }>
				{ id && url ? (
					<img src={ url } alt="" />
				) : (
					<span className="dbn-media-empty">
						<Icon name="image" />
					</span>
				) }
				<div>
					<button type="button" className="dbn-btn is-soft is-sm" onClick={ open }>
						{ id ? 'تغییر تصویر' : 'انتخاب تصویر' }
					</button>
					{ id > 0 && (
						<button type="button" className="dbn-link is-danger" onClick={ () => set( 'auth.' + name, 0 ) }>
							حذف
						</button>
					) }
				</div>
			</div>
		</Field>
	);
}

/** کد قابل کپی (شورت‌کد و…) */
export function Snippet( { code } ) {
	const { toast } = useApp();
	const [ done, setDone ] = useState( false );
	const copy = () => {
		const ok = () => {
			setDone( true );
			toast( 'کپی شد.' );
			setTimeout( () => setDone( false ), 1500 );
		};
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( code ).then( ok, () => {} );
		}
	};
	return (
		<div className="dbn-snippet">
			<code dir="ltr">{ code }</code>
			<button type="button" className="dbn-icon-btn" onClick={ copy } aria-label="کپی">
				<Icon name={ done ? 'check' : 'copy' } />
			</button>
		</div>
	);
}

export function Result( { r } ) {
	if ( ! r ) {
		return null;
	}
	return (
		<div className={ 'dbn-result is-' + ( r.ok === null ? 'wait' : r.ok ? 'ok' : 'bad' ) }>
			{ r.ok === null ? <span className="dbn-spin"></span> : <Icon name={ r.ok ? 'check' : 'alert' } /> }
			<div>
				<strong>{ r.msg }</strong>
				{ r.raw && <code dir="ltr">{ r.raw }</code> }
			</div>
		</div>
	);
}

export function Empty( { icon, title, desc, children } ) {
	return (
		<div className="dbn-empty">
			<Icon name={ icon } />
			<strong>{ title }</strong>
			{ desc && <span>{ desc }</span> }
			{ children }
		</div>
	);
}

/* ---------------- سایه ---------------- */

const hex2 = ( n ) => Math.round( n ).toString( 16 ).padStart( 2, '0' );

/** یک لایهٔ ساده (px و رنگ hex یا rgba) به اجزا؛ بقیه null (فقط ویرایش متنی) */
export function parseShadow( str ) {
	const s = String( str || '' ).trim().toLowerCase();
	if ( ! s || s === 'none' || s.includes( ',' ) && ! /^[^,]*\([^)]*\)[^,]*$/.test( s ) ) {
		return null;
	}
	let rest = s.replace( /\s*\(\s*/g, '(' ).replace( /\s*\)/g, ')' ).replace( /\s*,\s*/g, ',' );
	let color = '#000000';
	let alpha = 100;
	const c = rest.match( /#([0-9a-f]{8}|[0-9a-f]{6}|[0-9a-f]{3,4})\b|rgba?\([^)]*\)/ );
	if ( c ) {
		rest = rest.replace( c[ 0 ], ' ' );
		if ( c[ 1 ] ) {
			let h = c[ 1 ];
			if ( h.length <= 4 ) {
				h = h.split( '' ).map( ( x ) => x + x ).join( '' );
			}
			color = '#' + h.slice( 0, 6 );
			alpha = h.length === 8 ? Math.round( ( parseInt( h.slice( 6 ), 16 ) / 255 ) * 100 ) : 100;
		} else {
			const n = c[ 0 ].match( /[\d.]+%?/g ) || [];
			if ( n.length < 3 || n.slice( 0, 3 ).some( ( x ) => x.endsWith( '%' ) ) ) {
				return null;
			}
			color = '#' + n.slice( 0, 3 ).map( ( x ) => hex2( Math.min( 255, Number( x ) ) ) ).join( '' );
			alpha = n[ 3 ] ? Math.round( ( n[ 3 ].endsWith( '%' ) ? parseFloat( n[ 3 ] ) / 100 : Number( n[ 3 ] ) ) * 100 ) : 100;
		}
	}
	const tokens = rest.trim().split( /\s+/ ).filter( Boolean );
	const inset = tokens[ 0 ] === 'inset' ? ! ! tokens.shift() : false;
	if ( tokens.length < 2 || tokens.length > 4 || ! tokens.every( ( t ) => /^-?(\d+|\d*\.\d+)(px)?$/.test( t ) ) ) {
		return null;
	}
	const [ x, y, blur = 0, spread = 0 ] = tokens.map( parseFloat );
	return { inset, x, y, blur, spread, color, alpha: Math.max( 0, Math.min( 100, alpha ) ) };
}

export function buildShadow( p ) {
	const px = ( n ) => ( Number( n ) ? Number( n ) + 'px' : '0' );
	const color = p.color + ( p.alpha >= 100 ? '' : hex2( ( p.alpha / 100 ) * 255 ) );
	return ( p.inset ? 'inset ' : '' ) + [ p.x, p.y, p.blur, p.spread ].map( px ).join( ' ' ) + ' ' + color;
}

/**
 * ویرایشگر سایه: X، Y، محو، گسترش، رنگ با شفافیت و داخلی؛ و کادر CSS که
 * هر مقدار box-shadow (حتی چندلایه) را می‌پذیرد. سرور دوباره پاک‌سازی می‌کند.
 */
export function Shadow( { path, label, help, starter, auto } ) {
	const { get, set } = useApp();
	const v = get( path ) || '';
	const p = parseShadow( v );
	const [ text, setText ] = useState( v );
	useEffect( () => setText( v ), [ v ] );
	// «دلخواه» تازه انتخاب شده: با یک نقطهٔ شروع پر شود، نه کادر خالی
	useEffect( () => {
		if ( auto && ! v ) {
			set( path, starter );
		}
	}, [ auto ] );
	const put = ( patch ) => set( path, buildShadow( { ...( p || parseShadow( starter ) ), ...patch } ) );
	const num = ( key, title, min, max ) => (
		<label className="dbn-shadow-num">
			<span>{ title }</span>
			<input className="dbn-input dbn-num" type="number" dir="ltr" min={ min } max={ max } value={ p ? p[ key ] : '' } disabled={ ! p } onChange={ ( e ) => put( { [ key ]: Number( e.target.value ) } ) } />
		</label>
	);
	return (
		<div className={ cx( 'dbn-shadow', ! v && 'is-off' ) }>
			<div className="dbn-shadow-head">
				<span className="dbn-shadow-demo" style={ { boxShadow: v || 'none' } }></span>
				<div>
					<strong>{ label }</strong>
					{ help && <small>{ help }</small> }
				</div>
				{ v ? (
					<button type="button" className="dbn-link" onClick={ () => set( path, '' ) }>
						بدون سایه
					</button>
				) : (
					<button type="button" className="dbn-btn is-ghost is-sm" onClick={ () => set( path, starter ) }>
						افزودن سایه
					</button>
				) }
			</div>
			{ !! v && (
				<>
					<div className="dbn-shadow-grid">
						{ num( 'x', 'افقی', -60, 60 ) }
						{ num( 'y', 'عمودی', -60, 60 ) }
						{ num( 'blur', 'محو', 0, 100 ) }
						{ num( 'spread', 'گسترش', -40, 40 ) }
						<label className="dbn-shadow-num is-color">
							<span>رنگ</span>
							<span className="dbn-color-swatch is-sm" style={ { background: p ? p.color : '#000' } }>
								<input type="color" value={ p ? p.color : '#000000' } disabled={ ! p } onChange={ ( e ) => put( { color: e.target.value } ) } />
							</span>
						</label>
						<label className="dbn-shadow-num">
							<span>شفافیت ٪</span>
							<input className="dbn-input dbn-num" type="number" dir="ltr" min={ 0 } max={ 100 } value={ p ? p.alpha : '' } disabled={ ! p } onChange={ ( e ) => put( { alpha: Math.max( 0, Math.min( 100, Number( e.target.value ) ) ) } ) } />
						</label>
					</div>
					<label className="dbn-check">
						<input type="checkbox" checked={ !! ( p && p.inset ) } disabled={ ! p } onChange={ ( e ) => put( { inset: e.target.checked } ) } />
						سایهٔ داخلی (inset)
					</label>
					<Field label="CSS" help={ p ? 'هر مقدار box-shadow را می‌شود مستقیم اینجا چسباند.' : 'چندلایه یا با واحد خاص؛ فقط از همین کادر ویرایش می‌شود.' }>
						<input className="dbn-input" dir="ltr" value={ text } placeholder="0 0 20px 0 #ff491a33" onChange={ ( e ) => setText( e.target.value ) } onBlur={ () => set( path, text.trim() ) } onKeyDown={ ( e ) => e.key === 'Enter' && set( path, text.trim() ) } />
					</Field>
				</>
			) }
		</div>
	);
}
