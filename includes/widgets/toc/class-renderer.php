<?php
namespace Tekto_Core\Widgets\Toc;

use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML فهرست مطالب:
 *
 *   nav.tk-toc[.is-open][data-tk-toc][aria-label]
 *     button.tk-toc__head[aria-expanded][aria-controls]   (غیرقابل‌جمع: div)
 *       span.tk-icon.tk-toc__icon + span.tk-toc__title + span.tk-toc__chevron
 *     div.tk-toc__panel#…
 *       ol.tk-toc__list > li.tk-toc__item.tk-toc__item--l{2,3,4}
 *         a.tk-toc__link[href=#id] > span.tk-toc__num + span.tk-toc__text
 *         ol (زیرسطح‌ها)
 */
final class Renderer {

	/** @param array<int,array{level:int,id:string,text:string}> $headings */
	public static function render( Config $c, array $headings, string $uid, array $icons, array $data ): string {
		$panel = 'tk-toc-' . sanitize_html_class( $uid );
		$title = '' !== $c->title ? $c->title : __( 'فهرست مطالب', 'tekto-core' );
		$open  = ! $c->collapsible || $c->open['desktop'];

		$inner = $icons['icon'] . '<' . $c->title_tag . ' class="tk-toc__title">' . esc_html( $title ) . '</' . $c->title_tag . '>';

		$html  = '<nav class="tk-toc' . ( $open ? ' is-open' : '' ) . ( $c->collapsible ? ' is-collapsible' : '' ) . '" aria-label="' . esc_attr( $title ) . '" data-tk-toc="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
		$html .= $c->collapsible
			? '<button type="button" class="tk-toc__head" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $panel ) . '">' . $inner . $icons['chevron'] . '</button>'
			: '<div class="tk-toc__head">' . $inner . '</div>';
		$html .= '<div class="tk-toc__panel" id="' . esc_attr( $panel ) . '"' . ( $open ? '' : ' hidden' ) . '>' . self::list( $c, $headings ) . '</div>';

		return $html . '</nav>';
	}

	/** فهرست تودرتو؛ سطح پایین‌ترِ بی‌والد در همان سطح بالا می‌ماند */
	public static function list( Config $c, array $headings ): string {
		if ( ! $headings ) {
			return '<ol class="tk-toc__list"></ol>';
		}

		$top     = min( array_column( $headings, 'level' ) );
		$html    = '<ol class="tk-toc__list">';
		$depth   = 0; // تعداد ol باز داخل لیست اصلی
		$counter = [ 0, 0, 0 ];
		$first   = true;

		foreach ( $headings as $h ) {
			$level = max( 0, min( 2, $h['level'] - $top ) );
			$level = min( $level, $first ? 0 : $depth + 1 );

			if ( ! $first ) {
				if ( $level > $depth ) {
					$html .= '<ol class="tk-toc__sub">';
				} else {
					$html .= '</li>';
					for ( ; $depth > $level; $depth-- ) {
						$html .= '</ol></li>';
					}
				}
			}
			$depth = $level;
			$first = false;

			$counter[ $level ]++;
			for ( $i = $level + 1; $i < 3; $i++ ) {
				$counter[ $i ] = 0;
			}

			$html .= '<li class="tk-toc__item tk-toc__item--l' . ( $level + 1 ) . '"><a class="tk-toc__link" href="#' . esc_attr( rawurlencode( $h['id'] ) ) . '" data-target="' . esc_attr( $h['id'] ) . '">'
				. self::number( $c, $counter, $level )
				. '<span class="tk-toc__text">' . esc_html( $h['text'] ) . '</span></a>';
		}

		$html .= '</li>';
		for ( ; $depth > 0; $depth-- ) {
			$html .= '</ol></li>';
		}

		return $html . '</ol>';
	}

	private static function number( Config $c, array $counter, int $level ): string {
		if ( 'none' === $c->numbering || ( 'flat' === $c->numbering && $level > 0 ) ) {
			return '';
		}
		$num = 'nested' === $c->numbering ? implode( '.', array_slice( $counter, 0, $level + 1 ) ) : (string) $counter[0];
		$num = $c->persian_digits ? Jalali::digits( $num ) : $num;

		return '<span class="tk-toc__num">' . esc_html( $num ) . '<span class="tk-toc__sep">.</span></span>';
	}
}
