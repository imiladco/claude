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
	T::contains( '<span class="tk-cart__name">مولتی‌متر دیجیتال حرفه‌ای UNI-T</span><ul class="tk-cart__meta"><li>رنگ : قرمز</li></ul>', $html );
	T::contains( '<span class="tk-cart__badge">%۱۰</span><del class="tk-cart__old"><span class="tk-cart__amount">۲.۴۵۸.۰۰۰</span></del>', $html );
	T::contains( '<div class="tk-cart__now"><span class="tk-cart__amount">۲.۲۲۴.۰۰۰</span><span class="tk-cart__currency">تومان</span></div>', $html );
	T::contains( 'tk-cart__step tk-cart__step--minus is-trash" aria-label="حذف از سبد خرید"', $html );
	T::contains( 'value="۱"', $html );
	T::contains( '<span class="tk-cart__row-text">مجموع قیمت کالا ها (۲)</span></dt><dd class="tk-cart__row-value" data-row="regular"><span class="tk-cart__amount">۴.۹۱۶.۰۰۰</span>', $html );
	T::contains( 'data-row="savings"><span class="tk-cart__amount">۴۶۸.۰۰۰</span>', $html );
	T::contains( 'data-row="total"><span class="tk-cart__amount">۴.۴۴۸.۰۰۰</span>', $html );
	T::contains( '<a class="tk-cart__checkout" href="https://shop.test/checkout/">ثبت سفارش</a>', $html );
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
