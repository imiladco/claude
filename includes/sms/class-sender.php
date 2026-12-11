<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نقطهٔ واحد ارسال پیامک.
 *
 *   Sender::send( Events::LOGIN_OTP, '09121234567', [ 'code' => '123456' ] );
 *
 * سامانهٔ اصلی را از تنظیمات برمی‌دارد، پیام را طبق الگوی همان سامانه
 * می‌سازد و هر تلاش را در گزارش ثبت می‌کند. سامانهٔ پشتیبان فقط برای
 * خطاهایی امتحان می‌شود که پشتیبان واقعاً حلشان می‌کند (موقت، حساب،
 * تنظیم)؛ نه برای شمارهٔ نامعتبر و نه برای پاسخِ نیامده (که شاید پیامک را
 * فرستاده باشد و ارسال دوباره یعنی دو کد).
 *
 * $prefer_backup برای «ارسال دوباره» است: کاربری که کد اول را نگرفته، بار
 * دوم از سامانهٔ دیگر کد می‌گیرد.
 */
final class Sender {

	/** سقف زمان کل ارسال، با پشتیبان (ثانیه) */
	public const BUDGET = 12;

	/** @var array<int,array> پیامک‌های غیرفوری برای بعد از پاسخ */
	private static $queue = [];

	public static function send( string $event, string $phone, array $vars = [], bool $prefer_backup = false ): Result {
		$settings = Settings::get();
		$primary  = (string) $settings['gateway'];
		$backup   = (string) $settings['backup'];
		$failover = '' !== $backup && ! empty( $settings['failover'] );

		$chain = $prefer_backup && '' !== $backup ? [ $backup, $primary ] : [ $primary, $failover ? $backup : '' ];
		$chain = array_values( array_unique( array_filter( $chain ) ) );

		/**
		 * میان‌بُر ارسال (محیط توسعه، تست، سامانهٔ سفارشی). اگر Result
		 * برگرداند، هیچ سامانه‌ای صدا زده نمی‌شود.
		 */
		$short = apply_filters( 'darvazeh_sms_pre_send', null, $event, $phone, $vars );
		if ( $short instanceof Result ) {
			Log::add( $event, $phone, $short );
			do_action( 'darvazeh_sms_sent', $short, $event, $phone );
			return $short;
		}

		if ( ! $chain ) {
			$result = Result::fail( Result::CONFIG, 'no_gateway', __( 'هیچ سامانهٔ پیامکی انتخاب نشده است.', 'darvazeh' ) );
			Log::add( $event, $phone, $result );
			return $result;
		}

		Gateway::$deadline = microtime( true ) + self::BUDGET;
		$result            = null;
		foreach ( $chain as $id ) {
			$result = self::via( $id, $event, $phone, $vars );
			Log::add( $event, $phone, $result, $id === $backup );
			if ( $result->ok || ! $result->retryable() ) {
				break;
			}
		}
		Gateway::$deadline = null;

		if ( ! $result->ok && $result->needs_admin() ) {
			do_action( 'darvazeh_sms_needs_admin', $result, $event );
		}
		do_action( 'darvazeh_sms_sent', $result, $event, $phone );
		return $result;
	}

	/**
	 * پیامک غیرفوری (خوش‌آمد، اطلاع به مدیر): بعد از رسیدن پاسخ به کاربر،
	 * تا فرم ورود منتظر سامانهٔ پیامک نماند.
	 */
	public static function later( string $event, string $phone, array $vars = [] ): void {
		if ( ! self::$queue ) {
			add_action( 'shutdown', [ self::class, 'flush' ], 1 );
		}
		self::$queue[] = [ $event, $phone, $vars ];
	}

	public static function flush(): void {
		$queue       = self::$queue;
		self::$queue = [];
		if ( ! $queue ) {
			return;
		}
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}
		foreach ( $queue as [ $event, $phone, $vars ] ) {
			self::send( $event, $phone, $vars );
		}
	}

	/** ارسال با یک سامانهٔ مشخص (بدون پشتیبان؛ برای ارسال آزمایشی هم) */
	public static function via( string $id, string $event, string $phone, array $vars = [] ): Result {
		$gateway = Registry::get( $id );
		if ( ! $gateway ) {
			return self::tag( Result::fail( Result::CONFIG, 'no_gateway', __( 'سامانهٔ انتخاب‌شده در دسترس نیست.', 'darvazeh' ) ), $id );
		}

		$config = Settings::gateway( $id );
		if ( ! $gateway->ready( $config ) ) {
			return self::tag( Result::fail( Result::CONFIG, 'not_configured', sprintf( /* translators: %s: gateway */ __( 'اطلاعات اتصال «%s» کامل نیست.', 'darvazeh' ), $gateway->label() ) ), $id );
		}
		if ( ! Settings::event_ready( $id, $event ) ) {
			$label = Events::all()[ $event ]['label'] ?? $event;
			return self::tag( Result::fail( Result::CONFIG, 'not_configured', sprintf( /* translators: 1: event, 2: gateway */ __( 'پیامک «%1$s» برای «%2$s» تنظیم نشده است.', 'darvazeh' ), $label, $gateway->label() ) ), $id );
		}

		$message = self::build( $gateway, $config, $event, $phone, $vars );
		$started = microtime( true );

		try {
			$result = $gateway->send( $message, $config );
		} catch ( \Throwable $e ) {
			$result = Result::fail( Result::TRANSIENT, 'exception', Gateway::scrub( $e->getMessage() ) );
		}
		if ( ! $result->latency ) {
			$result->latency = (int) round( ( microtime( true ) - $started ) * 1000 );
		}

		return self::tag( $result, $id );
	}

	public static function build( Gateway $gateway, array $config, string $event, string $phone, array $vars ): Message {
		$message = new Message( $phone, $event, $vars );
		$row     = $config['events'][ $event ] ?? [ 'pattern' => '', 'params' => '', 'text' => '' ];

		if ( Gateway::TEXT === $gateway->mode() ) {
			$message->text = Events::render( (string) $row['text'], $message->vars );
		} else {
			$message->pattern = trim( (string) $row['pattern'] );
			$params           = trim( (string) $row['params'] );
			if ( '' === $params ) {
				$params = ! empty( Events::all()[ $event ]['otp'] ) ? $gateway->params_hint() : '';
			}
			$message->values = Events::params( $params, $message->vars );
		}

		return apply_filters( 'darvazeh_sms_message', $message, $gateway, $config );
	}

	private static function tag( Result $result, string $id ): Result {
		$result->gateway = $id;
		return $result;
	}
}
