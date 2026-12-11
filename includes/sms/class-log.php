<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * گزارش آخرین ارسال‌ها برای عیب‌یابی در پیشخوان.
 *
 * فقط یک گزینهٔ بدون autoload با سقف ثابت؛ دیتابیس با گذر زمان بزرگ نمی‌شود.
 * شماره نیمه‌پنهان و کد تأیید هرگز ذخیره نمی‌شود.
 */
final class Log {

	public const OPTION = 'darvazeh_sms_log';
	public const LIMIT  = 50;

	public static function add( string $event, string $phone, Result $result, bool $backup = false ): void {
		$list = self::all();

		array_unshift(
			$list,
			[
				't'  => time(),
				'e'  => $event,
				'p'  => self::mask( $phone ),
				'g'  => $result->gateway,
				'b'  => $backup ? 1 : 0,
				'ok' => $result->ok ? 1 : 0,
				'm'  => $result->ok ? '' : $result->message,
				'r'  => $result->ok ? '' : $result->raw,
			]
		);

		update_option( self::OPTION, array_slice( $list, 0, self::LIMIT ), false );
	}

	/** @return array<int,array<string,mixed>> */
	public static function all(): array {
		$list = get_option( self::OPTION, [] );
		return is_array( $list ) ? $list : [];
	}

	public static function clear(): void {
		delete_option( self::OPTION );
	}

	/** 09121234567 ← 0912***4567 */
	public static function mask( string $phone ): string {
		$len = strlen( $phone );
		return $len > 7 ? substr( $phone, 0, 4 ) . str_repeat( '*', $len - 8 ) . substr( $phone, -4 ) : $phone;
	}
}
