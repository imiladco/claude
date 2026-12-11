<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پارس‌گرین — پیام متنی؛ کدهای تأیید با سرویس OTP (خط خدماتی) و
 * قالب از پیش تعریف‌شدهٔ پارس‌گرین.
 */
class Parsgreen extends Gateway {

	public const BASE = 'https://sms.parsgreen.ir/Apiv2/Message/';

	public function mode(): string {
		return self::TEXT;
	}

	public function fields(): array {
		return [
			'api_key'      => [ 'label' => __( 'کلید API (Signature)', 'darvazeh' ), 'type' => 'secret' ],
			'otp_service'  => [ 'label' => __( 'کدهای تأیید با سرویس OTP پارس‌گرین فرستاده شود', 'darvazeh' ), 'type' => 'checkbox', 'default' => '1', 'desc' => __( 'کد از خط خدماتی و با قالب پارس‌گرین می‌رود (لیست سیاه مخابرات مانعش نمی‌شود). در این حالت متن پیامک‌های کد نادیده گرفته می‌شود.', 'darvazeh' ) ],
			'otp_template' => [ 'label' => __( 'شمارهٔ قالب OTP', 'darvazeh' ), 'type' => 'number', 'default' => '3', 'optional' => true ],
		];
	}

	public function send( Message $message, array $config ): Result {
		$otp = '' !== $message->code() && ! empty( $config['otp_service'] );

		if ( $otp ) {
			$url  = self::BASE . 'SendOtp';
			$data = [
				'Mobile'     => $message->to,
				'SmsCode'    => $message->code(),
				'TemplateId' => max( 1, (int) ( $config['otp_template'] ?? 3 ) ),
				'AddName'    => false,
			];
		} else {
			$url  = self::BASE . 'SendSms';
			$data = [
				'SmsBody' => $message->text,
				'Mobiles' => [ $message->to ],
			];
		}

		$res = $this->http(
			'POST',
			$url,
			[
				'headers' => [
					'Authorization' => 'BASIC APIKEY:' . (string) $config['api_key'],
					'Content-Type'  => 'application/json;charset=utf-8',
				],
				'body'    => wp_json_encode( $data ),
			]
		);
		if ( $res instanceof Result ) {
			return $res;
		}

		$json = self::json( $res['body'] );
		if ( is_array( $json ) && ! empty( $json['R_Success'] ) ) {
			return Result::ok();
		}

		$text = is_array( $json ) ? (string) ( $json['R_Message'] ?? '' ) : '';
		return '' !== $text ? Result::fail( Result::CONFIG, 'rejected', $text, $res['body'] ) : self::http_fail( $res );
	}
}
