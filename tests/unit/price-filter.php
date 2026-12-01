<?php
use Tekto_Core\Integrations\List_Price;
use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\Term_Facets;
use Tekto_Core\Widgets\Price_Filter\Config;
use Tekto_Core\Widgets\Price_Filter\Price_Filter;
use Tekto_Core\Widgets\Price_Filter\Renderer;

function pr_render( array $settings = [], bool $editor = false ): string {
	$w = new Price_Filter();
	$w->settings = widget_defaults( new Price_Filter(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

/** سه محصول: ۱۲۰ هزار، ۳۵۰ هزار، متغیر ۴۰۰ تا ۶۸۵ هزار */
function pr_fixture(): void {
	foreach ( [ 801 => [ 120000, 120000 ], 802 => [ 350000, 350000 ], 803 => [ 400000, 685000 ] ] as $id => $p ) {
		new WP_Post( $id, 'product', [ 'post_title' => 'p' . $id ] );
		new WC_Product( $id, [ 'status' => 'publish' ] );
		$GLOBALS['wc_prices'][ $id ] = $p;
	}
}

test( 'price filter controls: balanced, unique, match fixture', function () {
	check_controls( new Price_Filter(), 'price-filter-controls.txt', [] );
} );

test( 'price params: WooCommerce names, Persian digits, swapped order, no-JS display units', function () {
	T::eq( null, List_Price::requested( [] ) );
	T::eq( [ 100000.0, 700000.0 ], List_Price::requested( [ 'min_price' => '100000', 'max_price' => '700000' ] ) );
	T::eq( [ 100000.0, null ], List_Price::requested( [ 'min_price' => '۱۰۰٬۰۰۰' ] ) );
	T::eq( [ 100.0, 900.0 ], List_Price::requested( [ 'min_price' => '900', 'max_price' => '100' ] ), 'min > max swapped' );
	T::eq( [ 200000.0, 500000.0 ], List_Price::requested( [ 'tk_pmin' => '۲۰۰', 'tk_pmax' => '500', 'tk_pu' => '1000' ] ), 'form without JavaScript (thousands)' );
	T::eq( null, List_Price::requested( [ 'min_price' => '-5' ] ) );
	T::eq( null, List_Price::requested( [ 'min_price' => [ '1' ] ] ) );
} );

test( 'price SQL: other queries get the overlap condition; the shop main query is left to WooCommerce', function () {
	$q = psr_query( [ List_Price::VAR => [ 100000.0, 500000.0 ] ], false );
	$c = List_Price::clauses( [ 'join' => '', 'where' => ' AND 1=1' ], $q );
	T::contains( 'LEFT JOIN wp_wc_product_meta_lookup tk_price_lookup ON wp_posts.ID = tk_price_lookup.product_id', $c['join'] );
	T::contains( 'tk_price_lookup.max_price >= 100000', $c['where'], 'variable product with any variation in range' );
	T::contains( 'tk_price_lookup.min_price <= 500000', $c['where'] );

	$c = List_Price::clauses( [ 'join' => '', 'where' => '' ], psr_query( [ List_Price::VAR => [ null, 5.0 ] ], false ) );
	T::not_contains( 'max_price >=', $c['where'], 'only an upper bound' );

	$main = psr_query( [ List_Price::VAR => [ 1.0, 5.0 ], 'wc_query' => 'product_query' ], true );
	T::eq( [ 'join' => '', 'where' => '' ], List_Price::clauses( [ 'join' => '', 'where' => '' ], $main ), 'WooCommerce filters the main shop query itself' );
} );

test( 'price: AND with search and categories on every path', function () {
	$_GET = [ 'min_price' => '100000', 'keyword' => 'x' ];
	$args = List_Search::apply_args( [ 'post_type' => 'product' ] );
	T::eq( [ 100000.0, null ], $args[ List_Price::VAR ] );
	T::eq( 'x', $args[ List_Search::VAR ] );
	T::eq( [ 100000.0, null ], Term_Facets::base_args( 'sub' )[ List_Price::VAR ], 'category counts respect the price' );
	T::true( List_Search::has_conditions() );
	$_GET = [ 'max_price' => '5' ];
	T::true( List_Search::has_conditions(), 'price alone is a condition' );
} );

test( 'price widget values: bounds from the list, nice steps, clamped selection', function () {
	pr_fixture();
	T::eq( 5.0, Config::nice_step( 450 ) );
	T::eq( 10.0, Config::nice_step( 565 ) );
	T::eq( 10.0, Config::nice_step( 700 ) );
	T::eq( 1.0, Config::nice_step( 0 ) );
	T::eq( [ 120000.0, 685000.0 ], List_Price::bounds() );

	$v = Renderer::values( Config::from_settings( [] ), false );
	T::eq( [ 120.0, 690.0, 120.0, 690.0, 10.0 ], [ $v['min'], $v['max'], $v['lo'], $v['hi'], $v['step'] ], 'thousands, rounded outward to the step' );

	$_GET = [ 'min_price' => '200000', 'max_price' => '99999999' ];
	$v = Renderer::values( Config::from_settings( [] ), false );
	T::eq( [ 200.0, 690.0 ], [ $v['lo'], $v['hi'] ], 'selection clamped to bounds' );

	$v = Renderer::values( Config::from_settings( [ 'bounds' => 'fixed', 'fixed_min' => 0, 'fixed_max' => 700 ] ), false );
	T::eq( [ 0.0, 700.0 ], [ $v['min'], $v['max'] ], 'fixed like the design' );
	T::eq( '۷۰۰', Renderer::number( 700, true ) );
	T::eq( '۱٬۲۰۰', Renderer::number( 1200, true ) );
	T::eq( '1,200.5', Renderer::number( 1200.5, false ) );
} );

test( 'price widget markup: like the design, synced, accessible', function () {
	pr_fixture();
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/product-category/m/';
	$_GET = [ 'min_price' => '200000', 'orderby' => 'price', 'paged' => '3' ];
	$html = pr_render();
	T::contains( '<form class="tk-pf tk-pr tk-pf--apply-instant" method="get" action="https://shop.test/product-category/m/"', $html );
	T::contains( 'data-tk-sync="archive"', $html );
	T::contains( '<span class="tk-pf__title" id="tk-pr-w123-title">محدوده قیمت</span>', $html );
	T::contains( 'style="--tk-lo:14.035%;--tk-hi:100%"', $html );
	T::contains( '<input type="range" class="tk-pr__thumb tk-pr__thumb--min" min="120" max="690" step="10" value="200" aria-label="کمترین قیمت" aria-valuetext="۲۰۰ هزار تومان">', $html );
	T::contains( '<span class="tk-pr__lo">۲۰۰ هزار تومان</span><span class="tk-pr__hi">۶۹۰ هزار تومان</span>', $html );
	T::contains( '<label class="tk-pr__label" for="tk-pr-w123-min">از قیمت :</label>', $html );
	T::contains( 'inputmode="numeric" autocomplete="off" name="tk_pmin" value="۲۰۰"><span class="tk-pr__suffix">هزار تومان</span>', $html );
	T::contains( '<input type="hidden" name="tk_pu" value="1000">', $html );
	T::contains( '<input type="hidden" name="orderby" value="price">', $html );
	T::not_contains( 'name="min_price"', $html, 'price params come from the inputs' );
	T::not_contains( 'name="paged"', $html );

	$html = pr_render( [ 'unit' => '1', 'show_slider' => '', 'input_suffix' => 'تومان' ] );
	T::not_contains( 'tk-pr__slider', $html );
	T::contains( '<span class="tk-pr__suffix">تومان</span>', $html );

	// فهرست بی‌محصول: هیچ؛ ویرایشگر: پیش‌نمایش طرح ۰ تا ۷۰۰
	$GLOBALS['wc_prices'] = [];
	$GLOBALS['wc_products'] = [];
	$GLOBALS['wp_transients'] = [];
	$_GET = [];
	T::eq( '', pr_render() );
	T::contains( 'max="700"', pr_render( [], true ) );
} );


test( 'price bounds: in-stock products only (option), selection covering the range = no limit', function () {
	pr_fixture();
	new WP_Post( 804, 'product', [ 'post_title' => 'ناموجود گران' ] );
	new WC_Product( 804, [ 'status' => 'publish', 'in_stock' => false ] );
	$GLOBALS['wc_prices'][804] = [ 9000000, 9000000 ];

	T::eq( [ 120000.0, 685000.0 ], List_Price::bounds( true ), 'an expensive out-of-stock product does not stretch the bar' );
	T::eq( [ 120000.0, 9000000.0 ], List_Price::bounds( false ) );
	T::eq( 690.0, Renderer::values( Config::from_settings( [] ), false )['max'] );
	T::eq( 9000.0, Renderer::values( Config::from_settings( [ 'in_stock' => '' ] ), false )['max'] );

	// انتخاب قبلی ۱۰۰ تا ۸۰۰ هزار، بعد از فیلتر دیگر بازه ۱۲۰ تا ۶۹۰ شد: یعنی «بدون محدودیت»
	$_GET = [ 'min_price' => '100000', 'max_price' => '800000' ];
	$v = Renderer::values( Config::from_settings( [] ), false );
	T::eq( [ 120.0, 690.0 ], [ $v['lo'], $v['hi'] ] );
	T::false( $v['filtered'] );
	$_GET = [ 'min_price' => '300000' ];
	T::true( Renderer::values( Config::from_settings( [] ), false )['filtered'] );
} );


test( 'price units follow the store currency: letters and zeros always match the product prices', function () {
	T::eq( [ 'تومان', 1 ], Config::currency() );
	T::eq( 'هزار تومان', Config::from_settings( [] )->label_suffix );

	$GLOBALS['wc_settings']['code']   = 'IRR';
	$GLOBALS['wc_settings']['symbol'] = 'ریال';
	T::eq( 'هزار ریال', Config::from_settings( [] )->label_suffix, 'rial store: «thousand rial», not «thousand toman»' );
	T::eq( 'ریال', Config::from_settings( [ 'unit' => '1' ] )->input_suffix );

	$GLOBALS['wc_settings']['code']   = 'IRHT';
	$GLOBALS['wc_settings']['symbol'] = 'هزار تومان';
	T::eq( [ 'تومان', 1000 ], Config::currency() );
	T::eq( 'هزار تومان', Config::from_settings( [ 'unit' => '1' ] )->label_suffix, 'prices already in thousand toman' );
	T::eq( 'میلیون تومان', Config::from_settings( [] )->label_suffix, '× 1000 of thousand toman = million toman' );

	$GLOBALS['wc_settings']['code']   = 'USD';
	$GLOBALS['wc_settings']['symbol'] = '&#36;';
	T::eq( '$', Config::from_settings( [ 'unit' => '1' ] )->label_suffix );

	// مدیر سایت: دو سر نوار به شکل قیمت فروشگاه و به شکل نوار، کنار هم
	$GLOBALS['wc_settings']['code']   = 'IRT';
	$GLOBALS['wc_settings']['symbol'] = 'تومان';
	pr_fixture();
	$GLOBALS['wp_current_caps'] = [ 'edit_theme_options' ];
	$html = pr_render();
	T::contains( 'tk-pr-why', $html );
	T::contains( '120,000 تومان تا 690,000 تومان — در نوار: ۱۲۰ هزار تومان تا ۶۹۰ هزار تومان', $html );
	unset( $GLOBALS['wp_current_caps'] );
	T::not_contains( 'tk-pr-why', pr_render(), 'visitors never see it' );
} );
