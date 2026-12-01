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

// مارکاپ واقعی سرور: ۱۲۰ تا ۷۰۰ هزار تومان
const php = ( code ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	pr_fixture();
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	${ code }
` ], { encoding: 'utf8' } );
const linear = php( `echo pr_render( [ 'scale' => 'linear' ] );` );
// «هزار تومان» ووکامرس فارسی: قیمت‌ها به هزار تومان ذخیره شده‌اند
const thousandToman = php( `$GLOBALS['wc_settings']['code'] = 'IRHT'; $GLOBALS['wc_settings']['symbol'] = 'هزار تومان'; $GLOBALS['wc_prices'] = [ 801 => [ 373.5, 373.5 ], 802 => [ 2224, 2224 ], 803 => [ 400, 30000 ] ]; echo pr_render();` );
const phpMoney = JSON.parse( php( `$out = []; foreach ( [ 'auto', 'compact', 'full', '1000', '1000000' ] as $m ) { $c = Tekto_Core\\Widgets\\Price_Filter\\Config::from_settings( [ 'unit' => $m ] ); foreach ( [ 0, 950, 1000, 373500, 700000, 1234567, 12800000, 30000000, 1250000000, 2500.5 ] as $n ) { $out[ $m ][] = Tekto_Core\\Widgets\\Price_Filter\\Renderer::money( $n, $c ); } } echo json_encode( $out, JSON_UNESCAPED_UNICODE );` ) );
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

function setup( url = 'https://shop.test/shop/page/2/?orderby=price', markup = linear ) {
	const html = `<html><body><div class="elementor-element elementor-widget" data-id="pr1">${ markup }</div><div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1"><div class="jet-listing-grid__item">x</div></div></body></html>`;
	const dom = new JSDOM( html, { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const calls = [];
	w.fetch = ( u ) => { calls.push( u ); return Promise.resolve( { ok: true, text: () => Promise.resolve( html ) } ); };
	w.scrollTo = () => {};
	w.eval( loop );
	w.eval( price );
	w.tektoPriceFilter.init();
	const q = ( s ) => w.document.querySelector( s );
	// موقعیت نوار (۰ تا ۱۰۰۰)
	const slide = ( side, pos, commit = true ) => {
		const r = q( '.tk-pr__thumb--' + side );
		r.value = pos;
		r.dispatchEvent( new w.Event( 'input', { bubbles: true } ) );
		if ( commit ) {
			r.dispatchEvent( new w.Event( 'change', { bubbles: true } ) );
		}
	};
	const type = ( el, text ) => {
		el.focus();
		el.value = text;
		el.setSelectionRange( text.length, text.length );
		el.dispatchEvent( new w.Event( 'input', { bubbles: true } ) );
	};
	return { w, q, calls, slide, type };
}

const tests = {
	async 'dragging updates amounts, boxes and the bar live; release applies (store units, page 1)'() {
		const t = setup();
		t.slide( 'min', 137.931, false );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۲۰۰ هزار تومان' );
		assert.equal( t.q( '.tk-pr__input--min' ).value, '۲۰۰,۰۰۰' );
		assert.match( t.q( '.tk-pr__slider' ).style.getPropertyValue( '--tk-lo' ), /^13\.79/ );
		assert.equal( t.calls.length, 0, 'no request while dragging' );
		t.q( '.tk-pr__thumb--min' ).dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		await wait( 300 );
		await flush();
		const u = new URL( t.calls[ 0 ] );
		assert.equal( u.pathname, '/shop/' );
		assert.equal( u.searchParams.get( 'min_price' ), '200000' );
		assert.equal( u.searchParams.has( 'max_price' ), false, 'at the end of the bar = no limit' );
		assert.equal( u.searchParams.get( 'orderby' ), 'price' );
	},

	async 'middle of the bar is rounded to its own size; the ends are exact'() {
		const t = setup();
		t.slide( 'max', 500, false );
		assert.equal( t.q( '.tk-pr__hi' ).textContent, '۴۱۰ هزار تومان', '120k + 290k, rounded to 10k' );
		t.slide( 'max', 1000, false );
		assert.equal( t.q( '.tk-pr__hi' ).textContent, '۷۰۰ هزار تومان' );
		t.slide( 'min', 0, false );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۱۲۰ هزار تومان' );
	},

	async 'smart (log) scale: the cheap end gets more room'() {
		const t = setup( 'https://shop.test/shop/', widget );
		assert.equal( t.q( 'form.tk-pr' ).tektoPrice.cfg.scale, 'log' );
		t.slide( 'max', 500, false );
		assert.equal( t.q( '.tk-pr__hi' ).textContent, '۲۹۰ هزار تومان', 'geometric middle of 120k–700k' );
	},

	async 'handles never cross'() {
		const t = setup();
		t.slide( 'max', 310.345, false );
		assert.equal( t.q( '.tk-pr__input--max' ).value, '۳۰۰,۰۰۰' );
		t.slide( 'min', 800, false );
		assert.equal( t.q( '.tk-pr__input--min' ).value, '۲۹۰,۰۰۰', 'stops one rounded step before the other' );
	},

	async 'keyboard on a handle: one rounded step, Home/End'() {
		const t = setup();
		const min = t.q( '.tk-pr__thumb--min' );
		min.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'ArrowUp', bubbles: true, cancelable: true } ) );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۱۲۵ هزار تومان' );
		min.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'End', bubbles: true, cancelable: true } ) );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۶۸۰ هزار تومان', 'End stops one rounded step (20k at this size) before the max handle' );
	},

	async 'typing: live thousands separators and the amount in words; Enter applies; clamped; swapped'() {
		const t = setup();
		const lo = t.q( '.tk-pr__input--min' );
		t.type( lo, '4500000' );
		assert.equal( lo.value, '۴,۵۰۰,۰۰۰', 'separators while typing' );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۴ میلیون و ۵۰۰ هزار تومان', 'amount in words while typing' );
		t.type( lo, '۴۵۰۰۰۰' );
		assert.equal( lo.value, '۴۵۰,۰۰۰' );
		lo.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		await wait( 300 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'min_price' ), '450000' );
		assert.equal( lo.value, '۴۵۰,۰۰۰' );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۴۵۰ هزار تومان' );

		const hi = t.q( '.tk-pr__input--max' );
		t.type( hi, '99999999' );
		hi.blur();
		assert.equal( hi.value, '۷۰۰,۰۰۰', 'clamped to the bar end' );

		const t2 = setup();
		const a = t2.q( '.tk-pr__input--min' );
		t2.type( a, '600000' );
		a.dispatchEvent( new t2.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		const b = t2.q( '.tk-pr__input--max' );
		t2.type( b, '300000' );
		b.dispatchEvent( new t2.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		assert.equal( a.value, '۳۰۰,۰۰۰' );
		assert.equal( b.value, '۶۰۰,۰۰۰' );
	},

	async 'caret stays after the same digit when separators are added'() {
		const t = setup();
		const lo = t.q( '.tk-pr__input--min' );
		lo.focus();
		lo.value = '12345';
		lo.setSelectionRange( 2, 2 ); // بعد از «۱۲»
		lo.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		assert.equal( lo.value, '۱۲,۳۴۵' );
		assert.equal( lo.selectionStart, 2 );
		lo.value = '1234';
		lo.setSelectionRange( 4, 4 );
		lo.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		assert.equal( lo.value, '۱,۲۳۴' );
		assert.equal( lo.selectionStart, 5 );
	},

	async 'letters are ignored; arrow keys step by a rounded amount'() {
		const t = setup();
		const lo = t.q( '.tk-pr__input--min' );
		t.type( lo, '2a0b' );
		assert.equal( lo.value, '۲۰' );
		lo.value = '۲۰۰,۰۰۰';
		lo.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'ArrowUp', bubbles: true } ) );
		assert.equal( lo.value, '۲۰۵,۰۰۰' );
	},

	async 'button mode waits for the button'() {
		const t = setup();
		t.q( 'form.tk-pr' ).tektoPrice.cfg.apply = 'button';
		t.slide( 'min', 224.138 );
		await wait( 350 );
		assert.equal( t.calls.length, 0 );
		t.q( 'form.tk-pr' ).dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'min_price' ), '250000' );
	},

	async '«thousand toman» store: words in toman, params back in the store unit'() {
		const t = setup( 'https://shop.test/shop/', thousandToman );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۳۷۰ هزار تومان', 'cheapest 373.5 thousand → 370 thousand, not zero' );
		assert.equal( t.q( '.tk-pr__hi' ).textContent, '۳۰ میلیون تومان' );
		const lo = t.q( '.tk-pr__input--min' );
		t.type( lo, '2224000' );
		assert.equal( t.q( '.tk-pr__lo' ).textContent, '۲ میلیون و ۲۲۴ هزار تومان' );
		lo.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		await wait( 300 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'min_price' ), '2224', 'thousand toman as stored' );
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
		assert.equal( w.document.querySelector( 'form.tk-pr' ).tektoPrice.cfg.min, 120000 );

		w.tektoLoop.load( w.document.querySelector( '#brand' ), { query: 'archive', url: url + '?pf_product_brand=40', history: 'push', direction: 'after' } );
		await flush();
		const pr = w.document.querySelector( 'form.tk-pr' ).tektoPrice;
		assert.ok( pr, 'new widget is live' );
		assert.equal( pr.cfg.min, 350000, 'new lower end' );
		assert.equal( pr.cfg.max, 700000, 'new upper end' );
		assert.equal( w.document.querySelector( '.tk-pr__lo' ).textContent, '۳۵۰ هزار تومان' );
		assert.equal( w.document.querySelector( '.tk-pr__input--min' ).value, '۳۵۰,۰۰۰' );
		assert.equal( w.document.querySelector( '.tk-pr .tk-pf__group' ).classList.contains( 'is-open' ), false, 'stays closed as the user left it' );
	},

	async 'amounts: JavaScript says exactly what the server says, in every mode'() {
		const t = setup();
		const base = t.q( 'form.tk-pr' ).tektoPrice.cfg;
		const nums = [ 0, 950, 1000, 373500, 700000, 1234567, 12800000, 30000000, 1250000000, 2500.5 ];
		for ( const [ mode, expected ] of Object.entries( phpMoney ) ) {
			const cfg = { ...base, mode: [ '1000', '1000000' ].includes( mode ) ? mode : mode, inUnit: [ '1000', '1000000' ].includes( mode ) ? +mode : 1 };
			assert.deepEqual( nums.map( ( n ) => t.w.tektoPriceFilter.money( n, cfg ) ), expected, mode );
		}
	},

	async 'number helpers'() {
		const t = setup();
		assert.equal( t.w.tektoPriceFilter.parse( '۱٬۲۰۰' ), 1200 );
		assert.equal( t.w.tektoPriceFilter.parse( '١٢٣' ), 123 );
		assert.equal( t.w.tektoPriceFilter.format( 1200, true ), '۱,۲۰۰' );
		assert.equal( t.w.tektoPriceFilter.format( 1200, false ), '1,200' );
		assert.equal( t.w.tektoPriceFilter.format( 12.8, true ), '۱۲٫۸' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
