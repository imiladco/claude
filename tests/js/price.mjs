/** تست رفتاری فیلتر قیمت:  node tests/js/price.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const loop = readFileSync( root + 'assets/js/widgets/loop.js', 'utf8' );
const price = readFileSync( root + 'assets/js/widgets/price-filter.js', 'utf8' );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const flush = async () => { for ( let i = 0; i < 8; i++ ) { await wait( 0 ); } };

// مارکاپ واقعی سرور: ۱۲۰ تا ۶۹۰ هزار تومان، گام ۱۰
// همان ویجت وقتی برند «یونیتی» انتخاب شده: فقط محصول ۸۰۲ و ۸۰۳ (۳۵۰ تا ۶۸۵ هزار)
const narrowed = execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	pr_fixture();
	unset( $GLOBALS['wc_products'][801], $GLOBALS['wc_prices'][801] );
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	echo pr_render();
` ], { encoding: 'utf8' } );

const widget = execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	pr_fixture();
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	echo pr_render();
` ], { encoding: 'utf8' } );

function setup( url = 'https://shop.test/shop/page/2/?orderby=price' ) {
	const html = `<html><body><div class="elementor-element elementor-widget" data-id="pr1">${ widget }</div><div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1"><div class="jet-listing-grid__item">x</div></div></body></html>`;
	const dom = new JSDOM( html, { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const calls = [];
	w.fetch = ( u ) => { calls.push( u ); return Promise.resolve( { ok: true, text: () => Promise.resolve( html ) } ); };
	w.scrollTo = () => {};
	w.eval( loop );
	w.eval( price );
	w.tektoPriceFilter.init();
	const q = ( s ) => w.document.querySelector( s );
	const slide = ( side, value, commit = true ) => {
		const r = q( '.tk-pr__thumb--' + side );
		r.value = value;
		r.dispatchEvent( new w.Event( 'input', { bubbles: true } ) );
		if ( commit ) {
			r.dispatchEvent( new w.Event( 'change', { bubbles: true } ) );
		}
	};
	return { w, q, calls, slide };
}

const tests = {
	async 'dragging updates labels, boxes and the bar live; release applies (store units, page 1)'() {
		const t = setup();
		t.slide( 'min', 200, false );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۲۰۰ هزار تومان' );
		assert.equal( t.q( '.tk-pr__input--min' ).value, '۲۰۰' );
		assert.match( t.q( '.tk-pr__slider' ).style.getPropertyValue( '--tk-lo' ), /^14\.03/ );
		assert.equal( t.calls.length, 0, 'no request while dragging' );
		t.q( '.tk-pr__thumb--min' ).dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		await wait( 300 );
		await flush();
		const u = new URL( t.calls[ 0 ] );
		assert.equal( u.pathname, '/shop/' );
		assert.equal( u.searchParams.get( 'min_price' ), '200000', 'thousands × 1000' );
		assert.equal( u.searchParams.has( 'max_price' ), false, 'at the end of the bar = no limit' );
		assert.equal( u.searchParams.get( 'orderby' ), 'price' );
	},

	async 'handles never cross'() {
		const t = setup();
		t.slide( 'max', 300, false );
		t.slide( 'min', 500, false );
		assert.equal( t.q( '.tk-pr__thumb--min' ).value, '290', 'stops one step before the other' );
		assert.equal( t.q( '.tk-pr__input--max' ).value, '۳۰۰' );
	},

	async 'typing Persian digits and Enter; out-of-range clamped; reversed values swapped'() {
		const t = setup();
		const lo = t.q( '.tk-pr__input--min' );
		lo.focus();
		lo.value = '۴۵۰';
		lo.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		await wait( 300 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'min_price' ), '450000' );
		assert.equal( t.q( '.tk-pr__thumb--min' ).value, '450', 'bar follows the box' );

		const hi = t.q( '.tk-pr__input--max' );
		hi.focus();
		hi.value = '9999';
		hi.dispatchEvent( new t.w.Event( 'blur' ) );
		assert.equal( hi.value, '9999', 'still focused: value kept while editing' );
		hi.blur();
		assert.equal( t.q( '.tk-pr__thumb--max' ).value, '690', 'clamped to the bar end' );

		const t2 = setup();
		const a = t2.q( '.tk-pr__input--min' );
		a.focus();
		a.value = '600';
		a.dispatchEvent( new t2.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		const b = t2.q( '.tk-pr__input--max' );
		b.focus();
		b.value = '300';
		b.dispatchEvent( new t2.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		assert.equal( t2.q( '.tk-pr__thumb--min' ).value, '300' );
		assert.equal( t2.q( '.tk-pr__thumb--max' ).value, '600' );
	},

	async 'letters are ignored; arrow keys step'() {
		const t = setup();
		const lo = t.q( '.tk-pr__input--min' );
		lo.focus();
		lo.value = '2a0b';
		lo.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		assert.equal( lo.value, '20' );
		lo.value = '۲۰۰';
		lo.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'ArrowUp', bubbles: true } ) );
		assert.equal( lo.value, '۲۱۰' );
	},

	async 'button mode waits for the button'() {
		const t = setup();
		t.q( 'form.tk-pr' ).tektoPrice.cfg.apply = 'button';
		t.slide( 'min', 250 );
		await wait( 350 );
		assert.equal( t.calls.length, 0 );
		t.q( 'form.tk-pr' ).dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'min_price' ), '250000' );
	},

	async 'another filter changes the list: the price bar gets its new bounds by itself'() {
		const page = ( pr, items ) => `<html><body><div class="elementor-element elementor-widget" data-id="f1"><form class="tk-pf" data-tk-sync="archive"><button id="brand" type="button">یونیتی</button></form></div><div class="elementor-element elementor-widget" data-id="pr1">${ pr }</div><div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1">${ items }</div></body></html>`;
		const url = 'https://shop.test/shop/';
		const dom = new JSDOM( page( widget, '<div class="jet-listing-grid__item">a</div>' ), { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
		const w = dom.window;
		w.fetch = () => Promise.resolve( { ok: true, text: () => Promise.resolve( page( narrowed, '<div class="jet-listing-grid__item">b</div>' ) ) } );
		w.scrollTo = () => {};
		w.eval( loop );
		w.eval( price );
		w.tektoPriceFilter.init();
		w.document.querySelector( '.tk-pr .tk-pf__head' ).click(); // کاربر بستش
		assert.equal( w.document.querySelector( '.tk-pr__thumb--min' ).min, '120' );

		w.tektoLoop.load( w.document.querySelector( '#brand' ), { query: 'archive', url: url + '?pf_product_brand=40', history: 'push', direction: 'after' } );
		await flush();
		const min = w.document.querySelector( '.tk-pr__thumb--min' );
		assert.equal( min.min, '350', 'new lower end' );
		assert.equal( w.document.querySelector( '.tk-pr__thumb--max' ).max, '685', 'new upper end (finer step for a narrower range)' );
		assert.equal( w.document.querySelector( '.tk-pr__lo' ).textContent, '۳۵۰ هزار تومان' );
		assert.equal( w.document.querySelector( '.tk-pr__input--min' ).value, '۳۵۰' );
		assert.ok( w.document.querySelector( 'form.tk-pr' ).tektoPrice, 'new widget is live' );
		assert.equal( w.document.querySelector( '.tk-pr .tk-pf__group' ).classList.contains( 'is-open' ), false, 'stays closed as the user left it' );
	},

	async 'number helpers'() {
		const t = setup();
		assert.equal( t.w.tektoPriceFilter.parse( '۱٬۲۰۰' ), 1200 );
		assert.equal( t.w.tektoPriceFilter.parse( '١٢٣' ), 123 );
		assert.equal( t.w.tektoPriceFilter.format( 1200, true ), '۱٬۲۰۰' );
		assert.equal( t.w.tektoPriceFilter.format( 1200, false ), '1,200' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
