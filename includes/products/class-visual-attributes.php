<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویژگی‌های رنگی/تصویری (سواچ) — روی سیستمِ خودِ ووکامرس.
 *
 * ووکامرس از ۱۰.۹ نوع ویژگی «wc-visual» دارد: رنگ یا تصویرِ هر مقدار در
 * متای ترم color / image، با رابط کامل در صفحهٔ مقدارها و ویرایش محصول.
 * ولی گزینهٔ انتخاب این نوع فقط با قالب بلوکی + یک ویژگی آزمایشی نشان داده
 * می‌شود؛ این‌جا همان گزینه برای همه باز می‌شود (بقیه را خود ووکامرس انجام
 * می‌دهد). ووکامرس قدیمی‌تر: همان فیلدها با همان متا، از این کلاس.
 *
 * پس دادهٔ رنگ‌ها استاندارد و قابل انتقال است (افزونهٔ دیگر یا خود ووکامرس).
 */
final class Visual_Attributes {

	public const TYPE = 'wc-visual';

	public static function hook(): void {
		add_filter( 'product_attributes_type_selector', [ self::class, 'types' ], 20 );
		if ( ! class_exists( '\Automattic\WooCommerce\Internal\ProductAttributes\VisualAttributeTermAdmin' ) && is_admin() ) {
			add_action( 'admin_init', [ self::class, 'legacy_fields' ] );
		}
	}

	/** نوع «رنگ / تصویر» در صفحهٔ ویرایش ویژگی */
	public static function types( $types ): array {
		$types = is_array( $types ) ? $types : [];
		if ( ! isset( $types[ self::TYPE ] ) ) {
			$types[ self::TYPE ] = __( 'رنگ / تصویر', 'tekto-core' );
		}

		return $types;
	}

	/** این طبقه‌بندی ویژگی رنگی/تصویری است؟ */
	public static function is_visual( string $taxonomy ): bool {
		static $map = null;
		if ( null === $map ) {
			$map = [];
			foreach ( function_exists( 'wc_get_attribute_taxonomies' ) ? (array) wc_get_attribute_taxonomies() : [] as $a ) {
				if ( isset( $a->attribute_type, $a->attribute_name ) && self::TYPE === $a->attribute_type ) {
					$map[ 'pa_' . $a->attribute_name ] = true;
				}
			}
		}

		return isset( $map[ $taxonomy ] );
	}

	/* ---------- ووکامرس پیش از ۱۰.۹: فیلد رنگ/تصویر با همان متای ووکامرس ---------- */

	public static function legacy_fields(): void {
		foreach ( (array) wc_get_attribute_taxonomies() as $a ) {
			$tax = 'pa_' . $a->attribute_name;
			if ( ! self::is_visual( $tax ) ) {
				continue;
			}
			add_action( $tax . '_add_form_fields', [ self::class, 'add_fields' ] );
			add_action( $tax . '_edit_form_fields', [ self::class, 'edit_fields' ] );
			add_filter( "manage_edit-{$tax}_columns", static function ( $cols ) {
				return [ 'tk_swatch' => '' ] + (array) $cols;
			} );
			add_filter( "manage_{$tax}_custom_column", static function ( $out, $col, $term_id ) {
				if ( 'tk_swatch' !== $col ) {
					return $out;
				}
				$color = sanitize_hex_color( (string) get_term_meta( (int) $term_id, 'color', true ) );
				return $color ? '<span style="display:inline-block;width:22px;height:22px;border-radius:6px;background:' . esc_attr( $color ) . ';box-shadow:inset 0 0 0 1px rgba(0,0,0,.12)"></span>' : $out;
			}, 10, 3 );
		}
		add_action( 'created_term', [ self::class, 'save' ], 10, 3 );
		add_action( 'edit_term', [ self::class, 'save' ], 10, 3 );
		add_action( 'admin_enqueue_scripts', static function () {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( $screen && isset( $screen->taxonomy ) && self::is_visual( (string) $screen->taxonomy ) ) {
				wp_enqueue_style( 'wp-color-picker' );
				wp_enqueue_script( 'wp-color-picker' );
				wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".tk-swatch-color").wpColorPicker();});' );
			}
		} );
	}

	public static function add_fields( $taxonomy ): void {
		wp_nonce_field( 'tk_swatch', 'tk_swatch_nonce' );
		echo '<div class="form-field"><label for="tk-swatch-color">' . esc_html__( 'رنگ', 'tekto-core' ) . '</label><input type="text" class="tk-swatch-color" id="tk-swatch-color" name="tk_swatch_color" value=""><p>' . esc_html__( 'رنگی که در انتخابگر گونهٔ محصول نمایش داده می‌شود.', 'tekto-core' ) . '</p></div>';
	}

	public static function edit_fields( $term ): void {
		$color = sanitize_hex_color( (string) get_term_meta( (int) $term->term_id, 'color', true ) );
		wp_nonce_field( 'tk_swatch', 'tk_swatch_nonce' );
		echo '<tr class="form-field"><th scope="row"><label for="tk-swatch-color">' . esc_html__( 'رنگ', 'tekto-core' ) . '</label></th><td><input type="text" class="tk-swatch-color" id="tk-swatch-color" name="tk_swatch_color" value="' . esc_attr( (string) $color ) . '"><p class="description">' . esc_html__( 'رنگی که در انتخابگر گونهٔ محصول نمایش داده می‌شود.', 'tekto-core' ) . '</p></td></tr>';
	}

	public static function save( $term_id, $tt_id = 0, $taxonomy = '' ): void {
		if ( ! isset( $_POST['tk_swatch_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['tk_swatch_nonce'] ) ), 'tk_swatch' ) || ! self::is_visual( (string) $taxonomy ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		$color = sanitize_hex_color( isset( $_POST['tk_swatch_color'] ) ? sanitize_text_field( wp_unslash( $_POST['tk_swatch_color'] ) ) : '' );
		if ( $color ) {
			update_term_meta( (int) $term_id, 'color', $color );
		} else {
			delete_term_meta( (int) $term_id, 'color' );
		}
	}
}
