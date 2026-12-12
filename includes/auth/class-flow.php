<?php
namespace Darvazeh\Auth;

use Darvazeh\Data\Tokens;
use Darvazeh\Sms\Events;
use Darvazeh\Sms\Sender;
use Darvazeh\Support\Ip;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * منطق ورود، ثبت‌نام و بازیابی، مستقل از رابط کاربری.
 *
 * هر متد یا آرایهٔ «مرحلهٔ بعد» برمی‌گرداند یا WP_Error با کد ثابت، پیام
 * فارسی و status. هر فرم، ویجت یا بلوکی فقط همین مرحله‌ها را دنبال می‌کند:
 *
 *   start ─► code ─► verify ─► done | redirect
 *                         ├──► staff_password (نقش مدیریتی) ─► done
 *                         └──► register (بلیت) ─► done
 *         └► password ───────────────────────────────► done
 *   forgot ─► code ─► verify(reset) ─► reset (بلیت) ─► done
 *
 * پاسخ‌ها ثبت‌شده بودن شماره را لو نمی‌دهند: هر شماره‌ای کد می‌گیرد و
 * تفاوت ورود و ثبت‌نام فقط بعد از تأیید کد روشن می‌شود.
 */
final class Flow {

	/* ---------------- مرحله‌ها ---------------- */

	/** @return array|\WP_Error */
	public static function start( string $raw_phone, bool $want_code = false ) {
		if ( is_user_logged_in() ) {
			return self::error( 'logged_in', __( 'شما وارد حساب خود شده‌اید.', 'darvazeh' ), 409 );
		}
		$phone = self::phone( $raw_phone );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}

		$method = (string) Settings::get( 'login_method' );
		if ( ! $want_code && ( 'password' === $method || ( 'both' === $method && 'password' === Settings::get( 'priority' ) ) ) ) {
			// برای همهٔ شماره‌ها یکسان؛ پاسخ متفاوت یعنی پرسیدن رایگان «ثبت‌نام کرده؟»
			return [
				'step'     => 'password',
				'phone'    => Phone::mask( $phone ),
				'can_code' => 'both' === $method,
			];
		}

		return self::send_code( Otp::AUTH, $phone, false );
	}

	/** ارسال دوباره، از سامانهٔ پشتیبان اگر تعریف شده — @return array|\WP_Error */
	public static function resend( string $raw_phone, string $purpose ) {
		$phone = self::phone( $raw_phone );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		if ( Otp::RESET === $purpose ) {
			return self::forgot_send( $phone, true );
		}
		if ( Otp::CHANGE === $purpose ) {
			return self::change_send( $phone, true );
		}
		return self::send_code( Otp::AUTH, $phone, true );
	}

	/* ---------------- تغییر شماره (کاربرِ واردشده) ---------------- */

	/**
	 * کد به شمارهٔ تازه. اینکه شماره مال حساب دیگری است تا تأیید کد گفته
	 * نمی‌شود؛ وگرنه این مسیر ابزار رایگان «این شماره عضو است؟» می‌شد.
	 *
	 * @return array|\WP_Error
	 */
	public static function change_start( string $raw_phone ) {
		if ( $denied = self::change_denied() ) {
			return $denied;
		}
		$phone = self::phone( $raw_phone );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		return self::change_send( $phone, false );
	}

	/** @return array|\WP_Error */
	public static function change_verify( string $raw_phone, string $code ) {
		if ( $denied = self::change_denied() ) {
			return $denied;
		}
		$phone = self::phone( $raw_phone );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		if ( $limited = self::ip_failures() ) {
			return $limited;
		}
		$status = Otp::verify( Otp::CHANGE, $phone, $code );
		if ( Otp::OK !== $status ) {
			return self::code_error( $status, $phone );
		}

		$user  = wp_get_current_user();
		$owner = \Darvazeh\Data\Phones::user( $phone );
		if ( null !== $owner && $owner !== $user->ID ) {
			// مالکیت شماره همین حالا ثابت شد؛ گفتنش دیگر چیزی لو نمی‌دهد
			return self::error( 'phone_taken', __( 'این شماره به حساب دیگری متصل است. برای یکی کردن حساب‌ها با پشتیبانی تماس بگیرید.', 'darvazeh' ), 409, [ 'field' => 'phone' ] );
		}
		$old = (string) \Darvazeh\Data\Phones::phone( $user->ID );
		if ( ! \Darvazeh\Data\Phones::bind( $user->ID, $phone, 'change' ) ) {
			return self::error( 'phone_taken', __( 'این شماره همین حالا به حساب دیگری وصل شد.', 'darvazeh' ), 409, [ 'field' => 'phone' ] );
		}
		if ( Settings::on( 'woo_sync' ) && class_exists( 'WooCommerce' ) ) {
			update_user_meta( $user->ID, 'billing_phone', Phone::local( $phone ) );
		}
		do_action( 'darvazeh_phone_changed', $user->ID, $phone, $old );

		return [
			'step'    => 'done',
			'context' => 'change',
			'phone'   => Phone::local( $phone ),
		];
	}

	private static function change_denied(): ?\WP_Error {
		if ( ! is_user_logged_in() ) {
			return self::error( 'not_logged_in', __( 'ابتدا وارد حساب خود شوید.', 'darvazeh' ), 401 );
		}
		if ( ! Settings::on( 'woo_phone_change' ) ) {
			return self::error( 'method_disabled', __( 'تغییر شماره در این سایت غیرفعال است.', 'darvazeh' ), 403 );
		}
		return null;
	}

	/** @return array|\WP_Error */
	private static function change_send( string $phone, bool $resend ) {
		$user = wp_get_current_user();
		if ( \Darvazeh\Data\Phones::phone( $user->ID ) === $phone ) {
			return self::error( 'phone_same', __( 'این همان شمارهٔ فعلی شماست.', 'darvazeh' ), 400, [ 'field' => 'phone' ] );
		}
		return self::send_code( Otp::CHANGE, $phone, $resend, $user );
	}

	/** «رمز را فراموش کرده‌ام» — @return array|\WP_Error */
	public static function forgot( string $raw_phone ) {
		if ( 'code' === Settings::get( 'login_method' ) ) {
			return self::error( 'method_disabled', __( 'ورود با رمز عبور غیرفعال است.', 'darvazeh' ), 403 );
		}
		$phone = self::phone( $raw_phone );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		return self::forgot_send( $phone, false );
	}

	/** @return array|\WP_Error */
	public static function verify( string $raw_phone, string $code, string $purpose = Otp::AUTH ) {
		$purpose = Otp::RESET === $purpose ? Otp::RESET : Otp::AUTH;
		$phone   = self::phone( $raw_phone );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		if ( $limited = self::ip_failures() ) {
			return $limited;
		}

		$status = Otp::verify( $purpose, $phone, $code );
		if ( Otp::OK !== $status ) {
			return self::code_error( $status, $phone );
		}

		if ( Otp::RESET === $purpose ) {
			$user = Users::find( $phone );
			if ( ! $user ) {
				return self::error( 'code_missing', __( 'کدی برای این شماره فرستاده نشده یا منقضی شده است؛ کد تازه بگیرید.', 'darvazeh' ), 400, [ 'field' => 'code' ] );
			}
			return [ 'step' => 'reset', 'ticket' => Tickets::issue( Tickets::RESET, $phone ) ];
		}

		$user = Users::resolve( $phone );
		if ( $user ) {
			Users::sync_billing( $user, $phone );
			return self::open( $user, Gate::SMS, 'login', $phone );
		}

		$fields = Settings::register_fields();
		if ( $fields ) {
			return [
				'step'   => 'register',
				'ticket' => Tickets::issue( Tickets::REGISTER, $phone ),
				'fields' => $fields,
				'phone'  => Phone::mask( $phone ),
			];
		}

		return self::create( $phone, [] );
	}

	/** @return array|\WP_Error */
	public static function password( string $raw_phone, string $password ) {
		if ( 'code' === Settings::get( 'login_method' ) ) {
			return self::error( 'method_disabled', __( 'ورود با رمز عبور غیرفعال است.', 'darvazeh' ), 403 );
		}
		$phone = self::phone( $raw_phone );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		if ( '' === $password ) {
			return self::error( 'password_empty', __( 'رمز عبور را وارد کنید.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
		}
		if ( $limited = self::ip_failures() ) {
			return $limited;
		}
		if ( Otp::blocked( $phone ) ) {
			return self::blocked( $phone );
		}

		$user = Users::find( $phone );
		if ( ! $user ) {
			// همان هزینهٔ زمانی بررسی رمز، تا زمان پاسخ وجود حساب را لو ندهد
			wp_check_password( $password, '$P$BNNNNNNNNNNNNNNNNNNNNNNNNNNNNNN.' );
			Gate::failed( Phone::local( $phone ), 'darvazeh_invalid_password' );
			return self::wrong_password( $phone );
		}

		// wp_authenticate تا افزونه‌های امنیتی (محدودیت ورود، Wordfence) هم ببینند؛
		// خودش در خطا wp_login_failed را صدا می‌زند
		$auth = wp_authenticate( $user->user_login, $password );
		if ( ! $auth instanceof \WP_User ) {
			return self::wrong_password( $phone );
		}

		return self::open( $auth, Gate::PASSWORD, 'login', $phone );
	}

	/** نقش مدیریتی بعد از کد: رمز حساب — @return array|\WP_Error */
	public static function staff( string $ticket, string $password ) {
		$id   = (int) Tickets::peek( Tickets::STAFF, $ticket );
		$user = $id ? get_user_by( 'id', $id ) : false;
		if ( ! $user ) {
			return self::error( 'ticket_invalid', __( 'زمان این مرحله گذشته است؛ دوباره وارد شوید.', 'darvazeh' ), 410 );
		}
		// هر بلیت پنج حدس رمز دارد
		if ( Tokens::hit( 'staff', $ticket, Policy::get( 'ticket_ttl' ) ) > Policy::get( 'tries' ) ) {
			Tickets::claim( Tickets::STAFF, $ticket );
			return self::error( 'ticket_invalid', __( 'تلاش‌ها زیاد بود؛ دوباره وارد شوید.', 'darvazeh' ), 429 );
		}

		$auth = wp_authenticate( $user->user_login, $password );
		if ( ! $auth instanceof \WP_User || $auth->ID !== $user->ID ) {
			self::count_ip_failure();
			return self::error( 'password_wrong', __( 'رمز عبور درست نیست.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
		}
		if ( '' === Tickets::claim( Tickets::STAFF, $ticket ) ) {
			return self::error( 'ticket_invalid', __( 'زمان این مرحله گذشته است؛ دوباره وارد شوید.', 'darvazeh' ), 410 );
		}

		return self::open( $auth, Gate::BOTH, 'login', '' );
	}

	/** @return array|\WP_Error */
	public static function register( string $ticket, array $input ) {
		$phone = Tickets::peek( Tickets::REGISTER, $ticket );
		if ( '' === $phone ) {
			return self::error( 'ticket_invalid', __( 'زمان تکمیل ثبت‌نام گذشته است؛ دوباره شماره را وارد کنید.', 'darvazeh' ), 410 );
		}

		// اگر در این فاصله حسابی با همین شماره ساخته شده، شماره تأیید شده است: ورود
		if ( $user = Users::find( $phone ) ) {
			if ( '' === Tickets::claim( Tickets::REGISTER, $ticket ) ) {
				return self::error( 'ticket_invalid', __( 'زمان تکمیل ثبت‌نام گذشته است؛ دوباره شماره را وارد کنید.', 'darvazeh' ), 410 );
			}
			return self::open( $user, Gate::SMS, 'login', $phone );
		}

		$data = self::validate_fields( $input );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		// فقط یک درخواست بلیت را مصرف می‌کند؛ دوبار کلیک یعنی یک حساب
		if ( '' === Tickets::claim( Tickets::REGISTER, $ticket ) ) {
			return self::error( 'ticket_invalid', __( 'زمان تکمیل ثبت‌نام گذشته است؛ دوباره شماره را وارد کنید.', 'darvazeh' ), 410 );
		}
		return self::create( $phone, $data );
	}

	/** @return array|\WP_Error */
	public static function reset( string $ticket, string $password ) {
		$phone = Tickets::peek( Tickets::RESET, $ticket );
		if ( '' === $phone ) {
			return self::error( 'ticket_invalid', __( 'زمان تغییر رمز گذشته است؛ دوباره کد بگیرید.', 'darvazeh' ), 410 );
		}
		if ( $bad = self::weak_password( $password ) ) {
			return $bad;
		}
		$user = Users::find( $phone );
		if ( ! $user || Gate::privileged( $user ) || '' === Tickets::claim( Tickets::RESET, $ticket ) ) {
			return self::error( 'ticket_invalid', __( 'زمان تغییر رمز گذشته است؛ دوباره کد بگیرید.', 'darvazeh' ), 410 );
		}

		wp_set_password( $password, $user->ID );
		delete_user_meta( $user->ID, 'darvazeh_no_password' );
		do_action( 'darvazeh_password_reset', $user );

		return self::open( get_user_by( 'id', $user->ID ) ?: $user, Gate::SMS, 'reset', $phone );
	}

	/* ---------------- داخلی ---------------- */

	/** @return string|\WP_Error */
	private static function phone( string $raw ) {
		$phone = Phone::normalize( $raw );
		return '' === $phone
			? self::error( 'phone_invalid', __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ), 400, [ 'field' => 'phone' ] )
			: $phone;
	}

	/**
	 * بازیابی رمز فقط برای حساب موجود و غیرمدیریتی کد می‌فرستد؛ برای بقیه
	 * همان پاسخ را بدون ارسال می‌دهد. بازیابی رمز مدیر با پیامک یعنی تصاحب
	 * حساب با تعویض سیم‌کارت؛ مدیر از بازیابی ایمیلی وردپرس استفاده می‌کند.
	 *
	 * @return array|\WP_Error
	 */
	private static function forgot_send( string $phone, bool $resend ) {
		$user = Users::find( $phone );
		if ( ! $user || Gate::privileged( $user ) ) {
			usleep( random_int( 300000, 900000 ) );
			return self::code_step( Otp::RESET, $phone, Policy::get( 'ttl' ), Policy::cooldowns()[0] );
		}
		return self::send_code( Otp::RESET, $phone, $resend, $user );
	}

	/** @return array|\WP_Error */
	private static function send_code( string $purpose, string $phone, bool $resend, ?\WP_User $user = null ) {
		$user         = $user ?? Users::find( $phone );
		$registration = ! $user;

		// برگشت به مرحلهٔ کد (رفرش، «ویرایش شماره» و برگشت): کد قبلی هنوز معتبر است
		$state = Otp::state( $purpose, $phone );
		if ( $state && ! $resend && ! $state['locked'] && $state['resend_in'] > 0 ) {
			return self::code_step( $purpose, $phone, $state['expires_in'], $state['resend_in'], false );
		}

		if ( ! Budget::allows( $registration ) ) {
			return self::error( 'busy', __( 'ارسال کد موقتاً ممکن نیست؛ کمی بعد دوباره تلاش کنید.', 'darvazeh' ), 503 );
		}
		if ( Tokens::count( 'ip_send', Ip::bucket() ) >= Policy::get( 'ip_hourly' ) ) {
			return self::error( 'ip_limit', __( 'درخواست‌های زیادی از شبکهٔ شما رسیده است؛ کمی بعد تلاش کنید.', 'darvazeh' ), 429, [ 'wait' => Tokens::wait( 'ip_send', Ip::bucket() ) ] );
		}

		$issued = Otp::issue( $purpose, $phone );
		if ( ! $issued['ok'] ) {
			return self::issue_error( (string) $issued['error'], (int) ( $issued['wait'] ?? 0 ), $phone );
		}
		Tokens::hit( 'ip_send', Ip::bucket(), HOUR_IN_SECONDS );

		$event  = Otp::RESET === $purpose ? Events::RESET_OTP : ( $user ? Events::LOGIN_OTP : Events::REGISTER_OTP );
		$local  = Phone::local( $phone );
		$result = Sender::send( $event, $local, Events::vars( $local, $user, [ 'code' => $issued['code'] ] ), $resend );
		if ( ! $result->ok ) {
			// پیامکی نرسیده؛ کاربر بی‌درنگ می‌تواند دوباره بخواهد. «مبهم» یعنی
			// شاید رسیده باشد، پس کد باطل نمی‌شود و ارسال دوباره از پشتیبان است
			if ( ! $result->is( \Darvazeh\Sms\Result::AMBIGUOUS ) ) {
				Otp::revoke( $purpose, $phone );
				return self::error( 'sms_failed', __( 'ارسال پیامک ممکن نشد؛ چند لحظه بعد دوباره تلاش کنید.', 'darvazeh' ), 503 );
			}
		}
		Budget::spend( $registration );

		$state = Otp::state( $purpose, $phone );
		return self::code_step( $purpose, $phone, $state ? $state['expires_in'] : Policy::get( 'ttl' ), $state ? $state['resend_in'] : Policy::cooldowns()[0], true );
	}

	private static function code_step( string $purpose, string $phone, int $expires_in, int $resend_in, bool $sent = true ): array {
		return [
			'step'       => 'code',
			'purpose'    => $purpose,
			'phone'      => Phone::mask( $phone ),
			'length'     => Policy::get( 'length' ),
			'sent'       => $sent,
			'expires_in' => $expires_in,
			'resend_in'  => $resend_in,
		];
	}

	private static function issue_error( string $error, int $wait, string $phone ): \WP_Error {
		switch ( $error ) {
			case 'blocked':
				return self::blocked( $phone );
			case 'phone_limit':
				/* translators: %d: minutes */
				return self::error( 'phone_limit', sprintf( __( 'برای این شماره کد زیادی فرستاده شده؛ %d دقیقهٔ دیگر تلاش کنید.', 'darvazeh' ), max( 1, (int) ceil( $wait / 60 ) ) ), 429, [ 'wait' => $wait ] );
			case 'locked':
				/* translators: %d: minutes */
				return self::error( 'code_locked', sprintf( __( 'تعداد تلاش‌ها زیاد بود؛ %d دقیقهٔ دیگر کد تازه بگیرید.', 'darvazeh' ), max( 1, (int) ceil( $wait / 60 ) ) ), 429, [ 'wait' => $wait ] );
			default:
				/* translators: %d: seconds */
				return self::error( 'cooldown', sprintf( __( 'برای ارسال دوباره %d ثانیه صبر کنید.', 'darvazeh' ), $wait ), 429, [ 'wait' => $wait ] );
		}
	}

	private static function code_error( string $status, string $phone ): \WP_Error {
		if ( in_array( $status, [ Otp::INVALID, Otp::LOCKED ], true ) ) {
			self::count_ip_failure();
			Gate::failed( Phone::local( $phone ), 'darvazeh_invalid_code' );
		}
		switch ( $status ) {
			case Otp::BLOCKED:
				return self::blocked( $phone );
			case Otp::FORMAT:
				/* translators: %d: digits */
				return self::error( 'code_format', sprintf( __( 'کد %d رقمی را کامل وارد کنید.', 'darvazeh' ), Policy::get( 'length' ) ), 400, [ 'field' => 'code' ] );
			case Otp::EXPIRED:
				return self::error( 'code_expired', __( 'کد منقضی شده است؛ کد تازه بگیرید.', 'darvazeh' ), 410, [ 'field' => 'code' ] );
			case Otp::LOCKED:
				return self::error( 'code_locked', __( 'تعداد تلاش‌ها زیاد بود؛ چند دقیقهٔ دیگر کد تازه بگیرید.', 'darvazeh' ), 429, [ 'field' => 'code' ] );
			case Otp::MISSING:
				return self::error( 'code_missing', __( 'کدی برای این شماره فرستاده نشده یا منقضی شده است؛ کد تازه بگیرید.', 'darvazeh' ), 400, [ 'field' => 'code' ] );
			default:
				return self::error( 'code_invalid', __( 'کد وارد شده درست نیست.', 'darvazeh' ), 400, [ 'field' => 'code' ] );
		}
	}

	private static function blocked( string $phone ): \WP_Error {
		$wait = Tokens::wait( 'phone_fail', $phone );
		/* translators: %d: hours */
		return self::error( 'phone_blocked', sprintf( __( 'تلاش‌های ناموفق این شماره زیاد بوده؛ ورود با کد تا %d ساعت دیگر بسته است.', 'darvazeh' ), max( 1, (int) ceil( $wait / HOUR_IN_SECONDS ) ) ), 429, [ 'wait' => $wait ] );
	}

	private static function wrong_password( string $phone ): \WP_Error {
		self::count_ip_failure();
		Tokens::hit( 'phone_fail', $phone, DAY_IN_SECONDS );
		return self::error( 'password_wrong', __( 'شماره یا رمز عبور درست نیست.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
	}

	private static function ip_failures(): ?\WP_Error {
		$bucket = Ip::bucket();
		if ( Tokens::count( 'ip_fail', $bucket ) >= Policy::get( 'ip_fails' ) ) {
			$wait = Tokens::wait( 'ip_fail', $bucket );
			/* translators: %d: minutes */
			return self::error( 'too_many', sprintf( __( 'تلاش‌های ناموفق زیاد بود؛ %d دقیقهٔ دیگر دوباره امتحان کنید.', 'darvazeh' ), max( 1, (int) ceil( $wait / 60 ) ) ), 429, [ 'wait' => $wait ] );
		}
		return null;
	}

	private static function count_ip_failure(): void {
		Tokens::hit( 'ip_fail', Ip::bucket(), HOUR_IN_SECONDS );
	}

	/** @return array|\WP_Error */
	private static function create( string $phone, array $data ) {
		$user = Users::create( $phone, $data );
		if ( is_wp_error( $user ) ) {
			return self::error( 'register_failed', $user->get_error_message() ?: __( 'ساخت حساب ممکن نشد.', 'darvazeh' ), 409 );
		}

		self::notify( Events::WELCOME_REGISTER, 'welcome_register', $phone, $user );
		if ( Settings::on( 'admin_notify' ) && '' !== (string) Settings::get( 'admin_phone' ) ) {
			Sender::later( Events::ADMIN_NEW_USER, Phone::local( (string) Settings::get( 'admin_phone' ) ), Events::vars( Phone::local( $phone ), $user ) );
		}

		return self::open( $user, Gate::SMS, 'register', $phone );
	}

	/** @return array|\WP_Error */
	private static function open( \WP_User $user, string $method, string $context, string $phone ) {
		$step = Gate::open( $user, $method, $context );
		if ( is_wp_error( $step ) || 'done' !== ( $step['step'] ?? '' ) ) {
			return $step;
		}
		if ( 'login' === $context && '' !== $phone ) {
			self::notify( Events::WELCOME_LOGIN, 'welcome_login', $phone, $user );
		}

		$redirect = (string) Settings::get( 'register' === $context ? 'redirect_register' : 'redirect_login' );
		$redirect = (string) apply_filters( 'darvazeh_redirect', $redirect, $user, $context );

		return $step + [
			'redirect' => '' !== $redirect ? wp_validate_redirect( $redirect, '' ) : '',
			'user'     => [
				'id'   => (int) $user->ID,
				'name' => (string) $user->display_name,
			],
		];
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
			if ( mb_strlen( $value ) > 50 ) {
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
		if ( mb_strlen( $password ) < 8 ) {
			return self::error( 'password_weak', __( 'رمز عبور دست‌کم ۸ نویسه باشد.', 'darvazeh' ), 400, [ 'field' => 'password' ] );
		}
		return null;
	}

	private static function notify( string $event, string $flag, string $phone, \WP_User $user ): void {
		if ( Settings::on( $flag ) ) {
			Sender::later( $event, Phone::local( $phone ), Events::vars( Phone::local( $phone ), $user ) );
		}
	}

	public static function error( string $code, string $message, int $status, array $extra = [] ): \WP_Error {
		return new \WP_Error( $code, $message, array_merge( [ 'status' => $status ], $extra ) );
	}
}
