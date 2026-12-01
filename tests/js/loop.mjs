/** تست رفتاری loop.js: صفحه‌بندی بی‌رفرش روی Loop Grid و Listing Grid جت‌انجین:  node tests/js/loop.mjs */
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/loop.js', 'utf8' );
const flush = async () => { for ( let i = 0; i < 6; i++ ) { await new Promise( ( r ) => setTimeout( r, 0 ) ); } };

const nav = ( key, page ) => `<div class="elementor-element" data-id="pg1"><nav class="tk-pg" data-tk-loop='{"query":"${ key }","ajax":true}'><a class="tk-pg__item" href="https://shop.test/shop/page/${ page + 1 }/">${ page + 1 }</a><span aria-current="page">${ page }</span></nav></div>`;
const page = ( grid, key, n ) => `<html><head><title>فروشگاه - صفحه ${ n }</title><link rel="stylesheet" href="https://shop.test/css/page-${ n }.css"><style id="tk-dyn-${ n }">.x{}</style></head><body>${ grid( n ) }${ nav( key, n ) }</body></html>`;

function setup( grid, key ) {
	const vc = new ( require( 'jsdom' ).VirtualConsole )();
	const dom = new JSDOM( page( grid, key, 1 ), { virtualConsole: vc, runScripts: 'dangerously', pretendToBeVisual: true, url: 'https://shop.test/shop/' } );
	const w = dom.window;
	const calls = [];
	w.fetch = ( url ) => {
		calls.push( url );
		const n = +/page\/(\d+)/.exec( url )[ 1 ];
		return Promise.resolve( { ok: true, text: () => Promise.resolve( page( grid, key, n ) ) } );
	};
	w.scrollTo = () => {};
	w.eval( src );
	return { w, calls, q: ( s ) => w.document.querySelector( s ) };
}

const jetGrid = ( n ) => `<div class="elementor-element elementor-widget-jet-listing-grid" data-id="g1"><div class="jet-listing-grid__item">product page ${ n }</div><script>window.tkRan = (window.tkRan || 0) + 1;</script><script type="application/json">{"a":1}</script></div>`;
// کارت محصول با Listing Grid برند داخلش (همان data-id در هر کارت)
const nestedGrid = ( n ) => `<div class="elementor-element elementor-widget-jet-listing-grid" data-id="g1"><div class="jet-listing-grid"><div class="jet-listing-grid__item">product page ${ n }<div class="elementor-element elementor-widget-jet-listing-grid" data-id="brand"><div class="jet-listing-grid__item">brand</div></div></div><div class="jet-listing-grid__item">second ${ n }<div class="elementor-element elementor-widget-jet-listing-grid" data-id="brand"><div class="jet-listing-grid__item">brand</div></div></div></div></div>`;
const loopGrid = ( n ) => `<div class="elementor-element elementor-widget-loop-grid" data-id="g1"><div class="e-loop-item">post page ${ n }</div></div>`;

const tests = {
	async 'JetEngine Listing Grid (shop archive): swaps grid and pagination, pushes URL'() {
		const t = setup( jetGrid, 'archive' );
		let count = -1;
		t.w.document.addEventListener( 'tekto:sync-loaded', ( e ) => { count = e.detail.count; } );
		const ranBefore = t.w.tkRan || 0;
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( t.calls[ 0 ], 'https://shop.test/shop/page/2/' );
		assert.equal( t.q( '.jet-listing-grid__item' ).textContent, 'product page 2' );
		assert.equal( t.q( '[aria-current="page"]' ).textContent, '2' );
		assert.equal( t.w.location.href, 'https://shop.test/shop/page/2/' );
		assert.equal( count, 1, 'item count for future “N products found”' );
		assert.ok( t.q( 'link[href="https://shop.test/css/page-2.css"]' ), 'missing stylesheet of page 2 adopted' );
		assert.ok( t.q( '#tk-dyn-2' ), 'missing inline style adopted' );
		assert.equal( t.w.tkRan - ranBefore, 1, 'inline script inside the new list ran once' );
		assert.equal( t.w.document.title, 'فروشگاه - صفحه 2' );
		assert.equal( t.w.document.activeElement, t.q( '[data-id="g1"]' ), 'focus moved to the list' );
	},

	async 'hover prefetches; click reuses the same request'() {
		const t = setup( jetGrid, 'archive' );
		t.q( '.tk-pg a' ).dispatchEvent( new t.w.Event( 'pointerover', { bubbles: true } ) );
		t.q( '.tk-pg a' ).dispatchEvent( new t.w.Event( 'pointerover', { bubbles: true } ) );
		assert.equal( t.calls.length, 1 );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( t.calls.length, 1, 'no second request' );
		assert.equal( t.q( '.jet-listing-grid__item' ).textContent, 'product page 2' );
	},

	async 'nested listing inside cards: the main list is swapped, not the last inner one'() {
		const t = setup( nestedGrid, 'archive' );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( t.calls.length, 1 );
		assert.match( t.q( '[data-id="g1"]' ).textContent, /product page 2/ );
		assert.equal( t.w.document.querySelectorAll( '[data-id="g1"]' ).length, 1 );
		assert.equal( t.w.document.querySelectorAll( '[data-id="brand"]' ).length, 2 );
	},

	async 'link-hijacking scripts (page transitions) do not get the click'() {
		const t = setup( jetGrid, 'archive' );
		let hijacked = false;
		t.w.document.addEventListener( 'click', () => { hijacked = true; } );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( hijacked, false );
		assert.equal( t.q( '.jet-listing-grid__item' ).textContent, 'product page 2' );
	},

	async 'unknown list widget: found by its content'() {
		const custom = ( n ) => `<div class="elementor-element elementor-widget-some-shop" data-id="g1"><ul class="products"><li class="product">p${ n }</li></ul></div>`;
		const t = setup( custom, 'archive' );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( t.q( 'li.product' ).textContent, 'p2' );
	},

	async 'unknown widget and markup: the widget whose content changed on the next page'() {
		const menu = '<div class="elementor-element elementor-widget elementor-widget-nav-menu" data-id="m1"><a href="/a">a</a><a href="/b">b</a></div>';
		const odd = ( n ) => menu + `<div class="elementor-element elementor-widget elementor-widget-my-shop-grid" data-id="g9"><div class="cards"><a href="/p${ n }">p${ n }</a><a href="/q${ n }">q${ n }</a></div></div>`;
		const t = setup( odd, 'archive' );
		const menuNode = t.q( '[data-id="m1"]' );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( t.q( '.cards a' ).textContent, 'p2' );
		assert.equal( t.q( '[data-id="m1"]' ), menuNode, 'unchanged widgets untouched' );
		assert.equal( t.calls.length, 1 );
	},

	async 'no list on the page: full load with the reason in the console'() {
		const t = setup( () => '<div class="elementor-element elementor-widget elementor-widget-heading" data-id="x">نه فهرست</div>', 'archive' );
		const warns = [];
		t.w.console.warn = ( m ) => warns.push( String( m ) );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.match( warns[ 0 ] || '', /پیدا نشد/ );
		assert.match( warns[ 0 ] || '', /elementor-widget-heading/, 'lists the page widgets for diagnosis' );
	},

	async 'Loop Grid still works'() {
		const t = setup( loopGrid, 'tekto_blog' );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( t.q( '.e-loop-item' ).textContent, 'post page 2' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
