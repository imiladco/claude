<?php
/** مارکاپ واقعی سربرگ (+ اسلایدر) برای تست:  php header-fixture.php '{"sync":"s","slider":true}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Cnckaran_Core\Widgets\Product_Slider\Config as Slider_Config;
use Cnckaran_Core\Widgets\Product_Slider\Renderer as Slider_Renderer;
use Cnckaran_Core\Widgets\Section_Header\Config;
use Cnckaran_Core\Widgets\Section_Header\Renderer;
use Cnckaran_Core\Widgets\Section_Header\Tabs;

$in = json_decode( $argv[1] ?? '{}', true );
test_term( 10, 'ابزار', 5 );
test_term( 11, 'لحیم', 3 );
test_term( 12, 'کابل', 2 );

$c = Config::from_settings( ( $in['settings'] ?? [] ) + [ 'title' => 'جدید', 'categories' => [ 10, 11, 12 ], 'show_tabs' => 'yes', 'show_all' => 'yes', 'all_text' => 'همه', 'show_link' => 'yes', 'link_text' => 'مشاهده همه', 'link_follows_tab' => 'yes', 'sync_id' => $in['sync'] ?? 's' ] + [
	'cond_items' => [ [ 'cond_label' => 'همه', 'cond_type' => 'all' ], [ 'cond_label' => 'نو', 'cond_term' => 31 ], [ 'cond_label' => 'استوک', 'cond_term' => 32 ] ],
] );
echo Renderer::render( $c, Tabs::build( $c ), [ 'icon' => '', 'link_icon' => '' ], [ 'href' => 'https://shop.test/shop/' ] );

if ( ! empty( $in['slider'] ) ) {
	$devices = [ 'desktop' => null, 'mobile' => 767 ];
	$sc      = Slider_Config::from_settings( [ 'sync_id' => $in['sync'] ?? 's', 'skeleton_filter' => '' ], $devices );
	echo Slider_Renderer::render( $sc, [ '<p>1</p>', '<p>2</p>' ], [ 'element' => 'e1', 'total' => 24, 'post' => 7, 'rest' => 'https://shop.test/wp-json/cnckaran/v1/product-slider', 'swiper' => $sc->swiper( $devices ) ], [ 'prev' => 'P', 'next' => 'N' ] );
}
