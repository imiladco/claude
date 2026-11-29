<?php
/** مارکاپ واقعی سربرگ فیلتر + لیست محصولات برای تست */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Widgets\Product_List\Config;
use Tekto_Core\Widgets\Product_List\Renderer;
use Tekto_Core\Widgets\Section_Header\Config as H_Config;
use Tekto_Core\Widgets\Section_Header\Renderer as H_Renderer;
use Tekto_Core\Widgets\Section_Header\Tabs;

test_term( 10, 'ابزار', 5 );
test_term( 11, 'لحیم', 3 );
$h = H_Config::from_settings( [ 'title' => 'پیشنهادی', 'categories' => [ 10, 11 ], 'show_tabs' => 'yes', 'show_all' => 'yes', 'all_text' => 'همه', 'sync_id' => 'rec' ] );
echo H_Renderer::render( $h, Tabs::build( $h ), [ 'icon' => '', 'link_icon' => '' ], [] );

$devices = [ 'desktop' => null, 'mobile' => 767 ];
$c = Config::from_settings( [ 'sync_id' => 'rec', 'show_more' => 'yes', 'more_text' => 'مشاهده همه', 'empty_text' => 'خالی' ], $devices );
echo Renderer::render( $c, [ '<p>A</p>', '<p>B</p>', '<p>C</p>' ], [ 'element' => 'l1', 'post' => 9, 'rest' => 'https://shop.test/?rest_route=/tekto/v1/product-slider' ], '', '<span class="tk-icon">›</span>', [ 'href' => 'https://shop.test/shop/' ] );
