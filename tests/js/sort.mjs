/** تست رفتاری مرتب‌سازی فهرست:  node tests/js/sort.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const loop = readFileSync( root + 'assets/js/widgets/loop.js', 'utf8' );
const sort = readFileSync( root + 'assets/js/widgets/list-sort.js', 'utf8' );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const flush = async () => { for ( let i = 0; i < 8; i++ ) { await wait( 0 ); } };

const render = ( get, settings = {} ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	$GLOBALS['wp_options']['woocommerce_default_catalog_orderby'] = 'date';
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	$_GET = json_decode( '${ JSON.stringify( get ) }', true );
	echo so_render( json_decode( '${ JSON.stringify( settings ) }', true ) );
` ], { encoding: 'utf8' } );

const page = ( w, items ) => `<html><body><div class="elementor-element elementor-widget" data-id="so1">${ w }</div><div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1">${ items }</div></body></html>`;

function setup( settings = {}, mobile = false ) {
	const url = 'https://shop.test/shop/?pf_stock=1';
	const dom = new JSDOM( page( render( { pf_stock: '1' }, settings ), '<div class="jet-listing-grid__item">a</div>' ), { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const calls = [];
	w.matchMedia = () => ( { matches: mobile } );
	w.fetch = ( u ) => {
		calls.push( u );
		const g = Object.fromEntries( new URL( u ).searchParams );
		return Promise.resolve( { ok: true, text: () => Promise.resolve( page( render( g, settings ), '<div class="jet-listing-grid__item">b</div>' ) ) } );
	};
	w.scrollTo = () => {};
	w.eval( loop );
	w.eval( sort );
	w.tektoListSort.init();
	const q = ( s ) => w.document.querySelector( s );
	const key = ( el, k ) => el.dispatchEvent( new w.KeyboardEvent( 'keydown', { key: k, bubbles: true, cancelable: true } ) );
	return { w, q, calls, key };
}

const tests = {
	async 'click opens (aria, focus on the list, highlight on the active option); outside click closes'() {
		const t = setup();
		t.q( '.tk-so__trigger' ).click();
		assert.ok( t.q( '.tk-so' ).classList.contains( 'is-open' ) );
		assert.equal( t.q( '.tk-so__trigger' ).getAttribute( 'aria-expanded' ), 'true' );
		assert.equal( t.w.document.activeElement, t.q( '.tk-so__list' ) );
		assert.equal( t.q( '.tk-so__list' ).getAttribute( 'aria-activedescendant' ), 'tk-so-w123-date' );
		assert.ok( t.q( '.tk-so__list' ).classList.contains( 'has-glide' ) );
		t.w.document.body.dispatchEvent( new t.w.Event( 'pointerdown', { bubbles: true } ) );
		assert.equal( t.q( '.tk-so' ).classList.contains( 'is-open' ), false );
	},

	async 'choosing an option: value changes at once, list reloads without refresh with the option URL (filters kept, page 1)'() {
		const t = setup();
		t.q( '.tk-so__trigger' ).click();
		t.q( '.tk-so__option[data-sort="price"]' ).click();
		assert.equal( t.q( '.tk-so__value-text:not(.is-leaving)' ).textContent, 'ارزان ترین' );
		assert.ok( t.q( '.tk-so' ).classList.contains( 'is-sorting' ), 'arrows swap' );
		await flush();
		const u = new URL( t.calls[ 0 ] );
		assert.equal( u.searchParams.get( 'orderby' ), 'price' );
		assert.equal( u.searchParams.get( 'pf_stock' ), '1' );
		assert.ok( t.w.location.search.includes( 'orderby=price' ) );
		assert.ok( t.q( '.tk-so__option[data-sort="price"]' ).classList.contains( 'is-active' ), 'server version agrees' );
	},

	async 'keyboard: ↓ opens, End/↑ move, typing jumps, Enter selects, Esc closes back to the button'() {
		const t = setup();
		const trig = t.q( '.tk-so__trigger' );
		trig.focus();
		t.key( trig, 'ArrowDown' );
		const list = t.q( '.tk-so__list' );
		t.key( list, 'End' );
		assert.equal( list.getAttribute( 'aria-activedescendant' ), 'tk-so-w123-price-desc' );
		t.key( list, 'ArrowDown' );
		assert.equal( list.getAttribute( 'aria-activedescendant' ), 'tk-so-w123-date', 'wraps around' );
		t.key( list, 'ا' );
		assert.equal( list.getAttribute( 'aria-activedescendant' ), 'tk-so-w123-price', 'type-ahead «ا» = ارزان ترین' );
		t.key( list, 'Escape' );
		assert.equal( t.q( '.tk-so' ).classList.contains( 'is-open' ), false );
		assert.equal( t.w.document.activeElement, trig );
		assert.equal( t.calls.length, 0 );
		t.key( trig, 'ArrowDown' );
		t.key( list, 'ArrowDown' );
		t.key( list, 'Enter' );
		await wait( 250 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'orderby' ), 'popularity' );
		assert.equal( t.w.document.activeElement, t.q( '.tk-so__trigger' ), 'focus back on the (new) button' );
	},

	async 'same option again: just closes, no request'() {
		const t = setup();
		t.q( '.tk-so__trigger' ).click();
		t.q( '.tk-so__option[data-sort="date"]' ).click();
		await wait( 50 );
		assert.equal( t.calls.length, 0 );
		assert.equal( t.q( '.tk-so' ).classList.contains( 'is-open' ), false );
	},

	async 'mobile: bottom sheet, page scroll locked, close button and backdrop close it'() {
		const t = setup( {}, true );
		t.q( '.tk-so__trigger' ).click();
		assert.ok( t.q( '.tk-so' ).classList.contains( 'is-sheet' ) );
		assert.equal( t.w.document.documentElement.style.overflow, 'hidden' );
		t.q( '.tk-so__close' ).click();
		assert.equal( t.q( '.tk-so' ).classList.contains( 'is-open' ), false );
		assert.equal( t.w.document.documentElement.style.overflow, '' );
		t.q( '.tk-so__trigger' ).click();
		t.q( '.tk-so__backdrop' ).click();
		assert.equal( t.q( '.tk-so' ).classList.contains( 'is-open' ), false );
	},

	async 'inline mode: options are tabs, a click reloads the list'() {
		const t = setup( { mode: 'inline' } );
		assert.equal( t.q( '.tk-so__trigger' ), null );
		t.q( '.tk-so__option[data-sort="rating"]' ).click();
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'orderby' ), 'rating' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
