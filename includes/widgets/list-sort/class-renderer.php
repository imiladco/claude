<?php
namespace Tekto_Core\Widgets\List_Sort;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کشویی (طرح):
 *   div.tk-so.tk-so--dropdown[data-tk-so][data-tk-sync][data-tk-sync-replace]
 *     div.tk-so__anchor > button.tk-so__trigger[aria-haspopup=listbox] > span.tk-so__icon + span.tk-so__label + span.tk-so__value
 *     div.tk-so__panel > div.tk-so__head (عنوان پنل پایین صفحهٔ موبایل) + ul.tk-so__list[role=listbox]
 *       li.tk-so__option[role=option] > a.tk-so__link (بدون جاوااسکریپت هم کار می‌کند) + span.tk-so__check
 *       span.tk-so__glide (هایلایتِ لغزان پشت گزینه)
 *     div.tk-so__backdrop
 * کنار هم: همان، بدون دکمه و پنل؛ گزینه‌ها مثل زبانه.
 */
final class Renderer {

	public static function render( Config $c, string $uid, string $icon, string $check, string $close ): string {
		$id   = 'tk-so-' . $uid;
		$data = [ 'query' => $c->key(), 'target' => $c->target, 'mobile' => $c->mobile, 'uid' => $uid ];
		$html = '<div class="tk-so tk-so--' . esc_attr( $c->mode ) . ' tk-so--m-' . esc_attr( $c->mobile ) . ' tk-so--marker-' . esc_attr( $c->marker ) . ( $c->show_check ? ' has-check' : '' ) . '" data-tk-so="' . esc_attr( (string) wp_json_encode( $data ) ) . '"' . ( $c->embedded ? ' data-tk-embedded' : ' data-tk-sync="' . esc_attr( $c->key() ) . '" data-tk-sync-replace' ) . '>';

		$list = '<ul class="tk-so__list" id="' . esc_attr( $id ) . '-list" role="listbox" aria-label="' . esc_attr( $c->sheet_title ) . '" tabindex="-1">';
		foreach ( $c->options as $i => $o ) {
			$list .= '<li class="tk-so__option' . ( $o['active'] ? ' is-active' : '' ) . '" id="' . esc_attr( $id . '-' . $o['sort'] ) . '" role="option" aria-selected="' . ( $o['active'] ? 'true' : 'false' ) . '" data-sort="' . esc_attr( $o['sort'] ) . '" style="--i:' . (int) $i . '">'
				. '<a class="tk-so__link" href="' . esc_url( Config::url( $o['sort'] ) ) . '" tabindex="-1" rel="nofollow">' . esc_html( $o['label'] ) . '</a>'
				. '<span class="tk-so__radio" aria-hidden="true"></span>'
				. ( $c->show_check ? '<span class="tk-so__check" aria-hidden="true">' . $check . '</span>' : '' )
				. '</li>';
		}
		$list .= '<li class="tk-so__glide" aria-hidden="true" role="presentation"></li></ul>';

		if ( 'inline' === $c->mode ) {
			if ( '' !== $c->label || '' !== $icon ) {
				$html .= '<span class="tk-so__lead">' . $icon . ( '' !== $c->label ? '<span class="tk-so__label">' . esc_html( $c->label ) . '</span>' : '' ) . '</span>';
			}
			return $html . $list . '</div>';
		}

		$html .= '<div class="tk-so__anchor">';
		$html .= '<button type="button" class="tk-so__trigger" aria-haspopup="listbox" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '-panel">'
			. $icon
			. ( '' !== $c->label ? '<span class="tk-so__label">' . esc_html( $c->label ) . '</span>' : '' )
			. '<span class="tk-so__value"><span class="tk-so__value-text">' . esc_html( $c->current_label ) . '</span></span>'
			. '</button>';
		$html .= '<div class="tk-so__panel" id="' . esc_attr( $id ) . '-panel">'
			. '<div class="tk-so__head"><span class="tk-so__grab" aria-hidden="true"></span><span class="tk-so__title">' . esc_html( $c->sheet_title ) . '</span><button type="button" class="tk-so__close" aria-label="' . esc_attr__( 'بستن', 'tekto-core' ) . '">' . $close . '</button></div>'
			. $list
			. '</div></div>';
		$html .= '<div class="tk-so__backdrop" aria-hidden="true"></div>';

		return $html . '</div>';
	}

	/** آیکون دکمه (طرح: دو فلش ↑↓ که هنگام باز شدن از هم رد می‌شوند) */
	public static function icon( array $s ): string {
		$type = Icons::type( $s['icon_type'] ?? Icons::DESIGN );

		return Icons::wrap( Icons::inner( $type, is_array( $s['icon'] ?? null ) ? $s['icon'] : [], 'sort' ), 'tk-so__icon' . ( Icons::DESIGN === $type ? ' is-design' : '' ) );
	}
}
