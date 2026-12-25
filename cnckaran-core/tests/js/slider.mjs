/**
 * تست رفتاری اسکریپت اسلایدر روی مارکاپ واقعی سرور:  node tests/js/slider.mjs
 */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/product-slider.js', 'utf8' );

const markup = ( input ) => execFileSync( 'php', [ root + 'tests/js/slider-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );
const tick = () => new Promise( ( r ) => setTimeout( r, 20 ) );

function page( html, { swiper = true, responses = [] } = {} ) {
	const dom = new JSDOM( `<body>${ html }</body>`, { runScripts: 'outside-only', url: 'https://shop.test/' } );
	const w = dom.window;
	const made = [];
	const fetched = [];

	if ( swiper ) {
		w.Swiper = class {
			constructor( el, opts ) {
				this.el = el;
				this.opts = opts;
				this.destroyed = false;
				made.push( this );
			}
			destroy() {
				this.destroyed = true;
			}
		};
	}

	// هر fetch به ترتیب یکی از پاسخ‌های آماده را می‌گیرد؛ پاسخ می‌تواند تأخیر داشته باشد
	w.fetch = ( url ) => {
		fetched.push( url );
		const r = responses.shift() || { html: '', count: 0 };
		return new Promise( ( resolve ) => setTimeout( () => resolve( { ok: true, json: () => Promise.resolve( r ) } ), r.delay || 0 ) );
	};

	w.eval( src );
	w.cnckaranProductSlider.init();
	const events = [];
	w.document.addEventListener( 'cnckaran:sync-loaded', ( e ) => events.push( e.detail ) );

	return {
		w, made, fetched, events,
		q: ( s ) => w.document.querySelector( s ),
		sync: ( sync, filters ) => w.document.dispatchEvent( new w.CustomEvent( 'cnckaran:sync', { detail: { sync, filters } } ) ),
	};
}

const tests = {
	'starts swiper with the server config and the arrows'() {
		const t = page( markup( {} ) );
		assert.equal( t.made.length, 1 );
		const o = t.made[ 0 ].opts;
		assert.equal( o.slidesPerView, 1.55, 'mobile base' );
		assert.equal( o.breakpoints[ 1025 ].slidesPerView, 4 );
		assert.equal( o.navigation.prevEl, t.q( '.ck-ps__arrow--prev' ) );
		assert.equal( o.navigation.nextEl, t.q( '.ck-ps__arrow--next' ) );
		assert.equal( o.navigation.disabledClass, 'is-disabled' );
		assert.ok( t.q( '.ck-ps' ).classList.contains( 'is-ready' ) );
	},

	'loop is turned off when there are not enough cards'() {
		assert.equal( page( markup( { slides: 3, settings: { loop: 'yes' } } ) ).made[ 0 ].opts.loop, false );
		assert.equal( page( markup( { slides: 9, settings: { loop: 'yes' } } ) ).made[ 0 ].opts.loop, true );
	},

	'no swiper available: CSS layout stays, nothing breaks'() {
		const t = page( markup( {} ), { swiper: false } );
		assert.ok( ! t.q( '.ck-ps' ).classList.contains( 'is-ready' ) );
		assert.ok( t.q( '.ck-ps' ).classList.contains( 'is-static' ), 'the skeleton goes away' );
		assert.equal( t.q( '.swiper-wrapper' ).children.length, 6 );
	},

	async 'sync event reloads only the matching slider'() {
		const html = markup( { settings: { sync_id: 'offers' } } ) + markup( { settings: { sync_id: 'other' } } );
		const t = page( html, { responses: [ { html: '<div class="swiper-slide ck-ps__slide">X</div>', count: 1, total: 9 } ] } );
		t.sync( 'offers', { categories: [ 12, 15 ] } );
		await tick();

		assert.equal( t.fetched.length, 1 );
		const url = new URL( t.fetched[ 0 ] );
		assert.equal( url.pathname, '/wp-json/cnckaran/v1/product-slider' );
		assert.equal( url.searchParams.get( 'post_id' ), '7' );
		assert.equal( url.searchParams.get( 'element_id' ), 'e1' );
		assert.deepEqual( url.searchParams.getAll( 'categories[]' ), [ '12', '15' ] );

		const [ first, second ] = t.w.document.querySelectorAll( '.ck-ps' );
		assert.equal( first.querySelector( '.swiper-wrapper' ).textContent, 'X' );
		assert.equal( second.querySelectorAll( '.swiper-slide' ).length, 6, 'other slider untouched' );
		assert.ok( t.made[ 0 ].destroyed, 'old swiper destroyed' );
		assert.equal( t.made.length, 3, 'new swiper for the reloaded slider' );
		assert.deepEqual( JSON.parse( JSON.stringify( t.events ) ), [ { sync: 'offers', element: 'e1', count: 1, total: 9 } ] );
		assert.ok( ! first.classList.contains( 'is-loading' ) );
	},

	async 'a slow old response never overwrites a newer one'() {
		const t = page( markup( { settings: { sync_id: 's' } } ), { responses: [
			{ html: '<div class="swiper-slide">OLD</div>', count: 1, delay: 60 },
			{ html: '<div class="swiper-slide">NEW</div>', count: 1 },
		] } );
		t.sync( 's', { categories: [ 1 ] } );
		t.sync( 's', { categories: [ 2 ] } );
		await new Promise( ( r ) => setTimeout( r, 120 ) );
		assert.equal( t.q( '.swiper-wrapper' ).textContent, 'NEW' );
	},

	async 'stylesheets from a reload are added once'() {
		const css = '<link rel="stylesheet" id="local-31-css" href="https://shop.test/local-31.css">';
		const t = page( markup( { settings: { sync_id: 's' } } ), { responses: [
			{ html: '<div class="swiper-slide">A</div>', count: 1, styles: css },
			{ html: '<div class="swiper-slide">B</div>', count: 1, styles: css },
		] } );
		await t.w.cnckaranProductSlider.reload( 's', {} );
		await t.w.cnckaranProductSlider.reload( 's', { term: 3 } );
		assert.equal( t.fetched.length, 2 );
		assert.equal( t.w.document.querySelectorAll( '#local-31-css' ).length, 1 );
		assert.equal( t.q( '#local-31-css' ).parentNode, t.w.document.head );
	},

	async 'empty result shows the empty message'() {
		const t = page( markup( { settings: { sync_id: 's' } } ), { responses: [ { html: '', count: 0 } ] } );
		await t.w.cnckaranProductSlider.reload( 's', { categories: [ 99 ] } );
		assert.equal( t.q( '.ck-ps__empty' ).hidden, false );
		assert.ok( t.q( '.ck-ps' ).classList.contains( 'ck-ps--empty' ) );
		assert.equal( t.q( '.ck-ps__empty' ).textContent, 'خالی' );
	},

	async 'skeleton on filter stays long enough not to flash'() {
		const t = page( markup( { settings: { sync_id: 's', skeleton_filter: 'yes' } } ), { responses: [ { html: '<div class="swiper-slide">X</div>', count: 1 } ] } );
		assert.ok( t.q( '.ck-ps__skeleton .ck-sk__card' ) );
		const done = t.w.cnckaranProductSlider.reload( 's', { term: 3 } );
		await new Promise( ( r ) => setTimeout( r, 100 ) );
		assert.ok( t.q( '.ck-ps' ).classList.contains( 'is-loading' ) );
		await done;
		assert.ok( ! t.q( '.ck-ps' ).classList.contains( 'is-loading' ) );
		assert.equal( t.q( '.swiper-wrapper' ).textContent, 'X' );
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
