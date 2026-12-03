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

	/** نامک‌هایی که با حساب کاربری همگام می‌شوند (ویجت صفحهٔ سبد ثبتشان می‌کند) */
	public const OPTION_STORES = 'tekto_wishlist_sync';

	/** متای کاربر: لیست (به ترتیب افزودن) و حذف‌شده‌ها (برای همگامی دستگاه‌ها) */
	public const META = 'tekto_wishlist_';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'routes' ] );
		// همگامی با دیتابیس: مهمان = کوکی جت‌انجین؛ واردشده = همان + متای کاربر
		add_action( 'jet-engine/data-stores/after-add-to-store', [ self::class, 'on_add' ], 10, 2 );
		add_action( 'jet-engine/data-stores/after-remove-from-store', [ self::class, 'on_remove' ], 10, 2 );
		add_action( 'wp_login', [ self::class, 'on_login' ], 10, 2 );
		add_action( 'init', [ self::class, 'reconcile' ], 30 );
	}

	/* ---------------- همگامی با حساب کاربری ---------------- */

	public static function synced(): array {
		return array_values( array_filter( array_map( 'sanitize_key', (array) get_option( self::OPTION_STORES, [] ) ) ) );
	}

	/** ویجت: این نامک با حساب کاربری همگام شود (یا نشود) */
	public static function set_sync( string $slug, bool $on ): void {
		$list = self::synced();
		$has  = in_array( $slug, $list, true );
		if ( $on && ! $has ) {
			$list[] = $slug;
		} elseif ( ! $on && $has ) {
			$list = array_values( array_diff( $list, [ $slug ] ) );
		} else {
			return;
		}
		update_option( self::OPTION_STORES, $list, true );
	}

	private static function meta( int $user, string $slug ): array {
		return array_values( array_filter( array_map( 'absint', (array) get_user_meta( $user, self::META . $slug, true ) ) ) );
	}

	private static function removed( int $user, string $slug ): array {
		return array_map( 'intval', (array) get_user_meta( $user, self::META . $slug . '_removed', true ) );
	}

	private static function save( int $user, string $slug, array $ids, array $removed ): void {
		update_user_meta( $user, self::META . $slug, array_slice( array_values( array_unique( array_map( 'absint', $ids ) ) ), -500 ) );
		arsort( $removed );
		update_user_meta( $user, self::META . $slug . '_removed', array_slice( $removed, 0, 300, true ) );
	}

	public static function on_add( $id, $slug ): void {
		$id   = absint( $id );
		$slug = sanitize_key( (string) $slug );
		$user = get_current_user_id();
		if ( ! $user || ! $id || ! in_array( $slug, self::synced(), true ) ) {
			return;
		}
		$ids     = array_values( array_diff( self::meta( $user, $slug ), [ $id ] ) );
		$ids[]   = $id;
		$removed = self::removed( $user, $slug );
		unset( $removed[ $id ] );
		self::save( $user, $slug, $ids, $removed );
	}

	public static function on_remove( $id, $slug ): void {
		$id   = absint( $id );
		$slug = sanitize_key( (string) $slug );
		$user = get_current_user_id();
		if ( ! $user || ! $id || ! in_array( $slug, self::synced(), true ) ) {
			return;
		}
		$removed        = self::removed( $user, $slug );
		$removed[ $id ] = time();
		self::save( $user, $slug, array_values( array_diff( self::meta( $user, $slug ), [ $id ] ) ), $removed );
	}

	/** ورود: لیست مهمان (کوکی) به حساب اضافه شود */
	public static function on_login( $login, $user ): void {
		$uid = is_object( $user ) && isset( $user->ID ) ? (int) $user->ID : 0;
		if ( ! $uid ) {
			return;
		}
		foreach ( self::synced() as $slug ) {
			$type = self::type( $slug );
			if ( ! $type || ! method_exists( $type, 'get' ) || 'ok' !== self::status( $slug ) ) {
				continue;
			}
			$cookie  = array_map( 'absint', (array) $type->get( $slug ) );
			$removed = self::removed( $uid, $slug );
			foreach ( $cookie as $id ) {
				unset( $removed[ $id ] ); // در همین مرورگر دوباره افزوده شده
			}
			self::save( $uid, $slug, array_merge( self::meta( $uid, $slug ), $cookie ), $removed );
		}
	}

	/**
	 * هر بازدید کاربر واردشده: کوکی ← دیتابیس (دستگاه دیگر)، و دیتابیس ← کوکی
	 * (افزودنی که هوک جت‌انجین نگرفته). حذف‌شده‌ها در دستگاه دیگر از کوکی برداشته می‌شوند.
	 */
	public static function reconcile(): void {
		$user = get_current_user_id();
		if ( ! $user || headers_sent() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		foreach ( self::synced() as $slug ) {
			$type = self::type( $slug );
			if ( ! $type || ! method_exists( $type, 'get' ) || 'ok' !== self::status( $slug ) ) {
				continue;
			}
			try {
				$cookie  = array_map( 'absint', (array) $type->get( $slug ) );
				$db      = self::meta( $user, $slug );
				$removed = self::removed( $user, $slug );
				$changed = false;
				foreach ( $cookie as $id ) {
					if ( isset( $removed[ $id ] ) ) {
						if ( method_exists( $type, 'remove' ) ) {
							$type->remove( $slug, $id ); // در دستگاه دیگری حذف شده
						}
					} elseif ( ! in_array( $id, $db, true ) ) {
						$db[]    = $id;
						$changed = true;
					}
				}
				foreach ( $db as $id ) {
					if ( ! in_array( $id, $cookie, true ) && method_exists( $type, 'add_to_store' ) ) {
						$type->add_to_store( $slug, $id ); // از دستگاه دیگر
					}
				}
				if ( $changed ) {
					self::save( $user, $slug, $db, $removed );
				}
			} catch ( \Throwable $e ) {
				continue;
			}
		}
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
		$user = get_current_user_id();
		if ( $user && in_array( $slug, self::synced(), true ) ) {
			$removed = self::removed( $user, $slug );
			$raw     = array_merge( array_values( array_filter( array_map( 'absint', $raw ), static function ( $id ) use ( $removed ) {
				return ! isset( $removed[ $id ] );
			} ) ), self::meta( $user, $slug ) );
			$raw     = array_values( array_unique( $raw ) );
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
		self::on_remove( $id, $slug ); // دیتابیس حساب (اگر همگام است)
		if ( ! self::remove( $slug, $id ) && ! get_current_user_id() ) {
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
