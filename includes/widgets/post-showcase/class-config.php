<?php
namespace Tekto_Core\Widgets\Post_Showcase;

use Tekto_Core\Support\Responsive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر ویترین مقالات.
 */
final class Config {

	public const MAX_ITEMS = 24;

	public const SOURCES = [ 'latest', 'terms', 'manual', 'related' ];

	public const ORDERBY = [ 'date', 'modified', 'title', 'comment_count', 'rand', 'menu_order' ];

	public const MODE_SPOTLIGHT = 'spotlight';
	public const MODE_SLIDER    = 'slider';

	public const CARD_NORMAL   = 'normal';
	public const CARD_FEATURED = 'featured';

	/** پیش‌فرض‌های هر دستگاه (طبق طرح: دسکتاپ کارت ویژه وسط، موبایل اسلایدر کارت ویژه) */
	public const DEFAULTS = [
		'mode'   => [ 'desktop' => self::MODE_SPOTLIGHT, 'mobile' => self::MODE_SLIDER ],
		'card'   => [ 'desktop' => self::CARD_FEATURED ],
		'pv'     => [ 'desktop' => 3, 'tablet' => 2, 'mobile' => 1 ],
		'center' => [ 'desktop' => 49 ],
		'gap'    => [ 'desktop' => 36, 'mobile' => 16 ],
		'count'  => [ 'desktop' => 3, 'mobile' => 6 ],
	];

	public $listing_id = 0;
	public $featured_listing_id = 0;

	/* کوئری */
	public $source = 'latest';
	public $post_type = 'post';
	public $count = 6;
	public $offset = 0;
	public $orderby = 'date';
	public $order = 'DESC';
	/** @var int[] */
	public $categories = [];
	/** @var int[] */
	public $tags = [];
	public $include_children = true;
	/** @var int[] */
	public $manual_ids = [];
	public $exclude_current = true;
	public $ignore_sticky = true;
	public $empty_text = '';

	/**
	 * دستگاه => تنظیمات نمایش
	 *
	 * @var array<string,array{mode:string,card:string,pv:float,center:float,gap:int,count:int}>
	 */
	public $devices = [];

	/* رفتار */
	public $start = 'second';
	public $loop = true;
	/** @var bool حالت «ویژه وسط» بچرخد؛ خاموش = سه کارت ثابت (طرح) */
	public $rotate = false;
	public $autoplay = 0;
	public $pause_on_hover = true;
	public $drag = true;
	public $side_click = 'activate';
	public $speed = 500;
	public $aria_label = '';

	public static function from_settings( array $s, ?array $devices = null ): self {
		$c       = new self();
		$devices = $devices ?? Responsive::devices();
		$on      = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};

		$c->listing_id          = absint( $s['listing_id'] ?? 0 );
		$c->featured_listing_id = absint( $s['featured_listing_id'] ?? 0 );

		$c->source    = in_array( $s['source'] ?? '', self::SOURCES, true ) ? $s['source'] : 'latest';
		$c->post_type = sanitize_key( (string) ( $s['post_type'] ?? 'post' ) ) ?: 'post';
		$c->offset    = max( 0, min( 100, (int) ( $s['offset'] ?? 0 ) ) );
		$c->orderby   = in_array( $s['orderby'] ?? '', self::ORDERBY, true ) ? $s['orderby'] : 'date';
		$c->order     = 'ASC' === ( $s['order'] ?? '' ) ? 'ASC' : 'DESC';

		$c->categories       = self::ids( $s['categories'] ?? [] );
		$c->tags             = self::ids( $s['tags'] ?? [] );
		$c->include_children = $on( 'include_children', true );
		$c->manual_ids       = self::ids( $s['manual_ids'] ?? [] );
		$c->exclude_current  = $on( 'exclude_current', true );
		$c->ignore_sticky    = $on( 'ignore_sticky', true );
		$c->empty_text       = trim( (string) ( $s['empty_text'] ?? '' ) );

		$mode   = Responsive::resolve( $s, 'display_mode', $devices, self::DEFAULTS['mode'], static function ( $v ) {
			return self::MODE_SLIDER === $v ? self::MODE_SLIDER : self::MODE_SPOTLIGHT;
		} );
		$card   = Responsive::resolve( $s, 'slider_card', $devices, self::DEFAULTS['card'], static function ( $v ) {
			return self::CARD_NORMAL === $v ? self::CARD_NORMAL : self::CARD_FEATURED;
		} );
		$pv     = Responsive::resolve( $s, 'per_view', $devices, self::DEFAULTS['pv'], static function ( $v ) {
			return max( 1.0, min( 6.0, round( (float) $v, 2 ) ) );
		} );
		$center = Responsive::resolve( $s, 'center_width', $devices, self::DEFAULTS['center'], static function ( $v ) {
			return max( 30.0, min( 90.0, round( (float) $v, 2 ) ) );
		} );
		$gap    = Responsive::resolve( $s, 'gap', $devices, self::DEFAULTS['gap'], static function ( $v ) {
			return max( 0, min( 120, (int) $v ) );
		} );
		$count  = Responsive::resolve( $s, 'items_count', $devices, self::DEFAULTS['count'], static function ( $v ) {
			return max( 1, min( self::MAX_ITEMS, (int) $v ?: 1 ) );
		} );

		foreach ( array_keys( $devices ) as $device ) {
			$c->devices[ $device ] = [
				'mode'   => $mode[ $device ],
				'card'   => $card[ $device ],
				'pv'     => $pv[ $device ],
				'center' => $center[ $device ],
				'gap'    => $gap[ $device ],
				'count'  => $count[ $device ],
			];
		}

		// یک کوئری با بیشترین تعداد؛ هر دستگاه بقیه را پنهان می‌کند
		$c->count = max( array_column( $c->devices, 'count' ) );

		$c->start          = 'first' === ( $s['start'] ?? '' ) ? 'first' : 'second';
		$c->loop           = $on( 'loop', true );
		$c->rotate         = $on( 'spotlight_rotate', false );
		$c->autoplay       = max( 0, min( 30, (float) ( $s['autoplay'] ?? 0 ) ) );
		$c->pause_on_hover = $on( 'pause_on_hover', true );
		$c->drag           = $on( 'drag', true );
		$c->side_click     = 'link' === ( $s['side_click'] ?? '' ) ? 'link' : 'activate';
		$c->speed          = max( 0, min( 2000, (int) ( $s['speed'] ?? 500 ) ) );
		$c->aria_label     = trim( (string) ( $s['aria_label'] ?? '' ) ) ?: __( 'مقالات', 'tekto-core' );
		if ( '' === $c->empty_text ) {
			$c->empty_text = __( 'مقاله‌ای پیدا نشد.', 'tekto-core' );
		}

		return $c;
	}

	/** کارت ویژه در هیچ دستگاهی لازم است؟ */
	public function needs( string $card ): bool {
		foreach ( $this->devices as $d ) {
			if ( self::MODE_SPOTLIGHT === $d['mode'] ) {
				return true; // کارت فعال ویژه، کناری‌ها معمولی
			}
			if ( $d['card'] === $card ) {
				return true;
			}
		}

		return false;
	}

	/** شروع از دومی فقط وقتی حالت ویژه‌ای هست و بیش از یک مقاله */
	public function start_index( int $count ): int {
		return ( 'second' === $this->start || ! $this->rotate ) && $count > 1 ? 1 : 0;
	}

	private static function ids( $raw ): array {
		$raw = is_array( $raw ) ? $raw : ( '' === $raw || null === $raw ? [] : explode( ',', (string) $raw ) );
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) );

		return array_slice( $ids, 0, 50 );
	}
}
