<?php
/**
 * حذف افزونه: فقط اگر مدیر «پاک کردن داده‌ها هنگام حذف» را روشن کرده باشد.
 *
 * جدول‌ها و گزینه‌ها در همهٔ سایت‌های شبکه پاک می‌شوند. اگر «شمارهٔ
 * تأییدشدهٔ کاربران بماند» روشن باشد، متای darban_phone روی کاربران
 * می‌ماند تا نصب دوباره حساب تکراری نسازد؛ وگرنه آن هم پاک می‌شود.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	return;
}

require_once __DIR__ . '/includes/class-autoloader.php';
\Darban\Autoloader::register( 'Darban', __DIR__ . '/includes' );

if ( ! \Darban\Auth\Settings::on( 'delete_data' ) ) {
	return;
}

global $wpdb;
$darban_keep = \Darban\Auth\Settings::on( 'keep_phones' );
$darban_ids  = is_multisite() ? get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) : [ 0 ];

foreach ( $darban_ids as $darban_id ) {
	if ( $darban_id ) {
		switch_to_blog( (int) $darban_id );
	}
	foreach ( [ \Darban\Auth\Settings::OPTION, \Darban\Sms\Settings::OPTION, \Darban\Sms\Settings::SECRETS, \Darban\Support\Ip::ARVAN_OPTION, 'darban_sms_log', 'darban_sms_stats', \Darban\Data\Legacy::DONE ] as $darban_option ) {
		delete_option( $darban_option );
	}
	// باقی‌ماندهٔ نام قبلی افزونه
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'darvazeh\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_clear_scheduled_hook( 'darban_weekly' );
	if ( $darban_id ) {
		restore_current_blog();
	}
}

\Darban\Data\Schema::drop_all();

$darban_meta = [ 'darban_no_password', 'darban_terms' ];
if ( ! $darban_keep ) {
	$darban_meta[] = \Darban\Data\Phones::META;
}
foreach ( $darban_meta as $darban_key ) {
	delete_metadata( 'user', 0, $darban_key, '', true );
}
