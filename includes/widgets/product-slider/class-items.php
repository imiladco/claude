<?php
namespace Tekto_Core\Widgets\Product_Slider;

use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Products\Query_Options;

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
	/**
	 * پیکربندی مؤثر پس از فیلترهای همگام.
	 *
	 * ترتیب جایگزین می‌شود (سربرگ ترتیب)، ولی «فقط تخفیف‌دار» فقط می‌تواند
	 * محدودتر کند: اگر خودِ اسلایدر تخفیف‌دار است، گزینهٔ «جدیدترین» سربرگ آن
	 * را به همهٔ محصولات باز نمی‌کند.
	 */
	public static function effective( Query_Options $c, array $filters ): Query_Options {
		if ( ! isset( $filters['orderby'] ) && empty( $filters['on_sale'] ) ) {
			return $c;
		}

		$e = clone $c;
		if ( isset( $filters['orderby'] ) ) {
			$e->orderby = $filters['orderby'];
			$e->order   = in_array( $filters['orderby'], [ 'title', 'price' ], true ) ? 'ASC' : 'DESC';
		}
		$e->on_sale = $c->on_sale || ! empty( $filters['on_sale'] );

		return $e;
	}

	public static function query_args( Query_Options $c, array $filters = [] ): array {
		$c = self::effective( $c, $filters );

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

		// دستهٔ محصولِ صفحه: هم‌دسته‌ها، بدون خودِ محصول
		if ( 'current' === $c->scope ) {
			$terms = Query_Options::context_terms( $c->context, $c->current_terms );
			$tax[] = [
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => $terms ?: [ 0 ], // محصولِ بی‌دسته یا بیرون از صفحهٔ محصول: هیچ
				'include_children' => $c->include_children,
			];
		} elseif ( $c->categories ) { // دسته‌های تنظیم‌شده در خودِ ویجت
			$tax[] = [
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => $c->categories,
				'include_children' => $c->include_children,
			];
		}

		// دسته‌ای که ویجت همگام (مثلاً فیلتر) فرستاده؛ با دسته‌های ویجت AND
		// می‌شود، یعنی فقط داخل همان محدوده را باریک‌تر می‌کند
		if ( ! empty( $filters['categories'] ) ) {
			$tax[] = [
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => array_values( array_map( 'absint', $filters['categories'] ) ),
				'include_children' => true,
			];
		}

		if ( count( $tax ) > 1 ) {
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

		if ( $c->on_sale ) {
			$args['post__in'] = self::on_sale_ids();
		}
		if ( 'current' === $c->scope && $c->context > 0 ) {
			$args['post__not_in'] = [ $c->context ];
		}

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
	 * شناسهٔ محصولات تخفیف‌دار، از فهرست خودِ ووکامرس.
	 *
	 * wc_get_product_ids_on_sale هم محصول ساده را می‌دهد، هم گزینهٔ
	 * تخفیف‌دار و هم والد آن گزینه؛ پس محصول متغیری که فقط یکی از
	 * گزینه‌هایش تخفیف دارد هم پیدا می‌شود (کوئری فقط نوع product را
	 * می‌خواهد، پس خودِ گزینه‌ها کارت جدا نمی‌شوند). ووکامرس این فهرست را
	 * کش می‌کند و با شروع/پایان فروش زمان‌بندی‌شده و ذخیرهٔ محصول تازه‌اش
	 * می‌کند. فهرست خالی = [0]، یعنی «هیچ»، نه «همه».
	 *
	 * @return int[]
	 */
	public static function on_sale_ids(): array {
		$ids = function_exists( 'wc_get_product_ids_on_sale' ) ? array_map( 'absint', (array) wc_get_product_ids_on_sale() ) : [];
		$ids = array_values( array_unique( array_filter( $ids ) ) );

		return $ids ?: [ 0 ];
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
	public static function posts( Query_Options $c, array $filters = [] ): array {
		$args = self::query_args( $c, $filters );
		$c    = self::effective( $c, $filters );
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
	public static function render( Query_Options $c, array $posts ): array {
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
	 * ترتیب باید یکی از گزینه‌های مجاز Config باشد و «تخفیف‌دار» فقط بله/نه.
	 *
	 * @return array{categories?:int[],orderby?:string,on_sale?:bool}
	 */
	public static function sanitize_filters( array $raw ): array {
		$filters = [];

		if ( isset( $raw['orderby'] ) && in_array( $raw['orderby'], Query_Options::ORDERBY, true ) ) {
			$filters['orderby'] = (string) $raw['orderby'];
		}

		if ( isset( $raw['on_sale'] ) ) {
			$filters['on_sale'] = in_array( strtolower( (string) $raw['on_sale'] ), [ '1', 'true', 'yes' ], true );
		}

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
