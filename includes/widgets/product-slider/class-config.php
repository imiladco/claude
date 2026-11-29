<?php
namespace Tekto_Core\Widgets\Product_Slider;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شدهٔ اسلایدر محصولات.
 */
final class Config {

	public const ORDERBY = [ 'date', 'title', 'price', 'price-desc', 'popularity', 'rating', 'menu_order', 'rand' ];

	public const MAX_ITEMS = 48;

	/** پیش‌فرض‌های طرح؛ کنترل‌ها هم همین‌ها را نشان می‌دهند */
	public const PER_VIEW_DEFAULTS = [ 'desktop' => 4, 'tablet' => 3, 'mobile' => 1.85 ];
	public const GAP_DEFAULTS      = [ 'desktop' => 20, 'tablet' => 16, 'mobile' => 15 ];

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

	/** @var array<string,array{perView:float,perGroup:int,gap:int}> هر دستگاه */
	public $devices = [];

	/** @var bool */
	public $loop = false;

	/** @var int میلی‌ثانیه؛ صفر = خاموش */
	public $autoplay = 0;

	/** @var bool */
	public $pause_on_hover = true;

	/** @var int */
	public $speed = 500;

	/** @var bool */
	public $grab_cursor = true;

	/** @var bool */
	public $keyboard = true;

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

	/** @var string */
	public $sync_id = '';

	/** @var string */
	public $empty_text = '';

	/**
	 * @param array<string,int|null>|null $devices خروجی Responsive::devices()؛ null = خودش می‌خواند
	 */
	public static function from_settings( array $s, ?array $devices = null ): self {
		$c       = new self();
		$devices = $devices ?? Responsive::devices();

		$c->listing_id        = absint( $s['listing_id'] ?? 0 );
		$c->count             = max( 1, min( self::MAX_ITEMS, (int) ( $s['posts_per_page'] ?? 8 ) ) );
		$c->orderby           = in_array( $s['orderby'] ?? '', self::ORDERBY, true ) ? $s['orderby'] : 'date';
		$c->order             = 'ASC' === strtoupper( (string) ( $s['order'] ?? 'DESC' ) ) ? 'ASC' : 'DESC';
		$c->hide_out_of_stock = self::on( $s['hide_out_of_stock'] ?? '' );
		$c->categories        = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $s['categories'] ?? [] ) ) ) ) );
		$c->include_children  = self::on( $s['include_children'] ?? 'yes' );
		$c->on_sale           = self::on( $s['on_sale'] ?? '' );

		$per_view  = Responsive::resolve( $s, 'slides_per_view', $devices, self::PER_VIEW_DEFAULTS, static function ( $v ) {
			return max( 1.0, min( 12.0, round( (float) $v, 2 ) ) );
		} );
		$per_group = Responsive::resolve( $s, 'slides_per_group', $devices, 1, static function ( $v ) {
			return max( 1, min( 12, (int) $v ) );
		} );
		$gap       = Responsive::resolve( $s, 'space_between', $devices, self::GAP_DEFAULTS, static function ( $v ) {
			return max( 0, min( 200, (int) $v ) );
		} );

		foreach ( array_keys( $devices ) as $device ) {
			$c->devices[ $device ] = [
				'perView'  => $per_view[ $device ],
				'perGroup' => min( $per_group[ $device ], max( 1, (int) floor( $per_view[ $device ] ) ) ),
				'gap'      => $gap[ $device ],
			];
		}

		$c->loop           = self::on( $s['loop'] ?? '' );
		$c->autoplay       = self::on( $s['autoplay'] ?? '' ) ? max( 1000, min( 30000, (int) ( $s['autoplay_delay'] ?? 4000 ) ) ) : 0;
		$c->pause_on_hover = self::on( $s['pause_on_hover'] ?? 'yes' );
		$c->speed          = max( 100, min( 3000, (int) ( $s['speed'] ?? 500 ) ) );
		$c->grab_cursor    = self::on( $s['grab_cursor'] ?? 'yes' );
		$c->keyboard       = self::on( $s['keyboard'] ?? 'yes' );

		$c->prev_icon_type  = Icons::type( $s['prev_icon_type'] ?? '' );
		$c->prev_icon       = is_array( $s['prev_icon'] ?? null ) ? $s['prev_icon'] : [];
		$c->next_icon_type  = Icons::type( $s['next_icon_type'] ?? '' );
		$c->next_icon       = is_array( $s['next_icon'] ?? null ) ? $s['next_icon'] : [];
		$c->original_colors = self::on( $s['arrows_original_colors'] ?? '' );

		$c->sync_id    = sanitize_key( (string) ( $s['sync_id'] ?? '' ) );
		$c->empty_text = is_scalar( $s['empty_text'] ?? '' ) ? trim( (string) ( $s['empty_text'] ?? '' ) ) : '';

		return $c;
	}

	/** پیکربندی سوایپر برای اسکریپت */
	public function swiper( array $devices ): array {
		$per_device = [];
		foreach ( $this->devices as $device => $d ) {
			$per_device[ $device ] = [
				'slidesPerView'  => $d['perView'],
				'slidesPerGroup' => $d['perGroup'],
				'spaceBetween'   => $d['gap'],
			];
		}

		$bp = Responsive::swiper_breakpoints( $per_device, $devices );

		return $bp['base'] + [
			'breakpoints' => (object) $bp['breakpoints'],
			'loop'        => $this->loop,
			'speed'       => $this->speed,
			'autoplay'    => $this->autoplay > 0 ? [ 'delay' => $this->autoplay, 'pauseOnMouseEnter' => $this->pause_on_hover, 'disableOnInteraction' => false ] : false,
			'grabCursor'  => $this->grab_cursor,
			'keyboard'    => [ 'enabled' => $this->keyboard, 'onlyInViewport' => true ],
		];
	}

	private static function on( $value ): bool {
		return 'yes' === $value;
	}
}
