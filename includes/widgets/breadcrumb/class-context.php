<?php
namespace Tekto_Core\Widgets\Breadcrumb;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * «الان کجای سایتیم؟» — یک بار از توابع شرطی وردپرس خوانده می‌شود تا
 * Trail فقط با این شیء کار کند (و بدون وردپرس تست‌پذیر بماند).
 */
final class Context {

	public const FRONT   = 'front';
	public const BLOG    = 'blog';
	public const SINGULAR = 'singular';
	public const SHOP    = 'shop';
	public const TERM    = 'term';
	public const ARCHIVE = 'post_type_archive';
	public const SEARCH  = 'search';
	public const NOT_FOUND = '404';
	public const AUTHOR  = 'author';
	public const DATE    = 'date';
	public const OTHER   = 'other';

	/** @var string */
	public $type = self::OTHER;

	/** @var \WP_Post|null */
	public $post;

	/** @var \WP_Term|object|null */
	public $term;

	/** @var string نوع پست آرشیو */
	public $post_type = '';

	/** @var string */
	public $search = '';

	/** @var array{name:string,url:string} */
	public $author = [ 'name' => '', 'url' => '' ];

	/** @var array{year:int,month:int,day:int} */
	public $date = [ 'year' => 0, 'month' => 0, 'day' => 0 ];

	/** @var int */
	public $paged = 1;

	/** @var string نشانی صفحهٔ اول همین آرشیو (برای لینک‌دار شدن قبل از «صفحه ۲») */
	public $url = '';

	/** @var string عنوان اندپوینت حساب کاربری ووکامرس (سفارش‌ها، آدرس‌ها…) */
	public $endpoint = '';

	public static function make( string $type, array $props = [] ): self {
		$c       = new self();
		$c->type = $type;
		foreach ( $props as $key => $value ) {
			if ( property_exists( $c, $key ) ) {
				$c->$key = $value;
			}
		}

		return $c;
	}

	/** از وضعیت فعلی وردپرس */
	public static function detect(): self {
		$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$base  = [ 'paged' => $paged, 'url' => $paged > 1 ? (string) get_pagenum_link( 1 ) : '' ];

		if ( is_front_page() ) {
			return self::make( self::FRONT, $base );
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return self::make( self::SHOP, $base );
		}

		if ( is_home() ) {
			return self::make( self::BLOG, $base );
		}

		if ( is_singular() ) {
			$post = get_queried_object();
			$ctx  = self::make( self::SINGULAR, [ 'post' => $post instanceof \WP_Post ? $post : get_post() ] + $base );

			if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() && function_exists( 'WC' ) && WC()->query ) {
				$endpoint = WC()->query->get_current_endpoint();
				$ctx->endpoint = $endpoint ? (string) WC()->query->get_endpoint_title( $endpoint ) : '';
			}

			return $ctx;
		}

		if ( is_category() || is_tag() || is_tax() ) {
			return self::make( self::TERM, [ 'term' => get_queried_object() ] + $base );
		}

		if ( is_post_type_archive() ) {
			$type = get_query_var( 'post_type' );
			return self::make( self::ARCHIVE, [ 'post_type' => is_array( $type ) ? (string) reset( $type ) : (string) $type ] + $base );
		}

		if ( is_search() ) {
			return self::make( self::SEARCH, [ 'search' => (string) get_search_query( false ) ] + $base );
		}

		if ( is_404() ) {
			return self::make( self::NOT_FOUND );
		}

		if ( is_author() ) {
			$author = get_queried_object();
			return self::make( self::AUTHOR, [
				'author' => [
					'name' => isset( $author->display_name ) ? (string) $author->display_name : '',
					'url'  => isset( $author->ID ) ? (string) get_author_posts_url( $author->ID ) : '',
				],
			] + $base );
		}

		if ( is_date() ) {
			return self::make( self::DATE, [
				'date' => [
					'year'  => (int) get_query_var( 'year' ),
					'month' => (int) get_query_var( 'monthnum' ),
					'day'   => is_day() ? (int) get_query_var( 'day' ) : 0,
				],
			] + $base );
		}

		return self::make( self::OTHER, $base );
	}

	/**
	 * نمونهٔ پیش‌نمایش ویرایشگر (برای قالب‌هایی که خودشان محصول یا دسته
	 * نیستند). null یعنی نمونه‌ای پیدا نشد.
	 */
	public static function sample( string $kind ): ?self {
		switch ( $kind ) {
			case 'product':
			case 'post':
				$posts = get_posts( [ 'post_type' => $kind, 'posts_per_page' => 1, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ] );
				$post  = $posts ? get_post( is_object( $posts[0] ) ? $posts[0]->ID : $posts[0] ) : null;
				return $post ? self::make( self::SINGULAR, [ 'post' => $post ] ) : null;

			case 'product_cat':
				$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 50 ] );
				if ( ! is_array( $terms ) || ! $terms ) {
					return null;
				}
				usort( $terms, static function ( $a, $b ) {
					return (int) ( 0 === (int) $a->parent ) - (int) ( 0 === (int) $b->parent );
				} );
				return self::make( self::TERM, [ 'term' => $terms[0] ] );

			case 'search':
				return self::make( self::SEARCH, [ 'search' => __( 'کفش', 'tekto-core' ) ] );

			case '404':
				return self::make( self::NOT_FOUND );
		}

		return null;
	}
}
