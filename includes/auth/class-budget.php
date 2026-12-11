<?php
namespace Darvazeh\Auth;

use Darvazeh\Data\Tokens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سقف هزینهٔ پیامک در روز (دفاع اصلی در برابر پیامک‌پمپاژ).
 *
 * حمله با شماره‌های تصادفی انجام می‌شود که ثبت‌نشده‌اند؛ پس با رسیدن به
 * سقف روزانه، فقط کدهای ثبت‌نام تا پایان روز مکث می‌کنند و مشتری‌های
 * موجود همچنان وارد می‌شوند (هر شماره سقف ساعتی خودش را دارد). سقف دوم
 * (سه برابر) همهٔ ارسال‌ها را می‌بندد و یک بار به مدیر ایمیل می‌زند تا
 * موج حمله با شماره‌های ثبت‌شده هم اعتبار پنل را خالی نکند.
 */
final class Budget {

	public const REGISTER = 'register';
	public const ANY      = 'any';

	public static function limit(): int {
		return Settings::int( 'daily_budget' );
	}

	public static function hard_limit(): int {
		return self::limit() * 3;
	}

	/** پیش از ارسال: اجازه هست؟ */
	public static function allows( bool $registration ): bool {
		if ( Tokens::count( 'budget', self::day() . '|' . self::ANY ) >= self::hard_limit() ) {
			return false;
		}
		return ! $registration || Tokens::count( 'budget', self::day() . '|' . self::REGISTER ) < self::limit();
	}

	/** بعد از ارسال موفق */
	public static function spend( bool $registration ): void {
		$any = Tokens::hit( 'budget', self::day() . '|' . self::ANY, DAY_IN_SECONDS + HOUR_IN_SECONDS );
		if ( $registration ) {
			Tokens::hit( 'budget', self::day() . '|' . self::REGISTER, DAY_IN_SECONDS + HOUR_IN_SECONDS );
		}
		if ( $any === self::hard_limit() ) {
			self::alert();
		}
	}

	/** @return array{register:int,any:int,limit:int,hard:int} */
	public static function today(): array {
		return [
			'register' => Tokens::count( 'budget', self::day() . '|' . self::REGISTER ),
			'any'      => Tokens::count( 'budget', self::day() . '|' . self::ANY ),
			'limit'    => self::limit(),
			'hard'     => self::hard_limit(),
		];
	}

	/** روز به وقت سایت؛ مرز روز نیمه‌شب تهران است، نه UTC */
	private static function day(): string {
		return wp_date( 'Y-m-d' );
	}

	private static function alert(): void {
		$to = (string) apply_filters( 'darvazeh_alert_email', get_option( 'admin_email' ) );
		if ( '' === $to ) {
			return;
		}
		wp_mail(
			$to,
			/* translators: %s: site name */
			sprintf( __( '[%s] ارسال پیامک ورود متوقف شد', 'darvazeh' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			sprintf(
				/* translators: %d: count */
				__( "امروز %d پیامک ورود ارسال شد که سه برابر سقف روزانه است. دروازه تا پایان روز ارسال کد را متوقف کرده تا اعتبار پنل پیامک خالی نشود.\n\nاگر این حجم طبیعی است، سقف روزانه را در تنظیمات دروازه بالا ببرید. اگر نه، احتمالاً سایت هدف پیامک‌پمپاژ است.", 'darvazeh' ),
				self::hard_limit()
			)
		);
		do_action( 'darvazeh_budget_tripped', self::today() );
	}
}
