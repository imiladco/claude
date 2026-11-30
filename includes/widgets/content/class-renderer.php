<?php
namespace Tekto_Core\Widgets\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML:
 *
 *   div.tk-ct[.is-collapsible][data-tk-ct]
 *     div.tk-ct__body#…   ← محتوای غنی (تیتر، پاراگراف، جدول، گالری…)
 *     div.tk-ct__fade
 *     button.tk-ct__toggle[aria-expanded][aria-controls]
 */
final class Renderer {

	public static function render( Config $c, string $html, string $uid, string $icon ): string {
		if ( '' === trim( wp_strip_all_tags( $html, true ) ) && false === stripos( $html, '<img' ) && false === stripos( $html, '<iframe' ) ) {
			return '' !== $c->empty_text ? '<div class="tk-ct is-empty"><p>' . esc_html( $c->empty_text ) . '</p></div>' : '';
		}

		$body_id = 'tk-ct-' . sanitize_html_class( $uid );
		$classes = 'tk-ct' . ( $c->collapse ? ' is-collapsible' : '' );
		$data    = $c->collapse ? ' data-tk-ct="' . esc_attr( (string) wp_json_encode( [ 'more' => $c->more_text, 'less' => $c->less_text, 'showLess' => $c->show_less ] ) ) . '"' : '';

		$out = '<div class="' . $classes . '"' . $data . '><div class="tk-ct__body" id="' . esc_attr( $body_id ) . '">' . $html . '</div>';

		if ( $c->collapse ) {
			$out .= '<div class="tk-ct__fade" aria-hidden="true"></div>'
				. '<button type="button" class="tk-ct__toggle" aria-expanded="false" aria-controls="' . esc_attr( $body_id ) . '" hidden>'
				. '<span class="tk-ct__toggle-text">' . esc_html( $c->more_text ) . '</span>' . $icon . '</button>';
		}

		return $out . '</div>';
	}
}
