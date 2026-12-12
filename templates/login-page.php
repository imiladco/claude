<?php
/**
 * صفحهٔ ورود تمیز دروازه: فقط کارت ورود.
 *
 * قالب می‌تواند این فایل را با darvazeh/login-page.php در پوشهٔ خودش بازنویسی کند.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$override = locate_template( 'darvazeh/login-page.php' );
if ( $override ) {
	include $override;
	return;
}
$form = \Darvazeh\Front\Form::render( [ 'context' => 'page' ] );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'dvz-page' ); ?>>
<?php wp_body_open(); ?>
<main class="dvz-page__main">
	<?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered by Form ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
