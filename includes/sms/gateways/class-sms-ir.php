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

	public function fields(): array {
		return [
			'api_key' => [ 'label' => __( 'کلید API', 'darvazeh' ), 'type' => 'secret', 'desc' => __( 'از بخش «برنامه‌نویسان» پنل sms.ir', 'darvazeh' ) ],
		];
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
		if ( is_array( $data ) && 1 === (int) ( $data['status'] ?? 0 ) ) {
			return Result::ok( $res['body'] );
		}

		$text = is_array( $data ) ? (string) ( $data['message'] ?? '' ) : '';
		return '' !== $text ? Result::fail( 'rejected', $text, $res['body'] ) : self::http_fail( $res );
	}
}
