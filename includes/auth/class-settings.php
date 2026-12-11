<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات ورود (گزینهٔ darvazeh_auth، بدون autoload).
 *
 * عددهای امنیتی (طول کد، عمر کد، تعداد حدس، فاصلهٔ ارسال) اینجا نیستند؛
 * در Policy ثابت‌اند و فقط با فیلتر و در بازهٔ امن تغییر می‌کنند. مدیر
 * فقط تصمیم‌هایی را می‌گیرد که واقعاً مال اوست.
 */
final class Settings {

	public const OPTION = 'darvazeh_auth';

	public const CHOICES = [
		'login_method'   => [ 'code', 'password', 'both' ],
		'priority'       => [ 'code', 'password' ],
		'reg_first_name' => [ 'off', 'optional', 'required' ],
		'reg_last_name'  => [ 'off', 'optional', 'required' ],
		'reg_email'      => [ 'off', 'optional', 'required' ],
		'reg_password'   => [ 'off', 'optional', 'required' ],
		// نقش‌های مدیریتی: «password» یعنی بعد از کد رمز هم لازم است؛
		// «off» یعنی اصلاً با پیامک وارد نمی‌شوند و به wp-login می‌روند
		'staff_login'    => [ 'password', 'off' ],
		'proxy'          => [ 'none', 'cloudflare', 'arvan', 'custom' ],
		'terms_mode'     => [ 'none', 'notice' ],
	];

	public const FLAGS = [ 'woo_sync', 'link_billing', 'welcome_register', 'welcome_login', 'admin_notify', 'delete_data', 'keep_phones' ];

	/** کلید => [پیش‌فرض، کمینه، بیشینه] */
	public const NUMBERS = [
		// سقف روزانهٔ کد ثبت‌نام؛ بیشتر از آن ثبت‌نام تا فردا مکث می‌کند و ورود ادامه دارد
		'daily_budget' => [ 300, 20, 100000 ],
	];

	/** @var array|null */
	private static $cache = null;

	public static function defaults(): array {
		return [
			'login_method'      => 'code',
			'priority'          => 'code',
			'reg_first_name'    => 'off',
			'reg_last_name'     => 'off',
			'reg_email'         => 'off',
			'reg_password'      => 'off',
			'staff_login'       => 'password',
			'proxy'             => 'none',
			'proxy_header'      => '',
			'proxy_ranges'      => '',
			'terms_mode'        => 'none',
			'terms_url'         => '',
			'terms_version'     => '1',
			'daily_budget'      => 300,
			'role'              => '',
			'woo_sync'          => '1',
			'link_billing'      => '',
			'welcome_register'  => '',
			'welcome_login'     => '',
			'admin_notify'      => '',
			'admin_phone'       => '',
			'redirect_login'    => '',
			'redirect_register' => '',
			'delete_data'       => '',
			'keep_phones'       => '1',
		];
	}

	public static function all(): array {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, [] );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? array_intersect_key( $saved, self::defaults() ) : [] );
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
		$input = is_array( $input ) ? $input : [];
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
			if ( array_key_exists( $key, $input ) ) {
				$out[ $key ] = empty( $input[ $key ] ) ? '' : '1';
			}
		}

		// نقش کاربر تازه: هرگز نقشی که کار مدیریتی می‌کند
		$role        = sanitize_key( (string) ( $input['role'] ?? '' ) );
		$out['role'] = '' !== $role && function_exists( 'get_role' ) && ( $object = get_role( $role ) ) && ! Gate::privileged_caps( (array) ( $object->capabilities ?? [] ) ) ? $role : '';

		$out['admin_phone'] = Phone::normalize( (string) ( $input['admin_phone'] ?? '' ) );

		foreach ( [ 'redirect_login', 'redirect_register', 'terms_url' ] as $key ) {
			$out[ $key ] = esc_url_raw( trim( (string) ( $input[ $key ] ?? '' ) ), [ 'http', 'https' ] );
		}
		$out['terms_version'] = substr( sanitize_text_field( (string) ( $input['terms_version'] ?? '1' ) ), 0, 20 ) ?: '1';

		$header              = preg_replace( '/[^A-Za-z0-9\-]/', '', (string) ( $input['proxy_header'] ?? '' ) );
		$out['proxy_header'] = substr( (string) $header, 0, 64 );
		$ranges              = [];
		foreach ( preg_split( '/[\s,]+/', (string) ( $input['proxy_ranges'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY ) as $range ) {
			[ $net ] = explode( '/', $range );
			if ( false !== @inet_pton( $net ) ) {
				$ranges[] = $range;
			}
		}
		$out['proxy_ranges'] = implode( "\n", array_slice( array_unique( $ranges ), 0, 200 ) );
		if ( 'custom' === $out['proxy'] && ( '' === $out['proxy_header'] || '' === $out['proxy_ranges'] ) ) {
			$out['proxy'] = 'none';
		}

		self::flush();
		return $out;
	}
}
