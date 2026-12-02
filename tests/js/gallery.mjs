/** تست رفتاری گالری محصول و وضعیت مشترک محصول:  node tests/js/gallery.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const jquery = readFileSync( require.resolve( 'jquery' ), 'utf8' );
const state = readFileSync( root + 'assets/js/product-state.js', 'utf8' );
const gallery = readFileSync( root + 'assets/js/widgets/product-gallery.js', 'utf8' );

const markup = execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	pg_fixture();
	echo pg_render( [ 'product_source' => 'manual', 'product_id' => '900' ], true );
` ], { encoding: 'utf8' } );

// فرم متغیر خود ووکامرس (قالب/افزونه) در همان صفحه
const wcForm = '<form class="variations_form" data-product_id="900"><select name="attribute_pa_color"><option value="">-</option><option value="red">red</option><option value="blue">blue</option><option value="green">green</option></select><select name="attribute_size"><option value="">-</option><option value="1.5">1.5</option><option value="2.5">2.5</option></select></form>';

function setup( url = 'https://shop.test/product/900/', form = false ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup }${ form ? wcForm : '' }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	w.eval( jquery );
	w.eval( state );
	w.eval( gallery );
	w.tektoProductGallery.init();
	const q = ( s ) => w.document.querySelector( s );
	const qa = ( s ) => [ ...w.document.querySelectorAll( s ) ];
	const g = q( '.tk-gl' ).tektoGallery;
	return { w, q, qa, g };
}

const tests = {
	async 'arrows, thumbs and dots move together; RTL track; loop'() {
		const t = setup();
		assert.equal( t.g.rtl, true );
		t.q( '.tk-gl__arrow--next' ).click();
		assert.equal( t.g.index, 1 );
		assert.equal( t.q( '.tk-gl__track' ).style.transform, 'translate3d(100%,0,0)', 'RTL: next slide comes from the left' );
		assert.ok( t.qa( '.tk-gl__thumb' )[ 1 ].classList.contains( 'is-active' ) );
		assert.ok( t.qa( '.tk-gl__dot' )[ 1 ].classList.contains( 'is-active' ) );
		assert.deepEqual( t.qa( '.tk-gl__dot' ).map( ( d ) => d.getAttribute( 'data-d' ) ), [ '1', '0', '1' ], 'dynamic dots by distance' );
		assert.equal( t.qa( '.tk-gl__slide' )[ 0 ].getAttribute( 'aria-hidden' ), 'true' );
		t.qa( '.tk-gl__thumb' )[ 2 ].click();
		assert.equal( t.g.index, 2 );
		t.q( '.tk-gl__tarrow--next' ).click();
		assert.equal( t.g.index, 0, 'loops to the first' );
		t.qa( '.tk-gl__dot' )[ 2 ].click();
		assert.equal( t.g.index, 2 );
	},

	async 'keyboard: in RTL ← is next'() {
		const t = setup();
		const key = ( k ) => t.q( '.tk-gl__stage' ).dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: k, bubbles: true } ) );
		key( 'ArrowLeft' );
		assert.equal( t.g.index, 1 );
		key( 'ArrowRight' );
		assert.equal( t.g.index, 0 );
		key( 'End' );
		assert.equal( t.g.index, 2 );
	},

	async 'shared state: default variation (blue) from the product; its image is in the gallery → jumps to it'() {
		const t = setup();
		const s = t.w.tektoProduct.get( 900 );
		assert.equal( s.attributes.attribute_pa_color, 'blue' );
		assert.equal( s.variation, null, 'size not chosen yet' );
		s.select( 'attribute_size', '2.5', 'test' );
		assert.equal( s.variation.id, 902 );
		assert.equal( t.g.index, 1, 'image 11 is slide 2' );
		assert.ok( t.w.location.search.includes( 'attribute_pa_color=blue' ), 'selection kept in the URL' );
	},

	async 'variation image not in the gallery takes the first slide; clearing brings the original back'() {
		const t = setup();
		const s = t.w.tektoProduct.get( 900 );
		t.qa( '.tk-gl__thumb' )[ 2 ].click();
		s.selectAll( { attribute_pa_color: 'red', attribute_size: '' }, 'test' );
		assert.equal( s.variation, null, 'like WooCommerce: every attribute must be chosen' );
		s.select( 'attribute_size', '1.5', 'test' );
		assert.equal( s.variation.id, 901, 'red fits any size' );
		const img = t.qa( '.tk-gl__slide' )[ 0 ].querySelector( 'img' );
		assert.match( img.getAttribute( 'src' ), /img-20-woocommerce_single/ );
		assert.equal( t.g.index, 0 );
		assert.match( t.qa( '.tk-gl__thumb' )[ 0 ].querySelector( 'img' ).getAttribute( 'src' ), /img-20/ );
		s.reset( 'test' );
		assert.match( img.getAttribute( 'src' ), /logo-10-woocommerce_single/, 'original image back' );
	},

	async 'choices: out-of-stock and impossible combinations'() {
		const t = setup();
		const s = t.w.tektoProduct.get( 900 );
		s.reset();
		const choices = () => JSON.stringify( s.choices( 'attribute_pa_color' ) );
		assert.equal( choices(), JSON.stringify( { red: true, blue: true, green: false } ) );
		s.select( 'attribute_size', '1.5' );
		assert.equal( choices(), JSON.stringify( { red: true, green: false } ), 'blue has no 1.5' );
		s.select( 'attribute_pa_color', 'red' );
		assert.equal( s.state().offer.max, 4 );
		s.setQuantity( 9 );
		assert.equal( s.quantity, 4, 'quantity capped by stock' );
	},

	async 'URL selection wins over the default (shared links open the same variation)'() {
		const t = setup( 'https://shop.test/product/900/?attribute_pa_color=red&attribute_size=2.5' );
		const s = t.w.tektoProduct.get( 900 );
		assert.equal( s.variation.id, 901 );
		assert.match( t.qa( '.tk-gl__slide' )[ 0 ].querySelector( 'img' ).getAttribute( 'src' ), /img-20/ );
	},

	async 'WooCommerce variation form ↔ shared state, both ways'() {
		const t = setup( 'https://shop.test/product/900/', true );
		const s = t.w.tektoProduct.get( 900 );
		const $ = t.w.jQuery;
		const form = t.q( 'form.variations_form' );
		form.querySelector( '[name="attribute_pa_color"]' ).value = 'red';
		$( form ).trigger( 'woocommerce_variation_has_changed' );
		assert.equal( s.attributes.attribute_pa_color, 'red', 'form → state' );
		assert.equal( t.g.index, 0 );
		s.select( 'attribute_size', '2.5', 'swatches' );
		assert.equal( form.querySelector( '[name="attribute_size"]' ).value, '2.5', 'state → form' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
