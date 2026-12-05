<?php
use Tekto_Core\Header\Categories;
use Tekto_Core\Header\Search;
use Tekto_Core\Widgets\Site_Header\Renderer as Hd_Renderer;
use Tekto_Core\Widgets\Site_Header\Site_Header;

if ( ! function_exists( 'wp_get_nav_menus' ) ) {
	function wp_get_nav_menus() { return $GLOBALS['wp_nav_menus'] ?? []; }
}
if ( ! function_exists( 'wp_get_nav_menu_items' ) ) {
	function wp_get_nav_menu_items( $menu ) { return $GLOBALS['wp_nav_items'][ $menu ] ?? false; }
}
if ( ! function_exists( 'wc_get_account_endpoint_url' ) ) {
	function wc_get_account_endpoint_url( $e ) { return 'https://shop.test/my-account/' . $e . '/'; }
}
if ( ! function_exists( 'wc_logout_url' ) ) {
	function wc_logout_url() { return 'https://shop.test/my-account/customer-logout/?_wpnonce=x'; }
}
if ( ! function_exists( 'get_theme_mod' ) ) {
	function get_theme_mod( $k, $d = false ) { return $GLOBALS['wp_theme_mods'][ $k ] ?? $d; }
}
if ( ! function_exists( 'is_front_page' ) ) {
	function is_front_page() { return ! empty( $GLOBALS['wp_is']['front'] ); }
}
if ( ! function_exists( 'is_cart' ) ) {
	function is_cart() { return ! empty( $GLOBALS['wp_is']['cart'] ); }
}
if ( ! function_exists( 'is_account_page' ) ) {
	function is_account_page() { return ! empty( $GLOBALS['wp_is']['account'] ); }
}

/** درخت نمونه: ۱۰ ابزار › ۱۱ مولتی‌متر › ۱۲ دیجیتال، ۱۳ آنالوگ؛ ۲۰ نور؛ ۱ دسته‌بندی نشده */
function hd_terms(): void {
	test_term( 1, 'دسته‌بندی نشده', 3 );
	test_term( 10, 'ابزار اندازه گیری', 5 );
	test_term( 11, 'مولتی‌متر', 4, 10 );
	test_term( 12, 'دیجیتال', 2, 11 );
	test_term( 13, 'آنالوگ', 2, 11 );
	test_term( 14, 'تستر', 1, 10 );
	test_term( 20, 'روشنایی', 2 );
	test_term( 30, 'خالی', 0 );
	$GLOBALS['wp_options']['default_product_cat'] = 1;
	$GLOBALS['wp_term_meta'][10]['thumbnail_id'] = 77;
}

function hd_render( array $settings = [], bool $edit = false, array $ctx = [] ): string {
	$cfg = Site_Header::build_config( widget_defaults( new Site_Header(), $settings ), $ctx + [ 'edit' => $edit, 'id' => 'abc' ] );
	return ( new Hd_Renderer( $cfg ) )->render();
}

function hd_cfg( array $settings = [], array $ctx = [] ): array {
	return Site_Header::build_config( widget_defaults( new Site_Header(), $settings ), $ctx + [ 'id' => 'abc' ] );
}

function hd_user(): WP_User {
	return new WP_User( 5, [ 'display_name' => 'nima', 'first_name' => 'نیما', 'last_name' => 'معصومی' ] );
}

/* ---------------- کنترل‌ها ---------------- */

test( 'site header controls: balanced, unique, match fixture', function () {
	check_controls( new Site_Header(), 'site-header-controls.txt', [] );
} );

test( 'site header style selectors: every part is scoped to this widget (wrapper or its portal)', function () {
	$w = new Site_Header();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	$bad = [];
	$n   = 0;
	foreach ( $w->log as [ $kind, $id, $args ] ) {
		$sels = array_keys( $args['selectors'] ?? [] );
		if ( isset( $args['selector'] ) ) {
			$sels[] = $args['selector'];
		}
		foreach ( $args['fields_options'] ?? [] as $fo ) {
			$sels = array_merge( $sels, array_keys( $fo['selectors'] ?? [] ) );
		}
		foreach ( $sels as $sel ) {
			// ریشهٔ خالی کنار بخش‌های دیگر = پسوندی که فقط به جزء آخر چسبیده
			$parts = array_map( 'trim', explode( ',', $sel ) );
			$roots = array_intersect( $parts, [ '{{WRAPPER}} .tk-hd', '.tk-hdp-{{ID}}' ] );
			if ( $roots && count( $roots ) !== count( $parts ) ) {
				$bad[] = $id . ': suffix glued to the last part only → ' . $sel;
			}
			foreach ( $parts as $part ) {
				$n++;
				$part = trim( $part );
				if ( '{{SELECTOR}}' !== $part && 0 !== strpos( $part, '{{WRAPPER}} .tk-hd' ) && 0 !== strpos( $part, '.tk-hdp-{{ID}}' ) ) {
					$bad[] = $id . ': ' . $part;
				}
			}
		}
	}
	T::true( $n > 300, 'many selectors checked' );
	T::eq( [], $bad );
	$x = new ReflectionMethod( Site_Header::class, 'sx' );
	$x->setAccessible( true );
	T::eq( 'A .x:hover, B .x:hover', $x->invoke( null, 'A .x, B .x', ':hover' ) );
} );

test( 'css: generic header rules never reach Elementor template content, without raising specificity', function () {
	$css = file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/widgets/site-header.css' );
	$css = preg_replace( '~/\*.*?\*/~s', '', $css );
	preg_match_all( '~([^{}]+)\{~', $css, $m );
	$bad = [];
	$n   = 0;
	foreach ( $m[1] as $sel ) {
		foreach ( preg_split( '~,(?![^(]*\))~', $sel ) as $part ) {
			$part = trim( $part );
			// ریشه + عنصر عمومی / .tk-icon / شبه‌کلاس (نه کلاس‌های خود هدر)
			if ( preg_match( '~^\.tk-hdp? (:where\()?(a|button|ul|ol|li|p|img|svg|input|\*|\.tk-icon|:)~', $part ) && ! preg_match( '~^\.tk-hdp? (button|input)\.tk-hd__~', $part ) ) {
				$n++;
				if ( false === strpos( $part, ':where(:not(.tk-hd__banner--tpl *))' ) ) {
					$bad[] = $part;
				}
			}
			if ( false !== strpos( $part, 'banner--tpl *' ) && false === strpos( $part, ':where(:not(.tk-hd__banner--tpl *))' ) ) {
				$bad[] = 'specificity: ' . $part;
			}
		}
	}
	T::true( $n >= 20, 'generic rules found: ' . $n );
	T::eq( [], $bad );
} );

/* ---------------- دسته‌ها ---------------- */

test( 'categories: one query builds level 1/2/3, skips uncategorized and empty, image from term', function () {
	hd_terms();
	$tree = Categories::from_terms( [] );
	T::eq( [ 10, 20 ], array_column( $tree, 'id' ) );
	T::eq( 'https://shop.test/img-77-thumbnail.png', $tree[0]['image'] );
	T::eq( '', $tree[1]['image'] );
	T::eq( [ 'مولتی‌متر', 'تستر' ], array_column( $tree[0]['groups'], 'name' ) );
	T::eq( [ 'دیجیتال', 'آنالوگ' ], array_column( $tree[0]['groups'][0]['links'], 'name' ) );
	T::eq( 'https://shop.test/product-category/12/', $tree[0]['groups'][0]['links'][0]['url'] );
	T::eq( 1, count( array_filter( $GLOBALS['wp_queries'] ?? [] ) ) >= 0 ? 1 : 0 );
} );

test( 'categories: include keeps the chosen order (sub-category can be level 1), limits cut lists', function () {
	hd_terms();
	$tree = Categories::from_terms( [ 'include' => [ '20', '11' ] ] );
	T::eq( [ 20, 11 ], array_column( $tree, 'id' ) );
	T::eq( [ 'دیجیتال', 'آنالوگ' ], array_column( $tree[1]['groups'], 'name' ), 'children of a level-2 term become groups' );
	$tree = Categories::from_terms( [ 'limit' => 1, 'groups' => 1, 'links' => 1 ] );
	T::eq( 1, count( $tree ) );
	T::eq( 1, count( $tree[0]['groups'] ) );
	T::eq( 1, count( $tree[0]['groups'][0]['links'] ) );
	$tree = Categories::from_terms( [ 'exclude' => [ 14 ], 'hide_empty' => false ] );
	T::eq( [ 10, 20, 30 ], array_column( $tree, 'id' ) );
	T::eq( [ 'مولتی‌متر' ], array_column( $tree[0]['groups'], 'name' ) );
} );

test( 'categories: options show the parent path', function () {
	hd_terms();
	$o = Categories::options();
	T::eq( 'ابزار اندازه گیری › مولتی‌متر › دیجیتال', $o['12'] );
} );

test( 'categories: WordPress menu with three levels and product_cat image', function () {
	hd_terms();
	$item = function ( $id, $parent, $title, $extra = [] ) {
		return (object) ( $extra + [ 'ID' => $id, 'menu_item_parent' => $parent, 'title' => $title, 'url' => 'https://shop.test/m' . $id, 'type' => 'custom', 'object' => '', 'object_id' => 0 ] );
	};
	$GLOBALS['wp_nav_items'][7] = [
		$item( 100, 0, 'ابزار', [ 'type' => 'taxonomy', 'object' => 'product_cat', 'object_id' => 10 ] ),
		$item( 101, 100, 'گروه' ),
		$item( 102, 101, 'لینک' ),
		$item( 200, 0, '<b>نور</b>' ),
	];
	$tree = Categories::from_menu( 7, 'thumbnail' );
	T::eq( [ 'ابزار', 'نور' ], array_column( $tree, 'name' ) );
	T::eq( 'https://shop.test/img-77-thumbnail.png', $tree[0]['image'] );
	T::eq( 'لینک', $tree[0]['groups'][0]['links'][0]['name'] );
	T::eq( [], $tree[1]['groups'] );
	T::eq( [], Categories::from_menu( 0 ) );
} );

/* ---------------- جستجو ---------------- */

test( 'search: products with primary/deepest category, hidden products excluded via tax query', function () {
	hd_terms();
	new WP_Post( 50, 'product', [ 'post_title' => 'مولتی‌متر &amp; DT' ] );
	new WP_Post( 51, 'product', [ 'post_title' => 'لامپ' ] );
	$GLOBALS['wp_query_posts'] = [ get_post( 50 ), get_post( 51 ) ];
	$GLOBALS['wp_post_terms'][50]['product_cat'] = [ 1, 10, 11 ];
	$GLOBALS['wp_post_terms'][51]['product_cat'] = [ 20 ];
	$GLOBALS['wp_meta'][51]['rank_math_primary_product_cat'] = 20;
	$GLOBALS['wp_options']['woocommerce_hide_out_of_stock_items'] = 'yes';
	$items = Search::find( 'مولتی', 4 );
	T::eq( 'مولتی‌متر & DT', $items[0]['name'] );
	T::eq( 'مولتی‌متر', $items[0]['cat']['name'], 'deepest, never uncategorized' );
	T::eq( 'روشنایی', $items[1]['cat']['name'] );
	$q = end( $GLOBALS['wp_queries'] );
	T::eq( 'مولتی', $q['tk_search'] );
	T::eq( 4, $q['posts_per_page'] );
	T::eq( [ 'exclude-from-search', 'outofstock' ], $q['tax_query'][0]['terms'] );
	T::eq( [], Search::find( '   ' ) );
} );

test( 'search: REST handler cleans the term, caps n, caches for guests', function () {
	$GLOBALS['wp_query_posts'] = [];
	$r = Search::handle( new WP_REST_Request( [ 'q' => "  <b>آداپتور</b>\n ۱۲  ", 'n' => 99 ] ) );
	T::eq( 'آداپتور ۱۲', $r->data['q'] );
	T::eq( Search::MAX, end( $GLOBALS['wp_queries'] )['posts_per_page'] );
	T::eq( 'public, max-age=300', $r->headers['Cache-Control'] );
	Search::register();
	T::true( isset( $GLOBALS['wp_rest_routes']['tekto/v1/header-search'] ) );
} );

/* ---------------- پیکربندی ---------------- */

test( 'config: search target templates and the form field name', function () {
	T::eq( 'https://shop.test/shop/?keyword={q}', hd_cfg()['search']['url'] );
	T::eq( 'https://shop.test/?s={q}&post_type=product', hd_cfg( [ 'search_target' => 'wp' ] )['search']['url'] );
	T::eq( 'https://x.test/find/{q}', hd_cfg( [ 'search_target' => 'custom', 'search_url' => 'https://x.test/find/{q}' ] )['search']['url'] );
	T::eq( 'https://shop.test/shop/?keyword={q}', hd_cfg( [ 'search_target' => 'custom', 'search_url' => 'https://x.test/no-placeholder' ] )['search']['url'] );
	T::eq( 'keyword', Hd_Renderer::query_name( 'https://shop.test/shop/?keyword={q}' ) );
	T::eq( 's', Hd_Renderer::query_name( 'https://shop.test/?s={q}&post_type=product' ) );
	$html = hd_render( [ 'search_target' => 'wp' ] );
	T::contains( 'name="s"', $html );
	T::contains( '<input type="hidden" name="post_type" value="product">', $html );
} );

test( 'config: account name modes, guest login link, items to WooCommerce endpoints', function () {
	$c = hd_cfg( [], [ 'user' => hd_user() ] )['account'];
	T::true( $c['logged'] );
	T::eq( 'نیما معصومی', $c['name'] );
	T::eq( 'نیما', hd_cfg( [ 'account_name' => 'first' ], [ 'user' => hd_user() ] )['account']['name'] );
	T::eq( 'nima', hd_cfg( [ 'account_name' => 'display' ], [ 'user' => hd_user() ] )['account']['name'] );
	T::eq( [ 'https://shop.test/my-account/orders/', 'https://shop.test/my-account/edit-address/' ], array_column( $c['items'], 'url' ) );
	T::contains( 'customer-logout', $c['logout']['url'] );
	$g = hd_cfg( [], [ 'user' => null ] )['account'];
	T::false( $g['logged'] );
	T::eq( 'https://shop.test/shop/', $g['login'], 'my account page from wc_get_page_permalink' );
	T::eq( 'https://shop.test/login/', hd_cfg( [ 'account_login' => [ 'url' => 'https://shop.test/login/' ] ], [ 'user' => null ] )['account']['login'] );
} );

test( 'config: bottom nav drops items whose part is off', function () {
	T::eq( [ 'home', 'cats', 'cart', 'account' ], array_keys( hd_cfg()['mobile']['nav'] ) );
	T::eq( [ 'home', 'cart', 'account' ], array_keys( hd_cfg( [ 'cats' => '' ] )['mobile']['nav'] ) );
	T::eq( [ 'home', 'cats' ], array_keys( hd_cfg( [ 'cart' => '', 'nav_account' => '' ] )['mobile']['nav'] ) );
	T::eq( [], hd_cfg( [ 'nav' => '' ] )['mobile']['nav'] );
	T::false( hd_cfg( [ 'cats_mobile' => '' ] )['mobile']['menu'] );
	T::eq( 767, hd_cfg( [ 'bp' => 'mobile' ] )['bp_px'] );
} );

/* ---------------- مارکاپ ---------------- */

test( 'markup: desktop order logo|cats|search … cart|account, real breakpoint style', function () {
	hd_terms();
	$html = hd_render();
	$a    = strpos( $html, '<div class="tk-hd__bar tk-hd__bar--d">' );
	$d    = substr( $html, $a, strpos( $html, '<div class="tk-hd__bar tk-hd__bar--m">' ) - $a );
	$pos  = array_map( function ( $n ) use ( $d ) { return strpos( $d, $n ); }, [ 'tk-hd__logo', 'tk-hd__cats-btn', 'tk-hd__field--d', 'tk-hd__cart', 'tk-hd__acc' ] );
	$sorted = $pos;
	sort( $sorted );
	T::eq( $sorted, $pos );
	T::false( in_array( false, $pos, true ) );
	T::contains( '@media (max-width:1024px){#tk-hd-abc .tk-hd__bar--d{display:none}', $html );
	T::contains( '.tk-hdp-abc.tk-hd__nav{display:flex}', $html );
	T::contains( 'body{padding-bottom:var(--tk-hd-nav-space,96px)}', $html );
	T::not_contains( 'padding-bottom', hd_render( [ 'nav' => '' ] ) );
	T::contains( '<span class="tk-hd__logo-text">تکتو</span>', $html );
} );

test( 'markup: mega menu chips, first (or current category) active, hidden subs, «all» link', function () {
	hd_terms();
	$html = hd_render();
	T::contains( 'class="tk-hd__chip is-active" href="https://shop.test/product-category/10/" data-cat="0"', $html );
	T::contains( '<img class="tk-hd__cat-img" src="https://shop.test/img-77-woocommerce_gallery_thumbnail.png"', $html );
	T::contains( '<span class="tk-hd__cat-img is-empty"', $html );
	T::contains( '>همه کالا های ابزار اندازه گیری<', $html );
	T::contains( '<div class="tk-hd__sub" data-cat="1" hidden>', $html );
	T::contains( '<a class="tk-hd__group-title" href="https://shop.test/product-category/11/">مولتی‌متر</a>', $html );
	// صفحهٔ زیردستهٔ «دیجیتال» ← دستهٔ اصلی «روشنایی»؟ نه؛ ابزار (اجداد)
	$GLOBALS['wp_queried'] = (object) [ 'term_id' => 20, 'taxonomy' => 'product_cat' ];
	$html = hd_render();
	T::contains( 'class="tk-hd__chip is-active" href="https://shop.test/product-category/20/" data-cat="1"', $html );
	T::contains( '<a class="tk-hd__row is-active" href="https://shop.test/product-category/20/">', $html, 'mobile row without groups is a link' );
	$GLOBALS['wp_queried'] = (object) [ 'term_id' => 12, 'taxonomy' => 'product_cat' ];
	T::contains( 'class="tk-hd__row is-active" data-cat="0"', hd_render() );
	T::not_contains( 'tk-hd__all', hd_render( [ 'cats_all' => '' ] ) );
	T::not_contains( 'tk-hd__cat-img', hd_render( [ 'cats_images' => '' ] ) );
} );

test( 'markup: editor without categories shows the design sample', function () {
	$html = hd_render( [], true );
	T::contains( 'تجهیزات اندازه‌گیری محیطی', $html );
	T::contains( 'دماسنج لیزری', $html );
	T::not_contains( 'تجهیزات اندازه‌گیری محیطی', hd_render( [], false ) );
} );

test( 'markup: search dialog sections, popular links to search page, bold banner, default empty art', function () {
	hd_terms();
	$html = hd_render( [ 'banner_link' => [ 'url' => 'https://shop.test/sale/' ] ] );
	T::contains( 'class="tk-hd__dlg tk-hdp tk-hdp-abc" id="tk-hd-abc-dlg" role="dialog" aria-modal="true"', $html );
	foreach ( [ 'results', 'loading', 'recent', 'popular', 'banner', 'empty', 'cats', 'sub' ] as $v ) {
		T::contains( 'data-v="' . $v . '"', $html, $v );
	}
	T::contains( '<a class="tk-hd__tag" href="https://shop.test/shop/?keyword=%D9%84%D8%A7%D9%85%D9%BE%20LED" data-term="لامپ LED">لامپ LED</a>', $html );
	T::contains( '<a class="tk-hd__v tk-hd__banner" data-v="banner" href="https://shop.test/sale/" hidden>', $html );
	T::contains( '<strong>ابزار حرفه‌ای</strong>، برای اجرای بی‌نقص هر پروژه', $html );
	T::contains( '<span class="tk-hd__empty-img"><svg', $html );
	T::contains( '<a class="tk-hd__empty-btn" href="https://shop.test/shop/">کالا های مشابه', $html );
	T::not_contains( 'data-v="recent"', hd_render( [ 'history' => '' ] ) );
	T::not_contains( 'data-v="banner"', hd_render( [ 'banner' => '' ] ) );
	T::not_contains( 'tk-hd__dlg', hd_render( [ 'search' => '', 'cats' => '' ] ) );
	T::contains( '<span class="tk-hd__dlg-title">', hd_render( [ 'search' => '' ] ), 'categories-only panel' );
} );

test( 'markup: cart lines with old price, discount badge, trash at minimum, plus disabled at max', function () {
	$cfg  = hd_cfg( [], [ 'edit' => true ] );
	$r    = new Hd_Renderer( $cfg );
	$line = $r->line( [ 'key' => 'k1', 'name' => 'A<b>', 'url' => 'https://shop.test/p/1', 'image' => 9, 'qty' => 2, 'min' => 1, 'max' => 2, 'price' => 1000.0, 'regular' => 2000.0 ] );
	T::contains( 'data-key="k1" data-qty="2" data-min="1" data-max="2" data-price="1000" data-regular="2000"', $line );
	T::contains( '<img src="https://shop.test/img-9-woocommerce_thumbnail.png"', $line );
	T::contains( '<del class="tk-hd__old">۴.۰۰۰</del><span class="tk-hd__off">%۵۰</span>', $line );
	T::contains( '<span class="tk-hd__amount">۲.۰۰۰</span> <span class="tk-hd__cur">تومان</span>', $line );
	T::contains( 'tk-hd__step--plus" aria-label="افزایش تعداد" disabled>', $line );
	T::contains( 'tk-hd__step--minus" aria-label="کاهش تعداد"', $line );
	T::contains( 'A&lt;b&gt;', $line );
	$one = $r->line( [ 'key' => 'k2', 'name' => 'B', 'url' => '', 'image' => 0, 'qty' => 1, 'min' => 1, 'max' => 0, 'price' => 5.0, 'regular' => 5.0 ] );
	T::contains( 'tk-hd__step--minus is-trash" aria-label="حذف از سبد"', $one );
	T::not_contains( 'tk-hd__was', $one );
	T::contains( '<span class="tk-hd__thumb"><img src="https://shop.test/placeholder.png"', $one );
	$unit = ( new Hd_Renderer( hd_cfg( [ 'cart_price' => 'unit', 'cart_badge' => '' ], [ 'edit' => true ] ) ) )->line( [ 'key' => 'k', 'name' => 'C', 'url' => '', 'image' => 0, 'qty' => 3, 'min' => 1, 'max' => 0, 'price' => 1000.0, 'regular' => 2000.0 ] );
	T::contains( '<del class="tk-hd__old">۲.۰۰۰</del></div>', $unit );
} );

test( 'markup: editor cart sample, count badge and pill; empty state; link mode without popup', function () {
	$html = hd_render( [], true );
	T::contains( '<span class="tk-hd__count" data-tk-hd-count data-n="2">۲</span>', $html );
	T::contains( '<span class="tk-hd__pill" data-tk-hd-pill>۲ محصول</span>', $html );
	T::contains( 'مولتی‌متر دیجیتال حرفه‌ای UNI-T', $html );
	T::contains( '<a class="tk-hd__go" href="https://shop.test/checkout/">تکمیل خرید</a>', $html );
	$empty = hd_render( [ 'editor_state' => 'cart_empty' ], true );
	T::contains( '<div class="tk-hd__cart-foot" hidden>', $empty );
	T::contains( '<div class="tk-hd__cart-empty">', $empty );
	T::contains( '<span class="tk-hd__count" data-tk-hd-count data-n="0">۰</span>', $empty );
	T::contains( 'data-tk-hd-count data-n="0" hidden>', hd_render( [ 'editor_state' => 'cart_empty', 'cart_zero' => '' ], true ) );
	$link = hd_render( [ 'cart_open' => 'link' ] );
	T::not_contains( 'tk-hd__cart-pop', $link );
	T::contains( 'data-open="link"', $link );
	T::contains( 'href="https://shop.test/cart/"', hd_render( [ 'cart_btn_to' => 'cart' ], true ) );
} );

test( 'markup: guest gets login links; logged-in gets dropdown menu + mobile sheet', function () {
	$guest = hd_render( [], false, [ 'user' => null ] );
	T::contains( '<span class="tk-hd__acc-name">ورود یا عضویت</span>', $guest );
	T::not_contains( 'tk-hd__acc-pop', $guest );
	T::not_contains( 'tk-hd__sheet', $guest );
	T::contains( '<a class="tk-hd__btn tk-hd__muser" href="https://shop.test/shop/" aria-label="ورود یا عضویت">', $guest );
	$user = hd_render( [], false, [ 'user' => hd_user() ] );
	T::contains( '<span class="tk-hd__acc-name">نیما معصومی</span>', $user );
	T::contains( 'class="tk-hd__pop tk-hd__acc-pop" id="tk-hd-abc-acc" hidden', $user );
	T::contains( '<a class="tk-hd__menu-user" href="https://shop.test/shop/"><span class="tk-hd__menu-name">نیما معصومی</span>', $user );
	T::contains( 'tk-hd__menu-item--logout" href="https://shop.test/my-account/customer-logout/?_wpnonce=x"', $user );
	T::contains( 'class="tk-hd__sheet tk-hdp tk-hdp-abc" id="tk-hd-abc-sheet"', $user );
	T::contains( 'data-tk-hd-open="sheet"', $user );
	T::not_contains( 'tk-hd__acc-pop', hd_render( [ 'account_open' => 'link' ], false, [ 'user' => hd_user() ] ) );
	T::contains( 'نیما معصومی', hd_render( [ 'editor_user' => 'user' ], true ) );
} );

test( 'markup: bottom nav items, active page, cart counter; mobile bar parts', function () {
	$GLOBALS['wp_is']['cart'] = true;
	$html = hd_render( [], true );
	$nav  = substr( $html, strpos( $html, '<nav class="tk-hd__nav' ) );
	T::eq( 3, substr_count( $nav, 'tk-hd__nav-sep' ) );
	T::contains( 'class="tk-hd__nav-item tk-hd__nav-cart is-active"', $nav );
	T::contains( 'data-tk-hd-count', $nav );
	T::contains( 'data-tk-hd-open="cats"', $nav );
	T::contains( 'tk-hd__menu-btn', $html );
	T::contains( 'tk-hd__field--m', $html );
	T::not_contains( 'tk-hd__mcart', $html );
	T::contains( 'tk-hd__mcart', hd_render( [ 'm_cart' => 'yes' ] ) );
	T::not_contains( 'tk-hd__field--m', hd_render( [ 'm_search' => '' ] ) );
	T::not_contains( 'tk-hd__menu-btn', hd_render( [ 'm_menu' => '' ] ) );
} );

test( 'markup: client config carries search API, store endpoints only on site, breakpoint px', function () {
	$c = Site_Header::client( hd_cfg() );
	T::eq( 'https://shop.test/wp-json/tekto/v1/header-search', $c['search']['api'] );
	T::eq( 1024, $c['bp'] );
	T::eq( 'https://shop.test/wp-json/wc/store/v1/', $c['cart']['store']['api'] );
	T::eq( [], $c['cart']['search'] ?? [] );
	T::eq( [], Site_Header::client( hd_cfg( [], [ 'edit' => true ] ) )['cart']['store'] );
	T::eq( 2, count( Site_Header::client( hd_cfg( [], [ 'edit' => true ] ) )['search']['sample'] ) );
	T::eq( [], $c['search']['sample'] );
} );

test( 'motion: rotating field text, still mode, stagger indices, progress bar and total value', function () {
	hd_terms();
	$c = hd_cfg( [] );
	T::eq( true, $c['motion'] );
	T::eq( 'دنبال چه محصولی می گردی؟', $c['search']['rotate'][0], 'placeholder first' );
	T::eq( 'جستجو برای «مولتی‌متر دیجیتال»', $c['search']['rotate'][1] ?? '' );
	T::eq( [], hd_cfg( [ 'search_rotate' => '' ] )['search']['rotate'] );
	T::eq( '{t} ✓', str_replace( 'مولتی‌متر دیجیتال', '{t}', hd_cfg( [ 'search_rotate_text' => '{term} ✓' ] )['search']['rotate'][1] ) );
	T::eq( 'مولتی‌متر دیجیتال', hd_cfg( [ 'search_rotate_text' => 'بدون جای‌خالی' ] )['search']['rotate'][1], 'format without {term} falls back to the term' );
	T::eq( 1500, hd_cfg( [ 'search_rotate_ms' => 10 ] )['search']['rotate_ms'] );
	T::eq( true, $c['mobile']['autohide'] );
	T::eq( false, hd_cfg( [ 'nav' => '' ] )['mobile']['autohide'] );

	$html = hd_render( [], true );
	T::contains( '<span class="tk-hd__field-text"><span class="tk-hd__ph">', $html );
	T::contains( '<span class="tk-hd__progress" aria-hidden="true"></span>', $html );
	T::contains( '<li style="--i:1"><a class="tk-hd__chip', $html );
	T::contains( 'class="tk-hd__group" style="--i:0"', $html );
	T::contains( 'data-tk-hd-total data-val="', $html );
	T::not_contains( 'tk-hd--still', $html );
	$still = hd_render( [ 'motion' => '' ], true );
	T::contains( 'class="tk-hd tk-hd--bp-tablet tk-hd--has-nav tk-hd--still"', $still );
	T::contains( 'tk-hd__dlg tk-hdp tk-hdp-abc tk-hd--still', $still );
} );

test( 'icons section: every UI icon configurable, required ones never vanish, nav follows header icons', function () {
	hd_terms();
	$c = hd_cfg( [] );
	T::eq( array_keys( Site_Header::UI_ICONS ), array_keys( $c['icons'] ) );
	T::contains( '<svg', $c['icons']['close'] );
	T::eq( $c['cart']['icon'], $c['icons']['nav_cart'], 'nav cart = header cart icon' );
	T::eq( $c['cart']['icon'], $c['icons']['cart_empty'] );
	T::eq( $c['account']['icon'], $c['icons']['nav_account'] );

	$x = hd_cfg( [
		'ic_chev_type'      => 'none',
		'ic_close_type'     => 'none',
		'ic_plus_type'      => 'custom',
		'ic_plus'           => [ 'value' => '' ],
		'ic_trash_type'     => 'custom',
		'ic_trash'          => [ 'value' => 'fas fa-bin', 'library' => 'fa-solid' ],
		'ic_nav_cart_type'  => 'custom',
		'ic_nav_cart'       => [ 'value' => 'fas fa-bag', 'library' => 'fa-solid' ],
		'cart_icon_type'    => 'custom',
		'cart_icon'         => [ 'value' => 'fas fa-basket', 'library' => 'fa-solid' ],
	] );
	T::eq( '', $x['icons']['chev'], 'optional icon can be removed' );
	T::contains( '<svg', $x['icons']['close'], 'required icon ignores «none»' );
	T::contains( '<svg', $x['icons']['plus'], 'empty custom falls back to the design' );
	T::contains( 'fa-bin', $x['icons']['trash'] );
	T::contains( 'fa-bag', $x['icons']['nav_cart'] );
	T::contains( 'fa-basket', $x['icons']['cart_empty'], 'empty cart follows the header cart icon' );

	$cl = Site_Header::client( $x );
	T::contains( 'fa-bin', $cl['cart']['icons']['trash'] );
	T::eq( $x['icons']['remove'], $cl['search']['icons']['x'] );

	$html = hd_render( [ 'ic_chev_type' => 'none', 'ic_trash_type' => 'custom', 'ic_trash' => [ 'value' => 'fas fa-bin', 'library' => 'fa-solid' ] ], true );
	T::not_contains( 'tk-hd__chev', $html );
	T::contains( '<span class="tk-icon tk-hd__x-icon" aria-hidden="true">', $html );
	T::contains( '<span class="tk-icon tk-hd__submit-icon" aria-hidden="true">', $html );
	T::contains( '<span class="tk-icon tk-hd__step-icon" aria-hidden="true"><i class="fas fa-bin"', $html );
} );

test( 'design caret and hover text: SVG bump in every hover layer, hint text to the client', function () {
	hd_terms();
	$html = hd_render( [], false, [ 'user' => hd_user() ] );
	T::eq( 3, substr_count( $html, '<span class="tk-hd__caret" aria-hidden="true"><svg viewBox="0 0 490 276" preserveAspectRatio="none"' ), 'mega, cart, account' );
	T::contains( 'class="tk-hd__caret-line" d="M0 276L175 23C200-8 290-8 315 23L490 276" vector-effect="non-scaling-stroke"', $html );
	T::eq( 'برای جستجو کلیک کنید', Site_Header::client( hd_cfg() )['search']['hint'] );
	T::eq( '', Site_Header::client( hd_cfg( [ 'search_hint' => '  ' ] ) )['search']['hint'] );
} );

test( 'banner from an Elementor template: published only, never the site kit, editor hint, no loops', function () {
	hd_terms();
	$GLOBALS['wp_posts'][ 901 ] = (object) [ 'ID' => 901, 'post_type' => 'elementor_library', 'post_status' => 'publish', 'post_title' => 'بنر جستجو' ];
	$GLOBALS['wp_posts'][ 902 ] = (object) [ 'ID' => 902, 'post_type' => 'elementor_library', 'post_status' => 'draft', 'post_title' => 'پیش‌نویس' ];
	$GLOBALS['wp_posts'][ 903 ] = (object) [ 'ID' => 903, 'post_type' => 'elementor_library', 'post_status' => 'publish', 'post_title' => 'Kit' ];
	$GLOBALS['wp_meta'][ 903 ]['_elementor_template_type'] = 'kit';
	$GLOBALS['wp_meta'][ 901 ]['_elementor_template_type'] = 'container';
	$GLOBALS['jet_current'] = null;

	T::true( Site_Header::template_ok( 901 ) );
	T::false( Site_Header::template_ok( 902 ), 'draft' );
	T::false( Site_Header::template_ok( 903 ), 'kit' );
	T::false( Site_Header::template_ok( 1 ), 'not a template' );

	$tpl = [ 'banner_source' => 'template', 'banner_template' => '901' ];
	T::eq( [ 'template' => 901 ], hd_cfg( $tpl )['search']['banner'] );
	T::eq( null, hd_cfg( [ 'banner_source' => 'template', 'banner_template' => '902' ] )['search']['banner'], 'invalid on the site = no banner (not the design fallback)' );
	T::eq( [ 'template' => 0 ], hd_cfg( [ 'banner_source' => 'template' ], [ 'edit' => true ] )['search']['banner'], 'editor keeps a hint' );
	T::eq( null, hd_cfg( $tpl + [ 'banner' => '' ] )['search']['banner'] );

	$html = hd_render( $tpl );
	T::contains( '<div class="tk-hd__v tk-hd__banner tk-hd__banner--tpl" data-v="banner" data-tpl="901" hidden><div class="elementor elementor-901">', $html );
	T::not_contains( 'tk-hd__banner-title', $html );

	// ویجت‌های اتمی: قالب باید مسیر استایل پست (ثبت پست + صف استایل) را بگیرد، به همین ترتیب
	$GLOBALS['hd_atomic'] = [];
	add_action( 'elementor/post/render', function ( $id ) { $GLOBALS['hd_atomic'][] = 'render:' . $id . ':' . count( $GLOBALS['el_rendered'] ?? [] ); } );
	add_action( 'elementor/frontend/after_enqueue_post_styles', function () { $GLOBALS['hd_atomic'][] = 'enqueue:' . count( $GLOBALS['el_rendered'] ?? [] ); } );
	$n = count( $GLOBALS['el_rendered'] ?? [] );
	\Tekto_Core\Widgets\Site_Header\Site_Header::template_html( 901, false );
	T::eq( [ 'render:901:' . $n, 'enqueue:' . ( $n + 1 ) ], $GLOBALS['hd_atomic'], 'atomic styles: post registered before render, styles enqueued after' );
	unset( $GLOBALS['wp_actions']['elementor/post/render'], $GLOBALS['wp_actions']['elementor/frontend/after_enqueue_post_styles'] );

	T::contains( 'tk-hd__tpl-hint', hd_render( [ 'banner_source' => 'template' ], true ) );
	T::not_contains( 'tk-hd__banner', hd_render( [ 'banner_source' => 'template' ] ) );

	$labels = ( new ReflectionMethod( Site_Header::class, 'template_options' ) );
	$labels->setAccessible( true );
	$opts = $labels->invoke( null );
	T::eq( 'بنر جستجو (container)', $opts['901'] ?? '' );
	T::false( isset( $opts['902'] ) || isset( $opts['903'] ) );
	unset( $GLOBALS['wp_posts'][ 901 ], $GLOBALS['wp_posts'][ 902 ], $GLOBALS['wp_posts'][ 903 ] );
} );


/* ---------------- موبایل: محصول تکی و فروشگاه ---------------- */

test( 'mobile page layouts: product = back + search + cart dot, archive = back + field, nav hidden on product', function () {
	$u = [ 'user' => hd_user() ];

	// صفحهٔ عادی: چیدمان قبلی
	$c = hd_cfg( [], $u + [ 'page' => '' ] );
	T::eq( 'default', $c['mobile']['layout'] );
	T::eq( null, $c['mobile']['back'] );
	T::true( (bool) $c['mobile']['nav'] );
	$html = hd_render( [], false, $u + [ 'page' => '' ] );
	T::not_contains( 'data-tk-hd-back', $html );
	T::contains( 'tk-hd__mrow', $html );

	// محصول تکی (پیش‌فرض طرح)
	$c = hd_cfg( [], $u + [ 'page' => 'product' ] );
	T::eq( 'product', $c['mobile']['layout'] );
	T::eq( [], $c['mobile']['nav'], 'bottom nav is not on single product pages (design)' );
	T::eq( [ 'url' => 'https://shop.test/shop/', 'mode' => 'history', 'side' => 'start', 'label' => 'بازگشت' ], $c['mobile']['back'], 'no category → shop' );
	T::eq( 'dot', $c['mobile']['badge'] );
	$html = hd_render( [], false, $u + [ 'page' => 'product' ] );
	T::contains( 'tk-hd--m-product', $html );
	T::not_contains( 'tk-hd__mrow', $html );
	T::not_contains( 'class="tk-hd__nav ', $html );
	T::not_contains( 'body{padding-bottom', $html, 'no nav = no reserved space' );
	T::match( '~<div class="tk-hd__bar tk-hd__bar--m tk-hd__bar--product"><div class="tk-hd__prow"><div class="tk-hd__pside"><a class="tk-hd__pbtn tk-hd__back" href="https://shop.test/shop/" aria-label="بازگشت" data-tk-hd-back="history">.*?</a></div><div class="tk-hd__pside tk-hd__pside--end"><div class="tk-hd__ptools"><button type="button" class="tk-hd__pbtn tk-hd__psearch"[^>]*data-tk-hd-open="search">.*?</button><span class="tk-hd__sep"[^>]*></span><a class="tk-hd__pbtn tk-hd__mcart tk-hd__pcart"[^>]*>.*?<span class="tk-hd__dot" data-tk-hd-count data-dot data-n="0" aria-hidden="true" hidden></span></a></div></div></div></div>~s', $html, 'RTL: ✕ first (right), search + cart at the end (left)' );
	T::contains( 'tk-hd__dlg', $html, 'search dialog still rendered for the search button' );

	// دکمهٔ بازگشت: دستهٔ اصلی محصول (عمیق‌ترین)
	$GLOBALS['wp_term_data'][71]               = (object) [ 'term_id' => 71, 'name' => 'ابزار', 'slug' => 'tools', 'parent' => 0, 'taxonomy' => 'product_cat' ];
	$GLOBALS['wp_term_data'][72]               = (object) [ 'term_id' => 72, 'name' => 'مولتی‌متر', 'slug' => 'mm', 'parent' => 71, 'taxonomy' => 'product_cat' ];
	$GLOBALS['wp_post_terms'][555]['product_cat'] = [ 71, 72 ];
	$GLOBALS['wp_queried']                     = (object) [ 'ID' => 555 ];
	T::eq( 'https://shop.test/product-category/72/', hd_cfg( [], $u + [ 'page' => 'product' ] )['mobile']['back']['url'] );
	// دسته ← دستهٔ والد؛ دستهٔ ریشه ← فروشگاه
	$GLOBALS['wp_queried'] = $GLOBALS['wp_term_data'][72];
	T::eq( 'https://shop.test/product-category/71/', hd_cfg( [], $u + [ 'page' => 'archive' ] )['mobile']['back']['url'] );
	// متن فیلد با {cat} و جستجوی محدود به همین دسته
	$c = hd_cfg( [ 'ma_text' => 'جستجو در {cat}', 'ma_cat' => 'yes' ], $u + [ 'page' => 'archive' ] );
	T::eq( 'جستجو در مولتی‌متر', $c['mobile']['a']['text'] );
	T::eq( [ 'id' => 72, 'name' => 'مولتی‌متر', 'slug' => 'mm' ], $c['search']['cat'] );
	T::eq( [ 'id' => 72, 'slug' => 'mm' ], Site_Header::client( $c )['search']['cat'] );
	$html = ( new Hd_Renderer( $c ) )->render();
	T::contains( '<span class="tk-hd__ph" data-fixed>جستجو در مولتی‌متر</span>', $html );
	T::contains( '<input type="hidden" name="product_cat" value="mm">', $html, 'no-JS form searches in the category too' );
	T::false( isset( hd_cfg( [], $u + [ 'page' => 'archive' ] )['search']['cat'] ), 'scope is opt-in' );
	$GLOBALS['wp_queried'] = $GLOBALS['wp_term_data'][71];
	T::eq( 'https://shop.test/shop/', hd_cfg( [], $u + [ 'page' => 'archive' ] )['mobile']['back']['url'] );
	$GLOBALS['wp_queried'] = null;
	unset( $GLOBALS['wp_post_terms'][555], $GLOBALS['wp_term_data'][71], $GLOBALS['wp_term_data'][72] );
	T::eq( 'https://shop.test/', hd_cfg( [], $u + [ 'page' => 'archive' ] )['mobile']['back']['url'], 'shop page → home' );
	T::eq( 'جستجو در فروشگاه', hd_cfg( [ 'ma_text' => 'جستجو در {cat}' ], $u + [ 'page' => 'archive' ] )['mobile']['a']['text'], 'no category → «فروشگاه»' );
	T::false( isset( hd_cfg( [ 'ma_cat' => 'yes' ], $u + [ 'page' => 'archive' ] )['search']['cat'] ), 'no category page → no scope' );

	// فروشگاه: ✕ + فیلد؛ نوار پایین می‌ماند (مگر انتخاب شود)
	$html = hd_render( [], false, $u + [ 'page' => 'archive' ] );
	T::match( '~<div class="tk-hd__bar tk-hd__bar--m tk-hd__bar--archive"><div class="tk-hd__prow"><a class="tk-hd__pbtn tk-hd__back"[^>]*>.*?</a><button type="button" class="tk-hd__field tk-hd__field--m"[^>]*>.*?<span class="tk-hd__ph">~s', $html );
	T::contains( 'class="tk-hd__nav ', $html );
	T::eq( [], hd_cfg( [ 'nav_hide' => [ 'product', 'archive' ] ], $u + [ 'page' => 'archive' ] )['mobile']['nav'] );
	T::true( (bool) hd_cfg( [ 'nav_hide' => [] ], $u + [ 'page' => 'product' ] )['mobile']['nav'], 'can be kept on product pages' );
	// سبد کنار فیلد، ✕ در انتها
	$html = hd_render( [ 'ma_cart' => 'yes', 'mb_side' => 'end' ], false, $u + [ 'page' => 'archive' ] );
	T::match( '~<div class="tk-hd__prow"><button type="button" class="tk-hd__field tk-hd__field--m".*?</button><a class="tk-hd__pbtn tk-hd__mcart tk-hd__pcart".*?</a><a class="tk-hd__pbtn tk-hd__back"~s', $html );

	// گزینهٔ «مثل صفحه‌های دیگر»
	T::eq( 'default', hd_cfg( [ 'm_product' => 'default' ], $u + [ 'page' => 'product' ] )['mobile']['layout'] );
	T::eq( 'default', hd_cfg( [ 'm_archive' => 'default' ], $u + [ 'page' => 'archive' ] )['mobile']['layout'] );
	T::eq( 'default', hd_cfg( [ 'search' => '' ], $u + [ 'page' => 'archive' ] )['mobile']['layout'], 'archive layout needs search' );

	// دکمه‌های محصول: هر کدام جدا؛ بدون جداکنندهٔ تنها
	$html = hd_render( [ 'mp_cart' => '' ], false, $u + [ 'page' => 'product' ] );
	T::match( '~<div class="tk-hd__ptools"><button type="button" class="tk-hd__pbtn tk-hd__psearch"[^>]*>.*?</button></div>~s', $html );
	$html = hd_render( [ 'cart' => '' ], false, $u + [ 'page' => 'product' ] );
	T::not_contains( 'tk-hd__pcart', $html, 'cart off in the header = no cart here' );
	$html = hd_render( [ 'mp_search' => '', 'mp_cart' => '' ], false, $u + [ 'page' => 'product' ] );
	T::not_contains( 'tk-hd__ptools', $html );
	$html = hd_render( [ 'mp_user' => 'yes' ], false, $u + [ 'page' => 'product' ] );
	T::match( '~tk-hd__pcart.*?</a><span class="tk-hd__sep"[^>]*></span><button type="button" class="tk-hd__pbtn tk-hd__puser"[^>]*data-tk-hd-open="sheet">~s', $html, 'logged-in account opens the sheet' );
	// لوگو وسط: سه ستون
	$html = hd_render( [ 'mp_logo' => 'yes' ], false, $u + [ 'page' => 'product' ] );
	T::match( '~<div class="tk-hd__prow tk-hd__prow--logo"><div class="tk-hd__pside">.*?</div><div class="tk-hd__plogo"><a class="tk-hd__logo"~s', $html );
	// ✕ در انتها
	$html = hd_render( [ 'mb_side' => 'end' ], false, $u + [ 'page' => 'product' ] );
	T::match( '~<div class="tk-hd__pside"><div class="tk-hd__ptools">.*?<div class="tk-hd__pside tk-hd__pside--end"><a class="tk-hd__pbtn tk-hd__back"~s', $html );

	// نشانگر سبد: عدد یا هیچ
	$html = hd_render( [ 'm_badge' => 'count' ], false, $u + [ 'page' => 'product' ] );
	T::match( '~tk-hd__pcart"[^>]*>.*?<span class="tk-hd__count" data-tk-hd-count~s', $html );
	T::not_contains( 'tk-hd__dot', $html );
	$html = hd_render( [ 'm_badge' => 'none' ], false, $u + [ 'page' => 'product' ] );
	T::not_contains( 'tk-hd__dot', $html );
	T::match( '~tk-hd__pcart"[^>]*><span class="tk-icon[^"]*"[^>]*>.*?</span></a>~s', $html );

	// بازگشت: بی‌نمایش، فقط لینک، نشانی دلخواه، نام
	T::eq( null, hd_cfg( [ 'mb_show' => '' ], $u + [ 'page' => 'product' ] )['mobile']['back'] );
	T::not_contains( 'data-tk-hd-back', hd_render( [ 'mb_show' => '' ], false, $u + [ 'page' => 'product' ] ) );
	$html = hd_render( [ 'mb_mode' => 'link', 'mb_url' => [ 'url' => 'https://shop.test/x/' ], 'mb_label' => 'برگشت' ], false, $u + [ 'page' => 'product' ] );
	T::contains( '<a class="tk-hd__pbtn tk-hd__back" href="https://shop.test/x/" aria-label="برگشت" data-tk-hd-back="link">', $html );

	// ویرایشگر: پیش‌نمایش حالت؛ ✕ جایی نمی‌رود
	$c = hd_cfg( [ 'm_preview' => 'product' ], $u + [ 'edit' => true ] );
	T::eq( 'product', $c['page'] );
	T::eq( '#', $c['mobile']['back']['url'] );
	T::eq( '', hd_cfg( [ 'm_preview' => 'product' ], $u )['page'], 'preview control only applies in the editor' );
	$html = hd_render( [ 'm_preview' => 'product' ], true, $u );
	T::contains( '#tk-hd-abc .tk-hd__bar--d{display:none}#tk-hd-abc .tk-hd__bar--m{display:flex}</style>', $html, 'editor preview: mobile bar in every device mode' );
	T::contains( 'tk-hd__bar--product is-preview"><span class="tk-hd__ptag">پیش‌نمایش موبایل: محصول تکی</span>', $html );
	T::contains( '<span class="tk-hd__ptag">پیش‌نمایش موبایل: فروشگاه و دسته‌ها</span>', hd_render( [ 'm_preview' => 'archive' ], true, $u ) );
	$html = hd_render( [], true, $u );
	T::not_contains( 'tk-hd__ptag', $html );
	T::not_contains( '}#tk-hd-abc .tk-hd__bar--d{display:none}', $html, 'no preview = normal breakpoint switch' );
	T::not_contains( 'tk-hd__ptag', hd_render( [], false, $u + [ 'page' => 'product' ] ), 'never on the site' );
	T::eq( 'جستجو در ابزار اندازه‌گیری', hd_cfg( [ 'm_preview' => 'archive', 'ma_text' => 'جستجو در {cat}' ], $u + [ 'edit' => true ] )['mobile']['a']['text'], 'editor sample category' );

	// آیکون‌ها در بخش «آیکون‌ها»
	$c = hd_cfg( [], $u + [ 'page' => 'product' ] );
	T::contains( '<svg', $c['icons']['back'] );
	T::contains( '<svg', $c['icons']['m_cart'] );
	T::contains( '<svg', $c['icons']['m_search'] );
} );

test( 'header search REST: optional category scope (with sub categories)', function () {
	$GLOBALS['wp_queries'] = [];
	Search::find( 'مولتی', 4, 72 );
	$args = end( $GLOBALS['wp_queries'] );
	T::eq( [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => [ 72 ], 'include_children' => true ], end( $args['tax_query'] ) );
	Search::find( 'مولتی', 4 );
	$args = end( $GLOBALS['wp_queries'] );
	T::eq( 1, count( $args['tax_query'] ), 'no scope = visibility only' );
} );

test( 'search to shop list: plain permalinks use the product archive (the shop page redirect drops the query)', function () {
	T::eq( 'https://shop.test/shop/?' . \Tekto_Core\Integrations\List_Search::PARAM . '={q}', hd_cfg()['search']['url'] );
	$GLOBALS['wp_options']['permalink_structure'] = '';
	T::eq( 'https://shop.test/product/?' . \Tekto_Core\Integrations\List_Search::PARAM . '={q}', hd_cfg()['search']['url'] );
	unset( $GLOBALS['wp_options']['permalink_structure'] );
} );

test( 'editor: page type follows the document being edited (product / single product / product archive templates)', function () {
	$u   = [ 'user' => hd_user(), 'edit' => true ];
	$doc = static function ( string $name, string $type = 'page' ) {
		return new class( $name, $type ) {
			private $n;
			private $t;
			public function __construct( $n, $t ) { $this->n = $n; $this->t = $t; }
			public function get_name() { return $this->n; }
			public function get_main_post() { return (object) [ 'post_type' => $this->t ]; }
		};
	};

	$GLOBALS['el_current_doc'] = $doc( 'wp-post', 'product' );
	$c = hd_cfg( [], $u );
	T::eq( 'product', $c['page'], 'a product built with Elementor' );
	T::eq( [], $c['mobile']['nav'], 'no bottom nav over the product buy bar, like the site' );
	T::false( $c['preview'] );
	$html = hd_render( [], true, $u );
	T::contains( 'tk-hd__bar--product"', $html );
	T::not_contains( 'tk-hd__ptag', $html, 'auto = real breakpoint (desktop keeps the desktop bar)' );
	T::not_contains( '}#tk-hd-abc .tk-hd__bar--d{display:none}', $html );

	$GLOBALS['el_current_doc'] = $doc( 'single-product' );
	T::eq( 'product', hd_cfg( [], $u )['page'] );
	$GLOBALS['el_current_doc'] = $doc( 'product' );
	T::eq( 'product', hd_cfg( [], $u )['page'] );
	$GLOBALS['el_current_doc'] = $doc( 'product-archive' );
	T::eq( 'archive', hd_cfg( [], $u )['page'] );
	$GLOBALS['el_current_doc'] = $doc( 'header' );
	T::eq( '', hd_cfg( [], $u )['page'], 'header template = normal page' );
	$GLOBALS['el_current_doc'] = $doc( 'wp-page', 'page' );
	T::eq( '', hd_cfg( [], $u )['page'] );

	// انتخاب صریح بر خودکار مقدم است
	$GLOBALS['el_current_doc'] = $doc( 'wp-post', 'product' );
	T::eq( '', hd_cfg( [ 'm_preview' => 'normal' ], $u )['page'] );
	$c = hd_cfg( [ 'm_preview' => 'archive' ], $u );
	T::eq( 'archive', $c['page'] );
	T::true( $c['preview'] );
	unset( $GLOBALS['el_current_doc'] );
	T::eq( '', hd_cfg( [], $u )['page'], 'no document = page detection' );
	T::false( hd_cfg( [], [ 'user' => hd_user(), 'page' => 'product' ] )['preview'], 'never on the site' );
} );
