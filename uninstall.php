<?php
/**
 * حذف افزونه: فقط اگر مدیر «پاک کردن داده‌ها هنگام حذف» را روشن کرده باشد.
 *
 * جدول‌ها و گزینه‌ها در همهٔ سایت‌های شبکه پاک می‌شوند. اگر «شمارهٔ
 * تأییدشدهٔ کاربران بماند» روشن باشد، متای darvazeh_phone روی کاربران
 * می‌ماند تا نصب دوباره حساب تکراری نسازد؛ وگرنه آن هم پاک می‌شود.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	return;
}

require_once __DIR__ . '/includes/class-autoloader.php';
\Darvazeh\Autoloader::register( 'Darvazeh', __DIR__ . '/includes' );

if ( ! \Darvazeh\Auth\Settings::on( 'delete_data' ) ) {
	return;
}

global $wpdb;
$darvazeh_keep = \Darvazeh\Auth\Settings::on( 'keep_phones' );
$darvazeh_ids  = is_multisite() ? get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) : [ 0 ];

foreach ( $darvazeh_ids as $darvazeh_id ) {
	if ( $darvazeh_id ) {
		switch_to_blog( (int) $darvazeh_id );
	}
	foreach ( [ \Darvazeh\Auth\Settings::OPTION, \Darvazeh\Sms\Settings::OPTION, \Darvazeh\Sms\Settings::SECRETS, \Darvazeh\Support\Ip::ARVAN_OPTION, 'darvazeh_sms_log', 'darvazeh_sms_stats' ] as $darvazeh_option ) {
		delete_option( $darvazeh_option );
	}
	wp_clear_scheduled_hook( 'darvazeh_weekly' );
	if ( $darvazeh_id ) {
		restore_current_blog();
	}
}

\Darvazeh\Data\Schema::drop_all();

$darvazeh_meta = [ 'darvazeh_no_password', 'darvazeh_terms' ];
if ( ! $darvazeh_keep ) {
	$darvazeh_meta[] = \Darvazeh\Data\Phones::META;
}
foreach ( $darvazeh_meta as $darvazeh_key ) {
	delete_metadata( 'user', 0, $darvazeh_key, '', true );
}
