<?php
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Icon_Box\Config;
use Tekto_Core\Widgets\Icon_Box\Icon_Box;
use Tekto_Core\Widgets\Icon_Box\Renderer;

function icon_box_render( array $settings = [] ): string {
	$w = new Icon_Box();
	$w->settings = widget_defaults( new Icon_Box(), $settings );
	ob_start();
	$w->render_public();
	return ob_get_clean();
}

test( 'icon box controls: balanced, unique, match fixture', function () {
	check_controls( new Icon_Box(), 'icon-box-controls.txt', [ 'includes/widgets/icon-box/class-config.php' => [] ] );
} );

test( 'icon box: design defaults render shield with accent check, title and description', function () {
	$html = icon_box_render();
	T::contains( '<div class="tk-ib">', $html );
	T::contains( '<div class="tk-ib__media"><span class="tk-icon tk-ib__icon" aria-hidden="true"><svg', $html );
	T::contains( 'class="tk-icon-accent" d="M9 12l2 2l4-4"', $html );
	T::contains( '<h3 class="tk-ib__title">ضمانت اصالت کالا</h3>', $html );
	T::contains( '<p class="tk-ib__desc">قطعه اصلی از شبکه تأمین معتبر</p>', $html );
	T::false( strpos( $html, '<a' ) !== false, 'no link by default' );
} );

test( 'icon box: every design icon option exists in Icons', function () {
	foreach ( widget_log( new Icon_Box() ) as $c ) {
		if ( 'design_icon' === $c[1] ) {
			foreach ( array_keys( $c[2]['options'] ) as $name ) {
				T::true( '' !== Icons::design( $name ), "missing design icon {$name}" );
			}
			T::eq( count( Icons::names() ) - 2, count( $c[2]['options'] ), 'all but the chevrons' );
		}
	}
} );

test( 'icon box: link wraps title and stretches over the box or stays on title', function () {
	$html = icon_box_render( [ 'link' => [ 'url' => 'https://shop.test/x', 'is_external' => 'on' ] ] );
	T::contains( 'class="tk-ib has-link is-link-box"', $html );
	T::contains( '<h3 class="tk-ib__title"><a class="tk-ib__link" href="https://shop.test/x" target="_blank">ضمانت اصالت کالا</a></h3>', $html );

	$html = icon_box_render( [ 'link' => [ 'url' => 'https://shop.test/x' ], 'link_area' => 'title' ] );
	T::contains( 'class="tk-ib has-link is-link-title"', $html );

	// بدون عنوان لینکی ساخته نمی‌شود (جایی برای لینک دسترس‌پذیر نیست)
	$html = icon_box_render( [ 'link' => [ 'url' => 'https://shop.test/x' ], 'title' => '' ] );
	T::contains( '<div class="tk-ib">', $html );
	T::false( strpos( $html, '<a' ) !== false );
} );

test( 'icon box: media types none, custom, image', function () {
	$html = icon_box_render( [ 'media_type' => 'none' ] );
	T::contains( 'class="tk-ib is-no-media"', $html );
	T::false( strpos( $html, 'tk-ib__media' ) !== false );

	$html = icon_box_render( [ 'media_type' => 'custom', 'original_colors' => 'yes' ] );
	T::contains( 'tk-icon tk-ib__icon is-original-colors', $html );

	$html = icon_box_render( [ 'media_type' => 'image', 'image' => [ 'id' => 7, 'url' => 'https://shop.test/a.png' ] ] );
	T::contains( '<img src="https://shop.test/logo-7-full.png" class="tk-ib__image" alt="ضمانت اصالت کالا"', $html );

	$html = icon_box_render( [ 'media_type' => 'image', 'image' => [ 'id' => 0, 'url' => 'https://shop.test/a.png' ], 'image_alt' => 'سپر' ] );
	T::contains( '<img class="tk-ib__image" src="https://shop.test/a.png" alt="سپر"', $html );

	// تصویر خالی = بدون بخش آیکون
	$html = icon_box_render( [ 'media_type' => 'image', 'image' => [ 'id' => 0, 'url' => '' ] ] );
	T::contains( 'is-no-media', $html );

	// مقدار نامعتبر → طرح
	T::eq( 'design', Config::from_settings( [ 'media_type' => 'evil' ] )->media );
	T::eq( 'shield-check', Config::from_settings( [ 'design_icon' => '../x' ] )->design_icon );
} );

test( 'icon box: tags whitelisted, description keeps line breaks and safe tags only', function () {
	$html = icon_box_render( [ 'title_tag' => 'script', 'description_tag' => 'div', 'description' => "خط ۱\n<strong>خط ۲</strong><script>x</script>", 'title' => '<b>T</b>' ] );
	T::contains( '<h3 class="tk-ib__title">&lt;b&gt;T&lt;/b&gt;</h3>', $html );
	T::contains( '<div class="tk-ib__desc">خط ۱<br>' . "\n" . '<strong>خط ۲</strong>x</div>', $html );

	T::eq( '', icon_box_render( [ 'media_type' => 'none', 'title' => '', 'description' => '' ] ) );
} );

test( 'icon box: layout dictionary drives flex variables per device', function () {
	foreach ( widget_log( new Icon_Box() ) as $c ) {
		if ( 'layout' === $c[1] ) {
			T::eq( 'responsive', $c[0] );
			T::contains( '--tk-ib-dir: row;', $c[2]['selectors_dictionary']['start'] );
			T::contains( '--tk-ib-dir: column;', $c[2]['selectors_dictionary']['top'] );
			T::contains( '--tk-ib-dir: row-reverse;', $c[2]['selectors_dictionary']['end'] );
			T::contains( '--tk-ib-dir: column-reverse;', $c[2]['selectors_dictionary']['bottom'] );
		}
		if ( 'icon_hover_animation' === $c[1] ) {
			T::eq( 'tk-ib-anim-', $c[2]['prefix_class'] );
			$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/icon-box.css' );
			foreach ( array_filter( array_keys( $c[2]['options'] ) ) as $anim ) {
				T::contains( '.tk-ib-anim-' . $anim . ' .tk-ib:hover', $css );
			}
		}
	}
} );
