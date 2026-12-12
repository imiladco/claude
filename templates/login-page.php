<?php
/**
 * صفحهٔ ورود تمیز دربان: فقط کارت ورود.
 *
 * قالب می‌تواند این فایل را با darban/login-page.php در پوشهٔ خودش بازنویسی کند.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$override = locate_template( 'darban/login-page.php' );
if ( $override ) {
	include $override;
	return;
}
$form = \Darban\Front\Form::render( [ 'context' => 'page' ] );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'dbn-page' ); ?>>
<?php wp_body_open(); ?>
<main class="dbn-page__main">
	<?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered by Form ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
