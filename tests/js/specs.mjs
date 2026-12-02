/** تست رفتاری مشخصات فنی:  node tests/js/specs.mjs */
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const state = readFileSync( root + 'assets/js/product-state.js', 'utf8' );
const specs = readFileSync( root + 'assets/js/widgets/product-specs.js', 'utf8' );

const data = { id: 7, type: 'variable', base: { sku: 'P-7', min: 1 }, defaults: {}, attributes: [ { name: 'attribute_pa_color', options: [ { value: 'red', label: 'قرمز' }, { value: 'blue', label: 'آبی' } ] } ], variations: [ { id: 71, attributes: { attribute_pa_color: 'red' }, sku: 'P-7-R', in_stock: true }, { id: 72, attributes: { attribute_pa_color: 'blue' }, sku: '', in_stock: true } ] };
const markup = `<div class="tk-sp is-collapsed" data-tk-sp='{"product":7}'><dl class="tk-sp__list">
	<div class="tk-sp__row" data-key="brand"><dt class="tk-sp__label">برند</dt><dd class="tk-sp__value"><a class="tk-sp__link" href="#">اشنایدر</a></dd></div>
	<div class="tk-sp__row" data-key="attr" data-attr="attribute_pa_color" data-options='{"red":"قرمز","blue":"آبی"}'><dt class="tk-sp__label">رنگ</dt><dd class="tk-sp__value">قرمز، آبی</dd></div>
	<div class="tk-sp__row is-extra" data-key="sku" data-live="sku"><dt class="tk-sp__label">کد</dt><dd class="tk-sp__value">P-7</dd></div>
	</dl><button type="button" class="tk-sp__more" aria-expanded="false" data-more="همه" data-less="بستن"><span class="tk-sp__more-text">همه</span></button></div>
	<script type="application/json" class="tk-product-data" data-product="7">${ JSON.stringify( data ) }</script>`;

function setup( url = 'https://shop.test/product/7/' ) {
	const dom = new JSDOM( `<body>${ markup }</body>`, { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	w.eval( state );
	w.eval( specs );
	w.tektoProductSpecs.init();
	const q = ( s ) => w.document.querySelector( s );
	return { w, q, s: w.tektoProduct.get( 7 ) };
}

const tests = {
	async 'choosing a variation shows only its value and SKU (with a flash); clearing restores all'() {
		const t = setup();
		const color = t.q( '[data-attr] .tk-sp__value' );
		const sku = t.q( '[data-live="sku"] .tk-sp__value' );
		t.s.select( 'attribute_pa_color', 'red' );
		assert.equal( color.textContent, 'قرمز' );
		assert.ok( color.classList.contains( 'is-changed' ) );
		assert.equal( sku.textContent, 'P-7-R' );
		t.s.select( 'attribute_pa_color', 'blue' );
		assert.equal( sku.textContent, 'P-7', 'variation without its own SKU: parent SKU' );
		t.s.reset();
		assert.equal( color.textContent, 'قرمز، آبی' );
		assert.equal( t.q( '[data-key="brand"] .tk-sp__value' ).innerHTML, '<a class="tk-sp__link" href="#">اشنایدر</a>', 'other rows untouched' );
	},

	async 'URL selection applies on load'() {
		const t = setup( 'https://shop.test/product/7/?attribute_pa_color=blue' );
		assert.equal( t.q( '[data-attr] .tk-sp__value' ).textContent, 'آبی' );
	},

	async '«show all» opens and closes'() {
		const t = setup();
		const btn = t.q( '.tk-sp__more' );
		btn.click();
		assert.ok( t.q( '.tk-sp' ).classList.contains( 'is-open' ) );
		assert.equal( btn.getAttribute( 'aria-expanded' ), 'true' );
		assert.equal( btn.textContent, 'بستن' );
		btn.click();
		assert.equal( btn.textContent, 'همه' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
