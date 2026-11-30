<?php
use Tekto_Core\Integrations\Loop_Filter;
use Tekto_Core\Widgets\Blog_Header\Blog_Header;
use Tekto_Core\Widgets\Blog_Header\Config;
use Tekto_Core\Widgets\Blog_Header\Tabs;

function bh_terms(): void {
	foreach ( [ [ 50, 'راهنمای خرید', 4, 0 ], [ 51, 'برق صنعتی', 9, 0 ], [ 52, 'سیم و کابل', 2, 51 ], [ 53, 'خالی', 0, 0 ], [ 54, 'روشنایی', 6, 0 ] ] as [ $id, $name, $count, $parent ] ) {
		test_term( $id, $name, $count, $parent );
		$GLOBALS['wp_term_data'][ $id ]->taxonomy = 'category';
	}
}

function bh_render( array $settings = [], array $get = [] ): string {
	$_GET                   = $get;
	$_SERVER['HTTP_HOST']   = 'shop.test';
	$_SERVER['REQUEST_URI'] = '/blog/' . ( $get ? '?' . http_build_query( $get ) : '' );
	$w           = new Blog_Header();
	$w->settings = widget_defaults( new Blog_Header(), $settings );
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	$_GET = [];
	return $html;
}

test( 'blog header controls: balanced, unique, match fixture', function () {
	check_controls( new Blog_Header(), 'blog-header-controls.txt', [ 'includes/widgets/blog-header/class-config.php' => [], 'includes/widgets/header/class-base-config.php' => [ 'sync_id' ] ] );
} );

test( 'blog header: design defaults and all categories automatically, without empty ones', function () {
	bh_terms();
	$html = bh_render();
	T::contains( 'آخرین مقالات تکتو', $html );
	T::contains( 'محصولاتی که این روزها بیشتر از همه انتخاب شده‌اند', $html );
	T::contains( '&quot;sync&quot;:&quot;loop-tekto_blog&quot;', $html );
	T::contains( '&quot;param&quot;:&quot;tkf_tekto_blog&quot;', $html );
	T::not_contains( 'tk-sh__link', $html, 'no view-all link by default' );
	T::contains( 'role="tablist"', $html );
	preg_match_all( '#<span class="tk-sh__label">([^<]+)</span>#u', $html, $m );
	T::eq( [ 'همه دسته ها', 'راهنمای خرید', 'برق صنعتی', 'سیم و کابل', 'روشنایی' ], $m[1], 'tree order, empty category hidden' );
	T::contains( 'class="tk-sh__option tk-sh__tab is-active" aria-selected="true"', $html, '«all» active' );
	T::contains( 'data-filters="{&quot;term&quot;:51,&quot;url&quot;:&quot;http:\/\/shop.test\/blog\/?tkf_tekto_blog=51&quot;}"', $html );
	T::contains( 'data-href="https://shop.test/product-category/51/"', $html, 'view-all follows the category archive' );
} );

test( 'blog header: exclude, top-level only, manual order, limit, counts', function () {
	bh_terms();
	$labels = function ( $html ) {
		preg_match_all( '#<span class="tk-sh__label">([^<]+)</span>#u', $html, $m );
		return $m[1];
	};
	T::eq( [ 'همه دسته ها', 'راهنمای خرید', 'روشنایی' ], $labels( bh_render( [ 'exclude' => [ '51', '52' ] ] ) ) );
	T::eq( [ 'همه دسته ها', 'راهنمای خرید', 'برق صنعتی', 'روشنایی' ], $labels( bh_render( [ 'only_top' => 'yes' ] ) ) );
	T::eq( [ 'روشنایی', 'راهنمای خرید' ], $labels( bh_render( [ 'source' => 'manual', 'categories' => [ '54', '50' ], 'tabs_order' => 'selection', 'show_all' => '' ] ) ) );
	T::eq( [ 'همه دسته ها', 'برق صنعتی (۹)', 'روشنایی (۶)' ], $labels( bh_render( [ 'tabs_order' => 'count', 'limit' => 2, 'show_count' => 'yes' ] ) ) );
	T::eq( [ 'همه دسته ها', 'راهنمای خرید', 'برق صنعتی', 'سیم و کابل', 'خالی', 'روشنایی' ], $labels( bh_render( [ 'hide_empty' => '' ] ) ) );
} );

test( 'blog header: active tab and clean urls from the request', function () {
	bh_terms();
	$html = bh_render( [], [ 'tkf_tekto_blog' => '54', 'utm' => 'x' ] );
	T::contains( 'tk-sh__tab is-active" aria-selected="true" tabindex="0" data-filters="{&quot;term&quot;:54', $html );
	T::contains( '{&quot;term&quot;:0,&quot;url&quot;:&quot;http:\/\/shop.test\/blog\/?utm=x&quot;}', $html, '«all» removes only the filter' );
	T::contains( 'tkf_tekto_blog=50', $html );

	$items = Tabs::items( Config::from_settings( [] ), [ [ 'id' => 9, 'label' => 'x', 'count' => 1, 'link' => '' ] ], 'https://shop.test/blog/page/3/?paged=3', 0 );
	T::eq( 'https://shop.test/blog/?tkf_tekto_blog=9', $items[1]['filters']['url'], 'filtering starts from page one' );
} );

test( 'loop filter: request params become the loop grid query category', function () {
	bh_terms();
	test_term( 70, 'خصوصی' );
	$GLOBALS['wp_term_data'][70]->taxonomy = 'private_tax';
	$req = Loop_Filter::requested( [ 'tkf_tekto_blog' => '51', 'tkf_other' => 'x', 'tkf_priv' => '70', 'paged' => '2', 'tkf_' => '50' ] );
	T::eq( [ 'tekto_blog' ], array_keys( $req ), 'only existing public terms with a query id' );

	$query = new class() {
		public $vars = [ 'tax_query' => [ [ 'taxonomy' => 'post_tag', 'terms' => [ 3 ] ] ] ];
		public function get( $k ) { return $this->vars[ $k ] ?? null; }
		public function set( $k, $v ) { $this->vars[ $k ] = $v; }
	};
	Loop_Filter::apply( $query, $req['tekto_blog'] );
	T::eq( 'AND', $query->vars['tax_query']['relation'] );
	T::eq( [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => [ 51 ], 'include_children' => true ], $query->vars['tax_query'][1] );

	$GLOBALS['wp_actions'] = [];
	$_GET = [ 'tkf_tekto_blog' => '50' ];
	Loop_Filter::listen();
	$_GET = [];
	T::true( isset( $GLOBALS['wp_actions']['elementor/query/tekto_blog'] ), 'hooked on the documented Elementor Pro query hook' );
} );
