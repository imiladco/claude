<?php
use Tekto_Core\Integrations\List_Sort as Sort;
use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Widgets\List_Mobile_Bar\Config;
use Tekto_Core\Widgets\List_Mobile_Bar\List_Mobile_Bar;

/** دسته‌ها و برند (pf_fixture)، کلاس حمل رایگان (lt_fixture)، قیمت‌ها (pr_fixture) */
function mb_fixture( int $found = 120 ): void {
	pf_fixture();
	$GLOBALS['wp_object_taxonomies']['product'][] = 'product_shipping_class';
	$GLOBALS['wp_term_data'][50] = (object) [ 'term_id' => 50, 'name' => 'ارسال رایگان', 'parent' => 0, 'taxonomy' => 'product_shipping_class', 'count' => 3, 'slug' => 'free-shipping' ];
	pr_fixture();
	// محصولات در «مولتی متر و کلمپ» (11) و «تجهیزات تست برق» (12)
	$GLOBALS['wp_term_rel'] = [ (object) [ 'object_id' => 801, 'term_id' => 11 ], (object) [ 'object_id' => 802, 'term_id' => 12 ], (object) [ 'object_id' => 803, 'term_id' => 11 ] ];
	$GLOBALS['wp_query'] = (object) [ 'max_num_pages' => 10, 'found_posts' => $found ];
	List_Terms::reset();
}

function mb_render( array $settings = [], bool $editor = false ): string {
	List_Terms::reset();
	$w = new List_Mobile_Bar();
	$w->settings = widget_defaults( new List_Mobile_Bar(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

test( 'mobile bar controls: balanced, unique, match fixture', function () {
	mb_fixture();
	check_controls( new List_Mobile_Bar(), 'list-mobile-bar-controls.txt', [] );
} );

test( 'mobile bar: two buttons like the design; filters sheet with switches, section rows and price; sub-sheets reuse the desktop forms (embedded)', function () {
	mb_fixture();
	$GLOBALS['wp_pagenum_base'] = 'https://shop.test/shop/';
	$_GET = [ 'pf_stock' => '1', 'pf_sub' => '11' ];
	$html = mb_render( [ 'groups' => [ [ '_id' => 'sub', 'type' => 'sub' ], [ '_id' => 'brand', 'type' => 'tax', 'taxonomy' => 'pwb-brand' ] ] ] );

	T::contains( '<div class="tk-mb tk-mb--on-mobile" data-tk-mb=', $html );
	T::contains( 'data-tk-sync="archive" data-tk-sync-replace data-count="120">', $html );
	T::contains( '<button type="button" class="tk-mb__btn tk-mb__btn--filters" aria-haspopup="dialog" aria-expanded="false" aria-controls="tk-mb-w123-main"><span class="tk-icon tk-mb__icon is-design" aria-hidden="true">', $html );
	T::contains( '<span class="tk-mb__btn-text">فیلتر ها</span>', $html );

	// ترتیب: همان ویجت مرتب‌سازی، همیشه پنل پایین صفحه، دایره، آیکون ↓≡، بدون برچسب
	T::contains( 'tk-so tk-so--dropdown tk-so--m-always tk-so--marker-radio', $html );
	T::contains( 'class="tk-sort-lines"', $html );
	T::contains( '&quot;mobile&quot;:&quot;always&quot;', $html );
	T::contains( '<span class="tk-so__value-text">پیش فرض</span>', $html );
	T::not_contains( 'class="tk-so__label"', $html );

	// پنل اصلی
	T::contains( '<div class="tk-mb__sheet tk-mb__sheet--main" id="tk-mb-w123-main" role="dialog" aria-modal="true" aria-labelledby="tk-mb-w123-main-title" tabindex="-1"><div class="tk-mb__head"><span class="tk-mb__title" id="tk-mb-w123-main-title">فیلتر ها</span>', $html );
	T::contains( '<label class="tk-lt__toggle tk-mb__row tk-mb__row--toggle is-on" data-key="stock"><span class="tk-lt__label tk-mb__row-title">کالاهای موجود</span><input type="checkbox" class="tk-lt__input tk-mb__toggle" role="switch" value="1" data-param="pf_stock" checked>', $html );
	T::contains( 'data-param="pf_ship"', $html, 'free shipping found by itself' );
	T::contains( '<button type="button" class="tk-mb__row tk-mb__row--group" data-sub="sub" aria-haspopup="dialog" aria-controls="tk-mb-w123-sub"><span class="tk-mb__row-title">دسته های فرعی</span><span class="tk-mb__row-badge">۱</span>', $html );
	T::contains( 'data-sub="price"', $html );
	T::contains( '<div class="tk-mb__foot"><button type="button" class="tk-mb__clear">حذف فیلتر ها <span class="tk-mb__n">(۲)</span></button><button type="button" class="tk-mb__show">نمایش <b class="tk-mb__count">۱۲۰</b> کالا</button></div>', $html );

	// پنل بخش‌ها: فرم همان فیلتر محصولات، با «ثبت فیلتر»، بدون همگام‌سازی مستقل
	T::contains( '<div class="tk-mb__sheet tk-mb__sheet--sub" id="tk-mb-w123-sub" data-sub="sub"', $html );
	T::contains( 'tk-pf--apply-button', $html );
	T::contains( 'data-tk-embedded', $html );
	T::eq( 1, substr_count( $html, 'data-tk-sync=' ), 'only the bar itself syncs (no nested swaps)' );
	T::contains( '<button type="button" class="tk-mb__commit">ثبت فیلتر</button>', $html );
	T::contains( 'value="11" checked', $html );
	T::contains( 'class="tk-pf tk-pr', $html, 'price form inside its sheet' );
} );

test( 'mobile bar: empty sections have no row; nothing to filter = no filters button; zero results text', function () {
	mb_fixture( 0 );
	$_GET = [];
	$html = mb_render( [ 'groups' => [ [ '_id' => 'branch', 'type' => 'branch' ] ], 'toggles' => [], 'show_price' => '' ] );
	T::not_contains( 'tk-mb__btn--filters', $html, 'branch has no options without a chosen sub-category' );
	T::contains( 'tk-so__trigger', $html, 'sort button still there' );
	T::eq( 0, Config::active_count() );

	$html = mb_render();
	T::contains( '<button type="button" class="tk-mb__show">کالایی یافت نشد</button>', $html );
	T::contains( '<span class="tk-mb__n" hidden>(۰)</span>', $html );
} );

test( 'mobile bar: show on mobile/tablet/all; editor hint', function () {
	mb_fixture();
	T::contains( 'tk-mb--on-tablet', mb_render( [ 'show_on' => 'tablet' ] ) );
	T::contains( 'فقط در موبایل دیده می‌شود', mb_render( [], true ) );
	T::not_contains( 'tk-editor-notice', mb_render( [ 'show_on' => 'all' ], true ) );
} );

test( 'new sorts: «on sale first» and «most viewed» (also on the main shop query, which WooCommerce cannot sort this way)', function () {
	$GLOBALS['wc_on_sale'] = [ 805, 801 ];
	$main = psr_query( [ Sort::VAR => 'sale', 'wc_query' => 'product_query' ], true );
	T::eq( 'wp_posts.ID IN (805,801) DESC, wp_posts.post_date DESC, wp_posts.ID DESC', Sort::clauses( [ 'join' => '', 'orderby' => '' ], $main )['orderby'] );
	$v = Sort::clauses( [ 'join' => '', 'orderby' => '' ], psr_query( [ Sort::VAR => 'views' ], false ) );
	T::contains( "tk_views.meta_key = 'views'", $v['join'] );
	T::contains( 'CAST(tk_views.meta_value AS UNSIGNED) DESC, tk_sort_lookup.total_sales DESC', $v['orderby'] );
	T::eq( 'sale', Sort::requested( [ 'orderby' => 'sale' ] ) );
} );

test( 'mobile bar editor preview: the chosen sheet stays open in place (editor only)', function () {
	mb_fixture();
	$_GET = [ 'pf_cat' => '10' ];
	T::contains( 'tk-mb__sheet tk-mb__sheet--main is-preview', mb_render( [], true ), 'default: filters sheet open' );
	T::contains( 'tk-mb__sheet tk-mb__sheet--sub is-preview', mb_render( [ 'editor_preview' => 'sub' ], true ) );
	T::contains( '<div class="tk-so is-sheet is-preview ', mb_render( [ 'editor_preview' => 'sort' ], true ) );
	T::not_contains( 'is-preview', mb_render( [ 'editor_preview' => 'none' ], true ) );
	T::not_contains( 'is-preview', mb_render(), 'never on the site' );
} );
