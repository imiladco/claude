<?php
use Tekto_Core\Widgets\Toc\Config;
use Tekto_Core\Widgets\Toc\Headings;
use Tekto_Core\Widgets\Toc\Renderer;
use Tekto_Core\Widgets\Toc\Toc;

function toc_render( array $settings = [], bool $editor = false ): string {
	$w = new Toc();
	$w->settings = widget_defaults( new Toc(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

const TOC_POST = "<h2>مقدمه</h2><p>x</p><h2>آشنایی با برند فلوک (Fluke)</h2><h3>تاریخچه</h3><h3>محصولات</h3><h4>عمیق</h4><h2>جمع‌بندی</h2>";

test( 'toc controls: balanced, unique, match fixture', function () {
	check_controls( new Toc(), 'toc-controls.txt', [ 'includes/widgets/toc/class-config.php' => [] ] );
} );

test( 'toc: headings from the post with the same ids as the content widget', function () {
	$GLOBALS['wp_the_id'] = 400;
	$post = new WP_Post( 400, 'post', [ 'post_content' => TOC_POST ] );
	$h    = Headings::from_post( $post, [ 2, 3 ] );
	T::eq( [ 'مقدمه', 'آشنایی-با-برند-فلوک-fluke', 'تاریخچه', 'محصولات', 'جمع‌بندی' ], array_column( $h, 'id' ) );
	T::eq( [ 2, 2, 3, 3, 2 ], array_column( $h, 'level' ) );

	// همان شناسه‌ها در خروجی ویجت محتوا
	$w = new \Tekto_Core\Widgets\Content\Content();
	$w->settings = widget_defaults( new \Tekto_Core\Widgets\Content\Content(), [] );
	ob_start(); $w->render_public(); $content = ob_get_clean();
	foreach ( array_column( $h, 'id' ) as $id ) {
		T::contains( 'id="' . $id . '"', $content );
	}
} );

test( 'toc: markup like the design — numbered, nested, collapsible', function () {
	$GLOBALS['wp_the_id'] = 400;
	new WP_Post( 400, 'post', [ 'post_content' => TOC_POST ] );
	$html = toc_render();
	T::contains( '<nav class="tk-toc is-collapsible" aria-label="فهرست مطالب" data-tk-toc="', $html );
	T::contains( '<button type="button" class="tk-toc__head" aria-expanded="false" aria-controls="tk-toc-w123"><span class="tk-icon tk-toc__icon"', $html );
	T::contains( '<div class="tk-toc__title">فهرست مطالب</div>', $html );
	T::contains( '<div class="tk-toc__panel" id="tk-toc-w123" hidden>', $html );
	T::contains( '<li class="tk-toc__item tk-toc__item--l1"><a class="tk-toc__link" href="#' . rawurlencode( 'مقدمه' ) . '" data-target="مقدمه"><span class="tk-toc__num">۱<span class="tk-toc__sep">.</span></span><span class="tk-toc__text">مقدمه</span></a></li>', $html );
	T::contains( '<span class="tk-toc__text">آشنایی با برند فلوک (Fluke)</span></a><ol class="tk-toc__sub"><li class="tk-toc__item tk-toc__item--l2"><a class="tk-toc__link" href="#', $html );
	T::contains( '<span class="tk-toc__num">۳<span class="tk-toc__sep">.</span></span><span class="tk-toc__text">جمع‌بندی</span>', $html );
	T::eq( substr_count( $html, '<ol' ), substr_count( $html, '</ol>' ) );
	T::eq( substr_count( $html, '<li' ), substr_count( $html, '</li>' ) );
	T::not_contains( 'عمیق', $html, 'H4 not selected' );
	T::contains( '&quot;scan&quot;:false', $html );

	$html = toc_render( [ 'numbering' => 'nested', 'levels' => [ '2', '3', '4' ], 'open_desktop' => 'yes', 'persian_digits' => '' ] );
	T::contains( '<span class="tk-toc__num">2.2<span class="tk-toc__sep">.</span></span><span class="tk-toc__text">محصولات</span>', $html );
	T::contains( '<span class="tk-toc__num">2.2.1<', $html );
	T::contains( 'class="tk-toc is-open is-collapsible"', $html );
	T::not_contains( ' hidden>', $html );

	T::contains( '<div class="tk-toc__head">', toc_render( [ 'collapsible' => '' ] ) );
} );

test( 'toc: few headings → page scan; editor shows the design sample', function () {
	$GLOBALS['wp_the_id'] = 400;
	new WP_Post( 400, 'post', [ 'post_content' => '<h2>تنها</h2>' ] );
	$html = toc_render();
	T::contains( '&quot;scan&quot;:true', $html );
	T::contains( '<ol class="tk-toc__list"></ol>', $html );

	$GLOBALS['wp_the_id'] = false;
	$ed = toc_render( [], true );
	T::contains( 'لینک شماره ۷', \Tekto_Core\Support\Jalali::digits( $ed ) );
	T::contains( 'tk-editor-notice', $ed );

	$list = Renderer::list( Config::from_settings( [] ), [ [ 'level' => 3, 'id' => 'a', 'text' => 'a' ], [ 'level' => 4, 'id' => 'b', 'text' => 'b' ], [ 'level' => 3, 'id' => 'c', 'text' => 'c' ] ] );
	T::eq( substr_count( $list, '<ol' ), substr_count( $list, '</ol>' ), 'balanced when starting below H2' );
} );
