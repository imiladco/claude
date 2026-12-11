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
 *   POST verify    { phone, code, purpose?, remember? }
 *   POST password  { phone, password, remember? }
 *   POST register  { ticket, first_name?, last_name?, email?, password?, remember? }
 *   POST forgot    { phone }
 *   POST reset     { ticket, password, remember? }
 *
 * پاسخ موفق همیشه { step: code|password|register|reset|done, ... } است.
 */
final class Rest {

	public const NAMESPACE = 'darvazeh/v1';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
	}

	public static function url( string $route = '' ): string {
		return rest_url( self::NAMESPACE . '/' . ltrim( $route, '/' ) );
	}

	public static function register(): void {
		$routes = [
			'start'    => static function ( $r ) {
				return Flow::start( self::s( $r, 'phone' ), 'code' === self::s( $r, 'method' ) );
			},
			'code'     => static function ( $r ) {
				return Flow::resend( self::s( $r, 'phone' ), self::s( $r, 'purpose' ) );
			},
			'verify'   => static function ( $r ) {
				return Flow::verify( self::s( $r, 'phone' ), self::s( $r, 'code' ), self::s( $r, 'purpose' ), self::b( $r, 'remember' ) );
			},
			'password' => static function ( $r ) {
				return Flow::password( self::s( $r, 'phone' ), (string) $r->get_param( 'password' ), self::b( $r, 'remember' ) );
			},
			'register' => static function ( $r ) {
				return Flow::register(
					self::s( $r, 'ticket' ),
					[
						'first_name' => self::s( $r, 'first_name' ),
						'last_name'  => self::s( $r, 'last_name' ),
						'email'      => self::s( $r, 'email' ),
						'password'   => (string) $r->get_param( 'password' ),
					],
					self::b( $r, 'remember' )
				);
			},
			'forgot'   => static function ( $r ) {
				return Flow::forgot( self::s( $r, 'phone' ) );
			},
			'reset'    => static function ( $r ) {
				return Flow::reset( self::s( $r, 'ticket' ), (string) $r->get_param( 'password' ), self::b( $r, 'remember' ) );
			},
		];

		foreach ( $routes as $route => $handler ) {
			register_rest_route(
				self::NAMESPACE,
				'/' . $route,
				[
					'methods'             => 'POST',
					'permission_callback' => '__return_true',
					'callback'            => static function ( $request ) use ( $handler ) {
						$result = $handler( $request );
						if ( is_wp_error( $result ) ) {
							return $result;
						}
						$response = rest_ensure_response( $result );
						$response->header( 'Cache-Control', 'no-store' );
						return $response;
					},
				]
			);
		}
	}

	private static function s( $request, string $key ): string {
		$value = $request->get_param( $key );
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	private static function b( $request, string $key ): bool {
		return in_array( $request->get_param( $key ), [ true, 1, '1', 'true', 'on', 'yes' ], true );
	}
}
