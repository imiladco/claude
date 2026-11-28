<?php
namespace Tekto_Core\Widgets\Product_Price;

use Tekto_Core\Products\Price_Calculator;
use Tekto_Core\Support\Number_Formatter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شده.
 *
 * رندر هیچ‌وقت مستقیم به $settings دست نمی‌زند؛ هر مقدار ناشناخته یا
 * خالی اینجا به پیش‌فرض امن برمی‌گردد. همین کلاس است که نام کنترل‌ها را
 * می‌شناسد، پس تغییر نام کنترل فقط اینجا اثر دارد.
 */
final class Config {

	public const STOCK_SHOW = 'show';
	public const STOCK_TEXT = 'text';
	public const STOCK_BOTH = 'both';
	public const STOCK_HIDE = 'hide';

	/** @var int */
	public $product_id = 0;

	/** @var string */
	public $variable_mode = Price_Calculator::MODE_MIN;

	/** @var string */
	public $variable_prefix = '';

	/** @var string */
	public $range_separator = '';

	/** @var bool */
	public $live_variation = true;

	/** @var bool */
	public $show_old = true;

	/** @var bool */
	public $show_badge = true;

	/** @var string با {percent} */
	public $badge_format = '%{percent}';

	/** @var int */
	public $badge_min = 1;

	/** @var string */
	public $currency = '';

	/** @var bool */
	public $currency_on_current = true;

	/** @var bool */
	public $currency_on_old = false;

	/** @var string */
	public $free_text = '';

	/** @var string */
	public $empty_text = '';

	/** @var string */
	public $stock_mode = self::STOCK_SHOW;

	/** @var string */
	public $stock_text = '';

	/** @var Number_Formatter */
	public $formatter;

	public static function from_settings( array $s ): self {
		$c = new self();

		$c->product_id = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;

		$c->variable_mode   = self::choice( $s['variable_mode'] ?? '', [ Price_Calculator::MODE_MIN, Price_Calculator::MODE_RANGE ], Price_Calculator::MODE_MIN );
		// کلیدی که در صفحه‌های قدیمی ذخیره نشده یعنی «روشن» (رفتار قبلی)
		$c->variable_prefix = self::on( $s['show_prefix'] ?? 'yes' ) ? self::text( $s['variable_prefix'] ?? '' ) : '';
		$c->range_separator = self::text( $s['range_separator'] ?? '' );
		$c->live_variation  = self::on( $s['live_variation'] ?? 'yes' );

		$c->show_old     = self::on( $s['show_old'] ?? 'yes' );
		$c->show_badge   = self::on( $s['show_badge'] ?? 'yes' );
		$c->badge_format = self::text( $s['badge_format'] ?? '' );
		$c->badge_min    = max( 1, (int) ( $s['badge_min'] ?? 1 ) );

		if ( false === strpos( $c->badge_format, '{percent}' ) ) {
			$c->badge_format = '%{percent}';
		}

		$c->currency            = self::text( $s['currency_text'] ?? '' );
		$c->currency_on_current = self::on( $s['currency_on_current'] ?? 'yes' );
		$c->currency_on_old     = self::on( $s['currency_on_old'] ?? '' );

		if ( '' === $c->currency && function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$c->currency = html_entity_decode( (string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		}

		$c->free_text  = self::text( $s['free_text'] ?? '' );
		$c->empty_text = self::text( $s['empty_text'] ?? '' );
		$c->stock_mode = self::choice( $s['stock_mode'] ?? '', [ self::STOCK_SHOW, self::STOCK_TEXT, self::STOCK_BOTH, self::STOCK_HIDE ], self::STOCK_SHOW );
		$c->stock_text = self::text( $s['stock_text'] ?? '' );

		$separator    = (string) ( $s['thousand_separator'] ?? '' );
		$c->formatter = Number_Formatter::from_woocommerce(
			'' === $separator ? null : ( 'none' === $separator ? '' : $separator ),
			'en' !== ( $s['digits'] ?? 'fa' )
		);

		return $c;
	}

	/** پیکربندی لازم برای به‌روزرسانی زندهٔ قیمت با انتخاب گزینه */
	public function to_script( int $product_id ): array {
		return [
			'productId'   => $product_id,
			'format'      => $this->formatter->to_array(),
			'showOld'     => $this->show_old,
			'showBadge'   => $this->show_badge,
			'badgeFormat' => $this->badge_format,
			'badgeMin'    => $this->badge_min,
			'freeText'    => $this->free_text,
			'stockMode'   => $this->stock_mode,
			'stockText'   => $this->stock_text,
		];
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
