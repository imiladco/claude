<?php
use Tekto_Core\Products\Product_State;
use Tekto_Core\Products\Visual_Attributes;
use Tekto_Core\Widgets\Product_Variations\Product_Variations;
use Tekto_Core\Widgets\Product_Variations\Renderer;

function pv_render( array $settings = [], bool $editor = false ): string {
	Product_State::reset();
	$w = new Product_Variations();
	$w->settings = widget_defaults( new Product_Variations(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'product variations controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Variations(), 'product-variations-controls.txt', [] );
} );

test( 'product variations: colour attribute → swatches with hex, others → buttons; default selected; Persian digits', function () {
	pg_fixture();
	$GLOBALS['wp_query_vars'] = [];
	$_GET = [];
	$html = pv_render( [ 'product_source' => 'manual', 'product_id' => '900' ], true );
	T::contains( '<div class="tk-pv" data-tk-pv=', $html );
	T::contains( 'tk-pv__attr tk-pv__attr--color" data-attr="attribute_pa_color"', $html );
	T::contains( 'tk-pv__attr tk-pv__attr--button" data-attr="attribute_size"', $html );
	T::contains( 'style="--tk-pv-swatch:#e11d2e"', $html );
	T::contains( 'is-selected is-blank" role="radio" aria-checked="true" tabindex="0" data-value="blue"', $html );
	T::contains( 'data-value="1.5" data-label="۱.۵"', $html );
	T::contains( '<span class="tk-pv__label" id="tk-pv-', $html );
	T::contains( '<span class="tk-pv__value" aria-live="polite">آبی</span>', $html );
	T::contains( '<span class="tk-pv__value is-empty" aria-live="polite">انتخاب کنید</span>', $html );
	T::contains( 'class="tk-pv__reset">پاک کردن انتخاب', $html );
	T::contains( 'class="tk-product-data" data-product="900"', $html );
} );

test( 'product variations: URL selection wins; style forced to buttons; reset hidden without selection', function () {
	pg_fixture();
	$_GET = [ 'attribute_pa_color' => 'green', 'attribute_size' => 'nope' ];
	$html = pv_render( [ 'product_source' => 'manual', 'product_id' => '900', 'style' => 'buttons', 'persian_digits' => '' ] );
	$_GET = [];
	T::not_contains( 'tk-pv__attr--color', $html );
	T::contains( 'aria-checked="true" tabindex="0" data-value="green"', $html );
	T::contains( 'data-value="1.5" data-label="1.5"', $html );

	$sel = Renderer::selected( Product_State::data( wc_get_product( 900 ) ), [ 'attribute_pa_color' => 'nope' ] );
	T::eq( [ 'attribute_pa_color' => 'blue', 'attribute_size' => '' ], $sel );
	$html = Renderer::render( Product_State::data( wc_get_product( 900 ) ), [ 'attribute_pa_color' => '', 'attribute_size' => '' ], [], 'x', '' );
	T::contains( 'class="tk-pv__reset" hidden', $html );
} );

test( 'product variations: simple product renders nothing on the site, a sample in the editor', function () {
	pg_fixture();
	new WC_Product( 950, [ 'type' => 'simple', 'name' => 'ساده', 'price' => '1000' ] );
	T::eq( '', pv_render( [ 'product_source' => 'manual', 'product_id' => '950' ] ) );
	$html = pv_render( [ 'product_source' => 'manual', 'product_id' => '950' ], true );
	T::contains( '"product":0', html_entity_decode( $html ) );
	T::contains( '--tk-pv-swatch:#e0c2a6', $html );
	T::contains( 'is-light', $html );
	T::not_contains( 'tk-product-data', $html );
} );

test( 'product variations: light colours and visual attribute type', function () {
	T::eq( true, Renderer::light( '#fff' ) );
	T::eq( true, Renderer::light( '#e0c2a6' ) );
	T::eq( false, Renderer::light( '#001f3f' ) );
	T::eq( false, Renderer::light( 'bad' ) );
	T::eq( [ 'select' => 'Select', 'wc-visual' => 'رنگ / تصویر' ], Visual_Attributes::types( [ 'select' => 'Select' ] ) );
} );

test( 'product variations: shared unit dropped from buttons, full name kept in the head', function () {
	T::eq( [ '6', '8', '10' ], Renderer::shorten( [ '6 میلی متر', '8 میلی متر', '10 میلی متر' ] ) );
	T::eq( [], Renderer::shorten( [ '6 mm', '8 cm' ] ) );
	T::eq( [], Renderer::shorten( [ 'mm', '8 mm' ] ) );
	T::eq( [], Renderer::shorten( [ 'Small', 'Large' ] ) );
	T::eq( [], Renderer::shorten( [ '6 mm' ] ) );
	$data = [ 'id' => 1, 'defaults' => [], 'attributes' => [ [ 'name' => 'attribute_pa_d', 'label' => 'قطر', 'visual' => false, 'options' => [ [ 'value' => '6', 'label' => '6 میلی متر' ], [ 'value' => '8', 'label' => '8 میلی متر' ] ] ] ] ];
	$html = Renderer::render( $data, [ 'attribute_pa_d' => '6' ], [], 'x', '' );
	T::contains( '<span class="tk-pv__text">۶</span>', $html );
	T::contains( 'data-label="۶ میلی متر"', $html );
	T::contains( 'aria-live="polite">۶ میلی متر</span>', $html );
	$html = Renderer::render( $data, [], [ 'button_label' => 'full' ], 'x', '' );
	T::contains( '<span class="tk-pv__text">۶ میلی متر</span>', $html );
} );
