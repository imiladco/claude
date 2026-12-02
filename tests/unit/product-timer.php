<?php
use Tekto_Core\Products\Product_State;
use Tekto_Core\Widgets\Product_Timer\Config;
use Tekto_Core\Widgets\Product_Timer\Product_Timer;

function pt_render( array $settings = [], bool $editor = false ): string {
	Product_State::reset();
	$w = new Product_Timer();
	$w->settings = widget_defaults( new Product_Timer(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'product timer controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Timer(), 'product-timer-controls.txt', [] );
} );

test( 'product timer: simple product on sale — like the design, digits left-to-right, server-rendered', function () {
	$end = time() + 2 * DAY_IN_SECONDS + 12 * HOUR_IN_SECONDS + 56 * MINUTE_IN_SECONDS + 32;
	new WC_Product( 960, [ 'price' => '90', 'regular' => '100', 'sale' => '90', 'sale_to' => $end, 'sale_from' => time() - DAY_IN_SECONDS ] );
	$html = pt_render( [ 'product_source' => 'manual', 'product_id' => '960' ] );
	T::contains( '<div class="tk-pt tk-pt--line-orbit" data-tk-pt=', $html );
	T::contains( '&quot;end&quot;:' . $end, $html );
	T::contains( '<div class="tk-pt__head"><span class="tk-icon tk-pt__badge is-design" aria-hidden="true">', $html );
	T::contains( '<span class="tk-pt__title">تخفیف های ویژه</span>', $html );
	T::contains( '<div class="tk-pt__timer" dir="ltr" role="timer"', $html );
	T::contains( '<span class="tk-pt__unit" data-unit="days"><span class="tk-pt__num">۰۲</span></span><span class="tk-pt__sep" aria-hidden="true">:</span><span class="tk-pt__unit" data-unit="hours"><span class="tk-pt__num">۱۲</span></span>', $html );
	T::contains( 'data-unit="minutes"><span class="tk-pt__num">۵۶</span>', $html );
	T::contains( 'tk-pt__clock is-design', $html );
	T::contains( '<svg class="tk-pt__line"', $html );
	T::not_contains( 'tk-product-data', $html, 'simple product: no shared state needed' );

	$html = pt_render( [ 'product_source' => 'manual', 'product_id' => '960', 'show_days' => '', 'line' => 'none', 'persian_digits' => '' ] );
	T::contains( 'data-unit="hours"><span class="tk-pt__num">60</span>', $html, 'no days unit: hours carry the rest' );
	T::not_contains( 'tk-pt__line', $html );
} );

test( 'product timer: no timed sale = nothing (sample in the editor); variable = hidden until a variation has a sale', function () {
	new WC_Product( 961, [ 'price' => '100', 'regular' => '100' ] );
	T::eq( '', pt_render( [ 'product_source' => 'manual', 'product_id' => '961' ] ) );
	T::contains( 'نمونه نمایش داده می‌شود', pt_render( [ 'product_source' => 'manual', 'product_id' => '961' ], true ) );

	pg_fixture();
	$html = pt_render( [ 'product_source' => 'manual', 'product_id' => '900' ], true );
	T::contains( 'tk-product-data', $html, 'variable: shared state for variation sync' );
	T::not_contains( 'is-off', $html, 'red is on sale: earliest end shown before choosing' );
	$GLOBALS['wc_products'][901]->sale = '';
	$GLOBALS['wc_products'][901]->sale_to = null;
	Product_State::flush();
	T::contains( 'tk-pt tk-pt--line-orbit is-off', pt_render( [ 'product_source' => 'manual', 'product_id' => '900' ] ), 'no variation on sale yet: hidden, waiting' );
} );

test( 'product timer config: pick earliest/latest end of variations', function () {
	$data = [ 'base' => [ 'sale_end' => 100, 'sale_start' => 10, 'sale_end_max' => 900, 'sale_start_max' => 20 ] ];
	T::eq( [ 100, 10 ], Config::from_settings( [] )->sale( $data ) );
	T::eq( [ 900, 20 ], Config::from_settings( [ 'pick' => 'latest' ] )->sale( $data ) );
	T::eq( [ null, null ], Config::from_settings( [] )->sale( [ 'base' => [ 'sale_end' => null ] ] ) );
} );
