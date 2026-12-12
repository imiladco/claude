<?php
/**
 * تست یکپارچه روی وردپرس واقعی و MySQL/MariaDB واقعی.
 *
 *   DARBAN_WP=/path/to/wordpress php tests/integration/run.php [فیلتر]
 *
 * وردپرس باید نصب شده و به یک دیتابیس MySQL وصل باشد (نه SQLite: تست‌ها
 * دقیقاً رفتار اتمی InnoDB را می‌سنجند). داده‌های تست هر بار پاک می‌شود؛
 * روی سایت واقعی اجرا نکنید.
 */

$dbn_wp = rtrim( (string) ( getenv( 'DARBAN_WP' ) ?: '/tmp/wpm' ), '/' );
if ( ! is_file( $dbn_wp . '/wp-load.php' ) ) {
	fwrite( STDERR, "WordPress not found at {$dbn_wp} (set DARBAN_WP)\n" );
	exit( 2 );
}

$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8898';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '5.6.7.8';
$_SERVER['REQUEST_URI'] = '/';
define( 'WP_USE_THEMES', false );
define( 'WP_DISABLE_FATAL_ERROR_HANDLER', true );
require $dbn_wp . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

if ( ! defined( 'DARBAN_VERSION' ) ) {
	require dirname( __DIR__, 2 ) . '/darban.php';
	\Darban\Plugin::boot();
}
\Darban\Plugin::activate();

if ( ! \Darban\Data\Schema::installed() ) {
	fwrite( STDERR, "Darban tables could not be created\n" );
	exit( 2 );
}
