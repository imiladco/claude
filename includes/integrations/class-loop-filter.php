<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فیلتر دستهٔ Loop Grid المنتور (و ویجت‌های Posts / Archive Posts المنتور پرو)
 * با «سربرگ فیلتر بلاگ».
 *
 * از هوک مستند المنتور پرو استفاده می‌کند: هر ویجتی که در Query آن
 * «Query ID» نوشته شده، پیش از اجرای کوئری `elementor/query/{id}` را صدا
 * می‌زند. سربرگ نشانی صفحه را با پارامتر tkf_{id}=شناسهٔ دسته می‌خواهد؛ این
 * کلاس همان پارامتر را می‌خواند و دسته را به کوئری همان ویجت اضافه می‌کند.
 * پس فیلتر بدون جاوااسکریپت هم کار می‌کند و نشانی‌اش قابل اشتراک است.
 */
final class Loop_Filter {

	public const PREFIX = 'tkf_';

	public static function hook(): void {
		add_action( 'init', [ self::class, 'listen' ] );
	}

	public static function param( string $query_id ): string {
		return self::PREFIX . sanitize_key( $query_id );
	}

	/** پارامترهای tkf_* درخواست → هوک کوئری همان شناسه */
	public static function listen(): void {
		foreach ( self::requested( $_GET ) as $query_id => $term ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
			add_action( 'elementor/query/' . $query_id, static function ( $query ) use ( $term ) {
				self::apply( $query, $term );
			} );
		}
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
