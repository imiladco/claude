/** تست رفتاری جستجوی محصول + همگام‌سازی با فهرست:  node tests/js/search.mjs */
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const loop = readFileSync( root + 'assets/js/widgets/loop.js', 'utf8' );
const search = readFileSync( root + 'assets/js/widgets/product-search.js', 'utf8' );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const flush = async () => { for ( let i = 0; i < 8; i++ ) { await wait( 0 ); } };

const form = ( id, value, status = '' ) => `<div class="elementor-element elementor-widget elementor-widget-tekto-product-search" data-id="${ id }"><form class="tk-ps tk-ps--morph${ value ? ' has-value' : '' }" role="search" action="https://shop.test/product-category/m/" data-tk-ps='{"query":"archive","sync":true,"live":true,"min":2,"delay":60,"param":"keyword"}' data-tk-sync="archive"><input class="tk-ps__input" name="keyword" value="${ value }"><span class="tk-ps__slot"><button type="submit" class="tk-ps__btn tk-ps__submit">s</button><button type="button" class="tk-ps__btn tk-ps__clear">x</button><span class="tk-ps__busy"></span></span><span class="tk-ps__status" role="status">${ status }</span></form></div>`;
const grid = ( items ) => `<div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1">${ items.map( ( t ) => `<div class="jet-listing-grid__item"><a href="/p/${ t }">${ t }</a></div>` ).join( '' ) }</div>`;
const nav = ( key ) => `<div class="elementor-element elementor-widget" data-id="pg"><nav class="tk-pg" data-tk-loop='{"query":"${ key }","ajax":true}'><a class="tk-pg__item" href="/2">2</a></nav></div>`;

const ITEMS = [ 'مولتی‌متر فلوک', 'مولتی‌متر یونیتی', 'کلمپ فلوک' ];
function serverPage( url ) {
	const u = new URL( url );
	const k = u.searchParams.get( 'keyword' ) || '';
	const found = ITEMS.filter( ( t ) => ! k || k.split( ' ' ).every( ( w ) => t.replace( '‌', '' ).includes( w ) ) );
	return `<html><head><title>t</title></head><body>${ form( 's1', k, k ? found.length + ' نتیجه' : '' ) }${ grid( found ) }${ nav( 'archive' ) }${ form( 's2', k ) }</body></html>`;
}

function setup( url = 'https://shop.test/product-category/m/page/3/?orderby=price&min_price=100' ) {
	const dom = new JSDOM( serverPage( url ), { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const calls = [];
	w.fetch = ( u, init ) => {
		calls.push( u );
		return new Promise( ( res, rej ) => {
			const t = setTimeout( () => res( { ok: true, text: () => Promise.resolve( serverPage( u ) ) } ), 5 );
			if ( init && init.signal ) {
				init.signal.addEventListener( 'abort', () => { clearTimeout( t ); const e = new Error( 'aborted' ); e.name = 'AbortError'; rej( e ); } );
			}
		} );
	};
	w.scrollTo = () => {};
	w.eval( loop );
	w.eval( search );
	w.tektoProductSearch.init();
	const q = ( s ) => w.document.querySelector( s );
	const type = ( text ) => {
		const input = q( '[data-id="s1"] .tk-ps__input' );
		input.focus();
		input.value = text;
		input.dispatchEvent( new w.Event( 'input', { bubbles: true } ) );
		return input;
	};
	return { w, q, calls, type };
}

const tests = {
	async 'typing: one request after the pause, page reset, other filters kept (AND)'() {
		const t = setup();
		t.type( 'م' );
		t.type( 'مو' );
		t.type( 'فلوک' );
		await wait( 30 );
		assert.equal( t.calls.length, 0, 'waits for the pause' );
		await wait( 80 );
		await flush();
		assert.equal( t.calls.length, 1 );
		const u = new URL( t.calls[ 0 ] );
		assert.equal( u.pathname, '/product-category/m/', 'page/3 removed' );
		assert.equal( u.searchParams.get( 'keyword' ), 'فلوک' );
		assert.equal( u.searchParams.get( 'orderby' ), 'price' );
		assert.equal( u.searchParams.get( 'min_price' ), '100' );
		assert.deepEqual( [ ...t.w.document.querySelectorAll( '.jet-listing-grid__item' ) ].map( ( e ) => e.textContent ), [ 'مولتی‌متر فلوک', 'کلمپ فلوک' ] );
		assert.equal( t.w.location.search.includes( 'keyword=' ), true, 'URL updated (replace)' );
	},

	async 'focus and caret stay; the other copy of the search is updated'() {
		const t = setup();
		const input = t.type( 'فلوک' );
		await wait( 120 );
		await flush();
		assert.equal( t.q( '[data-id="s1"] .tk-ps__input' ), input, 'the input being typed in is never replaced' );
		assert.equal( t.w.document.activeElement, input );
		assert.equal( t.q( '[data-id="s1"] .tk-ps__status' ).textContent, '2 نتیجه', 'status copied from the response' );
		assert.equal( t.q( '[data-id="s2"] .tk-ps__input' ).value, 'فلوک', 'second search widget synced' );
	},

	async 'fast typing: earlier request aborted, only the last result is shown'() {
		const t = setup();
		t.type( 'مولتی' );
		await wait( 70 );
		t.type( 'کلمپ' );
		await wait( 120 );
		await flush();
		assert.equal( t.calls.length, 2 );
		assert.deepEqual( [ ...t.w.document.querySelectorAll( '.jet-listing-grid__item' ) ].map( ( e ) => e.textContent ), [ 'کلمپ فلوک' ] );
	},

	async 'min chars; Enter is immediate; same value is not fetched again'() {
		const t = setup();
		t.type( 'ک' );
		await wait( 120 );
		assert.equal( t.calls.length, 0, 'one letter: waits' );
		t.q( '[data-id="s1"] form' ).dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.equal( t.calls.length, 1, 'Enter searches even with one letter' );
		await wait( 20 );
		await flush();
		t.q( '[data-id="s1"] form' ).dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.equal( t.calls.length, 1, 'same value as the URL: nothing to do' );
	},

	async 'IME composition: waits for the end of composing'() {
		const t = setup();
		const input = t.q( '[data-id="s1"] .tk-ps__input' );
		input.dispatchEvent( new t.w.Event( 'compositionstart' ) );
		input.value = 'فلو';
		input.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		await wait( 120 );
		assert.equal( t.calls.length, 0 );
		input.value = 'فلوک';
		input.dispatchEvent( new t.w.Event( 'compositionend' ) );
		await wait( 120 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'keyword' ), 'فلوک' );
	},

	async 'clear button and Escape remove the keyword and show everything'() {
		const t = setup( 'https://shop.test/product-category/m/?keyword=%D9%81%D9%84%D9%88%DA%A9' );
		assert.ok( t.q( '[data-id="s1"] form' ).classList.contains( 'has-value' ), 'clear icon state' );
		t.q( '[data-id="s1"] .tk-ps__clear' ).click();
		await flush();
		await wait( 20 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.has( 'keyword' ), false );
		assert.equal( t.w.document.querySelectorAll( '.jet-listing-grid__item' ).length, 3 );
		assert.equal( t.q( '[data-id="s1"] form' ).classList.contains( 'has-value' ), false, 'back to the search icon' );
	},

	async 'unknown list widget below the search: found by what changed, not a widget above'() {
		const odd = ( items ) => `<div class="elementor-element elementor-widget elementor-widget-my-cards" data-id="g7">${ items.map( ( t ) => `<a href="/p/${ t }">${ t }</a>` ).join( '' ) }</div>`;
		const banner = ( k ) => `<div class="elementor-element elementor-widget elementor-widget-text" data-id="b1"><a href="/x">x</a><a href="/y?${ k }">y</a></div>`;
		const page2 = ( url ) => {
			const k = new URL( url ).searchParams.get( 'keyword' ) || '';
			const found = ITEMS.filter( ( t ) => ! k || t.includes( k ) );
			return `<html><body>${ banner( k ) }${ form( 's1', k ) }${ odd( found ) }</body></html>`;
		};
		const url = 'https://shop.test/shop/';
		const dom = new JSDOM( page2( url ), { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
		const w = dom.window;
		w.fetch = ( u ) => Promise.resolve( { ok: true, text: () => Promise.resolve( page2( u ) ) } );
		w.scrollTo = () => {};
		w.eval( loop );
		w.eval( search );
		w.tektoProductSearch.init();
		const input = w.document.querySelector( '.tk-ps__input' );
		input.value = 'کلمپ';
		w.document.querySelector( 'form' ).dispatchEvent( new w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.deepEqual( [ ...w.document.querySelectorAll( '[data-id="g7"] a' ) ].map( ( a ) => a.textContent ), [ 'کلمپ فلوک' ] );
	},

	async 'pagination after a search keeps the keyword (server links), no full reload'() {
		const t = setup();
		t.type( 'فلوک' );
		await wait( 120 );
		await flush();
		assert.ok( t.w.location.href.includes( 'keyword=' ) );
		assert.equal( t.w.document.querySelectorAll( '.tk-pg' ).length, 1 );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
