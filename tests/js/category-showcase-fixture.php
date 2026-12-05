<?php
/** مارکاپ واقعی نمایش دسته‌ها برای تست:  php category-showcase-fixture.php '{"count":8,"active":2,"settings":{}}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Category_Showcase\Config;
use Tekto_Core\Widgets\Category_Showcase\Renderer;

$in    = json_decode( $argv[1] ?? '{}', true );
$c     = Config::from_settings( $in['settings'] ?? [] );
$items = [];
for ( $i = 0; $i < ( $in['count'] ?? 8 ); $i++ ) {
	$items[] = [ 'key' => 'term-' . $i, 'name' => 'C' . $i, 'url' => '/c/' . $i, 'link' => [], 'img' => '', 'badge' => '', 'count' => 1, 'active' => ( $in['active'] ?? -1 ) === $i ];
}
echo Renderer::render( $c, $items, [ 'prev' => 'P', 'next' => 'N' ] );
