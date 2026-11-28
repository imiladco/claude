<?php
namespace Tekto_Core\Widgets\Button;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * «دکمه چه کار می‌کند؟» — تگ، ویژگی‌ها، متن و وضعیت، بی‌خبر از المنتور.
 *
 * حالت افزودن به سبد دقیقاً همان قراردادی را رعایت می‌کند که
 * add-to-cart.js ووکامرس انتظار دارد (کلاس ajax_add_to_cart و
 * data-product_id/quantity)، پس سبد خرید کناری، شمارندهٔ هدر و هر
 * افزونه‌ای که به رویداد added_to_cart گوش می‌دهد، بدون کار اضافه کار می‌کند.
 */
final class Action {

	/** @var string a | button | span */
	public $tag = 'button';

	/** @var array<string,string> */
	public $attrs = [];

	/** @var string[] */
	public $classes = [];

	/** @var string */
	public $text = '';

	/** @var bool */
	public $disabled = false;

	/** @var bool به اسکریپت add-to-cart ووکامرس نیاز دارد */
	public $needs_cart_script = false;

	/**
	 * @param array<string,string> $link_attrs ویژگی‌های لینک (href، target، rel…) که المنتور ساخته
	 * @param \WC_Product|null     $product    فقط در حالت افزودن به سبد
	 * @return self|null null یعنی دکمه نمایش داده نشود
	 */
	public static function build( Config $c, array $link_attrs, $product = null ): ?self {
		if ( Config::ACTION_CART === $c->action && $product instanceof \WC_Product ) {
			return self::cart( $c, $product );
		}

		return self::link( $c, $link_attrs );
	}

	private static function link( Config $c, array $link_attrs ): self {
		$a       = new self();
		$a->text = $c->text;

		if ( '' !== ( $link_attrs['href'] ?? '' ) ) {
			$a->tag   = 'a';
			$a->attrs = $link_attrs;
		} else {
			// بدون لینک، <button> معنای درست دارد و با کیبورد هم فعال می‌شود
			$a->attrs = [ 'type' => 'button' ];
		}

		return $a;
	}

	private static function cart( Config $c, \WC_Product $product ): ?self {
		$a       = new self();
		$a->text = $c->text;

		if ( ! $product->is_in_stock() ) {
			if ( Config::OOS_HIDE === $c->oos_mode ) {
				return null;
			}

			if ( '' !== $c->oos_text ) {
				$a->text = $c->oos_text;
			}
			$a->classes[] = 'tk-button--out-of-stock';

			if ( Config::OOS_DISABLED === $c->oos_mode ) {
				$a->tag       = 'span';
				$a->disabled  = true;
				$a->attrs     = [ 'aria-disabled' => 'true' ];
				$a->classes[] = 'is-disabled';
				return $a;
			}

			$a->tag   = 'a';
			$a->attrs = [ 'href' => (string) $product->get_permalink() ];
			return $a;
		}

		if ( $c->woo_text ) {
			$a->text = (string) $product->add_to_cart_text();
		}

		$a->tag       = 'a';
		$a->attrs     = [
			'href' => (string) $product->add_to_cart_url(),
			'rel'  => 'nofollow',
		];
		$a->classes[] = 'product_type_' . $product->get_type();

		$description = method_exists( $product, 'add_to_cart_description' ) ? (string) $product->add_to_cart_description() : '';
		if ( '' !== $description ) {
			$a->attrs['aria-label'] = $description;
		}

		// فقط محصول ساده‌ای که بدون انتخاب گزینه خریدنی است ایجکسی اضافه
		// می‌شود؛ متغیر و گروهی به صفحهٔ محصول می‌روند (add_to_cart_url همین را می‌دهد)
		if ( $product->is_purchasable() && $product->supports( 'ajax_add_to_cart' ) ) {
			$a->classes[]                 = 'add_to_cart_button';
			$a->attrs['data-product_id']  = (string) $product->get_id();
			$a->attrs['data-product_sku'] = (string) $product->get_sku();
			$a->attrs['data-quantity']    = (string) $c->quantity;

			if ( 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) ) {
				$a->classes[]         = 'ajax_add_to_cart';
				$a->needs_cart_script = true;
			}
		}

		return $a;
	}
}
