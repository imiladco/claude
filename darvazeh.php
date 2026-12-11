<?php
/**
 * Plugin Name:       دروازه — ورود با پیامک
 * Plugin URI:        https://github.com/imiladco/claude/tree/darvazeh
 * Description:       ورود، ثبت‌نام و بازیابی رمز با کد پیامکی؛ سازگار با سامانه‌های پیامکی ایرانی، بدون جدول اضافه در دیتابیس.
 * Version:           0.1.0
 * Author:            Tekto
 * Text Domain:       darvazeh
 * Domain Path:       /languages
 * Requires PHP:      7.4
 * Requires at least: 6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DARVAZEH_VERSION', '0.1.0' );
define( 'DARVAZEH_FILE', __FILE__ );
define( 'DARVAZEH_PATH', plugin_dir_path( __FILE__ ) );
define( 'DARVAZEH_URL', plugin_dir_url( __FILE__ ) );

require_once DARVAZEH_PATH . 'includes/class-autoloader.php';
\Darvazeh\Autoloader::register( 'Darvazeh', DARVAZEH_PATH . 'includes' );

add_action( 'plugins_loaded', [ \Darvazeh\Plugin::class, 'boot' ] );
