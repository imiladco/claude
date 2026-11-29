<?php
namespace Tekto_Core\Widgets\Section_Header;

use Tekto_Core\Widgets\Header\Base_Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شدهٔ سربرگ بخش.
 */
final class Config extends Base_Config {

	public const ORDER_TREE  = 'tree';
	public const ORDER_NAME  = 'name';
	public const ORDER_COUNT = 'count';

	/** @var bool */
	public $show_tabs = true;

	/** @var bool */
	public $show_all = true;

	/** @var string */
	public $all_text = '';

	/** @var int[] */
	public $categories = [];

	/** @var string */
	public $order = self::ORDER_TREE;

	/** @var bool */
	public $hide_empty = false;

	public static function from_settings( array $s ): self {
		$c = new self();
		self::fill_header( $c, $s );

		$c->show_tabs  = self::on( $s['show_tabs'] ?? 'yes' );
		$c->show_all   = self::on( $s['show_all'] ?? 'yes' );
		$c->all_text   = self::text( $s['all_text'] ?? '' );
		$c->categories = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $s['categories'] ?? [] ) ) ) ) );
		$c->order      = in_array( $s['tabs_order'] ?? '', [ self::ORDER_TREE, self::ORDER_NAME, self::ORDER_COUNT ], true ) ? $s['tabs_order'] : self::ORDER_TREE;
		$c->hide_empty = self::on( $s['hide_empty'] ?? '' );

		return $c;
	}
}
