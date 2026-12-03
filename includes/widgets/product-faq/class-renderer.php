<?php
namespace Tekto_Core\Widgets\Product_Faq;

use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-faq[data-tk-faq]
 *     details.tk-faq__item[open] ×n          بی‌جاوااسکریپت هم باز و بسته می‌شود
 *     div.tk-faq__sep (بین سوال‌ها)          خط جداکننده؛ فقط در ظاهر «خط جداکننده»
 *       summary.tk-faq__q
 *         {tag}.tk-faq__title > span.tk-faq__num «۱.» + span.tk-faq__text
 *         span.tk-faq__icon
 *       div.tk-faq__a > div.tk-faq__a-inner  جواب
 *   script[type=application/ld+json]         FAQPage برای نتایج گوگل
 */
final class Renderer {

	public const TAGS = [ 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ];

	/**
	 * @param array<int,array{q:string,a:string}> $items
	 * @param array $o [ uid, single, open: first|none|all, numbers, persian, number_format, tag, icon, schema ]
	 */
	public static function render( array $items, array $o ): string {
		if ( ! $items ) {
			return '';
		}
		$tag     = in_array( $o['tag'] ?? '', self::TAGS, true ) ? $o['tag'] : 'h3';
		$single  = ! empty( $o['single'] );
		$open    = in_array( $o['open'] ?? '', [ 'first', 'none', 'all' ], true ) ? $o['open'] : 'first';
		$persian = ! empty( $o['persian'] );
		$format  = (string) ( $o['number_format'] ?? '{n}.' );
		$uid     = preg_replace( '/[^a-z0-9_-]/i', '', (string) ( $o['uid'] ?? 'faq' ) );

		$html = '<div class="tk-faq" data-tk-faq="' . esc_attr( (string) wp_json_encode( [ 'single' => $single ] ) ) . '">';
		foreach ( array_values( $items ) as $i => $it ) {
			$is_open = 'all' === $open ? ! $single || 0 === $i : ( 'first' === $open && 0 === $i );
			$num     = ! empty( $o['numbers'] ) ? str_replace( '{n}', (string) ( $i + 1 ), $format ) : '';
			$html   .= ( $i > 0 ? '<div class="tk-faq__sep" aria-hidden="true"></div>' : '' )
				. '<details class="tk-faq__item"' . ( $is_open ? ' open' : '' ) . ( $single ? ' name="tk-faq-' . esc_attr( $uid ) . '"' : '' ) . '>'
				. '<summary class="tk-faq__q">'
				. '<' . $tag . ' class="tk-faq__title">'
				. ( '' !== $num ? '<span class="tk-faq__num">' . esc_html( $persian ? Jalali::digits( $num ) : $num ) . '</span>' : '' )
				. '<span class="tk-faq__text">' . esc_html( $persian ? Jalali::digits( $it['q'] ) : $it['q'] ) . '</span>'
				. '</' . $tag . '>'
				. '<span class="tk-faq__icon" aria-hidden="true">' . ( $o['icon'] ?? '' ) . '</span>'
				. '</summary>'
				. '<div class="tk-faq__a"><div class="tk-faq__a-inner">' . self::answer( $it['a'] ) . '</div></div>'
				. '</details>';
		}
		$html .= '</div>';

		if ( ! empty( $o['schema'] ) ) {
			$html .= self::schema( $items );
		}

		return $html;
	}

	/** جواب: متن ساده ← پاراگراف؛ HTML ← فقط برچسب‌های امن */
	public static function answer( string $a ): string {
		$a = trim( $a );
		if ( ! preg_match( '#<(p|div|ul|ol|h[1-6]|table|blockquote)\b#i', $a ) ) {
			$a = wpautop( $a );
		}

		return wp_kses_post( $a );
	}

	/** داده‌های ساخت‌یافتهٔ FAQPage (schema.org) */
	public static function schema( array $items ): string {
		$main = [];
		foreach ( $items as $it ) {
			$main[] = [
				'@type'          => 'Question',
				'name'           => wp_strip_all_tags( $it['q'] ),
				'acceptedAnswer' => [
					'@type' => 'Answer',
					'text'  => trim( wp_kses( self::answer( $it['a'] ), [ 'p' => [], 'br' => [], 'a' => [ 'href' => true ], 'ul' => [], 'ol' => [], 'li' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [] ] ) ),
				],
			];
		}
		$json = wp_json_encode( [ '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $main ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );

		return '<script type="application/ld+json" class="tk-faq-schema">' . $json . '</script>';
	}
}
