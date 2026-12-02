<?php
namespace Tekto_Core\Widgets\Product_Specs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-sp[data-tk-sp]
 *     dl.tk-sp__list > div.tk-sp__row[data-key][data-attr?][data-options?] > dt.tk-sp__label + dd.tk-sp__value ×n
 *     button.tk-sp__more (اگر ردیف‌ها از «تعداد اولیه» بیشترند)
 */
final class Renderer {

	public static function render( Config $c, array $rows, int $product_id, string $uid ): string {
		$extra = $c->limit > 0 ? max( 0, count( $rows ) - $c->limit ) : 0;
		$data  = [ 'product' => $product_id, 'glue' => $c->glue ];
		$id    = 'tk-sp-' . $uid;
		$html  = '<div class="tk-sp' . ( $extra ? ' is-collapsed' : '' ) . '" data-tk-sp="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
		$html .= '<dl class="tk-sp__list" id="' . esc_attr( $id ) . '">';
		foreach ( $rows as $i => $r ) {
			$attrs = ' data-key="' . esc_attr( $r['key'] ) . '"';
			if ( ! empty( $r['attr'] ) ) {
				$attrs .= ' data-attr="' . esc_attr( $r['attr'] ) . '" data-options="' . esc_attr( (string) wp_json_encode( $r['options'] ?? [] ) ) . '"';
			}
			if ( ! empty( $r['live'] ) ) {
				$attrs .= ' data-live="' . esc_attr( $r['live'] ) . '"';
			}
			$hidden = $extra && $i >= $c->limit;
			$value  = ! empty( $r['html'] ) ? $r['value'] : esc_html( $r['value'] );
			$html  .= '<div class="tk-sp__row' . ( $hidden ? ' is-extra' : '' ) . '"' . $attrs . '>'
				. '<dt class="tk-sp__label">' . esc_html( $r['label'] ) . '</dt>'
				. '<dd class="tk-sp__value" data-all="' . esc_attr( wp_strip_all_tags( $value ) ) . '">' . $value . '</dd>'
				. '</div>';
		}
		$html .= '</dl>';
		if ( $extra ) {
			$html .= '<button type="button" class="tk-sp__more" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-more="' . esc_attr( $c->more_text ) . '" data-less="' . esc_attr( $c->less_text ) . '"><span class="tk-sp__more-text">' . esc_html( $c->more_text ) . '</span><span class="tk-sp__more-icon" aria-hidden="true"></span></button>';
		}

		return $html . '</div>';
	}
}
