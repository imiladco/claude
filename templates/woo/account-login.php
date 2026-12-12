<?php
/**
 * جایگزین myaccount/form-login.php ووکامرس: ورود و ثبت‌نام با دروازه.
 * قالب می‌تواند با woocommerce/myaccount/form-login.php خودش بازنویسی کند؛
 * در آن صورت ووکامرس پیش از این فیلتر فایل قالب را برمی‌دارد.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
do_action( 'woocommerce_before_customer_login_form' );
echo \Darvazeh\Front\Form::render( // phpcs:ignore WordPress.Security.EscapeOutput
	[
		'context'  => 'account',
		'redirect' => wc_get_page_permalink( 'myaccount' ),
	]
);
do_action( 'woocommerce_after_customer_login_form' );
