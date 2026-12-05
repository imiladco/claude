<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * اتصال ویجت‌های تکتو به Loop Grid المنتور (و Posts / Archive Posts پرو).
 *
 * از هوک مستند المنتور پرو استفاده می‌کند: هر ویجتی که در Query آن «Query ID»
 * نوشته شده، پیش از اجرای کوئری `elementor/query/{id}` را صدا می‌زند.
 *
 *  - فیلتر دسته («سربرگ فیلتر بلاگ»): پارامتر tkf_{id}=شناسهٔ دسته → دسته به
 *    کوئری همان ویجت اضافه می‌شود. بدون جاوااسکریپت هم کار می‌کند.
 *  - صفحه‌بندی («صفحه‌بندی بلاگ»): شمارهٔ صفحهٔ درخواست به کوئری داده و خودِ
 *    کوئری نگه داشته می‌شود تا تعداد صفحه‌ها از همان خوانده شود. اگر
 *    صفحه‌بندی پیش از لوپ گرید رندر شود، جایش علامت می‌گذارد و پس از رندر
 *    کل صفحه پر می‌شود.
 *
 * شناسه‌های لازم پیش از رندر ویجت‌ها از سند المنتور خوانده می‌شوند
 * (before_get_builder_content و post/render)، پس هوک همیشه به‌موقع ثبت می‌شود.
 */
final class Loop_Filter {

	public const PREFIX = 'tkf_';

	private const WIDGETS = [ 'tekto-blog-header', 'tekto-loop-pagination', 'tekto-product-search', 'tekto-product-filter', 'tekto-price-filter', 'tekto-list-toggles', 'tekto-list-sort', 'tekto-list-mobile-bar' ];

	/** @var array<string,bool> شناسه‌هایی که هوکشان ثبت شده */
	private static $watched = [];

	/** @var array<string,bool> شناسه‌هایی که صفحه‌بندی تکتو دارند */
	private static $paginated = [];

	/** @var array<string,object> شناسه => WP_Query لوپ گرید */
	private static $queries = [];

	/** @var array<string,callable> علامت => سازندهٔ HTML (صفحه‌بندیِ پیش از لوپ گرید) */
	private static $pending = [];

	public static function hook(): void {
		add_action( 'init', [ self::class, 'listen' ] );
		add_action( 'elementor/post/render', [ self::class, 'scan' ] );
		// قالب‌های بلوکی محتوا را پیش از <head> رندر می‌کنند؛ این هوک درست پیش از رندر هر سند است
		add_action( 'elementor/frontend/before_get_builder_content', [ self::class, 'scan_document' ] );
		add_filter( 'elementor/frontend/the_content', [ self::class, 'fill' ] );
	}

	public static function param( string $query_id ): string {
		return self::PREFIX . sanitize_key( $query_id );
	}

	/** پارامترهای tkf_* درخواست → هوک کوئری همان شناسه */
	public static function listen(): void {
		foreach ( array_keys( self::requested( $_GET ) ) as $query_id ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
			self::watch( $query_id );
		}
	}

	/** ویجت‌های تکتوی متصل به لوپ گرید در یک سند → ثبت هوک شناسه‌هایشان */
	public static function scan( $post_id ): void {
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->documents ) ) {
			return;
		}
		$document = \Elementor\Plugin::$instance->documents->get( (int) $post_id );
		if ( ! $document ) {
			return;
		}
		foreach ( self::ids( (array) $document->get_elements_data() ) as $query_id => $pagination ) {
			self::watch( $query_id, $pagination );
		}
	}

	/** @param object $document سند المنتور */
	public static function scan_document( $document ): void {
		if ( is_object( $document ) && method_exists( $document, 'get_elements_data' ) ) {
			foreach ( self::ids( (array) $document->get_elements_data() ) as $query_id => $pagination ) {
				self::watch( $query_id, $pagination );
			}
		}
	}

	/**
	 * @return array<string,bool> شناسه => صفحه‌بندی دارد
	 */
	public static function ids( array $elements ): array {
		$out = [];
		foreach ( $elements as $el ) {
			$type = $el['widgetType'] ?? '';
			$source = (string) ( $el['settings']['source'] ?? '' );
			if ( in_array( $type, self::WIDGETS, true ) && ( 'tekto-blog-header' === $type || in_array( $source, [ '', 'loop' ], true ) ) ) {
				$id         = sanitize_key( (string) ( $el['settings']['query_id'] ?? '' ) ) ?: 'tekto_blog';
				$out[ $id ] = ! empty( $out[ $id ] ) || 'tekto-loop-pagination' === $type;
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				foreach ( self::ids( $el['elements'] ) as $id => $pagination ) {
					$out[ $id ] = ! empty( $out[ $id ] ) || $pagination;
				}
			}
		}

		return $out;
	}

	public static function watch( string $query_id, bool $pagination = false ): void {
		$query_id = sanitize_key( $query_id );
		if ( '' === $query_id ) {
			return;
		}
		if ( $pagination ) {
			self::$paginated[ $query_id ] = true;
		}
		if ( isset( self::$watched[ $query_id ] ) ) {
			return;
		}
		self::$watched[ $query_id ] = true;

		add_action( 'elementor/query/' . $query_id, static function ( $query ) use ( $query_id ) {
			self::prepare( $query, $query_id );
		} );
	}

	/** @param \WP_Query $query */
	public static function prepare( $query, string $query_id ): void {
		if ( ! is_object( $query ) || ! method_exists( $query, 'set' ) ) {
			return;
		}

		$requested = self::requested( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		if ( isset( $requested[ $query_id ] ) ) {
			self::apply( $query, $requested[ $query_id ] );
		} else {
			self::scope_archive( $query );
		}
		List_Search::scope_query( $query ); // لوپ گرید با کوئری سفارشی در قالب آرشیو دسته‌ها
		List_Search::apply_all( $query );

		if ( ! empty( self::$paginated[ $query_id ] ) ) {
			// تعداد صفحه‌ها لازم است؛ و لوپ گریدی که صفحه‌بندی خودش خاموش است هم صفحه را بگیرد
			$query->set( 'no_found_rows', false );
			$page = self::current_page();
			if ( $page > 1 && (int) $query->get( 'paged' ) < 2 ) {
				$query->set( 'paged', $page );
			}
		}

		self::$queries[ $query_id ] = $query;
	}

	public static function current_page(): int {
		return max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	}

	/** کوئری اجراشدهٔ لوپ گرید این شناسه (یا null) */
	public static function query( string $query_id ) {
		return self::$queries[ sanitize_key( $query_id ) ] ?? null;
	}

	/** صفحه‌بندیِ پیش از لوپ گرید: علامت حالا، HTML بعد از رندر کل صفحه */
	public static function defer( callable $build ): string {
		$token                   = '<!--tekto-loop-' . count( self::$pending ) . '-' . wp_rand() . '-->';
		self::$pending[ $token ] = $build;

		return $token;
	}

	public static function fill( $content ) {
		if ( ! self::$pending || ! is_string( $content ) ) {
			return $content;
		}
		foreach ( self::$pending as $token => $build ) {
			if ( false !== strpos( $content, $token ) ) {
				$content = str_replace( $token, (string) $build(), $content );
				unset( self::$pending[ $token ] );
			}
		}

		return $content;
	}

	/** برای تست */
	public static function reset(): void {
		self::$watched   = [];
		self::$paginated = [];
		self::$queries   = [];
		self::$pending   = [];
	}

	/**
	 * @param array $get
	 * @return array<string,\WP_Term|object> شناسهٔ کوئری => دستهٔ معتبر
	 */
	public static function requested( array $get ): array {
		$out = [];
		foreach ( $get as $key => $value ) {
			if ( ! is_string( $key ) || 0 !== strpos( $key, self::PREFIX ) || ! is_scalar( $value ) ) {
				continue;
			}
			$query_id = sanitize_key( substr( $key, strlen( self::PREFIX ) ) );
			$term     = self::term( (int) $value );
			if ( '' !== $query_id && $term ) {
				$out[ $query_id ] = $term;
			}
			if ( count( $out ) >= 5 ) {
				break;
			}
		}

		return $out;
	}

	/** فقط دستهٔ موجود از یک طبقه‌بندی عمومی */
	public static function term( int $id ) {
		if ( $id <= 0 ) {
			return null;
		}
		$term = get_term( $id );
		if ( ! $term || is_wp_error( $term ) || empty( $term->taxonomy ) ) {
			return null;
		}

		return function_exists( 'is_taxonomy_viewable' ) && ! is_taxonomy_viewable( $term->taxonomy ) ? null : $term;
	}

	/**
	 * دستهٔ صفحهٔ آرشیو (دسته/برچسب/طبقه‌بندی نوشته) برای لوپ گریدی که کوئری
	 * سفارشی دارد؛ همان کاری که برای دسته‌های محصول می‌شود. اگر کوئری خودش
	 * شرطی روی همان طبقه‌بندی دارد، فهرست ثابت post__in است یا نوع نوشته‌اش
	 * به آن طبقه‌بندی نمی‌خورد، دست نمی‌خورد. طبقه‌بندی‌های محصول با List_Search.
	 *
	 * @return \WP_Term|object|null دستهٔ اعمال‌شده
	 */
	public static function scope_archive( $query ) {
		$term = self::archive_term();
		if ( ! $term || ! is_object( $query ) || ! method_exists( $query, 'get' ) || ! method_exists( $query, 'set' ) ) {
			return null;
		}
		if ( in_array( $term->taxonomy, List_Terms::taxonomies(), true ) || ! apply_filters( 'tekto_core/loop/archive_scope', true, $term, $query ) ) {
			return null;
		}
		if ( $query->get( 'post__in' ) ) {
			return null;
		}

		$types = $query->get( 'post_type' );
		$types = '' === $types || null === $types || [] === $types ? [ 'post' ] : (array) $types;
		$tax   = get_taxonomy( $term->taxonomy );
		if ( ! $tax || ( ! in_array( 'any', $types, true ) && ! array_intersect( $types, (array) $tax->object_type ) ) ) {
			return null;
		}

		$vars = [ 'category' === $term->taxonomy ? 'cat' : '', 'category' === $term->taxonomy ? 'category_name' : '', 'post_tag' === $term->taxonomy ? 'tag' : '', 'post_tag' === $term->taxonomy ? 'tag_id' : '', is_string( $tax->query_var ) ? $tax->query_var : '' ];
		foreach ( array_filter( $vars ) as $var ) {
			if ( $query->get( $var ) ) {
				return null;
			}
		}
		$existing = $query->get( 'tax_query' );
		if ( is_array( $existing ) && self::has_taxonomy( $existing, $term->taxonomy ) ) {
			return null;
		}

		self::apply( $query, $term );

		return $term;
	}

	/** دستهٔ صفحهٔ آرشیو فعلی (هر طبقه‌بندی عمومی) یا null */
	public static function archive_term() {
		$o = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( ! is_object( $o ) || ! isset( $o->term_id, $o->taxonomy ) ) {
			return null;
		}

		return self::term( (int) $o->term_id );
	}

	private static function has_taxonomy( array $tax_query, string $tax ): bool {
		foreach ( $tax_query as $key => $clause ) {
			if ( 'relation' === $key || ! is_array( $clause ) ) {
				continue;
			}
			if ( ( $clause['taxonomy'] ?? '' ) === $tax || ( ! isset( $clause['taxonomy'] ) && self::has_taxonomy( $clause, $tax ) ) ) {
				return true;
			}
		}

		return false;
	}

	/** @param \WP_Query $query */
	public static function apply( $query, $term ): void {
		if ( ! is_object( $query ) || ! method_exists( $query, 'set' ) ) {
			return;
		}

		$tax   = $query->get( 'tax_query' );
		$tax   = is_array( $tax ) ? $tax : [];
		$tax[] = [ 'taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => [ (int) $term->term_id ], 'include_children' => true ];
		if ( count( array_filter( array_keys( $tax ), 'is_int' ) ) > 1 && empty( $tax['relation'] ) ) {
			$tax['relation'] = 'AND';
		}

		$query->set( 'tax_query', $tax );
	}
}
