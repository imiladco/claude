/** تست رفتاری «نتیجهٔ سفارش» روی مارکاپ واقعی سرور:  node tests/js/order-result.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const js = readFileSync( root + 'assets/js/widgets/order-result.js', 'utf8' );

function markup( settings ) {
	return execFileSync( 'php', [ '-r', `
		require '${ root }tests/bootstrap.php';
		foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
		wp_reset_test_state(); echo or_render( json_decode( '${ JSON.stringify( settings ) }', true ) );
	` ], { encoding: 'utf8' } );
}

function setup( settings = {}, mobile = false ) {
	const dom = new JSDOM( `<body>${ markup( settings ) }</body>`, { runScripts: 'outside-only', url: 'https://shop.test/result/' } );
	const w = dom.window;
	w.matchMedia = ( q ) => ( { matches: mobile && q.includes( 'max-width' ) } );
	w.printed = 0;
	w.print = () => { w.printed++; assert.ok( w.document.body.classList.contains( 'tk-or-printing' ) ); assert.ok( w.document.querySelector( '.tk-or' ).classList.contains( 'tk-or-print-target' ) ); };
	w.eval( js );
	w.tektoOrderResult.init();
	return w;
}

let n = 0;
const t = ( name, fn ) => { fn(); n++; console.log( 'ok', name ); };

t( 'fold toggles open/closed and keeps aria-expanded in sync', () => {
	const w = setup();
	const fold = w.document.querySelector( '.tk-or__items' );
	const head = fold.querySelector( '.tk-or__fold-head' );
	assert.equal( head.getAttribute( 'aria-expanded' ), 'true' );
	head.click();
	assert.ok( fold.classList.contains( 'is-touched' ) );
	assert.ok( ! fold.classList.contains( 'is-open' ) );
	assert.equal( head.getAttribute( 'aria-expanded' ), 'false' );
	head.querySelector( '.tk-or__fold-title' ).click();
	assert.ok( fold.classList.contains( 'is-open' ) );
	assert.equal( head.getAttribute( 'aria-expanded' ), 'true' );
} );

t( 'mobile initial state comes from the mobile setting', () => {
	const w = setup( { items_open: 'yes', items_open_mobile: 'no' }, true );
	const fold = w.document.querySelector( '.tk-or__items' );
	assert.equal( fold.querySelector( '.tk-or__fold-head' ).getAttribute( 'aria-expanded' ), 'false' );
	fold.querySelector( '.tk-or__fold-head' ).click();
	assert.ok( fold.classList.contains( 'is-open' ), 'first click on mobile opens it' );
} );

t( 'invoice button prints only the widget and cleans up after', () => {
	const w = setup();
	w.document.querySelector( '[data-tk-or-print]' ).click();
	assert.equal( w.printed, 1 );
	w.dispatchEvent( new w.Event( 'afterprint' ) );
	assert.ok( ! w.document.body.classList.contains( 'tk-or-printing' ) );
	assert.ok( ! w.document.querySelector( '.tk-or' ).classList.contains( 'tk-or-print-target' ) );
} );

t( 'init is idempotent (Elementor re-renders)', () => {
	const w = setup();
	w.tektoOrderResult.init();
	w.document.querySelector( '[data-tk-or-print]' ).click();
	assert.equal( w.printed, 1, 'one handler only' );
} );

t( 'non-foldable section has no button', () => {
	const w = setup( { ship_fold: '' } );
	assert.equal( w.document.querySelector( '.tk-or__ship button' ), null );
} );

console.log( `${ n } passed` );
