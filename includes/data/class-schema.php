<?php
namespace Darvazeh\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سه جدول کوچک، نسخه‌دار و قابل ارتقا.
 *
 *   {base_prefix}darvazeh_phones   شمارهٔ تأییدشده ↔ کاربر؛ یکتا در کل شبکه
 *   {prefix}darvazeh_tokens        کد، بلیت و شمارنده‌ها؛ هر نوشتن یک دستور اتمی
 *   {prefix}darvazeh_sms_log       هر تلاش ارسال یک ردیف؛ پاک‌سازی بعد از ۳۰ روز
 *
 * register_activation_hook هنگام به‌روزرسانی افزونه اجرا نمی‌شود؛ پس نسخه در
 * درخواست‌های پیشخوان، WP-CLI و کرون بررسی و ارتقا زیر قفل کوتاه اجرا می‌شود.
 * درخواست‌های سمت سایت هرگز dbDelta اجرا نمی‌کنند.
 */
final class Schema {

	public const VERSION = 1;
	public const OPTION  = 'darvazeh_db_version';
	private const LOCK   = 'darvazeh_db_upgrading';

	public static function phones(): string {
		global $wpdb;
		return $wpdb->base_prefix . 'darvazeh_phones';
	}

	public static function tokens(): string {
		global $wpdb;
		return $wpdb->prefix . 'darvazeh_tokens';
	}

	public static function log(): string {
		global $wpdb;
		return $wpdb->prefix . 'darvazeh_sms_log';
	}

	public static function hook(): void {
		add_action( 'admin_init', [ self::class, 'maybe_upgrade' ] );
		if ( defined( 'WP_CLI' ) || wp_doing_cron() ) {
			self::maybe_upgrade();
		}
		add_action( 'wp_initialize_site', [ self::class, 'on_new_site' ], 20 );
		add_filter( 'wpmu_drop_tables', [ self::class, 'site_tables' ] );
	}

	public static function installed(): bool {
		return (int) get_site_option( self::OPTION, 0 ) >= self::VERSION && (int) get_option( self::OPTION, 0 ) >= self::VERSION;
	}

	public static function maybe_upgrade(): void {
		if ( self::installed() ) {
			return;
		}
		// فقط یک اجرا هم‌زمان؛ اجرای نیمه‌کاره بعد از یک دقیقه قفل را آزاد می‌کند
		$lock = (int) get_site_option( self::LOCK, 0 );
		if ( $lock > time() - MINUTE_IN_SECONDS ) {
			return;
		}
		update_site_option( self::LOCK, time() );
		self::install();
		delete_site_option( self::LOCK );
	}

	public static function install(): bool {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$phones  = self::phones();
		$tokens  = self::tokens();
		$log     = self::log();

		// قالب dbDelta: دو فاصله بعد از PRIMARY KEY و هر ستون در یک خط
		dbDelta(
			"CREATE TABLE {$phones} (
  user_id bigint(20) unsigned NOT NULL,
  phone varchar(16) NOT NULL,
  verified_at int(10) unsigned NOT NULL DEFAULT 0,
  source varchar(20) NOT NULL DEFAULT 'otp',
  PRIMARY KEY  (user_id),
  UNIQUE KEY phone (phone)
) {$charset};
CREATE TABLE {$tokens} (
  kind tinyint(3) unsigned NOT NULL,
  subject binary(16) NOT NULL,
  hits int(10) unsigned NOT NULL DEFAULT 0,
  sends tinyint(3) unsigned NOT NULL DEFAULT 0,
  code1 binary(32) DEFAULT NULL,
  code2 binary(32) DEFAULT NULL,
  data varchar(32) NOT NULL DEFAULT '',
  sent_at int(10) unsigned NOT NULL DEFAULT 0,
  expires_at int(10) unsigned NOT NULL,
  PRIMARY KEY  (kind,subject),
  KEY expires_at (expires_at)
) {$charset};
CREATE TABLE {$log} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at int(10) unsigned NOT NULL,
  event varchar(32) NOT NULL,
  gateway varchar(32) NOT NULL DEFAULT '',
  is_backup tinyint(1) NOT NULL DEFAULT 0,
  status varchar(12) NOT NULL,
  phone_masked varchar(16) NOT NULL DEFAULT '',
  subject binary(16) NOT NULL,
  remote_id varchar(64) NOT NULL DEFAULT '',
  cost int(10) unsigned NOT NULL DEFAULT 0,
  latency_ms mediumint(8) unsigned NOT NULL DEFAULT 0,
  error_code varchar(32) NOT NULL DEFAULT '',
  error_text varchar(255) NOT NULL DEFAULT '',
  raw varchar(1000) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY subject (subject)
) {$charset};"
		);

		$ok = self::exists( $phones ) && self::exists( $tokens ) && self::exists( $log );
		if ( $ok ) {
			update_site_option( self::OPTION, self::VERSION );
			update_option( self::OPTION, self::VERSION, false );
			self::cleanup_legacy();
			\Darvazeh\Sms\Settings::migrate();
		}
		return $ok;
	}

	private static function exists( string $table ): bool {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/** نسخه‌های ۰٫۱ و ۰٫۲ کد را در transient و گزارش را در option نگه می‌داشتند */
	private static function cleanup_legacy(): void {
		global $wpdb;
		delete_option( 'darvazeh_sms_log' );
		delete_option( 'darvazeh_sms_stats' );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_dvz\\_%' OR option_name LIKE '\\_transient\\_timeout\\_dvz\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** سایت تازه در شبکه: جدول‌های مخصوص همان سایت */
	public static function on_new_site( $site ): void {
		if ( ! is_plugin_active_for_network( plugin_basename( DARVAZEH_FILE ) ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		self::install();
		restore_current_blog();
	}

	/** @param string[] $tables */
	public static function site_tables( array $tables ): array {
		$tables[] = self::tokens();
		$tables[] = self::log();
		return $tables;
	}

	/** حذف افزونه: جدول‌های هر سایت و یک‌بار جدول مشترک شماره‌ها */
	public static function drop_all(): void {
		global $wpdb;
		$sites = is_multisite() ? get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) : [ 0 ];
		foreach ( $sites as $id ) {
			if ( $id ) {
				switch_to_blog( (int) $id );
			}
			$wpdb->query( 'DROP TABLE IF EXISTS ' . self::tokens() . ', ' . self::log() ); // phpcs:ignore WordPress.DB
			delete_option( self::OPTION );
			if ( $id ) {
				restore_current_blog();
			}
		}
		$wpdb->query( 'DROP TABLE IF EXISTS ' . self::phones() ); // phpcs:ignore WordPress.DB
		delete_site_option( self::OPTION );
	}
}
