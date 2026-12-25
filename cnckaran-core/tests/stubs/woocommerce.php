<?php
// phpcs:ignoreFile

/**
 * شبیه‌ساز کمینهٔ محصول ووکامرس. فقط متدهایی که کد صدا می‌زند.
 */
class WC_Product {
	public $id;
	public $type      = 'simple';
	public $price     = '';
	public $regular   = '';
	public $sale      = '';
	public $in_stock  = true;
	public $visible   = true;
	public $purchasable = true;
	public $children  = [];
	/** محصول متغیر: [ 'pa_color' => [ 'red', 'blue' ] ]؛ گونه: [ 'pa_color' => 'red' ] */
	public $attrs     = [];
	public $defaults  = [];
	public $name      = '';
	public $stock_qty = null;
	public $max_qty   = -1;
	public $image_id  = 0;
	public $backorders = false;
	public $gallery   = [];

	public function __construct( int $id, array $props = [] ) {
		$this->id = $id;
		foreach ( $props as $k => $v ) {
			$this->$k = $v;
		}
		$GLOBALS['wc_products'][ $id ] = $this;
	}

	public $url       = '';
	public function get_id() { return $this->id; }
	public function get_product_url() { return $this->url; }
	public function single_add_to_cart_text() { return 'external' === $this->type ? 'خرید از فروشگاه' : 'افزودن به سبد خرید'; }
	public function is_type( $type ) { return $this->type === $type; }
	public function get_price() { return $this->price; }
	public function get_regular_price() { return $this->regular; }
	public function get_sale_price() { return $this->sale; }
	public function is_on_sale() { return '' !== $this->sale && (float) $this->sale < (float) $this->regular; }
	public function is_in_stock() { return $this->in_stock; }
	public function is_purchasable() { return $this->purchasable; }
	public function exists() { return true; }
	public function get_children() { return $this->children; }
	public function variation_is_visible() { return $this->visible; }
	public $sku = '';
	public $status = 'publish';
	public $parent = 0;
	public $sale_to = null;     // ثانیهٔ یونیکس پایان فروش ویژه
	public $is_visible = true;
	public function get_parent_id() { return $this->parent; }
	public function get_status() { return $this->status; }
	public function is_visible() { return $this->is_visible; }
	public $sale_from = null;
	public function get_date_on_sale_from( $context = 'view' ) { return null === $this->sale_from ? null : ( new DateTime() )->setTimestamp( $this->sale_from ); }
	public function get_date_on_sale_to( $context = 'view' ) { return null === $this->sale_to ? null : ( new DateTime() )->setTimestamp( $this->sale_to ); }
	public $average_rating = 0;
	public $review_count = 0;
	public function get_average_rating() { return $this->average_rating; }
	public function get_review_count() { return $this->review_count; }
	public function get_type() { return $this->type; }
	public function get_sku() { return $this->sku; }
	public function get_permalink() { return 'https://shop.test/product/' . $this->id; }
	public function add_to_cart_url() { return 'simple' === $this->type ? '?add-to-cart=' . $this->id : $this->get_permalink(); }
	public function add_to_cart_text() { return 'simple' === $this->type ? 'افزودن به سبد' : 'انتخاب گزینه‌ها'; }
	public function add_to_cart_description() { return 'افزودن «محصول ' . $this->id . '» به سبد'; }
	public function get_variation_attributes() { return $this->attrs; }
	public function get_attributes() { return $this->attrs; }
	public function get_default_attributes() { return $this->defaults; }
	public function get_name() { return '' !== $this->name ? $this->name : 'محصول ' . $this->id; }
	public function get_stock_quantity() { return $this->stock_qty; }
	public function get_max_purchase_quantity() { return $this->max_qty; }
	public function get_min_purchase_quantity() { return 1; }
	public function get_image_id() { return $this->image_id; }
	public function get_gallery_image_ids() { return $this->gallery; }
	public function backorders_allowed() { return $this->backorders; }
	public function supports( $feature ) { return 'ajax_add_to_cart' === $feature && 'simple' === $this->type; }

	/** همان رفتار ووکامرس: کمینه/بیشینه روی گزینه‌های قابل‌نمایش، با مالیات */
	public function get_variation_price( $which = 'min', $for_display = false ) {
		$prices = [];
		foreach ( $this->children as $id ) {
			$v = wc_get_product( $id );
			if ( $v && $v->visible && $v->purchasable && '' !== $v->price ) {
				$prices[] = (float) ( $for_display ? wc_get_price_to_display( $v, [ 'price' => $v->price ] ) : $v->price );
			}
		}
		if ( ! $prices ) {
			return '';
		}
		return 'min' === $which ? min( $prices ) : max( $prices );
	}
}

function wc_get_product_ids_on_sale() { return $GLOBALS['wc_on_sale'] ?? []; }

function wc_get_product( $id ) {
	return $GLOBALS['wc_products'][ (int) $id ] ?? false;
}

function wc_get_price_to_display( $product, $args = [] ) {
	return (float) ( $args['price'] ?? $product->get_price() ) * ( 1 + $GLOBALS['wc_tax_rate'] );
}

function wc_get_price_decimals() { return $GLOBALS['wc_settings']['decimals']; }
function wc_get_price_decimal_separator() { return $GLOBALS['wc_settings']['decimal_sep']; }
function wc_get_price_thousand_separator() { return $GLOBALS['wc_settings']['thousand_sep']; }
function get_woocommerce_currency_symbol( $code = '' ) { return $GLOBALS['wc_settings']['symbol']; }
function get_woocommerce_currency() { return $GLOBALS['wc_settings']['code'] ?? 'IRT'; }
function wc_price( $n ) { return number_format( (float) $n ) . ' ' . $GLOBALS['wc_settings']['symbol']; }

/* ---------- جت‌انجین ---------- */


function jet_engine() {
	static $engine = null;
	if ( null === $engine ) {
		$engine = new class() {
			public $listings;
			public function get_version() { return $GLOBALS['jet_version'] ?? '3.7.0'; }
			public function __construct() {
				$this->listings = new class() {
					public $data;
					public function __construct() {
						$this->data = new class() {
							public function get_current_object() { return $GLOBALS['jet_current']; }
							public function set_current_object( $o ) { $GLOBALS['jet_stack'][] = $GLOBALS['jet_current']; $GLOBALS['jet_current'] = $o; }
							public function reset_current_object() { $GLOBALS['jet_current'] = array_pop( $GLOBALS['jet_stack'] ); }
						};
					}
				};
			}
		};
	}
	return $engine;
}

function wc_attribute_label( $name, $product = null ) { return $GLOBALS['wc_attr_labels'][ $name ] ?? $name; }
function taxonomy_is_product_attribute( $tax ) { return 0 === strpos( (string) $tax, 'pa_' ); }
function wp_get_attachment_image_src( $id, $size = 'thumbnail' ) { return $id ? [ 'https://shop.test/img-' . $id . '-' . $size . '.jpg', 800, 800 ] : false; }
function wp_get_attachment_image_srcset( $id, $size = 'medium' ) { return $id ? 'https://shop.test/img-' . $id . '-medium.jpg 300w' : false; }
function wc_placeholder_img_src( $size = 'woocommerce_thumbnail' ) { return 'https://shop.test/placeholder.png'; }

class WC_Product_Attribute {
	public $name; public $options = []; public $visible = true; public $variation = false; public $taxonomy = false;
	public function __construct( array $p = [] ) { foreach ( $p as $k => $v ) { $this->$k = $v; } }
	public function get_name() { return $this->name; }
	public function get_options() { return $this->options; }
	public function get_visible() { return $this->visible; }
	public function get_variation() { return $this->variation; }
	public function is_taxonomy() { return $this->taxonomy; }
}
function wc_get_product_terms( $id, $tax, $args = [] ) { $t = get_the_terms( (int) $id, $tax ); return $t ?: []; }
function wc_format_weight( $w ) { return $w . ' kg'; }
function wc_format_dimensions( $d ) { return implode( ' × ', array_filter( (array) $d ) ) . ' cm'; }
function wc_get_attribute_taxonomies() { return []; }

function WC() {
	static $wc = null;
	if ( null === $wc ) {
		$wc = new class() {
			public $cart;
			public function __construct() {
				$this->cart = new class() {
					public function get_cart() { return $GLOBALS['wc_cart'] ?? []; }
				};
			}
			public function checkout() {
				return new class() {
					public function get_checkout_fields( $group = '' ) { $f = $GLOBALS['wc_checkout_fields'] ?? []; return '' === $group ? $f : ( $f[ $group ] ?? [] ); }
					public function get_value( $k ) { return $GLOBALS['wc_checkout_values'][ $k ] ?? ''; }
				};
			}
		};
	}
	return $wc;
}
function wc_get_cart_url() { return 'https://shop.test/cart/'; }
function wc_get_checkout_url() { return 'https://shop.test/checkout/'; }
