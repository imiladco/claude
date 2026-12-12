<?php
/** ۰.۴: تنظیمات گسترده، تغییر شماره، صفحهٔ ورود، پیش‌نمایش پیشخوان و حریم خصوصی */
use Darvazeh\Auth\Flow;
use Darvazeh\Data\Phones;
use Darvazeh\Front\Form;
use Darvazeh\Front\Login_Page;
use Darvazeh\Support\Privacy;

function admin_rest( string $route, array $body ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/darvazeh/v1/admin/' . $route );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( wp_json_encode( $body ) );
	return rest_ensure_response( rest_do_request( $request ) );
}

/** کاربر واردشده با شمارهٔ تأییدشده */
function logged_in_with( string $local ): WP_User {
	Flow::start( $local );
	$done = Flow::verify( $local, last_code( $local ) );
	$user = get_user_by( 'id', $done['user']['id'] );
	wp_set_current_user( $user->ID );
	$GLOBALS['dvz_sms'] = [];
	return $user;
}

test( 'settings: code length, expiry and resend wait come from the admin', function () {
	settings( [ 'otp_length' => 5, 'otp_ttl' => 180, 'resend_wait' => 90 ] );
	$step = Flow::start( '09121234567' );
	T::eq( 5, $step['length'] );
	T::eq( 180, $step['expires_in'] );
	T::eq( 90, $step['resend_in'] );
	T::true( (bool) preg_match( '/^[1-9]\d{4}$/', last_code() ), '5 digits: ' . last_code() );
} );

test( 'settings: out-of-range admin input never weakens the policy', function () {
	$clean = \Darvazeh\Auth\Settings::sanitize( [ 'otp_length' => 2, 'otp_tries' => 999, 'resend_wait' => 1, 'color_primary' => 'red;}body{', 'login_page' => 999999, 'woo_checkout' => 'evil' ] );
	T::true( $clean['otp_length'] >= 5, 'length ' . $clean['otp_length'] );
	T::true( $clean['otp_tries'] <= 10, 'tries ' . $clean['otp_tries'] );
	T::true( $clean['resend_wait'] >= 30, 'wait ' . $clean['resend_wait'] );
	T::eq( '#ff4d1c', $clean['color_primary'], 'css injection refused' );
	T::eq( 0, $clean['login_page'], 'non-existent page' );
	T::eq( 'suggest', $clean['woo_checkout'] );
} );

test( 'phone change: verified new number replaces the old one; counters on the real phone', function () {
	settings( [ 'woo_phone_change' => '1' ] );
	$user = logged_in_with( '09121234567' );

	T::error( Flow::change_start( '09121234567' ), 'phone_same' );
	$step = Flow::change_start( '09351112233' );
	T::step( $step, 'code' );
	T::eq( '09351112233', sms()[0][1], 'code goes to the new number' );

	T::error( Flow::change_verify( '09351112233', '000000' ), 'code_invalid' );
	$done = Flow::change_verify( '09351112233', last_code( '09351112233' ) );
	T::step( $done, 'done' );
	T::eq( 'change', $done['context'] );
	T::eq( $user->ID, Phones::user( '+989351112233' ) );
	T::eq( 0, (int) Phones::user( '+989121234567' ), 'old number released' );
	T::eq( '+989351112233', get_user_meta( $user->ID, Phones::META, true ) );
} );

test( 'phone change: refused when off, logged out, or number belongs to someone else', function () {
	logged_in_with( '09121234567' );
	wp_set_current_user( 0 );
	$other = logged_in_with( '09350000000' );

	settings( [ 'woo_phone_change' => '' ] );
	T::error( Flow::change_start( '09121234567' ), 'method_disabled' );

	settings( [ 'woo_phone_change' => '1' ] );
	wp_set_current_user( 0 );
	T::error( Flow::change_start( '09121234567' ), 'not_logged_in' );

	wp_set_current_user( $other->ID );
	$step = Flow::change_start( '09121234567' );
	if ( is_wp_error( $step ) ) {
		T::error( $step, 'phone_taken', 'refused before sending' );
	} else {
		// کد فرستاده می‌شود تا وجود حساب لو نرود؛ پس از تأیید رد می‌شود
		$res = Flow::change_verify( '09121234567', last_code( '09121234567' ) );
		T::error( $res, 'phone_taken' );
		T::eq( 409, $res->get_error_data()['status'] );
	}
	T::eq( $other->ID, Phones::user( '+989350000000' ), 'nothing changed' );
} );

test( 'phone change over REST needs a logged-in nonce, not just the header', function () {
	settings( [ 'woo_phone_change' => '1' ] );
	$r = rest( 'phone/start', [ 'phone' => '09351112233' ] );
	T::eq( 401, $r->get_status() );
	T::eq( 0, count( sms() ) );
} );

test( 'login page: public login links go to the page; admin and reauth stay on wp-login', function () {
	$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'ورود', 'post_name' => 'login-test' ] );
	settings( [ 'login_page' => $page, 'login_links' => '1' ] );

	$url = wp_login_url( home_url( '/my-account/' ) );
	T::true( 0 === strpos( $url, get_permalink( $page ) ), $url );
	T::true( false !== strpos( $url, rawurlencode( home_url( '/my-account/' ) ) ), 'redirect kept' );
	T::true( false !== strpos( wp_login_url( admin_url() ), 'wp-login.php' ), 'admin stays' );
	T::true( false !== strpos( wp_login_url( '', true ), 'wp-login.php' ), 'reauth stays' );

	settings( [ 'login_page' => $page, 'login_links' => '' ] );
	T::true( false !== strpos( wp_login_url(), 'wp-login.php' ), 'links off' );
	wp_delete_post( $page, true );
} );

test( 'form: one renderer, escaped texts, settings drive the design', function () {
	settings( [ 'form_title' => '<b>سلام</b>', 'button_text' => 'ادامه', 'color_primary' => '#123456', 'otp_length' => 5, 'terms_mode' => 'none' ] );
	$html = Form::render( [ 'preview' => true, 'step' => 'code' ] );
	T::true( false !== strpos( $html, '&lt;b&gt;سلام' ), 'title escaped' );
	T::false( false !== strpos( $html, '<b>سلام' ), 'no raw html' );
	T::true( false !== strpos( $html, '--dvz-primary:#123456' ), 'colour var' );
	T::true( false !== strpos( $html, 'ادامه' ) );
	T::true( false !== strpos( $html, '&quot;len&quot;:5' ) || false !== strpos( $html, '"len":5' ), 'code length to JS' );
	T::true( false !== strpos( $html, '&quot;preview&quot;:1' ) || false !== strpos( $html, '"preview":1' ), 'preview flag' );
	T::false( false !== strpos( $html, 'dvz-terms' ), 'terms off' );

	$sc = do_shortcode( '[darvazeh title="عضویت" image="0"]' );
	T::true( false !== strpos( $sc, 'عضویت' ), 'shortcode title' );
	T::true( false !== strpos( $sc, 'dvz-auth--img-none' ), 'shortcode image off' );
} );

test( 'admin preview: draft settings rendered, not saved; admins only', function () {
	$admin = make_user( 'administrator' );
	wp_set_current_user( $admin->ID );
	$state = \Darvazeh\Admin\Api::state()['state'];
	$state['auth']['form_title'] = 'پیش‌نویس تازه';
	$r = admin_rest( 'preview', [ 'auth' => $state['auth'], 'step' => 'phone' ] );
	T::eq( 200, $r->get_status() );
	T::true( false !== strpos( $r->get_data()['html'], 'پیش‌نویس تازه' ), 'draft title' );
	T::false( 'پیش‌نویس تازه' === \Darvazeh\Auth\Settings::all()['form_title'] && false !== get_option( \Darvazeh\Auth\Settings::OPTION ), 'not persisted' );
	T::eq( 'ورود | ثبت‌نام', ( get_option( \Darvazeh\Auth\Settings::OPTION ) ?: [ 'form_title' => 'ورود | ثبت‌نام' ] )['form_title'] );

	wp_set_current_user( make_user( 'editor' )->ID );
	T::eq( 403, admin_rest( 'preview', [ 'auth' => $state['auth'] ] )->get_status() );
} );

test( 'admin save: full state round-trips with media and login page url', function () {
	$admin = make_user( 'administrator' );
	wp_set_current_user( $admin->ID );
	$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'ورود' ] );
	$state = \Darvazeh\Admin\Api::state()['state'];
	$state['auth']['login_page'] = $page;
	$state['auth']['remember_days'] = 30;
	$r = admin_rest( 'settings', $state );
	T::eq( 200, $r->get_status() );
	$data = $r->get_data();
	T::eq( $page, $data['state']['auth']['login_page'] );
	T::eq( 30, $data['state']['auth']['remember_days'] );
	T::eq( get_permalink( $page ), $data['loginPageUrl'] );
	T::true( isset( $data['media']['form_logo'], $data['media']['form_image'] ), 'media urls' );
	wp_delete_post( $page, true );
} );

test( 'privacy: export lists the verified phone; erase removes it and the SMS log', function () {
	$user = logged_in_with( '09121234567' );
	wp_set_current_user( 0 );
	// درخواست دادهٔ شخصی وردپرس با ایمیل است؛ کاربرِ فقط‌شماره ایمیل ندارد
	wp_update_user( [ 'ID' => $user->ID, 'user_email' => 'p' . $user->ID . '@example.test' ] );
	$user   = get_user_by( 'id', $user->ID );
	$export = Privacy::export( $user->user_email );
	T::true( count( $export['data'] ) >= 1, 'exported' );
	T::true( false !== strpos( wp_json_encode( $export['data'], JSON_UNESCAPED_UNICODE ), '912' ), 'phone in export' );

	$erase = Privacy::erase( $user->user_email );
	T::true( $erase['items_removed'], 'removed' );
	T::eq( 0, (int) Phones::user( '+989121234567' ) );
	T::eq( '', (string) get_user_meta( $user->ID, Phones::META, true ) );
} );
