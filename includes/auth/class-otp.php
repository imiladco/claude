<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کد یکبارمصرف.
 *
 * - کد هرگز خام ذخیره نمی‌شود (HMAC با نمک سایت) و با hash_equals مقایسه می‌شود.
 * - انقضا واقعاً بررسی می‌شود؛ کد پس از استفادهٔ موفق پاک می‌شود.
 * - هر کد تعداد محدودی حدس دارد؛ بعد از آن باطل می‌شود (حدس‌زدن ۵ رقم بی‌فایده).
 * - فاصلهٔ «ارسال دوباره» و سقف ارسال ساعتی برای هر شماره (مقابله با
 *   پیامک‌بمباران و هزینه‌تراشی).
 * - هر کد به «هدف» گره خورده: کد ورود برای بازیابی رمز کار نمی‌کند.
 *
 * ذخیره در یک transient کوتاه‌عمر؛ جدولی ساخته نمی‌شود.
 */
final class Otp {

	public const AUTH  = 'auth';
	public const RESET = 'reset';

	public const OK      = 'ok';
	public const INVALID = 'invalid';
	public const EXPIRED = 'expired';
	public const LOCKED  = 'locked';
	public const MISSING = 'missing';

	private static function key( string $purpose, string $phone ): string {
		return 'dvz_otp_' . substr( hash( 'sha256', $purpose . '|' . $phone ), 0, 32 );
	}

	private static function hash( string $code, string $purpose, string $phone ): string {
		return hash_hmac( 'sha256', $purpose . '|' . $phone . '|' . $code, wp_salt( 'auth' ) );
	}

	/** @return array<string,mixed>|null */
	private static function read( string $purpose, string $phone ): ?array {
		$data = get_transient( self::key( $purpose, $phone ) );
		return is_array( $data ) ? $data : null;
	}

	/** ثانیه تا مجاز شدن ارسال دوباره (۰ یعنی همین حالا) */
	public static function cooldown( string $purpose, string $phone ): int {
		$data = self::read( $purpose, $phone );
		if ( ! $data ) {
			return 0;
		}
		return max( 0, (int) $data['sent'] + Settings::int( 'resend_after' ) - time() );
	}

	/** کد فعلی هنوز معتبر است؟ (برای برگرداندن کاربر به مرحلهٔ کد بدون ارسال تازه) */
	public static function active( string $purpose, string $phone ): bool {
		$data = self::read( $purpose, $phone );
		return $data && (int) $data['exp'] > time() && (int) $data['tries'] < Settings::int( 'max_tries' );
	}

	/** ثانیه تا انقضای کد فعلی */
	public static function ttl( string $purpose, string $phone ): int {
		$data = self::read( $purpose, $phone );
		return $data ? max( 0, (int) $data['exp'] - time() ) : 0;
	}

	/**
	 * کد تازه بساز و ذخیره کن. فاصلهٔ ارسال و سقف ساعتی را رعایت می‌کند.
	 *
	 * @return array{ok:bool,code?:string,error?:string,wait?:int}
	 */
	public static function issue( string $purpose, string $phone ): array {
		$wait = self::cooldown( $purpose, $phone );
		if ( $wait > 0 ) {
			return [ 'ok' => false, 'error' => 'cooldown', 'wait' => $wait ];
		}

		if ( ! Throttle::hit( 'phone', $phone, Settings::int( 'phone_hourly' ), HOUR_IN_SECONDS ) ) {
			return [ 'ok' => false, 'error' => 'phone_limit', 'wait' => Throttle::wait( 'phone', $phone ) ];
		}

		$length = Settings::int( 'code_length' );
		$code   = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$code .= (string) random_int( $i ? 0 : 1, 9 );
		}
		$code = (string) apply_filters( 'darvazeh_otp_code', $code, $purpose, $phone );

		$ttl    = Settings::int( 'code_ttl' );
		$resend = Settings::int( 'resend_after' );
		set_transient(
			self::key( $purpose, $phone ),
			[
				'h'     => self::hash( $code, $purpose, $phone ),
				'exp'   => time() + $ttl,
				'sent'  => time(),
				'tries' => 0,
			],
			max( $ttl, $resend ) + 60
		);

		return [ 'ok' => true, 'code' => $code ];
	}

	/** کد صادرشده را باطل کن (مثلاً وقتی پیامک ارسال نشد) */
	public static function revoke( string $purpose, string $phone ): void {
		delete_transient( self::key( $purpose, $phone ) );
	}

	public static function verify( string $purpose, string $phone, string $code ): string {
		$code = preg_replace( '/\D/', '', Phone::latin_digits( $code ) );
		$data = self::read( $purpose, $phone );

		if ( ! $data ) {
			return self::MISSING;
		}
		if ( (int) $data['exp'] <= time() ) {
			return self::EXPIRED;
		}
		if ( (int) $data['tries'] >= Settings::int( 'max_tries' ) ) {
			return self::LOCKED;
		}

		if ( '' !== $code && hash_equals( (string) $data['h'], self::hash( $code, $purpose, $phone ) ) ) {
			self::revoke( $purpose, $phone );
			return self::OK;
		}

		$data['tries'] = (int) $data['tries'] + 1;
		set_transient( self::key( $purpose, $phone ), $data, max( 60, (int) $data['exp'] - time() + 60 ) );

		return $data['tries'] >= Settings::int( 'max_tries' ) ? self::LOCKED : self::INVALID;
	}
}
