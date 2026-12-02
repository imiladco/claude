<?php
namespace Tekto_Core\Widgets\Product_Gallery;

use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-gl[data-tk-gl]
 *     div.tk-gl__stage[role=region][aria-roledescription=carousel][tabindex=0]
 *       div.tk-gl__track > figure.tk-gl__slide[data-id] (img) ×n
 *       button.tk-gl__arrow--prev + button.tk-gl__arrow--next
 *       div.tk-gl__dots > button.tk-gl__dot ×n
 *     div.tk-gl__thumbs > button.tk-gl__tarrow--prev + div.tk-gl__tview > div.tk-gl__ttrack > button.tk-gl__thumb ×n + button.tk-gl__tarrow--next
 *
 * کدام ناوبری (بندانگشتی / نقطه / فلش) در هر دستگاه: کلاس‌های واکنش‌گرای
 * المنتور و CSS؛ مارکاپ همیشه کامل است.
 */
final class Renderer {

	/**
	 * @param array<int,array{id:int,html:string,thumb:string}> $images
	 * @param array $icons prev, next (HTML)
	 */
	public static function render( Config $c, array $images, int $product_id, string $uid, array $icons ): string {
		$n    = count( $images );
		$id   = 'tk-gl-' . $uid;
		$data = [
			'product'    => $product_id,
			'sync'       => $c->sync,
			'transition' => $c->transition,
			'speed'      => $c->speed,
			'loop'       => $c->loop,
			'autoplay'   => $c->autoplay && $n > 1,
			'interval'   => $c->interval,
			'dynamic'    => $c->dynamic_dots,
		];
		$html = '<div class="tk-gl tk-gl--' . esc_attr( $c->transition ) . ( $n < 2 ? ' is-single' : '' ) . '" data-tk-gl="' . esc_attr( (string) wp_json_encode( $data ) ) . '" style="--tk-gl-speed:' . (int) $c->speed . 'ms">';

		$html .= '<div class="tk-gl__stage" id="' . esc_attr( $id ) . '" role="region" aria-roledescription="' . esc_attr__( 'اسلایدر', 'tekto-core' ) . '" aria-label="' . esc_attr( $c->label ) . '" tabindex="0">';
		$html .= '<div class="tk-gl__track" aria-live="polite">';
		foreach ( $images as $i => $img ) {
			$html .= '<figure class="tk-gl__slide' . ( 0 === $i ? ' is-active' : '' ) . '" data-id="' . (int) $img['id'] . '" role="group" aria-roledescription="' . esc_attr__( 'تصویر', 'tekto-core' ) . '" aria-label="' . esc_attr( Jalali::digits( sprintf( /* translators: 1: index, 2: total */ __( '%1$d از %2$d', 'tekto-core' ), $i + 1, $n ) ) ) . '"' . ( 0 === $i ? '' : ' aria-hidden="true"' ) . '>' . $img['html'] . '</figure>';
		}
		$html .= '</div>';
		if ( $n > 1 ) {
			$html .= '<button type="button" class="tk-gl__arrow tk-gl__arrow--prev" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'تصویر قبلی', 'tekto-core' ) . '">' . $icons['prev'] . '</button>';
			$html .= '<button type="button" class="tk-gl__arrow tk-gl__arrow--next" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'تصویر بعدی', 'tekto-core' ) . '">' . $icons['next'] . '</button>';
			$html .= '<div class="tk-gl__dots">';
			foreach ( $images as $i => $img ) {
				$html .= '<button type="button" class="tk-gl__dot' . ( 0 === $i ? ' is-active' : '' ) . '" data-d="' . min( 5, $i ) . '" aria-label="' . esc_attr( Jalali::digits( sprintf( /* translators: %d image number */ __( 'تصویر %d', 'tekto-core' ), $i + 1 ) ) ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '></button>';
			}
			$html .= '</div>';
		}
		$html .= '</div>';

		if ( $n > 1 ) {
			$html .= '<div class="tk-gl__thumbs">';
			$html .= '<button type="button" class="tk-gl__tarrow tk-gl__tarrow--prev" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'تصویر قبلی', 'tekto-core' ) . '">' . $icons['prev'] . '</button>';
			$html .= '<div class="tk-gl__tview"><div class="tk-gl__ttrack">';
			foreach ( $images as $i => $img ) {
				$html .= '<button type="button" class="tk-gl__thumb' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . (int) $i . '" aria-label="' . esc_attr( Jalali::digits( sprintf( /* translators: %d image number */ __( 'تصویر %d', 'tekto-core' ), $i + 1 ) ) ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '>' . $img['thumb'] . '</button>';
			}
			$html .= '</div></div>';
			$html .= '<button type="button" class="tk-gl__tarrow tk-gl__tarrow--next" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'تصویر بعدی', 'tekto-core' ) . '">' . $icons['next'] . '</button>';
			$html .= '</div>';
		}

		return $html . '</div>';
	}
}
