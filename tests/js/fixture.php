<?php
/**
 * مارکاپ واقعی Renderer را برای تست جاوااسکریپت چاپ می‌کند، تا تست
 * مرورگری روی همان خروجی سرور اجرا شود نه یک کپی دستی.
 */
require __DIR__ . '/../bootstrap.php';
wp_reset_test_state();

use Tekto_Core\Products\Price_Data;
use Tekto_Core\Widgets\Product_Price\Config;
use Tekto_Core\Widgets\Product_Price\Renderer;

$settings = json_decode( $argv[1] ?? '{}', true ) + [
	'variable_prefix' => 'از',
	'free_text'       => 'رایگان',
	'stock_text'      => 'ناموجود',
	'show_old'        => 'yes',
	'show_badge'      => 'yes',
	'live_variation'  => 'yes',
	'currency_on_current' => 'yes',
	'badge_format'    => '%{percent}',
];

$price              = new Price_Data();
$price->current     = '100000';
$price->is_variable = true;

echo ( new Renderer( Config::from_settings( $settings ) ) )->render( $price, 42 );
