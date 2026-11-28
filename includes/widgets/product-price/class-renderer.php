<?php
namespace Tekto_Core\Widgets\Product_Price;

use Tekto_Core\Products\Price_Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ ویجت قیمت؛ بدون وابستگی به المنتور تا تست‌پذیر باشد.
 *
 * ساختار ثابت است و همهٔ بخش‌ها همیشه چاپ می‌شوند؛ بخشی که الان معنا
 * ندارد فقط hidden می‌گیرد. این‌طوری جاوااسکریپتِ انتخاب گزینه فقط متن
 * و hidden را عوض می‌کند و هیچ‌وقت مارکاپ نمی‌سازد، پس خروجی سرور و
 * خروجی زنده هیچ‌وقت از هم جدا نمی‌شوند.
 *
 *   .tk-price
 *     .tk-price__old-group        بج + قیمت پیشین (کنار هم)
 *       .tk-price__badge
 *       del.tk-price__old         .tk-price__amount + .tk-price__currency
 *     .tk-price__current          .tk-price__prefix + .tk-price__amount
 *                                 + .tk-price__range + .tk-price__currency
 *     .tk-price__message          ناموجود / بدون قیمت
 */
final class Renderer {

	/** @var Config */
	private $config;

	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * @param Price_Data|null $price      null یعنی محصولی پیدا نشد
	 * @param int             $product_id برای اتصال به فرم گزینه‌ها؛ صفر یعنی بدون اتصال
	 */
	public function render( ?Price_Data $price, int $product_id = 0 ): string {
		$c = $this->config;

		if ( null === $price || ! $price->has_price() ) {
			return '' === $c->empty_text ? '' : $this->wrap( [ 'tk-price--empty' ], $this->message( $c->empty_text, false ), [] );
		}

		$out_of_stock = ! $price->in_stock;

		if ( $out_of_stock && Config::STOCK_HIDE === $c->stock_mode ) {
			return '';
		}

		$hide_price = $out_of_stock && Config::STOCK_TEXT === $c->stock_mode;
		$show_msg   = $out_of_stock && in_array( $c->stock_mode, [ Config::STOCK_TEXT, Config::STOCK_BOTH ], true ) && '' !== $c->stock_text;

		$classes = [];
		if ( $price->on_sale() ) {
			$classes[] = 'tk-price--sale';
		}
		if ( $price->is_range() ) {
			$classes[] = 'tk-price--range';
		}
		if ( $price->is_free() ) {
			$classes[] = 'tk-price--free';
		}
		if ( $out_of_stock ) {
			$classes[] = 'tk-price--out-of-stock';
		}

		$attrs = [];
		if ( $product_id > 0 && $price->is_variable && $c->live_variation ) {
			$attrs['data-tk-price'] = wp_json_encode( $c->to_script( $product_id ) );
		}

		$body = $this->old_group( $price, $hide_price )
			. $this->current( $price, $hide_price )
			. $this->message( $c->stock_text, ! $show_msg );

		return $this->wrap( $classes, $body, $attrs );
	}

	private function wrap( array $classes, string $body, array $attrs ): string {
		$html = '<div class="' . esc_attr( implode( ' ', array_merge( [ 'tk-price' ], $classes ) ) ) . '"';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
		}

		return $html . '>' . $body . '</div>';
	}

	private function old_group( Price_Data $price, bool $hidden ): string {
		$c        = $this->config;
		$percent  = $price->discount_percent();
		$badge_on = $c->show_badge && $percent >= $c->badge_min;
		$old_on   = $c->show_old && $price->on_sale();

		$badge = '<span class="tk-price__badge"' . self::hidden( ! $badge_on ) . '>'
			. esc_html( $this->badge_text( $percent ) )
			. '</span>';

		$old = '<del class="tk-price__old"' . self::hidden( ! $old_on ) . '>'
			. '<span class="tk-price__label">' . esc_html__( 'قیمت پیش از تخفیف:', 'tekto-core' ) . '</span>'
			. '<span class="tk-price__amount">' . esc_html( $c->formatter->format( $price->regular ) ) . '</span>'
			. ( $c->currency_on_old ? $this->currency() : '' )
			. '</del>';

		return '<div class="tk-price__old-group"' . self::hidden( $hidden || ( ! $badge_on && ! $old_on ) ) . '>' . $badge . $old . '</div>';
	}

	private function current( Price_Data $price, bool $hidden ): string {
		$c    = $this->config;
		$free = $price->is_free() && '' !== $c->free_text;

		$prefix_on = $price->is_variable && ! $price->is_range() && '' !== $c->variable_prefix;

		$html  = '<div class="tk-price__current"' . self::hidden( $hidden ) . '>';
		$html .= '<span class="tk-price__label">' . esc_html__( 'قیمت:', 'tekto-core' ) . '</span>';
		$html .= '<span class="tk-price__prefix"' . self::hidden( ! $prefix_on ) . '>' . esc_html( $c->variable_prefix ) . '</span>';
		$html .= '<span class="tk-price__amount">' . esc_html( $free ? $c->free_text : $c->formatter->format( $price->current ) ) . '</span>';

		$html .= '<span class="tk-price__range"' . self::hidden( ! $price->is_range() ) . '>'
			. '<span class="tk-price__separator">' . esc_html( '' !== $c->range_separator ? $c->range_separator : '–' ) . '</span>'
			. '<span class="tk-price__amount tk-price__amount--max">' . esc_html( $c->formatter->format( $price->max ) ) . '</span>'
			. '</span>';

		if ( $c->currency_on_current ) {
			$html .= $this->currency( $free );
		}

		return $html . '</div>';
	}

	private function message( string $text, bool $hidden ): string {
		return '<div class="tk-price__message"' . self::hidden( $hidden ) . '>' . esc_html( $text ) . '</div>';
	}

	private function currency( bool $hidden = false ): string {
		if ( '' === $this->config->currency ) {
			return '';
		}

		return '<span class="tk-price__currency"' . self::hidden( $hidden ) . '>' . esc_html( $this->config->currency ) . '</span>';
	}

	public function badge_text( int $percent ): string {
		return str_replace( '{percent}', $this->config->formatter->digits( (string) $percent ), $this->config->badge_format );
	}

	private static function hidden( bool $hidden ): string {
		return $hidden ? ' hidden' : '';
	}
}
