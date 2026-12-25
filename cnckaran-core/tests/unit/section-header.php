<?php
use Cnckaran_Core\Widgets\Section_Header\Config;
use Cnckaran_Core\Widgets\Section_Header\Renderer;
use Cnckaran_Core\Widgets\Section_Header\Section_Header;
use Cnckaran_Core\Widgets\Section_Header\Tabs;

function sh_controls(): array {
	$w = new Section_Header();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

function sh_defaults( array $override = [] ): array {
	$s = [];
	foreach ( sh_controls() as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function sh_render( array $settings = [] ): string {
	$w = new Section_Header();
	$w->settings = sh_defaults( $settings );
	ob_start();
	$w->render_public();
	return ob_get_clean();
}

function sh_terms(): void {
	test_term( 10, 'ابزار اندازه گیری', 5 );
	test_term( 11, 'لحیم کاری', 9 );
	test_term( 12, 'ابزار دستی', 0 );
	test_term( 13, 'کابل &amp; سیم', 2, 10 );
}

test( 'section header: design defaults', function () {
	sh_terms();
	$html = sh_render( [ 'categories' => [ 10, 11 ], 'sync_id' => 'newest', 'link' => [ 'url' => 'https://shop.test/shop/' ] ] );
	T::contains( '<h2 class="ck-sh__title">جدیدترین‌ها</h2>', $html );
	T::contains( '<span class="ck-sh__divider" aria-hidden="true"></span><p class="ck-sh__desc">تازه‌رسیده‌های انبار</p>', $html );
	T::contains( 'ck-icon ck-sh__icon', $html );
	T::contains( '<a class="ck-sh__link" href="https://shop.test/shop/" data-default-href="https://shop.test/shop/">', $html );
	T::contains( '<span class="ck-sh__link-full">مشاهدهٔ همه</span><span class="ck-sh__link-short">مشاهدهٔ همه</span>', $html );
	T::contains( '<div class="ck-sh__options ck-sh__options--tabs ck-sh__tabs" role="tablist" aria-label="جدیدترین‌ها">', $html );
	T::contains( '<button type="button" role="tab" class="ck-sh__option ck-sh__tab is-active" aria-selected="true" tabindex="0" data-filters="{&quot;categories&quot;:[]}" data-href="https://shop.test/shop/"><span class="ck-sh__label">همهٔ قطعات</span><sup class="ck-sh__count" aria-hidden="true"></sup></button>', $html );
	T::contains( 'aria-selected="false" tabindex="-1" data-filters="{&quot;categories&quot;:[10]}" data-href="https://shop.test/product-category/10/"><span class="ck-sh__label">ابزار اندازه گیری</span><sup class="ck-sh__count" aria-hidden="true"></sup></button>', $html );
	T::contains( '<span class="ck-sh__indicator" aria-hidden="true"></span></div>', $html );
	T::contains( 'class="ck-sh ck-sh--tabs ck-sh--sk"', $html );
	T::contains( '&quot;sync&quot;:&quot;newest&quot;', $html );
} );

test( 'section header: without a sync id the tabs are links to the categories', function () {
	sh_terms();
	$html = sh_render( [ 'categories' => [ 11 ] ] );
	T::not_contains( 'role="tablist"', $html );
	T::contains( '<a class="ck-sh__option ck-sh__tab" href="https://shop.test/product-category/11/"><span class="ck-sh__label">لحیم کاری</span></a>', $html );
} );

test( 'section header: tab options', function () {
	sh_terms();
	T::not_contains( 'ابزار دستی', sh_render( [ 'categories' => [ 10, 12 ], 'hide_empty' => 'yes', 'sync_id' => 's' ] ), 'empty category hidden' );
	T::not_contains( '{&quot;categories&quot;:[]}', sh_render( [ 'categories' => [ 10 ], 'show_all' => '', 'sync_id' => 's' ] ) );
	T::contains( '{&quot;categories&quot;:[10]}', sh_render( [ 'categories' => [ 10 ], 'show_all' => '', 'sync_id' => 's' ] ) );
	T::contains( '<span class="ck-sh__label">همه</span>', sh_render( [ 'categories' => [ 10 ], 'all_text' => 'همه', 'sync_id' => 's' ] ) );
	T::not_contains( 'ck-sh__tabs', sh_render( [ 'categories' => [ 10 ], 'show_tabs' => '' ] ) );
	T::contains( '>کابل & سیم<', html_entity_decode( sh_render( [ 'categories' => [ 13 ], 'sync_id' => 's' ] ) ), 'entities decoded once' );
	T::not_contains( '[999]', sh_render( [ 'categories' => [ 999 ], 'sync_id' => 's' ] ), 'deleted category skipped' );
	T::not_contains( 'ck-sh__desc', sh_render( [ 'description' => '' ] ) );
	T::not_contains( 'ck-sh__divider', sh_render( [ 'show_divider' => '' ] ) );
	T::not_contains( 'ck-sh__link', sh_render( [ 'show_link' => '' ] ) );
} );

test( 'section header: condition switch', function () {
	$items = [ [ 'cond_label' => 'همه', 'cond_type' => 'all' ], [ 'cond_label' => 'نو', 'cond_type' => 'term', 'cond_term' => '31' ], [ 'cond_label' => 'استوک', 'cond_type' => 'term', 'cond_term' => '32' ] ];
	$html  = sh_render( [ 'sync_id' => 's', 'cond_items' => $items ] );
	T::contains( '<button type="button" class="ck-sh__cond-item" aria-pressed="true" data-filters="{&quot;term&quot;:0}">همه</button>', $html );
	T::contains( 'aria-pressed="false" data-filters="{&quot;term&quot;:32}">استوک</button>', $html );
	T::contains( '&quot;applyOnLoad&quot;:false', $html );

	T::not_contains( 'ck-sh__cond', sh_render( [ 'sync_id' => 's' ] ), 'no terms chosen yet: hidden on the site' );
	T::not_contains( 'ck-sh__cond', sh_render( [ 'cond_items' => $items ] ), 'no slider to control' );
	T::not_contains( 'ck-sh__cond', sh_render( [ 'sync_id' => 's', 'cond_items' => $items, 'show_cond' => '' ] ) );
	T::contains( '&quot;applyOnLoad&quot;:true', sh_render( [ 'sync_id' => 's', 'cond_items' => array_slice( $items, 1 ) ] ), 'first option is a term: applied on load' );
} );

test( 'section header: tab order', function () {
	$tabs = [
		[ 'id' => 1, 'label' => 'ب', 'url' => '', 'count' => 2, 'tree' => 2 ],
		[ 'id' => 2, 'label' => 'الف', 'url' => '', 'count' => 9, 'tree' => 0 ],
		[ 'id' => 3, 'label' => 'پ', 'url' => '', 'count' => 5, 'tree' => 1 ],
	];
	T::eq( [ 2, 3, 1 ], array_column( Tabs::sort( $tabs, 'tree' ), 'id' ) );
	T::eq( [ 2, 1, 3 ], array_column( Tabs::sort( $tabs, 'name' ), 'id' ) );
	T::eq( [ 2, 3, 1 ], array_column( Tabs::sort( $tabs, 'count' ), 'id' ) );
	T::false( isset( Tabs::sort( $tabs, 'tree' )[0]['tree'] ), 'internal sort key removed' );
} );

test( 'section header: escaping', function () {
	sh_terms();
	$html = sh_render( [ 'title' => '<script>', 'description' => '<img onerror=1>', 'title_tag' => 'script', 'sync_id' => 'a b"c', 'categories' => [ 10 ] ] );
	T::not_contains( '<script', $html );
	T::not_contains( '<img', $html );
	T::contains( '&quot;sync&quot;:&quot;abc&quot;', $html );
} );

test( 'section header controls: balanced, unique, fixture, Config keys exist', function () {
	$open = 0; $tabs = 0; $names = []; $list = [];
	foreach ( sh_controls() as [ $type, $name ] ) {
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

	$file = __DIR__ . '/../fixtures/section-header-controls.txt';
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $list ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $list );

	$src = file_get_contents( CNCKARAN_CORE_PATH . 'includes/widgets/section-header/class-config.php' );
	preg_match_all( "/\\\$s\['([a-z_]+)'\]/", $src, $m );
	foreach ( array_unique( $m[1] ) as $key ) {
		T::true( isset( $names[ $key ] ), "Config reads unknown setting {$key}" );
	}
} );
