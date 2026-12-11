<?php
namespace Darvazeh\Auth;

use Darvazeh\Sms\Log;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات ورود (گزینهٔ darvazeh_auth). همهٔ عددها بازهٔ امن دارند تا
 * تنظیم اشتباه (کد ۲ رقمی، اعتبار یک‌روزه، حدس نامحدود) ممکن نباشد.
 */
final class Settings {

	public const OPTION = 'darvazeh_auth';

	/** کلید => [پیش‌فرض، کمینه، بیشینه] */
	public const NUMBERS = [
		'code_length'  => [ 5, 4, 8 ],
		'code_ttl'     => [ 120, 60, 900 ],
		'resend_after' => [ 60, 30, 600 ],
		'max_tries'    => [ 5, 3, 10 ],
		'phone_hourly' => [ 5, 2, 30 ],
		'ip_hourly'    => [ 20, 5, 200 ],
		'lock_fails'   => [ 10, 5, 50 ],
	];

	public const CHOICES = [
		'login_method'      => [ 'code', 'password', 'both' ],
		'priority'          => [ 'code', 'password' ],
		'reg_first_name'    => [ 'off', 'optional', 'required' ],
		'reg_last_name'     => [ 'off', 'optional', 'required' ],
		'reg_email'         => [ 'off', 'optional', 'required' ],
		'reg_password'      => [ 'off', 'optional', 'required' ],
		'username'          => [ 'phone', 'random' ],
		'remember'          => [ 'always', 'checkbox', 'never' ],
	];

	public const FLAGS = [ 'legacy_keys', 'woo_sync', 'welcome_register', 'welcome_login', 'admin_notify', 'delete_data' ];

	/** @var array|null */
	private static $cache = null;

	public static function defaults(): array {
		$out = [];
		foreach ( self::NUMBERS as $key => $rule ) {
			$out[ $key ] = $rule[0];
		}
		return array_merge(
			$out,
			[
				'login_method'      => 'code',
				'priority'          => 'code',
				'reg_first_name'    => 'off',
				'reg_last_name'     => 'off',
				'reg_email'         => 'off',
				'reg_password'      => 'off',
				'username'          => 'phone',
				'remember'          => 'always',
				'role'              => '',
				'legacy_keys'       => '1',
				'extra_keys'        => '',
				'woo_sync'          => '1',
				'welcome_register'  => '',
				'welcome_login'     => '',
				'admin_notify'      => '',
				'admin_phone'       => '',
				'redirect_login'    => '',
				'redirect_register' => '',
				'delete_data'       => '',
			]
		);
	}

	public static function all(): array {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, [] );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : [] );
		}
		return self::$cache;
	}

	public static function get( string $key ) {
		return self::all()[ $key ] ?? null;
	}

	public static function int( string $key ): int {
		$rule = self::NUMBERS[ $key ] ?? [ 0, 0, PHP_INT_MAX ];
		return max( $rule[1], min( $rule[2], (int) self::get( $key ) ) );
	}

	public static function on( string $key ): bool {
		return ! empty( self::get( $key ) );
	}

	public static function flush(): void {
		self::$cache = null;
	}

	/** فیلدهای مرحلهٔ تکمیل ثبت‌نام: نام => optional|required */
	public static function register_fields(): array {
		$out = [];
		foreach ( [ 'first_name', 'last_name', 'email', 'password' ] as $field ) {
			$mode = (string) self::get( 'reg_' . $field );
			if ( 'off' !== $mode ) {
				$out[ $field ] = $mode;
			}
		}
		return $out;
	}

	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? wp_unslash( $input ) : [];
		$out   = self::defaults();

		foreach ( self::NUMBERS as $key => $rule ) {
			if ( isset( $input[ $key ] ) && '' !== $input[ $key ] ) {
				$out[ $key ] = max( $rule[1], min( $rule[2], (int) Phone::latin_digits( (string) $input[ $key ] ) ) );
			}
		}
		foreach ( self::CHOICES as $key => $allowed ) {
			if ( isset( $input[ $key ] ) && in_array( $input[ $key ], $allowed, true ) ) {
				$out[ $key ] = $input[ $key ];
			}
		}
		foreach ( self::FLAGS as $key ) {
			$out[ $key ] = empty( $input[ $key ] ) ? '' : '1';
		}

		$role        = sanitize_key( (string) ( $input['role'] ?? '' ) );
		$out['role'] = '' !== $role && function_exists( 'get_role' ) && get_role( $role ) && 'administrator' !== $role ? $role : '';

		$keys = [];
		foreach ( preg_split( '/[\s,]+/', (string) ( $input['extra_keys'] ?? '' ) ) as $k ) {
			$k = sanitize_key( $k );
			if ( '' !== $k ) {
				$keys[] = $k;
			}
		}
		$out['extra_keys'] = implode( "\n", array_unique( $keys ) );

		$admin              = Phone::normalize( (string) ( $input['admin_phone'] ?? '' ) );
		$out['admin_phone'] = $admin;

		foreach ( [ 'redirect_login', 'redirect_register' ] as $key ) {
			$out[ $key ] = esc_url_raw( trim( (string) ( $input[ $key ] ?? '' ) ) );
		}

		self::flush();
		return $out;
	}

	/** پاک‌سازی کامل هنگام حذف افزونه (اگر مدیر خواسته باشد) */
	public static function uninstall(): void {
		global $wpdb;
		delete_option( self::OPTION );
		delete_option( \Darvazeh\Sms\Settings::OPTION );
		Log::clear();
		// transientهای کد/بلیت/شمارنده (عمرشان کوتاه است؛ این فقط برای تمیزی کامل است)
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_dvz\\_%' OR option_name LIKE '\\_transient\\_timeout\\_dvz\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
