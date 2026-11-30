<?php
namespace Tekto_Core\Widgets\Social;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML شبکه‌های اجتماعی:
 *
 *   div.tk-social[data-tk-social]
 *     ul.tk-social__list[aria-label]
 *       li.tk-social__item.tk-social__item--{network}.elementor-repeater-item-{id}
 *         span.tk-social__sep (از دومی)
 *         a.tk-social__link[aria-label][data-tooltip] | button.tk-social__link[data-tk-action=copy|native]
 *           span.tk-icon.tk-social__icon + span.tk-social__label
 *
 * رنگ برند هر شبکه در متغیر --tk-social-brand روی li است.
 */
final class Renderer {

	/**
	 * @param array{url:string,title:string} $share صفحه‌ای که به اشتراک گذاشته می‌شود
	 */
	public static function render( Config $c, array $share ): string {
		$items = '';
		$n     = 0;

		foreach ( $c->items as $item ) {
			$li = self::item( $c, $item, $share, $n );
			if ( '' !== $li ) {
				$items .= $li;
				$n++;
			}
		}

		if ( '' === $items ) {
			return '';
		}

		$classes = [ 'tk-social', 'tk-social--' . $c->mode, 'tk-social--label-' . $c->label_mode ];
		if ( $c->show_sep ) {
			$classes[] = 'has-sep';
		}

		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-tk-social data-copied="' . esc_attr( $c->copied_text ) . '">'
			. '<ul class="tk-social__list" aria-label="' . esc_attr( $c->aria_label ) . '">' . $items . '</ul>'
			. '<span class="tk-social__status" role="status" aria-live="polite"></span>'
			. '</div>';
	}

	private static function item( Config $c, array $item, array $share, int $n ): string {
		$network = $item['network'];
		$action  = Networks::action( $network );
		$label   = '' !== $item['label'] ? $item['label'] : Networks::label( $network );
		$label   = '' !== $label ? $label : __( 'لینک', 'tekto-core' );

		if ( '' === $action ) {
			$url = self::url( $c, $item, $share );
			if ( '' === $url ) {
				return '';
			}
		}

		$icon = '';
		if ( ! empty( $item['icon']['value'] ) ) {
			$icon = Icons::inner( Icons::CUSTOM, $item['icon'], '' );
		}
		if ( '' === $icon ) {
			$icon = Networks::svg( $network );
		}

		$inner = Icons::wrap( $icon, 'tk-social__icon', $c->original_colors && ! empty( $item['icon']['value'] ) )
			. '<span class="tk-social__label">' . esc_html( $label ) . '</span>';

		$common = ' class="tk-social__link" aria-label="' . esc_attr( $label ) . '"'
			. ( Config::LABEL_TOOLTIP === $c->label_mode ? ' data-tooltip="' . esc_attr( $label ) . '"' : '' );

		if ( '' !== $action ) {
			$el = '<button type="button"' . $common . ' data-tk-action="' . esc_attr( $action ) . '" data-url="' . esc_url( $share['url'] ) . '" data-title="' . esc_attr( $share['title'] ) . '"' . ( 'native' === $action ? ' hidden' : '' ) . '>' . $inner . '</button>';
		} else {
			$external = 0 === strpos( $url, 'http' );
			$rel      = array_filter( [ $external && $c->new_tab ? 'noopener' : '', $c->nofollow ? 'nofollow' : '', $external ? 'noreferrer' : '' ] );
			$el       = '<a' . $common . ' href="' . esc_url( $url, [ 'http', 'https', 'tel', 'mailto', 'sms', 'geo' ] ) . '"'
				. ( $external && $c->new_tab ? ' target="_blank"' : '' )
				. ( $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '' ) . '>' . $inner . '</a>';
		}

		$brand = Networks::brand( $network );

		return '<li class="tk-social__item tk-social__item--' . esc_attr( $network ) . ' elementor-repeater-item-' . esc_attr( $item['id'] ) . '"'
			. ( '' !== $brand ? ' style="--tk-social-brand:' . esc_attr( $brand ) . '"' : '' ) . '>'
			. ( $n > 0 && $c->show_sep ? '<span class="tk-social__sep" aria-hidden="true"></span>' : '' )
			. $el . '</li>';
	}

	private static function url( Config $c, array $item, array $share ): string {
		if ( Config::MODE_SHARE === $c->mode ) {
			return Networks::CUSTOM === $item['network']
				? str_replace( [ '{url}', '{title}' ], [ rawurlencode( $share['url'] ), rawurlencode( $share['title'] ) ], $item['url'] )
				: Networks::share_url( $item['network'], $share['url'], $share['title'] );
		}

		if ( Networks::CUSTOM === $item['network'] ) {
			return $item['url'];
		}

		return Networks::profile_url( $item['network'], $item['value'], $item['message'] );
	}
}
