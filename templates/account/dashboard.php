<?php
/**
 * پیشخوان «حساب کاربری من» — پوستهٔ تکتو (جای myaccount/dashboard.php ووکامرس).
 * هوک‌های ووکامرس همان‌جای قالب اصلی صدا زده می‌شوند تا افزونه‌های دیگر کار کنند.
 */
defined( 'ABSPATH' ) || exit;

$tk_user = isset( $current_user ) && $current_user instanceof WP_User ? $current_user : wp_get_current_user();
echo \Tekto_Core\Account\Dashboard::html( \Tekto_Core\Account\Dashboard::data( $tk_user ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_after_my_account' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
