<?php
namespace Darvazeh\Sms;

use Darvazeh\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * رویدادهای پیامکی و متغیرهایشان.
 */
final class Events {

	public const LOGIN_OTP        = 'login_otp';
	public const REGISTER_OTP     = 'register_otp';
	public const RESET_OTP        = 'reset_otp';
	public const WELCOME_REGISTER = 'welcome_register';
	public const WELCOME_LOGIN    = 'welcome_login';
	public const ADMIN_NEW_USER   = 'admin_new_user';

	/** @return array<string,array{label:string,otp:bool}> */
	public static function all(): array {
		return [
			self::LOGIN_OTP        => [ 'label' => __( 'کد تأیید ورود', 'darvazeh' ), 'otp' => true ],
			self::REGISTER_OTP     => [ 'label' => __( 'کد تأیید ثبت‌نام', 'darvazeh' ), 'otp' => true ],
			self::RESET_OTP        => [ 'label' => __( 'کد بازیابی رمز عبور', 'darvazeh' ), 'otp' => true ],
			self::WELCOME_REGISTER => [ 'label' => __( 'خوش‌آمد ثبت‌نام (به کاربر)', 'darvazeh' ), 'otp' => false ],
			self::WELCOME_LOGIN    => [ 'label' => __( 'خوش‌آمد ورود (به کاربر)', 'darvazeh' ), 'otp' => false ],
			self::ADMIN_NEW_USER   => [ 'label' => __( 'اطلاع ثبت‌نام کاربر جدید (به مدیر)', 'darvazeh' ), 'otp' => false ],
		];
	}

	/** @return array<string,string> نام متغیر => توضیح */
	public static function variables(): array {
		return [
			'code'         => __( 'کد تأیید (فقط پیامک‌های کد)', 'darvazeh' ),
			'site_name'    => __( 'نام سایت', 'darvazeh' ),
			'site_url'     => __( 'نشانی سایت', 'darvazeh' ),
			'date'         => __( 'تاریخ امروز (شمسی)', 'darvazeh' ),
			'time'         => __( 'ساعت', 'darvazeh' ),
			'phone'        => __( 'شمارهٔ موبایل کاربر', 'darvazeh' ),
			'first_name'   => __( 'نام کاربر', 'darvazeh' ),
			'last_name'    => __( 'نام خانوادگی کاربر', 'darvazeh' ),
			'display_name' => __( 'نام نمایشی کاربر', 'darvazeh' ),
			'user_login'   => __( 'نام کاربری', 'darvazeh' ),
			'user_email'   => __( 'ایمیل کاربر', 'darvazeh' ),
		];
	}

	/**
	 * مقدار متغیرهای عمومی + کاربر.
	 *
	 * @param \WP_User|null $user
	 * @return array<string,string>
	 */
	public static function vars( string $phone = '', $user = null, array $extra = [] ): array {
		$now  = new \DateTimeImmutable( 'now', wp_timezone() );
		$vars = [
			'site_name'    => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'site_url'     => home_url( '/' ),
			'date'         => Jalali::format( 'Y/m/d', $now ),
			'time'         => $now->format( 'H:i' ),
			'phone'        => $phone,
			'first_name'   => '',
			'last_name'    => '',
			'display_name' => '',
			'user_login'   => '',
			'user_email'   => '',
		];

		if ( $user instanceof \WP_User && $user->ID ) {
			foreach ( [ 'first_name', 'last_name', 'display_name', 'user_login', 'user_email' ] as $key ) {
				$vars[ $key ] = (string) ( $user->$key ?? '' );
			}
		}

		return array_merge( $vars, array_map( 'strval', $extra ) );
	}

	/**
	 * سطرهای «متغیرها» ← نام در سامانه => مقدار، به ترتیب نوشته‌شده.
	 * «otp=code» یعنی متغیر otp سامانه مقدار code را بگیرد؛ «code» یعنی
	 * هم‌نام. نامی که متغیر افزونه نیست، مقدار ثابت حساب می‌شود.
	 *
	 * @return array<string,string>
	 */
	public static function params( string $lines, array $vars ): array {
		$out = [];
		foreach ( preg_split( '/\r\n|\r|\n|,/', $lines ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( false !== strpos( $line, '=' ) ) {
				list( $remote, $local ) = array_map( 'trim', explode( '=', $line, 2 ) );
			} else {
				$remote = $line;
				$local  = $line;
			}
			if ( '' === $remote ) {
				continue;
			}
			$local          = trim( $local, '[]{}% ' );
			$out[ $remote ] = array_key_exists( $local, $vars ) ? (string) $vars[ $local ] : $local;
		}
		return $out;
	}

	/** متن با [var] یا {var} */
	public static function render( string $text, array $vars ): string {
		return (string) preg_replace_callback(
			'/\[([a-z_]+)\]|\{([a-z_]+)\}/',
			static function ( $m ) use ( $vars ) {
				$key = '' !== $m[1] ? $m[1] : $m[2];
				return array_key_exists( $key, $vars ) ? (string) $vars[ $key ] : $m[0];
			},
			$text
		);
	}
}
