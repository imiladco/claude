<?php
use Tekto_Core\Support\Element_Settings;
use Tekto_Core\Widgets\Icon_Header\Icon_Header;
use Tekto_Core\Widgets\Product_List\Config;
use Tekto_Core\Widgets\Product_List\Product_List;
use Tekto_Core\Widgets\Product_List\Renderer;

function widget_log( $w ): array {
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

function widget_defaults( $w, array $override = [] ): array {
	$s = [];
	foreach ( widget_log( $w ) as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function list_render( array $settings = [], bool $editor = false ): string {
	$w = new Product_List();
	$w->settings = widget_defaults( new Product_List(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

function check_controls( $w, string $fixture, array $config_files ): void {
	$open = 0; $tabs = 0; $names = []; $list = [];
	foreach ( widget_log( $w ) as [ $type, $name ] ) {
		if ( 'section' === $type ) { T::eq( 0, $open, "nested {$name}" ); $open++; }
		if ( 'end_section' === $type ) { $open--; }
		if ( 'tabs' === $type ) { $tabs++; }
		if ( 'end_tabs' === $type ) { $tabs--; }
		if ( in_array( $type, [ 'control', 'responsive', 'group' ], true ) ) { T::eq( 1, $open, "{$name} outside section" ); }
		if ( null !== $name ) { T::false( isset( $names[ $name ] ), "duplicate {$name}" ); $names[ $name ] = true; }
		if ( in_array( $type, [ 'control', 'responsive', 'group', 'section' ], true ) ) { $list[] = $name; }
	}
	T::eq( 0, $open );
	T::eq( 0, $tabs );
	$file = __DIR__ . '/../fixtures/' . $fixture;
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $list ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $list );
	foreach ( $config_files as $f => $skip ) {
		$src = file_get_contents( TEKTO_CORE_PATH . $f );
		preg_match_all( "/\\\$s\['([a-z_]+)'\]/", $src, $m );
		preg_match_all( "/resolve\( \\\$s, '([a-z_]+)'/", $src, $r );
		foreach ( array_unique( array_merge( $m[1], $r[1] ) ) as $key ) {
			if ( in_array( $key, $skip, true ) ) { continue; }
			T::true( isset( $names[ $key ] ), "Config reads unknown setting {$key}" );
		}
	}
}

/* ---------------- لیست محصولات ---------------- */

test( 'product list: per-device counts drive one query and the hiding CSS', function () {
	$devices = [ 'desktop' => null, 'tablet' => 1024, 'mobile' => 767 ];
	$c = Config::from_settings( [], $devices );
	T::eq( [ 'desktop' => 8, 'tablet' => 6, 'mobile' => 5 ], $c->visible, 'design defaults even without saved device keys' );
	T::eq( 8, $c->count, 'query = the largest count' );

	$c = Config::from_settings( [ 'items_count' => 4, 'items_count_mobile' => 10 ], $devices );
	T::eq( 10, $c->count );

	$css = Renderer::count_css( '.elementor-element-x', [ 'desktop' => 8, 'tablet' => 6, 'mobile' => 5 ], $devices );
	T::contains( '.elementor-element-x .tk-pl__item{display:block}.elementor-element-x .tk-pl__item:nth-child(n+9){display:none}', $css );
	T::contains( '@media (max-width:1024px){.elementor-element-x .tk-pl__item{display:block}.elementor-element-x .tk-pl__item:nth-child(n+7){display:none}}', $css );
	T::contains( '@media (max-width:767px){.elementor-element-x .tk-pl__item{display:block}.elementor-element-x .tk-pl__item:nth-child(n+6){display:none}}', $css );
	T::true( strpos( $css, '1024px' ) < strpos( $css, '767px' ), 'larger breakpoints first so smaller win' );
} );

test( 'product list: renders listing cards, view-all tile, sync data', function () {
	listing( 900 );
	foreach ( [ 41, 42, 43 ] as $id ) { new WP_Post( $id, 'product' ); new WC_Product( $id ); }
	$html = list_render( [ 'listing_id' => 900, 'sync_id' => 'rec', 'more_link' => [ 'url' => 'https://shop.test/shop/' ] ] );
	T::contains( '<div class="tk-pl__item"><div class="elementor elementor-900">card 41</div></div>', $html );
	T::eq( 3, substr_count( $html, 'class="tk-pl__item"' ) );
	T::contains( '<a class="tk-pl__more" href="https://shop.test/shop/"><span class="tk-pl__more-text">مشاهده همه</span><span class="tk-icon tk-pl__more-icon is-design" aria-hidden="true">', $html, 'icon after text, like the design' );
	T::true( strrpos( $html, 'tk-pl__item' ) < strpos( $html, 'tk-pl__more' ), 'view-all is the last grid cell' );
	T::contains( 'data-tk-sync="rec"', $html );
	T::contains( '&quot;rest&quot;:', $html );
	T::contains( '<style>.elementor-element-w123 .tk-pl__item{display:block}', $html );
	T::contains( '<div class="tk-pl__empty" hidden>', $html );
} );

test( 'product list: view-all options and no-listing states', function () {
	listing( 900 );
	new WP_Post( 41, 'product' ); new WC_Product( 41 );
	T::not_contains( 'tk-pl__more', list_render( [ 'listing_id' => 900, 'show_more' => '' ] ) );
	T::contains( 'tk-pl__more-icon is-design" aria-hidden="true"><svg', list_render( [ 'listing_id' => 900, 'more_icon_position' => 'before' ] ) );
	T::true( strpos( list_render( [ 'listing_id' => 900, 'more_icon_position' => 'before' ] ), 'tk-pl__more-icon' ) < strpos( list_render( [ 'listing_id' => 900, 'more_icon_position' => 'before' ] ), 'tk-pl__more-text' ) );
	T::contains( '<span class="tk-pl__more">', list_render( [ 'listing_id' => 900, 'more_link' => [ 'url' => '' ] ] ), 'no link = not a dead anchor' );

	T::eq( '', list_render(), 'frontend without listing: nothing' );
	$ed = list_render( [], true );
	T::contains( 'tk-editor-notice', $ed );
	T::eq( 8, substr_count( $ed, 'tk-pl__placeholder' ) );
} );

test( 'product list: the REST lookup accepts list and slider, nothing else', function () {
	$tree = [ [ 'id' => 'c', 'elements' => [
		[ 'id' => 'l1', 'widgetType' => 'tekto-product-list' ],
		[ 'id' => 's1', 'widgetType' => 'tekto-product-slider' ],
		[ 'id' => 'h1', 'widgetType' => 'heading' ],
	] ] ];
	T::eq( 'l1', Element_Settings::locate( $tree, 'l1', 'tekto-product-list' )['id'] );
	T::eq( null, Element_Settings::locate( $tree, 'h1', 'tekto-product-list' ) );
	T::eq( [ 31 ], \Tekto_Core\Widgets\Product_Slider\Listing_Styles::listing_ids( [ [ 'widgetType' => 'tekto-product-list', 'settings' => [ 'listing_id' => 31 ] ] ] ), 'atomic styles also declared for lists' );
} );

test( 'product list controls: balanced, unique, fixture, Config keys exist', function () {
	check_controls( new Product_List(), 'product-list-controls.txt', [ 'includes/widgets/product-list/class-config.php' => [], 'includes/products/class-query-options.php' => [ 'posts_per_page' ] ] );
} );

/* ---------------- سربرگ آیکون ---------------- */

test( 'icon header: icon + title by default, description and link optional', function () {
	$w = new Icon_Header();
	$w->settings = widget_defaults( new Icon_Header() );
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	T::contains( 'class="tk-sh tk-sh--icon"', $html );
	T::contains( 'tk-icon tk-sh__icon', $html );
	T::contains( '<h2 class="tk-sh__title">کالاهای پیشنهادی</h2>', $html );
	T::not_contains( 'tk-sh__desc', $html );
	T::not_contains( 'tk-sh__divider', $html );
	T::not_contains( 'tk-sh__link', $html, 'link off by default' );

	$w->settings = widget_defaults( new Icon_Header(), [ 'description' => 'توضیح', 'show_link' => 'yes', 'link' => [ 'url' => 'https://shop.test/' ] ] );
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	T::contains( '<span class="tk-sh__divider" aria-hidden="true"></span><p class="tk-sh__desc">توضیح</p>', $html );
	T::contains( '<a class="tk-sh__link" href="https://shop.test/"', $html );
} );

test( 'icon header controls: balanced, unique, fixture', function () {
	check_controls( new Icon_Header(), 'icon-header-controls.txt', [ 'includes/widgets/header/class-base-config.php' => [ 'sync_id', 'link_follows_tab' ] ] );
} );
