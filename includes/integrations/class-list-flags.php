<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * شرط «فقط تخفیف‌دار» (pf_sale=1) روی هر کوئری‌ای که متغیر tk_sale دارد —
 * کوئری اصلی، Listing Grid جت‌انجین، Query Builder، شمارش فیلترها و دو سر
 * نوار قیمت؛ همه از همان مسیر List_Search::apply_args / apply_all.
 *
 * فهرست محصولات تخفیف‌دار از خودِ ووکامرس (wc_get_product_ids_on_sale:
 * کش‌شده، با والدِ محصولات متغیر و زمان‌بندی تخفیف).
 */
final class List_Flags {

	public static function hook(): void {
		add_filter( 'posts_where', [ self::class, 'where' ], 20, 2 );
	}

	public static function where( $where, $query ) {
		global $wpdb;
		if ( ! is_object( $query ) || ! method_exists( $query, 'get' ) || ! $query->get( List_Terms::SALE_VAR ) || ! isset( $wpdb ) ) {
			return $where;
		}
		$ids = array_values( array_filter( array_map( 'intval', self::on_sale() ) ) );

		return $where . ( $ids ? " AND {$wpdb->posts}.ID IN (" . implode( ',', $ids ) . ')' : ' AND 1=0' );
	}

	/** @return int[] */
	public static function on_sale(): array {
		return function_exists( 'wc_get_product_ids_on_sale' ) ? (array) wc_get_product_ids_on_sale() : [];
	}
}
