<?php
/** مارکاپ واقعی اسلایدر تب‌دار برای تست:  php tab-slider-fixture.php '{"count":4,"settings":{}}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Tab_Slider\Config;
use Tekto_Core\Widgets\Tab_Slider\Renderer;

$in = json_decode( $argv[1] ?? '{}', true );
$s  = ( $in['settings'] ?? [] ) + [ 'slides' => [] ];
for ( $i = 0; $i < ( $in['count'] ?? 4 ); $i++ ) {
	$s['slides'][] = [ '_id' => 's' . $i, 'tab_title' => 'T' . $i ];
}
$c        = Config::from_settings( $s, ! empty( $in['text'] ) );
$children = [];
foreach ( $c->slides as $i => $slide ) {
	$children[] = '<div class="e-con"><div class="elementor-widget"><a href="#l' . $i . '">L' . $i . '</a></div></div>';
}
echo Renderer::render( $c, $children, [], [ 'prev' => 'P', 'next' => 'N' ], 'w1' );
