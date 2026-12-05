<?php
namespace Tekto_Core\Widgets\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر «توضیحات و محتوا».
 */
final class Config {

	public const SOURCES = [ 'auto', 'short', 'excerpt', 'custom' ];

	/** @var string auto | short | excerpt | custom */
	public $source = 'auto';
	public $custom = '';
	public $words = 0;
	public $the_content = false;

	/* بهبود خروجی */
	public $table_scroll = true;
	public $table_cards = true;
	public $skip_featured = true;
	public $heading_ids = true;
	public $external_new_tab = true;
	public $lazy_images = true;

	/* باز و بسته */
	public $collapse = false;
	public $more_text = '';
	public $less_text = '';
	public $show_less = true;

	/** @var string link | button | bar — ظاهر دکمه */
	public $toggle_style = 'link';

	public $empty_text = '';

	public static function from_settings( array $s ): self {
		$c  = new self();
		$on = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};

		$c->source      = in_array( $s['source'] ?? '', self::SOURCES, true ) ? $s['source'] : 'auto';
		$c->custom      = (string) ( $s['custom_content'] ?? '' );
		$c->words       = max( 0, min( 2000, (int) ( $s['words_limit'] ?? 0 ) ) );
		$c->the_content = $on( 'the_content_filters', false );

		$c->table_scroll     = $on( 'table_scroll', true );
		$c->table_cards      = $on( 'table_cards', true );
		$c->skip_featured    = $on( 'skip_featured', true );
		$c->heading_ids      = $on( 'heading_ids', true );
		$c->external_new_tab = $on( 'external_new_tab', true );
		$c->lazy_images      = $on( 'lazy_images', true );

		$c->collapse  = $on( 'collapse', false );
		$c->more_text = trim( (string) ( $s['more_text'] ?? '' ) ) ?: __( 'مشاهده بیشتر', 'tekto-core' );
		$c->less_text = trim( (string) ( $s['less_text'] ?? '' ) ) ?: __( 'بستن', 'tekto-core' );
		$c->show_less = $on( 'show_less', true );
		$c->toggle_style = in_array( $s['toggle_style'] ?? '', [ 'link', 'button', 'bar' ], true ) ? $s['toggle_style'] : 'link';

		$c->empty_text = trim( (string) ( $s['empty_text'] ?? '' ) );

		return $c;
	}
}
