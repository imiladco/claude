/** تست رفتاری «منوی بخش‌ها»:  node tests/js/section-nav.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const js = readFileSync( root + 'assets/js/widgets/section-nav.js', 'utf8' );
const markup = execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state(); echo sn_render();
` ], { encoding: 'utf8' } );

function setup( sections ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup }${ sections }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/p/', virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const scrolls = [];
	w.scrollTo = ( o ) => scrolls.push( o );
	w.eval( js );
	w.tektoSectionNav.init();
	return { w, scrolls, items: [ ...w.document.querySelectorAll( '.tk-sn__item' ) ] };
}

const tests = {
	async 'tabs whose section is not on the page are hidden (e.g. no FAQ)'() {
		const t = setup( '<div id="description"></div><div class="elementor-widget-tekto-product-specs"></div><div id="reviews"></div>' );
		assert.deepEqual( t.items.map( ( a ) => a.hidden ), [ false, false, true, true, false ] );
		assert.equal( t.w.document.querySelector( '.tk-sn' ).hidden, false );
	},
	async 'no section at all → whole menu hidden'() {
		const t = setup( '' );
		assert.equal( t.w.document.querySelector( '.tk-sn' ).hidden, true );
	},
	async 'click scrolls smoothly to the section and activates the tab'() {
		const t = setup( '<div id="description"></div><div class="elementor-widget-tekto-product-faq"></div>' );
		t.items[ 3 ].click();
		assert.equal( t.scrolls.at( -1 ).behavior, 'smooth' );
		assert.ok( t.items[ 3 ].classList.contains( 'is-active' ) );
		assert.equal( t.items[ 3 ].getAttribute( 'aria-current' ), 'true' );
		assert.ok( ! t.items[ 0 ].classList.contains( 'is-active' ) );
		assert.equal( t.w.location.hash, '', 'hash off by default' );
	},
};
let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try {
		await fn();
		console.log( 'ok  ', name );
	} catch ( e ) {
		failed++;
		console.log( 'FAIL', name, '\n', e.message );
	}
}
console.log( failed ? `${ failed } failed` : 'all passed' );
process.exit( failed ? 1 : 0 );
