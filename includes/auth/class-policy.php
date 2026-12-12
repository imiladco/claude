<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * عددهای امنیتی. پیش‌فرض‌ها نتیجهٔ پنل متخصصان است:
 *
 *   کد ۶ رقمی، عمر ۳۰۰ ثانیه (پیامک دیررس در شبکه‌های ایران رایج است)
 *   دو کد آخر معتبرند و یک شمارندهٔ حدس مشترک دارند (۵ حدس، صفر نمی‌شود)
 *   فاصلهٔ ارسال دوباره ۶۰ ← ۱۲۰ ← ۳۰۰ ثانیه
 *   هر شماره حداکثر ۵ کد در ساعت و ۱۰ حدس اشتباه در ۲۴ ساعت
 *
 * مدیر در پیشخوان و کارشناس با فیلتر darvazeh_policy عوضشان می‌کنند، ولی
 * هر مقدار به بازهٔ امن بریده می‌شود: هیچ تنظیمی کد ۴ رقمی یا حدس نامحدود
 * نمی‌سازد. ترتیب: پیش‌فرض ← تنظیمات ← فیلتر ← بازهٔ امن.
 */
final class Policy {

	/** کلید => [پیش‌فرض، کمینه، بیشینه] */
	public const LIMITS = [
		'length'       => [ 6, 5, 8 ],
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

	/** کلید Policy => کلید تنظیمات */
	private const SETTINGS = [
		'length'       => 'otp_length',
		'ttl'          => 'otp_ttl',
		'tries'        => 'otp_tries',
		'phone_hourly' => 'phone_hourly',
		'phone_fails'  => 'phone_fails',
		'ip_hourly'    => 'ip_hourly',
		'ip_fails'     => 'ip_fails',
		'remember'     => 'remember_days',
	];

	/** @var array|null */
	private static $cache = null;

	public static function get( string $key ): int {
		if ( null === self::$cache ) {
			$values = [];
			foreach ( self::LIMITS as $name => $rule ) {
				$values[ $name ] = isset( self::SETTINGS[ $name ] ) ? (int) Settings::get( self::SETTINGS[ $name ] ) : $rule[0];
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
		// فاصلهٔ اول از تنظیمات؛ بعدی‌ها ۲ و ۵ برابر، تا ارسال پشت‌سرهم گران شود
		$first = max( 30, min( 180, (int) Settings::get( 'resend_wait' ) ) );
		$list  = array_values( array_map( 'intval', (array) apply_filters( 'darvazeh_cooldowns', [ $first, $first * 2, $first * 5 ] ) ) );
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
