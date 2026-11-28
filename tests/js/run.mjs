/**
 * تست رفتاری اسکریپت قیمت روی مارکاپ واقعی سرور:  node tests/js/run.mjs
 */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const jquerySrc = readFileSync( require.resolve( 'jquery' ), 'utf8' );
const widgetSrc = readFileSync( root + 'assets/js/widgets/product-price.js', 'utf8' );

function setup( settings = {} ) {
	const markup = execFileSync( 'php', [ root + 'tests/js/fixture.php', JSON.stringify( settings ) ], { encoding: 'utf8' } );
	const dom = new JSDOM(
		`<body>${ markup }<form class="variations_form" data-product_id="42"></form><form class="variations_form" data-product_id="7"></form></body>`,
		{ runScripts: 'outside-only' }
	);
	dom.window.eval( jquerySrc );
	dom.window.eval( widgetSrc );

	const $ = dom.window.jQuery;
	const q = ( sel ) => dom.window.document.querySelector( sel );

	return {
		$,
		q,
		pick: ( v, id = 42 ) => $( `form[data-product_id="${ id }"]` ).trigger( 'found_variation', [ v ] ),
		reset: () => $( 'form[data-product_id="42"]' ).trigger( 'reset_data' ),
		text: ( sel ) => q( sel ).textContent,
		hidden: ( sel ) => q( sel ).hidden,
	};
}

const tests = {
	'formatting matches PHP Number_Formatter'() {
		const api = new JSDOM( '', { runScripts: 'outside-only' } ).window;
		api.eval( jquerySrc );
		api.eval( widgetSrc );
		const fmt = api.tektoProductPrice.formatNumber;
		assert.equal( fmt( 2224000, { decimals: 0, decimalSep: '.', thousandSep: '.', persian: true } ), '۲.۲۲۴.۰۰۰' );
		assert.equal( fmt( 1234.5, { decimals: 2, decimalSep: '.', thousandSep: ',', persian: false } ), '1,234.50' );
		assert.equal( fmt( '', { decimals: 0, decimalSep: '.', thousandSep: ',', persian: false } ), '' );
	},

	'selecting a discounted variation shows badge and old price'() {
		const t = setup();
		assert.equal( t.hidden( '.tk-price__prefix' ), false, 'starts with «از»' );
		assert.equal( t.hidden( '.tk-price__old-group' ), true );

		t.pick( { display_price: 2224000, display_regular_price: 2458000, is_in_stock: true } );

		assert.equal( t.hidden( '.tk-price__prefix' ), true, 'single variation has no prefix' );
		assert.equal( t.hidden( '.tk-price__old-group' ), false );
		assert.equal( t.text( '.tk-price__badge' ), '%۱۰' );
		assert.equal( t.text( '.tk-price__old .tk-price__amount' ), '۲.۴۵۸.۰۰۰' );
		assert.equal( t.text( '.tk-price__current > .tk-price__amount' ), '۲.۲۲۴.۰۰۰' );
		assert.ok( t.q( '.tk-price' ).classList.contains( 'tk-price--sale' ) );
	},

	'reset restores the server markup exactly'() {
		const t = setup();
		const before = t.q( '.tk-price' ).outerHTML;
		t.pick( { display_price: 5, display_regular_price: 10, is_in_stock: false } );
		t.reset();
		assert.equal( t.q( '.tk-price' ).outerHTML, before );
	},

	'other products\' forms are ignored'() {
		const t = setup();
		t.pick( { display_price: 1, display_regular_price: 1, is_in_stock: true }, 7 );
		assert.equal( t.text( '.tk-price__current > .tk-price__amount' ), '۱۰۰.۰۰۰' );
	},

	'free and out-of-stock variations'() {
		const t = setup( { stock_mode: 'text' } );
		t.pick( { display_price: 0, display_regular_price: 0, is_in_stock: true } );
		assert.equal( t.text( '.tk-price__current > .tk-price__amount' ), 'رایگان' );
		assert.equal( t.hidden( '.tk-price__currency' ), true );

		t.pick( { display_price: 100, display_regular_price: 100, is_in_stock: false } );
		assert.equal( t.hidden( '.tk-price__current' ), true );
		assert.equal( t.hidden( '.tk-price__message' ), false );
		assert.equal( t.text( '.tk-price__message' ), 'ناموجود' );
	},

	'badge minimum and disabled old price'() {
		const t = setup( { badge_min: 20, show_old: '' } );
		t.pick( { display_price: 90, display_regular_price: 100, is_in_stock: true } );
		assert.equal( t.hidden( '.tk-price__badge' ), true );
		assert.equal( t.hidden( '.tk-price__old' ), true );
		assert.equal( t.hidden( '.tk-price__old-group' ), true );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try {
		fn();
		console.log( 'ok   ' + name );
	} catch ( e ) {
		failed++;
		console.error( 'FAIL ' + name + '\n     ' + e.message );
	}
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
