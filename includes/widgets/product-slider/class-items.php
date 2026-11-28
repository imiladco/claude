<?php
namespace Tekto_Core\Widgets\Product_Slider;

use Tekto_Core\Integrations\Jet_Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کدام محصولات، و رندرشان با قالب Listing.
 *
 * هم رندر اولیه و هم بارگذاری دوبارهٔ ایجکسی (همگام‌سازی با فیلترها) از
 * همین‌جا می‌گذرند، پس خروجی دو مسیر از هم جدا نمی‌شود. «فیلترها» چیزی
 * است که ویجت‌های همگام (مثلاً فیلتر دسته‌بندی) می‌فرستند؛ پیش از رسیدن
 * به اینجا اعتبارسنجی شده‌اند.
 */
final class Items {

	/**
	 * آرگومان‌های WP_Query، بدون اجرا (تا جدا تست شود).
	 *
	 * @param array{categories?:int[]} $filters
	 */
	public static function query_args( Config $c, array $filters = [] ): array {
		$hidden = [ 'exclude-from-catalog' ];
		if ( $c->hide_out_of_stock ) {
			$hidden[] = 'outofstock';
		}

		// نمایانی کاتالوگ ووکامرس همیشه اعمال می‌شود: محصولی که مدیر پنهان
		// کرده نباید در هیچ فهرستی دیده شود
		$tax = [
			[
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => $hidden,
				'operator' => 'NOT IN',
			],
		];

		if ( ! empty( $filters['categories'] ) ) {
			$tax[] = [
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => array_values( array_map( 'absint', $filters['categories'] ) ),
				'include_children' => true,
			];
			$tax = array_merge( [ 'relation' => 'AND' ], $tax );
		}

		$args = [
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $c->count,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'tax_query'           => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'             => $c->orderby,
			'order'               => $c->order,
		];

		/**
		 * نقطهٔ توسعهٔ کوئری (مثلاً برای فیلترهای همگام آینده).
		 *
		 * @param array  $args
		 * @param Config $c
		 * @param array  $filters
		 */
		return (array) apply_filters( 'tekto_core/product_slider/query_args', $args, $c, $filters );
	}

	/**
	 * محصولات (WP_Post) طبق تنظیمات و فیلترها.
	 *
	 * مرتب‌سازی قیمت/محبوبیت/امتیاز به خودِ ووکامرس سپرده می‌شود
	 * (get_catalog_ordering_args)، که روی جدول جست‌وجوی محصول کار می‌کند و
	 * برای محصول متغیر کارت تکراری نمی‌سازد.
	 *
	 * @return \WP_Post[]
	 */
	public static function posts( Config $c, array $filters = [] ): array {
		$args = self::query_args( $c, $filters );
		$wc   = function_exists( 'WC' ) && isset( WC()->query ) && 'rand' !== $c->orderby;

		if ( $wc ) {
			[ $orderby, $order ] = 'price-desc' === $c->orderby ? [ 'price', 'DESC' ] : [ $c->orderby, $c->order ];
			$ordering            = WC()->query->get_catalog_ordering_args( $orderby, $order );
			$args                = array_merge( $args, array_filter( $ordering ) );
		}

		try {
			$query = new \WP_Query( $args );
		} finally {
			if ( $wc ) {
				WC()->query->remove_ordering_args();
			}
		}

		return $query->posts;
	}

	/**
	 * اسلایدهای رندرشده.
	 *
	 * @param \WP_Post[] $posts
	 * @return string[]
	 */
	public static function render( Config $c, array $posts ): array {
		$slides = [];
		foreach ( $posts as $post ) {
			$html = Jet_Engine::render_listing( $c->listing_id, $post );
			if ( '' !== trim( $html ) ) {
				$slides[] = $html;
			}
		}

		return $slides;
	}

	/**
	 * فیلترهای رسیده از مرورگر → فیلترهای معتبر.
	 *
	 * دسته‌ها باید ترم واقعی product_cat باشند و حداکثر ۲۰ تا؛ بدون این،
	 * با پیمایش شناسه‌ها می‌شد برای هر عدد دلخواه یک کوئری تازه ساخت.
	 *
	 * @return array{categories?:int[]}
	 */
	public static function sanitize_filters( array $raw ): array {
		$filters = [];

		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', (array) ( $raw['categories'] ?? [] ) ) ) ) ), 0, 20 );
		$ids = array_values( array_filter( $ids, static function ( $id ) {
			$term = get_term( $id, 'product_cat' );
			return $term && ! is_wp_error( $term );
		} ) );

		if ( $ids ) {
			$filters['categories'] = $ids;
		}

		return $filters;
	}
}
