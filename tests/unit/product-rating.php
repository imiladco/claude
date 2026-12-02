<?php
use Tekto_Core\Widgets\Product_Rating\Product_Rating;
use Tekto_Core\Widgets\Product_Rating\Renderer;

function prt_render( array $settings = [], bool $editor = false ): string {
	$w = new Product_Rating();
	$w->settings = widget_defaults( new Product_Rating(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'product rating controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Rating(), 'product-rating-controls.txt', [] );
} );

test( 'product rating: design line — star, ۴.۳, «از ۳ نظر», «۳ نظر» linking to the reviews section', function () {
	rv_fixture();
	$html = prt_render();
	T::contains( '<div class="tk-pr" data-tk-pr="[]"><div class="tk-pr__rating" role="img" aria-label="امتیاز ۴.۳ از ۵ بر پایهٔ ۳ نظر">', $html );
	T::contains( '<span class="tk-pr__avg" aria-hidden="true">۴.۳</span><span class="tk-pr__of" aria-hidden="true">از ۳ نظر</span>', $html );
	T::contains( '<a class="tk-pr__link" href="#reviews" data-tk-jump="#reviews, .elementor-widget-tekto-reviews-summary', $html );
	T::contains( '<span class="tk-pr__count">۳ نظر</span>', $html );
	T::contains( 'M15 6l-6 6l6 6', $html, 'chevron left' );
	T::contains( 'M3 14l3-3h7', $html, 'messages icon' );
	T::contains( '<span class="tk-pr__count">۵ نظر</span>', prt_render( [ 'count_source' => 'all' ] ), 'with replies (approved only)' );
	T::contains( '>۴</span>', prt_render( [ 'decimal' => '' ] ) );
} );

test( 'product rating: no reviews, custom link, no link, parts off, editor sample', function () {
	rv_fixture();
	$GLOBALS['wc_products'][500]->review_count = 0;
	$GLOBALS['wc_products'][500]->average_rating = 0;
	$html = prt_render( [ 'count_source' => 'reviews' ] );
	T::contains( '<div class="tk-pr__rating is-empty" role="img" aria-label="هنوز امتیازی ثبت نشده">', $html );
	T::not_contains( 'tk-pr__avg', $html );
	T::contains( '<a class="tk-pr__link is-empty"', $html );
	T::contains( 'ثبت اولین نظر', $html );
	T::not_contains( 'tk-pr__rating', prt_render( [ 'empty_rating' => 'hide' ] ) );

	$GLOBALS['wc_products'][500]->review_count = 3;
	T::contains( '<a class="tk-pr__link" href="https://x.test/r">', prt_render( [ 'link' => 'url', 'url' => [ 'url' => 'https://x.test/r' ] ] ) );
	T::contains( '<span class="tk-pr__link">', prt_render( [ 'link' => 'none' ] ) );
	T::contains( 'href="#reviews" data-tk-jump=".box"', prt_render( [ 'target' => '.box' ] ), 'selector target → #reviews fallback href' );
	T::eq( '', prt_render( [ 'show_rating' => '', 'show_link' => '' ] ) );

	$GLOBALS['wp_the_id'] = 0;
	$html = Renderer::render( [ 'average' => 4.5, 'count' => 124 ], [ 'show_rating' => true, 'show_link' => true, 'decimal' => true, 'persian' => false, 'of_text' => 'of {n}', 'count_text' => '{n} reviews' ] );
	T::contains( '>4.5</span><span class="tk-pr__of" aria-hidden="true">of 124</span>', $html );
	T::contains( '<span class="tk-pr__count">124 reviews</span>', $html );
} );
