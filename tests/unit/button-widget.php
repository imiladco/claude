<?php
use Tekto_Core\Widgets\Button\Action;
use Tekto_Core\Widgets\Button\Button;
use Tekto_Core\Widgets\Button\Config;
use Tekto_Core\Widgets\Button\Renderer;

function button_controls(): array {
	$w = new Button();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

function button_defaults( array $override = [] ): array {
	$s = [];
	foreach ( button_controls() as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function render_button( array $settings = [] ): string {
	$w = new Button();
	$w->settings = button_defaults( $settings );
	ob_start();
	$w->render_public();
	return ob_get_clean();
}

test( 'button controls: balanced, unique, match fixture', function () {
	$open  = 0;
	$tabs  = 0;
	$names = [];
	$list  = [];
	foreach ( button_controls() as [ $type, $name ] ) {
		if ( 'section' === $type ) { T::eq( 0, $open, "nested section {$name}" ); $open++; }
		if ( 'end_section' === $type ) { $open--; }
		if ( 'tabs' === $type ) { $tabs++; }
		if ( 'end_tabs' === $type ) { $tabs--; }
		if ( in_array( $type, [ 'control', 'responsive', 'group' ], true ) ) { T::eq( 1, $open, "{$name} outside section" ); }
		if ( null !== $name ) {
			T::false( isset( $names[ $name ] ), "duplicate {$name}" );
			$names[ $name ] = true;
		}
		if ( in_array( $type, [ 'control', 'responsive', 'group', 'section' ], true ) ) { $list[] = $name; }
	}
	T::eq( 0, $open );
	T::eq( 0, $tabs );

	$file = __DIR__ . '/../fixtures/button-controls.txt';
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $list ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $list );
} );

test( 'button controls: every setting Config reads exists', function () {
	$src = file_get_contents( TEKTO_CORE_PATH . 'includes/widgets/button/class-config.php' );
	preg_match_all( "/\\\$s\['([a-z_]+)'\]/", $src, $m );
	$names = array_column( button_controls(), 1 );
	foreach ( array_unique( $m[1] ) as $key ) {
		T::true( in_array( $key, $names, true ), "unknown setting {$key}" );
	}
} );

test( 'button: design defaults — text then store icon', function () {
	$html = render_button();
	T::contains( '<div class="tk-button-wrap"><button class="tk-button" type="button">', $html, 'no link = real <button>' );
	T::contains( '<span class="tk-button__text">خرید کن!</span><span class="tk-icon tk-button__icon" aria-hidden="true"><svg', $html );
} );

test( 'button: link with target, nofollow, id, animation and icon before', function () {
	$html = render_button( [
		'link'            => [ 'url' => 'https://example.com/a', 'is_external' => 'on', 'nofollow' => 'on' ],
		'icon_position'   => 'before',
		'button_css_id'   => 'buy now!',
		'hover_animation' => 'grow',
	] );
	T::contains( '<a class="tk-button elementor-animation-grow" href="https://example.com/a" target="_blank" rel="nofollow" id="buynow">', $html );
	T::true( strpos( $html, 'tk-button__icon' ) < strpos( $html, 'tk-button__text' ), 'icon first' );
} );

test( 'button: icon only gets an accessible name; custom icon; no icon', function () {
	$html = render_button( [ 'text' => '' ] );
	T::contains( 'tk-button--icon-only', $html );
	T::contains( 'aria-label="دکمه"', $html );
	T::contains( 'aria-label="سبد"', render_button( [ 'text' => '', 'aria_label' => 'سبد' ] ) );

	T::contains( '<i class="fas fa-cart"', render_button( [ 'icon_type' => 'custom', 'icon' => [ 'value' => 'fas fa-cart', 'library' => 'fa-solid' ] ] ) );
	T::not_contains( 'tk-button__icon', render_button( [ 'icon_type' => 'custom', 'icon' => [ 'value' => '' ] ] ), 'empty custom icon = none' );
	T::not_contains( 'tk-button__icon', render_button( [ 'icon_type' => 'none' ] ) );
} );

test( 'button: unsafe values are neutralised', function () {
	$html = render_button( [ 'text' => '<img src=x onerror=1>', 'link' => [ 'url' => 'javascript:alert(1)' ] ] );
	T::not_contains( '<img', $html );
	T::not_contains( 'javascript:', $html );

	$a        = new Action();
	$a->tag   = 'a';
	$a->attrs = [ 'href' => '/x', 'onclick' => 'evil()', 'class' => 'hijack', 'bad name' => '1' ];
	$out      = Renderer::render( Config::from_settings( [] ), $a, '' );
	T::not_contains( 'onclick', $out );
	T::not_contains( 'hijack', $out );
	T::not_contains( 'bad name', $out );
} );

test( 'button: add to cart for a simple product follows the WooCommerce contract', function () {
	$GLOBALS['jet_current'] = new WC_Product( 80, [ 'sku' => 'SKU80' ] );
	$html = render_button( [ 'action' => 'add_to_cart', 'quantity' => 2 ] );
	T::contains( 'class="tk-button product_type_simple add_to_cart_button ajax_add_to_cart"', $html );
	T::contains( 'href="?add-to-cart=80"', $html );
	T::contains( 'data-product_id="80"', $html );
	T::contains( 'data-product_sku="SKU80"', $html );
	T::contains( 'data-quantity="2"', $html );
	T::contains( 'rel="nofollow"', $html );
	T::eq( [ 'wc-add-to-cart' ], $GLOBALS['wp_enqueued'] );
} );

test( 'button: ajax add to cart disabled in WooCommerce settings', function () {
	$GLOBALS['wp_options']['woocommerce_enable_ajax_add_to_cart'] = 'no';
	$GLOBALS['jet_current'] = new WC_Product( 81 );
	$html = render_button( [ 'action' => 'add_to_cart' ] );
	T::contains( 'add_to_cart_button', $html );
	T::not_contains( 'ajax_add_to_cart', $html );
	T::eq( [], $GLOBALS['wp_enqueued'] );
} );

test( 'button: variable product links to the product page', function () {
	$GLOBALS['jet_current'] = new WC_Product( 82, [ 'type' => 'variable' ] );
	$html = render_button( [ 'action' => 'add_to_cart', 'text_source' => 'woocommerce' ] );
	T::contains( 'href="https://shop.test/product/82"', $html );
	T::not_contains( 'add_to_cart_button', $html );
	T::contains( 'انتخاب گزینه‌ها', $html );
} );

test( 'button: out of stock modes', function () {
	$GLOBALS['jet_current'] = new WC_Product( 83, [ 'in_stock' => false ] );
	$link = render_button( [ 'action' => 'add_to_cart' ] );
	T::contains( 'href="https://shop.test/product/83"', $link );
	T::contains( '>ناموجود<', $link );
	T::not_contains( 'add_to_cart_button', $link );

	$disabled = render_button( [ 'action' => 'add_to_cart', 'oos_mode' => 'disabled' ] );
	T::contains( '<span class="tk-button tk-button--out-of-stock is-disabled" aria-disabled="true">', $disabled );

	T::eq( '', render_button( [ 'action' => 'add_to_cart', 'oos_mode' => 'hide' ] ) );
} );

test( 'button: add to cart without a product', function () {
	T::eq( '', render_button( [ 'action' => 'add_to_cart' ] ), 'frontend renders nothing' );

	\Elementor\Plugin::$instance->editor->edit = true;
	$html = render_button( [ 'action' => 'add_to_cart' ] );
	\Elementor\Plugin::$instance->editor->edit = false;
	T::contains( 'tk-editor-notice', $html );
	T::contains( '<button class="tk-button"', $html, 'editor still shows a stylable button' );
} );

test( 'button: icon colours follow the control unless original colours are kept', function () {
	$svg = [ 'icon_type' => 'design' ];
	T::contains( '<span class="tk-icon tk-button__icon" aria-hidden="true">', render_button( $svg ) );
	T::contains( '<span class="tk-icon tk-button__icon is-original-colors" aria-hidden="true">', render_button( $svg + [ 'icon_original_colors' => 'yes' ] ) );

	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/common.css' );
	T::contains( 'svg [stroke]:not([stroke="none"])', $css, 'hard-coded stroke attributes are overridden' );
	T::contains( 'svg [style*="stroke"]', $css, 'inline style strokes are overridden' );
} );
