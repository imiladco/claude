<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فیلتر قیمت — همان پارامترهای خودِ ووکامرس: min_price و max_price.
 *
 * کوئری اصلی فروشگاه را خودِ ووکامرس فیلتر می‌کند (WC_Query::price_filter_post_clauses
 * با جدول ایندکس‌دار wc_product_meta_lookup)؛ پس افزونه‌ها و قالب‌ها هم همان
 * را می‌فهمند. برای بقیهٔ کوئری‌ها (Listing Grid جت‌انجین با کوئری خودش،
 * Query Builder، کوئری‌های هم‌اندازه، شمارش فیلترها) همان شرط این‌جا اعمال
 * می‌شود: محصولی که بازهٔ قیمتش با بازهٔ انتخابی هم‌پوشانی دارد (مثل ووکامرس؛
 * محصول متغیر با گونه‌ای در بازه).
 */
final class List_Price {

	public const MIN = 'min_price';
	public const MAX = 'max_price';
	public const VAR = 'tk_price';

	public static function hook(): void {
		add_filter( 'posts_clauses', [ self::class, 'clauses' ], 20, 2 );
	}

	/**
	 * بازهٔ درخواست (به واحد ذخیرهٔ قیمت در فروشگاه).
	 *
	 * @return array{0:float|null,1:float|null}|null
	 */
	public static function requested( ?array $get = null ): ?array {
		$get = $get ?? $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		$min = self::number( $get[ self::MIN ] ?? null );
		$max = self::number( $get[ self::MAX ] ?? null );
		// فرم بدون جاوااسکریپت: عدد خانه + «هر عدد چند واحد ذخیره است»
		$unit = self::number( $get['tk_pu'] ?? null ) ?? 1.0;
		$unit = $unit >= 0.0001 && $unit <= 1e9 ? $unit : 1.0;
		if ( null === $min && null !== ( $v = self::number( $get['tk_pmin'] ?? null ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$min = $v * $unit;
		}
		if ( null === $max && null !== ( $v = self::number( $get['tk_pmax'] ?? null ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$max = $v * $unit;
		}
		if ( null === $min && null === $max ) {
			return null;
		}
		if ( null !== $min && null !== $max && $min > $max ) {
			[ $min, $max ] = [ $max, $min ];
		}

		return [ $min, $max ];
	}

	private static function number( $raw ): ?float {
		if ( ! is_scalar( $raw ) || '' === trim( (string) $raw ) ) {
			return null;
		}
		$n = (float) str_replace( [ ',', '٬', ' ' ], '', strtr( (string) $raw, [ '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ] ) );

		return $n >= 0 && is_finite( $n ) ? $n : null;
	}

	/** شرط روی کوئری‌هایی که tk_price دارند؛ کوئری اصلی را ووکامرس خودش فیلتر می‌کند */
	public static function clauses( $clauses, $query ) {
		global $wpdb;
		$range = is_object( $query ) ? $query->get( self::VAR ) : null;
		if ( ! is_array( $range ) || ! isset( $wpdb ) || ( method_exists( $query, 'is_main_query' ) && $query->is_main_query() && 'product_query' === $query->get( 'wc_query' ) ) ) {
			return $clauses;
		}
		[ $min, $max ] = array_pad( $range, 2, null );
		$table = $wpdb->prefix . 'wc_product_meta_lookup';
		if ( false === strpos( (string) $clauses['join'], ' tk_price_lookup ' ) ) {
			$clauses['join'] .= " LEFT JOIN {$table} tk_price_lookup ON {$wpdb->posts}.ID = tk_price_lookup.product_id ";
		}
		if ( null !== $min ) {
			$clauses['where'] .= $wpdb->prepare( ' AND tk_price_lookup.max_price >= %f', $min );
		}
		if ( null !== $max ) {
			$clauses['where'] .= $wpdb->prepare( ' AND tk_price_lookup.min_price <= %f', $max );
		}

		return $clauses;
	}

	/**
	 * کمترین و بیشترین قیمتِ محصولاتِ همین فهرست با همهٔ شرط‌های دیگر
	 * (دستهٔ صفحه، جستجو، دسته‌ها، برند… جز خودِ قیمت)؛ برای دو سر نوار.
	 * محصول بی‌قیمت یا رایگان (قیمت ۰) ابتدای نوار را صفر نمی‌کند.
	 * با هر فیلتر تازه دوباره حساب می‌شود (کش جدا برای هر ترکیب، تا تغییر
	 * محصولات).
	 *
	 * @param bool $in_stock فقط محصولات موجود (ناموجودِ گران نوار را کش ندهد)
	 * @return array{0:float,1:float}
	 */
	public static function bounds( bool $in_stock = true ): array {
		global $wpdb;
		$args = Term_Facets::base_args( '' );
		unset( $args[ self::VAR ] ); // دو سر نوار بدون شرط قیمتِ خودش
		if ( $in_stock ) {
			$args['tax_query'][] = [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'outofstock' ], 'operator' => 'NOT IN' ];
			$args['tax_query']['relation'] = 'AND';
		}
		$key = 'tk_pr_' . md5( wp_json_encode( [ $args, get_option( 'tk_pf_cache_ver', '1' ) ] ) );
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}

		$ids = array_map( 'intval', (array) ( new \WP_Query( $args ) )->posts );
		$out = [ 0.0, 0.0 ];
		if ( $ids && isset( $wpdb ) ) {
			$table = $wpdb->prefix . 'wc_product_meta_lookup';
			$in    = implode( ',', array_slice( $ids, 0, 5000 ) );
			$row   = $wpdb->get_row( "SELECT MIN(CASE WHEN min_price > 0 THEN min_price END) AS lo, MAX(max_price) AS hi FROM {$table} WHERE product_id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			if ( $row ) {
				$out = [ (float) $row->lo, (float) $row->hi ];
			}
		}
		set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );

		return $out;
	}
}
