<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API قدیمی IPPanel (ippanel.com/patterns/pattern) برای پنل‌های سفید
 * (white-label) که هنوز روی آن هستند: مدیر پیامک، رنگینه، panelsmspro و…
 * خود IPPanel روی Edge است (Ippanel_Edge). فراز اس‌ام‌اس به ایران‌پیامک و
 * مکث احتمالاً به زیرساخت پنلچی رفته‌اند؛ درایور اختصاصی آن‌ها در مرحلهٔ
 * سامانه‌ها نوشته می‌شود. نام کاربری و رمز در بدنهٔ POST می‌رود، نه در نشانی.
 */
class Ippanel extends Gateway {

	public const ENDPOINT = 'https://ippanel.com/patterns/pattern/';

	public function fields(): array {
		return [
			'username' => [ 'label' => __( 'نام کاربری پنل', 'darvazeh' ), 'type' => 'text' ],
			'password' => [ 'label' => __( 'رمز عبور پنل', 'darvazeh' ), 'type' => 'secret' ],
			'from'     => [ 'label' => __( 'شمارهٔ خط ارسال', 'darvazeh' ), 'type' => 'text', 'desc' => __( 'مثلاً 3000505 یا +983000505', 'darvazeh' ) ],
		];
	}

	public function placeholder( string $name, int $index ): string {
		return '%' . $name . '%';
	}

	public function send( Message $message, array $config ): Result {
		$res = $this->http(
			'POST',
			self::ENDPOINT,
			[
				'body' => [
					'username'     => (string) $config['username'],
					'password'     => (string) $config['password'],
					'from'         => (string) $config['from'],
					'to'           => wp_json_encode( [ $message->to ] ),
					'input_data'   => wp_json_encode( (object) $message->values ),
					'pattern_code' => $message->pattern,
				],
			]
		);
		if ( $res instanceof Result ) {
			return $res;
		}

		$body = trim( $res['body'] );
		if ( $res['code'] < 300 && '' !== $body && ctype_digit( $body ) ) {
			return Result::ok( $body );
		}

		return Result::fail( Result::CONFIG, 'rejected', self::error_text( $body ) ?: __( 'سامانه پیام را نپذیرفت.', 'darvazeh' ), $body );
	}

	/** پاسخ خطا معمولاً به شکل ["کد","متن"] است */
	private static function error_text( string $body ): string {
		$data = self::json( $body );
		if ( is_array( $data ) && isset( $data[1] ) && is_string( $data[1] ) ) {
			return $data[1];
		}
		return '';
	}
}
