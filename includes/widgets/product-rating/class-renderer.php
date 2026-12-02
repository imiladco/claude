<?php
namespace Tekto_Core\Widgets\Product_Rating;

use Tekto_Core\Reviews\Store;
use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-pr[data-tk-pr]
 *     div.tk-pr__rating              ★ ۴.۵  از ۱۲۴ نظر
 *       span.tk-pr__star + span.tk-pr__avg + span.tk-pr__of
 *     a.tk-pr__link                  💬 ۱۲۴ نظر  ‹   (پرش به بخش نظرات)
 *       span.tk-pr__icon + span.tk-pr__count + span.tk-pr__arrow
 */
final class Renderer {

	/**
	 * @param array $d [ average, count, comments ]
	 * @param array $o [ show_rating, show_link, decimal, persian, of_text, count_text, empty_text, first_text,
	 *                   empty_rating: show|hide, href, target, icons{star,comments,arrow}, cfg ]
	 */
	public static function render( array $d, array $o ): string {
		$persian = ! empty( $o['persian'] );
		$num     = static function ( $n ) use ( $persian ) {
			return $persian ? Jalali::digits( (string) $n ) : (string) $n;
		};
		$count = max( 0, (int) $d['count'] );
		$total = max( 0, (int) ( $d['comments'] ?? $count ) );
		$icons = (array) ( $o['icons'] ?? [] );
		$html  = '';

		if ( ! empty( $o['show_rating'] ) && ( $count > 0 || 'hide' !== ( $o['empty_rating'] ?? 'show' ) ) ) {
			$avg   = $count > 0 ? Store::number( (float) $d['average'], ! empty( $o['decimal'] ), $persian ) : '';
			$of    = $count > 0 ? str_replace( '{n}', $num( $count ), (string) ( $o['of_text'] ?? '' ) ) : (string) ( $o['empty_text'] ?? '' );
			$label = $count > 0 ? sprintf( /* translators: 1: average, 2: count */ __( 'امتیاز %1$s از ۵ بر پایهٔ %2$s نظر', 'tekto-core' ), $avg, $num( $count ) ) : $of;
			$html .= '<div class="tk-pr__rating' . ( $count ? '' : ' is-empty' ) . '" role="img" aria-label="' . esc_attr( $label ) . '">'
				. '<span class="tk-pr__star" aria-hidden="true">' . ( $icons['star'] ?? '' ) . '</span>'
				. ( '' !== $avg ? '<span class="tk-pr__avg" aria-hidden="true">' . esc_html( $avg ) . '</span>' : '' )
				. ( '' !== $of ? '<span class="tk-pr__of" aria-hidden="true">' . esc_html( $of ) . '</span>' : '' )
				. '</div>';
		}

		if ( ! empty( $o['show_link'] ) ) {
			$text  = $total > 0 ? str_replace( '{n}', $num( $total ), (string) ( $o['count_text'] ?? '' ) ) : (string) ( $o['first_text'] ?? '' );
			$href  = (string) ( $o['href'] ?? '' );
			$tag   = '' !== $href ? 'a' : 'span';
			$html .= '<' . $tag . ' class="tk-pr__link' . ( $total ? '' : ' is-empty' ) . '"' . ( 'a' === $tag ? ' href="' . esc_url( $href ) . '"' . ( ! empty( $o['target'] ) ? ' data-tk-jump="' . esc_attr( (string) $o['target'] ) . '"' : '' ) : '' ) . '>'
				. '<span class="tk-pr__icon" aria-hidden="true">' . ( $icons['comments'] ?? '' ) . '</span>'
				. '<span class="tk-pr__count">' . esc_html( $text ) . '</span>'
				. '<span class="tk-pr__arrow" aria-hidden="true">' . ( $icons['arrow'] ?? '' ) . '</span>'
				. '</' . $tag . '>';
		}

		if ( '' === $html ) {
			return '';
		}

		return '<div class="tk-pr" data-tk-pr="' . esc_attr( (string) wp_json_encode( (array) ( $o['cfg'] ?? [] ) ) ) . '">' . $html . '</div>';
	}
}
