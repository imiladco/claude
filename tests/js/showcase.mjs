/** تست رفتاری ویترین مقالات روی مارکاپ واقعی سرور:  node tests/js/showcase.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/post-showcase.js', 'utf8' );
const markup = ( input ) => execFileSync( 'php', [ root + 'tests/js/showcase-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );

/** viewport با عرض محتوای 1000px (بدون پدینگ) و جهت راست‌به‌چپ */
function page( input, width = 1300 ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup( input ) }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true } );
	const w = dom.window;
	Object.defineProperty( w, 'innerWidth', { value: width, configurable: true } );
	Object.defineProperty( w.HTMLElement.prototype, 'clientWidth', { get() { return this.classList.contains( 'tk-ps__viewport' ) ? 1000 : 0; } } );
	const real = w.getComputedStyle.bind( w );
	w.getComputedStyle = ( el ) => { const cs = real( el ); return new Proxy( cs, { get: ( t, k ) => k === 'direction' ? 'rtl' : k === 'paddingLeft' ? '0px' : t[ k ] } ); };
	w.eval( src );
	w.tektoShowcase.init();
	const q = ( s ) => w.document.querySelector( s );
	const qa = ( s ) => [ ...w.document.querySelectorAll( s ) ];
	return {
		w, q, qa,
		tx: () => parseFloat( /translate3d\(([-\d.]+)px/.exec( q( '.tk-ps__track' ).style.transform )[ 1 ] ),
		active: () => qa( '.tk-ps__slide' ).findIndex( ( s ) => s.classList.contains( 'is-active' ) ),
	};
}

const near = ( a, b, msg ) => assert.ok( Math.abs( a - b ) < 0.01, `${ msg }: ${ a } ≈ ${ b }` );

const tests = {
	'desktop: three fixed cards, the middle one featured, nothing moves'() {
		const t = page( { count: 6 } );
		assert.ok( t.q( '.tk-ps' ).classList.contains( 'is-spotlight' ) );
		assert.equal( t.active(), 1, 'the middle card is the featured one' );
		assert.equal( t.q( '.tk-ps__track' ).style.transform, '', 'no translation' );
		assert.equal( t.qa( '.tk-ps__dot' ).length, 0, 'no dots' );
		assert.equal( t.q( '.tk-ps__arrow--next' ).hidden, true, 'no arrows' );

		const ev = new t.w.MouseEvent( 'click', { bubbles: true, cancelable: true } );
		t.qa( '.tk-ps__slide' )[ 0 ].querySelector( 'a' ).dispatchEvent( ev );
		assert.equal( ev.defaultPrevented, false, 'a side card opens its article' );
		t.q( '.tk-ps__arrow--next' ).click();
		t.q( '.tk-ps__viewport' ).dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'ArrowLeft', bubbles: true } ) );
		assert.equal( t.active(), 1, 'still the same three cards' );
	},

	'mobile slider: starts at the first, one card per view, dots for all six'() {
		const t = page( { count: 6 }, 390 );
		assert.ok( t.q( '.tk-ps' ).classList.contains( 'is-slider' ) );
		assert.equal( t.active(), 0 );
		near( t.tx(), 0, 'first slide' );
		assert.equal( t.qa( '.tk-ps__dot' ).length, 6 );
		t.qa( '.tk-ps__dot' )[ 3 ].click();
		near( t.tx(), 3 * ( 1000 + 16 ), 'dot jumps to its slide' );
		assert.equal( t.q( '.tk-ps__dot.is-active' ), t.qa( '.tk-ps__dot' )[ 3 ] );
		assert.equal( t.qa( '.tk-ps__dot' )[ 0 ].getAttribute( 'data-dist' ), '3' );
	},

	'mobile: loop wraps around; without loop the arrows disable at the ends'() {
		const t = page( { count: 3, settings: { mobile_count: 3, show_arrows: 'yes' } }, 390 );
		t.q( '.tk-ps__arrow--next' ).click();
		t.q( '.tk-ps__arrow--next' ).click();
		t.q( '.tk-ps__arrow--next' ).click();
		assert.equal( t.active(), 0, 'after the last comes the first' );

		const n = page( { count: 3, settings: { mobile_count: 3, loop: '' } }, 390 );
		n.q( '.tk-ps__arrow--next' ).click();
		n.q( '.tk-ps__arrow--next' ).click();
		n.q( '.tk-ps__arrow--next' ).click();
		assert.equal( n.active(), 2 );
		assert.equal( n.q( '.tk-ps__arrow--next' ).disabled, true );
	},

	'mobile: several per view never leaves empty space at the end'() {
		const t = page( { count: 6, settings: { per_view: 3, mobile_gap: 20 } }, 390 );
		assert.equal( t.qa( '.tk-ps__dot' ).length, 4, 'six cards, three in view = four positions' );
		t.qa( '.tk-ps__dot' )[ 3 ].click();
		const w = ( 1000 - 40 ) / 3;
		near( t.tx(), 6 * w + 5 * 20 - 1000, 'clamped to the last full view' );
	},

	'tablet can follow the mobile slider'() {
		const t = page( { count: 6, settings: { tablet_layout: 'mobile' } }, 900 );
		assert.ok( t.q( '.tk-ps' ).classList.contains( 'is-slider' ) );
		const d = page( { count: 6 }, 900 );
		assert.ok( d.q( '.tk-ps' ).classList.contains( 'is-spotlight' ), 'default: tablet like desktop' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
