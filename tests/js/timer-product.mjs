/** تست رفتاری تایمر تخفیف محصول:  node tests/js/timer-product.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const state = readFileSync( root + 'assets/js/product-state.js', 'utf8' );
const timer = readFileSync( root + 'assets/js/widgets/product-timer.js', 'utf8' );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

const render = ( php ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	${ php }
` ], { encoding: 'utf8' } ).replace( /<div class="tk-editor-notice">[^<]*<\/div>/g, '' );

function setup( markup, settings = {} ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/product/x/', virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	w.eval( state );
	w.eval( timer );
	w.tektoProductTimer.init();
	const q = ( s ) => w.document.querySelector( s );
	return { w, q, t: q( '.tk-pt' ).tektoTimer };
}

const simple = render( `new WC_Product( 960, [ 'price' => '90', 'regular' => '100', 'sale' => '90', 'sale_to' => time() + 3725 ] ); echo pt_render( [ 'product_source' => 'manual', 'product_id' => '960', 'roll' => '' ] );` );
const variable = render( `pg_fixture(); echo pt_render( [ 'product_source' => 'manual', 'product_id' => '900', 'roll' => '' ], true );` );

const tests = {
	async 'ticks every second from the server clock (device clock off by an hour does not matter)'() {
		const t = setup( simple );
		const num = ( u ) => t.q( `[data-unit="${ u }"] .tk-pt__num` ).textContent;
		assert.equal( num( 'hours' ), '۰۱' );
		assert.equal( num( 'minutes' ), '۰۲' );
		const s0 = num( 'seconds' );
		await wait( 1100 );
		assert.notEqual( num( 'seconds' ), s0, 'a second later' );
		t.t.offset -= 3600 * 1000; // ساعت دستگاه یک ساعت عقب — اختلاف با سرور جبران شده بود؛ این فقط شبیه‌سازی گذر زمان است
		t.t.tick();
		assert.equal( num( 'hours' ), '۰۲', 'time math is relative to the server' );
	},

	async 'end: hide (default) collapses the box'() {
		const t = setup( simple );
		t.t.end = t.t.now() - 1;
		t.t.tick();
		assert.ok( t.q( '.tk-pt' ).classList.contains( 'is-leaving' ) );
		await wait( 400 );
		assert.ok( t.q( '.tk-pt' ).classList.contains( 'is-off' ) );
	},

	async 'variable product: follows the chosen variation; a variation without a sale hides it, one with a sale brings it back'() {
		const t = setup( variable );
		const store = t.w.tektoProduct.get( 900 );
		assert.ok( t.t.end, 'earliest variation sale before choosing' );
		store.selectAll( { attribute_pa_color: 'blue', attribute_size: '2.5' } );
		assert.equal( store.variation.id, 902 );
		assert.equal( t.t.end, null, 'blue has no sale' );
		await wait( 400 );
		assert.ok( t.q( '.tk-pt' ).classList.contains( 'is-off' ) );
		store.selectAll( { attribute_pa_color: 'red', attribute_size: '1.5' } );
		assert.equal( store.variation.id, 901 );
		assert.ok( t.t.end > t.t.now() );
		assert.equal( t.q( '.tk-pt' ).classList.contains( 'is-off' ), false );
		assert.equal( t.q( '[data-unit="days"] .tk-pt__num' ).textContent, '۰۰', 'red ends in one day' );
		assert.equal( t.q( '[data-unit="hours"] .tk-pt__num' ).textContent, '۲۳' );
	},

	async 'split: largest shown unit carries the rest'() {
		const t = setup( simple );
		assert.equal( JSON.stringify( t.w.tektoProductTimer.split( 90061, [ 'hours', 'minutes', 'seconds' ] ) ), JSON.stringify( { hours: 25, minutes: 1, seconds: 1 } ) );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
