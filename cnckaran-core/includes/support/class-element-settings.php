<?php
namespace Cnckaran_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات ذخیره‌شدهٔ یک ویجت روی سرور، برای مسیرهای ایجکس.
 *
 * اصل امنیتی همهٔ endpointهای سی‌ان‌سی کاران: مرورگر فقط می‌گوید «کدام ویجت در
 * کدام سند»؛ هر تنظیمی (قالب، تعداد، مرتب‌سازی…) از دادهٔ ذخیره‌شدهٔ
 * همان ویجت خوانده می‌شود، نه از درخواست.
 */
final class Element_Settings {

	/**
	 * @return array|null null یعنی سند عمومی نیست یا ویجتی با این شناسه و نوع در آن نیست
	 */
	public static function find( int $post_id, string $element_id, string $widget_type ): ?array {
		$found = self::find_any( $post_id, $element_id, [ $widget_type ] );

		return $found ? $found['settings'] : null;
	}

	/**
	 * مثل find، ولی ویجت می‌تواند یکی از چند نوع باشد.
	 *
	 * @param string[] $widget_types
	 * @return array{type:string,settings:array}|null
	 */
	public static function find_any( int $post_id, string $element_id, array $widget_types ): ?array {
		if ( $post_id <= 0 || '' === $element_id || ! class_exists( '\Elementor\Plugin' ) ) {
			return null;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post || '' !== $post->post_password ) {
			return null;
		}

		// فقط سندی که واقعاً برای عموم قابل مشاهده است (قالب‌های المنتور و
		// جت‌انجین «منتشرشده» حساب می‌شوند)
		if ( 'publish' !== $post->post_status ) {
			return null;
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			return null;
		}

		$data = null;
		foreach ( $widget_types as $type ) {
			$data = self::locate( (array) $document->get_elements_data(), $element_id, $type );
			if ( null !== $data ) {
				break;
			}
		}
		if ( null === $data ) {
			return null;
		}

		// create_element_instance پیش‌فرض کنترل‌ها و تگ‌های پویا را هم ادغام
		// می‌کند؛ با دادهٔ خام هر تنظیمی که کاربر دست نزده بود گم می‌شد
		$instance = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $data );

		return $instance ? [ 'type' => (string) $data['widgetType'], 'settings' => $instance->get_settings_for_display() ] : null;
	}

	/** جست‌وجوی بازگشتی درخت المان‌ها؛ نوع ویجت هم باید بخواند */
	public static function locate( array $elements, string $element_id, string $widget_type ): ?array {
		foreach ( $elements as $element ) {
			if ( ( $element['id'] ?? '' ) === $element_id ) {
				return $widget_type === ( $element['widgetType'] ?? '' ) ? $element : null;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$found = self::locate( $element['elements'], $element_id, $widget_type );
				if ( null !== $found ) {
					return $found;
				}
			}
		}

		return null;
	}

	/**
	 * محدودیت نرخ ساده بر پایهٔ IP؛ لایهٔ دوم، چون پارامترهای گران اصلاً
	 * از مرورگر پذیرفته نمی‌شوند. پشت CDN ممکن است همهٔ بازدیدکننده‌ها یک IP
	 * داشته باشند؛ سقف با فیلتر cnckaran_core/rate_limit عوض می‌شود (۰ = خاموش).
	 */
	public static function rate_limited( string $bucket, int $limit = 240, int $window = 60 ): bool {
		$limit = (int) apply_filters( 'cnckaran_core/rate_limit', $limit, $bucket );
		if ( $limit <= 0 ) {
			return false;
		}

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( '' === $ip ) {
			return false;
		}

		$key   = 'ck_rl_' . md5( $bucket . '|' . $ip );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return true;
		}

		set_transient( $key, $count + 1, $window );

		return false;
	}
}
