<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نقطهٔ واحد ارسال پیامک.
 *
 *   Sender::send( Events::LOGIN_OTP, '09121234567', [ 'code' => '12345' ] );
 *
 * سامانهٔ اصلی را از تنظیمات برمی‌دارد، پیام را طبق الگو/متن همان سامانه
 * می‌سازد، اگر اصلی خطا داد (و «جایگزینی خودکار» روشن است) با پشتیبان
 * می‌فرستد و هر تلاش را در گزارش ثبت می‌کند.
 *
 * $prefer_backup برای «ارسال دوباره» است: کاربری که کد اول را نگرفته، بار
 * دوم از سامانهٔ دیگر کد می‌گیرد.
 */
final class Sender {

	public static function send( string $event, string $phone, array $vars = [], bool $prefer_backup = false ): Result {
		$settings = Settings::get();
		$primary  = (string) $settings['gateway'];
		$backup   = (string) $settings['backup'];

		$chain = [];
		if ( $prefer_backup && '' !== $backup ) {
			$chain = [ $backup, $primary ];
		} else {
			$chain = [ $primary ];
			if ( '' !== $backup && ! empty( $settings['failover'] ) ) {
				$chain[] = $backup;
			}
		}
		$chain = array_values( array_unique( array_filter( $chain ) ) );

		/**
		 * میان‌بُر ارسال (محیط توسعه، تست، سامانهٔ سفارشی). اگر Result
		 * برگرداند، هیچ سامانه‌ای صدا زده نمی‌شود.
		 */
		$short = apply_filters( 'darvazeh_sms_pre_send', null, $event, $phone, $vars );
		if ( $short instanceof Result ) {
			Log::add( $event, $phone, $short );
			return $short;
		}

		if ( ! $chain ) {
			$result = Result::fail( 'no_gateway', __( 'هیچ سامانهٔ پیامکی انتخاب نشده است.', 'darvazeh' ) );
			Log::add( $event, $phone, $result );
			return $result;
		}

		$result = null;
		foreach ( $chain as $i => $id ) {
			$result = self::via( $id, $event, $phone, $vars );
			Log::add( $event, $phone, $result, $id === $backup );
			if ( $result->ok ) {
				break;
			}
		}

		do_action( 'darvazeh_sms_sent', $result, $event, $phone );
		return $result;
	}

	/** ارسال با یک سامانهٔ مشخص (بدون پشتیبان؛ برای ارسال آزمایشی هم) */
	public static function via( string $id, string $event, string $phone, array $vars = [] ): Result {
		$gateway = Registry::get( $id );
		if ( ! $gateway ) {
			return self::tag( Result::fail( 'no_gateway', __( 'سامانهٔ انتخاب‌شده در دسترس نیست.', 'darvazeh' ) ), $id );
		}

		$config = Settings::gateway( $id );
		if ( ! $gateway->ready( $config ) ) {
			return self::tag( Result::fail( 'not_configured', sprintf( /* translators: %s: gateway */ __( 'اطلاعات اتصال «%s» کامل نیست.', 'darvazeh' ), $gateway->label() ) ), $id );
		}
		if ( ! Settings::event_ready( $id, $event ) ) {
			$label = Events::all()[ $event ]['label'] ?? $event;
			return self::tag( Result::fail( 'not_configured', sprintf( /* translators: 1: event, 2: gateway */ __( 'پیامک «%1$s» برای «%2$s» تنظیم نشده است.', 'darvazeh' ), $label, $gateway->label() ) ), $id );
		}

		$message = self::build( $gateway, $config, $event, $phone, $vars );

		try {
			$result = $gateway->send( $message, $config );
		} catch ( \Throwable $e ) {
			$result = Result::fail( 'exception', $e->getMessage() );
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
