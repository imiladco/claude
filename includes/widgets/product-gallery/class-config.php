<?php
namespace Tekto_Core\Widgets\Product_Gallery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «گالری محصول».
 */
final class Config {

	public $product_id = 0;
	public $size = 'woocommerce_single';
	public $thumb_size = 'woocommerce_gallery_thumbnail';
	public $variation_images = false;
	public $sync = true;
	/** @var string slide | fade */
	public $transition = 'slide';
	public $speed = 450;
	public $loop = true;
	public $autoplay = false;
	public $interval = 5000;
	public $dynamic_dots = true;
	public $label = '';

	public static function from_settings( array $s ): self {
		$c  = new self();
		$on = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};

		$c->product_id       = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
		$sizes               = [ 'woocommerce_single', 'large', 'medium_large', 'full' ];
		$c->size             = in_array( $s['image_size'] ?? '', $sizes, true ) ? $s['image_size'] : 'woocommerce_single';
		$c->thumb_size       = in_array( $s['thumb_size'] ?? '', [ 'woocommerce_gallery_thumbnail', 'thumbnail', 'medium' ], true ) ? $s['thumb_size'] : 'woocommerce_gallery_thumbnail';
		$c->variation_images = $on( 'variation_images', false );
		$c->sync             = $on( 'variation_sync', true );
		$c->transition       = 'fade' === ( $s['transition'] ?? '' ) ? 'fade' : 'slide';
		$c->speed            = max( 0, min( 2000, (int) ( $s['speed']['size'] ?? $s['speed'] ?? 450 ) ) );
		$c->loop             = $on( 'loop', true );
		$c->autoplay         = $on( 'autoplay', false );
		$c->interval         = max( 1500, min( 20000, (int) round( 1000 * (float) ( $s['interval']['size'] ?? $s['interval'] ?? 5 ) ) ) );
		$c->dynamic_dots     = $on( 'dynamic_dots', true );
		$c->label            = isset( $s['label'] ) && is_scalar( $s['label'] ) && '' !== trim( (string) $s['label'] ) ? trim( (string) $s['label'] ) : __( 'تصاویر محصول', 'tekto-core' );

		return $c;
	}

	/**
	 * تصاویر گالری: تصویر اصلی، گالری محصول و (اختیاری) تصاویر گونه‌ها؛ بدون تکرار.
	 *
	 * @param \WC_Product $product
	 * @return int[]
	 */
	public function images( $product ): array {
		$ids = array_merge( [ (int) $product->get_image_id() ], array_map( 'intval', (array) $product->get_gallery_image_ids() ) );
		if ( $this->variation_images && $product->is_type( 'variable' ) ) {
			foreach ( (array) $product->get_children() as $child ) {
				$v = wc_get_product( $child );
				if ( $v ) {
					$ids[] = (int) $v->get_image_id();
				}
			}
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}
}
