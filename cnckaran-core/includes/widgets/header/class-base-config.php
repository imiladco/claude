<?php
namespace Cnckaran_Core\Widgets\Header;

use Cnckaran_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بخش مشترک پیکربندی سربرگ‌های اسلایدر: عنوان، توضیح، لینک، همگام‌سازی.
 */
abstract class Base_Config {

	/** @var string */
	public $title = '';

	/** @var string */
	public $title_tag = 'h2';

	/** @var string */
	public $icon_type = Icons::DESIGN;

	/** @var array */
	public $icon = [];

	/** @var string نام آیکون طرح */
	public $icon_design = 'flame';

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

	/** @var string */
	public $sync_id = '';

	/** @var bool لینک «مشاهده همه» دنبال گزینهٔ فعال برود */
	public $link_follows_tab = true;

	/** @var bool */
	public $original_colors = false;

	protected static function fill_header( self $c, array $s ): void {
		$c->title        = self::text( $s['title'] ?? '' );
		$c->title_tag    = in_array( $s['title_tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], true ) ? $s['title_tag'] : 'h2';
		$c->icon_type    = Icons::type( $s['icon_type'] ?? '' );
		$c->icon         = is_array( $s['icon'] ?? null ) ? $s['icon'] : [];
		$c->icon_design  = in_array( $s['icon_design'] ?? '', Icons::names(), true ) ? $s['icon_design'] : 'flame';
		$c->description  = self::text( $s['description'] ?? '' );
		$c->show_divider = self::on( $s['show_divider'] ?? 'yes' );

		$c->show_link       = self::on( $s['show_link'] ?? 'yes' );
		$c->link_text       = self::text( $s['link_text'] ?? '' );
		$c->link_text_short = self::text( $s['link_text_short'] ?? '' );
		$c->link            = is_array( $s['link'] ?? null ) && '' !== self::text( $s['link']['url'] ?? '' ) ? $s['link'] : [];
		$c->link_icon_type  = Icons::type( $s['link_icon_type'] ?? '' );
		$c->link_icon       = is_array( $s['link_icon'] ?? null ) ? $s['link_icon'] : [];

		$c->sync_id          = sanitize_key( (string) ( $s['sync_id'] ?? '' ) );
		$c->link_follows_tab = self::on( $s['link_follows_tab'] ?? 'yes' );
		$c->original_colors  = self::on( $s['icons_original_colors'] ?? '' );
	}

	protected static function on( $value ): bool {
		return 'yes' === $value;
	}

	protected static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
