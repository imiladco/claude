/** تست رفتاری شمارش عدد و اسکرول وسط‌چین باکس‌های آیکون:  node tests/js/icon-box.mjs */
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/icon-box.js', 'utf8' );

function page( html, { io = true, reduce = false } = {} ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ html }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true } );
	const w = dom.window;
	const seen = [];
	w.matchMedia = () => ( { matches: reduce } );
	if ( io ) {
		w.IntersectionObserver = class {
			constructor( cb ) { this.cb = cb; }
			observe( el ) { seen.push( () => this.cb( [ { isIntersecting: true, target: el } ] ) ); }
			unobserve() {}
		};
	}
	w.eval( src );
	w.tektoIconBox.init();
	const q = ( s ) => w.document.querySelector( s );
	return { w, q, show: () => seen.forEach( ( f ) => f() ) };
}

const stat = ( v, ms = 300 ) => `<div class="tk-ib is-stat"><span class="tk-ib__stat" data-tk-count="${ ms }"><span class="tk-ib__num">${ v }</span><span class="tk-ib__affix is-suffix">+</span></span></div>`;
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

const tests = {
	'format keeps Persian digits and thousand separators'() {
		const { w } = page( '' );
		const { pattern, format } = w.tektoIconBox;
		const p = pattern( '۱۰.۰۰۰' );
		assert.equal( p.target, 10000 );
		assert.equal( format( p, 0 ), '۰' );
		assert.equal( format( p, 999 ), '۹۹۹' );
		assert.equal( format( p, 1234 ), '۱.۲۳۴' );
		assert.equal( format( p, 10000 ), '۱۰.۰۰۰' );
		assert.equal( format( pattern( '1,250,000' ), 1234567 ), '1,234,567' );
		assert.equal( format( pattern( '4.8' ), 31 ), '3.1', 'decimals keep fixed width' );
		assert.equal( format( pattern( '4.8' ), 0 ), '0.0' );
		assert.equal( pattern( 'بی‌نهایت' ), null );
	},

	'count-up starts at zero when visible and ends on the exact server text'() {
		const t = page( stat( '۱۰.۰۰۰' ) );
		assert.equal( t.q( '.tk-ib__num' ).textContent, '۰' );
		assert.equal( t.q( '.tk-ib__stat' ).getAttribute( 'aria-label' ), '۱۰.۰۰۰+', 'screen readers hear the final value' );
		t.show();
		return wait( 120 ).then( () => {
			const mid = t.q( '.tk-ib__num' ).textContent;
			assert.ok( mid !== '۰' && mid !== '۱۰.۰۰۰', 'mid-way: ' + mid );
			return wait( 400 );
		} ).then( () => {
			assert.equal( t.q( '.tk-ib__num' ).textContent, '۱۰.۰۰۰' );
			assert.ok( ! t.q( '.tk-ib__stat' ).classList.contains( 'is-counting' ) );
		} );
	},

	'reduced motion or no IntersectionObserver: final number stays'() {
		assert.equal( page( stat( '۹۸' ), { reduce: true } ).q( '.tk-ib__num' ).textContent, '۹۸' );
		assert.equal( page( stat( '۹۸' ), { io: false } ).q( '.tk-ib__num' ).textContent, '۹۸' );
		assert.equal( page( stat( 'بی‌نهایت' ) ).q( '.tk-ib__num' ).textContent, 'بی‌نهایت' );
	},

	'centred scroll: middle item lands in the centre, stops after user touch'() {
		const t = page( '<div class="tk-ibs" style="--tk-ibs-start: middle"><div class="tk-ibs__item"></div><div class="tk-ibs__item"></div><div class="tk-ibs__item"></div></div>' );
		const list = t.q( '.tk-ibs' );
		const items = [ ...list.children ];
		Object.defineProperty( list, 'scrollWidth', { value: 900 } );
		Object.defineProperty( list, 'clientWidth', { value: 390 } );
		list.getBoundingClientRect = () => ( { left: 0, width: 390 } );
		items.forEach( ( el, i ) => { el.getBoundingClientRect = () => ( { left: 20 + i * 300 - list.scrollLeft, width: 260 } ); } );
		t.w.tektoIconBox.middle( list );
		assert.equal( list.scrollLeft, 20 + 300 + 130 - 195, 'item centre (450) − list centre (195)' );

		list.scrollLeft = 0;
		list.dispatchEvent( new t.w.Event( 'pointerdown' ) );
		t.w.tektoIconBox.middle( list );
		assert.equal( list.scrollLeft, 0, 'user scrolled: leave it' );
	},

	'other modes or no overflow: untouched'() {
		const t = page( '<div class="tk-ibs" style="--tk-ibs-start: none"><div class="tk-ibs__item"></div></div>' );
		const list = t.q( '.tk-ibs' );
		Object.defineProperty( list, 'scrollWidth', { value: 900 } );
		t.w.tektoIconBox.middle( list );
		assert.equal( list.scrollLeft, 0 );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
