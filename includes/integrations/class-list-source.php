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
			if ( 'tekto-loop-pagination' === ( $el['widgetType'] ?? '' ) && self::JET === ( $el['settings']['source'] ?? '' ) ) {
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
