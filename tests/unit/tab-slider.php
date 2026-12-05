<?php
use Tekto_Core\Widgets\Tab_Slider\Config;
use Tekto_Core\Widgets\Tab_Slider\Tab_Slider;

/** فرزند تودرتو (کانتینر المنتور) که فقط HTML خودش را چاپ می‌کند */
function ts_child( string $html ) {
	return new class( $html ) { private $h; public function __construct( $h ) { $this->h = $h; } public function print_element() { echo $this->h; } };
}

function ts_render( array $settings = [], bool $editor = false, int $children = -1 ): string {
	$w = new Tab_Slider();
	$w->settings = widget_defaults( new Tab_Slider(), $settings );
	$n = $children < 0 ? count( $w->settings['slides'] ) : $children;
	for ( $i = 0; $i < $n; $i++ ) {
		$w->children[] = ts_child( '<div class="e-con c' . $i . '">C' . $i . '</div>' );
	}
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

function ts_slides( int $n ): array {
	$out = [];
	for ( $i = 0; $i < $n; $i++ ) {
		$out[] = [ '_id' => 'x' . $i, 'tab_title' => 'تب ' . $i, 'tab_image' => [ 'id' => 0, 'url' => '' ] ];
	}
	return $out;
}

test( 'tab slider controls: balanced, unique, match fixture', function () {
	check_controls( new Tab_Slider(), 'tab-slider-controls.txt', [ 'includes/widgets/tab-slider/class-config.php' => [] ] );
} );

test( 'tab slider: nested widget — one container per slide, design tabs by default', function () {
	$w   = new Tab_Slider();
	$get = function ( $m ) use ( $w ) { $r = new ReflectionMethod( $w, $m ); $r->setAccessible( true ); return $r->invoke( $w ); };
	T::eq( 4, count( $get( 'get_default_children_elements' ) ) );
	T::eq( 'container', $get( 'get_default_children_elements' )[0]['elType'] );
	T::eq( '.tk-ts__slide', $get( 'get_default_children_container_placeholder_selector' ) );
	T::eq( 'tab_title', $get( 'get_default_repeater_title_setting_key' ) );
	foreach ( widget_log( new Tab_Slider() ) as $c ) {
		if ( 'slides' === $c[1] ) {
			T::eq( 'nested-elements-repeater', $c[2]['type'] );
			T::eq( [ 'ابزار اندازه‌گیری', 'لحیم‌کاری', 'ابزار دستی', 'کابل و سیم' ], array_column( $c[2]['default'], 'tab_title' ) );
		}
	}
	T::true( \Tekto_Core\Requirements::has( 'nested-elements' ) );
} );

test( 'tab slider: tabs pattern, panels hold the containers, only the start slide is live', function () {
	$html = ts_render( [ 'slides' => ts_slides( 3 ) ] );
	T::contains( 'class="tk-ts tk-ts--fx-slide tk-ts--content-rise tk-ts--progress-ring tk-ts--dots-dynamic has-autoplay tk-ts--intro" role="region"', $html );
	T::contains( '<div class="tk-ts__tabs" role="tablist" aria-label="اسلایدر">', $html );
	T::contains( '<button type="button" class="tk-ts__tab is-active" role="tab" id="tk-ts-w123-t0" aria-controls="tk-ts-w123-p0" aria-selected="true" tabindex="0" style="--i:0">', $html );
	T::contains( 'aria-selected="false" tabindex="-1" style="--i:1"', $html );
	T::contains( '<span class="tk-ts__ph" aria-hidden="true">ت</span>', $html, 'no image → initial' );
	T::contains( '<div class="tk-ts__slide elementor-repeater-item-x0 is-active is-fresh" id="tk-ts-w123-p0" role="tabpanel" aria-labelledby="tk-ts-w123-t0"><div class="e-con c0">C0</div></div>', $html );
	T::contains( '<div class="tk-ts__slide elementor-repeater-item-x1" id="tk-ts-w123-p1" role="tabpanel" aria-labelledby="tk-ts-w123-t1" aria-hidden="true"><div class="e-con c1">C1</div></div>', $html );
	T::eq( 2, substr_count( $html, 'aria-hidden="true"><div class="e-con' ) );
	T::contains( 'class="tk-ts__arrow tk-ts__arrow--prev" aria-label="اسلاید قبلی"><span class="tk-icon tk-ts__arrow-icon" aria-hidden="true"><svg', $html );
	T::contains( '<button type="button" class="tk-ts__dot is-active" aria-label="تب 0" aria-current="true" style="--d:0">', $html );
	T::contains( 'style="--d:2"', $html );
	T::contains( '<span class="tk-ts__clock" aria-hidden="true"></span></div>', $html );
	T::contains( '&quot;autoplay&quot;:true,&quot;delay&quot;:6000', $html );
	T::contains( 'style="--tk-ts-speed:700ms;--tk-ts-ease:cubic-bezier(0.22, 0.8, 0.24, 1);--tk-ts-delay:6000ms;--tk-ts-stagger:90ms"', $html );
} );

test( 'tab slider: editor — no autoplay, no load intro (settings changes do not replay it)', function () {
	$html = ts_render( [ 'slides' => ts_slides( 2 ) ], true );
	T::not_contains( 'has-autoplay', $html );
	T::not_contains( 'tk-ts--intro', $html );
	T::not_contains( 'is-fresh', $html );
	T::contains( '&quot;autoplay&quot;:false', $html );
} );

test( 'tab slider: options — no tabs, start slide, no loop, effects and values clamped', function () {
	$html = ts_render( [ 'slides' => ts_slides( 3 ), 'show_tabs' => '', 'start_slide' => 3, 'loop' => '', 'effect' => 'curtain', 'content_motion' => 'none', 'progress' => 'dots', 'dots_dynamic' => '', 'intro' => '' ] );
	T::not_contains( 'tk-ts__tabs', $html );
	T::contains( 'class="tk-ts tk-ts--fx-curtain tk-ts--content-none tk-ts--progress-dots tk-ts--no-tabs has-autoplay"', $html );
	T::contains( 'role="group" aria-roledescription="اسلاید" aria-label="3 از 3"', $html );
	T::contains( 'elementor-repeater-item-x2 is-active"', $html );
	T::contains( 'tk-ts__arrow--next" aria-label="اسلاید بعدی" disabled>', $html, 'last slide without loop' );
	T::not_contains( 'tk-ts__arrow--prev" aria-label="اسلاید قبلی" disabled', $html );

	$c = Config::from_settings( [ 'slides' => ts_slides( 2 ), 'effect' => 'x', 'speed' => 99999, 'autoplay_delay' => [ 'size' => 10 ], 'start_slide' => 9, 'easing' => 'spring' ] );
	T::eq( [ 'slide', 3000, 1500, 1 ], [ $c->effect, $c->speed, $c->delay, $c->start ] );
	T::contains( 'cubic-bezier(0.34, 1.4, 0.64, 1)', $c->style() );
	T::eq( false, Config::from_settings( [ 'slides' => ts_slides( 1 ) ] )->script()['autoplay'], 'one slide never autoplays' );
	T::not_contains( 'tk-ts__dots', ts_render( [ 'slides' => ts_slides( 1 ) ] ) );
	T::not_contains( 'tk-ts__arrows', ts_render( [ 'slides' => ts_slides( 1 ) ] ) );
} );

test( 'tab slider: tab image, ids sanitised, escaping', function () {
	$html = ts_render( [ 'slides' => [ [ '_id' => 'a"b<c', 'tab_title' => '<b>x</b>', 'tab_image' => [ 'id' => 0, 'url' => 'https://shop.test/m.png' ] ] ], 'aria_label' => 'پیشنهاد "ویژه"' ] );
	T::contains( '<img class="tk-ts__img" src="https://shop.test/m.png" alt="" loading="lazy" decoding="async">', $html );
	T::contains( 'elementor-repeater-item-abc', $html );
	T::contains( '<span class="tk-ts__name">&lt;b&gt;x&lt;/b&gt;</span>', $html );
	T::contains( 'aria-label="پیشنهاد &quot;ویژه&quot;"', $html );
	T::not_contains( 'placeholder.png', ts_render( [ 'slides' => [ [ '_id' => 'p', 'tab_title' => 'p', 'tab_image' => [ 'id' => 0, 'url' => 'https://shop.test/wp-content/plugins/elementor/assets/images/placeholder.png' ] ] ] ] ) );
} );

test( 'tab slider: nothing to show → editor notice only; no-JS fallback stacks the slides', function () {
	T::eq( '', ts_render( [ 'slides' => [] ] ) );
	T::contains( 'tk-editor-notice', ts_render( [ 'slides' => [] ], true ) );
	ob_start();
	\Tekto_Core\Assets::noscript();
	$ns = ob_get_clean();
	T::contains( '.tk-ts .tk-ts__track{display:block!important}.tk-ts .tk-ts__slide{visibility:visible!important', $ns );
} );
