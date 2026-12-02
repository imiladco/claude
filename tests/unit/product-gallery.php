<?php
use Tekto_Core\Products\Product_State;
use Tekto_Core\Widgets\Product_Gallery\Product_Gallery;

/**
 * سیم متغیر (900): تصویر ۱۰، گالری ۱۱ و ۱۲؛ گونه‌ها: قرمز (901، تصویر ۲۰،
 * تخفیف تا یک روز دیگر)، آبی (902، تصویر ۱۱)، سبز (903، ناموجود).
 */
function pg_fixture(): void {
	$GLOBALS['wp_term_data'][70] = (object) [ 'term_id' => 70, 'name' => 'قرمز', 'slug' => 'red', 'taxonomy' => 'pa_color', 'parent' => 0, 'count' => 1 ];
	$GLOBALS['wp_term_data'][71] = (object) [ 'term_id' => 71, 'name' => 'آبی', 'slug' => 'blue', 'taxonomy' => 'pa_color', 'parent' => 0, 'count' => 1 ];
	$GLOBALS['wp_term_meta'][70]['tk_swatch_color'] = '#e11d2e';
	$GLOBALS['wc_attr_labels']['pa_color'] = 'رنگ';
	new WC_Product( 900, [ 'type' => 'variable', 'name' => 'سیم افشان', 'image_id' => 10, 'gallery' => [ 11, 12 ], 'children' => [ 901, 902, 903 ], 'attrs' => [ 'pa_color' => [ 'red', 'blue', 'green' ], 'Size' => [ '1.5', '2.5' ] ], 'defaults' => [ 'pa_color' => 'blue' ] ] );
	new WC_Product( 901, [ 'type' => 'variation', 'parent' => 900, 'price' => '90000', 'regular' => '100000', 'sale' => '90000', 'sale_to' => time() + DAY_IN_SECONDS, 'image_id' => 20, 'attrs' => [ 'pa_color' => 'red', 'size' => '' ], 'stock_qty' => 4, 'max_qty' => 4 ] );
	new WC_Product( 902, [ 'type' => 'variation', 'parent' => 900, 'price' => '120000', 'regular' => '120000', 'image_id' => 11, 'attrs' => [ 'pa_color' => 'blue', 'size' => '2.5' ] ] );
	new WC_Product( 903, [ 'type' => 'variation', 'parent' => 900, 'price' => '80000', 'regular' => '80000', 'in_stock' => false, 'attrs' => [ 'pa_color' => 'green', 'size' => '1.5' ] ] );
	$GLOBALS['wc_tax_rate'] = 0;
	Product_State::reset();
}

function pg_render( array $settings = [], bool $editor = false ): string {
	Product_State::reset();
	$w = new Product_Gallery();
	$w->settings = widget_defaults( new Product_Gallery(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'product gallery controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Gallery(), 'product-gallery-controls.txt', [] );
} );

test( 'product state: attributes (labels, swatches), defaults, every variation with price, stock, image and sale end', function () {
	pg_fixture();
	$d = Product_State::data( wc_get_product( 900 ) );
	T::eq( 'variable', $d['type'] );
	T::eq( 'attribute_pa_color', $d['attributes'][0]['name'] );
	T::eq( 'رنگ', $d['attributes'][0]['label'] );
	T::eq( [ 'value' => 'red', 'label' => 'قرمز', 'color' => '#e11d2e' ], $d['attributes'][0]['options'][0] );
	T::eq( 'green', $d['attributes'][0]['options'][2]['label'], 'term missing: the value itself' );
	T::eq( 'attribute_size', $d['attributes'][1]['name'], 'custom attribute' );
	T::eq( [ 'attribute_pa_color' => 'blue' ], (array) $d['defaults'] );

	$red = $d['variations'][0];
	T::eq( [ 901, 90000.0, 100000.0, true, 4, 4 ], [ $red['id'], $red['price'], $red['regular'], $red['in_stock'], $red['stock'], $red['max'] ] );
	T::eq( [ 'attribute_pa_color' => 'red', 'attribute_size' => '' ], (array) $red['attributes'], '«any size» stays empty' );
	T::true( $red['sale_end'] > time() );
	T::eq( 20, $red['image']['id'] );
	T::contains( 'img-20-woocommerce_single', $red['image']['src'] );
	T::false( $d['variations'][2]['in_stock'] );
	T::eq( [ 80000.0, 120000.0 ], [ $d['base']['price'], $d['base']['price_max'] ], 'base = price range' );
	T::true( $d['expires'] > time(), 'cache never outlives a sale end' );
} );

test( 'product state script: once per product per request, JSON safe inside <script>', function () {
	pg_fixture();
	$GLOBALS['wc_products'][900]->name = 'سیم </script><b>';
	$s = Product_State::script( wc_get_product( 900 ) );
	T::contains( '<script type="application/json" class="tk-product-data" data-product="900">', $s );
	T::not_contains( '</script><b>', substr( $s, 0, -9 ), 'tags hex-escaped' );
	T::eq( '', Product_State::script( wc_get_product( 900 ) ), 'second time: nothing' );
	T::false( Product_State::is_page_product( 900 ), 'not this product\'s page' );
	T::true( Product_State::is_page_product( 900, true ), 'editor' );
} );

test( 'product gallery markup: main image + thumbs + dots + arrows, lazy after the first, variation sync data', function () {
	pg_fixture();
	$GLOBALS['wp_query_vars'] = [];
	$html = pg_render( [ 'product_source' => 'manual', 'product_id' => '900' ] );
	T::contains( '<div class="tk-gl tk-gl--slide" data-tk-gl=', $html );
	T::contains( '&quot;product&quot;:900', $html );
	T::contains( '<div class="tk-gl__stage" id="tk-gl-w123" role="region" aria-roledescription="اسلایدر" aria-label="تصاویر محصول" tabindex="0">', $html );
	T::eq( 3, substr_count( $html, 'class="tk-gl__slide' ), 'featured + gallery' );
	T::contains( '<figure class="tk-gl__slide is-active" data-id="10" role="group" aria-roledescription="تصویر" aria-label="۱ از ۳">', $html );
	T::contains( 'logo-10-woocommerce_single.png" class="tk-gl__img" alt="سیم افشان" loading="eager"', $html );
	T::contains( 'logo-11-woocommerce_single.png" class="tk-gl__img" alt="سیم افشان" loading="lazy"', $html );
	T::contains( 'tk-gl__arrow tk-gl__arrow--prev', $html );
	T::eq( 3, substr_count( $html, '<button type="button" class="tk-gl__dot' ) );
	T::contains( '<button type="button" class="tk-gl__thumb is-active" data-index="0" aria-label="تصویر ۱" aria-current="true"><img src="https://shop.test/logo-10-woocommerce_gallery_thumbnail.png"', $html );
	T::not_contains( 'tk-product-data', $html, 'not this product\'s own page: no shared data' );

	$html = pg_render( [ 'product_source' => 'manual', 'product_id' => '900', 'variation_images' => 'yes' ] );
	T::eq( 4, substr_count( $html, 'class="tk-gl__slide' ), 'variation image 20 added; 11 not repeated' );
	T::contains( 'tk-product-data', pg_render( [ 'product_source' => 'manual', 'product_id' => '900' ], true ), 'editor: shared data printed' );
} );

test( 'product gallery: no images = placeholder; no product = nothing (sample in the editor)', function () {
	new WC_Product( 950, [ 'name' => 'بی‌تصویر' ] );
	$html = pg_render( [ 'product_source' => 'manual', 'product_id' => '950' ] );
	T::contains( 'tk-gl tk-gl--slide is-single', $html );
	T::contains( 'placeholder.png', $html );
	T::eq( '', pg_render( [ 'product_source' => 'manual', 'product_id' => '999' ] ) );
	T::eq( 4, substr_count( pg_render( [ 'product_source' => 'manual', 'product_id' => '999' ], true ), 'class="tk-gl__slide' ) );
} );
