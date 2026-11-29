/** تست رفتاری لیست محصولات و هم‌گامی‌اش با سربرگ:  node tests/js/list.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const html = execFileSync( 'php', [ root + 'tests/js/list-fixture.php' ], { encoding: 'utf8' } );
const tick = ( ms = 40 ) => new Promise( ( r ) => setTimeout( r, ms ) );

function page( responses ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ html }</body></html>`, { runScripts: 'outside-only', url: 'https://shop.test/' } );
	const w = dom.window;
	const fetched = [];
	w.fetch = ( url ) => { fetched.push( url ); const r = responses.shift(); return Promise.resolve( { ok: true, json: () => Promise.resolve( r ) } ); };
	w.Element.prototype.scrollIntoView = function () {};
	w.eval( readFileSync( root + 'assets/js/widgets/product-list.js', 'utf8' ) );
	w.eval( readFileSync( root + 'assets/js/widgets/section-header.js', 'utf8' ) );
	w.tektoProductList.init();
	w.tektoSectionHeader.init();
	const loaded = [];
	w.document.addEventListener( 'tekto:sync-loaded', ( e ) => loaded.push( e.detail.count ) );
	return { w, fetched, loaded, q: ( s ) => w.document.querySelector( s ), all: ( s ) => [ ...w.document.querySelectorAll( s ) ] };
}

const tests = {
	async 'a header tab reloads the list; view-all stays last'() {
		const css = '<link rel="stylesheet" id="local-31-css" href="https://shop.test/local-31.css">';
		const t = page( [ { html: '<div class="tk-pl__item">X</div><div class="tk-pl__item">Y</div>', count: 2, styles: css } ] );
		t.all( '.tk-sh__option' )[ 1 ].click();
		await tick();
		const url = new URL( t.fetched[ 0 ] );
		assert.equal( url.searchParams.get( 'element_id' ), 'l1' );
		assert.deepEqual( url.searchParams.getAll( 'categories[]' ), [ '10' ] );
		const cells = t.all( '.tk-pl__grid > *' ).map( ( n ) => n.className );
		assert.deepEqual( cells, [ 'tk-pl__item', 'tk-pl__item', 'tk-pl__more' ] );
		assert.equal( t.all( '.tk-pl__item' ).map( ( n ) => n.textContent ).join( '' ), 'XY' );
		assert.deepEqual( t.loaded, [ 2 ] );
		assert.ok( ! t.q( '.tk-sh__options' ).classList.contains( 'is-busy' ), 'header stops waiting' );
		assert.ok( t.q( 'head #local-31-css' ), 'atomic stylesheet added' );
	},

	async 'empty result shows the message and keeps view-all'() {
		const t = page( [ { html: '', count: 0 } ] );
		t.all( '.tk-sh__option' )[ 2 ].click();
		await tick();
		assert.equal( t.all( '.tk-pl__item' ).length, 0 );
		assert.equal( t.q( '.tk-pl__empty' ).hidden, false );
		assert.ok( t.q( '.tk-pl__more' ) );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
