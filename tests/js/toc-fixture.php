<?php
/** مارکاپ واقعی فهرست مطالب:  php toc-fixture.php '{"settings":{},"content":"..."}' */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Toc\Toc;

$in = json_decode( $argv[1] ?? '{}', true );
$GLOBALS['wp_the_id'] = 400;
new WP_Post( 400, 'post', [ 'post_content' => $in['content'] ?? '' ] );
$w = new Toc();
$s = [];
foreach ( ( function ( $w ) { $m = new ReflectionMethod( $w, 'register_controls' ); $m->setAccessible( true ); $m->invoke( $w ); return $w->log; } )( new Toc() ) as $c ) {
	if ( array_key_exists( 'default', $c[2] ) ) { $s[ $c[1] ] = $c[2]['default']; }
}
$w->settings = ( $in['settings'] ?? [] ) + $s;
$w->render_public();
if ( ! empty( $in['slugs'] ) ) {
	echo "\n<!--SLUGS:" . wp_json_encode( array_map( [ \Tekto_Core\Widgets\Content\Enhancer::class, 'slug' ], $in['slugs'] ) ) . '-->';
}
