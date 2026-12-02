<?php
use Tekto_Core\Products\Product_State;
use Tekto_Core\Widgets\Product_Specs\Product_Specs;

/**
 * پریز (980): برند اشنایدر (pwb-brand)، ولتاژ (pa_voltage: ۲۲۰)، جنس (سفارشی)،
 * ویژگی پنهان، و رنگ گونه‌ساز (pa_color: قرمز/آبی).
 */
function sp_fixture(): void {
	$GLOBALS['wp_object_taxonomies']['product'] = [ 'product_cat', 'pwb-brand', 'pa_color', 'pa_voltage' ];
	$t = function ( $id, $name, $slug, $tax ) {
		$GLOBALS['wp_term_data'][ $id ] = (object) [ 'term_id' => $id, 'name' => $name, 'slug' => $slug, 'taxonomy' => $tax, 'parent' => 0, 'count' => 1 ];
	};
	$t( 81, 'اشنایدر الکتریک', 'schneider', 'pwb-brand' );
	$t( 82, '۲۲۰ ولت', '220v', 'pa_voltage' );
	$t( 83, 'قرمز', 'red', 'pa_color' );
	$t( 84, 'آبی', 'blue', 'pa_color' );
	$GLOBALS['wp_post_terms'][980] = [ 'pwb-brand' => [ 81 ], 'pa_voltage' => [ 82 ], 'pa_color' => [ 83, 84 ] ];
	$GLOBALS['wc_attr_labels'] = [ 'pa_voltage' => 'ولتاژ', 'pa_color' => 'رنگ', 'material' => 'جنس', 'secret' => 'کد انبار' ];
	new WP_Post( 980, 'product', [ 'post_title' => 'پریز' ] );
	new WC_Product( 980, [
		'type'  => 'simple',
		'name'  => 'پریز',
		'sku'   => 'SCH-1',
		'attrs' => [
			'pa_voltage' => new WC_Product_Attribute( [ 'name' => 'pa_voltage', 'taxonomy' => true ] ),
			'material'   => new WC_Product_Attribute( [ 'name' => 'material', 'options' => [ 'پلی‌کربنات', 'مس' ] ] ),
			'secret'     => new WC_Product_Attribute( [ 'name' => 'secret', 'options' => [ 'x' ], 'visible' => false ] ),
			'pa_color'   => new WC_Product_Attribute( [ 'name' => 'pa_color', 'taxonomy' => true, 'variation' => true ] ),
		],
	] );
	Product_State::reset();
}

function sp_render( array $settings = [], bool $editor = false ): string {
	$w = new Product_Specs();
	$w->settings = widget_defaults( new Product_Specs(), [ 'product_source' => 'manual', 'product_id' => '980' ] + $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'product specs controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Specs(), 'product-specs-controls.txt', [] );
} );

test( 'product specs: brand first, then visible attributes in product order; hidden ones skipped; variation attribute with all values + data for live sync', function () {
	sp_fixture();
	$html = sp_render();
	T::contains( '<div class="tk-sp" data-tk-sp=', $html );
	T::contains( '<dl class="tk-sp__list" id="tk-sp-w123"><div class="tk-sp__row" data-key="brand"><dt class="tk-sp__label">برند</dt><dd class="tk-sp__value" data-all="اشنایدر الکتریک">اشنایدر الکتریک</dd></div>', $html );
	T::contains( '<dt class="tk-sp__label">ولتاژ</dt><dd class="tk-sp__value" data-all="۲۲۰ ولت">۲۲۰ ولت</dd>', $html );
	T::contains( '<dt class="tk-sp__label">جنس</dt><dd class="tk-sp__value" data-all="پلی‌کربنات، مس">پلی‌کربنات، مس</dd>', $html );
	T::not_contains( 'کد انبار', $html, 'not «visible on the product page»' );
	T::contains( 'data-attr="attribute_pa_color" data-options="{&quot;red&quot;:&quot;قرمز&quot;', $html );
	T::contains( '>قرمز، آبی</dd>', $html );
	T::true( strpos( $html, 'برند' ) < strpos( $html, 'ولتاژ' ) && strpos( $html, 'ولتاژ' ) < strpos( $html, 'جنس' ) );
} );

test( 'product specs options: SKU, links, custom rows, exclusions, limit with «show all»', function () {
	sp_fixture();
	$html = sp_render( [ 'show_sku' => 'yes', 'links' => 'yes', 'exclude' => [ 'pa_voltage' ], 'variation_attrs' => '', 'custom_rows' => [ [ 'label' => 'گارانتی', 'value' => '۱۸ ماه' ], [ 'label' => 'خالی', 'value' => '' ] ], 'custom_at' => 'before', 'glue' => ' / ', 'only_visible' => '' ] );
	T::contains( 'data-key="sku" data-live="sku"><dt class="tk-sp__label">کد محصول</dt><dd class="tk-sp__value" data-all="SCH-1">SCH-1</dd>', $html );
	T::contains( '<a class="tk-sp__link" href="https://shop.test/product-category/81/">اشنایدر الکتریک</a>', $html );
	T::not_contains( 'ولتاژ', $html );
	T::not_contains( 'data-attr=', $html, 'variation attributes off' );
	T::contains( 'کد انبار', $html, '«only visible» off' );
	T::true( strpos( $html, 'گارانتی' ) < strpos( $html, 'برند' ), 'custom rows first' );
	T::not_contains( '>خالی<', $html, 'empty custom row skipped' );
	T::contains( 'پلی‌کربنات / مس', $html );

	$html = sp_render( [ 'limit' => 2 ] );
	T::contains( '<div class="tk-sp is-collapsed"', $html );
	T::eq( 2, substr_count( $html, 'class="tk-sp__row is-extra"' ) );
	T::contains( '<button type="button" class="tk-sp__more" aria-expanded="false" aria-controls="tk-sp-w123" data-more="مشاهده همه مشخصات" data-less="بستن">', $html );
} );

test( 'product specs: nothing to show = nothing (sample rows in the editor)', function () {
	new WC_Product( 985, [ 'name' => 'ساده' ] );
	T::eq( '', sp_render( [ 'product_id' => '985', 'show_brand' => '' ] ) );
	T::eq( 5, substr_count( sp_render( [ 'product_id' => '985', 'show_brand' => '' ], true ), 'اشنایدر الکتریک</dd>' ) );
} );
