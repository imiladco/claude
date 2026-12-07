<?php
use Tekto_Core\Widgets\Brands\Brands;
use Tekto_Core\Widgets\Brands\Brands_Source;
use Tekto_Core\Widgets\Brands\Config;

function brand_controls(): array {
	$w = new Brands();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

function brand_defaults( array $override = [] ): array {
	$s = [];
	foreach ( brand_controls() as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function brand_render( array $settings = [], bool $editor = false ): string {
	$w = new Brands();
	$w->settings = brand_defaults( $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

function brand_terms(): void {
	test_term( 21, 'Schneider Electric', 12, 0, 'schneider' );
	test_term( 22, 'ABB', 30, 0, 'abb' );
	test_term( 23, 'Knipex', 4, 0, 'knipex' );
	test_term( 24, 'Empty Co', 0, 0, 'empty' );
	test_term( 25, 'No Logo', 3, 0, 'nologo' );
	$GLOBALS['wp_term_meta'] = [ 21 => [ 'thumbnail_id' => 501 ], 22 => [ 'thumbnail_id' => '502' ], 23 => [ 'thumbnail_id' => 503 ], 24 => [ 'thumbnail_id' => 504 ] ];
}

test( 'brands: WooCommerce product_brand is detected first', function () {
	T::eq( 'product_brand', Brands_Source::taxonomy() );
} );

test( 'brands: design defaults render the carousel', function () {
	brand_terms();
	$html = brand_render();
	T::contains( 'class="tk-brands tk-brands--highlight-center"', $html );
	T::contains( '<h2 class="tk-brands__title">برند های معتبر</h2>', $html );
	T::contains( 'tk-icon tk-brands__icon', $html );
	T::contains( '<button type="button" class="tk-brands__arrow tk-brands__arrow--prev" aria-label="برند قبلی">', $html );
	T::contains( '<a class="tk-brands__item" href="https://shop.test/product-category/22/" title="ABB"><img src="https://shop.test/logo-502-medium.png" class="tk-brands__logo" alt="ABB" loading="lazy" decoding="async"></a>', $html );
	T::not_contains( 'Empty Co', $html, 'empty brands hidden by default' );
	T::contains( '<span class="tk-brands__name">No Logo</span>', $html, 'brand without a logo shows its name' );
	T::contains( '&quot;centeredSlides&quot;:true', $html );
	T::contains( '&quot;slidesPerView&quot;:3', $html, 'mobile base = 3' );
	// الفبایی
	T::true( strpos( $html, 'title="ABB"' ) < strpos( $html, 'title="Knipex"' ) && strpos( $html, 'title="Knipex"' ) < strpos( $html, 'title="Schneider Electric"' ) );
} );

test( 'brands: selection, order, logo filter and limit', function () {
	brand_terms();
	$html = brand_render( [ 'brands' => [ 23, 21 ], 'brands_order' => 'selected' ] );
	T::not_contains( 'title="ABB"', $html );
	T::true( strpos( $html, 'title="Knipex"' ) < strpos( $html, 'title="Schneider Electric"' ), 'selected order kept' );

	$by_count = brand_render( [ 'brands_order' => 'count' ] );
	T::true( strpos( $by_count, 'title="ABB"' ) < strpos( $by_count, 'title="Schneider Electric"' ) );

	T::not_contains( 'No Logo', brand_render( [ 'only_with_logo' => 'yes' ] ) );
	T::contains( 'Empty Co', brand_render( [ 'hide_empty' => '' ] ) );
	T::eq( 2, substr_count( brand_render( [ 'limit' => 2 ] ), 'tk-brands__slide' ) );
} );

test( 'brands: links — archive, pattern for the future shop filter, none, filter hook', function () {
	brand_terms();
	T::contains( 'href="/shop/?brand=abb"', brand_render( [ 'link_mode' => 'pattern', 'link_pattern' => '/shop/?brand={slug}' ] ) );
	T::contains( 'href="/shop/?b=22"', brand_render( [ 'link_mode' => 'pattern', 'link_pattern' => '/shop/?b={id}' ] ) );
	$none = brand_render( [ 'link_mode' => 'none' ] );
	T::not_contains( '<a class="tk-brands__item"', $none );
	T::contains( '<span class="tk-brands__item"><img', $none );
	T::contains( 'target="_blank" rel="noopener"', brand_render( [ 'new_tab' => 'yes' ] ) );
	add_filter( 'tekto_core/brands/url', function ( $url, $term ) { return 'https://shop.test/x/' . $term->slug; } );
	T::contains( 'href="https://shop.test/x/knipex"', brand_render() );
} );

test( 'brands: no brands — editor notice only', function () {
	T::eq( '', brand_render() );
	T::contains( 'tk-editor-notice', brand_render( [], true ) );
} );

test( 'brands: options and escaping', function () {
	brand_terms();
	test_term( 26, '<script>x</script>', 2, 0, 'bad' );
	$html = brand_render( [ 'title' => '<b>t</b>', 'show_arrows' => '', 'highlight' => 'none' ] );
	T::not_contains( '<script', $html );
	T::not_contains( '<b>t</b>', $html );
	T::not_contains( 'tk-brands__nav', $html );
	T::contains( 'tk-brands--highlight-none', $html );
	$c = Config::from_settings( [ 'highlight' => 'hover', 'autoplay' => '', 'loop' => '' ], [ 'desktop' => null, 'mobile' => 767 ] );
	$sw = $c->swiper( [ 'desktop' => null, 'mobile' => 767 ] );
	T::false( $sw['centeredSlides'] );
	T::false( $sw['autoplay'] );
	T::false( $sw['loop'] );
} );

test( 'brands controls: balanced, unique, fixture, Config keys exist', function () {
	$open = 0; $tabs = 0; $names = []; $list = [];
	foreach ( brand_controls() as [ $type, $name ] ) {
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
	$file = __DIR__ . '/../fixtures/brands-controls.txt';
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $list ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $list );

	preg_match_all( "/\\\$s\['([a-z_]+)'\]/", file_get_contents( TEKTO_CORE_PATH . 'includes/widgets/brands/class-config.php' ), $m );
	preg_match_all( "/resolve\( \\\$s, '([a-z_]+)'/", file_get_contents( TEKTO_CORE_PATH . 'includes/widgets/brands/class-config.php' ), $r );
	foreach ( array_unique( array_merge( $m[1], $r[1] ) ) as $key ) {
		T::true( isset( $names[ $key ] ), "Config reads unknown setting {$key}" );
	}
} );

test( 'brands: logo fills the box (width/height/padding) keeping its ratio, theme img rules lose', function () {
	$css = (string) file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/brands.css' );
	T::true( (bool) preg_match( '/\.tk-brands \.tk-brands__logo \{[^}]*width: 100%;[^}]*height: 100%;[^}]*max-height: 100%;[^}]*object-fit: contain;/s', $css ) );
	T::not_contains( 'max-height: 40px', $css );
	T::not_contains( 'max-height: 32px', $css );
	T::true( (bool) preg_match( '/\.tk-brands__item \{[^}]*width: 100%;[^}]*max-width: 100%;[^}]*height: 64px;/s', $css ) );
	$width = array_values( array_filter( widget_log( new \Tekto_Core\Widgets\Brands\Brands() ), function ( $e ) { return 'item_width' === $e[1]; } ) );
	T::eq( [ '{{WRAPPER}} .tk-brands__item' => 'width: {{SIZE}}{{UNIT}};' ], $width[0][2]['selectors'] ?? null );
} );

test( 'brands: viewport keeps the widget width even with Elementor swiper css (auto margins in the editor)', function () {
	$css = (string) file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/brands.css' );
	T::true( (bool) preg_match( '/\.tk-brands \.tk-brands__viewport \{[^}]*width: 100%;[^}]*min-width: 0;[^}]*margin: 0;[^}]*overflow: hidden;/s', $css ) );
} );
