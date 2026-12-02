<?php
use Tekto_Core\Widgets\Product_Spec_Cards\Product_Spec_Cards;
use Tekto_Core\Widgets\Product_Spec_Cards\Renderer;

function sc_render( array $settings = [], bool $editor = false ): string {
	$w = new Product_Spec_Cards();
	$w->settings = widget_defaults( new Product_Spec_Cards(), [ 'product_source' => 'manual', 'product_id' => '980' ] + $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'spec cards controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Spec_Cards(), 'product-spec-cards-controls.txt', [] );
} );

test( 'spec cards: design header + first 3 specs as cards; «مشاهده همه» / mobile «همه» jumps to the specs table', function () {
	sp_fixture();
	$html = sc_render();
	T::contains( '<div class="tk-sc" data-tk-sp="{&quot;product&quot;:980,&quot;glue&quot;:&quot;، &quot;}">', $html );
	T::contains( '<div class="tk-sc__head"><h2 class="tk-sc__title"><span class="tk-sc__dot" aria-hidden="true"></span>مشخصات فنی</h2>', $html );
	T::contains( '<a class="tk-sc__more" href="#specs" data-tk-jump="#specs, .elementor-widget-tekto-product-specs" aria-label="مشاهده همه"><span class="tk-sc__more-text tk-sc__more-text--full">مشاهده همه</span><span class="tk-sc__more-text tk-sc__more-text--short" aria-hidden="true">همه</span>', $html );
	T::contains( '<div class="tk-sp__row tk-sc__card"><span class="tk-sc__label">برند</span><span class="tk-sp__value tk-sc__value" data-all="اشنایدر الکتریک" title="اشنایدر الکتریک">اشنایدر الکتریک</span></div>', $html );
	T::contains( '<span class="tk-sc__label">ولتاژ</span>', $html );
	T::contains( '<span class="tk-sc__label">جنس</span>', $html );
	T::eq( 3, substr_count( $html, 'tk-sc__card' ) );
	T::not_contains( 'رنگ', $html, 'variation attributes off by default' );
	T::not_contains( '<a class="tk-sp__link"', $html );
} );

test( 'spec cards: pick and order, count, variation live data, custom url, no head', function () {
	sp_fixture();
	$html = sc_render( [ 'pick' => [ 'pa_voltage', 'brand', 'nope' ], 'count' => 0 ] );
	T::eq( 2, substr_count( $html, 'tk-sc__card' ) );
	T::true( strpos( $html, 'ولتاژ' ) < strpos( $html, 'برند' ), 'picked order' );
	$html = sc_render( [ 'variation_attrs' => 'yes', 'count' => 0 ] );
	T::contains( 'tk-sp__row tk-sc__card" data-attr="attribute_pa_color" data-options=', $html );
	T::contains( '<a class="tk-sc__more" href="https://x.test/s">', sc_render( [ 'link' => 'url', 'url' => [ 'url' => 'https://x.test/s' ], 'more_mobile' => '' ] ) );
	T::not_contains( 'tk-sc__head', sc_render( [ 'show_head' => '' ] ) );
	T::not_contains( 'tk-sc__more', sc_render( [ 'show_more' => '' ] ) );
	T::eq( [ [ 'key' => 'b' ] ], Renderer::pick( [ [ 'key' => 'a' ], [ 'key' => 'b' ] ], [ 'b' ], 0 ) );
	T::eq( [ [ 'key' => 'a' ] ], Renderer::pick( [ [ 'key' => 'a' ], [ 'key' => 'b' ] ], [], 1 ) );
} );

test( 'spec cards: nothing → nothing on the site; design sample in the editor', function () {
	T::eq( '', sc_render( [ 'product_id' => '99999' ] ) );
	$html = sc_render( [ 'product_id' => '99999' ], true );
	T::contains( 'tk-editor-notice', $html );
	T::contains( 'چندمنظوره (AC/DC)', $html );
} );
