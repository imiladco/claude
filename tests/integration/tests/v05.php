<?php
/** ۰.۵: قفل تسویه‌حساب، حالت تایپ فیلد، فونت پیشخوان */
use Darban\Front\Form;
use Darban\Woo\Integration;

function store_checkout( string $method = 'POST' ): WP_REST_Response {
	$request = new WP_REST_Request( $method, '/wc/store/v1/checkout' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( '{}' );
	return rest_ensure_response( rest_do_request( $request ) );
}

test( 'checkout lock: guests cannot place orders in required/redirect/blur, from any client', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		T::true( true, 'WooCommerce not active; skipped' );
		return;
	}
	foreach ( [ 'required', 'redirect', 'blur' ] as $mode ) {
		settings( [ 'woo_checkout' => $mode ] );
		T::true( Integration::locked(), $mode . ' locked' );

		$errors = new WP_Error();
		Integration::refuse_classic( [], $errors );
		T::eq( [ 'darban_login_required' ], $errors->get_error_codes(), $mode . ' classic checkout' );

		$r = store_checkout();
		T::eq( 401, $r->get_status(), $mode . ' Store API POST' );
		T::eq( 'darban_login_required', $r->get_data()['code'] ?? '' );
	}

	// مشتری واردشده و حالت‌های باز دست نمی‌خورند
	settings( [ 'woo_checkout' => 'blur' ] );
	wp_set_current_user( make_user()->ID );
	T::false( Integration::locked(), 'logged in' );
	$errors = new WP_Error();
	Integration::refuse_classic( [], $errors );
	T::false( $errors->has_errors(), 'logged in: classic ok' );
	T::false( 401 === store_checkout()->get_status(), 'logged in: store api not refused by darban' );
	wp_set_current_user( 0 );
	foreach ( [ 'suggest', 'off' ] as $mode ) {
		settings( [ 'woo_checkout' => $mode ] );
		T::false( Integration::locked(), $mode . ' open' );
		T::false( 'darban_login_required' === ( store_checkout()->get_data()['code'] ?? '' ), $mode . ' store api' );
	}
} );

test( 'checkout blur: checkout markup is inert and blurred, form in a dialog, redirect back to checkout', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		T::true( true, 'skipped' );
		return;
	}
	settings( [ 'woo_checkout' => 'blur' ] );
	$html = Integration::checkout_block( '<div class="wc-block-checkout">CHECKOUT</div>' );
	T::true( (bool) preg_match( '#<div class="dbn-gate__content" inert aria-hidden="true">\s*<div class="wc-block-checkout">CHECKOUT#', $html ), 'wrapped inert' );
	T::true( false !== strpos( $html, '<dialog class="dbn-gate__dialog"' ), 'dialog' );
	T::true( false !== strpos( $html, 'data-dbn-gate=' ), 'open button' );
	T::true( false !== strpos( $html, esc_attr( wp_json_encode( wc_get_checkout_url() ) ) ) || false !== strpos( $html, str_replace( '/', '\\\\/', wc_get_checkout_url() ) ), 'returns to checkout' );
	T::eq( substr_count( $html, '<div' ), substr_count( $html, '</div>' ), 'balanced markup' );

	wp_set_current_user( make_user()->ID );
	T::eq( '<p>x</p>', Integration::checkout_block( '<p>x</p>' ), 'logged in: untouched' );
} );

test( 'checkout redirect: login page gets checkout wording; no login page falls back to inline form', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		T::true( true, 'skipped' );
		return;
	}
	settings( [ 'woo_checkout' => 'redirect', 'login_page' => 0 ] );
	T::true( Integration::checkout_gate(), 'no page: inline gate' );

	$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'ورود' ] );
	settings( [ 'woo_checkout' => 'redirect', 'login_page' => $page ] );
	T::false( Integration::checkout_gate(), 'with page: redirect instead' );

	$_GET['dbn_for'] = 'checkout';
	$args            = Form::args( [ 'context' => 'page' ] );
	unset( $_GET['dbn_for'] );
	T::eq( 'برای ادامهٔ خرید وارد شوید', $args['title'] );
	T::eq( 'ورود | ثبت‌نام', Form::args( [ 'context' => 'page' ] )['title'], 'normal visit' );
	wp_delete_post( $page, true );
} );

test( 'form: field and typing-state settings become CSS variables and classes', function () {
	settings( [ 'field_bg' => '#eeeeee', 'focus_color' => '#00aa55', 'focus_bg' => '', 'focus_shadow' => 'line' ] );
	$html = Form::render();
	T::true( false !== strpos( $html, '--dbn-field:#eeeeee' ) );
	T::true( false !== strpos( $html, '--dbn-focus-line:#00aa55' ) );
	T::false( false !== strpos( $html, '--dbn-focus-bg' ), 'empty = automatic' );
	T::true( false !== strpos( $html, 'dbn-auth--focus-line' ) );

	settings( [] );
	$html = Form::render();
	T::false( false !== strpos( $html, 'dbn-auth--focus-' ), 'default glow needs no class' );
	T::false( false !== strpos( $html, '--dbn-focus-line' ) );

	$clean = \Darban\Auth\Settings::sanitize( [ 'focus_color' => 'red', 'focus_shadow' => 'evil', 'field_bg' => '' ] );
	T::eq( '', $clean['focus_color'], 'invalid colour → automatic' );
	T::eq( 'glow', $clean['focus_shadow'] );
	T::eq( '', $clean['field_bg'] );
} );

test( 'admin font: off by default; when on, local font for all admin text but never icons or code', function () {
	T::false( \Darban\Admin\Font::on() );
	settings( [ 'admin_font' => '1' ] );
	T::true( \Darban\Admin\Font::on() );
	$css = \Darban\Front\Assets::font_face() . \Darban\Admin\Font::css();
	T::true( false !== strpos( $css, DARBAN_URL . 'assets/fonts/vazirmatn.woff2' ), 'local file' );
	T::false( (bool) preg_match( '#https?://(?!' . preg_quote( wp_parse_url( DARBAN_URL, PHP_URL_HOST ), '#' ) . ')#', $css ), 'no external host' );
	foreach ( [ 'dashicons', 'eicon', 'ab-icon', 'code', 'CodeMirror' ] as $skip ) {
		T::true( false !== strpos( $css, $skip ), 'skips ' . $skip );
	}
} );
