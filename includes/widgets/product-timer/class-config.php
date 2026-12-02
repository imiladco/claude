<?php
namespace Tekto_Core\Widgets\Product_Timer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «تایمر تخفیف محصول».
 */
final class Config {

	public const UNITS = [ 'days', 'hours', 'minutes', 'seconds' ];

	public $product_id = 0;
	public $title = '';
	public $show_title = true;
	/** @var string[] */
	public $units = self::UNITS;
	public $hide_zero_days = false;
	public $separator = ':';
	public $persian = true;
	public $roll = true;
	/** @var string earliest | latest — محصول متغیرِ بی‌انتخاب */
	public $pick = 'earliest';
	/** @var string hide | message | zero */
	public $on_end = 'hide';
	public $end_text = '';
	/** @var string orbit | progress | none */
	public $line = 'orbit';
	public $segments = 1;
	public $length = 33;
	public $lap = 6;
	public $laps = 0;
	public $window = 7;

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$size = static function ( string $key, float $default ) use ( $s ): float {
			$v = $s[ $key ] ?? $default;
			return is_array( $v ) ? (float) ( $v['size'] ?? $default ) : (float) $v;
		};

		$c->product_id     = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
		$c->show_title     = $on( 'show_title', true );
		$c->title          = isset( $s['title'] ) && is_scalar( $s['title'] ) && '' !== trim( (string) $s['title'] ) ? trim( (string) $s['title'] ) : __( 'تخفیف های ویژه', 'tekto-core' );
		$units             = array_values( array_filter( self::UNITS, static function ( $u ) use ( $on ) {
			return $on( 'show_' . $u, true );
		} ) );
		$c->units          = $units ?: [ 'seconds' ];
		$c->hide_zero_days = $on( 'hide_zero_days', false );
		$c->separator      = isset( $s['separator'] ) && is_scalar( $s['separator'] ) ? (string) $s['separator'] : ':';
		$c->persian        = $on( 'persian_digits', true );
		$c->roll           = $on( 'roll', true );
		$c->pick           = 'latest' === ( $s['pick'] ?? '' ) ? 'latest' : 'earliest';
		$c->on_end         = in_array( $s['on_end'] ?? '', [ 'message', 'zero' ], true ) ? $s['on_end'] : 'hide';
		$c->end_text       = isset( $s['end_text'] ) && is_scalar( $s['end_text'] ) && '' !== trim( (string) $s['end_text'] ) ? trim( (string) $s['end_text'] ) : __( 'زمان تخفیف به پایان رسید', 'tekto-core' );
		$c->line           = in_array( $s['line'] ?? '', [ 'progress', 'none' ], true ) ? $s['line'] : 'orbit';
		$c->segments       = '2' === (string) ( $s['segments'] ?? '1' ) ? 2 : 1;
		$c->length         = max( 5, min( 95, $size( 'line_length', 33 ) ) );
		$c->lap            = max( 1, min( 60, $size( 'lap', 6 ) ) );
		$c->laps           = max( 0, min( 20, (int) ( $s['laps'] ?? 0 ) ) );
		$c->window         = max( 1, min( 90, (int) ( $s['window'] ?? 7 ) ) );

		return $c;
	}

	/**
	 * پایان و شروع تخفیف از دادهٔ مشترک محصول (Product_State::data).
	 *
	 * @return array{0:int|null,1:int|null}
	 */
	public function sale( array $data ): array {
		$base = $data['base'] ?? [];
		if ( 'latest' === $this->pick && ! empty( $base['sale_end_max'] ) ) {
			return [ (int) $base['sale_end_max'], isset( $base['sale_start_max'] ) ? (int) $base['sale_start_max'] : null ];
		}

		return [ empty( $base['sale_end'] ) ? null : (int) $base['sale_end'], empty( $base['sale_start'] ) ? null : (int) $base['sale_start'] ];
	}
}
