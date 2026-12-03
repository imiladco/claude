<?php
/**
 * Plugin Name:       Tekto Core
 * Description:       ویجت‌های اختصاصی المنتور تکتو، سازگار با ووکامرس و جت‌انجین.
 * Version:           0.45.10
 * Author:            Tekto
 * Text Domain:       tekto-core
 * Domain Path:       /languages
 * Requires PHP:      7.4
 * Requires at least: 6.0
 * Requires Plugins:  elementor
 * Elementor tested up to: 3.30
 * WC tested up to:   10.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TEKTO_CORE_VERSION', '0.45.10' );
define( 'TEKTO_CORE_FILE', __FILE__ );
define( 'TEKTO_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'TEKTO_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once TEKTO_CORE_PATH . 'includes/class-autoloader.php';
\Tekto_Core\Autoloader::register( 'Tekto_Core', TEKTO_CORE_PATH . 'includes' );

// سازگاری با جدول سفارش‌های ووکامرس (HPOS). افزونه با سفارش‌ها کاری ندارد،
// ولی بدون این اعلام، ووکامرس آن را «ناسازگار» نشان می‌دهد.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TEKTO_CORE_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', [ \Tekto_Core\Plugin::class, 'boot' ] );
