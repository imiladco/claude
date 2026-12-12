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
			'log/clear' => 'clear_log',
			'preview'   => 'preview',
		];
		foreach ( $routes as $route => $method ) {
			register_rest_route(
				self::NS,
				'/admin/' . $route,
				[
					'methods'             => 'POST',
					'permission_callback' => [ self::class, 'allowed' ],
					'callback'            => in_array( $route, [ 'test', 'check', 'preview' ], true )
						? static function ( \WP_REST_Request $request ) use ( $method ) {
							// این مسیرها با پیش‌نویس فرم کار می‌کنند، نه تنظیمات ذخیره‌شده
							self::use_draft( $request );
							try {
								return self::$method( $request );
							} finally {
								self::drop_draft();
							}
						}
						: [ self::class, $method ],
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
					// فقط «دارد/ندارد»؛ مقدار راز هرگز به مرورگر نمی‌رود
					$secrets[ $id ][ $key ] = Sms_Settings::managed( $id, $key ) ? 'managed' : '' !== (string) $config[ $key ];
					$config[ $key ]         = '';
				}
			}
			$sms['gateways'][ $id ] = $config;
		}

		$auth                = Auth_Settings::all();
		$auth['daily_budget'] = Auth_Settings::int( 'daily_budget' );
		$auth['admin_phone'] = '' !== (string) $auth['admin_phone'] ? Phone::local( (string) $auth['admin_phone'] ) : '';

		return [
			'state'    => [ 'sms' => $sms, 'auth' => $auth ],
			'secrets'  => $secrets,
			'problems' => Plugin::problems(),
			'log'      => Log::all(),
			'stats'    => Log::stats(),
			'media'    => self::media( $auth ),
			'loginPageUrl' => (int) $auth['login_page'] > 0 ? (string) get_permalink( (int) $auth['login_page'] ) : '',
		];
	}

	/** نشانی پیش‌نمایش تصویرهای انتخاب‌شده */
	private static function media( array $auth ): array {
		$out = [];
		foreach ( [ 'form_logo', 'form_image' ] as $key ) {
			$id          = (int) $auth[ $key ];
			$out[ $key ] = $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '';
		}
		return $out;
	}

	/** @var array<string, \Closure> فیلترهای پیش‌نویسِ نشسته روی همین درخواست */
	private static array $draft = [];

	/** پیش‌نویس فرم را برای همین درخواست جای تنظیمات ذخیره‌شده بنشان */
	private static function use_draft( \WP_REST_Request $request ): void {
		$sms = $request->get_param( 'sms' );
		if ( is_array( $sms ) ) {
			$clean   = Sms_Settings::sanitize( $sms );
			$secrets = Sms_Settings::sanitize_secrets( $sms );
			self::draft( Sms_Settings::OPTION, $clean );
			self::draft( Sms_Settings::SECRETS, $secrets );
		}
		$auth = $request->get_param( 'auth' );
		if ( is_array( $auth ) ) {
			self::draft( Auth_Settings::OPTION, Auth_Settings::sanitize( $auth ) );
			Auth_Settings::flush();
		}
	}

	private static function draft( string $option, array $value ): void {
		self::$draft[ $option ] = static fn() => $value;
		add_filter( 'pre_option_' . $option, self::$draft[ $option ] );
	}

	/** برداشتن پیش‌نویس؛ تا در همان پردازه (ووکامرس، کران، آزمون) جای تنظیمات واقعی نماند */
	private static function drop_draft(): void {
		foreach ( self::$draft as $option => $fn ) {
			remove_filter( 'pre_option_' . $option, $fn );
		}
		self::$draft = [];
		Auth_Settings::flush();
	}

	/* ---------------- مسیرها ---------------- */

	public static function save( \WP_REST_Request $request ) {
		$sms  = $request->get_param( 'sms' );
		$auth = $request->get_param( 'auth' );
		if ( ! is_array( $sms ) || ! is_array( $auth ) ) {
			return new \WP_Error( 'bad_request', __( 'درخواست نامعتبر است.', 'darvazeh' ), [ 'status' => 400 ] );
		}

		Sms_Settings::save( $sms );
		update_option( Auth_Settings::OPTION, Auth_Settings::sanitize( $auth ), false );
		Auth_Settings::flush();
		\Darvazeh\Support\Ip::reset();
		if ( 'arvan' === Auth_Settings::get( 'proxy' ) ) {
			\Darvazeh\Support\Ip::refresh_arvan();
		}

		return rest_ensure_response( self::state() );
	}

	public static function test( \WP_REST_Request $request ) {
		$id    = sanitize_key( (string) $request->get_param( 'gateway' ) );
		$event = sanitize_key( (string) $request->get_param( 'event' ) );
		$phone = Phone::normalize( (string) $request->get_param( 'phone' ) );

		if ( '' === $phone ) {
			return new \WP_Error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), [ 'status' => 400 ] );
		}
		if ( ! isset( Events::all()[ $event ] ) || ! Registry::get( $id ) ) {
			return new \WP_Error( 'bad_request', __( 'درخواست نامعتبر است.', 'darvazeh' ), [ 'status' => 400 ] );
		}

		$code   = \Darvazeh\Auth\Otp::generate();
		$vars   = Events::vars( Phone::local( $phone ), wp_get_current_user(), [ 'code' => $code ] );
		$result = Sender::via( $id, $event, Phone::local( $phone ), $vars );
		Log::add( $event, Phone::local( $phone ), $result );

		return rest_ensure_response( self::result( $result ) + [ 'sample_code' => $result->ok ? $code : '', 'log' => Log::all(), 'stats' => Log::stats() ] );
	}

	public static function check( \WP_REST_Request $request ) {
		$id      = sanitize_key( (string) $request->get_param( 'gateway' ) );
		$gateway = Registry::get( $id );
		if ( ! $gateway ) {
			return new \WP_Error( 'bad_request', __( 'درخواست نامعتبر است.', 'darvazeh' ), [ 'status' => 400 ] );
		}
		$config = Sms_Settings::gateway( $id );
		if ( ! $gateway->ready( $config ) ) {
			return rest_ensure_response( self::result( Result::fail( Result::CONFIG, 'not_configured', __( 'اول اطلاعات اتصال را کامل کنید.', 'darvazeh' ) ) ) );
		}
		$result = $gateway->check( $config );
		if ( null === $result ) {
			$result = Result::fail( Result::CONFIG, 'unsupported', __( 'این سامانه بررسی اعتبار ندارد؛ با ارسال آزمایشی امتحان کنید.', 'darvazeh' ) );
		}
		return rest_ensure_response( self::result( $result ) );
	}

	/**
	 * HTML فرم با پیش‌نویس تنظیمات، برای پیش‌نمایش زندهٔ «ظاهر فرم».
	 * همان Form::render سایت است؛ پیش‌نمایش و سایت هرگز از هم جدا نمی‌شوند.
	 */
	public static function preview( \WP_REST_Request $request ) {
		$html = \Darvazeh\Front\Form::render(
			[
				'context' => 'page',
				'preview' => true,
				'step'    => sanitize_key( (string) $request->get_param( 'step' ) ),
			]
		);
		return rest_ensure_response( [ 'html' => $html ] );
	}

	public static function clear_log() {
		Log::clear();
		return rest_ensure_response( [ 'log' => [], 'stats' => [] ] );
	}

	private static function result( Result $result ): array {
		return [
			'ok'      => $result->ok,
			'class'   => $result->class,
			'code'    => $result->code,
			'message' => $result->message,
			'raw'     => $result->raw,
		];
	}
}
