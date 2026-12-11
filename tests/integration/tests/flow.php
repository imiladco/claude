<?php
use Darvazeh\Auth\Flow;
use Darvazeh\Auth\Gate;
use Darvazeh\Data\Phones;
use Darvazeh\Data\Schema;
use Darvazeh\Sms\Result;

const PHONE = '09121234567';
const E164  = '+989121234567';

test( 'schema: three tables, version stored, install is idempotent', function () {
	global $wpdb;
	foreach ( [ Schema::phones(), Schema::tokens(), Schema::log() ] as $table ) {
		T::eq( $table, $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) );
	}
	T::true( Schema::install(), 'second install' );
	T::eq( Schema::VERSION, (int) get_option( Schema::OPTION ) );
	$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", Schema::OPTION ) );
	T::true( in_array( $autoload, [ 'no', 'off' ], true ), 'not autoloaded: ' . $autoload );
} );

test( 'new number: one 6-digit code → account created, bound, logged in; no phone in login or display name', function () {
	$step = Flow::start( PHONE );
	T::step( $step, 'code' );
	T::eq( 6, $step['length'] );
	T::eq( 300, $step['expires_in'] );
	T::eq( 60, $step['resend_in'] );
	T::false( isset( $step['registered'] ), 'no registration status leaked' );
	T::eq( 'register_otp', sms()[0][0] );
	T::true( (bool) preg_match( '/^[1-9]\d{5}$/', last_code() ), 'code ' . last_code() );

	$done = Flow::verify( PHONE, last_code() );
	T::step( $done, 'done' );
	T::eq( 'register', $done['context'] );
	$user = get_user_by( 'id', $done['user']['id'] );
	T::eq( $user->ID, Phones::user( E164 ) );
	T::eq( E164, get_user_meta( $user->ID, Phones::META, true ), 'mirror meta for other plugins' );
	T::false( false !== strpos( $user->user_login . $user->display_name . $user->user_nicename, '912' ), 'phone not exposed: ' . $user->user_login . ' / ' . $user->display_name );
	T::eq( $user->ID, get_current_user_id() );
	T::eq( $user->ID, $GLOBALS['dvz_cookie']['user'] );
	T::true( $GLOBALS['dvz_cookie']['expire'] > time() + 13 * DAY_IN_SECONDS, 'customer remembered 14 days' );
	T::eq( 1, (int) get_user_meta( $user->ID, 'darvazeh_no_password', true ) );

	// همان کد دوباره کار نمی‌کند
	wp_set_current_user( 0 );
	T::error( Flow::verify( PHONE, last_code() ), 'code_missing' );
} );

test( 'returning user: login code goes to the same account', function () {
	Flow::start( PHONE );
	$first = Flow::verify( PHONE, last_code() )['user']['id'];
	wp_set_current_user( 0 );
	age_challenge( 3600 );

	Flow::start( PHONE );
	T::eq( 'login_otp', sms()[1][0] );
	$again = Flow::verify( PHONE, last_code() );
	T::eq( 'login', $again['context'] );
	T::eq( $first, $again['user']['id'] );
	T::eq( 1, customers() );
} );

test( 'takeover: a phone typed into someone’s billing_phone or darvazeh_phone meta never opens their account', function () {
	$victim = make_user( 'customer' );
	update_user_meta( $victim->ID, 'billing_phone', PHONE );
	update_user_meta( $victim->ID, 'digits_phone', E164 );
	update_user_meta( $victim->ID, 'eh_user_phone', PHONE );
	$other = make_user( 'customer' );
	update_user_meta( $other->ID, Phones::META, E164 );

	Flow::start( PHONE );
	$done = Flow::verify( PHONE, last_code() );
	T::eq( 'register', $done['context'], 'a fresh account, not the victim' );
	T::false( in_array( $done['user']['id'], [ $victim->ID, $other->ID ], true ) );

	// گزینهٔ اتصال مشتری قبلی هم بدون سفارش تکمیل‌شده (و بدون ووکامرس) کاری نمی‌کند
	settings( [ 'link_billing' => '1' ] );
	$phone2 = '09351112233';
	$v2     = make_user( 'customer' );
	update_user_meta( $v2->ID, 'billing_phone', $phone2 );
	wp_set_current_user( 0 );
	Flow::start( $phone2 );
	T::eq( 'register', Flow::verify( $phone2, last_code( $phone2 ) )['context'] );
} );

test( 'codes: last two are valid, tries are shared and never reset by a resend', function () {
	Flow::start( PHONE );
	$c1 = last_code();
	T::error( Flow::verify( PHONE, '111111' === $c1 ? '222222' : '111111' ), 'code_invalid' );
	T::error( Flow::verify( PHONE, '333333' === $c1 ? '444444' : '333333' ), 'code_invalid' );

	age_challenge( 61 );
	T::step( Flow::resend( PHONE, 'auth' ), 'code' );
	$c2 = last_code();
	T::true( $c1 !== $c2 );
	T::error( Flow::verify( PHONE, '555555' === $c2 || '555555' === $c1 ? '666666' : '555555' ), 'code_invalid' );
	T::error( Flow::verify( PHONE, '777777' === $c2 || '777777' === $c1 ? '888888' : '777777' ), 'code_invalid' );

	// چهار حدس اشتباه در دو کد؛ پنجمی آخرین فرصت است و کد قبلی هم هنوز معتبر
	T::step( Flow::verify( PHONE, $c1 ), 'done', 'the late SMS still works' );
} );

test( 'codes: five wrong guesses lock both codes; the right one is then refused', function () {
	Flow::start( PHONE );
	$c1 = last_code();
	age_challenge( 61 );
	Flow::resend( PHONE, 'auth' );
	$c2 = last_code();
	$wrong = '9' . substr( strrev( $c2 ), 0, 5 );
	$wrong = $wrong === $c1 || $wrong === $c2 ? '100001' : $wrong;
	for ( $i = 0; $i < 4; $i++ ) {
		T::error( Flow::verify( PHONE, $wrong ), 'code_invalid', 'guess ' . ( $i + 1 ) );
	}
	T::error( Flow::verify( PHONE, $wrong ), 'code_locked', 'fifth guess locks' );
	T::error( Flow::verify( PHONE, $c2 ), 'code_locked', 'correct code after lock' );
	T::error( Flow::verify( PHONE, $c1 ), 'code_locked' );
	T::error( Flow::resend( PHONE, 'auth' ), 'code_locked', 'no new SMS while locked' );
	T::eq( 2, count( sms() ) );

	// wp_login_failed برای Wordfence و Limit Login Attempts: هر تلاش ردشده، حتی پس از قفل
	T::eq( 7, count( $GLOBALS['dvz_failed'] ) );
	T::eq( [ PHONE, 'darvazeh_invalid_code' ], $GLOBALS['dvz_failed'][0] );
} );

test( 'codes: third code retires the first; wrong length is not a guess', function () {
	Flow::start( PHONE );
	$c1 = last_code();
	age_challenge( 61 );
	Flow::resend( PHONE, 'auth' );
	age_challenge( 121 );
	Flow::resend( PHONE, 'auth' );
	$c3 = last_code();
	T::eq( 3, count( sms() ) );
	if ( $c1 !== $c3 ) {
		T::error( Flow::verify( PHONE, $c1 ), 'code_invalid', 'first code retired' );
	}
	T::error( Flow::verify( PHONE, '123' ), 'code_format' );
	T::error( Flow::verify( PHONE, '1234567' ), 'code_format' );
	T::eq( 1, count( $GLOBALS['dvz_failed'] ), 'format errors are free' );
	$persian = strtr( $c3, array_combine( str_split( '0123456789' ), [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ] ) );
	T::step( Flow::verify( PHONE, $persian ), 'done', 'Persian digits accepted' );
} );

test( 'resend: cooldown 60 → 120 → 300 s; going back to the code step does not resend', function () {
	Flow::start( PHONE );
	T::step( Flow::start( PHONE ), 'code' );
	T::eq( false, Flow::start( PHONE )['sent'], 'back button: same code, no SMS' );
	T::eq( 1, count( sms() ) );

	$r = Flow::resend( PHONE, 'auth' );
	T::error( $r, 'cooldown' );
	T::true( $r->get_error_data()['wait'] > 50 );

	age_challenge( 61 );
	T::eq( 120, Flow::resend( PHONE, 'auth' )['resend_in'] );
	age_challenge( 61 );
	T::error( Flow::resend( PHONE, 'auth' ), 'cooldown', 'second wait is 120 s' );
	age_challenge( 60 );
	T::eq( 300, Flow::resend( PHONE, 'auth' )['resend_in'] );
	T::eq( 3, count( sms() ) );
} );

test( 'limits: 5 codes per number per hour, 10 wrong guesses per number per day', function () {
	for ( $i = 0; $i < 5; $i++ ) {
		age_challenge( 400 );
		T::step( Flow::resend( PHONE, 'auth' ), 'code', 'send ' . ( $i + 1 ) );
	}
	age_challenge( 400 );
	T::error( Flow::resend( PHONE, 'auth' ), 'phone_limit' );
	T::eq( 5, count( sms() ) );

	reset_state();
	for ( $round = 0; $round < 2; $round++ ) {
		age_challenge( 3600 );
		\Darvazeh\Data\Tokens::clear( 'phone_send', E164 );
		Flow::start( PHONE );
		for ( $i = 0; $i < 5; $i++ ) {
			Flow::verify( PHONE, '1' . str_pad( (string) $i, 5, '7' ) === last_code() ? '199999' : '1' . str_pad( (string) $i, 5, '7' ) );
		}
	}
	age_challenge( 3600 );
	T::error( Flow::start( PHONE ), 'phone_blocked', 'login by code paused for the day' );
} );

test( 'staff: SMS alone never opens an admin or shop-manager account', function () {
	$admin = make_user( 'administrator' );
	Phones::bind( $admin->ID, E164, 'admin' );

	Flow::start( PHONE );
	$step = Flow::verify( PHONE, last_code() );
	T::step( $step, 'staff_password' );
	T::eq( 0, get_current_user_id(), 'no session yet' );
	T::false( isset( $GLOBALS['dvz_cookie'] ) );

	T::error( Flow::staff( $step['ticket'], 'wrong' ), 'password_wrong' );
	$done = Flow::staff( $step['ticket'], 'correct horse battery' );
	T::step( $done, 'done' );
	T::eq( $admin->ID, get_current_user_id() );
	T::true( $GLOBALS['dvz_cookie']['expire'] === 0, 'staff get a session cookie, not 14 days' );
	T::error( Flow::staff( $step['ticket'], 'correct horse battery' ), 'ticket_invalid', 'ticket is single use' );

	// «فقط wp-login»
	settings( [ 'staff_login' => 'off' ] );
	wp_set_current_user( 0 );
	age_challenge( 3600 );
	Flow::start( PHONE );
	$r = Flow::verify( PHONE, last_code() );
	T::step( $r, 'redirect' );
	T::eq( wp_login_url(), $r['redirect'] );
	T::eq( 0, get_current_user_id() );
} );

test( 'staff: password reset by SMS is impossible for privileged accounts, and looks identical', function () {
	settings( [ 'login_method' => 'both' ] );
	$manager = make_user( 'editor' );
	Phones::bind( $manager->ID, E164, 'admin' );
	$r = Flow::forgot( PHONE );
	T::step( $r, 'code' );
	T::eq( 0, count( sms() ), 'no SMS for staff reset' );

	$customer = make_user( 'customer' );
	Phones::bind( $customer->ID, '+989351112233', 'otp' );
	$r2 = Flow::forgot( '09351112233' );
	T::eq( array_keys( $r ), array_keys( $r2 ), 'same response shape' );
	T::eq( 1, count( sms() ) );
	$t = Flow::verify( '09351112233', last_code( '09351112233' ), 'reset' );
	T::step( $t, 'reset' );
	T::error( Flow::reset( $t['ticket'], 'short' ), 'password_weak' );
	T::step( Flow::reset( $t['ticket'], 'a much better password' ), 'done' );
	T::true( wp_check_password( 'a much better password', get_user_by( 'id', $customer->ID )->user_pass, $customer->ID ) );
	T::error( Flow::reset( $t['ticket'], 'another good password' ), 'ticket_invalid' );
} );

test( 'two-factor plugin active for the user: no cookie, handed to wp-login', function () {
	$u = make_user( 'customer' );
	Phones::bind( $u->ID, E164 );
	add_filter( 'darvazeh_uses_two_factor', '__return_true' );
	Flow::start( PHONE );
	$r = Flow::verify( PHONE, last_code() );
	remove_filter( 'darvazeh_uses_two_factor', '__return_true' );
	T::step( $r, 'redirect' );
	T::eq( 0, get_current_user_id() );
} );

test( 'enumeration: start looks identical for registered and unknown numbers, in every method', function () {
	$u = make_user( 'customer' );
	Phones::bind( $u->ID, E164 );
	foreach ( [ 'code', 'password', 'both' ] as $method ) {
		settings( [ 'login_method' => $method, 'priority' => 'password' ] );
		$a = Flow::start( PHONE );
		$b = Flow::start( '09359998877' );
		T::eq( array_keys( $a ), array_keys( $b ), $method );
		T::eq( $a['step'], $b['step'], $method );
		age_challenge( 3600 );
	}
	settings( [ 'login_method' => 'password' ] );
	T::error( Flow::password( '09359998877', 'whatever' ), 'password_wrong' );
	T::error( Flow::password( PHONE, 'whatever' ), 'password_wrong' );
	T::eq( Flow::password( '09359998877', 'x' )->get_error_message(), Flow::password( PHONE, 'x' )->get_error_message() );
	T::step( Flow::password( PHONE, 'correct horse battery' ), 'done' );
} );

test( 'register step: ticket survives a validation error, then is consumed exactly once', function () {
	settings( [ 'reg_first_name' => 'required', 'reg_email' => 'optional' ] );
	Flow::start( PHONE );
	$step = Flow::verify( PHONE, last_code() );
	T::step( $step, 'register' );
	T::error( Flow::register( $step['ticket'], [ 'first_name' => '' ] ), 'field_required' );
	T::error( Flow::register( $step['ticket'], [ 'first_name' => 'سارا', 'email' => 'nope' ] ), 'email_invalid' );
	$done = Flow::register( $step['ticket'], [ 'first_name' => 'سارا' ] );
	T::step( $done, 'done' );
	T::eq( 'سارا', get_user_by( 'id', $done['user']['id'] )->display_name );
	T::error( Flow::register( $step['ticket'], [ 'first_name' => 'دوباره' ] ), 'ticket_invalid' );
} );

test( 'terms notice: version and time stored on the new account', function () {
	settings( [ 'terms_mode' => 'notice', 'terms_version' => '1404-2' ] );
	Flow::start( PHONE );
	$id    = Flow::verify( PHONE, last_code() )['user']['id'];
	$terms = get_user_meta( $id, 'darvazeh_terms', true );
	T::eq( '1404-2', $terms['version'] );
	T::true( abs( $terms['at'] - time() ) < 5 );
} );

test( 'sms failure: code revoked, user may retry at once; ambiguous keeps the code', function () {
	sms_reply( Result::fail( Result::CONFIG, '424', 'template' ) );
	T::error( Flow::start( PHONE ), 'sms_failed' );
	T::step( Flow::start( PHONE ), 'code', 'retry immediately' );

	reset_state();
	sms_reply( Result::fail( Result::AMBIGUOUS, 'http', 'timeout' ) );
	T::step( Flow::start( PHONE ), 'code', 'maybe delivered: keep going' );
	T::step( Flow::verify( PHONE, last_code() ), 'done' );
} );

test( 'budget: registration pauses at the daily cap, existing customers still log in; hard stop at 3×', function () {
	settings( [ 'daily_budget' => 20 ] );
	$u = make_user( 'customer' );
	Phones::bind( $u->ID, E164 );
	for ( $i = 0; $i < 20; $i++ ) {
		\Darvazeh\Auth\Budget::spend( true );
	}
	T::error( Flow::start( '09359998877' ), 'busy', 'new numbers paused' );
	T::step( Flow::start( PHONE ), 'code', 'customers continue' );

	$mails = 0;
	add_filter( 'pre_wp_mail', function () use ( &$mails ) { $mails++; return true; } );
	for ( $i = 0; $i < 40; $i++ ) {
		\Darvazeh\Auth\Budget::spend( false );
	}
	T::eq( 1, $mails, 'admin emailed once' );
	age_challenge( 3600 );
	T::error( Flow::start( PHONE ), 'busy', 'hard stop' );
} );

test( 'ip: failures from one network are capped, generous for CGNAT', function () {
	add_filter( 'darvazeh_policy', $f = function ( $v ) { return [ 'ip_fails' => 20 ] + $v; } );
	\Darvazeh\Auth\Policy::flush();
	for ( $i = 0; $i < 20; $i++ ) {
		\Darvazeh\Data\Tokens::hit( 'ip_fail', \Darvazeh\Support\Ip::bucket(), HOUR_IN_SECONDS );
	}
	T::error( Flow::verify( PHONE, '123456' ), 'too_many' );
	$_SERVER['REMOTE_ADDR'] = '5.7.7.7';
	\Darvazeh\Support\Ip::reset();
	T::error( Flow::verify( PHONE, '123456' ), 'code_missing', 'another network is unaffected' );
	remove_filter( 'darvazeh_policy', $f );
} );

test( 'log: one row per attempt with class and remote id; never the code; masked phone', function () {
	global $wpdb;
	Flow::start( PHONE );
	$row = $wpdb->get_row( 'SELECT * FROM ' . Schema::log(), ARRAY_A );
	T::eq( 'ok', $row['status'] );
	T::eq( '0912***4567', $row['phone_masked'] );
	T::eq( 'test-1', $row['remote_id'] );
	T::false( false !== strpos( json_encode( $row, JSON_INVALID_UTF8_IGNORE ), last_code() ), 'code not stored' );
	$stats = \Darvazeh\Sms\Log::stats();
	T::eq( [ 1, 0 ], $stats[ wp_date( 'Y-m-d' ) ] ?? null, 'daily rollup in site time' );
} );

test( 'phones: one number ↔ one account; deleting the user frees the number', function () {
	$a = make_user( 'customer' );
	$b = make_user( 'customer' );
	T::true( Phones::bind( $a->ID, E164 ) );
	T::false( Phones::bind( $b->ID, E164 ), 'already taken' );
	T::eq( $a->ID, Phones::user( E164 ) );
	T::true( Phones::bind( $a->ID, '+989351112233' ), 'change own number' );
	T::eq( null, Phones::user( E164 ) );
	wp_delete_user( $a->ID );
	T::eq( null, Phones::user( '+989351112233' ) );
	T::true( Phones::bind( $b->ID, '+989351112233' ) );
} );
