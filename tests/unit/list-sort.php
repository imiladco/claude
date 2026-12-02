<?php
use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Sort as Sort;
use Tekto_Core\Widgets\List_Sort\Config;
use Tekto_Core\Widgets\List_Sort\List_Sort;

function so_render( array $settings = [], bool $editor = false ): string {
	$w = new List_Sort();
	$w->settings = widget_defaults( new List_Sort(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'list sort controls: balanced, unique, match fixture', function () {
	check_controls( new List_Sort(), 'list-sort-controls.txt', [] );
} );

test( 'sort param: WooCommerce «orderby», only known values; current = request › relevance while searching › store default', function () {
	T::eq( 'price-desc', Sort::requested( [ 'orderby' => 'price-desc' ] ) );
	T::eq( '', Sort::requested( [ 'orderby' => 'post_title; DROP' ] ) );
	T::eq( 'date', Sort::requested( [ 'orderby' => [ 'date' ] ] ) );
	T::eq( 'menu_order', Sort::current() );
	$GLOBALS['wp_options']['woocommerce_default_catalog_orderby'] = 'date';
	T::eq( 'date', Sort::current(), 'store default' );
	$_GET = [ 'keyword' => 'x' ];
	T::eq( 'relevance', Sort::current() );
	$_GET = [ 'keyword' => 'x', 'orderby' => 'price' ];
	T::eq( 'price', Sort::current() );
} );

test( 'sort SQL: other copies of the list get WooCommerce\'s own ordering (indexed lookup table); main shop query left to WooCommerce', function () {
	$c = Sort::clauses( [ 'join' => '', 'orderby' => 'x' ], psr_query( [ Sort::VAR => 'price' ], false ) );
	T::contains( 'LEFT JOIN wp_wc_product_meta_lookup tk_sort_lookup ON wp_posts.ID = tk_sort_lookup.product_id', $c['join'] );
	T::eq( 'tk_sort_lookup.min_price ASC, wp_posts.ID ASC', $c['orderby'] );
	T::eq( 'tk_sort_lookup.max_price DESC, wp_posts.ID DESC', Sort::clauses( [ 'join' => '', 'orderby' => '' ], psr_query( [ Sort::VAR => 'price-desc' ], false ) )['orderby'] );
	T::contains( 'total_sales DESC', Sort::clauses( [ 'join' => '', 'orderby' => '' ], psr_query( [ Sort::VAR => 'popularity' ], false ) )['orderby'] );
	T::contains( 'average_rating DESC, tk_sort_lookup.rating_count DESC', Sort::clauses( [ 'join' => '', 'orderby' => '' ], psr_query( [ Sort::VAR => 'rating' ], false ) )['orderby'] );
	$d = Sort::clauses( [ 'join' => '', 'orderby' => '' ], psr_query( [ Sort::VAR => 'date' ], false ) );
	T::eq( [ '', 'wp_posts.post_date DESC, wp_posts.ID DESC' ], [ $d['join'], $d['orderby'] ], 'no join needed' );

	$main = psr_query( [ Sort::VAR => 'price', 'wc_query' => 'product_query' ], true );
	T::eq( [ 'join' => '', 'orderby' => 'x' ], Sort::clauses( [ 'join' => '', 'orderby' => 'x' ], $main ) );
	T::eq( [ 'join' => '', 'orderby' => 'x' ], Sort::clauses( [ 'join' => '', 'orderby' => 'x' ], psr_query( [], false ) ), 'other queries untouched' );
} );

test( 'sort travels with every other condition (JetEngine args, main query); sort alone is enough to sync the list', function () {
	$_GET = [ 'orderby' => 'price', 'pf_stock' => '1' ];
	\Tekto_Core\Integrations\List_Terms::reset();
	$args = List_Search::apply_args( [ 'post_type' => 'product' ] );
	T::eq( 'price', $args[ Sort::VAR ] );
	$_GET = [ 'orderby' => 'popularity' ];
	T::true( List_Search::has_conditions() );
	$q = psr_query( [ 'post_type' => 'product' ], true );
	List_Search::apply_all( $q );
	T::eq( 'popularity', $q->get( Sort::VAR ) );
} );

test( 'list sort markup: like the design, accessible listbox, links work without JavaScript, filters kept', function () {
	$GLOBALS['wp_options']['woocommerce_default_catalog_orderby'] = 'date';
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	$_GET = [ 'orderby' => 'price', 'pf_stock' => '1' ];
	$html = so_render();
	T::contains( '<div class="tk-so tk-so--dropdown tk-so--m-sheet tk-so--marker-auto has-check" data-tk-so=', $html );
	T::contains( 'data-tk-sync="archive" data-tk-sync-replace', $html );
	T::contains( '<button type="button" class="tk-so__trigger" aria-haspopup="listbox" aria-expanded="false" aria-controls="tk-so-w123-panel"><span class="tk-icon tk-so__icon is-design" aria-hidden="true">', $html );
	T::contains( 'class="tk-sort-up"', $html );
	T::contains( '<span class="tk-so__label">مرتب سازی :</span><span class="tk-so__value"><span class="tk-so__value-text">ارزان ترین</span></span>', $html );
	T::contains( '<ul class="tk-so__list" id="tk-so-w123-list" role="listbox" aria-label="مرتب‌سازی بر اساس" tabindex="-1">', $html );
	T::contains( '<li class="tk-so__option is-active" id="tk-so-w123-price" role="option" aria-selected="true" data-sort="price" style="--i:3"><a class="tk-so__link" href="https://shop.test/shop/?pf_stock=1&amp;orderby=price"', $html );
	T::contains( 'data-sort="date" style="--i:0"><a class="tk-so__link" href="https://shop.test/shop/?pf_stock=1" tabindex="-1" rel="nofollow">جدید ترین</a>', $html, 'store default = clean URL' );
	T::contains( '<span class="tk-so__title">مرتب‌سازی بر اساس</span>', $html );
	T::not_contains( 'tk-so-why', $html );

	// جستجو: «مرتبط‌ترین» اول و فعال
	$_GET = [ 'keyword' => 'فلوک' ];
	$html = so_render();
	T::contains( 'data-sort="relevance" style="--i:0"', $html );
	T::contains( '<span class="tk-so__value-text">مرتبط‌ترین</span>', $html );

	$_GET = [];
	$html = so_render( [ 'mode' => 'inline', 'icon_type' => 'none' ] );
	T::contains( 'tk-so--inline', $html );
	T::not_contains( 'tk-so__trigger', $html );
	T::contains( '<span class="tk-so__lead"><span class="tk-so__label">مرتب سازی :</span></span>', $html );
} );

test( 'store default not among the options: admin hint (label would not match the list)', function () {
	$GLOBALS['wp_options']['woocommerce_default_catalog_orderby'] = 'menu_order';
	$_GET = [];
	T::contains( 'tk-so-why', so_render( [], true ) );
	T::contains( '<span class="tk-so__value-text">پیش‌فرض فروشگاه</span>', so_render() );
	T::not_contains( 'tk-so-why', so_render(), 'visitors never see it' );
} );
