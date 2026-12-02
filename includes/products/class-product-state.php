<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * دادهٔ مشترک ویجت‌های صفحهٔ محصول (ویژگی‌های متغیر، افزودن به سبد، قیمت،
 * تایمر تخفیف، تصویر…): یک JSON برای هر محصول در صفحه، که
 * assets/js/product-state.js از آن «وضعیت محصول» را می‌سازد و همهٔ
 * ویجت‌ها از همان یک وضعیت می‌خوانند و به آن می‌نویسند — پس همیشه با هم
 * هماهنگ‌اند.
 *
 * هر ویجتی که به محصول وابسته است Product_State::script() را کنار
 * مارکاپش چاپ می‌کند؛ در هر درخواست فقط بار اول چیزی چاپ می‌شود.
 *
 * داده کش می‌شود و با هر تغییر محصول/گونه یا اجرای فروش زمان‌بندی‌شده
 * باطل می‌شود؛ هیچ‌وقت از پایان تخفیف بیشتر عمر نمی‌کند.
 */
final class Product_State {

	private const VERSION = 'tekto_core_product_state_v';

	/** @var array<int,bool> محصول‌هایی که دادهٔ‌شان در این درخواست چاپ شده */
	private static $printed = [];

	public static function hook(): void {
		foreach ( [ 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_new_product_variation', 'woocommerce_delete_product', 'woocommerce_trash_product', 'woocommerce_scheduled_sales', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock' ] as $hook ) {
			add_action( $hook, [ self::class, 'flush' ] );
		}
		// رنگ/تصویر مقدارها، نام مقدارها و نوع ویژگی
		foreach ( [ 'edited_term', 'woocommerce_attribute_updated', 'woocommerce_attribute_added', 'woocommerce_attribute_deleted' ] as $hook ) {
			add_action( $hook, [ self::class, 'flush' ] );
		}
		foreach ( [ 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ] as $hook ) {
			add_action( $hook, static function ( $mid, $term_id, $key ) {
				if ( in_array( $key, [ 'color', 'image', 'tk_swatch_color', 'tk_swatch_image' ], true ) ) {
					self::flush();
				}
			}, 10, 3 );
		}
	}

	/**
	 * این محصول، محصولِ همین صفحه است؟ (صفحهٔ محصول یا ویرایشگر قالب آن) —
	 * داده فقط آن‌جا چاپ می‌شود، نه برای هر کارت یک فهرست.
	 */
	public static function is_page_product( int $id, bool $editing = false ): bool {
		if ( $editing ) {
			return true;
		}
		$queried = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;

		return $id > 0 && $queried === $id && ( ! function_exists( 'is_product' ) || is_product() );
	}

	public static function flush(): void {
		update_option( self::VERSION, (string) microtime( true ), false );
	}

	public static function reset(): void {
		self::$printed = [];
	}

	/**
	 * <script type="application/json"> دادهٔ محصول؛ بار دوم در همین درخواست ''.
	 *
	 * @param \WC_Product $product
	 */
	public static function script( $product ): string {
		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return '';
		}
		$id = (int) $product->get_id();
		if ( isset( self::$printed[ $id ] ) ) {
			return '';
		}
		self::$printed[ $id ] = true;
		$json = wp_json_encode( self::data( $product ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );

		return '<script type="application/json" class="tk-product-data" data-product="' . $id . '">' . $json . '</script>';
	}

	/**
	 * @param \WC_Product $product
	 * @return array
	 */
	public static function data( $product, ?int $now = null ): array {
		$now = $now ?? time();
		$key = 'tk_ps_' . (int) $product->get_id() . '_' . md5( (string) get_option( self::VERSION, '0' ) );
		$hit = get_transient( $key );
		if ( is_array( $hit ) && ( empty( $hit['expires'] ) || $hit['expires'] > $now ) ) {
			return $hit;
		}

		$data = self::build( $product, $now );
		// کش هرگز از نزدیک‌ترین پایان تخفیف (و حداکثر ۱۲ ساعت) بیشتر عمر نکند
		$ends = array_filter( array_merge( [ $data['base']['sale_end'] ], array_column( $data['variations'], 'sale_end' ) ) );
		$data['expires'] = $ends ? min( $ends ) : 0;
		$ttl = $ends ? max( 60, min( 12 * HOUR_IN_SECONDS, min( $ends ) - $now ) ) : 12 * HOUR_IN_SECONDS;
		set_transient( $key, $data, $ttl );

		return $data;
	}

	/**
	 * @param \WC_Product $product
	 */
	private static function build( $product, int $now ): array {
		$variable = $product->is_type( 'variable' );
		$data     = [
			'id'         => (int) $product->get_id(),
			'type'       => (string) $product->get_type(),
			'name'       => (string) $product->get_name(),
			'base'       => self::offer( $product, $now ),
			'attributes' => [],
			'defaults'   => (object) [],
			'variations' => [],
		];
		if ( ! $variable ) {
			return $data;
		}

		$defaults = [];
		foreach ( (array) $product->get_default_attributes() as $name => $value ) {
			if ( '' !== (string) $value ) {
				$defaults[ self::field( (string) $name ) ] = (string) $value;
			}
		}
		$data['defaults'] = (object) $defaults;

		foreach ( (array) $product->get_variation_attributes() as $name => $options ) {
			$data['attributes'][] = self::attribute( (string) $name, (array) $options, $product );
		}

		foreach ( (array) $product->get_children() as $child_id ) {
			$v = wc_get_product( $child_id );
			if ( ! $v || ! $v->exists() || ( method_exists( $v, 'variation_is_visible' ) && ! $v->variation_is_visible() ) ) {
				continue;
			}
			$attrs = [];
			foreach ( (array) $v->get_attributes() as $name => $value ) {
				$attrs[ self::field( (string) $name ) ] = (string) $value; // '' = «هر کدام»
			}
			$data['variations'][] = [ 'id' => (int) $v->get_id(), 'attributes' => (object) $attrs ] + self::offer( $v, $now );
		}
		// پایان تخفیف پیش از انتخاب گونه: زودترین و دیرترین پایانِ تخفیف گونه‌ها
		$sales = array_values( array_filter( $data['variations'], static function ( $v ) {
			return null !== $v['sale_end'];
		} ) );
		if ( $sales ) {
			usort( $sales, static function ( $a, $b ) {
				return $a['sale_end'] <=> $b['sale_end'];
			} );
			$data['base']['sale_end']       = $sales[0]['sale_end'];
			$data['base']['sale_start']     = $sales[0]['sale_start'];
			$data['base']['sale_end_max']   = $sales[ count( $sales ) - 1 ]['sale_end'];
			$data['base']['sale_start_max'] = $sales[ count( $sales ) - 1 ]['sale_start'];
		}

		// قیمت پایه: بازهٔ گونه‌ها
		$prices = array_values( array_filter( array_column( $data['variations'], 'price' ), 'is_numeric' ) );
		if ( $prices ) {
			$data['base']['price']     = min( $prices );
			$data['base']['price_max'] = max( $prices );
		}

		return $data;
	}

	/** ویژگی متغیر: نام فیلد فرم، برچسب، گزینه‌ها (برچسب، نمونهٔ رنگ/تصویر) */
	private static function attribute( string $name, array $options, $product ): array {
		$tax = function_exists( 'taxonomy_is_product_attribute' ) && taxonomy_is_product_attribute( $name );
		$out = [];
		foreach ( $options as $value ) {
			$value = (string) $value;
			$label = $value;
			$swatch = [];
			if ( $tax ) {
				$term = get_term_by( 'slug', $value, $name );
				if ( $term && ! is_wp_error( $term ) ) {
					$label  = (string) $term->name;
					$swatch = self::swatch( (int) $term->term_id );
				}
			}
			$out[] = [ 'value' => $value, 'label' => $label ] + $swatch;
		}

		$visual = $tax && Visual_Attributes::is_visual( $name );
		foreach ( $out as $o ) {
			$visual = $visual || isset( $o['color'] ) || isset( $o['image'] );
		}

		return [
			'name'     => self::field( $name ),
			'taxonomy' => $tax ? $name : '',
			'visual'   => $visual,
			'label'    => (string) wc_attribute_label( $name, $product ),
			'options'  => $out,
		];
	}

	/**
	 * نمونهٔ رنگ/تصویر گزینه از متای ترم (فیلدهای تکتو، یا افزونه‌های رایج
	 * swatch)؛ با فیلتر tekto/product/swatch قابل تغییر.
	 */
	private static function swatch( int $term_id ): array {
		$color = '';
		foreach ( [ 'tk_swatch_color', 'color', 'product_attribute_color', 'pa_color', 'cfvsw_color' ] as $key ) {
			$v = (string) get_term_meta( $term_id, $key, true );
			if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $v ) ) {
				$color = $v;
				break;
			}
		}
		$image = 0;
		foreach ( [ 'tk_swatch_image', 'image', 'product_attribute_image', 'cfvsw_image' ] as $key ) {
			$v = absint( get_term_meta( $term_id, $key, true ) );
			if ( $v ) {
				$image = $v;
				break;
			}
		}
		$out = [];
		if ( '' !== $color ) {
			$out['color'] = $color;
		}
		if ( $image && ( $src = wp_get_attachment_image_src( $image, 'thumbnail' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$out['image'] = (string) $src[0];
		}

		return (array) apply_filters( 'tekto/product/swatch', $out, $term_id );
	}

	/** قیمت (نمایشی، با مالیات طبق تنظیمات)، موجودی، تصویر و پایان تخفیف یک محصول/گونه */
	private static function offer( $p, int $now ): array {
		$price   = (string) $p->get_price();
		$regular = (string) $p->get_regular_price();
		$display = static function ( string $v ) use ( $p ) {
			return '' === $v ? null : (float) wc_get_price_to_display( $p, [ 'price' => $v ] );
		};
		$end   = null;
		$start = null;
		if ( $p->is_on_sale() && ( $to = $p->get_date_on_sale_to() ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$end = $to->getTimestamp() > $now ? $to->getTimestamp() : null;
			$from  = method_exists( $p, 'get_date_on_sale_from' ) ? $p->get_date_on_sale_from() : null;
			$start = $end && $from ? $from->getTimestamp() : null;
		}
		$image = null;
		$img   = (int) $p->get_image_id();
		if ( $img && ( $src = wp_get_attachment_image_src( $img, 'woocommerce_single' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$full  = wp_get_attachment_image_src( $img, 'full' );
			$thumb = wp_get_attachment_image_src( $img, 'woocommerce_gallery_thumbnail' );
			$image = [
				'id'     => $img,
				'src'    => (string) $src[0],
				'srcset' => (string) wp_get_attachment_image_srcset( $img, 'woocommerce_single' ),
				'full'   => $full ? (string) $full[0] : (string) $src[0],
				'thumb'  => $thumb ? (string) $thumb[0] : (string) $src[0],
			];
		}
		$max = (int) $p->get_max_purchase_quantity();

		return [
			'price'       => $display( $price ),
			'regular'     => $display( '' !== $regular ? $regular : $price ),
			'sale_end'    => $end,
			'sale_start'  => $start,
			'in_stock'    => (bool) $p->is_in_stock(),
			'purchasable' => (bool) $p->is_purchasable(),
			'stock'       => null === $p->get_stock_quantity() ? null : (int) $p->get_stock_quantity(),
			'backorders'  => (bool) $p->backorders_allowed(),
			'min'         => max( 1, (int) $p->get_min_purchase_quantity() ),
			'max'         => $max > 0 ? $max : null,
			'sku'         => (string) $p->get_sku(),
			'image'       => $image,
		];
	}

	/** نام فیلد فرم ووکامرس: attribute_pa_color */
	public static function field( string $name ): string {
		$name = 0 === strpos( $name, 'attribute_' ) ? substr( $name, 10 ) : $name;

		return 'attribute_' . sanitize_title( $name );
	}
}
