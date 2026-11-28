<?php
/** مارکاپ واقعی اسلایدر برای تست جاوااسکریپت:  php slider-fixture.php '{"slides":3,"settings":{...}}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Product_Slider\Config;
use Tekto_Core\Widgets\Product_Slider\Renderer;

$in      = json_decode( $argv[1] ?? '{}', true );
$devices = [ 'desktop' => null, 'tablet' => 1024, 'mobile' => 767 ];
$c       = Config::from_settings( ( $in['settings'] ?? [] ) + [ 'slides_per_view' => 4, 'slides_per_view_mobile' => 1.85, 'empty_text' => 'خالی' ], $devices );
$slides  = array_map( function ( $i ) { return '<div class="card">' . $i . '</div>'; }, range( 1, $in['slides'] ?? 6 ) );
$slides  = ( $in['slides'] ?? 6 ) > 0 ? $slides : [];

echo Renderer::render( $c, $slides, [ 'element' => 'e1', 'post' => 7, 'rest' => 'https://shop.test/wp-json/tekto/v1/product-slider', 'swiper' => $c->swiper( $devices ) ], [ 'prev' => 'P', 'next' => 'N' ] );
