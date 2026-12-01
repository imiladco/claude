<?php
namespace Tekto_Core\Suggest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کادر «محصول پیشنهادی» در ویرایش نوشته: جست‌وجوی محصول (همان کنترل
 * ووکامرس) و نمایش نتیجهٔ تشخیص خودکار از عنوان.
 *
 * جست‌وجو اکشن خودش را دارد تا نویسنده‌ای که اجازهٔ ویرایش محصول ندارد هم
 * بتواند انتخاب کند (اکشن ووکامرس edit_products می‌خواهد).
 */
final class Meta_Box {

	private const NONCE = 'tk_suggest_box';
	private const AJAX  = 'tekto_suggest_search';

	public static function hook(): void {
		add_action( 'add_meta_boxes', [ self::class, 'add' ] );
		add_action( 'save_post', [ self::class, 'save' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ self::class, 'assets' ] );
		add_action( 'wp_ajax_' . self::AJAX, [ self::class, 'search' ] );
	}

	/** @return string[] */
	public static function post_types(): array {
		return (array) apply_filters( 'tekto_core/suggest/post_types', [ 'post' ] );
	}

	public static function add(): void {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}
		foreach ( self::post_types() as $type ) {
			add_meta_box( 'tekto-suggest', __( 'محصول پیشنهادی', 'tekto-core' ), [ self::class, 'render' ], $type, 'side', 'default' );
		}
	}

	public static function assets( $hook ): void {
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || ! function_exists( 'get_current_screen' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, self::post_types(), true ) ) {
			return;
		}
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
	}

	public static function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE );
		$ids = Finder::manual_ids( $post->ID );

		echo '<p style="margin-top:0">' . esc_html__( 'یکی یا چند محصول؛ هر بار یکی از موجودها به‌صورت تصادفی. خالی = تشخیص خودکار از عنوان.', 'tekto-core' ) . '</p>';
		echo '<select class="wc-product-search" multiple="multiple" style="width:100%" name="tk_suggest_products[]" data-placeholder="' . esc_attr__( 'جست‌وجوی نام یا شناسهٔ محصول…', 'tekto-core' ) . '" data-action="' . esc_attr( self::AJAX ) . '" data-minimum_input_length="2">';
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				echo '<option value="' . (int) $id . '" selected="selected">' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>';
			}
		}
		echo '</select>';

		$auto = get_post_meta( $post->ID, Finder::META_AUTO, true );
		echo '<div style="margin-top:12px;padding-top:10px;border-top:1px solid #dcdcde">';
		echo '<strong>' . esc_html__( 'تشخیص خودکار از عنوان', 'tekto-core' ) . '</strong><br>';
		if ( is_array( $auto ) && ! empty( $auto['at'] ) ) {
			$names = [];
			foreach ( (array) ( $auto['cats'] ?? [] ) as $cat ) {
				$term = get_term( (int) $cat, 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$names[] = $term->name;
				}
			}
			echo '<span class="description">';
			echo esc_html( $names ? sprintf( /* translators: %s categories */ __( 'دسته‌ها: %s', 'tekto-core' ), implode( '، ', $names ) ) : __( 'دستهٔ مرتبطی پیدا نشد.', 'tekto-core' ) );
			echo '<br>' . esc_html( sprintf( /* translators: %d products */ __( 'نامزدها: %d محصول (موجودی هنگام نمایش چک می‌شود)', 'tekto-core' ), count( (array) ( $auto['pool'] ?? [] ) ) ) );
			echo '</span>';
		} else {
			echo '<span class="description">' . esc_html__( 'بعد از انتشار محاسبه می‌شود.', 'tekto-core' ) . '</span>';
		}
		echo '<label style="display:block;margin-top:8px"><input type="checkbox" name="tk_suggest_recheck" value="1"> ' . esc_html__( 'تشخیص دوباره هنگام ذخیره', 'tekto-core' ) . '</label>';
		echo '<span class="description">' . esc_html__( 'اگر هیچ‌کدام موجود نبود: یک محصول موجود تصادفی.', 'tekto-core' ) . '</span>';
		echo '</div>';
	}

	public static function save( $post_id, $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || ! in_array( get_post_type( $post_id ), self::post_types(), true ) ) {
			return;
		}

		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $_POST['tk_suggest_products'] ?? [] ) ) ) ) );
		$ids = array_values( array_filter( $ids, static function ( $id ) {
			return 'product' === get_post_type( $id );
		} ) );
		if ( $ids ) {
			update_post_meta( $post_id, Finder::META_MANUAL, array_slice( $ids, 0, 20 ) );
		} else {
			delete_post_meta( $post_id, Finder::META_MANUAL );
		}

		if ( ! empty( $_POST['tk_suggest_recheck'] ) && $post instanceof \WP_Post ) {
			Finder::store( $post );
		}
	}

	/** جست‌وجوی محصول برای همان کنترل ووکامرس (پاسخ: شناسه => نام) */
	public static function search(): void {
		check_ajax_referer( 'search-products', 'security' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( -1 );
		}

		$term = isset( $_GET['term'] ) ? wc_clean( wp_unslash( $_GET['term'] ) ) : '';
		if ( '' === $term ) {
			wp_die();
		}

		$store = \WC_Data_Store::load( 'product' );
		$ids   = $store->search_products( $term, '', false, false, 30 );
		$found = [];
		foreach ( array_slice( array_filter( array_map( 'absint', (array) $ids ) ), 0, 30 ) as $id ) {
			$product = wc_get_product( $id );
			if ( $product && 'publish' === $product->get_status() ) {
				$found[ $id ] = rawurldecode( wp_strip_all_tags( $product->get_formatted_name() ) );
			}
		}

		wp_send_json( $found );
	}
}
