<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بلیت کوتاه‌عمر «این شماره تأیید شده».
 *
 * بعد از تأیید کد، مرحلهٔ بعد (تکمیل ثبت‌نام، رمز تازه) به جای اعتماد به
 * شماره‌ای که مرورگر می‌فرستد (یا کوکی قابل دستکاری)، این بلیت تصادفی را
 * می‌گیرد. بلیت فقط با موفقیت مصرف می‌شود تا خطای یک فیلد کاربر را به
 * اول کار برنگرداند.
 */
final class Tickets {

	public const TTL = 900;

	private static function key( string $ticket ): string {
		return 'dvz_tk_' . substr( hash( 'sha256', $ticket ), 0, 32 );
	}

	public static function issue( string $purpose, string $phone ): string {
		$ticket = bin2hex( random_bytes( 16 ) );
		set_transient( self::key( $ticket ), [ 'purpose' => $purpose, 'phone' => $phone ], self::TTL );
		return $ticket;
	}

	/** @return string شمارهٔ تأییدشده یا رشتهٔ خالی */
	public static function phone( string $ticket, string $purpose ): string {
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $ticket ) ) {
			return '';
		}
		$data = get_transient( self::key( $ticket ) );
		return is_array( $data ) && $purpose === ( $data['purpose'] ?? '' ) ? (string) $data['phone'] : '';
	}

	public static function consume( string $ticket ): void {
		delete_transient( self::key( $ticket ) );
	}
}
