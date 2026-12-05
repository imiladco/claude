/** تست رفتاری اسکریپت اسلایدر تب‌دار روی مارکاپ واقعی سرور:  node tests/js/tab-slider.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/tab-slider.js', 'utf8' );
const markup = ( input ) => execFileSync( 'php', [ root + 'tests/js/tab-slider-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );

function page( input = {}, { reduced = false, dir = 'rtl', geo = false } = {} ) {
	const dom = new JSDOM( `<html dir="${ dir }"><body><div id="out">out</div>${ markup( input ) }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true } );
	const w = dom.window;
	const observers = [];
	w.matchMedia = ( q ) => ( { matches: reduced && q.includes( 'reduce' ) } );
	w.IntersectionObserver = class { constructor( cb ) { this.cb = cb; observers.push( this ); } observe() {} disconnect() {} fire( v ) { this.cb( [ { isIntersecting: v } ] ); } };
	// jsdom: جهت محاسبه نمی‌شود
	w.getComputedStyle = () => ( { direction: dir, getPropertyValue: () => '' } );
	if ( geo ) {
		// jsdom چیدمان ندارد: هر تب ۱۰۰ پیکسل با فاصلهٔ ۲۰، نام ۸۰ پیکسل
		const tabsOf = ( el ) => Array.from( el.parentNode.children ).filter( ( x ) => x.classList.contains( 'tk-ts__tab' ) );
		Object.defineProperty( w.HTMLElement.prototype, 'offsetWidth', { configurable: true, get() { return this.classList.contains( 'tk-ts__tab' ) ? 100 : this.classList.contains( 'tk-ts__name' ) ? 80 : 0; } } );
		Object.defineProperty( w.HTMLElement.prototype, 'offsetLeft', { configurable: true, get() { return this.classList.contains( 'tk-ts__tab' ) ? tabsOf( this ).indexOf( this ) * 120 : 0; } } );
	}
	w.eval( src );
	w.tektoTabSlider.init();
	const q = ( s ) => w.document.querySelector( s );
	const qa = ( s ) => Array.from( w.document.querySelectorAll( s ) );
	const el = q( '.tk-ts' );
	return { w, q, qa, el, s: el.tektoTs, observers, active: () => qa( '.tk-ts__slide' ).findIndex( ( x ) => x.classList.contains( 'is-active' ) ) };
}

const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const ptr = ( w, type, x, y = 100, id = 1, kind = 'touch' ) => {
	const e = new w.MouseEvent( type, { bubbles: true, cancelable: true, clientX: x, clientY: y, button: 0 } );
	Object.defineProperty( e, 'pointerType', { value: kind } );
	Object.defineProperty( e, 'pointerId', { value: id } );
	return e;
};

const tests = {
	'text tabs: ink placed under the active tab, follows it, restarts with the clock'() {
		const t = page( { text: true, settings: { autoplay: 'yes' } }, { geo: true } );
		const st = t.el.style;
		const list = t.q( '.tk-ts__tabs' );
		const ink = t.q( '.tk-ts__ink' );
		assert.ok( list.classList.contains( 'has-ink' ) );
		assert.equal( st.getPropertyValue( '--tk-ts-ink-x' ), '50px' );
		assert.equal( st.getPropertyValue( '--tk-ts-ink-tw' ), '100px' );
		assert.equal( st.getPropertyValue( '--tk-ts-ink-nw' ), '80px' );
		assert.ok( ink.classList.contains( 'is-running' ), 'ink progress with autoplay' );
		assert.ok( ! ink.classList.contains( 'is-moving' ), 'no stretch on first placement' );
		t.qa( '.tk-ts__tab' )[ 2 ].click();
		assert.equal( st.getPropertyValue( '--tk-ts-ink-x' ), '290px' );
		assert.ok( ink.classList.contains( 'is-moving' ) );
		assert.equal( t.qa( '.tk-ts__tab' ).length, 4, 'ink is not a tab' );
		t.s.destroy();
		assert.ok( ! ink.classList.contains( 'is-running' ) && ! ink.classList.contains( 'is-moving' ) );
	},

	'text tabs: hidden row (no width) leaves the CSS fallback underline'() {
		const t = page( { text: true } );
		assert.ok( ! t.q( '.tk-ts__tabs' ).classList.contains( 'has-ink' ) );
		assert.ok( ! t.el.classList.contains( 'has-autoplay' ), 'no autoplay by default' );
		assert.equal( t.q( '.tk-ts__arrows' ), null );
	},

	'init: start slide live, others inert + hidden, autoplay clock running'() {
		const t = page();
		assert.equal( t.active(), 0 );
		assert.deepEqual( t.qa( '.tk-ts__slide' ).map( ( s ) => s.inert ), [ false, true, true, true ] );
		assert.ok( t.el.classList.contains( 'has-autoplay' ) );
		assert.ok( t.q( '.tk-ts__clock' ).classList.contains( 'is-running' ) );
	},

	async 'tab click: classes, aria, roving tabindex, dots, direction (RTL next = from left)'() {
		const t = page( { settings: { speed: 150 } } );
		t.qa( '.tk-ts__tab' )[ 2 ].click();
		assert.equal( t.active(), 2 );
		const sl = t.qa( '.tk-ts__slide' );
		assert.ok( sl[ 2 ].classList.contains( 'is-entering' ) && sl[ 2 ].classList.contains( 'is-fresh' ) );
		assert.ok( sl[ 0 ].classList.contains( 'is-leaving' ) && ! sl[ 0 ].classList.contains( 'is-fresh' ) );
		assert.equal( sl[ 0 ].getAttribute( 'aria-hidden' ), 'true' );
		assert.equal( sl[ 2 ].hasAttribute( 'aria-hidden' ), false );
		assert.equal( t.q( '.tk-ts__track' ).style.getPropertyValue( '--tk-ts-x' ), '-1' );
		assert.equal( t.q( '.tk-ts__track' ).style.getPropertyValue( '--tk-ts-cl' ), '0%' );
		const tabs = t.qa( '.tk-ts__tab' );
		assert.deepEqual( tabs.map( ( x ) => x.getAttribute( 'aria-selected' ) ), [ 'false', 'false', 'true', 'false' ] );
		assert.deepEqual( tabs.map( ( x ) => x.tabIndex ), [ -1, -1, 0, -1 ] );
		assert.ok( tabs[ 2 ].classList.contains( 'is-fresh' ) );
		const dots = t.qa( '.tk-ts__dot' );
		assert.equal( dots[ 2 ].getAttribute( 'aria-current' ), 'true' );
		assert.deepEqual( dots.map( ( d ) => d.style.getPropertyValue( '--d' ) ), [ '2', '1', '0', '1' ] );
		await sleep( 260 );
		assert.ok( ! sl[ 0 ].classList.contains( 'is-leaving' ) && ! sl[ 2 ].classList.contains( 'is-entering' ), 'settled' );
	},

	'arrows + loop; LTR next comes from the right'() {
		const t = page( {}, { dir: 'ltr' } );
		t.q( '.tk-ts__arrow--prev' ).click();
		assert.equal( t.active(), 3, 'prev from first wraps' );
		t.q( '.tk-ts__arrow--next' ).click();
		assert.equal( t.active(), 0 );
		assert.equal( t.q( '.tk-ts__track' ).style.getPropertyValue( '--tk-ts-x' ), '1' );
	},

	'no loop: edges disable the arrows, clock stops on the last slide'() {
		const t = page( { settings: { loop: '' } } );
		assert.equal( t.q( '.tk-ts__arrow--prev' ).disabled, true );
		t.qa( '.tk-ts__tab' )[ 3 ].click();
		assert.equal( t.q( '.tk-ts__arrow--next' ).disabled, true );
		assert.equal( t.q( '.tk-ts__clock' ).classList.contains( 'is-running' ), false );
		t.q( '.tk-ts__arrow--next' ).click();
		assert.equal( t.active(), 3 );
	},

	'clock end = next slide; children animations ignored'() {
		const t = page();
		const end = ( target ) => target.dispatchEvent( new t.w.Event( 'animationend', { bubbles: true } ) );
		end( t.q( '.tk-ts__tab .tk-ts__tile' ) );
		assert.equal( t.active(), 0 );
		end( t.q( '.tk-ts__clock' ) );
		assert.equal( t.active(), 1 );
		assert.ok( t.q( '.tk-ts__clock' ).classList.contains( 'is-running' ), 'clock restarted' );
	},

	'pause reasons stack: hover, off-screen, hidden page'() {
		const t = page();
		t.el.dispatchEvent( new t.w.MouseEvent( 'mouseenter' ) );
		t.observers[ 0 ].fire( false );
		assert.ok( t.el.classList.contains( 'is-paused' ) );
		t.el.dispatchEvent( new t.w.MouseEvent( 'mouseleave' ) );
		assert.ok( t.el.classList.contains( 'is-paused' ), 'still off-screen' );
		t.observers[ 0 ].fire( true );
		assert.ok( ! t.el.classList.contains( 'is-paused' ) );
	},

	'keyboard tabs: RTL arrows, Home/End, focus follows'() {
		const t = page();
		const tabs = t.qa( '.tk-ts__tab' );
		tabs[ 0 ].focus();
		const key = ( k ) => t.q( '.tk-ts__tabs' ).dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: k, bubbles: true, cancelable: true } ) );
		key( 'ArrowLeft' );
		assert.equal( t.active(), 1 );
		assert.equal( t.w.document.activeElement, tabs[ 1 ] );
		key( 'End' );
		assert.equal( t.active(), 3 );
		key( 'ArrowLeft' );
		assert.equal( t.active(), 0, 'wraps' );
		key( 'ArrowRight' );
		assert.equal( t.active(), 3 );
		assert.ok( t.el.classList.contains( 'is-paused' ), 'keyboard focus pauses autoplay' );
	},

	'swipe (RTL): drag right = next, short drag snaps back, link click swallowed after drag'() {
		const t = page();
		const vp = t.q( '.tk-ts__viewport' );
		Object.defineProperty( vp, 'clientWidth', { value: 400 } );
		vp.dispatchEvent( ptr( t.w, 'pointerdown', 100 ) );
		t.w.dispatchEvent( ptr( t.w, 'pointermove', 140 ) );
		assert.equal( t.qa( '.tk-ts__slide' )[ 0 ].style.translate, '20px 0', 'follows finger at half speed' );
		assert.ok( t.el.classList.contains( 'is-dragging' ) && t.el.classList.contains( 'is-paused' ) );
		t.w.dispatchEvent( ptr( t.w, 'pointermove', 220 ) );
		t.w.dispatchEvent( ptr( t.w, 'pointerup', 220 ) );
		assert.equal( t.active(), 1 );
		assert.ok( ! t.el.classList.contains( 'is-dragging' ) && ! t.el.classList.contains( 'is-paused' ) );
		let followed = false;
		t.q( '.tk-ts__slide.is-active a' ).addEventListener( 'click', () => { followed = true; } );
		t.q( '.tk-ts__slide.is-active a' ).click();
		assert.equal( followed, false, 'click right after a drag is swallowed' );
	},

	async 'swipe: vertical scroll ignored; mouse needs mouse_drag'() {
		const t = page();
		const vp = t.q( '.tk-ts__viewport' );
		vp.dispatchEvent( ptr( t.w, 'pointerdown', 100, 100 ) );
		t.w.dispatchEvent( ptr( t.w, 'pointermove', 104, 160 ) );
		t.w.dispatchEvent( ptr( t.w, 'pointermove', 200, 170 ) );
		t.w.dispatchEvent( ptr( t.w, 'pointerup', 200, 170 ) );
		assert.equal( t.active(), 0 );
		vp.dispatchEvent( ptr( t.w, 'pointerdown', 100, 100, 2, 'mouse' ) );
		t.w.dispatchEvent( ptr( t.w, 'pointermove', 300, 100, 2, 'mouse' ) );
		t.w.dispatchEvent( ptr( t.w, 'pointerup', 300, 100, 2, 'mouse' ) );
		assert.equal( t.active(), 0 );
	},

	'reduced motion: no autoplay, instant switch'() {
		const t = page( {}, { reduced: true } );
		assert.equal( t.el.classList.contains( 'has-autoplay' ), false );
		t.qa( '.tk-ts__dot' )[ 1 ].click();
		assert.equal( t.active(), 1 );
		assert.equal( t.qa( '.tk-ts__slide' )[ 1 ].classList.contains( 'is-entering' ), false );
	},

	'event + destroy'() {
		const t = page();
		let got = null;
		t.el.addEventListener( 'tekto:slide', ( e ) => { got = e.detail; } );
		t.qa( '.tk-ts__tab' )[ 1 ].click();
		assert.deepEqual( JSON.parse( JSON.stringify( got ) ), { index: 1, auto: false } );
		t.s.destroy();
		t.qa( '.tk-ts__tab' )[ 2 ].click();
		assert.equal( t.active(), 1, 'listeners removed' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try {
		await fn();
		console.log( 'ok  ' + name );
	} catch ( e ) {
		failed++;
		console.error( 'FAIL ' + name + '\n' + e.stack );
	}
}
console.log( failed ? `${ failed } failed` : 'tab slider: all passed' );
process.exit( failed ? 1 : 0 );
