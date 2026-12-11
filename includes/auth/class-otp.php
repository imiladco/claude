<?php
namespace Darvazeh\Auth;

use Darvazeh\Data\Tokens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کد یکبارمصرف روی انبار اتمی Tokens.
 *
 * - کد هرگز خام ذخیره نمی‌شود (HMAC با نمک سایت، گره‌خورده به هدف و شماره)
 *   و با hash_equals مقایسه می‌شود.
 * - دو کد آخر معتبرند: پیامک دیررسِ کد اول بعد از «ارسال دوباره» هنوز کار
 *   می‌کند. شمارندهٔ حدس بین آن‌ها مشترک است و با ارسال تازه صفر نمی‌شود.
 * - حدس اشتباه علاوه بر چالش، در شمارندهٔ ۲۴ ساعتهٔ همان شماره هم ثبت
 *   می‌شود؛ ۱۰ اشتباه یعنی ورود پیامکی آن شماره تا فردا بسته است.
 */
final class Otp {

	public const AUTH  = 'auth';
	public const RESET = 'reset';

	public const OK      = 'ok';
	public const INVALID = 'invalid';
	public const EXPIRED = 'expired';
	public const LOCKED  = 'locked';
	public const MISSING = 'missing';
	public const BLOCKED = 'blocked';
	public const FORMAT  = 'format';

	private static function kind( string $purpose ): int {
		return self::RESET === $purpose ? Tokens::RESET : Tokens::AUTH;
	}

	/**
	 * کد تازه بساز و ثبت کن. فاصلهٔ ارسال، قفل حدس و سقف ساعتی شماره رعایت می‌شود.
	 *
	 * @return array{ok:bool,code?:string,error?:string,wait?:int}
	 */
	public static function issue( string $purpose, string $phone ): array {
		if ( self::blocked( $phone ) ) {
			return [ 'ok' => false, 'error' => 'blocked', 'wait' => Tokens::wait( 'phone_fail', $phone ) ];
		}
		// صدور اتمی است، پس هم‌زمانی روی یک شماره بیشتر از یک ارسال نمی‌خرد؛
		// خواندن ساده پیش از آن کافی است
		if ( Tokens::count( 'phone_send', $phone ) >= Policy::get( 'phone_hourly' ) ) {
			return [ 'ok' => false, 'error' => 'phone_limit', 'wait' => Tokens::wait( 'phone_send', $phone ) ];
		}

		$code = self::generate();
		$kind = self::kind( $purpose );
		$done = Tokens::issue( $kind, $phone, Tokens::code_hash( $code, $kind, $phone ), Policy::get( 'ttl' ), Policy::cooldowns(), Policy::get( 'tries' ) );
		if ( ! $done['ok'] ) {
			return [ 'ok' => false, 'error' => $done['reason'], 'wait' => (int) $done['wait'] ];
		}

		Tokens::hit( 'phone_send', $phone, HOUR_IN_SECONDS );
		return [ 'ok' => true, 'code' => $code ];
	}

	public static function generate(): string {
		$length = Policy::get( 'length' );
		$code   = (string) random_int( 1, 9 );
		for ( $i = 1; $i < $length; $i++ ) {
			$code .= (string) random_int( 0, 9 );
		}
		return $code;
	}

	/** @return array{expires_in:int,resend_in:int,locked:bool,sends:int}|null */
	public static function state( string $purpose, string $phone ): ?array {
		return Tokens::challenge( self::kind( $purpose ), $phone, Policy::cooldowns(), Policy::get( 'tries' ) );
	}

	public static function revoke( string $purpose, string $phone ): void {
		Tokens::revoke( self::kind( $purpose ), $phone );
	}

	public static function verify( string $purpose, string $phone, string $code ): string {
		if ( self::blocked( $phone ) ) {
			return self::BLOCKED;
		}
		$code = (string) preg_replace( '/\D/', '', Phone::latin_digits( $code ) );
		if ( strlen( $code ) !== Policy::get( 'length' ) ) {
			// چیزی دربارهٔ کد درست لو نمی‌دهد، پس حدس شمرده نمی‌شود
			return self::FORMAT;
		}

		$kind   = self::kind( $purpose );
		$status = Tokens::verify( $kind, $phone, Tokens::code_hash( $code, $kind, $phone ), Policy::get( 'tries' ) );

		if ( self::INVALID === $status ) {
			Tokens::hit( 'phone_fail', $phone, DAY_IN_SECONDS );
			$state = self::state( $purpose, $phone );
			if ( $state && $state['locked'] ) {
				return self::LOCKED;
			}
		}
		return $status;
	}

	public static function blocked( string $phone ): bool {
		return Tokens::count( 'phone_fail', $phone ) >= Policy::get( 'phone_fails' );
	}
}
