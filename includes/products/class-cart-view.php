<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سبد ووکامرس ← دادهٔ نمایش صفحهٔ سبد: سطرها (نام، تصویر، گونه، قیمت واحد
 * و قبل از تخفیف، تعداد و محدودیت‌ها، ناموجودی) و جمع‌ها.
 *
 * همان فرمول‌های cart-page.js روی پاسخ Store API، تا خروجی سرور و به‌روزرسانی
 * زنده هرگز با هم فرق نکنند:
 *   مجموع قیمت کالاها = Σ قیمت پیش از تخفیف × تعداد
 *   سود شما            = Σ (پیش از تخفیف − قیمت) × تعداد + تخفیف کوپن
 *   مجموع سبد          = جمع نهایی ووکامرس (با ارسال/کارمزد/مالیات اگر هست)
 */
final class Cart_View {

	/**
	 * @return array{lines:array,totals:array}
	 */
	public static function build( $cart ): array {
		$lines  = [];
		$totals = [ 'count' => 0, 'regular' => 0.0, 'items' => 0.0, 'coupon' => 0.0, 'shipping' => null, 'fees' => 0.0, 'total' => 0.0, 'savings' => 0.0, 'errors' => 0 ];
		if ( ! $cart || ! method_exists( $cart, 'get_cart' ) ) {
			return [ 'lines' => $lines, 'totals' => $totals ];
		}
		$incl = function_exists( 'wc_tax_enabled' ) && wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_cart' );

		foreach ( (array) $cart->get_cart() as $key => $item ) {
			$product = $item['data'] ?? null;
			if ( ! $product || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
				continue;
			}
			$qty     = max( 0, (int) ( $item['quantity'] ?? 0 ) );
			$price   = (float) wc_get_price_to_display( $product );
			$regular = (string) $product->get_regular_price();
			$regular = '' !== $regular ? (float) wc_get_price_to_display( $product, [ 'price' => $regular ] ) : $price;
			$regular = max( $regular, $price );
			$min     = max( 1, (int) $product->get_min_purchase_quantity() );
			$max     = (int) $product->get_max_purchase_quantity();
			$error   = '';
			if ( ! $product->is_in_stock() ) {
				$error = __( 'ناموجود شد؛ برای ثبت سفارش از سبد حذفش کنید.', 'tekto-core' );
			} elseif ( $max > 0 && $qty > $max ) {
				/* translators: %s: max quantity */
				$error = sprintf( __( 'فقط %s عدد موجود است.', 'tekto-core' ), (string) $max );
			} elseif ( ! $product->is_purchasable() ) {
				$error = __( 'این کالا قابل خرید نیست.', 'tekto-core' );
			}

			$variation = [];
			$raw       = [];
			foreach ( (array) ( $item['variation'] ?? [] ) as $name => $value ) {
				$name  = (string) $name;
				$value = (string) $value;
				if ( '' === $value ) {
					continue;
				}
				$tax          = 0 === strpos( $name, 'attribute_' ) ? substr( $name, 10 ) : $name;
				$raw[]        = [ 'attribute' => $tax, 'value' => $value ];
				$label        = $value;
				if ( taxonomy_exists( $tax ) ) {
					$term  = get_term_by( 'slug', $value, $tax );
					$label = $term && ! is_wp_error( $term ) ? (string) $term->name : $value;
				}
				$variation[] = [ 'label' => (string) wc_attribute_label( $tax, $product ), 'value' => $label ];
			}

			$parent = method_exists( $product, 'get_parent_id' ) && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : null;
			$lines[] = [
				'key'       => (string) $key,
				'id'        => (int) $product->get_id(),
				'name'      => $parent ? (string) $parent->get_name() : (string) $product->get_name(),
				'url'       => (string) ( $product->is_visible() || ( $parent && $parent->is_visible() ) ? $product->get_permalink() : '' ),
				'image'     => (int) ( $product->get_image_id() ?: ( $parent ? $parent->get_image_id() : 0 ) ),
				'variation' => $variation,
				'raw'       => $raw,
				'qty'       => $qty,
				'min'       => $min,
				'max'       => $max > 0 ? $max : 0,
				'step'      => 1,
				'price'     => $price,
				'regular'   => $regular,
				'error'     => $error,
			];
			$totals['count']   += $qty;
			$totals['regular'] += $regular * $qty;
			$totals['items']   += $price * $qty;
			$totals['errors']  += '' !== $error ? 1 : 0;
		}

		$num = static function ( string $m ) use ( $cart ): float {
			return method_exists( $cart, $m ) ? (float) $cart->$m() : 0.0;
		};
		$totals['coupon'] = $num( 'get_discount_total' ) + ( $incl ? $num( 'get_discount_tax' ) : 0 );
		if ( method_exists( $cart, 'needs_shipping' ) && $cart->needs_shipping() && method_exists( $cart, 'show_shipping' ) && $cart->show_shipping() ) {
			$totals['shipping'] = $num( 'get_shipping_total' ) + ( $incl ? $num( 'get_shipping_tax' ) : 0 );
		}
		$totals['fees']    = $num( 'get_fee_total' ) + ( $incl ? $num( 'get_fee_tax' ) : 0 );
		$totals['total']   = method_exists( $cart, 'get_total' ) ? (float) $cart->get_total( 'edit' ) : $totals['items'];
		$totals['savings'] = max( 0, $totals['regular'] - $totals['items'] ) + $totals['coupon'];

		return [ 'lines' => $lines, 'totals' => $totals ];
	}

	/** نمونهٔ ویرایشگر (از طرح) */
	public static function sample(): array {
		$line = static function ( $key ) {
			return [ 'key' => $key, 'id' => 0, 'name' => __( 'مولتی‌متر دیجیتال حرفه‌ای UNI-T', 'tekto-core' ), 'url' => '', 'image' => 0, 'variation' => [ [ 'label' => __( 'رنگ', 'tekto-core' ), 'value' => __( 'قرمز', 'tekto-core' ) ] ], 'raw' => [], 'qty' => 1, 'min' => 1, 'max' => 0, 'step' => 1, 'price' => 2224000.0, 'regular' => 2458000.0, 'error' => '' ];
		};

		return [
			'lines'  => [ $line( 's1' ), $line( 's2' ) ],
			'totals' => [ 'count' => 2, 'regular' => 4916000.0, 'items' => 4448000.0, 'coupon' => 0.0, 'shipping' => null, 'fees' => 0.0, 'total' => 4448000.0, 'savings' => 468000.0, 'errors' => 0 ],
		];
	}
}
