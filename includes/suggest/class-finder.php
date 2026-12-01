<?php
namespace Tekto_Core\Suggest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * انتخاب محصول پیشنهادی یک نوشته — به ترتیب:
 *
 *  1. manual: محصولات انتخاب‌شده در ویرایش نوشته (متای META_MANUAL).
 *  2. auto:   نتیجهٔ ذخیره‌شدهٔ Matcher (متای META_AUTO)؛ نبود = یک بار
 *             همین‌جا محاسبه، کهنه یا عنوان عوض‌شده = نتیجهٔ قبلی نمایش و
 *             محاسبهٔ دوباره در پس‌زمینه (wp-cron) — صفحه هیچ‌وقت منتظر نمی‌ماند.
 *  3. random: یک محصول موجود از کل فروشگاه (فهرست شناسه‌ها کش می‌شود؛
 *             بدون ORDER BY RAND).
 *
 * در هر مرحله فقط محصول منتشرشده، قابل‌نمایش و «موجود»؛ بین نامزدهای همان
 * مرحله هر بار تصادفی.
 */
final class Finder {

	public const META_MANUAL = '_tk_suggest_products';
	public const META_AUTO   = '_tk_suggest_auto';
	public const STEPS       = [ 'manual', 'auto', 'random' ];

	/** نتیجهٔ خودکار بعد از این مدت (برای محصولات تازه) در پس‌زمینه تازه می‌شود */
	public const TTL = WEEK_IN_SECONDS;

	private const ANY_CACHE = 'tk_suggest_any_v1';
	private const ANY_MAX   = 300;
	private const CRON      = 'tekto_suggest_refresh';

	public static function hook(): void {
		add_action( self::CRON, [ self::class, 'refresh' ] );
		add_action( 'save_post_post', [ self::class, 'on_save_post' ], 20, 2 );

		// فهرست‌ها با تغییر محصولات/دسته‌ها
		add_action( 'save_post_product', [ self::class, 'on_product_change' ] );
		add_action( 'deleted_post', [ self::class, 'on_product_change' ] );
		add_action( 'trashed_post', [ self::class, 'on_product_change' ] );
		add_action( 'woocommerce_product_set_stock_status', [ self::class, 'flush_any' ] );
		add_action( 'woocommerce_variation_set_stock_status', [ self::class, 'flush_any' ] );
		foreach ( [ 'created_product_cat', 'edited_product_cat', 'delete_product_cat' ] as $hook ) {
			add_action( $hook, [ Matcher::class, 'flush_categories' ] );
		}
	}

	/**
	 * @param string[] $steps
	 * @return array{id:int,step:string}
	 */
	public static function pick( ?\WP_Post $post, array $steps = self::STEPS ): array {
		foreach ( self::STEPS as $step ) {
			if ( ! in_array( $step, $steps, true ) ) {
				continue;
			}
			$ids = 'random' === $step ? self::any() : ( $post ? ( 'manual' === $step ? self::manual_ids( $post->ID ) : self::auto_ids( $post ) ) : [] );
			$id  = self::one( $ids );
			if ( $id ) {
				return [ 'id' => $id, 'step' => $step ];
			}
		}

		return [ 'id' => 0, 'step' => '' ];
	}

	/** @return int[] */
	public static function manual_ids( int $post_id ): array {
		return array_values( array_filter( array_map( 'absint', (array) get_post_meta( $post_id, self::META_MANUAL, true ) ) ) );
	}

	/** @return int[] */
	public static function auto_ids( \WP_Post $post ): array {
		$data = get_post_meta( $post->ID, self::META_AUTO, true );

		if ( ! is_array( $data ) || ( $data['v'] ?? 0 ) !== Matcher::VERSION ) {
			$data = self::store( $post );
		} elseif ( ( $data['sig'] ?? '' ) !== Matcher::signature( (string) $post->post_title ) || (int) ( $data['at'] ?? 0 ) < time() - self::TTL ) {
			self::schedule( $post->ID );
		}

		return array_map( 'intval', (array) ( $data['pool'] ?? [] ) );
	}

	/** محاسبه و ذخیرهٔ نتیجهٔ خودکار */
	public static function store( \WP_Post $post ): array {
		$data = Matcher::compute( $post );
		update_post_meta( $post->ID, self::META_AUTO, $data );

		return $data;
	}

	public static function refresh( $post_id ): void {
		$post = get_post( (int) $post_id );
		if ( $post instanceof \WP_Post ) {
			self::store( $post );
		}
	}

	private static function schedule( int $post_id ): void {
		if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::CRON, [ $post_id ] ) ) {
			wp_schedule_single_event( time() + 30, self::CRON, [ $post_id ] );
		}
	}

	/** عنوان عوض شد → همان لحظه در پیشخوان (نه هنگام بازدید) */
	public static function on_save_post( $post_id, $post ): void {
		if ( ! $post instanceof \WP_Post || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'publish' !== $post->post_status ) {
			return;
		}
		$data = get_post_meta( $post->ID, self::META_AUTO, true );
		if ( ! is_array( $data ) || ( $data['sig'] ?? '' ) !== Matcher::signature( (string) $post->post_title ) ) {
			self::store( $post );
		}
	}

	public static function on_product_change( $post_id ): void {
		if ( 'product' !== get_post_type( (int) $post_id ) ) {
			return;
		}
		Matcher::index_product( (int) $post_id );
		self::flush_any();
	}

	public static function flush_any(): void {
		delete_transient( self::ANY_CACHE );
	}

	/**
	 * شناسهٔ محصولات موجود و قابل‌نمایش (جدیدترها، حداکثر ANY_MAX)؛ کش تا
	 * تغییر موجودی یا ذخیرهٔ یک محصول.
	 *
	 * @return int[]
	 */
	public static function any(): array {
		$cached = get_transient( self::ANY_CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$ids = array_map( 'intval', (array) get_posts( [
			'post_type'        => 'product',
			'post_status'      => 'publish',
			'fields'           => 'ids',
			'posts_per_page'   => self::ANY_MAX,
			'no_found_rows'    => true,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => true,
			'tax_query'        => [ self::visible_tax() ], // phpcs:ignore WordPress.DB.SlowDBQuery
		] ) );
		set_transient( self::ANY_CACHE, $ids, 6 * HOUR_IN_SECONDS );

		return $ids;
	}

	/** محصولات ناموجود و مخفی از کاتالوگ (همان طبقه‌بندی ایندکس‌شدهٔ ووکامرس) */
	public static function visible_tax(): array {
		return [
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => [ 'outofstock', 'exclude-from-catalog' ],
			'operator' => 'NOT IN',
		];
	}

	/**
	 * یک شناسهٔ تصادفی که هنوز موجود و قابل‌نمایش است. نامزدها به ترتیب
	 * تصادفی امتحان می‌شوند؛ کش پست‌ها یکجا پر می‌شود (یک کوئری).
	 */
	public static function one( array $ids ): int {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		if ( ! $ids || ! function_exists( 'wc_get_product' ) ) {
			return 0;
		}
		if ( function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $ids, false, true );
		}
		shuffle( $ids );
		foreach ( array_slice( $ids, 0, 60 ) as $id ) {
			if ( self::available( $id ) ) {
				return $id;
			}
		}

		return 0;
	}

	public static function available( int $id ): bool {
		$post = get_post( $id );
		if ( ! $post || 'product' !== $post->post_type || 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
			return false;
		}
		$product = wc_get_product( $id );

		return $product && $product->is_in_stock() && $product->is_visible();
	}
}
