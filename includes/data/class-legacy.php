<?php
namespace Darban\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * انتقال داده از نام قبلی افزونه («دروازه» / darvazeh) به دربان.
 *
 * یک بار برای هر سایت، زیر قفل کوتاه و بی‌خطر برای اجرای دوباره:
 *   - گزینه‌ها: هر گزینهٔ darvazeh_* که همتای دربانش هنوز ساخته نشده کپی می‌شود.
 *     گزینهٔ قدیمی نگه داشته می‌شود تا «بازیابی تنظیمات قبلی» در پیشخوان ممکن بماند.
 *   - جدول‌ها: شماره‌های تأییدشده و گزارش پیامک با INSERT IGNORE به جدول تازه
 *     می‌روند (کدهای یکبارمصرف کوتاه‌عمرند و منتقل نمی‌شوند) و جدول قدیمی حذف می‌شود.
 *   - متای کاربر، ویجت المنتور، بلوک گوتنبرگ و رویداد کرون هم‌نام می‌شوند.
 *   - شورت‌کد [darvazeh] همیشه به‌عنوان نام مستعار کار می‌کند (Shortcode::hook).
 */
final class Legacy {

	public const DONE = 'darban_legacy';
	private const LOCK = 'darban_legacy_lock';

	/** گزینه‌های تنظیمات که «بازیابی» دستی آن‌ها را برمی‌گرداند */
	public const SETTINGS = [ 'auth', 'sms', 'secrets' ];

	/** سایر گزینه‌های داده‌ای */
	private const DATA = [ 'arvan_ranges', 'sms_stats', 'alert_email' ];

	private const META = [ 'phone', 'terms', 'no_password' ];

	public static function hook(): void {
		self::maybe();
	}

	/** خواندن یک گزینهٔ autoload؛ پس از انتقال هزینه‌ای ندارد */
	public static function maybe(): void {
		if ( get_option( self::DONE ) ) {
			return;
		}
		$lock = (int) get_option( self::LOCK, 0 );
		if ( $lock > time() - MINUTE_IN_SECONDS ) {
			return;
		}
		update_option( self::LOCK, time(), false );
		self::run();
		update_option( self::DONE, time(), true );
		delete_option( self::LOCK );
	}

	/** نصب قبلی «دروازه» روی این سایت داده‌ای باقی گذاشته؟ */
	public static function available(): bool {
		foreach ( self::SETTINGS as $name ) {
			if ( false !== get_option( 'darvazeh_' . $name, false ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * بازیابی دستی: تنظیمات قبلی روی تنظیمات فعلی نوشته می‌شود.
	 *
	 * @return string[] نام بخش‌های برگردانده‌شده
	 */
	public static function restore(): array {
		$done = [];
		foreach ( self::SETTINGS as $name ) {
			$old = get_option( 'darvazeh_' . $name, false );
			if ( is_array( $old ) ) {
				update_option( 'darban_' . $name, $old, false );
				$done[] = $name;
			}
		}
		return $done;
	}

	public static function run(): void {
		global $wpdb;

		foreach ( array_merge( self::SETTINGS, self::DATA ) as $name ) {
			$old = get_option( 'darvazeh_' . $name, false );
			if ( false !== $old && false === get_option( 'darban_' . $name, false ) ) {
				add_option( 'darban_' . $name, $old, '', false );
			}
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		foreach ( self::META as $key ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->usermeta} SET meta_key = %s WHERE meta_key = %s",
					'darban_' . $key,
					'darvazeh_' . $key
				)
			);
		}

		self::table( $wpdb->base_prefix . 'darvazeh_phones', Schema::phones(), 'user_id, phone, verified_at, source' );
		self::table(
			$wpdb->prefix . 'darvazeh_sms_log',
			Schema::log(),
			'created_at, event, gateway, is_backup, status, phone_masked, subject, remote_id, cost, latency_ms, error_code, error_text, raw'
		);
		if ( self::exists( $wpdb->prefix . 'darvazeh_tokens' ) ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}darvazeh_tokens" ); // phpcs:ignore WordPress.DB
		}

		// ویجت المنتور و بلوک ذخیره‌شده در محتوا
		$wpdb->query(
			"UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, '\"widgetType\":\"darvazeh-login\"', '\"widgetType\":\"darban-login\"')
			 WHERE meta_key = '_elementor_data' AND meta_value LIKE '%darvazeh-login%'"
		);
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('_elementor_css','_elementor_element_cache') AND post_id IN (SELECT post_id FROM (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value LIKE '%darban-login%') AS t)" );
		$wpdb->query(
			"UPDATE {$wpdb->posts} SET post_content = REPLACE(REPLACE(post_content, '<!-- wp:darvazeh/login', '<!-- wp:darban/login'), 'wp-block-darvazeh-login', 'wp-block-darban-login')
			 WHERE post_content LIKE '%wp:darvazeh/login%'"
		);
		// phpcs:enable

		wp_clear_scheduled_hook( 'darvazeh_weekly' );
		if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}

	/** جدول قدیمی → جدول تازه (اگر تازه هنوز نیست، ساخته می‌شود) و حذف قدیمی */
	private static function table( string $old, string $new, string $columns ): void {
		global $wpdb;
		if ( ! self::exists( $old ) ) {
			return;
		}
		if ( ! self::exists( $new ) ) {
			Schema::install();
		}
		if ( ! self::exists( $new ) ) {
			return; // اجازهٔ ساخت جدول نیست؛ دادهٔ قدیمی دست نمی‌خورد
		}
		// phpcs:disable WordPress.DB
		$copied = $wpdb->query( "INSERT IGNORE INTO {$new} ({$columns}) SELECT {$columns} FROM {$old}" );
		if ( false !== $copied ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$old}" );
		}
		// phpcs:enable
	}

	private static function exists( string $table ): bool {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
