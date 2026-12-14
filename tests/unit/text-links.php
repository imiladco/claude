<?php
use Tekto_Core\Widgets\Text_Links\Config;
use Tekto_Core\Widgets\Text_Links\Text_Links;

function tl_render( array $settings = [], string $uri = '' ): string {
	$w = new Text_Links();
	$w->settings = widget_defaults( new Text_Links(), $settings );
	$old = $_SERVER['REQUEST_URI'] ?? null;
	$_SERVER['REQUEST_URI'] = $uri;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	$_SERVER['REQUEST_URI'] = $old;
	return $html;
}

test( 'text links controls: balanced, unique, match fixture', function () {
	check_controls( new Text_Links(), 'text-links-controls.txt', [ 'includes/widgets/text-links/class-config.php' => [] ] );
} );

test( 'text links: design defaults — seven links in a list, first active, no slider markup', function () {
	$html = tl_render();
	T::eq( 7, substr_count( $html, '<li class="tk-tl__item' ) );
	T::contains( '<ul class="tk-tl"><li class="tk-tl__item elementor-repeater-item-', $html );
	T::contains( '<a class="tk-tl__link is-active" href="#" aria-current="true"><span class="tk-tl__text">ابزار اندازه گیری</span></a>', $html );
	T::contains( '<a class="tk-tl__link" href="#"><span class="tk-tl__text">تابلو برق</span></a>', $html );
	T::not_contains( 'tk-ts', $html );
	T::not_contains( '<script', $html );
} );

test( 'text links: current page auto-active (aria-current=page), switch off, no link = span', function () {
	$items = [
		[ '_id' => 'a', 'text' => 'الف', 'link' => [ 'url' => 'https://shop.test/cat/tools/' ] ],
		[ '_id' => 'b', 'text' => 'ب', 'link' => [ 'url' => '' ] ],
		[ '_id' => 'c', 'text' => '', 'link' => [ 'url' => '#' ] ],
	];
	$html = tl_render( [ 'items' => $items ], '/cat/tools?x#y' );
	T::not_contains( 'is-active', $html, 'query differs' );
	$html = tl_render( [ 'items' => $items ], '/cat/tools' );
	T::contains( '<a class="tk-tl__link is-active" href="https://shop.test/cat/tools/" aria-current="page">', $html );
	T::contains( '<span class="tk-tl__link"><span class="tk-tl__text">ب</span></span>', $html );
	T::eq( 2, substr_count( $html, '<li' ), 'empty text skipped' );
	T::not_contains( 'is-active', tl_render( [ 'items' => $items, 'auto_active' => '' ], '/cat/tools' ) );
} );

test( 'text links: url matching and escaping', function () {
	T::true( Config::is_current( 'http://shop.test/a/b', 'https://shop.test/a/b/' ) );
	T::true( Config::is_current( '/a/b/#top', 'https://shop.test/a/b' ) );
	T::false( Config::is_current( '#', 'https://shop.test/' ) );
	T::false( Config::is_current( 'https://other.test/a', 'https://shop.test/a' ) );
	T::false( Config::is_current( '/a?p=2', 'https://shop.test/a?p=3' ) );
	$html = tl_render( [ 'items' => [ [ '_id' => 'x"<', 'text' => '<b>t</b>', 'link' => [ 'url' => 'https://shop.test/?a="b"' ] ] ], 'aria_label' => 'دسته "ها"' ] );
	T::contains( 'aria-label="دسته &quot;ها&quot;"', $html );
	T::contains( 'elementor-repeater-item-x"', $html );
	T::contains( '&lt;b&gt;t&lt;/b&gt;', $html );
	T::eq( '', tl_render( [ 'items' => [] ] ) );
} );

test( 'text links: category targets build the live term url, survive domain moves, old rows stay custom', function () {
	test_term( 41, 'کابل و سیم' );
	$items = [
		[ '_id' => 'a', 'text' => 'کابل', 'link_type' => 'product_cat', 'product_cat' => '41', 'link' => [ 'url' => 'https://old-stage.test/x/' ] ],
		[ '_id' => 'b', 'text' => 'آرایه', 'link_type' => 'product_cat', 'product_cat' => [ '41' ] ],
		[ '_id' => 'c', 'text' => 'پاک‌شده', 'link_type' => 'product_cat', 'product_cat' => '999' ],
		[ '_id' => 'd', 'text' => 'خالی', 'link_type' => 'category' ],
		[ '_id' => 'e', 'text' => 'قدیمی', 'link' => [ 'url' => '/shop/' ] ],
	];
	$html = tl_render( [ 'items' => $items ] );
	T::eq( 2, substr_count( $html, 'href="https://shop.test/product-category/41/"' ), 'term link, stored url ignored' );
	T::not_contains( 'old-stage.test', $html );
	T::contains( '<span class="tk-tl__link"><span class="tk-tl__text">پاک‌شده</span></span>', $html );
	T::contains( '<span class="tk-tl__link"><span class="tk-tl__text">خالی</span></span>', $html );
	T::contains( 'href="/shop/"', $html, 'rows saved before link_type = custom url' );
	$html = tl_render( [ 'items' => [ $items[0] ] ], '/product-category/41/' );
	T::contains( 'is-active" href="https://shop.test/product-category/41/" aria-current="page"', $html, 'auto-active works on term links' );
	$c = Config::from_settings( [ 'items' => [ [ 'text' => 't', 'link_type' => 'evil', 'evil' => 5, 'link' => [ 'url' => '#' ] ] ] ] );
	T::eq( '', $c->items[0]['taxonomy'] );
	T::eq( '#', $c->items[0]['link']['url'] );
} );
