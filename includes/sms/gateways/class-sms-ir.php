<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** sms.ir — ارسال الگو (verify) با کلید API */
class Sms_Ir extends Gateway {

	public const ENDPOINT = 'https://api.sms.ir/v1/send/verify';

	/** کلاس خطا بر اساس status پاسخ (enum رسمی ApiResponseStatus) */
	private const CLASSES = [
		0   => Result::TRANSIENT,
		20  => Result::TRANSIENT,
		10  => Result::ACCOUNT,
		11  => Result::ACCOUNT,
		12  => Result::ACCOUNT,
		13  => Result::ACCOUNT,
		14  => Result::ACCOUNT,
		15  => Result::ACCOUNT,
		102 => Result::ACCOUNT,
		123 => Result::ACCOUNT,
		104 => Result::RECIPIENT,
		115 => Result::RECIPIENT,
	];

	public static function classify( int $status, int $http ): string {
		return self::CLASSES[ $status ] ?? ( $http >= 500 || 429 === $http ? Result::TRANSIENT : Result::CONFIG );
	}

	public function fields(): array {
		return [
			'api_key' => [ 'label' => __( 'کلید API', 'darvazeh' ), 'type' => 'secret', 'desc' => __( 'از بخش «برنامه‌نویسان» پنل sms.ir', 'darvazeh' ) ],
		];
	}

	public function placeholder( string $name, int $index ): string {
		return '#' . strtoupper( $name ) . '#';
	}

	public function check( array $config ): ?Result {
		$res = $this->http( 'GET', 'https://api.sms.ir/v1/credit', [ 'headers' => [ 'Accept' => 'application/json', 'x-api-key' => (string) $config['api_key'] ] ] );
		if ( $res instanceof Result ) {
			return $res;
		}
		$data = self::json( $res['body'] );
		if ( is_array( $data ) && 1 === (int) ( $data['status'] ?? 0 ) ) {
			/* translators: %s: credit */
			return Result::ok( '', 0, sprintf( __( 'اتصال برقرار است. اعتبار: %s پیامک', 'darvazeh' ), number_format( (float) ( $data['data'] ?? 0 ), 0 ) ) );
		}
		$text = is_array( $data ) ? (string) ( $data['message'] ?? '' ) : '';
		return Result::fail( self::classify( (int) ( $data['status'] ?? -1 ), (int) $res['code'] ), 'rejected', '' !== $text ? $text : __( 'کلید API پذیرفته نشد.', 'darvazeh' ), $res['body'] );
	}

	public function params_hint(): string {
		return 'CODE=code';
	}

	public function params_help(): string {
		return __( 'هر خط: نام‌متغیر‌در‌قالب=متغیر افزونه؛ مثلاً CODE=code (نام سمت چپ دقیقاً همانی است که در قالب sms.ir با #CODE# تعریف کرده‌اید).', 'darvazeh' );
	}

	public function send( Message $message, array $config ): Result {
		$params = [];
		foreach ( $message->values as $name => $value ) {
			$params[] = [ 'name' => (string) $name, 'value' => (string) $value ];
		}

		$res = $this->http(
			'POST',
			self::ENDPOINT,
			[
				'headers' => [
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
					'x-api-key'    => (string) $config['api_key'],
				],
				'body'    => wp_json_encode(
					[
						'mobile'     => $message->to,
						'templateId' => (int) $message->pattern,
						'parameters' => $params,
					]
				),
			]
		);
		if ( $res instanceof Result ) {
			return $res;
		}

		$data = self::json( $res['body'] );
		if ( null === $data ) {
			return self::http_fail( $res );
		}
		$status = (int) ( $data['status'] ?? -1 );
		if ( 1 === $status ) {
			return Result::ok( (string) ( $data['data']['messageId'] ?? '' ), (int) round( (float) ( $data['data']['cost'] ?? 0 ) ) );
		}

		$text = (string) ( $data['message'] ?? '' );
		return Result::fail( self::classify( $status, (int) $res['code'] ), (string) $status, '' !== $text ? $text : __( 'sms.ir پیام را نپذیرفت.', 'darvazeh' ), $res['body'] );
	}
}
