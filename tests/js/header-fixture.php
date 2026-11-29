<?php
/** مارکاپ واقعی سربرگ (+ اسلایدر) برای تست:  php header-fixture.php '{"sync":"s","slider":true}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Product_Slider\Config as Slider_Config;
use Tekto_Core\Widgets\Product_Slider\Renderer as Slider_Renderer;
use Tekto_Core\Widgets\Section_Header\Config;
use Tekto_Core\Widgets\Section_Header\Renderer;
use Tekto_Core\Widgets\Section_Header\Tabs;
use Tekto_Core\Widgets\Sort_Header\Config as Sort_Config;
use Tekto_Core\Widgets\Sort_Header\Renderer as Sort_Renderer;

$in = json_decode( $argv[1] ?? '{}', true );
test_term( 10, 'ابزار', 5 );
test_term( 11, 'لحیم', 3 );
test_term( 12, 'کابل', 2 );

if ( ! empty( $in['sort'] ) ) {
	$sc = Sort_Config::from_settings( [ 'title' => 'ابزار', 'sort_options' => [ [ 'label' => 'فروش ویژه', 'sort' => 'on_sale' ], [ 'label' => 'جدید ترین', 'sort' => 'date' ], [ 'label' => 'ارزان ترین', 'sort' => 'price' ] ], 'active_option' => 2, 'show_options' => 'yes', 'sync_id' => $in['sync'] ?? 's', 'apply_on_load' => ! empty( $in['apply'] ) ? 'yes' : '' ] );
	echo Sort_Renderer::render( $sc, [ 'icon' => '', 'link_icon' => '' ], [] );
}

if ( ! empty( $in['no_tabs'] ) ) {
	goto slider;
}

$c = Config::from_settings( [ 'title' => 'جدید', 'categories' => [ 10, 11, 12 ], 'show_tabs' => 'yes', 'show_all' => 'yes', 'all_text' => 'همه', 'show_link' => 'yes', 'link_text' => 'مشاهده همه', 'link_follows_tab' => 'yes', 'sync_id' => $in['sync'] ?? 's' ] );
echo Renderer::render( $c, Tabs::build( $c ), [ 'icon' => '', 'link_icon' => '' ], [ 'href' => 'https://shop.test/shop/' ] );

slider:
if ( ! empty( $in['slider'] ) ) {
	$devices = [ 'desktop' => null, 'mobile' => 767 ];
	$sc      = Slider_Config::from_settings( [ 'sync_id' => $in['sync'] ?? 's' ], $devices );
	echo Slider_Renderer::render( $sc, [ '<p>1</p>', '<p>2</p>' ], [ 'element' => 'e1', 'post' => 7, 'rest' => 'https://shop.test/wp-json/tekto/v1/product-slider', 'swiper' => $sc->swiper( $devices ) ], [ 'prev' => 'P', 'next' => 'N' ] );
}
