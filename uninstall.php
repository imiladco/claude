<?php
/**
 * حذف افزونه: فقط اگر مدیر «پاک کردن داده‌ها هنگام حذف» را روشن کرده باشد.
 * شمارهٔ تأییدشدهٔ کاربران (متای darvazeh_phone) عمداً می‌ماند تا نصب
 * دوباره یا افزونهٔ دیگری بتواند از آن استفاده کند.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-autoloader.php';
\Darvazeh\Autoloader::register( 'Darvazeh', __DIR__ . '/includes' );

if ( \Darvazeh\Auth\Settings::on( 'delete_data' ) ) {
	\Darvazeh\Auth\Settings::uninstall();
}
