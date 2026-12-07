<?php
use Tekto_Core\Checkout\Address_Book;
use Tekto_Core\Checkout\Config;
use Tekto_Core\Checkout\Flow;
use Tekto_Core\Checkout\Normalize;
use Tekto_Core\Checkout\Shipping_Meta;
use Tekto_Core\Checkout\View;
use Tekto_Core\Widgets\Checkout\Checkout;
use Tekto_Core\Widgets\Checkout\Renderer;

function co_render( array $settings = [], bool $editor = true ): string {
	$w = new Checkout();
	$w->settings = widget_defaults( new Checkout(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	Config::reset();
	return $html;
}

function co_cfg( array $settings = [] ): array {
	$w = new Checkout();
	return $w->build_config( widget_defaults( new Checkout(), $settings ) );
}

/** گروه‌های فیلد پیش‌فرض ووکامرس (همان کلیدها و ترتیب) */
function co_wc_fields(): array {
	$b = [];
	foreach ( [ 'first_name' => 'First name', 'last_name' => 'Last name', 'company' => 'Company', 'country' => 'Country', 'address_1' => 'Street address', 'address_2' => 'Apartment', 'city' => 'Town / City', 'state' => 'State', 'postcode' => 'Postcode', 'phone' => 'Phone', 'email' => 'Email' ] as $k => $label ) {
		$b[ 'billing_' . $k ] = [ 'label' => $label, 'required' => ! in_array( $k, [ 'company', 'address_2' ], true ), 'class' => [ 'form-row-wide' ], 'priority' => 10 ];
	}
	$b['billing_country']['type'] = 'country';
	$b['billing_vat'] = [ 'label' => 'VAT', 'required' => true, 'priority' => 200 ]; // افزونهٔ دیگر
	return [
		'billing'  => $b,
		'shipping' => [ 'shipping_first_name' => [ 'label' => 'x' ] ],
		'order'    => [ 'order_comments' => [ 'type' => 'textarea', 'label' => 'Notes' ] ],
	];
}

function co_errors() {
	return new class() {
		public $e = [];
		public function add( $code, $msg, $data = '' ) { $this->e[ $code ] = [ $msg, $data ]; }
		public function remove( $code ) { unset( $this->e[ $code ] ); }
	};
}

/* ---------------- کنترل‌ها ---------------- */

test( 'checkout controls: balanced, unique, match fixture', function () {
	check_controls( new Checkout(), 'checkout-controls.txt', [] );
} );

/* ---------------- یکدست‌سازی ---------------- */

test( 'checkout normalize: Persian/Arabic digits, Iranian mobile forms, postcode, state labels', function () {
	T::eq( '0912345', Normalize::digits( '۰۹۱۲۳٤٥' ) );
	foreach ( [ '09123456789', '۰۹۱۲۳۴۵۶۷۸۹', '+989123456789', '00989123456789', '989123456789', '9123456789', '0912 345 6789', '+98 (912) 345-6789' ] as $in ) {
		T::eq( '09123456789', Normalize::mobile( $in ), $in );
	}
	T::eq( '0212345678', Normalize::mobile( '۰۲۱۲۳۴۵۶۷۸' ), 'landline: only digits normalized' );
	T::true( Normalize::is_mobile( '09123456789' ) );
	T::false( Normalize::is_mobile( '0912345678' ) );
	T::false( Normalize::is_mobile( '0812345678' ) );
	T::eq( '1234567890', Normalize::postcode( '۱۲۳۴۵-۶۷۸۹۰' ) );
	T::true( Normalize::is_postcode( '1234567890' ) );
	T::false( Normalize::is_postcode( '123456789' ) );
	T::eq( 'تهران', Normalize::state_label( 'Tehran (تهران)' ) );
	T::eq( 'Ontario', Normalize::state_label( 'Ontario' ) );
} );

/* ---------------- پیکربندی امضاشده ---------------- */

test( 'checkout config: fields normalized, stored once, signed ref loads; tampered/foreign refs rejected; keeps the latest 12', function () {
	$f = Config::fields( Config::default_fields() );
	T::eq( 'billing_first_name', $f[0]['wc'] );
	T::eq( 'heading', $f[4]['type'] );
	T::eq( 'نشانی تحویل', $f[4]['text'] );
	$keys = array_column( array_filter( $f, static function ( $x ) { return 'field' === $x['type']; } ), 'wc' );
	T::eq( [ 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email', 'billing_state', 'billing_city', 'billing_address_1', 'billing_tekto_title', 'billing_postcode', 'billing_address_2' ], array_values( $keys ) );
	T::false( $f[3]['required'], 'email optional by design' );
	T::eq( [], Config::fields( [ [ 'field' => 'nope' ], [ 'field' => 'heading', 'heading' => '' ] ] ), 'unknown field and empty heading dropped' );
	$dup = Config::fields( [ [ 'field' => 'phone' ], [ 'field' => 'phone' ] ] );
	T::eq( 1, count( $dup ), 'a field only once' );

	$cfg = co_cfg();
	$ref = Config::store( $cfg );
	T::true( (bool) preg_match( '/^[a-f0-9]{16}\.[a-f0-9]{12}$/', $ref ) );
	T::eq( $cfg, Config::load( $ref ) );
	T::eq( $ref, Config::store( $cfg ), 'same config → same ref, stored once' );
	T::eq( 1, count( get_option( 'tekto_checkout_configs' ) ) );
	T::eq( null, Config::load( substr( $ref, 0, 17 ) . 'aaaaaaaaaaaa' ), 'bad signature' );
	T::eq( null, Config::load( str_repeat( 'b', 16 ) . '.' . substr( wp_hash( 'tekto_co|' . str_repeat( 'b', 16 ) ), 0, 12 ) ), 'valid signature but unknown config' );
	T::eq( null, Config::load( '<script>' ) );

	for ( $i = 0; $i < 14; $i++ ) {
		Config::store( [ 'v' => $i ] );
	}
	T::eq( 12, count( get_option( 'tekto_checkout_configs' ) ) );
	T::eq( null, Config::load( $ref ), 'oldest dropped' );
	$last = Config::store( [ 'v' => 13 ] );
	T::eq( [ 'v' => 13 ], Config::load( $last ) );
} );

test( 'checkout config: request ref from the place-order POST and from update_order_review post_data', function () {
	$cfg = co_cfg();
	$ref = Config::store( $cfg );
	$_POST = [ 'tekto_co' => $ref ];
	Config::reset();
	T::eq( $cfg, Config::current() );
	$_POST = [ 'post_data' => 'billing_first_name=a&tekto_co=' . rawurlencode( $ref ) . '&x=1' ];
	Config::reset();
	T::eq( $cfg, Config::current() );
	$_POST = [ 'tekto_co' => 'forged.ref' ];
	Config::reset();
	T::eq( null, Config::current(), 'plain WooCommerce checkout untouched' );
	$_POST = [];
	Config::reset();
	T::eq( null, Config::current() );
} );

/* ---------------- فیلدهای ووکامرس ---------------- */

test( 'checkout flow fields: only widget fields with widget required flags; country kept first; other plugins kept; notes and company removed', function () {
	Config::activate( co_cfg() );
	$out = Flow::fields( co_wc_fields() );
	$b   = $out['billing'];
	T::eq( [ 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email', 'billing_state', 'billing_city', 'billing_address_1', 'billing_postcode', 'billing_address_2', 'billing_country', 'billing_vat' ], array_keys( $b ), 'title skipped for guests' );
	T::false( isset( $b['billing_company'] ), 'unlisted core field removed (WooCommerce will not require it)' );
	T::false( $b['billing_email']['required'] );
	T::true( $b['billing_address_2']['required'], 'design: پلاک و واحد required' );
	T::eq( 'tel', $b['billing_phone']['type'] );
	T::eq( [ 'phone' ], $b['billing_phone']['validate'] );
	T::eq( 'state', $b['billing_state']['type'] );
	T::eq( 1, $b['billing_country']['priority'] );
	T::true( $b['billing_first_name']['priority'] < $b['billing_last_name']['priority'] );
	T::true( $b['billing_vat']['required'], 'other plugin field untouched' );
	T::true( $b['billing_vat']['priority'] > $b['billing_address_2']['priority'] );
	T::eq( [], $out['order'], 'order notes not in the widget → removed' );
	T::eq( [ 'shipping_first_name' => [ 'label' => 'x' ] ], $out['shipping'], 'shipping group untouched' );
	T::eq( 'نام', $b['billing_first_name']['label'] );

	Config::activate( null );
	$_POST = [];
	Config::reset();
	T::eq( co_wc_fields(), Flow::fields( co_wc_fields() ), 'without the widget ref: nothing changes' );
} );

test( 'checkout flow fields: logged-in + address book adds the title field; city text mode; notes via the repeater', function () {
	$GLOBALS['wp_current_user'] = (object) [ 'ID' => 5 ];
	$fields = Config::default_fields();
	$fields[] = [ 'field' => 'notes', 'label' => 'توضیحات', 'required' => '' ];
	$wc = co_wc_fields();
	$wc['billing']['billing_city']['type'] = 'select';
	$wc['billing']['billing_city']['options'] = [ 'تهران' => 'تهران' ];
	Config::activate( co_cfg( [ 'fields' => $fields, 'city_mode' => 'text' ] ) );
	$out = Flow::fields( $wc );
	T::true( isset( $out['billing']['billing_tekto_title'] ) );
	T::false( $out['billing']['billing_tekto_title']['required'] );
	T::eq( 'text', $out['billing']['billing_city']['type'] );
	T::false( isset( $out['billing']['billing_city']['options'] ) );
	T::eq( 'توضیحات', $out['order']['order_comments']['label'] );
	T::false( $out['order']['order_comments']['required'] );

	Config::activate( co_cfg( [ 'fields' => $fields ] ) );
	$out = Flow::fields( $wc );
	T::eq( 'select', $out['billing']['billing_city']['type'], 'auto: Persian WooCommerce city list kept' );

	Config::activate( co_cfg( [ 'book' => '' ] ) );
	T::false( isset( Flow::fields( $wc )['billing']['billing_tekto_title'] ), 'book off → no title' );
	Config::activate( null );
	$GLOBALS['wp_current_user'] = (object) [ 'ID' => 0 ];
} );

/* ---------------- اعتبارسنجی ---------------- */

test( 'checkout flow validation: digits cleaned before WooCommerce validates; mobile and 10-digit postcode errors attach to the field', function () {
	Config::activate( co_cfg() );
	T::eq( '09123456789', Flow::clean_phone( '+98 912 345 6789' ) );
	T::eq( '1234567890', Flow::clean_postcode( '۱۲۳۴۵ ۶۷۸۹۰' ) );
	$GLOBALS['wc_checkout_fields'] = Flow::fields( co_wc_fields() );

	$e = co_errors();
	$e->add( 'billing_phone_validation', 'WooCommerce: not a valid phone' );
	Flow::validate( [ 'billing_phone' => '0912345', 'billing_postcode' => '123' ], $e );
	T::contains( 'شمارهٔ موبایل را درست وارد کنید', $e->e['billing_phone_validation'][0] );
	T::eq( [ 'id' => 'billing_phone' ], $e->e['billing_phone_validation'][1] );
	T::eq( 'کد پستی باید ۱۰ رقم باشد.', $e->e['billing_postcode_validation'][0] );
	T::eq( [ 'id' => 'billing_postcode' ], $e->e['billing_postcode_validation'][1] );

	$e = co_errors();
	Flow::validate( [ 'billing_phone' => '09123456789', 'billing_postcode' => '1234567890' ], $e );
	T::eq( [], $e->e );
	$e = co_errors();
	Flow::validate( [ 'billing_city' => '-1' ], $e );
	T::eq( '<strong>شهرستان</strong> را وارد کنید.', $e->e['billing_city_required'][0], 'Persian WooCommerce «انتخاب کنید»' );
	T::eq( [ 'id' => 'billing_city' ], $e->e['billing_city_required'][1] );
	$e = co_errors();
	Flow::validate( [ 'billing_phone' => '', 'billing_postcode' => '' ], $e );
	T::eq( [], $e->e, 'empty left to the required check' );

	Config::activate( co_cfg( [ 'phone_mode' => 'any', 'postcode_mode' => 'any' ] ) );
	$e = co_errors();
	Flow::validate( [ 'billing_phone' => '021-1234', 'billing_postcode' => 'K1A 0B1' ], $e );
	T::eq( [], $e->e );
	T::eq( '0211234', Flow::clean_phone( '۰۲۱۱۲۳۴' ) );

	T::eq( '<strong>نام</strong> را وارد کنید.', Flow::required_notice( 'x is required', 'Billing نام', 'billing_first_name' ), 'the field label, not «Billing …»' );
	T::eq( '<strong>Other</strong> را وارد کنید.', Flow::required_notice( 'x', 'Other', 'unknown_key' ) );
	Config::activate( null );
	$_POST = [];
	Config::reset();
	T::eq( 'x is required', Flow::required_notice( 'x is required', 'نام' ) );
	T::eq( '+98 912', Flow::clean_phone( '+98 912' ), 'plain checkout untouched' );
} );

/* ---------------- ارسال ---------------- */

test( 'checkout shipping meta: ETA, badge and tone fields added to every method instance form', function () {
	$f = Shipping_Meta::fields( [ 'title' => [ 'type' => 'text' ], 'cost' => [ 'type' => 'text' ] ] );
	T::eq( [ 'title', 'cost', 'tekto_eta', 'tekto_badge', 'tekto_badge_tone' ], array_keys( $f ) );
	T::eq( Shipping_Meta::TONES, array_keys( $f['tekto_badge_tone']['options'] ) );
	T::eq( $f, Shipping_Meta::fields( $f ), 'idempotent' );
} );

/* ---------------- دفترچهٔ آدرس ---------------- */

test( 'checkout address book: add with title / default name, dedupe, update chosen, newest first, max 10, delete', function () {
	$post = static function ( string $addr, string $title = '' ): array {
		return [ 'billing_first_name' => 'علی', 'billing_last_name' => 'رضایی', 'billing_phone' => '09123456789', 'billing_country' => 'IR', 'billing_state' => 'THR', 'billing_city' => 'تهران', 'billing_address_1' => $addr, 'billing_address_2' => '۱۲', 'billing_postcode' => '1234567890', 'billing_tekto_title' => $title ];
	};
	$l = Address_Book::remember( 7, $post( 'ولیعصر', 'خانه' ) );
	T::eq( 1, count( $l ) );
	T::eq( 'خانه', $l[0]['title'] );
	$home = $l[0]['id'];
	$l = Address_Book::remember( 7, $post( 'ونک' ) );
	T::eq( 'آدرس 2', $l[0]['title'] );
	T::eq( 2, count( $l ) );
	$l = Address_Book::remember( 7, $post( 'ولیعصر' ) );
	T::eq( 2, count( $l ), 'same address → no duplicate' );
	T::eq( $home, $l[0]['id'], 'moved to front' );
	T::eq( 'خانه', $l[0]['title'], 'title kept' );
	$l = Address_Book::remember( 7, $post( 'ولیعصر، کوچه نسترن', 'منزل' ), $home );
	T::eq( 2, count( $l ), 'chosen card edited, not added' );
	T::eq( 'ولیعصر، کوچه نسترن', $l[0]['address_1'] );
	T::eq( 'منزل', $l[0]['title'] );
	T::eq( $l, Address_Book::all( 7 ) );
	T::eq( $l, Address_Book::remember( 7, [ 'billing_first_name' => 'x' ] ), 'no address → nothing saved' );
	T::eq( [], Address_Book::remember( 0, $post( 'x' ) ), 'guests: nothing' );
	for ( $i = 0; $i < 12; $i++ ) {
		Address_Book::remember( 7, $post( 'خیابان ' . $i ) );
	}
	T::eq( 10, count( Address_Book::all( 7 ) ) );
	T::eq( 'خیابان 11', Address_Book::all( 7 )[0]['address_1'] );
	$id = Address_Book::all( 7 )[1]['id'];
	T::eq( 9, count( Address_Book::delete( 7, $id ) ) );
	T::false( in_array( $id, array_column( Address_Book::all( 7 ), 'id' ), true ) );
	T::eq( [], Address_Book::all( 8 ), 'other users isolated' );
	$f = Address_Book::to_fields( Address_Book::all( 7 )[0] );
	T::eq( 'خیابان 11', $f['billing_address_1'] );
	T::true( array_key_exists( 'billing_tekto_title', $f ) );
} );

test( 'checkout flow remember: after the order, book updated from posted data and the chosen card id', function () {
	$cfg = co_cfg();
	Config::activate( $cfg );
	$order = new class() { public function get_customer_id() { return 9; } public function get_meta( $k ) { return 'خانه'; } };
	$_POST = [ 'tekto_address' => '' ];
	Flow::remember( 1, [ 'billing_city' => 'تهران', 'billing_address_1' => 'ولیعصر', 'billing_tekto_title' => 'خانه' ], $order );
	T::eq( 'خانه', Address_Book::all( 9 )[0]['title'] );
	Config::activate( array_merge( $cfg, [ 'book' => false ] ) );
	Flow::remember( 2, [ 'billing_city' => 'شیراز', 'billing_address_1' => 'زند' ], $order );
	T::eq( 1, count( Address_Book::all( 9 ) ), 'book off → nothing saved' );
	ob_start();
	Flow::admin_title( $order );
	T::contains( 'نام آدرس:</strong> خانه', (string) ob_get_clean() );
	Config::activate( null );
	$_POST = [];
	Config::reset();
} );

/* ---------------- مارکاپ ---------------- */

test( 'checkout widget: design markup in the editor — WooCommerce form contract, fields with floating labels, items, shipping, coupon, totals, payment, mobile bar', function () {
	$html = co_render();
	T::contains( '<div class="tk-co has-bar is-editor-form" data-tk-co=', $html );
	T::contains( '<form name="checkout" method="post" class="checkout woocommerce-checkout tk-co__form" action="https://shop.test/checkout/"', $html );
	T::contains( '<input type="hidden" name="tekto_co" value="">', $html, 'editor: no stored config' );
	T::eq( [], get_option( 'tekto_checkout_configs', [] ), 'editor never writes the option' );
	T::contains( '<h2 class="tk-co__title">ارسال و پرداخت</h2>', $html );
	T::contains( 'class="tk-co__back" href="https://shop.test/cart/"', $html );
	T::contains( '<h2 class="tk-co__sec-title" id="tk-co-', $html );
	T::contains( '>تحویل گیرنده</h2>', $html );
	// فیلدها
	T::contains( 'class="form-row tk-co__field tk-co__field--first-name elementor-repeater-item-', $html );
	T::contains( 'id="billing_first_name_field"', $html );
	T::contains( '<input type="text" class="input-text tk-co__input" value="" placeholder=" " name="billing_first_name" id="billing_first_name" aria-required="true">', $html );
	T::contains( '<label class="tk-co__label" for="billing_first_name">نام<abbr class="required tk-co__req" title="الزامی">*</abbr></label>', $html );
	T::contains( '<label class="tk-co__label" for="billing_email">آدرس ایمیل <span class="tk-co__optional">( اختیاری )</span></label>', $html );
	T::contains( 'inputmode="numeric" dir="ltr" data-latin', $html );
	T::contains( '<p class="tk-co__fields-head elementor-repeater-item-', $html );
	T::contains( '>نشانی تحویل</p>', $html );
	T::contains( 'tk-co__field--state elementor-repeater-item-', $html );
	T::contains( 'address-field update_totals_on_change is-select', $html );
	T::contains( '<select class="tk-co__input tk-co__select" name="billing_state" id="billing_state"', $html );
	T::contains( '<option value="THR">تهران</option>', $html );
	T::contains( '<select class="tk-co__input tk-co__select" name="billing_city" id="billing_city"', $html, 'auto city: list (editor sample)' );
	T::false( strpos( $html, 'billing_tekto_title' ) !== false && strpos( $html, 'name="billing_tekto_title"' ) === false );
	T::contains( '<input type="hidden" name="billing_country" id="billing_country" value="IR">', $html );
	// کالاها
	T::eq( 2, substr_count( $html, '<li class="tk-co__item' ) );
	T::contains( '<span class="tk-co__items-desk">سبد خرید شما</span><span class="tk-co__items-mob">خلاصه سفارش</span>', $html );
	T::contains( 'class="tk-co__corner" href="https://shop.test/cart/#wishlist" aria-label="علاقه‌مندی‌ها"', $html );
	T::contains( '<span class="tk-co__corner-badge">۲</span>', $html );
	T::contains( '<span class="tk-co__badge">%۱۰</span><del class="tk-co__old"><span class="tk-co__amount">۲.۴۵۸.۰۰۰</span></del>', $html );
	T::contains( 'tk-co__step tk-co__step--minus is-trash" aria-label="حذف از سبد خرید"', $html );
	// ارسال
	T::contains( '<ul class="tk-co__opts" id="shipping_method_0_list">', $html );
	T::contains( '<input type="radio" name="shipping_method[0]" data-index="0" id="shipping_method_0_', $html );
	T::contains( 'value="flat_rate:1" class="shipping_method tk-co__opt-input" checked="checked">', $html );
	T::contains( 'value="free_shipping:2" class="shipping_method tk-co__opt-input">', $html );
	T::contains( '<span class="tk-co__opt-name">تیپاکس</span><span class="tk-co__tag tk-co__tag--orange">تحویل دو ساعته</span>', $html );
	T::contains( '<span class="tk-co__opt-name">اسنپ اکسپرس</span><span class="tk-co__tag tk-co__tag--green">رایگان</span>', $html );
	T::contains( '<span class="tk-co__opt-desc">بین ۴ تا ۵  روز کاری</span>', $html );
	T::false( strpos( $html, 'tk-co__opt-cost' ), 'design: no per-method cost' );
	// کد تخفیف
	T::contains( 'placeholder="کد تخفیف دارید ؟"', $html );
	T::contains( '<button type="button" class="tk-co__coupon-apply">افزودن</button>', $html );
	// جمع‌ها
	T::contains( '<span class="tk-co__row-text">مجموع قیمت کالا ها (۲)</span>', $html );
	T::contains( 'tk-co__row tk-co__row--savings"><dt class="tk-co__row-label"><span class="tk-co__row-icon"', $html );
	T::contains( '<span class="tk-co__row-text">هزینهٔ ارسال</span></dt><dd class="tk-co__row-value"><span class="tk-co__amount">۱۲۰.۰۰۰</span>', $html );
	// پرداخت
	T::contains( '<div id="payment" class="tk-co__payment"><ul class="wc_payment_methods payment_methods methods tk-co__opts tk-co__pay-list tk-co-f-pay">', $html );
	T::contains( '<li class="wc_payment_method payment_method_tekto_online tk-co__opt is-checked"><input id="payment_method_tekto_online" type="radio" class="input-radio tk-co__opt-input" name="payment_method" value="tekto_online" checked=\'checked\'', $html );
	T::contains( '<span class="tk-co__opt-desc">خرید ۴ قسطه با اسنپ پی</span>', $html );
	T::contains( '<span class="tk-co__grand-label">مجموع سبد خرید</span><span class="tk-co__total tk-co-f-total">', $html );
	T::contains( '<button type="submit" class="button alt tk-co__submit" name="woocommerce_checkout_place_order" id="place_order" value="پرداخت و تکمیل سفارش" data-value="پرداخت و تکمیل سفارش">پرداخت و تکمیل سفارش</button>', $html );
	// موبایل
	T::contains( '<button type="submit" class="tk-co__submit tk-co__submit--bar">ثبت سفارش</button>', $html );
	T::contains( '<span class="tk-co__count tk-co-f-count">جمع ۲ کالا</span>', $html );
	T::contains( 'class="tk-co__sheet" id="tk-co-', $html );
	T::eq( 2, substr_count( $html, 'tk-co-f-totals' ), 'totals in the side card and the sheet' );
	T::eq( 1, substr_count( $html, 'id="place_order"' ) );
	T::eq( 1, substr_count( $html, 'id="payment"' ) );
} );

test( 'checkout widget: editor states — filled, field errors, address book, applied coupon, sheet', function () {
	$html = co_render( [ 'editor_state' => 'filled' ] );
	T::contains( 'value="علی"', $html );
	T::contains( 'tk-co__field--first-name elementor-repeater-item-', $html );
	T::contains( 'is-filled', $html );
	T::contains( '<option value="THR" selected=\'selected\'>تهران</option>', $html );

	$html = co_render( [ 'editor_state' => 'errors' ] );
	T::contains( 'woocommerce-invalid', $html );
	T::contains( 'aria-invalid="true" aria-describedby="billing_phone_description"', $html );
	T::contains( '<p class="checkout-inline-error-message" id="billing_phone_description">شمارهٔ موبایل را درست وارد کنید؛ مثل ۰۹۱۲۳۴۵۶۷۸۹</p>', $html );
	T::contains( '<p class="checkout-inline-error-message" id="billing_first_name_description">نام را وارد کنید.</p>', $html );

	$html = co_render( [ 'editor_state' => 'book' ] );
	T::contains( '<p class="tk-co__book-title">آدرس‌های من</p>', $html );
	T::contains( '<div class="tk-co__addr is-active" data-id="home001"', $html );
	T::contains( '<span class="tk-co__addr-title">خانه</span>', $html );
	T::contains( '<span class="tk-co__addr-title">آدرس جدید</span>', $html );
	T::contains( '<input type="hidden" name="tekto_address" value="home001">', $html );
	T::contains( 'name="billing_tekto_title"', $html );
	T::contains( 'data-fields="', $html );

	$html = co_render( [ 'editor_state' => 'coupon' ] );
	T::contains( '<li class="tk-co__chip"><span class="tk-co__chip-code" dir="ltr">TEKTO10</span><button type="button" class="tk-co__chip-x" data-coupon="TEKTO10"', $html );
	T::contains( '<span class="tk-co__row-text">کد تخفیف TEKTO10</span>', $html );

	$html = co_render( [ 'editor_state' => 'sheet' ] );
	T::contains( 'is-editor-sheet', $html );
	T::contains( '&quot;sheet&quot;:true', $html );
} );

test( 'checkout widget: settings — texts, parts off, widths, phone/postcode modes, numbers', function () {
	$html = co_render( [
		'show_head'       => '',
		'coupon'          => '',
		'bar'             => '',
		'savings'         => '',
		'show_corner'     => '',
		'show_badge'      => '',
		'submit_text'     => 'ثبت نهایی',
		'ship_cost'       => 'yes',
		'digits'          => 'en',
		'thousand_separator' => ',',
		'currency_text'   => 'ریال',
		'title_tag'       => 'h3',
		'receiver_title'  => 'گیرنده',
	] );
	T::false( strpos( $html, 'tk-co__head' ) );
	T::false( strpos( $html, 'tk-co__coupon' ) );
	T::false( strpos( $html, 'tk-co__bar' ) );
	T::false( strpos( $html, 'has-bar' ) );
	T::false( strpos( $html, 'tk-co__corner' ) );
	T::false( strpos( $html, 'tk-co__badge' ) );
	T::contains( 'tk-co__row--savings" hidden', $html );
	T::contains( '>ثبت نهایی</button>', $html );
	T::contains( '<h3 class="tk-co__sec-title" id="tk-co-', $html );
	T::contains( '>گیرنده</h3>', $html );
	T::contains( '<span class="tk-co__opt-cost"><span class="tk-co__amount">120,000</span><span class="tk-co__currency">ریال</span></span>', $html );
	T::not_contains( '<span class="tk-co__opt-cost"><span class="tk-co__amount tk-co__free">رایگان</span></span>', $html, 'free rate whose tag already says free: no duplicate cost' );
	T::contains( '<span class="tk-co__tag tk-co__tag--green">رایگان</span>', $html );

	$fields = [ [ 'field' => 'phone', 'label' => 'موبایل', 'required' => 'yes' ], [ 'field' => 'notes', 'label' => 'یادداشت', 'required' => '' ] ];
	$html = co_render( [ 'fields' => $fields ] );
	T::contains( '<label class="tk-co__label" for="billing_phone">موبایل<abbr', $html );
	T::contains( '<textarea class="input-text tk-co__input" rows="3" placeholder=" " name="order_comments" id="order_comments"></textarea>', $html );
	T::false( strpos( $html, 'name="billing_first_name"' ), 'removed fields not rendered' );

	$cfg = co_cfg( [ 'phone_mode' => 'any', 'postcode_mode' => 'any', 'city_mode' => 'text', 'book' => '' ] );
	T::eq( 'any', $cfg['phone'] );
	T::eq( 'any', $cfg['postcode'] );
	T::eq( 'text', $cfg['city'] );
	T::false( $cfg['book'] );
	T::eq( 'mobile', co_cfg( [ 'phone_mode' => 'weird' ] )['phone'] );
	T::eq( '%{percent}', co_cfg( [ 'badge_format' => 'بدون جای عدد' ] )['texts']['badge'] );
} );

test( 'checkout renderer: Persian WooCommerce city type renders a select and hands the current city to its script', function () {
	$r    = new Renderer( co_cfg() );
	$html = $r->field( 'billing_city', [ 'type' => 'billing_iran_cities', 'label' => 'شهر', 'required' => true, 'options' => [ '' => '' ] ], 'کرج' );
	T::contains( '<select class="tk-co__input tk-co__select" name="billing_city" id="billing_city"', $html );
	T::contains( '<option value="کرج" selected=\'selected\'>کرج</option>', $html );
	T::eq( 'کرج', $GLOBALS['billing_iran_cities_selected_value'] );
	T::contains( 'is-filled', $html );
	T::false( strpos( $r->field( 'billing_city', [ 'type' => 'billing_iran_cities', 'label' => 'شهر' ], '-1' ), 'is-filled' ), '«-1» is empty' );
	unset( $GLOBALS['billing_iran_cities_selected_value'] );
} );

test( 'checkout renderer: fragments cover every live section with the same markup as the page', function () {
	$cfg  = co_cfg();
	$view = View::sample();
	$f    = Renderer::fragments( $cfg, $view );
	T::eq( [ '.tk-co-f-ship', '.tk-co-f-coupons', '.tk-co-f-totals', '.tk-co-f-pay', '.tk-co-f-items', '.tk-co-f-total', '.tk-co-f-count' ], array_keys( $f ) );
	foreach ( $f as $sel => $html ) {
		T::contains( substr( $sel, 1 ), $html, $sel . ' keeps its class (next update finds it)' );
	}
	$r = new Renderer( $cfg );
	T::eq( $r->pay( $view ), $f['.tk-co-f-pay'] );

	// بدون ارسال / بدون پرداخت / بی‌درگاه
	$v = $view;
	$v['needs_shipping'] = false;
	T::contains( 'tk-co-f-ship" hidden>', $r->ship( $v ) );
	T::false( strpos( $r->rows( $v ), 'tk-co__row--shipping' ) );
	$v['ship_wait'] = true;
	T::contains( 'tk-co-f-ship"><h2 class="tk-co__sec-title">روش های ارسال</h2><p class="tk-co__empty-note">برای دیدن روش‌های ارسال، استان و شهر را وارد کنید.</p>', $r->ship( $v ), 'shipping hidden until address → guidance, not a missing section' );
	$v['ship_wait'] = false;
	$v['needs_payment'] = false;
	T::contains( 'tk-co-f-pay" hidden>', $r->pay( $v ) );
	$v = $view;
	$v['gateways'] = [];
	T::contains( 'روش پرداختی در دسترس نیست', $r->pay( $v ) );
	$v = $view;
	$v['packages'][0]['rates'] = [];
	T::contains( 'برای این آدرس روش ارسالی نیست', $r->ship( $v ) );
	// رایگان با برچسب دلخواه: «رایگان» در ستون هزینه (وقتی هزینهٔ هر روش روشن است)
	$cc = $cfg;
	$cc['parts']['ship_cost'] = true;
	$v = $view;
	$v['packages'][0]['rates'][1]['badge'] = 'سریع';
	$v['packages'][0]['rates'][1]['tone'] = 'blue';
	T::contains( '<span class="tk-co__opt-cost"><span class="tk-co__amount tk-co__free">رایگان</span></span>', ( new Renderer( $cc ) )->ship( $v ) );
	$v['packages'][0]['rates'][1]['badge'] = '';
	T::not_contains( 'tk-co__free', ( new Renderer( $cc ) )->ship( $v ) );
	// یک روش: ورودی پنهان (رفتار ووکامرس)
	$v = $view;
	$v['packages'][0]['rates'] = [ $view['packages'][0]['rates'][1] ];
	T::contains( '<input type="hidden" name="shipping_method[0]"', $r->ship( $v ) );
	T::contains( 'checked="checked"', $r->ship( $v ) );
	T::contains( '<span class="tk-co__amount tk-co__free">رایگان</span>', $r->rows( $v ), 'free shipping row (only rate counts as chosen)' );
	// انتخاب کهنهٔ سشن (روش دیگر نیست): اولین روش انتخاب‌شده
	$v = $view;
	$v['packages'][0]['rates'][0]['chosen'] = false;
	T::contains( 'value="flat_rate:1" class="shipping_method tk-co__opt-input" checked="checked">', $r->ship( $v ) );
	T::contains( '<span class="tk-co__amount">۱۲۰.۰۰۰</span>', $r->rows( $v ) );
	// درگاه با فیلد: payment_box به‌جای توضیح
	$v = $view;
	$v['gateways'][1]['fields'] = '<fieldset>card</fieldset>';
	$pay = $r->pay( $v );
	T::contains( '<div class="payment_box payment_method_tekto_snapp tk-co__pay-box" style="display:none;"><fieldset>card</fieldset></div>', $pay );
	// چند مرسوله
	$v = $view;
	$v['packages'][] = [ 'index' => 1, 'name' => 'مرسولهٔ 2', 'rates' => $view['packages'][0]['rates'] ];
	T::contains( 'name="shipping_method[1]"', $r->ship( $v ) );
	T::contains( '<p class="tk-co__pkg">مرسولهٔ 2</p>', $r->ship( $v ) );
	// کارمزد و مالیات
	$v = $view;
	$v['fees'] = [ [ 'name' => 'بسته‌بندی', 'amount' => 5000.0 ] ];
	$v['taxes'] = [ [ 'name' => 'مالیات', 'amount' => 9000.0 ] ];
	T::contains( '<span class="tk-co__row-text">بسته‌بندی</span>', $r->rows( $v ) );
	T::contains( '<span class="tk-co__row-text">مالیات</span>', $r->rows( $v ) );
} );

test( 'checkout flow: fragments filter only with the widget ref and never breaks WooCommerce on error', function () {
	Flow::set_fragments( [ Renderer::class, 'fragments' ] );
	$_POST = [];
	Config::reset();
	T::eq( [ 'a' => 1 ], Flow::fragments( [ 'a' => 1 ] ) );
	Config::activate( co_cfg() );
	Flow::set_fragments( static function () { throw new \RuntimeException( 'x' ); } );
	T::eq( [ 'a' => 1 ], Flow::fragments( [ 'a' => 1 ] ) );
	$cart = WC()->cart;
	WC()->cart = null;
	Flow::set_fragments( static function ( $cfg, $view ) { return [ '.tk-co-f-total' => 'T' ]; } );
	T::eq( [ 'a' => 1, '.tk-co-f-total' => 'T' ], Flow::fragments( [ 'a' => 1 ] ) );
	WC()->cart = $cart;
	Config::activate( null );
	$_POST = [];
	Config::reset();
} );

test( 'checkout widget: chevron icon setting — design by default, custom icon in every arrow, «none» falls back to the design arrow', function () {
	$design = co_cfg()['icons']['chevron'];
	T::contains( 'tk-co__svg', $design );
	T::contains( '<svg', $design );
	$custom = co_cfg( [ 'chevron_icon_type' => 'custom', 'chevron_icon' => [ 'value' => 'fas fa-angle-down', 'library' => 'fa-solid' ] ] )['icons']['chevron'];
	T::not_contains( $design, $custom );
	T::contains( 'tk-co__svg', $custom );
	T::eq( $design, co_cfg( [ 'chevron_icon_type' => 'none' ] )['icons']['chevron'] );
	$html = co_render( [ 'chevron_icon_type' => 'custom', 'chevron_icon' => [ 'value' => 'fas fa-angle-down', 'library' => 'fa-solid' ] ] );
	T::true( substr_count( $html, $custom ) >= 3, 'select, folds and bar use it' );
} );
