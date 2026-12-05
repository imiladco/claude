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

	/* رفتار اسلایدر موبایل */
	public $loop = true;
	public $dots = true;
	public $arrows = false;
	public $autoplay = 0;
	public $pause_on_hover = true;
	public $drag = true;
	public $speed = 500;
	public $aria_label = '';

	/**
	 * تعداد نقطه‌های اسلایدر یک دستگاه؛ مستقل از عرض: با n کارت و pv کارت
	 * در دید، بیشترین جابه‌جایی دقیقاً n - pv قدم است (همان حساب اسکریپت).
	 */
	public static function dot_count( int $slides, float $pv ): int {
		if ( $slides < 2 || $pv <= 0 ) {
			return 0;
		}
		$n = (int) max( 0, ceil( $slides - $pv - 0.01 ) ) + 1;

		return $n >= 2 ? $n : 0;
	}

	/** بیشترین تعداد نقطه میان دستگاه‌های اسلایدری (نقطه‌های چاپ‌شده در سرور) */
	public function slider_dots( int $total ): int {
		$max = 0;
		foreach ( $this->devices as $d ) {
			if ( self::MODE_SLIDER === $d['mode'] ) {
				$max = max( $max, self::dot_count( min( $total, (int) $d['count'] ?: $total ), (float) $d['pv'] ) );
			}
		}

		return $this->dots ? $max : 0;
	}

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

		$center   = max( 30.0, min( 90.0, round( (float) ( $s['center_width'] ?? '' ?: 49 ), 2 ) ) );
		$gap      = max( 0, min( 120, (int) ( '' !== (string) ( $s['gap'] ?? '' ) ? $s['gap'] : 36 ) ) );
		$m_gap    = max( 0, min( 120, (int) ( '' !== (string) ( $s['mobile_gap'] ?? '' ) ? $s['mobile_gap'] : 16 ) ) );
		$m_count  = max( 1, min( self::MAX_ITEMS, (int) ( $s['mobile_count'] ?? 6 ) ?: 6 ) );
		$m_pv     = max( 1.0, min( 6.0, round( (float) ( $s['per_view'] ?? 1 ) ?: 1, 2 ) ) );
		$m_card   = self::CARD_NORMAL === ( $s['slider_card'] ?? '' ) ? self::CARD_NORMAL : self::CARD_FEATURED;
		$tablet   = 'mobile' === ( $s['tablet_layout'] ?? '' ) ? 'mobile' : 'desktop';

		// دسکتاپ (و لپ‌تاپ، و تبلت مگر «مثل موبایل»): سه کارت ثابت؛ موبایل: اسلایدر
		foreach ( array_keys( $devices ) as $device ) {
			$mobile = 0 === strpos( $device, 'mobile' ) || ( 0 === strpos( $device, 'tablet' ) && 'mobile' === $tablet );

			$c->devices[ $device ] = $mobile
				? [ 'mode' => self::MODE_SLIDER, 'card' => $m_card, 'pv' => $m_pv, 'center' => $center, 'gap' => $m_gap, 'count' => $m_count ]
				: [ 'mode' => self::MODE_SPOTLIGHT, 'card' => self::CARD_FEATURED, 'pv' => 3.0, 'center' => $center, 'gap' => $gap, 'count' => 3 ];
		}

		// یک کوئری با بیشترین تعداد؛ هر دستگاه بقیه را پنهان می‌کند
		$c->count = max( array_column( $c->devices, 'count' ) );

		$c->loop           = $on( 'loop', true );
		$c->autoplay       = max( 0, min( 30, (float) ( $s['autoplay'] ?? 0 ) ) );
		$c->pause_on_hover = $on( 'pause_on_hover', true );
		$c->drag           = $on( 'drag', true );
		$c->dots           = $on( 'show_dots', true );
		$c->arrows         = $on( 'show_arrows', false );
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

	/** کارت وسطِ سه کارت ثابت = دومین مقاله */
	public function start_index( int $count ): int {
		return $count > 1 ? 1 : 0;
	}

	private static function ids( $raw ): array {
		$raw = is_array( $raw ) ? $raw : ( '' === $raw || null === $raw ? [] : explode( ',', (string) $raw ) );
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) );

		return array_slice( $ids, 0, 50 );
	}
}
