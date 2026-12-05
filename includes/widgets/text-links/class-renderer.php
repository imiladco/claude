<?php
namespace Tekto_Core\Widgets\Text_Links;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   ul.tk-tl[aria-label] > li.tk-tl__item
 *     a.tk-tl__link(.is-active)[aria-current=page] > span.tk-tl__text
 *
 * خط زیرین ::after همان span متن است (هاور و فعال)؛ بدون اسکریپت.
 */
final class Renderer {

	/**
	 * @param array<int,array<string,string>> $links ویژگی‌های آمادهٔ لینک هر مورد (خالی = بدون لینک)
	 */
	public static function render( Config $c, array $links ): string {
		if ( ! $c->items ) {
			return '';
		}

		$html = '<ul class="tk-tl"' . ( '' !== $c->label ? ' aria-label="' . esc_attr( $c->label ) . '"' : '' ) . '>';
		foreach ( $c->items as $i => $item ) {
			$attrs  = $links[ $i ] ?? [];
			$tag    = $attrs ? 'a' : 'span';
			$class  = 'tk-tl__link' . ( $item['active'] ? ' is-active' : '' );
			$extra  = '';
			foreach ( $attrs as $name => $value ) {
				if ( 'class' === $name ) {
					$class .= ' ' . $value;
					continue;
				}
				$extra .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
			}
			if ( $item['active'] && $attrs ) {
				$extra .= ' aria-current="' . ( $item['page'] ? 'page' : 'true' ) . '"';
			}
			$html .= '<li class="tk-tl__item elementor-repeater-item-' . esc_attr( $item['id'] ) . '">'
				. '<' . $tag . ' class="' . esc_attr( $class ) . '"' . $extra . '><span class="tk-tl__text">' . esc_html( $item['text'] ) . '</span></' . $tag . '>'
				. '</li>';
		}

		return $html . '</ul>';
	}
}
