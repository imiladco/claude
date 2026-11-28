<?php
use Tekto_Core\Products\Price_Calculator;
use Tekto_Core\Products\Price_Data;
use Tekto_Core\Products\Product_Resolver;

function variable_product( int $id, array $variations, array $props = [] ): WC_Product {
	$children = [];
	foreach ( $variations as $i => $v ) {
		$vid = $id * 100 + $i + 1;
		new WC_Product( $vid, $v + [ 'type' => 'variation' ] );
		$children[] = $vid;
	}
	return new WC_Product( $id, [ 'type' => 'variable', 'children' => $children ] + $props );
}

test( 'simple product without sale', function () {
	$p = new WC_Product( 1, [ 'price' => '1000', 'regular' => '1000' ] );
	$d = Price_Calculator::calculate( $p );
	T::eq( '1000', $d->current );
	T::eq( '', $d->regular );
	T::false( $d->on_sale() );
	T::eq( 0, $d->discount_percent() );
} );

test( 'simple product on sale', function () {
	$p = new WC_Product( 1, [ 'price' => '2224000', 'regular' => '2458000', 'sale' => '2224000' ] );
	$d = Price_Calculator::calculate( $p );
	T::eq( '2224000', $d->current );
	T::eq( '2458000', $d->regular );
	T::true( $d->on_sale() );
	T::eq( 10, $d->discount_percent() );
} );

test( 'prices pass through tax display settings', function () {
	$GLOBALS['wc_tax_rate'] = 0.1;
	$p = new WC_Product( 1, [ 'price' => '900', 'regular' => '1000', 'sale' => '900' ] );
	$d = Price_Calculator::calculate( $p );
	T::eq( 990.0, (float) $d->current );
	T::eq( 1100.0, (float) $d->regular );
} );

test( 'variable: current and old come from the same variation', function () {
	// A: ۱۰۰ از ۲۰۰ ، B: ۹۰ بدون تخفیف. کمترین فروش ۹۰ و کمترین عادی ۹۰
	// است؛ ترکیب «۹۰ از ۲۰۰» درصدی دروغین می‌سازد.
	$p = variable_product( 2, [
		[ 'price' => '100', 'regular' => '200', 'sale' => '100' ],
		[ 'price' => '90', 'regular' => '90' ],
	] );
	$d = Price_Calculator::calculate( $p );
	T::eq( '90', (string) (int) $d->current );
	T::eq( '', $d->regular );
	T::false( $d->on_sale() );
	T::true( $d->is_variable );
} );

test( 'variable: hidden and unpurchasable variations are skipped', function () {
	$p = variable_product( 3, [
		[ 'price' => '10', 'regular' => '10', 'visible' => false ],
		[ 'price' => '20', 'regular' => '20', 'purchasable' => false ],
		[ 'price' => '50', 'regular' => '80', 'sale' => '50' ],
	] );
	$d = Price_Calculator::calculate( $p );
	T::eq( 50.0, (float) $d->current );
	T::eq( 80.0, (float) $d->regular );
	T::eq( 38, $d->discount_percent() );
} );

test( 'variable: too many variations falls back to aggregate without old price', function () {
	$vars = [];
	for ( $i = 0; $i <= Price_Calculator::MAX_VARIATIONS_SCANNED; $i++ ) {
		$vars[] = [ 'price' => (string) ( 100 + $i ), 'regular' => '500', 'sale' => (string) ( 100 + $i ) ];
	}
	$d = Price_Calculator::calculate( variable_product( 4, $vars ) );
	T::eq( 100.0, (float) $d->current );
	T::eq( '', $d->regular );
} );

test( 'variable: range mode', function () {
	$p = variable_product( 5, [ [ 'price' => '100', 'regular' => '100' ], [ 'price' => '300', 'regular' => '300' ] ] );
	$d = Price_Calculator::calculate( $p, Price_Calculator::MODE_RANGE );
	T::true( $d->is_range() );
	T::eq( 300.0, (float) $d->max );
	T::false( $d->on_sale(), 'range never shows a single discount' );
} );

test( 'variable: range with equal prices behaves like min', function () {
	$p = variable_product( 6, [ [ 'price' => '100', 'regular' => '150', 'sale' => '100' ], [ 'price' => '100', 'regular' => '100' ] ] );
	$d = Price_Calculator::calculate( $p, Price_Calculator::MODE_RANGE );
	T::false( $d->is_range() );
	T::eq( 100.0, (float) $d->current );
} );

test( 'price data: free, stock and filter hook', function () {
	$p = new WC_Product( 7, [ 'price' => '0', 'regular' => '0', 'in_stock' => false ] );
	$d = Price_Calculator::calculate( $p );
	T::true( $d->is_free() );
	T::false( $d->in_stock );

	add_filter( 'tekto_core/product_price/data', function ( Price_Data $data ) {
		$data->current = '5';
		return $data;
	} );
	T::eq( '5', Price_Calculator::calculate( $p )->current );

	remove_all_filters( 'tekto_core/product_price/data' );
	add_filter( 'tekto_core/product_price/data', function () { return 'garbage'; } );
	T::eq( '0', Price_Calculator::calculate( $p )->current, 'invalid filter result ignored' );
} );

test( 'resolver: manual id wins', function () {
	new WC_Product( 10 );
	$GLOBALS['product'] = new WC_Product( 11 );
	T::eq( 10, Product_Resolver::resolve( 10 )->get_id() );
	T::eq( null, Product_Resolver::resolve( 999 ), 'missing manual id does not fall back' );
} );

test( 'resolver: JetEngine listing item beats the page product', function () {
	$GLOBALS['product']     = new WC_Product( 20 );
	$GLOBALS['jet_current'] = new WP_Post( 21, 'product' );
	new WC_Product( 21 );
	T::eq( 21, Product_Resolver::resolve()->get_id() );

	$GLOBALS['jet_current'] = new WC_Product( 22 ); // WC Product Query
	T::eq( 22, Product_Resolver::resolve()->get_id() );
} );

test( 'resolver: non-product objects are skipped', function () {
	$GLOBALS['jet_current'] = new WP_Post( 30, 'page' );
	$GLOBALS['product']     = 'not a product';
	$GLOBALS['wp_the_id']   = 31;
	new WC_Product( 31 );
	T::eq( 31, Product_Resolver::resolve()->get_id() );

	$GLOBALS['wp_the_id'] = 32; // صفحه‌ای که محصول نیست
	T::eq( null, Product_Resolver::resolve() );
} );

test( 'jetengine: detected without a version constant, version from get_version()', function () {
	T::false( defined( 'JET_ENGINE_VERSION' ), 'stub mirrors real JetEngine: no constant' );
	T::true( \Tekto_Core\Integrations\Jet_Engine::is_active() );
	T::eq( '3.7.0', \Tekto_Core\Integrations\Jet_Engine::version() );
	T::true( \Tekto_Core\Requirements::has( 'jet-engine' ) );

	$GLOBALS['jet_version'] = '2.9.0';
	T::false( \Tekto_Core\Requirements::has( 'jet-engine' ), 'too old' );
	$GLOBALS['jet_version'] = '';
	T::true( \Tekto_Core\Requirements::has( 'jet-engine' ), 'unknown version accepted' );
	unset( $GLOBALS['jet_version'] );
} );
