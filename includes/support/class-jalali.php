<?php
namespace Tekto_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تاریخ شمسی بدون افزونهٔ جانبی.
 *
 * تبدیل میلادی ↔ شمسی (الگوریتم حسابی رایج jdf، دقیق برای ۱۳۰۰ تا ۱۵۰۰
 * و فراتر) و قالب‌بندی با همان نشانه‌های تابع date() پی‌اچ‌پی.
 */
final class Jalali {

	public const MONTHS = [ 1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' ];

	/** شنبه = ۶ در date('w') */
	public const WEEKDAYS = [ 0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه', 3 => 'چهارشنبه', 4 => 'پنجشنبه', 5 => 'جمعه', 6 => 'شنبه' ];

	/** @return int[] [سال, ماه, روز] */
	public static function from_gregorian( int $gy, int $gm, int $gd ): array {
		$g_d_m = [ 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 ];
		$gy2   = $gm > 2 ? $gy + 1 : $gy;
		$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
		$jy    = -1595 + ( 33 * intdiv( $days, 12053 ) );
		$days %= 12053;
		$jy   += 4 * intdiv( $days, 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$jy   += intdiv( $days - 1, 365 );
			$days  = ( $days - 1 ) % 365;
		}
		if ( $days < 186 ) {
			$jm = 1 + intdiv( $days, 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + intdiv( $days - 186, 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}

		return [ $jy, $jm, $jd ];
	}

	/**
	 * قالب‌بندی شمسی. نشانه‌ها: d j m n F M Y y l D w H G h g i s A a N t L
	 * و بقیه مثل date(). «\\» نشانهٔ بعدی را لفظی می‌کند.
	 */
	public static function format( string $format, \DateTimeInterface $dt ): string {
		[ $jy, $jm, $jd ] = self::from_gregorian( (int) $dt->format( 'Y' ), (int) $dt->format( 'n' ), (int) $dt->format( 'j' ) );

		$out = '';
		$len = strlen( $format );
		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $format[ $i ];
			if ( '\\' === $ch && $i + 1 < $len ) {
				$out .= $format[ ++$i ];
				continue;
			}
			switch ( $ch ) {
				case 'd':
					$out .= sprintf( '%02d', $jd );
					break;
				case 'j':
					$out .= $jd;
					break;
				case 'm':
					$out .= sprintf( '%02d', $jm );
					break;
				case 'n':
					$out .= $jm;
					break;
				case 'F':
				case 'M':
					$out .= self::MONTHS[ $jm ];
					break;
				case 'Y':
					$out .= $jy;
					break;
				case 'y':
					$out .= sprintf( '%02d', $jy % 100 );
					break;
				case 'l':
				case 'D':
					$out .= self::WEEKDAYS[ (int) $dt->format( 'w' ) ];
					break;
				case 't':
					$out .= $jm <= 6 ? 31 : ( $jm < 12 || self::is_leap( $jy ) ? 30 : 29 );
					break;
				case 'L':
					$out .= self::is_leap( $jy ) ? 1 : 0;
					break;
				case 'A':
					$out .= (int) $dt->format( 'G' ) < 12 ? 'ق.ظ' : 'ب.ظ';
					break;
				case 'a':
					$out .= (int) $dt->format( 'G' ) < 12 ? 'صبح' : 'عصر';
					break;
				default:
					// ساعت و دقیقه و بقیه همان date()
					$out .= ctype_alpha( $ch ) ? $dt->format( $ch ) : $ch;
			}
		}

		return $out;
	}

	public static function is_leap( int $jy ): bool {
		return 1 === ( ( $jy + 12 ) % 33 ) % 4;
	}

	public static function digits( string $text ): string {
		return strtr( $text, [ '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ] );
	}
}
