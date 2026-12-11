<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IPPanel Edge (API فعلی IPPanel؛ مستندات رسمی ippanelcom/Edge-Document).
 *
 *   POST https://edge.ippanel.com/v1/api/send
 *   Authorization: <کلید دسترسی>   (بدون Bearer)
 *   { sending_type: "pattern", from_number, code, recipients: ["+98…"], params: {…} }
 *
 * شماره‌ها E.164 و فقط یک گیرنده. کلید در سرآیند است، نه در نشانی (API
 * قدیمی نام کاربری و رمز را در query string می‌فرستاد).
 */
class Ippanel_Edge extends Gateway {

	public const BASE = 'https://edge.ippanel.com/v1/api/';

	public function fields(): array {
		return [
			'api_key' => [ 'label' => __( 'کلید دسترسی', 'darvazeh' ), 'type' => 'secret', 'desc' => __( 'پنل ← توسعه‌دهندگان ← کلیدهای دسترسی', 'darvazeh' ) ],
			'from'    => [ 'label' => __( 'شمارهٔ خط ارسال', 'darvazeh' ), 'type' => 'text', 'desc' => __( 'مثلاً +983000505', 'darvazeh' ) ],
		];
	}

	public function placeholder( string $name, int $index ): string {
		return '%' . $name . '%';
	}

	public function check( array $config ): ?Result {
		$res = $this->http( 'GET', self::BASE . 'payment/credit/mine', [ 'headers' => self::headers( $config ) ] );
		if ( $res instanceof Result ) {
			return $res;
		}
		$data = self::json( $res['body'] );
		if ( 200 === $res['code'] && ! empty( $data['meta']['status'] ) ) {
			/* translators: %s: credit */
			return Result::ok( '', 0, sprintf( __( 'اتصال برقرار است. اعتبار: %s', 'darvazeh' ), number_format( (float) ( $data['data']['credit'] ?? 0 ) ) ) );
		}
		return $this->error( $res, $data );
	}

	public function body( Message $message, array $config ): array {
		return [
			'sending_type' => 'pattern',
			'from_number'  => self::e164( (string) $config['from'] ),
			'code'         => $message->pattern,
			'recipients'   => [ self::e164( $message->to ) ],
			'params'       => (object) array_map( 'strval', $message->values ),
		];
	}

	public function send( Message $message, array $config ): Result {
		$res = $this->http(
			'POST',
			self::BASE . 'send',
			[
				'headers' => self::headers( $config ) + [ 'Content-Type' => 'application/json' ],
				'body'    => wp_json_encode( $this->body( $message, $config ) ),
			]
		);
		if ( $res instanceof Result ) {
			return $res;
		}
		return $this->parse( $res );
	}

	/** @param array{code:int,body:string} $res */
	public function parse( array $res ): Result {
		$data = self::json( $res['body'] );
		if ( $res['code'] >= 200 && $res['code'] < 300 && ! empty( $data['meta']['status'] ) ) {
			return Result::ok( (string) ( $data['data']['message_outbox_ids'][0] ?? '' ) );
		}
		if ( null === $data && $res['code'] >= 200 && $res['code'] < 300 ) {
			return Result::fail( Result::AMBIGUOUS, 'garbled', __( 'پاسخ سامانه خوانا نبود.', 'darvazeh' ), $res['body'] );
		}
		return $this->error( $res, $data );
	}

	private function error( array $res, ?array $data ): Result {
		$code  = (string) ( $data['meta']['message_code'] ?? '' );
		$text  = (string) ( $data['meta']['message'] ?? '' );
		$class = self::http_class( (int) $res['code'] );
		if ( '400-1' === $code ) {
			$class = Result::ACCOUNT;
		} elseif ( '400-2' === $code ) {
			$class = Result::CONFIG;
		}
		return Result::fail( $class, '' !== $code ? $code : 'http_' . $res['code'], '' !== $text ? $text : __( 'IPPanel درخواست را نپذیرفت.', 'darvazeh' ), $res['body'] );
	}

	private static function headers( array $config ): array {
		return [
			'Authorization' => trim( (string) ( $config['api_key'] ?? '' ) ),
			'Accept'        => 'application/json',
		];
	}

	/** 09121234567 ← +989121234567؛ خط‌های 3000… هم +98 می‌گیرند */
	public static function e164( string $number ): string {
		$number = preg_replace( '/[^\d+]/', '', $number );
		if ( '' === $number || '+' === $number[0] ) {
			return (string) $number;
		}
		if ( 0 === strpos( $number, '0098' ) ) {
			return '+' . substr( $number, 2 );
		}
		if ( 0 === strpos( $number, '98' ) && strlen( $number ) > 10 ) {
			return '+' . $number;
		}
		return '+98' . ltrim( $number, '0' );
	}
}
