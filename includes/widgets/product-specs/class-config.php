<?php
namespace Tekto_Core\Widgets\Product_Specs;

use Tekto_Core\Products\Product_State;
use Tekto_Core\Widgets\Product_Filter\Config as Filter_Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات «مشخصات فنی» و ساختن ردیف‌ها از ویژگی‌های محصول.
 */
final class Config {

	public $product_id = 0;
	public $brand = true;
	public $attributes = true;
	public $only_visible = true;
	public $variation_attrs = true;
	public $sku = false;
	public $weight = false;
	public $dimensions = false;
	/** @var string[] نام طبقه‌بندی ویژگی‌هایی که نمایش داده نشوند */
	public $exclude = [];
	/** @var array<int,array{label:string,value:string}> */
	public $custom = [];
	/** @var string before | after */
	public $custom_at = 'after';
	public $links = false;
	public $glue = '، ';
	public $limit = 0;
	public $more_text = '';
	public $less_text = '';
	public $brand_label = '';
	public $sku_label = '';

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->product_id      = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
		$c->brand           = $on( 'show_brand', true );
		$c->attributes      = $on( 'show_attributes', true );
		$c->only_visible    = $on( 'only_visible', true );
		$c->variation_attrs = $on( 'variation_attrs', true );
		$c->sku             = $on( 'show_sku', false );
		$c->weight          = $on( 'show_weight', false );
		$c->dimensions      = $on( 'show_dimensions', false );
		$c->exclude         = array_values( array_filter( array_map( 'sanitize_key', (array) ( $s['exclude'] ?? [] ) ) ) );
		$c->custom_at       = 'before' === ( $s['custom_at'] ?? '' ) ? 'before' : 'after';
		$c->links           = $on( 'links', false );
		$c->glue            = isset( $s['glue'] ) && is_scalar( $s['glue'] ) && '' !== (string) $s['glue'] ? (string) $s['glue'] : '، ';
		$c->limit           = max( 0, min( 50, (int) ( $s['limit'] ?? 0 ) ) );
		$c->more_text       = $text( 'more_text', __( 'مشاهده همه مشخصات', 'tekto-core' ) );
		$c->less_text       = $text( 'less_text', __( 'بستن', 'tekto-core' ) );
		$c->brand_label     = $text( 'brand_label', __( 'برند', 'tekto-core' ) );
		$c->sku_label       = $text( 'sku_label', __( 'کد محصول', 'tekto-core' ) );
		foreach ( (array) ( $s['custom_rows'] ?? [] ) as $row ) {
			$label = is_array( $row ) && is_scalar( $row['label'] ?? null ) ? trim( (string) $row['label'] ) : '';
			$value = is_array( $row ) && is_scalar( $row['value'] ?? null ) ? trim( (string) $row['value'] ) : '';
			if ( '' !== $label && '' !== $value ) {
				$c->custom[] = [ 'label' => $label, 'value' => $value ];
			}
		}

		return $c;
	}

	/**
	 * ردیف‌ها: برند، ویژگی‌ها (به ترتیب خودِ محصول)، کد، وزن، ابعاد، سفارشی.
	 *
	 * @param \WC_Product $product
	 * @return array<int,array{key:string,label:string,value:string,attr?:string,options?:array,html?:bool}>
	 */
	public function rows( $product ): array {
		$rows = [];
		$tax_brand = Filter_Config::brand_taxonomy();

		if ( $this->brand && '' !== $tax_brand ) {
			$terms = get_the_terms( $product->get_id(), $tax_brand );
			if ( is_array( $terms ) && $terms ) {
				$rows[] = [ 'key' => 'brand', 'label' => $this->brand_label, 'value' => $this->terms( $terms ), 'html' => $this->links ];
			}
		}

		if ( $this->attributes ) {
			foreach ( (array) $product->get_attributes() as $name => $attr ) {
				$row = $this->attribute( $product, (string) $name, $attr );
				if ( $row ) {
					$rows[] = $row;
				}
			}
		}

		if ( $this->sku && '' !== (string) $product->get_sku() ) {
			$rows[] = [ 'key' => 'sku', 'label' => $this->sku_label, 'value' => esc_html( (string) $product->get_sku() ), 'html' => true, 'live' => 'sku' ];
		}
		if ( $this->weight && method_exists( $product, 'has_weight' ) && $product->has_weight() ) {
			$rows[] = [ 'key' => 'weight', 'label' => __( 'وزن', 'tekto-core' ), 'value' => esc_html( wc_format_weight( $product->get_weight() ) ), 'html' => true ];
		}
		if ( $this->dimensions && method_exists( $product, 'has_dimensions' ) && $product->has_dimensions() ) {
			$rows[] = [ 'key' => 'dimensions', 'label' => __( 'ابعاد', 'tekto-core' ), 'value' => esc_html( wc_format_dimensions( $product->get_dimensions( false ) ) ), 'html' => true ];
		}

		$custom = array_map( static function ( $r ) {
			return [ 'key' => 'custom', 'label' => $r['label'], 'value' => esc_html( $r['value'] ), 'html' => true ];
		}, $this->custom );

		return 'before' === $this->custom_at ? array_merge( $custom, $rows ) : array_merge( $rows, $custom );
	}

	/** یک ویژگی محصول (WC_Product_Attribute یا آرایهٔ گزینه‌ها) */
	private function attribute( $product, string $name, $attr ): ?array {
		$is_obj    = is_object( $attr ) && method_exists( $attr, 'get_options' );
		$name      = $is_obj && method_exists( $attr, 'get_name' ) ? (string) $attr->get_name() : $name;
		$visible   = $is_obj && method_exists( $attr, 'get_visible' ) ? (bool) $attr->get_visible() : true;
		$variation = $is_obj && method_exists( $attr, 'get_variation' ) ? (bool) $attr->get_variation() : false;
		$taxonomy  = $is_obj && method_exists( $attr, 'is_taxonomy' ) ? (bool) $attr->is_taxonomy() : taxonomy_is_product_attribute( $name );

		if ( in_array( sanitize_key( $name ), $this->exclude, true ) || ( $this->only_visible && ! $visible && ! $variation ) || ( $variation && ! $this->variation_attrs ) ) {
			return null;
		}
		if ( $name === Filter_Config::brand_taxonomy() && $this->brand ) {
			return null; // همان ردیف «برند»
		}

		$options = []; // مقدار فرم (slug) => برچسب
		$value   = '';
		if ( $taxonomy ) {
			$terms = wc_get_product_terms( $product->get_id(), $name, [ 'fields' => 'all' ] );
			if ( ! $terms ) {
				return null;
			}
			foreach ( $terms as $t ) {
				$options[ (string) $t->slug ] = (string) $t->name;
			}
			$value = $this->terms( $terms );
		} else {
			$list = $is_obj ? (array) $attr->get_options() : (array) $attr;
			$list = array_values( array_filter( array_map( 'trim', array_map( 'strval', $list ) ), 'strlen' ) );
			if ( ! $list ) {
				return null;
			}
			foreach ( $list as $o ) {
				$options[ $o ] = $o;
			}
			$value = esc_html( implode( $this->glue, $list ) );
		}

		$row = [ 'key' => 'attr', 'name' => sanitize_key( $name ), 'label' => (string) wc_attribute_label( $name, $product ), 'value' => $value, 'html' => true ];
		if ( $variation ) {
			// گونه‌ساز: با انتخاب گونه، فقط مقدار انتخاب‌شده (وضعیت مشترک محصول)
			$row['attr']    = Product_State::field( $name );
			$row['options'] = $options;
		}

		return $row;
	}

	/** نام ترم‌ها، با لینک بایگانی (اختیاری)؛ HTML امن */
	private function terms( array $terms ): string {
		$out = [];
		foreach ( $terms as $t ) {
			$name = esc_html( (string) $t->name );
			if ( $this->links ) {
				$link = get_term_link( $t );
				$out[] = is_string( $link ) ? '<a class="tk-sp__link" href="' . esc_url( $link ) . '">' . $name . '</a>' : $name;
			} else {
				$out[] = $name;
			}
		}

		return implode( esc_html( $this->glue ), $out );
	}
}
