<?php
use Tekto_Core\Widgets\Post_Showcase\Config;
use Tekto_Core\Widgets\Post_Showcase\Post_Showcase;
use Tekto_Core\Widgets\Post_Showcase\Query;
use Tekto_Core\Widgets\Post_Showcase\Renderer;

const SHOWCASE_DEVICES = [ 'desktop' => null, 'tablet' => 1024, 'mobile' => 767 ];

function ps_render( array $settings = [], bool $editor = false ): string {
	$w = new Post_Showcase();
	$w->settings = widget_defaults( new Post_Showcase(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

function ps_posts( int $n ): void {
	$GLOBALS['wp_query_posts'] = [];
	for ( $i = 1; $i <= $n; $i++ ) {
		$GLOBALS['wp_query_posts'][] = new WP_Post( 100 + $i, 'post', [ 'post_title' => 'مقاله ' . $i ] );
	}
}

test( 'post showcase controls: balanced, unique, match fixture', function () {
	check_controls( new Post_Showcase(), 'post-showcase-controls.txt', [ 'includes/widgets/post-showcase/class-config.php' => [] ] );
} );

test( 'post showcase: desktop = three fixed cards, mobile = slider', function () {
	$c = Config::from_settings( [], SHOWCASE_DEVICES );
	T::eq( [ 'mode' => 'spotlight', 'card' => 'featured', 'pv' => 3.0, 'center' => 49.0, 'gap' => 36, 'count' => 3 ], $c->devices['desktop'] );
	T::eq( 'spotlight', $c->devices['tablet']['mode'], 'tablet like desktop by default' );
	T::eq( [ 'mode' => 'slider', 'card' => 'featured', 'pv' => 1.0, 'center' => 49.0, 'gap' => 16, 'count' => 6 ], $c->devices['mobile'] );
	T::eq( 6, $c->count, 'one query with the largest count' );
	T::eq( 1, $c->start_index( 6 ), 'the middle card is the second article' );
	T::eq( 0, $c->start_index( 1 ) );
	T::true( $c->needs( 'normal' ) && $c->needs( 'featured' ) );

	$c = Config::from_settings( [ 'tablet_layout' => 'mobile', 'mobile_count' => 4, 'per_view' => '1.15', 'mobile_gap' => '0', 'slider_card' => 'normal', 'center_width' => 200, 'gap' => -5 ], SHOWCASE_DEVICES );
	T::eq( 'slider', $c->devices['tablet']['mode'] );
	T::eq( [ 'mode' => 'slider', 'card' => 'normal', 'pv' => 1.15, 'center' => 90.0, 'gap' => 0, 'count' => 4 ], $c->devices['mobile'] );
	T::eq( 90.0, $c->devices['desktop']['center'] );
	T::eq( 0, $c->devices['desktop']['gap'] );
	T::eq( 4, $c->count, 'desktop 3, mobile 4' );

	$c = Config::from_settings( [ 'mobile_count' => 99 ], SHOWCASE_DEVICES );
	T::eq( Config::MAX_ITEMS, $c->count );
} );

test( 'post showcase: query sources', function () {
	$a = Query::args( Config::from_settings( [], SHOWCASE_DEVICES ), 77 );
	T::eq( 'post', $a['post_type'] );
	T::eq( 6, $a['posts_per_page'] );
	T::eq( [ 77 ], $a['post__not_in'] );
	T::true( $a['ignore_sticky_posts'] );
	T::false( isset( $a['tax_query'] ) );

	$a = Query::args( Config::from_settings( [ 'source' => 'terms', 'categories' => [ '5', '6' ], 'tags' => [ '9' ], 'include_children' => '' ], SHOWCASE_DEVICES ) );
	T::eq( 'AND', $a['tax_query']['relation'] );
	T::eq( [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => [ 5, 6 ], 'include_children' => false ], $a['tax_query'][0] );
	T::eq( [ 9 ], $a['tax_query'][1]['terms'] );

	$a = Query::args( Config::from_settings( [ 'source' => 'manual', 'manual_ids' => [ '12', '7', '77' ] ], SHOWCASE_DEVICES ), 77 );
	T::eq( [ 12, 7 ], $a['post__in'], 'keeps the chosen order, without the current post' );
	T::eq( 'post__in', $a['orderby'] );
	T::eq( 2, $a['posts_per_page'] );
	T::eq( 6, Query::args( Config::from_settings( [ 'source' => 'manual', 'manual_ids' => range( 1, 10 ) ], SHOWCASE_DEVICES ) )['posts_per_page'], 'manual: at most the largest device count' );

	new WP_Post( 77, 'post' );
	$GLOBALS['wp_post_terms'][77]['category'] = [ 3, 4 ];
	$a = Query::args( Config::from_settings( [ 'source' => 'related' ], SHOWCASE_DEVICES ), 77 );
	T::eq( [ [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => [ 3, 4 ] ] ], $a['tax_query'] );
	T::eq( [ 77 ], $a['post__not_in'] );

	add_filter( 'tekto_core/post_showcase/query_args', function ( $args ) { $args['author'] = 2; return $args; } );
	T::eq( 2, Query::args( Config::from_settings( [], SHOWCASE_DEVICES ) )['author'] );
} );

test( 'post showcase: each slide carries both cards; second slide active', function () {
	listing( 900, 'post' );
	listing( 901, 'post' );
	ps_posts( 4 );
	$html = ps_render( [ 'listing_id' => 900, 'featured_listing_id' => 901 ] );

	T::contains( '<div class="tk-ps has-normal has-featured has-dots" data-tk-ps="', $html );
	T::eq( 4, substr_count( $html, 'class="tk-ps__slide' ) );
	T::contains( '<div class="tk-ps__slide is-active" role="group" aria-roledescription="اسلاید" aria-label="2 از 4" data-index="1"><div class="tk-ps__card tk-ps__card--normal"><div class="elementor elementor-900">card 102</div></div><div class="tk-ps__card tk-ps__card--featured"><div class="elementor elementor-901">card 102</div></div></div>', $html );
	T::eq( 1, substr_count( $html, 'tk-ps__slide is-active' ) );
	T::contains( 'class="tk-ps__arrow tk-ps__arrow--prev" aria-label="قبلی"', $html );
	T::contains( '<style>@media (min-width:1025px){.elementor-element-w123 .tk-ps{--tk-ps-gap:36px}', $html );

	T::contains( 'class="tk-ps has-normal has-featured has-dots"', $html, 'dots on (mobile slider), arrows off' );
} );

test( 'post showcase: device CSS — spotlight widths and card swap, slider widths, fallbacks', function () {
	$c   = Config::from_settings( [ 'per_view' => '1.2' ], SHOWCASE_DEVICES );
	$css = Renderer::device_css( '.e', $c, SHOWCASE_DEVICES, [ 'normal' => true, 'featured' => true ] );
	T::contains( '@media (min-width:1025px){.e .tk-ps{--tk-ps-gap:36px}.e .tk-ps .tk-ps__slide{width:calc((100% - 49% - 72px) / 2)}.e .tk-ps .tk-ps__slide.is-active{width:49%}.e .tk-ps .tk-ps__nav{display:none}.e .tk-ps .tk-ps__slide:nth-child(n+4){display:none}.e .tk-ps .tk-ps__card{display:none}.e .tk-ps .tk-ps__slide>.tk-ps__card--normal{display:block}.e .tk-ps .tk-ps__slide.is-active>.tk-ps__card--normal{display:none}.e .tk-ps .tk-ps__slide.is-active>.tk-ps__card--featured{display:block}}', $css );
	T::contains( '@media (max-width:767px){.e .tk-ps{--tk-ps-gap:16px}.e .tk-ps .tk-ps__slide{width:calc((100% - 3.2px) / 1.2)}.e .tk-ps .tk-ps__dots{display:flex}.e .tk-ps .tk-ps__dot:nth-child(n+7){display:none}.e .tk-ps .tk-ps__slide:nth-child(n+7){display:none}.e .tk-ps .tk-ps__card{display:none}.e .tk-ps .tk-ps__slide>.tk-ps__card--featured{display:block}}', $css );

	// فقط یک قالب: همان برای همه
	$css = Renderer::device_css( '.e', $c, SHOWCASE_DEVICES, [ 'normal' => true, 'featured' => false ] );
	T::false( strpos( $css, 'card--featured{display:block}' ) !== false );
	T::contains( '@media (max-width:767px){.e .tk-ps{--tk-ps-gap:16px}.e .tk-ps .tk-ps__slide{width:calc((100% - 3.2px) / 1.2)}.e .tk-ps .tk-ps__dots{display:flex}.e .tk-ps .tk-ps__dot:nth-child(n+7){display:none}.e .tk-ps .tk-ps__slide:nth-child(n+7){display:none}.e .tk-ps .tk-ps__card{display:none}.e .tk-ps .tk-ps__slide>.tk-ps__card--normal{display:block}}', $css );

	$data = Renderer::data( $c, SHOWCASE_DEVICES );
	T::eq( [ 'min' => 1025, 'max' => null, 'mode' => 'spotlight', 'pv' => 3.0, 'center' => 49.0, 'gap' => 36, 'count' => 3 ], $data['devices'][0] );
	T::eq( [ 'min' => 0, 'max' => 767, 'mode' => 'slider', 'pv' => 1.2, 'center' => 49.0, 'gap' => 16, 'count' => 6 ], $data['devices'][2] );
	T::eq( 0, $data['autoplay'] );
	T::eq( [ 'devices', 'loop', 'autoplay', 'pause', 'drag', 'speed' ], array_keys( $data ) );
} );

test( 'post showcase: empty, no-listing and editor placeholder states', function () {
	listing( 900, 'post' );
	ps_posts( 0 );
	T::contains( '<div class="tk-ps__empty">مقاله‌ای پیدا نشد.</div>', ps_render( [ 'listing_id' => 900 ] ) );
	T::eq( '', ps_render(), 'frontend without listing: nothing' );
	$ed = ps_render( [], true );
	T::contains( 'tk-editor-notice', $ed );
	T::eq( 6, substr_count( $ed, 'tk-ps__placeholder is-featured' ) );
	T::eq( 6, substr_count( $ed, 'class="tk-ps__placeholder"' ) );
	T::eq( [ 900, 901 ], \Tekto_Core\Widgets\Product_Slider\Listing_Styles::listing_ids( [ [ 'widgetType' => 'tekto-post-showcase', 'settings' => [ 'listing_id' => 900, 'featured_listing_id' => 901 ] ] ] ), 'atomic styles declared for both cards' );
} );

test( 'post showcase: dots printed by the server (no JS / delayed JS), count = n - per view + 1', function () {
	T::eq( 6, Config::dot_count( 6, 1.0 ) );
	T::eq( 6, Config::dot_count( 6, 1.2 ), '1.2 per view: last step clamps to the end (same as the script)' );
	T::eq( 5, Config::dot_count( 6, 2.0 ) );
	T::eq( 0, Config::dot_count( 1, 1.0 ) );
	T::eq( 0, Config::dot_count( 2, 2.0 ), 'everything fits: no dots' );

	listing( 900, 'post' );
	ps_posts( 4 );
	$html = ps_render( [ 'listing_id' => 900 ] );
	T::contains( '<div class="tk-ps__dots" role="group" aria-label="انتخاب اسلاید"><button type="button" class="tk-ps__dot is-active" aria-label="1" data-dist="0" aria-current="true"></button><button type="button" class="tk-ps__dot" aria-label="2" data-dist="1"></button>', $html );
	T::eq( 4, substr_count( $html, '<button type="button" class="tk-ps__dot' ) );
	T::contains( '.tk-ps .tk-ps__dots{display:flex}', $html, 'mobile breakpoint shows them without the script class' );
	T::eq( 0, substr_count( ps_render( [ 'listing_id' => 900, 'show_dots' => '' ] ), '<button type="button" class="tk-ps__dot' ) );
} );
