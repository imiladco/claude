<?php
namespace Darvazeh\Support;

use Darvazeh\Auth\Phone;
use Darvazeh\Data\Phones;
use Darvazeh\Data\Schema;
use Darvazeh\Data\Tokens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ابزار حریم خصوصی وردپرس (ابزارها ← خروجی/پاک کردن داده‌های شخصی).
 *
 * داده‌ای که دروازه از هر نفر نگه می‌دارد: شمارهٔ تأییدشده و زمان و راه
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
		$list['darvazeh'] = [ 'exporter_friendly_name' => __( 'دروازه (ورود با پیامک)', 'darvazeh' ), 'callback' => [ self::class, 'export' ] ];
		return $list;
	}

	public static function erasers( array $list ): array {
		$list['darvazeh'] = [ 'eraser_friendly_name' => __( 'دروازه (ورود با پیامک)', 'darvazeh' ), 'callback' => [ self::class, 'erase' ] ];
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
				[ 'name' => __( 'شمارهٔ موبایل', 'darvazeh' ), 'value' => Phone::local( $row['phone'] ) ],
				[ 'name' => __( 'زمان تأیید', 'darvazeh' ), 'value' => wp_date( 'Y-m-d H:i', $row['verified_at'] ) ],
				[ 'name' => __( 'روش تأیید', 'darvazeh' ), 'value' => $row['source'] ],
			];
			$terms = get_user_meta( $user->ID, 'darvazeh_terms', true );
			if ( is_array( $terms ) && ! empty( $terms['at'] ) ) {
				/* translators: 1: version, 2: date */
				$data[] = [ 'name' => __( 'پذیرش قوانین', 'darvazeh' ), 'value' => sprintf( __( 'نسخهٔ %1$s در %2$s', 'darvazeh' ), $terms['version'] ?? '', wp_date( 'Y-m-d H:i', (int) $terms['at'] ) ) ];
			}
			$items[] = [ 'group_id' => 'darvazeh', 'group_label' => __( 'ورود با پیامک', 'darvazeh' ), 'item_id' => 'darvazeh-phone-' . $user->ID, 'data' => $data ];
		}

		if ( '' !== $phone && Schema::installed() ) {
			global $wpdb;
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_at, event, status, phone_masked FROM ' . Schema::log() . ' WHERE subject = UNHEX(%s) ORDER BY id DESC LIMIT 500', Tokens::subject( 'log|' . $phone ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
			foreach ( (array) $rows as $row ) {
				$items[] = [
					'group_id'    => 'darvazeh-sms',
					'group_label' => __( 'پیامک‌های فرستاده‌شده', 'darvazeh' ),
					'item_id'     => 'darvazeh-sms-' . $row['id'],
					'data'        => [
						[ 'name' => __( 'زمان', 'darvazeh' ), 'value' => wp_date( 'Y-m-d H:i', (int) $row['created_at'] ) ],
						[ 'name' => __( 'نوع', 'darvazeh' ), 'value' => $row['event'] ],
						[ 'name' => __( 'وضعیت', 'darvazeh' ), 'value' => $row['status'] ],
						[ 'name' => __( 'شماره', 'darvazeh' ), 'value' => $row['phone_masked'] ],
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
			foreach ( [ Phones::META, 'darvazeh_terms', 'darvazeh_no_password' ] as $key ) {
				$removed = delete_user_meta( $user->ID, $key ) || $removed;
			}
		}
		if ( '' !== $phone && Schema::installed() ) {
			global $wpdb;
			$removed = (bool) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::log() . ' WHERE subject = UNHEX(%s)', Tokens::subject( 'log|' . $phone ) ) ) || $removed; // phpcs:ignore WordPress.DB
		}
		$messages = $user && $removed ? [ __( 'شمارهٔ این کاربر از حسابش جدا شد؛ از این پس با پیامک وارد این حساب نمی‌شود.', 'darvazeh' ) ] : [];
		return [ 'items_removed' => $removed, 'items_retained' => false, 'messages' => $messages, 'done' => true ];
	}

	/** متن پیشنهادی برای برگهٔ حریم خصوصی */
	public static function policy(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . __( 'برای ورود و ثبت‌نام، شمارهٔ موبایل شما را می‌گیریم و با پیامک یک کد یک‌بارمصرف به آن می‌فرستیم. شمارهٔ تأییدشده، زمان تأیید و پذیرش قوانین در حساب شما نگه داشته می‌شود.', 'darvazeh' ) . '</p>'
			. '<p>' . __( 'برای جلوگیری از سوءاستفاده، گزارش ارسال پیامک (با شمارهٔ پوشیده، بدون متن پیام و کد) و شمارنده‌های کوتاه‌مدت تلاش، که از نشانی IP ساخته می‌شوند، مدت محدودی نگه داشته می‌شوند. کدها هرگز به شکل خام ذخیره نمی‌شوند.', 'darvazeh' ) . '</p>'
			. '<p>' . __( 'پیامک‌ها از طریق سامانهٔ پیامکی که مدیر سایت انتخاب کرده فرستاده می‌شوند و شمارهٔ شما برای ارسال به آن سامانه داده می‌شود.', 'darvazeh' ) . '</p>';
		wp_add_privacy_policy_content( __( 'دروازه (ورود با پیامک)', 'darvazeh' ), wp_kses_post( $text ) );
	}
}
