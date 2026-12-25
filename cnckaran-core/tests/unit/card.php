<?php
use Cnckaran_Core\Products\Card;
use Cnckaran_Core\Support\Skeleton;
use Cnckaran_Core\Widgets\Product_Slider\Config;
use Cnckaran_Core\Widgets\Product_Slider\Items;

function card( array $product, array $settings = [] ): string {
	$GLOBALS['wp_options']['woocommerce_enable_ajax_add_to_cart'] = 'yes';
	return ( new Card( $settings ) )->render( new WC_Product( 70, $product + [ 'name' => 'هولدر "VDI30"' ] ) );
}

test( 'card: priced product gets the ajax add button', function () {
	$html = card( [ 'price' => '4850000', 'regular' => '4850000' ] );
	T::contains( '<article class="ck-card is-buy">', $html );
	T::contains( '<h3 class="ck-card__title"><a href="https://shop.test/product/70">هولدر &quot;VDI30&quot;</a></h3>', $html );
	T::contains( '۴٬۸۵۰٬۰۰۰', $html );
	T::contains( 'add_to_cart_button ajax_add_to_cart', $html );
	T::contains( 'data-product_id="70"', $html );
	T::contains( 'ck-card__blank', $html, 'no image: technical drawing' );
	T::not_contains( 'ck-card__old', $html );
	T::contains( '<del class="ck-card__old">', card( [ 'price' => '80', 'regular' => '100', 'sale' => '80' ] ) );
} );

test( 'card: no price means inquiry, never a free purchase', function () {
	foreach ( [ '', '0' ] as $price ) {
		$html = card( [ 'price' => $price ], [ 'ask_link' => [ 'url' => 'https://wa.me/98?text={name} {sku}', 'is_external' => 'on' ] ] );
		T::contains( 'class="ck-card is-ask"', $html );
		T::contains( 'قیمت روز', $html );
		T::contains( 'text=' . rawurlencode( 'هولدر "VDI30"' ), $html );
		T::contains( 'target="_blank" rel="noopener"', $html );
		T::not_contains( 'add_to_cart', $html );
	}
	T::contains( 'class="ck-card__ask" href="https://shop.test/product/70"', card( [ 'price' => '' ] ), 'no link set: product page' );
} );

test( 'card: out of stock has no button', function () {
	$html = card( [ 'price' => '10', 'in_stock' => false ] );
	T::contains( 'is-out', $html );
	T::contains( 'ناموجود', $html );
	T::not_contains( '<a class="ck-card__a', $html );
} );

test( 'skeleton: parts, side by side parts and escaping', function () {
	$html = Skeleton::card( Skeleton::defaults() );
	T::contains( 'ck-sk__part--image', $html );
	T::contains( 'ck-sk__part--block', $html );
	T::eq( substr_count( $html, '<' ) - substr_count( $html, '</' ), substr_count( $html, '</' ), 'balanced markup' );
	T::not_contains( '<script', Skeleton::card( [ [ 'part' => '"><script>', 'width' => [ 'size' => '"><script>', 'unit' => '<script>' ] ] ] ) );
} );

test( 'items: condition term narrows the query', function () {
	$GLOBALS['wp_term_data'][31] = (object) [ 'term_id' => 31, 'name' => 'نو', 'parent' => 0, 'count' => 1, 'slug' => 'new', 'taxonomy' => 'pa_condition' ];
	$c = Config::from_settings( [], [ 'desktop' => null, 'mobile' => 767 ] );
	T::eq( [], Items::sanitize_filters( [ 'term' => 999 ] ), 'unknown term dropped' );
	T::eq( [], Items::sanitize_filters( [ 'term' => 'x' ] ) );
	T::false( isset( Items::query_args( $c, [ 'term' => 0 ] )['tax_query']['relation'] ) );
} );
