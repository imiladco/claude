<?php
namespace Cnckaran_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنها نقطهٔ تماس افزونه با جت‌انجین.
 *
 * هر ویجتی که باید داخل Listing Item جت‌انجین کار کند، شیء جاری را از
 * اینجا می‌گیرد، نه مستقیم از API جت‌انجین. اگر جت‌انجین در نسخه‌ای
 * API را عوض کند، فقط همین فایل تغییر می‌کند.
 */
final class Jet_Engine {

	/**
	 * فقط تابع jet_engine() ملاک است. جت‌انجین نسخه‌اش را با متد
	 * get_version() می‌دهد و نمی‌شود روی ثابت JET_ENGINE_VERSION حساب کرد.
	 */
	public static function is_active(): bool {
		return function_exists( 'jet_engine' );
	}

	/** نسخهٔ جت‌انجین؛ رشتهٔ خالی یعنی معلوم نیست */
	public static function version(): string {
		if ( defined( 'JET_ENGINE_VERSION' ) ) {
			return (string) JET_ENGINE_VERSION;
		}

		if ( self::is_active() ) {
			try {
				$engine = jet_engine();
				if ( is_object( $engine ) && method_exists( $engine, 'get_version' ) ) {
					return (string) $engine->get_version();
				}
			} catch ( \Throwable $e ) {
				return '';
			}
		}

		return '';
	}

	/**
	 * شیء جاری لیستینگ: در Listing Grid همان آیتمی است که در حال رندر
	 * است؛ بیرون از لیستینگ، جت‌انجین شیء صفحهٔ جاری را برمی‌گرداند.
	 *
	 * بسته به نوع کوئری (Posts، WC Product Query، Custom Query و…) می‌تواند
	 * WP_Post، WC_Product یا شیء دیگری باشد؛ تفسیرش با صدازننده است.
	 *
	 * @return object|null
	 */
	public static function current_object() {
		if ( ! self::is_active() ) {
			return null;
		}

		// خطای جت‌انجین (مثلاً تغییر API در نسخهٔ تازه) نباید ویجت را بشکند؛
		// در بدترین حالت منبع «خودکار» به محصول صفحه برمی‌گردد
		try {
			$engine = jet_engine();

			if ( ! is_object( $engine ) || empty( $engine->listings ) || empty( $engine->listings->data ) ) {
				return null;
			}

			$data = $engine->listings->data;

			if ( ! method_exists( $data, 'get_current_object' ) ) {
				return null;
			}

			$object = $data->get_current_object();
		} catch ( \Throwable $e ) {
			return null;
		}

		return is_object( $object ) ? $object : null;
	}

	/* ---------------- قالب‌های Listing ---------------- */

	public const LISTING_POST_TYPE = 'jet-engine';

	/**
	 * قالب‌های Listing منتشرشده برای کنترل انتخاب (SELECT2 جست‌وجوپذیر).
	 * قالب‌هایی که منبعشان محصول است اول می‌آیند و برچسب منبع می‌گیرند.
	 *
	 * @return array<int,string>
	 */
	public static function listing_options( string $prefer = 'product' ): array {
		if ( ! post_type_exists( self::LISTING_POST_TYPE ) ) {
			return [];
		}

		$posts = get_posts( [
			'post_type'      => self::LISTING_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		] );

		$products = [];
		$others   = [];
		foreach ( $posts as $post ) {
			$type  = self::listing_post_type( $post->ID );
			$label = ( '' !== $post->post_title ? $post->post_title : '#' . $post->ID ) . ( '' !== $type ? ' — ' . $type : '' );

			if ( $prefer === $type ) {
				$products[ $post->ID ] = $label;
			} else {
				$others[ $post->ID ] = $label;
			}
		}

		return $products + $others;
	}

	/** نوع پستِ منبع یک قالب Listing (اگر از نوع پست باشد) */
	public static function listing_post_type( int $listing_id ): string {
		$data = get_post_meta( $listing_id, '_listing_data', true );

		if ( is_array( $data ) && ! empty( $data['post_type'] ) ) {
			return (string) $data['post_type'];
		}

		$settings = get_post_meta( $listing_id, '_elementor_page_settings', true );

		return is_array( $settings ) && ! empty( $settings['listing_post_type'] ) ? (string) $settings['listing_post_type'] : '';
	}

	/**
	 * آیا این شناسه یک قالب Listing منتشرشده و بدون رمز است؟
	 *
	 * حیاتی از نظر امنیتی: شناسه می‌تواند از مسیر ایجکس بیاید و مستقیم به
	 * رندر محتوا داده می‌شود؛ بدون این بررسی محتوای هر نوشتهٔ خصوصی یا
	 * پیش‌نویس قابل خواندن می‌شد.
	 */
	public static function is_listing( int $listing_id ): bool {
		if ( $listing_id <= 0 ) {
			return false;
		}

		$post = get_post( $listing_id );

		return $post instanceof \WP_Post
			&& self::LISTING_POST_TYPE === $post->post_type
			&& 'publish' === $post->post_status
			&& '' === $post->post_password;
	}

	/**
	 * رندر قالب Listing برای یک شیء (محصول، نوشته، ترم یا ردیف کوئری).
	 *
	 * @param object $object
	 *
	 * شیء جاری جت‌انجین
	 * برای تگ‌ها و ویجت‌های پویای جت‌انجین (و ویجت‌های سی‌ان‌سی کاران)، و $post سراسری
	 * برای تگ‌های پویای خودِ المنتور. هر دو بعد از رندر برمی‌گردند، حتی اگر
	 * رندر خطا بدهد.
	 */
	public static function render_listing( int $listing_id, $object ): string {
		if ( ! is_object( $object ) || ! self::is_listing( $listing_id ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}

		global $post;
		$original = $post;
		$data     = self::is_active() && isset( jet_engine()->listings->data ) ? jet_engine()->listings->data : null;

		// ترم، کاربر یا ردیف کوئری سفارشی فقط شیء جاری جت‌انجین می‌شود؛
		// $post صفحه دست نمی‌خورد
		if ( $object instanceof \WP_Post ) {
			$post = $object; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $post );
		}

		if ( $data && method_exists( $data, 'set_current_object' ) ) {
			$data->set_current_object( $object );
		}

		try {
			$content = (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $listing_id );
		} finally {
			if ( $data && method_exists( $data, 'reset_current_object' ) ) {
				$data->reset_current_object();
			}

			$post = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			if ( $post instanceof \WP_Post ) {
				setup_postdata( $post );
			} else {
				wp_reset_postdata();
			}
		}

		if ( '' === trim( $content ) ) {
			// قالبی که با المنتور ساخته نشده (مثلاً ویرایشگر بلوک جت‌انجین)
			$content = (string) apply_filters( 'the_content', get_post_field( 'post_content', $listing_id ) );
		}

		return $content;
	}
}
