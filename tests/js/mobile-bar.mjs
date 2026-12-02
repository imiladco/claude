/** تست رفتاری نوار فیلتر موبایل:  node tests/js/mobile-bar.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = [ 'loop', 'product-filter', 'price-filter', 'list-sort', 'list-mobile-bar' ].map( ( f ) => readFileSync( root + 'assets/js/widgets/' + f + '.js', 'utf8' ) );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const flush = async () => { for ( let i = 0; i < 8; i++ ) { await wait( 0 ); } };

// مارکاپ واقعی سرور برای هر نشانی؛ تعداد: موجود ۸۰، با زیر دسته ۲۰
const render = ( get ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	$get = json_decode( '${ JSON.stringify( get ) }', true );
	mb_fixture( isset( $get['pf_sub'] ) ? 20 : ( isset( $get['pf_stock'] ) ? 80 : 120 ) );
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	$_GET = $get;
	echo mb_render( [ 'groups' => [ [ '_id' => 'sub', 'type' => 'sub' ] ] ] );
` ], { encoding: 'utf8' } );

const page = ( w, items ) => `<html><body><div class="elementor-element elementor-widget" data-id="mb1">${ w }</div><div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1">${ items }</div></body></html>`;

function setup( url = 'https://shop.test/shop/' ) {
	const get = Object.fromEntries( new URL( url ).searchParams );
	const dom = new JSDOM( page( render( get ), '<div class="jet-listing-grid__item">a</div>' ), { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const calls = [];
	w.matchMedia = () => ( { matches: true } );
	w.fetch = ( u ) => {
		calls.push( u );
		return Promise.resolve( { ok: true, text: () => Promise.resolve( page( render( Object.fromEntries( new URL( u ).searchParams ) ), '<div class="jet-listing-grid__item">b</div>' ) ) } );
	};
	w.scrollTo = () => {};
	src.forEach( ( s ) => w.eval( s ) );
	w.document.dispatchEvent( new w.Event( 'DOMContentLoaded' ) );
	w.tektoMobileBar.init();
	const q = ( s ) => w.document.querySelector( s );
	return { w, q, calls };
}

const tests = {
	async 'open: main sheet, scroll locked, focus inside; ✕ closes and gives focus back'() {
		const t = setup();
		t.q( '.tk-mb__btn--filters' ).click();
		assert.ok( t.q( '.tk-mb__sheet--main' ).classList.contains( 'is-open' ) );
		assert.equal( t.w.document.documentElement.style.overflow, 'hidden' );
		assert.equal( t.w.document.activeElement, t.q( '.tk-mb__sheet--main' ) );
		t.q( '.tk-mb__sheet--main .tk-mb__close' ).click();
		assert.equal( t.q( '.tk-mb__sheet--main' ).classList.contains( 'is-open' ), false );
		assert.equal( t.w.document.documentElement.style.overflow, '' );
		assert.equal( t.w.document.activeElement, t.q( '.tk-mb__btn--filters' ) );
	},

	async 'a switch is only pending: the list does not reload, the button previews the new count'() {
		const t = setup();
		t.q( '.tk-mb__btn--filters' ).click();
		t.q( '.tk-mb__toggle[data-param="pf_stock"]' ).click();
		await wait( 260 );
		await flush();
		assert.equal( t.calls.length, 1, 'one preview request' );
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'pf_stock' ), '1' );
		assert.equal( t.q( '.tk-mb__count' ).textContent, '۸۰', 'preview from the real page' );
		assert.equal( t.q( '.tk-mb__n' ).textContent, '(۱)' );
		assert.equal( t.q( '.jet-listing-grid__item' ).textContent, 'a', 'list not touched yet' );
		assert.equal( t.w.location.search, '' );
	},

	async 'section sheet stacks on top; «ثبت فیلتر» stages its choice and shows a badge on the row'() {
		const t = setup( 'https://shop.test/shop/?pf_cat=10' );
		t.q( '.tk-mb__btn--filters' ).click();
		t.q( '.tk-mb__row--group[data-sub="sub"]' ).click();
		const sub = t.q( '.tk-mb__sheet--sub[data-sub="sub"]' );
		assert.ok( sub.classList.contains( 'is-open' ) );
		assert.ok( t.q( '.tk-mb__sheet--main' ).classList.contains( 'is-under' ), 'main steps back' );
		const opt = sub.querySelector( '.tk-pf__input[value="11"]' );
		opt.checked = true;
		opt.dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		await wait( 400 );
		assert.equal( t.calls.length, 0, 'the embedded filter does not load the list by itself' );
		sub.querySelector( '.tk-mb__commit' ).click();
		assert.equal( sub.classList.contains( 'is-open' ), false );
		assert.equal( t.q( '.tk-mb__sheet--main' ).classList.contains( 'is-under' ), false );
		const badge = t.q( '.tk-mb__row--group[data-sub="sub"] .tk-mb__row-badge' );
		assert.equal( badge.hidden, false );
		assert.equal( badge.textContent, '۱' );
		await wait( 260 );
		await flush();
		assert.equal( t.q( '.tk-mb__count' ).textContent, '۲۰' );
	},

	async 'closing a section sheet without «ثبت» discards its changes'() {
		const t = setup( 'https://shop.test/shop/?pf_cat=10' );
		t.q( '.tk-mb__btn--filters' ).click();
		t.q( '.tk-mb__row--group[data-sub="sub"]' ).click();
		const sub = t.q( '.tk-mb__sheet--sub[data-sub="sub"]' );
		const opt = sub.querySelector( '.tk-pf__input[value="11"]' );
		opt.checked = true;
		opt.dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		sub.querySelector( '.tk-mb__close' ).click();
		assert.equal( opt.checked, false );
		assert.equal( t.q( '.tk-mb__row--group[data-sub="sub"] .tk-mb__row-badge' ).hidden, true );
	},

	async '«نمایش N کالا» applies everything at once (from the preview cache) and closes; filters kept on the URL'() {
		const t = setup();
		t.q( '.tk-mb__btn--filters' ).click();
		t.q( '.tk-mb__toggle[data-param="pf_stock"]' ).click();
		await wait( 260 );
		await flush();
		t.q( '.tk-mb__show' ).click();
		assert.equal( t.q( '.tk-mb__sheet--main' ).classList.contains( 'is-open' ), false );
		await wait( 400 );
		await flush();
		assert.equal( t.calls.length, 1, 'no second request: same URL from cache' );
		assert.equal( t.q( '.jet-listing-grid__item' ).textContent, 'b', 'list updated' );
		assert.ok( t.w.location.search.includes( 'pf_stock=1' ) );
		assert.ok( t.q( '.tk-mb' ).tektoBar, 'new bar is live' );
		assert.ok( t.q( '.tk-mb__toggle[data-param="pf_stock"]' ).checked );
	},

	async '«حذف فیلتر ها» clears all pending filters (other params kept); closing without applying restores the list state'() {
		const t = setup( 'https://shop.test/shop/?pf_stock=1&pf_sub=11&orderby=price' );
		t.q( '.tk-mb__btn--filters' ).click();
		assert.equal( t.q( '.tk-mb__n' ).textContent, '(۲)' );
		t.q( '.tk-mb__clear' ).click();
		assert.equal( t.q( '.tk-mb__toggle[data-param="pf_stock"]' ).checked, false );
		assert.equal( t.q( '.tk-mb__n' ).hidden, true );
		await wait( 260 );
		await flush();
		const u = new URL( t.calls[ 0 ] );
		assert.equal( u.searchParams.has( 'pf_stock' ), false );
		assert.equal( u.searchParams.get( 'orderby' ), 'price', 'sort kept' );
		t.q( '.tk-mb__backdrop' ).click();
		t.q( '.tk-mb__btn--filters' ).click();
		assert.ok( t.q( '.tk-mb__toggle[data-param="pf_stock"]' ).checked, 'reopened = current list state' );
	},

	async 'sort button: always a bottom sheet with radios; choosing reloads the list'() {
		const t = setup();
		t.q( '.tk-mb .tk-so__trigger' ).click();
		assert.ok( t.q( '.tk-mb .tk-so' ).classList.contains( 'is-sheet' ) );
		t.q( '.tk-mb .tk-so__option[data-sort="price"]' ).click();
		await wait( 500 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'orderby' ), 'price' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
