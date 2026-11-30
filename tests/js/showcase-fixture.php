<?php
/** مارکاپ واقعی ویترین مقالات برای تست:  php showcase-fixture.php '{"count":5,"settings":{}}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Post_Showcase\Config;
use Tekto_Core\Widgets\Post_Showcase\Renderer;

$in      = json_decode( $argv[1] ?? '{}', true );
$devices = [ 'desktop' => null, 'tablet' => 1024, 'mobile' => 767 ];
$c       = Config::from_settings( $in['settings'] ?? [], $devices );
$slides  = [];
for ( $i = 1; $i <= ( $in['count'] ?? 5 ); $i++ ) {
	$slides[] = [ 'normal' => '<a href="/p' . $i . '">N' . $i . '</a>', 'featured' => '<a href="/p' . $i . '">F' . $i . '</a>' ];
}
echo Renderer::render( $c, $slides, '', Renderer::data( $c, $devices ), [ 'prev' => 'P', 'next' => 'N' ] );
