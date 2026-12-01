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

	public function __construct( int $id, array $props = [] ) {
		$this->id = $id;
		foreach ( $props as $k => $v ) {
			$this->$k = $v;
		}
		$GLOBALS['wc_products'][ $id ] = $this;
	}

	public function get_id() { return $this->id; }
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

function wc_get_price_to_display( $product, $args ) {
	return (float) $args['price'] * ( 1 + $GLOBALS['wc_tax_rate'] );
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
