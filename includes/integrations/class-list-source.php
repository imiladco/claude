<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * «فهرست» یک صفحه، از هر سازنده‌ای — پایهٔ مشترک صفحه‌بندی و ویجت‌های بعدی
 * فروشگاه (تعداد کالا، مرتب‌سازی، فیلترها) تا همه به یک فهرست وصل شوند:
 *
 *  - loop:    Loop Grid المنتور با Query ID (Loop_Filter)
 *  - archive: کوئری اصلی صفحه — فروشگاه، دستهٔ محصول، آرشیو بلاگ، جست‌وجو؛
 *             یعنی Listing Grid جت‌انجین با «Use as Archive Template»، یا
 *             قالب آرشیو المنتور. صفحه‌بندی و فیلترهای ووکامرس (orderby،
 *             min_price…) را خودِ وردپرس اعمال می‌کند.
 *  - jet:     کوئری Query Builder جت‌انجین (شناسهٔ عددی کوئری)؛ شمارهٔ صفحه
 *             با هوک after-query-setup به همان کوئری داده می‌شود.
 *
 * key(): شناسهٔ همگام‌سازی در مرورگر (loop.js همهٔ ویجت‌های یک کلید را با
 * هم جایگزین می‌کند).
 */
final class List_Source {

	public const LOOP    = 'loop';
	public const ARCHIVE = 'archive';
	public const JET     = 'jet';

	/** @var array<int,bool> کوئری‌های جت‌انجینی که صفحه‌بندی تکتو دارند */
	private static $jet = [];

	public static function hook(): void {
		add_action( 'jet-engine/query-builder/query/after-query-setup', [ self::class, 'jet_page' ] );
		add_action( 'elementor/frontend/before_get_builder_content', [ self::class, 'scan_document' ] );
		add_action( 'elementor/post/render', [ self::class, 'scan' ] );
	}

	public static function source( $value ): string {
		return in_array( $value, [ self::LOOP, self::ARCHIVE, self::JET ], true ) ? $value : self::LOOP;
	}

	/** کلید همگام‌سازی: نام Query ID لوپ گرید، archive یا jet-{شناسه} */
	public static function key( string $source, string $query_id, int $jet_id ): string {
		if ( self::ARCHIVE === $source ) {
			return 'archive';
		}
		if ( self::JET === $source ) {
			return 'jet-' . $jet_id;
		}

		return sanitize_key( $query_id ) ?: 'tekto_blog';
	}

	/**
	 * صفحه‌ها و تعداد آیتم‌های فهرست؛ null = فهرست (هنوز) در دسترس نیست.
	 *
	 * @return array{total:int,current:int,items:int}|null
	 */
	public static function pages( string $source, string $query_id = '', int $jet_id = 0 ): ?array {
		if ( self::ARCHIVE === $source ) {
			global $wp_query;
			if ( ! is_object( $wp_query ) || ! isset( $wp_query->max_num_pages ) ) {
				return null;
			}

			return [
				'total'   => (int) $wp_query->max_num_pages,
				'current' => max( 1, (int) get_query_var( 'paged' ) ),
				'items'   => (int) ( $wp_query->found_posts ?? 0 ),
			];
		}

		if ( self::JET === $source ) {
			$query = self::jet_query( $jet_id );
			if ( ! $query || ! method_exists( $query, 'get_items_pages_count' ) ) {
				return null;
			}

			return [
				'total'   => (int) $query->get_items_pages_count(),
				'current' => Loop_Filter::current_page(),
				'items'   => method_exists( $query, 'get_items_total_count' ) ? (int) $query->get_items_total_count() : 0,
			];
		}

		$query = Loop_Filter::query( $query_id );
		if ( ! $query ) {
			return null;
		}

		return [
			'total'   => (int) ( $query->max_num_pages ?? 0 ),
			'current' => Loop_Filter::current_page(),
			'items'   => (int) ( $query->found_posts ?? 0 ),
		];
	}

	/**
	 * چرا فهرست صفحه‌بندی ندارد — برای راهنمای مدیر سایت (فقط مدیر می‌بیند).
	 * رشتهٔ خالی = دلیلی نیست (صفحه‌بندی نمایش داده می‌شود).
	 *
	 * @param array{total:int,current:int,items:int}|null $pages
	 */
	public static function why( string $source, ?array $pages, string $query_id = '', int $jet_id = 0 ): string {
		if ( self::ARCHIVE === $source ) {
			global $wp_query;
			if ( is_object( $wp_query ) && method_exists( $wp_query, 'is_singular' ) && $wp_query->is_singular() ) {
				return __( 'این صفحه «آرشیو» نیست (یک برگه/نوشتهٔ معمولی است)، پس کوئری اصلی آن محصولات نیست. Listing Grid را در قالب آرشیو محصولات بگذارید (Theme Builder › Product Archive با شرط فروشگاه و دسته‌ها)، یا در Listing Grid از Query Builder استفاده کنید و «فهرست با» را «کوئری Query Builder» بگذارید.', 'tekto-core' );
			}
			if ( null === $pages ) {
				return __( 'کوئری اصلی صفحه پیدا نشد.', 'tekto-core' );
			}
			if ( $pages['total'] < 2 ) {
				$per = is_object( $wp_query ) && method_exists( $wp_query, 'get' ) ? (int) $wp_query->get( 'posts_per_page' ) : 0;
				if ( List_Search::listing_per_page() > 0 ) {
					/* translators: 1: items, 2: per page */
					return sprintf( __( 'فقط یک صفحه: این صفحه %1$d مورد دارد و هر صفحه %2$d مورد (همان Posts number در Listing Grid). برای دیدن صفحه‌بندی حتی با یک صفحه، «پنهان وقتی یک صفحه است» را خاموش کنید.', 'tekto-core' ), $pages['items'], $per );
				}
				/* translators: 1: items, 2: per page */
				return sprintf( __( 'فقط یک صفحه: %1$d مورد در این صفحه، %2$d مورد در هر صفحه. تعداد در هر صفحه را ووکامرس تعیین می‌کند (نمایش › سفارشی‌سازی › ووکامرس › کاتالوگ محصول: ستون × ردیف)، نه «Posts number» در Listing Grid. برای دیدن صفحه‌بندی حتی با یک صفحه، «پنهان وقتی یک صفحه است» را خاموش کنید.', 'tekto-core' ), $pages['items'], $per );
			}
			return '';
		}

		if ( self::JET === $source ) {
			if ( $jet_id <= 0 ) {
				return __( 'شناسهٔ کوئری Query Builder وارد نشده.', 'tekto-core' );
			}
			if ( null === $pages ) {
				/* translators: %d query id */
				return sprintf( __( 'کوئری شمارهٔ %d در Query Builder جت‌انجین پیدا نشد (شناسه را از نشانی صفحهٔ ویرایش کوئری بردارید).', 'tekto-core' ), $jet_id );
			}
			if ( $pages['total'] < 2 ) {
				/* translators: %d items */
				return sprintf( __( 'کوئری فقط یک صفحه دارد (%d مورد). «تعداد در هر صفحه» را در بخش Pagination خود کوئری بدهید.', 'tekto-core' ), $pages['items'] );
			}
			return '';
		}

		if ( null === $pages ) {
			/* translators: %s query id */
			return sprintf( __( 'Loop Grid با Query ID «%s» در این صفحه پیدا نشد.', 'tekto-core' ), $query_id );
		}

		return $pages['total'] < 2 ? __( 'Loop Grid فقط یک صفحه دارد.', 'tekto-core' ) : '';
	}

	/* ---------------- جت‌انجین Query Builder ---------------- */

	/** کوئری ثبت‌شدهٔ Query Builder (از init با اولویت ۱۲ به بعد) */
	public static function jet_query( int $id ) {
		if ( $id <= 0 || ! class_exists( '\Jet_Engine\Query_Builder\Manager' ) ) {
			return null;
		}
		$manager = \Jet_Engine\Query_Builder\Manager::instance();

		return method_exists( $manager, 'get_query_by_id' ) ? $manager->get_query_by_id( $id ) : null;
	}

	/** شمارهٔ صفحهٔ نشانی → کوئری جت‌انجینی که صفحه‌بندی تکتو دارد */
	public static function jet_page( $query ): void {
		$id = is_object( $query ) && isset( $query->id ) ? (int) $query->id : 0;
		if ( ! $id || empty( self::$jet[ $id ] ) ) {
			return;
		}
		if ( isset( $query->final_query ) && is_array( $query->final_query ) ) {
			// قالب مشترک فروشگاه و دسته‌ها: کوئری فقط محصولات دستهٔ همین صفحه
			$wc = false !== strpos( (string) ( $query->query_type ?? '' ), 'wc' );
			$query->final_query = List_Search::scope_args( $query->final_query, $wc );
		}
		if ( List_Search::has_conditions() && isset( $query->final_query ) && is_array( $query->final_query ) ) {
			$query->final_query = List_Search::apply_args( $query->final_query ); // به WP_Query همان کوئری می‌رسد
		}
		$page = Loop_Filter::current_page();
		if ( $page < 2 ) {
			return;
		}
		if ( method_exists( $query, 'set_filtered_prop' ) ) {
			$query->set_filtered_prop( '_page', $page );
		} elseif ( isset( $query->final_query ) && is_array( $query->final_query ) ) {
			$query->final_query['paged'] = $page;
		}
	}

	public static function watch_jet( int $id ): void {
		if ( $id > 0 ) {
			self::$jet[ $id ] = true;
		}
	}

	public static function scan( $post_id ): void {
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->documents ) ) {
			return;
		}
		$document = \Elementor\Plugin::$instance->documents->get( (int) $post_id );
		if ( $document ) {
			self::scan_document( $document );
		}
	}

	/** @param object $document */
	public static function scan_document( $document ): void {
		if ( is_object( $document ) && method_exists( $document, 'get_elements_data' ) ) {
			foreach ( self::jet_ids( (array) $document->get_elements_data() ) as $id ) {
				self::watch_jet( $id );
			}
		}
	}

	/** @return int[] شناسهٔ کوئری‌های جت‌انجینِ ویجت‌های صفحه‌بندی */
	public static function jet_ids( array $elements ): array {
		$out = [];
		foreach ( $elements as $el ) {
			if ( in_array( $el['widgetType'] ?? '', [ 'tekto-loop-pagination', 'tekto-product-search', 'tekto-product-filter', 'tekto-price-filter', 'tekto-list-toggles', 'tekto-list-sort', 'tekto-list-mobile-bar' ], true ) && self::JET === ( $el['settings']['source'] ?? '' ) ) {
				$id = absint( $el['settings']['jet_query'] ?? 0 );
				if ( $id ) {
					$out[ $id ] = $id;
				}
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				foreach ( self::jet_ids( $el['elements'] ) as $id ) {
					$out[ $id ] = $id;
				}
			}
		}

		return array_values( $out );
	}

	/** برای تست */
	public static function reset(): void {
		self::$jet = [];
	}
}
