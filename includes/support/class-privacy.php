<?php
namespace Darban\Support;

use Darban\Auth\Phone;
use Darban\Data\Phones;
use Darban\Data\Schema;
use Darban\Data\Tokens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ابزار حریم خصوصی وردپرس (ابزارها ← خروجی/پاک کردن داده‌های شخصی).
 *
 * داده‌ای که دربان از هر نفر نگه می‌دارد: شمارهٔ تأییدشده و زمان و راه
 * تأییدش، پذیرش قوانین، و ردیف‌های گزارش پیامک (با شمارهٔ پوشیده و شناسهٔ
 * HMAC، بدون متن یا کد). خروجی همهٔ این‌ها را می‌دهد و پاک‌کردن، اتصال
 * شماره و گزارش‌ها را حذف می‌کند؛ حساب کاربری خودش دست نمی‌خورد.
 */
final class Privacy {

	public static function hook(): void {
		add_filter( 'wp_privacy_personal_data_exporters', [ self::class, 'exporters' ] );
		add_filter( 'wp_privacy_personal_data_erasers', [ self::class, 'erasers' ] );
		add_action( 'admin_init', [ self::class, 'policy' ] );
	}

	public static function exporters( array $list ): array {
		$list['darban'] = [ 'exporter_friendly_name' => __( 'دربان (ورود با پیامک)', 'darban' ), 'callback' => [ self::class, 'export' ] ];
		return $list;
	}

	public static function erasers( array $list ): array {
		$list['darban'] = [ 'eraser_friendly_name' => __( 'دربان (ورود با پیامک)', 'darban' ), 'callback' => [ self::class, 'erase' ] ];
		return $list;
	}

	/** درخواست با ایمیل یا شماره (وردپرس فقط ایمیل می‌پذیرد؛ افزونه‌ها شماره را هم می‌فرستند) */
	private static function target( string $who ): array {
		$user  = is_email( $who ) ? get_user_by( 'email', $who ) : null;
		$phone = $user ? Phones::phone( $user->ID ) : Phone::normalize( $who );
		if ( ! $user && '' !== $phone && ( $id = Phones::user( $phone ) ) ) {
			$user = get_user_by( 'id', $id );
		}
		return [ $user ?: null, $phone ];
	}

	public static function export( string $who, int $page = 1 ): array {
		[ $user, $phone ] = self::target( $who );
		$items            = [];
		if ( $user && ( $row = Phones::row( $user->ID ) ) ) {
			$data = [
				[ 'name' => __( 'شمارهٔ موبایل', 'darban' ), 'value' => Phone::local( $row['phone'] ) ],
				[ 'name' => __( 'زمان تأیید', 'darban' ), 'value' => wp_date( 'Y-m-d H:i', $row['verified_at'] ) ],
				[ 'name' => __( 'روش تأیید', 'darban' ), 'value' => $row['source'] ],
			];
			$terms = get_user_meta( $user->ID, 'darban_terms', true );
			if ( is_array( $terms ) && ! empty( $terms['at'] ) ) {
				/* translators: 1: version, 2: date */
				$data[] = [ 'name' => __( 'پذیرش قوانین', 'darban' ), 'value' => sprintf( __( 'نسخهٔ %1$s در %2$s', 'darban' ), $terms['version'] ?? '', wp_date( 'Y-m-d H:i', (int) $terms['at'] ) ) ];
			}
			$items[] = [ 'group_id' => 'darban', 'group_label' => __( 'ورود با پیامک', 'darban' ), 'item_id' => 'darban-phone-' . $user->ID, 'data' => $data ];
		}

		if ( '' !== $phone && Schema::installed() ) {
			global $wpdb;
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_at, event, status, phone_masked FROM ' . Schema::log() . ' WHERE subject = UNHEX(%s) ORDER BY id DESC LIMIT 500', Tokens::subject( 'log|' . $phone ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
			foreach ( (array) $rows as $row ) {
				$items[] = [
					'group_id'    => 'darban-sms',
					'group_label' => __( 'پیامک‌های فرستاده‌شده', 'darban' ),
					'item_id'     => 'darban-sms-' . $row['id'],
					'data'        => [
						[ 'name' => __( 'زمان', 'darban' ), 'value' => wp_date( 'Y-m-d H:i', (int) $row['created_at'] ) ],
						[ 'name' => __( 'نوع', 'darban' ), 'value' => $row['event'] ],
						[ 'name' => __( 'وضعیت', 'darban' ), 'value' => $row['status'] ],
						[ 'name' => __( 'شماره', 'darban' ), 'value' => $row['phone_masked'] ],
					],
				];
			}
		}
		return [ 'data' => $items, 'done' => true ];
	}

	public static function erase( string $who, int $page = 1 ): array {
		[ $user, $phone ] = self::target( $who );
		$removed          = false;
		if ( $user ) {
			if ( Phones::phone( $user->ID ) ) {
				Phones::forget( $user->ID );
				$removed = true;
			}
			foreach ( [ Phones::META, 'darban_terms', 'darban_no_password' ] as $key ) {
				$removed = delete_user_meta( $user->ID, $key ) || $removed;
			}
		}
		if ( '' !== $phone && Schema::installed() ) {
			global $wpdb;
			$removed = (bool) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::log() . ' WHERE subject = UNHEX(%s)', Tokens::subject( 'log|' . $phone ) ) ) || $removed; // phpcs:ignore WordPress.DB
		}
		$messages = $user && $removed ? [ __( 'شمارهٔ این کاربر از حسابش جدا شد؛ از این پس با پیامک وارد این حساب نمی‌شود.', 'darban' ) ] : [];
		return [ 'items_removed' => $removed, 'items_retained' => false, 'messages' => $messages, 'done' => true ];
	}

	/** متن پیشنهادی برای برگهٔ حریم خصوصی */
	public static function policy(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . __( 'برای ورود و ثبت‌نام، شمارهٔ موبایل شما را می‌گیریم و با پیامک یک کد یک‌بارمصرف به آن می‌فرستیم. شمارهٔ تأییدشده، زمان تأیید و پذیرش قوانین در حساب شما نگه داشته می‌شود.', 'darban' ) . '</p>'
			. '<p>' . __( 'برای جلوگیری از سوءاستفاده، گزارش ارسال پیامک (با شمارهٔ پوشیده، بدون متن پیام و کد) و شمارنده‌های کوتاه‌مدت تلاش، که از نشانی IP ساخته می‌شوند، مدت محدودی نگه داشته می‌شوند. کدها هرگز به شکل خام ذخیره نمی‌شوند.', 'darban' ) . '</p>'
			. '<p>' . __( 'پیامک‌ها از طریق سامانهٔ پیامکی که مدیر سایت انتخاب کرده فرستاده می‌شوند و شمارهٔ شما برای ارسال به آن سامانه داده می‌شود.', 'darban' ) . '</p>';
		wp_add_privacy_policy_content( __( 'دربان (ورود با پیامک)', 'darban' ), wp_kses_post( $text ) );
	}
}
