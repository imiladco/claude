<?php
namespace Tekto_Core\Widgets\Button;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ دکمه؛ بدون وابستگی به المنتور.
 *
 *   .tk-button-wrap                 تراز دکمه در ستون
 *     a|button|span.tk-button
 *       .tk-button__text
 *       .tk-button__icon            (ترتیب DOM = ترتیب نمایش)
 */
final class Renderer {

	/** ویژگی‌هایی که هرگز از ورودی پذیرفته نمی‌شوند */
	private const BLOCKED_ATTR = '/^(on|class$|style$)/i';

	public static function render( Config $c, Action $a, string $icon_html ): string {
		$classes = array_merge( [ 'tk-button' ], $a->classes );

		$has_icon = '' !== $icon_html;
		$has_text = '' !== $a->text;

		if ( $has_icon && ! $has_text ) {
			$classes[] = 'tk-button--icon-only';
		}
		if ( '' !== $c->hover_animation ) {
			$classes[] = 'elementor-animation-' . $c->hover_animation;
		}

		$attrs = [];
		foreach ( $a->attrs as $name => $value ) {
			if ( preg_match( '/^[a-z][a-z0-9_:.-]*$/i', (string) $name ) && ! preg_match( self::BLOCKED_ATTR, (string) $name ) ) {
				$attrs[ $name ] = (string) $value;
			}
		}

		if ( '' !== $c->css_id ) {
			$attrs['id'] = $c->css_id;
		}
		if ( '' !== $c->aria_label ) {
			$attrs['aria-label'] = $c->aria_label;
		} elseif ( ! $has_text && ! isset( $attrs['aria-label'] ) ) {
			// دکمهٔ فقط‌آیکون بدون برچسب برای صفحه‌خوان بی‌نام است
			$attrs['aria-label'] = __( 'دکمه', 'tekto-core' );
		}

		$html = '<' . $a->tag . ' class="' . esc_attr( implode( ' ', $classes ) ) . '"';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
		}
		$html .= '>';

		$text = $has_text ? '<span class="tk-button__text">' . esc_html( $a->text ) . '</span>' : '';
		$icon = $has_icon ? '<span class="tk-button__icon' . ( $c->icon_original_colors ? ' is-original-colors' : '' ) . '" aria-hidden="true">' . $icon_html . '</span>' : '';

		$html .= $c->icon_after ? $text . $icon : $icon . $text;
		$html .= '</' . $a->tag . '>';

		return '<div class="tk-button-wrap">' . $html . '</div>';
	}

	/**
	 * آیکون پیش‌فرض طرح (فروشگاه).
	 * بر پایهٔ آیکون building-store از Tabler Icons (MIT).
	 */
	public static function design_icon(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">'
			. '<path d="M3 21h18"/><path d="M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4"/>'
			. '<path d="M5 21V10.85"/><path d="M19 21V10.85"/><path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/></svg>';
	}
}
