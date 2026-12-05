/** تست رفتاری فیلتر محصولات + همگام‌سازی:  node tests/js/filter.mjs */
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const loop = readFileSync( root + 'assets/js/widgets/loop.js', 'utf8' );
const filter = readFileSync( root + 'assets/js/widgets/product-filter.js', 'utf8' );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const flush = async () => { for ( let i = 0; i < 8; i++ ) { await wait( 0 ); } };

const PRODUCTS = [ { t: 'فلوک ۱۱۷', sub: '11', brand: '30' }, { t: 'یونیتی', sub: '11', brand: '31' }, { t: 'تستر', sub: '12', brand: '30' } ];
const opts = ( items, param, sel, logic = 'or' ) => `<section class="tk-pf__group is-open" data-key="${ param.slice( 3 ) }" data-param="${ param }" data-logic="${ logic }"><button type="button" class="tk-pf__head" aria-expanded="true">t</button><div class="tk-pf__body"><div class="tk-pf__inner"><fieldset><input type="search" class="tk-pf__search"><ul class="tk-pf__list"><li class="tk-pf__item tk-pf__item--all"><label><input type="checkbox" class="tk-pf__input tk-pf__all"${ sel.length ? '' : ' checked' }></label></li>${ items.map( ( [ v, n ] ) => `<li class="tk-pf__item${ sel.includes( v ) ? ' is-selected' : '' }" data-name="${ n }"><label><input type="checkbox" class="tk-pf__input" value="${ v }"${ sel.includes( v ) ? ' checked' : '' }>${ n }</label></li>` ).join( '' ) }</ul><p class="tk-pf__none" hidden></p></fieldset></div></div></section>`;

function page( url ) {
	const u = new URL( url );
	const sub = ( u.searchParams.get( 'pf_sub' ) || '' ).split( ',' ).filter( Boolean );
	const brand = ( u.searchParams.get( 'pf_brand' ) || '' ).split( ',' ).filter( Boolean );
	const found = PRODUCTS.filter( ( p ) => ( ! sub.length || sub.includes( p.sub ) ) && ( ! brand.length || brand.includes( p.brand ) ) );
	const chips = [ ...sub.map( ( v ) => [ 'pf_sub', v ] ), ...brand.map( ( v ) => [ 'pf_brand', v ] ) ].map( ( [ p, v ] ) => `<button type="button" class="tk-pf__chip" data-param="${ p }" data-value="${ v }">${ v }</button>` ).join( '' );
	return `<html><head><noscript><style id="ns">.tk-pf__apply{display:inline-flex!important}</style><link rel="stylesheet" href="https://shop.test/ns.css"></noscript><style id="real">.x{}</style></head><body><div class="elementor-element elementor-widget" data-id="f1"><form class="tk-pf tk-pf--apply-instant" data-tk-pf='{"query":"archive","apply":"instant","remember":true,"uid":"f1"}' data-tk-sync="archive" data-tk-sync-replace><div class="tk-pf__chips">${ chips }<button type="button" class="tk-pf__clear">x</button></div>${ opts( [ [ '11', 'مولتی متر' ], [ '12', 'تست برق' ], [ '13', 'الف' ], [ '14', 'ب' ], [ '15', 'پ' ], [ '16', 'ت' ], [ '17', 'ث' ] ], 'pf_sub', sub ) }${ opts( [ [ '30', 'فلوک' ], [ '31', 'یونیتی' ] ], 'pf_brand', brand ) }<button type="submit" class="tk-pf__apply">a</button></form></div><div class="elementor-element elementor-widget elementor-widget-jet-listing-grid" data-id="g1">${ found.map( ( p ) => `<div class="jet-listing-grid__item">${ p.t }</div>` ).join( '' ) }</div></body></html>`;
}

function setup( url = 'https://shop.test/product-category/m/page/2/?orderby=price&keyword=x' ) {
	const dom = new JSDOM( page( url ), { runScripts: 'outside-only', pretendToBeVisual: true, url, virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const calls = [];
	w.fetch = ( u ) => { calls.push( u ); return Promise.resolve( { ok: true, text: () => Promise.resolve( page( u ) ) } ); };
	w.scrollTo = () => {};
	w.eval( loop );
	w.eval( filter );
	w.tektoProductFilter.init();
	const q = ( s ) => w.document.querySelector( s );
	const check = ( v, on = true ) => { const i = q( `.tk-pf__input[value="${ v }"]` ); i.checked = on; i.dispatchEvent( new w.Event( 'change', { bubbles: true } ) ); return i; };
	const items = () => [ ...w.document.querySelectorAll( '.jet-listing-grid__item' ) ].map( ( e ) => e.textContent );
	return { w, q, calls, check, items };
}

const tests = {
	async 'no-JS styles in the fetched page (noscript) are never adopted; real new styles are'() {
		const t = setup();
		t.w.document.getElementById( 'real' ).remove();
		t.w.document.querySelector( 'noscript' ).remove(); // jsdom خودِ صفحه را هم بدون اسکریپت خوانده؛ مثل مرورگر، اینجا نباشد
		t.check( '11' );
		await wait( 350 );
		await flush();
		assert.equal( t.calls.length, 1 );
		assert.equal( t.w.document.querySelectorAll( 'head style#ns' ).length, 0, 'noscript style stays out (Apply buttons would show)' );
		assert.equal( t.w.document.querySelectorAll( 'head > link[href="https://shop.test/ns.css"]' ).length, 0 );
		assert.ok( t.w.document.getElementById( 'real' ), 'ordinary missing style still adopted' );
	},

	async 'quick clicks become one request; OR inside, AND between; page reset; other params kept'() {
		const t = setup();
		t.check( '11' );
		t.check( '12' );
		t.check( '30' );
		await wait( 350 );
		await flush();
		assert.equal( t.calls.length, 1 );
		const u = new URL( t.calls[ 0 ] );
		assert.equal( u.pathname, '/product-category/m/' );
		assert.equal( u.searchParams.get( 'pf_sub' ), '11,12' );
		assert.equal( u.searchParams.get( 'pf_brand' ), '30' );
		assert.equal( u.searchParams.get( 'orderby' ), 'price' );
		assert.equal( u.searchParams.get( 'keyword' ), 'x' );
		assert.deepEqual( t.items(), [ 'فلوک ۱۱۷', 'تستر' ] );
		assert.equal( t.w.location.search.includes( 'pf_sub=11%2C12' ), true, 'URL pushed' );
	},

	async 'the filter itself is refreshed; open state, scroll and focus carried over'() {
		const t = setup();
		t.q( '[data-key="brand"] .tk-pf__head' ).click();
		const list = t.q( '[data-key="sub"] .tk-pf__list' );
		list.scrollTop = 40;
		list.dispatchEvent( new t.w.Event( 'scroll' ) );
		const input = t.q( '.tk-pf__input[value="11"]' );
		input.focus();
		// لحظهٔ درج نسخهٔ تازه: جعبهٔ بسته از همان اول بسته است (هیچ باز و بسته شدنی دیده نشود)
		const atInsert = [];
		const replaceWith = t.w.Element.prototype.replaceWith;
		t.w.Element.prototype.replaceWith = function ( n ) {
			const g = n && n.querySelector && n.querySelector( '[data-key="brand"]' );
			if ( g ) {
				atInsert.push( g.classList.contains( 'is-open' ) );
			}
			return replaceWith.apply( this, arguments );
		};
		t.check( '11' );
		await wait( 350 );
		await flush();
		assert.deepEqual( atInsert, [ false ], 'already closed when inserted' );
		assert.notEqual( t.q( '.tk-pf__input[value="11"]' ), input, 'replaced with server version' );
		assert.ok( t.q( '.tk-pf__input[value="11"]' ).checked );
		assert.equal( t.q( '[data-key="brand"]' ).classList.contains( 'is-open' ), false, 'closed group stays closed' );
		assert.equal( t.q( '[data-key="brand"] .tk-pf__head' ).getAttribute( 'aria-expanded' ), 'false' );
		assert.equal( t.w.document.activeElement, t.q( '.tk-pf__input[value="11"]' ), 'keyboard focus back on the same option' );
		assert.ok( t.q( '.tk-pf__chip[data-value="11"]' ), 'chip from the server' );
	},

	async '«all» clears its group; chip and clear-all remove filters'() {
		const t = setup( 'https://shop.test/shop/?pf_sub=11&pf_brand=30' );
		const all = t.q( '[data-key="sub"] .tk-pf__all' );
		all.checked = true;
		all.dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		await wait( 350 );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.has( 'pf_sub' ), false );
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'pf_brand' ), '30' );

		t.q( '.tk-pf__chip[data-value="30"]' ).click();
		await flush();
		assert.equal( new URL( t.calls[ 1 ] ).searchParams.has( 'pf_brand' ), false, 'chip: immediately' );

		const t2 = setup( 'https://shop.test/shop/?pf_sub=11&pf_brand=30&orderby=price' );
		t2.q( '.tk-pf__clear' ).click();
		await flush();
		const u = new URL( t2.calls[ 0 ] );
		assert.equal( u.searchParams.has( 'pf_sub' ) || u.searchParams.has( 'pf_brand' ), false );
		assert.equal( u.searchParams.get( 'orderby' ), 'price', 'only filters removed' );
	},

	async 'button mode waits for «apply»'() {
		const t = setup();
		t.q( 'form' ).tektoFilter.cfg.apply = 'button';
		t.check( '11' );
		await wait( 400 );
		assert.equal( t.calls.length, 0 );
		t.q( 'form' ).dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await flush();
		assert.equal( new URL( t.calls[ 0 ] ).searchParams.get( 'pf_sub' ), '11' );
	},

	async 'collapse remembered; in-group search; no request for local actions'() {
		const t = setup();
		t.q( '[data-key="sub"] .tk-pf__head' ).click();
		assert.equal( t.w.sessionStorage.getItem( 'tk-pf:f1:sub' ), 'closed' );
		const s = t.q( '[data-key="sub"] .tk-pf__search' );
		s.value = 'تست';
		s.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		const visible = [ ...t.w.document.querySelectorAll( '[data-key="sub"] .tk-pf__item:not(.tk-pf__item--all):not(.is-filtered)' ) ].map( ( li ) => li.dataset.name );
		assert.deepEqual( visible, [ 'تست برق' ] );
		await wait( 350 );
		assert.equal( t.calls.length, 0 );

		// بارگذاری بعدی صفحه (همان پنجره/نشست): فرم تازه حالت ذخیره‌شده را می‌گیرد
		const holder = t.q( '[data-id="f1"]' );
		holder.innerHTML = new t.w.DOMParser().parseFromString( page( 'https://shop.test/shop/' ), 'text/html' ).querySelector( '[data-id="f1"]' ).innerHTML;
		t.w.tektoProductFilter.init();
		assert.equal( t.q( '[data-key="sub"]' ).classList.contains( 'is-open' ), false, 'state restored on next page load' );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
