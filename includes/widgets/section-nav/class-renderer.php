<?php
namespace Tekto_Core\Widgets\Section_Nav;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-sn[data-tk-sn]
 *     div.tk-sn__spacer                    جای نوار وقتی چسبیده است (بی‌پرش)
 *     nav.tk-sn__bar > div.tk-sn__track    در موبایل اسکرول افقی
 *       a.tk-sn__item[data-target] > span.tk-sn__dot + span.tk-sn__text
 */
final class Renderer {

	public static function render( array $items, array $cfg ): string {
		$html = '<div class="tk-sn' . ( ! empty( $cfg['editor'] ) ? ' is-editor' : '' ) . '" data-tk-sn="' . esc_attr( (string) wp_json_encode( $cfg ) ) . '">'
			. '<div class="tk-sn__spacer" aria-hidden="true"></div>'
			. '<nav class="tk-sn__bar" aria-label="' . esc_attr__( 'بخش‌های صفحه', 'tekto-core' ) . '"><div class="tk-sn__track">';
		foreach ( array_values( $items ) as $i => $it ) {
			$target = (string) $it['target'];
			$first  = trim( explode( ',', $target )[0] );
			$href   = preg_match( '/^#[A-Za-z][\w-]*$/', $first ) ? $first : '#';
			$html  .= '<a class="tk-sn__item' . ( 0 === $i ? ' is-active' : '' ) . '" href="' . esc_attr( $href ) . '" data-target="' . esc_attr( $target ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '>'
				. '<span class="tk-sn__dot" aria-hidden="true"></span><span class="tk-sn__text">' . esc_html( (string) $it['label'] ) . '</span></a>';
		}

		return $html . '</div></nav></div>';
	}
}
