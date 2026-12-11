<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیامِ آمادهٔ ارسال برای یک سامانه.
 *
 * در حالت الگو (pattern) «values» نام متغیر سامانه => مقدار است، به همان
 * ترتیبی که مدیر نوشته (سامانه‌هایی مثل ملی‌پیامک فقط ترتیب را می‌فهمند).
 * در حالت متنی «text» متن کامل با متغیرهای جایگزین‌شده است.
 */
final class Message {

	/** @var string شمارهٔ گیرنده به قالب داخلی 09xxxxxxxxx */
	public $to;

	/** @var string رویداد (login_otp، register_otp…) */
	public $event;

	/** @var string شناسهٔ الگو در سامانه */
	public $pattern = '';

	/** @var array<string,string> */
	public $values = [];

	/** @var string */
	public $text = '';

	/** @var array<string,string> همهٔ متغیرهای خام (code، site_name…) */
	public $vars = [];

	public function __construct( string $to, string $event, array $vars ) {
		$this->to    = $to;
		$this->event = $event;
		$this->vars  = array_map( 'strval', $vars );
	}

	/** کد تأیید این پیام، اگر پیامِ کد باشد */
	public function code(): string {
		return (string) ( $this->vars['code'] ?? '' );
	}
}
