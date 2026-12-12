<?php
/** ۰.۶: انتقال از «دروازه»، خروجی/ورودی تنظیمات، سایهٔ دلخواه، اندازه‌های کارت */
use Darban\Auth\Settings;
use Darban\Data\Legacy;
use Darban\Data\Phones;
use Darban\Data\Schema;
use Darban\Front\Form;
use Darban\Sms\Settings as Sms_Settings;

test( 'shadow: any sane box-shadow is accepted and normalised, anything else refused', function () {
	$ok = [
		'0px 0px 20px 0px #FF491A33'                    => '0 0 20px 0 #ff491a33',
		'0 0 20 0 #ff491a33'                            => '0 0 20px 0 #ff491a33',
		'0 2px 8px rgba(0, 0, 0, .06)'                  => '0 2px 8px rgba(0,0,0,.06)',
		'inset 0 1px 0 #fff, 0 4px 12px -2px #00000022' => 'inset 0 1px 0 #fff, 0 4px 12px -2px #00000022',
		'#000 1px 1px'                                  => '1px 1px #000',
		'0 0 .5rem 0 hsl(10 90% 50% / .2)'              => '0 0 .5rem 0 hsl(10 90% 50%/.2)',
		'0 0 20px red'                                  => '0 0 20px red',
		'none'                                          => 'none',
		'  '                                            => '',
		'0 0 20px 0 #ff491a33;'                         => '0 0 20px 0 #ff491a33',
	];
	foreach ( $ok as $in => $out ) {
		T::eq( $out, Settings::shadow( $in ), $in );
	}
	foreach ( [ '1px', '0 0 1px 1px 1px #000', 'url(x) 0 0', '0 0 1px #000; background:red', '0 0 1px expression(alert(1))', '1px 1px #12', 'a,b,c,d' ] as $bad ) {
		T::eq( null, Settings::shadow( $bad ), $bad );
	}
	// هرگز چیزی بیرون از خود سایه نمی‌گذرد
	$clean = Settings::sanitize( [ 'field_shadow' => '0 0 4px #000"></style><script>', 'focus_shadow' => 'custom', 'focus_shadow_css' => '0px 0px 20px 0px #FF491A33' ] );
	T::eq( '', $clean['field_shadow'], 'injection refused, default kept' );
	T::eq( '0 0 20px 0 #ff491a33', $clean['focus_shadow_css'] );
} );

test( 'shadow + layout: settings reach the form as CSS variables', function () {
	settings( [ 'field_shadow' => '0 2px 8px 0 #0000000f', 'focus_shadow' => 'custom', 'focus_shadow_css' => '0 0 20px 0 #ff491a33', 'card_width' => 960, 'pane_ratio' => 50, 'card_height' => 520 ] );
	$html = Form::render( [ 'context' => 'page' ] );
	T::true( false !== strpos( $html, 'dbn-auth--focus-custom' ), 'custom focus class' );
	foreach ( [ '--dbn-field-shadow:0 2px 8px 0 #0000000f', '--dbn-focus-custom:0 0 20px 0 #ff491a33', '--dbn-card-w:960px', '--dbn-pane-w:50%', '--dbn-card-h:520px' ] as $var ) {
		T::true( false !== strpos( $html, esc_attr( $var ) ), $var );
	}
	// فرم‌های جمع‌وجور ابعاد کارت دسکتاپ را نمی‌گیرند
	$compact = Form::render( [ 'context' => 'checkout' ] );
	T::false( false !== strpos( $compact, '--dbn-card-w' ), 'checkout form has no card width' );
	T::true( false !== strpos( $compact, '--dbn-field-shadow' ), 'but keeps field shadow' );

	settings( [] );
	$html = Form::render( [ 'context' => 'page' ] );
	T::false( false !== strpos( $html, '--dbn-field-shadow' ), 'no shadow by default' );
	T::false( false !== strpos( $html, 'focus-custom' ) );
	T::true( false !== strpos( $html, esc_attr( '--dbn-pane-w:43%' ) ), 'default ratio keeps the original 320/744 design' );

	$css = file_get_contents( DARBAN_PATH . 'assets/front/darban.css' );
	T::true( (bool) preg_match( '/box-shadow:\s*var\(--dbn-field-shadow,\s*none\)/', $css ), 'css uses field shadow var' );
} );

test( 'export / import: one JSON for every setting, keys only on request, sanitised on the way in', function () {
	$sms_before     = get_option( Sms_Settings::OPTION );
	$secrets_before = get_option( Sms_Settings::SECRETS );
	wp_set_current_user( 1 );
	try {
		settings( [ 'form_title' => 'ورود به فروشگاه', 'color_primary' => '#123456', 'login_page' => 0, 'card_width' => 900 ] );
		update_option( Sms_Settings::OPTION, [ 'gateway' => 'kavenegar', 'backup' => '', 'failover' => '1', 'gateways' => [ 'kavenegar' => [ 'sender' => '2000' ] ] ], false );
		update_option( Sms_Settings::SECRETS, [ 'kavenegar' => [ 'api_key' => 'SECRET-KEY-123' ] ], false );

		$plain = admin_rest( 'export', [] );
		T::eq( 200, $plain->get_status() );
		$data = $plain->get_data();
		T::eq( 'darban', $data['plugin'] );
		T::eq( 'ورود به فروشگاه', $data['auth']['form_title'] );
		T::eq( 900, $data['auth']['card_width'] );
		T::false( false !== strpos( wp_json_encode( $data ), 'SECRET-KEY-123' ), 'no keys unless asked' );
		T::false( $data['secrets'] );

		$full = admin_rest( 'export', [ 'secrets' => true ] )->get_data();
		T::eq( 'SECRET-KEY-123', $full['sms']['gateways']['kavenegar']['api_key'] ?? '', 'keys on request' );

		// ورود: تغییرها برمی‌گردند، کلید ناشناخته و مقدار ناسالم دور ریخته می‌شود
		settings( [ 'form_title' => 'چیز دیگر', 'color_primary' => '#000000' ] );
		update_option( Sms_Settings::SECRETS, [ 'kavenegar' => [ 'api_key' => 'NEWER-KEY' ] ], false );
		$data['auth']['evil']         = '<script>';
		$data['auth']['color_link']   = 'red;background:url(x)';
		$data['auth']['field_shadow'] = '0 0 1px #000;}</style>';
		$r = admin_rest( 'import', [ 'data' => $data ] );
		T::eq( 200, $r->get_status() );
		Settings::flush();
		T::eq( 'ورود به فروشگاه', Settings::get( 'form_title' ) );
		T::eq( '#123456', Settings::get( 'color_primary' ) );
		T::eq( '#1a9be6', Settings::get( 'color_link' ), 'invalid color keeps current' );
		T::eq( '', Settings::get( 'field_shadow' ) );
		T::false( array_key_exists( 'evil', get_option( Settings::OPTION ) ), 'unknown key dropped' );
		T::eq( 'NEWER-KEY', Sms_Settings::secrets()['kavenegar']['api_key'], 'file without keys leaves keys alone' );
		T::eq( 'kavenegar', Sms_Settings::get()['gateway'] );
		T::true( (bool) array_filter( $r->get_data()['notes'], static fn( $n ) => false !== strpos( $n, 'کلید' ) ), 'note about keys' );

		// فایل با کلید، کلید را می‌نشاند
		admin_rest( 'import', [ 'data' => $full ] );
		T::eq( 'SECRET-KEY-123', Sms_Settings::secrets()['kavenegar']['api_key'] );

		// از سایت دیگر: شناسهٔ برگه و تصویر معنایی ندارد
		$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'ورود' ] );
		settings( [ 'login_page' => $page ] );
		$other                       = $data;
		$other['site']               = 'https://another-shop.example/';
		$other['auth']['login_page'] = 999999;
		$r                           = admin_rest( 'import', [ 'data' => $other ] );
		Settings::flush();
		T::eq( $page, (int) Settings::get( 'login_page' ), 'page id from another site ignored' );
		T::true( (bool) array_filter( $r->get_data()['notes'], static fn( $n ) => false !== strpos( $n, 'سایت دیگری' ) ) );
		wp_delete_post( $page, true );

		T::eq( 400, admin_rest( 'import', [ 'data' => [ 'plugin' => 'other', 'auth' => [] ] ] )->get_status(), 'foreign file' );
		T::eq( 400, admin_rest( 'import', [ 'data' => [ 'plugin' => 'darban', 'format' => 99, 'auth' => [] ] ] )->get_status(), 'newer format' );

		wp_set_current_user( make_user()->ID );
		T::eq( 403, admin_rest( 'export', [ 'secrets' => true ] )->get_status(), 'customers cannot export' );
		T::true( in_array( admin_rest( 'import', [ 'data' => $data ] )->get_status(), [ 401, 403 ], true ), 'customers cannot import' );
	} finally {
		update_option( Sms_Settings::OPTION, $sms_before, false );
		update_option( Sms_Settings::SECRETS, $secrets_before, false );
		wp_set_current_user( 0 );
	}
} );

test( 'legacy: data saved under the old name (darvazeh) moves to darban on update', function () {
	global $wpdb;
	$sms_before     = get_option( Sms_Settings::OPTION );
	$secrets_before = get_option( Sms_Settings::SECRETS );
	$old_phones     = $wpdb->base_prefix . 'darvazeh_phones';
	$old_log        = $wpdb->prefix . 'darvazeh_sms_log';
	try {
		// وضعیت سایتی که ۰٫۴ را داشت و تازه به‌روز شده
		delete_option( Settings::OPTION );
		delete_option( Sms_Settings::OPTION );
		delete_option( Sms_Settings::SECRETS );
		delete_option( Legacy::DONE );
		Settings::flush();
		update_option( 'darvazeh_auth', array_merge( Settings::defaults(), [ 'form_title' => 'عنوان قدیمی', 'color_primary' => '#abcdef' ] ), false );
		update_option( 'darvazeh_sms', [ 'gateway' => 'kavenegar', 'backup' => '', 'failover' => '1', 'gateways' => [] ], false );
		update_option( 'darvazeh_secrets', [ 'kavenegar' => [ 'api_key' => 'OLD-KEY' ] ], false );

		$user = make_user();
		update_user_meta( $user->ID, 'darvazeh_phone', '+989121110000' );
		update_user_meta( $user->ID, 'darvazeh_terms', [ 'version' => '1', 'at' => 1 ] );
		$wpdb->query( "CREATE TABLE {$old_phones} LIKE " . Schema::phones() ); // phpcs:ignore
		$wpdb->insert( $old_phones, [ 'user_id' => $user->ID, 'phone' => '+989121110000', 'verified_at' => 100, 'source' => 'otp' ] );
		$wpdb->query( "CREATE TABLE {$old_log} LIKE " . Schema::log() ); // phpcs:ignore
		$wpdb->insert( $old_log, [ 'created_at' => 5, 'event' => 'login_otp', 'status' => 'sent', 'subject' => str_repeat( "\0", 16 ) ] );

		$post = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'el', 'post_content' => '<!-- wp:darvazeh/login {"title":"x"} /--> [darvazeh]' ] );
		update_post_meta( $post, '_elementor_data', wp_slash( '[{"elType":"widget","widgetType":"darvazeh-login","settings":{}}]' ) );
		update_post_meta( $post, '_elementor_css', [ 'x' ] );

		Legacy::maybe();
		Settings::flush();

		T::eq( 'عنوان قدیمی', Settings::get( 'form_title' ), 'settings back' );
		T::eq( '#abcdef', Settings::get( 'color_primary' ) );
		T::eq( 'kavenegar', Sms_Settings::get()['gateway'] );
		T::eq( 'OLD-KEY', Sms_Settings::secrets()['kavenegar']['api_key'], 'gateway key back' );
		wp_cache_flush();
		T::eq( '+989121110000', get_user_meta( $user->ID, 'darban_phone', true ), 'user meta renamed' );
		T::eq( '', get_user_meta( $user->ID, 'darvazeh_phone', true ) );
		T::eq( $user->ID, Phones::user( '+989121110000' ), 'verified phone table moved' );
		T::eq( '', (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_phones ) ), 'old phones table gone' );
		T::eq( 1, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::log() . ' WHERE created_at = 5' ), 'sms log moved' ); // phpcs:ignore
		T::true( false !== strpos( (string) get_post_meta( $post, '_elementor_data', true ), '"widgetType":"darban-login"' ), 'elementor widget renamed' );
		T::eq( '', get_post_meta( $post, '_elementor_css', true ), 'elementor css regenerated' );
		T::true( false !== strpos( get_post_field( 'post_content', $post ), '<!-- wp:darban/login' ), 'block renamed' );
		T::true( shortcode_exists( 'darvazeh' ), 'old shortcode still works' );
		T::true( (bool) get_option( Legacy::DONE ), 'runs once' );

		// اجرای دوباره چیزی را خراب نمی‌کند و تنظیمات تازهٔ مدیر را بازنویسی نمی‌کند
		settings( [ 'form_title' => 'تازه' ] );
		delete_option( Legacy::DONE );
		Legacy::maybe();
		Settings::flush();
		T::eq( 'تازه', Settings::get( 'form_title' ), 'automatic run never overwrites newer settings' );

		// بازیابی دستی از پیشخوان همان قبلی را برمی‌گرداند
		wp_set_current_user( 1 );
		T::true( Legacy::available() );
		T::eq( 200, admin_rest( 'legacy', [] )->get_status() );
		Settings::flush();
		T::eq( 'عنوان قدیمی', Settings::get( 'form_title' ), 'manual restore' );
		wp_delete_post( $post, true );
	} finally {
		$wpdb->query( "DROP TABLE IF EXISTS {$old_phones}, {$old_log}" ); // phpcs:ignore
		foreach ( [ 'auth', 'sms', 'secrets' ] as $name ) {
			delete_option( 'darvazeh_' . $name );
		}
		update_option( Sms_Settings::OPTION, $sms_before, false );
		update_option( Sms_Settings::SECRETS, $secrets_before, false );
		update_option( Legacy::DONE, time() );
		wp_set_current_user( 0 );
	}
} );

test( 'four-digit codes: sent, typed and verified as 4 digits, with at most 3 guesses', function () {
	settings( [ 'otp_length' => 4, 'otp_tries' => 5 ] );
	T::eq( 4, \Darban\Auth\Policy::get( 'length' ) );
	T::eq( 3, \Darban\Auth\Policy::get( 'tries' ), 'tries capped for 4 digits' );
	$step = \Darban\Auth\Flow::start( '09121234567' );
	T::eq( 4, $step['length'] );
	$code = last_code();
	T::eq( 4, strlen( $code ), 'sms code has 4 digits' );
	T::true( false !== strpos( Form::render( [ 'context' => 'page' ] ), esc_attr( '"len":4' ) ), 'form knows the length' );
	T::step( \Darban\Auth\Flow::verify( '09121234567', $code ), 'done', 'verified' );

	settings( [ 'otp_length' => 5, 'otp_tries' => 5 ] );
	T::eq( 5, \Darban\Auth\Policy::get( 'tries' ), 'no cap for longer codes' );
	T::eq( 4, Settings::sanitize( [ 'otp_length' => 3 ] )['otp_length'], 'never below 4' );
} );
