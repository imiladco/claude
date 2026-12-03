<?php
namespace Tekto_Core\Checkout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * یکدست کردن ورودی‌های فارسی پیش از اعتبارسنجی ووکامرس: ارقام فارسی/عربی،
 * شمارهٔ موبایل ایران در هر شکل رایج، کد پستی با خط تیره یا فاصله.
 */
final class Normalize {

	public static function digits( string $s ): string {
		return strtr( $s, [
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		] );
	}

	/** «+98 912 345 6789» / «۰۰۹۸۹۱۲…» / «912…» ← «09123456789»؛ شکل ناشناخته فقط ارقام لاتین می‌شود */
	public static function mobile( string $s ): string {
		$s     = trim( self::digits( $s ) );
		$plain = preg_replace( '/[\s\-\(\)\.]/', '', $s );
		if ( preg_match( '/^(?:\+98|0098|98)?0?(9\d{9})$/', (string) $plain, $m ) ) {
			return '0' . $m[1];
		}

		return $s;
	}

	public static function is_mobile( string $s ): bool {
		return (bool) preg_match( '/^09\d{9}$/', $s );
	}

	public static function postcode( string $s ): string {
		return (string) preg_replace( '/[\s\-]/', '', trim( self::digits( $s ) ) );
	}

	public static function is_postcode( string $s ): bool {
		return (bool) preg_match( '/^\d{10}$/', $s );
	}

	/** «Tehran (تهران)» ← «تهران» (نام استان‌های ووکامرس) */
	public static function state_label( string $label ): string {
		return preg_match( '/\(([^()]*[\x{0600}-\x{06FF}][^()]*)\)\s*$/u', $label, $m ) ? trim( $m[1] ) : $label;
	}
}
