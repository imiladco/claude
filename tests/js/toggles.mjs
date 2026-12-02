/** تست رفتاری سوییچ‌های فیلتر و تعداد کالا:  node tests/js/toggles.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const loop = readFileSync( root + 'assets/js/widgets/loop.js', 'utf8' );
const toggles = readFileSync( root + 'assets/js/widgets/list-toggles.js', 'utf8' );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const flush = async () => { for ( let i = 0; i < 8; i++ ) { await wait( 0 ); } };

// مارکاپ واقعی سرور با هر نشانی (همان پارامترها → همان حالت سوییچ‌ها و تعداد)
const render = ( get, found ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	lt_fixture( ${ found } );
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	$_GET = json_decode( '${ JSON.stringify( get ) }', true );
	echo lt_render();
` ], { encoding: 'utf8' } );

const page = ( widget, items ) => `<html><body><div class="elementor-element elementor-widget" data-id="lt1">${ widget }</div><div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1">${ items }</div></body></html>`;

function setup( url = 'https://shop.test/shop/page/2/?orderby=price', responses = {} ) {
	const get = Object.fromEntries( new URL( url ).searchParams );
	const html = page( render( get, 120 ), '<div class="jet-listing-grid__item">a</div>' );
	const dom = new JSDOM( html, { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const calls = [];
	w.fetch = ( u ) => {
		calls.push( u );
		const g = Object.fromEntries( new URL( u ).searchParams );
		const body = responses[ u ] || page( render( g, g.pf_stock ? 80 : 120 ), '<div class="jet-listing-grid__item">b</div>' );
		return Promise.resolve( { ok: true, text: () => Promise.resolve( body ) } );
	};
	w.scrollTo = () => {};
	w.eval( loop );
	w.eval( toggles );
	w.tektoListToggles.init();
	const q = ( s ) => w.document.querySelector( s );
	const flip = ( key ) => q( `.tk-lt__toggle[data-key="${ key }"] .tk-lt__input` ).click();
	return { w, q, calls, flip };
}

const tests = {
	async 'a switch filters the list at once (page 1, other params kept); count and switch come back from the server'() {
		const t = setup();
		assert.ok( t.q( 'form.tk-lt' ).classList.contains( 'is-js' ) );
		t.flip( 'stock' );
		assert.ok( t.q( '.tk-lt__toggle[data-key="stock"]' ).classList.contains( 'is-on' ), 'switch moves before the answer' );
		await flush();
		const u = new URL( t.calls[ 0 ] );
		assert.equal( u.pathname, '/shop/' );
		assert.equal( u.searchParams.get( 'pf_stock' ), '1' );
		assert.equal( u.searchParams.get( 'orderby' ), 'price' );
		assert.equal( t.q( '.tk-lt__num' ).textContent, '۸۰', 'count of the filtered list' );
		assert.ok( t.q( '.tk-lt__toggle[data-key="stock"] .tk-lt__input' ).checked );
		assert.ok( t.w.location.search.includes( 'pf_stock=1' ), 'URL pushed' );
		assert.ok( t.q( 'form.tk-lt' ).tektoToggles, 'new widget is live' );
	},

	async 'the clicked switch is not replaced (its animation runs to the end); only the count updates'() {
		const t = setup( 'https://shop.test/shop/' );
		const label = t.q( '.tk-lt__toggle[data-key="stock"]' );
		label.querySelector( '.tk-lt__input' ).click();
		assert.ok( label.classList.contains( 'is-anim' ), 'animation class' );
		await flush();
		assert.equal( t.q( '.tk-lt__toggle[data-key="stock"]' ), label, 'same element: nothing cut off mid-animation' );
		assert.equal( t.q( '.tk-lt__num' ).textContent, '۸۰', 'count from the server' );
		assert.ok( t.q( '.tk-lt__count' ).classList.contains( 'is-updated' ) );
		assert.ok( t.q( 'form.tk-lt input[type="hidden"][name="pf_stock"]' ) === null );
	},

	async 'switching off removes the param'() {
		const t = setup( 'https://shop.test/shop/?pf_stock=1' );
		assert.ok( t.q( '.tk-lt__toggle[data-key="stock"] .tk-lt__input' ).checked );
		t.flip( 'stock' );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.has( 'pf_stock' ), false );
	},

	async 'free shipping adds its class to the param, keeping other choices of the same param'() {
		const t = setup( 'https://shop.test/shop/?pf_ship=51' );
		t.flip( 'free' );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'pf_ship' ), '51,50' );
		t.flip( 'free' );
		await flush();
		assert.equal( new URL( t.calls[ 1 ] ).searchParams.get( 'pf_ship' ), '51' );
	},

	async 'two quick clicks: the second builds on the first (nothing lost while waiting)'() {
		const t = setup( 'https://shop.test/shop/' );
		let release;
		const slow = new Promise( ( r ) => { release = r; } );
		const fetch = t.w.fetch;
		t.w.fetch = ( u, o ) => ( t.calls.length ? fetch( u, o ) : ( t.calls.push( u ), slow.then( () => ( { ok: true, text: () => Promise.resolve( '' ) } ) ) ) );
		t.flip( 'stock' );
		t.flip( 'free' );
		await flush();
		const second = new URL( t.calls[ 1 ] );
		assert.equal( second.searchParams.get( 'pf_stock' ), '1', 'first switch kept' );
		assert.equal( second.searchParams.get( 'pf_ship' ), '50' );
		release();
	},

	async 'keyboard focus stays on the same switch after the refresh'() {
		const t = setup( 'https://shop.test/shop/' );
		const input = t.q( '.tk-lt__toggle[data-key="stock"] .tk-lt__input' );
		input.focus();
		input.click();
		await flush();
		assert.equal( t.w.document.activeElement, t.q( '.tk-lt__toggle[data-key="stock"] .tk-lt__input' ) );
		// پاسخ با وضعیت متفاوت (مثلاً سوییچ دیگری در سرور خاموش شد): کل ویجت عوض می‌شود و فوکوس می‌ماند
		const t2 = setup( 'https://shop.test/shop/' );
		const i2 = t2.q( '.tk-lt__toggle[data-key="stock"] .tk-lt__input' );
		t2.w.fetch = ( u ) => Promise.resolve( { ok: true, text: () => Promise.resolve( page( render( { pf_stock: '1', pf_ship: '50' }, 80 ), '<div class="jet-listing-grid__item">c</div>' ) ) } );
		i2.focus();
		i2.click();
		await flush();
		assert.notEqual( t2.q( '.tk-lt__toggle[data-key="stock"] .tk-lt__input' ), i2, 'replaced when the states differ' );
		assert.ok( t2.q( '.tk-lt__toggle[data-key="free"] .tk-lt__input' ).checked );
		assert.equal( t2.w.document.activeElement, t2.q( '.tk-lt__toggle[data-key="stock"] .tk-lt__input' ) );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
