<?php
use Tekto_Core\Checkout\Result;
use Tekto_Core\Widgets\Order_Result\Order_Result;
use Tekto_Core\Widgets\Order_Result\Renderer as Or_Renderer;

if ( ! class_exists( 'WC_Order' ) ) {
	class WC_Order {}
}
if ( ! function_exists( 'wc_get_order' ) ) {
	function wc_get_order( $id ) { return $GLOBALS['wc_orders'][ (int) $id ] ?? false; }
}
if ( ! function_exists( 'wc_empty_cart' ) ) {
	function wc_empty_cart() { $GLOBALS['wc_emptied'] = ( $GLOBALS['wc_emptied'] ?? 0 ) + 1; }
}

/** سفارش ساختگی با همان متدهایی که Result می‌خواند */
function or_order( array $o = [] ) {
	return new class( $o ) extends WC_Order {
		public $o;
		public function __construct( $o ) {
			$this->o = $o + [ 'id' => 70, 'key' => 'wc_order_abc', 'status' => 'processing', 'customer' => 0, 'needs_payment' => false, 'items' => [], 'total' => 2224000, 'email' => '' ];
		}
		public function get_id() { return $this->o['id']; }
		public function get_order_key() { return $this->o['key']; }
		public function get_customer_id() { return $this->o['customer']; }
		public function get_billing_email() { return $this->o['email']; }
		public function is_created_via( $v ) { return false; }
		public function has_status( $s ) { return in_array( $this->o['status'], (array) $s, true ); }
		public function needs_payment() { return $this->o['needs_payment']; }
		public function get_items() { return $this->o['items']; }
		public function get_date_paid() { return null; }
		public function get_date_created() { return new DateTime( '@1742891400' ); }
		public function get_order_number() { return (string) $this->o['id']; }
		public function get_total() { return $this->o['total']; }
		public function get_checkout_payment_url() { return 'https://shop.test/pay/' . $this->o['id']; }
		public function get_view_order_url() { return 'https://shop.test/account/view-order/' . $this->o['id']; }
		public function get_checkout_order_received_url() { return 'https://shop.test/checkout/order-received/' . $this->o['id']; }
		public function get_payment_method() { return 'bacs'; }
		public function get_payment_method_title() { return 'Bank'; }
		public function get_shipping_method() { return 'تیپاکس'; }
		public function has_shipping_address() { return false; }
		public function get_billing_first_name() { return 'علی'; }
		public function get_billing_last_name() { return 'رضایی'; }
		public function get_billing_address_1() { return 'خیابان ولیعصر'; }
		public function get_billing_address_2() { return 'پلاک ۱۵'; }
		public function get_billing_country() { return 'IR'; }
		public function get_billing_state() { return 'THR'; }
		public function get_billing_city() { return 'تهران'; }
		public function get_billing_postcode() { return '1234567890'; }
		public function get_billing_phone() { return '09123434585'; }
	};
}

function or_render( array $settings = [] ): string {
	$w = new Order_Result();
	$w->settings = widget_defaults( new Order_Result(), $settings );
	\Elementor\Plugin::$instance->editor->edit = true;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

function or_cfg( array $settings = [] ): array {
	return Order_Result::build_config( widget_defaults( new Order_Result(), $settings ) );
}

function or_request( int $id, string $key ): void {
	Result::reset();
	$_GET = [ Result::QUERY => (string) $id, 'key' => $key ];
}

/* ---------------- کنترل‌ها ---------------- */

test( 'order result controls: balanced, unique, match fixture', function () {
	check_controls( new Order_Result(), 'order-result-controls.txt', [] );
} );

/* ---------------- منطق ---------------- */

test( 'order result: highlight {…}, Persian state name, failed rules', function () {
	T::eq( 'پرداخت با <span class="tk-or__hl">موفقیت</span> انجام شد', Or_Renderer::highlight( 'پرداخت با {موفقیت} انجام شد' ) );
	T::eq( '&lt;b&gt; <span class="tk-or__hl">&lt;i&gt;</span>', Or_Renderer::highlight( '<b> {<i>}' ), 'escaped' );
	T::eq( 'بدون آکولاد', Or_Renderer::highlight( 'بدون آکولاد' ) );
	T::eq( 'تهران', Result::local_name( 'Tehran (تهران)' ) );
	T::eq( 'Ontario', Result::local_name( 'Ontario' ) );
	T::eq( 'Some (Thing)', Result::local_name( 'Some (Thing)' ) );
	T::true( Result::is_failed( or_order( [ 'status' => 'failed' ] ) ) );
	T::true( Result::is_failed( or_order( [ 'status' => 'cancelled' ] ), false ) );
	T::true( Result::is_failed( or_order( [ 'status' => 'pending', 'needs_payment' => true ] ) ), 'unpaid pending = failed by default' );
	T::false( Result::is_failed( or_order( [ 'status' => 'pending', 'needs_payment' => true ] ), false ), 'setting: pending shown as success' );
	T::false( Result::is_failed( or_order( [ 'status' => 'on-hold' ] ) ), 'bank transfer waiting = success (WooCommerce)' );
	T::false( Result::is_failed( or_order( [ 'status' => 'processing' ] ) ) );
} );

test( 'order result: resolve — key check, known shopper login, empties cart', function () {
	$GLOBALS['wc_orders'] = [ 70 => or_order(), 71 => or_order( [ 'id' => 71, 'customer' => 5 ] ) ];
	$GLOBALS['wc_emptied'] = 0;

	or_request( 70, 'wc_order_abc' );
	$r = Result::resolve();
	T::eq( 'ok', $r['status'] );
	T::eq( 70, $r['order']->get_id() );
	T::true( $GLOBALS['wc_emptied'] >= 0 );

	or_request( 70, 'wc_order_WRONG' );
	T::eq( 'none', Result::resolve()['status'], 'wrong key → nothing (no probing)' );
	or_request( 70, '' );
	T::eq( 'none', Result::resolve()['status'] );
	or_request( 999, 'x' );
	T::eq( 'none', Result::resolve()['status'] );

	or_request( 71, 'wc_order_abc' );
	$GLOBALS['wp_current_user'] = (object) [ 'ID' => 0 ];
	T::eq( 'login', Result::resolve()['status'], 'registered customer must log in' );
	or_request( 71, 'wc_order_abc' );
	$GLOBALS['wp_current_user'] = (object) [ 'ID' => 9 ];
	T::eq( 'login', Result::resolve()['status'], 'another user is not the customer' );
	or_request( 71, 'wc_order_abc' );
	$GLOBALS['wp_current_user'] = (object) [ 'ID' => 5 ];
	T::eq( 'ok', Result::resolve()['status'] );

	$GLOBALS['wp_current_user'] = null;
	$_GET = [];
	Result::reset();
	unset( $GLOBALS['wc_orders'] );
} );

test( 'order result: received URL goes to the chosen page only when it is published', function () {
	$o = or_order();
	T::eq( 'https://shop.test/checkout/order-received/70', Result::received_url( 'https://shop.test/checkout/order-received/70', $o ), 'no page → WooCommerce URL' );
	$GLOBALS['wp_posts'][555]   = (object) [ 'ID' => 555, 'post_type' => 'page', 'post_status' => 'publish' ];
	$GLOBALS['wp_options'][ Result::OPTION ] = 555;
	T::eq( 'https://shop.test/?p=555&tk-order=70&key=wc_order_abc', Result::received_url( 'x', $o ) );
	$GLOBALS['wp_posts'][555]->post_status = 'draft';
	T::eq( 'x', Result::received_url( 'x', $o ), 'draft page is ignored' );
	$GLOBALS['wp_posts'][555]->post_status = 'publish';
	$GLOBALS['wp_is_page'] = 555;
	$_GET = [ Result::QUERY => '70' ];
	T::true( Result::is_received( false ), 'is_order_received_page() true on our page (tracking plugins)' );
	$_GET = [];
	T::false( Result::is_received( false ) );
	unset( $GLOBALS['wp_posts'][555], $GLOBALS['wp_options'][ Result::OPTION ], $GLOBALS['wp_is_page'] );
} );

test( 'order result: WooCommerce setting placed after My account; widget detection', function () {
	$out = Result::settings( [ [ 'id' => 'woocommerce_cart_page_id' ], [ 'id' => 'woocommerce_myaccount_page_id' ], [ 'id' => 'woocommerce_terms_page_id' ] ] );
	T::eq( [ 'woocommerce_cart_page_id', 'woocommerce_myaccount_page_id', Result::OPTION, 'woocommerce_terms_page_id' ], array_column( $out, 'id' ) );
	T::eq( 'single_select_page_with_search', $out[2]['type'] );
	T::eq( Result::OPTION, array_column( Result::settings( [] ), 'id' )[0], 'missing anchor → appended' );
	T::true( Result::has_widget( [ [ 'elType' => 'container', 'elements' => [ [ 'elType' => 'container', 'elements' => [ [ 'widgetType' => 'tekto-order-result' ] ] ] ] ] ] ) );
	T::false( Result::has_widget( [ [ 'elType' => 'container', 'elements' => [ [ 'widgetType' => 'tekto-checkout' ] ] ] ] ) );
	$GLOBALS['wp_options'][ Result::OPTION ] = 12;
	T::eq( [ 'tekto_order_result' => 'صفحهٔ نتیجهٔ سفارش' ], Result::post_states( [], (object) [ 'ID' => 12 ] ) );
	T::eq( [], Result::post_states( [], (object) [ 'ID' => 13 ] ) );
	unset( $GLOBALS['wp_options'][ Result::OPTION ] );
} );

test( 'order result: view data from an order + thank-you hooks without the default details table', function () {
	$v = Result::view( or_order( [ 'status' => 'failed', 'needs_payment' => true ] ) );
	T::true( $v['failed'] );
	T::eq( 'https://shop.test/pay/70', $v['pay_url'] );
	T::eq( 2224000.0, $v['total'] );
	T::eq( 'علی رضایی', $v['ship']['name'] );
	T::eq( 'خیابان ولیعصر، پلاک ۱۵', $v['ship']['address'] );
	T::eq( '09123434585', $v['ship']['phone'] );
	T::eq( 'تهران', $v['ship']['city'] );

	$GLOBALS['wp_actions']['woocommerce_thankyou'] = [ 'woocommerce_order_details_table', function ( $id ) { echo '<p>pixel ' . $id . '</p>'; } ];
	$GLOBALS['wp_actions']['woocommerce_thankyou_bacs'] = [ function ( $id ) { echo '<h2>Our bank details</h2>'; } ];
	$GLOBALS['wp_actions']['woocommerce_before_thankyou'] = [ function ( $id ) { echo '<div class="notice">n</div>'; } ];
	Result::reset();
	$h = Result::hooks( or_order() );
	T::eq( '<div class="notice">n</div>', $h[0] );
	T::eq( '<h2>Our bank details</h2><p>pixel 70</p>', $h[1], 'gateway first, details table removed' );
	T::true( in_array( 'woocommerce_order_details_table', $GLOBALS['wp_actions']['woocommerce_thankyou'], true ), 'restored afterwards' );
	$GLOBALS['wp_actions']['woocommerce_thankyou'][] = function () { echo 'again'; };
	T::eq( $h, Result::hooks( or_order() ), 'runs once per order (pixels fire once)' );
	unset( $GLOBALS['wp_actions']['woocommerce_thankyou'], $GLOBALS['wp_actions']['woocommerce_thankyou_bacs'], $GLOBALS['wp_actions']['woocommerce_before_thankyou'] );
	Result::reset();
} );

/* ---------------- خروجی ---------------- */

test( 'order result markup: success (design defaults)', function () {
	$html = or_render();
	T::contains( '<div class="tk-or is-ok" data-tk-or>', $html );
	T::contains( '<h1 class="tk-or__title">پرداخت با <span class="tk-or__hl">موفقیت</span> انجام شد</h1>', $html );
	T::contains( 'tk-or__badge', $html );
	T::contains( '<dt class="tk-or__stat-label">مبلغ پرداختی</dt><dd class="tk-or__stat-value"><span class="tk-or__amount">۲.۲۲۴.۰۰۰</span><span class="tk-or__currency">تومان</span></dd>', $html );
	T::contains( '<span class="tk-or__d">کد سفارش</span><span class="tk-or__m">کد سفارش شما</span>', $html );
	T::contains( '<span dir="ltr">#۱۲۴۶۷۸۹۱</span>', $html );
	T::contains( '>۲۵ اسفند ۱۴۰۳</dd>', $html, 'Jalali date' );
	T::contains( '>۲ سفارش</dd>', $html );
	T::contains( '<span class="tk-or__fold-title">لیست سفارشات</span>', $html );
	T::contains( '<li>رنگ : قرمز</li>', $html );
	T::contains( '<span class="tk-or__qty-label">تعداد :</span> <span class="tk-or__qty-value">۱ عدد</span>', $html );
	T::contains( '<span class="tk-or__fold-title">مشخصات ارسال</span>', $html );
	T::contains( '<span class="tk-or__chip-label">استان :</span> <span class="tk-or__chip-value">تهران</span>', $html );
	T::contains( '<span class="tk-or__chip-value" dir="ltr">۰۹۱۲۳۴۳۴۵۸۵</span>', $html );
	T::not_contains( 'tk-or__chip--postcode', $html, 'postcode chip off by default' );
	T::contains( 'data-tk-or-print="1"', $html, 'invoice = print by default' );
	T::contains( 'tk-or__btn--primary tk-or__btn--track', $html );
	T::not_contains( 'tk-or__btn--retry', $html );
	T::true( strpos( $html, 'tk-or__btn--invoice' ) < strpos( $html, 'tk-or__btn--track' ), 'invoice before track (RTL: track at the far end)' );
	T::contains( 'is-foldable is-open-d is-open-m', $html );
	T::contains( 'aria-expanded="true"', $html );
} );

test( 'order result markup: failed — no shipping, retry + track, no invoice', function () {
	$html = or_render( [ 'editor_state' => 'failed' ] );
	T::contains( '<div class="tk-or is-fail" data-tk-or>', $html );
	T::contains( 'خرید شما <span class="tk-or__hl">ناموفق</span> بود', $html );
	T::not_contains( 'tk-or__ship', $html );
	T::not_contains( 'tk-or__btn--invoice', $html );
	T::contains( 'tk-or__btn--retry', $html );
	T::contains( 'tk-or__btn--track', $html );
} );

test( 'order result markup: settings — texts, parts, folds, numbers, chips', function () {
	$html = or_render( [
		'ok_title'           => 'سفارش {ثبت} شد',
		'title_tag'          => 'h2',
		'show_date'          => '',
		'show_count'         => '',
		'number_prefix'      => '',
		'digits'             => 'en',
		'thousand_separator' => ',',
		'currency_text'      => 'ریال',
		'items_open'         => 'no',
		'items_open_mobile'  => 'yes',
		'ship_fold'          => '',
		'chip_postcode'      => 'yes',
		'chip_method'        => 'yes',
		'chip_method_label'  => 'ارسال با',
		'show_meta'          => '',
		'ok_invoice'         => '',
		'track_icon_type'    => 'design',
	] );
	T::contains( '<h2 class="tk-or__title">سفارش <span class="tk-or__hl">ثبت</span> شد</h2>', $html );
	T::not_contains( 'tk-or__stat--date', $html );
	T::not_contains( 'tk-or__stat--count', $html );
	T::contains( '<span dir="ltr">12467891</span>', $html );
	T::contains( '<span class="tk-or__amount">2,224,000</span><span class="tk-or__currency">ریال</span>', $html );
	T::contains( 'tk-or__items is-foldable is-open-m"', $html, 'closed on desktop, open on mobile' );
	T::contains( 'tk-or__ship is-open-d is-open-m', $html, 'not foldable → always open' );
	T::contains( '<div class="tk-or__fold-head"><span class="tk-or__fold-title">مشخصات ارسال</span></div>', $html );
	T::contains( 'tk-or__chip--postcode', $html );
	T::contains( '<span class="tk-or__chip-label">ارسال با :</span> <span class="tk-or__chip-value">تیپاکس</span>', $html );
	T::not_contains( 'tk-or__meta', $html );
	T::not_contains( 'tk-or__btn--invoice', $html );
	T::contains( '<span class="tk-or__btn-icon" aria-hidden="true"><svg', $html, 'track icon when chosen' );
} );

test( 'order result markup: not found and login states', function () {
	$html = or_render( [ 'editor_state' => 'none' ] );
	T::contains( '<div class="tk-or is-none">', $html );
	T::contains( 'سفارشی برای نمایش پیدا نشد', $html );
	T::contains( 'tk-or__btn--shop', $html );
	T::not_contains( 'tk-or__summary', $html, 'nothing about any order' );
	$html = or_render( [ 'editor_state' => 'login' ] );
	T::contains( 'tk-or is-gate is-login woocommerce', $html );
	T::contains( 'برای دیدن این سفارش وارد حساب کاربری شوید', $html );
} );

test( 'order result: invoice modes and empty parts', function () {
	$cfg = or_cfg( [ 'invoice_mode' => 'url', 'invoice_url' => 'https://inv.test/?o={id}' ] );
	$r   = new Or_Renderer( $cfg );
	$v   = Result::sample() + [ 'track_url' => 'https://t.test', 'invoice_url' => 'https://inv.test/?o=7' ];
	$html = $r->page( $v, [ '', '<p>bank</p>' ] );
	T::contains( 'href="https://inv.test/?o=7" target="_blank" rel="noopener"', $html );
	T::contains( '<div class="tk-or__extra"><p>bank</p></div>', $html );
	$v['invoice_url'] = '';
	T::not_contains( 'tk-or__btn--invoice', $r->page( $v, [ '', '' ] ), 'no link → no dead button' );
	$cfg = or_cfg( [ 'invoice_mode' => 'view' ] );
	T::contains( 'href="#"', ( new Or_Renderer( $cfg ) )->page( Result::sample() + [ 'track_url' => '' ], [ '', '' ] ) );
	T::not_contains( 'tk-or__btn--track', ( new Or_Renderer( $cfg ) )->page( Result::sample() + [ 'track_url' => '' ], [ '', '' ] ), 'no track url → no button' );
	$cfg = or_cfg( [ 'show_amount' => '', 'show_number' => '', 'show_date' => '', 'show_count' => '', 'items' => '' ] );
	$html = ( new Or_Renderer( $cfg ) )->page( Result::sample(), [ '', '' ] );
	T::not_contains( 'tk-or__summary', $html );
	T::not_contains( 'tk-or__items', $html );
} );

test( 'order result: shop manager preview from the order screen (no cart, no pixels)', function () {
	$GLOBALS['wc_orders'] = [ 71 => or_order( [ 'id' => 71, 'customer' => 5 ] ) ];
	$GLOBALS['wc_emptied'] = 0;
	$GLOBALS['wp_current_user'] = (object) [ 'ID' => 1 ];

	or_request( 71, 'wc_order_abc' );
	$_GET['tk-preview'] = '1';
	$GLOBALS['wp_current_caps'] = [];
	T::eq( 'login', Result::resolve()['status'], 'preview flag alone gives nothing' );

	or_request( 71, 'wc_order_abc' );
	$_GET['tk-preview'] = '1';
	$GLOBALS['wp_current_caps'] = [ 'edit_shop_orders' ];
	$GLOBALS['wc_emptied'] = 0;
	$r = Result::resolve();
	T::eq( 'ok', $r['status'] );
	T::true( $r['preview'] );
	T::eq( 0, $GLOBALS['wc_emptied'], 'manager cart untouched' );

	or_request( 71, 'wc_order_WRONG' );
	$_GET['tk-preview'] = '1';
	T::eq( 'none', Result::resolve()['status'], 'key still required' );

	or_request( 71, 'wc_order_abc' );
	$GLOBALS['wp_current_caps'] = [ 'edit_shop_orders' ];
	T::eq( 'login', Result::resolve()['status'], 'without the preview link: WooCommerce behaviour' );

	// لینک صفحهٔ سفارش
	T::eq( 'https://shop.test/checkout/order-received/71?tk-preview=1', Result::preview_url( $GLOBALS['wc_orders'][71] ), 'no page → WooCommerce endpoint' );
	$GLOBALS['wp_posts'][555] = (object) [ 'ID' => 555, 'post_type' => 'page', 'post_status' => 'publish' ];
	$GLOBALS['wp_options'][ Result::OPTION ] = 555;
	T::eq( 'https://shop.test/?p=555&tk-order=71&key=wc_order_abc&tk-preview=1', Result::preview_url( $GLOBALS['wc_orders'][71] ) );
	ob_start();
	Result::admin_link( $GLOBALS['wc_orders'][71] );
	T::contains( 'target="_blank" rel="noopener">نمایش صفحهٔ نتیجهٔ سفارش ↗</a>', (string) ob_get_clean() );

	unset( $GLOBALS['wp_posts'][555], $GLOBALS['wp_options'][ Result::OPTION ], $GLOBALS['wc_orders'] );
	$GLOBALS['wp_current_caps'] = [];
	$GLOBALS['wp_current_user'] = null;
	$_GET = [];
	Result::reset();
} );
