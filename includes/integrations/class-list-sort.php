<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مرتب‌سازی فهرست محصولات — همان پارامتر خودِ ووکامرس: orderby
 * (menu_order، popularity، rating، date، price، price-desc) + title.
 *
 * کوئری اصلی فروشگاه را خودِ ووکامرس مرتب می‌کند (WC_Query). بقیهٔ
 * نسخه‌های همان فهرست (Listing Grid جت‌انجین با کوئری خودش، Query Builder،
 * کوئری‌های هم‌اندازه) متغیر tk_sort می‌گیرند و همان ترتیب ووکامرس
 * (جدول ایندکس‌دار wc_product_meta_lookup) این‌جا اعمال می‌شود.
 */
final class List_Sort {

	public const PARAM = 'orderby';
	public const VAR   = 'tk_sort';
	public const SORTS = [ 'menu_order', 'popularity', 'rating', 'date', 'price', 'price-desc', 'title', 'sale', 'views' ];
	/** ترتیب‌هایی که خودِ ووکامرس روی کوئری اصلی اعمال می‌کند */
	public const NATIVE = [ 'menu_order', 'popularity', 'rating', 'date', 'price', 'price-desc', 'title' ];

	public static function hook(): void {
		add_filter( 'posts_clauses', [ self::class, 'clauses' ], 30, 2 );
	}

	/** ترتیب درخواست‌شده (معتبر) یا '' */
	public static function requested( ?array $get = null ): string {
		$get = $get ?? $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
		$raw = $get[ self::PARAM ] ?? '';
		$raw = is_array( $raw ) ? (string) reset( $raw ) : ( is_scalar( $raw ) ? (string) $raw : '' );

		return in_array( $raw, self::SORTS, true ) ? $raw : '';
	}

	/** ترتیب فعلی فهرست: درخواست، وگرنه «مرتبط‌ترین» در جستجو، وگرنه پیش‌فرض فروشگاه */
	public static function current(): string {
		$sort = self::requested();
		if ( '' !== $sort ) {
			return $sort;
		}
		if ( '' !== List_Search::requested() ) {
			return 'relevance';
		}

		return self::store_default();
	}

	/** ترتیب پیش‌فرض فروشگاه (سفارشی‌سازی › ووکامرس › کاتالوگ محصول) */
	public static function store_default(): string {
		$default = (string) apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) );

		return in_array( $default, self::SORTS, true ) ? $default : 'menu_order';
	}

	public static function clauses( $clauses, $query ) {
		global $wpdb;
		$sort = is_object( $query ) && method_exists( $query, 'get' ) ? (string) $query->get( self::VAR ) : '';
		if ( '' === $sort || ! in_array( $sort, self::SORTS, true ) || ! isset( $wpdb ) ) {
			return $clauses;
		}
		if ( in_array( $sort, self::NATIVE, true ) && method_exists( $query, 'is_main_query' ) && $query->is_main_query() && 'product_query' === $query->get( 'wc_query' ) ) {
			return $clauses; // ووکامرس خودش
		}
		$p      = $wpdb->posts;
		$lookup = static function ( array $c ) use ( $wpdb, $p ): array {
			if ( false === strpos( (string) $c['join'], ' tk_sort_lookup ' ) ) {
				$c['join'] .= " LEFT JOIN {$wpdb->prefix}wc_product_meta_lookup tk_sort_lookup ON {$p}.ID = tk_sort_lookup.product_id ";
			}
			return $c;
		};
		switch ( $sort ) {
			case 'price':
				$clauses            = $lookup( $clauses );
				$clauses['orderby'] = "tk_sort_lookup.min_price ASC, {$p}.ID ASC";
				break;
			case 'price-desc':
				$clauses            = $lookup( $clauses );
				$clauses['orderby'] = "tk_sort_lookup.max_price DESC, {$p}.ID DESC";
				break;
			case 'popularity':
				$clauses            = $lookup( $clauses );
				$clauses['orderby'] = "tk_sort_lookup.total_sales DESC, {$p}.ID DESC";
				break;
			case 'rating':
				$clauses            = $lookup( $clauses );
				$clauses['orderby'] = "tk_sort_lookup.average_rating DESC, tk_sort_lookup.rating_count DESC, {$p}.ID DESC";
				break;
			case 'date':
				$clauses['orderby'] = "{$p}.post_date DESC, {$p}.ID DESC";
				break;
			case 'sale':
				// تخفیف‌دارها اول (فهرست کش‌شدهٔ ووکامرس)، بعد جدیدترین
				$ids                = array_values( array_filter( array_map( 'intval', List_Flags::on_sale() ) ) );
				$clauses['orderby'] = ( $ids ? "{$p}.ID IN (" . implode( ',', $ids ) . ') DESC, ' : '' ) . "{$p}.post_date DESC, {$p}.ID DESC";
				break;
			case 'views':
				// بازدید از متای افزونهٔ آمار (WP-PostViews و بسیاری از قالب‌ها: views)؛ هم‌امتیازها با پرفروش‌ترین
				$key                = (string) apply_filters( 'tekto/list_sort/views_meta_key', 'views' );
				$clauses            = $lookup( $clauses );
				$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} tk_views ON {$p}.ID = tk_views.post_id AND tk_views.meta_key = %s ", $key );
				$clauses['orderby'] = "CAST(tk_views.meta_value AS UNSIGNED) DESC, tk_sort_lookup.total_sales DESC, {$p}.ID DESC";
				break;
			case 'title':
				$clauses['orderby'] = "{$p}.post_title ASC, {$p}.ID ASC";
				break;
			default:
				$clauses['orderby'] = "{$p}.menu_order ASC, {$p}.post_title ASC";
		}

		return $clauses;
	}
}
