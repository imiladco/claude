<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * علاقه‌مندی‌های تکتو (بدون افزونهٔ دیگر).
 *
 *   مهمان   → کوکی «tekto_wishlist» (شناسه‌ها با نقطه، قدیمی‌ترین اول).
 *              جاوااسکریپت مستقیم می‌نویسدش: بی‌درخواست، فوری و سازگار با کش صفحه.
 *   واردشده → متای کاربر «_tekto_wishlist» در دیتابیس (همهٔ دستگاه‌ها یکی).
 *              تغییر با REST: POST tekto/v1/wishlist {id, op: add|remove|toggle}
 *   ورود    → لیست مهمانِ همان مرورگر به حساب افزوده و کوکی پاک می‌شود.
 *
 * فروشگاه سمت مرورگر: assets/js/wishlist.js (window.tektoWishlist).
 */
final class Wishlist {

	public const NAMESPACE = 'tekto/v1';
	public const COOKIE    = 'tekto_wishlist';
	public const META      = '_tekto_wishlist';
	public const MAX       = 200;
	public const HANDLE    = 'tekto-wishlist';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'routes' ] );
		// هم wp_signon و هم ورود خودکار پس از ثبت‌نام ووکامرس این را صدا می‌زنند
		add_action( 'set_logged_in_cookie', [ self::class, 'merge_guest' ], 10, 4 );
		// پیش از چاپ اسکریپت‌های فوتر: وضعیت اولیه برای فروشگاه مرورگر
		add_action( 'wp_footer', [ self::class, 'print_config' ], 1 );
	}

	/* ---------------- خواندن ---------------- */

	/** @return int[] */
	private static function clean( $ids ): array {
		$out = [];
		foreach ( (array) $ids as $id ) {
			$id = absint( $id );
			if ( $id && ! in_array( $id, $out, true ) ) {
				$out[] = $id;
			}
		}

		return array_slice( $out, -self::MAX );
	}

	/** @return int[] لیست کوکی مهمان (قدیمی‌ترین اول) */
	public static function cookie_ids(): array {
		$raw = isset( $_COOKIE[ self::COOKIE ] ) ? (string) wp_unslash( $_COOKIE[ self::COOKIE ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' === $raw || ! preg_match( '/^[0-9.]{1,2000}$/', $raw ) ) {
			return [];
		}

		return self::clean( explode( '.', $raw ) );
	}

	/** @return int[] لیست کاربر فعلی بی‌فیلتر (قدیمی‌ترین اول) */
	public static function raw( int $user = -1 ): array {
		$user = $user < 0 ? get_current_user_id() : $user;

		return $user ? self::clean( get_user_meta( $user, self::META, true ) ) : self::cookie_ids();
	}

	/** @return int[] محصولات منتشرشدهٔ لیست، تازه‌ترین افزوده اول */
	public static function ids(): array {
		$ids = [];
		foreach ( array_reverse( self::raw() ) as $id ) {
			if ( self::is_product( $id ) ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	public static function has( int $id ): bool {
		return $id > 0 && in_array( $id, self::raw(), true );
	}

	public static function is_product( int $id ): bool {
		return $id > 0 && 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id );
	}

	/* ---------------- نوشتن ---------------- */

	/** @param int[] $ids قدیمی‌ترین اول */
	public static function save( array $ids, int $user = -1 ): array {
		$user = $user < 0 ? get_current_user_id() : $user;
		$ids  = self::clean( $ids );
		if ( $user ) {
			update_user_meta( $user, self::META, $ids );
		} else {
			self::write_cookie( $ids );
		}

		return $ids;
	}

	public static function add( int $id ): array {
		$ids   = array_values( array_diff( self::raw(), [ $id ] ) );
		$ids[] = $id;

		return self::save( $ids );
	}

	public static function remove( int $id ): array {
		return self::save( array_values( array_diff( self::raw(), [ $id ] ) ) );
	}

	/** @param int[] $ids خالی = پاک کردن کوکی */
	private static function write_cookie( array $ids ): void {
		$value = implode( '.', $ids );
		if ( '' === $value ) {
			unset( $_COOKIE[ self::COOKIE ] );
		} else {
			$_COOKIE[ self::COOKIE ] = $value;
		}
		if ( headers_sent() ) {
			return;
		}
		setcookie( self::COOKIE, $value, [
			'expires'  => '' === $value ? time() - YEAR_IN_SECONDS : time() + YEAR_IN_SECONDS,
			'path'     => self::cookie_path(),
			'domain'   => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? (string) COOKIE_DOMAIN : '',
			'secure'   => is_ssl(),
			'httponly' => false, // فروشگاه مرورگر می‌خواندش
			'samesite' => 'Lax',
		] );
	}

	private static function cookie_path(): string {
		return defined( 'COOKIEPATH' ) && COOKIEPATH ? (string) COOKIEPATH : '/';
	}

	/**
	 * ورود (یا ثبت‌نام با ورود خودکار): لیست مهمان به انتهای لیست حساب
	 * افزوده می‌شود؛ چیزی از حساب حذف نمی‌شود.
	 */
	public static function merge_guest( $cookie = '', $expire = 0, $expiration = 0, $user_id = 0 ): void {
		$user  = absint( $user_id );
		$guest = self::cookie_ids();
		if ( ! $user || ! $guest ) {
			return;
		}
		$ids = self::raw( $user );
		foreach ( $guest as $id ) {
			if ( ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		self::save( $ids, $user );
		self::write_cookie( [] );
	}

	/* ---------------- REST ---------------- */

	public static function routes(): void {
		register_rest_route( self::NAMESPACE, '/wishlist', [
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // لیست هر کس مال خودش است
				'callback'            => [ self::class, 'rest_get' ],
			],
			[
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => [ self::class, 'rest_change' ],
				'args'                => [
					'id' => [ 'required' => true ],
					'op' => [ 'default' => 'toggle' ],
				],
			],
		] );
	}

	private static function respond( array $data ) {
		$response = rest_ensure_response( $data );
		$response->header( 'Cache-Control', 'private, no-store' );

		return $response;
	}

	/** @return \WP_REST_Response */
	public static function rest_get() {
		return self::respond( [ 'user' => is_user_logged_in(), 'ids' => self::raw() ] );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function rest_change( \WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$op = (string) $request->get_param( 'op' );
		if ( ! in_array( $op, [ 'add', 'remove', 'toggle' ], true ) ) {
			return new \WP_Error( 'tekto_wishlist_op', __( 'درخواست نامعتبر است.', 'tekto-core' ), [ 'status' => 400 ] );
		}
		if ( 'toggle' === $op ) {
			$op = self::has( $id ) ? 'remove' : 'add';
		}
		if ( 'add' === $op && ! self::is_product( $id ) ) {
			return new \WP_Error( 'tekto_wishlist_product', __( 'این محصول در دسترس نیست.', 'tekto-core' ), [ 'status' => 404 ] );
		}
		if ( ! $id ) {
			return new \WP_Error( 'tekto_wishlist_id', __( 'درخواست نامعتبر است.', 'tekto-core' ), [ 'status' => 400 ] );
		}
		$ids = 'add' === $op ? self::add( $id ) : self::remove( $id );

		/**
		 * پس از تغییر علاقه‌مندی‌ها (مثلاً برای آمار).
		 *
		 * @param int    $id
		 * @param bool   $saved
		 * @param int    $user 0 = مهمان
		 */
		do_action( 'tekto/wishlist/changed', $id, 'add' === $op, get_current_user_id() );

		return self::respond( [ 'user' => is_user_logged_in(), 'ids' => $ids, 'id' => $id, 'saved' => 'add' === $op ] );
	}

	/* ---------------- مرورگر ---------------- */

	/** پیکربندی فروشگاه مرورگر */
	public static function config(): array {
		$user = is_user_logged_in();

		return [
			'user'   => $user,
			'ids'    => $user ? self::raw() : [], // مهمان: از کوکی (صفحهٔ کش‌شده هم درست)
			'rest'   => esc_url_raw( rest_url( self::NAMESPACE . '/wishlist' ) ),
			'nonce'  => $user ? wp_create_nonce( 'wp_rest' ) : '',
			'ajax'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
			'cookie' => [
				'name'   => self::COOKIE,
				'path'   => self::cookie_path(),
				'domain' => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? (string) COOKIE_DOMAIN : '',
			],
			'max'    => self::MAX,
		];
	}

	/** ویجت‌ها صدا می‌زنند (اسکریپت + پیکربندی) */
	public static function enqueue(): void {
		if ( function_exists( 'wp_enqueue_script' ) ) {
			wp_enqueue_script( self::HANDLE );
		}
	}

	public static function print_config(): void {
		static $done = false;
		if ( $done || ! function_exists( 'wp_add_inline_script' ) || ! wp_script_is( self::HANDLE, 'registered' ) ) {
			return;
		}
		$done = true;
		wp_add_inline_script( self::HANDLE, 'window.tektoWishlistConfig=' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	/* ---------------- کارت‌ها ---------------- */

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
