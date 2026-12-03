<?php
use Tekto_Core\Products\Cart_Lines;
use Tekto_Core\Products\Product_State;
use Tekto_Core\Widgets\Product_Cart\Product_Cart;
use Tekto_Core\Widgets\Product_Cart\Renderer;

function pc_render( array $settings = [], bool $editor = false ): string {
	Product_State::reset();
	$w = new Product_Cart();
	$w->settings = widget_defaults( new Product_Cart(), $settings );
	\Elementor\Plugin::$instance->editor->edit = $editor;
	ob_start();
	$w->render_public();
	$html = (string) ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	return $html;
}

function pc_cfg( string $html ): array {
	preg_match( '/data-tk-pc="([^"]*)"/', $html, $m );
	return json_decode( html_entity_decode( $m[1] ?? '', ENT_QUOTES ), true ) ?: [];
}

function pc_simple(): void {
	new WC_Product( 960, [ 'type' => 'simple', 'name' => 'کابل', 'price' => '2224000', 'regular' => '2458000', 'sale' => '2224000' ] );
}

test( 'product cart controls: balanced, unique, match fixture', function () {
	check_controls( new Product_Cart(), 'product-cart-controls.txt', [] );
} );

test( 'product cart: simple product not in cart → design price + add button that works without JS', function () {
	pc_simple();
	$GLOBALS['wc_cart'] = [];
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '960' ] );
	T::contains( '<div class="tk-pc" data-tk-pc=', $html );
	T::contains( '<div class="tk-pc__price"><div class="tk-price tk-price--sale">', $html );
	T::contains( '۲.۲۲۴.۰۰۰', $html );
	T::contains( '۲.۴۵۸.۰۰۰', $html );
	T::contains( '>تومان<', $html );
	T::contains( '<form class="tk-pc__form" method="post" action="https://shop.test/product/960"', $html );
	T::contains( '<input type="hidden" name="add-to-cart" value="960"><input type="hidden" name="quantity" value="1">', $html );
	T::contains( '<button type="submit" class="tk-pc__add" data-text="اضافه به سبد" data-text-in="مشاهده سبد خرید">', $html );
	T::contains( '<span class="tk-pc__add-text">اضافه به سبد</span>', $html );
	T::contains( '<div class="tk-pc__action"><div class="tk-pc__qty" role="group" aria-label="تعداد در سبد خرید">', $html );
	T::contains( 'class="tk-pc__step tk-pc__step--minus" disabled aria-label="کاهش تعداد"', $html );
	T::contains( 'value="۱"', $html );
	T::contains( 'class="tk-pc__toast is-type-added" role="status" aria-live="polite" hidden>', $html );
	T::contains( 'data-updated="&lt;a class=&quot;tk-pc__toast-link&quot; href=&quot;https://shop.test/cart/&quot;&gt;سبد خرید&lt;/a&gt; به‌روزرسانی شد"', $html );
	T::contains( 'data-removed="کالا از &lt;a', $html );
	T::contains( '<span class="tk-pc__toast-ico tk-pc__toast-ico--updated"><span class="tk-icon tk-pc__icon', $html );
	T::not_contains( 'tk-pc__toast-close', $html, 'close button is opt-in' );
	T::contains( 'کالا به &lt;a class=&quot;tk-pc__toast-link&quot; href=&quot;https://shop.test/cart/&quot;&gt;سبد خرید&lt;/a&gt; شما اضافه شد !', $html );
	$cfg = pc_cfg( $html );
	T::eq( 960, $cfg['product'] );
	T::eq( 'simple', $cfg['type'] );
	T::eq( 'https://shop.test/wp-json/wc/store/v1/', $cfg['api'] );
	T::eq( 'nonce-wc_store_api', $cfg['nonce'] );
	T::eq( 1, $cfg['min'] );
	T::eq( 'stay', $cfg['after'] );
} );

test( 'product cart: already in cart → quantity box shows the cart quantity (minus, not trash)', function () {
	pc_simple();
	$GLOBALS['wc_cart'] = [ 'abc' => [ 'product_id' => 960, 'variation_id' => 0, 'quantity' => 3, 'variation' => [] ], 'zzz' => [ 'product_id' => 5, 'quantity' => 1 ] ];
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '960' ] );
	$GLOBALS['wc_cart'] = [];
	T::contains( '<div class="tk-pc is-in-cart"', $html );
	T::contains( '<span class="tk-pc__add-text">مشاهده سبد خرید</span>', $html );
	T::contains( 'value="۳"', $html );
	T::contains( 'class="tk-pc__step tk-pc__step--minus" aria-label="کاهش تعداد"', $html );
	T::eq( [ [ 'key' => 'abc', 'id' => 960, 'qty' => 3, 'attrs' => [] ] ], pc_cfg( $html )['lines'] );
} );

test( 'product cart: out of stock → disabled «ناموجود»; variable → variation lines, state script', function () {
	new WC_Product( 961, [ 'type' => 'simple', 'price' => '1000', 'regular' => '1000', 'in_stock' => false ] );
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '961' ] );
	T::contains( 'tk-pc is-unavailable', $html );
	T::contains( 'disabled aria-disabled="true"', $html );
	T::contains( '<span class="tk-pc__add-text">ناموجود</span>', $html );

	pg_fixture();
	$GLOBALS['wc_cart'] = [ 'k1' => [ 'product_id' => 900, 'variation_id' => 902, 'quantity' => 2, 'variation' => [ 'attribute_pa_color' => 'blue', 'attribute_size' => '2.5' ] ] ];
	$GLOBALS['wp_query_vars'] = [];
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '900' ], true );
	$GLOBALS['wc_cart'] = [];
	T::contains( 'class="tk-product-data" data-product="900"', $html );
	T::contains( 'data-tk-price=', $html );
	$cfg = pc_cfg( $html );
	T::eq( 'variable', $cfg['type'] );
	T::eq( [], $cfg['lines'], 'editor never reads the visitor cart' );
	T::not_contains( 'is-unavailable', $html, 'some variations are in stock' );

	Product_State::reset();
	$GLOBALS['wc_cart'] = [ 'k1' => [ 'product_id' => 900, 'variation_id' => 902, 'quantity' => 2, 'variation' => [ 'attribute_pa_color' => 'blue', 'size' => '2.5' ] ] ];
	T::eq( '[{"key":"k1","id":902,"qty":2,"attrs":{"attribute_pa_color":"blue","attribute_size":"2.5"}}]', wp_json_encode( Cart_Lines::for_product( 900 ) ) );
	$GLOBALS['wc_cart'] = [];
} );

test( 'product cart: editor states, external link, no price, toast text', function () {
	pc_simple();
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '960', 'editor_state' => 'toast' ], true );
	T::contains( 'tk-pc is-editor-toast is-editor is-in-cart', $html );
	T::contains( 'value="۳"', $html );
	T::contains( '"editor":true', html_entity_decode( $html ) );
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '960', 'editor_state' => 'off', 'show_price' => '' ], true );
	T::contains( 'tk-pc is-editor is-unavailable tk-pc--no-price', $html );

	new WC_Product( 962, [ 'type' => 'external', 'price' => '5000', 'regular' => '5000', 'url' => 'https://other.test/x' ] );
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '962' ] );
	T::contains( '<a class="tk-pc__add" href="https://other.test/x" rel="nofollow noopener" target="_blank">', $html );
	T::not_contains( '<form', $html );

	T::eq( 'A<a class="tk-pc__toast-link" href="https://c.test/">B</a>C', Renderer::toast( 'A{cart}C', 'B', 'https://c.test/' ) );
	T::eq( 'A&lt;b&gt;', Renderer::toast( 'A<b>', 'B', 'x' ) );
	T::eq( 'AC', Renderer::toast( 'A{cart}C', '', 'x' ) );
	T::eq( '۱۲', Renderer::digits( '12', true ) );
} );

test( 'product cart: message types — per-type switches/icons, close button, editor previews', function () {
	pc_simple();
	$m    = [ 'product_source' => 'manual', 'product_id' => '960' ];
	$cfg  = pc_cfg( pc_render( $m ) );
	T::true( $cfg['toastUpd'] );
	T::true( $cfg['toastRem'] );
	$html = pc_render( $m + [ 'toast_update' => '', 'toast_remove' => '', 'toast_close' => 'yes', 'toast_update_text' => '{n} عدد در {cart}', 'toast_remove_icon_type' => 'none' ] );
	$cfg  = pc_cfg( $html );
	T::false( $cfg['toastUpd'] );
	T::false( $cfg['toastRem'] );
	T::contains( '<button type="button" class="tk-pc__toast-close" aria-label="بستن پیام">', $html );
	T::contains( 'data-updated="{n} عدد در &lt;a', $html );
	T::contains( 'tk-pc__toast-ico--removed is-empty"></span>', $html );

	$html = pc_render( $m + [ 'editor_state' => 'toast_updated', 'toast_update_text' => '{n} عدد در {cart}' ], true );
	T::contains( 'is-editor-toast', $html );
	T::contains( 'class="tk-pc__toast is-type-updated is-shown" role="status" aria-live="polite">', $html );
	T::contains( '>۳ عدد در <a class="tk-pc__toast-link"', $html );
	$html = pc_render( $m + [ 'editor_state' => 'toast_removed' ], true );
	T::contains( 'tk-pc__toast is-type-removed is-shown', $html );
	T::not_contains( 'is-in-cart', $html );
	$html = pc_render( $m + [ 'editor_state' => 'toast_error' ], true );
	T::contains( 'tk-pc__toast is-type-error is-error is-shown', $html );
	T::contains( 'این کالا دیگر موجود نیست.', $html );
	T::contains( '<path d="M20 11a8.1', pc_render( $m ), 'refresh design icon for updates' );
} );

test( 'product cart: nothing found → nothing on the site, sample in the editor', function () {
	T::eq( '', pc_render( [ 'product_source' => 'manual', 'product_id' => '99999' ] ) );
	$html = pc_render( [ 'product_source' => 'manual', 'product_id' => '99999' ], true );
	T::contains( 'tk-editor-notice', $html );
	T::contains( 'tk-price', $html );
	T::contains( '"product":0', html_entity_decode( $html ) );
} );

test( 'product cart: early escape script on the site only, no «&» (wptexturize-safe), excluded from optimisers; switch off = none', function () {
	pc_simple();
	$m = [ 'product_source' => 'manual', 'product_id' => '960' ];
	$js = \Tekto_Core\Widgets\Product_Cart\Product_Cart::escape_script();
	T::false( strpos( $js, '&' ) !== false, 'no ampersand' );
	T::contains( 'data-no-optimize="1" data-no-defer="1" data-cfasync="false" nowprocket', $js );
	T::contains( $js, pc_render( $m ) );
	T::true( pc_cfg( pc_render( $m ) )['escape'] );
	T::not_contains( 'nowprocket', pc_render( $m + [ 'bar_escape' => '' ] ) );
	T::not_contains( 'nowprocket', pc_render( $m, true ) );
} );
