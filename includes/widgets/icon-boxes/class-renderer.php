<?php
namespace Tekto_Core\Widgets\Icon_Boxes;

use Tekto_Core\Widgets\Icon_Box\Renderer as Box_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML باکس‌های آیکون:
 *
 *   div.tk-ibs[role=list]
 *     div.tk-ib.tk-ibs__item.elementor-repeater-item-{id}[role=listitem]  (همان باکس آیکون)
 *     span.tk-ibs__sep[aria-hidden]                                        (فقط بین آیتم‌ها)
 *     …
 *
 * جداکننده عنصر واقعیِ فلکس است، نه ::before آیتم: در «ردیف پخش» با
 * space-between دقیقاً وسط فاصلهٔ دو آیتم می‌نشیند، هر عرضی که آیتم‌ها داشته
 * باشند؛ در گرید پنهان است.
 */
final class Renderer {

	/** @param array<int,array<string,string>> $links ویژگی‌های لینک هر آیتم، هم‌اندیس با $c->items */
	public static function render( Config $c, array $links ): string {
		$boxes = [];
		foreach ( $c->items as $i => $item ) {
			$extra = [ 'tk-ibs__item' ];
			if ( '' !== $item['id'] ) {
				$extra[] = 'elementor-repeater-item-' . $item['id'];
			}
			$html = Box_Renderer::render( $item['box'], $links[ $i ] ?? [], $extra, ' role="listitem"' );
			if ( '' !== $html ) {
				$boxes[] = $html;
			}
		}

		if ( ! $boxes ) {
			return '';
		}

		$sep   = $c->divider ? '<span class="tk-ibs__sep" aria-hidden="true"></span>' : '';
		$label = '' !== $c->label ? ' aria-label="' . esc_attr( $c->label ) . '"' : '';

		return '<div class="tk-ibs' . ( $c->divider ? ' has-sep' : '' ) . '" role="list"' . $label . '>' . implode( $sep, $boxes ) . '</div>';
	}
}
