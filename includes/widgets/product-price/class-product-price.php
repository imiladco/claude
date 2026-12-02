<?php
namespace Tekto_Core\Widgets\Product_Price;

use Tekto_Core\Products\Price_Calculator;
use Tekto_Core\Products\Price_Data;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «قیمت محصول».
 *
 * این کلاس فقط سیم‌کشی است:
 *   تنظیمات → Config → Product_Resolver → Price_Calculator → Renderer
 * و هر حلقه جدا تست می‌شود.
 */
class Product_Price extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-product-price';
	}

	public function get_title(): string {
		return esc_html__( 'قیمت محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-price';
	}

	public function get_keywords(): array {
		return [ 'price', 'product', 'sale', 'discount', 'woocommerce', 'jetengine', 'قیمت', 'تخفیف', 'محصول', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-price' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-price' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	/**
	 * المنتور رندر چند ویجت را در یک درخواست ایجکسِ مشترک می‌فرستد؛ یک
	 * خطای PHP اینجا پاسخ همه را خراب می‌کند و همهٔ ویجت‌های صفحه روی
	 * لودینگ می‌مانند. پس هیچ خطایی از این ویجت بیرون نمی‌رود.
	 */
	protected function render(): void {
		try {
			$this->render_price();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product price: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش قیمت؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_price(): void {
		$config  = Config::from_settings( $this->get_settings_for_display() );
		$product = Product_Resolver::resolve( $config->product_id );

		if ( $product ) {
			$price      = Price_Calculator::calculate( $product, $config->variable_mode );
			$product_id = $product->get_id();
		} else {
			$price      = null;
			$product_id = 0;
		}

		// در ویرایشگر، بدون محصول هم چیزی برای استایل‌دادن لازم است
		if ( ( null === $price || ! $price->has_price() ) && $this->is_edit_mode() ) {
			$this->editor_notice( $product ? __( 'این محصول قیمت ندارد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) : __( 'محصولی پیدا نشد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
			$price      = Price_Data::sample();
			$product_id = 0;
		}

		echo ( new Renderer( $config ) )->render( $price, $product_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes every value.

		// وضعیت مشترک محصول (هماهنگی با ویژگی‌ها، سبد، تایمر و تصویر)؛ فقط صفحهٔ همان محصول
		if ( $product && $config->live_variation && \Tekto_Core\Products\Product_State::is_page_product( $product_id, $this->is_edit_mode() ) ) {
			echo \Tekto_Core\Products\Product_State::script( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with hex-escaped tags.
		}
	}
}
