/** تست رفتاری «صفحهٔ سبد خرید» با Store API شبیه‌سازی‌شده:  node tests/js/cart-page.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const storeJs = readFileSync( root + 'assets/js/cart-store.js', 'utf8' );
const pageJs = readFileSync( root + 'assets/js/widgets/cart-page.js', 'utf8' );
const wishJs = readFileSync( root + 'assets/js/wishlist.js', 'utf8' );

// مارکاپ ویرایشگر (دو کالای نمونه) ولی در حالت سایت
const markup = execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state(); echo cp_render( [], true );
` ], { encoding: 'utf8' } ).replace( /&quot;editor&quot;:true/, '&quot;editor&quot;:false' )
	.replace( /&quot;key&quot;:&quot;s1&quot;,&quot;id&quot;:0/, '&quot;key&quot;:&quot;s1&quot;,&quot;id&quot;:11' )
	.replace( /&quot;key&quot;:&quot;s2&quot;,&quot;id&quot;:0/, '&quot;key&quot;:&quot;s2&quot;,&quot;id&quot;:12' )
	.replace( /(<article class="tk-cart__card[^"]*" data-id=")0"/g, ( () => {
		let i = 20;
		return ( m, a ) => a + ( ++i ) + '"';
	} )() );

function api( w ) {
	const cart = { items: [ { key: 's1', id: 11, quantity: 1 }, { key: 's2', id: 12, quantity: 1 } ] };
	const calls = [];
	const wish = { ids: [ 23, 22, 21 ], fail: false };
	let n = 0;
	const out = () => ( {
		items: cart.items.map( ( i ) => ( { key: i.key, id: i.id, quantity: i.quantity, quantity_limits: { minimum: 1, maximum: 5, multiple_of: 1 }, prices: { price: '2224000', regular_price: '2458000', currency_minor_unit: 0 } } ) ),
		items_count: cart.items.reduce( ( a, i ) => a + i.quantity, 0 ),
		totals: { total_price: String( cart.items.reduce( ( a, i ) => a + i.quantity * 2224000, 0 ) ), total_discount: '0', total_shipping: null, total_fees: '0', currency_minor_unit: 0 },
		errors: [],
	} );
	w.fetch = async ( url, init ) => {
		const path = url.replace( /^.*store\/v1\//, '' );
		const body = init.body ? JSON.parse( init.body ) : null;
		calls.push( { path, body } );
		if ( url.includes( 'tekto/v1/wishlist' ) ) {
			calls.at( -1 ).nonce = init.headers[ 'X-WP-Nonce' ];
			if ( wish.fail ) {
				return { ok: false, status: 500, headers: { get: () => null }, json: async () => ( { message: 'خطای سرور' } ) };
			}
			wish.ids = wish.ids.filter( ( id ) => id !== body.id ).concat( body.op === 'add' ? [ body.id ] : [] );
			return { ok: true, status: 200, headers: { get: () => null }, json: async () => ( { user: true, ids: wish.ids } ) };
		}
		if ( path === 'cart/update-item' ) {
			cart.items.find( ( i ) => i.key === body.key ).quantity = body.quantity;
		} else if ( path === 'cart/remove-item' ) {
			cart.items = cart.items.filter( ( i ) => i.key !== body.key );
		} else if ( path === 'cart/add-item' ) {
			cart.items.push( { key: 'r' + ( ++n ), id: body.id, quantity: body.quantity } );
		}
		return { ok: true, status: 200, headers: { get: () => null }, json: async () => out() };
	};
	return { cart, calls, wish };
}

function setup() {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/cart/', virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	const server = api( w );
	w.tektoWishlistConfig = { user: true, ids: [ 23, 22, 21 ], rest: 'https://shop.test/wp-json/tekto/v1/wishlist', nonce: 'n1' };
	w.eval( wishJs );
	w.eval( storeJs );
	w.eval( pageJs );
	w.tektoCartPage.init();
	const q = ( s ) => w.document.querySelector( s );
	const qa = ( s ) => [ ...w.document.querySelectorAll( s ) ];
	const row = ( k ) => q( `.tk-cart__item[data-key="${ k }"]` );
	const val = ( k ) => q( `.tk-cart__row-value[data-row="${ k }"] .tk-cart__amount` ).textContent;
	return { w, q, qa, row, val, server };
}
const tick = ( ms = 0 ) => new Promise( ( r ) => setTimeout( r, ms ) );

const tests = {
	async 'plus: number, line price and totals update at once; one request with the last number'() {
		const t = setup();
		t.row( 's1' ).querySelector( '.tk-cart__step--plus' ).click();
		t.row( 's1' ).querySelector( '.tk-cart__step--plus' ).click();
		assert.equal( t.row( 's1' ).querySelector( '.tk-cart__num-input' ).value, '۳' );
		assert.equal( t.row( 's1' ).querySelector( '.tk-cart__now .tk-cart__amount' ).textContent, '۶.۶۷۲.۰۰۰', 'price × qty' );
		assert.equal( val( t, 'total' ), '۸.۸۹۶.۰۰۰', 'optimistic total' );
		assert.ok( t.q( '.tk-cart__row--regular .tk-cart__row-text' ).textContent.includes( '(۴)' ) );
		assert.ok( ! t.row( 's1' ).querySelector( '.tk-cart__step--minus' ).classList.contains( 'is-trash' ) );
		await tick( 500 );
		assert.deepEqual( t.server.calls, [ { path: 'cart/update-item', body: { key: 's1', quantity: 3 } } ] );
		assert.equal( val( t, 'total' ), '۸.۸۹۶.۰۰۰', 'server agrees' );
		assert.equal( t.q( '.tk-cart__bar-count-text' ).textContent, 'جمع ۴ کالا' );
	},

	async 'trash at 1 → «removed — undo»; undo brings the same item back with its quantity'() {
		const t = setup();
		t.row( 's2' ).querySelector( '.tk-cart__step--minus' ).click();
		await tick( 300 );
		assert.equal( t.row( 's2' ), null );
		const undo = t.q( '.tk-cart__undo' );
		assert.ok( undo.textContent.includes( 'از سبد حذف شد' ) );
		assert.deepEqual( t.server.calls[ 0 ], { path: 'cart/remove-item', body: { key: 's2' } } );
		assert.equal( val( t, 'total' ), '۲.۲۲۴.۰۰۰' );
		undo.querySelector( '.tk-cart__undo-btn' ).click();
		await tick( 20 );
		assert.deepEqual( t.server.calls[ 1 ].body, { id: 12, quantity: 1 } );
		assert.ok( t.row( 'r1' ), 'row back with the new cart key' );
		assert.equal( t.q( '.tk-cart__undo' ), null );
		assert.equal( val( t, 'total' ), '۴.۴۴۸.۰۰۰' );
	},

	async 'removing everything → empty state, summary and bar hidden'() {
		const t = setup();
		t.row( 's1' ).querySelector( '.tk-cart__step--minus' ).click();
		t.row( 's2' ).querySelector( '.tk-cart__step--minus' ).click();
		await tick( 300 );
		t.qa( '.tk-cart__undo' ).forEach( ( u ) => u.remove() );
		t.w.tektoCart.emit();
		await tick( 10 );
		const p = t.q( '.tk-cart' ).tektoCartPage;
		p.undos = 0;
		p.paintEmpty();
		assert.ok( t.q( '.tk-cart' ).classList.contains( 'is-empty' ) );
		assert.equal( t.q( '.tk-cart__empty' ).hidden, false );
		assert.equal( t.q( '.tk-cart__summary' ).hidden, true );
		assert.equal( t.q( '.tk-cart__bar' ).hidden, true );
	},

	async 'wishlist: sort tabs reorder cards; mobile sheet radio; remove updates count and corner badge'() {
		const t = setup();
		const ids = () => t.qa( '.tk-cart__card' ).map( ( c ) => c.getAttribute( 'data-order' ) );
		t.q( '.tk-cart__sort[data-sort="sale"]' ).click();
		assert.equal( t.q( '.tk-cart__sort[data-sort="sale"]' ).getAttribute( 'aria-selected' ), 'true' );
		assert.deepEqual( ids(), [ '0', '1', '2' ], 'sale ones first (stable)' );
		t.q( '.tk-cart__sort[data-sort="newest"]' ).click();
		assert.deepEqual( ids(), [ '0', '1', '2' ] );
		t.q( '.tk-cart__sort-btn' ).click();
		assert.equal( t.q( '.tk-cart__sort-sheet' ).hidden, false );
		t.q( '.tk-cart__sort-opt[data-sort="cheap"]' ).click();
		assert.equal( t.q( '.tk-cart__sort-sheet' ).hidden, true, 'sheet closes after choosing' );
		assert.ok( t.q( '.tk-cart__sort[data-sort="cheap"]' ).classList.contains( 'is-active' ), 'tabs follow the sheet' );
		const removed = Number( t.qa( '.tk-cart__card' )[ 0 ].getAttribute( 'data-id' ) );
		t.qa( '.tk-cart__card-remove' )[ 0 ].click();
		assert.equal( t.w.tektoWishlist.has( removed ), false );
		assert.equal( t.q( '.tk-cart__wish-count' ).textContent, '۲ کالا' );
		assert.equal( t.q( '.tk-cart__corner-badge' ).textContent, '۲' );
		await tick( 350 );
		assert.equal( t.qa( '.tk-cart__card' ).length, 2 );
		assert.deepEqual( JSON.parse( JSON.stringify( t.server.calls.map( ( c ) => [ c.body, c.nonce ] ) ) ), [ [ { id: removed, op: 'remove' }, 'n1' ] ], 'only the wishlist endpoint (with the REST nonce), cart untouched' );
	},

	async 'wishlist: removed elsewhere (save button, other tab) → card leaves; failed remove → card comes back with an error'() {
		const t = setup();
		t.w.tektoWishlist.set( 22, false );
		assert.ok( t.q( '.tk-cart__card[data-id="22"]' ).classList.contains( 'is-leaving' ) );
		assert.equal( t.q( '.tk-cart__wish-count' ).textContent, '۲ کالا' );
		await tick( 350 );
		assert.equal( t.q( '.tk-cart__card[data-id="22"]' ), null );

		t.server.wish.fail = true;
		t.q( '.tk-cart__card[data-id="21"] .tk-cart__card-remove' ).click();
		assert.equal( t.q( '.tk-cart__wish-count' ).textContent, '۱ کالا', 'optimistic' );
		await tick( 400 );
		const back = t.q( '.tk-cart__card[data-id="21"]' );
		assert.ok( back && ! back.classList.contains( 'is-leaving' ), 'card restored' );
		assert.equal( t.q( '.tk-cart__wish-count' ).textContent, '۲ کالا' );
		assert.equal( t.w.tektoWishlist.has( 21 ), true );
	},

	async 'typing a quantity: clamp to stock, 0 removes'() {
		const t = setup();
		const input = t.row( 's1' ).querySelector( '.tk-cart__num-input' );
		input.focus();
		input.value = '9';
		input.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new t.w.FocusEvent( 'focusout', { bubbles: true } ) );
		await tick( 500 );
		assert.deepEqual( t.server.calls[ 0 ].body, { key: 's1', quantity: 9 }, 'no limit known before the first server answer' );
		input.value = '۰';
		input.dispatchEvent( new t.w.FocusEvent( 'focusout', { bubbles: true } ) );
		await tick( 50 );
		assert.equal( t.server.calls.at( -1 ).path, 'cart/remove-item' );
	},
};

function val( t, k ) {
	return t.val( k );
}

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
