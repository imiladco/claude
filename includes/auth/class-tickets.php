<?php
namespace Darvazeh\Auth;

use Darvazeh\Data\Tokens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بلیت کوتاه‌عمر «این مرحله انجام شده».
 *
 * بعد از تأیید کد، مرحلهٔ بعد (تکمیل ثبت‌نام، رمز تازه، رمز کارکنان) به
 * جای اعتماد به شماره‌ای که مرورگر می‌فرستد این بلیت تصادفی را می‌گیرد.
 * peek برای اعتبارسنجی فرم است و بلیت را نگه می‌دارد تا خطای یک فیلد کاربر
 * را به اول کار برنگرداند؛ claim اتمی است و فقط یک درخواست برنده می‌شود.
 */
final class Tickets {

	public const REGISTER = 1;
	public const RESET    = 2;
	public const STAFF    = 3;

	public static function issue( int $purpose, string $data ): string {
		return Tokens::ticket( $purpose, $data, Policy::get( 'ticket_ttl' ) );
	}

	public static function peek( int $purpose, string $ticket ): string {
		return (string) Tokens::peek( $purpose, $ticket );
	}

	public static function claim( int $purpose, string $ticket ): string {
		return (string) Tokens::claim( $purpose, $ticket );
	}
}
