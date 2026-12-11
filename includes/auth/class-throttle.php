<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * شمارندهٔ پنجرهٔ زمانی ثابت روی transient.
 *
 * بدون جدول اختصاصی: هر شمارنده یک transient با انقضای خودش است و
 * وردپرس منقضی‌ها را روزانه پاک می‌کند (با کش شیء اصلاً به دیتابیس نمی‌رود).
 */
final class Throttle {

	/** @return array{n:int,until:int} */
	private static function read( string $key ): array {
		$data = get_transient( $key );
		if ( ! is_array( $data ) || (int) ( $data['until'] ?? 0 ) <= time() ) {
			return [ 'n' => 0, 'until' => 0 ];
		}
		return [ 'n' => (int) $data['n'], 'until' => (int) $data['until'] ];
	}

	private static function key( string $bucket, string $id ): string {
		return 'dvz_t_' . substr( md5( $bucket . '|' . $id ), 0, 24 );
	}

	/** به سقف رسیده؟ (بدون شمارش) */
	public static function blocked( string $bucket, string $id, int $limit ): bool {
		return $limit > 0 && self::read( self::key( $bucket, $id ) )['n'] >= $limit;
	}

	/** ثانیه تا آزاد شدن */
	public static function wait( string $bucket, string $id ): int {
		$data = self::read( self::key( $bucket, $id ) );
		return $data['until'] ? max( 0, $data['until'] - time() ) : 0;
	}

	/** یک بار شمردن؛ true یعنی هنوز زیر سقف بود */
	public static function hit( string $bucket, string $id, int $limit, int $window ): bool {
		if ( $limit <= 0 ) {
			return true;
		}
		$key  = self::key( $bucket, $id );
		$data = self::read( $key );
		if ( $data['n'] >= $limit ) {
			return false;
		}
		$until = $data['until'] ?: time() + $window;
		set_transient( $key, [ 'n' => $data['n'] + 1, 'until' => $until ], max( 1, $until - time() ) );
		return true;
	}

	public static function clear( string $bucket, string $id ): void {
		delete_transient( self::key( $bucket, $id ) );
	}

	/** IP کاربر؛ پشت پراکسی/CDN با فیلتر قابل تنظیم */
	public static function ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		$ip = (string) apply_filters( 'darvazeh_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}
}
