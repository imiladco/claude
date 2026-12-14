<?php
namespace Tekto_Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نقطهٔ شروع افزونه. فقط سیم‌کشی می‌کند؛ منطق در کلاس‌های تخصصی است.
 */
final class Plugin {

	/** @var self|null */
	private static $instance = null;

	/** @var string[] */
	private $errors = [];

	public static function boot(): void {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
	}

	public static function instance(): ?self {
		return self::$instance;
	}

	private function __construct() {
		// ترجمه روی init؛ زودتر از آن، وردپرس ۶.۷+ نوتیس just-in-time می‌دهد
		add_action( 'init', [ $this, 'load_textdomain' ] );

		$this->errors = Requirements::core_errors();

		if ( $this->errors ) {
			add_action( 'admin_notices', [ $this, 'render_errors' ] );
			return;
		}

		( new Assets() )->hook();
		( new Widgets_Manager() )->hook();
		Widgets\Product_Slider\Rest::hook();
		Widgets\Product_Slider\Listing_Styles::hook();
		Integrations\Loop_Filter::hook();
		Integrations\List_Source::hook();
		Integrations\List_Search::hook();
		Integrations\Term_Facets::hook();
		Integrations\List_Price::hook();
		Integrations\List_Flags::hook();
		Integrations\List_Sort::hook();
		Reviews\Rest::hook();

		if ( Requirements::has( 'woocommerce' ) ) {
			Products\Sale_Deadline::hook();
			Products\Product_State::hook();
			Products\Visual_Attributes::hook();
			Products\Wishlist::hook();
			Suggest\Finder::hook();
			Suggest\Box::hook();
			Suggest\Meta_Box::hook();
			Checkout\Flow::hook();
			Checkout\Flow::set_fragments( [ Widgets\Checkout\Renderer::class, 'fragments' ] );
			Checkout\Result::hook();
			Header\Search::hook();
			Account\Skin::hook();
		}
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( 'tekto-core', false, dirname( plugin_basename( TEKTO_CORE_FILE ) ) . '/languages' );
	}

	public function render_errors(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		foreach ( $this->errors as $error ) {
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $error ) );
		}
	}
}
