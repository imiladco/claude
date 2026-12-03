/** تست رفتاری «صفحهٔ پرداخت» روی مارکاپ واقعی سرور:  node tests/js/checkout.mjs */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire( import.meta.url );
const { JSDOM } = require( 'jsdom' );
const root = new URL( '../../', import.meta.url ).pathname;
const jquerySrc = readFileSync( require.resolve( 'jquery' ), 'utf8' );
const coJs = readFileSync( root + 'assets/js/widgets/checkout.js', 'utf8' );

function markup( state ) {
	return execFileSync( 'php', [ '-r', `
		require '${ root }tests/bootstrap.php';
		foreach ( glob( '${ root }tests/unit/*.php' ) as $f ) { require_once $f; }
		wp_reset_test_state(); echo co_render( [ 'editor_state' => '${ state }' ], true );
	` ], { encoding: 'utf8' } ).replace( /&quot;editor&quot;:true/, '&quot;editor&quot;:false' ).replace( /&quot;sheet&quot;:true/, '&quot;sheet&quot;:false' );
}

const html = { book: markup( 'book' ), coupon: markup( 'coupon' ), form: markup( 'form' ), errors: markup( 'errors' ) };

function setup( state = 'form', opts = {} ) {
	const dom = new JSDOM( `<body>${ html[ state ] }</body>`, { runScripts: 'outside-only', url: 'https://shop.test/checkout/' } );
	const w = dom.window;
	w.eval( jquerySrc );
	const $ = w.jQuery;
	const events = [];
	$( w.document.body ).on( 'update_checkout applied_coupon_in_checkout removed_coupon_in_checkout', ( e ) => events.push( e.type ) );
	const ajax = [];
	w.wc_checkout_params = { wc_ajax_url: '/?wc-ajax=%%endpoint%%', apply_coupon_nonce: 'AN', remove_coupon_nonce: 'RN' };
	$.ajax = ( o ) => {
		ajax.push( o );
		const reply = opts.coupon ? opts.coupon( o ) : '<div class="woocommerce-message">کد تخفیف اعمال شد.</div>';
		setTimeout( () => ( reply === null ? o.error( {} ) : o.success( reply ) ), 0 );
	};
	const store = { calls: [], fail: false };
	w.tektoCart = {
		setup() {},
		update( key, qty ) {
			store.calls.push( [ 'update', key, qty ] );
			return store.fail ? Promise.reject( new Error( 'سقف موجودی' ) ) : Promise.resolve( { items: [ { key } ] } );
		},
		remove( key ) {
			store.calls.push( [ 'remove', key ] );
			return Promise.resolve( { items: opts.emptyAfterRemove ? [] : [ { key: 'other' } ] } );
		},
	};
	const fetches = [];
	w.fetch = async ( url, init ) => {
		fetches.push( { url, init } );
		return { ok: ! opts.restFail, status: opts.restFail ? 403 : 200, json: async () => ( {} ) };
	};
	w.confirm = () => opts.confirm !== false;
	w.alert = ( m ) => events.push( 'alert:' + m );
	let reloaded = false;
	Object.defineProperty( w, 'reloadSpy', { value: () => reloaded } );
	w.requestAnimationFrame = ( fn ) => setTimeout( fn, 0 );
	w.eval( coJs.replace( 'window.location.reload()', 'window.__reloaded = true' ) );
	w.tektoCheckout.init(); // jsdom: DOMContentLoaded هنوز نرسیده
	const q = ( s ) => w.document.querySelector( s );
	const qa = ( s ) => [ ...w.document.querySelectorAll( s ) ];
	const click = ( el ) => el.dispatchEvent( new w.MouseEvent( 'click', { bubbles: true } ) );
	const type = ( el, v ) => {
		el.value = v;
		el.dispatchEvent( new w.Event( 'input', { bubbles: true } ) );
	};
	return { w, $, q, qa, click, type, events, ajax, store, fetches, reloaded: () => w.__reloaded === true };
}

const wait = ( ms = 0 ) => new Promise( ( r ) => setTimeout( r, ms ) );

const tests = {
	async 'Persian digits in phone/postcode become Latin while typing; other fields untouched'() {
		const t = setup();
		t.type( t.q( '#billing_phone' ), '۰۹۱۲٣۴۵۶۷۸۹' );
		assert.equal( t.q( '#billing_phone' ).value, '09123456789' );
		t.type( t.q( '#billing_postcode' ), '۱۲۳۴۵۶۷۸۹۰' );
		assert.equal( t.q( '#billing_postcode' ).value, '1234567890' );
		t.type( t.q( '#billing_first_name' ), 'علی ۲' );
		assert.equal( t.q( '#billing_first_name' ).value, 'علی ۲' );
	},

	async 'select floating label follows the value (is-filled), also on jQuery change from select2'() {
		const t = setup();
		const row = t.q( '#billing_state_field' );
		assert.ok( ! row.classList.contains( 'is-filled' ) );
		t.q( '#billing_state' ).value = 'ESF';
		t.q( '#billing_state' ).dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		assert.ok( row.classList.contains( 'is-filled' ) );
		t.q( '#billing_state' ).value = '';
		t.$( '#billing_state' ).trigger( 'change' );
		assert.ok( ! row.classList.contains( 'is-filled' ) );
	},

	async 'address book: picking a card fills every field (state before city), sets tekto_address, refreshes totals'() {
		const t = setup( 'book' );
		const work = t.q( '.tk-co__addr[data-id="work001"] .tk-co__addr-pick' );
		const order = [];
		t.$( '#billing_state, #billing_city' ).on( 'change', function () {
			order.push( this.id );
		} );
		t.click( work );
		assert.equal( t.q( '#billing_address_1' ).value, 'میدان ونک، برج آسمان' );
		assert.equal( t.q( '#billing_postcode' ).value, '1987654321' );
		assert.equal( t.q( '#billing_tekto_title' ).value, 'محل کار' );
		assert.equal( t.q( '#billing_state' ).value, 'THR' );
		assert.equal( t.q( '#billing_city' ).value, 'تهران' );
		assert.deepEqual( order, [ 'billing_state', 'billing_city' ] );
		assert.equal( t.q( 'input[name="tekto_address"]' ).value, 'work001' );
		assert.ok( t.q( '.tk-co__addr[data-id="work001"]' ).classList.contains( 'is-active' ) );
		assert.equal( t.q( '.tk-co__addr[data-id="work001"] .tk-co__addr-pick' ).getAttribute( 'aria-checked' ), 'true' );
		assert.equal( t.q( '.tk-co__addr[data-id="home001"] .tk-co__addr-pick' ).getAttribute( 'aria-checked' ), 'false' );
		assert.ok( t.events.includes( 'update_checkout' ) );
		assert.ok( t.q( '#billing_address_1_field' ).classList.contains( 'is-filled' ) );
	},

	async 'address book: «new address» clears only the address part, keeps name and phone'() {
		const t = setup( 'book' );
		t.click( t.q( '.tk-co__addr--new .tk-co__addr-pick' ) );
		assert.equal( t.q( '#billing_address_1' ).value, '' );
		assert.equal( t.q( '#billing_postcode' ).value, '' );
		assert.equal( t.q( '#billing_state' ).value, '' );
		assert.equal( t.q( '#billing_first_name' ).value, 'علی' );
		assert.equal( t.q( '#billing_phone' ).value, '09123456789' );
		assert.equal( t.q( 'input[name="tekto_address"]' ).value, '' );
	},

	async 'address book: city missing from the list gets a temporary option (Persian WooCommerce loads later)'() {
		const t = setup( 'book' );
		const card = t.q( '.tk-co__addr[data-id="work001"]' );
		const f = JSON.parse( card.getAttribute( 'data-fields' ) );
		f.billing_city = 'کرج';
		card.setAttribute( 'data-fields', JSON.stringify( f ) );
		t.click( card.querySelector( '.tk-co__addr-pick' ) );
		assert.equal( t.q( '#billing_city' ).value, 'کرج' );
	},

	async 'address book: delete calls REST with nonce; active card removed → «new» active; failure restores'() {
		const t = setup( 'book' );
		t.click( t.q( '.tk-co__addr[data-id="home001"] .tk-co__addr-del' ) );
		await wait( 5 );
		assert.equal( t.fetches.length, 1 );
		assert.match( t.fetches[ 0 ].url, /tekto\/v1\/addresses\/home001$/ );
		assert.equal( t.fetches[ 0 ].init.method, 'DELETE' );
		assert.equal( t.fetches[ 0 ].init.headers[ 'X-WP-Nonce' ], 'nonce-wp_rest' );
		assert.equal( t.q( '.tk-co__addr[data-id="home001"]' ), null );
		assert.ok( t.q( '.tk-co__addr--new' ).classList.contains( 'is-active' ) );
		assert.equal( t.q( 'input[name="tekto_address"]' ).value, '' );

		const n = setup( 'book', { confirm: false } );
		n.click( n.q( '.tk-co__addr[data-id="home001"] .tk-co__addr-del' ) );
		assert.equal( n.fetches.length, 0, 'cancelled confirm' );

		const f = setup( 'book', { restFail: true } );
		f.click( f.q( '.tk-co__addr[data-id="work001"] .tk-co__addr-del' ) );
		await wait( 5 );
		assert.ok( f.q( '.tk-co__addr[data-id="work001"]' ) );
		assert.ok( ! f.q( '.tk-co__addr[data-id="work001"]' ).classList.contains( 'is-busy' ) );
		assert.ok( f.events.some( ( e ) => e.startsWith( 'alert:' ) ) );
	},

	async 'coupon: Enter applies (never submits the order) via wc-ajax=apply_coupon with WooCommerce nonce'() {
		const t = setup();
		let submitted = false;
		t.q( 'form.checkout' ).addEventListener( 'submit', ( e ) => {
			submitted = true;
			e.preventDefault();
		} );
		const input = t.q( '.tk-co__coupon-input' );
		input.value = ' TEKTO10 ';
		const ev = new t.w.KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true, cancelable: true } );
		input.dispatchEvent( ev );
		assert.ok( ev.defaultPrevented );
		assert.equal( submitted, false );
		await wait( 5 );
		assert.equal( t.ajax.length, 1 );
		assert.equal( t.ajax[ 0 ].url, '/?wc-ajax=apply_coupon' );
		assert.equal( t.ajax[ 0 ].data.coupon_code, 'TEKTO10' );
		assert.equal( t.ajax[ 0 ].data.security, 'AN' );
		assert.equal( input.value, '' );
		assert.equal( t.q( '.tk-co__coupon-msg' ).textContent, 'کد تخفیف اعمال شد.' );
		assert.ok( t.q( '.tk-co__coupon-msg' ).classList.contains( 'is-ok' ) );
		assert.deepEqual( t.events.filter( ( e ) => e !== 'alert' ), [ 'applied_coupon_in_checkout', 'update_checkout' ] );
	},

	async 'coupon: WooCommerce error stays under the box, code kept, no refresh; empty box asks for a code'() {
		const t = setup( 'form', { coupon: () => '<ul class="woocommerce-error" role="alert"><li>کد «X» وجود ندارد!</li></ul>' } );
		const input = t.q( '.tk-co__coupon-input' );
		input.value = 'X';
		t.click( t.q( '.tk-co__coupon-apply' ) );
		await wait( 5 );
		assert.equal( t.q( '.tk-co__coupon-msg' ).textContent, 'کد «X» وجود ندارد!' );
		assert.ok( t.q( '.tk-co__coupon' ).classList.contains( 'is-error' ) );
		assert.equal( input.value, 'X' );
		assert.ok( ! t.events.includes( 'update_checkout' ) );
		t.type( input, 'Y' );
		assert.ok( t.q( '.tk-co__coupon-msg' ).hidden, 'typing clears the error' );

		const e = setup();
		e.click( e.q( '.tk-co__coupon-apply' ) );
		assert.equal( e.ajax.length, 0 );
		assert.equal( e.q( '.tk-co__coupon-msg' ).textContent, 'کد تخفیف را وارد کنید.' );

		const off = setup( 'form', { coupon: () => null } );
		off.q( '.tk-co__coupon-input' ).value = 'Z';
		off.click( off.q( '.tk-co__coupon-apply' ) );
		await wait( 5 );
		assert.equal( off.q( '.tk-co__coupon-msg' ).textContent, 'انجام نشد؛ دوباره تلاش کنید.' );
		assert.ok( ! off.q( '.tk-co__coupon' ).classList.contains( 'is-busy' ) );
	},

	async 'coupon chip ✕ removes via wc-ajax=remove_coupon and refreshes'() {
		const t = setup( 'coupon', { coupon: () => '<div class="woocommerce-message">کد حذف شد.</div>' } );
		t.click( t.q( '.tk-co__chip-x' ) );
		await wait( 5 );
		assert.equal( t.ajax[ 0 ].url, '/?wc-ajax=remove_coupon' );
		assert.equal( t.ajax[ 0 ].data.coupon, 'TEKTO10' );
		assert.equal( t.ajax[ 0 ].data.security, 'RN' );
		assert.ok( t.events.includes( 'removed_coupon_in_checkout' ) );
		assert.ok( t.events.includes( 'update_checkout' ) );
	},

	async 'quantity: rapid + clicks coalesce into one cart update, then WooCommerce totals refresh'() {
		const t = setup();
		const li = t.q( '.tk-co__item' );
		const plus = li.querySelector( '.tk-co__step--plus' );
		t.click( plus );
		t.click( plus );
		assert.equal( li.querySelector( '.tk-co__num' ).textContent, '۳' );
		assert.ok( ! li.querySelector( '.tk-co__step--minus' ).classList.contains( 'is-trash' ) );
		await wait( 520 );
		assert.deepEqual( t.store.calls, [ [ 'update', 's1', 3 ] ] );
		await wait( 5 );
		assert.ok( t.events.includes( 'update_checkout' ) );
	},

	async 'quantity: − at the minimum removes the line; last line removed → page reload (empty cart notice)'() {
		const t = setup();
		const li = t.q( '.tk-co__item' );
		t.click( li.querySelector( '.tk-co__step--minus' ) );
		assert.ok( li.classList.contains( 'is-leaving' ) );
		await wait( 5 );
		assert.deepEqual( t.store.calls, [ [ 'remove', 's1' ] ] );
		assert.ok( t.events.includes( 'update_checkout' ) );
		assert.equal( t.reloaded(), false );

		const e = setup( 'form', { emptyAfterRemove: true } );
		e.click( e.q( '.tk-co__item .tk-co__step--minus' ) );
		await wait( 5 );
		assert.equal( e.reloaded(), true );
	},

	async 'quantity: server refusal shows a notice in the form and refreshes the real values'() {
		const t = setup();
		t.store.fail = true;
		t.click( t.q( '.tk-co__item .tk-co__step--plus' ) );
		await wait( 520 );
		assert.equal( t.q( '.tk-co__notice li' ).textContent, 'سقف موجودی' );
		assert.ok( t.events.includes( 'update_checkout' ) );
	},

	async 'loading state while WooCommerce recalculates; option cards follow the checked radio'() {
		const t = setup();
		t.$( t.w.document.body ).trigger( 'update_checkout' );
		assert.ok( t.q( '.tk-co__side' ).classList.contains( 'is-loading' ) );
		t.$( t.w.document.body ).trigger( 'updated_checkout' );
		assert.ok( ! t.q( '.tk-co__side' ).classList.contains( 'is-loading' ) );
		const snapp = t.q( '#payment_method_tekto_snapp' );
		snapp.checked = true;
		snapp.dispatchEvent( new t.w.Event( 'change', { bubbles: true } ) );
		assert.ok( snapp.closest( '.tk-co__opt' ).classList.contains( 'is-checked' ) );
		assert.ok( ! t.q( '#payment_method_tekto_online' ).closest( '.tk-co__opt' ).classList.contains( 'is-checked' ) );
	},

	async 'folds and bottom sheet: aria-expanded, Escape and backdrop close, page scroll locked while open'() {
		const t = setup();
		const fold = t.q( '.tk-co__items' );
		const btn = fold.querySelector( '.tk-co__fold-btn' );
		t.click( btn );
		assert.ok( ! fold.classList.contains( 'is-open' ) );
		assert.equal( btn.getAttribute( 'aria-expanded' ), 'false' );
		t.click( btn );
		assert.ok( fold.classList.contains( 'is-open' ) );

		const toggle = t.q( '.tk-co__bar-toggle' );
		t.click( toggle );
		await wait( 5 );
		assert.ok( t.q( '.tk-co' ).classList.contains( 'is-sheet' ) );
		assert.equal( t.q( '.tk-co__sheet' ).hidden, false );
		assert.equal( toggle.getAttribute( 'aria-expanded' ), 'true' );
		assert.equal( t.w.document.documentElement.style.overflow, 'hidden' );
		t.q( '.tk-co' ).dispatchEvent( new t.w.KeyboardEvent( 'keydown', { key: 'Escape', bubbles: true } ) );
		assert.ok( ! t.q( '.tk-co' ).classList.contains( 'is-sheet' ) );
		assert.equal( t.w.document.documentElement.style.overflow, '' );
		await wait( 320 );
		assert.equal( t.q( '.tk-co__sheet' ).hidden, true );
		t.click( toggle );
		await wait( 5 );
		t.click( t.q( '.tk-co__backdrop' ) );
		assert.ok( ! t.q( '.tk-co' ).classList.contains( 'is-sheet' ) );
	},

	async 'place-order errors: messages already shown under fields are hidden from the top list; others stay'() {
		const t = setup();
		const form = t.q( 'form.checkout' );
		form.insertAdjacentHTML( 'afterbegin', '<div class="woocommerce-NoticeGroup woocommerce-NoticeGroup-checkout"><ul class="woocommerce-error"><li data-id="billing_phone">phone</li><li>درگاه در دسترس نیست</li></ul></div>' );
		t.q( '#billing_phone_field' ).insertAdjacentHTML( 'beforeend', '<p class="checkout-inline-error-message">phone</p>' );
		t.$( t.w.document.body ).trigger( 'checkout_error' );
		await wait( 5 );
		assert.ok( t.q( 'li[data-id="billing_phone"]' ).classList.contains( 'is-inline' ) );
		assert.equal( t.q( '.woocommerce-NoticeGroup-checkout' ).hidden, false );
		assert.ok( t.q( '#billing_phone_field' ).classList.contains( 'woocommerce-invalid' ) );

		const o = setup();
		o.q( 'form.checkout' ).insertAdjacentHTML( 'afterbegin', '<div class="woocommerce-NoticeGroup woocommerce-NoticeGroup-checkout"><ul class="woocommerce-error"><li data-id="billing_phone">phone</li></ul></div>' );
		o.q( '#billing_phone_field' ).insertAdjacentHTML( 'beforeend', '<p class="checkout-inline-error-message">phone</p>' );
		o.$( o.w.document.body ).trigger( 'checkout_error' );
		await wait( 5 );
		assert.equal( o.q( '.woocommerce-NoticeGroup-checkout' ).hidden, true, 'only inline errors → no duplicate list' );

		// یک خطا: بنر div[data-id] بی‌پیام زیر فیلد ← پیام زیر همان فیلد ساخته می‌شود
		const one = setup();
		one.q( 'form.checkout' ).insertAdjacentHTML( 'afterbegin', '<div class="woocommerce-NoticeGroup woocommerce-NoticeGroup-checkout"><div role="alert"><div class="wc-block-components-notice-banner is-error" data-id="billing_city"><div class="wc-block-components-notice-banner__content"><strong>شهرستان</strong> را وارد کنید.</div></div></div></div>' );
		one.$( one.w.document.body ).trigger( 'checkout_error' );
		await wait( 5 );
		assert.equal( one.q( '#billing_city_field .checkout-inline-error-message' ).textContent, 'شهرستان را وارد کنید.' );
		assert.equal( one.q( '#billing_city' ).getAttribute( 'aria-describedby' ), 'billing_city_description' );
		assert.ok( one.q( '#billing_city_field' ).classList.contains( 'woocommerce-invalid' ) );
		assert.equal( one.q( '.woocommerce-NoticeGroup-checkout' ).hidden, true );

		// خطای بی‌فیلد (مثلاً درگاه) می‌ماند
		const gw = setup();
		gw.q( 'form.checkout' ).insertAdjacentHTML( 'afterbegin', '<div class="woocommerce-NoticeGroup woocommerce-NoticeGroup-checkout"><div class="wc-block-components-notice-banner is-error">درگاه در دسترس نیست</div></div>' );
		gw.$( gw.w.document.body ).trigger( 'checkout_error' );
		await wait( 5 );
		assert.equal( gw.q( '.woocommerce-NoticeGroup-checkout' ).hidden, false );
	},
};

let failed = 0;
for ( const [ name, fn ] of Object.entries( tests ) ) {
	try {
		await fn();
		console.log( 'ok   ' + name );
	} catch ( e ) {
		failed++;
		console.log( 'FAIL ' + name + '\n     ' + e.message.split( '\n' ).join( '\n     ' ) );
	}
}
console.log( failed ? `${ failed } failed` : 'all passed' );
process.exit( failed ? 1 : 0 );
