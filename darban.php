<?php
/**
 * Plugin Name:       دربان — ورود با پیامک
 * Plugin URI:        https://github.com/imiladco/claude/tree/darban
 * Description:       ورود، ثبت‌نام و بازیابی رمز با کد پیامکی؛ سازگار با سامانه‌های پیامکی ایرانی، امن در برابر پیامک‌پمپاژ و تصاحب حساب.
 * Version:           0.6.0
 * Author:            Tekto
 * Text Domain:       darban
 * Domain Path:       /languages
 * Requires PHP:      8.1
 * Requires at least: 6.2
 * License:           GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DARBAN_VERSION', '0.6.0' );
define( 'DARBAN_FILE', __FILE__ );
define( 'DARBAN_PATH', plugin_dir_path( __FILE__ ) );
define( 'DARBAN_URL', plugin_dir_url( __FILE__ ) );
define( 'DARBAN_MIN_PHP', '8.1' );

/*
 * PHP 8.1 اجباری است: نسخه‌های قدیمی‌تر دیگر وصلهٔ امنیتی نمی‌گیرند. وردپرس
 * از سرآیند Requires PHP نصب را رد می‌کند، ولی فایلی که دستی کپی شده باشد
 * هم نباید سایت را از کار بیندازد؛ پس فقط پیام می‌دهد و بارگذاری نمی‌شود.
 */
if ( version_compare( PHP_VERSION, DARBAN_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					esc_html(
						sprintf(
							/* translators: 1: required PHP, 2: current PHP */
							__( 'دربان به PHP %1$s یا بالاتر نیاز دارد؛ نسخهٔ فعلی %2$s است. از میزبان بخواهید PHP را به‌روز کند.', 'darban' ),
							DARBAN_MIN_PHP,
							PHP_VERSION
						)
					)
				);
			}
		}
	);
	return;
}

require_once DARBAN_PATH . 'includes/class-autoloader.php';
\Darban\Autoloader::register( 'Darban', DARBAN_PATH . 'includes' );

register_activation_hook( __FILE__, [ \Darban\Plugin::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ \Darban\Plugin::class, 'deactivate' ] );
add_action( 'plugins_loaded', [ \Darban\Plugin::class, 'boot' ] );
