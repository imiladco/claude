<?php
use Tekto_Core\Widgets\Product_Slider\Config as Slider_Config;
use Tekto_Core\Widgets\Product_Slider\Items;
use Tekto_Core\Widgets\Sort_Header\Config;
use Tekto_Core\Widgets\Sort_Header\Sort_Header;

function sort_controls(): array {
	$w = new Sort_Header();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

function sort_defaults( array $override = [] ): array {
	$s = [];
	foreach ( sort_controls() as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function sort_render( array $settings = [] ): string {
	$w = new Sort_Header();
	$w->settings = sort_defaults( $settings );
	ob_start();
	$w->render_public();
	return ob_get_clean();
}

test( 'sort header: design defaults', function () {
	$html = sort_render( [ 'sync_id' => 'tools', 'link' => [ 'url' => 'https://shop.test/shop/' ] ] );
	T::contains( 'class="tk-sh tk-sh--pills"', $html );
	T::contains( '<h2 class="tk-sh__title">ابزار اندازه‌گیری و تست</h2><span class="tk-sh__divider" aria-hidden="true"></span><div class="tk-sh__options tk-sh__options--pills" role="tablist" aria-label="ترتیب نمایش">', $html, 'options sit where the description was' );
	T::not_contains( 'tk-sh__desc', $html );
	T::contains( 'data-filters="{&quot;orderby&quot;:&quot;date&quot;,&quot;on_sale&quot;:true}"><span class="tk-sh__label">فروش ویژه</span>', $html );
	T::contains( 'class="tk-sh__option tk-sh__tab is-active" aria-selected="true" tabindex="0" data-filters="{&quot;orderby&quot;:&quot;date&quot;,&quot;on_sale&quot;:false}"><span class="tk-sh__label">جدید ترین</span>', $html, 'second option active by default' );
	T::contains( '{&quot;orderby&quot;:&quot;price&quot;,&quot;on_sale&quot;:false}"><span class="tk-sh__label">ارزان ترین</span>', $html );
	T::contains( 'tk-icon tk-sh__icon', $html );
	T::contains( '<span class="tk-sh__link-full">مشاهده همه</span>', $html );
	T::contains( '&quot;applyOnLoad&quot;:false', $html );
} );

test( 'sort header: options repeater validated, active index clamped', function () {
	$c = Config::from_settings( [ 'sort_options' => [
		[ 'label' => 'گران', 'sort' => 'price-desc' ],
		[ 'label' => 'بد', 'sort' => 'evil' ],
		[ 'label' => '', 'sort' => 'date' ],
		'junk',
		[ 'label' => 'پرفروش', 'sort' => 'popularity' ],
	], 'active_option' => 9, 'description' => 'should be ignored' ] );
	T::eq( [ 'price-desc', 'popularity' ], array_column( $c->options, 'sort' ) );
	T::eq( 1, $c->active, 'clamped to the last option' );
	T::eq( '', $c->description );
	T::eq( 0, Config::from_settings( [ 'sort_options' => [ [ 'label' => 'a', 'sort' => 'date' ] ], 'active_option' => -3 ] )->active );
} );

test( 'sort header: no sync id = static labels, options can be hidden', function () {
	$html = sort_render();
	T::not_contains( 'role="tablist"', $html );
	T::contains( '<span class="tk-sh__option tk-sh__tab is-active"><span class="tk-sh__label">جدید ترین</span></span>', $html );
	T::not_contains( 'tk-sh__options', sort_render( [ 'show_options' => '' ] ) );
	T::not_contains( 'tk-sh__divider', sort_render( [ 'show_options' => '' ] ), 'no divider without something after the title' );
} );

test( 'sort header controls: balanced, unique, fixture, Config keys exist', function () {
	$open = 0; $tabs = 0; $names = []; $list = [];
	foreach ( sort_controls() as [ $type, $name ] ) {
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
	$file = __DIR__ . '/../fixtures/sort-header-controls.txt';
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $list ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $list );

	foreach ( [ 'includes/widgets/sort-header/class-config.php', 'includes/widgets/header/class-base-config.php' ] as $f ) {
		preg_match_all( "/\\\$s\['([a-z_]+)'\]/", file_get_contents( TEKTO_CORE_PATH . $f ), $m );
		foreach ( array_unique( $m[1] ) as $key ) {
			if ( 'description' === $key ) { continue; } // این سربرگ توضیح ندارد؛ عمداً خالی می‌شود
			T::true( isset( $names[ $key ] ), "Config reads unknown setting {$key}" );
		}
	}
} );

/* ---------------- فیلترهای ترتیب در اسلایدر ---------------- */

test( 'slider filters: orderby replaces, on_sale can only narrow', function () {
	$base = Slider_Config::from_settings( [ 'orderby' => 'popularity' ], PS_DEVICES );
	$e    = Items::effective( $base, [ 'orderby' => 'price', 'on_sale' => false ] );
	T::eq( 'price', $e->orderby );
	T::eq( 'ASC', $e->order );
	T::false( $e->on_sale );
	T::eq( 'popularity', $base->orderby, 'original config untouched' );

	$sale = Slider_Config::from_settings( [ 'on_sale' => 'yes' ], PS_DEVICES );
	T::true( Items::effective( $sale, [ 'orderby' => 'date', 'on_sale' => false ] )->on_sale, '«newest» does not widen an on-sale slider' );

	$GLOBALS['wc_on_sale'] = [ 4 ];
	$args = Items::query_args( $base, [ 'orderby' => 'date', 'on_sale' => true, 'categories' => [] ] );
	T::eq( [ 4 ], $args['post__in'] );
	T::eq( 'date', $args['orderby'] );
} );

test( 'slider filters: browser input validated', function () {
	T::eq( [ 'orderby' => 'price-desc', 'on_sale' => true ], Items::sanitize_filters( [ 'orderby' => 'price-desc', 'on_sale' => '1' ] ) );
	T::eq( [ 'on_sale' => false ], Items::sanitize_filters( [ 'orderby' => 'DROP TABLE', 'on_sale' => 'nope' ] ) );
	T::eq( [], Items::sanitize_filters( [] ) );
} );
