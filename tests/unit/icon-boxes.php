<?php
use Tekto_Core\Widgets\Icon_Boxes\Config;
use Tekto_Core\Widgets\Icon_Boxes\Icon_Boxes;

function icon_boxes_render( array $settings = [], bool $editor = false ): string {
	$w = new Icon_Boxes();
	$w->settings = widget_defaults( new Icon_Boxes(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

/** آیتم کامل مثل خروجی المنتور (پیش‌فرض فیلدها روی هر آیتم) */
function ibs_item( array $o = [] ): array {
	static $n = 0;
	return $o + [ '_id' => 'i' . ( ++$n ), 'media_type' => 'design', 'design_icon' => 'shield-check', 'title' => 'عنوان', 'description' => 'توضیح', 'link' => [ 'url' => '' ], 'link_area' => 'box' ];
}

test( 'icon boxes controls: balanced, unique, match fixture', function () {
	check_controls( new Icon_Boxes(), 'icon-boxes-controls.txt', [ 'includes/widgets/icon-boxes/class-config.php' => [] ] );
} );

test( 'icon boxes: design row — four benefit items, separators only between them', function () {
	$items = [];
	foreach ( widget_log( new Icon_Boxes() ) as $c ) {
		if ( 'boxes' === $c[1] ) {
			$items = $c[2]['default'];
			T::eq( 'repeater', $c[2]['type'] );
		}
	}
	T::eq( [ 'shield-check', 'truck', 'return', 'headset' ], array_column( $items, 'design_icon' ) );
	T::eq( [ 'ضمانت اصالت کالا', 'ارسال به سراسر ایران', 'بازگشت کالا', 'پشتیبانی فنی' ], array_column( $items, 'title' ) );

	$full = [];
	foreach ( $items as $i => $it ) {
		$full[] = ibs_item( $it + [ '_id' => 'd' . $i ] );
	}
	$html = icon_boxes_render( [ 'boxes' => $full ] );
	T::contains( '<div class="tk-ibs has-sep" role="list">', $html );
	T::contains( '<div class="tk-ib tk-ibs__item elementor-repeater-item-d0" role="listitem"><div class="tk-ib__media"><span class="tk-icon tk-ib__icon" aria-hidden="true"><svg', $html );
	T::contains( '<h3 class="tk-ib__title">ارسال به سراسر ایران</h3><p class="tk-ib__desc">بسته‌بندی ایمن قطعات حساس</p>', $html );
	T::eq( 4, substr_count( $html, 'role="listitem"' ) );
	T::eq( 3, substr_count( $html, '<span class="tk-ibs__sep" aria-hidden="true"></span>' ), 'n-1 separators' );
	T::true( 0 === strpos( $html, '<div class="tk-ibs' ) && '</div>' === substr( $html, -6 ) && false === strpos( $html, '</div><span class="tk-ibs__sep" aria-hidden="true"></span></div>' ), 'no trailing separator' );
} );

test( 'icon boxes: design icons follow the design (accent wheels, mic, arrow head)', function () {
	foreach ( [ 'truck', 'headset', 'return', 'shield-check' ] as $name ) {
		T::contains( 'class="tk-icon-accent"', \Tekto_Core\Support\Icons::design( $name ), $name . ' has the orange accent part' );
	}
} );

test( 'icon boxes: per-item link, media types, empty items skipped with their separator', function () {
	$html = icon_boxes_render( [ 'boxes' => [
		ibs_item( [ 'link' => [ 'url' => 'https://shop.test/ship', 'is_external' => 'on' ] ] ),
		ibs_item( [ 'media_type' => 'none', 'title' => '', 'description' => '' ] ),
		ibs_item( [ 'media_type' => 'image', 'image' => [ 'id' => 0, 'url' => 'https://shop.test/i.png' ], 'link' => [ 'url' => 'https://shop.test/b' ], 'link_area' => 'title' ] ),
	] ] );
	T::contains( 'class="tk-ib has-link is-link-box tk-ibs__item', $html );
	T::contains( '<a class="tk-ib__link" href="https://shop.test/ship" target="_blank">عنوان</a>', $html );
	T::contains( 'class="tk-ib has-link is-link-title tk-ibs__item', $html );
	T::contains( '<img class="tk-ib__image" src="https://shop.test/i.png" alt="عنوان"', $html );
	T::eq( 2, substr_count( $html, 'role="listitem"' ), 'empty item dropped' );
	T::eq( 1, substr_count( $html, 'tk-ibs__sep' ) );
} );

test( 'icon boxes: shared tags, label, divider off, ids sanitised', function () {
	$html = icon_boxes_render( [ 'title_tag' => 'h4', 'description_tag' => 'span', 'aria_label' => 'مزایا "خرید"', 'divider' => '', 'boxes' => [ ibs_item( [ '_id' => 'a"b<c' ] ), ibs_item() ] ] );
	T::contains( '<div class="tk-ibs" role="list" aria-label="مزایا &quot;خرید&quot;">', $html );
	T::contains( '<h4 class="tk-ib__title">عنوان</h4><span class="tk-ib__desc">توضیح</span>', $html );
	T::contains( 'elementor-repeater-item-abc"', $html );
	T::false( strpos( $html, 'tk-ibs__sep' ) !== false );
	T::eq( 'h3', Config::from_settings( [ 'title_tag' => 'script', 'boxes' => [ ibs_item() ] ] )->items[0]['box']->title_tag );
} );

test( 'icon boxes: nothing to show → editor notice only', function () {
	T::eq( '', icon_boxes_render( [ 'boxes' => [] ] ) );
	T::contains( 'هنوز آیتمی', icon_boxes_render( [ 'boxes' => [] ], true ) );
	T::eq( [], Config::from_settings( [ 'boxes' => 'x' ] )->items );
} );

test( 'icon boxes: list mode per device; item style tab is the icon box one without its single-box conditions', function () {
	$log = [];
	foreach ( widget_log( new Icon_Boxes() ) as $c ) {
		$log[ $c[1] ] = $c;
	}
	$mode = $log['list_mode'][2];
	T::eq( [ 'row', 'grid', 'grid' ], [ $mode['default'], $mode['tablet_default'], $mode['mobile_default'] ] );
	T::contains( '--tk-ibs-sep-gate: none;', $mode['selectors_dictionary']['grid'], 'grid hides separators' );
	T::contains( '--tk-ibs-sep-gate: initial;', $mode['selectors_dictionary']['row'], 'row/scroll fall back to the show switch' );
	T::contains( '--tk-ibs-overflow: auto;', $mode['selectors_dictionary']['scroll'] );

	foreach ( [ 'layout', 'icon_size', 'icon_hover_animation', 'box_padding', 'title_typography', 'desc_lines' ] as $k ) {
		T::true( isset( $log[ $k ] ), "item style control {$k}" );
	}
	foreach ( [ 'box_width', 'box_position', 'full_height' ] as $k ) {
		T::false( isset( $log[ $k ] ), "{$k} belongs to the list layout" );
	}
	T::eq( [], $log['icon_stroke'][2]['condition'], 'per-item media type → stroke always offered' );
	T::eq( [], $log['section_style_icon'][2]['condition'] );
	T::eq( [ 'media_type' => 'design' ], $log['boxes'][2]['fields']['item_icon_accent']['condition'], 'per-item colours stay conditioned inside the item' );
	T::contains( '{{CURRENT_ITEM}}', array_keys( $log['boxes'][2]['fields']['item_icon_color']['selectors'] )[0] );

	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/icon-boxes.css' );
	T::contains( 'display: var(--tk-ibs-sep-gate, var(--tk-ibs-sep-show));', $css );
} );

test( 'icon box (single) unchanged by the shared fields/style refactor', function () {
	$log = [];
	foreach ( widget_log( new \Tekto_Core\Widgets\Icon_Box\Icon_Box() ) as $c ) {
		$log[ $c[1] ] = $c;
	}
	T::eq( [ 'media_type' => 'design' ], $log['icon_stroke'][2]['condition'] );
	T::eq( [ 'media_type!' => [ 'none', 'stat' ] ], $log['section_style_icon'][2]['condition'] );
	T::true( isset( $log['box_width'], $log['full_height'] ) );
	T::eq( 'باکس', $log['section_style_box'][2]['label'] );
} );

test( 'icon boxes: stat items — number with orange affix beside the title, digits per setting', function () {
	$html = icon_boxes_render( [ 'boxes' => [
		ibs_item( [ 'media_type' => 'stat', 'stat_value' => '10', 'stat_suffix' => '+', 'title' => 'دسته‌بندی تخصصی', 'description' => 'مجموعه‌ای از تجهیزات' ] ),
		ibs_item( [ 'media_type' => 'stat', 'stat_value' => '10.000', 'stat_suffix' => '+', 'title' => 'مشتری' ] ),
		ibs_item( [ 'media_type' => 'stat', 'stat_value' => '98', 'stat_suffix' => '%', 'title' => 'رضایت مشتریان' ] ),
	] ] );
	T::contains( '<div class="tk-ib is-stat tk-ibs__item elementor-repeater-item-', $html );
	T::eq( 3, substr_count( $html, ' is-stat' ) );
	T::false( strpos( $html, 'tk-ib__media' ), 'no icon frame for stat items' );
	T::contains( '<div class="tk-ib__head"><span class="tk-ib__stat"><span class="tk-ib__num">۱۰</span><span class="tk-ib__affix is-suffix">+</span></span><h3 class="tk-ib__title">دسته‌بندی تخصصی</h3></div><p class="tk-ib__desc">مجموعه‌ای از تجهیزات</p>', $html );
	T::contains( '<span class="tk-ib__num">۱۰.۰۰۰</span>', $html );
	T::contains( '<span class="tk-ib__num">۹۸</span><span class="tk-ib__affix is-suffix">%</span>', $html );

	$en = icon_boxes_render( [ 'stat_digits' => 'en', 'stat_count' => 'yes', 'stat_duration' => 99999, 'boxes' => [ ibs_item( [ 'media_type' => 'stat', 'stat_value' => '۲۵۰', 'stat_prefix' => '~', 'stat_suffix' => '' ] ) ] ] );
	T::contains( '<span class="tk-ib__stat" data-tk-count="6000"><span class="tk-ib__affix is-prefix">~</span><span class="tk-ib__num">250</span></span>', $en, 'duration clamped, prefix, no empty suffix' );

	$raw = icon_boxes_render( [ 'stat_digits' => 'raw', 'stat_count' => 'yes', 'boxes' => [ ibs_item( [ 'media_type' => 'stat', 'stat_value' => 'بی‌نهایت' ] ) ] ] );
	T::contains( '<span class="tk-ib__stat"><span class="tk-ib__num">بی‌نهایت</span>', $raw, 'no digits → no count-up' );

	$empty = icon_boxes_render( [ 'boxes' => [ ibs_item( [ 'media_type' => 'stat', 'stat_value' => '', 'title' => 'فقط عنوان' ] ) ] ] );
	T::false( strpos( $empty, 'tk-ib__stat' ) );
	T::contains( 'is-no-media', $empty );

	$xss = icon_boxes_render( [ 'boxes' => [ ibs_item( [ 'media_type' => 'stat', 'stat_value' => '<b>5</b>', 'stat_suffix' => '"><script>' ] ) ] ] );
	T::false( strpos( $xss, '<script>' ) );
	T::false( strpos( $xss, '<b>' ) );
} );

test( 'icon box: digits() converts between Persian, Arabic and Latin', function () {
	$C = \Tekto_Core\Widgets\Icon_Box\Config::class;
	T::eq( '۱۲۳.۴۵۶', $C::digits( '123.٤٥6', 'fa' ) );
	T::eq( '123.456', $C::digits( '۱۲۳.٤٥6', 'en' ) );
	T::eq( '۱۲3', $C::digits( '۱۲3', 'raw' ) );
	T::eq( 'stat', $C::from_settings( [ 'media_type' => 'stat', 'stat_value' => '5' ] )->media );
} );

test( 'icon boxes: centred scroll mode, bleed, per-item stat colours', function () {
	$log = [];
	foreach ( widget_log( new Icon_Boxes() ) as $c ) {
		$log[ $c[1] ] = $c;
	}
	$d = $log['list_mode'][2]['selectors_dictionary'];
	foreach ( [ '--tk-ibs-start: middle;', '--tk-ibs-snap-align: center;', '--tk-ibs-overflow: auto;', '--tk-ibs-sep-gate: none;', '--tk-ibs-item-max: 80%;' ] as $v ) {
		T::contains( $v, $d['center'] );
	}
	foreach ( [ 'row', 'grid', 'scroll' ] as $m ) {
		T::contains( '--tk-ibs-start: none;', $d[ $m ], $m . ' resets the centring hint per device' );
	}
	T::eq( 'responsive', $log['list_bleed'][0] );
	T::contains( '--tk-ibs-bleed', implode( '', $log['list_bleed'][2]['selectors'] ) );
	$f = $log['boxes'][2]['fields'];
	T::eq( [ 'media_type' => 'stat' ], $f['item_stat_color']['condition'] );
	T::contains( '{{CURRENT_ITEM}} .tk-ib__affix', array_keys( $f['item_affix_color']['selectors'] )[0] );
	T::eq( [ 'stat_count' => 'yes' ], $log['stat_duration'][2]['condition'] ?? null, 'list-level option, no media condition' );
	T::eq( [ 'tekto-icon-box' ], ( new Icon_Boxes() )->get_script_depends() );

	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/icon-boxes.css' );
	T::contains( 'scroll-snap-align: var(--tk-ibs-snap-align, start)', $css );
} );
