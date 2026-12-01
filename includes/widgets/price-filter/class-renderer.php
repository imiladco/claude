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

	/** موقعیت‌های نوار: ۰ تا POS (دقت کشیدن مستقل از بازهٔ قیمت) */
	public const POS = 1000;

	/**
	 * دو سر نوار و مقدار فعلی، به واحد پول (مثلاً تومان؛ = قیمت ذخیره × ضریب).
	 *
	 * @return array{min:float,max:float,lo:float,hi:float,scale:string,empty:bool,filtered:bool}
	 */
	public static function values( Config $c, bool $editing ): array {
		$f = max( 1, $c->currency_factor );
		if ( 'fixed' === $c->bounds && $c->fixed_max > $c->fixed_min ) {
			[ $lo, $hi ] = [ $c->fixed_min, $c->fixed_max ];
		} else {
			[ $raw_min, $raw_max ] = List_Price::bounds( $c->in_stock );
			[ $lo, $hi ] = [ $raw_min * $f, $raw_max * $f ];
		}
		$empty = $hi <= 0;
		if ( $empty && $editing ) {
			[ $lo, $hi ] = [ 0, 700000 ]; // پیش‌نمایش طرح
		}

		// دو سر به دقتِ متناسب با خودشان، رو به بیرون (۳۷۳٬۵۰۰ → ۳۷۰ هزار، نه صفر)
		$g_lo = Config::grain( $lo, $c->step );
		$g_hi = Config::grain( $hi, $c->step );
		$min  = max( 0, floor( round( $lo / $g_lo, 6 ) ) * $g_lo );
		$max  = ceil( round( $hi / $g_hi, 6 ) ) * $g_hi;
		if ( $max <= $min ) {
			$max = $min + $g_hi;
		}
		// نوار لگاریتمی وقتی بازه پهن است: بیشتر محصولات ارزان‌اند و جای بیشتری می‌گیرند
		$scale = 'smart' === $c->scale && $min > 0 && $max / $min >= 4 ? 'log' : 'linear';

		// انتخاب قبلی روی دو سرِ تازه (بعد از فیلتر دیگر): بیرون‌زده‌ها به لبه
		// می‌چسبند؛ انتخابی که کل بازهٔ تازه را می‌پوشاند یعنی «بدون محدودیت»
		$req = List_Price::requested();
		$a   = null !== ( $req[0] ?? null ) ? max( $min, min( $max, $req[0] * $f ) ) : $min;
		$b   = null !== ( $req[1] ?? null ) ? max( $min, min( $max, $req[1] * $f ) ) : $max;
		[ $a, $b ] = [ min( $a, $b ), max( $a, $b ) ];

		return [ 'min' => (float) $min, 'max' => (float) $max, 'lo' => (float) $a, 'hi' => (float) $b, 'scale' => $scale, 'empty' => $empty && ! $editing, 'filtered' => $a > $min || $b < $max ];
	}

	/** مبلغ → موقعیت روی نوار (۰ تا POS) */
	public static function pos( float $m, array $v ): float {
		$m = max( $v['min'], min( $v['max'], $m ) );
		$t = 'log' === $v['scale']
			? log( $m / $v['min'] ) / log( $v['max'] / $v['min'] )
			: ( $m - $v['min'] ) / max( 1e-9, $v['max'] - $v['min'] );

		return round( $t * self::POS, 3 );
	}

	/** عدد با جداکنندهٔ هزارگان، حداکثر دو رقم اعشار */
	public static function number( float $n, bool $persian ): string {
		$n   = round( $n, 2 );
		$dec = abs( $n - round( $n ) ) < 0.005 ? 0 : ( abs( $n * 10 - round( $n * 10 ) ) < 0.05 ? 1 : 2 );
		$s   = number_format( $n, $dec, '.', ',' );

		// همان «,» قیمت کارت‌های محصول (٬ فارسی در بسیاری از فونت‌ها شبیه آپاستروف است)
		return $persian ? Jalali::digits( strtr( $s, [ '.' => '٫' ] ) ) : $s;
	}

	/**
	 * مبلغ به شکل انتخابی (همان الگوریتم price-filter.js):
	 * auto «۱۲ میلیون و ۸۰۰ هزار تومان»، compact «۱۲٫۸ میلیون تومان»،
	 * full «۱۲٬۸۰۰٬۰۰۰ تومان»، 1000/1000000 «۱۲٬۸۰۰ هزار تومان».
	 */
	public static function money( float $m, Config $c ): string {
		$m     = max( 0, $m );
		$words = [ 1000000000 => __( 'میلیارد', 'tekto-core' ), 1000000 => __( 'میلیون', 'tekto-core' ), 1000 => __( 'هزار', 'tekto-core' ) ];
		if ( 'auto' === $c->mode && $m >= 1000 ) {
			$parts = [];
			$rest  = round( $m, 2 );
			foreach ( $words as $size => $word ) {
				$n = floor( $rest / $size + 1e-9 );
				if ( $n > 0 ) {
					$parts[] = self::number( $n, $c->persian ) . ' ' . $word;
					$rest   -= $n * $size;
				}
			}
			if ( $rest >= 0.005 ) {
				$parts[] = self::number( $rest, $c->persian );
			}

			return implode( ' ' . __( 'و', 'tekto-core' ) . ' ', $parts ) . ' ' . $c->currency;
		}
		if ( 'compact' === $c->mode ) {
			foreach ( $words as $size => $word ) {
				if ( $m >= $size ) {
					return self::number( $m / $size, $c->persian ) . ' ' . $word . ' ' . $c->currency;
				}
			}
		}
		$unit = is_numeric( $c->mode ) ? (int) $c->mode : 1;

		return self::number( $m / $unit, $c->persian ) . ' ' . Config::unit_label( $unit, $c->currency );
	}

	public static function render( Config $c, array $v, string $uid, string $chevron, array $kept ): string {
		$id    = 'tk-pr-' . $uid;
		$lo_p  = round( self::pos( $v['lo'], $v ) / self::POS * 100, 3 );
		$hi_p  = round( self::pos( $v['hi'], $v ) / self::POS * 100, 3 );
		$data  = [
			'query'    => $c->key(),
			'target'   => $c->target,
			'apply'    => $c->apply,
			'min'      => $v['min'],
			'max'      => $v['max'],
			'lo'       => $v['lo'],
			'hi'       => $v['hi'],
			'scale'    => $v['scale'],
			'step'     => $c->step,
			'factor'   => max( 1, $c->currency_factor ),
			'mode'     => $c->mode,
			'currency' => $c->currency,
			'inUnit'   => $c->input_unit,
			'persian'  => $c->persian,
			'remember' => $c->remember,
			'uid'      => $uid,
			'words'    => [ __( 'میلیارد', 'tekto-core' ), __( 'میلیون', 'tekto-core' ), __( 'هزار', 'tekto-core' ), __( 'و', 'tekto-core' ) ],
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
				$html .= '<input type="range" class="tk-pr__thumb tk-pr__thumb--' . $side . '" min="0" max="' . self::POS . '" step="any" value="' . esc_attr( (string) self::pos( $val, $v ) ) . '" aria-label="' . esc_attr( $label ) . '" aria-valuetext="' . esc_attr( self::money( $val, $c ) ) . '">';
			}
			$html .= '</div>';
		}

		if ( $c->show_labels ) {
			$html .= '<div class="tk-pr__labels" aria-hidden="true"><span class="tk-pr__lo">' . esc_html( self::money( $v['lo'], $c ) ) . '</span><span class="tk-pr__hi">' . esc_html( self::money( $v['hi'], $c ) ) . '</span></div>';
		}

		if ( $c->show_inputs ) {
			$html .= '<div class="tk-pr__fields">';
			foreach ( [ 'min' => [ $c->from_label, $v['lo'] ], 'max' => [ $c->to_label, $v['hi'] ] ] as $side => [ $label, $val ] ) {
				$html .= '<div class="tk-pr__field"><label class="tk-pr__label" for="' . esc_attr( $id . '-' . $side ) . '">' . esc_html( $label ) . '</label>'
					. '<span class="tk-pr__box"><input class="tk-pr__input tk-pr__input--' . $side . '" id="' . esc_attr( $id . '-' . $side ) . '" type="text" inputmode="numeric" autocomplete="off" name="tk_p' . $side . '" value="' . esc_attr( self::number( $val / $c->input_unit, $c->persian ) ) . '">'
					. '<span class="tk-pr__suffix">' . esc_html( $c->input_suffix ) . '</span></span></div>';
			}
			// فرم بدون جاوااسکریپت: هر عددِ خانه چند «واحد ذخیرهٔ قیمت» است
			$html .= '<input type="hidden" name="tk_pu" value="' . esc_attr( (string) ( $c->input_unit / max( 1, $c->currency_factor ) ) ) . '">';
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
