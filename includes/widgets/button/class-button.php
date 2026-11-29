<?php
namespace Tekto_Core\Widgets\Button;

use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «دکمه»: لینک یا افزودن محصول به سبد (با محصولِ آیتم لیستینگ
 * جت‌انجین یا محصول صفحه).
 *
 *   تنظیمات → Config → Action → Renderer
 */
class Button extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-button';
	}

	public function get_title(): string {
		return esc_html__( 'دکمه', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-button';
	}

	public function get_keywords(): array {
		return [ 'button', 'link', 'cta', 'cart', 'add to cart', 'دکمه', 'لینک', 'سبد', 'خرید', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-button' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$this->render_button();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core button: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش دکمه؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_button(): void {
		$config  = Config::from_settings( $this->get_settings_for_display() );
		$product = null;

		if ( Config::ACTION_CART === $config->action ) {
			$product = function_exists( 'wc_get_product' ) ? Product_Resolver::resolve( $config->product_id ) : null;

			if ( ! $product ) {
				$this->editor_notice(
					function_exists( 'wc_get_product' )
						? __( 'محصولی پیدا نشد؛ دکمه روی صفحه یا آیتم لیستینگ محصول کار می‌کند.', 'tekto-core' )
						: __( 'افزودن به سبد به ووکامرس نیاز دارد.', 'tekto-core' )
				);

				if ( ! $this->is_edit_mode() ) {
					return;
				}
			}
		}

		$action = Action::build( $config, ( Config::ACTION_LINK === $config->action ? $this->link_attrs( 'tk_link', $config->link ) : [] ), $product );

		if ( ! $action ) {
			return;
		}

		if ( $action->needs_cart_script && wp_script_is( 'wc-add-to-cart', 'registered' ) ) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}

		echo Renderer::render( $config, $action, $this->icon_html( $config ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; icon HTML comes from Elementor or a static SVG.
	}

	private function icon_html( Config $config ): string {
		return Icons::inner( $config->icon_type, $config->icon, 'store' );
	}
}
