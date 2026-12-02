<?php
use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Support\Element_Settings;
use Tekto_Core\Support\Responsive;
use Tekto_Core\Widgets\Product_Slider\Config;
use Tekto_Core\Widgets\Product_Slider\Items;
use Tekto_Core\Widgets\Product_Slider\Product_Slider;
use Tekto_Core\Widgets\Product_Slider\Renderer;

const PS_DEVICES = [ 'desktop' => null, 'tablet' => 1024, 'mobile' => 767 ];

function slider_controls(): array {
	$w = new Product_Slider();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

/**
 * پیش‌فرض‌ها همان‌طور که المنتور ۴ روی سرور می‌دهد: فقط مقدار دسکتاپ.
 * کلیدهای _tablet و _mobile تا کاربر ذخیره‌شان نکرده وجود ندارند.
 */
function slider_defaults( array $override = [] ): array {
	$s = [];
	foreach ( slider_controls() as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function listing( int $id = 900, string $post_type = 'product', array $props = [] ): WP_Post {
	$GLOBALS['wp_meta'][ $id ]['_listing_data'] = [ 'post_type' => $post_type ];
	return new WP_Post( $id, 'jet-engine', $props + [ 'post_title' => 'Card ' . $id ] );
}

/* ---------------- ریسپانسیو ---------------- */

test( 'responsive: empty strings inherit, never become zero', function () {
	$s = [ 'n' => '4', 'n_tablet' => '', 'n_mobile' => '1.85' ];
	T::eq( [ 'desktop' => 4.0, 'tablet' => 4.0, 'mobile' => 1.85 ], Responsive::resolve( $s, 'n', PS_DEVICES, 1, 'floatval' ) );
	T::eq( [ 'desktop' => 20, 'tablet' => 20, 'mobile' => 20 ], Responsive::resolve( [ 'g' => [ 'size' => '' ] ], 'g', PS_DEVICES, 20 ), 'empty slider size uses default' );
	T::eq( [ 'desktop' => null, 'tablet' => null, 'mobile' => null ], Responsive::resolve( [], 'x', PS_DEVICES ) );
} );

test( 'responsive: swiper breakpoints from the site breakpoints, small to large', function () {
	$bp = Responsive::swiper_breakpoints( [ 'desktop' => [ 'v' => 4 ], 'tablet' => [ 'v' => 3 ], 'mobile' => [ 'v' => 1.85 ] ], PS_DEVICES );
	T::eq( [ 'v' => 1.85 ], $bp['base'] );
	T::eq( [ 768 => [ 'v' => 3 ], 1025 => [ 'v' => 4 ] ], $bp['breakpoints'] );

	$custom = [ 'desktop' => null, 'laptop' => 1366, 'tablet' => 1024, 'mobile_extra' => 880, 'mobile' => 767 ];
	$bp     = Responsive::swiper_breakpoints( [ 'desktop' => [ 1 ], 'laptop' => [ 2 ], 'tablet' => [ 3 ], 'mobile_extra' => [ 4 ], 'mobile' => [ 5 ] ], $custom );
	T::eq( [ 768 => [ 4 ], 881 => [ 3 ], 1025 => [ 2 ], 1367 => [ 1 ] ], $bp['breakpoints'], 'custom breakpoints' );
} );

/* ---------------- پیکربندی ---------------- */

test( 'slider config: design defaults per device', function () {
	$c = Config::from_settings( slider_defaults(), PS_DEVICES );
	T::eq( 4.0, $c->devices['desktop']['perView'] );
	T::eq( 3.0, $c->devices['tablet']['perView'] );
	T::eq( 1.85, $c->devices['mobile']['perView'] );
	T::eq( 15, $c->devices['mobile']['gap'] );
	T::eq( 8, $c->count );

	$sw = $c->swiper( PS_DEVICES );
	T::eq( 1.85, $sw['slidesPerView'], 'mobile is the swiper base' );
	T::eq( 4.0, $sw['breakpoints']->{'1025'}['slidesPerView'] );
	T::false( $sw['autoplay'] );
} );

test( 'slider config: a saved device value beats the device default', function () {
	$c = Config::from_settings( slider_defaults( [ 'slides_per_view_mobile' => '2.5', 'slides_per_view' => '5' ] ), PS_DEVICES );
	T::eq( 5.0, $c->devices['desktop']['perView'] );
	T::eq( 3.0, $c->devices['tablet']['perView'], 'tablet default still applies, like Elementor CSS' );
	T::eq( 2.5, $c->devices['mobile']['perView'] );
} );

test( 'slider config: clamps and sanitises', function () {
	$c = Config::from_settings( [ 'posts_per_page' => 999, 'orderby' => 'evil', 'order' => 'x', 'slides_per_view' => '0', 'slides_per_group' => '9', 'space_between' => [ 'size' => -5 ], 'autoplay' => 'yes', 'autoplay_delay' => 10, 'sync_id' => 'Offers Sale!' ], PS_DEVICES );
	T::eq( Config::MAX_ITEMS, $c->count );
	T::eq( 'date', $c->orderby );
	T::eq( 'DESC', $c->order );
	T::eq( 1.0, $c->devices['desktop']['perView'], 'zero per view would divide by zero in swiper' );
	T::eq( 1, $c->devices['desktop']['perGroup'], 'cannot scroll more than visible' );
	T::eq( 0, $c->devices['desktop']['gap'] );
	T::eq( 1000, $c->autoplay );
	T::eq( 'offerssale', $c->sync_id );
} );

/* ---------------- کوئری ---------------- */

test( 'items: query respects catalog visibility, stock and sync filters', function () {
	$c    = Config::from_settings( [ 'posts_per_page' => 6, 'hide_out_of_stock' => 'yes' ], PS_DEVICES );
	$args = Items::query_args( $c );
	T::eq( 6, $args['posts_per_page'] );
	T::eq( [ 'exclude-from-catalog', 'outofstock' ], $args['tax_query'][0]['terms'] );

	$args = Items::query_args( $c, [ 'categories' => [ 12, 15 ] ] );
	T::eq( 'AND', $args['tax_query']['relation'] );
	T::eq( [ 12, 15 ], $args['tax_query'][1]['terms'] );
	T::true( $args['tax_query'][1]['include_children'] );

	add_filter( 'tekto_core/product_slider/query_args', function ( $a ) { $a['post__in'] = [ 1 ]; return $a; } );
	T::eq( [ 1 ], Items::query_args( $c )['post__in'], 'extension point' );
} );

test( 'items: filters from the browser are validated', function () {
	$GLOBALS['wp_term_ids'] = [ 12, 15 ];
	T::eq( [ 'categories' => [ 12, 15 ] ], Items::sanitize_filters( [ 'categories' => [ '12', 15, '12', 'abc', 999, -3 ] ] ) );
	T::eq( [], Items::sanitize_filters( [ 'categories' => [ 999 ] ] ), 'unknown terms dropped' );
	T::eq( [], Items::sanitize_filters( [] ) );

	$GLOBALS['wp_term_ids'] = range( 1, 50 );
	T::eq( 20, count( Items::sanitize_filters( [ 'categories' => range( 1, 50 ) ] )['categories'] ), 'max 20 categories' );
} );

/* ---------------- Listing ---------------- */

test( 'jetengine: only published, unprotected listings render', function () {
	listing( 900 );
	listing( 901, 'product', [ 'post_status' => 'draft' ] );
	listing( 902, 'product', [ 'post_password' => 'x' ] );
	new WP_Post( 903, 'page' );
	T::true( Jet_Engine::is_listing( 900 ) );
	T::false( Jet_Engine::is_listing( 901 ) );
	T::false( Jet_Engine::is_listing( 902 ) );
	T::false( Jet_Engine::is_listing( 903 ), 'a normal page id cannot be rendered through the slider' );
	T::eq( '', Jet_Engine::render_listing( 903, new WP_Post( 5, 'product' ) ) );
} );

test( 'jetengine: listing options put product listings first with their source', function () {
	listing( 910, 'post', [ 'post_title' => 'Blog card' ] );
	listing( 911, 'product', [ 'post_title' => 'Product card' ] );
	T::eq( [ 911 => 'Product card — product', 910 => 'Blog card — post' ], Jet_Engine::listing_options() );
} );

test( 'jetengine: each card renders with its own product as the current object, then restores', function () {
	listing( 900 );
	$page                   = new WP_Post( 1, 'page' );
	$GLOBALS['post']        = $page;
	$GLOBALS['jet_current'] = $page;

	$a = new WP_Post( 31, 'product' );
	$b = new WP_Post( 32, 'product' );
	T::eq( '<div class="elementor elementor-900">card 31</div>', Jet_Engine::render_listing( 900, $a ) );
	T::eq( '<div class="elementor elementor-900">card 32</div>', Jet_Engine::render_listing( 900, $b ) );
	T::eq( [ [ 900, 31, 31 ], [ 900, 32, 32 ] ], $GLOBALS['el_rendered'], 'JetEngine object and global $post both point at the card product' );
	T::eq( $page, $GLOBALS['jet_current'], 'JetEngine context restored' );
	T::eq( $page, $GLOBALS['post'], 'global post restored' );
} );

/* ---------------- مارکاپ و ویجت ---------------- */

test( 'slider render: structure, arrows, sync and data', function () {
	$c    = Config::from_settings( slider_defaults( [ 'sync_id' => 'offers' ] ), PS_DEVICES );
	$html = Renderer::render( $c, [ '<p>A</p>', '<p>B</p>' ], [ 'element' => 'e1' ], [ 'prev' => 'P', 'next' => 'N' ] );
	T::contains( '<div class="tk-ps" data-tk-ps="{&quot;element&quot;:&quot;e1&quot;}" data-tk-sync="offers" aria-roledescription="carousel">', $html );
	T::contains( '<div class="tk-ps__viewport swiper swiper-container"><div class="swiper-wrapper">', $html );
	T::contains( '<div class="swiper-slide tk-ps__slide" role="group" aria-label="1 از 2"><p>A</p></div>', $html );
	T::contains( '<div class="tk-ps__empty" hidden>', $html );
	T::contains( '<button type="button" class="tk-ps__arrow tk-ps__arrow--prev" aria-label="قبلی">P</button>', $html );
	T::contains( 'tk-ps__arrow--next" aria-label="بعدی">N</button>', $html );

	$empty = Renderer::render( $c, [], [], [ 'prev' => '', 'next' => '' ] );
	T::contains( 'class="tk-ps tk-ps--empty"', $empty );
	T::contains( '<div class="tk-ps__empty">محصولی پیدا نشد.</div>', $empty );
} );

test( 'slider widget: renders products through the listing', function () {
	listing( 900 );
	new WP_Post( 41, 'product' );
	new WC_Product( 41 );
	new WP_Post( 42, 'product' );
	new WC_Product( 42 );

	$w = new Product_Slider();
	$w->settings = slider_defaults( [ 'listing_id' => 900 ] );
	ob_start();
	$w->render_public();
	$html = ob_get_clean();

	T::contains( 'card 41', $html );
	T::contains( 'card 42', $html );
	T::contains( '&quot;rest&quot;:&quot;https:\/\/shop.test\/wp-json\/tekto\/v1\/product-slider&quot;', $html );
	T::contains( 'tk-ps__arrow-icon is-design', $html );
	T::contains( '&quot;slidesPerView&quot;:1.85', $html );
} );

test( 'slider widget: no listing — nothing on the site, placeholders in the editor', function () {
	$w = new Product_Slider();
	$w->settings = slider_defaults();
	ob_start();
	$w->render_public();
	T::eq( '', ob_get_clean() );

	\Elementor\Plugin::$instance->editor->edit = true;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	T::contains( 'tk-editor-notice', $html );
	T::eq( 8, substr_count( $html, 'tk-ps__placeholder' ) );
} );

/* ---------------- REST ---------------- */

test( 'rest: settings come only from the stored widget of the right type', function () {
	$tree = [
		[ 'id' => 'c1', 'elType' => 'container', 'elements' => [
			[ 'id' => 'w1', 'elType' => 'widget', 'widgetType' => 'tekto-product-slider', 'settings' => [ 'listing_id' => 900 ] ],
			[ 'id' => 'w2', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => [] ],
		] ],
	];
	T::eq( 'w1', Element_Settings::locate( $tree, 'w1', 'tekto-product-slider' )['id'] );
	T::eq( null, Element_Settings::locate( $tree, 'w2', 'tekto-product-slider' ), 'another widget type with that id is refused' );
	T::eq( null, Element_Settings::locate( $tree, 'nope', 'tekto-product-slider' ) );
} );

test( 'slider controls: balanced, unique, match fixture, Config keys exist', function () {
	$open = 0; $tabs = 0; $names = []; $list = [];
	foreach ( slider_controls() as [ $type, $name ] ) {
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

	$file = __DIR__ . '/../fixtures/product-slider-controls.txt';
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $list ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $list );

	$src = file_get_contents( TEKTO_CORE_PATH . 'includes/widgets/product-slider/class-config.php' ) . file_get_contents( TEKTO_CORE_PATH . 'includes/products/class-query-options.php' );
	preg_match_all( "/\\\$s\['([a-z_]+)'\]/", $src, $m );
	preg_match_all( "/resolve\( \\\$s, '([a-z_]+)'/", $src, $r );
	foreach ( array_unique( array_merge( $m[1], $r[1] ) ) as $key ) {
		T::true( isset( $names[ $key ] ), "Config reads unknown setting {$key}" );
	}
} );

test( 'slider css: never gives display to <style> inside a slide', function () {
	// در ویرایشگر، CSS قالب Listing به‌صورت <style> داخل هر اسلاید می‌آید
	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/product-slider.css' );
	$css = preg_replace( '#/\*.*?\*/#s', '', $css );
	preg_match_all( '/([^{}]+)\{[^}]*display\s*:/', $css, $m );
	foreach ( $m[1] as $selector ) {
		foreach ( explode( ',', $selector ) as $one ) {
			if ( preg_match( '/swiper-slide\s*>\s*(\*|:)/', $one ) ) {
				T::contains( ':not(style)', $one, 'slide child selector must exclude <style>: ' . trim( $one ) );
			}
		}
	}
} );

/* ---------------- استایل قالب‌های اتمی ---------------- */

test( 'listing styles: finds slider listings anywhere in the element tree', function () {
	$tree = [
		[ 'elType' => 'container', 'elements' => [
			[ 'widgetType' => 'tekto-product-slider', 'settings' => [ 'listing_id' => '31' ] ],
			[ 'elType' => 'e-flexbox', 'elements' => [
				[ 'widgetType' => 'tekto-product-slider', 'settings' => [ 'listing_id' => 44 ] ],
				[ 'widgetType' => 'tekto-product-slider', 'settings' => [ 'listing_id' => '31' ] ],
				[ 'widgetType' => 'tekto-product-slider', 'settings' => [] ],
				[ 'widgetType' => 'heading', 'settings' => [ 'listing_id' => 99 ] ],
			] ],
		] ],
	];
	T::eq( [ 31, 44 ], \Tekto_Core\Widgets\Product_Slider\Listing_Styles::listing_ids( $tree ) );
} );

test( 'listing styles: each listing declared to Elementor once, nested sliders too, no loop', function () {
	\Tekto_Core\Widgets\Product_Slider\Listing_Styles::reset();
	$declared = [];
	add_action( 'elementor/post/render', function ( $id ) use ( &$declared ) { $declared[] = $id; } );
	\Tekto_Core\Widgets\Product_Slider\Listing_Styles::hook();

	// صفحهٔ ۱ اسلایدری با قالب ۳۱ دارد؛ خودِ قالب ۳۱ اسلایدری با قالب ۳۱ (حلقه) و ۴۴
	$GLOBALS['el_docs'] = [
		1  => [ [ 'widgetType' => 'tekto-product-slider', 'settings' => [ 'listing_id' => 31 ] ] ],
		31 => [ [ 'widgetType' => 'tekto-product-slider', 'settings' => [ 'listing_id' => 31 ] ], [ 'widgetType' => 'tekto-product-slider', 'settings' => [ 'listing_id' => 44 ] ] ],
		44 => [],
	];
	do_action( 'elementor/post/render', 1 );
	do_action( 'elementor/post/render', 1 );
	T::eq( [ 1, 31, 44, 1 ], $declared, 'page, its listing, the listing\'s nested listing — each once' );
} );

test( 'listing styles: in the editor only the listing\'s own stylesheet is printed', function () {
	$new = [ 'base-desktop', 'local-31-frontend-desktop', 'base-mobile', 'global-classes-frontend-desktop', 'local-310-frontend-desktop', 'local-32-preview-desktop' ];
	T::eq( [ 'local-31-frontend-desktop' ], \Tekto_Core\Widgets\Product_Slider\Listing_Styles::printable( $new, 31, true ), 'shared base styles would override the editor\'s live styles' );
	T::eq( $new, \Tekto_Core\Widgets\Product_Slider\Listing_Styles::printable( $new, 31, false ), 'live site: everything the listing needs' );
} );

/* ---------------- فیلتر دسته و تخفیف ---------------- */

test( 'terms: full tree, path labels, counts, orphans and loops handled', function () {
	$t = function ( $id, $parent, $name, $count = 0 ) { return (object) [ 'term_id' => $id, 'parent' => $parent, 'name' => $name, 'count' => $count ]; };
	$out = \Tekto_Core\Support\Terms::build( [
		$t( 3, 1, 'انبردست', 4 ),
		$t( 1, 0, 'ابزار', 10 ),
		$t( 2, 0, 'برق &amp; نور', 6 ),
		$t( 4, 3, 'عایق‌دار', 2 ),
		$t( 5, 99, 'یتیم', 1 ),        // والد حذف‌شده
		$t( 6, 7, 'حلقه‌الف' ), $t( 7, 6, 'حلقه‌ب' ), // دادهٔ خراب
	] );
	T::eq( 'ابزار (10)', $out[1] );
	T::eq( 'ابزار › انبردست (4)', $out[3] );
	T::eq( 'ابزار › انبردست › عایق‌دار (2)', $out[4] );
	T::eq( 'برق & نور (6)', $out[2], 'entities decoded' );
	T::eq( 'یتیم (1)', $out[5], 'orphan becomes a root' );
	T::eq( [ 1, 3, 4, 2, 5 ], array_keys( $out ), 'tree order: parent, then its children; looped data skipped' );
} );

test( 'items: widget categories with or without sub-categories', function () {
	$c    = Config::from_settings( [ 'categories' => [ '12', 15, '12', 'x' ] ], PS_DEVICES );
	$args = Items::query_args( $c );
	T::eq( [ 12, 15 ], $c->categories );
	T::eq( 'AND', $args['tax_query']['relation'] );
	T::eq( [ 12, 15 ], $args['tax_query'][1]['terms'] );
	T::true( $args['tax_query'][1]['include_children'] );

	$c = Config::from_settings( [ 'categories' => [ 12 ], 'include_children' => '' ], PS_DEVICES );
	T::false( Items::query_args( $c )['tax_query'][1]['include_children'] );

	T::false( isset( Items::query_args( Config::from_settings( [], PS_DEVICES ) )['tax_query']['relation'] ), 'no categories: only catalog visibility' );
} );

test( 'items: on sale only, including variable products, empty means none', function () {
	// ووکامرس گزینه (101) و والدش (100) هر دو را برمی‌گرداند
	$GLOBALS['wc_on_sale'] = [ 7, 100, 101, '7' ];
	$args = Items::query_args( Config::from_settings( [ 'on_sale' => 'yes' ], PS_DEVICES ) );
	T::eq( [ 7, 100, 101 ], $args['post__in'] );
	T::eq( 'product', $args['post_type'], 'variations never become their own cards' );

	$GLOBALS['wc_on_sale'] = [];
	T::eq( [ 0 ], Items::query_args( Config::from_settings( [ 'on_sale' => 'yes' ], PS_DEVICES ) )['post__in'], 'no sales = no products, not all products' );

	T::false( isset( Items::query_args( Config::from_settings( [], PS_DEVICES ) )['post__in'] ) );
} );

test( 'items: category + on sale + sync filter all combine (AND)', function () {
	$GLOBALS['wc_on_sale'] = [ 5, 6 ];
	$args = Items::query_args( Config::from_settings( [ 'categories' => [ 12 ], 'on_sale' => 'yes' ], PS_DEVICES ), [ 'categories' => [ 30 ] ] );
	T::eq( [ 5, 6 ], $args['post__in'] );
	T::eq( 'AND', $args['tax_query']['relation'] );
	T::eq( [ 12 ], $args['tax_query'][1]['terms'], 'widget categories' );
	T::eq( [ 30 ], $args['tax_query'][2]['terms'], 'sync narrows inside them' );
	T::eq( 4, count( $args['tax_query'] ), 'relation + visibility + widget + sync' );
} );

test( 'product slider «current product category»: deepest categories of the page product, product itself excluded', function () {
	// ابزار اندازه گیری (10) › مولتی متر (11) › مولتی متر دیجیتال (13)
	foreach ( [ 10 => 0, 11 => 10, 13 => 11, 20 => 0 ] as $id => $parent ) {
		$GLOBALS['wp_term_data'][ $id ] = (object) [ 'term_id' => $id, 'name' => 't' . $id, 'parent' => $parent, 'taxonomy' => 'product_cat', 'count' => 1, 'slug' => 't' . $id ];
	}
	$GLOBALS['wp_post_terms'][501]['product_cat'] = [ 10, 13, 20 ];
	$GLOBALS['wp_options']['default_product_cat'] = 20; // «دسته‌بندی نشده»
	T::eq( [ 13 ], \Tekto_Core\Products\Query_Options::context_terms( 501 ), 'deepest: the parent ticked too is dropped; uncategorized ignored' );
	T::eq( [ 11 ], \Tekto_Core\Products\Query_Options::context_terms( 501, 'parent' ) );
	T::eq( [ 10, 13 ], \Tekto_Core\Products\Query_Options::context_terms( 501, 'all' ) );
	T::eq( [], \Tekto_Core\Products\Query_Options::context_terms( 0 ) );

	$c = Config::from_settings( [ 'cat_scope' => 'current', 'categories' => [ 99 ] ], PS_DEVICES );
	$c->context = 501;
	$args = Items::query_args( $c );
	T::eq( [ 13 ], $args['tax_query'][1]['terms'], 'own category, not the widget categories' );
	T::true( $args['tax_query'][1]['include_children'] );
	T::eq( [ 501 ], $args['post__not_in'], 'the product itself is not suggested' );

	$c->context = 0;
	T::eq( [ 0 ], Items::query_args( $c )['tax_query'][1]['terms'], 'outside a product page: nothing (not all products)' );

	// صفحهٔ محصول: محصول از کوئری صفحه
	$GLOBALS['wp_queried'] = new WP_Post( 501, 'product', [ 'post_title' => 'p' ] );
	new WC_Product( 501 );
	$c = Config::from_settings( [ 'cat_scope' => 'current' ], PS_DEVICES );
	$c->set_context();
	T::eq( 501, $c->context );
	$c2 = Config::from_settings( [], PS_DEVICES );
	$c2->set_context();
	T::eq( 0, $c2->context, 'custom categories: no context needed' );
} );
