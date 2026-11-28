<?php
namespace Tekto_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ریاضی شمارش معکوس، بی‌خبر از وردپرس. assets/js/widgets/offer-timer.js
 * دقیقاً همین قواعد را پیاده می‌کند؛ هر تغییری اینجا باید آنجا هم بیاید.
 *
 * همهٔ زمان‌ها ثانیهٔ یونیکس (UTC) هستند.
 */
final class Countdown {

	public const UNITS = [
		'days'    => 86400,
		'hours'   => 3600,
		'minutes' => 60,
		'seconds' => 1,
	];

	/**
	 * پایان دورهٔ جاری یک تایمر تکرارشونده.
	 *
	 * از $anchor هر $cycle ثانیه یک دوره شروع می‌شود؛ پایانِ دوره‌ای که
	 * $now داخل آن است برگردانده می‌شود. در لحظهٔ دقیق مرز، دورهٔ بعدی.
	 */
	public static function cycle_end( int $anchor, int $cycle, int $now ): int {
		if ( $cycle <= 0 ) {
			return $anchor;
		}

		if ( $now < $anchor ) {
			return $anchor;
		}

		return $anchor + ( intdiv( $now - $anchor, $cycle ) + 1 ) * $cycle;
	}

	/**
	 * تقسیم ثانیه‌های باقی‌مانده بین واحدهای نمایش‌داده‌شده.
	 *
	 * بزرگ‌ترین واحدِ نمایش‌داده‌شده باقیِ واحدهای پنهانِ بزرگ‌تر را جذب
	 * می‌کند: اگر «روز» خاموش باشد، ۵۰ ساعت همان ۵۰ ساعت نمایش داده
	 * می‌شود نه ۲ ساعت.
	 *
	 * @param string[] $shown نام واحدهای نمایش‌داده‌شده
	 * @return array<string,int> فقط واحدهای نمایش‌داده‌شده
	 */
	public static function split( int $remaining, array $shown ): array {
		$remaining = max( 0, $remaining );
		$out       = [];
		$first     = true;

		foreach ( self::UNITS as $unit => $size ) {
			if ( ! in_array( $unit, $shown, true ) ) {
				continue;
			}

			if ( $first ) {
				$out[ $unit ] = intdiv( $remaining, $size );
				$first        = false;
			} else {
				$parent       = self::parent_size( $unit, $shown );
				$out[ $unit ] = intdiv( $remaining % $parent, $size );
			}
		}

		return $out;
	}

	/** اندازهٔ نزدیک‌ترین واحد بزرگ‌ترِ نمایش‌داده‌شده */
	private static function parent_size( string $unit, array $shown ): int {
		$parent = 0;
		foreach ( self::UNITS as $name => $size ) {
			if ( $name === $unit ) {
				break;
			}
			if ( in_array( $name, $shown, true ) ) {
				$parent = $size;
			}
		}

		return $parent > 0 ? $parent : PHP_INT_MAX;
	}

	/** مدت بر حسب ثانیه */
	public static function duration( int $days, int $hours, int $minutes ): int {
		return max( 0, $days ) * 86400 + max( 0, $hours ) * 3600 + max( 0, $minutes ) * 60;
	}
}
