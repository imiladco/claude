<?php
use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Integrations\Loop_Filter;
use Tekto_Core\Widgets\Product_Search\Config;
use Tekto_Core\Widgets\Product_Search\Product_Search;
use Tekto_Core\Widgets\Product_Search\Renderer;

/** کوئری ساختگی با get/set و پرچم‌ها */
function psr_query( array $vars = [], bool $main = true, bool $tax = false ) {
	return new class( $vars, $main, $tax ) {
		public $vars; public $main; public $tax;
		public function __construct( $v, $m, $t ) { $this->vars = $v; $this->main = $m; $this->tax = $t; }
		public function get( $k ) { return $this->vars[ $k ] ?? ''; }
		public function set( $k, $v ) { $this->vars[ $k ] = $v; }
		public function is_main_query() { return $this->main; }
		public function is_tax( $t = '' ) { return $this->tax; }
	};
}

function psr_render( array $settings = [] ): string {
	$w = new Product_Search();
	$w->settings = widget_defaults( new Product_Search(), $settings );
	ob_start();
	$w->render_public();
	return (string) ob_get_clean();
}

test( 'product search controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Search(), 'product-search-controls.txt', [] );
} );

test( 'product search: Persian normalisation, words, digit variants', function () {
	T::eq( 'مولتیمتر دیجیتال', List_Search::normalize( "مولتي\u{200C}متر   ديجيتال" ) );
	T::eq( [ 'مولتی', 'متر', 'فلوک' ], List_Search::words( 'مولتی  متر فلوک متر' ) );
	T::eq( [ 'UT139', 'UT۱۳۹' ], List_Search::variants( 'UT139' ) );
	T::eq( [ '۱۱۷', '117' ], List_Search::variants( '۱۱۷' ) );
	$_GET['keyword'] = '  <b>مولتی</b>   متر ';
	T::eq( 'مولتی متر', List_Search::requested() );
	$_GET['keyword'] = str_repeat( 'ب', 200 );
	T::eq( List_Search::MAX, mb_strlen( List_Search::requested() ) );
	$_GET['keyword'] = [ 'x' ];
	T::eq( '', List_Search::requested(), 'arrays ignored' );
} );

test( 'product search SQL: every word in the normalised title, or the SKU', function () {
	$sql = List_Search::sql( 'مولتی 117', true );
	T::contains( "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(wp_posts.post_title, '\u{200C}', ''), 'ـ', ''), 'ي', 'ی'), 'ى', 'ی'), 'ك', 'ک') LIKE '%مولتی%'", $sql );
	T::contains( "LIKE '%117%' OR", $sql );
	T::contains( "LIKE '%۱۱۷%'", $sql, 'Persian digits too' );
	T::contains( ') AND (', $sql, 'words joined with AND' );
	T::contains( 'wp_wc_product_meta_lookup WHERE sku LIKE', $sql );
	T::contains( "v.post_type = 'product_variation'", $sql, 'variation SKU → parent' );
	T::not_contains( 'sku', List_Search::sql( 'مولتی', false ), 'posts: no SKU' );
	T::contains( "LIKE '%50\\\\%%'", List_Search::sql( '50%', false ), 'LIKE wildcards escaped' );
	T::eq( '', List_Search::sql( '   ', true ) );
} );

test( 'product search: only the main product list query gets the keyword (AND with everything else)', function () {
	$_GET['keyword'] = 'فلوک';

	$q = psr_query( [ 'wc_query' => 'product_query', 'tax_query' => [ [ 'taxonomy' => 'product_cat', 'terms' => [ 5 ] ] ] ] );
	List_Search::main_query( $q );
	T::eq( 'فلوک', $q->get( List_Search::VAR ) );
	T::eq( [ [ 'taxonomy' => 'product_cat', 'terms' => [ 5 ] ] ], $q->get( 'tax_query' ), 'category condition kept' );
	T::contains( ' AND (', List_Search::where( ' AND x=1', $q ), 'appended to existing conditions' );
	T::eq( '', List_Search::orderby( 'relevance', $q ), 'WP search ordering off' );

	$side = psr_query( [ 'post_type' => 'product' ], false );
	List_Search::main_query( $side );
	T::eq( '', $side->get( List_Search::VAR ), 'secondary queries (related products, menus) untouched' );

	$blog = psr_query( [ 'post_type' => 'post' ] );
	List_Search::main_query( $blog );
	T::eq( '', $blog->get( List_Search::VAR ), 'blog main query untouched' );

	$GLOBALS['wp_is']['admin'] = true;
	$admin = psr_query( [ 'wc_query' => 'product_query' ] );
	List_Search::main_query( $admin );
	T::eq( '', $admin->get( List_Search::VAR ) );
	unset( $GLOBALS['wp_is']['admin'] );

	// مرتب‌سازی: کل عبارت در عنوان اول، مگر کاربر مرتب‌سازی انتخاب کرده
	T::contains( "CASE WHEN", List_Search::relevance( 'wp_posts.menu_order ASC', $q ) );
	T::contains( ', wp_posts.menu_order ASC', List_Search::relevance( 'wp_posts.menu_order ASC', $q ) );
	$_GET['orderby'] = 'price';
	T::eq( 'wp_posts.price', List_Search::relevance( 'wp_posts.price', $q ) );

	T::eq( [ 'noindex' => true, 'follow' => true ], List_Search::robots( [] ), 'search result pages not indexed' );
	unset( $_GET['keyword'] );
	T::eq( [], List_Search::robots( [] ) );
} );

test( 'product search: Loop Grid and JetEngine queries get it too', function () {
	Loop_Filter::reset();
	List_Source::reset();
	$_GET['keyword'] = 'مقاله';
	$loop = psr_query();
	Loop_Filter::prepare( $loop, 'blog' );
	T::eq( 'مقاله', $loop->get( List_Search::VAR ) );

	$jet = new class() { public $id = 7; public $final_query = [ 'post_type' => 'product' ]; };
	List_Source::watch_jet( 7 );
	List_Source::jet_page( $jet );
	T::eq( 'مقاله', $jet->final_query[ List_Search::VAR ] );

	T::eq( [ 9 ], List_Source::jet_ids( [ [ 'widgetType' => 'tekto-product-search', 'settings' => [ 'source' => 'jet', 'jet_query' => 9 ] ] ] ) );
	T::eq( [ 'q1' => false ], Loop_Filter::ids( [ [ 'widgetType' => 'tekto-product-search', 'settings' => [ 'source' => 'loop', 'query_id' => 'q1' ] ], [ 'widgetType' => 'tekto-product-search', 'settings' => [ 'source' => 'archive' ] ] ] ) );
} );

test( 'product search widget: shop, category (only that category), elsewhere → shop', function () {
	// فروشگاه
	$GLOBALS['wp_is']['shop']   = true;
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	$_GET                       = [ 'orderby' => 'price', 'min_price' => '100', 'paged' => '3', 'keyword' => 'فلوک', 'bad key' => 'x' ];
	$html = psr_render();
	T::contains( '<form class="tk-ps tk-ps--morph tk-ps--anim-rotate has-value" role="search" method="get" action="https://shop.test/shop/"', $html );
	T::contains( 'data-tk-sync="archive"', $html );
	T::contains( 'name="keyword" value="فلوک" placeholder="جستجو در محصولات …"', $html );
	T::contains( '<input type="hidden" name="orderby" value="price"><input type="hidden" name="min_price" value="100">', $html, 'other filters kept (AND) even without JS' );
	T::not_contains( 'name="paged"', $html, 'back to page 1' );
	T::not_contains( 'bad key', $html );
	T::contains( '<form class="tk-ps tk-ps--morph tk-ps--anim-rotate has-value"', $html, 'state class: clear icon shown' );

	// دسته
	unset( $GLOBALS['wp_is']['shop'] );
	$GLOBALS['wp_is']['product_taxonomy'] = true;
	$GLOBALS['wp_queried']                = (object) [ 'term_id' => 5, 'name' => 'مولتی‌متر', 'taxonomy' => 'product_cat' ];
	$GLOBALS['wp_pagenum_base']           = 'https://shop.test/product-category/multimeter/';
	$_GET = [];
	$html = psr_render( [ 'placeholder_term' => 'جستجو در %s …' ] );
	T::contains( 'action="https://shop.test/product-category/multimeter/"', $html, 'searches inside the category' );
	T::contains( 'placeholder="جستجو در مولتی‌متر …"', $html );
	T::contains( 'placeholder="جستجو در این دسته …"', psr_render() );
	T::contains( '<form class="tk-ps tk-ps--morph tk-ps--anim-rotate" role="search"', $html, 'empty: search icon' );

	// «کل فروشگاه» در دسته → به فروشگاه، بدون همگام‌سازی
	$html = psr_render( [ 'scope' => 'shop' ] );
	T::contains( 'action="https://shop.test/shop/"', $html );
	T::not_contains( 'data-tk-sync', $html );

	// بیرون از فروشگاه (مثلاً سربرگ در برگهٔ اصلی)
	unset( $GLOBALS['wp_is']['product_taxonomy'] );
	$GLOBALS['wp_queried'] = null;
	$html = psr_render();
	T::contains( 'action="https://shop.test/shop/"', $html );
	T::not_contains( 'data-tk-sync', $html );
	T::not_contains( 'type="hidden"', $html );
} );

test( 'product search: result status for screen readers', function () {
	T::eq( '۱۲ نتیجه برای «فلوک»', Renderer::status( 'فلوک', 12 ) );
	T::eq( 'نتیجه‌ای برای «xyz» پیدا نشد', Renderer::status( 'xyz', 0 ) );
	T::eq( '', Renderer::status( '', 5 ) );
	T::eq( 'jet-4', Config::from_settings( [ 'source' => 'jet', 'jet_query' => 4 ] )->key() );
	T::eq( 'archive', Config::from_settings( [] )->key(), 'default: shop/category archive' );
} );

test( 'product search: in the request vars of shop pages (JetEngine re-queries from them)', function () {
	$GLOBALS['wp_object_taxonomies']['product'] = [ 'product_cat', 'product_tag', 'pa_brand' ];
	$GLOBALS['wp_options']['woocommerce_shop_page_id'] = 5;
	$_GET['keyword'] = 'فلوک';

	T::eq( 'فلوک', List_Search::request( [ 'product_cat' => 'multimeter' ] )[ List_Search::VAR ] ?? '', 'category' );
	T::eq( 'فلوک', List_Search::request( [ 'post_type' => 'product' ] )[ List_Search::VAR ] ?? '', 'shop (plain permalinks)' );
	T::eq( 'فلوک', List_Search::request( [ 'pa_brand' => 'fluke' ] )[ List_Search::VAR ] ?? '', 'attribute archive' );
	T::eq( 'فلوک', List_Search::request( [ 'page_id' => 5 ] )[ List_Search::VAR ] ?? '', 'shop page by id' );
	T::eq( [], List_Search::request( [] ), 'home page untouched (static front page keeps working)' );
	T::eq( [ 'pagename' => 'about' ], List_Search::request( [ 'pagename' => 'about' ] ), 'other pages untouched' );
	T::eq( [ 'p' => 3 ], List_Search::request( [ 'p' => 3 ] ) );

	// کوئری‌ای که از متغیرهای درخواست دوباره ساخته می‌شود همان شرط را می‌گیرد
	$rebuilt = psr_query( List_Search::request( [ 'product_cat' => 'multimeter' ] ), false );
	T::contains( "LIKE '%فلوک%'", List_Search::where( '', $rebuilt ) );

	unset( $_GET['keyword'] );
	T::eq( [ 'product_cat' => 'm' ], List_Search::request( [ 'product_cat' => 'm' ] ), 'no keyword: nothing added' );
} );


test( 'product search icons: one slot that morphs, custom icons, both mode', function () {
	$html = psr_render();
	T::contains( '<span class="tk-ps__slot"><button type="submit" class="tk-ps__btn tk-ps__submit" aria-label="جستجو"><span class="tk-icon tk-ps__icon tk-ps__icon--search"', $html );
	T::contains( '<button type="button" class="tk-ps__btn tk-ps__clear" aria-label="پاک کردن جستجو"><span class="tk-icon tk-ps__icon tk-ps__icon--clear"', $html );
	T::contains( '<span class="tk-ps__busy" aria-hidden="true"></span></span>', $html, 'spinner in the same slot' );
	T::not_contains( ' hidden>', $html, 'no display toggling — CSS animates' );

	$html = psr_render( [ 'icons' => 'both', 'icon_anim' => 'flip' ] );
	T::contains( 'tk-ps--both tk-ps--anim-flip', $html );
	T::contains( '<span class="tk-ps__clear-wrap"><button type="button" class="tk-ps__btn tk-ps__clear"', $html );

	// آیکون دلخواهِ خالی = آیکون طرح
	T::contains( 'tk-ps__icon--search', psr_render( [ 'search_icon_type' => 'custom', 'search_icon' => [] ] ) );
	T::contains( '<span class="tk-ps__busy" aria-hidden="true">', psr_render( [ 'busy_icon_type' => 'custom', 'busy_icon' => [] ] ), 'empty custom loader → ring' );
} );

test( 'product search: JetEngine listings with their own query, and same-size replica queries', function () {
	$GLOBALS['wp_query'] = psr_query( [ 'posts_per_page' => 12 ] );
	$GLOBALS['wp_query']->query = [ 'product_cat' => 'm', List_Search::VAR => 'میگر', List_Search::MARK => 1 ];
	$_GET['keyword'] = 'میگر';

	$args = List_Search::jet_listing_args( [ 'post_type' => 'product', 'posts_per_page' => 9, 'suppress_filters' => true ], null, [] );
	T::eq( 'میگر', $args[ List_Search::VAR ] );
	T::false( $args['suppress_filters'], 'filters on, so the condition applies' );
	T::eq( [ 'post_type' => 'post' ], List_Search::jet_listing_args( [ 'post_type' => 'post' ] ), 'article listings untouched' );

	$replica = psr_query( [ 'post_type' => 'product', 'posts_per_page' => 12 ], false );
	List_Search::main_query( $replica );
	T::eq( 'میگر', $replica->get( List_Search::VAR ), 'same page size = another copy of the list' );

	foreach ( [
		[ 'post_type' => 'product', 'posts_per_page' => 4 ],
		[ 'post_type' => 'product', 'posts_per_page' => 12, 'post__in' => [ 1, 2 ] ],
		[ 'post_type' => 'product', 'posts_per_page' => 12, 'orderby' => 'rand' ],
		[ 'post_type' => 'post', 'posts_per_page' => 12 ],
	] as $vars ) {
		$q = psr_query( $vars, false );
		List_Search::main_query( $q );
		T::eq( '', $q->get( List_Search::VAR ), 'related/best-sellers/random/blog untouched: ' . wp_json_encode( $vars ) );
	}

	// بدون جستجو: هیچ
	$GLOBALS['wp_query']->query = [ 'product_cat' => 'm' ];
	unset( $_GET['keyword'] );
	T::eq( [ 'post_type' => 'product' ], List_Search::jet_listing_args( [ 'post_type' => 'product' ] ) );
	unset( $GLOBALS['wp_query'] );
} );
