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
const page = ( grid, key, n ) => `<html><body>${ grid( n ) }${ nav( key, n ) }</body></html>`;

function setup( grid, key ) {
	const dom = new JSDOM( page( grid, key, 1 ), { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/shop/' } );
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

const jetGrid = ( n ) => `<div class="elementor-element elementor-widget-jet-listing-grid" data-id="g1"><div class="jet-listing-grid__item">product page ${ n }</div></div>`;
const loopGrid = ( n ) => `<div class="elementor-element elementor-widget-loop-grid" data-id="g1"><div class="e-loop-item">post page ${ n }</div></div>`;

const tests = {
	async 'JetEngine Listing Grid (shop archive): swaps grid and pagination, pushes URL'() {
		const t = setup( jetGrid, 'archive' );
		let count = -1;
		t.w.document.addEventListener( 'tekto:sync-loaded', ( e ) => { count = e.detail.count; } );
		t.q( '.tk-pg a' ).click();
		await flush();
		assert.equal( t.calls[ 0 ], 'https://shop.test/shop/page/2/' );
		assert.equal( t.q( '.jet-listing-grid__item' ).textContent, 'product page 2' );
		assert.equal( t.q( '[aria-current="page"]' ).textContent, '2' );
		assert.equal( t.w.location.href, 'https://shop.test/shop/page/2/' );
		assert.equal( count, 1, 'item count for future “N products found”' );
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
