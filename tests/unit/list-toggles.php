<?php
use Tekto_Core\Integrations\List_Flags;
use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Integrations\Term_Facets;
use Tekto_Core\Widgets\List_Toggles\Config;
use Tekto_Core\Widgets\List_Toggles\List_Toggles;

/** کلاس حمل «ارسال رایگان» (50)، برچسب «پرفروش» (60)، برند فلوک (30) */
function lt_fixture( int $found = 120 ): void {
	$GLOBALS['wp_object_taxonomies']['product'] = [ 'product_cat', 'product_tag', 'pwb-brand', 'product_type', 'product_visibility', 'product_shipping_class' ];
	$t = function ( $id, $name, $tax, $slug ) {
		$GLOBALS['wp_term_data'][ $id ] = (object) [ 'term_id' => $id, 'name' => $name, 'parent' => 0, 'taxonomy' => $tax, 'count' => 3, 'slug' => $slug ];
	};
	$t( 50, 'ارسال رایگان', 'product_shipping_class', 'free-shipping' );
	$t( 51, 'سنگین', 'product_shipping_class', 'heavy' );
	$t( 60, 'پرفروش', 'product_tag', 'best' );
	$t( 30, 'فلوک', 'pwb-brand', 'fluke' );
	$GLOBALS['wp_query'] = (object) [ 'max_num_pages' => 10, 'found_posts' => $found ];
	List_Terms::reset();
}

function lt_render( array $settings = [], bool $editor = false ): string {
	List_Terms::reset();
	$w = new List_Toggles();
	$w->settings = widget_defaults( new List_Toggles(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'list toggles controls: balanced, unique, match fixture', function () {
	lt_fixture();
	check_controls( new List_Toggles(), 'list-toggles-controls.txt', [] );
} );

test( 'toggle params: stock / sale / featured are switches (only «1»), shipping class is a term filter', function () {
	lt_fixture();
	$f = List_Terms::requested( [ 'pf_stock' => '1', 'pf_sale' => '0', 'pf_featured' => 'yes', 'pf_ship' => '50' ] );
	T::eq( [ 'stock', 'ship' ], array_keys( $f ) );
	T::eq( [ 50 ], $f['ship']['ids'] );
	T::eq( 'product_shipping_class', $f['ship']['taxonomy'] );

	$c = List_Terms::clauses( '', List_Terms::requested( [ 'pf_stock' => '1', 'pf_featured' => '1' ] ) );
	T::eq( [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'outofstock' ], 'operator' => 'NOT IN' ], $c[0], 'in stock = not in the «outofstock» visibility term (indexed, kept by WooCommerce)' );
	T::eq( [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'featured' ], 'operator' => 'IN' ], $c[1] );
	T::eq( 2, count( $c ), 'sale is not a tax clause' );
} );

test( 'toggles join every other condition with AND, on every path (main query, JetEngine args, filter counts, price bounds)', function () {
	lt_fixture();
	$_GET = [ 'pf_stock' => '1', 'pf_sale' => '1', 'pf_ship' => '50', 'keyword' => 'x', 'min_price' => '1000' ];
	$args = List_Search::apply_args( [ 'post_type' => 'product' ] );
	T::eq( 1, $args[ List_Terms::SALE_VAR ] );
	T::eq( 'x', $args[ List_Search::VAR ] );
	$group = $args['tax_query'][0];
	T::eq( 'NOT IN', $group[0]['operator'] );
	T::eq( 'product_shipping_class', $group[1]['taxonomy'] );
	T::true( List_Search::has_conditions() );

	$q = psr_query( [ 'post_type' => 'product' ], true );
	List_Search::apply_all( $q );
	T::eq( 1, $q->get( List_Terms::SALE_VAR ) );

	$base = Term_Facets::base_args( 'pwb-brand' );
	T::eq( 1, $base[ List_Terms::SALE_VAR ], 'brand counts respect «on sale»' );
	T::contains( 'outofstock', wp_json_encode( $base['tax_query'] ), 'and «in stock»' );
} );

test( 'on-sale SQL: product IDs from WooCommerce (parents of variations included); none on sale = nothing', function () {
	$GLOBALS['wc_on_sale'] = [ 801, 805, 0 ];
	$w = List_Flags::where( ' AND 1=1', psr_query( [ List_Terms::SALE_VAR => 1 ], false ) );
	T::eq( ' AND 1=1 AND wp_posts.ID IN (801,805)', $w );
	T::eq( ' AND 1=1', List_Flags::where( ' AND 1=1', psr_query( [], false ) ), 'other queries untouched' );
	$GLOBALS['wc_on_sale'] = [];
	T::contains( 'AND 1=0', List_Flags::where( '', psr_query( [ List_Terms::SALE_VAR => 1 ], false ) ) );
} );

test( 'free shipping toggle finds the «free shipping» class by itself; chosen term wins; missing = admin hint', function () {
	lt_fixture();
	T::eq( [ 'ship', 50 ], Config::term( '' ), 'auto: shipping class named «ارسال رایگان» / free' );
	T::eq( [ 'product_tag', 60 ], Config::term( 'product_tag:60' ) );
	T::eq( null, Config::term( 'product_tag:999' ) );
	T::eq( null, Config::term( 'bogus:60' ) );
	T::contains( 'کلاس حمل', implode( ' ', Config::term_options() ) );

	unset( $GLOBALS['wp_term_data'][50] );
	$c = Config::from_settings( [] );
	T::eq( [ 'stock' ], array_column( $c->toggles, 'key' ) );
	T::eq( [ 'ارسال رایگان' ], $c->missing );
	T::contains( 'tk-lt-why', lt_render( [], true ), 'editor explains why it is hidden' );
	T::not_contains( 'tk-lt-why', lt_render(), 'visitors see nothing' );
} );

test( 'list toggles markup: like the design, real switches, synced, count of the list', function () {
	lt_fixture();
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	$_GET = [ 'pf_stock' => '1', 'orderby' => 'price', 'paged' => '3' ];
	$html = lt_render();
	T::contains( '<form class="tk-lt tk-lt--count-end tk-lt--switch-after" method="get" action="https://shop.test/shop/"', $html );
	T::contains( 'data-tk-sync="archive" data-tk-sync-replace', $html );
	T::contains( '<label class="tk-lt__toggle" data-key="free"><span class="tk-lt__label">ارسال رایگان</span><input type="checkbox" class="tk-lt__input" role="switch" name="pf_ship" value="50" data-param="pf_ship"><span class="tk-lt__switch" aria-hidden="true"><span class="tk-lt__knob"><svg class="tk-lt__tick"', $html );
	T::contains( '<label class="tk-lt__toggle is-on" data-key="stock"><span class="tk-lt__label">کالاهای موجود</span><input type="checkbox" class="tk-lt__input" role="switch" name="pf_stock" value="1" data-param="pf_stock" checked>', $html );
	T::contains( '<span class="tk-lt__divider" aria-hidden="true"></span><p class="tk-lt__count" role="status" aria-live="polite"><strong class="tk-lt__num">۱۲۰</strong> <span class="tk-lt__text">کالا یافت شد</span></p>', $html );
	T::contains( '<input type="hidden" name="orderby" value="price">', $html );
	T::not_contains( 'name="paged"', $html );
	T::not_contains( 'type="hidden" name="pf_stock"', $html, 'own params come from the switches' );

	$GLOBALS['wp_query'] = (object) [ 'max_num_pages' => 0, 'found_posts' => 0 ];
	T::contains( '<span class="tk-lt__text">کالایی یافت نشد</span>', lt_render() );
	$GLOBALS['wp_query'] = (object) [ 'max_num_pages' => 1, 'found_posts' => 1250 ];
	T::contains( '<strong class="tk-lt__num">1,250</strong>', lt_render( [ 'persian_digits' => '' ] ) );

	$html = lt_render( [ 'toggles' => [ [ '_id' => 's', 'type' => 'sale', 'label' => '' ] ], 'show_count' => '', 'switch_side' => 'before' ] );
	T::contains( 'tk-lt--switch-before', $html );
	T::contains( '<span class="tk-lt__label">تخفیف‌دار</span>', $html, 'label from the type' );
	T::not_contains( 'tk-lt__count', $html );
} );

test( 'product filter no-JS form keeps the switches', function () {
	lt_fixture();
	$kept = \Tekto_Core\Widgets\Product_Filter\Renderer::kept( [ 'pf_stock' => '1', 'pf_ship' => '50', 'pf_sub' => '11', 'orderby' => 'x' ] );
	T::eq( [ 'pf_stock' => '1', 'pf_ship' => '50', 'orderby' => 'x' ], $kept );
} );
