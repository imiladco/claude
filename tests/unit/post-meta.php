<?php
use Tekto_Core\Support\Jalali;
use Tekto_Core\Widgets\Post_Meta\Config;
use Tekto_Core\Widgets\Post_Meta\Items;
use Tekto_Core\Widgets\Post_Meta\Post_Meta;

function pm_post(): WP_Post {
	$GLOBALS['wp_users'][3] = [ 'display_name' => 'نیما معصومی' ];
	test_term( 40, 'ابزار و اندازه گیری' );
	test_term( 41, 'الکترونیک' );
	$GLOBALS['wp_post_terms'][200]['category'] = [ 41, 40 ];
	$GLOBALS['wp_the_id'] = 200;
	return new WP_Post( 200, 'post', [
		'post_title'    => 'مقاله',
		'post_author'   => 3,
		'post_date_gmt' => '2026-07-03 08:15:00', // ۱۱:۴۵ تهران
		'post_modified_gmt' => '2026-10-06 06:00:00',
		'post_content'  => str_repeat( 'کلمه ', 1150 ) . '[gallery ids="1"]',
		'comment_count' => 4,
	] );
}

function pm_render( array $settings = [] ): string {
	$w = new Post_Meta();
	$w->settings = widget_defaults( new Post_Meta(), $settings );
	ob_start();
	$w->render_public();
	return ob_get_clean();
}

function pm_item( array $row ): string {
	$c = Config::from_settings( [ 'items' => [ $row ] ] );
	return ( new Items( $c ) )->render( $c->items[0], pm_post() );
}

test( 'post meta controls: balanced, unique, match fixture', function () {
	check_controls( new Post_Meta(), 'post-meta-controls.txt', [ 'includes/widgets/post-meta/class-config.php' => [] ] );
} );

test( 'jalali: conversion, leap years and formatting', function () {
	T::eq( [ 1405, 4, 12 ], Jalali::from_gregorian( 2026, 7, 3 ) );
	T::eq( [ 1404, 1, 1 ], Jalali::from_gregorian( 2025, 3, 21 ) );
	T::eq( [ 1403, 12, 30 ], Jalali::from_gregorian( 2025, 3, 20 ) );
	T::eq( [ 1399, 10, 11 ], Jalali::from_gregorian( 2020, 12, 31 ) );
	T::true( Jalali::is_leap( 1403 ) );
	T::false( Jalali::is_leap( 1404 ) );
	$dt = new DateTimeImmutable( '2026-07-03 11:45:00' );
	T::eq( '12 تیر 1405', Jalali::format( 'j F Y', $dt ) );
	T::eq( 'جمعه 12 تیر', Jalali::format( 'l j F', $dt ) );
	T::eq( '1405/04/12 11:45 ق.ظ', Jalali::format( 'Y/m/d H:i A', $dt ) );
	T::eq( 'b 12', Jalali::format( '\\b j', $dt ), 'escaped letters stay literal' );
	T::eq( '۱۴۰۵/۰۴/۱۲', Jalali::digits( '1405/04/12' ) );
} );

test( 'post meta: default items like the design', function () {
	pm_post();
	$html = pm_render();
	T::contains( '<div class="tk-pm tk-pm--sep-line"><ul class="tk-pm__list">', $html );
	T::eq( 4, substr_count( $html, '<li class="tk-pm__item' ) );
	T::eq( 3, substr_count( $html, 'tk-pm__sep' ) );
	T::contains( '<span class="tk-pm__value">الکترونیک</span>', $html, 'one (first) category, not linked by default' );
	T::contains( '<time class="tk-pm__value" datetime="2026-07-03T11:45:00+03:30"><span class="tk-pm__date">۱۲ تیر ۱۴۰۵</span><span class="tk-pm__dt-sep">،</span><span class="tk-pm__time">۱۱:۴۵</span></time>', $html );
	T::contains( '<img class="tk-pm__avatar" src="data:image/svg+xml;charset=utf-8,', $html, 'no gravatar, no default image: initial letter' );
	T::contains( '<span class="tk-pm__value">نیما معصومی</span>', $html );
	T::contains( 'tk-pm__item--reading_time is-boxed', $html );
	T::contains( 'tk-pm__item--category is-plain', $html );
	T::contains( '<span class="tk-icon tk-pm__icon" aria-hidden="true"><svg', $html );
	T::contains( '<span class="tk-pm__value"><strong class="tk-pm__num">۶</strong> دقیقه مطالعه</span>', $html, '1150 words / 200 = 6 minutes' );
} );

test( 'post meta: category options', function () {
	T::contains( 'ابزار و اندازه گیری</a>', pm_item( [ 'type' => 'category', 'terms' => 'all', 'linked' => 'yes' ] ) );
	T::contains( '<span class="tk-pm__terms-sep">، </span>', pm_item( [ 'type' => 'category', 'terms' => 'all' ] ) );
	$GLOBALS['wp_meta'][200]['_yoast_wpseo_primary_category'] = 40;
	T::contains( '<span class="tk-pm__value">ابزار و اندازه گیری</span>', pm_item( [ 'type' => 'category' ] ), 'primary category' );
	T::eq( '', pm_item( [ 'type' => 'category', 'taxonomy' => 'post_tag' ] ), 'no terms = item hidden' );
	T::contains( '<span class="tk-pm__before">دسته:</span>', pm_item( [ 'type' => 'category', 'before' => 'دسته:' ] ) );
} );

test( 'post meta: date options', function () {
	T::contains( '۱۴۰۵/۰۷/۱۴', pm_item( [ 'type' => 'date', 'date_source' => 'modified', 'date_format' => 'Y/m/d', 'show_time' => '' ] ) );
	T::not_contains( 'tk-pm__time', pm_item( [ 'type' => 'date', 'show_time' => '' ] ) );
	$c = Config::from_settings( [ 'persian_digits' => '', 'items' => [ [ 'type' => 'date', 'calendar' => 'gregorian', 'date_format' => 'custom', 'date_custom' => 'j F Y', 'time_format' => 'g:i A', 'dt_sep' => ' - ' ] ] ] );
	T::contains( '<span class="tk-pm__date">3 July 2026</span><span class="tk-pm__dt-sep"> - </span><span class="tk-pm__time">11:45 AM</span>', ( new Items( $c ) )->render( $c->items[0], pm_post() ) );
	$icon = pm_item( [ 'type' => 'date', 'date_style' => 'icon', 'show_time' => 'yes' ] );
	T::contains( '<span class="tk-icon tk-pm__icon" aria-hidden="true"><svg', $icon, 'calendar icon by default' );
	T::contains( '<path d="M16 3v4"/>', $icon );
	T::contains( '<span class="tk-pm__date">۱۲ تیر ۱۴۰۵</span></time>', $icon, 'no time in the icon style' );
	T::not_contains( '<svg', pm_item( [ 'type' => 'date', 'date_style' => 'icon', 'icon_type' => 'none' ] ) );
	T::not_contains( '<svg', pm_item( [ 'type' => 'date' ] ), 'date-time style: no icon' );
	Items::$now = new DateTimeImmutable( '2026-07-06 12:00:00', wp_timezone() );
	T::contains( '>۳ روز پیش</time>', pm_item( [ 'type' => 'date', 'date_format' => 'relative' ] ) );
	Items::$now = null;
	T::eq( '۵ دقیقه پیش', Jalali::digits( Items::relative( new DateTimeImmutable( '2026-01-01 10:00' ), new DateTimeImmutable( '2026-01-01 10:05:30' ) ) ) );
	T::eq( 'لحظاتی پیش', Items::relative( new DateTimeImmutable( '2026-01-01 10:00' ), new DateTimeImmutable( '2026-01-01 10:00:20' ) ) );
} );

test( 'post meta: author avatar — real profile picture, else default image, else initial', function () {
	// Gravatar ندارد (۴۰۴) → تصویر پیش‌فرض از همین سایت، بدون Gravatar
	$html = pm_item( [ 'type' => 'author', 'default_avatar' => [ 'id' => 9, 'url' => 'x' ] ] );
	T::contains( '<img class="tk-pm__avatar" src="https://shop.test/img-9-thumbnail.png" alt="" width="64" height="64" decoding="async">', $html );
	T::eq( [ 'https://secure.gravatar.com/avatar/h3?d=404&s=8' ], $GLOBALS['wp_http'], 'existence checked once with d=404' );
	pm_item( [ 'type' => 'author' ] );
	T::eq( 1, count( $GLOBALS['wp_http'] ), 'result cached' );

	// Gravatar دارد → همان، با جایگزین در مرورگر
	wp_reset_test_state();
	$GLOBALS['wp_http_reply'] = [ 'response' => [ 'code' => 200 ] ];
	$html = pm_item( [ 'type' => 'author', 'default_avatar' => [ 'id' => 9 ] ] );
	T::contains( 'src="https://secure.gravatar.com/avatar/h3?s=96&amp;d=404"', $html );
	T::contains( 'onerror="this.onerror=null;this.src=this.getAttribute(\'data-fallback\')" data-fallback="https://shop.test/img-9-thumbnail.png"', $html );

	// Gravatar در دسترس نیست (خطای شبکه) → پیش‌فرض، و فقط یک روز ذخیره
	wp_reset_test_state();
	$GLOBALS['wp_http_reply'] = new WP_Error();
	T::contains( 'src="https://shop.test/img-9-thumbnail.png"', pm_item( [ 'type' => 'author', 'default_avatar' => [ 'id' => 9 ] ] ) );
	T::eq( DAY_IN_SECONDS, array_values( $GLOBALS['wp_transient_ttl'] )[0] );

	// افزونهٔ آواتار محلی → همان، بدون بررسی Gravatar
	wp_reset_test_state();
	$GLOBALS['wp_avatar_urls'][3] = 'https://shop.test/uploads/nima.jpg';
	T::contains( 'src="https://shop.test/uploads/nima.jpg"', pm_item( [ 'type' => 'author' ] ) );
	T::eq( [], $GLOBALS['wp_http'] );

	// «همیشه پیش‌فرض»: هیچ درخواستی
	wp_reset_test_state();
	T::contains( 'src="https://shop.test/img-9-thumbnail.png"', pm_item( [ 'type' => 'author', 'default_avatar' => [ 'id' => 9 ], 'avatar_source' => 'default' ] ) );
	T::eq( [], $GLOBALS['wp_http'] );

	// بدون تصویر پیش‌فرض: دایرهٔ حرف اول (SVG درون‌خطی، امن)
	$svg = rawurldecode( substr( \Tekto_Core\Widgets\Post_Meta\Avatar::initial( 'نیما <b>' ), strlen( 'data:image/svg+xml;charset=utf-8,' ) ) );
	T::contains( '>ن</text>', $svg );
	T::not_contains( '<b>', $svg );

	T::not_contains( 'tk-pm__avatar', pm_item( [ 'type' => 'author', 'avatar' => '' ] ) );
	T::contains( '<a class="tk-pm__link" href="https://shop.test/author/3/">', pm_item( [ 'type' => 'author', 'linked' => 'yes' ] ) );
} );

test( 'post meta: reading time, comments, custom and per-item shape', function () {
	T::contains( '<strong class="tk-pm__num">۳</strong> دقیقه مطالعه', pm_item( [ 'type' => 'reading_time', 'wpm' => 400 ] ) );
	$GLOBALS['wp_meta'][200]['rt'] = '12';
	T::contains( '<strong class="tk-pm__num">۱۲</strong>', pm_item( [ 'type' => 'reading_time', 'rt_meta' => 'rt' ] ) );
	T::contains( 'زمان مطالعه: <strong class="tk-pm__num">۶</strong> دقیقه', pm_item( [ 'type' => 'reading_time', 'rt_text' => 'زمان مطالعه: %s دقیقه' ] ) );
	T::eq( 1, Items::minutes( '', 200 ) );
	$badge = pm_item( [ 'type' => 'reading_time', 'rt_style' => 'badge' ] );
	T::contains( '<span class="tk-icon tk-pm__icon" aria-hidden="true"><svg', $badge, 'stopwatch' );
	T::contains( '<span class="tk-pm__value tk-pm__badge-value"><strong class="tk-pm__num" aria-hidden="true">۶</strong><span class="tk-pm__sr">۶ دقیقه مطالعه</span></span>', $badge );
	T::contains( '<span class="tk-pm__badge-label" aria-hidden="true">دقیقه</span>', pm_item( [ 'type' => 'reading_time', 'rt_style' => 'badge', 'rt_badge_label' => 'دقیقه' ] ) );
	T::contains( '<strong class="tk-pm__num">۴</strong> دیدگاه', pm_item( [ 'type' => 'comments' ] ) );
	T::contains( '<a class="tk-pm__link" href="https://ex.test/" target="_blank" rel="noopener">ارسال رایگان</a>', pm_item( [ 'type' => 'custom', 'text' => 'ارسال رایگان', 'link' => [ 'url' => 'https://ex.test/', 'is_external' => 'on' ] ] ) );
	T::eq( '', pm_item( [ 'type' => 'custom', 'text' => '' ] ) );
	T::not_contains( '<svg', pm_item( [ 'type' => 'reading_time', 'icon_type' => 'none' ] ) );
	T::contains( '<svg', pm_item( [ 'type' => 'date', 'icon_type' => 'design' ] ), 'calendar icon on request' );

	pm_post();
	$html = pm_render( [ 'shape' => 'boxed', 'separator' => 'none', 'persian_digits' => '', 'items' => [ [ '_id' => 'a', 'type' => 'category', 'hide_mobile' => 'yes' ], [ '_id' => 'b', 'type' => 'date', 'shape' => 'plain' ] ] ] );
	T::contains( 'tk-pm__item--category is-boxed elementor-repeater-item-a is-hide-mobile', $html );
	T::contains( 'tk-pm__item--date is-plain', $html );
	T::not_contains( 'tk-pm__sep', $html );
	T::contains( '12 تیر 1405', $html );
	T::contains( 'tk-pm__item--reading_time is-badge', pm_render( [ 'shape' => 'boxed', 'items' => [ [ '_id' => 'r', 'type' => 'reading_time', 'rt_style' => 'badge' ] ] ] ), 'badge overrides the shape' );
} );
