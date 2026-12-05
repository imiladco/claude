<?php
use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Integrations\Loop_Filter;

function scope_on_cat( int $id = 16, string $tax = 'product_cat' ): void {
	$GLOBALS['wp_object_taxonomies']['product'] = [ 'product_cat', 'product_tag', 'product_brand', 'product_type', 'pa_color' ];
	$GLOBALS['wp_queried'] = (object) [ 'term_id' => $id, 'taxonomy' => $tax, 'slug' => 'c' . $id ];
}

function scope_query_obj( array $vars ) {
	return new class( $vars ) {
		public $vars;
		public function __construct( $v ) { $this->vars = $v; }
		public function get( $k ) { return $this->vars[ $k ] ?? ''; }
		public function set( $k, $v ) { $this->vars[ $k ] = $v; }
	};
}

test( 'page scope: product lists with their own query follow the archive category', function () {
	scope_on_cat( 16 );
	$clause = [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => [ 16 ], 'include_children' => true ];
	T::eq( $clause, List_Search::page_clause() );

	T::eq( [ 'post_type' => 'product', 'tax_query' => [ 'relation' => 'AND', $clause ] ], List_Search::scope_args( [ 'post_type' => 'product' ] ) );

	// شرط‌های خود کوئری (با OR) دست‌نخورده کنار دستهٔ صفحه
	$own  = [ 'relation' => 'OR', [ 'taxonomy' => 'product_tag', 'terms' => [ 3 ] ], [ 'taxonomy' => 'pa_color', 'terms' => [ 4 ] ] ];
	$args = List_Search::scope_args( [ 'post_type' => [ 'product' ], 'tax_query' => $own ] );
	T::eq( [ 'relation' => 'AND', $clause, $own ], $args['tax_query'] );
} );

test( 'page scope: left alone — other post types, fixed lists, queries already on that taxonomy, outside archives', function () {
	scope_on_cat( 16 );
	$posts = [ 'post_type' => 'post' ];
	T::eq( $posts, List_Search::scope_args( $posts ) );
	$fixed = [ 'post_type' => 'product', 'post__in' => [ 1, 2 ] ];
	T::eq( $fixed, List_Search::scope_args( $fixed ) );
	$macro = [ 'post_type' => 'product', 'tax_query' => [ [ 'relation' => 'AND', [ 'taxonomy' => 'product_cat', 'terms' => [ 9 ] ] ] ] ];
	T::eq( $macro, List_Search::scope_args( $macro ), 'nested condition on product_cat = query already scoped' );
	$var = [ 'post_type' => 'product', 'product_cat' => 'c16' ];
	T::eq( $var, List_Search::scope_args( $var ), 'archive query vars' );

	add_filter( 'tekto_core/list/page_scope', function () { return false; } );
	T::eq( null, List_Search::page_clause() );
	$GLOBALS['wp_filters'] = [];

	$GLOBALS['wp_queried'] = (object) [ 'ID' => 5, 'post_type' => 'page' ];
	T::eq( null, List_Search::page_clause() );
	scope_on_cat( 3, 'category' ); // دستهٔ بلاگ
	T::eq( null, List_Search::page_clause() );
} );

test( 'page scope: brand / tag archives and WooCommerce product queries', function () {
	scope_on_cat( 40, 'product_brand' );
	$args = List_Search::scope_args( [ 'post_type' => 'product' ] );
	T::eq( 'product_brand', $args['tax_query'][0]['taxonomy'] );

	scope_on_cat( 16 );
	$wc = List_Search::scope_args( [ 'limit' => 12 ], true );
	T::eq( 16, $wc['tax_query'][0]['terms'][0], 'wc_get_products args have no post_type' );
	T::eq( [ 'category' => [ 'x' ] ], List_Search::scope_args( [ 'category' => [ 'x' ] ], true ) );
} );

test( 'page scope: JetEngine Query Builder query linked to Tekto widgets gets the category; others do not', function () {
	List_Source::reset();
	scope_on_cat( 16 );
	$q = new class() { public $id = 21; public $query_type = 'posts'; public $final_query = [ 'post_type' => 'product', 'posts_per_page' => 12 ]; };
	List_Source::jet_page( $q );
	T::false( isset( $q->final_query['tax_query'] ), 'not linked to a Tekto list widget' );

	List_Source::scan_document( new class() { public function get_elements_data() {
		return [ [ 'elements' => [ [ 'widgetType' => 'tekto-list-sort', 'settings' => [ 'source' => 'jet', 'jet_query' => '21' ] ] ] ] ];
	} } );
	List_Source::jet_page( $q );
	T::eq( 16, $q->final_query['tax_query'][0]['terms'][0] );

	$GLOBALS['wp_queried'] = null; // صفحهٔ فروشگاه: همهٔ محصولات
	$shop = new class() { public $id = 21; public $query_type = 'posts'; public $final_query = [ 'post_type' => 'product' ]; };
	List_Source::jet_page( $shop );
	T::false( isset( $shop->final_query['tax_query'] ) );
	List_Source::reset();
} );

test( 'page scope: Loop Grid custom query on a category archive', function () {
	scope_on_cat( 16 );
	$q = scope_query_obj( [ 'post_type' => 'product', 'posts_per_page' => 9 ] );
	Loop_Filter::prepare( $q, 'shop_grid' );
	T::eq( 16, $q->vars['tax_query'][0]['terms'][0] );

	$current = scope_query_obj( [ 'post_type' => 'product', 'product_cat' => 'c16' ] );
	Loop_Filter::prepare( $current, 'shop_grid' );
	T::false( isset( $current->vars['tax_query'] ), '«current query» already is the archive' );

	$blog = scope_query_obj( [ 'post_type' => 'post' ] );
	Loop_Filter::prepare( $blog, 'tekto_blog' );
	T::false( isset( $blog->vars['tax_query'] ) );
} );

test( 'page scope: JetEngine Listing Grid with its own posts query follows the category page', function () {
	scope_on_cat( 16 );
	$args = List_Search::jet_listing_args( [ 'post_type' => 'product', 'posts_per_page' => 12, 'paged' => 2 ], null, [] );
	T::eq( 16, $args['tax_query'][0]['terms'][0] );
	T::eq( 2, $args['paged'], 'page from the URL kept' );

	// «Use as Archive Template»: متغیرهای آرشیو خودش دسته را دارد
	$archive = [ 'post_type' => 'product', 'product_cat' => 'c16' ];
	T::eq( $archive, List_Search::jet_listing_args( $archive, null, [] ) );
	// لیست مقاله‌ها و صفحهٔ فروشگاه دست نمی‌خورند
	T::eq( [ 'post_type' => 'post' ], List_Search::jet_listing_args( [ 'post_type' => 'post' ], null, [] ) );
	$GLOBALS['wp_queried'] = null;
	T::eq( [ 'post_type' => 'product' ], List_Search::jet_listing_args( [ 'post_type' => 'product' ], null, [] ) );
} );

test( 'per page: main shop query takes the Listing Grid Posts number (no 404 on page 2, pagination matches)', function () {
	$GLOBALS['wp_is']['shop'] = true;
	T::eq( 16, List_Search::shop_per_page( 16 ), 'nothing learned yet → WooCommerce value' );

	List_Search::jet_listing_args( [ 'post_type' => 'product', 'posts_per_page' => 4, 'post__in' => [ 1, 2, 3, 4 ] ], null, [] );
	List_Search::jet_listing_args( [ 'post_type' => 'product', 'posts_per_page' => 6, 'orderby' => 'rand' ], null, [] );
	List_Search::jet_listing_args( [ 'post_type' => 'post', 'posts_per_page' => 30 ], null, [] );
	List_Search::jet_listing_args( [ 'post_type' => 'product', 'posts_per_page' => 9 ], null, [] );
	List_Search::save_per_page();
	T::eq( 9, List_Search::listing_per_page(), 'fixed lists, random carousels and blog lists ignored' );
	T::eq( 9, List_Search::shop_per_page( 16 ) );

	add_filter( 'tekto_core/list/sync_per_page', function () { return false; } );
	T::eq( 16, List_Search::shop_per_page( 16 ) );
} );

test( 'per page: product listings outside shop/category pages are not learned', function () {
	$GLOBALS['wp_queried'] = (object) [ 'ID' => 3, 'post_type' => 'page' ];
	List_Search::jet_listing_args( [ 'post_type' => 'product', 'posts_per_page' => 5 ], null, [] );
	List_Search::save_per_page();
	T::eq( 0, List_Search::listing_per_page() );
} );
