<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * زمان پایان تخفیف‌های فعال فروشگاه.
 *
 * ووکامرس پایان فروش ویژه را روی خودِ محصول ساده و روی «هر گزینه» از
 * محصول متغیر جدا نگه می‌دارد؛ پس گزینه‌ها هم جست‌وجو می‌شوند و
 * دسته‌بندی از والدشان خوانده می‌شود.
 *
 * نتیجه کش می‌شود و با ذخیرهٔ هر محصول، حذف آن، یا اجرای کرون
 * فروش‌های زمان‌بندی‌شدهٔ ووکامرس باطل می‌شود. کش هرگز از خودِ موعد
 * بیشتر عمر نمی‌کند.
 */
final class Sale_Deadline {

	public const PICK_LATEST   = 'latest';
	public const PICK_EARLIEST = 'earliest';

	/** چند نامزد مرتب‌شده بررسی شود تا یکی همهٔ شرط‌ها را داشته باشد */
	private const CANDIDATES = 100;

	private const CACHE_VERSION = 'tekto_core_sale_deadline_v';

	public static function hook(): void {
		$flush = [ self::class, 'flush' ];

		foreach ( [ 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_new_product_variation', 'woocommerce_delete_product', 'woocommerce_trash_product', 'woocommerce_scheduled_sales' ] as $hook ) {
			add_action( $hook, $flush );
		}
	}

	public static function flush(): void {
		update_option( self::CACHE_VERSION, (string) microtime( true ), false );
	}

	/**
	 * @param array{categories?:int[],products?:int[],pick?:string} $args
	 * @return int|null پایان تخفیف (ثانیهٔ یونیکس)؛ null یعنی تخفیف فعالی نیست
	 */
	public static function find( array $args, ?int $now = null ): ?int {
		$now  = $now ?? time();
		$args = [
			'categories' => array_values( array_unique( array_map( 'absint', $args['categories'] ?? [] ) ) ),
			'products'   => array_values( array_unique( array_map( 'absint', $args['products'] ?? [] ) ) ),
			'pick'       => self::PICK_EARLIEST === ( $args['pick'] ?? '' ) ? self::PICK_EARLIEST : self::PICK_LATEST,
		];

		$key    = 'tekto_sd_' . md5( wp_json_encode( $args ) . get_option( self::CACHE_VERSION, '0' ) );
		$cached = get_transient( $key );

		if ( is_array( $cached ) && ( null === $cached['end'] || $cached['end'] > $now ) ) {
			return $cached['end'];
		}

		$end = self::query( $args, $now );

		// بدون نتیجه: کوتاه کش کن، شاید تخفیفی زمان‌بندی‌شده به‌زودی شروع شود
		$ttl = null === $end ? 10 * MINUTE_IN_SECONDS : min( 6 * HOUR_IN_SECONDS, max( 60, $end - $now ) );
		set_transient( $key, [ 'end' => $end ], $ttl );

		return $end;
	}

	/** پایان تخفیف یک محصول؛ برای محصول متغیر، دیرترین/زودترین گزینهٔ فعال */
	public static function for_product( \WC_Product $product, string $pick = self::PICK_LATEST, ?int $now = null ): ?int {
		$now  = $now ?? time();
		$ends = [];

		$items = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : [ $product ];

		foreach ( $items as $item ) {
			$end = self::end_of( $item, $now );
			if ( null !== $end ) {
				$ends[] = $end;
			}
		}

		if ( ! $ends ) {
			return null;
		}

		return self::PICK_EARLIEST === $pick ? min( $ends ) : max( $ends );
	}

	private static function query( array $args, int $now ): ?int {
		$ids = get_posts( [
			'post_type'              => [ 'product', 'product_variation' ],
			'post_status'            => 'publish',
			'posts_per_page'         => self::CANDIDATES,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'suppress_filters'       => true,
			'update_post_term_cache' => false,
			'meta_key'               => '_sale_price_dates_to', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'                => 'meta_value_num',
			'order'                  => self::PICK_EARLIEST === $args['pick'] ? 'ASC' : 'DESC',
			'meta_query'             => [ // phpcs:ignore WordPress.DB.SlowDBQuery
				[
					'key'     => '_sale_price_dates_to',
					'value'   => $now,
					'compare' => '>',
					'type'    => 'NUMERIC',
				],
			],
		] );

		foreach ( $ids as $id ) {
			$item = wc_get_product( $id );

			if ( ! $item instanceof \WC_Product ) {
				continue;
			}

			$parent_id = $item->get_parent_id() ?: $item->get_id();

			if ( $args['products'] && ! in_array( $parent_id, $args['products'], true ) ) {
				continue;
			}

			if ( $args['categories'] && ! has_term( $args['categories'], 'product_cat', $parent_id ) ) {
				continue;
			}

			// والد گزینه هم باید منتشرشده و قابل‌مشاهده باشد
			if ( $parent_id !== $item->get_id() ) {
				$parent = wc_get_product( $parent_id );
				if ( ! $parent || 'publish' !== $parent->get_status() || ! $parent->is_visible() ) {
					continue;
				}
			} elseif ( ! $item->is_visible() ) {
				continue;
			}

			$end = self::end_of( $item, $now );
			if ( null !== $end ) {
				return $end;
			}
		}

		return null;
	}

	/** پایان تخفیف همین آیتم اگر الان واقعاً در تخفیف است */
	private static function end_of( \WC_Product $item, int $now ): ?int {
		$to = $item->get_date_on_sale_to( 'edit' );

		if ( ! $to || $to->getTimestamp() <= $now || ! $item->is_on_sale( 'edit' ) ) {
			return null;
		}

		return $to->getTimestamp();
	}
}
