<?php
namespace Darban\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات ورود، ظاهر و ووکامرس (گزینهٔ darban_auth، بدون autoload).
 *
 * یک شِما برای همه: پیش‌فرض، نوع و بازهٔ هر کلید فقط اینجا تعریف می‌شود و
 * پاک‌سازی، پیشخوان و پیش‌نمایش همه از همین می‌خوانند. عددهای امنیتی بازهٔ
 * خود را از Policy می‌گیرند تا هیچ مقدار ذخیره‌شده‌ای از مرز امن بیرون نزند.
 */
final class Settings {

	public const OPTION = 'darban_auth';

	/** @var array|null */
	private static $cache = null;

	/** @var array|null */
	private static $schema = null;

	/**
	 * کلید => [type, default, ...]
	 *
	 * type: choice(choices) | flag | int(min,max) | text(max) | textarea(max) |
	 *       url | page | media | color | phone | role | header | ranges
	 */
	public static function schema(): array {
		if ( null !== self::$schema ) {
			return self::$schema;
		}
		$policy = static function ( string $name ): array {
			[ $default, $min, $max ] = Policy::LIMITS[ $name ];
			return [ 'type' => 'int', 'default' => $default, 'min' => $min, 'max' => $max ];
		};
		$text   = static fn( string $default, int $max = 120 ): array => [ 'type' => 'text', 'default' => $default, 'max' => $max ];
		$choice = static fn( array $choices, ?string $default = null ): array => [ 'type' => 'choice', 'choices' => $choices, 'default' => $default ?? $choices[0] ];
		$flag   = static fn( bool $on = false ): array => [ 'type' => 'flag', 'default' => $on ? '1' : '' ];

		self::$schema = [
			/* ورود و ثبت‌نام */
			'login_method'      => $choice( [ 'code', 'password', 'both' ] ),
			'priority'          => $choice( [ 'code', 'password' ] ),
			'reg_first_name'    => $choice( [ 'off', 'optional', 'required' ] ),
			'reg_last_name'     => $choice( [ 'off', 'optional', 'required' ] ),
			'reg_email'         => $choice( [ 'off', 'optional', 'required' ] ),
			'reg_password'      => $choice( [ 'off', 'optional', 'required' ] ),
			'role'              => [ 'type' => 'role', 'default' => '' ],
			'remember_days'     => $policy( 'remember' ),
			'redirect_login'    => [ 'type' => 'url', 'default' => '' ],
			'redirect_register' => [ 'type' => 'url', 'default' => '' ],
			'redirect_logout'   => [ 'type' => 'url', 'default' => '' ],
			'login_page'        => [ 'type' => 'page', 'default' => 0 ],
			// «clean» یعنی صفحهٔ ورود فقط کارت را نشان می‌دهد، بدون سربرگ و پابرگ قالب
			'page_template'     => $choice( [ 'clean', 'theme' ] ),
			'login_links'       => $flag( true ),
			'terms_mode'        => $choice( [ 'notice', 'none' ] ),
			'terms_url'         => [ 'type' => 'url', 'default' => '' ],
			'privacy_url'       => [ 'type' => 'url', 'default' => '' ],
			'terms_version'     => $text( '1', 20 ),

			/* کد تأیید و محدودیت‌ها (بازه از Policy) */
			'otp_length'        => $policy( 'length' ),
			'otp_ttl'           => $policy( 'ttl' ),
			'otp_tries'         => $policy( 'tries' ),
			'resend_wait'       => [ 'type' => 'int', 'default' => Policy::COOLDOWNS[0], 'min' => 30, 'max' => 180 ],
			'phone_hourly'      => $policy( 'phone_hourly' ),
			'phone_fails'       => $policy( 'phone_fails' ),
			'ip_hourly'         => $policy( 'ip_hourly' ),
			'ip_fails'          => $policy( 'ip_fails' ),
			'daily_budget'      => [ 'type' => 'int', 'default' => 300, 'min' => 20, 'max' => 100000 ],
			'staff_login'       => $choice( [ 'password', 'off' ] ),
			'proxy'             => $choice( [ 'none', 'cloudflare', 'arvan', 'custom' ] ),
			'proxy_header'      => [ 'type' => 'header', 'default' => '' ],
			'proxy_ranges'      => [ 'type' => 'ranges', 'default' => '' ],

			/* ظاهر فرم */
			'form_logo'         => [ 'type' => 'media', 'default' => 0 ],
			'logo_width'        => [ 'type' => 'int', 'default' => 112, 'min' => 40, 'max' => 240 ],
			'form_title'        => $text( 'ورود | ثبت‌نام' ),
			'form_subtitle'     => $text( '', 200 ),
			'phone_placeholder' => $text( 'شماره موبایل خود را وارد کنید' ),
			'button_text'       => $text( 'ورود', 40 ),
			'code_title'        => $text( 'کد تأیید' ),
			'code_text'         => $text( 'کد ارسال‌شده به شماره {phone} را وارد کنید', 200 ),
			'terms_text'        => [ 'type' => 'textarea', 'default' => 'ورود و ثبت‌نام شما به معنای پذیرش {terms} و {privacy} {site} است.', 'max' => 400 ],
			'terms_label'       => $text( 'قوانین و مقررات', 60 ),
			'privacy_label'     => $text( 'حریم خصوصی کاربران', 60 ),
			'form_image'        => [ 'type' => 'media', 'default' => 0 ],
			'image_side'        => $choice( [ 'end', 'start', 'none' ] ),
			'image_mobile'      => $choice( [ 'hide', 'top' ] ),
			'watermark'         => $text( '', 24 ),
			'color_primary'     => [ 'type' => 'color', 'default' => '#ff4d1c' ],
			'color_link'        => [ 'type' => 'color', 'default' => '#1a9be6' ],
			'color_panel'       => [ 'type' => 'color', 'default' => '#fff5f1' ],
			'color_text'        => [ 'type' => 'color', 'default' => '#141414' ],
			// فیلدها؛ رنگِ خالی یعنی «از رنگ اصلی/پیش‌فرض»
			'field_bg'          => [ 'type' => 'color', 'default' => '', 'empty' => true ],
			'field_line'        => [ 'type' => 'color', 'default' => '', 'empty' => true ],
			'focus_color'       => [ 'type' => 'color', 'default' => '', 'empty' => true ],
			'focus_bg'          => [ 'type' => 'color', 'default' => '', 'empty' => true ],
			'focus_shadow'      => $choice( [ 'glow', 'ring', 'line', 'none', 'custom' ] ),
			// سایهٔ CSS دلخواه؛ مثل 0 0 20px 0 #ff491a33 (تا سه لایه)
			'field_shadow'      => [ 'type' => 'shadow', 'default' => '' ],
			'focus_shadow_css'  => [ 'type' => 'shadow', 'default' => '' ],
			// چیدمان دسکتاپ: عرض کل کارت، سهم ستون فرم (بقیه برای تصویر) و کمینهٔ ارتفاع
			'card_width'        => [ 'type' => 'int', 'default' => 744, 'min' => 360, 'max' => 1600 ],
			'pane_ratio'        => [ 'type' => 'int', 'default' => 43, 'min' => 25, 'max' => 75 ],
			'card_height'       => [ 'type' => 'int', 'default' => 436, 'min' => 0, 'max' => 1000 ],
			// خانه‌های کد تأیید: ضلع مربع (۰ = خودکار، هم‌قد فیلدها) برای دسکتاپ و موبایل، و فاصله
			'otp_box'           => [ 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 96 ],
			'otp_box_mobile'    => [ 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 96 ],
			'otp_gap'           => [ 'type' => 'int', 'default' => 12, 'min' => 0, 'max' => 32 ],
			'radius'            => [ 'type' => 'int', 'default' => 12, 'min' => 0, 'max' => 28 ],
			'font'              => $choice( [ 'theme', 'vazirmatn' ] ),
			// وزیرمتنِ داخل افزونه برای کل پیشخوان وردپرس (نه فقط صفحهٔ دربان)
			'admin_font'        => $flag(),

			/* ووکامرس */
			'woo_account'       => $flag( true ),
			// مهمان در «حساب کاربری من» و زیرصفحه‌هایش به صفحهٔ ورود دربان برود
			'woo_account_redirect' => $flag(),
			'woo_checkout'      => $choice( [ 'suggest', 'required', 'redirect', 'blur', 'off' ] ),
			'woo_sync'          => $flag( true ),
			'woo_lock_phone'    => $flag( true ),
			'woo_phone_change'  => $flag( true ),
			'link_billing'      => $flag(),

			/* اطلاع‌رسانی */
			'welcome_register'  => $flag(),
			'welcome_login'     => $flag(),
			'admin_notify'      => $flag(),
			'admin_phone'       => [ 'type' => 'phone', 'default' => '' ],

			/* نگهداری */
			'delete_data'       => $flag(),
			'keep_phones'       => $flag( true ),
		];
		return self::$schema;
	}

	public static function defaults(): array {
		return array_map( static fn( $rule ) => $rule['default'], self::schema() );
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
		$rule = self::schema()[ $key ] ?? [];
		return max( (int) ( $rule['min'] ?? 0 ), min( (int) ( $rule['max'] ?? PHP_INT_MAX ), (int) self::get( $key ) ) );
	}

	public static function on( string $key ): bool {
		return ! empty( self::get( $key ) );
	}

	public static function flush(): void {
		self::$cache = null;
		Policy::flush();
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

	/**
	 * کلیدهای نیامده از $base (پیش‌فرض یا مقدار فعلی) می‌آیند؛ ورودی نامعتبر
	 * مقدار قبلی را نگه می‌دارد و کلید ناشناخته دور ریخته می‌شود.
	 */
	public static function sanitize( $input, ?array $base = null ): array {
		$input = is_array( $input ) ? $input : [];
		$out   = array_merge( self::defaults(), (array) $base );

		foreach ( self::schema() as $key => $rule ) {
			if ( array_key_exists( $key, $input ) ) {
				$value = self::clean( $rule, $input[ $key ] );
				if ( null !== $value ) {
					$out[ $key ] = $value;
				}
			}
		}

		if ( 'custom' === $out['proxy'] && ( '' === $out['proxy_header'] || '' === $out['proxy_ranges'] ) ) {
			$out['proxy'] = 'none';
		}

		self::flush();
		return array_intersect_key( $out, self::schema() );
	}

	/**
	 * سایهٔ CSS امن: تا سه لایه، هر لایه [inset] ۲ تا ۴ طول و حداکثر یک رنگ
	 * (#hex سه/چهار/شش/هشت رقمی، rgb/rgba/hsl/hsla یا transparent).
	 * عدد بی‌واحد غیرصفر px می‌گیرد. خروجی شکل یکدست است؛ null یعنی نامعتبر.
	 */
	public static function shadow( string $raw ): ?string {
		$raw = strtolower( trim( (string) preg_replace( '/\s+/', ' ', $raw ) ) );
		$raw = rtrim( $raw, '; ' );
		if ( '' === $raw || 'none' === $raw ) {
			return '' === $raw ? '' : 'none';
		}
		if ( strlen( $raw ) > 300 ) {
			return null;
		}
		// فاصله‌های داخل پرانتز موقتاً نشانه می‌گیرند تا هر رنگ یک توکن باشد
		$raw    = (string) preg_replace_callback(
			'/\([^()]*\)/',
			static fn( $m ) => str_replace( ' ', "\x01", (string) preg_replace( '/ ?([,\/]) ?/', '$1', str_replace( [ '( ', ' )' ], [ '(', ')' ], $m[0] ) ) ),
			$raw
		);
		$layers = preg_split( '/,(?![^(]*\))/', $raw );
		if ( count( $layers ) > 3 ) {
			return null;
		}
		$color = '/^(#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})|(?:rgba?|hsla?)\([0-9.,%\/deg\x01]+\)|[a-z]{3,20})$/';
		$out   = [];
		foreach ( $layers as $layer ) {
			$inset   = false;
			$lengths = [];
			$paint   = '';
			foreach ( explode( ' ', trim( $layer ) ) as $token ) {
				if ( 'inset' === $token && ! $inset ) {
					$inset = true;
				} elseif ( preg_match( '/^(-?(?:\d+|\d*\.\d+))(px|em|rem)?$/', $token, $m ) && count( $lengths ) < 4 ) {
					$unit      = $m[2] ?? '';
					$lengths[] = ( (float) $m[1] === 0.0 ) ? '0' : $m[1] . ( '' === $unit ? 'px' : $unit );
				} elseif ( '' === $paint && preg_match( $color, $token ) ) {
					$paint = $token;
				} else {
					return null;
				}
			}
			if ( count( $lengths ) < 2 ) {
				return null;
			}
			$out[] = trim( ( $inset ? 'inset ' : '' ) . implode( ' ', $lengths ) . ' ' . $paint );
		}
		return str_replace( "\x01", ' ', implode( ', ', $out ) );
	}

	/** @return mixed|null null یعنی ورودی نامعتبر */
	private static function clean( array $rule, $raw ) {
		$scalar = is_scalar( $raw ) ? (string) $raw : '';
		switch ( $rule['type'] ) {
			case 'choice':
				return in_array( $scalar, $rule['choices'], true ) ? $scalar : null;
			case 'flag':
				return empty( $raw ) || '0' === $scalar ? '' : '1';
			case 'int':
				$digits = preg_replace( '/[^\d\-]/', '', Phone::latin_digits( $scalar ) );
				return '' === $digits ? null : max( $rule['min'], min( $rule['max'], (int) $digits ) );
			case 'text':
				return mb_substr( sanitize_text_field( $scalar ), 0, $rule['max'] );
			case 'textarea':
				return mb_substr( sanitize_textarea_field( $scalar ), 0, $rule['max'] );
			case 'url':
				return esc_url_raw( trim( $scalar ), [ 'http', 'https' ] );
			case 'page':
				$id = absint( $scalar );
				return 0 === $id || 'page' === get_post_type( $id ) ? $id : null;
			case 'media':
				$id = absint( $scalar );
				return 0 === $id || wp_attachment_is_image( $id ) ? $id : null;
			case 'color':
				if ( '' === trim( $scalar ) && ! empty( $rule['empty'] ) ) {
					return '';
				}
				return preg_match( '/^#[0-9a-f]{6}$/i', trim( $scalar ) ) ? strtolower( trim( $scalar ) ) : null;
			case 'phone':
				return Phone::normalize( $scalar );
			case 'shadow':
				return self::shadow( $scalar );
			case 'role':
				// نقش کاربر تازه: هرگز نقشی که کار مدیریتی می‌کند
				$role   = sanitize_key( $scalar );
				$object = '' !== $role ? get_role( $role ) : null;
				return $object && ! Gate::privileged_caps( (array) ( $object->capabilities ?? [] ) ) ? $role : '';
			case 'header':
				return substr( (string) preg_replace( '/[^A-Za-z0-9\-]/', '', $scalar ), 0, 64 );
			case 'ranges':
				$ranges = [];
				foreach ( preg_split( '/[\s,]+/', $scalar, -1, PREG_SPLIT_NO_EMPTY ) as $range ) {
					[ $net ] = explode( '/', $range );
					if ( false !== @inet_pton( $net ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
						$ranges[] = $range;
					}
				}
				return implode( "\n", array_slice( array_unique( $ranges ), 0, 200 ) );
		}
		return null;
	}
}
