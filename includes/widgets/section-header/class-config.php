<?php
namespace Tekto_Core\Widgets\Section_Header;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شدهٔ سربرگ بخش.
 */
final class Config {

	public const ORDER_TREE  = 'tree';
	public const ORDER_NAME  = 'name';
	public const ORDER_COUNT = 'count';

	/** @var string */
	public $title = '';

	/** @var string */
	public $title_tag = 'h2';

	/** @var string */
	public $icon_type = Icons::DESIGN;

	/** @var array */
	public $icon = [];

	/** @var string */
	public $description = '';

	/** @var bool */
	public $show_divider = true;

	/** @var bool */
	public $show_link = true;

	/** @var string */
	public $link_text = '';

	/** @var string */
	public $link_text_short = '';

	/** @var array */
	public $link = [];

	/** @var string */
	public $link_icon_type = Icons::DESIGN;

	/** @var array */
	public $link_icon = [];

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

	/** @var string */
	public $sync_id = '';

	/** @var bool لینک «مشاهده همه» دنبال تب فعال برود */
	public $link_follows_tab = true;

	/** @var bool */
	public $original_colors = false;

	public static function from_settings( array $s ): self {
		$c = new self();

		$c->title        = self::text( $s['title'] ?? '' );
		$c->title_tag    = in_array( $s['title_tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], true ) ? $s['title_tag'] : 'h2';
		$c->icon_type    = Icons::type( $s['icon_type'] ?? '' );
		$c->icon         = is_array( $s['icon'] ?? null ) ? $s['icon'] : [];
		$c->description  = self::text( $s['description'] ?? '' );
		$c->show_divider = self::on( $s['show_divider'] ?? 'yes' );

		$c->show_link       = self::on( $s['show_link'] ?? 'yes' );
		$c->link_text       = self::text( $s['link_text'] ?? '' );
		$c->link_text_short = self::text( $s['link_text_short'] ?? '' );
		$c->link            = is_array( $s['link'] ?? null ) && '' !== self::text( $s['link']['url'] ?? '' ) ? $s['link'] : [];
		$c->link_icon_type  = Icons::type( $s['link_icon_type'] ?? '' );
		$c->link_icon       = is_array( $s['link_icon'] ?? null ) ? $s['link_icon'] : [];

		$c->show_tabs  = self::on( $s['show_tabs'] ?? 'yes' );
		$c->show_all   = self::on( $s['show_all'] ?? 'yes' );
		$c->all_text   = self::text( $s['all_text'] ?? '' );
		$c->categories = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $s['categories'] ?? [] ) ) ) ) );
		$c->order      = in_array( $s['tabs_order'] ?? '', [ self::ORDER_TREE, self::ORDER_NAME, self::ORDER_COUNT ], true ) ? $s['tabs_order'] : self::ORDER_TREE;
		$c->hide_empty = self::on( $s['hide_empty'] ?? '' );

		$c->sync_id          = sanitize_key( (string) ( $s['sync_id'] ?? '' ) );
		$c->link_follows_tab = self::on( $s['link_follows_tab'] ?? 'yes' );
		$c->original_colors  = self::on( $s['icons_original_colors'] ?? '' );

		return $c;
	}

	private static function on( $value ): bool {
		return 'yes' === $value;
	}

	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
