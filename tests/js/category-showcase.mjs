/** تست رفتاری اسکریپت نمایش دسته‌ها روی مارکاپ واقعی سرور:  node tests/js/category-showcase.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/category-showcase.js', 'utf8' );
const markup = ( input ) => execFileSync( 'php', [ root + 'tests/js/category-showcase-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );

/**
 * jsdom چیدمان ندارد: عرض ردیف و محتوا، و جای آیتم‌ها را خودمان می‌دهیم.
 * scrollLeft در راست‌به‌چپ مثل مرورگرهای امروزی از ۰ به منفی می‌رود.
 */
function page( input, { width = 300, content = 900, reduced = false, io = true } = {} ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup( input ) }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true } );
	const w = dom.window;
	const observers = [];
	w.matchMedia = ( q ) => ( { matches: reduced && q.includes( 'reduce' ) } );
	if ( io ) {
		w.IntersectionObserver = class { constructor( cb ) { this.cb = cb; observers.push( this ); } observe( el ) { this.el = el; } disconnect() { this.off = true; } fire() { this.cb( [ { isIntersecting: true, target: this.el } ] ); } };
	}
	const list = w.document.querySelector( '.tk-cats__list' );
	let left = 0;
	const scrolls = [];
	Object.defineProperty( list, 'clientWidth', { get: () => width } );
	Object.defineProperty( list, 'scrollWidth', { get: () => content } );
	Object.defineProperty( list, 'scrollLeft', { get: () => left, set: ( v ) => { left = Math.max( -( content - width ), Math.min( 0, v ) ); } } );
	list.scrollBy = ( o ) => { scrolls.push( o ); list.scrollLeft = left + o.left; };
	list.getBoundingClientRect = () => ( { left: 0, right: width, width } );
	// آیتم iام از راست چیده می‌شود (عرض ۱۰۰)، با اسکرول جابه‌جا می‌شود
	Array.from( list.children ).forEach( ( li, i ) => {
		li.getBoundingClientRect = () => { const r = width - i * 100 - left; return { left: r - 100, right: r, width: 100 }; };
	} );
	w.eval( src );
	w.tektoCats.init();
	const q = ( s ) => w.document.querySelector( s );
	return { w, list, q, observers, scrolls, root: q( '.tk-cats' ), get left() { return left; } };
}

const pointer = ( w, type, x ) => {
	const e = new w.MouseEvent( type, { bubbles: true, cancelable: true, clientX: x, button: 0 } );
	Object.defineProperty( e, 'pointerType', { value: 'mouse' } );
	Object.defineProperty( e, 'pointerId', { value: 1 } );
	return e;
};

const tests = {
	'fits: no arrows, both edges reached, nothing to fade'() {
		const t = page( { count: 3 }, { width: 600, content: 600 } );
		assert.equal( t.root.classList.contains( 'is-scrollable' ), false );
		assert.ok( t.root.classList.contains( 'is-at-start' ) && t.root.classList.contains( 'is-at-end' ) );
		assert.equal( t.q( '.tk-cats__arrow--prev' ).hidden, true );
		assert.equal( t.q( '.tk-cats__arrow--next' ).hidden, true );
	},

	'overflow (RTL): arrows appear, edge state follows the scroll'() {
		const t = page( { count: 9 } );
		const prev = t.q( '.tk-cats__arrow--prev' );
		const next = t.q( '.tk-cats__arrow--next' );
		assert.ok( t.root.classList.contains( 'is-scrollable' ) );
		assert.equal( next.hidden, false );
		assert.equal( prev.disabled, true, 'at the start' );
		assert.equal( next.disabled, false );

		next.click();
		assert.equal( t.scrolls[ 0 ].left, -240, 'forward in RTL = toward negative scrollLeft, 80% of the row' );
		t.list.dispatchEvent( new t.w.Event( 'scroll' ) );
		return new Promise( ( r ) => t.w.requestAnimationFrame( r ) ).then( () => {
			assert.equal( t.root.classList.contains( 'is-at-start' ), false );
			assert.equal( prev.disabled, false );
			t.list.scrollLeft = -600;
			t.list.dispatchEvent( new t.w.Event( 'scroll' ) );
			return new Promise( ( r ) => t.w.requestAnimationFrame( r ) );
		} ).then( () => {
			assert.ok( t.root.classList.contains( 'is-at-end' ) );
			assert.equal( next.disabled, true );
			prev.click();
			assert.equal( t.scrolls[ 1 ].left, 240 );
			assert.equal( t.scrolls[ 1 ].behavior, 'smooth' );
		} );
	},

	'active item out of view is centred inside the row only'() {
		const t = page( { count: 9, active: 6 } );
		// آیتم ۶: چپ = 300 - 700 = -400 → وسطش -350؛ وسط ردیف 150 → 500 به چپ
		assert.equal( t.left, -500 );
		const visible = page( { count: 9, active: 1 } );
		assert.equal( visible.left, 0, 'already visible → no jump' );
		const off = page( { count: 9, active: 6, settings: { scroll_active: '' } } );
		assert.equal( off.left, 0 );
	},

	'mouse drag scrolls and swallows the click that ends it'() {
		const t = page( { count: 9 } );
		t.list.dispatchEvent( pointer( t.w, 'pointerdown', 200 ) );
		t.list.dispatchEvent( pointer( t.w, 'pointermove', 260 ) );
		assert.ok( t.root.classList.contains( 'is-dragging' ) );
		assert.equal( t.left, -60, 'drag right in RTL reveals later items' );
		t.list.dispatchEvent( pointer( t.w, 'pointerup', 260 ) );
		assert.equal( t.root.classList.contains( 'is-dragging' ), false );

		let opened = 0;
		t.w.document.addEventListener( 'click', ( e ) => { if ( ! e.defaultPrevented ) { opened++; } } );
		t.q( '.tk-cats__link' ).click();
		assert.equal( opened, 0, 'click after drag cancelled' );
		t.q( '.tk-cats__link' ).click();
		assert.equal( opened, 1, 'next real click goes through' );
	},

	'tiny pointer jitter is a click, not a drag; drag off = no handlers'() {
		const t = page( { count: 9 } );
		t.list.dispatchEvent( pointer( t.w, 'pointerdown', 200 ) );
		t.list.dispatchEvent( pointer( t.w, 'pointermove', 203 ) );
		assert.equal( t.left, 0 );
		assert.equal( t.root.classList.contains( 'is-dragging' ), false );

		const off = page( { count: 9, settings: { drag: '' } } );
		off.list.dispatchEvent( pointer( off.w, 'pointerdown', 200 ) );
		off.list.dispatchEvent( pointer( off.w, 'pointermove', 280 ) );
		assert.equal( off.left, 0 );
		assert.equal( off.root.classList.contains( 'is-draggable' ), false );
	},

	'entrance: armed until visible; skipped with reduced motion or when turned off'() {
		const t = page( { count: 4 } );
		assert.ok( t.root.classList.contains( 'is-armed' ) );
		assert.ok( t.root.classList.contains( 'is-watching' ), 'script took over: no CSS fallback reveal' );
		assert.match( markup( { count: 4 } ), /tk-cats--in-fade-up[^"]* is-armed"/, 'server arms it before any script' );
		assert.equal( t.root.classList.contains( 'is-in' ), false );
		t.observers[ 0 ].fire();
		assert.ok( t.root.classList.contains( 'is-in' ) );
		assert.ok( t.observers[ 0 ].off );

		assert.equal( page( { count: 4 }, { reduced: true } ).root.classList.contains( 'is-armed' ), false );
		assert.equal( page( { count: 4, settings: { entrance: 'none' } } ).root.classList.contains( 'is-armed' ), false );
		assert.equal( page( { count: 4 }, { io: false } ).root.classList.contains( 'is-armed' ), false, 'no IntersectionObserver → content visible' );
	},

	'destroy removes state; init is idempotent'() {
		const t = page( { count: 9 } );
		const inst = t.root.tektoCats;
		t.w.tektoCats.init();
		assert.equal( t.root.tektoCats, inst );
		inst.destroy();
		assert.equal( t.root.classList.contains( 'is-scrollable' ), false );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
