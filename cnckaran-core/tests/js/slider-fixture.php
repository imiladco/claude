<?php
/** مارکاپ واقعی اسلایدر برای تست جاوااسکریپت:  php slider-fixture.php '{"slides":3,"settings":{...}}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Cnckaran_Core\Widgets\Product_Slider\Config;
use Cnckaran_Core\Widgets\Product_Slider\Renderer;

$in      = json_decode( $argv[1] ?? '{}', true );
$devices = [ 'desktop' => null, 'tablet' => 1024, 'mobile' => 767 ];
$c       = Config::from_settings( ( $in['settings'] ?? [] ) + [ 'slides_per_view' => 4, 'slides_per_view_mobile' => 1.55, 'empty_text' => 'خالی', 'empty_desc' => '', 'skeleton_filter' => '' ], $devices );
$slides  = array_map( function ( $i ) { return '<div class="card">' . $i . '</div>'; }, range( 1, $in['slides'] ?? 6 ) );
$slides  = ( $in['slides'] ?? 6 ) > 0 ? $slides : [];

echo Renderer::render( $c, $slides, [ 'element' => 'e1', 'total' => 24, 'post' => 7, 'rest' => 'https://shop.test/wp-json/cnckaran/v1/product-slider', 'swiper' => $c->swiper( $devices ) ], [ 'prev' => 'P', 'next' => 'N' ] );
