<?php
/**
 * Plugin Name: Tekto Core
 * Description: Custom Elementor widgets by Tekto.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: tekto-core
 * Elementor tested up to: 3.25
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TEKTO_CORE_VERSION', '0.1.0' );
define( 'TEKTO_CORE_FILE', __FILE__ );
define( 'TEKTO_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'TEKTO_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once TEKTO_CORE_PATH . 'includes/class-plugin.php';

\Tekto_Core\Plugin::instance();
