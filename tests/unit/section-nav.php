<?php
use Tekto_Core\Widgets\Section_Nav\Renderer;
use Tekto_Core\Widgets\Section_Nav\Section_Nav;

function sn_render( array $settings = [], bool $editor = false ): string {
	$w = new Section_Nav();
	$w->settings = widget_defaults( new Section_Nav(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'section nav controls: balanced, unique, match fixture', function () {
	check_controls( new Section_Nav(), 'section-nav-controls.txt', [] );
} );

test( 'section nav: design tabs by default, first active, id targets as real links, config', function () {
	$html = sn_render();
	T::contains( '<div class="tk-sn" data-tk-sn="{&quot;hide&quot;:true,&quot;appearAt&quot;:&quot;widget&quot;,&quot;hideAfter&quot;:true,&quot;auto&quot;:true,&quot;hash&quot;:false,&quot;editor&quot;:false}">', $html );
	T::contains( '<div class="tk-sn__spacer" aria-hidden="true"></div><nav class="tk-sn__bar" aria-label="بخش‌های صفحه"><div class="tk-sn__track">', $html );
	T::contains( '<a class="tk-sn__item is-active" href="#description" data-target="#description, .elementor-widget-tekto-content', $html );
	T::contains( 'aria-current="true"><span class="tk-sn__dot" aria-hidden="true"></span><span class="tk-sn__text">توضیحات</span></a>', $html );
	T::eq( 5, substr_count( $html, 'class="tk-sn__item' ) );
	foreach ( [ 'مشخصات فنی', 'محصولات مشابه', 'سوالات متداول', 'نظرات کاربران' ] as $l ) {
		T::contains( '<span class="tk-sn__text">' . $l . '</span>', $html );
	}
	T::eq( 1, substr_count( $html, 'is-active' ) );
} );

test( 'section nav: custom items, selector-only targets get href #, empty labels skipped, editor flag', function () {
	$html = Renderer::render( [ [ 'label' => 'الف', 'target' => '.box' ], [ 'label' => 'ب<i>', 'target' => '#b-2' ] ], [ 'editor' => true ] );
	T::contains( 'tk-sn is-editor', $html );
	T::contains( 'href="#" data-target=".box"', $html );
	T::contains( 'href="#b-2"', $html );
	T::contains( 'ب&lt;i&gt;', $html );
	T::eq( '', sn_render( [ 'items' => [ [ 'label' => '', 'target' => '#x' ] ] ] ) );
	T::contains( 'tk-editor-notice', sn_render( [ 'items' => [] ], true ) );
} );
