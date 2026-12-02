<?php
use Tekto_Core\Products\Faq_Source;
use Tekto_Core\Widgets\Product_Faq\Product_Faq;
use Tekto_Core\Widgets\Product_Faq\Renderer;

function faq_fixture(): void {
	$GLOBALS['wp_options']['jet_engine_meta_boxes'] = [
		'meta-1' => [
			'args'        => [ 'object_type' => 'post', 'allowed_post_type' => [ 'product' ] ],
			'meta_fields' => [
				[ 'name' => 'color_code', 'type' => 'text' ],
				[ 'name' => 'product_faq', 'title' => 'سوالات متداول', 'type' => 'repeater', 'repeater-fields' => [ [ 'name' => 'faq_q', 'type' => 'text' ], [ 'name' => 'faq_a', 'type' => 'wysiwyg' ] ] ],
			],
		],
		'meta-2' => [
			'args'        => [ 'object_type' => 'post', 'allowed_post_type' => [ 'post' ] ],
			'meta_fields' => [ [ 'name' => 'post_faq', 'type' => 'repeater', 'repeater-fields' => [] ] ],
		],
	];
	new WC_Product( 970, [ 'type' => 'simple', 'price' => '1000', 'regular' => '1000' ] );
	$GLOBALS['wp_meta'][970]['product_faq'] = [
		'item-0' => [ 'faq_q' => 'سیم افشان نسوز چه تفاوتی دارد؟', 'faq_a' => "تفاوت اصلی در عایق است.\n\nخط دوم" ],
		'item-1' => [ 'faq_q' => 'مناسب تابلو برق است؟', 'faq_a' => '<p>بله <script>x</script><strong>مناسب</strong></p>' ],
		'item-2' => [ 'faq_q' => 'بی‌جواب', 'faq_a' => '' ],
	];
}

function faq_render( array $settings = [], bool $editor = false ): string {
	$w = new Product_Faq();
	$w->settings = widget_defaults( new Product_Faq(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'product faq controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Faq(), 'product-faq-controls.txt', [] );
} );

test( 'faq source: product repeaters from JetEngine meta boxes; sub-field keys from the definition', function () {
	faq_fixture();
	T::eq( [ 'product_faq' => [ 'title' => 'سوالات متداول', 'fields' => [ 'faq_q' => 'text', 'faq_a' => 'wysiwyg' ] ] ], Faq_Source::repeaters() );
	T::eq( [ 'product_faq' => 'سوالات متداول (product_faq)' ], Faq_Source::options() );
	$items = Faq_Source::items( 970, 'product_faq' );
	T::eq( 2, count( $items ), 'empty answer skipped' );
	T::eq( 'مناسب تابلو برق است؟', $items[1]['q'] );
	// بی‌تعریف: از نام کلیدها
	T::eq( [ 'question', 'answer' ], Faq_Source::keys( [ [ 'answer' => 'x', 'question' => 'y' ] ], [], '', '' ) );
	T::eq( [ 'soal', 'javab' ], Faq_Source::keys( [ [ 'soal' => 'y', 'javab' => 'x' ] ], [], '', '' ) );
	T::eq( [ 'k1', 'k2' ], Faq_Source::keys( [ [ 'k1' => 'y', 'k2' => 'x' ] ], [], '', '' ) );
	T::eq( [ 'k2', 'k1' ], Faq_Source::keys( [ [ 'k1' => 'y', 'k2' => 'x' ] ], [], 'k2', 'k1' ) );
	$GLOBALS['wp_meta'][971]['f'] = serialize( [ [ 'question' => 'a?', 'answer' => 'b' ] ] );
	T::eq( [ [ 'q' => 'a?', 'a' => 'b' ] ], Faq_Source::items( 971, 'f' ) );
	T::eq( [], Faq_Source::items( 971, 'nope' ) );
} );

test( 'product faq: product questions + fixed ones, numbering, first open, accordion group, schema', function () {
	faq_fixture();
	$html = faq_render( [ 'product_source' => 'manual', 'product_id' => '970', 'fixed' => [ [ 'question' => 'ارسال چقدر طول می‌کشد؟', 'answer' => '۲ تا ۳ روز' ], [ 'question' => 'مناسب تابلو برق است؟', 'answer' => 'تکراری' ] ] ] );
	T::contains( '<div class="tk-faq" data-tk-faq="{&quot;single&quot;:true}">', $html );
	T::contains( '<details class="tk-faq__item" open name="tk-faq-w123"><summary class="tk-faq__q"><h3 class="tk-faq__title"><span class="tk-faq__num">۱.</span><span class="tk-faq__text">سیم افشان نسوز چه تفاوتی دارد؟</span></h3>', $html );
	T::contains( '<span class="tk-faq__num">۳.</span><span class="tk-faq__text">ارسال چقدر طول می‌کشد؟</span>', $html );
	T::eq( 3, substr_count( $html, '<details' ), 'duplicate fixed question dropped' );
	T::eq( 1, substr_count( $html, ' open' ) );
	T::contains( '<p>تفاوت اصلی در عایق است.</p>', $html );
	T::not_contains( '<script>x', $html );
	T::contains( '<script type="application/ld+json" class="tk-faq-schema">{"@context":"https://schema.org","@type":"FAQPage","mainEntity":[{"@type":"Question","name":"سیم افشان نسوز چه تفاوتی دارد؟"', $html );

	$html = faq_render( [ 'product_source' => 'manual', 'product_id' => '970', 'fixed_position' => 'before', 'fixed' => [ [ 'question' => 'ثابت؟', 'answer' => 'بله' ] ], 'single' => '', 'open' => 'all', 'numbers' => '', 'tag' => 'div', 'schema' => '' ] );
	T::contains( '<details class="tk-faq__item" open><summary class="tk-faq__q"><div class="tk-faq__title"><span class="tk-faq__text">ثابت؟</span>', $html );
	T::eq( 3, substr_count( $html, ' open' ) );
	T::not_contains( 'ld+json', $html );
} );

test( 'product faq: fixed only when the product has none; meta only; limit; empty → nothing, editor sample', function () {
	faq_fixture();
	$fixed = [ [ 'question' => 'ثابت؟', 'answer' => 'بله' ] ];
	$s     = [ 'product_source' => 'manual', 'product_id' => '970', 'fixed_when' => 'empty', 'fixed' => $fixed ];
	T::not_contains( 'ثابت؟', faq_render( $s ) );
	T::contains( 'ثابت؟', faq_render( [ 'product_id' => '972' ] + $s ) );
	T::not_contains( 'ثابت؟', faq_render( [ 'source' => 'meta', 'product_source' => 'manual', 'product_id' => '970', 'fixed' => $fixed ] ) );
	T::eq( 1, substr_count( faq_render( [ 'product_source' => 'manual', 'product_id' => '970', 'limit' => 1 ] ), '<details' ) );
	T::contains( 'ثابت؟', faq_render( [ 'source' => 'fixed', 'fixed' => $fixed ] ) );
	T::eq( '', faq_render( [ 'source' => 'fixed' ] ) );
	$html = faq_render( [ 'source' => 'fixed' ], true );
	T::contains( 'tk-editor-notice', $html );
	T::contains( 'سیم افشان نسوز چه تفاوتی با سیم افشان معمولی دارد؟', $html );
	T::not_contains( 'ld+json', $html, 'no schema in the editor' );
} );
