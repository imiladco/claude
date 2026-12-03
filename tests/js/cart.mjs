/** تست رفتاری «افزودن به سبد خرید» با Store API شبیه‌سازی‌شده:  node tests/js/cart.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM, VirtualConsole } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const jquery = readFileSync( require.resolve( 'jquery' ), 'utf8' );
const state = readFileSync( root + 'assets/js/product-state.js', 'utf8' );
const variations = readFileSync( root + 'assets/js/widgets/product-variations.js', 'utf8' );
const storeJs = readFileSync( root + 'assets/js/cart-store.js', 'utf8' );
const cartJs = readFileSync( root + 'assets/js/widgets/product-cart.js', 'utf8' );

const render = ( php ) => execFileSync( 'php', [ '-r', `
	require '${ root }tests/bootstrap.php';
	foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
	wp_reset_test_state(); $_GET = []; $GLOBALS['wp_query_vars'] = [];
	${ php }
` ], { encoding: 'utf8' } );

// صفحهٔ محصول متغیر: ویجت گونه + سبد (روی سایت؛ دادهٔ وضعیت را ویجت گونه چاپ می‌کند)
const variable = render( `pg_fixture(); \\Elementor\\Plugin::$instance->editor->edit = false; echo pv_render( [ 'product_source' => 'manual', 'product_id' => '900' ], true ); echo pc_render( [ 'product_source' => 'manual', 'product_id' => '900' ] );` );
const simpleIn = render( `pc_simple(); $GLOBALS['wc_cart'] = [ 'abc' => [ 'product_id' => 960, 'variation_id' => 0, 'quantity' => 1, 'variation' => [] ] ]; echo pc_render( [ 'product_source' => 'manual', 'product_id' => '960' ] );` );
const simple = render( `pc_simple(); echo pc_render( [ 'product_source' => 'manual', 'product_id' => '960', 'trash_mode' => 'trash' ] );` );
const addMode = render( `pc_simple(); echo pc_render( [ 'product_source' => 'manual', 'product_id' => '960', 'in_cart' => 'add' ] );` ).replace( 'class="tk-pc"', 'class="tk-pc" style="--tk-pc-mode: always"' );
const addKeep = render( `pc_simple(); echo pc_render( [ 'product_source' => 'manual', 'product_id' => '960', 'in_cart' => 'add', 'qty_after' => 'keep' ] );` ).replace( 'class="tk-pc"', 'class="tk-pc" style="--tk-pc-mode: always"' );
const editor = render( `pc_simple(); echo pc_render( [ 'product_source' => 'manual', 'product_id' => '960' ], true );` );

/** Store API ساختگی: سبد در حافظه */
function api( w, opts = {} ) {
	const cart = { items: ( opts.items || [] ).map( ( x ) => ( { ...x } ) ) };
	const calls = [];
	let n = 0;
	let inflight = 0;
	const stats = { maxInflight: 0, r429: !! opts.r429 };
	const out = () => ( { items: cart.items.map( ( i ) => ( { key: i.key, id: i.id, quantity: i.quantity, quantity_limits: { minimum: 1, maximum: i.max || 9999, multiple_of: 1 }, variation: i.variation || [] } ) ) } );
	w.fetch = async ( url, init ) => {
		const path = url.replace( /^.*store\/v1\//, '' );
		const body = init.body ? JSON.parse( init.body ) : null;
		calls.push( { path, body, nonce: init.headers.Nonce, keepalive: !! init.keepalive } );
		inflight++;
		stats.maxInflight = Math.max( stats.maxInflight, inflight );
		try {
			if ( opts.delay ) {
				await new Promise( ( r ) => setTimeout( r, opts.delay ) );
			}
			return await handle( path, body, init );
		} finally {
			inflight--;
		}
	};
	const handle = async ( path, body, init ) => {
		const res = ( status, data ) => ( { ok: status < 400, status, headers: { get: ( h ) => ( h === 'Nonce' ? 'fresh' : null ) }, json: async () => data } );
		if ( stats.r429 && path !== 'cart' ) {
			stats.r429 = false;
			return { ok: false, status: 429, headers: { get: ( h ) => ( h === 'Retry-After' ? '0.01' : null ) }, json: async () => ( { code: 'rate_limit', message: 'slow down' } ) };
		}
		if ( opts.fail && path === opts.fail ) {
			return res( 400, { code: 'woocommerce_rest_cart_invalid', message: 'موجودی &laquo;کافی&raquo; نیست', data: { status: 400 } } );
		}
		if ( opts.staleNonce && init.headers.Nonce === 'nonce-wc_store_api' && path !== 'cart' ) {
			return res( 403, { code: 'woocommerce_rest_invalid_nonce', message: 'nonce', data: { status: 403 } } );
		}
		if ( path === 'cart/add-item' ) {
			const hit = cart.items.find( ( i ) => i.id === body.id );
			if ( hit ) {
				hit.quantity += body.quantity;
			} else {
				cart.items.push( { key: 'k' + ( ++n ), id: body.id, quantity: body.quantity, max: opts.max, variation: ( body.variation || [] ).map( ( v ) => ( { raw_attribute: 'attribute_' + v.attribute, attribute: v.attribute, value: v.value } ) ) } );
			}
		} else if ( path === 'cart/update-item' ) {
			cart.items.find( ( i ) => i.key === body.key ).quantity = body.quantity;
		} else if ( path === 'cart/remove-item' ) {
			cart.items = cart.items.filter( ( i ) => i.key !== body.key );
		}
		if ( opts.netfail && path === opts.netfail ) {
			opts.netfail = null;
			throw new TypeError( 'Failed to fetch' ); // سرور انجام داد، پاسخ گم شد
		}
		return res( 200, out() );
	};
	return { cart, calls, stats };
}

function setup( markup, opts ) {
	const dom = new JSDOM( `<html dir="rtl"><body>${ markup }</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://shop.test/product/900/', virtualConsole: new VirtualConsole() } );
	const w = dom.window;
	w.eval( jquery );
	const server = api( w, opts );
	let refreshed = 0;
	w.jQuery( w.document.body ).on( 'wc_fragment_refresh', () => refreshed++ );
	w.eval( state );
	w.eval( variations );
	w.eval( storeJs );
	w.eval( cartJs );
	w.tektoProductVariations.init();
	w.tektoProductCart.init();
	const q = ( s ) => w.document.querySelector( s );
	return { w, q, server, refreshed: () => refreshed, store: w.tektoProduct.get( 900 ) };
}

const tick = ( ms = 0 ) => new Promise( ( r ) => setTimeout( r, ms ) );

const tests = {
	async 'variable: add without choosing size → attention on the variations widget + message, no request'() {
		const t = setup( variable );
		t.q( '.tk-pc__add' ).click();
		await tick();
		assert.equal( t.server.calls.length, 0 );
		assert.ok( t.q( '[data-attr="attribute_size"]' ).classList.contains( 'is-missing' ) );
		assert.ok( ! t.q( '[data-attr="attribute_pa_color"]' ).classList.contains( 'is-missing' ), 'colour has a default' );
		const toast = t.q( '.tk-pc__toast' );
		assert.ok( toast.classList.contains( 'is-shown' ) && toast.classList.contains( 'is-error' ) );
		assert.ok( toast.textContent.includes( 'لطفاً Size را انتخاب کنید' ) );
	},

	async 'variable: choose → add sends the variation; button becomes quantity box; fragments refreshed; toast with cart link'() {
		const t = setup( variable );
		t.q( '.tk-pv__opt[data-value="2.5"]' ).click();
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 0 ], { path: 'cart/add-item', body: { id: 902, quantity: 1, variation: [ { attribute: 'pa_color', value: 'blue' }, { attribute: 'size', value: '2.5' } ] }, nonce: 'nonce-wc_store_api', keepalive: false } );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۱' );
		assert.ok( t.q( '.tk-pc__step--minus' ).classList.contains( 'is-trash' ), 'at minimum: trash' );
		await tick( 300 );
		assert.equal( t.refreshed(), 1 );
		const toast = t.q( '.tk-pc__toast' );
		assert.ok( toast.classList.contains( 'is-shown' ) && ! toast.classList.contains( 'is-error' ) );
		assert.equal( toast.querySelector( 'a' ).getAttribute( 'href' ), 'https://shop.test/cart/' );
		// گونهٔ دیگر در سبد نیست ← دوباره دکمه
		t.q( '.tk-pv__opt[data-value="red"]' ).click();
		t.q( '.tk-pv__opt[data-value="1.5"]' ).click();
		assert.ok( ! t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		t.q( '.tk-pv__opt[data-value="blue"]' ).click();
		t.q( '.tk-pv__opt[data-value="2.5"]' ).click();
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ), 'back to the variation in the cart' );
	},

	async 'quick + clicks collapse into one update with the last value; minus at min removes'() {
		const t = setup( simpleIn, { items: [ { key: 'abc', id: 960, quantity: 1 } ] } );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ), 'server said it is in the cart' );
		t.q( '.tk-pc__step--plus' ).click();
		t.q( '.tk-pc__step--plus' ).click();
		t.q( '.tk-pc__step--plus' ).click();
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۴', 'optimistic' );
		assert.equal( t.server.calls.length, 0 );
		assert.ok( t.q( '.tk-pc__toast' ).hidden, 'no message per click' );
		await tick( 450 );
		assert.deepEqual( t.server.calls.map( ( c ) => c.path + ':' + JSON.stringify( c.body ) ), [ 'cart/update-item:{"key":"abc","quantity":4}' ] );
		assert.ok( ! t.q( '.tk-pc__step--minus' ).classList.contains( 'is-trash' ) );
		const toast = t.q( '.tk-pc__toast' );
		assert.ok( toast.classList.contains( 'is-shown' ) && toast.classList.contains( 'is-type-updated' ) && ! toast.classList.contains( 'is-type-added' ), 'cart updated' );
		assert.equal( toast.querySelector( '.tk-pc__toast-text' ).textContent, 'سبد خرید به‌روزرسانی شد' );
		assert.equal( toast.querySelector( 'a' ).getAttribute( 'href' ), 'https://shop.test/cart/' );
	},

	async 'trash at quantity 1 removes the line and brings the button back'() {
		const t = setup( simpleIn, { items: [ { key: 'abc', id: 960, quantity: 1 } ] } );
		t.q( '.tk-pc__step--minus' ).click();
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 0 ], { path: 'cart/remove-item', body: { key: 'abc' }, nonce: 'nonce-wc_store_api', keepalive: false } );
		assert.ok( ! t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		assert.ok( t.q( '.tk-pc__toast' ).classList.contains( 'is-type-removed' ) && t.q( '.tk-pc__toast' ).classList.contains( 'is-shown' ) );
		assert.equal( t.q( '.tk-pc__toast-text' ).textContent, 'کالا از سبد خرید شما حذف شد' );
	},

	async 'maximum (stock) disables +; Store API error shows its message and keeps the real quantity'() {
		const t = setup( simple, { max: 2 } );
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		t.q( '.tk-pc__step--plus' ).click();
		await tick( 450 );
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۲' );
		assert.equal( t.q( '.tk-pc__step--plus' ).disabled, true );

		const f = setup( simple, { fail: 'cart/add-item' } );
		f.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.ok( ! f.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		assert.ok( f.q( '.tk-pc__toast' ).classList.contains( 'is-error' ) );
		assert.equal( f.q( '.tk-pc__toast-text' ).textContent, 'موجودی «کافی» نیست' );
	},

	async 'stale nonce (cached page): fetch a fresh one and retry once'() {
		const t = setup( simple, { staleNonce: true } );
		t.q( '.tk-pc__add' ).click();
		await tick( 10 );
		assert.deepEqual( t.server.calls.map( ( c ) => c.path ), [ 'cart/add-item', 'cart', 'cart/add-item' ] );
		assert.equal( t.server.calls[ 2 ].nonce, 'fresh' );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
	},

	async 'two widgets of the same product stay in sync; cart changed elsewhere → refresh'() {
		const t = setup( simple + simple );
		const [ a, b ] = t.w.document.querySelectorAll( '.tk-pc' );
		a.querySelector( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.ok( b.classList.contains( 'is-in-cart' ) );
		t.server.cart.items = [];
		t.w.tektoCart.own = 0;
		t.w.jQuery( t.w.document.body ).trigger( 'removed_from_cart' );
		await tick( 5 );
		assert.equal( t.server.calls.at( -1 ).path, 'cart' );
		assert.ok( ! a.classList.contains( 'is-in-cart' ) );
	},

	async 'desktop (always): choose quantity before adding; add sends it; then the button goes to the cart'() {
		const t = setup( simple.replace( 'class="tk-pc"', 'class="tk-pc" style="--tk-pc-mode: always"' ) );
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۱' );
		assert.equal( t.q( '.tk-pc__step--minus' ).disabled, true, 'not below 1, no trash before adding' );
		assert.ok( ! t.q( '.tk-pc__step--minus' ).classList.contains( 'is-trash' ) );
		t.q( '.tk-pc__step--plus' ).click();
		t.q( '.tk-pc__step--plus' ).click();
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۳' );
		assert.equal( t.server.calls.length, 0, 'choosing does not touch the cart' );
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 0 ].body, { id: 960, quantity: 3 } );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		assert.equal( t.q( '.tk-pc__add-text' ).textContent, 'به سبد اضافه شد', 'momentary success state' );
		assert.ok( t.q( '.tk-pc__add' ).classList.contains( 'is-added' ) );
		await tick( 1700 );
		assert.equal( t.q( '.tk-pc__add-text' ).textContent, 'مشاهده سبد خرید' );
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۳' );
		t.q( '.tk-pc__step--plus' ).click();
		await tick( 450 );
		assert.deepEqual( t.server.calls[ 1 ].body, { key: 'k1', quantity: 4 }, 'now it edits the cart' );
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.equal( t.server.calls.length, 2, 'button in cart = go to cart, no new add' );
	},

	async 'desktop «add stays»: in cart the box picks the next amount; resets to 1 after adding; note shows cart count'() {
		const t = setup( addMode );
		t.q( '.tk-pc__step--plus' ).click();
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 0 ].body, { id: 960, quantity: 2 } );
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۱', 'reset after adding' );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-adding' ) );
		assert.equal( t.q( '.tk-pc__note' ).hidden, false );
		assert.equal( t.q( '.tk-pc__note' ).textContent, '۲ عدد از این کالا در سبد خرید شماست' );
		assert.equal( t.q( '.tk-pc__note a' ).getAttribute( 'href' ), 'https://shop.test/cart/' );
		assert.equal( t.q( '.tk-pc__step--minus' ).classList.contains( 'is-trash' ), false, 'no remove in this mode' );
		await tick( 1700 );
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 1 ].body, { id: 960, quantity: 1 }, 'adds again (does not go to the cart)' );
		assert.equal( t.q( '.tk-pc__note b' ).textContent, '۳' );
	},

	async 'desktop «add stays» + keep: quantity stays after adding; stock cap counts what is already in the cart'() {
		const t = setup( addKeep, { max: 5 } );
		t.q( '.tk-pc__step--plus' ).click();
		t.q( '.tk-pc__step--plus' ).click();
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		// ۳ نگه داشته می‌شد، ولی ۳ در سبد و سقف ۵ ← حداکثر ۲ تای دیگر
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۲', 'kept, clamped to the room left' );
		await tick( 1700 );
		assert.equal( t.q( '.tk-pc__step--plus' ).disabled, true );
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 1 ].body, { id: 960, quantity: 2 } );
		await tick( 1700 );
		assert.equal( t.q( '.tk-pc__add' ).disabled, true, 'cart full' );
		assert.equal( t.q( '.tk-pc__add-text' ).textContent, 'حداکثر ۵ عدد قابل سفارش است' );
	},

	async 'typing the quantity: Persian/Latin digits, clamp, Enter commits; 0 in the cart box removes'() {
		const t = setup( simple.replace( 'class="tk-pc"', 'class="tk-pc" style="--tk-pc-mode: always"' ), { max: 4 } );
		const input = t.q( '.tk-pc__num-text' );
		input.focus();
		input.value = '7x';
		input.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		assert.equal( input.value, '۷', 'only digits, shown in Persian' );
		input.dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } ) );
		assert.equal( input.value, '۷', 'no stock cap known before the store data' );
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 0 ].body, { id: 960, quantity: 7 } );
		await tick( 1700 );
		input.focus();
		input.value = '۰';
		input.dispatchEvent( new t.w.Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new t.w.Event( 'blur' ) );
		await tick( 5 );
		assert.equal( t.server.calls.at( -1 ).path, 'cart/remove-item' );
	},

	async 'offline: no request, clear message'() {
		const t = setup( simple );
		Object.defineProperty( t.w.navigator, 'onLine', { value: false, configurable: true } );
		t.q( '.tk-pc__add' ).click();
		await tick( 5 );
		assert.equal( t.server.calls.length, 0 );
		assert.equal( t.q( '.tk-pc__toast-text' ).textContent, 'اتصال اینترنت برقرار نیست؛ دوباره تلاش کنید.' );
	},

	async 'rapid clicks on add (double/triple click, Enter + click) → one request'() {
		const t = setup( simple, { delay: 30 } );
		t.q( '.tk-pc__add' ).click();
		t.q( '.tk-pc__add' ).click();
		t.q( '.tk-pc__form' ).dispatchEvent( new t.w.Event( 'submit', { cancelable: true } ) );
		await tick( 60 );
		t.q( '.tk-pc__add' ).click(); // در لحظهٔ «اضافه شد» هم
		await tick( 40 );
		assert.equal( t.server.calls.filter( ( c ) => c.path === 'cart/add-item' ).length, 1 );
	},

	async 'two widgets clicking at once: requests go one after another (no lost update in the WooCommerce session)'() {
		const t = setup( simple + simple, { delay: 25 } );
		const [ a, b ] = t.w.document.querySelectorAll( '.tk-pc' );
		a.querySelector( '.tk-pc__add' ).click();
		b.querySelector( '.tk-pc__add' ).click();
		await tick( 120 );
		assert.equal( t.server.stats.maxInflight, 1 );
		assert.equal( t.server.cart.items[ 0 ].quantity, 2 );
		assert.equal( a.querySelector( '.tk-pc__num-text' ).value, '۲', 'both show the final cart' );
		assert.equal( b.querySelector( '.tk-pc__num-text' ).value, '۲' );
	},

	async 'many + clicks: optimistic number, one update, mini-cart refreshed once'() {
		const t = setup( simpleIn, { items: [ { key: 'abc', id: 960, quantity: 1 } ], delay: 10 } );
		for ( let i = 0; i < 6; i++ ) {
			t.q( '.tk-pc__step--plus' ).click();
		}
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۷' );
		await tick( 800 );
		assert.deepEqual( t.server.calls.map( ( c ) => c.path ), [ 'cart/update-item' ] );
		assert.equal( t.refreshed(), 1 );
	},

	async 'clicks while a request is in flight are sent after it with the latest number'() {
		const t = setup( simpleIn, { items: [ { key: 'abc', id: 960, quantity: 1 } ], delay: 300 } );
		t.q( '.tk-pc__step--plus' ).click();
		await tick( 450 ); // درخواست اول در راه
		t.q( '.tk-pc__step--plus' ).click();
		t.q( '.tk-pc__step--plus' ).click();
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۴', 'number never jumps back while waiting' );
		await tick( 1200 );
		assert.deepEqual( t.server.calls.map( ( c ) => c.body.quantity ), [ 2, 4 ] );
		assert.equal( t.server.cart.items[ 0 ].quantity, 4 );
		assert.equal( t.server.stats.maxInflight, 1 );
		assert.equal( t.q( '.tk-pc__toast-text' ).textContent, 'سبد خرید به‌روزرسانی شد', 'one message, after the final number' );
	},

	async 'a read that started before a change is stale and ignored'() {
		const t = setup( simple, { delay: 40 } );
		t.w.tektoCart.refresh(); // GET در راه
		t.q( '.tk-pc__add' ).click(); // تغییر بعد از آن
		await tick( 150 );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ), 'the old empty cart did not overwrite' );
	},

	async 'lost response on add: no blind retry (no double add) — the real cart is read instead'() {
		const t = setup( simple, { netfail: 'cart/add-item' } );
		t.q( '.tk-pc__add' ).click();
		await tick( 20 );
		assert.deepEqual( t.server.calls.map( ( c ) => c.path ), [ 'cart/add-item', 'cart' ] );
		assert.equal( t.server.cart.items[ 0 ].quantity, 1 );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ), 'reconciled with the server' );
		assert.ok( ! t.q( '.tk-pc__toast' ).classList.contains( 'is-error' ), 'it did go through: success, not an error' );
	},

	async 'rate limited (429): waits Retry-After and retries once'() {
		const t = setup( simple, { r429: true } );
		t.q( '.tk-pc__add' ).click();
		await tick( 80 );
		assert.deepEqual( t.server.calls.map( ( c ) => c.path ), [ 'cart/add-item', 'cart/add-item' ] );
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
	},

	async 'leaving the page with an unsent quantity: sent with keepalive'() {
		const t = setup( simpleIn, { items: [ { key: 'abc', id: 960, quantity: 1 } ] } );
		t.q( '.tk-pc__step--plus' ).click();
		t.w.dispatchEvent( new t.w.Event( 'pagehide' ) );
		await tick( 5 );
		assert.deepEqual( t.server.calls[ 0 ], { path: 'cart/update-item', body: { key: 'abc', quantity: 2 }, nonce: 'nonce-wc_store_api', keepalive: true } );
	},

	async 'messages: {n} = new quantity, switched-off update message, close button'() {
		const markup = render( `pc_simple(); $GLOBALS['wc_cart'] = [ 'abc' => [ 'product_id' => 960, 'variation_id' => 0, 'quantity' => 1, 'variation' => [] ] ]; echo pc_render( [ 'product_source' => 'manual', 'product_id' => '960', 'toast_update_text' => '{n} عدد در {cart}', 'toast_close' => 'yes' ] ); echo pc_render( [ 'product_source' => 'manual', 'product_id' => '960', 'toast_update' => '' ] );` );
		const t = setup( markup, { items: [ { key: 'abc', id: 960, quantity: 1 } ] } );
		const [ a, b ] = t.w.document.querySelectorAll( '.tk-pc' );
		a.querySelector( '.tk-pc__step--plus' ).click();
		a.querySelector( '.tk-pc__step--plus' ).click();
		await tick( 450 );
		assert.equal( a.querySelector( '.tk-pc__toast-text' ).textContent, '۳ عدد در سبد خرید' );
		assert.ok( b.querySelector( '.tk-pc__toast' ).hidden, 'the synced widget does not repeat it' );
		a.querySelector( '.tk-pc__toast-close' ).click();
		assert.ok( ! a.querySelector( '.tk-pc__toast' ).classList.contains( 'is-shown' ) );
		b.querySelector( '.tk-pc__step--plus' ).click();
		await tick( 450 );
		assert.equal( t.server.cart.items[ 0 ].quantity, 4 );
		assert.ok( ! b.querySelector( '.tk-pc__toast' ).classList.contains( 'is-shown' ), 'update message switched off' );
	},

	async 'editor: works locally without requests'() {
		const t = setup( editor );
		await tick();
		t.q( '.tk-pc__add' ).click();
		assert.ok( t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		t.q( '.tk-pc__step--plus' ).click();
		assert.equal( t.q( '.tk-pc__num-text' ).value, '۲' );
		t.q( '.tk-pc__step--minus' ).click();
		t.q( '.tk-pc__step--minus' ).click();
		assert.ok( ! t.q( '.tk-pc' ).classList.contains( 'is-in-cart' ) );
		assert.equal( t.server.calls.length, 0 );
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
