<?php
use Darban\Auth\Gate;
use Darban\Auth\Policy;
use Darban\Auth\Settings;
use Darban\Support\Ip;

test( 'policy: fixed safe defaults; filters are clamped, never weaker', function () {
	Policy::flush();
	T::eq( 6, Policy::get( 'length' ) );
	T::eq( 300, Policy::get( 'ttl' ) );
	T::eq( 5, Policy::get( 'tries' ) );
	T::eq( [ 60, 120, 300 ], Policy::cooldowns() );

	add_filter( 'darban_policy', function ( $v ) { return [ 'length' => 3, 'ttl' => 86400, 'tries' => 100, 'phone_hourly' => 0 ] + $v; } );
	add_filter( 'darban_cooldowns', function () { return [ 1, 2 ]; } );
	Policy::flush();
	T::eq( 4, Policy::get( 'length' ), 'never below 4 digits' );
	T::eq( 600, Policy::get( 'ttl' ), 'never above 10 minutes (NIST)' );
	T::eq( 3, Policy::get( 'tries' ), '4-digit codes get at most 3 guesses' );
	T::eq( 2, Policy::get( 'phone_hourly' ) );
	T::eq( [ 60, 120, 300 ], Policy::cooldowns(), 'malformed list ignored' );
	Policy::flush();
} );

test( 'policy: admin settings drive the numbers, still clamped', function () {
	update_option( Settings::OPTION, Settings::sanitize( [ 'otp_length' => '۵', 'otp_ttl' => 9999, 'otp_tries' => 1, 'resend_wait' => 45, 'remember_days' => 3 ] ) );
	Settings::flush();
	T::eq( 5, Policy::get( 'length' ) );
	T::eq( 600, Policy::get( 'ttl' ), 'saved value already clamped' );
	T::eq( 3, Policy::get( 'tries' ) );
	T::eq( 3, Policy::get( 'remember' ) );
	T::eq( [ 45, 90, 225 ], Policy::cooldowns() );
	delete_option( Settings::OPTION );
	Settings::flush();
	T::eq( 6, Policy::get( 'length' ) );
} );

test( 'settings: schema covers appearance; colors, media and texts are validated', function () {
	$out = Settings::sanitize( [ 'color_primary' => 'red', 'color_link' => '#00AAFF', 'form_title' => '<b>سلام</b>', 'radius' => 99, 'image_side' => 'top', 'woo_checkout' => 'required' ] );
	T::eq( '#ff4d1c', $out['color_primary'], 'invalid color keeps default' );
	T::eq( '#00aaff', $out['color_link'] );
	T::eq( 'سلام', $out['form_title'] );
	T::eq( 28, $out['radius'] );
	T::eq( 'end', $out['image_side'] );
	T::eq( 'required', $out['woo_checkout'] );
	$keep = Settings::sanitize( [ 'radius' => 'x' ], [ 'radius' => 4 ] + Settings::defaults() );
	T::eq( 4, $keep['radius'], 'invalid input keeps the current value' );
} );

test( 'settings: unknown keys dropped, budget clamped, staff roles refused, custom proxy needs header + ranges', function () {
	$out = Settings::sanitize( [
		'daily_budget' => '۵',
		'role'         => 'editor',
		'staff_login'  => 'sms-only',
		'proxy'        => 'custom',
		'proxy_header' => 'X-Real-IP<script>',
		'proxy_ranges' => "10.0.0.0/8\nnot-an-ip\n2001:db8::/32",
		'legacy_keys'  => '1',
		'link_billing' => '1',
	] );
	T::eq( 20, $out['daily_budget'], 'clamped to the minimum' );
	T::eq( '', $out['role'], 'editor edits others’ posts' );
	T::eq( 'password', $out['staff_login'], 'unknown choice keeps the safe default' );
	T::eq( 'X-Real-IPscript', $out['proxy_header'] );
	T::eq( "10.0.0.0/8\n2001:db8::/32", $out['proxy_ranges'] );
	T::eq( 'custom', $out['proxy'] );
	T::false( isset( $out['legacy_keys'] ), 'runtime legacy matching is gone' );
	T::eq( '1', $out['link_billing'] );
	T::eq( 'customer', Settings::sanitize( [ 'role' => 'customer' ] )['role'] );
	T::eq( 'none', Settings::sanitize( [ 'proxy' => 'custom', 'proxy_header' => 'X' ] )['proxy'] );

	$GLOBALS['opts']['darban_auth'] = [ 'login_method' => 'both', 'username' => 'phone', 'code_length' => 4 ];
	Settings::flush();
	T::eq( 'both', Settings::get( 'login_method' ) );
	T::eq( null, Settings::get( 'code_length' ), 'old 0.2 keys are ignored' );
} );

test( 'gate: privileged = any admin-ish capability; roles judged by their caps', function () {
	T::true( Gate::privileged_caps( [ 'read' => true, 'manage_woocommerce' => true ] ) );
	T::true( Gate::privileged_caps( [ 'edit_others_posts' => true ] ) );
	T::false( Gate::privileged_caps( [ 'read' => true, 'edit_posts' => true ] ) );
	add_filter( 'darban_privileged_caps', function ( $caps ) { $caps[] = 'edit_posts'; return $caps; } );
	T::true( Gate::privileged_caps( [ 'edit_posts' => true ] ), 'extensible' );
} );

test( 'ip: CIDR matching for v4 and v6, edge cases', function () {
	T::true( Ip::in_range( '104.16.5.9', '104.16.0.0/13' ) );
	T::false( Ip::in_range( '104.24.0.1', '104.16.0.0/13' ) );
	T::true( Ip::in_range( '185.143.235.255', '185.143.232.0/22' ) );
	T::false( Ip::in_range( '185.143.236.0', '185.143.232.0/22' ) );
	T::true( Ip::in_range( '2606:4700:10::1', '2606:4700::/32' ) );
	T::false( Ip::in_range( '2606:4701::1', '2606:4700::/32' ) );
	T::false( Ip::in_range( '1.2.3.4', '2606:4700::/32' ), 'family mismatch' );
	T::true( Ip::in_range( '1.2.3.4', '1.2.3.4' ), 'bare address' );
	T::false( Ip::in_range( '1.2.3.4', 'garbage/8' ) );
	T::eq( '2001:db8:1:2::/64', Ip::bucket( '2001:db8:1:2:aaaa:bbbb:cccc:dddd' ) );
	T::eq( '5.6.7.8', Ip::bucket( '5.6.7.8' ) );
} );

test( 'ip: CDN header trusted only from that CDN; spoofed header from elsewhere ignored', function () {
	$_SERVER['REMOTE_ADDR']           = '203.0.113.9';
	$_SERVER['HTTP_CF_CONNECTING_IP'] = '9.9.9.9';
	$GLOBALS['opts']['darban_auth'] = [ 'proxy' => 'cloudflare' ];
	Settings::flush();
	Ip::reset();
	T::eq( '203.0.113.9', Ip::client(), 'not from Cloudflare: header ignored' );

	$_SERVER['REMOTE_ADDR'] = '172.68.1.1';
	Ip::reset();
	T::eq( '9.9.9.9', Ip::client(), 'from Cloudflare: header used' );

	$_SERVER['HTTP_CF_CONNECTING_IP'] = 'not-an-ip';
	Ip::reset();
	T::eq( '172.68.1.1', Ip::client(), 'invalid header falls back' );

	$GLOBALS['opts']['darban_auth'] = [ 'proxy' => 'arvan' ];
	Settings::flush();
	$_SERVER['REMOTE_ADDR']    = '185.143.233.10';
	$_SERVER['HTTP_AR_REAL_IP'] = '5.120.1.2';
	Ip::reset();
	T::eq( '5.120.1.2', Ip::client(), 'Arvan edge' );

	$GLOBALS['opts']['darban_auth'] = [ 'proxy' => 'none' ];
	Settings::flush();
	$_SERVER['REMOTE_ADDR'] = '172.68.1.1';
	Ip::reset();
	T::eq( 'cloudflare', Ip::unconfigured_cdn(), 'Site Health hint' );
	T::eq( '172.68.1.1', Ip::client() );

	$GLOBALS['opts']['darban_auth'] = [ 'proxy' => 'custom', 'proxy_header' => 'X-Forwarded-For', 'proxy_ranges' => '10.0.0.0/8' ];
	Settings::flush();
	$_SERVER['REMOTE_ADDR']          = '10.1.1.1';
	$_SERVER['HTTP_X_FORWARDED_FOR'] = '6.6.6.6, 7.7.7.7';
	Ip::reset();
	T::eq( '7.7.7.7', Ip::client(), 'XFF: the hop the proxy appended, not the client-supplied first value' );
	unset( $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_AR_REAL_IP'], $_SERVER['HTTP_X_FORWARDED_FOR'] );
	Ip::reset();
} );

test( 'otp boxes: square size per device, clamped; auto emits nothing', function () {
	$F = \Darban\Front\Form::class;
	T::eq( [], $F::otp_vars( 0, 0, 12 ) );
	T::eq( [ '--dbn-otp-w' => '58px', '--dbn-otp-h' => 'auto', '--dbn-otp-ar' => '1', '--dbn-otp-fs' => '21px' ], $F::otp_vars( 58, 0, 12 ) );
	$m = $F::otp_vars( 0, 500, 40 );
	T::eq( '96px', $m['--dbn-otp-mw'] );
	T::eq( '35px', $m['--dbn-otp-mfs'] );
	T::eq( '32px', $m['--dbn-otp-gap'] );
	T::false( isset( $m['--dbn-otp-w'] ), 'desktop stays auto' );
	T::eq( '28px', $F::otp_vars( 5, 0, 12 )['--dbn-otp-w'] );

	$clean = Settings::sanitize( [ 'otp_box' => '۳۰۰', 'otp_box_mobile' => '58', 'otp_gap' => -4 ] );
	T::eq( [ 96, 58, 0 ], [ $clean['otp_box'], $clean['otp_box_mobile'], $clean['otp_gap'] ] );
} );
