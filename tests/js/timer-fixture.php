<?php
/**
 * مارکاپ واقعی تایمر برای تست جاوااسکریپت.
 *   php timer-fixture.php '{"settings":{...},"end":123,"cycle":0,"visitor":0,"now":100}'
 */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Offer_Timer\Config;
use Tekto_Core\Widgets\Offer_Timer\Renderer;
use Tekto_Core\Widgets\Offer_Timer\Schedule;

$in = json_decode( $argv[1] ?? '{}', true );

$s          = new Schedule();
$s->end     = $in['end'];
$s->cycle   = $in['cycle'] ?? 0;
$s->visitor = $in['visitor'] ?? 0;

echo ( new Renderer( Config::from_settings( ( $in['settings'] ?? [] ) + [ 'title' => 'T', 'show_link' => '' ] ) ) )->render( $s, $in['now'], $in['id'] ?? 'w1', [], [], true );
