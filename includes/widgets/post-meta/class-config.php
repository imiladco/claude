<?php
namespace Tekto_Core\Widgets\Post_Meta;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر «اطلاعات محصول».
 */
final class Config {

	public const TYPES = [ 'category', 'date', 'author', 'reading_time', 'comments', 'custom' ];

	public const DATE_FORMATS = [ 'j F Y', 'l j F Y', 'j F', 'Y/m/d', 'relative', 'custom' ];

	public const TIME_FORMATS = [ 'H:i', 'g:i A', 'custom' ];

	public const SEP_LINE = 'line';
	public const SEP_DOT  = 'dot';
	public const SEP_TEXT = 'text';
	public const SEP_NONE = 'none';

	/** @var string auto | current */
	public $source = 'auto';

	/** @var string plain | boxed */
	public $shape = 'plain';

	public $sep = self::SEP_LINE;
	public $sep_text = '/';
	public $persian_digits = true;

	/** @var array<int,array> */
	public $items = [];

	public static function from_settings( array $s ): self {
		$c = new self();

		$c->source         = 'current' === ( $s['source'] ?? '' ) ? 'current' : 'auto';
		$c->shape          = 'boxed' === ( $s['shape'] ?? '' ) ? 'boxed' : 'plain';
		$c->sep            = in_array( $s['separator'] ?? '', [ self::SEP_DOT, self::SEP_TEXT, self::SEP_NONE ], true ) ? $s['separator'] : self::SEP_LINE;
		$c->sep_text       = trim( (string) ( $s['sep_text'] ?? '' ) ) ?: '/';
		$c->persian_digits = 'yes' === ( $s['persian_digits'] ?? 'yes' );

		foreach ( (array) ( $s['items'] ?? [] ) as $i => $row ) {
			if ( ! is_array( $row ) || ! in_array( $row['type'] ?? '', self::TYPES, true ) ) {
				continue;
			}
			$c->items[] = self::item( $row, $i );
		}

		return $c;
	}

	private static function item( array $r, int $i ): array {
		$text  = static function ( string $key, string $default = '' ) use ( $r ): string {
			$v = isset( $r[ $key ] ) && is_scalar( $r[ $key ] ) ? trim( (string) $r[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};
		$on    = static function ( string $key, bool $default ) use ( $r ): bool {
			return array_key_exists( $key, $r ) ? 'yes' === $r[ $key ] : $default;
		};
		$media = is_array( $r['default_avatar'] ?? null ) ? $r['default_avatar'] : [];
		$link  = is_array( $r['link'] ?? null ) ? $r['link'] : [];
		$icon  = (string) ( $r['icon_type'] ?? 'auto' );

		return [
			'id'          => sanitize_html_class( (string) ( $r['_id'] ?? 'i' . $i ) ),
			'type'        => $r['type'],
			'shape'       => in_array( $r['shape'] ?? '', [ 'plain', 'boxed' ], true ) ? $r['shape'] : '',
			'before'      => $text( 'before' ),
			'icon_type'   => in_array( $icon, [ 'auto', Icons::NONE, Icons::DESIGN, Icons::CUSTOM ], true ) ? $icon : 'auto',
			'icon'        => is_array( $r['icon'] ?? null ) ? $r['icon'] : [],
			'hide_mobile' => $on( 'hide_mobile', false ),
			'linked'      => $on( 'linked', false ),

			// دسته
			'taxonomy'    => sanitize_key( (string) ( $r['taxonomy'] ?? 'auto' ) ) ?: 'auto',
			'terms'       => 'all' === ( $r['terms'] ?? '' ) ? 'all' : 'one',
			'terms_sep'   => (string) ( $r['terms_sep'] ?? '' ) !== '' ? (string) $r['terms_sep'] : '، ',

			// تاریخ
			'date_source' => 'modified' === ( $r['date_source'] ?? '' ) ? 'modified' : 'published',
			'calendar'    => 'gregorian' === ( $r['calendar'] ?? '' ) ? 'gregorian' : 'jalali',
			'date_format' => in_array( $r['date_format'] ?? '', self::DATE_FORMATS, true ) ? $r['date_format'] : 'j F Y',
			'date_custom' => $text( 'date_custom', 'j F Y' ),
			'date_style'  => 'icon' === ( $r['date_style'] ?? '' ) ? 'icon' : 'datetime',
			'show_time'   => $on( 'show_time', true ) && 'icon' !== ( $r['date_style'] ?? '' ),
			'time_format' => in_array( $r['time_format'] ?? '', self::TIME_FORMATS, true ) ? $r['time_format'] : 'H:i',
			'time_custom' => $text( 'time_custom', 'H:i' ),
			'dt_sep'      => isset( $r['dt_sep'] ) && is_scalar( $r['dt_sep'] ) && '' !== (string) $r['dt_sep'] ? (string) $r['dt_sep'] : '،',

			// نویسنده
			'avatar'        => $on( 'avatar', true ),
			'avatar_source' => 'default' === ( $r['avatar_source'] ?? '' ) ? 'default' : 'auto',
			'default_avatar' => [ 'id' => absint( $media['id'] ?? 0 ), 'url' => trim( (string) ( $media['url'] ?? '' ) ) ],

			// زمان مطالعه
			'wpm'         => max( 50, min( 1000, (int) ( $r['wpm'] ?? 200 ) ?: 200 ) ),
			'rt_meta'     => sanitize_key( (string) ( $r['rt_meta'] ?? '' ) ),
			'rt_text'     => $text( 'rt_text', __( '%s دقیقه مطالعه', 'tekto-core' ) ),
			'rt_style'    => 'badge' === ( $r['rt_style'] ?? '' ) ? 'badge' : 'inline',
			'rt_badge_label' => $text( 'rt_badge_label' ),

			// دیدگاه
			'cm_text'     => $text( 'cm_text', __( '%s دیدگاه', 'tekto-core' ) ),
			'cm_zero'     => $text( 'cm_zero', __( 'بدون دیدگاه', 'tekto-core' ) ),

			// سفارشی
			'text'        => $text( 'text' ),
			'url'         => trim( (string) ( $link['url'] ?? '' ) ),
			'new_tab'     => ! empty( $link['is_external'] ),
		];
	}
}
