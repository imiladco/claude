<?php
/** مارکاپ واقعی برندها برای تست:  php brands-fixture.php '{"count":8,"settings":{}}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Brands\Config;
use Tekto_Core\Widgets\Brands\Renderer;

$in      = json_decode( $argv[1] ?? '{}', true );
$devices = [ 'desktop' => null, 'mobile' => 767 ];
$c       = Config::from_settings( ( $in['settings'] ?? [] ) + [ 'title' => 'برندها', 'show_arrows' => 'yes' ], $devices );
$items   = [];
for ( $i = 1; $i <= ( $in['count'] ?? 8 ); $i++ ) {
	$items[] = [ 'name' => 'B' . $i, 'url' => '#', 'logo' => '' ];
}
echo Renderer::render( $c, $items, [ 'swiper' => $c->swiper( $devices ) ], [ 'icon' => '', 'prev' => 'P', 'next' => 'N' ] );
