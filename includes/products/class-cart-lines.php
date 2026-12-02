<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سطرهای سبد خرید یک محصول (برای اینکه ویجت «افزودن به سبد» از همان اول
 * بداند این کالا/گونه در سبد هست و چندتا) و نشانی‌های Store API ووکامرس.
 *
 * سبد فقط با Store API رسمی ووکامرس (wc/store/v1) تغییر می‌کند؛ همان API که
 * سبد و تسویهٔ بلوکی خود ووکامرس با آن کار می‌کنند: گونه‌ها، محدودیت تعداد،
 * موجودی، کوپن و افزونه‌ها همه همان‌جا رعایت می‌شوند.
 */
final class Cart_Lines {

	/**
	 * @return array<int,array{key:string,id:int,qty:int,attrs:array<string,string>}>
	 */
	public static function for_product( int $product_id ): array {
		$cart = function_exists( 'WC' ) && WC() && isset( WC()->cart ) ? WC()->cart : null;
		if ( ! $cart || ! method_exists( $cart, 'get_cart' ) ) {
			return [];
		}
		$out = [];
		foreach ( (array) $cart->get_cart() as $key => $item ) {
			if ( (int) ( $item['product_id'] ?? 0 ) !== $product_id ) {
				continue;
			}
			$attrs = [];
			foreach ( (array) ( $item['variation'] ?? [] ) as $name => $value ) {
				$attrs[ Product_State::field( (string) $name ) ] = (string) $value;
			}
			$out[] = [
				'key'   => (string) $key,
				'id'    => (int) ( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $product_id ),
				'qty'   => (int) ( $item['quantity'] ?? 0 ),
				'attrs' => (object) $attrs,
			];
		}

		return $out;
	}

	/** نشانی‌ها و nonce مشترک (یک بار در صفحه کافی است ولی تکرارش بی‌خطر است) */
	public static function endpoints(): array {
		return [
			'api'      => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
			'nonce'    => wp_create_nonce( 'wc_store_api' ),
			'cart'     => function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : '',
			'checkout' => function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : '',
		];
	}
}
