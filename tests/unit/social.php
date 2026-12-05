<?php
use Tekto_Core\Widgets\Social\Config;
use Tekto_Core\Widgets\Social\Networks;
use Tekto_Core\Widgets\Social\Renderer;
use Tekto_Core\Widgets\Social\Social;

function social_render( array $settings = [] ): string {
	$w = new Social();
	$w->settings = widget_defaults( new Social(), $settings );
	ob_start();
	$w->render_public();
	return ob_get_clean();
}

test( 'social controls: balanced, unique, match fixture', function () {
	check_controls( new Social(), 'social-controls.txt', [ 'includes/widgets/social/class-config.php' => [] ] );
} );

test( 'social: design defaults = instagram, facebook, whatsapp with separators', function () {
	$html = social_render();
	T::contains( '<div class="tk-social tk-social--profiles tk-social--label-none has-sep" data-tk-social data-copied="لینک کپی شد"><ul class="tk-social__list" aria-label="شبکه‌های اجتماعی">', $html );
	T::eq( 3, substr_count( $html, '<li class="tk-social__item' ) );
	T::eq( 2, substr_count( $html, 'tk-social__sep' ) );
	T::contains( 'href="https://instagram.com/tekto" target="_blank" rel="noopener noreferrer"', $html );
	T::contains( 'href="https://wa.me/989120000000"', $html );
	T::contains( 'aria-label="واتساپ"', $html );
	T::contains( 'style="--tk-social-brand:#25d366"', $html );
	T::true( strpos( $html, 'instagram' ) < strpos( $html, 'facebook' ) && strpos( $html, 'facebook' ) < strpos( $html, 'whatsapp' ) );
} );

test( 'social: profile links from handles, numbers and full links', function () {
	T::eq( 'https://t.me/tekto', Networks::profile_url( 'telegram', '@tekto' ) );
	T::eq( 'https://wa.me/989121234567?text=%D8%B3%D9%84%D8%A7%D9%85', Networks::profile_url( 'whatsapp', '۰۹۱۲ ۱۲۳ ۴۵۶۷', 'سلام' ) );
	T::eq( 'https://wa.me/447700900123', Networks::profile_url( 'whatsapp', '+44 7700 900123' ) );
	T::eq( 'https://wa.me/447700900123', Networks::profile_url( 'whatsapp', '0044 7700 900123' ) );
	T::eq( 'tel:+982112345678', Networks::profile_url( 'phone', '+98 (21) 1234-5678' ) );
	T::eq( 'mailto:info@tekto.ir', Networks::profile_url( 'email', 'info@tekto.ir' ) );
	T::eq( 'https://instagram.com/p/xyz', Networks::profile_url( 'instagram', 'https://instagram.com/p/xyz' ) );
	T::eq( 'https://linkedin.com/company/tekto', Networks::profile_url( 'linkedin', 'company/tekto' ) );
	T::eq( 'https://linkedin.com/in/milad', Networks::profile_url( 'linkedin', 'milad' ) );
	T::eq( 'https://youtube.com/@tekto', Networks::profile_url( 'youtube', '@tekto' ) );
	T::eq( 'https://tekto.ir', Networks::profile_url( 'website', 'tekto.ir' ) );
	T::eq( 'https://tekto.ir/a', Networks::profile_url( 'custom', 'tekto.ir/a' ) );
	T::eq( '', Networks::profile_url( 'instagram', '  ' ) );
	T::eq( 'https://instagram.com/a%20b', Networks::profile_url( 'instagram', 'a b' ) );
} );

test( 'social: items without a link are skipped; custom network and icon override', function () {
	$html = social_render( [ 'items' => [
		[ '_id' => 'a1', 'network' => 'instagram', 'value' => '' ],
		[ '_id' => 'a2', 'network' => 'custom', 'link' => [ 'url' => 'https://rubika.ir/tekto' ], 'label' => 'روبیکا', 'icon' => [ 'value' => 'fas fa-star', 'library' => 'fa-solid' ] ],
		[ '_id' => 'a3', 'network' => 'evil' ],
		[ '_id' => 'a4', 'network' => 'phone', 'value' => '02112345678' ],
	], 'new_tab' => '', 'nofollow' => 'yes' ] );
	T::eq( 2, substr_count( $html, '<li ' ) );
	T::eq( 1, substr_count( $html, 'tk-social__sep' ), 'separator only between rendered items' );
	T::contains( 'elementor-repeater-item-a2', $html );
	T::contains( 'aria-label="روبیکا"', $html );
	T::contains( '<i class="fas fa-star"', $html );
	T::contains( 'href="https://rubika.ir/tekto" rel="nofollow noreferrer"', $html );
	T::contains( 'href="tel:02112345678" rel="nofollow"', $html );

	T::eq( '', social_render( [ 'items' => [ [ 'network' => 'instagram', 'value' => '' ] ] ] ), 'nothing to show outside the editor' );
} );

test( 'social: label modes', function () {
	T::contains( 'tk-social--label-text', social_render( [ 'label_mode' => 'text' ] ) );
	$html = social_render( [ 'label_mode' => 'tooltip' ] );
	T::contains( 'data-tooltip="اینستاگرام"', $html );
	T::contains( '<span class="tk-social__label">اینستاگرام</span>', $html );
	T::false( strpos( social_render(), 'data-tooltip' ) !== false );
	T::false( strpos( social_render( [ 'show_sep' => '' ] ), 'tk-social__sep' ) !== false );
} );

test( 'social: share mode builds share links for the current page, plus copy and native buttons', function () {
	$GLOBALS['wp_is']['is_singular'] = true;
	$GLOBALS['wp_queried']           = new WP_Post( 50, 'product', [ 'post_title' => 'متر لیزری' ] );

	$html = social_render( [ 'mode' => 'share' ] );
	T::contains( 'tk-social--share', $html );
	T::contains( 'aria-label="اشتراک‌گذاری"', $html );
	T::contains( 'href="https://wa.me/?text=' . rawurlencode( 'متر لیزری' ) . '%20' . rawurlencode( 'https://shop.test/?p=50' ) . '"', $html );
	T::contains( 'href="https://t.me/share/url?url=' . rawurlencode( 'https://shop.test/?p=50' ), $html );
	T::contains( '<button type="button" class="tk-social__link" aria-label="کپی لینک" data-tk-action="copy" data-url="https://shop.test/?p=50" data-title="متر لیزری">', $html );
	T::contains( 'data-tk-action="native" data-url="https://shop.test/?p=50" data-title="متر لیزری" hidden>', $html );

	$html = social_render( [ 'mode' => 'share', 'share_title' => 'ببین!', 'share_items' => [ [ 'network' => 'custom', 'link' => [ 'url' => 'https://bale.ai/share?u={url}&t={title}' ], 'label' => 'بله' ], [ 'network' => 'instagram' ] ] ] );
	T::contains( 'href="https://bale.ai/share?u=' . rawurlencode( 'https://shop.test/?p=50' ) . '&amp;t=' . rawurlencode( 'ببین!' ) . '"', $html );
	T::eq( 1, substr_count( $html, '<li ' ), 'instagram has no share link' );

	// بدون صفحهٔ تکی: نشانی و عنوان سند
	$GLOBALS['wp_is']['is_singular'] = false;
	$html = social_render( [ 'mode' => 'share', 'share_items' => [ [ 'network' => 'copy' ] ] ] );
	T::contains( 'data-url="https://shop.test/" data-title="عنوان صفحه"', $html );
} );

test( 'social: every network has an icon and brand colour; share options only shareable', function () {
	foreach ( array_keys( Networks::options() ) as $key ) {
		if ( Networks::CUSTOM === $key ) {
			continue;
		}
		T::contains( '<svg', Networks::svg( $key ), $key );
		T::true( (bool) preg_match( '/^#[0-9a-f]{6}$/', Networks::brand( $key ) ), $key );
	}
	foreach ( widget_log( new Social() ) as $c ) {
		if ( 'share_items' === $c[1] ) {
			$opts = array_keys( $c[2]['fields']['network']['options'] );
			T::eq( array_merge( Networks::shareable(), [ 'custom' ] ), $opts );
		}
		if ( 'items' === $c[1] ) {
			$opts = array_keys( $c[2]['fields']['network']['options'] );
			T::false( in_array( 'copy', $opts, true ) || in_array( 'share', $opts, true ) );
		}
	}
	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/social.css' );
	foreach ( [ 'brand', 'brand-hover', 'fill', 'fill-hover' ] as $mode ) {
		T::contains( '.tk-social-color-' . $mode . ')', $css );
	}
} );

test( 'social save: toggle button for the page product, pressed state from the wishlist, store enqueued', function () {
	$GLOBALS['wp_is']['is_singular'] = true;
	$GLOBALS['wp_queried']           = new WP_Post( 50, 'product', [ 'post_title' => 'متر لیزری' ] );
	$items = [ [ 'network' => 'save' ], [ 'network' => 'copy' ] ];

	$html = social_render( [ 'mode' => 'share', 'share_items' => $items ] );
	T::contains( 'data-saved="به علاقه‌مندی‌ها اضافه شد" data-unsaved="از علاقه‌مندی‌ها برداشته شد" data-error="', $html );
	T::contains( '<li class="tk-social__item tk-social__item--save', $html );
	T::contains( '<button type="button" class="tk-social__link tk-social__save" aria-label="ذخیره" aria-pressed="false" data-tk-action="save" data-id="50">', $html );
	T::contains( 'tk-social__icon tk-social__icon--off', $html );
	T::contains( 'tk-social__icon tk-social__icon--on', $html );
	T::contains( 'fill="currentColor"', $html );
	T::contains( '<span class="tk-social__label tk-social__label--on">ذخیره شده</span>', $html );
	T::true( in_array( 'tekto-wishlist', $GLOBALS['wp_enqueued'], true ) );

	$_COOKIE['tekto_wishlist'] = '7.50';
	$html = social_render( [ 'mode' => 'share', 'label_mode' => 'tooltip', 'share_items' => [ [ 'network' => 'save', 'label' => 'نشان کن', 'label_saved' => 'نشان شد' ] ] ] );
	T::contains( 'class="tk-social__link tk-social__save is-saved" aria-label="نشان کن" aria-pressed="true"', $html );
	T::contains( 'data-tooltip="نشان شد" data-tip-off="نشان کن" data-tip-on="نشان شد"', $html );

	// پروفایل‌ها هم ذخیره دارند؛ بیرون از صفحهٔ محصول نمایش داده نمی‌شود
	$html = social_render( [ 'items' => [ [ 'network' => 'save' ], [ 'network' => 'instagram', 'value' => 'tekto' ] ] ] );
	T::contains( 'data-id="50"', $html );
	$GLOBALS['wp_is']['is_singular'] = false;
	$html = social_render( [ 'items' => [ [ 'network' => 'save' ], [ 'network' => 'instagram', 'value' => 'tekto' ] ] ] );
	T::not_contains( 'tk-social__save', $html );
	T::not_contains( 'tk-social__sep', $html, 'no separator before the first visible item' );
	T::true( isset( Networks::options( false )['save'] ), 'save offered in profiles mode' );
	T::true( in_array( 'save', Networks::shareable(), true ), 'save offered in share mode' );
	unset( $_COOKIE['tekto_wishlist'] );
} );

test( 'social: fill full width = equal items; frame hover styling owns its colours', function () {
	$log = [];
	foreach ( widget_log( new \Tekto_Core\Widgets\Social\Social() ) as $c ) {
		$log[ $c[1] ] = $c;
	}
	$fill = $log['item_fill'];
	T::eq( 'responsive', $fill[0] );
	T::contains( '--tk-social-item-basis: 0%; --tk-social-first-grow: 1; --tk-social-link-flex: 1 1 0%;', $fill[2]['selectors_dictionary']['fill'], 'every item (first too) grows from 0 → equal widths' );
	T::contains( '--tk-social-link-flex: 0 0 auto;', $fill[2]['selectors_dictionary']['auto'] );
	T::eq( [ '{{WRAPPER}} .tk-social' => '--tk-social-link-h: {{SIZE}}{{UNIT}};' ], $log['item_min_height'][2]['selectors'] );

	T::eq( [ '{{SELECTOR}}' => '--tk-social-edge: {{VALUE}};' ], $log['frame_border'][2]['fields_options']['color']['selectors'], 'border colour is a variable, so hover can change it and never drops it' );
	foreach ( [ 'frame_tab_normal', 'frame_tab_hover', 'frame_tab_active', 'frame_bg_hover', 'frame_edge_color_hover', 'frame_shadow_hover' ] as $k ) {
		T::true( isset( $log[ $k ] ), $k );
	}
	$names = array_keys( $log );
	T::true( array_search( 'frame_bg_hover', $names, true ) > array_search( 'section_style_frame', $names, true ), 'frame colours live in the frame section' );

	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/social.css' );
	T::contains( 'flex-basis: var(--tk-social-item-basis, auto);', $css );
	T::contains( 'flex: var(--tk-social-link-flex, 0 0 auto);', $css );
	T::contains( 'border-color: var(--tk-social-edge-hover, var(--tk-social-edge, transparent));', $css );
} );
