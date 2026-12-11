<?php
namespace Darvazeh\Auth;

use Darvazeh\Sms\Events;
use Darvazeh\Sms\Sender;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * منطق ورود/ثبت‌نام/بازیابی، مستقل از رابط کاربری.
 *
 * هر متد یا آرایهٔ «مرحلهٔ بعد» برمی‌گرداند یا WP_Error با کد ثابت،
 * پیام فارسی و status. ویجت/فرم هر طراحی‌ای داشته باشد فقط همین مرحله‌ها را
 * دنبال می‌کند:
 *
 *   start ─► code ─► verify ─► done
 *                         ├──► register (بلیت) ─► done
 *         └► password ───────────────────────────► done
 *   forgot ─► code ─► verify(reset) ─► reset (بلیت) ─► done
 */
final class Flow {

	/* ---------------- مرحله‌ها ---------------- */

	/** @return array|\WP_Error */
	public static function start( string $raw_phone, bool $want_code = false ) {
		if ( is_user_logged_in() ) {
			return self::error( 'logged_in', __( 'شما وارد حساب خود شده‌اید.', 'darvazeh' ), 409 );
		}

		$phone = Phone::normalize( $raw_phone );
		if ( '' === $phone ) {
			return self::error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), 400, [ 'field' => 'phone' ] );
		}

		$user   = Users::find( $phone );
		$method = (string) Settings::get( 'login_method' );

		$password_first = 'password' === $method || ( 'both' === $method && 'password' === Settings::get( 'priority' ) && ! $want_code );
		if ( $user && $password_first ) {
			return [
				'step'       => 'password',
				'registered' => true,
				'phone'      => Phone::mask( $phone ),
				'can_code'   => 'both' === $method,
			];
		}

		return self::send_code( Otp::AUTH, $phone, $user ? Events::LOGIN_OTP : Events::REGISTER_OTP, false, $user );
	}

	/** ارسال دوباره (از سامانهٔ پشتیبان، اگر تعریف شده) — @return array|\WP_Error */
	public static function resend( string $raw_phone, string $purpose ) {
		$phone = Phone::normalize( $raw_phone );
		if ( '' === $phone ) {
			return self::error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), 400, [ 'field' => 'phone' ] );
		}

		$user = Users::find( $phone );
		if ( Otp::RESET === $purpose ) {
			if ( ! $user ) {
				return self::not_registered();
			}
			return self::send_code( Otp::RESET, $phone, Events::RESET_OTP, true, $user );
		}

		return self::send_code( Otp::AUTH, $phone, $user ? Events::LOGIN_OTP : Events::REGISTER_OTP, true, $user );
	}

	/** «رمز را فراموش کرده‌ام» — @return array|\WP_Error */
	public static function forgot( string $raw_phone ) {
		$phone = Phone::normalize( $raw_phone );
		if ( '' === $phone ) {
			return self::error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), 400, [ 'field' => 'phone' ] );
		}
		$user = Users::find( $phone );
		if ( ! $user ) {
			return self::not_registered();
		}
		return self::send_code( Otp::RESET, $phone, Events::RESET_OTP, false, $user );
	}

	/** @return array|\WP_Error */
	public static function verify( string $raw_phone, string $code, string $purpose = Otp::AUTH, bool $remember = false ) {
		$purpose = Otp::RESET === $purpose ? Otp::RESET : Otp::AUTH;
		$phone   = Phone::normalize( $raw_phone );
		if ( '' === $phone ) {
			return self::error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), 400, [ 'field' => 'phone' ] );
		}
		if ( $locked = self::locked() ) {
			return $locked;
		}

		$status = Otp::verify( $purpose, $phone, $code );
		if ( Otp::OK !== $status ) {
			self::failed();
			switch ( $status ) {
				case Otp::EXPIRED:
					return self::error( 'code_expired', __( 'کد منقضی شده است؛ کد تازه بگیرید.', 'darvazeh' ), 410, [ 'field' => 'code' ] );
				case Otp::LOCKED:
					return self::error( 'code_locked', __( 'تعداد تلاش‌ها زیاد بود و کد باطل شد؛ کد تازه بگیرید.', 'darvazeh' ), 429, [ 'field' => 'code' ] );
				case Otp::MISSING:
					return self::error( 'code_missing', __( 'کدی برای این شماره فرستاده نشده یا منقضی شده است؛ کد تازه بگیرید.', 'darvazeh' ), 400, [ 'field' => 'code' ] );
				default:
					return self::error( 'code_invalid', __( 'کد وارد شده درست نیست.', 'darvazeh' ), 400, [ 'field' => 'code' ] );
			}
		}

		self::clear_failures();
		$user = Users::find( $phone );

		if ( Otp::RESET === $purpose ) {
			if ( ! $user ) {
				return self::not_registered();
			}
			return [ 'step' => 'reset', 'ticket' => Tickets::issue( Otp::RESET, $phone ) ];
		}

		if ( $user ) {
			Users::attach( $user, $phone );
			self::notify( Events::WELCOME_LOGIN, 'welcome_login', $phone, $user );
			return self::login( $user, $remember, 'login' );
		}

		$fields = Settings::register_fields();
		if ( $fields ) {
			return [
				'step'   => 'register',
				'ticket' => Tickets::issue( Otp::AUTH, $phone ),
				'fields' => $fields,
				'phone'  => Phone::mask( $phone ),
			];
		}

		return self::finish_register( $phone, [], $remember );
	}

	/** @return array|\WP_Error */
	public static function password( string $raw_phone, string $password, bool $remember = false ) {
		if ( 'code' === Settings::get( 'login_method' ) ) {
			return self::error( 'method_disabled', __( 'ورود با رمز عبور غیرفعال است.', 'darvazeh' ), 403 );
		}
		$phone = Phone::normalize( $raw_phone );
		if ( '' === $phone ) {
			return self::error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), 400, [ 'field' => 'phone' ] );
		}
		if ( '' === $password ) {
			return self::error( 'password_empty', __( 'رمز عبور را وارد کنید.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
		}
		if ( $locked = self::locked() ) {
			return $locked;
		}

		$user = Users::find( $phone );
		if ( ! $user ) {
			return self::not_registered();
		}

		// wp_authenticate تا افزونه‌های امنیتی (محدودیت ورود، 2FA…) هم دخالت کنند
		$auth = wp_authenticate( $user->user_login, $password );
		if ( is_wp_error( $auth ) || ! $auth instanceof \WP_User ) {
			self::failed();
			return self::error( 'password_wrong', __( 'رمز عبور درست نیست.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
		}

		self::clear_failures();
		self::notify( Events::WELCOME_LOGIN, 'welcome_login', $phone, $auth );
		return self::login( $auth, $remember, 'login' );
	}

	/** @return array|\WP_Error */
	public static function register( string $ticket, array $input, bool $remember = false ) {
		$phone = Tickets::phone( $ticket, Otp::AUTH );
		if ( '' === $phone ) {
			return self::error( 'ticket_invalid', __( 'زمان تکمیل ثبت‌نام گذشته است؛ دوباره شماره را وارد کنید.', 'darvazeh' ), 410 );
		}

		// اگر در این فاصله حسابی با همین شماره ساخته شده، شماره تأیید شده است: ورود
		if ( $user = Users::find( $phone ) ) {
			Tickets::consume( $ticket );
			Users::attach( $user, $phone );
			return self::login( $user, $remember, 'login' );
		}

		$data = self::validate_fields( $input );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$done = self::finish_register( $phone, $data, $remember );
		if ( ! is_wp_error( $done ) ) {
			Tickets::consume( $ticket );
		}
		return $done;
	}

	/** @return array|\WP_Error */
	public static function reset( string $ticket, string $password, bool $remember = false ) {
		$phone = Tickets::phone( $ticket, Otp::RESET );
		if ( '' === $phone ) {
			return self::error( 'ticket_invalid', __( 'زمان تغییر رمز گذشته است؛ دوباره کد بگیرید.', 'darvazeh' ), 410 );
		}
		if ( $bad = self::weak_password( $password ) ) {
			return $bad;
		}
		$user = Users::find( $phone );
		if ( ! $user ) {
			return self::not_registered();
		}

		wp_set_password( $password, $user->ID );
		Tickets::consume( $ticket );
		Users::attach( $user, $phone );
		do_action( 'darvazeh_password_reset', $user );

		return self::login( get_user_by( 'id', $user->ID ) ?: $user, $remember, 'reset' );
	}

	/* ---------------- داخلی ---------------- */

	/** @return array|\WP_Error */
	private static function send_code( string $purpose, string $phone, string $event, bool $resend, ?\WP_User $user ) {
		$base = [
			'step'       => 'code',
			'purpose'    => $purpose,
			'registered' => (bool) $user,
			'phone'      => Phone::mask( $phone ),
			'length'     => Settings::int( 'code_length' ),
		];

		// برگشت به مرحلهٔ کد (رفرش، دکمهٔ «ویرایش شماره» و برگشت): کد قبلی هنوز معتبر است
		$wait = Otp::cooldown( $purpose, $phone );
		if ( $wait > 0 ) {
			if ( $resend ) {
				return self::error( 'cooldown', sprintf( /* translators: %d: seconds */ __( 'برای ارسال دوباره %d ثانیه صبر کنید.', 'darvazeh' ), $wait ), 429, [ 'wait' => $wait ] );
			}
			if ( Otp::active( $purpose, $phone ) ) {
				return $base + [ 'sent' => false, 'expires_in' => Otp::ttl( $purpose, $phone ), 'resend_in' => $wait ];
			}
		}

		if ( ! Throttle::hit( 'ip_send', Throttle::ip(), Settings::int( 'ip_hourly' ), HOUR_IN_SECONDS ) ) {
			return self::error( 'ip_limit', __( 'درخواست‌های زیادی از شبکهٔ شما رسیده است؛ کمی بعد تلاش کنید.', 'darvazeh' ), 429, [ 'wait' => Throttle::wait( 'ip_send', Throttle::ip() ) ] );
		}

		$issued = Otp::issue( $purpose, $phone );
		if ( ! $issued['ok'] ) {
			$wait = (int) ( $issued['wait'] ?? 0 );
			return 'phone_limit' === $issued['error']
				? self::error( 'phone_limit', sprintf( /* translators: %d: minutes */ __( 'برای این شماره کد زیادی فرستاده شده؛ %d دقیقهٔ دیگر تلاش کنید.', 'darvazeh' ), max( 1, (int) ceil( $wait / 60 ) ) ), 429, [ 'wait' => $wait ] )
				: self::error( 'cooldown', sprintf( /* translators: %d: seconds */ __( 'برای ارسال دوباره %d ثانیه صبر کنید.', 'darvazeh' ), $wait ), 429, [ 'wait' => $wait ] );
		}

		$result = Sender::send( $event, Phone::local( $phone ), Events::vars( Phone::local( $phone ), $user, [ 'code' => $issued['code'] ] ), $resend );
		if ( ! $result->ok ) {
			Otp::revoke( $purpose, $phone );
			return self::error( 'sms_failed', __( 'ارسال پیامک ممکن نشد؛ چند لحظه بعد دوباره تلاش کنید.', 'darvazeh' ), 503 );
		}

		return $base + [ 'sent' => true, 'expires_in' => Settings::int( 'code_ttl' ), 'resend_in' => Settings::int( 'resend_after' ) ];
	}

	/** @return array|\WP_Error */
	private static function finish_register( string $phone, array $data, bool $remember ) {
		$user = Users::create( $phone, $data );
		if ( is_wp_error( $user ) ) {
			return self::error( 'register_failed', $user->get_error_message() ?: __( 'ساخت حساب ممکن نشد.', 'darvazeh' ), 500 );
		}

		self::notify( Events::WELCOME_REGISTER, 'welcome_register', $phone, $user );
		if ( Settings::on( 'admin_notify' ) && '' !== (string) Settings::get( 'admin_phone' ) ) {
			Sender::send( Events::ADMIN_NEW_USER, Phone::local( (string) Settings::get( 'admin_phone' ) ), Events::vars( Phone::local( $phone ), $user ) );
		}

		return self::login( $user, $remember, 'register' );
	}

	/** @return array|\WP_Error */
	private static function validate_fields( array $input ) {
		$fields = Settings::register_fields();
		$data   = [];

		foreach ( [ 'first_name' => __( 'نام', 'darvazeh' ), 'last_name' => __( 'نام خانوادگی', 'darvazeh' ) ] as $key => $label ) {
			if ( ! isset( $fields[ $key ] ) ) {
				continue;
			}
			$value = trim( sanitize_text_field( (string) ( $input[ $key ] ?? '' ) ) );
			if ( 'required' === $fields[ $key ] && '' === $value ) {
				/* translators: %s: field label */
				return self::error( 'field_required', sprintf( __( '%s را وارد کنید.', 'darvazeh' ), $label ), 400, [ 'field' => $key ] );
			}
			if ( function_exists( 'mb_strlen' ) ? mb_strlen( $value ) > 50 : strlen( $value ) > 100 ) {
				/* translators: %s: field label */
				return self::error( 'field_long', sprintf( __( '%s خیلی طولانی است.', 'darvazeh' ), $label ), 400, [ 'field' => $key ] );
			}
			$data[ $key ] = $value;
		}

		if ( isset( $fields['email'] ) ) {
			$email = trim( (string) ( $input['email'] ?? '' ) );
			if ( '' === $email && 'required' === $fields['email'] ) {
				return self::error( 'field_required', __( 'ایمیل را وارد کنید.', 'darvazeh' ), 400, [ 'field' => 'email' ] );
			}
			if ( '' !== $email ) {
				if ( ! is_email( $email ) ) {
					return self::error( 'email_invalid', __( 'ایمیل معتبر نیست.', 'darvazeh' ), 400, [ 'field' => 'email' ] );
				}
				if ( email_exists( $email ) ) {
					return self::error( 'email_exists', __( 'این ایمیل برای حساب دیگری ثبت شده است.', 'darvazeh' ), 400, [ 'field' => 'email' ] );
				}
				$data['email'] = $email;
			}
		}

		if ( isset( $fields['password'] ) ) {
			$password = (string) ( $input['password'] ?? '' );
			if ( '' === $password && 'required' === $fields['password'] ) {
				return self::error( 'field_required', __( 'رمز عبور را وارد کنید.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
			}
			if ( '' !== $password ) {
				if ( $bad = self::weak_password( $password ) ) {
					return $bad;
				}
				$data['password'] = $password;
			}
		}

		return apply_filters( 'darvazeh_register_data', $data, $input );
	}

	private static function weak_password( string $password ): ?\WP_Error {
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $password ) : strlen( $password );
		if ( $len < 8 ) {
			return self::error( 'password_weak', __( 'رمز عبور دست‌کم ۸ نویسه باشد.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
		}
		return null;
	}

	private static function login( \WP_User $user, bool $remember, string $context ): array {
		$mode     = (string) Settings::get( 'remember' );
		$remember = 'always' === $mode || ( 'checkbox' === $mode && $remember );

		wp_clear_auth_cookie();
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );

		$redirect = (string) Settings::get( 'register' === $context ? 'redirect_register' : 'redirect_login' );

		return [
			'step'     => 'done',
			'context'  => $context,
			'redirect' => (string) apply_filters( 'darvazeh_redirect', $redirect, $user, $context ),
			'user'     => [
				'id'   => (int) $user->ID,
				'name' => (string) $user->display_name,
			],
		];
	}

	private static function notify( string $event, string $flag, string $phone, \WP_User $user ): void {
		if ( Settings::on( $flag ) ) {
			Sender::send( $event, Phone::local( $phone ), Events::vars( Phone::local( $phone ), $user ) );
		}
	}

	private static function locked(): ?\WP_Error {
		if ( Throttle::blocked( 'fail', Throttle::ip(), Settings::int( 'lock_fails' ) ) ) {
			$wait = Throttle::wait( 'fail', Throttle::ip() );
			return self::error( 'too_many', sprintf( /* translators: %d: minutes */ __( 'تلاش‌های ناموفق زیاد بود؛ %d دقیقهٔ دیگر دوباره امتحان کنید.', 'darvazeh' ), max( 1, (int) ceil( $wait / 60 ) ) ), 429, [ 'wait' => $wait ] );
		}
		return null;
	}

	private static function failed(): void {
		Throttle::hit( 'fail', Throttle::ip(), Settings::int( 'lock_fails' ), 15 * MINUTE_IN_SECONDS );
	}

	private static function clear_failures(): void {
		Throttle::clear( 'fail', Throttle::ip() );
	}

	private static function not_registered(): \WP_Error {
		return self::error( 'not_registered', __( 'حسابی با این شماره پیدا نشد.', 'darvazeh' ), 404, [ 'field' => 'phone' ] );
	}

	public static function error( string $code, string $message, int $status, array $extra = [] ): \WP_Error {
		return new \WP_Error( $code, $message, array_merge( [ 'status' => $status ], $extra ) );
	}
}
