<?php
namespace Tekto_Core\Widgets\List_Toggles;

use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   form.tk-lt[data-tk-lt][data-tk-sync][data-tk-sync-replace]
 *     div.tk-lt__toggles > label.tk-lt__toggle[data-key] (span.tk-lt__label + input[role=switch] + span.tk-lt__switch > span.tk-lt__knob) ×n
 *     span.tk-lt__divider
 *     p.tk-lt__count > strong.tk-lt__num + span.tk-lt__text
 *
 * چیدمان (کدام سمت تعداد/کلید) با کلاس‌ها و order در CSS؛ ترتیب DOM ثابت
 * تا صفحه‌خوان همیشه اول سوییچ‌ها را بخواند.
 */
final class Renderer {

	public static function number( int $n, bool $persian ): string {
		$s = number_format( $n, 0, '.', ',' );

		return $persian ? Jalali::digits( $s ) : $s;
	}

	/**
	 * @param int|null $count تعداد کالاهای فهرست (null = نامعلوم: پنهان)
	 * @param array    $kept  پارامترهای دیگر نشانی (فرم بدون جاوااسکریپت)
	 */
	public static function render( Config $c, ?int $count, string $uid, array $kept ): string {
		$data = [ 'query' => $c->key(), 'target' => $c->target, 'uid' => $uid ];
		$cls  = 'tk-lt tk-lt--count-' . $c->count_side . ' tk-lt--switch-' . $c->switch_side;

		$html  = '<form class="' . esc_attr( $cls ) . '" method="get" action="' . esc_url( strtok( (string) get_pagenum_link( 1, false ), '?' ) ) . '" data-tk-lt="' . esc_attr( (string) wp_json_encode( $data ) ) . '" data-tk-sync="' . esc_attr( $c->key() ) . '" data-tk-sync-replace>';

		if ( $c->toggles ) {
			$html .= '<div class="tk-lt__toggles">';
			foreach ( $c->toggles as $t ) {
				$html .= '<label class="tk-lt__toggle' . ( $t['on'] ? ' is-on' : '' ) . '" data-key="' . esc_attr( $t['id'] ) . '">'
					. '<span class="tk-lt__label">' . esc_html( $t['label'] ) . '</span>'
					. '<input type="checkbox" class="tk-lt__input" role="switch" name="' . esc_attr( $t['param'] ) . '" value="' . esc_attr( $t['value'] ) . '" data-param="' . esc_attr( $t['param'] ) . '"' . ( $t['on'] ? ' checked' : '' ) . '>'
					. '<span class="tk-lt__switch" aria-hidden="true"><span class="tk-lt__knob"><svg class="tk-lt__tick" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4l8-9"/></svg></span></span>'
					. '</label>';
			}
			$html .= '</div>';
		}

		if ( $c->show_count && null !== $count ) {
			if ( $c->divider && $c->toggles ) {
				$html .= '<span class="tk-lt__divider" aria-hidden="true"></span>';
			}
			$html .= '<p class="tk-lt__count" role="status" aria-live="polite">';
			if ( 0 === $count ) {
				$html .= '<span class="tk-lt__text">' . esc_html( $c->count_zero ) . '</span>';
			} else {
				$html .= ( '' !== $c->count_before ? '<span class="tk-lt__text">' . esc_html( $c->count_before ) . '</span> ' : '' )
					. '<strong class="tk-lt__num">' . esc_html( self::number( $count, $c->persian ) ) . '</strong>'
					. ( '' !== $c->count_after ? ' <span class="tk-lt__text">' . esc_html( $c->count_after ) . '</span>' : '' );
			}
			$html .= '</p>';
		}

		$own = array_column( $c->toggles, 'param' );
		foreach ( $kept as $key => $value ) {
			if ( ! in_array( $key, $own, true ) ) {
				$html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
			}
		}
		$html .= '<button type="submit" class="tk-lt__apply">' . esc_html__( 'اعمال', 'tekto-core' ) . '</button>';

		return $html . '</form>';
	}
}
