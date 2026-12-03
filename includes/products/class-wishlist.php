<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * علاقه‌مندی‌ها از «Data Store» جت‌انجین (JetEngine › Data Stores، مثلاً با
 * نامک wishlist). خواندن و حذف با API خود جت‌انجین:
 *   Module::instance()->stores->get_store( $slug )->get_type()->get( $slug ) / remove( $slug, $id )
 * پس هر نوع ذخیره‌ای که سمت سرور است (کوکی، نشست، متای کاربر) کار می‌کند و
 * دکمه‌های Data Store جت‌انجین روی کارت‌ها همان لیست را تغییر می‌دهند.
 */
final class Wishlist {

	public const NAMESPACE = 'tekto/v1';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'routes' ] );
	}

	public static function routes(): void {
		register_rest_route( self::NAMESPACE, '/wishlist/remove', [
			'methods'             => 'POST',
			'permission_callback' => '__return_true', // لیست هر کس مال خودش است (کوکی/نشست/حساب)
			'callback'            => [ self::class, 'rest_remove' ],
		] );
	}

	/** ماژول Data Stores جت‌انجین فعال است؟ */
	public static function available(): bool {
		try {
			return function_exists( 'jet_engine' ) && isset( jet_engine()->modules ) && jet_engine()->modules->is_module_active( 'data-stores' )
				&& class_exists( '\Jet_Engine\Modules\Data_Stores\Module' );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/** @return object|null نوع ذخیره (Base_Store) */
	private static function type( string $slug ) {
		if ( '' === $slug || ! self::available() ) {
			return null;
		}
		try {
			$factory = \Jet_Engine\Modules\Data_Stores\Module::instance()->stores->get_store( $slug );
			return $factory && method_exists( $factory, 'get_type' ) ? $factory->get_type() : null;
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * وضعیت Data Store برای راهنمای ویرایشگر:
	 * ok | user (متای کاربر: در دیتابیس، فقط واردشده‌ها) | inactive (ماژول خاموش) |
	 * missing (نامک پیدا نشد) | local (Local Storage؛ سرور نمی‌بیند)
	 */
	public static function status( string $slug ): string {
		if ( ! self::available() ) {
			return 'inactive';
		}
		$type = self::type( $slug );
		if ( ! $type ) {
			return 'missing';
		}
		$id = method_exists( $type, 'type_id' ) ? (string) $type->type_id() : '';

		$class = get_class( $type );
		$class = false !== strpos( $class, '@anonymous' ) ? '' : (string) substr( (string) strrchr( '\\' . $class, '\\' ), 1 ); // فقط نام کلاس (User_Meta_Store…)
		if ( 'local-storage' === $id || false !== stripos( $class, 'local' ) ) {
			return 'local';
		}

		return 'user-meta' === $id || false !== stripos( $class, 'user' ) ? 'user' : 'ok';
	}

	/** @return int[] شناسهٔ محصولات منتشرشدهٔ لیست، به ترتیب افزودن (تازه‌ترها اول) */
	public static function ids( string $slug ): array {
		$type = self::type( $slug );
		if ( ! $type || ! method_exists( $type, 'get' ) ) {
			return [];
		}
		try {
			$raw = (array) $type->get( $slug );
		} catch ( \Throwable $e ) {
			return [];
		}
		$ids = [];
		foreach ( array_reverse( $raw ) as $id ) {
			$id = absint( $id );
			if ( $id && ! in_array( $id, $ids, true ) && 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	public static function remove( string $slug, int $id ): bool {
		$type = self::type( $slug );
		if ( ! $type || ! method_exists( $type, 'remove' ) ) {
			return false;
		}
		try {
			do_action( 'jet-engine/data-stores/before-remove-from-store', $id, $slug, null );
			$type->remove( $slug, $id );
			do_action( 'jet-engine/data-stores/after-remove-from-store', $id, $slug, null );
		} catch ( \Throwable $e ) {
			return false;
		}

		return true;
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function rest_remove( \WP_REST_Request $request ) {
		$slug = sanitize_key( (string) $request->get_param( 'store' ) );
		$id   = absint( $request->get_param( 'id' ) );
		if ( ! wp_verify_nonce( (string) $request->get_param( 'nonce' ), 'tekto_wishlist' ) ) {
			return new \WP_Error( 'bad_nonce', __( 'صفحه را تازه کنید و دوباره تلاش کنید.', 'tekto-core' ), [ 'status' => 403 ] );
		}
		if ( '' === $slug || ! $id ) {
			return new \WP_Error( 'bad_request', __( 'درخواست نامعتبر است.', 'tekto-core' ), [ 'status' => 400 ] );
		}
		if ( ! self::remove( $slug, $id ) ) {
			return new \WP_Error( 'unavailable', __( 'لیست علاقه‌مندی در دسترس نیست.', 'tekto-core' ), [ 'status' => 400 ] );
		}
		$response = rest_ensure_response( [ 'ok' => true, 'ids' => self::ids( $slug ) ] );
		$response->header( 'Cache-Control', 'private, no-store' );

		return $response;
	}

	/**
	 * کارت‌های لیست: نام، لینک، تصویر، دستهٔ نهایی، قیمت و قیمت پیش از تخفیف،
	 * تاریخ (برای «جدیدترین») و اینکه تخفیف دارد (برای «فروش ویژه»).
	 *
	 * @param int[] $ids
	 */
	public static function cards( array $ids ): array {
		$out = [];
		foreach ( $ids as $order => $id ) {
			$p = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
			if ( ! $p ) {
				continue;
			}
			$price   = (float) wc_get_price_to_display( $p );
			$regular = (string) $p->get_regular_price();
			$regular = '' !== $regular ? (float) wc_get_price_to_display( $p, [ 'price' => $regular ] ) : $price;
			if ( $p->is_type( 'variable' ) && method_exists( $p, 'get_variation_price' ) ) {
				$price   = (float) $p->get_variation_price( 'min', true );
				$regular = (float) $p->get_variation_regular_price( 'min', true );
			}
			$cat   = '';
			$terms = get_the_terms( $id, 'product_cat' );
			if ( is_array( $terms ) && $terms ) {
				usort( $terms, static function ( $a, $b ) {
					return (int) $b->parent <=> (int) $a->parent; // زیردسته جلوتر
				} );
				$cat = (string) $terms[0]->name;
			}
			$out[] = [
				'id'       => (int) $id,
				'name'     => (string) $p->get_name(),
				'url'      => (string) $p->get_permalink(),
				'image'    => (int) $p->get_image_id(),
				'cat'      => $cat,
				'price'    => $price,
				'regular'  => max( $price, $regular ),
				'in_stock' => (bool) $p->is_in_stock(),
				'date'     => (int) get_post_time( 'U', true, $id ),
				'order'    => (int) $order,
			];
		}

		return $out;
	}

	public static function sample(): array {
		$c = static function ( $i, $sale ) {
			return [ 'id' => 0, 'name' => __( 'مولتی‌متر دیجیتال حرفه‌ای UNI-T', 'tekto-core' ), 'url' => '', 'image' => 0, 'cat' => __( 'دسته بندی', 'tekto-core' ), 'price' => 2224000.0, 'regular' => $sale ? 2458000.0 : 2224000.0, 'in_stock' => true, 'date' => 1000 - $i, 'order' => $i ];
		};

		return [ $c( 0, true ), $c( 1, true ), $c( 2, false ) ];
	}
}
