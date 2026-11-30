<?php
namespace Tekto_Core\Widgets\Loop_Pagination;

use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML صفحه‌بندی:
 *
 *   nav.tk-pg[aria-label][data-tk-loop]
 *     a.tk-pg__item.tk-pg__prev (آیکون + «قبلی»)
 *     span.tk-pg__numbers > a.tk-pg__item | span.tk-pg__item.is-current | span.tk-pg__item.tk-pg__dots
 *     span.tk-pg__counter «۲ از ۱۲» (حالت فشردهٔ موبایل)
 *     a.tk-pg__item.tk-pg__next («بعدی» + آیکون)
 */
final class Renderer {

	/**
	 * @param callable $url شمارهٔ صفحه → نشانی
	 * @param array{prev:string,next:string} $icons
	 */
	public static function render( Config $c, int $current, int $total, callable $url, array $icons, array $data ): string {
		if ( $total < 2 && $c->hide_single ) {
			return '';
		}

		$total   = max( 1, $total );
		$current = max( 1, min( $total, $current ) );
		$num     = static function ( int $n ) use ( $c ): string {
			return $c->persian_digits ? Jalali::digits( (string) $n ) : (string) $n;
		};

		$html = '<nav class="tk-pg tk-pg--arrows-' . esc_attr( $c->arrows_style ) . '" aria-label="' . esc_attr( $c->aria_label ) . '" data-tk-loop="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';

		if ( $c->show_arrows ) {
			$html .= self::arrow( $c, 'prev', $current > 1 ? $url( $current - 1 ) : '', $icons['prev'] . '<span class="tk-pg__label">' . esc_html( $c->prev_text ) . '</span>', $c->prev_text );
		}

		$html .= '<span class="tk-pg__numbers">';
		foreach ( Pages::build( $current, $total, $c->end_size, $c->mid_size ) as $n ) {
			if ( 'dots' === $n ) {
				$html .= '<span class="tk-pg__item tk-pg__dots" aria-hidden="true">…</span>';
			} elseif ( $n === $current ) {
				$html .= '<span class="tk-pg__item is-current" aria-current="page">' . esc_html( $num( $n ) ) . '</span>';
			} else {
				/* translators: %s: page number */
				$html .= '<a class="tk-pg__item" href="' . esc_url( $url( $n ) ) . '" aria-label="' . esc_attr( sprintf( __( 'صفحهٔ %s', 'tekto-core' ), $num( $n ) ) ) . '">' . esc_html( $num( $n ) ) . '</a>';
			}
		}
		$html .= '</span>';

		$html .= '<span class="tk-pg__counter">' . esc_html( sprintf( $c->counter_text, $num( $current ), $num( $total ) ) ) . '</span>';

		if ( $c->show_arrows ) {
			$html .= self::arrow( $c, 'next', $current < $total ? $url( $current + 1 ) : '', '<span class="tk-pg__label">' . esc_html( $c->next_text ) . '</span>' . $icons['next'], $c->next_text );
		}

		return $html . '</nav>';
	}

	private static function arrow( Config $c, string $dir, string $href, string $inner, string $label ): string {
		$class = 'tk-pg__item tk-pg__' . $dir;

		if ( '' === $href ) {
			if ( 'hide' === $c->edge ) {
				return '';
			}
			return '<span class="' . $class . ' is-disabled" aria-disabled="true">' . $inner . '</span>';
		}

		return '<a class="' . $class . '" href="' . esc_url( $href ) . '" rel="' . $dir . '" aria-label="' . esc_attr( $label ) . '">' . $inner . '</a>';
	}
}
