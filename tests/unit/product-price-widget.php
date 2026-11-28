<?php
use Tekto_Core\Products\Price_Data;
use Tekto_Core\Widgets\Product_Price\Config;
use Tekto_Core\Widgets\Product_Price\Product_Price;
use Tekto_Core\Widgets\Product_Price\Renderer;

function price( array $props ): Price_Data {
	$d = new Price_Data();
	foreach ( $props as $k => $v ) {
		$d->$k = $v;
	}
	return $d;
}

/** همان پیش‌فرض‌هایی که المنتور برای ویجت تازه ذخیره می‌کند */
function default_settings( array $override = [] ): array {
	$s = [];
	foreach ( widget_controls() as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function widget_controls(): array {
	$w = new Product_Price();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

function render_with( ?Price_Data $p = null, array $settings = [], int $product_id = 0 ): string {
	return ( new Renderer( Config::from_settings( default_settings( $settings ) ) ) )->render( $p, $product_id );
}

test( 'controls: sections and tabs are balanced, names unique', function () {
	$open = 0;
	$names = [];
	foreach ( widget_controls() as [ $type, $name ] ) {
		if ( 'section' === $type ) {
			T::eq( 0, $open, "section {$name} opened inside another" );
			$open++;
		} elseif ( 'end_section' === $type ) {
			$open--;
		} elseif ( in_array( $type, [ 'control', 'responsive', 'group' ], true ) ) {
			T::eq( 1, $open, "{$name} outside a section" );
		}
		if ( null !== $name ) {
			T::false( isset( $names[ $name ] ), "duplicate control {$name}" );
			$names[ $name ] = true;
		}
	}
	T::eq( 0, $open, 'all sections closed' );
} );

test( 'controls: names match the stored fixture', function () {
	$names = [];
	foreach ( widget_controls() as [ $type, $name ] ) {
		if ( in_array( $type, [ 'control', 'responsive', 'group', 'section' ], true ) ) {
			$names[] = $name;
		}
	}
	$file = __DIR__ . '/../fixtures/product-price-controls.txt';
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $names ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $names, 'renaming a control loses saved settings; update fixture deliberately' );
} );

test( 'controls: every setting Config reads exists as a control', function () {
	$src = file_get_contents( TEKTO_CORE_PATH . 'includes/widgets/product-price/class-config.php' );
	preg_match_all( "/\\\$s\['([a-z_]+)'\]/", $src, $m );
	$names = array_column( widget_controls(), 1 );
	foreach ( array_unique( $m[1] ) as $key ) {
		T::true( in_array( $key, $names, true ), "Config reads unknown setting {$key}" );
	}
} );

test( 'config: invalid values fall back safely', function () {
	$c = Config::from_settings( [ 'variable_mode' => 'evil', 'stock_mode' => 'x', 'badge_format' => 'no placeholder', 'badge_min' => '-5', 'product_id' => '42' ] );
	T::eq( 'min', $c->variable_mode );
	T::eq( 'show', $c->stock_mode );
	T::eq( '%{percent}', $c->badge_format );
	T::eq( 1, $c->badge_min );
	T::eq( 0, $c->product_id, 'id ignored unless source is manual' );
	T::eq( 42, Config::from_settings( [ 'product_source' => 'manual', 'product_id' => '42' ] )->product_id );
	T::eq( 'تومان', $c->currency, 'woocommerce symbol by default' );
} );

test( 'render: desktop design sample', function () {
	$html = render_with( price( [ 'current' => '2224000', 'regular' => '2458000' ] ) );
	T::contains( '<div class="tk-price tk-price--sale">', $html );
	T::contains( '<span class="tk-price__badge">%۱۰</span>', $html );
	T::contains( '<span class="tk-price__amount">۲.۴۵۸.۰۰۰</span></del>', $html, 'old without currency by default' );
	T::contains( '<span class="tk-price__amount">۲.۲۲۴.۰۰۰</span>', $html );
	T::contains( '<span class="tk-price__currency">تومان</span>', $html );
	T::not_contains( 'data-tk-price', $html, 'simple product needs no script config' );

	// ترتیب در DOM: گروه پیشین اول (راست در RTL)، بعد قیمت فعلی
	T::true( strpos( $html, 'tk-price__old-group' ) < strpos( $html, 'tk-price__current' ) );
	T::true( strpos( $html, 'tk-price__badge' ) < strpos( $html, 'tk-price__old"' ) );
} );

test( 'render: no sale hides the whole old group', function () {
	$html = render_with( price( [ 'current' => '1000' ] ) );
	T::contains( '<div class="tk-price__old-group" hidden>', $html );
	T::contains( '<div class="tk-price">', $html );
} );

test( 'render: badge respects minimum percent and toggles', function () {
	$p = price( [ 'current' => '96', 'regular' => '100' ] );
	T::contains( '<span class="tk-price__badge" hidden>', render_with( $p, [ 'badge_min' => 5 ] ) );
	T::contains( '<span class="tk-price__badge">', render_with( $p, [ 'badge_min' => 4 ] ) );
	T::contains( '<span class="tk-price__badge" hidden>', render_with( $p, [ 'show_badge' => '' ] ) );
	T::contains( '<span class="tk-price__badge">۴٪ تخفیف</span>', render_with( $p, [ 'badge_format' => '{percent}٪ تخفیف' ] ) );
} );

test( 'render: no product or no price', function () {
	T::eq( '', render_with( null ) );
	T::eq( '', render_with( price( [] ) ) );
	T::contains( 'تماس بگیرید', render_with( null, [ 'empty_text' => 'تماس بگیرید' ] ) );
} );

test( 'render: free price', function () {
	$html = render_with( price( [ 'current' => '0' ] ) );
	T::contains( '<span class="tk-price__amount">رایگان</span>', $html );
	T::contains( '<span class="tk-price__currency" hidden>', $html );
	T::contains( '<span class="tk-price__amount">۰</span>', render_with( price( [ 'current' => '0' ] ), [ 'free_text' => '' ] ) );
} );

test( 'render: out of stock modes', function () {
	$p = price( [ 'current' => '1000', 'in_stock' => false ] );
	T::eq( '', render_with( $p, [ 'stock_mode' => 'hide' ] ) );

	$show = render_with( $p );
	T::contains( '<div class="tk-price__message" hidden>', $show );

	$text = render_with( $p, [ 'stock_mode' => 'text' ] );
	T::contains( '<div class="tk-price__current" hidden>', $text );
	T::contains( '<div class="tk-price__message">ناموجود</div>', $text );

	$both = render_with( $p, [ 'stock_mode' => 'both' ] );
	T::contains( '<div class="tk-price__current">', $both );
	T::contains( '<div class="tk-price__message">ناموجود</div>', $both );
} );

test( 'render: variable product prefix, range and live config', function () {
	$min = render_with( price( [ 'current' => '100', 'is_variable' => true ] ), [], 55 );
	T::contains( '<span class="tk-price__prefix">از</span>', $min );
	T::contains( 'data-tk-price="', $min );
	T::contains( '&quot;productId&quot;:55', $min );

	$off = render_with( price( [ 'current' => '100', 'is_variable' => true ] ), [ 'show_prefix' => '' ], 55 );
	T::contains( '<span class="tk-price__prefix" hidden></span>', $off, 'prefix switched off' );
	T::contains( '<span class="tk-price__prefix">از</span>', render_with( price( [ 'current' => '100', 'is_variable' => true ] ), [ 'show_prefix' => null ], 55 ), 'old pages without the key keep the prefix' );

	T::not_contains( 'data-tk-price', render_with( price( [ 'current' => '100', 'is_variable' => true ] ), [ 'live_variation' => '' ], 55 ) );

	$range = render_with( price( [ 'current' => '100', 'max' => '300', 'is_variable' => true ] ), [ 'variable_mode' => 'range' ] );
	T::contains( 'tk-price--range', $range );
	T::contains( '<span class="tk-price__prefix" hidden>', $range );
	T::contains( '<span class="tk-price__separator">تا</span><span class="tk-price__amount tk-price__amount--max">۳۰۰</span>', $range );
} );

test( 'render: output is escaped', function () {
	$html = render_with( price( [ 'current' => '0' ] ), [ 'free_text' => '<script>x</script>', 'currency_text' => '"><b>' ] );
	T::not_contains( '<script>', $html );
	T::not_contains( '"><b>', $html );
} );

test( 'widget: renders sample in editor and nothing on frontend', function () {
	$w = new Product_Price();
	$w->settings = default_settings();

	ob_start();
	$w->render_public();
	T::eq( '', ob_get_clean(), 'frontend without product' );

	\Elementor\Plugin::$instance->editor->edit = true;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	T::contains( 'tk-editor-notice', $html );
	T::contains( '۲.۲۲۴.۰۰۰', $html );
} );

test( 'widget: renders the JetEngine listing product', function () {
	$GLOBALS['jet_current'] = new WC_Product( 70, [ 'price' => '5000', 'regular' => '5000' ] );
	$w = new Product_Price();
	$w->settings = default_settings();
	ob_start();
	$w->render_public();
	T::contains( '۵.۰۰۰', ob_get_clean() );
} );

test( 'widget: a failure inside render never escapes', function () {
	add_filter( 'tekto_core/product_price/data', function () { throw new RuntimeException( 'boom' ); } );
	$GLOBALS['jet_current'] = new WC_Product( 71, [ 'price' => '1', 'regular' => '1' ] );
	$w = new Product_Price();
	$w->settings = default_settings();
	ob_start();
	$w->render_public();
	T::eq( '', ob_get_clean(), 'frontend shows nothing' );

	\Elementor\Plugin::$instance->editor->edit = true;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	T::contains( 'tk-editor-notice', $html, 'editor sees a notice' );
} );
