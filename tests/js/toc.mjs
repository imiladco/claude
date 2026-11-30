/** تست رفتاری فهرست مطالب روی مارکاپ واقعی سرور:  node tests/js/toc.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const src = readFileSync( root + 'assets/js/widgets/toc.js', 'utf8' );
const markup = ( input ) => execFileSync( 'php', [ root + 'tests/js/toc-fixture.php', JSON.stringify( input ) ], { encoding: 'utf8' } );

function page( toc, body, width = 1300 ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ toc }<div class="tk-ct__body">${ body }</div></body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true } );
	const w = dom.window;
	Object.defineProperty( w, 'innerWidth', { value: width, configurable: true } );
	w.scrollTo = () => {};
	w.eval( src );
	w.tektoToc.init();
	const q = ( s ) => w.document.querySelector( s );
	const qa = ( s ) => [ ...w.document.querySelectorAll( s ) ];
	return { w, q, qa };
}

const tests = {
	'server list: closed by default, header toggles the panel'() {
		const t = page( markup( { content: '<h2>الف</h2><h2>ب</h2>' } ), '' );
		assert.equal( t.q( '.tk-toc__panel' ).hidden, true );
		t.q( '.tk-toc__head' ).click();
		assert.equal( t.q( '.tk-toc__panel' ).hidden, false );
		assert.equal( t.q( '.tk-toc__head' ).getAttribute( 'aria-expanded' ), 'true' );
		assert.ok( t.q( '.tk-toc' ).classList.contains( 'is-open' ) );
	},

	'open per device: mobile open, desktop closed'() {
		const html = markup( { content: '<h2>الف</h2><h2>ب</h2>', settings: { open_mobile: 'yes' } } );
		assert.equal( page( html, '', 390 ).q( '.tk-toc__panel' ).hidden, false );
		assert.equal( page( html, '', 1300 ).q( '.tk-toc__panel' ).hidden, true );
	},

	'page scan builds the list with server-identical ids'() {
		const titles = [ 'آشنایی با برند فلوک (Fluke)', '۱. مقدمه', 'سوال؟' ];
		const html = markup( { content: '', settings: { source: 'page' }, slugs: titles } );
		const server = JSON.parse( /<!--SLUGS:(.*?)-->/.exec( html )[ 1 ] );
		const t = page( html, titles.map( ( x ) => `<h2>${ x }</h2><p>متن</p>` ).join( '' ) + '<h3>زیر</h3>' );
		assert.deepEqual( t.qa( '.tk-ct__body h2' ).map( ( h ) => h.id ), server );
		assert.equal( t.qa( '.tk-toc__link' ).length, 4 );
		assert.equal( t.q( '.tk-toc__sub .tk-toc__text' ).textContent, 'زیر' );
		assert.equal( t.q( '.tk-toc__num' ).textContent, '۱.' );
	},

	'scrollspy marks the current section with aria-current'() {
		const t = page( markup( { content: '<h2>الف</h2><h2>ب</h2>' } ), '<h2 id="الف">الف</h2><h2 id="ب">ب</h2>' );
		const [ a, b ] = t.qa( '.tk-ct__body h2' );
		a.getBoundingClientRect = () => ( { top: -300 } );
		b.getBoundingClientRect = () => ( { top: 50 } );
		t.w.dispatchEvent( new t.w.Event( 'scroll' ) );
		return new Promise( ( r ) => setTimeout( r, 60 ) ).then( () => {
			const links = t.qa( '.tk-toc__link' );
			assert.ok( links[ 1 ].classList.contains( 'is-active' ), 'second heading passed the line (offset 100 + 24)' );
			assert.equal( links[ 1 ].getAttribute( 'aria-current' ), 'location' );
		} );
	},

	'too few headings: hidden'() {
		const t = page( markup( { content: '<h2>تنها</h2>' } ), '' );
		assert.ok( t.q( '.tk-toc' ).classList.contains( 'is-empty' ) );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try { await fn(); console.log( 'ok   ' + name ); } catch ( e ) { failed++; console.error( 'FAIL ' + name + '\n     ' + e.message ); }
}
console.log( `${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
