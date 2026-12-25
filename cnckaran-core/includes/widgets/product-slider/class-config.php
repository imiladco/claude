<?php
namespace Cnckaran_Core\Widgets\Product_Slider;

use Cnckaran_Core\Products\Query_Options;
use Cnckaran_Core\Support\Icons;
use Cnckaran_Core\Support\Responsive;
use Cnckaran_Core\Support\Skeleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شدهٔ اسلایدر محصولات.
 */
final class Config extends Query_Options {

	/** پیش‌فرض‌های طرح؛ کنترل‌ها هم همین‌ها را نشان می‌دهند */
	public const PER_VIEW_DEFAULTS = [ 'desktop' => 4, 'tablet' => 3, 'mobile' => 1.55 ];
	public const GAP_DEFAULTS      = [ 'desktop' => 16, 'tablet' => 16, 'mobile' => 12 ];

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

	/** @var bool اسکلتون در اولین بارگذاری صفحه */
	public $skeleton_load = true;

	/** @var bool اسکلتون هنگام عوض شدن فیلتر */
	public $skeleton_filter = true;

	/** @var bool درخشش پشت تصویری که هنوز نرسیده */
	public $skeleton_images = true;

	/** @var bool پیش‌نمایش ثابت؛ فقط در ویرایشگر اثر دارد */
	public $skeleton_preview = false;

	/** @var array[] قطعه‌های اسکلتون */
	public $skeleton_items = [];

	/** @var string */
	public $empty_desc = '';

	/** @var string */
	public $empty_button = '';

	/**
	 * @param array<string,int|null>|null $devices خروجی Responsive::devices()؛ null = خودش می‌خواند
	 */
	public static function from_settings( array $s, ?array $devices = null ): self {
		$c       = new self();
		$devices = $devices ?? Responsive::devices();

		self::fill_query( $c, $s );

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

		$c->skeleton_load    = self::on( $s['skeleton_load'] ?? 'yes' );
		$c->skeleton_filter  = self::on( $s['skeleton_filter'] ?? 'yes' );
		$c->skeleton_images  = self::on( $s['skeleton_images'] ?? 'yes' );
		$c->skeleton_preview = self::on( $s['skeleton_preview'] ?? '' );
		$c->skeleton_items   = is_array( $s['skeleton_items'] ?? null ) ? $s['skeleton_items'] : Skeleton::defaults();

		$c->empty_desc   = is_scalar( $s['empty_desc'] ?? '' ) ? trim( (string) ( $s['empty_desc'] ?? '' ) ) : '';
		$c->empty_button = is_scalar( $s['empty_button'] ?? '' ) ? trim( (string) ( $s['empty_button'] ?? '' ) ) : '';

		return $c;
	}

	/** تعداد کارت اسکلتون: پُر کردن بزرگ‌ترین نما */
	public function skeleton_count(): int {
		return (int) max( 1, ceil( max( array_column( $this->devices, 'perView' ) ?: [ 1 ] ) ) );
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
}
