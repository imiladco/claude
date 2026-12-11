<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * عددهای امنیتی ثابت. نتیجهٔ پنل متخصصان، نه تنظیم پیشخوان:
 *
 *   کد ۶ رقمی، عمر ۳۰۰ ثانیه (پیامک دیررس در شبکه‌های ایران رایج است)
 *   دو کد آخر معتبرند و یک شمارندهٔ حدس مشترک دارند (۵ حدس، صفر نمی‌شود)
 *   فاصلهٔ ارسال دوباره ۶۰ ← ۱۲۰ ← ۳۰۰ ثانیه
 *   هر شماره حداکثر ۵ کد در ساعت و ۱۰ حدس اشتباه در ۲۴ ساعت
 *
 * کارشناس می‌تواند با فیلتر darvazeh_policy عوض کند، ولی هر مقدار به
 * بازهٔ امن بریده می‌شود: هیچ فیلتری کد ۴ رقمی یا حدس نامحدود نمی‌سازد.
 */
final class Policy {

	/** کلید => [پیش‌فرض، کمینه، بیشینه] */
	public const LIMITS = [
		'length'       => [ 6, 6, 8 ],
		'ttl'          => [ 300, 120, 600 ],
		'tries'        => [ 5, 3, 5 ],
		'phone_hourly' => [ 5, 2, 10 ],
		'phone_fails'  => [ 10, 5, 20 ],
		'ip_hourly'    => [ 30, 10, 300 ],
		// خطای حدس از یک IP در ساعت؛ سخاوتمندانه چون اپراتورها CGNAT دارند
		'ip_fails'     => [ 50, 20, 500 ],
		'ticket_ttl'   => [ 900, 300, 1800 ],
		'remember'     => [ 14, 1, 30 ],
	];

	public const COOLDOWNS = [ 60, 120, 300 ];

	/** @var array|null */
	private static $cache = null;

	public static function get( string $key ): int {
		if ( null === self::$cache ) {
			$values = [];
			foreach ( self::LIMITS as $name => $rule ) {
				$values[ $name ] = $rule[0];
			}
			$filtered = (array) apply_filters( 'darvazeh_policy', $values );
			foreach ( self::LIMITS as $name => $rule ) {
				$values[ $name ] = max( $rule[1], min( $rule[2], (int) ( $filtered[ $name ] ?? $rule[0] ) ) );
			}
			self::$cache = $values;
		}
		return self::$cache[ $key ];
	}

	/** @return int[] */
	public static function cooldowns(): array {
		$list = array_values( array_map( 'intval', (array) apply_filters( 'darvazeh_cooldowns', self::COOLDOWNS ) ) );
		$out  = [];
		foreach ( array_slice( $list, 0, 3 ) as $i => $seconds ) {
			$out[] = max( 30, min( 900, $seconds ) );
		}
		return count( $out ) === 3 ? $out : self::COOLDOWNS;
	}

	public static function flush(): void {
		self::$cache = null;
	}
}
