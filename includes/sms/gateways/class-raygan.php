<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * رایگان اس‌ام‌اس (Trez) — پیام متنی با سرویس «ارسال با کد».
 * پاسخ موفق شناسهٔ عددی ارسال است؛ عددهای کوچک کد خطا هستند.
 */
class Raygan extends Gateway {

	public const ENDPOINT = 'https://smspanel.trez.ir/SendMessageWithCode.ashx';

	public function mode(): string {
		return self::TEXT;
	}

	public function fields(): array {
		return [
			'username' => [ 'label' => __( 'نام کاربری پنل', 'darvazeh' ), 'type' => 'text' ],
			'password' => [ 'label' => __( 'رمز عبور پنل', 'darvazeh' ), 'type' => 'secret' ],
		];
	}

	public function send( Message $message, array $config ): Result {
		$res = $this->http(
			'POST',
			self::ENDPOINT,
			[
				'body' => [
					'Username' => (string) $config['username'],
					'Password' => (string) $config['password'],
					'Mobile'   => $message->to,
					'Message'  => $message->text,
				],
			]
		);
		if ( $res instanceof Result ) {
			return $res;
		}

		$body = trim( $res['body'] );
		if ( $res['code'] < 300 && preg_match( '/^\d{4,}$/', $body ) ) {
			return Result::ok( $body );
		}

		return Result::fail( Result::CONFIG, 'rejected', sprintf( /* translators: %s: gateway reply */ __( 'سامانه پیام را نپذیرفت (پاسخ: %s).', 'darvazeh' ), '' !== $body ? $body : (string) $res['code'] ), $body );
	}
}
