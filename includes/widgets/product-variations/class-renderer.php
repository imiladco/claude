<?php
namespace Tekto_Core\Widgets\Product_Variations;

use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-pv[data-tk-pv]
 *     div.tk-pv__attr.tk-pv__attr--{color|button}[data-attr] ×n
 *       div.tk-pv__head > span.tk-pv__dot + span.tk-pv__label + span.tk-pv__value[aria-live]
 *       div.tk-pv__options[role=radiogroup] > button.tk-pv__opt[role=radio][data-value] ×n
 *     div.tk-pv__foot > p.tk-pv__status[aria-live] + button.tk-pv__reset
 */
final class Renderer {

	/**
	 * @param array $data     Product_State::data()
	 * @param array $selected نام فیلد => مقدار انتخاب‌شده (نشانی / پیش‌فرض)
	 * @param array $s        تنظیمات
	 */
	public static function render( array $data, array $selected, array $s, string $uid, string $check ): string {
		$persian = 'yes' === ( $s['persian_digits'] ?? 'yes' );
		$style   = in_array( $s['style'] ?? '', [ 'buttons', 'swatches' ], true ) ? $s['style'] : 'auto';
		$cfg     = [
			'product'     => (int) $data['id'],
			'deselect'    => 'yes' === ( $s['deselect'] ?? '' ),
			'unavailable' => 'hide' === ( $s['unavailable'] ?? '' ) ? 'hide' : 'disable',
			'oos'         => 'disable' === ( $s['oos'] ?? '' ) ? 'disable' : 'mark',
			'placeholder' => self::text( $s, 'placeholder', __( 'انتخاب کنید', 'tekto-core' ) ),
			'noMatch'     => self::text( $s, 'no_match_text', __( 'این ترکیب موجود نیست؛ گزینهٔ دیگری انتخاب کنید.', 'tekto-core' ) ),
			'oosText'     => self::text( $s, 'oos_text', __( 'ناموجود', 'tekto-core' ) ),
			'persian'     => $persian,
		];
		$html = '<div class="tk-pv" data-tk-pv="' . esc_attr( (string) wp_json_encode( $cfg ) ) . '">';

		foreach ( $data['attributes'] as $i => $a ) {
			$color = 'swatches' === $style || ( 'auto' === $style && ! empty( $a['visual'] ) );
			$sel   = (string) ( $selected[ $a['name'] ] ?? '' );
			$id    = 'tk-pv-' . $uid . '-' . $i;
			$cur   = '';
			foreach ( $a['options'] as $o ) {
				if ( $o['value'] === $sel ) {
					$cur = self::label( $o['label'], $persian );
				}
			}
			$html .= '<div class="tk-pv__attr tk-pv__attr--' . ( $color ? 'color' : 'button' ) . '" data-attr="' . esc_attr( $a['name'] ) . '">'
				. '<div class="tk-pv__head"><span class="tk-pv__dot" aria-hidden="true"></span><span class="tk-pv__label" id="' . esc_attr( $id ) . '">' . esc_html( $a['label'] ) . ' :</span>'
				. '<span class="tk-pv__value' . ( '' === $cur ? ' is-empty' : '' ) . '" aria-live="polite">' . esc_html( '' !== $cur ? $cur : $cfg['placeholder'] ) . '</span></div>'
				. '<div class="tk-pv__options" role="radiogroup" aria-labelledby="' . esc_attr( $id ) . '">';
			$first = true;
			$short = ! $color && 'full' !== ( $s['button_label'] ?? 'short' ) ? self::shorten( array_column( $a['options'], 'label' ) ) : [];
			foreach ( $a['options'] as $k => $o ) {
				$on    = $o['value'] === $sel;
				$label = self::label( $o['label'], $persian );
				$focus = $on || ( '' === $sel && $first );
				$first = false;
				if ( $color ) {
					$fill  = ! empty( $o['image'] ) ? 'background-image:url(' . esc_url( $o['image'] ) . ')' : ( ! empty( $o['color'] ) ? '--tk-pv-swatch:' . $o['color'] : '' );
					$html .= '<button type="button" class="tk-pv__opt tk-pv__opt--swatch' . ( $on ? ' is-selected' : '' ) . ( empty( $o['color'] ) && empty( $o['image'] ) ? ' is-blank' : '' ) . ( ! empty( $o['color'] ) && self::light( (string) $o['color'] ) ? ' is-light' : '' ) . '" role="radio" aria-checked="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $focus ? '0' : '-1' ) . '" data-value="' . esc_attr( $o['value'] ) . '" data-label="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">'
						. '<span class="tk-pv__swatch"' . ( '' !== $fill ? ' style="' . esc_attr( $fill ) . '"' : '' ) . '>' . ( empty( $o['color'] ) && empty( $o['image'] ) ? '<span class="tk-pv__swatch-text">' . esc_html( $label ) . '</span>' : '' ) . '</span>'
						. '<span class="tk-pv__check" aria-hidden="true">' . $check . '</span>'
						. '<span class="tk-pv__tip" aria-hidden="true">' . esc_html( $label ) . '</span>'
						. '</button>';
				} else {
					$html .= '<button type="button" class="tk-pv__opt tk-pv__opt--button' . ( $on ? ' is-selected' : '' ) . '" role="radio" aria-checked="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $focus ? '0' : '-1' ) . '" data-value="' . esc_attr( $o['value'] ) . '" data-label="' . esc_attr( $label ) . '"' . ( isset( $short[ $k ] ) ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>'
						. '<span class="tk-pv__text">' . esc_html( isset( $short[ $k ] ) ? self::label( $short[ $k ], $persian ) : $label ) . '</span>'
						. '</button>';
				}
			}
			$html .= '</div></div>';
		}

		$html .= '<div class="tk-pv__foot"><p class="tk-pv__status" role="status" aria-live="polite" hidden></p>';
		if ( 'yes' === ( $s['show_reset'] ?? 'yes' ) ) {
			$html .= '<button type="button" class="tk-pv__reset"' . ( array_filter( $selected ) ? '' : ' hidden' ) . '>' . esc_html( self::text( $s, 'reset_text', __( 'پاک کردن انتخاب', 'tekto-core' ) ) ) . '</button>';
		}

		return $html . '</div></div>';
	}

	private static function text( array $s, string $key, string $default ): string {
		$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';

		return '' !== $v ? $v : $default;
	}

	private static function label( string $label, bool $persian ): string {
		return $persian ? Jalali::digits( $label ) : $label;
	}

	/**
	 * واحد مشترک: «۶ میلی متر، ۸ میلی متر…» ← «۶، ۸…» (فقط وقتی همه همان
	 * پسوند را دارند و چیزی جز آن می‌ماند). کلید = اندیس گزینه.
	 *
	 * @param string[] $labels
	 * @return string[]
	 */
	public static function shorten( array $labels ): array {
		$labels = array_values( $labels );
		if ( count( $labels ) < 2 ) {
			return [];
		}
		$words = array_map( static function ( $l ) {
			return preg_split( '/\s+/u', trim( (string) $l ) ) ?: [];
		}, $labels );
		$suffix = [];
		for ( $n = 1; ; $n++ ) {
			$tail = null;
			foreach ( $words as $w ) {
				if ( count( $w ) <= $n ) {
					break 2; // باید چیزی جلوی پسوند بماند
				}
				$t = array_slice( $w, -$n );
				if ( null === $tail ) {
					$tail = $t;
				} elseif ( $t !== $tail ) {
					break 2;
				}
			}
			$suffix = $tail;
		}
		if ( ! $suffix ) {
			return [];
		}

		return array_map( static function ( $w ) use ( $suffix ) {
			return implode( ' ', array_slice( $w, 0, count( $w ) - count( $suffix ) ) );
		}, $words );
	}

	/** رنگ روشن (کرم، سفید…): تیک تیره و حاشیهٔ نازک تا دیده شود */
	public static function light( string $hex ): bool {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( strlen( $hex ) < 6 ) {
			return false;
		}
		[ $r, $g, $b ] = [ hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) ];

		return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 186;
	}

	/**
	 * انتخاب اولیه: همان قاعدهٔ product-state.js (نشانی، وگرنه پیش‌فرض محصول)
	 * تا صفحه بی‌پرش با همان انتخاب باز شود.
	 */
	public static function selected( array $data, array $get ): array {
		$out = [];
		foreach ( $data['attributes'] as $a ) {
			$values = array_column( $a['options'], 'value' );
			$url    = isset( $get[ $a['name'] ] ) && is_scalar( $get[ $a['name'] ] ) ? (string) wp_unslash( $get[ $a['name'] ] ) : null;
			$def    = (string) ( ( (array) $data['defaults'] )[ $a['name'] ] ?? '' );
			$out[ $a['name'] ] = null !== $url && in_array( $url, $values, true ) ? $url : ( in_array( $def, $values, true ) ? $def : '' );
		}

		return $out;
	}
}
