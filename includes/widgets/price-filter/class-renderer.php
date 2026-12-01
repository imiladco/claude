<?php
namespace Tekto_Core\Widgets\Price_Filter;

use Tekto_Core\Integrations\List_Price;
use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   form.tk-pf.tk-pr[data-tk-pr][data-tk-sync]   (ظاهر کادر/عنوان مشترک با فیلتر محصولات)
 *     section.tk-pf__group > button.tk-pf__head + div.tk-pf__body > div.tk-pf__inner > div.tk-pr__panel
 *       div.tk-pr__slider[style=--tk-lo;--tk-hi] > div.tk-pr__track + div.tk-pr__range
 *         input[type=range].tk-pr__thumb--min + input[type=range].tk-pr__thumb--max
 *       div.tk-pr__labels > span.tk-pr__lo + span.tk-pr__hi
 *       div.tk-pr__fields > div.tk-pr__field (label + span.tk-pr__box > input + span.tk-pr__suffix) ×2
 *     button.tk-pr__apply
 */
final class Renderer {

	/**
	 * دو سر نوار و مقدار فعلی، به واحد نمایش.
	 *
	 * @return array{min:float,max:float,lo:float,hi:float,step:float,empty:bool}
	 */
	public static function values( Config $c, bool $editing ): array {
		[ $raw_min, $raw_max ] = 'fixed' === $c->bounds && $c->fixed_max > $c->fixed_min
			? [ $c->fixed_min * $c->unit, $c->fixed_max * $c->unit ]
			: List_Price::bounds( $c->in_stock );
		$empty = $raw_max <= 0;
		if ( $empty && $editing ) {
			[ $raw_min, $raw_max ] = [ 0, 700 * $c->unit ]; // پیش‌نمایش طرح
		}

		$min  = $raw_min / $c->unit;
		$max  = $raw_max / $c->unit;
		$step = $c->step > 0 ? $c->step : Config::nice_step( $max - $min );
		$min  = floor( $min / $step ) * $step;
		$max  = max( $min + $step, ceil( $max / $step ) * $step );

		// انتخاب قبلی روی دو سرِ تازه (بعد از فیلتر دیگر): بیرون‌زده‌ها به لبه
		// می‌چسبند؛ انتخابی که کل بازهٔ تازه را می‌پوشاند یعنی «بدون محدودیت»
		$req = List_Price::requested();
		$lo  = null !== ( $req[0] ?? null ) ? max( $min, min( $max, $req[0] / $c->unit ) ) : $min;
		$hi  = null !== ( $req[1] ?? null ) ? max( $min, min( $max, $req[1] / $c->unit ) ) : $max;

		return [ 'min' => $min, 'max' => $max, 'lo' => min( $lo, $hi ), 'hi' => max( $lo, $hi ), 'step' => $step, 'empty' => $empty && ! $editing, 'filtered' => min( $lo, $hi ) > $min || max( $lo, $hi ) < $max ];
	}

	public static function number( float $n, bool $persian ): string {
		$s = number_format( $n, floor( $n ) === $n ? 0 : 1, '.', '٬' );

		return $persian ? Jalali::digits( $s ) : str_replace( '٬', ',', $s );
	}

	public static function render( Config $c, array $v, string $uid, string $chevron, array $kept ): string {
		$id    = 'tk-pr-' . $uid;
		$span  = max( 1e-9, $v['max'] - $v['min'] );
		$lo_p  = round( ( $v['lo'] - $v['min'] ) / $span * 100, 3 );
		$hi_p  = round( ( $v['hi'] - $v['min'] ) / $span * 100, 3 );
		$data  = [
			'query'   => $c->key(),
			'target'  => $c->target,
			'apply'   => $c->apply,
			'unit'    => $c->unit,
			'min'     => $v['min'],
			'max'     => $v['max'],
			'step'    => $v['step'],
			'persian' => $c->persian,
			'suffix'  => $c->label_suffix,
			'remember'=> $c->remember,
			'uid'     => $uid,
		];
		$open  = 'closed' !== $c->state || $v['filtered'];
		$group = 'tk-pf__group' . ( $open ? ' is-open' : '' ) . ( 'closed_mobile' === $c->state && ! $v['filtered'] ? ' is-closed-mobile' : '' ) . ( $c->collapsible ? '' : ' is-static' );

		$html  = '<form class="tk-pf tk-pr tk-pf--apply-' . esc_attr( $c->apply ) . '" method="get" action="' . esc_url( strtok( (string) get_pagenum_link( 1, false ), '?' ) ) . '" data-tk-pr="' . esc_attr( (string) wp_json_encode( $data ) ) . '" data-tk-sync="' . esc_attr( $c->key() ) . '">';
		$html .= '<section class="' . esc_attr( $group ) . '" data-key="price">';
		if ( $c->show_title ) {
			$title = '<span class="tk-pf__title" id="' . esc_attr( $id ) . '-title">' . esc_html( $c->title ) . '</span>';
			$html .= $c->collapsible
				? '<button type="button" class="tk-pf__head" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $id ) . '">' . $title . '<span class="tk-pf__chevron" aria-hidden="true">' . $chevron . '</span></button>'
				: '<div class="tk-pf__head">' . $title . '</div>';
		}
		$html .= '<div class="tk-pf__body" id="' . esc_attr( $id ) . '"><div class="tk-pf__inner"><div class="tk-pr__panel' . ( $c->show_title ? '' : ' is-untitled' ) . '" role="group"' . ( $c->show_title ? ' aria-labelledby="' . esc_attr( $id ) . '-title"' : ' aria-label="' . esc_attr( $c->title ) . '"' ) . '>';

		if ( $c->show_slider ) {
			$html .= '<div class="tk-pr__slider" style="--tk-lo:' . esc_attr( (string) $lo_p ) . '%;--tk-hi:' . esc_attr( (string) $hi_p ) . '%">'
				. '<div class="tk-pr__track"></div><div class="tk-pr__range"></div>';
			foreach ( [ 'min' => [ $v['lo'], __( 'کمترین قیمت', 'tekto-core' ) ], 'max' => [ $v['hi'], __( 'بیشترین قیمت', 'tekto-core' ) ] ] as $side => [ $val, $label ] ) {
				$html .= '<input type="range" class="tk-pr__thumb tk-pr__thumb--' . $side . '" min="' . esc_attr( (string) $v['min'] ) . '" max="' . esc_attr( (string) $v['max'] ) . '" step="' . esc_attr( (string) $v['step'] ) . '" value="' . esc_attr( (string) $val ) . '" aria-label="' . esc_attr( $label ) . '" aria-valuetext="' . esc_attr( self::number( $val, $c->persian ) . ' ' . $c->label_suffix ) . '">';
			}
			$html .= '</div>';
		}

		if ( $c->show_labels ) {
			$html .= '<div class="tk-pr__labels" aria-hidden="true"><span class="tk-pr__lo">' . esc_html( self::number( $v['lo'], $c->persian ) . ' ' . $c->label_suffix ) . '</span><span class="tk-pr__hi">' . esc_html( self::number( $v['hi'], $c->persian ) . ' ' . $c->label_suffix ) . '</span></div>';
		}

		if ( $c->show_inputs ) {
			$html .= '<div class="tk-pr__fields">';
			foreach ( [ 'min' => [ $c->from_label, $v['lo'] ], 'max' => [ $c->to_label, $v['hi'] ] ] as $side => [ $label, $val ] ) {
				$html .= '<div class="tk-pr__field"><label class="tk-pr__label" for="' . esc_attr( $id . '-' . $side ) . '">' . esc_html( $label ) . '</label>'
					. '<span class="tk-pr__box"><input class="tk-pr__input tk-pr__input--' . $side . '" id="' . esc_attr( $id . '-' . $side ) . '" type="text" inputmode="numeric" autocomplete="off" name="tk_p' . $side . '" value="' . esc_attr( self::number( $val, $c->persian ) ) . '">'
					. '<span class="tk-pr__suffix">' . esc_html( $c->input_suffix ) . '</span></span></div>';
			}
			$html .= '<input type="hidden" name="tk_pu" value="' . (int) $c->unit . '">';
			$html .= '</div>';
		}

		$html .= '</div></div></div></section>';
		foreach ( $kept as $key => $val ) {
			$html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '">';
		}
		$html .= '<button type="submit" class="tk-pf__apply tk-pr__apply">' . esc_html( $c->apply_text ) . '</button>';

		return $html . '</form>';
	}
}
