<?php
namespace Darvazeh\Sms;

use Darvazeh\Data\Schema;
use Darvazeh\Data\Tokens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * گزارش ارسال‌ها (جدول darvazeh_sms_log).
 *
 * هر تلاش یک ردیف: سامانه، کلاس خطا، شناسهٔ پیام سامانه، هزینه و زمان پاسخ.
 * شماره نیمه‌پنهان است و برای «همهٔ ارسال‌های این شماره» (ابزار حریم خصوصی)
 * فقط HMAC آن ذخیره می‌شود. کد تأیید هرگز ذخیره نمی‌شود و پاسخ خام فقط
 * برای خطا، کوتاه‌شده و بدون کلید.
 *
 * نگهداری ۳۰ روز (فیلتر darvazeh_log_days، بین ۷ تا ۳۶۵)، پاک‌سازی تنبل.
 */
final class Log {

	public const DAYS = 30;

	public static function add( string $event, string $phone, Result $result, bool $backup = false ): void {
		global $wpdb;
		if ( ! \Darvazeh\Data\Schema::installed() ) {
			return;
		}
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO ' . Schema::log() . ' (created_at, event, gateway, is_backup, status, phone_masked, subject, remote_id, cost, latency_ms, error_code, error_text, raw)
				VALUES (%d, %s, %s, %d, %s, %s, UNHEX(%s), %s, %d, %d, %s, %s, %s)',
				time(),
				substr( $event, 0, 32 ),
				substr( $result->gateway, 0, 32 ),
				$backup ? 1 : 0,
				$result->class,
				self::mask( $phone ),
				Tokens::subject( 'log|' . \Darvazeh\Auth\Phone::normalize( $phone ) ),
				$result->remote_id,
				$result->cost,
				min( 16777215, $result->latency ),
				$result->ok ? '' : $result->code,
				$result->ok ? '' : mb_substr( $result->message, 0, 255 ),
				$result->ok ? '' : mb_substr( Gateway::scrub( $result->raw ), 0, 1000 )
			)
		);
		if ( 1 === random_int( 1, 100 ) ) {
			self::prune();
		}
	}

	public static function days(): int {
		return max( 7, min( 365, (int) apply_filters( 'darvazeh_log_days', self::DAYS ) ) );
	}

	public static function prune(): int {
		global $wpdb;
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::log() . ' WHERE created_at < %d LIMIT 5000', time() - self::days() * DAY_IN_SECONDS ) );
	}

	/** آخرین ارسال‌ها برای پیشخوان، به همان شکل قبلی (t، e، p، g، b، ok، m، r) */
	public static function all( int $limit = 50 ): array {
		global $wpdb;
		if ( ! Schema::installed() ) {
			return [];
		}
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT created_at, event, gateway, is_backup, status, phone_masked, remote_id, cost, latency_ms, error_code, error_text, raw FROM ' . Schema::log() . ' ORDER BY id DESC LIMIT %d', $limit ),
			ARRAY_A
		);
		$out = [];
		foreach ( (array) $rows as $row ) {
			$out[] = [
				't'  => (int) $row['created_at'],
				'e'  => (string) $row['event'],
				'p'  => (string) $row['phone_masked'],
				'g'  => (string) $row['gateway'],
				'b'  => (int) $row['is_backup'],
				'ok' => Result::OK === $row['status'] ? 1 : 0,
				'c'  => (string) $row['status'],
				'id' => (string) $row['remote_id'],
				'$'  => (int) $row['cost'],
				'ms' => (int) $row['latency_ms'],
				'm'  => (string) $row['error_text'],
				'r'  => (string) $row['raw'],
			];
		}
		return $out;
	}

	/**
	 * شمارش روزانه برای نمودار، از خود گزارش (جدول خلاصهٔ جدا لازم نیست).
	 *
	 * @return array<string,array{0:int,1:int}> روز => [موفق، ناموفق]
	 */
	public static function stats( int $days = 30 ): array {
		global $wpdb;
		if ( ! Schema::installed() ) {
			return [];
		}
		$offset = (int) round( (float) get_option( 'gmt_offset', 0 ) * HOUR_IN_SECONDS );
		$tz     = wp_timezone();
		$since  = ( new \DateTimeImmutable( 'today', $tz ) )->modify( '-' . ( $days - 1 ) . ' days' )->getTimestamp();
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(FROM_UNIXTIME(created_at + %d, '%%Y-%%m-%%d')) AS d, SUM(status = 'ok') AS ok, SUM(status <> 'ok') AS bad
				FROM " . Schema::log() . ' WHERE created_at >= %d GROUP BY d ORDER BY d',
				// FROM_UNIXTIME به منطقهٔ زمانی سرور MySQL است؛ اختلاف را خودمان اعمال می‌کنیم
				$offset - (int) $wpdb->get_var( 'SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW())' ),
				$since
			),
			ARRAY_A
		);
		$out = [];
		foreach ( (array) $rows as $row ) {
			$out[ (string) $row['d'] ] = [ (int) $row['ok'], (int) $row['bad'] ];
		}
		return $out;
	}

	public static function clear(): void {
		global $wpdb;
		if ( Schema::installed() ) {
			$wpdb->query( 'DELETE FROM ' . Schema::log() ); // phpcs:ignore WordPress.DB
		}
	}

	/** 09121234567 ← 0912***4567 */
	public static function mask( string $phone ): string {
		$phone = \Darvazeh\Auth\Phone::local( \Darvazeh\Auth\Phone::normalize( $phone ) ?: $phone );
		$len   = strlen( $phone );
		return $len > 7 ? substr( $phone, 0, 4 ) . str_repeat( '*', $len - 8 ) . substr( $phone, -4 ) : $phone;
	}
}
