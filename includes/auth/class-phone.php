<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * شمارهٔ موبایل ایران.
 *
 * قالب ذخیره و مقایسه یکی است: E.164 (+989121234567). هر شکلی که کاربر
 * بنویسد (۰۹۱۲…، 989…، 0098…، 912…، با فاصله یا خط تیره، ارقام فارسی و
 * عربی) به همین تبدیل می‌شود. سامانه‌های پیامک قالب داخلی 09… را می‌گیرند.
 */
final class Phone {

	/** @return string E.164 یا رشتهٔ خالی برای شمارهٔ نامعتبر */
	public static function normalize( string $input ): string {
		$digits = self::latin_digits( $input );
		$digits = preg_replace( '/[\s\-\.\(\)\x{200C}\x{200E}\x{200F}]/u', '', $digits );

		$e164 = '';
		if ( preg_match( '/^(?:\+98|0098|98|0)?(9\d{9})$/', (string) $digits, $m ) ) {
			$e164 = '+98' . $m[1];
		}

		return (string) apply_filters( 'darvazeh_phone_normalize', $e164, $input );
	}

	/** +989121234567 ← 09121234567 */
	public static function local( string $e164 ): string {
		return 0 === strpos( $e164, '+98' ) ? '0' . substr( $e164, 3 ) : ltrim( $e164, '+' );
	}

	/**
	 * همهٔ شکل‌هایی که افزونه‌ها/ووکامرس ممکن است ذخیره کرده باشند؛ برای
	 * جستجوی مستقیم در دیتابیس (بدون پیمایش همهٔ کاربران).
	 *
	 * @return string[]
	 */
	public static function variants( string $e164 ): array {
		if ( 0 !== strpos( $e164, '+98' ) ) {
			return [ $e164 ];
		}
		$n = substr( $e164, 3 );
		return [ $e164, '98' . $n, '0098' . $n, '0' . $n, $n, '+98 ' . $n, '0' . substr( $n, 0, 3 ) . ' ' . substr( $n, 3, 3 ) . ' ' . substr( $n, 6 ) ];
	}

	/** نمایش نیمه‌پنهان: ۰۹۱۲•••۴۵۶۷ نه؛ ارقام لاتین، چون خروجی API است */
	public static function mask( string $e164 ): string {
		$local = self::local( $e164 );
		return strlen( $local ) > 7 ? substr( $local, 0, 4 ) . '***' . substr( $local, -4 ) : $local;
	}

	public static function latin_digits( string $text ): string {
		return strtr(
			$text,
			[
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			]
		);
	}
}
