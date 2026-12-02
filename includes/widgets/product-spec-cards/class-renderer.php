<?php
namespace Tekto_Core\Widgets\Product_Spec_Cards;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-sc[data-tk-sp]                      (product-specs.js: مقدار گونه‌سازها زنده)
 *     div.tk-sc__head > {tag}.tk-sc__title + a.tk-sc__more[data-tk-jump]
 *     div.tk-sc__grid > div.tk-sp__row.tk-sc__card[data-attr?] > span.tk-sc__label + span.tk-sp__value.tk-sc__value
 */
final class Renderer {

	public const TAGS = [ 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ];

	/**
	 * @param array $rows ردیف‌های Product_Specs\Config::rows() (مقدارها از قبل امن)
	 * @param array $o [ product, glue, head, title, tag, more, more_text, more_mobile, href, jump, arrow ]
	 */
	public static function render( array $rows, array $o ): string {
		if ( ! $rows ) {
			return '';
		}
		$tag  = in_array( $o['tag'] ?? '', self::TAGS, true ) ? $o['tag'] : 'h2';
		$html = '<div class="tk-sc" data-tk-sp="' . esc_attr( (string) wp_json_encode( [ 'product' => (int) ( $o['product'] ?? 0 ), 'glue' => (string) ( $o['glue'] ?? '، ' ) ] ) ) . '">';

		if ( ! empty( $o['head'] ) ) {
			$html .= '<div class="tk-sc__head">';
			if ( '' !== (string) ( $o['title'] ?? '' ) ) {
				$html .= '<' . $tag . ' class="tk-sc__title"><span class="tk-sc__dot" aria-hidden="true"></span>' . esc_html( (string) $o['title'] ) . '</' . $tag . '>';
			}
			if ( ! empty( $o['more'] ) && '' !== (string) ( $o['href'] ?? '' ) ) {
				$full   = (string) ( $o['more_text'] ?? '' );
				$mobile = (string) ( $o['more_mobile'] ?? '' );
				$html  .= '<a class="tk-sc__more" href="' . esc_url( (string) $o['href'] ) . '"' . ( ! empty( $o['jump'] ) ? ' data-tk-jump="' . esc_attr( (string) $o['jump'] ) . '"' : '' ) . ( '' !== $mobile && $mobile !== $full ? ' aria-label="' . esc_attr( $full ) . '"' : '' ) . '>'
					. '<span class="tk-sc__more-text' . ( '' !== $mobile && $mobile !== $full ? ' tk-sc__more-text--full' : '' ) . '">' . esc_html( $full ) . '</span>'
					. ( '' !== $mobile && $mobile !== $full ? '<span class="tk-sc__more-text tk-sc__more-text--short" aria-hidden="true">' . esc_html( $mobile ) . '</span>' : '' )
					. '<span class="tk-sc__arrow" aria-hidden="true">' . ( $o['arrow'] ?? '' ) . '</span>'
					. '</a>';
			}
			$html .= '</div>';
		}

		$html .= '<div class="tk-sc__grid">';
		foreach ( $rows as $r ) {
			$attrs = '';
			if ( ! empty( $r['attr'] ) ) {
				$attrs .= ' data-attr="' . esc_attr( $r['attr'] ) . '" data-options="' . esc_attr( (string) wp_json_encode( $r['options'] ?? [] ) ) . '"';
			}
			if ( ! empty( $r['live'] ) ) {
				$attrs .= ' data-live="' . esc_attr( $r['live'] ) . '"';
			}
			$value = ! empty( $r['html'] ) ? $r['value'] : esc_html( $r['value'] );
			$plain = wp_strip_all_tags( $value );
			$html .= '<div class="tk-sp__row tk-sc__card"' . $attrs . '>'
				. '<span class="tk-sc__label">' . esc_html( $r['label'] ) . '</span>'
				. '<span class="tk-sp__value tk-sc__value" data-all="' . esc_attr( $plain ) . '" title="' . esc_attr( $plain ) . '">' . $value . '</span>'
				. '</div>';
		}

		return $html . '</div></div>';
	}

	/**
	 * انتخاب و ترتیب: کلیدها (brand، sku، weight، dimensions، نام ویژگی) به همان
	 * ترتیب؛ خالی = همه به ترتیب خود محصول. سپس سقف تعداد.
	 */
	public static function pick( array $rows, array $keys, int $count ): array {
		if ( $keys ) {
			$out = [];
			foreach ( $keys as $k ) {
				foreach ( $rows as $r ) {
					if ( ( $r['name'] ?? $r['key'] ) === $k ) {
						$out[] = $r;
						break;
					}
				}
			}
			$rows = $out;
		}

		return $count > 0 ? array_slice( array_values( $rows ), 0, $count ) : array_values( $rows );
	}
}
