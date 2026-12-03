/** تست رفتاری فروشگاه علاقه‌مندی‌ها و دکمهٔ «ذخیره» شبکه‌های اجتماعی:  node tests/js/wishlist.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const wishJs = readFileSync( root + 'assets/js/wishlist.js', 'utf8' );
const socialJs = readFileSync( root + 'assets/js/widgets/social.js', 'utf8' );

// دو ویجت با دکمهٔ ذخیرهٔ همان محصول (مثلاً بالای صفحه و نوار موبایل)
const markup = execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state();
	$GLOBALS['wp_is']['is_singular'] = true;
	$GLOBALS['wp_queried'] = new WP_Post( 50, 'product' );
	echo social_render( [ 'mode' => 'share', 'share_items' => [ [ 'network' => 'save' ], [ 'network' => 'copy' ] ] ] );
	echo social_render( [ 'mode' => 'share', 'label_mode' => 'tooltip', 'share_items' => [ [ 'network' => 'save' ] ] ] );
` ], { encoding: 'utf8' } );

function setup( { user = false, ids = [], cookie = '', fail = 0, staleNonce = false } = {} ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/product/x/', virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	if ( cookie ) {
		w.document.cookie = 'tekto_wishlist=' + cookie + '; path=/';
	}
	const server = { ids: ids.slice(), calls: [], fail, staleNonce, resolve: null, hold: false };
	w.fetch = ( url, init = {} ) => {
		if ( url.includes( 'admin-ajax.php?action=rest-nonce' ) ) {
			server.calls.push( { nonce: 'ajax' } );
			return Promise.resolve( { ok: true, text: async () => 'fresh' } );
		}
		const body = init.body ? JSON.parse( init.body ) : null;
		const nonce = init.headers[ 'X-WP-Nonce' ];
		server.calls.push( { body, nonce } );
		const answer = () => {
			if ( server.staleNonce && nonce !== 'fresh' ) {
				return { ok: false, status: 403, json: async () => ( { code: 'rest_cookie_invalid_nonce', message: 'nonce' } ) };
			}
			if ( server.fail > 0 ) {
				server.fail--;
				return { ok: false, status: 500, json: async () => ( { message: 'خطای سرور' } ) };
			}
			if ( body ) {
				server.ids = server.ids.filter( ( id ) => id !== body.id ).concat( body.op === 'add' ? [ body.id ] : [] );
			}
			return { ok: true, status: 200, json: async () => ( { user: true, ids: server.ids } ) };
		};
		if ( server.hold ) {
			return new Promise( ( r ) => {
				server.resolve = () => r( answer() );
			} );
		}
		return new Promise( ( r ) => setTimeout( () => r( answer() ), 5 ) );
	};
	w.tektoWishlistConfig = { user, ids, rest: 'https://shop.test/wp-json/tekto/v1/wishlist', nonce: user ? 'n1' : '', ajax: 'https://shop.test/wp-admin/admin-ajax.php', cookie: { name: 'tekto_wishlist', path: '/' }, max: 200 };
	w.eval( wishJs );
	w.eval( socialJs );
	w.tektoSocial.init();
	const qa = ( s ) => [ ...w.document.querySelectorAll( s ) ];
	const btns = () => qa( '.tk-social__save' );
	const pressed = () => btns().map( ( b ) => b.getAttribute( 'aria-pressed' ) );
	const arr = ( a ) => JSON.parse( JSON.stringify( a ) );
	const events = [];
	w.document.addEventListener( 'tekto:wishlist', ( e ) => events.push( e.detail ) );
	return { w, qa, btns, pressed, server, events, arr, store: w.tektoWishlist };
}
const tick = ( ms = 0 ) => new Promise( ( r ) => setTimeout( r, ms ) );

const tests = {
	async 'guest: cookie written directly (no request), every save button follows, message on the button'() {
		const t = setup();
		assert.deepEqual( t.pressed(), [ 'false', 'false' ] );
		t.btns()[ 0 ].click();
		assert.deepEqual( t.pressed(), [ 'true', 'true' ], 'both buttons' );
		assert.match( t.w.document.cookie, /tekto_wishlist=50/ );
		assert.equal( t.server.calls.length, 0 );
		assert.equal( t.btns()[ 0 ].getAttribute( 'data-copied' ), 'به علاقه‌مندی‌ها اضافه شد' );
		assert.ok( t.btns()[ 0 ].classList.contains( 'is-copied' ) && t.btns()[ 0 ].classList.contains( 'is-pop' ) );
		assert.equal( t.qa( '.tk-social__status' )[ 0 ].textContent, 'به علاقه‌مندی‌ها اضافه شد' );
		assert.equal( t.btns()[ 1 ].getAttribute( 'data-tooltip' ), 'ذخیره شده', 'tooltip follows the state' );
		t.btns()[ 1 ].click();
		assert.deepEqual( t.pressed(), [ 'false', 'false' ] );
		assert.doesNotMatch( t.w.document.cookie, /tekto_wishlist=5/ );
		assert.equal( t.btns()[ 1 ].getAttribute( 'data-tooltip' ), 'ذخیره' );
	},

	async 'guest: state comes from the cookie, not the (maybe cached) HTML'() {
		const t = setup( { cookie: '7.50' } );
		assert.deepEqual( t.pressed(), [ 'true', 'true' ] );
		assert.deepEqual( t.arr( t.store.list() ), [ 50, 7 ], 'newest first' );
	},

	async 'user: rapid clicks → optimistic, serialised, only the final wish is sent'() {
		const t = setup( { user: true } );
		const b = t.btns()[ 0 ];
		for ( let i = 0; i < 5; i++ ) {
			b.click();
		}
		assert.deepEqual( t.pressed(), [ 'true', 'true' ], 'odd clicks = saved, shown at once' );
		await tick( 120 );
		assert.equal( t.server.calls.length, 0, 'clicks gathered first' );
		await tick( 250 );
		assert.deepEqual( t.arr( t.server.calls.map( ( c ) => c.body ) ), [ { id: 50, op: 'add' } ], 'one request' );
		assert.equal( t.server.calls[ 0 ].nonce, 'n1' );
		for ( let i = 0; i < 4; i++ ) {
			b.click();
		}
		await tick( 350 );
		assert.deepEqual( t.server.calls.length, 1, 'even clicks = no change, nothing sent' );
		assert.deepEqual( t.server.ids, [ 50 ] );
	},

	async 'user: a click while a request is in flight waits for it, then sends the new wish'() {
		const t = setup( { user: true } );
		t.server.hold = true;
		t.btns()[ 0 ].click(); // add
		await tick( 300 ); // در راه
		t.btns()[ 0 ].click(); // remove (منتظر)
		await tick( 300 );
		assert.equal( t.server.calls.length, 1, 'never two at once' );
		t.server.hold = false;
		t.server.resolve();
		await tick( 60 );
		assert.deepEqual( t.server.calls.map( ( c ) => c.body.op ), [ 'add', 'remove' ] );
		assert.deepEqual( t.server.ids, [] );
		assert.deepEqual( t.pressed(), [ 'false', 'false' ] );
	},

	async 'user: server error → back to the saved state with an error message'() {
		const t = setup( { user: true, fail: 1 } );
		t.btns()[ 0 ].click();
		assert.deepEqual( t.pressed(), [ 'true', 'true' ] );
		await tick( 320 );
		assert.deepEqual( t.pressed(), [ 'false', 'false' ], 'reverted' );
		assert.equal( t.btns()[ 0 ].getAttribute( 'data-copied' ), 'خطای سرور' );
		assert.ok( t.events.some( ( e ) => e.error ) );
	},

	async 'user: stale nonce (tab left open) → fresh nonce once, then saved'() {
		const t = setup( { user: true, staleNonce: true } );
		await t.store.set( 50, true );
		assert.deepEqual( t.server.calls.map( ( c ) => c.nonce ), [ 'n1', 'ajax', 'fresh' ] );
		assert.deepEqual( t.server.ids, [ 50 ] );
		assert.deepEqual( t.pressed(), [ 'true', 'true' ] );
	},

	async 'user: leaving the page sends a waiting wish at once (keepalive)'() {
		const t = setup( { user: true } );
		t.btns()[ 0 ].click();
		t.w.dispatchEvent( new t.w.Event( 'pagehide' ) );
		assert.equal( t.server.calls.length, 1 );
	},

	async 'api: list newest first, count, subscribe/unsubscribe, invalid id rejected'() {
		const t = setup( { user: true, ids: [ 3, 4 ] } );
		assert.deepEqual( t.arr( t.store.list() ), [ 4, 3 ] );
		assert.equal( t.store.count(), 2 );
		const seen = [];
		const off = t.store.on( ( d ) => seen.push( d.ids ) );
		await t.store.set( 9, true );
		off();
		await t.store.set( 3, false );
		assert.deepEqual( t.arr( seen[ 0 ] ), [ 9, 4, 3 ] );
		assert.equal( seen.length, 1 );
		await assert.rejects( t.store.set( 'x', true ) );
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
