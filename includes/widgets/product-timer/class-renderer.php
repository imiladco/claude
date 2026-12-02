<?php
namespace Tekto_Core\Widgets\Product_Timer;

use Tekto_Core\Support\Countdown;
use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-pt[data-tk-pt]
 *     svg.tk-pt__line (خط دور کادر / پیشرفت؛ مسیرش را جاوااسکریپت می‌سازد)
 *     div.tk-pt__head > span.tk-pt__badge + span.tk-pt__title
 *     div.tk-pt__timer[dir=ltr][role=timer] > span.tk-pt__unit[data-unit] > span.tk-pt__num … span.tk-pt__sep
 *     span.tk-pt__clock
 *     p.tk-pt__message[hidden]
 *
 * رقم‌ها چپ‌به‌راست (روز : ساعت : دقیقه : ثانیه)، مثل طرح.
 */
final class Renderer {

	public static function num( int $n, bool $persian ): string {
		$s = str_pad( (string) $n, 2, '0', STR_PAD_LEFT );

		return $persian ? Jalali::digits( $s ) : $s;
	}

	/**
	 * @param int|null $end   پایان تخفیف (یونیکس)؛ null = تخفیفی نیست (پنهان تا گونه‌ای تخفیف داشته باشد)
	 * @param array    $icons badge, clock (HTML)
	 */
	public static function render( Config $c, ?int $end, ?int $start, int $now, int $product_id, array $icons ): string {
		$remaining = null === $end ? 0 : max( 0, $end - $now );
		$parts     = Countdown::split( $remaining, $c->units );
		$data      = [
			'product'  => $product_id,
			'end'      => $end,
			'start'    => $start,
			'now'      => $now,
			'units'    => $c->units,
			'hideDays' => $c->hide_zero_days,
			'pick'     => $c->pick,
			'onEnd'    => $c->on_end,
			'persian'  => $c->persian,
			'roll'     => $c->roll,
			'line'     => $c->line,
			'segments' => $c->segments,
			'length'   => $c->length,
			'lap'      => $c->lap,
			'laps'     => $c->laps,
			'window'   => $c->window,
		];
		$off  = null === $end || ( 0 === $remaining && 'hide' === $c->on_end );
		$html = '<div class="tk-pt tk-pt--line-' . esc_attr( $c->line ) . ( $off ? ' is-off' : '' ) . '" data-tk-pt="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
		if ( 'none' !== $c->line ) {
			$html .= '<svg class="tk-pt__line" aria-hidden="true" focusable="false"><path class="tk-pt__path"/></svg>';
		}
		if ( $c->show_title || '' !== $icons['badge'] ) {
			$html .= '<div class="tk-pt__head">' . $icons['badge'] . ( $c->show_title ? '<span class="tk-pt__title">' . esc_html( $c->title ) . '</span>' : '' ) . '</div>';
		}

		$html .= '<div class="tk-pt__timer" dir="ltr" role="timer" aria-live="off" aria-label="' . esc_attr__( 'زمان باقی‌ماندهٔ تخفیف', 'tekto-core' ) . '">';
		$first = true;
		foreach ( $c->units as $unit ) {
			$hide = 'days' === $unit && $c->hide_zero_days && 0 === ( $parts['days'] ?? 0 );
			$html .= ( $first ? '' : '<span class="tk-pt__sep" aria-hidden="true"' . ( $hide ? ' hidden' : '' ) . '>' . esc_html( $c->separator ) . '</span>' )
				. '<span class="tk-pt__unit" data-unit="' . esc_attr( $unit ) . '"' . ( $hide ? ' hidden' : '' ) . '><span class="tk-pt__num">' . esc_html( self::num( (int) ( $parts[ $unit ] ?? 0 ), $c->persian ) ) . '</span></span>';
			$first = false;
		}
		$html .= '</div>';
		$html .= $icons['clock'];
		$html .= '<p class="tk-pt__message"' . ( 0 === $remaining && null !== $end && 'message' === $c->on_end ? '' : ' hidden' ) . '>' . esc_html( $c->end_text ) . '</p>';

		return $html . '</div>';
	}
}
