<?php
use Tekto_Core\Widgets\Breadcrumb\Breadcrumb;
use Tekto_Core\Widgets\Breadcrumb\Config;
use Tekto_Core\Widgets\Breadcrumb\Context;
use Tekto_Core\Widgets\Breadcrumb\Renderer;
use Tekto_Core\Widgets\Breadcrumb\Trail;

const BC_DEVICES = [ 'desktop' => null, 'tablet' => 1024, 'mobile' => 767 ];

function bc_config( array $s = [] ): Config {
	return Config::from_settings( widget_defaults( new Breadcrumb(), $s ), BC_DEVICES );
}

function bc_labels( array $crumbs ): string {
	return implode( ' › ', array_column( $crumbs, 'label' ) );
}

/** فروشگاه: دستهٔ ابزار (۱۰) › اندازه‌گیری (۱۱) › متر لیزری (۱۲)؛ محصول ۵۰ در ۱۱ و ۱۲ */
function bc_shop_fixture(): WP_Post {
	$GLOBALS['wp_options']['woocommerce_shop_page_id'] = 5;
	new WP_Post( 5, 'page', [ 'post_title' => 'فروشگاه' ] );
	test_term( 10, 'ابزار' );
	test_term( 11, 'ابزار اندازه گیری', 1, 10 );
	test_term( 12, 'متر لیزری', 1, 11 );
	test_term( 13, 'تخفیف‌دار' );
	$GLOBALS['wp_post_terms'][50]['product_cat'] = [ 13, 11, 12 ];
	return new WP_Post( 50, 'product', [ 'post_title' => 'متر لیزری بوش' ] );
}

test( 'breadcrumb controls: balanced, unique, match fixture', function () {
	check_controls( new Breadcrumb(), 'breadcrumb-controls.txt', [ 'includes/widgets/breadcrumb/class-config.php' => [] ] );
} );

test( 'breadcrumb: product path = home › shop › parent categories › deepest category › product', function () {
	$post   = bc_shop_fixture();
	$crumbs = Trail::build( bc_config(), Context::make( Context::SINGULAR, [ 'post' => $post ] ) );
	T::eq( 'تکتو › فروشگاه › ابزار › ابزار اندازه گیری › متر لیزری › متر لیزری بوش', bc_labels( $crumbs ) );
	T::eq( 'https://shop.test/', $crumbs[0]['url'] );
	T::eq( 'https://shop.test/shop/', $crumbs[1]['url'] );
	T::eq( 'https://shop.test/product-category/12/', $crumbs[4]['url'] );
	T::true( $crumbs[5]['current'] );
	T::eq( '', $crumbs[5]['url'], 'current not linked by default' );
	T::eq( 'https://shop.test/?p=50', $crumbs[5]['href'] );
} );

test( 'breadcrumb: rule toggles change the product hierarchy', function () {
	$post = bc_shop_fixture();
	$ctx  = Context::make( Context::SINGULAR, [ 'post' => $post ] );

	T::eq( 'تکتو › متر لیزری › متر لیزری بوش', bc_labels( Trail::build( bc_config( [ 'shop_step' => '', 'term_ancestors' => '' ] ), $ctx ) ) );
	T::eq( 'تکتو › فروشگاه › متر لیزری بوش', bc_labels( Trail::build( bc_config( [ 'product_taxonomy' => 'none' ] ), $ctx ) ) );
	T::eq( 'تکتو › فروشگاه › تخفیف‌دار › متر لیزری بوش', bc_labels( Trail::build( bc_config( [ 'term_choice' => 'first' ] ), $ctx ) ) );
	T::eq( 'خانه › Shop › ابزار › ابزار اندازه گیری › متر لیزری › متر لیزری بوش', bc_labels( Trail::build( bc_config( [ 'home_text' => 'خانه', 'shop_text' => 'Shop' ] ), $ctx ) ) );
	T::eq( 'فروشگاه › ابزار › ابزار اندازه گیری › متر لیزری › متر لیزری بوش', bc_labels( Trail::build( bc_config( [ 'show_home' => '' ] ), $ctx ) ) );

	// دستهٔ اصلی Yoast / Rank Math مقدم است
	$GLOBALS['wp_meta'][50]['rank_math_primary_product_cat'] = 11;
	T::eq( 'تکتو › فروشگاه › ابزار › ابزار اندازه گیری › متر لیزری بوش', bc_labels( Trail::build( bc_config(), $ctx ) ) );
	T::eq( 'تکتو › فروشگاه › ابزار › ابزار اندازه گیری › متر لیزری › متر لیزری بوش', bc_labels( Trail::build( bc_config( [ 'term_choice' => 'deepest' ] ), $ctx ) ) );
} );

test( 'breadcrumb: current item options', function () {
	$post = bc_shop_fixture();
	$ctx  = Context::make( Context::SINGULAR, [ 'post' => $post ] );

	$crumbs = Trail::build( bc_config( [ 'current_text' => 'همین محصول', 'link_current' => 'yes' ] ), $ctx );
	T::eq( 'همین محصول', end( $crumbs )['label'] );
	T::eq( 'https://shop.test/?p=50', end( $crumbs )['url'] );

	$crumbs = Trail::build( bc_config( [ 'show_current' => '' ] ), $ctx );
	T::eq( 'متر لیزری', end( $crumbs )['label'] );
	T::false( end( $crumbs )['current'] );
	T::eq( 'https://shop.test/product-category/12/', end( $crumbs )['url'] );
} );

test( 'breadcrumb: category archive, pages, posts, other contexts', function () {
	bc_shop_fixture();
	$term           = get_term( 12, 'product_cat' );
	$term->taxonomy = 'product_cat';
	T::eq( 'تکتو › فروشگاه › ابزار › ابزار اندازه گیری › متر لیزری', bc_labels( Trail::build( bc_config(), Context::make( Context::TERM, [ 'term' => $term ] ) ) ) );

	new WP_Post( 60, 'page', [ 'post_title' => 'درباره' ] );
	$page = new WP_Post( 61, 'page', [ 'post_title' => 'تیم', 'post_parent' => 60 ] );
	T::eq( 'تکتو › درباره › تیم', bc_labels( Trail::build( bc_config(), Context::make( Context::SINGULAR, [ 'post' => $page ] ) ) ) );
	T::eq( 'تکتو › تیم', bc_labels( Trail::build( bc_config( [ 'page_ancestors' => '' ] ), Context::make( Context::SINGULAR, [ 'post' => $page ] ) ) ) );

	$GLOBALS['wp_options']['page_for_posts'] = 70;
	$GLOBALS['wp_options']['show_on_front']  = 'page';
	new WP_Post( 70, 'page', [ 'post_title' => 'مجله' ] );
	test_term( 20, 'آموزش' );
	$GLOBALS['wp_post_terms'][71]['category'] = [ 20 ];
	$post = new WP_Post( 71, 'post', [ 'post_title' => 'راهنمای خرید' ] );
	T::eq( 'تکتو › مجله › آموزش › راهنمای خرید', bc_labels( Trail::build( bc_config(), Context::make( Context::SINGULAR, [ 'post' => $post ] ) ) ) );
	T::eq( 'تکتو › راهنمای خرید', bc_labels( Trail::build( bc_config( [ 'blog_step' => '', 'post_taxonomy' => 'none' ] ), Context::make( Context::SINGULAR, [ 'post' => $post ] ) ) ) );

	// پست‌تایپ جت‌انجین با آرشیو و طبقه‌بندی سلسله‌مراتبی
	$GLOBALS['wp_post_types']['projects']        = (object) [ 'has_archive' => true, 'labels' => (object) [ 'name' => 'پروژه‌ها' ] ];
	$GLOBALS['wp_object_taxonomies']['projects'] = [ 'project_tag' => (object) [ 'hierarchical' => false, 'public' => true ], 'project_type' => (object) [ 'hierarchical' => true, 'public' => true ] ];
	test_term( 30, 'مسکونی' );
	$GLOBALS['wp_post_terms'][80]['project_type'] = [ 30 ];
	$cpt = new WP_Post( 80, 'projects', [ 'post_title' => 'برج الف' ] );
	T::eq( 'تکتو › پروژه‌ها › مسکونی › برج الف', bc_labels( Trail::build( bc_config(), Context::make( Context::SINGULAR, [ 'post' => $cpt ] ) ) ) );
	T::eq( 'تکتو › برج الف', bc_labels( Trail::build( bc_config( [ 'cpt_archive' => '', 'cpt_taxonomy' => 'none' ] ), Context::make( Context::SINGULAR, [ 'post' => $cpt ] ) ) ) );

	T::eq( 'تکتو', bc_labels( Trail::build( bc_config(), Context::make( Context::FRONT ) ) ) );
	T::eq( 'تکتو › فروشگاه', bc_labels( Trail::build( bc_config(), Context::make( Context::SHOP ) ) ) );
	T::eq( 'تکتو › نتایج جست‌وجو برای «متر»', bc_labels( Trail::build( bc_config(), Context::make( Context::SEARCH, [ 'search' => 'متر' ] ) ) ) );
	T::eq( 'تکتو › یافت نشد', bc_labels( Trail::build( bc_config( [ 'label_404' => 'یافت نشد' ] ), Context::make( Context::NOT_FOUND ) ) ) );
	T::eq( 'تکتو › جست‌وجو', bc_labels( Trail::build( bc_config( [ 'label_search' => 'جست‌وجو' ] ), Context::make( Context::SEARCH, [ 'search' => 'x' ] ) ) ) );
	T::eq( 'تکتو › پروژه‌ها', bc_labels( Trail::build( bc_config(), Context::make( Context::ARCHIVE, [ 'post_type' => 'projects' ] ) ) ) );
	T::eq( 'تکتو › 2026 › November', bc_labels( Trail::build( bc_config(), Context::make( Context::DATE, [ 'date' => [ 'year' => 2026, 'month' => 11, 'day' => 0 ] ] ) ) ) );
	T::eq( 'تکتو › نوشته‌های مریم', bc_labels( Trail::build( bc_config(), Context::make( Context::AUTHOR, [ 'author' => [ 'name' => 'مریم', 'url' => 'https://shop.test/author/m/' ] ] ) ) ) );

	// اندپوینت حساب کاربری
	$account = new WP_Post( 90, 'page', [ 'post_title' => 'حساب من' ] );
	$crumbs  = Trail::build( bc_config(), Context::make( Context::SINGULAR, [ 'post' => $account, 'endpoint' => 'سفارش‌ها' ] ) );
	T::eq( 'تکتو › حساب من › سفارش‌ها', bc_labels( $crumbs ) );
	T::eq( 'https://shop.test/?p=90', $crumbs[1]['url'] );
} );

test( 'breadcrumb: pagination links the archive and adds the page number', function () {
	$crumbs = Trail::build( bc_config(), Context::make( Context::SHOP, [ 'paged' => 3, 'url' => 'https://shop.test/shop/' ] ) );
	T::eq( 'تکتو › فروشگاه › صفحهٔ 3', bc_labels( $crumbs ) );
	T::eq( 'https://shop.test/shop/', $crumbs[1]['url'] );

	$crumbs = Trail::build( bc_config( [ 'show_paged' => '' ] ), Context::make( Context::SHOP, [ 'paged' => 3 ] ) );
	T::eq( 'تکتو › فروشگاه', bc_labels( $crumbs ) );
} );

test( 'breadcrumb: custom items by position and context; manual source', function () {
	$post  = bc_shop_fixture();
	$extra = [
		[ 'text' => 'پیشنهادها', 'link' => [ 'url' => 'https://shop.test/offers/' ], 'position' => 'before_current', 'context' => 'products' ],
		[ 'text' => 'مجله', 'link' => [ 'url' => '' ], 'position' => 'after_home', 'context' => 'posts' ],
		[ 'text' => 'همه‌جا', 'position' => 'after_home', 'context' => 'all' ],
		[ 'text' => '' ],
	];
	$crumbs = Trail::build( bc_config( [ 'extra_items' => $extra, 'term_ancestors' => '' ] ), Context::make( Context::SINGULAR, [ 'post' => $post ] ) );
	T::eq( 'تکتو › همه‌جا › فروشگاه › متر لیزری › پیشنهادها › متر لیزری بوش', bc_labels( $crumbs ) );

	$crumbs = Trail::build( bc_config( [ 'source' => 'manual', 'manual_items' => [ [ 'text' => 'ابزار', 'link' => [ 'url' => 'https://shop.test/tools/' ] ], [ 'text' => 'ابزار اندازه گیری' ] ] ] ), Context::make( Context::OTHER ) );
	T::eq( 'تکتو › ابزار › ابزار اندازه گیری', bc_labels( $crumbs ) );
	T::eq( 'https://shop.test/tools/', $crumbs[1]['url'] );
	T::true( $crumbs[2]['current'] );

	// فیلتر برای توسعه‌دهنده
	add_filter( 'tekto_core/breadcrumb/items', function ( $crumbs ) {
		array_splice( $crumbs, 1, 0, [ [ 'label' => 'از فیلتر', 'url' => '/f', 'kind' => 'custom' ] ] );
		return $crumbs;
	} );
	T::eq( 'تکتو › از فیلتر › فروشگاه', bc_labels( Trail::build( bc_config(), Context::make( Context::SHOP ) ) ) );
} );

test( 'breadcrumb: renderer markup, separators, accessibility', function () {
	$c      = bc_config( [ 'schema' => 'none' ] );
	$crumbs = Trail::build( $c, Context::make( Context::SHOP ) );
	$html   = Renderer::render( $c, $crumbs, '', [ 'home_icon' => '', 'sep' => '<span class="tk-bc__sep" aria-hidden="true"></span>', 'back' => '<span class="tk-icon tk-bc__back"></span>' ] );

	T::contains( '<nav class="tk-bc tk-bc--sep-line" aria-label="مسیر صفحه" data-tk-bc>', $html );
	T::contains( '<li class="tk-bc__item tk-bc__item--home is-home is-parent"><span class="tk-icon tk-bc__back"></span><a class="tk-bc__link" href="https://shop.test/"><span class="tk-bc__label">تکتو</span></a></li>', $html );
	T::contains( '<li class="tk-bc__item tk-bc__item--shop is-current"><span class="tk-bc__sep" aria-hidden="true"></span><span class="tk-bc__current" aria-current="page"><span class="tk-bc__label">فروشگاه</span></span></li>', $html );
	T::false( strpos( $html, 'ld+json' ) !== false );
	T::false( strpos( $html, 'tk-bc__more' ) !== false );
} );

test( 'breadcrumb: schema JSON-LD and microdata', function () {
	$post   = bc_shop_fixture();
	$parts  = [ 'home_icon' => '', 'sep' => '', 'back' => '' ];
	$c      = bc_config( [ 'schema' => 'jsonld' ] );
	$crumbs = Trail::build( $c, Context::make( Context::SINGULAR, [ 'post' => $post ] ) );
	$html   = Renderer::render( $c, $crumbs, '', $parts );
	preg_match( '#<script type="application/ld\+json">(.*?)</script>#', $html, $m );
	$json = json_decode( str_replace( '<\/', '</', $m[1] ), true );
	T::eq( 'BreadcrumbList', $json['@type'] );
	T::eq( 6, count( $json['itemListElement'] ) );
	T::eq( [ '@type' => 'ListItem', 'position' => 6, 'name' => 'متر لیزری بوش', 'item' => 'https://shop.test/?p=50' ], $json['itemListElement'][5] );

	$c    = bc_config( [ 'schema' => 'microdata' ] );
	$html = Renderer::render( $c, Trail::build( $c, Context::make( Context::SINGULAR, [ 'post' => $post ] ) ), '', $parts );
	T::contains( '<ol class="tk-bc__list" itemscope itemtype="https://schema.org/BreadcrumbList">', $html );
	T::contains( '<meta itemprop="item" content="https://shop.test/?p=50"><meta itemprop="position" content="6">', $html );
	T::eq( 6, substr_count( $html, 'itemprop="itemListElement"' ) );

	T::eq( 'jsonld', bc_config()->schema_type() );
} );

test( 'breadcrumb: per-device modes and collapse CSS stay inside each device range', function () {
	$c = bc_config( [ 'max_items' => 3, 'max_items_mobile' => '', 'display_mode_tablet' => 'line' ] );
	T::eq( [ 'desktop' => 'wrap', 'tablet' => 'line', 'mobile' => 'scroll' ], $c->modes );
	T::eq( [ 'desktop' => 3, 'tablet' => 3, 'mobile' => 3 ], $c->max_items );

	$css = Renderer::mode_css( '.e1', $c, 6, BC_DEVICES );
	T::contains( '@media (min-width:1025px){.e1 .tk-bc .tk-bc__list{flex-wrap:wrap}.e1 .tk-bc:not(.is-expanded) .tk-bc__list>li:nth-child(n+3):nth-child(-n+5){display:none}', $css );
	T::contains( '@media (min-width:768px) and (max-width:1024px){.e1 .tk-bc .tk-bc__list{flex-wrap:nowrap;overflow:hidden}', $css );
	T::contains( '@media (max-width:767px){.e1 .tk-bc .tk-bc__list{flex-wrap:nowrap;overflow-x:auto', $css );

	// فقط والد: بدون جمع کردن
	$c   = bc_config( [ 'display_mode_mobile' => 'parent', 'max_items' => 2 ] );
	$css = Renderer::mode_css( '.e1', $c, 4, BC_DEVICES );
	T::contains( '@media (max-width:767px){.e1 .tk-bc .tk-bc__list>li{display:none}.e1 .tk-bc .tk-bc__list>li.is-parent{display:flex}', $css );
	T::eq( 2, substr_count( $css, ':nth-child(n+3)' ), 'collapse on desktop and tablet only' );

	// «…» فقط وقتی لازم است، با فهرست آیتم‌های پنهان در title
	$post   = bc_shop_fixture();
	$c      = bc_config( [ 'max_items' => 3, 'schema' => 'none' ] );
	$crumbs = Trail::build( $c, Context::make( Context::SINGULAR, [ 'post' => $post ] ) );
	$html   = Renderer::render( $c, $crumbs, '', [ 'home_icon' => '', 'sep' => '', 'back' => '' ] );
	T::contains( '<li class="tk-bc__more"><button type="button" class="tk-bc__more-btn" aria-expanded="false" aria-label="نمایش کامل مسیر" title="فروشگاه › ابزار › ابزار اندازه گیری › متر لیزری">', $html );
	$lis = explode( '<li class="', $html );
	T::eq( 'tk-bc__more">', substr( $lis[2], 0, 13 ), '«…» is the second list item' );
	T::eq( 4, Renderer::parent_index( $crumbs ) );
} );

test( 'breadcrumb widget: renders the detected trail with design separator', function () {
	$GLOBALS['wp_is'] = [];
	$w           = new Breadcrumb();
	$w->settings = widget_defaults( new Breadcrumb(), [ 'source' => 'manual', 'schema' => 'none' ] );
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	T::contains( '<span class="tk-bc__label">تکتو</span>', $html );
	T::contains( '<span class="tk-bc__sep" aria-hidden="true"></span><span class="tk-bc__current" aria-current="page"><span class="tk-bc__label">ابزار اندازه گیری</span>', $html );
	T::contains( '<style>@media (min-width:1025px){.elementor-element-w123 .tk-bc', $html );
} );

test( 'breadcrumb: blog step with its own text/link, no posts page needed, no duplicate', function () {
	test_term( 20, 'آموزش' );
	$GLOBALS['wp_post_terms'][71]['category'] = [ 20 ];
	$post = new WP_Post( 71, 'post', [ 'post_title' => 'راهنمای خرید' ] );
	$ctx  = Context::make( Context::SINGULAR, [ 'post' => $post ] );

	T::eq( 'تکتو › آموزش › راهنمای خرید', bc_labels( Trail::build( bc_config(), $ctx ) ), 'no posts page and no link → no blog step' );

	$crumbs = Trail::build( bc_config( [ 'blog_link' => [ 'url' => 'https://shop.test/blog/' ] ] ), $ctx );
	T::eq( 'تکتو › وبلاگ › آموزش › راهنمای خرید', bc_labels( $crumbs ) );
	T::eq( 'https://shop.test/blog/', $crumbs[1]['url'] );
	T::eq( 'blog', $crumbs[1]['kind'] );

	T::eq( 'تکتو › مقالات › آموزش › راهنمای خرید', bc_labels( Trail::build( bc_config( [ 'blog_text' => 'مقالات', 'blog_link' => [ 'url' => 'https://shop.test/blog/' ] ] ), $ctx ) ) );

	// همان «وبلاگ» که قبلاً با آیتم سفارشی ساخته شده تکرار نشود
	$extra = [ 'extra_items' => [ [ 'text' => 'وبلاگ', 'link' => [ 'url' => 'https://shop.test/blog' ], 'position' => 'after_home', 'context' => 'posts' ] ] ];
	T::eq( 'تکتو › وبلاگ › آموزش › راهنمای خرید', bc_labels( Trail::build( bc_config( $extra + [ 'blog_link' => [ 'url' => 'https://shop.test/blog/' ] ] ), $ctx ) ) );
	T::eq( 'تکتو › وبلاگ › آموزش › راهنمای خرید', bc_labels( Trail::build( bc_config( $extra ), $ctx ) ), 'custom item alone works' );

	// دستهٔ نوشته = آخرین والد (is-parent)، حتی وقتی صفحهٔ فعلی پنهان است
	$crumbs = Trail::build( bc_config( [ 'blog_link' => [ 'url' => 'https://shop.test/blog/' ] ] ), $ctx );
	T::eq( 2, Renderer::parent_index( $crumbs ) );
	$c    = bc_config( [ 'blog_link' => [ 'url' => 'https://shop.test/blog/' ], 'show_current' => '' ] );
	$html = Renderer::render( $c, Trail::build( $c, $ctx ), '', [ 'home_icon' => '', 'sep' => '', 'back' => '' ] );
	T::contains( 'tk-bc__item tk-bc__item--term is-parent', $html );
} );
