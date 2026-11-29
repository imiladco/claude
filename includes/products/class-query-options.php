<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات مشترک «کدام محصولات، با کدام قالب Listing» برای ویجت‌هایی که
 * کارت محصول از جت‌انجین نشان می‌دهند (اسلایدر، لیست). کوئری، رندر
 * Listing، همگام‌سازی و استایل اتمی همه روی همین کار می‌کنند.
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

	/** @var int[] دسته‌های انتخاب‌شده؛ خالی = همه */
	public $categories = [];

	/** @var bool زیرشاخه‌های دسته‌های انتخابی هم */
	public $include_children = true;

	/** @var bool فقط محصولات تخفیف‌دار (با گزینه‌های محصول متغیر) */
	public $on_sale = false;

	/** @var string */
	public $sync_id = '';

	/** @var string */
	public $empty_text = '';

	protected static function fill_query( self $c, array $s ): void {
		$c->listing_id        = absint( $s['listing_id'] ?? 0 );
		$c->count             = max( 1, min( self::MAX_ITEMS, (int) ( $s['posts_per_page'] ?? 8 ) ) );
		$c->orderby           = in_array( $s['orderby'] ?? '', self::ORDERBY, true ) ? $s['orderby'] : 'date';
		$c->order             = 'ASC' === strtoupper( (string) ( $s['order'] ?? 'DESC' ) ) ? 'ASC' : 'DESC';
		$c->hide_out_of_stock = self::on( $s['hide_out_of_stock'] ?? '' );
		$c->categories        = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $s['categories'] ?? [] ) ) ) ) );
		$c->include_children  = self::on( $s['include_children'] ?? 'yes' );
		$c->on_sale           = self::on( $s['on_sale'] ?? '' );
		$c->sync_id           = sanitize_key( (string) ( $s['sync_id'] ?? '' ) );
		$c->empty_text        = is_scalar( $s['empty_text'] ?? '' ) ? trim( (string) ( $s['empty_text'] ?? '' ) ) : '';
	}

	protected static function on( $value ): bool {
		return 'yes' === $value;
	}
}
