/** تست رفتاری اسکریپت برندها روی مارکاپ واقعی سرور:  node tests/js/brands.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/brands.js', 'utf8' );
const markup = ( input ) => execFileSync( 'php', [ root + 'tests/js/brands-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );

function page( html ) {
	const dom = new JSDOM( `<body>${ html }</body>`, { runScripts: 'outside-only' } );
	const w = dom.window;
	const made = [];
	w.Swiper = class { constructor( el, opts ) { this.opts = opts; made.push( this ); } destroy() {} };
	w.eval( src );
	w.tektoBrands.init();
	return { w, made, q: ( s ) => w.document.querySelector( s ) };
}

const tests = {
	'centred carousel with arrows from the header'() {
		const t = page( markup( { count: 12 } ) );
		const o = t.made[ 0 ].opts;
		assert.equal( o.centeredSlides, true );
		assert.equal( o.loop, true );
		assert.equal( o.slidesPerView, 3, 'mobile base' );
		assert.equal( o.breakpoints[ 768 ].slidesPerView, 6 );
		assert.equal( o.navigation.prevEl, t.q( '.tk-brands__arrow--prev' ) );
		assert.ok( t.q( '.tk-brands' ).classList.contains( 'is-ready' ) );
	},

	'few brands: no loop, start from the middle so the centre is filled'() {
		const o = page( markup( { count: 5 } ) ).made[ 0 ].opts;
		assert.equal( o.loop, false );
		assert.equal( o.initialSlide, 2 );
	},

	'hover-only highlight: not centred, no forced start'() {
		const o = page( markup( { count: 5, settings: { highlight: 'hover' } } ) ).made[ 0 ].opts;
		assert.equal( o.centeredSlides, false );
		assert.equal( o.initialSlide, undefined );
	},

	'without arrows the carousel still runs'() {
		const t = page( markup( { count: 9, settings: { show_arrows: '' } } ) );
		assert.equal( t.made[ 0 ].opts.navigation, undefined );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
