<?php
namespace Darvazeh\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیوند شمارهٔ تأییدشده ↔ کاربر (جدول darvazeh_phones).
 *
 * تنها منبع پیدا کردن حساب از روی شماره. هر شماره در کل شبکه به یک حساب
 * می‌خورد (کلید یکتا) و هر حساب یک شماره دارد. جستجو با ایندکس است: در
 * یک میلیون کاربر ۰٫۰۷ میلی‌ثانیه، در برابر ۵٫۷ ثانیه برای جستجو در متا.
 *
 * متای darvazeh_phone فقط رونوشتی برای افزونه‌های دیگر است و هرگز برای
 * ورود خوانده نمی‌شود؛ هر کسی که بتواند متای کاربر را ویرایش کند نباید
 * بتواند حساب دیگری را صاحب شود.
 */
final class Phones {

	public const META = 'darvazeh_phone';

	public static function hook(): void {
		add_action( 'deleted_user', [ self::class, 'forget' ] );
		add_action( 'wpmu_delete_user', [ self::class, 'forget' ] );
	}

	public static function user( string $phone ): ?int {
		global $wpdb;
		if ( '' === $phone ) {
			return null;
		}
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . Schema::phones() . ' WHERE phone = %s', $phone ) );
		return null === $id ? null : (int) $id;
	}

	public static function phone( int $user_id ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT phone FROM ' . Schema::phones() . ' WHERE user_id = %d', $user_id ) );
	}

	/** @return array{phone:string,verified_at:int,source:string}|null */
	public static function row( int $user_id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT phone, verified_at, source FROM ' . Schema::phones() . ' WHERE user_id = %d', $user_id ), ARRAY_A );
		return is_array( $row ) ? [ 'phone' => (string) $row['phone'], 'verified_at' => (int) $row['verified_at'], 'source' => (string) $row['source'] ] : null;
	}

	/**
	 * شماره را به کاربر ببند.
	 *
	 * اگر شماره به حساب دیگری بسته باشد، کاری نمی‌کند و false می‌دهد؛
	 * جابه‌جایی شماره بین حساب‌ها تصمیم مدیر است، نه نتیجهٔ یک برخورد.
	 */
	public static function bind( int $user_id, string $phone, string $source = 'otp' ): bool {
		global $wpdb;
		$owner = self::user( $phone );
		if ( null !== $owner && $owner !== $user_id ) {
			return false;
		}

		$table = Schema::phones();
		$ok    = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (user_id, phone, verified_at, source) VALUES (%d, %s, %d, %s)
				ON DUPLICATE KEY UPDATE
					verified_at = IF(user_id = VALUES(user_id), VALUES(verified_at), verified_at),
					source = IF(user_id = VALUES(user_id), VALUES(source), source),
					phone = IF(user_id = VALUES(user_id), VALUES(phone), phone)",
				$user_id,
				$phone,
				time(),
				substr( $source, 0, 20 )
			)
		);
		// در برخورد هم‌زمان روی کلید یکتای phone، ردیف صاحب قبلی دست نمی‌خورد
		if ( false === $ok || self::user( $phone ) !== $user_id ) {
			return false;
		}

		update_user_meta( $user_id, self::META, $phone );
		do_action( 'darvazeh_phone_bound', $user_id, $phone, $source );
		return true;
	}

	public static function forget( $user_id ): void {
		global $wpdb;
		$wpdb->delete( Schema::phones(), [ 'user_id' => (int) $user_id ], [ '%d' ] );
	}

	public static function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::phones() ); // phpcs:ignore WordPress.DB
	}
}
