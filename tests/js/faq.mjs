/** تست رفتاری «سوالات متداول»:  node tests/js/faq.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const js = readFileSync( root + 'assets/js/widgets/product-faq.js', 'utf8' );
const render = ( s ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state(); faq_fixture();
	echo faq_render( ${ s } );
` ], { encoding: 'utf8' } );

function setup( markup, speed = '1ms' ) {
	const dom = new JSDOM( `<html dir="rtl"><body><style>.tk-faq{--tk-faq-speed:${ speed }}</style>${ markup }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, virtualConsole: new VirtualConsole() } );
	dom.window.eval( js );
	dom.window.tektoFaq.init();
	return { w: dom.window, items: [ ...dom.window.document.querySelectorAll( '.tk-faq__item' ) ] };
}
const tick = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

const single = render( `[ 'product_source' => 'manual', 'product_id' => '970', 'fixed' => [ [ 'question' => 'ثابت؟', 'answer' => 'بله' ] ] ]` );
const multi = render( `[ 'product_source' => 'manual', 'product_id' => '970', 'single' => '' ]` );

const tests = {
	async 'accordion: opening one closes the open one; native name group removed (animated instead)'() {
		const t = setup( single, '40ms' );
		assert.equal( t.items[ 0 ].hasAttribute( 'name' ), false );
		assert.equal( t.items[ 0 ].open, true );
		t.items[ 2 ].querySelector( 'summary' ).click();
		assert.equal( t.items[ 2 ].open, true );
		assert.ok( t.items[ 0 ].classList.contains( 'is-closing' ), 'closing look right away' );
		await tick( 90 );
		assert.equal( t.items[ 0 ].open, false );
		assert.equal( t.items[ 0 ].classList.contains( 'is-closing' ), false );
		assert.equal( t.items[ 2 ].querySelector( '.tk-faq__a' ).style.height, '' );
	},
	async 'click again closes; multiple mode keeps others open'() {
		const t = setup( multi );
		t.items[ 1 ].querySelector( 'summary' ).click();
		await tick( 50 );
		assert.equal( t.items[ 0 ].open, true );
		assert.equal( t.items[ 1 ].open, true );
		t.items[ 1 ].querySelector( 'summary' ).click();
		await tick( 50 );
		assert.equal( t.items[ 1 ].open, false );
	},
};
let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try {
		await fn();
		console.log( 'ok  ', name );
	} catch ( e ) {
		failed++;
		console.log( 'FAIL', name, '\n', e.message );
	}
}
console.log( failed ? `${ failed } failed` : 'all passed' );
process.exit( failed ? 1 : 0 );
