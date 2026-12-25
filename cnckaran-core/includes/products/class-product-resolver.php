<?php
namespace Cnckaran_Core\Products;

use Cnckaran_Core\Integrations\Jet_Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیدا کردن محصولی که ویجت باید نشانش دهد.
 *
 * ترتیب حالت «خودکار» مهم است:
 *   ۱. آیتم جاری Listing جت‌انجین — داخل لیستینگِ صفحهٔ یک محصول،
 *      global $product محصولِ صفحه است نه آیتمِ لیست؛ پس جت‌انجین اول.
 *   ۲. global $product — حلقه‌های ووکامرس و قالب تک‌محصول.
 *   ۳. پست جاری حلقهٔ وردپرس.
 *   ۴. شیء صفحهٔ جاری.
 */
final class Product_Resolver {

	/**
	 * @param int $manual_id شناسهٔ دستی؛ صفر یعنی خودکار
	 * @return \WC_Product|null
	 */
	public static function resolve( int $manual_id = 0 ) {
		if ( $manual_id > 0 ) {
			return self::from_value( $manual_id );
		}

		foreach ( self::auto_candidates() as $candidate ) {
			$product = self::from_value( $candidate );
			if ( $product ) {
				return $product;
			}
		}

		return null;
	}

	/** @return iterable<mixed> نامزدها به‌صورت تنبل، تا کارِ بی‌مورد نشود */
	private static function auto_candidates(): iterable {
		yield Jet_Engine::current_object();

		global $product;
		yield $product;

		yield get_the_ID();
		yield get_queried_object();
	}

	/**
	 * هر نوع ورودی → محصول، یا null.
	 *
	 * @param mixed $value WC_Product، WP_Post، شناسه یا شیء دارای ID
	 * @return \WC_Product|null
	 */
	public static function from_value( $value ) {
		if ( $value instanceof \WC_Product ) {
			return $value;
		}

		if ( $value instanceof \WP_Post ) {
			if ( ! in_array( $value->post_type, [ 'product', 'product_variation' ], true ) ) {
				return null;
			}
			$value = $value->ID;
		}

		if ( is_numeric( $value ) && (int) $value > 0 ) {
			$product = wc_get_product( (int) $value );
			return $product instanceof \WC_Product ? $product : null;
		}

		return null;
	}
}
