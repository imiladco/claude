<?php
use Tekto_Core\Integrations\Loop_Filter;
use Tekto_Core\Widgets\Loop_Pagination\Config;
use Tekto_Core\Widgets\Loop_Pagination\Loop_Pagination;
use Tekto_Core\Widgets\Loop_Pagination\Pages;
use Tekto_Core\Widgets\Loop_Pagination\Renderer;

function lp_query( int $pages ) {
	return new class( $pages ) {
		public $max_num_pages;
		public $vars = [];
		public function __construct( $p ) { $this->max_num_pages = $p; }
		public function get( $k ) { return $this->vars[ $k ] ?? null; }
		public function set( $k, $v ) { $this->vars[ $k ] = $v; }
	};
}

function lp_render( array $settings = [], bool $editor = false ): string {
	$w = new Loop_Pagination();
	$w->settings = widget_defaults( new Loop_Pagination(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'loop pagination controls: balanced, unique, match fixture', function () {
	check_controls( new Loop_Pagination(), 'loop-pagination-controls.txt', [ 'includes/widgets/loop-pagination/class-config.php' => [] ] );
} );

test( 'loop pagination: page list like the design and like paginate_links', function () {
	T::eq( [ 1, 2, 'dots', 12 ], Pages::build( 1, 12, 1, 1 ) );
	T::eq( [ 1, 'dots', 5, 6, 7, 'dots', 12 ], Pages::build( 6, 12, 1, 1 ) );
	T::eq( [ 1, 2, 3, 4, 'dots', 12 ], Pages::build( 3, 12, 1, 1 ), 'a single hidden page is shown, not «…»' );
	T::eq( [ 1, 'dots', 11, 12 ], Pages::build( 12, 12, 1, 1 ) );
	T::eq( [ 1, 2, 3 ], Pages::build( 2, 3, 1, 1 ) );
	T::eq( [ 1, 'dots', 6, 'dots', 12 ], Pages::build( 6, 12, 1, 0 ) );
	T::eq( [ 1 ], Pages::build( 5, 1, 1, 1 ) );
} );

test( 'loop pagination: markup on page one of twelve', function () {
	$c    = Config::from_settings( [] );
	$html = Renderer::render( $c, 1, 12, function ( $n ) { return 'https://shop.test/blog/page/' . $n . '/'; }, [ 'prev' => '<i>P</i>', 'next' => '<i>N</i>' ], [ 'query' => 'tekto_blog' ] );
	T::contains( '<nav class="tk-pg tk-pg--arrows-text" aria-label="صفحه‌بندی" data-tk-loop="{&quot;query&quot;:&quot;tekto_blog&quot;}">', $html );
	T::contains( '<span class="tk-pg__item tk-pg__prev is-disabled" aria-disabled="true"><i>P</i><span class="tk-pg__label">قبلی</span></span>', $html );
	T::contains( '<span class="tk-pg__item is-current" aria-current="page">۱</span>', $html );
	T::contains( '<a class="tk-pg__item" href="https://shop.test/blog/page/2/" aria-label="صفحهٔ ۲">۲</a>', $html );
	T::contains( '<span class="tk-pg__item tk-pg__dots" aria-hidden="true">…</span>', $html );
	T::contains( '>۱۲</a>', $html );
	T::contains( '<a class="tk-pg__item tk-pg__next" href="https://shop.test/blog/page/2/" rel="next" aria-label="بعدی"><span class="tk-pg__label">بعدی</span><i>N</i></a>', $html );
	T::contains( '<span class="tk-pg__counter">۱ از ۱۲</span>', $html );

	$c = Config::from_settings( [ 'edge' => 'hide', 'persian_digits' => '' ] );
	$html = Renderer::render( $c, 12, 12, function ( $n ) { return '/p/' . $n; }, [ 'prev' => '', 'next' => '' ], [] );
	T::not_contains( 'tk-pg__next', $html, 'hidden on the last page' );
	T::contains( 'rel="prev"', $html );
	T::contains( '>12<', $html );
	T::eq( '', Renderer::render( Config::from_settings( [] ), 1, 1, 'strval', [ 'prev' => '', 'next' => '' ], [] ), 'single page hidden' );
	T::contains( 'is-current', Renderer::render( Config::from_settings( [ 'hide_single' => '' ] ), 1, 1, 'strval', [ 'prev' => '', 'next' => '' ], [] ) );
} );

test( 'loop pagination widget: reads the loop grid query; defers when rendered before it', function () {
	Loop_Filter::reset();
	$GLOBALS['wp_query_vars']['paged'] = 2;

	// صفحه‌بندی پیش از لوپ گرید: علامت، بعد پر می‌شود
	$token = lp_render();
	T::contains( '<!--tekto-loop-', $token );
	Loop_Filter::watch( 'tekto_blog', true );
	$q = lp_query( 5 );
	Loop_Filter::prepare( $q, 'tekto_blog' );
	T::false( $q->vars['no_found_rows'], 'page count needed' );
	T::eq( 2, $q->vars['paged'], 'loop grid gets the page even with its own pagination off' );
	$filled = Loop_Filter::fill( '<main>' . $token . '</main>' );
	T::contains( '<span class="tk-pg__item is-current" aria-current="page">۲</span>', $filled );
	T::contains( 'href="https://shop.test/page/1/"', $filled );
	T::contains( '>۵</a>', $filled );

	// بعد از لوپ گرید: مستقیم
	T::contains( 'aria-current="page">۲</span>', lp_render() );

	// ویرایشگر بدون لوپ گرید: نمونهٔ طرح
	Loop_Filter::reset();
	$ed = lp_render( [], true );
	T::contains( 'tk-editor-notice', $ed );
	T::contains( '>۱۲</a>', $ed );
	T::contains( 'href="#"', $ed );
	T::eq( '', Loop_Filter::fill( '' ) );
	Loop_Filter::reset();
} );

test( 'loop filter: query ids are found in the document before the grid renders', function () {
	$tree = [ [ 'elements' => [
		[ 'widgetType' => 'tekto-blog-header', 'settings' => [] ],
		[ 'widgetType' => 'loop-grid', 'settings' => [ 'query_id' => 'tekto_blog' ] ],
		[ 'elements' => [ [ 'widgetType' => 'tekto-loop-pagination', 'settings' => [ 'query_id' => 'news' ] ] ] ],
	] ] ];
	T::eq( [ 'tekto_blog' => false, 'news' => true ], Loop_Filter::ids( $tree ) );

	Loop_Filter::reset();
	$GLOBALS['wp_actions'] = [];
	Loop_Filter::watch( 'news' );
	Loop_Filter::watch( 'news', true );
	T::eq( 1, count( $GLOBALS['wp_actions']['elementor/query/news'] ), 'one hook per id' );
	Loop_Filter::reset();
} );

/* ---------------- فروشگاه: آرشیو و جت‌انجین ---------------- */

/** شبیه‌ساز Query Builder جت‌انجین با همان متدهای مستند */
function lp_jet_manager( array $queries ): void {
	if ( ! class_exists( '\Jet_Engine\Query_Builder\Manager' ) ) {
		eval( 'namespace Jet_Engine\Query_Builder; class Manager { public static $q = []; public static function instance() { return new self(); } public function get_query_by_id( $id ) { return self::$q[ $id ] ?? null; } }' );
	}
	\Jet_Engine\Query_Builder\Manager::$q = $queries;
}

function lp_jet_query( int $id, int $pages, int $items ) {
	return new class( $id, $pages, $items ) {
		public $id; public $pages; public $items; public $props = [];
		public function __construct( $id, $p, $i ) { $this->id = $id; $this->pages = $p; $this->items = $i; }
		public function get_items_pages_count() { return $this->pages; }
		public function get_items_total_count() { return $this->items; }
		public function set_filtered_prop( $k, $v ) { $this->props[ $k ] = $v; }
	};
}

test( 'pagination: shop/category archive (JetEngine listing as archive) reads the main query', function () {
	Loop_Filter::reset();
	$GLOBALS['wp_query'] = (object) [ 'max_num_pages' => 10, 'found_posts' => 120 ];
	$GLOBALS['wp_query_vars']['paged'] = 3;

	T::eq( [ 'total' => 10, 'current' => 3, 'items' => 120 ], \Tekto_Core\Integrations\List_Source::pages( 'archive' ) );

	$html = lp_render( [ 'source' => 'archive' ] );
	T::contains( '<nav class="tk-pg', $html );
	T::contains( '&quot;query&quot;:&quot;archive&quot;', $html );
	T::contains( 'aria-current="page">۳<', $html );
	T::contains( '>۱۰<', $html );
	T::not_contains( '<!--tekto-loop', $html, 'archive never deferred' );
	unset( $GLOBALS['wp_query'] );
} );

test( 'pagination: JetEngine Query Builder query — pages from the query, page number given to it', function () {
	Loop_Filter::reset();
	\Tekto_Core\Integrations\List_Source::reset();
	$q = lp_jet_query( 12, 6, 70 );
	lp_jet_manager( [ 12 => $q ] );
	$GLOBALS['wp_query_vars']['paged'] = 2;

	$html = lp_render( [ 'source' => 'jet', 'jet_query' => 12 ] );
	T::contains( '&quot;query&quot;:&quot;jet-12&quot;', $html );
	T::contains( 'aria-current="page">۲<', $html );
	T::contains( '>۶<', $html );

	// فقط کوئری‌ای که صفحه‌بندی تکتو دارد صفحه می‌گیرد
	\Tekto_Core\Integrations\List_Source::jet_page( $q );
	T::eq( [], $q->props, 'not watched yet' );
	\Tekto_Core\Integrations\List_Source::scan_document( new class() { public function get_elements_data() {
		return [ [ 'elements' => [ [ 'widgetType' => 'tekto-loop-pagination', 'settings' => [ 'source' => 'jet', 'jet_query' => '12' ] ] ] ] ];
	} } );
	\Tekto_Core\Integrations\List_Source::jet_page( $q );
	T::eq( [ '_page' => 2 ], $q->props );
	$other = lp_jet_query( 13, 1, 1 );
	\Tekto_Core\Integrations\List_Source::jet_page( $other );
	T::eq( [], $other->props );

	// صفحهٔ ۱: دست نمی‌خورد؛ کوئری ناموجود: بدون خروجی
	$GLOBALS['wp_query_vars']['paged'] = 1;
	$q->props = [];
	\Tekto_Core\Integrations\List_Source::jet_page( $q );
	T::eq( [], $q->props );
	T::contains( 'class="tk-pg is-empty"', lp_render( [ 'source' => 'jet', 'jet_query' => 99 ] ), 'hidden placeholder' );
	T::not_contains( 'tk-pg-why', lp_render( [ 'source' => 'jet', 'jet_query' => 99 ] ), 'visitors never see the reason' );
} );

test( 'pagination: archive/jet widgets do not register Loop Grid query hooks', function () {
	T::eq( [ 'shop_grid' => true ], Loop_Filter::ids( [
		[ 'widgetType' => 'tekto-loop-pagination', 'settings' => [ 'source' => 'archive', 'query_id' => 'x' ] ],
		[ 'widgetType' => 'tekto-loop-pagination', 'settings' => [ 'source' => 'jet', 'jet_query' => 3 ] ],
		[ 'widgetType' => 'tekto-loop-pagination', 'settings' => [ 'query_id' => 'shop_grid' ] ],
	] ) );
	T::eq( 'jet-5', ( Config::from_settings( [ 'source' => 'jet', 'jet_query' => '5' ] ) )->key() );
	T::eq( 'tekto_blog', ( Config::from_settings( [] ) )->key(), 'old saved widgets: Loop Grid as before' );
} );


test( 'pagination: admins see why it is hidden, visitors never', function () {
	Loop_Filter::reset();
	$q = new class() {
		public $max_num_pages = 1; public $found_posts = 7; public $singular = false;
		public function is_singular() { return $this->singular; }
		public function get( $k ) { return 'posts_per_page' === $k ? 16 : null; }
	};
	$GLOBALS['wp_query'] = $q;

	$html = lp_render( [ 'source' => 'archive' ] );
	T::not_contains( 'tk-pg-why', $html, 'visitor' );

	$GLOBALS['wp_current_caps'] = [ 'edit_theme_options' ];
	$html = lp_render( [ 'source' => 'archive' ] );
	T::contains( 'tk-pg-why', $html );
	T::contains( 'فقط یک صفحه: 7 مورد در این صفحه، 16 مورد در هر صفحه', $html );

	$q->singular = true;
	T::contains( 'این صفحه «آرشیو» نیست', lp_render( [ 'source' => 'archive' ] ) );

	T::contains( 'کوئری شمارهٔ 99', lp_render( [ 'source' => 'jet', 'jet_query' => 99 ] ) );

	// صفحه‌بندی واقعی: پیام نیست
	$q->singular = false;
	$q->max_num_pages = 3;
	T::not_contains( 'tk-pg-why', lp_render( [ 'source' => 'archive' ] ) );
	unset( $GLOBALS['wp_query'], $GLOBALS['wp_current_caps'] );
} );
