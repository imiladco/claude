<?php
/** مارکاپ واقعی خلاصه + فهرست نظرات:  php reviews-fixture.php '{"summary":{},"list":{}}' */
require __DIR__ . '/../bootstrap.php';
foreach ( glob( __DIR__ . '/../unit/*.php' ) as $f ) {
	require_once $f;
}
wp_reset_test_state();
rv_fixture();
$in = json_decode( $argv[1] ?? '{}', true );
if ( ! empty( $in['empty'] ) ) {
	$GLOBALS['wc_products'][500]->review_count = 0;
}
echo rv_render( \Tekto_Core\Widgets\Reviews_Summary\Reviews_Summary::class, $in['summary'] ?? [] );
echo rv_render( \Tekto_Core\Widgets\Reviews\Reviews::class, $in['list'] ?? [] );
