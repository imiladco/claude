/**
 * تست رفتاری سربرگ بخش و هم‌گامی‌اش با اسلایدر:  node tests/js/header.mjs
 */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const headerSrc = readFileSync( root + 'assets/js/widgets/section-header.js', 'utf8' );
const sliderSrc = readFileSync( root + 'assets/js/widgets/product-slider.js', 'utf8' );
const markup = ( input ) => execFileSync( 'php', [ root + 'tests/js/header-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );
const tick = ( ms = 20 ) => new Promise( ( r ) => setTimeout( r, ms ) );

function page( html, { slider = false } = {} ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ html }</body></html>`, { runScripts: 'outside-only', url: 'https://shop.test/' } );
	const w = dom.window;
	const events = [];
	const fetched = [];
	w.document.addEventListener( 'tekto:sync', ( e ) => events.push( JSON.parse( JSON.stringify( { sync: e.detail.sync, filters: e.detail.filters } ) ) ) );
	w.Element.prototype.scrollIntoView = function () {};
	if ( slider ) {
		w.Swiper = class { constructor() {} destroy() {} };
		w.fetch = ( url ) => { fetched.push( url ); return Promise.resolve( { ok: true, json: () => Promise.resolve( { html: '<div class="swiper-slide">X</div>', count: 1 } ) } ); };
		w.eval( sliderSrc );
		w.tektoProductSlider.init();
	}
	w.eval( headerSrc );
	w.tektoSectionHeader.init();
	const q = ( s, r = w.document ) => r.querySelector( s );
	return { w, events, fetched, q, tabs: ( r = w.document ) => [ ...r.querySelectorAll( '.tk-sh--tabs .tk-sh__option' ) ], pills: ( r = w.document ) => [ ...r.querySelectorAll( '.tk-sh--pills .tk-sh__option' ) ] };
}

const tests = {
	'clicking a tab activates it and sends the sync event'() {
		const t = page( markup( {} ) );
		const [ all, tools ] = t.tabs();
		tools.click();
		assert.ok( tools.classList.contains( 'is-active' ) );
		assert.equal( tools.getAttribute( 'aria-selected' ), 'true' );
		assert.equal( tools.tabIndex, 0 );
		assert.equal( all.getAttribute( 'aria-selected' ), 'false' );
		assert.equal( all.tabIndex, -1 );
		assert.deepEqual( t.events, [ { sync: 's', filters: { categories: [ 10 ] } } ] );

		all.click();
		assert.deepEqual( t.events[ 1 ], { sync: 's', filters: { categories: [] } }, '«همه» = back to the slider\'s own settings' );

		all.click();
		assert.equal( t.events.length, 2, 'clicking the active tab does nothing' );
	},

	'view-all link follows the active tab'() {
		const t = page( markup( {} ) );
		const link = t.q( '.tk-sh__link' );
		t.tabs()[ 2 ].click();
		assert.equal( link.getAttribute( 'href' ), 'https://shop.test/product-category/11/' );
		t.tabs()[ 0 ].click();
		assert.equal( link.getAttribute( 'href' ), 'https://shop.test/shop/' );
	},

	'busy until the slider reports back'() {
		const t = page( markup( {} ) );
		const list = t.q( '.tk-sh__options' );
		t.tabs()[ 1 ].click();
		assert.ok( list.classList.contains( 'is-busy' ) );
		t.w.document.dispatchEvent( new t.w.CustomEvent( 'tekto:sync-loaded', { detail: { sync: 'other' } } ) );
		assert.ok( list.classList.contains( 'is-busy' ), 'another sync id does not clear it' );
		t.w.document.dispatchEvent( new t.w.CustomEvent( 'tekto:sync-loaded', { detail: { sync: 's' } } ) );
		assert.ok( ! list.classList.contains( 'is-busy' ) );
	},

	'keyboard: arrows follow RTL, Home and End'() {
		const t = page( markup( {} ) );
		const tabs = t.tabs();
		const key = ( k ) => t.w.document.activeElement.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: k, bubbles: true } ) );
		tabs[ 0 ].focus();
		key( 'ArrowLeft' ); // در راست‌به‌چپ، چپ = بعدی
		assert.equal( t.w.document.activeElement, tabs[ 1 ] );
		assert.ok( tabs[ 1 ].classList.contains( 'is-active' ) );
		key( 'End' );
		assert.equal( t.w.document.activeElement, tabs[ 3 ] );
		key( 'ArrowLeft' );
		assert.equal( t.w.document.activeElement, tabs[ 0 ], 'wraps around' );
		key( 'ArrowRight' );
		assert.equal( t.w.document.activeElement, tabs[ 3 ] );
	},

	'two headers with the same sync id stay in step'() {
		const t = page( markup( {} ) + markup( {} ) );
		const [ a, b ] = t.w.document.querySelectorAll( '.tk-sh' );
		t.tabs( a )[ 3 ].click();
		assert.ok( t.tabs( b )[ 3 ].classList.contains( 'is-active' ) );
		assert.equal( t.events.length, 1, 'the mirror does not send a second event' );
	},

	async 'header + slider on one page: a tab reloads the slider with that category'() {
		const t = page( markup( { slider: true } ), { slider: true } );
		t.tabs()[ 2 ].click();
		await tick( 50 );
		assert.equal( t.fetched.length, 1 );
		assert.deepEqual( new URL( t.fetched[ 0 ] ).searchParams.getAll( 'categories[]' ), [ '11' ] );
		assert.equal( t.q( '.tk-ps .swiper-wrapper' ).textContent, 'X' );
		assert.ok( ! t.q( '.tk-sh__options' ).classList.contains( 'is-busy' ), 'slider reported back' );
	},

	'indicator is set up and follows the active option; ink class on change'() {
		const t = page( markup( {} ) );
		const box = t.q( '.tk-sh__options' );
		assert.ok( box.classList.contains( 'has-indicator' ), 'JS indicator replaces the CSS fallback' );
		const ind = t.q( '.tk-sh__indicator' );
		assert.match( ind.style.transform, /^translate\(/ );
		const tab = t.tabs()[ 2 ];
		tab.click();
		assert.ok( tab.classList.contains( 'ink-from-left' ) || tab.classList.contains( 'ink-from-right' ), 'ink animation started' );
		tab.dispatchEvent( new t.w.Event( 'animationend' ) );
		assert.ok( ! tab.classList.contains( 'ink-from-left' ) && ! tab.classList.contains( 'ink-from-right' ), 'cleaned up' );
	},

	'sort header sends its order filters'() {
		const t = page( markup( { sort: true, no_tabs: true } ) );
		const [ sale, newest, cheap ] = t.pills();
		assert.ok( newest.classList.contains( 'is-active' ) );
		cheap.click();
		assert.deepEqual( t.events, [ { sync: 's', filters: { orderby: 'price', on_sale: false } } ] );
		sale.click();
		assert.deepEqual( t.events[ 1 ], { sync: 's', filters: { orderby: 'date', on_sale: true } } );
	},

	async 'category + sort headers on one slider: filters merge'() {
		const t = page( markup( { sort: true, slider: true } ), { slider: true } );
		t.tabs()[ 1 ].click();               // دستهٔ ۱۰
		await tick( 30 );
		t.pills()[ 2 ].click();               // ارزان‌ترین
		await tick( 30 );
		const last = new URL( t.fetched[ t.fetched.length - 1 ] ).searchParams;
		assert.deepEqual( last.getAll( 'categories[]' ), [ '10' ], 'category kept when sorting' );
		assert.equal( last.get( 'orderby' ), 'price' );
		assert.equal( last.get( 'on_sale' ), null );

		t.pills()[ 0 ].click();               // فروش ویژه
		await tick( 30 );
		const sale = new URL( t.fetched[ t.fetched.length - 1 ] ).searchParams;
		assert.equal( sale.get( 'on_sale' ), '1' );
		assert.deepEqual( sale.getAll( 'categories[]' ), [ '10' ] );

		t.tabs()[ 0 ].click();               // همه
		await tick( 30 );
		const all = new URL( t.fetched[ t.fetched.length - 1 ] ).searchParams;
		assert.deepEqual( all.getAll( 'categories[]' ), [], '«all» clears the category' );
		assert.equal( all.get( 'on_sale' ), '1', 'and keeps the sort' );
	},

	async 'apply on load sends the default option once'() {
		const t = page( markup( { sort: true, no_tabs: true, apply: true } ) );
		await tick( 10 );
		assert.deepEqual( t.events, [ { sync: 's', filters: { orderby: 'date', on_sale: false } } ] );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try {
		await fn();
		console.log( 'ok   ' + name );
	} catch ( e ) {
		failed++;
		console.error( 'FAIL ' + name + '\n     ' + e.message );
	}
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
