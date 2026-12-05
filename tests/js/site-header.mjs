/** تست رفتاری «هدر سایت» روی مارکاپ واقعی سرور:  node tests/js/site-header.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const quiet = new VirtualConsole();
quiet.on( 'jsdomError', ( e ) => {
	if ( ! String( e.message ).includes( 'navigation' ) ) {
		console.error( e );
	}
} );
const root = new URL( '../../', import.meta.url ).pathname;
const js = readFileSync( root + 'assets/js/widgets/site-header.js', 'utf8' );

function php( code ) {
	return execFileSync( 'php', [ '-r', `
		require '${ root }tests/bootstrap.php';
		foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
		wp_reset_test_state(); hd_terms(); ${ code }
	` ], { encoding: 'utf8' } );
}

function markup( settings = {}, edit = true, user = false, page = null ) {
	return php( `echo hd_render( json_decode( '${ JSON.stringify( settings ) }', true ), ${ edit ? 'true' : 'false' }, [ 'user' => ${ user ? 'hd_user()' : 'null' }${ page !== null ? `, 'page' => '${ page }'` : '' } ] );` );
}

const tick = ( ms = 0 ) => new Promise( ( r ) => setTimeout( r, ms ) );

const windows = [];

function setup( { settings = {}, edit = true, user = false, mobile = false, history = null, cfg = null, cart = null, items = [], cookie = '', css = '', page = null, referrer = undefined, url = 'https://shop.test/' } = {} ) {
	const dom = new JSDOM( `<head><style>${ css }</style></head><body><main id="page"></main>${ markup( settings, edit, user, page ) }</body>`, { runScripts: 'outside-only', url, referrer: referrer || undefined, virtualConsole: quiet } );
	const w = dom.window;
	windows.push( w );
	w.matchMedia = ( q ) => ( { matches: mobile && q.includes( 'max-width' ), addEventListener() {} } );
	w.Element.prototype.scrollIntoView = function () {};
	w.fetches = [];
	w.fetch = ( url ) => {
		w.fetches.push( url );
		return Promise.resolve( { ok: true, json: () => Promise.resolve( { items: typeof items === 'function' ? items( url ) : items } ) } );
	};
	w.go = [];
	if ( history ) {
		w.localStorage.setItem( 'tekto-search-history', JSON.stringify( history ) );
	}
	if ( cookie ) {
		w.document.cookie = cookie;
	}
	if ( cart ) {
		w.tektoCart = cart;
	}
	const el = w.document.querySelector( '.tk-hd' );
	if ( cfg ) {
		const c = JSON.parse( el.getAttribute( 'data-tk-hd' ) );
		el.setAttribute( 'data-tk-hd', JSON.stringify( cfg( c ) ) );
	}
	w.eval( js );
	w.tektoHeader.init();
	return w;
}

/** jsdom رویداد اشاره‌گر ندارد */
const ptr = ( w, type, pointerType ) => {
	const e = new w.MouseEvent( type );
	Object.defineProperty( e, 'pointerType', { value: pointerType } );
	return e;
};
const q = ( w, s ) => w.document.querySelector( s );
const visible = ( w ) => [ ...w.document.querySelectorAll( '.tk-hd__dlg [data-v]' ) ].filter( ( e ) => ! e.hidden ).map( ( e ) => e.getAttribute( 'data-v' ) );
const type = ( w, text ) => {
	const i = q( w, '.tk-hd__input' );
	i.value = text;
	i.dispatchEvent( new w.Event( 'input' ) );
};

let n = 0;
const tests = [];
const t = ( name, fn ) => tests.push( [ name, fn ] );

t( 'layers move to body; re-init removes the old copies', () => {
	const w = setup();
	assert.equal( q( w, '.tk-hd__dlg' ).parentNode, w.document.body );
	assert.equal( q( w, '.tk-hd__nav' ).parentNode, w.document.body );
	// رندر دوبارهٔ ویرایشگر: ویجت تازه با همان شناسه
	const fresh = w.document.createElement( 'div' );
	fresh.innerHTML = markup();
	fresh.querySelector( '.tk-hd' ).id = 'again';
	w.document.body.appendChild( fresh );
	w.tektoHeader.init( fresh );
	assert.equal( w.document.querySelectorAll( '.tk-hd__dlg' ).length, 1 );
	assert.equal( w.document.querySelectorAll( '.tk-hd__nav' ).length, 1 );
} );

t( 'mega menu: hover opens, chip hover switches groups, Escape closes', async () => {
	const w = setup();
	const btn = q( w, '[data-tk-hd-cats]' );
	btn.dispatchEvent( ptr( w, 'pointerenter', 'mouse' ) );
	await tick( 120 );
	assert.equal( q( w, '.tk-hd__mega' ).hidden, false );
	assert.equal( btn.getAttribute( 'aria-expanded' ), 'true' );
	const chip = w.document.querySelectorAll( '.tk-hd__chip' )[ 1 ];
	chip.dispatchEvent( ptr( w, 'pointerenter', 'mouse' ) );
	await tick( 90 );
	assert.ok( chip.classList.contains( 'is-active' ) );
	assert.equal( q( w, '.tk-hd__mega .tk-hd__sub[data-cat="1"]' ).hidden, false );
	assert.equal( q( w, '.tk-hd__mega .tk-hd__sub[data-cat="0"]' ).hidden, true );
	w.document.dispatchEvent( new w.KeyboardEvent( 'keydown', { key: 'Escape' } ) );
	assert.equal( q( w, '.tk-hd__mega' ).hidden, true );
} );

t( 'mega menu: touch on an inactive chip shows its groups instead of navigating', () => {
	const w = setup( { settings: { cats_trigger: 'click' } } );
	q( w, '[data-tk-hd-cats]' ).click();
	assert.equal( q( w, '.tk-hd__mega' ).hidden, false );
	const chip = w.document.querySelectorAll( '.tk-hd__chip' )[ 1 ];
	const ev = new w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
	chip.dispatchEvent( ev );
	assert.ok( ev.defaultPrevented );
	assert.ok( chip.classList.contains( 'is-active' ) );
	const again = new w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
	chip.dispatchEvent( again );
	assert.ok( ! again.defaultPrevented, 'second tap follows the link' );
	q( w, '#page' ).click();
	assert.equal( q( w, '.tk-hd__mega' ).hidden, true, 'outside click closes' );
} );

t( 'search: idle shows popular + banner without history, recent with history', () => {
	let w = setup( { edit: false } );
	q( w, '.tk-hd__field--d' ).click();
	assert.equal( q( w, '.tk-hd__dlg' ).hidden, false );
	assert.ok( w.document.documentElement.classList.contains( 'tk-hd-lock' ) );
	assert.deepEqual( visible( w ), [ 'popular', 'banner' ] );
	w = setup( { edit: false, settings: {} , history: [ 'a', 'b', 'c', 'd', 'e', 'f', 'g' ] } );
	q( w, '.tk-hd__field--d' ).click();
	assert.deepEqual( visible( w ), [ 'recent' ] );
	assert.equal( w.document.querySelectorAll( '.tk-hd__recent-item' ).length, 3 );
	q( w, '[data-tk-hd-more]' ).click();
	assert.equal( w.document.querySelectorAll( '.tk-hd__recent-item' ).length, 6 );
	q( w, '[data-tk-hd-more]' ).click();
	assert.equal( w.document.querySelectorAll( '.tk-hd__recent-item' ).length, 7 );
	assert.equal( q( w, '[data-tk-hd-more]' ).hidden, true );
	w.document.querySelectorAll( '.tk-hd__recent-x' )[ 1 ].click();
	assert.deepEqual( JSON.parse( w.localStorage.getItem( 'tekto-search-history' ) ), [ 'a', 'c', 'd', 'e', 'f', 'g' ] );
	q( w, '[data-tk-hd-clear]' ).click();
	assert.deepEqual( visible( w ), [ 'popular', 'banner' ] );
} );

t( 'search: typing shows loader, then results with category; empty answer shows the empty state', async () => {
	const w = setup( { edit: false, items: ( url ) => url.includes( 'zzz' ) ? [] : [ { id: 1, name: 'مولتی‌متر <b>', url: 'https://shop.test/p/1', cat: { name: 'ابزار', url: 'https://shop.test/c/1' } }, { id: 2, name: 'کلید', url: 'https://shop.test/p/2', cat: null } ] } );
	q( w, '.tk-hd__field--d' ).click();
	type( w, 'م' );
	assert.deepEqual( visible( w ), [ 'popular', 'banner' ], 'below min chars' );
	type( w, 'مولتی' );
	assert.deepEqual( visible( w ), [ 'loading' ] );
	assert.ok( q( w, '.tk-hd__dlg' ).classList.contains( 'is-typing' ) );
	await tick( 300 );
	assert.equal( w.fetches.length, 1 );
	assert.ok( w.fetches[ 0 ].startsWith( 'https://shop.test/wp-json/tekto/v1/header-search?q=' + encodeURIComponent( 'مولتی' ) + '&n=6' ) );
	assert.deepEqual( visible( w ), [ 'results' ] );
	const rows = w.document.querySelectorAll( '.tk-hd__res' );
	assert.equal( rows.length, 2 );
	assert.equal( rows[ 0 ].querySelector( '.tk-hd__res-name' ).textContent, 'مولتی‌متر <b>' );
	assert.equal( rows[ 0 ].querySelector( '.tk-hd__res-cat' ).textContent, 'در دستهابزار' );
	assert.equal( rows[ 1 ].querySelector( '.tk-hd__res-cat' ), null );
	assert.ok( rows[ 0 ].classList.contains( 'is-active' ) );
	type( w, 'م' );
	type( w, 'مولتی' );
	assert.deepEqual( visible( w ), [ 'results' ], 'cached: no loader, no new request' );
	assert.equal( w.fetches.length, 1 );
	type( w, 'zzz' );
	await tick( 300 );
	assert.deepEqual( visible( w ), [ 'empty' ] );
} );

t( 'search: arrows move the active result; submit remembers the term', async () => {
	const w = setup( { edit: false, items: [ { id: 1, name: 'A', url: 'https://shop.test/p/1', cat: null }, { id: 2, name: 'B', url: 'https://shop.test/p/2', cat: null } ] } );
	q( w, '.tk-hd__field--d' ).click();
	type( w, 'abc' );
	await tick( 300 );
	const input = q( w, '.tk-hd__input' );
	input.dispatchEvent( new w.KeyboardEvent( 'keydown', { key: 'ArrowDown' } ) );
	const rows = w.document.querySelectorAll( '.tk-hd__res' );
	assert.ok( rows[ 1 ].classList.contains( 'is-active' ) );
	assert.equal( input.getAttribute( 'aria-activedescendant' ), rows[ 1 ].id );
	input.dispatchEvent( new w.KeyboardEvent( 'keydown', { key: 'ArrowDown' } ) );
	assert.ok( rows[ 0 ].classList.contains( 'is-active' ), 'wraps around' );
	type( w, '  لامپ   ال‌ای‌دی ' );
	q( w, '[data-tk-hd-form]' ).dispatchEvent( new w.Event( 'submit', { cancelable: true } ) );
	assert.deepEqual( JSON.parse( w.localStorage.getItem( 'tekto-search-history' ) ), [ 'لامپ ال‌ای‌دی' ] );
} );

t( 'cart: JS line markup equals the PHP line for the same data', () => {
	const w = setup();
	const header = q( w, '.tk-hd' ).tkHd;
	const data = { key: 'k1', name: 'A <b> "q"', url: 'https://shop.test/p/1', image: 'https://shop.test/img-9-woocommerce_thumbnail.png', qty: 2, min: 1, max: 2, price: 1000, regular: 2000 };
	const phpLine = php( `echo ( new Tekto_Core\\Widgets\\Site_Header\\Renderer( hd_cfg( [], [ 'edit' => true ] ) ) )->line( [ 'key' => 'k1', 'name' => 'A <b> "q"', 'url' => 'https://shop.test/p/1', 'image' => 9, 'qty' => 2, 'min' => 1, 'max' => 2, 'price' => 1000.0, 'regular' => 2000.0 ] );` );
	const norm = ( html ) => {
		const ul = w.document.createElement( 'ul' );
		ul.innerHTML = html;
		return ul.innerHTML;
	};
	assert.equal( norm( header.lineHtml( data ) ), norm( phpLine ) );
	const one = { key: 'k2', name: 'B', url: '', image: 'https://shop.test/placeholder.png', qty: 1, min: 1, max: 0, price: 5, regular: 5 };
	const phpOne = php( `echo ( new Tekto_Core\\Widgets\\Site_Header\\Renderer( hd_cfg( [], [ 'edit' => true ] ) ) )->line( [ 'key' => 'k2', 'name' => 'B', 'url' => '', 'image' => 0, 'qty' => 1, 'min' => 1, 'max' => 0, 'price' => 5.0, 'regular' => 5.0 ] );` );
	assert.equal( norm( header.lineHtml( one ) ), norm( phpOne ) );
} );

function fakeStore() {
	return {
		api: '', calls: [], listeners: [], raw: null,
		setup( c ) {
			this.api = c.api;
		},
		on( fn ) {
			this.listeners.push( fn );
		},
		refresh() {
			this.calls.push( [ 'refresh' ] );
		},
		update( key, qty ) {
			this.calls.push( [ 'update', key, qty ] );
			return Promise.resolve();
		},
		remove( key ) {
			this.calls.push( [ 'remove', key ] );
			return Promise.resolve();
		},
		emit( raw ) {
			this.raw = raw;
			this.listeners.forEach( ( f ) => f() );
		},
	};
}

const storeCfg = ( c ) => {
	c.cart.store = { api: 'https://shop.test/wp-json/wc/store/v1/', nonce: 'n' };
	c.edit = false;
	return c;
};

t( 'cart: live repaint from Store API (lines, count everywhere, pill, total, empty state)', () => {
	const store = fakeStore();
	const w = setup( { cart: store, cfg: storeCfg } );
	assert.deepEqual( store.calls, [], 'same hash (empty) → no refresh' );
	store.emit( {
		items_count: 3,
		items: [ { key: 'x', name: 'Drill &amp; Co', permalink: 'https://shop.test/p/x', images: [ { thumbnail: 'https://shop.test/x.jpg' } ], quantity: 3, quantity_limits: { minimum: 1, maximum: 9999 }, prices: { price: '150000', regular_price: '200000', currency_minor_unit: 2 } } ],
		totals: { total_price: '450000', currency_minor_unit: 2 },
	} );
	const li = q( w, '.tk-hd__line' );
	assert.equal( li.getAttribute( 'data-key' ), 'x' );
	assert.equal( li.querySelector( '.tk-hd__line-name' ).textContent, 'Drill & Co' );
	assert.equal( li.querySelector( '.tk-hd__now .tk-hd__amount' ).textContent, '۴.۵۰۰' );
	assert.equal( li.querySelector( '.tk-hd__off' ).textContent, '%۲۵' );
	assert.equal( li.getAttribute( 'data-max' ), '0', '9999 = no limit' );
	assert.deepEqual( [ ...w.document.querySelectorAll( '[data-tk-hd-count]' ) ].map( ( e ) => e.textContent ), [ '۳', '۳' ] );
	assert.equal( q( w, '[data-tk-hd-pill]' ).textContent, '۳ محصول' );
	assert.equal( q( w, '[data-tk-hd-total] .tk-hd__amount' ).textContent, '۴.۵۰۰' );
	store.emit( { items_count: 0, items: [], totals: { total_price: '0', currency_minor_unit: 2 } } );
	assert.equal( q( w, '.tk-hd__cart-empty' ).hidden, false );
	assert.equal( q( w, '.tk-hd__cart-foot' ).hidden, true );
	assert.equal( q( w, '[data-tk-hd-pill]' ).hidden, true );
} );

t( 'cart: cached page (cookie hash differs) asks the store for the real cart', () => {
	const store = fakeStore();
	setup( { cart: store, cfg: storeCfg, cookie: 'woocommerce_cart_hash=abc' } );
	assert.deepEqual( store.calls, [ [ 'refresh' ] ] );
} );

t( 'cart: + is optimistic then one debounced update; − at minimum removes', async () => {
	const store = fakeStore();
	const w = setup( { cart: store, cfg: storeCfg } );
	const btn0 = q( w, '.tk-hd__line[data-key="s1"] .tk-hd__step--plus' );
	const plus = () => q( w, '.tk-hd__line[data-key="s1"] .tk-hd__step--plus' ).click();
	plus();
	plus();
	const li = q( w, '.tk-hd__line[data-key="s1"]' );
	assert.equal( li.querySelector( '.tk-hd__qty-n' ).textContent, '۳' );
	assert.ok( li.querySelector( '.tk-hd__qty-n .tk-hd__roll.is-up' ), 'number rolls up' );
	assert.equal( li.querySelector( '.tk-hd__step--plus' ), btn0, 'same button element (patched in place, focus stays)' );
	assert.equal( li.querySelector( '.tk-hd__step--minus' ).classList.contains( 'is-trash' ), false );
	assert.equal( li.querySelector( '.tk-hd__now .tk-hd__amount' ).textContent, '۶.۶۷۲.۰۰۰' );
	const fa = ( el ) => Number( el.textContent.replace( /[۰-۹]/g, ( d ) => '۰۱۲۳۴۵۶۷۸۹'.indexOf( d ) ).replace( /\D/g, '' ) );
	const total = () => Number( q( w, '[data-tk-hd-total]' ).getAttribute( 'data-val' ) );
	const t0 = total();
	const c0 = fa( q( w, '[data-tk-hd-count]' ) );
	assert.ok( q( w, '.tk-hd__cart-pop' ).classList.contains( 'is-syncing' ), 'syncing while the update is pending' );
	await tick( 450 );
	assert.deepEqual( store.calls, [ [ 'update', 's1', 3 ] ] );
	const s2 = q( w, '.tk-hd__line[data-key="s2"]' );
	const s2qty = Number( s2.getAttribute( 'data-qty' ) );
	const s2price = Number( s2.getAttribute( 'data-price' ) );
	q( w, '.tk-hd__line[data-key="s2"] .tk-hd__step--minus' ).click();
	assert.deepEqual( store.calls[ 1 ], [ 'remove', 's2' ] );
	assert.equal( q( w, '.tk-hd__line[data-key="s2"]' ), null, 'removed at once (optimistic)' );
	assert.equal( total(), t0 - s2qty * s2price, 'total follows before the server answers' );
	assert.equal( fa( q( w, '[data-tk-hd-count]' ) ), c0 - s2qty, 'badge follows too' );
} );

t( 'cart & account dropdowns: hover opens with caret, click mode toggles, outside closes', async () => {
	const w = setup( { settings: { account_open: 'click', editor_user: 'user' } } );
	const cart = q( w, '.tk-hd__cart' );
	cart.dispatchEvent( ptr( w, 'pointerenter', 'mouse' ) );
	await tick( 100 );
	assert.equal( q( w, '.tk-hd__cart-pop' ).hidden, false );
	assert.equal( q( w, '[data-tk-hd-cart-btn]' ).getAttribute( 'aria-expanded' ), 'true' );
	assert.ok( q( w, '.tk-hd__cart-pop' ).classList.contains( 'is-enter' ), 'fresh open plays the cart entrance' );
	const acc = q( w, '[data-tk-hd-acc-btn]' );
	const ev = new w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
	acc.dispatchEvent( ev );
	assert.ok( ev.defaultPrevented );
	assert.equal( q( w, '.tk-hd__acc-pop' ).hidden, false );
	assert.equal( q( w, '.tk-hd__cart-pop' ).hidden, true, 'only one open' );
	assert.equal( q( w, '.tk-hd__cart-pop' ).classList.contains( 'is-enter' ), false, 'entrance flag cleared on close' );
	q( w, '#page' ).click();
	assert.equal( q( w, '.tk-hd__acc-pop' ).hidden, true );
} );

t( 'cart hover mode: mouse click follows the link, touch opens the popup', () => {
	const w = setup();
	const btn = q( w, '[data-tk-hd-cart-btn]' );
	const mouse = new w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
	btn.dispatchEvent( mouse );
	assert.ok( ! mouse.defaultPrevented );
	btn.dispatchEvent( ptr( w, 'pointerdown', 'touch' ) );
	const touch = new w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
	btn.dispatchEvent( touch );
	assert.ok( touch.defaultPrevented );
	assert.equal( q( w, '.tk-hd__cart-pop' ).hidden, false );
} );

t( 'mobile: panel layout, categories → sub-categories, phone back goes back then closes', async () => {
	const w = setup( { edit: false, mobile: true } );
	assert.ok( q( w, '.tk-hd__dlg' ).classList.contains( 'is-m' ) );
	q( w, '.tk-hd__menu-btn' ).click();
	assert.deepEqual( visible( w ), [ 'cats' ] );
	assert.ok( q( w, '.tk-hd__nav' ).classList.contains( 'is-over' ), 'bottom bar stays above the categories panel' );
	q( w, 'button.tk-hd__row[data-cat="0"]' ).click();
	assert.deepEqual( visible( w ), [ 'sub' ] );
	assert.equal( q( w, '.tk-hd__msubs .tk-hd__sub[data-cat="0"]' ).hidden, false );
	assert.equal( w.history.length, 3 );
	w.history.back();
	await tick( 30 );
	assert.deepEqual( visible( w ), [ 'cats' ] );
	w.history.back();
	await tick( 30 );
	assert.equal( q( w, '.tk-hd__dlg' ).hidden, true );
	assert.ok( ! w.document.documentElement.classList.contains( 'tk-hd-lock' ) );
	// باز کردن و بستن با ✕: تاریخچه برمی‌گردد
	q( w, '.tk-hd__nav [data-tk-hd-open="cats"]' ).click();
	q( w, '.tk-hd__dlg-x' ).click();
	await tick( 30 );
	assert.equal( q( w, '.tk-hd__dlg' ).hidden, true );
} );

t( 'mobile: account sheet opens for logged-in users and closes on backdrop', async () => {
	const w = setup( { edit: false, mobile: true, user: true } );
	const btn = q( w, '.tk-hd__muser' );
	btn.click();
	assert.equal( q( w, '.tk-hd__sheet' ).hidden, false );
	assert.equal( btn.getAttribute( 'aria-expanded' ), 'true' );
	q( w, '.tk-hd__sheet .tk-hd__backdrop' ).click();
	await tick( 30 );
	assert.equal( q( w, '.tk-hd__sheet' ).hidden, true );
} );

t( 'editor states open the matching layer with sample content', () => {
	let w = setup( { settings: { editor_state: 'search_results' } } );
	assert.deepEqual( visible( w ), [ 'results', 'recent' ] );
	assert.equal( w.document.querySelectorAll( '.tk-hd__recent-item' ).length, 3 );
	w = setup( { settings: { editor_state: 'search_empty' } } );
	assert.deepEqual( visible( w ), [ 'empty' ] );
	w = setup( { settings: { editor_state: 'search_loading' } } );
	assert.deepEqual( visible( w ), [ 'loading' ] );
	w = setup( { settings: { editor_state: 'mega' } } );
	assert.equal( q( w, '.tk-hd__mega' ).hidden, false );
	w = setup( { settings: { editor_state: 'account' } } );
	assert.equal( q( w, '.tk-hd__acc-pop' ).hidden, false );
	w = setup( { settings: { editor_state: 'm_sub' } } );
	assert.deepEqual( visible( w ), [ 'sub' ] );
	q( w, '#page' ).click();
	assert.equal( q( w, '.tk-hd__dlg' ).hidden, false, 'preview stays open' );
} );

t( 'motion: layers leave with an exit animation, then hide; reopening mid-exit cancels it', async () => {
	const w = setup( { css: '.tk-hd__mega { --tk-hd-out: 60ms; }' } );
	const mega = q( w, '.tk-hd__mega' );
	const btn = q( w, '[data-tk-hd-cats]' );
	btn.click();
	assert.equal( mega.hidden, false );
	assert.ok( mega.classList.contains( 'is-in' ) );
	btn.click();
	assert.equal( mega.hidden, false, 'still visible while leaving' );
	assert.ok( mega.classList.contains( 'is-out' ) );
	btn.click();
	await tick( 90 );
	assert.equal( mega.hidden, false, 'reopened during the exit stays open' );
	assert.ok( ! mega.classList.contains( 'is-out' ) );
	btn.click();
	await tick( 90 );
	assert.equal( mega.hidden, true );
	assert.ok( ! mega.classList.contains( 'is-out' ) );
} );

t( 'motion: removing a recent search collapses the row first, then rewrites history', async () => {
	const w = setup( { css: '.tk-hd__recent-item { --tk-hd-out: 40ms; }', history: [ 'الف', 'ب', 'ج' ] } );
	q( w, '[data-tk-hd-open="search"]' ).click();
	const x = q( w, '.tk-hd__recent-x' );
	x.click();
	assert.ok( x.closest( '.tk-hd__recent-item' ).classList.contains( 'is-leaving' ) );
	assert.equal( JSON.parse( w.localStorage.getItem( 'tekto-search-history' ) ).length, 3, 'not yet' );
	await tick( 160 );
	assert.deepEqual( JSON.parse( w.localStorage.getItem( 'tekto-search-history' ) ), [ 'ب', 'ج' ] );
	assert.equal( w.document.querySelectorAll( '.tk-hd__recent-item' ).length, 2 );
} );

t( 'search: matched words are highlighted (ی/ي and ک/ك are the same letter)', async () => {
	const w = setup( { edit: false, items: [ { id: 1, name: 'مولتي‌متر ديجيتال', url: '/p1', cat: null } ] } );
	q( w, '[data-tk-hd-open="search"]' ).click();
	type( w, 'مولتی دیجیتال' );
	await tick( 300 );
	const marks = [ ...w.document.querySelectorAll( '.tk-hd__res-name mark' ) ].map( ( m ) => m.textContent );
	assert.deepEqual( marks, [ 'مولتي', 'ديجيتال' ] );
	// تایپ بیشتر: نتیجه‌های قبلی کم‌رنگ می‌مانند (بدون پرش به لودینگ)
	type( w, 'مولتی دیجیتال م' );
	assert.ok( q( w, '.tk-hd__dlg' ).classList.contains( 'is-busy' ) );
	assert.deepEqual( visible( w ).slice( 0, 1 ), [ 'results' ] );
} );

t( 'search field: the header text rotates through popular terms, pauses on hover', async () => {
	const w = setup( { edit: false, settings: { search_rotate_ms: 1500 } } );
	Object.defineProperty( w.document, 'hidden', { value: false, configurable: true } ); // jsdom = پس‌زمینه
	const f = q( w, '.tk-hd__field--d .tk-hd__field-text' );
	assert.equal( f.parentNode.getAttribute( 'aria-label' ), 'دنبال چه محصولی می گردی؟', 'stable accessible name' );
	f.parentNode.dispatchEvent( new w.MouseEvent( 'pointerenter' ) );
	await tick( 1600 );
	assert.equal( f.querySelectorAll( '.tk-hd__ph' ).length, 1, 'paused while hovered' );
	f.parentNode.dispatchEvent( new w.MouseEvent( 'pointerleave' ) );
	await tick( 1550 );
	assert.match( f.textContent, /^جستجو برای «.+»$/ );
	const off = setup( { edit: false, settings: { motion: '' } } );
	assert.ok( q( off, '.tk-hd' ).classList.contains( 'tk-hd--still' ) );
	assert.ok( q( off, '.tk-hd__dlg' ).classList.contains( 'tk-hd--still' ), 'portal layers too' );
} );

t( 'search field: hover / focus swaps the text for the click hint, then rolls back', async () => {
	const w = setup( { edit: false, settings: { search_rotate: '' } } );
	const f = q( w, '.tk-hd__field--d .tk-hd__field-text' );
	const btn = f.parentNode;
	const base = f.textContent;
	btn.dispatchEvent( new w.MouseEvent( 'pointerenter' ) );
	const hint = f.querySelector( '.tk-hd__ph.is-hint' );
	assert.ok( hint && hint.classList.contains( 'is-enter' ), 'hint rolls in' );
	assert.equal( hint.textContent, 'برای جستجو کلیک کنید' );
	assert.ok( f.querySelector( '.tk-hd__ph.is-leave' ), 'old text rolls out' );
	await tick( 650 );
	assert.equal( f.textContent, 'برای جستجو کلیک کنید' );
	btn.dispatchEvent( new w.MouseEvent( 'pointerleave' ) );
	await tick( 10 );
	const back = f.querySelector( '.tk-hd__ph.is-enter' );
	assert.ok( back.classList.contains( 'is-back' ), 'returns in the opposite direction' );
	assert.equal( back.textContent, base );
	await tick( 650 );
	assert.equal( f.textContent, base );
	btn.focus();
	assert.equal( f.querySelector( '.tk-hd__ph:not(.is-leave)' ).textContent, 'برای جستجو کلیک کنید', 'keyboard focus too' );
	const none = setup( { edit: false, settings: { search_rotate: '', search_hint: '' } } );
	const g = q( none, '.tk-hd__field--d .tk-hd__field-text' );
	g.parentNode.dispatchEvent( new none.MouseEvent( 'pointerenter' ) );
	assert.equal( g.querySelectorAll( '.tk-hd__ph' ).length, 1, 'empty hint = no swap' );
} );

t( 'template banner: gets the page body typography, not the header one', async () => {
	const w = setup( { edit: false, css: 'body { font-size: 22px; line-height: 31px; color: rgb(1, 2, 3); }' } );
	const old = q( w, '.tk-hd__dlg [data-v="banner"]' );
	const tpl = w.document.createElement( 'div' );
	tpl.className = 'tk-hd__v tk-hd__banner tk-hd__banner--tpl';
	tpl.setAttribute( 'data-v', 'banner' );
	tpl.hidden = true;
	tpl.innerHTML = '<div data-elementor-id="9"><a class="elementor-button" href="#">x</a></div>';
	old.parentNode.replaceChild( tpl, old );
	q( w, '.tk-hd__field--d' ).click();
	await tick( 20 );
	assert.equal( tpl.hidden, false );
	assert.equal( tpl.style.fontSize, '22px' );
	assert.equal( tpl.style.lineHeight, '1.409' );
	assert.equal( tpl.style.color, 'rgb(1, 2, 3)' );
} );

t( 'mobile nav: hides on scroll down, returns on scroll up', async () => {
	const w = setup( { edit: false, mobile: true } );
	const nav = q( w, '.tk-hd__nav' );
	Object.defineProperty( w.document.documentElement, 'scrollHeight', { value: 5000, configurable: true } );
	const scroll = async ( y ) => {
		w.pageYOffset = y;
		w.dispatchEvent( new w.Event( 'scroll' ) );
		await tick( 30 );
	};
	await scroll( 400 );
	assert.ok( nav.classList.contains( 'is-away' ) );
	await scroll( 300 );
	assert.ok( ! nav.classList.contains( 'is-away' ) );
} );

t( 'product bar ✕: same-site previous page → history.back(); direct visit → follows the fallback link', async () => {
	const go = ( referrer, len = 3 ) => {
		const w = setup( { edit: false, mobile: true, page: 'product', referrer, url: 'https://shop.test/product/x/' } );
		w.backs = 0;
		w.history.back = () => {
			w.backs++;
			w.dispatchEvent( new w.PopStateEvent( 'popstate' ) );
		};
		Object.defineProperty( w.history, 'length', { value: len, configurable: true } );
		const a = q( w, '[data-tk-hd-back]' );
		const e = new w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
		a.dispatchEvent( e );
		return { w, a, prevented: e.defaultPrevented };
	};
	let r = go( 'https://shop.test/product-category/mm/' );
	assert.equal( r.prevented, true );
	assert.equal( r.w.backs, 1 );
	assert.ok( r.a.classList.contains( 'is-going' ) );
	r.w.dispatchEvent( new r.w.Event( 'pageshow' ) );
	assert.ok( ! r.a.classList.contains( 'is-going' ), 'bfcache return resets the state' );
	r = go( 'https://google.com/search?q=x' );
	assert.equal( r.prevented, false, 'external referrer → fallback href' );
	assert.equal( r.w.backs, 0 );
	r = go( '' );
	assert.equal( r.prevented, false, 'direct visit → fallback href' );
	r = go( 'https://shop.test/product-category/mm/', 1 );
	assert.equal( r.prevented, false, 'new tab (no history) → fallback href' );
	assert.equal( r.a.getAttribute( 'href' ), 'https://shop.test/shop/' );
} );

t( 'back button «always link» mode never touches history', () => {
	const w = setup( { edit: false, mobile: true, page: 'product', settings: { mb_mode: 'link' }, referrer: 'https://shop.test/product-category/mm/' } );
	w.backs = 0;
	w.history.back = () => w.backs++;
	Object.defineProperty( w.history, 'length', { value: 3, configurable: true } );
	const e = new w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
	q( w, '[data-tk-hd-back]' ).dispatchEvent( e );
	assert.equal( e.defaultPrevented, false );
	assert.equal( w.backs, 0 );
} );

t( 'shop bar: custom field text stays put while the other fields rotate; hover hint still works', async () => {
	const w = setup( { edit: false, mobile: true, page: 'archive', settings: { search_rotate_ms: 1500, ma_text: 'جستجو در {cat}' } } );
	Object.defineProperty( w.document, 'hidden', { value: false, configurable: true } );
	const fixed = q( w, '.tk-hd__bar--archive .tk-hd__field-text' );
	const desk = q( w, '.tk-hd__field--d .tk-hd__field-text' );
	assert.equal( fixed.textContent, 'جستجو در فروشگاه' );
	await tick( 1600 );
	assert.equal( fixed.textContent, 'جستجو در فروشگاه' );
	assert.match( desk.textContent, /^جستجو برای «.+»$/, 'desktop field still rotates' );
	fixed.parentNode.dispatchEvent( new w.MouseEvent( 'pointerenter' ) );
	await tick( 650 );
	assert.equal( fixed.textContent, 'برای جستجو کلیک کنید' );
	fixed.parentNode.dispatchEvent( new w.MouseEvent( 'pointerleave' ) );
	await tick( 650 );
	assert.equal( fixed.textContent, 'جستجو در فروشگاه', 'rolls back to its own text, not a popular term' );
} );

t( 'category-scoped search: suggestions and the results page stay in the category', async () => {
	const w = setup( { edit: false, cfg: ( c ) => ( { ...c, search: { ...c.search, cat: { id: 72, slug: 'mm' } } } ) } );
	q( w, '.tk-hd__field--d' ).click();
	type( w, 'مولتی' );
	await tick( 400 );
	assert.ok( w.fetches.some( ( u ) => /[?&]cat=72(&|$)/.test( u ) ), w.fetches.join( ' ' ) );
	const h = q( w, '.tk-hd' ).tkHd;
	assert.match( h.resultsUrl( 'مولتی' ), /[?&]product_cat=mm$/ );
	const plain = setup( { edit: false } );
	assert.doesNotMatch( q( plain, '.tk-hd' ).tkHd.resultsUrl( 'x' ), /product_cat/ );
} );

t( 'product bar: cart dot follows the cart count; no bottom nav', () => {
	const w = setup( { edit: false, mobile: true, page: 'product' } );
	const dot = q( w, '.tk-hd__dot' );
	assert.equal( dot.hidden, true );
	assert.equal( q( w, '.tk-hd__nav' ), null );
	const paint = ( n ) => q( w, '.tk-hd' ).tkHd.paintCount( n );
	paint( 2 );
	assert.equal( dot.hidden, false );
	assert.equal( dot.textContent, '', 'dot has no number' );
	assert.equal( dot.getAttribute( 'data-n' ), '2' );
	paint( 0 );
	assert.equal( dot.hidden, true );
} );

t( 'bottom nav steps aside while another layer locks the page (filter sheet…), exports its top edge', async () => {
	const w = setup( { edit: false, mobile: true, css: '.tk-hd__nav{display:flex}' } );
	const nav = q( w, '.tk-hd__nav' );
	const html = w.document.documentElement;
	assert.ok( html.classList.contains( 'tk-hd-has-nav' ) );
	assert.ok( /^\d+px$/.test( html.style.getPropertyValue( '--tk-hd-nav-top' ) ) );
	html.style.overflow = 'hidden'; // پنل فیلتر موبایل
	await tick( 5 );
	assert.ok( nav.classList.contains( 'is-yield' ) );
	html.style.overflow = '';
	await tick( 5 );
	assert.ok( ! nav.classList.contains( 'is-yield' ) );
	// لایهٔ خود هدر (منوی دسته‌ها) نوار را لازم دارد
	q( w, '.tk-hd__nav [data-tk-hd-open="cats"]' ).click();
	await tick( 5 );
	assert.ok( html.classList.contains( 'tk-hd-lock' ) );
	assert.ok( ! nav.classList.contains( 'is-yield' ) );
} );

for ( const [ name, fn ] of tests ) {
	await fn();
	n++;
	console.log( 'ok', name );
}
windows.forEach( ( w ) => w.close() );
console.log( n + ' passed' );
