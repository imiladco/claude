<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سامانه‌های بر پایهٔ IPPanel: خود IPPanel، فراز اس‌ام‌اس، مکث، مدیر پیامک،
 * رنگینه، panelsmspro و هر پنل دیگری که روی IPPanel است.
 *
 * ارسال الگو با نام کاربری/رمز پنل. پاسخ موفق فقط یک عدد (شناسهٔ ارسال)
 * است؛ هر چیز دیگری متن خطای سامانه است.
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
		$url = add_query_arg(
			[
				'username'     => (string) $config['username'],
				'password'     => (string) $config['password'],
				'from'         => (string) $config['from'],
				'to'           => wp_json_encode( [ $message->to ] ),
				'input_data'   => wp_json_encode( (object) $message->values ),
				'pattern_code' => $message->pattern,
			],
			self::ENDPOINT
		);

		$res = $this->http( 'POST', $url );
		if ( $res instanceof Result ) {
			return $res;
		}

		$body = trim( $res['body'] );
		if ( $res['code'] < 300 && '' !== $body && ctype_digit( $body ) ) {
			return Result::ok( $body );
		}

		return Result::fail( 'rejected', self::error_text( $body ) ?: __( 'سامانه پیام را نپذیرفت.', 'darvazeh' ), $body );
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
