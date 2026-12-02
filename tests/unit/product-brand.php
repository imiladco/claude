<?php
use Tekto_Core\Widgets\Product_Brand\Product_Brand;

/** سیم (990): برند اشنایدر (product_brand، لوگو ۵۵)، دسته‌ها: سیم و کابل (12) › سیم افشان (13) */
function pbr_fixture(): void {
	$t = function ( $id, $name, $tax, $parent = 0 ) {
		$GLOBALS['wp_term_data'][ $id ] = (object) [ 'term_id' => $id, 'name' => $name, 'slug' => 's' . $id, 'taxonomy' => $tax, 'parent' => $parent, 'count' => 1 ];
	};
	$t( 91, 'اشنایدر الکتریک', 'product_brand' );
	$t( 12, 'سیم و کابل', 'product_cat' );
	$t( 13, 'سیم افشان', 'product_cat', 12 );
	$GLOBALS['wp_term_meta'][91]['thumbnail_id'] = 55;
	$GLOBALS['wp_post_terms'][990] = [ 'product_brand' => [ 91 ], 'product_cat' => [ 12, 13 ] ];
	new WC_Product( 990, [ 'name' => 'سیم افشان ۱.۵' ] );
}

function pbr_render( array $settings = [], bool $editor = false ): string {
	$w = new Product_Brand();
	$w->settings = widget_defaults( new Product_Brand(), [ 'product_source' => 'manual', 'product_id' => '990' ] + $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'product brand controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Brand(), 'product-brand-controls.txt', [] );
} );

test( 'product brand: logo + «برند {name}» → brand page, chevron, deepest category → category page', function () {
	pbr_fixture();
	$html = pbr_render();
	T::contains( '<div class="tk-pb"><a class="tk-pb__logo" href="https://shop.test/product-category/91/" tabindex="-1" aria-hidden="true"><img src="https://shop.test/logo-55-medium.png" class="tk-pb__img" alt="اشنایدر الکتریک"', $html );
	T::contains( '<a class="tk-pb__brand" href="https://shop.test/product-category/91/"><span class="tk-pb__prefix">برند</span> <span class="tk-pb__name">اشنایدر الکتریک</span></a><span class="tk-pb__sep" aria-hidden="true"><svg', $html );
	T::contains( '<a class="tk-pb__cat" href="https://shop.test/product-category/13/">سیم افشان</a>', $html, 'final (deepest) category' );
	T::contains( '>سیم و کابل</a>', pbr_render( [ 'category_mode' => 'parent' ] ) );
} );

test( 'product brand: brand link off = plain text (nothing happens on click); no category; no brand', function () {
	pbr_fixture();
	$html = pbr_render( [ 'brand_link' => 'none', 'show_category' => '' ] );
	T::contains( '<span class="tk-pb__logo"><img', $html );
	T::contains( '<span class="tk-pb__brand"><span class="tk-pb__prefix">برند</span>', $html );
	T::not_contains( '<a ', $html );
	T::not_contains( 'tk-pb__cat', $html );

	unset( $GLOBALS['wp_post_terms'][990]['product_brand'] );
	$html = pbr_render();
	T::not_contains( 'tk-pb__brand', $html );
	T::not_contains( 'tk-pb__sep', $html, 'no chevron without a brand' );
	T::contains( '>سیم افشان</a>', $html, 'category only' );
	T::eq( '', pbr_render( [ 'no_brand' => 'hide' ] ) );
	T::contains( 'tk-pb__sample', pbr_render( [ 'no_brand' => 'hide' ], true ), 'editor sample' );
} );
