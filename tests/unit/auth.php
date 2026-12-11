<?php
use Darvazeh\Auth\Flow;
use Darvazeh\Auth\Otp;
use Darvazeh\Auth\Rest;
use Darvazeh\Auth\Settings;
use Darvazeh\Auth\Tickets;
use Darvazeh\Auth\Users;

function auth_settings( array $s ): void {
	$GLOBALS['opts']['darvazeh_auth'] = $s;
	Settings::flush();
}

/** کلید transient کد این شماره */
function otp_row( string $purpose, string $phone ) {
	foreach ( $GLOBALS['tr'] as $k => $v ) {
		if ( 0 === strpos( $k, 'dvz_otp_' ) && $k === 'dvz_otp_' . substr( hash( 'sha256', $purpose . '|' . $phone ), 0, 32 ) ) {
			return $k;
		}
	}
	return null;
}

test( 'otp: hashed at rest, single use, purpose-bound', function () {
	$r = Otp::issue( Otp::AUTH, '+989121234567' );
	T::true( $r['ok'] );
	T::eq( 5, strlen( $r['code'] ) );
	T::true( '0' !== $r['code'][0], 'no leading zero' );
	T::eq( false, strpos( serialize( $GLOBALS['tr'] ), $r['code'] ), 'raw code never stored' );

	T::eq( Otp::MISSING, Otp::verify( Otp::RESET, '+989121234567', $r['code'] ), 'login code is not a reset code' );
	T::eq( Otp::MISSING, Otp::verify( Otp::AUTH, '+989120000000', $r['code'] ), 'other phone' );
	T::eq( Otp::OK, Otp::verify( Otp::AUTH, '+989121234567', strtr( $r['code'], [ '1' => '۱', '2' => '۲', '5' => '۵' ] ) ), 'persian digits accepted' );
	T::eq( Otp::MISSING, Otp::verify( Otp::AUTH, '+989121234567', $r['code'] ), 'cannot reuse' );
} );

test( 'otp: wrong guesses burn the code; expiry enforced', function () {
	auth_settings( [ 'max_tries' => 3 ] );
	$r = Otp::issue( Otp::AUTH, '+989121234567' );
	T::eq( Otp::INVALID, Otp::verify( Otp::AUTH, '+989121234567', '00000' ) );
	T::eq( Otp::INVALID, Otp::verify( Otp::AUTH, '+989121234567', '' ) );
	T::eq( Otp::LOCKED, Otp::verify( Otp::AUTH, '+989121234567', '00001' ) );
	T::eq( Otp::LOCKED, Otp::verify( Otp::AUTH, '+989121234567', $r['code'] ), 'right code after lock still rejected' );

	$GLOBALS['tr'] = [];
	$r   = Otp::issue( Otp::AUTH, '+989121234567' );
	$key = otp_row( Otp::AUTH, '+989121234567' );
	$GLOBALS['tr'][ $key ]['exp'] = time() - 1;
	T::eq( Otp::EXPIRED, Otp::verify( Otp::AUTH, '+989121234567', $r['code'] ) );
} );

test( 'otp: resend cooldown and per-phone hourly cap', function () {
	auth_settings( [ 'phone_hourly' => 2, 'code_length' => 6 ] );
	$a = Otp::issue( Otp::AUTH, '+989121234567' );
	T::eq( 6, strlen( $a['code'] ) );
	$b = Otp::issue( Otp::AUTH, '+989121234567' );
	T::eq( 'cooldown', $b['error'] );
	T::true( $b['wait'] > 50 );

	$key = otp_row( Otp::AUTH, '+989121234567' );
	$GLOBALS['tr'][ $key ]['sent'] = time() - 600;
	T::true( Otp::issue( Otp::AUTH, '+989121234567' )['ok'] );
	$GLOBALS['tr'][ $key ]['sent'] = time() - 600;
	T::eq( 'phone_limit', Otp::issue( Otp::AUTH, '+989121234567' )['error'] );
} );

test( 'settings: numbers clamped to safe ranges, unknown choices ignored, admin role refused', function () {
	$out = Settings::sanitize( [ 'code_length' => '2', 'code_ttl' => '۹۹۹۹۹', 'login_method' => 'magic', 'role' => 'administrator', 'admin_phone' => '۰۹۱۲ ۱۲۳ ۴۵۶۷', 'extra_keys' => "my_phone, Bad Key!\nmy_phone" ] );
	T::eq( 4, $out['code_length'] );
	T::eq( 900, $out['code_ttl'] );
	T::eq( 'code', $out['login_method'] );
	T::eq( '', $out['role'] );
	T::eq( '+989121234567', $out['admin_phone'] );
	T::eq( "my_phone\nbad\nkey", $out['extra_keys'] );
	auth_settings( [ 'code_length' => 99 ] );
	T::eq( 8, Settings::int( 'code_length' ), 'clamped on read too' );
} );

test( 'users: verified meta first, then legacy billing_phone in any format', function () {
	add_test_user( 7, [], [ 'billing_phone' => '0912 123 4567' ] );
	T::eq( 7, Users::find( '+989121234567' )->ID, 'legacy formatted match' );
	add_test_user( 9, [], [ Users::META => '+989121234567' ] );
	T::eq( 9, Users::find( '+989121234567' )->ID, 'verified wins' );

	auth_settings( [ 'legacy_keys' => '' ] );
	unset( $GLOBALS['umeta'][9] );
	T::eq( null, Users::find( '+989121234567' ), 'legacy lookup can be turned off' );

	auth_settings( [ 'extra_keys' => 'shop_mobile' ] );
	add_test_user( 11, [], [ 'shop_mobile' => '989351112233' ] );
	T::eq( 11, Users::find( '+989351112233' )->ID, 'custom meta key' );
} );

test( 'flow: new number → register code → verify creates user, logs in, no extra step', function () {
	capture_sms();
	$s = Flow::start( '۰۹۱۲۱۲۳۴۵۶۷' );
	T::eq( 'code', $s['step'] );
	T::eq( false, $s['registered'] );
	T::eq( '0912***4567', $s['phone'] );
	T::eq( 'register_otp', $GLOBALS['sms'][0]['event'] );
	T::eq( '09121234567', $GLOBALS['sms'][0]['phone'], 'gateways get local format' );

	T::error( Flow::verify( '09121234567', '0000' ), 'code_invalid' );
	$d = Flow::verify( '09121234567', last_code(), 'auth', true );
	T::eq( 'done', $d['step'] );
	T::eq( 'register', $d['context'] );
	$user = $GLOBALS['users'][ $d['user']['id'] ];
	T::eq( '09121234567', $user->user_login );
	T::eq( '+989121234567', get_user_meta( $user->ID, Users::META ) );
	T::eq( $user->ID, $GLOBALS['auth_cookie']['id'] );
	T::eq( true, $GLOBALS['auth_cookie']['remember'], 'remember=always default' );
	T::true( in_array( 'wp_login', $GLOBALS['actions_fired'], true ), 'wp_login fired for other plugins' );
	T::eq( 24, strlen( $user->user_pass ), 'random strong password' );
} );

test( 'flow: existing user → login code → logged in to the SAME account; welcome + phone attached', function () {
	capture_sms();
	auth_settings( [ 'welcome_login' => '1' ] );
	add_test_user( 4, [ 'display_name' => 'رضا' ], [ 'billing_phone' => '09121234567' ] );
	$s = Flow::start( '+989121234567' );
	T::eq( true, $s['registered'] );
	T::eq( 'login_otp', $GLOBALS['sms'][0]['event'] );
	$d = Flow::verify( '9121234567', last_code() );
	T::eq( 4, $d['user']['id'] );
	T::eq( 'رضا', $d['user']['name'] );
	T::eq( '+989121234567', get_user_meta( 4, Users::META ) );
	T::eq( 'welcome_login', $GLOBALS['sms'][1]['event'] );
} );

test( 'flow: going back to the code step does not resend; resend respects cooldown and uses backup', function () {
	capture_sms();
	Flow::start( '09121234567' );
	$again = Flow::start( '09121234567' );
	T::eq( 'code', $again['step'] );
	T::eq( false, $again['sent'] );
	T::true( $again['resend_in'] > 0 );
	T::eq( 1, count( $GLOBALS['sms'] ) );

	T::error( Flow::resend( '09121234567', 'auth' ), 'cooldown' );

	// پس از پایان فاصله، ارسال دوباره با «ترجیح پشتیبان»
	$GLOBALS['tr'][ otp_row( Otp::AUTH, '+989121234567' ) ]['sent'] = time() - 120;
	$GLOBALS['filters']['darvazeh_sms_pre_send'] = [ function ( $r, $event, $phone, $vars ) { $GLOBALS['sms'][] = compact( 'event', 'phone', 'vars' ); return \Darvazeh\Sms\Result::ok(); } ];
	$r = Flow::resend( '09121234567', 'auth' );
	T::eq( true, $r['sent'] );
	T::eq( 2, count( $GLOBALS['sms'] ) );
	T::eq( Otp::OK, Otp::verify( Otp::AUTH, '+989121234567', last_code() ), 'new code valid' );
} );

test( 'flow: SMS failure revokes the code and lets the user retry right away', function () {
	add_filter( 'darvazeh_sms_pre_send', function () { return \Darvazeh\Sms\Result::fail( 'rejected', 'x' ); } );
	T::error( Flow::start( '09121234567' ), 'sms_failed' );
	T::eq( null, otp_row( Otp::AUTH, '+989121234567' ) );
	T::eq( 0, Otp::cooldown( Otp::AUTH, '+989121234567' ) );
} );

test( 'flow: password-first for registered users; wrong passwords lock the IP', function () {
	capture_sms();
	auth_settings( [ 'login_method' => 'both', 'priority' => 'password', 'lock_fails' => 5 ] );
	add_test_user( 3, [ 'user_login' => 'ali', 'user_pass' => 'correct horse' ], [ Users::META => '+989121234567' ] );

	$s = Flow::start( '09121234567' );
	T::eq( 'password', $s['step'] );
	T::eq( true, $s['can_code'] );
	T::eq( [], $GLOBALS['sms'], 'no SMS spent' );
	T::eq( 'code', Flow::start( '09121234567', true )['step'], 'user can switch to code' );

	for ( $i = 0; $i < 5; $i++ ) {
		T::error( Flow::password( '09121234567', 'nope' ), 'password_wrong' );
	}
	T::error( Flow::password( '09121234567', 'correct horse' ), 'too_many', 'locked even with right password' );

	$GLOBALS['tr'] = [];
	$d = Flow::password( '09121234567', 'correct horse' );
	T::eq( 3, $d['user']['id'] );

	auth_settings( [ 'login_method' => 'code' ] );
	T::error( Flow::password( '09121234567', 'correct horse' ), 'method_disabled' );
} );

test( 'flow: new users with password-only method still register by code', function () {
	capture_sms();
	auth_settings( [ 'login_method' => 'password' ] );
	T::eq( 'code', Flow::start( '09121234567' )['step'] );
} );

test( 'flow: registration fields → ticket step → validation keeps the ticket → account', function () {
	capture_sms();
	auth_settings( [ 'reg_first_name' => 'required', 'reg_email' => 'optional', 'reg_password' => 'optional', 'woo_sync' => '1' ] );
	add_test_user( 2, [ 'user_email' => 'taken@x.ir' ] );
	Flow::start( '09121234567' );
	$step = Flow::verify( '09121234567', last_code() );
	T::eq( 'register', $step['step'] );
	T::eq( [ 'first_name' => 'required', 'email' => 'optional', 'password' => 'optional' ], $step['fields'] );
	T::eq( null, $GLOBALS['auth_cookie'], 'not logged in yet' );

	T::error( Flow::register( $step['ticket'], [] ), 'field_required' );
	T::error( Flow::register( $step['ticket'], [ 'first_name' => 'نیما', 'email' => 'bad' ] ), 'email_invalid' );
	T::error( Flow::register( $step['ticket'], [ 'first_name' => 'نیما', 'email' => 'taken@x.ir' ] ), 'email_exists' );
	T::error( Flow::register( $step['ticket'], [ 'first_name' => 'نیما', 'password' => 'short' ] ), 'password_weak' );
	T::error( Flow::register( 'f00', [ 'first_name' => 'نیما' ] ), 'ticket_invalid' );

	$d = Flow::register( $step['ticket'], [ 'first_name' => 'نیما', 'email' => 'nima@x.ir', 'password' => 'long enough' ] );
	T::eq( 'done', $d['step'] );
	$u = $GLOBALS['users'][ $d['user']['id'] ];
	T::eq( 'نیما', $u->display_name );
	T::eq( 'long enough', $u->user_pass );
	T::eq( 'nima@x.ir', $u->user_email );
	T::error( Flow::register( $step['ticket'], [ 'first_name' => 'x' ] ), 'ticket_invalid', 'ticket consumed' );
} );

test( 'flow: forgot → reset code → ticket → new password, logged in; unknown numbers refused', function () {
	capture_sms();
	add_test_user( 5, [ 'user_login' => 'mina' ], [ Users::META => '+989121234567' ] );
	T::error( Flow::forgot( '09350000000' ), 'not_registered' );

	T::eq( 'code', Flow::forgot( '09121234567' )['step'] );
	T::eq( 'reset_otp', $GLOBALS['sms'][0]['event'] );
	T::error( Flow::verify( '09121234567', last_code(), 'auth' ), 'code_missing', 'reset code cannot log in' );

	T::error( Flow::verify( '09121234567', '11111', 'reset' ), 'code_invalid' );
	$step = Flow::verify( '09121234567', last_code(), 'reset' );
	T::eq( 'reset', $step['step'] );
	T::eq( null, $GLOBALS['auth_cookie'] );
	T::error( Flow::reset( $step['ticket'], '123' ), 'password_weak' );
	$d = Flow::reset( $step['ticket'], 'brand new pass' );
	T::eq( 5, $d['user']['id'] );
	T::eq( 'brand new pass', $GLOBALS['users'][5]->user_pass );
	T::error( Flow::reset( $step['ticket'], 'brand new pass' ), 'ticket_invalid' );
} );

test( 'flow: guards — invalid phone, already logged in, IP send cap, admin notified', function () {
	capture_sms();
	T::error( Flow::start( '12345' ), 'phone_invalid' );
	T::eq( 'phone', Flow::start( '12345' )->get_error_data()['field'] );

	auth_settings( [ 'ip_hourly' => 5, 'admin_notify' => '1', 'admin_phone' => '+989129999999' ] );
	for ( $i = 0; $i < 5; $i++ ) {
		Flow::start( '0912000000' . $i );
	}
	T::error( Flow::start( '09121111111' ), 'ip_limit' );
	$_SERVER['REMOTE_ADDR'] = '9.9.9.9';
	T::eq( 'code', Flow::start( '09121111111' )['step'], 'other IPs unaffected' );

	Flow::verify( '09121111111', last_code() );
	$admin = end( $GLOBALS['sms'] );
	T::eq( 'admin_new_user', $admin['event'] );
	T::eq( '09129999999', $admin['phone'] );
	T::eq( '09121111111', $admin['vars']['phone'] );

	T::error( Flow::start( '09121111111' ), 'logged_in' );
} );

test( 'flow: remember setting — checkbox honours the user, never ignores it', function () {
	capture_sms();
	auth_settings( [ 'remember' => 'checkbox' ] );
	Flow::start( '09121234567' );
	Flow::verify( '09121234567', last_code(), 'auth', false );
	T::eq( false, $GLOBALS['auth_cookie']['remember'] );

	reset_state();
	capture_sms();
	auth_settings( [ 'remember' => 'never' ] );
	Flow::start( '09121234567' );
	Flow::verify( '09121234567', last_code(), 'auth', true );
	T::eq( false, $GLOBALS['auth_cookie']['remember'] );
} );

test( 'rest: seven POST routes; errors pass through as WP_Error, success has no-store', function () {
	capture_sms();
	Rest::register();
	T::eq( [ 'darvazeh/v1/start', 'darvazeh/v1/code', 'darvazeh/v1/verify', 'darvazeh/v1/password', 'darvazeh/v1/register', 'darvazeh/v1/forgot', 'darvazeh/v1/reset' ], array_keys( $GLOBALS['routes'] ) );
	$cb = $GLOBALS['routes']['darvazeh/v1/start']['callback'];
	T::error( $cb( new WP_REST_Request( [ 'phone' => [ 'x' ] ] ) ), 'phone_invalid', 'array input ignored' );
	$res = $cb( new WP_REST_Request( [ 'phone' => '09121234567' ] ) );
	T::eq( 'code', $res->get_data()['step'] );
	T::eq( 'no-store', $res->headers['Cache-Control'] );

	$verify = $GLOBALS['routes']['darvazeh/v1/verify']['callback'];
	$res    = $verify( new WP_REST_Request( [ 'phone' => '09121234567', 'code' => last_code(), 'remember' => 'true' ] ) );
	T::eq( 'done', $res->get_data()['step'] );
} );

test( 'tickets: random, purpose-bound, malformed rejected', function () {
	$t = Tickets::issue( Otp::RESET, '+989121234567' );
	T::eq( 32, strlen( $t ) );
	T::eq( '', Tickets::phone( $t, Otp::AUTH ) );
	T::eq( '+989121234567', Tickets::phone( $t, Otp::RESET ) );
	T::eq( '', Tickets::phone( "' OR 1", Otp::RESET ) );
} );
