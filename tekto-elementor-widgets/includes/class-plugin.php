<?php
namespace Tekto_EW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', [ $this, 'init' ] );
	}

	public function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', [ $this, 'missing_elementor_notice' ] );
			return;
		}

		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_assets' ] );
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'tekto',
			[
				'title' => esc_html__( 'Tekto', 'tekto-ew' ),
				'icon'  => 'eicon-apps',
			]
		);
	}

	public function register_assets() {
		wp_register_style(
			'tekto-ew-style',
			TEKTO_EW_URL . 'assets/css/tekto.css',
			[],
			TEKTO_EW_VERSION
		);
	}

	public function register_widgets( $widgets_manager ) {
		require_once TEKTO_EW_PATH . 'widgets/class-example-widget.php';
		$widgets_manager->register( new Widgets\Example_Widget() );
	}

	public function missing_elementor_notice() {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Tekto Elementor Widgets requires Elementor to be installed and active.', 'tekto-ew' ) . '</p></div>';
	}
}
