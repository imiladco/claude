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
 *   POST https://api.kavenegar.com/v1/{API-KEY}/verify/lookup.json
 *   receptor, template, token, token2, token3, token10, token20, type=sms|call
 *
 * کلید API در مسیر نشانی است؛ پس نشانی هرگز در گزارش یا پیام خطا نمی‌آید
 * (Gateway::scrub). پاسخ: { return: { status, message }, entries: [ { messageid,
 * cost, status } ] } و کد HTTP همان return.status است.
 *
 * فقط پارامترهای token، token2، token3، token10 و token20 پذیرفته می‌شوند.
 * token تا token3 فاصله نمی‌پذیرند؛ فاصله با نیم‌فاصله عوض می‌شود تا نام
 * چندبخشی (مثل «علی رضا») پیام را خراب نکند. طول token حداکثر ۱۰۰ نویسه است.
 */
class Kavenegar extends Gateway {

	public const BASE = 'https://api.kavenegar.com/v1/%s/%s';

	private const TOKENS = [ 'token', 'token2', 'token3', 'token10', 'token20' ];

	/**
	 * کد ← [کلاس، پیام برای مدیر]. منبع: SDK رسمی و جدول خطاهای مستندات.
	 */
	private const ERRORS = [
		400 => [ Result::CONFIG, 'پارامترها کامل نیستند.' ],
		401 => [ Result::ACCOUNT, 'حساب کاربری غیرفعال است.' ],
		402 => [ Result::TRANSIENT, 'عملیات ناموفق بود.' ],
		403 => [ Result::ACCOUNT, 'کلید API معتبر نیست.' ],
		404 => [ Result::CONFIG, 'متد ناشناخته است.' ],
		405 => [ Result::CONFIG, 'روش درخواست (GET/POST) اشتباه است.' ],
		406 => [ Result::CONFIG, 'پارامترهای اجباری خالی هستند.' ],
		407 => [ Result::ACCOUNT, 'دسترسی به این اطلاعات یا متد مجاز نیست.' ],
		409 => [ Result::TRANSIENT, 'سرور کاوه‌نگار مشغول است.' ],
		411 => [ Result::RECIPIENT, 'شمارهٔ گیرنده معتبر نیست.' ],
		412 => [ Result::CONFIG, 'شمارهٔ فرستنده معتبر نیست.' ],
		413 => [ Result::CONFIG, 'متن پیام خالی یا بیش از حد طولانی است.' ],
		414 => [ Result::CONFIG, 'تعداد رکوردها بیش از حد مجاز است.' ],
		416 => [ Result::ACCOUNT, 'IP سرور سایت با IPهای مجاز حساب کاوه‌نگار نمی‌خواند.' ],
		417 => [ Result::CONFIG, 'تاریخ ارسال معتبر نیست.' ],
		418 => [ Result::ACCOUNT, 'اعتبار حساب کافی نیست.' ],
		420 => [ Result::CONFIG, 'استفاده از لینک در متن مجاز نیست.' ],
		422 => [ Result::CONFIG, 'پارامترها نویسهٔ نامعتبر دارند.' ],
		424 => [ Result::CONFIG, 'الگو پیدا نشد یا هنوز تأیید نشده است.' ],
		426 => [ Result::ACCOUNT, 'این متد به حساب پیشرفته نیاز دارد.' ],
		427 => [ Result::ACCOUNT, 'این خط به حساب پیشرفته نیاز دارد.' ],
		428 => [ Result::CONFIG, 'ارسال کد صوتی (call) برای این الگو ممکن نیست.' ],
		431 => [ Result::CONFIG, 'ساختار کد الگو درست نیست.' ],
		432 => [ Result::CONFIG, 'پارامتر کد در متن الگو پیدا نشد.' ],
		451 => [ Result::TRANSIENT, 'درخواست‌ها بیش از حد مجاز؛ کمی بعد.' ],
		501 => [ Result::ACCOUNT, 'حساب آزمایشی فقط به شمارهٔ صاحب حساب پیامک می‌فرستد.' ],
	];

	public function fields(): array {
		return [
			'api_key' => [ 'label' => __( 'کلید API', 'darvazeh' ), 'type' => 'secret', 'desc' => __( 'پنل کاوه‌نگار ← تنظیمات ← API Key', 'darvazeh' ) ],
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

	public function params_hint(): string {
		return 'token=code';
	}

	public function params_help(): string {
		return __( 'هر خط: tokenِ کاوه‌نگار=متغیر افزونه؛ مثلاً token=code و token2=first_name. نام‌های مجاز: token، token2، token3، token10، token20.', 'darvazeh' );
	}

	public function check( array $config ): ?Result {
		$res = $this->http( 'GET', self::url( $config, 'account/info.json' ) );
		if ( $res instanceof Result ) {
			return $res;
		}
		$data   = self::json( $res['body'] );
		$status = (int) ( $data['return']['status'] ?? $res['code'] );
		if ( 200 === $status ) {
			$credit = (float) ( $data['entries']['remaincredit'] ?? 0 );
			/* translators: %s: credit in rials */
			return Result::ok( '', 0, sprintf( __( 'اتصال برقرار است. اعتبار: %s ریال', 'darvazeh' ), number_format( $credit ) ) );
		}
		return $this->error( $status, $data, $res );
	}

	/** پارامترهای ارسال، جدا از HTTP تا مستقل تست شود */
	public function body( Message $message ): array {
		$body = [
			'receptor' => $message->to,
			'template' => $message->pattern,
		];

		$free = self::TOKENS;
		$rest = [];
		foreach ( $message->values as $name => $value ) {
			$name = strtolower( (string) $name );
			if ( in_array( $name, $free, true ) ) {
				$body[ $name ] = (string) $value;
				$free          = array_values( array_diff( $free, [ $name ] ) );
			} else {
				$rest[] = (string) $value;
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
				$body[ $name ] = mb_substr( (string) preg_replace( '/\s+/u', "\u{200C}", trim( $body[ $name ] ) ), 0, 100 );
			}
		}
		return $body;
	}

	public function send( Message $message, array $config ): Result {
		$res = $this->http( 'POST', self::url( $config, 'verify/lookup.json' ), [ 'body' => $this->body( $message ) ] );
		if ( $res instanceof Result ) {
			return $res;
		}
		return $this->parse( $res );
	}

	/** @param array{code:int,body:string} $res */
	public function parse( array $res ): Result {
		$data = self::json( $res['body'] );
		if ( null === $data ) {
			// پاسخ غیر JSON با کد موفق: معلوم نیست ارسال شد یا نه
			return $res['code'] >= 200 && $res['code'] < 300
				? Result::fail( Result::AMBIGUOUS, 'garbled', __( 'پاسخ سامانه خوانا نبود.', 'darvazeh' ), $res['body'] )
				: self::http_fail( $res );
		}

		$status = (int) ( $data['return']['status'] ?? $res['code'] );
		if ( 200 === $status ) {
			$entry = (array) ( $data['entries'][0] ?? [] );
			return Result::ok( (string) ( $entry['messageid'] ?? '' ), (int) ( $entry['cost'] ?? 0 ) );
		}
		return $this->error( $status, $data, $res );
	}

	private function error( int $status, ?array $data, array $res ): Result {
		$known = self::ERRORS[ $status ] ?? null;
		$text  = (string) ( $data['return']['message'] ?? '' );
		$class = $known ? $known[0] : self::http_class( $status );
		$label = $known ? $known[1] : '';

		$message = trim( $label . ( '' !== $text && $text !== $label ? ' (' . $text . ')' : '' ) );
		if ( '' === $message ) {
			/* translators: %d: status */
			$message = sprintf( __( 'کاوه‌نگار درخواست را نپذیرفت (کد %d).', 'darvazeh' ), $status );
		}
		return Result::fail( $class, (string) $status, $message, $res['body'] );
	}

	private static function url( array $config, string $path ): string {
		return sprintf( self::BASE, rawurlencode( trim( (string) ( $config['api_key'] ?? '' ) ) ), $path );
	}
}
