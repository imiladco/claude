<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * محاسبهٔ قیمت نمایشی محصول.
 *
 * نکته‌هایی که هرکدام یک باگ واقعی بوده‌اند:
 *  - قیمت خامِ get_price() مالیات را نمی‌داند؛ همه‌چیز از
 *    wc_get_price_to_display رد می‌شود تا با خودِ ووکامرس یکی باشد.
 *  - در محصول متغیر، قیمت فعلی و پیشین باید از «یک» گزینه بیایند؛
 *    کمترین قیمت فروش و کمترین قیمت عادی ممکن است مال دو گزینهٔ
 *    متفاوت باشند و درصدی بسازند که هیچ گزینه‌ای ندارد.
 *  - گزینهٔ پنهان یا غیرقابل‌خرید نباید مبنای «شروع از» شود.
 */
final class Price_Calculator {

	public const MODE_MIN   = 'min';
	public const MODE_RANGE = 'range';

	/** بیش از این تعداد گزینه، به مقدار تجمیعی ووکامرس بسنده می‌شود */
	public const MAX_VARIATIONS_SCANNED = 50;

	public static function calculate( \WC_Product $product, string $variable_mode = self::MODE_MIN ): Price_Data {
		$data              = new Price_Data();
		$data->in_stock    = $product->is_in_stock();
		$data->is_variable = $product->is_type( 'variable' );

		if ( $data->is_variable ) {
			self::fill_variable( $data, $product, $variable_mode );
		} else {
			self::fill_simple( $data, $product );
		}

		/**
		 * آخرین فرصت برای تغییر قیمت (مثلاً قیمت منطقه‌ای یا عضویت).
		 *
		 * @param Price_Data  $data
		 * @param \WC_Product $product
		 */
		$filtered = apply_filters( 'tekto_core/product_price/data', $data, $product );

		return $filtered instanceof Price_Data ? $filtered : $data;
	}

	private static function fill_simple( Price_Data $data, \WC_Product $product ): void {
		$active  = $product->get_price();
		$regular = $product->get_regular_price();

		// get_price همان قیمتی است که ووکامرس در سبد حساب می‌کند (با
		// زمان‌بندی فروش ویژه و فیلترهای افزونه‌ها)، پس مبنای «فعلی» است
		$data->current = self::display( $product, '' !== (string) $active ? $active : $regular );

		if ( $product->is_on_sale() ) {
			$data->regular = self::display( $product, $regular );
		}
	}

	private static function fill_variable( Price_Data $data, \WC_Product $product, string $mode ): void {
		if ( self::MODE_RANGE === $mode ) {
			$min = (string) $product->get_variation_price( 'min', true );
			$max = (string) $product->get_variation_price( 'max', true );

			if ( '' !== $min && '' !== $max && (float) $max > (float) $min ) {
				$data->current = $min;
				$data->max     = $max;
				return;
			}
			// همهٔ گزینه‌ها هم‌قیمت‌اند؛ بازه معنا ندارد، مثل حالت کمترین
		}

		$cheapest      = self::cheapest_variation( $product );
		$data->current = $cheapest['price'];
		$data->regular = $cheapest['regular'];
	}

	/** @return array{price:string,regular:string} */
	private static function cheapest_variation( \WC_Product $product ): array {
		$children = $product->get_children();

		if ( count( $children ) > self::MAX_VARIATIONS_SCANNED ) {
			return self::aggregate( $product );
		}

		$best = [ 'price' => '', 'regular' => '' ];

		foreach ( $children as $child_id ) {
			$variation = wc_get_product( $child_id );

			if ( ! $variation instanceof \WC_Product || ! $variation->exists() || ! $variation->is_purchasable() ) {
				continue;
			}

			if ( method_exists( $variation, 'variation_is_visible' ) && ! $variation->variation_is_visible() ) {
				continue;
			}

			$price = self::display( $variation, $variation->get_price() );

			if ( '' !== $price && ( '' === $best['price'] || (float) $price < (float) $best['price'] ) ) {
				$best = [
					'price'   => $price,
					'regular' => $variation->is_on_sale() ? self::display( $variation, $variation->get_regular_price() ) : '',
				];
			}
		}

		return '' === $best['price'] ? self::aggregate( $product ) : $best;
	}

	/** کمترین قیمت تجمیعی ووکامرس، بدون قیمت پیشین (چون مال کدام گزینه؟) */
	private static function aggregate( \WC_Product $product ): array {
		return [
			'price'   => (string) $product->get_variation_price( 'min', true ),
			'regular' => '',
		];
	}

	/** @param mixed $raw */
	private static function display( \WC_Product $product, $raw ): string {
		if ( '' === $raw || null === $raw || ! is_numeric( $raw ) ) {
			return '';
		}

		return (string) wc_get_price_to_display( $product, [ 'price' => $raw ] );
	}
}
