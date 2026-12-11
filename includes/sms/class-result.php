<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نتیجهٔ یک ارسال.
 *
 * هر خطا در یکی از کلاس‌های زیر می‌نشیند و Sender فقط از روی کلاس تصمیم
 * می‌گیرد که سامانهٔ پشتیبان را امتحان کند یا نه:
 *
 *   transient  سامانه موقتاً در دسترس نیست (5xx، 429، اتصال برقرار نشد)   → پشتیبان
 *   account    حساب: اعتبار، کلید، IP مجاز، حساب غیرفعال                  → پشتیبان + هشدار به مدیر
 *   config     تنظیم: الگو، خط، پارامتر                                     → پشتیبان + هشدار به مدیر
 *   recipient  مشکل خود شماره (نامعتبر، لیست سیاه)                          → توقف؛ پشتیبان هم نمی‌تواند
 *   ambiguous  درخواست رفته ولی جواب نیامده (timeout بعد از اتصال)        → توقف؛ شاید رسیده باشد،
 *              ارسال فوری از پشتیبان یعنی دو پیامک. «ارسال دوباره» کاربر از پشتیبان می‌رود.
 */
final class Result {

	public const OK        = 'ok';
	public const TRANSIENT = 'transient';
	public const ACCOUNT   = 'account';
	public const CONFIG    = 'config';
	public const RECIPIENT = 'recipient';
	public const AMBIGUOUS = 'ambiguous';

	/** @var bool */
	public $ok;

	/** @var string یکی از کلاس‌های بالا */
	public $class;

	/** @var string کد کوتاه خطا یا کد خطای خود سامانه */
	public $code;

	/** @var string پیام قابل‌نمایش به مدیر */
	public $message;

	/** @var string پاسخ خام کوتاه‌شده؛ فقط برای خطا نگه داشته می‌شود */
	public $raw;

	/** @var string شناسهٔ پیام در سامانه (برای گزارش تحویل) */
	public $remote_id = '';

	/** @var int هزینه به ریال، اگر سامانه گفته باشد */
	public $cost = 0;

	/** @var string شناسهٔ سامانه‌ای که ارسال را انجام داد */
	public $gateway = '';

	/** @var int مدت درخواست به میلی‌ثانیه */
	public $latency = 0;

	private function __construct( bool $ok, string $class, string $code, string $message, string $raw ) {
		$this->ok      = $ok;
		$this->class   = $class;
		$this->code    = $code;
		$this->message = $message;
		$this->raw     = $raw;
	}

	public static function ok( string $remote_id = '', int $cost = 0, string $message = '' ): self {
		$result            = new self( true, self::OK, 'ok', '' !== $message ? $message : __( 'ارسال شد.', 'darvazeh' ), '' );
		$result->remote_id = substr( $remote_id, 0, 64 );
		$result->cost      = max( 0, $cost );
		return $result;
	}

	public static function fail( string $class, string $code, string $message, string $raw = '' ): self {
		if ( ! in_array( $class, [ self::TRANSIENT, self::ACCOUNT, self::CONFIG, self::RECIPIENT, self::AMBIGUOUS ], true ) ) {
			$class = self::CONFIG;
		}
		return new self( false, $class, substr( $code, 0, 32 ), $message, self::clip( $raw ) );
	}

	public function is( string $class ): bool {
		return $this->class === $class;
	}

	/** پشتیبان می‌تواند کمک کند؟ */
	public function retryable(): bool {
		return in_array( $this->class, [ self::TRANSIENT, self::ACCOUNT, self::CONFIG ], true );
	}

	/** مدیر باید بداند (اعتبار تمام شده، الگو رد شده…) */
	public function needs_admin(): bool {
		return in_array( $this->class, [ self::ACCOUNT, self::CONFIG ], true );
	}

	private static function clip( string $raw ): string {
		return mb_substr( trim( $raw ), 0, 500 );
	}
}
