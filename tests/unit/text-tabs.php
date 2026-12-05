<?php
use Tekto_Core\Widgets\Text_Tabs\Text_Tabs;

function tt_render( array $settings = [], bool $editor = false ): string {
	$w = new Text_Tabs();
	$w->settings = widget_defaults( new Text_Tabs(), $settings );
	foreach ( array_keys( $w->settings['slides'] ) as $i ) {
		$w->children[] = ts_child( '<div class="e-con c' . $i . '">C' . $i . '</div>' );
	}
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'text tabs controls: balanced, unique, match fixture (no image controls)', function () {
	check_controls( new Text_Tabs(), 'text-tabs-controls.txt', [ 'includes/widgets/tab-slider/class-config.php' => [ 'tab_image_size', 'tab_placeholder' ] ] );
	$names = array_column( widget_log( new Text_Tabs() ), 1 );
	foreach ( [ 'tab_image_size', 'tab_placeholder', 'tile_size', 'ring_preset' ] as $gone ) {
		T::false( in_array( $gone, $names, true ), $gone );
	}
	foreach ( [ 'ink_mode', 'ink_fw', 'tt_active', 'base_color' ] as $has ) {
		T::true( in_array( $has, $names, true ), $has );
	}
} );

test( 'text tabs: own widget, design titles, one container per tab, calm defaults', function () {
	$w   = new Text_Tabs();
	$get = function ( $m ) use ( $w ) { $r = new ReflectionMethod( $w, $m ); $r->setAccessible( true ); return $r->invoke( $w ); };
	T::eq( 'tekto-text-tabs', $w->get_name() );
	T::eq( 7, count( $get( 'get_default_children_elements' ) ) );
	T::eq( 'تب 1', $get( 'get_default_children_elements' )[0]['settings']['_title'] );
	foreach ( widget_log( new Text_Tabs() ) as $c ) {
		if ( 'slides' === $c[1] ) {
			T::eq( [ 'ابزار اندازه گیری', 'ابزار لحیم کاری', 'ابزار دستی', 'کابل و سیم', 'کنتاکتور و رله', 'قطعات الکترونیک', 'تابلو برق' ], array_column( $c[2]['default'], 'tab_title' ) );
			T::eq( 'افزودن تب', $c[2]['button_text'] );
		}
		if ( in_array( $c[1], [ 'arrows', 'dots', 'autoplay' ], true ) ) {
			T::eq( '', $c[2]['default'], $c[1] );
		}
		if ( 'progress' === $c[1] ) {
			T::eq( 'ink', $c[2]['default'] );
		}
	}
	T::contains( "Widgets\\Text_Tabs\\Text_Tabs::class           => [ 'nested-elements' ]", file_get_contents( TEKTO_CORE_PATH . 'includes/class-widgets-manager.php' ) );
} );

test( 'text tabs: text-only tabs, sliding ink, no arrows/dots/autoplay by default', function () {
	$html = tt_render( [ 'slides' => ts_slides( 3 ) ] );
	T::contains( 'class="tk-ts tk-ts--fx-fade tk-ts--content-rise tk-ts--progress-ink tk-ts--dots-dynamic tk-ts--text tk-ts--intro" role="region" aria-label="تب‌ها"', $html );
	T::not_contains( 'aria-roledescription', $html );
	T::contains( 'aria-selected="true" tabindex="0" style="--i:0"><span class="tk-ts__name">تب 0</span></button>', $html );
	T::not_contains( 'tk-ts__tile', $html );
	T::not_contains( 'tk-ts__ph', $html );
	T::contains( '</button><span class="tk-ts__ink" aria-hidden="true"><span class="tk-ts__ink-fill"></span></span></div></div>', $html );
	T::contains( 'role="tabpanel" aria-labelledby="tk-ts-w123-t0"><div class="e-con c0">C0</div></div>', $html );
	T::not_contains( 'tk-ts__arrows', $html );
	T::not_contains( 'tk-ts__dots', $html );
	T::not_contains( 'has-autoplay', $html );
	T::contains( '&quot;effect&quot;:&quot;fade&quot;', $html );
} );

test( 'text tabs: options — autoplay with ink progress, ring falls back to ink, image ignored', function () {
	$html = tt_render( [ 'slides' => [ [ '_id' => 'a', 'tab_title' => 'الف', 'tab_image' => [ 'id' => 0, 'url' => 'https://shop.test/m.png' ] ], [ '_id' => 'b', 'tab_title' => 'ب' ] ], 'autoplay' => 'yes', 'progress' => 'ring', 'dots' => 'yes' ] );
	T::contains( 'tk-ts--progress-ink', $html );
	T::contains( 'has-autoplay', $html );
	T::contains( 'tk-ts__dots', $html );
	T::not_contains( '<img', $html );
	T::contains( 'tk-ts--progress-dots', tt_render( [ 'slides' => ts_slides( 2 ), 'progress' => 'dots' ] ) );
} );

test( 'tab slider unchanged: image tabs keep tile, no ink, slider semantics', function () {
	$html = ts_render( [ 'slides' => ts_slides( 2 ) ] );
	T::contains( 'tk-ts__tile', $html );
	T::not_contains( 'tk-ts__ink', $html );
	T::not_contains( 'tk-ts--text', $html );
	T::contains( 'aria-roledescription="اسلایدر"', $html );
} );
