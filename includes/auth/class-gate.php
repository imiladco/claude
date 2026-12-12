<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * دروازهٔ ورود: تنها جایی که دروازه کوکی ورود می‌سازد.
 *
 * هر مسیری که به ورود ختم می‌شود (کد، ثبت‌نام، بازیابی رمز، رمز، و بعدها
 * تماس صوتی و بله) از open() می‌گذرد. در افزونه‌های مشابه بیشتر CVEهای
 * دور زدن ورود از این آمده که بررسی فقط روی یکی از شاخه‌ها بود.
 *
 *   ۱) نقش‌های مدیریتی با پیامک تنها وارد نمی‌شوند: بعد از کد، رمز هم لازم
 *      است (یا اصلاً به wp-login فرستاده می‌شوند).
 *   ۲) اگر افزونهٔ دومرحله‌ای برای کاربر فعال است، کوکی ساخته نمی‌شود و
 *      کاربر برای مرحلهٔ دوم به wp-login می‌رود.
 *   ۳) فیلتر darvazeh_pre_login و بررسی اسپم شبکه می‌توانند ورود را رد کنند.
 *   ۴) کد اشتباه wp_login_failed را صدا می‌زند تا Wordfence و افزونه‌های
 *      محدودیت ورود حمله را ببینند.
 */
final class Gate {

	/** روش اثبات هویت در این ورود */
	public const SMS      = 'sms';
	public const PASSWORD = 'password';
	public const BOTH     = 'sms+password';

	public const PRIVILEGED_CAPS = [
		'manage_options', 'activate_plugins', 'edit_users', 'list_users', 'promote_users',
		'edit_others_posts', 'unfiltered_html', 'manage_woocommerce', 'edit_shop_orders', 'view_woocommerce_reports',
	];

	public static function caps(): array {
		return array_values( array_unique( (array) apply_filters( 'darvazeh_privileged_caps', self::PRIVILEGED_CAPS ) ) );
	}

	public static function privileged( \WP_User $user ): bool {
		foreach ( self::caps() as $cap ) {
			if ( user_can( $user, $cap ) ) {
				return true;
			}
		}
		return is_multisite() && is_super_admin( $user->ID );
	}

	/** @param array<string,bool> $caps فهرست قابلیت‌های یک نقش */
	public static function privileged_caps( array $caps ): bool {
		foreach ( self::caps() as $cap ) {
			if ( ! empty( $caps[ $cap ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * ورود. مرحلهٔ بعد را برمی‌گرداند: done، staff_password یا redirect.
	 *
	 * @return array|\WP_Error
	 */
	public static function open( \WP_User $user, string $method, string $context ) {
		if ( self::SMS === $method && self::privileged( $user ) ) {
			if ( 'off' === Settings::get( 'staff_login' ) ) {
				return self::to_wp_login( __( 'حساب‌های مدیریتی از صفحهٔ ورود وردپرس وارد می‌شوند.', 'darvazeh' ) );
			}
			return [
				'step'   => 'staff_password',
				'ticket' => Tickets::issue( Tickets::STAFF, (string) $user->ID ),
			];
		}

		if ( is_multisite() && function_exists( 'is_user_spammy' ) && is_user_spammy( $user ) ) {
			return Flow::error( 'account_blocked', __( 'این حساب مسدود شده است.', 'darvazeh' ), 403 );
		}

		$pre = apply_filters( 'darvazeh_pre_login', null, $user, $method, $context );
		if ( is_wp_error( $pre ) ) {
			return $pre;
		}

		if ( self::uses_two_factor( $user ) ) {
			return self::to_wp_login( __( 'برای این حساب ورود دومرحله‌ای فعال است؛ ادامه را در صفحهٔ ورود انجام دهید.', 'darvazeh' ) );
		}

		$privileged = self::privileged( $user );
		$days       = Policy::get( 'remember' );
		$expire     = static function () use ( $days ) {
			return $days * DAY_IN_SECONDS;
		};

		wp_clear_auth_cookie();
		wp_set_current_user( $user->ID );
		if ( ! $privileged ) {
			add_filter( 'auth_cookie_expiration', $expire, 99 );
		}
		// کارکنان کوکی نشست می‌گیرند؛ مشتری دو هفته وارد می‌ماند
		wp_set_auth_cookie( $user->ID, ! $privileged, is_ssl() );
		remove_filter( 'auth_cookie_expiration', $expire, 99 );
		do_action( 'wp_login', $user->user_login, $user );
		do_action( 'darvazeh_logged_in', $user, $method, $context );

		return [ 'step' => 'done', 'context' => $context ];
	}

	/** حدس اشتباه یا رمز اشتباه: برای افزونه‌های امنیتی */
	public static function failed( string $identifier, string $code ): void {
		do_action( 'wp_login_failed', $identifier, new \WP_Error( $code, __( 'ورود ناموفق.', 'darvazeh' ) ) );
	}

	public static function uses_two_factor( \WP_User $user ): bool {
		$on = class_exists( 'Two_Factor_Core' ) && method_exists( 'Two_Factor_Core', 'is_user_using_two_factor' )
			&& \Two_Factor_Core::is_user_using_two_factor( $user->ID );
		return (bool) apply_filters( 'darvazeh_uses_two_factor', $on, $user );
	}

	private static function to_wp_login( string $message ): array {
		return [
			'step'     => 'redirect',
			'redirect' => site_url( 'wp-login.php', 'login' ),
			'message'  => $message,
		];
	}
}
