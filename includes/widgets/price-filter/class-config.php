<?php
namespace Tekto_Core\Widgets\Price_Filter;

use Tekto_Core\Integrations\List_Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «فیلتر قیمت».
 */
final class Config {

	public $source = 'archive';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';

	public $title = '';
	public $show_title = true;
	public $collapsible = true;
	/** @var string open | closed | closed_mobile */
	public $state = 'open';

	/** واحد نمایش: ۱ (تومان)، ۱۰۰۰ (هزار)، ۱۰۰۰۰۰۰ (میلیون) */
	public $unit = 1000;
	public $label_suffix = '';
	public $input_suffix = '';
	public $from_label = '';
	public $to_label = '';

	public $show_slider = true;
	public $show_labels = true;
	public $show_inputs = true;
	/** گام به واحد نمایش؛ ۰ = خودکار */
	public $step = 0;
	/** @var string auto (کمترین/بیشترین همین فهرست) | fixed */
	public $bounds = 'auto';
	public $fixed_min = 0;
	public $fixed_max = 0;
	public $in_stock = true;
	/** @var string instant | button */
	public $apply = 'instant';
	public $apply_text = '';
	public $persian = true;
	public $remember = true;

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->source    = List_Source::source( $s['source'] ?? 'archive' );
		$c->query_id  = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->jet_query = absint( $s['jet_query'] ?? 0 );
		$c->target    = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );

		$c->title       = $text( 'title', __( 'محدوده قیمت', 'tekto-core' ) );
		$c->show_title  = $on( 'show_title', true );
		$c->collapsible = $on( 'collapsible', true );
		$c->state       = in_array( $s['state'] ?? '', [ 'closed', 'closed_mobile' ], true ) ? $s['state'] : 'open';

		$c->unit         = in_array( (int) ( $s['unit'] ?? 1000 ), [ 1, 1000, 1000000 ], true ) ? (int) ( $s['unit'] ?? 1000 ) : 1000;
		$auto            = [ 1 => __( 'تومان', 'tekto-core' ), 1000 => __( 'هزار تومان', 'tekto-core' ), 1000000 => __( 'میلیون تومان', 'tekto-core' ) ][ $c->unit ];
		$c->label_suffix = $text( 'label_suffix', $auto );
		$c->input_suffix = $text( 'input_suffix', $auto );
		$c->from_label   = $text( 'from_label', __( 'از قیمت :', 'tekto-core' ) );
		$c->to_label     = $text( 'to_label', __( 'تا قیمت :', 'tekto-core' ) );

		$c->show_slider = $on( 'show_slider', true );
		$c->show_labels = $on( 'show_labels', true );
		$c->show_inputs = $on( 'show_inputs', true );
		$c->step        = max( 0, (float) ( $s['step'] ?? 0 ) );
		$c->bounds      = 'fixed' === ( $s['bounds'] ?? '' ) ? 'fixed' : 'auto';
		$c->fixed_min   = max( 0, (float) ( $s['fixed_min'] ?? 0 ) );
		$c->fixed_max   = max( 0, (float) ( $s['fixed_max'] ?? 0 ) );
		$c->in_stock    = $on( 'in_stock', true );
		$c->apply       = 'button' === ( $s['apply'] ?? '' ) ? 'button' : 'instant';
		$c->apply_text  = $text( 'apply_text', __( 'اعمال', 'tekto-core' ) );
		$c->persian     = $on( 'persian_digits', true );
		$c->remember    = $on( 'remember', true );

		return $c;
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}

	/** گام «زیبا» حدود یک‌صدمِ بازه: ۱، ۲، ۵ × ۱۰ⁿ */
	public static function nice_step( float $range ): float {
		if ( $range <= 0 ) {
			return 1;
		}
		$raw  = $range / 100;
		$pow  = pow( 10, floor( log10( $raw ) ) );
		$frac = $raw / $pow;
		$nice = $frac <= 1 ? 1 : ( $frac <= 2 ? 2 : ( $frac <= 5 ? 5 : 10 ) );

		return max( 1, $nice * $pow );
	}
}
