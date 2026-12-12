<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST ورود (darvazeh/v1). هر مسیر فقط ورودی را به Flow می‌دهد.
 *
 *   POST start     { phone, method?: "code" }
 *   POST code      { phone, purpose?: "auth"|"reset" }      ارسال دوباره
 *   POST verify    { phone, code, purpose? }
 *   POST password  { phone, password }
 *   POST staff     { ticket, password }                      نقش مدیریتی بعد از کد
 *   POST register  { ticket, first_name?, last_name?, email?, password? }
 *   POST forgot    { phone }
 *   POST reset     { ticket, password }
 *   POST phone/start|code|verify { phone, code? }      تغییر شماره، کاربر واردشده + X-WP-Nonce
 *
 * همه با redirect_to اختیاری. پاسخ موفق { step: code|password|staff_password|
 * register|reset|redirect|done, ... } است و خطا { code, message, data: { status,
 * field?, wait? } }.
 *
 * دفاع در برابر ورود جعلی از سایت دیگر (login CSRF): هستهٔ وردپرس برای REST
 * هر Origin را با credentials بازتاب می‌دهد و Content-Type را در preflight
 * می‌پذیرد، پس JSON به‌تنهایی کافی نیست. سرآیند X-Darvazeh را نه فرم HTML
 * می‌تواند بفرستد و نه اسکریپت سایت دیگر بدون preflight؛ Origin و
 * Sec-Fetch-Site هم سمت سرور بررسی می‌شوند. nonce نداریم تا صفحهٔ کش‌شده
 * nonce کهنه نداشته باشد.
 */
final class Rest {

	public const NAMESPACE = 'darvazeh/v1';
	public const HEADER    = 'X-Darvazeh';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
		add_filter( 'rest_post_dispatch', [ self::class, 'no_cache' ], 10, 3 );
		add_filter( 'rest_allowed_cors_headers', [ self::class, 'cors_headers' ] );
	}

	public static function url( string $route = '' ): string {
		return rest_url( self::NAMESPACE . '/' . ltrim( $route, '/' ) );
	}

	public static function register(): void {
		$routes = [
			'start'    => static fn( $r ) => Flow::start( self::s( $r, 'phone' ), 'code' === self::s( $r, 'method' ) ),
			'code'     => static fn( $r ) => Flow::resend( self::s( $r, 'phone' ), self::s( $r, 'purpose' ) ),
			'verify'   => static fn( $r ) => Flow::verify( self::s( $r, 'phone' ), self::s( $r, 'code' ), self::s( $r, 'purpose' ) ),
			'password' => static fn( $r ) => Flow::password( self::s( $r, 'phone' ), self::raw( $r, 'password' ) ),
			'staff'    => static fn( $r ) => Flow::staff( self::s( $r, 'ticket' ), self::raw( $r, 'password' ) ),
			'register' => static fn( $r ) => Flow::register(
				self::s( $r, 'ticket' ),
				[
					'first_name' => self::s( $r, 'first_name' ),
					'last_name'  => self::s( $r, 'last_name' ),
					'email'      => self::s( $r, 'email' ),
					'password'   => self::raw( $r, 'password' ),
				]
			),
			'forgot'   => static fn( $r ) => Flow::forgot( self::s( $r, 'phone' ) ),
			'reset'    => static fn( $r ) => Flow::reset( self::s( $r, 'ticket' ), self::raw( $r, 'password' ) ),
			// تغییر شماره: کاربر واردشده، با nonce وردپرس (X-WP-Nonce) تا کوکی معتبر باشد
			'phone/start'  => static fn( $r ) => Flow::change_start( self::s( $r, 'phone' ) ),
			'phone/code'   => static fn( $r ) => Flow::resend( self::s( $r, 'phone' ), Otp::CHANGE ),
			'phone/verify' => static fn( $r ) => Flow::change_verify( self::s( $r, 'phone' ), self::s( $r, 'code' ) ),
		];

		foreach ( $routes as $route => $handler ) {
			register_rest_route(
				self::NAMESPACE,
				'/' . $route,
				[
					'methods'             => 'POST',
					'permission_callback' => [ self::class, 'same_site' ],
					'callback'            => static function ( $request ) use ( $handler ) {
						// بدون جدول‌ها هیچ محدودیتی اتمی نیست؛ بسته ماندن بهتر از باز ماندن بی‌دفاع است
						if ( ! \Darvazeh\Data\Schema::installed() ) {
							return Flow::error( 'unavailable', __( 'ورود با پیامک موقتاً در دسترس نیست.', 'darvazeh' ), 503 );
						}
						$result = $handler( $request );
						if ( is_wp_error( $result ) ) {
							return $result;
						}
						if ( 'done' === ( $result['step'] ?? '' ) && '' === ( $result['redirect'] ?? '' ) ) {
							$result['redirect'] = wp_validate_redirect( self::s( $request, 'redirect_to' ), '' );
						}
						return rest_ensure_response( $result );
					},
				]
			);
		}
	}

	/**
	 * فقط درخواست اسکریپت همین سایت.
	 *
	 * @return true|\WP_Error
	 */
	public static function same_site( \WP_REST_Request $request ) {
		$deny = new \WP_Error( 'forbidden_origin', __( 'این درخواست از این صفحه پذیرفته نیست؛ صفحه را تازه کنید.', 'darvazeh' ), [ 'status' => 403 ] );

		if ( '1' !== (string) $request->get_header( 'x_darvazeh' ) ) {
			return $deny;
		}
		$fetch = strtolower( (string) $request->get_header( 'sec_fetch_site' ) );
		if ( '' !== $fetch && ! in_array( $fetch, [ 'same-origin', 'none' ], true ) && ! self::origin_allowed( (string) $request->get_header( 'origin' ) ) ) {
			return $deny;
		}
		$origin = (string) $request->get_header( 'origin' );
		if ( '' !== $origin && ! self::origin_allowed( $origin ) ) {
			return $deny;
		}
		return true;
	}

	public static function origin_allowed( string $origin ): bool {
		if ( '' === $origin || 'null' === $origin ) {
			return false;
		}
		$allowed = [ self::origin_of( home_url() ), self::origin_of( site_url() ) ];
		$allowed = (array) apply_filters( 'darvazeh_allowed_origins', array_values( array_unique( array_filter( $allowed ) ) ) );
		return in_array( self::origin_of( $origin ), array_map( [ self::class, 'origin_of' ], $allowed ), true );
	}

	private static function origin_of( string $url ): string {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) ) {
			return '';
		}
		$scheme = strtolower( (string) ( $parts['scheme'] ?? 'https' ) );
		$port   = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
		return $scheme . '://' . strtolower( (string) $parts['host'] ) . ':' . $port;
	}

	/**
	 * سرآیندهای ضدکش روی همهٔ پاسخ‌های ورود، حتی خطا؛ تا LiteSpeed، CDN یا
	 * افزونهٔ کش پاسخ یک کاربر را به دیگری ندهند.
	 */
	public static function no_cache( $response, $server, $request ) {
		if ( ! $request instanceof \WP_REST_Request || 0 !== strpos( $request->get_route(), '/' . self::NAMESPACE . '/' ) || ! $response instanceof \WP_HTTP_Response ) {
			return $response;
		}
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private' );
		$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'X-Robots-Tag', 'noindex' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'darvazeh' );
		return $response;
	}

	/** @param string[] $headers */
	public static function cors_headers( array $headers ): array {
		// فقط برای مبدأهای مجاز معنا دارد؛ same_site بقیه را رد می‌کند
		$headers[] = self::HEADER;
		return $headers;
	}

	private static function s( $request, string $key ): string {
		$value = $request->get_param( $key );
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	private static function raw( $request, string $key ): string {
		$value = $request->get_param( $key );
		return is_scalar( $value ) ? (string) $value : '';
	}
}
