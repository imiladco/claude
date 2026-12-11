<?php
/**
 * تست یکپارچه روی وردپرس واقعی و MySQL/MariaDB واقعی.
 *
 *   DARVAZEH_WP=/path/to/wordpress php tests/integration/run.php [فیلتر]
 *
 * وردپرس باید نصب شده و به یک دیتابیس MySQL وصل باشد (نه SQLite: تست‌ها
 * دقیقاً رفتار اتمی InnoDB را می‌سنجند). داده‌های تست هر بار پاک می‌شود؛
 * روی سایت واقعی اجرا نکنید.
 */

$dvz_wp = rtrim( (string) ( getenv( 'DARVAZEH_WP' ) ?: '/tmp/wpm' ), '/' );
if ( ! is_file( $dvz_wp . '/wp-load.php' ) ) {
	fwrite( STDERR, "WordPress not found at {$dvz_wp} (set DARVAZEH_WP)\n" );
	exit( 2 );
}

$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8898';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '5.6.7.8';
$_SERVER['REQUEST_URI'] = '/';
define( 'WP_USE_THEMES', false );
define( 'WP_DISABLE_FATAL_ERROR_HANDLER', true );
require $dvz_wp . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

if ( ! defined( 'DARVAZEH_VERSION' ) ) {
	require dirname( __DIR__, 2 ) . '/darvazeh.php';
	\Darvazeh\Plugin::boot();
}
\Darvazeh\Plugin::activate();

if ( ! \Darvazeh\Data\Schema::installed() ) {
	fwrite( STDERR, "Darvazeh tables could not be created\n" );
	exit( 2 );
}
