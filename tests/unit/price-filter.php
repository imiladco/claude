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
	T::eq( [ 373.5, null ], List_Price::requested( [ 'tk_pmin' => '۳۷۳٬۵۰۰', 'tk_pu' => '0.001' ] ), 'full toman typed, store in thousand toman' );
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

test( 'price widget values: edges rounded to their own size (never stuck at zero), smart scale, clamped selection', function () {
	pr_fixture();
	T::eq( 10000.0, Config::grain( 373500 ) );
	T::eq( 500000.0, Config::grain( 12800000 ) );
	T::eq( 1000000.0, Config::grain( 30000000 ) );
	T::eq( 25000.0, Config::grain( 12800000, 25000 ), 'fixed step' );
	T::eq( [ 120000.0, 685000.0 ], List_Price::bounds() );

	$v = Renderer::values( Config::from_settings( [] ), false );
	T::eq( [ 120000.0, 700000.0, 120000.0, 700000.0, 'log' ], [ $v['min'], $v['max'], $v['lo'], $v['hi'], $v['scale'] ] );
	T::eq( 0.0, Renderer::pos( 120000, $v ) );
	T::eq( 1000.0, Renderer::pos( 700000, $v ) );
	T::eq( 'linear', Renderer::values( Config::from_settings( [ 'scale' => 'linear' ] ), false )['scale'] );

	// قیمت ۰ (بی‌قیمت/رایگان) و ارزان‌ترینِ واقعی ۳۷۳,۵۰۰: ابتدای نوار ۳۷۰ هزار، نه صفر
	new WP_Post( 805, 'product', [ 'post_title' => 'بی‌قیمت' ] );
	new WC_Product( 805, [ 'status' => 'publish' ] );
	$GLOBALS['wc_prices'][805] = [ 0, 0 ];
	$GLOBALS['wc_prices'][801] = [ 373500, 373500 ];
	$GLOBALS['wc_prices'][802] = [ 2224000, 2224000 ];
	$GLOBALS['wc_prices'][803] = [ 400000, 30000000 ];
	$GLOBALS['wp_transients'] = [];
	$v = Renderer::values( Config::from_settings( [] ), false );
	T::eq( [ 370000.0, 30000000.0 ], [ $v['min'], $v['max'] ] );

	$_GET = [ 'min_price' => '2000000', 'max_price' => '99999999' ];
	$v = Renderer::values( Config::from_settings( [] ), false );
	T::eq( [ 2000000.0, 30000000.0 ], [ $v['lo'], $v['hi'] ], 'selection clamped to bounds' );

	$_GET = [];
	$v = Renderer::values( Config::from_settings( [ 'bounds' => 'fixed', 'fixed_min' => 0, 'fixed_max' => 700000 ] ), false );
	T::eq( [ 0.0, 700000.0, 'linear' ], [ $v['min'], $v['max'], $v['scale'] ], 'fixed like the design; zero start = linear' );
	T::eq( '۷۰۰', Renderer::number( 700, true ) );
	T::eq( '۱,۲۰۰', Renderer::number( 1200, true ) );
	T::eq( '1,200.5', Renderer::number( 1200.5, false ) );
	T::eq( '۱۲٫۸', Renderer::number( 12.8, true ) );
} );

test( 'price amounts: plain number + currency by default; words optional', function () {
	T::eq( '۱۲,۸۰۰,۰۰۰ تومان', Renderer::money( 12800000, Config::from_settings( [] ) ), 'default: full number' );
	T::eq( '۳۷۳,۵۰۰ تومان', Renderer::money( 373500, Config::from_settings( [] ) ) );
	$c = Config::from_settings( [ 'unit' => 'auto' ] );
	T::eq( '۰ تومان', Renderer::money( 0, $c ) );
	T::eq( '۹۵۰ تومان', Renderer::money( 950, $c ) );
	T::eq( '۷۰۰ هزار تومان', Renderer::money( 700000, $c ) );
	T::eq( '۳۷۳ هزار و ۵۰۰ تومان', Renderer::money( 373500, $c ) );
	T::eq( '۳۰ میلیون تومان', Renderer::money( 30000000, $c ) );
	T::eq( '۱۲ میلیون و ۸۰۰ هزار تومان', Renderer::money( 12800000, $c ) );
	T::eq( '۱ میلیارد و ۲۵۰ میلیون تومان', Renderer::money( 1250000000, $c ) );

	$c = Config::from_settings( [ 'unit' => 'compact' ] );
	T::eq( '۱۲٫۸ میلیون تومان', Renderer::money( 12800000, $c ) );
	T::eq( '۳۷۳٫۵ هزار تومان', Renderer::money( 373500, $c ) );
	T::eq( '۱۲,۸۰۰,۰۰۰ تومان', Renderer::money( 12800000, Config::from_settings( [ 'unit' => 'full' ] ) ) );
	T::eq( '۱۲,۸۰۰ هزار تومان', Renderer::money( 12800000, Config::from_settings( [ 'unit' => '1000' ] ) ) );
	T::eq( '۱۲٫۸ میلیون تومان', Renderer::money( 12800000, Config::from_settings( [ 'unit' => '1000000' ] ) ) );
	T::eq( '۱۲,۸۰۰,۰۰۰ تومان', Renderer::money( 12800000, Config::from_settings( [ 'unit' => '1' ] ) ), 'old setting «store unit» = full' );
	T::eq( '12,800,000 تومان', Renderer::money( 12800000, Config::from_settings( [ 'unit' => 'full', 'persian_digits' => '' ] ) ) );
} );

test( 'price widget markup: like the design, synced, accessible', function () {
	pr_fixture();
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/product-category/m/';
	$_GET = [ 'min_price' => '200000', 'orderby' => 'price', 'paged' => '3' ];
	$html = pr_render( [ 'scale' => 'linear' ] );
	T::contains( '<form class="tk-pf tk-pr tk-pf--apply-instant" method="get" action="https://shop.test/product-category/m/"', $html );
	T::contains( 'data-tk-sync="archive"', $html );
	T::contains( '<span class="tk-pf__title" id="tk-pr-w123-title">محدوده قیمت</span>', $html );
	T::contains( 'style="--tk-lo:13.793%;--tk-hi:100%"', $html );
	T::contains( '<input type="range" class="tk-pr__thumb tk-pr__thumb--min" min="0" max="1000" step="any" value="137.931" aria-label="کمترین قیمت" aria-valuetext="۲۰۰,۰۰۰ تومان">', $html );
	T::contains( '<span class="tk-pr__lo">۲۰۰,۰۰۰ تومان</span><span class="tk-pr__hi">۷۰۰,۰۰۰ تومان</span>', $html );
	T::contains( '<label class="tk-pr__label" for="tk-pr-w123-min">از قیمت :</label>', $html );
	T::contains( 'inputmode="numeric" autocomplete="off" name="tk_pmin" value="۲۰۰,۰۰۰"><span class="tk-pr__suffix">تومان</span>', $html );
	T::contains( '<input type="hidden" name="tk_pu" value="1">', $html );
	T::contains( '<input type="hidden" name="orderby" value="price">', $html );
	T::not_contains( 'name="min_price"', $html, 'price params come from the inputs' );
	T::not_contains( 'name="paged"', $html );

	$html = pr_render( [ 'unit' => '1000', 'show_slider' => '' ] );
	T::not_contains( 'tk-pr__slider', $html );
	T::contains( 'name="tk_pmin" value="۲۰۰"><span class="tk-pr__suffix">هزار تومان</span>', $html );
	T::contains( '<input type="hidden" name="tk_pu" value="1000">', $html );

	// فهرست بی‌محصول: هیچ؛ ویرایشگر: پیش‌نمایش طرح ۰ تا ۷۰۰ هزار
	$GLOBALS['wc_prices'] = [];
	$GLOBALS['wc_products'] = [];
	$GLOBALS['wp_transients'] = [];
	$_GET = [];
	T::eq( '', pr_render() );
	T::contains( '۷۰۰,۰۰۰ تومان', pr_render( [], true ) );
} );


test( 'price bounds: in-stock products only (option), selection covering the range = no limit', function () {
	pr_fixture();
	new WP_Post( 804, 'product', [ 'post_title' => 'ناموجود گران' ] );
	new WC_Product( 804, [ 'status' => 'publish', 'in_stock' => false ] );
	$GLOBALS['wc_prices'][804] = [ 9000000, 9000000 ];

	T::eq( [ 120000.0, 685000.0 ], List_Price::bounds( true ), 'an expensive out-of-stock product does not stretch the bar' );
	T::eq( [ 120000.0, 9000000.0 ], List_Price::bounds( false ) );
	T::eq( 700000.0, Renderer::values( Config::from_settings( [] ), false )['max'] );
	T::eq( 9000000.0, Renderer::values( Config::from_settings( [ 'in_stock' => '' ] ), false )['max'] );

	// انتخاب قبلی ۱۰۰ تا ۸۰۰ هزار، بعد از فیلتر دیگر بازه ۱۲۰ تا ۷۰۰ شد: یعنی «بدون محدودیت»
	$_GET = [ 'min_price' => '100000', 'max_price' => '800000' ];
	$v = Renderer::values( Config::from_settings( [] ), false );
	T::eq( [ 120000.0, 700000.0 ], [ $v['lo'], $v['hi'] ] );
	T::false( $v['filtered'] );
	$_GET = [ 'min_price' => '300000' ];
	T::true( Renderer::values( Config::from_settings( [] ), false )['filtered'] );
} );


test( 'price units follow the store currency: letters and zeros always match the product prices', function () {
	pr_fixture();
	T::eq( [ 'تومان', 1 ], Config::currency() );
	T::eq( '۶۸۵,۰۰۰ تومان', Renderer::money( 685000, Config::from_settings( [] ) ) );

	$GLOBALS['wc_settings']['code']   = 'IRR';
	$GLOBALS['wc_settings']['symbol'] = 'ریال';
	T::eq( '۶۸۵ هزار ریال', Renderer::money( 685000, Config::from_settings( [ 'unit' => 'auto' ] ) ), 'rial store: «thousand rial», not «thousand toman»' );
	T::eq( '۶۸۵,۰۰۰ ریال', Renderer::money( 685000, Config::from_settings( [] ) ) );
	T::eq( 'ریال', Config::from_settings( [] )->input_suffix );

	// «هزار تومان» ووکامرس فارسی: قیمت ذخیره‌شدهٔ ۲,۲۲۴ یعنی ۲ میلیون و ۲۲۴ هزار تومان
	$GLOBALS['wc_settings']['code']   = 'IRHT';
	$GLOBALS['wc_settings']['symbol'] = 'هزار تومان';
	T::eq( [ 'تومان', 1000 ], Config::currency() );
	$GLOBALS['wc_prices'] = [ 801 => [ 2224, 2224 ], 802 => [ 30000, 30000 ], 803 => [ 373.5, 373.5 ] ];
	$GLOBALS['wp_transients'] = [];
	$c = Config::from_settings( [] );
	$v = Renderer::values( $c, false );
	T::eq( [ 370000.0, 30000000.0 ], [ $v['min'], $v['max'] ] );
	T::eq( '۲,۲۲۴,۰۰۰ تومان', Renderer::money( 2224000, $c ), 'thousand-toman store shown in full toman' );
	T::contains( '<input type="hidden" name="tk_pu" value="0.001">', pr_render() );

	$GLOBALS['wc_settings']['code']   = 'USD';
	$GLOBALS['wc_settings']['symbol'] = '&#36;';
	T::eq( '1,250 $', Renderer::money( 1250, Config::from_settings( [ 'persian_digits' => '' ] ) ), 'no «thousand» next to $' );

	// مدیر سایت: دو سر نوار به شکل قیمت فروشگاه و به شکل نوار، کنار هم
	$GLOBALS['wc_settings']['code']   = 'IRT';
	$GLOBALS['wc_settings']['symbol'] = 'تومان';
	$GLOBALS['wc_prices'] = [];
	$GLOBALS['wp_transients'] = [];
	pr_fixture();
	$GLOBALS['wp_current_caps'] = [ 'edit_theme_options' ];
	$html = pr_render();
	T::contains( 'tk-pr-why', $html );
	T::contains( '120,000 تومان تا 700,000 تومان — در نوار: ۱۲۰,۰۰۰ تومان تا ۷۰۰,۰۰۰ تومان', $html );
	unset( $GLOBALS['wp_current_caps'] );
	T::not_contains( 'tk-pr-why', pr_render(), 'visitors never see it' );
} );
