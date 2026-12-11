<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نتیجهٔ یک ارسال. پاسخ خام سامانه نگه داشته می‌شود تا در گزارش ارسال‌ها
 * دلیل خطا (اعتبار، الگو، خط) برای مدیر روشن باشد.
 */
final class Result {

	/** @var bool */
	public $ok;

	/** @var string کد کوتاه خطا (no_gateway، not_configured، http، rejected…) */
	public $code;

	/** @var string پیام قابل‌نمایش به مدیر */
	public $message;

	/** @var string پاسخ خام (کوتاه‌شده) */
	public $raw;

	/** @var string شناسهٔ سامانه‌ای که ارسال را انجام داد */
	public $gateway = '';

	private function __construct( bool $ok, string $code, string $message, string $raw ) {
		$this->ok      = $ok;
		$this->code    = $code;
		$this->message = $message;
		$this->raw     = $raw;
	}

	public static function ok( string $raw = '', string $message = '' ): self {
		return new self( true, 'ok', '' !== $message ? $message : __( 'ارسال شد.', 'darvazeh' ), self::clip( $raw ) );
	}

	public static function fail( string $code, string $message, string $raw = '' ): self {
		return new self( false, $code, $message, self::clip( $raw ) );
	}

	private static function clip( string $raw ): string {
		$raw = trim( $raw );
		return function_exists( 'mb_substr' ) ? mb_substr( $raw, 0, 500 ) : substr( $raw, 0, 500 );
	}
}
