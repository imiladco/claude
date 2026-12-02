<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * گزینه‌ها و شمارش «فیلتر محصولات».
 *
 * گزینه‌ها:
 *  - cat:    دسته‌های اصلی (بی‌والد)
 *  - sub:    فرزندانِ دستهٔ صفحه؛ در فروشگاه فرزندانِ دسته‌های اصلیِ انتخاب‌شده
 *            (یا همهٔ دسته‌های سطح دوم)
 *  - branch: فرزندانِ زیر دسته‌های انتخاب‌شده (یا همهٔ زیر دسته‌های بالا)
 *  - {tax}:  همهٔ ترم‌های آن طبقه‌بندی (برند، برچسب، ویژگی)
 *
 * شمارش «با فیلترهای فعال»: محصولاتی که با همهٔ شرط‌های دیگر (دستهٔ صفحه،
 * جستجو، گروه‌های دیگر) جورند، جز شرطِ خودِ همین گروه — یعنی عدد کنار هر
 * گزینه همان تعداد نتیجه بعد از انتخابش است (برای «یکی از»). دسته با
 * زیرشاخه‌هایش شمرده می‌شود. نتیجه کش می‌شود تا تغییر محصولات.
 */
final class Term_Facets {

	private const VERSION = 'tk_pf_cache_ver';
	private const MAX_IDS = 5000;

	public static function hook(): void {
		foreach ( [ 'save_post_product', 'deleted_post', 'woocommerce_product_set_stock_status', 'woocommerce_product_set_visibility', 'edited_term', 'created_term', 'delete_term', 'set_object_terms' ] as $hook ) {
			add_action( $hook, [ self::class, 'flush' ] );
		}
	}

	public static function flush(): void {
		update_option( self::VERSION, (string) microtime( true ), false );
	}

	/**
	 * ترم‌های یک گروه.
	 *
	 * @param array $g type, taxonomy, orderby (menu|name|count), exclude int[], hide_empty
	 * @return \WP_Term[]
	 */
	public static function terms( array $g ): array {
		$type    = $g['type'];
		$tax     = 'tax' === $type ? (string) $g['taxonomy'] : 'product_cat';
		$exclude = $g['exclude'] ?? [];
		if ( 'product_cat' === $tax && (int) get_option( 'default_product_cat' ) > 0 ) {
			$exclude[] = (int) get_option( 'default_product_cat' ); // «Uncategorized» ووکامرس
		}
		$args    = [ 'taxonomy' => $tax, 'hide_empty' => $g['hide_empty'] ?? true, 'exclude' => $exclude, 'number' => 500 ];
		$args    = self::order( $args, (string) ( $g['orderby'] ?? 'menu' ), $tax );
		$filters = List_Terms::requested();
		$context = List_Terms::context_term();

		if ( 'cat' === $type ) {
			return self::get( $args + [ 'parent' => 0 ] );
		}
		if ( 'tax' === $type ) {
			return self::get( $args );
		}

		// sub: والدها = دستهٔ صفحه، وگرنه دسته‌های اصلیِ انتخاب‌شده، وگرنه همهٔ دسته‌های اصلی
		$parents = $context ? [ $context ] : ( $filters['cat']['ids'] ?? wp_list_pluck( self::get( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'fields' => 'all' ] ), 'term_id' ) );
		$subs    = self::children( $parents, $args );
		if ( 'sub' === $type ) {
			return $subs;
		}

		// branch: والدها = زیر دسته‌های انتخاب‌شده، وگرنه همهٔ زیر دسته‌های بالا
		$parents = $filters['sub']['ids'] ?? wp_list_pluck( $subs, 'term_id' );

		return self::children( $parents, $args );
	}

	private static function children( array $parents, array $args ): array {
		$out = [];
		foreach ( array_slice( array_map( 'intval', $parents ), 0, 50 ) as $parent ) {
			foreach ( self::get( $args + [ 'parent' => $parent ] ) as $t ) {
				$out[ $t->term_id ] = $t;
			}
		}

		return array_values( $out );
	}

	private static function get( array $args ): array {
		$menu = ! empty( $args['tk_menu'] );
		unset( $args['tk_menu'] );
		$terms = get_terms( $args );
		$terms = is_array( $terms ) ? array_values( array_filter( $terms, static function ( $t ) {
			return is_object( $t ) && isset( $t->term_id );
		} ) ) : [];

		if ( $menu ) {
			// ترتیب کشیدن و رها کردن ووکامرس (متای order)؛ نبودِ آن = ۰، بعد نام
			$order = [];
			foreach ( $terms as $i => $t ) {
				$order[ $t->term_id ] = [ (int) get_term_meta( $t->term_id, 'order', true ), $i ];
			}
			usort( $terms, static function ( $a, $b ) use ( $order ) {
				return $order[ $a->term_id ] <=> $order[ $b->term_id ];
			} );
		}

		return $terms;
	}

	private static function order( array $args, string $orderby, string $tax ): array {
		if ( 'name' === $orderby ) {
			return $args + [ 'orderby' => 'name', 'order' => 'ASC' ];
		}
		if ( 'count' === $orderby ) {
			return $args + [ 'orderby' => 'count', 'order' => 'DESC' ];
		}
		// «ترتیب دلخواه» ووکامرس: بعد از گرفتن مرتب می‌شود (menu_sort)؛ meta_key
		// در کوئری ترم‌هایی را که هنوز ترتیبی ندارند کلاً حذف می‌کرد
		return $args + [ 'orderby' => 'name', 'order' => 'ASC', 'tk_menu' => true ];
	}

	/* ---------------- شمارش ---------------- */

	/**
	 * @param string $key   کلید گروه (شرطِ خودش حساب نمی‌شود)
	 * @param int[]  $terms ترم‌های گروه
	 * @return array<int,int> ترم => تعداد
	 */
	public static function counts( string $key, string $taxonomy, array $terms ): array {
		if ( ! $terms ) {
			return [];
		}
		$args  = self::base_args( $key );
		$cache = 'tk_pf_' . md5( wp_json_encode( [ $args, $taxonomy, $terms, get_option( self::VERSION, '1' ) ] ) );
		$hit   = get_transient( $cache );
		if ( is_array( $hit ) ) {
			return $hit;
		}

		$ids    = array_map( 'intval', (array) ( new \WP_Query( $args ) )->posts );
		$counts = $ids ? self::count_terms( $ids, $taxonomy, $terms ) : array_fill_keys( $terms, 0 );
		set_transient( $cache, $counts, 10 * MINUTE_IN_SECONDS );

		return $counts;
	}

	/** محصولات قابل‌نمایشِ همین فهرست با همهٔ شرط‌ها جز گروه $key */
	public static function base_args( string $key ): array {
		$tax = [ [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'exclude-from-catalog' ], 'operator' => 'NOT IN' ] ];
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$tax[] = [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'outofstock' ], 'operator' => 'NOT IN' ];
		}
		$context = List_Terms::context_term();
		if ( $context ) {
			$tax[] = [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => [ $context ], 'include_children' => true ];
		}
		$tax = List_Terms::merge( $tax, List_Terms::clauses( $key ) );
		$tax['relation'] = 'AND';

		$args = [
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'fields'                 => 'ids',
			'posts_per_page'         => self::MAX_IDS,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
			List_Search::MARK        => 1, // پشتیبانِ «کوئری هم‌اندازه» دوباره شرط نگذارد
		];
		$term = List_Search::requested();
		if ( '' !== $term ) {
			$args[ List_Search::VAR ] = $term;
		}
		$price = List_Price::requested();
		if ( $price ) {
			$args[ List_Price::VAR ] = $price;
		}
		foreach ( List_Terms::vars( $key ) as $k => $v ) {
			$args[ $k ] = $v;
		}

		return $args;
	}

	/** شمارش ترم‌ها روی این محصولات؛ دسته با همهٔ زیرشاخه‌هایش */
	public static function count_terms( array $ids, string $taxonomy, array $terms ): array {
		global $wpdb;
		$sets = [];
		foreach ( array_chunk( $ids, 1000 ) as $chunk ) {
			$in   = implode( ',', array_map( 'intval', $chunk ) );
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT tr.object_id, tt.term_id FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s AND tr.object_id IN ({$in})", $taxonomy ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			foreach ( $rows as $row ) {
				$term = (int) $row->term_id;
				$obj  = (int) $row->object_id;
				$sets[ $term ][ $obj ] = true;
				if ( is_taxonomy_hierarchical( $taxonomy ) ) {
					foreach ( (array) get_ancestors( $term, $taxonomy, 'taxonomy' ) as $up ) {
						$sets[ (int) $up ][ $obj ] = true;
					}
				}
			}
		}
		$out = [];
		foreach ( $terms as $t ) {
			$out[ (int) $t ] = isset( $sets[ (int) $t ] ) ? count( $sets[ (int) $t ] ) : 0;
		}

		return $out;
	}
}
