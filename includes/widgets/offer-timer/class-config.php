<?php
namespace Tekto_Core\Widgets\Offer_Timer;

use Tekto_Core\Products\Sale_Deadline;
use Tekto_Core\Support\Countdown;
use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شدهٔ تایمر آفر.
 */
final class Config {

	public const SOURCE_SALE     = 'sale';
	public const SOURCE_DATE     = 'date';
	public const SOURCE_DURATION = 'duration';

	public const SCOPE_ALL        = 'all';
	public const SCOPE_CATEGORIES = 'categories';
	public const SCOPE_PRODUCTS   = 'products';
	public const SCOPE_CURRENT    = 'current';

	public const PER_EVERYONE = 'everyone';
	public const PER_VISITOR  = 'visitor';

	public const END_HIDE       = 'hide';
	public const END_MESSAGE    = 'message';
	public const END_HIDE_TIMER = 'hide_timer';
	public const END_ZERO       = 'zero';

	/* ---------- منبع زمان ---------- */

	/** @var string */
	public $source = self::SOURCE_SALE;

	/** @var string */
	public $scope = self::SCOPE_ALL;

	/** @var int[] */
	public $categories = [];

	/** @var int[] */
	public $products = [];

	/** @var string */
	public $pick = Sale_Deadline::PICK_LATEST;

	/** @var int|null ثانیهٔ یونیکس */
	public $end_date = null;

	/** @var int|null */
	public $start_date = null;

	/** @var int ثانیه */
	public $duration = 0;

	/** @var string */
	public $per = self::PER_EVERYONE;

	/** @var int|null شروع چرخه‌ها در حالت «برای همه» */
	public $anchor = null;

	/** @var bool */
	public $restart = false;

	/** @var int فاصلهٔ تکرار در حالت تاریخ */
	public $repeat = 0;

	/** @var string */
	public $end_action = self::END_HIDE;

	/** @var string */
	public $end_text = '';

	/* ---------- نمایش تایمر ---------- */

	/** @var string[] */
	public $units = [ 'days', 'hours', 'minutes', 'seconds' ];

	/** @var bool */
	public $hide_empty_days = false;

	/** @var bool */
	public $pad = true;

	/** @var bool */
	public $persian = true;

	/** @var string */
	public $separator = ':';

	/** @var bool */
	public $labels = false;

	/** @var array<string,string> */
	public $label_text = [];

	/** @var bool بزرگ‌ترین واحد سمت چپ (مثل طرح) */
	public $ltr = true;

	/** @var int ثانیه؛ صفر = خاموش */
	public $urgent = 0;

	/* ---------- عنوان، آیکون‌ها، لینک ---------- */

	/** @var string */
	public $title = '';

	/** @var string */
	public $title_tag = 'h2';

	/** @var array */
	public $title_link = [];

	/** @var string */
	public $title_icon_type = Icons::DESIGN;

	/** @var array */
	public $title_icon = [];

	/** @var string */
	public $timer_icon_type = Icons::DESIGN;

	/** @var array */
	public $timer_icon = [];

	/** @var bool آیکون تایمر بعد از اعداد (در RTL یعنی سمت چپ) */
	public $timer_icon_after = true;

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
	public $show_divider = true;

	/** @var bool */
	public $original_colors = false;

	public static function from_settings( array $s, ?\DateTimeZone $tz = null ): self {
		$c = new self();

		$c->source = self::choice( $s['source'] ?? '', [ self::SOURCE_SALE, self::SOURCE_DATE, self::SOURCE_DURATION ], self::SOURCE_SALE );
		$c->scope  = self::choice( $s['sale_scope'] ?? '', [ self::SCOPE_ALL, self::SCOPE_CATEGORIES, self::SCOPE_PRODUCTS, self::SCOPE_CURRENT ], self::SCOPE_ALL );
		$c->pick   = self::choice( $s['sale_pick'] ?? '', [ Sale_Deadline::PICK_LATEST, Sale_Deadline::PICK_EARLIEST ], Sale_Deadline::PICK_LATEST );

		$c->categories = self::ids( $s['sale_categories'] ?? [] );
		$c->products   = self::ids( $s['sale_products'] ?? '' );

		$c->end_date   = self::date( $s['end_date'] ?? '', $tz );
		$c->start_date = self::date( $s['start_date'] ?? '', $tz );
		$c->anchor     = self::date( $s['cycle_anchor'] ?? '', $tz );
		$c->duration   = Countdown::duration( (int) ( $s['duration_days'] ?? 0 ), (int) ( $s['duration_hours'] ?? 0 ), (int) ( $s['duration_minutes'] ?? 0 ) );
		$c->per        = self::choice( $s['duration_per'] ?? '', [ self::PER_EVERYONE, self::PER_VISITOR ], self::PER_EVERYONE );
		$c->restart    = self::on( $s['restart'] ?? '' );
		$c->repeat     = Countdown::duration( (int) ( $s['repeat_days'] ?? 0 ), (int) ( $s['repeat_hours'] ?? 0 ), (int) ( $s['repeat_minutes'] ?? 0 ) );
		$c->end_action = self::choice( $s['end_action'] ?? '', [ self::END_HIDE, self::END_MESSAGE, self::END_HIDE_TIMER, self::END_ZERO ], self::END_HIDE );
		$c->end_text   = self::text( $s['end_text'] ?? '' );

		$units = [];
		foreach ( array_keys( Countdown::UNITS ) as $unit ) {
			if ( self::on( $s[ 'show_' . $unit ] ?? 'yes' ) ) {
				$units[] = $unit;
			}
		}
		$c->units = $units ?: [ 'seconds' ];

		$c->hide_empty_days = self::on( $s['hide_empty_days'] ?? '' );
		$c->pad             = self::on( $s['leading_zero'] ?? 'yes' );
		$c->persian         = 'en' !== ( $s['digits'] ?? 'fa' );
		$c->separator       = self::text( $s['separator'] ?? ':' );
		$c->labels          = self::on( $s['show_labels'] ?? '' );
		$c->ltr             = 'rtl' !== ( $s['units_order'] ?? 'ltr' );
		$c->urgent          = max( 0, (int) round( (float) ( $s['urgent_hours'] ?? 0 ) * 3600 ) );

		$defaults = [ 'days' => __( 'روز', 'tekto-core' ), 'hours' => __( 'ساعت', 'tekto-core' ), 'minutes' => __( 'دقیقه', 'tekto-core' ), 'seconds' => __( 'ثانیه', 'tekto-core' ) ];
		foreach ( $defaults as $unit => $label ) {
			$value                   = self::text( $s[ 'label_' . $unit ] ?? '' );
			$c->label_text[ $unit ] = '' !== $value ? $value : $label;
		}

		$c->title      = self::text( $s['title'] ?? '' );
		$c->title_tag  = self::choice( $s['title_tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], 'h2' );
		$c->title_link = self::url( $s['title_link'] ?? [] );

		$c->title_icon_type  = Icons::type( $s['title_icon_type'] ?? '' );
		$c->title_icon       = is_array( $s['title_icon'] ?? null ) ? $s['title_icon'] : [];
		$c->timer_icon_type  = Icons::type( $s['timer_icon_type'] ?? '' );
		$c->timer_icon       = is_array( $s['timer_icon'] ?? null ) ? $s['timer_icon'] : [];
		$c->timer_icon_after = 'before' !== ( $s['timer_icon_position'] ?? 'after' );

		$c->show_link       = self::on( $s['show_link'] ?? 'yes' );
		$c->link_text       = self::text( $s['link_text'] ?? '' );
		$c->link_text_short = self::text( $s['link_text_short'] ?? '' );
		$c->link            = self::url( $s['link'] ?? [] );
		$c->link_icon_type  = Icons::type( $s['link_icon_type'] ?? '' );
		$c->link_icon       = is_array( $s['link_icon'] ?? null ) ? $s['link_icon'] : [];
		$c->show_divider    = self::on( $s['show_divider'] ?? 'yes' );
		$c->original_colors = self::on( $s['icons_original_colors'] ?? '' );

		return $c;
	}

	/** لیست شناسه از آرایه یا رشتهٔ «۱۲, ۳۴» */
	private static function ids( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\s,،]+/u', $value );
		}

		return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
	}

	/** تاریخ کنترل DATE_TIME المنتور (به وقت سایت) → ثانیهٔ یونیکس */
	private static function date( $value, ?\DateTimeZone $tz ): ?int {
		$value = self::text( $value );
		if ( '' === $value ) {
			return null;
		}

		try {
			$date = new \DateTimeImmutable( $value, $tz ?? ( function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'UTC' ) ) );
		} catch ( \Exception $e ) {
			return null;
		}

		return $date->getTimestamp();
	}

	private static function url( $value ): array {
		return is_array( $value ) && '' !== self::text( $value['url'] ?? '' ) ? $value : [];
	}

	private static function on( $value ): bool {
		return 'yes' === $value;
	}

	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	private static function choice( $value, array $allowed, string $fallback ): string {
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}
