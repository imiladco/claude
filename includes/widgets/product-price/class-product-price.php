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
		return [ 'tekto-product-price' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-price' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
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
	}
}
