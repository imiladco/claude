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
	w.document.addEventListener( 'cnckaran:sync', ( e ) => events.push( JSON.parse( JSON.stringify( { sync: e.detail.sync, filters: e.detail.filters } ) ) ) );
	w.Element.prototype.scrollIntoView = function () {};
	if ( slider ) {
		w.Swiper = class { constructor() {} destroy() {} };
		w.fetch = ( url ) => { fetched.push( url ); return Promise.resolve( { ok: true, json: () => Promise.resolve( { html: '<div class="swiper-slide">X</div>', count: 1, total: 7 } ) } ); };
		w.eval( sliderSrc );
		w.cnckaranProductSlider.init();
	}
	w.eval( headerSrc );
	w.cnckaranSectionHeader.init();
	const q = ( s, r = w.document ) => r.querySelector( s );
	return { w, events, fetched, q, tabs: ( r = w.document ) => [ ...r.querySelectorAll( '.ck-sh--tabs .ck-sh__option' ) ], cond: ( r = w.document ) => [ ...r.querySelectorAll( '.ck-sh__cond-item' ) ] };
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
		const link = t.q( '.ck-sh__link' );
		t.tabs()[ 2 ].click();
		assert.equal( link.getAttribute( 'href' ), 'https://shop.test/product-category/11/' );
		t.tabs()[ 0 ].click();
		assert.equal( link.getAttribute( 'href' ), 'https://shop.test/shop/' );
	},

	'busy until the slider reports back'() {
		const t = page( markup( {} ) );
		const list = t.q( '.ck-sh' );
		t.tabs()[ 1 ].click();
		assert.ok( list.classList.contains( 'is-busy' ) );
		t.w.document.dispatchEvent( new t.w.CustomEvent( 'cnckaran:sync-loaded', { detail: { sync: 'other' } } ) );
		assert.ok( list.classList.contains( 'is-busy' ), 'another sync id does not clear it' );
		t.w.document.dispatchEvent( new t.w.CustomEvent( 'cnckaran:sync-loaded', { detail: { sync: 's' } } ) );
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
		const [ a, b ] = t.w.document.querySelectorAll( '.ck-sh' );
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
		assert.equal( t.q( '.ck-ps .swiper-wrapper' ).textContent, 'X' );
		assert.ok( ! t.q( '.ck-sh' ).classList.contains( 'is-busy' ), 'slider reported back' );
	},

	'indicator is set up and follows the active option; ink class on change'() {
		const t = page( markup( {} ) );
		const box = t.q( '.ck-sh__options' );
		assert.ok( box.classList.contains( 'has-indicator' ), 'JS indicator replaces the CSS fallback' );
		const ind = t.q( '.ck-sh__indicator' );
		assert.match( ind.style.transform, /^translate\(/ );
		const tab = t.tabs()[ 2 ];
		tab.click();
		assert.ok( tab.classList.contains( 'ink-from-left' ) || tab.classList.contains( 'ink-from-right' ), 'ink animation started' );
		tab.dispatchEvent( new t.w.Event( 'animationend' ) );
		assert.ok( ! tab.classList.contains( 'ink-from-left' ) && ! tab.classList.contains( 'ink-from-right' ), 'cleaned up' );
	},

	'condition switch sends its term, and «all» clears it'() {
		const t = page( markup( {} ) );
		const [ all, fresh, stock ] = t.cond();
		assert.equal( all.getAttribute( 'aria-pressed' ), 'true' );
		stock.click();
		assert.equal( stock.getAttribute( 'aria-pressed' ), 'true' );
		assert.equal( all.getAttribute( 'aria-pressed' ), 'false' );
		stock.click();
		all.click();
		assert.deepEqual( t.events, [ { sync: 's', filters: { term: 32 } }, { sync: 's', filters: { term: 0 } } ] );
		fresh.click();
		assert.equal( t.events.length, 3 );
	},

	async 'category + condition merge in the slider'() {
		const t = page( markup( { slider: true } ), { slider: true } );
		const last = () => new URL( t.fetched[ t.fetched.length - 1 ] ).searchParams;
		t.tabs()[ 1 ].click();
		await tick( 30 );
		t.cond()[ 2 ].click();
		await tick( 30 );
		assert.deepEqual( last().getAll( 'categories[]' ), [ '10' ], 'category kept' );
		assert.equal( last().get( 'term' ), '32' );
		t.tabs()[ 0 ].click();
		await tick( 30 );
		assert.deepEqual( last().getAll( 'categories[]' ), [] );
		assert.equal( last().get( 'term' ), '32', 'condition kept' );
		const before = t.fetched.length;
		t.tabs()[ 1 ].click();
		await tick( 30 );
		assert.equal( t.fetched.length, before, 'a combination seen before comes from the cache' );
	},

	async 'the active tab shows the real total from the slider'() {
		const t = page( markup( { slider: true } ), { slider: true } );
		const counts = () => t.tabs().map( ( o ) => o.querySelector( '.ck-sh__count' ).textContent );
		assert.deepEqual( counts(), [ '۲۴', '', '', '' ], 'initial total, although the slider was ready first' );
		t.tabs()[ 2 ].click();
		await tick( 30 );
		assert.deepEqual( counts(), [ '', '', '۷', '' ] );
	},

	async 'no «all» tab: the first tab is applied once on load'() {
		const t = page( markup( { settings: { show_all: '' } } ) );
		await tick( 10 );
		assert.deepEqual( t.events, [ { sync: 's', filters: { categories: [ 10 ], term: 0 } } ] );
		const plain = page( markup( {} ) );
		await tick( 10 );
		assert.deepEqual( plain.events, [], 'with «all» first the server already rendered it' );
	},

	async 'skeleton leaves on its own'() {
		const t = page( markup( {} ) );
		assert.ok( t.q( '.ck-sh' ).classList.contains( 'ck-sh--sk' ) );
		await tick( 10 );
		assert.ok( t.q( '.ck-sh' ).classList.contains( 'is-ready' ) );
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
