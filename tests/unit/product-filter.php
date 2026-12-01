<?php
use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Integrations\Term_Facets;
use Tekto_Core\Widgets\Product_Filter\Config;
use Tekto_Core\Widgets\Product_Filter\Product_Filter;

/**
 * فروشگاه: ابزار اندازه‌گیری (10) › مولتی متر و کلمپ (11) › مولتی متر دیجیتال (13)، آنالوگ (14)
 *                                  › تجهیزات تست برق (12) › تستر عایق (15)
 *          ابزار برقی (20) › دریل (21)
 * برند (pwb-brand): فلوک (30)، یونیتی (31)، هیوکی (32)
 */
function pf_fixture(): void {
	$GLOBALS['wp_object_taxonomies']['product'] = [ 'product_cat', 'product_tag', 'pwb-brand', 'product_type', 'product_visibility' ];
	$t = function ( $id, $name, $parent = 0, $tax = 'product_cat', $count = 3 ) {
		$GLOBALS['wp_term_data'][ $id ] = (object) [ 'term_id' => $id, 'name' => $name, 'parent' => $parent, 'taxonomy' => $tax, 'count' => $count, 'slug' => 't' . $id ];
	};
	$t( 10, 'ابزار اندازه گیری' );
	$t( 11, 'مولتی متر و کلمپ متر', 10 );
	$t( 12, 'تجهیزات تست برق', 10 );
	$t( 13, 'مولتی متر دیجیتال', 11 );
	$t( 14, 'مولتی متر آنالوگ', 11 );
	$t( 15, 'تستر عایق', 12 );
	$t( 20, 'ابزار برقی' );
	$t( 21, 'دریل', 20 );
	$t( 30, 'فلوک', 0, 'pwb-brand' );
	$t( 31, 'یونیتی', 0, 'pwb-brand' );
	$t( 32, 'هیوکی', 0, 'pwb-brand', 0 );
	List_Terms::reset();
}

function pf_render( array $settings = [] ): string {
	List_Terms::reset();
	$w = new Product_Filter();
	$w->settings = widget_defaults( new Product_Filter(), $settings );
	ob_start();
	$w->render_public();
	return (string) ob_get_clean();
}

test( 'product filter controls: balanced, unique, match fixture', function () {
	pf_fixture();
	check_controls( new Product_Filter(), 'product-filter-controls.txt', [] );
} );

test( 'product filter params: OR/AND, arrays, invalid keys and terms ignored', function () {
	pf_fixture();
	$f = List_Terms::requested( [ 'pf_pwb-brand' => '30,31,999', 'pf_bogus' => '1', 'pf_product_type' => '2', 'x' => '1' ] );
	T::eq( [ 'pwb-brand' ], array_keys( $f ) );
	T::eq( [ 30, 31 ], $f['pwb-brand']['ids'], 'unknown term dropped' );
	T::false( $f['pwb-brand']['and'] );
	T::true( List_Terms::requested( [ 'pf_pwb-brand' => '30.31' ] )['pwb-brand']['and'], '«.» = all of them' );
	T::eq( [ 11, 12 ], List_Terms::requested( [ 'pf_sub' => [ '11', '12' ] ] )['sub']['ids'], 'no-JS form arrays' );

	$c = List_Terms::clauses( '', List_Terms::requested( [ 'pf_sub' => '11', 'pf_pwb-brand' => '30.31' ] ) );
	T::eq( [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => [ 11 ], 'operator' => 'IN', 'include_children' => true ], $c[0] );
	T::eq( 'AND', $c[1]['operator'] );
	T::false( $c[1]['include_children'] );
	$m = List_Terms::merge( [ [ 'taxonomy' => 'product_cat', 'terms' => [ 10 ] ] ], $c );
	T::eq( 'AND', $m['relation'], 'groups combine with AND' );
	T::eq( [ 'taxonomy' => 'product_cat', 'terms' => [ 10 ] ], $m[0], 'existing condition untouched' );
	T::eq( 'AND', $m[1]['relation'] );
	T::eq( 2, count( $m[1] ) - 1, 'our clauses nested as one group' );
} );

test( 'product filter: sub/branch must sit under the page category or the chosen parents', function () {
	pf_fixture();
	$GLOBALS['wp_queried'] = (object) [ 'term_id' => 10, 'taxonomy' => 'product_cat', 'name' => 'ابزار اندازه گیری' ];
	$f = List_Terms::requested( [ 'pf_sub' => '11,21', 'pf_branch' => '13,15' ] );
	T::eq( [ 11 ], $f['sub']['ids'], 'دریل is not under this category' );
	T::eq( [ 13 ], $f['branch']['ids'], 'branch only under the chosen sub' );

	$GLOBALS['wp_queried'] = null;
	$f = List_Terms::requested( [ 'pf_cat' => '20', 'pf_sub' => '11' ] );
	T::false( isset( $f['sub'] ), 'sub of another main category dropped' );
} );

test( 'product filter: options for main, sub, branch, brand', function () {
	pf_fixture();
	$names = function ( $terms ) { return array_map( function ( $t ) { return $t->name; }, $terms ); };
	$g     = function ( $type, $tax = 'product_cat' ) { return [ 'type' => $type, 'taxonomy' => $tax, 'orderby' => 'name', 'exclude' => [], 'hide_empty' => false ]; };

	T::eq( [ 'ابزار اندازه گیری', 'ابزار برقی' ], $names( Term_Facets::terms( $g( 'cat' ) ) ) );
	T::eq( [ 'فلوک', 'یونیتی', 'هیوکی' ], $names( Term_Facets::terms( $g( 'tax', 'pwb-brand' ) ) ) );

	$GLOBALS['wp_queried'] = (object) [ 'term_id' => 10, 'taxonomy' => 'product_cat' ];
	T::eq( [ 'مولتی متر و کلمپ متر', 'تجهیزات تست برق' ], $names( Term_Facets::terms( $g( 'sub' ) ) ), 'children of the page category' );
	T::eq( [ 'مولتی متر دیجیتال', 'مولتی متر آنالوگ', 'تستر عایق' ], $names( Term_Facets::terms( $g( 'branch' ) ) ), 'all grandchildren' );
	$_GET = [ 'pf_sub' => '11' ];
	List_Terms::reset();
	T::eq( [ 'مولتی متر دیجیتال', 'مولتی متر آنالوگ' ], $names( Term_Facets::terms( $g( 'branch' ) ) ), 'branches of the chosen sub' );

	$GLOBALS['wp_queried'] = null;
	$_GET = [ 'pf_cat' => '20' ];
	List_Terms::reset();
	T::eq( [ 'دریل' ], $names( Term_Facets::terms( $g( 'sub' ) ) ), 'shop: children of the chosen main category' );
} );

test( 'product filter counts: per term, parents include their children', function () {
	pf_fixture();
	$GLOBALS['wp_term_rel'] = [
		(object) [ 'object_id' => 1, 'term_id' => 13 ],
		(object) [ 'object_id' => 2, 'term_id' => 13 ],
		(object) [ 'object_id' => 2, 'term_id' => 11 ],
		(object) [ 'object_id' => 3, 'term_id' => 14 ],
		(object) [ 'object_id' => 4, 'term_id' => 15 ],
	];
	T::eq( [ 11 => 3, 12 => 1, 13 => 2, 14 => 1 ], Term_Facets::count_terms( [ 1, 2, 3, 4 ], 'product_cat', [ 11, 12, 13, 14 ] ), 'product counted once per term' );
	T::eq( [ 11 => 1 ], Term_Facets::count_terms( [ 3 ], 'product_cat', [ 11 ] ) );

	// شمارش هر گروه با همهٔ شرط‌ها جز خودش (و با جستجو)
	$_GET = [ 'pf_sub' => '11', 'pf_pwb-brand' => '30', 'keyword' => 'دیجیتال' ];
	List_Terms::reset();
	$args = Term_Facets::base_args( 'sub' );
	T::eq( 'دیجیتال', $args[ List_Search::VAR ] );
	$flat = wp_json_encode( $args['tax_query'] );
	T::contains( '"taxonomy":"pwb-brand","field":"term_id","terms":[30]', $flat, 'other groups apply' );
	T::not_contains( '"terms":[11]', $flat, 'own group excluded' );
} );

test( 'product filter: request/listing args get the tax conditions (AND with search)', function () {
	pf_fixture();
	$GLOBALS['wp_options']['woocommerce_shop_page_id'] = 5;
	$_GET = [ 'pf_pwb-brand' => '30' ];
	List_Terms::reset();
	$vars = List_Search::request( [ 'product_cat' => 't10' ] );
	T::eq( 1, $vars[ List_Search::MARK ] );
	T::eq( 'product_cat', $vars['tax_query'][0]['taxonomy'], 'page category first' );
	T::eq( 'pwb-brand', $vars['tax_query'][1][0]['taxonomy'], 'nested group' );
	T::eq( 'AND', $vars['tax_query'][1]['relation'] );
	T::eq( 'AND', $vars['tax_query']['relation'] );
	T::false( isset( $vars['tax_query'][1]['taxonomy'] ), 'never a first-level clause' );
	T::eq( [ 'pagename' => 'about' ], List_Search::request( [ 'pagename' => 'about' ] ), 'other pages untouched' );

	$GLOBALS['wp_query'] = (object) [ 'query' => [ List_Search::MARK => 1 ] ];
	$args = List_Search::jet_listing_args( [ 'post_type' => 'product', 'tax_query' => [ [ 'taxonomy' => 'product_cat', 'terms' => [ 10 ] ] ] ] );
	T::eq( 2, count( array_filter( $args['tax_query'], 'is_array' ) ), 'listing keeps its own condition and gets ours' );
	unset( $GLOBALS['wp_query'] );
} );

test( 'product filter config: defaults per design, duplicates and invalid groups dropped', function () {
	pf_fixture();
	$c = Config::from_settings( widget_defaults( new Product_Filter(), [] ) );
	T::eq( [ 'cat', 'sub', 'branch', 'pwb-brand' ], array_column( $c->groups, 'key' ), 'main, sub, branch, brand (auto-detected)' );
	T::eq( 'pf_pwb-brand', $c->groups[3]['param'] );

	$c = Config::from_settings( [ 'groups' => [
		[ 'type' => 'sub' ],
		[ 'type' => 'sub' ],
		[ 'type' => 'tax', 'taxonomy' => 'nope' ],
		[ 'type' => 'tax', 'taxonomy' => 'product_tag', 'logic' => 'and' ],
		[ 'type' => 'branch', 'enabled' => '' ],
	] ] );
	T::eq( [ 'sub', 'product_tag' ], array_column( $c->groups, 'key' ) );
	T::true( $c->groups[1]['and'] );
} );

test( 'product filter widget: markup like the design, states, counts, chips', function () {
	pf_fixture();
	$GLOBALS['wp_queried']      = (object) [ 'term_id' => 10, 'taxonomy' => 'product_cat', 'name' => 'ابزار اندازه گیری' ];
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/product-category/measure/';
	$GLOBALS['wp_term_rel']     = [ (object) [ 'object_id' => 601, 'term_id' => 13 ], (object) [ 'object_id' => 601, 'term_id' => 30 ] ];
	new WP_Post( 601, 'product', [ 'post_title' => 'x' ] );
	new WC_Product( 601, [ 'status' => 'publish' ] );
	$_GET = [ 'pf_sub' => '11', 'orderby' => 'price', 'paged' => '2' ];

	$design = pf_render();
	T::not_contains( 'tk-pf__count', $design, 'design: no counts by default' );
	T::not_contains( 'tk-pf__chip', $design, 'design: no active-filter box by default' );
	T::not_contains( 'value="12"', $design, 'option with no result not shown (default)' );
	T::contains( 'value="11" checked', $design, 'selected option always shown, so it can be unticked' );
	T::contains( '<span class="tk-pf__chevron" aria-hidden="true"><span class="tk-icon tk-pf__chevron-icon"', $design, 'chevron sized via .tk-icon' );

	$html = pf_render( [ 'counts' => 'context', 'chips' => 'yes', 'zero' => 'disable' ] );
	T::contains( '<form class="tk-pf tk-pf--apply-instant" method="get" action="https://shop.test/product-category/measure/"', $html );
	T::contains( 'data-tk-sync="archive" data-tk-sync-replace', $html );
	T::not_contains( 'data-key="cat"', $html, 'main categories hidden inside a category' );
	T::contains( '<section class="tk-pf__group is-open" data-key="sub" data-param="pf_sub" data-logic="or">', $html );
	T::contains( '<span class="tk-pf__title" id="tk-pf-w123-sub-title">دسته های فرعی</span><span class="tk-pf__badge">۱</span>', $html );
	T::contains( '<li class="tk-pf__item tk-pf__item--all"><label class="tk-pf__opt"><input type="checkbox" class="tk-pf__input tk-pf__all">', $html, '«all» not checked when something is selected' );
	T::contains( '<li class="tk-pf__item is-selected" data-name="مولتی متر و کلمپ متر"><label class="tk-pf__opt"><input type="checkbox" class="tk-pf__input" name="pf_sub[]" value="11" checked>', $html );
	T::contains( 'value="12" disabled>', $html, 'no result → disabled' );
	T::contains( '<span class="tk-pf__name">مولتی متر دیجیتال</span><span class="tk-pf__count">۱</span>', $html, 'branch: only under the chosen sub, with count' );
	T::not_contains( 'تستر عایق', $html );
	T::contains( 'data-key="pwb-brand"', $html );
	T::contains( '<button type="button" class="tk-pf__chip" data-param="pf_sub" data-value="11"', $html );
	T::contains( '<button type="button" class="tk-pf__clear">حذف همه</button>', $html );
	T::contains( '<input type="hidden" name="orderby" value="price">', $html, 'other filters kept' );
	T::not_contains( 'name="paged"', $html );
	T::not_contains( 'type="hidden" name="pf_', $html, 'own params are checkboxes' );

	// گزینهٔ بی‌نتیجه پنهان، شمارش خاموش، «نمایش بیشتر»، جستجوی داخل بخش
	$html = pf_render( [ 'zero' => 'hide', 'counts' => 'context' ] );
	T::not_contains( 'value="12"', $html );
	T::not_contains( 'tk-pf__count', pf_render( [ 'counts' => 'none' ] ) );
	$_GET = [];
	$html = pf_render( [ 'groups' => [ [ 'type' => 'tax', 'taxonomy' => 'pwb-brand', 'limit' => 1, 'hide_empty' => '' ] ], 'counts' => 'total', 'zero' => 'show' ] );
	T::contains( 'tk-pf__item is-extra', $html );
	T::contains( 'نمایش بیشتر <span class="tk-pf__more-count">(۲)</span>', $html );
	T::not_contains( 'tk-pf__chips', $html, 'chips off by default' );
	T::contains( '<li class="tk-pf__item tk-pf__item--all is-selected"', $html, '«all» checked with no selection' );
} );

test( 'product filter: request phase knows the page category; menu order keeps terms without order', function () {
	pf_fixture();
	$GLOBALS['wp_queried'] = null;
	$GLOBALS['wp_options']['woocommerce_shop_page_id'] = 5;
	$_GET = [ 'pf_sub' => '21' ];
	List_Terms::reset();
	$vars = List_Search::request( [ 'product_cat' => 'parent/t10' ] );
	T::false( isset( $vars['tax_query'] ), 'دریل is not under the page category → dropped before the query runs' );

	$GLOBALS['wp_term_meta'][12]['order'] = '-1';
	$names = array_map( function ( $t ) { return $t->name; }, Term_Facets::terms( [ 'type' => 'sub', 'taxonomy' => 'product_cat', 'orderby' => 'menu', 'exclude' => [], 'hide_empty' => false ] ) );
	T::eq( [ 'تجهیزات تست برق', 'مولتی متر و کلمپ متر' ], $names, 'drag-and-drop order first; terms without order are kept' );
	unset( $GLOBALS['wp_term_meta'][12] );
} );

test( 'product filter: the page category stays the first condition (title, breadcrumb, template)', function () {
	pf_fixture();
	$GLOBALS['wp_options']['woocommerce_shop_page_id'] = 5;
	$_GET = [ 'pf_sub' => '11' ];
	List_Terms::reset();
	$vars = List_Search::request( [ 'product_cat' => 't10' ] );
	T::eq( [ 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => [ 't10' ], 'include_children' => true ], $vars['tax_query'][0], 'page category first' );
	T::eq( [ 11 ], $vars['tax_query'][1][0]['terms'], 'our filter after it, nested' );
} );


test( 'product filter: WooCommerce «Uncategorized» never listed', function () {
	pf_fixture();
	$GLOBALS['wp_options']['default_product_cat'] = 20;
	$names = array_map( function ( $t ) { return $t->name; }, Term_Facets::terms( [ 'type' => 'cat', 'taxonomy' => 'product_cat', 'orderby' => 'name', 'exclude' => [], 'hide_empty' => false ] ) );
	T::eq( [ 'ابزار اندازه گیری' ], $names );
} );
