<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** پنلچی — ارسال الگو با توکن API */
class Panelchi extends Gateway {

	public const ENDPOINT = 'https://api.panelchi.com/sms/pattern';

	public function fields(): array {
		return [
			'api_key' => [ 'label' => __( 'کلید API', 'darvazeh' ), 'type' => 'secret' ],
			'from'    => [ 'label' => __( 'شمارهٔ خط ارسال', 'darvazeh' ), 'type' => 'text' ],
		];
	}

	public function send( Message $message, array $config ): Result {
		$res = $this->http(
			'POST',
			self::ENDPOINT,
			[
				'timeout' => 30,
				'headers' => [
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
					'Authorization' => 'Bearer ' . (string) $config['api_key'],
				],
				'body'    => wp_json_encode(
					[
						'pattern'      => $message->pattern,
						'variables'    => (object) $message->values,
						'recipient'    => $message->to,
						'sourceNumber' => (string) $config['from'],
					]
				),
			]
		);
		if ( $res instanceof Result ) {
			return $res;
		}

		$data   = self::json( $res['body'] );
		$failed = is_array( $data ) && ( ( isset( $data['success'] ) && ! $data['success'] ) || ! empty( $data['error'] ) || ! empty( $data['errors'] ) );

		if ( $res['code'] >= 200 && $res['code'] < 300 && ! $failed ) {
			return Result::ok();
		}

		$text = is_array( $data ) ? (string) ( $data['message'] ?? ( is_string( $data['error'] ?? null ) ? $data['error'] : '' ) ) : '';
		return '' !== $text ? Result::fail( Result::CONFIG, 'rejected', $text, $res['body'] ) : self::http_fail( $res );
	}
}
