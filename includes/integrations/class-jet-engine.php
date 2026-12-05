<?php
namespace Tekto_Core\Integrations;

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
	 * get_version() می‌دهد و نمی‌شود روی ثابت JET_ENGINE_VERSION حساب کرد؛
	 * بررسی قبلی همین ثابت را می‌خواست و روی سایت واقعی جت‌انجین را
	 * «نصب‌نشده» می‌دید.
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
	 * همان روشی که در الماسارا روی سایت واقعی کار کرده: شیء جاری جت‌انجین
	 * برای تگ‌ها و ویجت‌های پویای جت‌انجین (و ویجت‌های تکتو)، و $post سراسری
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

	/* ---------------- Query Builder ---------------- */

	/**
	 * کوئری‌های Query Builder جت‌انجین برای کنترل انتخاب: شناسه => «نام — نوع».
	 *
	 * اول از مدیر Query Builder (اگر این نسخه آن را دارد)، وگرنه از جدولی که
	 * جت‌انجین کوئری‌ها را در آن نگه می‌دارد ({prefix}jet_post_types با
	 * status = query). هر دو مسیر در برابر تغییر API ایمن‌اند.
	 *
	 * @return array<int,string>
	 */
	public static function query_options(): array {
		if ( ! self::is_active() ) {
			return [];
		}

		$out = [];
		try {
			$manager = self::query_manager();
			if ( $manager && method_exists( $manager, 'get_queries' ) ) {
				foreach ( (array) $manager->get_queries() as $id => $query ) {
					if ( is_object( $query ) ) {
						$qid  = (int) ( $query->id ?? $id );
						$name = (string) ( $query->name ?? '' );
						$type = (string) ( $query->query_type ?? '' );
						if ( $qid > 0 ) {
							$out[ $qid ] = ( '' !== $name ? $name : '#' . $qid ) . ( '' !== $type ? ' — ' . $type : '' );
						}
					}
				}
			}
		} catch ( \Throwable $e ) {
			$out = [];
		}

		if ( ! $out ) {
			$out = self::query_options_from_db();
		}

		return $out;
	}

	/** مسیر پشتیبان: خواندن مستقیم جدول کوئری‌های جت‌انجین */
	private static function query_options_from_db(): array {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) || ! method_exists( $wpdb, 'get_var' ) || ! method_exists( $wpdb, 'prepare' ) ) {
			return [];
		}

		$table = $wpdb->prefix . 'jet_post_types';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
			return [];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT id, labels, args FROM {$table} WHERE status = 'query' ORDER BY id ASC" );
		$out  = [];
		foreach ( (array) $rows as $row ) {
			$labels = maybe_unserialize( $row->labels );
			$args   = maybe_unserialize( $row->args );
			$name   = is_array( $labels ) ? (string) ( $labels['name'] ?? '' ) : '';
			$type   = is_array( $args ) ? (string) ( $args['query_type'] ?? '' ) : '';

			$out[ (int) $row->id ] = ( '' !== $name ? $name : '#' . (int) $row->id ) . ( '' !== $type ? ' — ' . $type : '' );
		}

		return $out;
	}

	/**
	 * آیتم‌های یک کوئری Query Builder (ترم، نوشته، محصول، کاربر یا ردیف
	 * سفارشی). خطای جت‌انجین = فهرست خالی، نه صفحهٔ شکسته.
	 *
	 * @return object[]
	 */
	public static function query_items( int $query_id ): array {
		if ( $query_id <= 0 || ! self::is_active() ) {
			return [];
		}

		try {
			$manager = self::query_manager();
			$query   = null;

			if ( $manager && method_exists( $manager, 'get_query_by_id' ) ) {
				$query = $manager->get_query_by_id( $query_id );
			} elseif ( class_exists( '\Jet_Engine\Query_Builder\Manager' ) && method_exists( '\Jet_Engine\Query_Builder\Manager', 'get_query_by_id' ) ) {
				$query = \Jet_Engine\Query_Builder\Manager::get_query_by_id( $query_id );
			}

			if ( ! is_object( $query ) || ! method_exists( $query, 'get_items' ) ) {
				return [];
			}

			if ( method_exists( $query, 'setup_query' ) ) {
				$query->setup_query();
			}

			$items = $query->get_items();
		} catch ( \Throwable $e ) {
			return [];
		}

		return array_values( array_filter( (array) $items, 'is_object' ) );
	}

	/** @return object|null */
	private static function query_manager() {
		if ( ! class_exists( '\Jet_Engine\Query_Builder\Manager' ) || ! method_exists( '\Jet_Engine\Query_Builder\Manager', 'instance' ) ) {
			return null;
		}

		$manager = \Jet_Engine\Query_Builder\Manager::instance();

		return is_object( $manager ) ? $manager : null;
	}
}
