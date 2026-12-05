<?php
namespace Tekto_Core\Header;

use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Support\Element_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیشنهادهای جست‌وجوی هدر هنگام تایپ:
 *
 *   GET /wp-json/tekto/v1/header-search?q=…&n=6
 *
 * همان تطبیق «جستجوی محصول» (List_Search): همهٔ کلمه‌ها در عنوانِ یکدست‌شده
 * (ي/ی، ك/ک، نیم‌فاصله، ارقام فارسی/لاتین) یا کل عبارت در SKU؛ عنوان‌هایی
 * که کل عبارت را دارند اول. محصولات پنهان از جست‌وجو (و ناموجودها اگر
 * ووکامرس پنهانشان می‌کند) نمی‌آیند.
 */
final class Search {

	public const NAMESPACE = 'tekto/v1';
	public const ROUTE     = '/header-search';
	public const MAX       = 12;

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
	}

	public static function register(): void {
		register_rest_route( self::NAMESPACE, self::ROUTE, [
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => [ self::class, 'handle' ],
			'args'                => [
				'q' => [ 'default' => '' ],
				'n'   => [ 'default' => 6, 'sanitize_callback' => 'absint' ],
				'cat' => [ 'default' => 0, 'sanitize_callback' => 'absint' ],
			],
		] );
	}

	public static function url(): string {
		return rest_url( self::NAMESPACE . self::ROUTE );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function handle( $request ) {
		if ( Element_Settings::rate_limited( 'header-search', 120 ) ) {
			return new \WP_Error( 'too_many_requests', __( 'درخواست‌های بیش از حد؛ کمی بعد دوباره تلاش کنید.', 'tekto-core' ), [ 'status' => 429 ] );
		}
		$q        = self::clean( $request->get_param( 'q' ) );
		$response = rest_ensure_response( [ 'q' => $q, 'items' => self::find( $q, (int) $request->get_param( 'n' ), (int) $request->get_param( 'cat' ) ) ] );
		if ( ! is_user_logged_in() && method_exists( $response, 'header' ) ) {
			$response->header( 'Cache-Control', 'public, max-age=300' );
		}

		return $response;
	}

	/** عبارت پاک‌شده (بدون تگ، فاصله‌های یکی‌شده، حداکثر طول جست‌وجوی فهرست) */
	public static function clean( $raw ): string {
		$raw = is_scalar( $raw ) ? (string) $raw : '';
		$raw = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $raw ) ) );

		return function_exists( 'mb_substr' ) ? mb_substr( $raw, 0, List_Search::MAX ) : substr( $raw, 0, List_Search::MAX );
	}

	/**
	 * @param int $cat فقط این دستهٔ محصول و زیردسته‌هایش (۰ = همه)
	 * @return array<int,array{id:int,name:string,url:string,cat:array{name:string,url:string}|null}>
	 */
	public static function find( string $q, int $n = 6, int $cat = 0 ): array {
		if ( '' === $q || ! List_Search::words( $q ) ) {
			return [];
		}
		$n    = max( 1, min( self::MAX, $n ?: 6 ) );
		$args = [
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $n,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'tax_query'           => self::visibility(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			List_Search::VAR      => $q,
		];
		// محدود به یک دسته (هدر موبایل صفحهٔ دسته) با زیردسته‌هایش
		if ( $cat > 0 ) {
			$args['tax_query'][] = [ 'taxonomy' => Categories::TAX, 'field' => 'term_id', 'terms' => [ $cat ], 'include_children' => true ];
		}
		$query = new \WP_Query( $args );
		$out   = [];
		foreach ( (array) $query->posts as $post ) {
			$id    = is_object( $post ) ? (int) $post->ID : (int) $post;
			$out[] = [
				'id'   => $id,
				'name' => html_entity_decode( wp_strip_all_tags( (string) get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ),
				'url'  => (string) get_permalink( $id ),
				'cat'  => self::category( $id ),
			];
		}

		return $out;
	}

	/** شرط نمایش کاتالوگ ووکامرس */
	private static function visibility(): array {
		$not = [ 'exclude-from-search' ];
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$not[] = 'outofstock';
		}

		return [
			[
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => $not,
				'operator' => 'NOT IN',
			],
		];
	}

	/** دستهٔ اصلی (Yoast / Rank Math) وگرنه عمیق‌ترین دستهٔ محصول */
	public static function category( int $id ): ?array {
		$terms = get_the_terms( $id, Categories::TAX );
		if ( ! is_array( $terms ) || ! $terms ) {
			return null;
		}
		$default = (int) get_option( 'default_product_cat', 0 );
		$primary = (int) get_post_meta( $id, '_yoast_wpseo_primary_product_cat', true ) ?: (int) get_post_meta( $id, 'rank_math_primary_product_cat', true );
		$pick    = null;
		foreach ( $terms as $t ) {
			if ( $primary && (int) $t->term_id === $primary ) {
				$pick = $t;
				break;
			}
		}
		if ( ! $pick ) {
			$terms = array_values( array_filter( $terms, static function ( $t ) use ( $default ) {
				return (int) $t->term_id !== $default;
			} ) );
			if ( ! $terms ) {
				return null;
			}
			usort( $terms, static function ( $a, $b ) {
				return ( (int) ( $b->parent ?? 0 ) > 0 ) <=> ( (int) ( $a->parent ?? 0 ) > 0 );
			} );
			$pick = $terms[0];
		}
		$url = get_term_link( $pick );

		return [ 'name' => html_entity_decode( (string) $pick->name, ENT_QUOTES, 'UTF-8' ), 'url' => is_string( $url ) ? $url : '' ];
	}

	/** نمونهٔ ویرایشگر (از طرح) */
	public static function sample(): array {
		return [
			[ 'id' => 0, 'name' => __( 'مولتی‌متر دیجیتال مدل DT9205A', 'tekto-core' ), 'url' => '#', 'cat' => [ 'name' => __( 'ابزار اندازه‌گیری', 'tekto-core' ), 'url' => '#' ] ],
			[ 'id' => 0, 'name' => __( 'کلید مینیاتوری اشنایدر ۱۶ آمپر', 'tekto-core' ), 'url' => '#', 'cat' => [ 'name' => __( 'فیوز و کلید', 'tekto-core' ), 'url' => '#' ] ],
		];
	}
}
