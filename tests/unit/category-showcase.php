<?php
use Tekto_Core\Widgets\Category_Showcase\Category_Showcase;
use Tekto_Core\Widgets\Category_Showcase\Config;
use Tekto_Core\Widgets\Category_Showcase\Source;

function cs_render( array $settings = [], bool $editor = false ): string {
	$w = new Category_Showcase();
	$w->settings = widget_defaults( new Category_Showcase(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

/** نام آیتم‌ها به ترتیب نمایش */
function cs_names( string $html ): array {
	preg_match_all( '#<span class="tk-cats__name">([^<]*)</span>#u', $html, $m );
	return $m[1];
}

/**
 *   10 الکترونیک (۵)        11 ابزار (۳)      12 دسته‌بندی نشده (۲، پیش‌فرض)    13 خالی (۰)
 *   ├ 20 مولتی‌متر (۴)
 *   │  └ 30 دیجیتال (۲)
 *   └ 21 لحیم (۱)
 */
function cs_terms(): void {
	foreach ( [ [ 10, 'الکترونیک', 5, 0 ], [ 11, 'ابزار', 3, 0 ], [ 12, 'دسته‌بندی نشده', 2, 0 ], [ 13, 'خالی', 0, 0 ], [ 20, 'مولتی‌متر', 4, 10 ], [ 21, 'لحیم', 1, 10 ], [ 30, 'دیجیتال', 2, 20 ] ] as [ $id, $name, $count, $parent ] ) {
		test_term( $id, $name, $count, $parent, 'c' . $id );
		$GLOBALS['wp_term_data'][ $id ]->taxonomy = 'product_cat';
	}
	$GLOBALS['wp_options']['default_product_cat'] = 12;
	$GLOBALS['wp_term_meta'] = [ 10 => [ 'thumbnail_id' => 501 ], 11 => [ 'thumbnail_id' => '502' ], 20 => [ 'thumbnail_id' => 520 ] ];
}

function cs_on( int $id ): void {
	$GLOBALS['wp_queried'] = $GLOBALS['wp_term_data'][ $id ];
}

test( 'category showcase: design defaults — top-level categories as tiles', function () {
	cs_terms();
	$html = cs_render();
	T::eq( [ 'الکترونیک', 'ابزار' ], cs_names( $html ), 'top level, WooCommerce order, no default/empty category' );
	T::contains( 'class="tk-cats tk-cats--hover-zoom tk-cats--in-fade-up tk-cats--fade is-armed"', $html, 'entrance armed from the first paint, not after the script' );
	T::contains( 'class="tk-cats tk-cats--hover-zoom tk-cats--in-fade-up tk-cats--fade"', cs_render( [], true ), 'editor: never hidden' );
	T::contains( '<ul class="tk-cats__list" role="list" aria-label="دسته‌بندی‌ها">', $html );
	T::contains( '<li class="tk-cats__item" style="--i:0"><a class="tk-cats__link" href="https://shop.test/product-category/10/"><span class="tk-cats__tile"><span class="tk-cats__media"><img src="https://shop.test/logo-501-medium.png" class="tk-cats__img" alt="" loading="lazy" decoding="async"></span></span><span class="tk-cats__text"><span class="tk-cats__name">الکترونیک</span></span></a></li>', $html );
	T::contains( 'tk-cats__arrow--prev" aria-label="دسته‌های قبلی" hidden>', $html, 'arrows wait for the script to find overflow' );
	T::contains( '&quot;drag&quot;:true', $html );
	T::not_contains( 'is-active', $html, 'no category page → nothing active' );
} );

test( 'category showcase: which categories — all, children, manual', function () {
	cs_terms();
	T::eq( [ 'الکترونیک', 'ابزار', 'مولتی‌متر', 'لحیم', 'دیجیتال' ], cs_names( cs_render( [ 'pick' => 'all' ] ) ) );
	T::eq( [ 'مولتی‌متر', 'لحیم' ], cs_names( cs_render( [ 'pick' => 'children', 'parent' => '10' ] ) ) );
	T::eq( [], cs_names( cs_render( [ 'pick' => 'children' ] ) ), 'no parent chosen' );
	T::contains( 'tk-editor-notice', cs_render( [ 'pick' => 'children' ], true ) );

	$manual = cs_render( [ 'pick' => 'manual', 'terms' => [ [ 'term' => '30' ], [ 'term' => '13' ], [ 'term' => '11' ], [ 'term' => '30' ] ] ] );
	T::eq( [ 'دیجیتال', 'خالی', 'ابزار' ], cs_names( $manual ), 'manual = exactly the rows, dragged order, even empty ones' );
	T::contains( 'دسته‌ای انتخاب نشده', cs_render( [ 'pick' => 'manual' ], true ) );

	T::eq( [ 'الکترونیک', 'ابزار', 'دسته‌بندی نشده', 'خالی' ], cs_names( cs_render( [ 'hide_empty' => '', 'hide_default' => '' ] ) ) );
	T::eq( [ 'ابزار' ], cs_names( cs_render( [ 'exclude' => [ '10' ] ] ) ) );
	T::eq( [ 'الکترونیک' ], cs_names( cs_render( [ 'pick' => 'all', 'limit' => 1 ] ) ) );
} );

test( 'category showcase: custom order on top of «all» — pin, rename, hide, extra subcategory', function () {
	cs_terms();
	$html = cs_render( [
		'pick'  => 'top',
		'terms' => [
			[ 'term' => '11', 'title' => 'ابزارآلات', 'badge' => 'جدید', 'image' => [ 'id' => 777 ] ],
			[ 'term' => '30' ],
			[ 'term' => '10', 'hide' => 'yes' ],
		],
	] );
	T::eq( [ 'ابزارآلات', 'دیجیتال' ], cs_names( $html ), 'pinned first, hidden removed, extra subcategory added' );
	T::contains( '<span class="tk-cats__badge">جدید</span>', $html );
	T::contains( 'logo-777-medium.png', $html, 'override image' );

	// بقیه با مرتب‌سازی پشت ردیف‌ها
	$rest = cs_render( [ 'pick' => 'all', 'orderby' => 'count', 'order' => 'DESC', 'terms' => [ [ 'term' => '21' ] ] ] );
	T::eq( [ 'لحیم', 'الکترونیک', 'مولتی‌متر', 'ابزار', 'دیجیتال' ], cs_names( $rest ) );
	T::eq( [ 'ابزار', 'الکترونیک' ], cs_names( cs_render( [ 'orderby' => 'name' ] ) ) );
	T::eq( [ 'الکترونیک', 'ابزار' ], cs_names( cs_render( [ 'orderby' => 'id' ] ) ) );
	T::eq( [ 'ابزار', 'الکترونیک' ], cs_names( cs_render( [ 'orderby' => 'id', 'order' => 'DESC' ] ) ) );
} );

test( 'category showcase: override link uses Elementor link attributes', function () {
	cs_terms();
	$html = cs_render( [ 'terms' => [ [ 'term' => '10', 'link' => [ 'url' => '/shop/?c=10', 'is_external' => 'on' ] ] ] ] );
	T::contains( '<a class="tk-cats__link" href="/shop/?c=10" target="_blank">', $html );
	$none = cs_render( [ 'link_mode' => 'none', 'terms' => [ [ 'term' => '10', 'link' => [ 'url' => '/x' ] ] ] ] );
	T::not_contains( '<a ', $none );
	T::contains( '<span class="tk-cats__link"><span class="tk-cats__tile">', $none );
	T::contains( 'target="_blank" rel="noopener"', cs_render( [ 'new_tab' => 'yes' ] ) );
	add_filter( 'tekto_core/category_showcase/url', function ( $url, $term ) { return '/shop/?cat=' . $term->slug; } );
	T::contains( 'href="/shop/?cat=c11"', cs_render() );
} );

test( 'category showcase: children of the page category; leaf → siblings / top / hidden', function () {
	cs_terms();
	cs_on( 10 );
	T::eq( [ 'مولتی‌متر', 'لحیم' ], cs_names( cs_render( [ 'pick' => 'current' ] ) ) );

	cs_on( 21 ); // بی‌زیرمجموعه
	$html = cs_render( [ 'pick' => 'current' ] );
	T::eq( [ 'مولتی‌متر', 'لحیم' ], cs_names( $html ) );
	T::contains( '<li class="tk-cats__item is-active" style="--i:1"><a class="tk-cats__link" href="https://shop.test/product-category/21/" aria-current="page">', $html, 'leaf itself active among siblings' );
	T::eq( [ 'الکترونیک', 'ابزار' ], cs_names( cs_render( [ 'pick' => 'current', 'current_leaf' => 'top' ] ) ) );
	T::eq( '', cs_render( [ 'pick' => 'current', 'current_leaf' => 'none' ] ) );

	$GLOBALS['wp_queried'] = null;
	T::eq( [ 'الکترونیک', 'ابزار' ], cs_names( cs_render( [ 'pick' => 'current' ] ) ), 'outside a category page → top level' );

	// ردیف دستی در «دستهٔ صفحه» فقط ترتیب می‌دهد، چیزی اضافه نمی‌کند
	cs_on( 10 );
	T::eq( [ 'لحیم', 'مولتی‌متر' ], cs_names( cs_render( [ 'pick' => 'current', 'terms' => [ [ 'term' => '21' ], [ 'term' => '11' ] ] ] ) ) );
} );

test( 'category showcase: active item — page category or nearest parent, first, none, editor preview', function () {
	cs_terms();
	cs_on( 30 ); // دیجیتال ← مولتی‌متر ← الکترونیک
	$top = cs_render();
	T::contains( '<li class="tk-cats__item is-active" style="--i:0">', $top, 'top-level ancestor marked' );
	T::eq( 1, substr_count( $top, 'is-active' ) );
	$all = cs_render( [ 'pick' => 'all' ] );
	T::eq( 1, substr_count( $all, 'is-active' ), 'only the deepest match' );
	T::contains( '<li class="tk-cats__item is-active" style="--i:4">', $all );

	$GLOBALS['wp_queried'] = null;
	T::contains( '<li class="tk-cats__item is-active" style="--i:0">', cs_render( [ 'active' => 'first' ] ) );
	T::not_contains( 'is-active', cs_render( [ 'active' => 'none' ] ) );
	T::contains( '<li class="tk-cats__item is-active" style="--i:0">', cs_render( [], true ), 'editor shows the active look' );
	T::not_contains( 'is-active', cs_render( [ 'active' => 'none' ], true ) );
} );

test( 'category showcase: image field from JetEngine meta (id, url, array, JSON) with WooCommerce fallback', function () {
	cs_terms();
	$GLOBALS['wp_term_meta'][10]['cat_icon'] = '901';
	$GLOBALS['wp_term_meta'][11]['cat_icon'] = 'https://cdn.test/tools.png';
	$html = cs_render( [ 'image_meta' => 'cat_icon', 'hide_empty' => '', 'hide_default' => '' ] );
	T::contains( 'logo-901-medium.png', $html );
	T::contains( '<img class="tk-cats__img" src="https://cdn.test/tools.png" alt="" loading="lazy" decoding="async">', $html );
	T::contains( '<span class="tk-cats__ph" aria-hidden="true">د</span>', $html, 'no image → first letter' );
	T::not_contains( 'tk-cats__ph', cs_render( [ 'placeholder' => '', 'hide_empty' => '', 'hide_default' => '' ] ) );

	T::eq( [ 5, '' ], Source::parse_media( [ 'id' => '5', 'url' => 'https://x.test/a.png' ] ) );
	T::eq( [ 0, 'https://x.test/a.png' ], Source::parse_media( '{"id":0,"url":"https:\/\/x.test\/a.png"}' ) );
	T::eq( [ 0, '' ], Source::parse_media( 'javascript:alert(1)' ) );
	T::eq( [ 7, '' ], Source::parse_media( 7 ) );
	T::eq( [ 502, '' ], Source::term_image( 11, 'missing_key' ), 'empty custom field → thumbnail' );
} );

test( 'category showcase: product count and format', function () {
	cs_terms();
	$GLOBALS['wp_term_meta'][10]['product_count_product_cat'] = '12'; // ووکامرس: با زیرمجموعه‌ها
	$html = cs_render( [ 'show_count' => 'yes' ] );
	T::contains( '<span class="tk-cats__count">12 کالا</span>', $html );
	T::contains( '<span class="tk-cats__count">3 کالا</span>', $html );
	T::contains( '(3)', cs_render( [ 'show_count' => 'yes', 'count_format' => '({n})' ] ) );
	$hidden = cs_render( [ 'show_name' => '' ] );
	T::not_contains( 'tk-cats__name', $hidden );
	T::contains( 'aria-label="الکترونیک" title="الکترونیک"', $hidden, 'name hidden → still announced' );
} );

test( 'category showcase: custom items — links, active by URL, always active', function () {
	$_SERVER['REQUEST_URI'] = '/shop/tools/?orderby=price';
	$items = [
		[ 'title' => 'همه', 'link' => [ 'url' => 'https://shop.test/shop/' ] ],
		[ 'title' => 'ابزار', 'image' => [ 'id' => 61 ], 'link' => [ 'url' => 'https://shop.test/shop/tools/' ], 'badge' => 'ویژه' ],
		[ 'title' => '' ],
	];
	$html = cs_render( [ 'source' => 'custom', 'items' => $items ] );
	T::eq( [ 'همه', 'ابزار' ], cs_names( $html ), 'empty row skipped' );
	T::contains( '<li class="tk-cats__item is-active" style="--i:1"><a class="tk-cats__link" href="https://shop.test/shop/tools/" aria-current="page">', $html );
	T::contains( 'logo-61-medium.png', $html );

	$items[0]['active'] = 'yes';
	$always = cs_render( [ 'source' => 'custom', 'items' => $items ] );
	T::contains( '<li class="tk-cats__item is-active" style="--i:0">', $always );
	T::eq( 1, substr_count( $always, 'is-active' ) );
	T::eq( 5, count( cs_names( cs_render( [ 'source' => 'custom' ] ) ) ), 'sample items as default' );
	T::contains( 'آیتمی تعریف نشده', cs_render( [ 'source' => 'custom', 'items' => [] ], true ) );
	unset( $_SERVER['REQUEST_URI'] );
} );

test( 'category showcase: JetEngine query items — terms, posts, products and rows with field mapping', function () {
	cs_terms();
	$c = Config::from_settings( [ 'source' => 'jet', 'jet_title' => 'short', 'jet_image' => 'icon', 'jet_link' => 'go' ] );

	$GLOBALS['wp_term_meta'][11] += [ 'short' => 'ابزار<b>!</b>', 'icon' => [ 'id' => 88, 'url' => 'x' ], 'go' => '/tools/' ];
	$term = Source::jet_item( $c, $GLOBALS['wp_term_data'][11] );
	T::eq( 'ابزار!', $term['name'] );
	T::eq( 88, $term['image'] );
	T::eq( '/tools/', $term['url'] );
	T::eq( 3, $term['count'] );

	$plain = Source::jet_item( Config::from_settings( [ 'source' => 'jet' ] ), $GLOBALS['wp_term_data'][10] );
	T::eq( [ 'الکترونیک', 501, 'https://shop.test/product-category/10/' ], [ $plain['name'], $plain['image'], $plain['url'] ] );

	$post = (object) [ 'ID' => 70, 'post_type' => 'page', 'post_title' => 'صفحه &amp; دسته' ];
	$GLOBALS['wp_meta'][70] = [ '_thumbnail_id' => 71, 'go' => '45' ];
	$GLOBALS['wp_posts'][45] = (object) [ 'ID' => 45 ];
	$p = Source::jet_item( $c, $post );
	T::eq( [ 'صفحه & دسته', 71, 'https://shop.test/?p=45' ], [ $p['name'], $p['image'], $p['url'] ], 'numeric link field = post id' );

	$row = (object) [ 'id' => 3, 'label' => 'ردیف', 'link' => 'javascript:x', 'thumbnail' => 'https://cdn.test/r.png' ];
	$r = Source::jet_item( Config::from_settings( [ 'source' => 'jet' ] ), $row );
	T::eq( [ 'ردیف', '', 'https://cdn.test/r.png', 'jet-3' ], [ $r['name'], $r['url'], $r['image_url'], $r['key'] ], 'unsafe URL dropped' );

	// بدون Query Builder: پیام ویرایشگر، نه خطا
	T::eq( '', cs_render( [ 'source' => 'jet', 'jet_query' => '5' ] ) );
	T::contains( 'کوئری جت‌انجین آیتمی برنگرداند', cs_render( [ 'source' => 'jet', 'jet_query' => '5' ], true ) );
	T::contains( 'یک کوئری جت‌انجین انتخاب کنید', cs_render( [ 'source' => 'jet' ], true ) );
} );

test( 'category showcase: pure ordering helpers', function () {
	T::eq( [ 3, 1, 2 ], Source::arrange( [ 1, 2, 3 ], [ [ 'term' => 3 ] ], false, false ) );
	T::eq( [ 9, 1, 3 ], Source::arrange( [ 1, 2, 3 ], [ [ 'term' => 9 ], [ 'term' => 2, 'hide' => true ] ], false, true ) );
	T::eq( [ 1, 2, 3 ], Source::arrange( [ 1, 2, 3 ], [ [ 'term' => 9 ] ], false, false ), 'current mode: unrelated row ignored' );
	T::eq( [ 9, 2 ], Source::arrange( [ 1, 2, 3 ], [ [ 'term' => 9 ], [ 'term' => 2 ], [ 'term' => 9 ] ], true, false ) );
	T::eq( [], Source::arrange( [], [ [ 'term' => 4, 'hide' => true ] ], true, false ) );
	$index = [ 1 => (object) [ 'name' => 'b', 'count' => 1 ], 2 => (object) [ 'name' => 'a', 'count' => 1 ], 3 => (object) [ 'name' => 'c', 'count' => 9 ] ];
	T::eq( [ 2, 1, 3 ], Source::sort( [ 1, 2, 3 ], $index, 'name' ) );
	T::eq( [ 3, 1, 2 ], Source::sort( [ 1, 2, 3 ], $index, 'count', 'DESC' ), 'ties keep query order' );
	T::eq( [ 1, 2, 3 ], Source::sort( [ 1, 2, 3 ], $index, 'menu_order' ) );
	T::eq( 3, count( Source::sort( [ 1, 2, 3 ], $index, 'rand' ) ) );
} );

test( 'category showcase: escaping, options, Listing template only with a real listing', function () {
	cs_terms();
	test_term( 40, '<script>x</script>', 3, 0, 'bad' );
	$GLOBALS['wp_term_data'][40]->taxonomy = 'product_cat';
	$html = cs_render( [ 'aria_label' => '"><b>', 'terms' => [ [ 'term' => '10', 'badge' => '<i>x</i>', 'title' => '<b>t</b>' ] ], 'hover_fx' => 'lift', 'entrance' => 'none', 'fade_edges' => '', 'snap' => 'yes', 'arrows' => '' ] );
	T::not_contains( '<script', $html );
	T::not_contains( '<b>', $html );
	T::not_contains( '<i>x', $html );
	T::contains( 'class="tk-cats tk-cats--hover-lift tk-cats--in-none tk-cats--snap"', $html );
	T::not_contains( 'tk-cats__arrow', $html );
	T::contains( '&quot;entrance&quot;:false', $html );

	// قالب Listing نامعتبر → طرح خود ویجت
	$listing = cs_render( [ 'template' => 'listing', 'listing_id' => '999' ] );
	T::contains( 'tk-cats__tile', $listing );
	T::eq( 0, Config::from_settings( [ 'source' => 'custom', 'template' => 'listing', 'listing_id' => '5' ] )->listing_id );
	T::eq( 5, Config::from_settings( [ 'template' => 'listing', 'listing_id' => '5' ] )->listing_id );
} );

test( 'category showcase: JetEngine Query Builder — options, items, errors stay quiet', function () {
	if ( ! class_exists( '\Jet_Engine\Query_Builder\Manager', false ) ) {
		eval( 'namespace Jet_Engine\Query_Builder; class Manager { public static $q = []; public static function instance() { return new self(); } public function get_queries() { return self::$q; } public function get_query_by_id( $id ) { return self::$q[ $id ] ?? null; } }' );
	}
	cs_terms();
	$query = new class() {
		public $id = 5; public $name = 'دسته‌های ویژه'; public $query_type = 'terms'; public $setup = 0;
		public function setup_query() { $this->setup++; }
		public function get_items() { return [ $GLOBALS['wp_term_data'][20], 'junk', $GLOBALS['wp_term_data'][11] ]; }
	};
	\Jet_Engine\Query_Builder\Manager::$q = [ 5 => $query ];

	T::eq( [ 5 => 'دسته‌های ویژه — terms' ], \Tekto_Core\Integrations\Jet_Engine::query_options() );
	$html = cs_render( [ 'source' => 'jet', 'jet_query' => '5' ] );
	T::eq( [ 'مولتی‌متر', 'ابزار' ], cs_names( $html ), 'query order kept, non-objects dropped' );
	T::eq( 1, $query->setup );

	cs_on( 30 );
	T::contains( '<li class="tk-cats__item is-active" style="--i:0">', cs_render( [ 'source' => 'jet', 'jet_query' => '5' ] ), 'term items follow the page category' );

	$broken = new class() { public function get_items() { throw new \RuntimeException( 'x' ); } };
	\Jet_Engine\Query_Builder\Manager::$q = [ 6 => $broken ];
	T::eq( [], \Tekto_Core\Integrations\Jet_Engine::query_items( 6 ) );
	\Jet_Engine\Query_Builder\Manager::$q = [];
} );

test( 'category showcase: JetEngine Listing template per category, page $post untouched', function () {
	cs_terms();
	listing( 950 );
	$page            = new WP_Post( 1, 'page' );
	$GLOBALS['post'] = $page;
	$html = cs_render( [ 'template' => 'listing', 'listing_id' => '950' ] );
	T::contains( '<li class="tk-cats__item tk-cats__item--listing" style="--i:0"><div class="elementor elementor-950">card t10</div></li>', $html );
	T::contains( 'class="tk-cats tk-cats--hover-zoom tk-cats--in-fade-up tk-cats--fade tk-cats--listing is-armed"', $html );
	T::eq( [ [ 950, 't10', 1 ], [ 950, 't11', 1 ] ], $GLOBALS['el_rendered'], 'term is the JetEngine object; global $post stays the page' );
	T::eq( null, $GLOBALS['jet_current'], 'current object restored' );
} );

test( 'category showcase controls: balanced, unique, fixture, Config keys exist', function () {
	check_controls( new Category_Showcase(), 'category-showcase-controls.txt', [ 'includes/widgets/category-showcase/class-config.php' => [] ] );
} );
