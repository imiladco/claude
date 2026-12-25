<?php
/**
 * Plugin Name:       CNC Karan Core
 * Description:       ویجت‌های اختصاصی المنتور برای سایت سی‌ان‌سی کاران، سازگار با ووکامرس.
 * Version:           0.1.0
 * Author:            CNC Karan
 * Text Domain:       cnckaran-core
 * Domain Path:       /languages
 * Requires PHP:      7.4
 * Requires at least: 6.0
 * Requires Plugins:  elementor
 * Elementor tested up to: 4.3
 * WC tested up to:   11.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CNCKARAN_CORE_VERSION', '0.1.0' );
define( 'CNCKARAN_CORE_FILE', __FILE__ );
define( 'CNCKARAN_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CNCKARAN_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once CNCKARAN_CORE_PATH . 'includes/class-autoloader.php';
\Cnckaran_Core\Autoloader::register( 'Cnckaran_Core', CNCKARAN_CORE_PATH . 'includes' );

// سازگاری با جدول سفارش‌های ووکامرس (HPOS). افزونه با سفارش‌ها کاری ندارد،
// ولی بدون این اعلام، ووکامرس آن را «ناسازگار» نشان می‌دهد.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CNCKARAN_CORE_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', [ \Cnckaran_Core\Plugin::class, 'boot' ] );
