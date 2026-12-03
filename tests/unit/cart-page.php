<?php
use Tekto_Core\Products\Cart_View;
use Tekto_Core\Widgets\Cart_Page\Cart_Page;

function cp_render( array $settings = [], bool $editor = false ): string {
	$w = new Cart_Page();
	$w->settings = widget_defaults( new Cart_Page(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'cart page controls: balanced, unique, match fixture', function () {
	check_controls( new Cart_Page(), 'cart-page-controls.txt', [] );
} );

test( 'cart view: lines and totals — regular sum, savings, total; out-of-stock line flagged', function () {
	$sale = new WC_Product( 990, [ 'type' => 'simple', 'name' => 'انبر', 'price' => '2224000', 'regular' => '2458000', 'sale' => '2224000', 'image_id' => 5 ] );
	$plain = new WC_Product( 991, [ 'type' => 'simple', 'name' => 'سیم', 'price' => '100000', 'regular' => '100000', 'in_stock' => false ] );
	$cart = new class( [ 'a' => [ 'product_id' => 990, 'variation_id' => 0, 'quantity' => 2, 'variation' => [], 'data' => $sale ], 'b' => [ 'product_id' => 991, 'quantity' => 1, 'variation' => [], 'data' => $plain ] ] ) {
		private $items;
		public function __construct( $i ) { $this->items = $i; }
		public function get_cart() { return $this->items; }
		public function get_discount_total() { return 0; }
		public function get_discount_tax() { return 0; }
		public function get_fee_total() { return 0; }
		public function get_fee_tax() { return 0; }
		public function needs_shipping() { return false; }
		public function get_total( $c = 'view' ) { return 4548000; }
	};
	$v = Cart_View::build( $cart );
	T::eq( 2, count( $v['lines'] ) );
	T::eq( 'انبر', $v['lines'][0]['name'] );
	T::eq( 2458000.0, $v['lines'][0]['regular'] );
	T::eq( 2224000.0, $v['lines'][0]['price'] );
	T::eq( '', $v['lines'][0]['error'] );
	T::contains( 'ناموجود', $v['lines'][1]['error'] );
	T::eq( 3, $v['totals']['count'] );
	T::eq( 2458000.0 * 2 + 100000, $v['totals']['regular'] );
	T::eq( ( 2458000.0 - 2224000 ) * 2, $v['totals']['savings'] );
	T::eq( 4548000.0, $v['totals']['total'] );
	T::eq( 1, $v['totals']['errors'] );
} );

test( 'cart page: design markup in the editor — items, prices, qty with trash at 1, summary, mobile bar', function () {
	$html = cp_render( [], true );
	T::contains( '<div class="tk-cart" data-tk-cart=', $html );
	T::contains( '<span>سبد خرید شما</span></h2>', $html );
	T::contains( 'class="tk-cart__corner" href="#wishlist" data-tk-jump="#wishlist" aria-label="علاقه‌مندی‌ها"', $html );
	T::eq( 2, substr_count( $html, 'class="tk-cart__item' ) );
	T::contains( '<span class="tk-cart__name">مولتی‌متر دیجیتال حرفه‌ای <span class="tk-ltr" dir="ltr">UNI-T</span></span><ul class="tk-cart__meta"><li>رنگ : قرمز</li></ul>', $html );
	T::contains( '<span class="tk-cart__badge">%۱۰</span><del class="tk-cart__old"><span class="tk-cart__amount">۲.۴۵۸.۰۰۰</span></del>', $html );
	T::contains( '<div class="tk-cart__now"><span class="tk-cart__amount">۲.۲۲۴.۰۰۰</span><span class="tk-cart__currency">تومان</span></div>', $html );
	T::contains( 'tk-cart__step tk-cart__step--minus is-trash" aria-label="حذف از سبد خرید"', $html );
	T::contains( 'value="۱"', $html );
	T::contains( '<span class="tk-cart__row-text">مجموع قیمت کالا ها (۲)</span></dt><dd class="tk-cart__row-value" data-row="regular"><span class="tk-cart__amount">۴.۹۱۶.۰۰۰</span>', $html );
	T::contains( 'data-row="savings"><span class="tk-cart__amount">۴۶۸.۰۰۰</span>', $html );
	T::contains( 'data-row="total"><span class="tk-cart__amount">۴.۴۴۸.۰۰۰</span>', $html );
	T::contains( '<a class="tk-cart__checkout" href="https://shop.test/checkout/"><span class="tk-cart__checkout-text">ثبت سفارش</span></a>', $html );
	T::contains( '<div class="tk-cart__col"><section class="tk-cart__main"', $html );
	T::contains( 'مبلغ سفارش هنوز پرداخت نشده', $html );
	T::contains( '<span class="tk-cart__bar-count-text">جمع ۲ کالا</span>', $html );
	T::contains( 'tk-cart__row--coupon" hidden', $html );
	T::contains( '<div class="tk-cart__empty" hidden>', $html );
} );

test( 'cart page: empty and error editor states; nothing in the cart on the site = empty state', function () {
	$html = cp_render( [ 'editor_state' => 'empty' ], true );
	T::contains( 'tk-cart is-empty', $html );
	T::contains( '<h3 class="tk-cart__empty-title">هنوز هیچ محصولی را به سبد اضافه نکرده اید</h3>', $html );
	T::contains( '<a class="tk-cart__empty-btn" href="#wishlist" data-tk-jump="#wishlist">', $html );
	T::contains( '<aside class="tk-cart__summary"', $html );
	T::contains( 'aria-labelledby="tk-cart-w123-sum-title" hidden', $html );

	$html = cp_render( [ 'editor_state' => 'error' ], true );
	T::contains( 'tk-cart has-errors', $html );
	T::contains( '<a class="tk-cart__checkout is-disabled" href="https://shop.test/checkout/" aria-disabled="true">', $html );
	T::contains( 'class="tk-cart__item has-error"', $html );

	$GLOBALS['wc_cart'] = [];
	T::contains( 'tk-cart is-empty', cp_render() );
} );

/** Data Store جت‌انجین ساختگی (همان API: get_store → get_type → get / remove) */
function cp_fake_store( array $ids ): void {
	$GLOBALS['cp_store'] = $ids;
	if ( ! class_exists( '\\Jet_Engine\\Modules\\Data_Stores\\Module' ) ) {
		eval( 'namespace Jet_Engine\\Modules\\Data_Stores; class Module { public $stores; private static $i; public static function instance() { if ( ! self::$i ) { self::$i = new self(); self::$i->stores = new class() { public function get_store( $slug ) { return "wishlist" === $slug ? new class() { public function get_type() { return new class() { public function get( $s ) { return $GLOBALS["cp_store"]; } public function remove( $s, $id ) { $GLOBALS["cp_store"] = array_values( array_diff( $GLOBALS["cp_store"], [ $id ] ) ); } public function add_to_store( $s, $id ) { $GLOBALS["cp_store"][] = $id; } }; } } : null; } }; } return self::$i; } }' );
	}
	jet_engine()->modules = new class() { public function is_module_active( $m ) { return 'data-stores' === $m; } };
}

test( 'cart page wishlist: products from the JetEngine data store, sorted, design header, corner badge = count', function () {
	cp_fake_store( [ 992, 993, 994 ] );
	new WP_Post( 992, 'product', [ 'post_date_gmt' => '2026-01-01 00:00:00' ] );
	new WP_Post( 993, 'product', [ 'post_date_gmt' => '2026-03-01 00:00:00' ] );
	new WP_Post( 994, 'product', [ 'post_date_gmt' => '2026-02-01 00:00:00' ] );
	new WC_Product( 992, [ 'type' => 'simple', 'name' => 'الف', 'price' => '300', 'regular' => '300' ] );
	new WC_Product( 993, [ 'type' => 'simple', 'name' => 'ب', 'price' => '100', 'regular' => '200', 'sale' => '100' ] );
	new WC_Product( 994, [ 'type' => 'simple', 'name' => 'پ', 'price' => '200', 'regular' => '200', 'in_stock' => false ] );
	$GLOBALS['wc_cart'] = [];
	$html = cp_render( [ 'wish_sort' => 'cheap' ] );
	T::contains( '<section class="tk-cart__wish" id="wishlist" data-wish="{&quot;store&quot;:&quot;wishlist&quot;,&quot;sort&quot;:&quot;cheap&quot;}"', $html );
	T::contains( '<span>علاقه مندی ها</span></h2><span class="tk-cart__wish-count" data-format="{n} کالا">۳ کالا</span>', $html );
	T::contains( 'class="tk-cart__sort is-active" role="tab" aria-selected="true" data-sort="cheap">ارزان ترین</button>', $html );
	T::true( strpos( $html, 'data-id="993"' ) < strpos( $html, 'data-id="994"' ) && strpos( $html, 'data-id="994"' ) < strpos( $html, 'data-id="992"' ), 'cheapest first' );
	T::contains( 'data-id="993" data-price="100" data-date="', $html );
	T::contains( 'data-sale="50"', $html );
	T::contains( 'tk-cart__card is-oos', $html );
	T::contains( '<span class="tk-cart__card-oos">ناموجود</span>', $html );
	T::contains( '<span class="tk-cart__corner-badge" data-auto>۳</span>', $html );
	T::contains( 'tk-cart__sort-sheet', $html );
	$html = cp_render( [ 'wish_sort' => 'newest' ] );
	T::true( strpos( $html, 'data-id="993"' ) < strpos( $html, 'data-id="994"' ) && strpos( $html, 'data-id="994"' ) < strpos( $html, 'data-id="992"' ), 'newest first' );

	$r = \Tekto_Core\Products\Wishlist::rest_remove( new WP_REST_Request( [ 'store' => 'wishlist', 'id' => 993, 'nonce' => 'nonce-tekto_wishlist' ] ) );
	T::eq( [ 994, 992 ], $r->data['ids'] );
	T::eq( 'bad_nonce', \Tekto_Core\Products\Wishlist::rest_remove( new WP_REST_Request( [ 'store' => 'wishlist', 'id' => 992, 'nonce' => 'x' ] ) )->get_error_code() );

	cp_fake_store( [] );
	$html = cp_render();
	T::contains( 'tk-cart__wish is-empty', $html );
	T::contains( '<p class="tk-cart__wish-empty">', $html );
	T::not_contains( 'tk-cart__wish', cp_render( [ 'wish_hide_empty' => 'yes' ] ) );
	T::not_contains( 'tk-cart__wish', cp_render( [ 'wish' => '' ] ) );
} );

test( 'cart page options: parts off, unit price, title count, continue link, savings percent, undo editor state', function () {
	$html = cp_render( [ 'show_image' => '', 'show_variation' => '', 'show_badge' => '', 'title_count' => 'yes', 'continue' => 'yes', 'savings_percent' => 'yes', 'trash_mode' => 'minus', 'bar_total' => '' ], true );
	T::contains( 'tk-cart__item no-thumb', $html );
	T::not_contains( 'tk-cart__meta', $html );
	T::not_contains( '<div class="tk-cart__old-group"><span class="tk-cart__badge">', $html );
	T::contains( '<span class="tk-cart__title-count">۲</span>', $html );
	T::contains( '<a class="tk-cart__continue"', $html );
	T::contains( '<span class="tk-cart__save-pct">۱۰٪</span>', $html );
	T::not_contains( 'tk-cart__step--minus is-trash', $html );
	T::not_contains( 'tk-cart__bar-total', $html );
	T::contains( 'class="tk-cart__undo" role="status"', cp_render( [ 'editor_state' => 'undo' ], true ) );
} );

test( 'cart page: Latin product words stay whole in RTL names', function () {
	T::eq( 'مولتی‌متر <span class="tk-ltr" dir="ltr">UNI-T</span> مدل <span class="tk-ltr" dir="ltr">AC/DC</span> 600', \Tekto_Core\Widgets\Cart_Page\Renderer::name( 'مولتی‌متر UNI-T مدل AC/DC 600' ) );
	T::eq( 'a&lt;b', \Tekto_Core\Widgets\Cart_Page\Renderer::name( 'a<b' ) );
} );

test( 'cart page wishlist: «user meta» store (database) → guests see a login prompt, logged-in users their list', function () {
	if ( ! class_exists( 'User_Meta_Store_Fake' ) ) {
		eval( 'class User_Meta_Store_Fake { public function get( $s ) { return is_user_logged_in() ? [ 992 ] : []; } public function remove( $s, $id ) {} }' );
	}
	cp_fake_store( [] );
	new WP_Post( 992, 'product' );
	new WC_Product( 992, [ 'type' => 'simple', 'name' => 'الف', 'price' => '300', 'regular' => '300' ] );
	$factory = new class() { public function get_type() { return new User_Meta_Store_Fake(); } };
	$stores  = \Jet_Engine\Modules\Data_Stores\Module::instance()->stores;
	\Jet_Engine\Modules\Data_Stores\Module::instance()->stores = new class( $factory ) { private $f; public function __construct( $f ) { $this->f = $f; } public function get_store( $s ) { return $this->f; } };
	T::eq( 'user', \Tekto_Core\Products\Wishlist::status( 'wishlist' ) );
	$GLOBALS['wc_cart'] = [];
	$html = cp_render();
	T::contains( '<div class="tk-cart__wish-login"><p class="tk-cart__wish-empty">برای دیدن و ذخیرهٔ علاقه‌مندی‌ها وارد حساب کاربری خود شوید.</p>', $html );
	T::contains( 'tk-cart__wish-login-btn', $html );
	$GLOBALS['wp_current_user'] = new WP_User( 5 );
	$html = cp_render();
	T::not_contains( 'tk-cart__wish-login', $html );
	T::contains( 'data-id="992"', $html );
	$GLOBALS['wp_current_user'] = new WP_User();
	\Jet_Engine\Modules\Data_Stores\Module::instance()->stores = $stores;
} );

test( 'wishlist sync: guest cookie list moves to the account on login; logged-in adds/removes kept in the database across devices', function () {
	cp_fake_store( [ 11, 12 ] ); // کوکی این مرورگر
	\Tekto_Core\Products\Wishlist::set_sync( 'wishlist', true );
	T::eq( [ 'wishlist' ], \Tekto_Core\Products\Wishlist::synced() );

	\Tekto_Core\Products\Wishlist::on_login( 'u', new WP_User( 7 ) );
	T::eq( [ 11, 12 ], get_user_meta( 7, 'tekto_wishlist_wishlist', true ) );

	$GLOBALS['wp_current_user'] = new WP_User( 7 );
	\Tekto_Core\Products\Wishlist::on_add( 13, 'wishlist' );
	\Tekto_Core\Products\Wishlist::on_remove( 11, 'wishlist' );
	T::eq( [ 12, 13 ], get_user_meta( 7, 'tekto_wishlist_wishlist', true ) );

	// دستگاه دیگر: کوکی فقط 11 (حذف‌شده) و 99 (تازه بدون هوک)
	cp_fake_store( [ 11, 99 ] );
	\Tekto_Core\Products\Wishlist::reconcile();
	T::eq( [ 12, 13, 99 ], get_user_meta( 7, 'tekto_wishlist_wishlist', true ), 'new add learned, removed one not re-added' );
	sort( $GLOBALS['cp_store'] );
	T::eq( [ 12, 13, 99 ], $GLOBALS['cp_store'], 'cookie now mirrors the account (11 removed, 12/13 added)' );

	\Tekto_Core\Products\Wishlist::set_sync( 'wishlist', false );
	T::eq( [], \Tekto_Core\Products\Wishlist::synced() );
	$GLOBALS['wp_current_user'] = new WP_User();
} );
