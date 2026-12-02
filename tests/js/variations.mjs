/** تست رفتاری «انتخاب گونه محصول»:  node tests/js/variations.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const jquery = readFileSync( require.resolve( 'jquery' ), 'utf8' );
const state = readFileSync( root + 'assets/js/product-state.js', 'utf8' );
const widget = readFileSync( root + 'assets/js/widgets/product-variations.js', 'utf8' );

const render = ( php ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state(); $_GET = [];
	${ php }
` ], { encoding: 'utf8' } );

const product = render( `pg_fixture(); echo pv_render( [ 'product_source' => 'manual', 'product_id' => '900' ], true );` );
const second = render( `pg_fixture(); echo pv_render( [ 'product_source' => 'manual', 'product_id' => '900', 'unavailable' => 'hide', 'oos' => 'disable', 'deselect' => 'yes' ] );` ).replace( /<script[\s\S]*?<\/script>/, '' );
const sample = render( `pg_fixture(); new WC_Product( 950, [ 'type' => 'simple', 'name' => 'x' ] ); echo pv_render( [ 'product_source' => 'manual', 'product_id' => '950' ], true );` );
const wcForm = '<form class="variations_form" data-product_id="900"><select name="attribute_pa_color"><option value="">-</option><option value="red">red</option><option value="blue">blue</option><option value="green">green</option></select><select name="attribute_size"><option value="">-</option><option value="1.5">1.5</option><option value="2.5">2.5</option></select></form>';

function setup( body ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ body }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/product/900/', virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	w.eval( jquery );
	w.eval( state );
	w.eval( widget );
	w.tektoProductVariations.init();
	const qa = ( s, r = w.document ) => [ ...r.querySelectorAll( s ) ];
	const opt = ( v, r = w.document ) => r.querySelector( `.tk-pv__opt[data-value="${ v }"]` );
	return { w, qa, opt, store: w.tektoProduct.get( 900 ) };
}

const tests = {
	async 'click selects through the shared store; head shows the label; URL and WC form follow'() {
		const t = setup( product + wcForm );
		t.opt( '2.5' ).click();
		assert.equal( t.store.attributes.attribute_size, '2.5' );
		assert.equal( t.store.variation.id, 902 );
		assert.equal( t.opt( '2.5' ).getAttribute( 'aria-checked' ), 'true' );
		const head = t.w.document.querySelector( '[data-attr="attribute_size"] .tk-pv__value' );
		assert.equal( head.textContent, '۲.۵' );
		assert.ok( ! head.classList.contains( 'is-empty' ) );
		assert.ok( t.w.document.querySelector( '[data-attr="attribute_size"]' ).classList.contains( 'is-chosen' ) );
		assert.equal( t.w.document.querySelector( 'select[name="attribute_size"]' ).value, '2.5' );
		assert.ok( t.w.location.search.includes( 'attribute_size=2.5' ) );
		assert.ok( t.w.document.querySelector( '.tk-pv' ).classList.contains( 'is-complete' ) );
	},

	async 'WC form → widget; out of stock struck; impossible dimmed'() {
		const t = setup( product + wcForm );
		const sel = t.w.document.querySelector( 'select[name="attribute_pa_color"]' );
		sel.value = 'green';
		t.w.jQuery( sel ).closest( 'form' ).trigger( 'woocommerce_variation_has_changed' );
		assert.equal( t.opt( 'green' ).getAttribute( 'aria-checked' ), 'true' );
		assert.ok( t.opt( '1.5' ).classList.contains( 'is-oos' ), 'green 1.5 exists but out of stock' );
		assert.ok( t.opt( '2.5' ).classList.contains( 'is-off' ), 'green 2.5 does not exist' );
		t.opt( '1.5' ).click();
		const st = t.w.document.querySelector( '.tk-pv__status' );
		assert.equal( st.hidden, false );
		assert.equal( st.textContent, 'ناموجود', 'chosen variation is out of stock' );
		assert.ok( t.opt( '1.5' ).getAttribute( 'title' ).includes( 'ناموجود' ) );
	},

	async 'clicking an impossible option drops the conflicting choice instead of dead-ending'() {
		const t = setup( product );
		t.opt( '2.5' ).click(); // blue + 2.5
		t.opt( 'green' ).click(); // green exists only with 1.5
		assert.equal( t.store.attributes.attribute_pa_color, 'green' );
		assert.equal( t.store.attributes.attribute_size, '', 'conflicting size cleared' );
		t.opt( 'red' ).click(); // red fits any size
		t.opt( '1.5' ).click();
		assert.equal( t.store.variation.id, 901 );
	},

	async 'two widgets stay in sync; hide/disable/deselect options of the second'() {
		const t = setup( product + second );
		const [ a, b ] = t.qa( '.tk-pv' );
		t.opt( 'green', a ).click();
		assert.equal( t.opt( 'green', b ).getAttribute( 'aria-checked' ), 'true' );
		assert.ok( t.opt( '2.5', b ).classList.contains( 'is-hidden' ) );
		assert.equal( t.opt( '1.5', b ).getAttribute( 'aria-disabled' ), 'true' );
		t.opt( '1.5', b ).click();
		assert.equal( t.store.attributes.attribute_size, '', 'disabled oos not selectable' );
		t.opt( 'green', b ).click();
		assert.equal( t.store.attributes.attribute_pa_color, '', 'deselect allowed in the second' );
		t.opt( 'red', a ).click();
		t.opt( 'red', a ).click();
		assert.equal( t.store.attributes.attribute_pa_color, 'red', 'first does not deselect' );
	},

	async 'reset clears everything and hides itself; hover previews the name'() {
		const t = setup( product );
		const reset = t.w.document.querySelector( '.tk-pv__reset' );
		assert.equal( reset.hidden, false );
		const head = t.w.document.querySelector( '[data-attr="attribute_pa_color"] .tk-pv__value' );
		t.opt( 'red' ).dispatchEvent( new t.w.MouseEvent( 'mouseover', { bubbles: true } ) );
		assert.equal( head.textContent, 'قرمز' );
		assert.ok( head.classList.contains( 'is-preview' ) );
		t.opt( 'red' ).dispatchEvent( new t.w.MouseEvent( 'mouseout', { bubbles: true } ) );
		assert.equal( head.textContent, 'آبی' );
		reset.click();
		assert.equal( t.store.attributes.attribute_pa_color, '' );
		assert.equal( reset.hidden, true );
		assert.equal( head.textContent, 'انتخاب کنید' );
		assert.ok( head.classList.contains( 'is-empty' ) );
	},

	async 'keyboard: RTL arrows rove focus'() {
		const t = setup( product );
		const red = t.opt( 'red' );
		const blue = t.opt( 'blue' );
		blue.focus();
		blue.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'ArrowRight', bubbles: true } ) );
		assert.equal( t.w.document.activeElement, red, 'in RTL → goes to the previous' );
		assert.equal( red.getAttribute( 'tabindex' ), '0' );
		red.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'End', bubbles: true } ) );
		assert.equal( t.w.document.activeElement, t.opt( 'green' ) );
	},

	async 'editor sample without a product is still clickable'() {
		const t = setup( sample );
		t.opt( '10' ).click();
		assert.equal( t.opt( '10' ).getAttribute( 'aria-checked' ), 'true' );
		assert.equal( t.opt( '6' ).getAttribute( 'aria-checked' ), 'false' );
		t.opt( 'navy' ).click();
		assert.equal( t.w.document.querySelector( '[data-attr="attribute_color"] .tk-pv__value' ).textContent, 'سرمه‌ای' );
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
