<?php
namespace Darvazeh\Admin;

use Darvazeh\Auth\Phone;
use Darvazeh\Auth\Settings as Auth_Settings;
use Darvazeh\Plugin;
use Darvazeh\Sms\Events;
use Darvazeh\Sms\Log;
use Darvazeh\Sms\Registry;
use Darvazeh\Sms\Result;
use Darvazeh\Sms\Sender;
use Darvazeh\Sms\Settings as Sms_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST پیشخوان (darvazeh/v1/admin/*) — فقط مدیر.
 *
 * ارسال آزمایشی و بررسی اتصال با «پیش‌نویس» فرم انجام می‌شود، نه تنظیمات
 * ذخیره‌شده؛ مدیر بدون ذخیره کردن امتحان می‌کند. رازهای خالیِ پیش‌نویس
 * همان مقدار ذخیره‌شده را می‌گیرند.
 */
final class Api {

	public const NS = 'darvazeh/v1';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
	}

	public static function register(): void {
		$routes = [
			'settings'  => 'save',
			'test'      => 'test',
			'check'     => 'check',
			'import'    => 'import',
			'log/clear' => 'clear_log',
		];
		foreach ( $routes as $route => $method ) {
			register_rest_route(
				self::NS,
				'/admin/' . $route,
				[
					'methods'             => 'POST',
					'permission_callback' => [ self::class, 'allowed' ],
					'callback'            => [ self::class, $method ],
				]
			);
		}
	}

	public static function allowed(): bool {
		return current_user_can( Page::CAP );
	}

	/* ---------------- وضعیت ---------------- */

	/** وضعیت کامل برای اپ (رازها خالی؛ فقط «دارد/ندارد») */
	public static function state(): array {
		$saved   = Sms_Settings::get();
		$secrets = [];
		$sms     = [
			'gateway'  => (string) $saved['gateway'],
			'backup'   => (string) $saved['backup'],
			'failover' => (string) $saved['failover'],
			'gateways' => [],
		];
		foreach ( Registry::all() as $id => $gateway ) {
			$config = Sms_Settings::gateway( $id );
			foreach ( $gateway->fields() as $key => $field ) {
				if ( 'secret' === $field['type'] ) {
					$secrets[ $id ][ $key ] = '' !== (string) $config[ $key ];
					$config[ $key ]         = '';
				}
			}
			$sms['gateways'][ $id ] = $config;
		}

		$auth                = Auth_Settings::all();
		$auth['admin_phone'] = '' !== (string) $auth['admin_phone'] ? Phone::local( (string) $auth['admin_phone'] ) : '';

		return [
			'state'    => [ 'sms' => $sms, 'auth' => $auth ],
			'secrets'  => $secrets,
			'problems' => Plugin::problems(),
			'log'      => Log::all(),
			'stats'    => Log::stats(),
		];
	}

	/** پیش‌نویس فرم را برای همین درخواست جای تنظیمات ذخیره‌شده بنشان */
	private static function use_draft( \WP_REST_Request $request ): void {
		$sms = $request->get_param( 'sms' );
		if ( is_array( $sms ) ) {
			$clean = Sms_Settings::sanitize( $sms );
			add_filter( 'pre_option_' . Sms_Settings::OPTION, static function () use ( $clean ) {
				return $clean;
			} );
		}
		$auth = $request->get_param( 'auth' );
		if ( is_array( $auth ) ) {
			$clean = Auth_Settings::sanitize( $auth );
			add_filter( 'pre_option_' . Auth_Settings::OPTION, static function () use ( $clean ) {
				return $clean;
			} );
			Auth_Settings::flush();
		}
	}

	/* ---------------- مسیرها ---------------- */

	public static function save( \WP_REST_Request $request ) {
		$sms  = $request->get_param( 'sms' );
		$auth = $request->get_param( 'auth' );
		if ( ! is_array( $sms ) || ! is_array( $auth ) ) {
			return new \WP_Error( 'bad_request', __( 'درخواست نامعتبر است.', 'darvazeh' ), [ 'status' => 400 ] );
		}

		update_option( Sms_Settings::OPTION, Sms_Settings::sanitize( $sms ), true );
		update_option( Auth_Settings::OPTION, Auth_Settings::sanitize( $auth ), true );
		Auth_Settings::flush();

		return rest_ensure_response( self::state() );
	}

	public static function test( \WP_REST_Request $request ) {
		self::use_draft( $request );

		$id    = sanitize_key( (string) $request->get_param( 'gateway' ) );
		$event = sanitize_key( (string) $request->get_param( 'event' ) );
		$phone = Phone::normalize( (string) $request->get_param( 'phone' ) );

		if ( '' === $phone ) {
			return new \WP_Error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), [ 'status' => 400 ] );
		}
		if ( ! isset( Events::all()[ $event ] ) || ! Registry::get( $id ) ) {
			return new \WP_Error( 'bad_request', __( 'درخواست نامعتبر است.', 'darvazeh' ), [ 'status' => 400 ] );
		}

		$length = Auth_Settings::int( 'code_length' );
		$code   = (string) random_int( 10 ** ( $length - 1 ), 10 ** $length - 1 );
		$vars   = Events::vars( Phone::local( $phone ), wp_get_current_user(), [ 'code' => $code ] );
		$result = Sender::via( $id, $event, Phone::local( $phone ), $vars );
		Log::add( $event, Phone::local( $phone ), $result );

		return rest_ensure_response( self::result( $result ) + [ 'sample_code' => $result->ok ? $code : '', 'log' => Log::all(), 'stats' => Log::stats() ] );
	}

	public static function check( \WP_REST_Request $request ) {
		self::use_draft( $request );

		$id      = sanitize_key( (string) $request->get_param( 'gateway' ) );
		$gateway = Registry::get( $id );
		if ( ! $gateway ) {
			return new \WP_Error( 'bad_request', __( 'درخواست نامعتبر است.', 'darvazeh' ), [ 'status' => 400 ] );
		}
		$config = Sms_Settings::gateway( $id );
		if ( ! $gateway->ready( $config ) ) {
			return rest_ensure_response( self::result( Result::fail( 'not_configured', __( 'اول اطلاعات اتصال را کامل کنید.', 'darvazeh' ) ) ) );
		}
		$result = $gateway->check( $config );
		if ( null === $result ) {
			$result = Result::fail( 'unsupported', __( 'این سامانه بررسی اعتبار ندارد؛ با ارسال آزمایشی امتحان کنید.', 'darvazeh' ) );
		}
		return rest_ensure_response( self::result( $result ) );
	}

	public static function import( \WP_REST_Request $request ) {
		$sms  = $request->get_param( 'sms' );
		$auth = $request->get_param( 'auth' );
		$out  = Ehraz::import( is_array( $sms ) ? $sms : [], is_array( $auth ) ? $auth : [] );
		if ( null === $out ) {
			return new \WP_Error( 'not_found', __( 'تنظیماتی از افزونهٔ «احراز» پیدا نشد.', 'darvazeh' ), [ 'status' => 404 ] );
		}
		return rest_ensure_response( $out );
	}

	public static function clear_log() {
		Log::clear();
		return rest_ensure_response( [ 'log' => [], 'stats' => [] ] );
	}

	private static function result( Result $result ): array {
		return [
			'ok'      => $result->ok,
			'code'    => $result->code,
			'message' => $result->message,
			'raw'     => $result->raw,
		];
	}
}
