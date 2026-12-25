<?php
namespace Cnckaran_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات مشترک «کدام محصولات، با کدام کارت» برای ویجت‌هایی که کارت محصول
 * نشان می‌دهند. کوئری، رندر، همگام‌سازی و استایل همه روی همین کار می‌کنند.
 */
abstract class Query_Options {

	public const ORDERBY = [ 'date', 'title', 'price', 'price-desc', 'popularity', 'rating', 'menu_order', 'rand' ];

	public const MAX_ITEMS = 48;

	/** @var int */
	public $listing_id = 0;

	/** @var int */
	public $count = 8;

	/** @var string */
	public $orderby = 'date';

	/** @var string */
	public $order = 'DESC';

	/** @var bool */
	public $hide_out_of_stock = false;

	/** @var string custom (دسته‌های انتخابی/همه) | current (دستهٔ محصولِ صفحه) */
	public $scope = 'custom';

	/** @var string deepest (دقیق‌ترین دسته‌های محصول) | all (همهٔ دسته‌های محصول) | parent (دستهٔ بالاتر) */
	public $current_terms = 'deepest';

	/** @var int محصولِ صفحه (برای «دستهٔ محصول فعلی»؛ خودش نمایش داده نمی‌شود) */
	public $context = 0;

	/** @var int[] دسته‌های انتخاب‌شده؛ خالی = همه */
	public $categories = [];

	/** @var bool زیرشاخه‌های دسته‌های انتخابی هم */
	public $include_children = true;

	/** @var bool فقط محصولات تخفیف‌دار (با گزینه‌های محصول متغیر) */
	public $on_sale = false;

	/** @var string */
	public $sync_id = '';

	/** @var int[] ویژگی‌ها/برچسب‌هایی که محصول باید داشته باشد (مثلاً «استوک») */
	public $terms = [];

	/** @var string builtin (کارت خود افزونه) | listing (قالب جت‌انجین) */
	public $card_source = 'builtin';

	/** @var array تنظیمات خام ویجت، برای کارت داخلی */
	public $card = [];

	/** @var string */
	public $empty_text = '';

	protected static function fill_query( self $c, array $s ): void {
		$c->listing_id        = absint( $s['listing_id'] ?? 0 );
		$c->count             = max( 1, min( self::MAX_ITEMS, (int) ( $s['posts_per_page'] ?? 8 ) ) );
		$c->orderby           = in_array( $s['orderby'] ?? '', self::ORDERBY, true ) ? $s['orderby'] : 'date';
		$c->order             = 'ASC' === strtoupper( (string) ( $s['order'] ?? 'DESC' ) ) ? 'ASC' : 'DESC';
		$c->hide_out_of_stock = self::on( $s['hide_out_of_stock'] ?? '' );
		$c->scope             = 'current' === ( $s['cat_scope'] ?? '' ) ? 'current' : 'custom';
		$c->current_terms     = in_array( $s['current_terms'] ?? '', [ 'all', 'parent' ], true ) ? $s['current_terms'] : 'deepest';
		$c->categories        = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $s['categories'] ?? [] ) ) ) ) );
		$c->terms             = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $s['product_terms'] ?? [] ) ) ) ) );
		$c->card_source       = 'listing' === ( $s['card_source'] ?? '' ) ? 'listing' : 'builtin';
		$c->card              = $s;
		$c->include_children  = self::on( $s['include_children'] ?? 'yes' );
		$c->on_sale           = self::on( $s['on_sale'] ?? '' );
		$c->sync_id           = sanitize_key( (string) ( $s['sync_id'] ?? '' ) );
		$c->empty_text        = is_scalar( $s['empty_text'] ?? '' ) ? trim( (string) ( $s['empty_text'] ?? '' ) ) : '';
	}

	/** محصولِ صفحه برای «دستهٔ محصول فعلی» (صفحهٔ محصول، یا پیش‌نمایش قالب آن) */
	public function set_context(): void {
		if ( 'current' !== $this->scope ) {
			return;
		}
		$queried = function_exists( 'is_product' ) && is_product() ? (int) get_queried_object_id() : 0;
		if ( $queried > 0 ) {
			$this->context = $queried;
			return;
		}
		$product       = Product_Resolver::resolve( 0 );
		$this->context = $product ? (int) $product->get_id() : 0;
	}

	/**
	 * دسته‌های محصولِ صفحه برای «دستهٔ محصول فعلی».
	 *
	 * deepest: فقط دقیق‌ترین دسته‌های خودِ محصول (اگر هم «ابزار اندازه‌گیری»
	 * و هم زیرشاخه‌اش «مولتی متر» تیک خورده، فقط مولتی متر) — مرتبط‌ترین؛
	 * parent: والدِ آن‌ها (پیشنهاد گسترده‌تر)؛ all: همه.
	 *
	 * @return int[]
	 */
	public static function context_terms( int $product_id, string $mode = 'deepest' ): array {
		if ( $product_id <= 0 ) {
			return [];
		}
		$ids     = array_values( array_unique( array_map( 'intval', (array) wp_get_post_terms( $product_id, 'product_cat', [ 'fields' => 'ids' ] ) ) ) );
		$default = (int) get_option( 'default_product_cat' );
		$ids     = array_values( array_filter( $ids, static function ( $id ) use ( $default ) {
			return $id > 0 && $id !== $default;
		} ) );
		if ( 'all' === $mode || count( $ids ) < 1 ) {
			return $ids;
		}
		// دقیق‌ترین: دسته‌ای که والدِ دستهٔ دیگری از همین محصول است کنار می‌رود
		$ancestors = [];
		foreach ( $ids as $id ) {
			foreach ( (array) get_ancestors( $id, 'product_cat', 'taxonomy' ) as $up ) {
				$ancestors[ (int) $up ] = true;
			}
		}
		$deepest = array_values( array_filter( $ids, static function ( $id ) use ( $ancestors ) {
			return ! isset( $ancestors[ $id ] );
		} ) );
		if ( 'parent' !== $mode ) {
			return $deepest;
		}
		$parents = [];
		foreach ( $deepest as $id ) {
			$up        = (array) get_ancestors( $id, 'product_cat', 'taxonomy' );
			$parents[] = $up ? (int) $up[0] : $id;
		}

		return array_values( array_unique( $parents ) );
	}

	protected static function on( $value ): bool {
		return 'yes' === $value;
	}
}
