<?php
/**
 * جایگزین checkout/form-checkout.php برای مهمان، وقتی ورود پیش از پرداخت اجباری است.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
echo \Darvazeh\Woo\Integration::required_html(); // phpcs:ignore WordPress.Security.EscapeOutput
