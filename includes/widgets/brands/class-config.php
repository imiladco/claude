<?php
namespace Tekto_Core\Widgets\Brands;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شدهٔ ویجت برندها.
 */
final class Config {

	public const LINK_ARCHIVE = 'archive';
	public const LINK_PATTERN = 'pattern';
	public const LINK_NONE    = 'none';

	public const HIGHLIGHT_CENTER = 'center';
	public const HIGHLIGHT_HOVER  = 'hover';
	public const HIGHLIGHT_NONE   = 'none';

	/** پیش‌فرض‌های طرح؛ کنترل‌ها هم همین‌ها را نشان می‌دهند */
	public const PER_VIEW_DEFAULTS = [ 'desktop' => 6, 'tablet' => 4, 'mobile' => 3 ];
	public const GAP_DEFAULTS      = [ 'desktop' => 20, 'tablet' => 16, 'mobile' => 12 ];

	/** @var string */
	public $title = '';

	/** @var string */
	public $title_tag = 'h2';

	/** @var string */
	public $icon_type = Icons::DESIGN;

	/** @var array */
	public $icon = [];

	/** @var int[] */
	public $brands = [];

	/** @var string */
	public $order = Brands_Source::ORDER_NAME;

	/** @var bool */
	public $hide_empty = true;

	/** @var bool */
	public $only_with_logo = false;

	/** @var int صفر = همه */
	public $limit = 0;

	/** @var string */
	public $image_size = 'medium';

	/** @var string */
	public $link_mode = self::LINK_ARCHIVE;

	/** @var string */
	public $link_pattern = '';

	/** @var bool */
	public $new_tab = false;

	/** @var string */
	public $highlight = self::HIGHLIGHT_CENTER;

	/** @var array<string,array{perView:float,gap:int}> */
	public $devices = [];

	/** @var bool */
	public $loop = true;

	/** @var int میلی‌ثانیه؛ صفر = خاموش */
	public $autoplay = 3000;

	/** @var int */
	public $speed = 600;

	/** @var bool */
	public $show_arrows = true;

	/** @var string */
	public $prev_icon_type = Icons::DESIGN;

	/** @var array */
	public $prev_icon = [];

	/** @var string */
	public $next_icon_type = Icons::DESIGN;

	/** @var array */
	public $next_icon = [];

	/** @var bool */
	public $original_colors = false;

	public static function from_settings( array $s, ?array $devices = null ): self {
		$c       = new self();
		$devices = $devices ?? Responsive::devices();

		$c->title     = self::text( $s['title'] ?? '' );
		$c->title_tag = in_array( $s['title_tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], true ) ? $s['title_tag'] : 'h2';
		$c->icon_type = Icons::type( $s['icon_type'] ?? '' );
		$c->icon      = is_array( $s['icon'] ?? null ) ? $s['icon'] : [];

		$c->brands         = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $s['brands'] ?? [] ) ) ) ) );
		$c->order          = in_array( $s['brands_order'] ?? '', [ Brands_Source::ORDER_NAME, Brands_Source::ORDER_COUNT, Brands_Source::ORDER_SELECTED ], true ) ? $s['brands_order'] : Brands_Source::ORDER_NAME;
		$c->hide_empty     = self::on( $s['hide_empty'] ?? 'yes' );
		$c->only_with_logo = self::on( $s['only_with_logo'] ?? '' );
		$c->limit          = max( 0, min( 200, (int) ( $s['limit'] ?? 0 ) ) );
		$c->image_size     = sanitize_key( (string) ( $s['image_size'] ?? 'medium' ) ) ?: 'medium';

		$c->link_mode    = in_array( $s['link_mode'] ?? '', [ self::LINK_ARCHIVE, self::LINK_PATTERN, self::LINK_NONE ], true ) ? $s['link_mode'] : self::LINK_ARCHIVE;
		$c->link_pattern = self::text( $s['link_pattern'] ?? '' );
		$c->new_tab      = self::on( $s['new_tab'] ?? '' );
		$c->highlight    = in_array( $s['highlight'] ?? '', [ self::HIGHLIGHT_CENTER, self::HIGHLIGHT_HOVER, self::HIGHLIGHT_NONE ], true ) ? $s['highlight'] : self::HIGHLIGHT_CENTER;

		$per_view = Responsive::resolve( $s, 'slides_per_view', $devices, self::PER_VIEW_DEFAULTS, static function ( $v ) {
			return max( 1.0, min( 12.0, round( (float) $v, 2 ) ) );
		} );
		$gap      = Responsive::resolve( $s, 'space_between', $devices, self::GAP_DEFAULTS, static function ( $v ) {
			return max( 0, min( 200, (int) $v ) );
		} );
		foreach ( array_keys( $devices ) as $device ) {
			$c->devices[ $device ] = [ 'perView' => $per_view[ $device ], 'gap' => $gap[ $device ] ];
		}

		$c->loop     = self::on( $s['loop'] ?? 'yes' );
		$c->autoplay = self::on( $s['autoplay'] ?? 'yes' ) ? max( 1000, min( 30000, (int) ( $s['autoplay_delay'] ?? 3000 ) ) ) : 0;
		$c->speed    = max( 100, min( 3000, (int) ( $s['speed'] ?? 600 ) ) );

		$c->show_arrows     = self::on( $s['show_arrows'] ?? 'yes' );
		$c->prev_icon_type  = Icons::type( $s['prev_icon_type'] ?? '' );
		$c->prev_icon       = is_array( $s['prev_icon'] ?? null ) ? $s['prev_icon'] : [];
		$c->next_icon_type  = Icons::type( $s['next_icon_type'] ?? '' );
		$c->next_icon       = is_array( $s['next_icon'] ?? null ) ? $s['next_icon'] : [];
		$c->original_colors = self::on( $s['icons_original_colors'] ?? '' );

		return $c;
	}

	/** پیکربندی سوایپر برای اسکریپت */
	public function swiper( array $devices ): array {
		$per_device = [];
		foreach ( $this->devices as $device => $d ) {
			$per_device[ $device ] = [ 'slidesPerView' => $d['perView'], 'spaceBetween' => $d['gap'] ];
		}
		$bp = Responsive::swiper_breakpoints( $per_device, $devices );

		return $bp['base'] + [
			'breakpoints'    => (object) $bp['breakpoints'],
			'loop'           => $this->loop,
			'speed'          => $this->speed,
			'centeredSlides' => self::HIGHLIGHT_CENTER === $this->highlight,
			'autoplay'       => $this->autoplay > 0 ? [ 'delay' => $this->autoplay, 'pauseOnMouseEnter' => true, 'disableOnInteraction' => false ] : false,
			'grabCursor'     => true,
			'keyboard'       => [ 'enabled' => true, 'onlyInViewport' => true ],
		];
	}

	private static function on( $value ): bool {
		return 'yes' === $value;
	}

	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
