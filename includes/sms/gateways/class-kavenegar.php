<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کاوه‌نگار — Verify Lookup.
 *
 * فقط پارامترهای token، token2، token3، token10 و token20 را می‌پذیرد.
 * اگر مدیر نام دیگری نوشته باشد، متغیرها به ترتیب به همین‌ها داده می‌شوند.
 * token تا token3 فاصله نمی‌پذیرند؛ فاصله با نیم‌فاصله عوض می‌شود تا نام
 * چندبخشی (مثل «علی رضا») پیام را خراب نکند.
 */
class Kavenegar extends Gateway {

	public const ENDPOINT = 'https://api.kavenegar.com/v1/%s/verify/lookup.json';

	private const TOKENS = [ 'token', 'token2', 'token3', 'token10', 'token20' ];

	public function fields(): array {
		return [
			'api_key' => [ 'label' => __( 'کلید API', 'darvazeh' ), 'type' => 'secret' ],
		];
	}

	public function param_style(): string {
		return 'slots';
	}

	public function slots(): array {
		return self::TOKENS;
	}

	public function placeholder( string $name, int $index ): string {
		return '%' . $name;
	}

	public function check( array $config ): ?Result {
		$res = $this->http( 'GET', sprintf( 'https://api.kavenegar.com/v1/%s/account/info.json', rawurlencode( (string) $config['api_key'] ) ) );
		if ( $res instanceof Result ) {
			return $res;
		}
		$data = self::json( $res['body'] );
		if ( is_array( $data ) && 200 === (int) ( $data['return']['status'] ?? 0 ) ) {
			/* translators: %s: credit in rials */
			return Result::ok( $res['body'], sprintf( __( 'اتصال برقرار است. اعتبار: %s ریال', 'darvazeh' ), number_format( (float) ( $data['entries']['remaincredit'] ?? 0 ), 0 ) ) );
		}
		$text = is_array( $data ) ? (string) ( $data['return']['message'] ?? '' ) : '';
		return Result::fail( 'rejected', '' !== $text ? $text : __( 'کلید API پذیرفته نشد.', 'darvazeh' ), $res['body'] );
	}

	public function params_hint(): string {
		return 'token=code';
	}

	public function params_help(): string {
		return __( 'هر خط: tokenِ کاوه‌نگار=متغیر افزونه؛ مثلاً token=code و token2=first_name. نام‌های مجاز: token، token2، token3، token10، token20.', 'darvazeh' );
	}

	public function send( Message $message, array $config ): Result {
		$body = [
			'receptor' => $message->to,
			'template' => $message->pattern,
		];

		$free = self::TOKENS;
		$rest = [];
		foreach ( $message->values as $name => $value ) {
			$name = strtolower( (string) $name );
			if ( in_array( $name, $free, true ) ) {
				$body[ $name ] = $value;
				$free          = array_values( array_diff( $free, [ $name ] ) );
			} else {
				$rest[] = $value;
			}
		}
		foreach ( $rest as $value ) {
			$name = array_shift( $free );
			if ( null === $name ) {
				break;
			}
			$body[ $name ] = $value;
		}

		foreach ( [ 'token', 'token2', 'token3' ] as $name ) {
			if ( isset( $body[ $name ] ) ) {
				$body[ $name ] = preg_replace( '/\s+/u', "\u{200C}", trim( (string) $body[ $name ] ) );
			}
		}

		$res = $this->http( 'POST', sprintf( self::ENDPOINT, rawurlencode( (string) $config['api_key'] ) ), [ 'body' => $body ] );
		if ( $res instanceof Result ) {
			return $res;
		}

		$data   = self::json( $res['body'] );
		$status = is_array( $data ) ? (int) ( $data['return']['status'] ?? 0 ) : 0;
		if ( 200 === $status ) {
			return Result::ok( $res['body'] );
		}

		$text = is_array( $data ) ? (string) ( $data['return']['message'] ?? '' ) : '';
		return '' !== $text ? Result::fail( 'rejected', $text, $res['body'] ) : self::http_fail( $res );
	}
}
