<?php
namespace Tekto_Core\Widgets\Post_Meta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML «اطلاعات محصول»:
 *
 *   div.tk-pm.tk-pm--sep-{line|dot|text|none}
 *     ul.tk-pm__list
 *       li.tk-pm__item.tk-pm__item--{type}.is-{plain|boxed}[.is-hide-mobile]
 *         span.tk-pm__sep (از دومی)
 *         span.tk-pm__box > آیکون / آواتار / پیش‌متن / مقدار
 *
 * جداکننده بیرون از باکس است (طرح: خط بین دو باکس).
 */
final class Renderer {

	/** @param array<int,array{item:array,html:string}> $rows */
	public static function render( Config $c, array $rows ): string {
		$items = '';
		$n     = 0;

		foreach ( $rows as $row ) {
			if ( '' === $row['html'] ) {
				continue;
			}
			$item    = $row['item'];
			$shape   = '' !== $item['shape'] ? $item['shape'] : $c->shape;
			if ( 'reading_time' === $item['type'] && 'badge' === ( $item['rt_style'] ?? '' ) ) {
				$shape = 'badge';
			}
			$classes = [ 'tk-pm__item', 'tk-pm__item--' . $item['type'], 'is-' . $shape, 'elementor-repeater-item-' . $item['id'] ];
			if ( $item['hide_mobile'] ) {
				$classes[] = 'is-hide-mobile';
			}

			$items .= '<li class="' . esc_attr( implode( ' ', $classes ) ) . '">'
				. ( $n > 0 && Config::SEP_NONE !== $c->sep ? self::sep( $c ) : '' )
				. '<span class="tk-pm__box">' . $row['html'] . '</span></li>';
			$n++;
		}

		if ( '' === $items ) {
			return '';
		}

		return '<div class="tk-pm tk-pm--sep-' . esc_attr( $c->sep ) . '"><ul class="tk-pm__list">' . $items . '</ul></div>';
	}

	private static function sep( Config $c ): string {
		$inner = Config::SEP_TEXT === $c->sep ? esc_html( $c->sep_text ) : '';

		return '<span class="tk-pm__sep" aria-hidden="true">' . $inner . '</span>';
	}
}
