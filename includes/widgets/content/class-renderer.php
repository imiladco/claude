<?php
namespace Tekto_Core\Widgets\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML:
 *
 *   div.tk-ct[.is-collapsible.is-clamped.tk-ct--toggle-{style}][data-tk-ct]
 *     div.tk-ct__clip              ← پنجرهٔ باز و بسته (ارتفاع و محو انتها روی این)
 *       div.tk-ct__body#…          ← محتوای غنی؛ خودش هیچ‌وقت بریده نمی‌شود، پس
 *                                    اندازه‌اش همیشه ارتفاع واقعی متن است
 *     div.tk-ct__more              ← ردیف دکمه
 *       button.tk-ct__toggle[aria-expanded][aria-controls] > span.tk-ct__toggle-text + آیکون
 *
 * is-clamped از سرور می‌آید تا متن بلند از اولین نقاشی بسته باشد (بدون پرش
 * بعد از اجرای اسکریپت)؛ اسکریپت اگر متن کوتاه بود برش و دکمه را برمی‌دارد.
 * بدون جاوااسکریپت استایل <noscript> هدر متن کامل را نشان می‌دهد.
 */
final class Renderer {

	public static function render( Config $c, string $html, string $uid, string $icon ): string {
		if ( '' === trim( wp_strip_all_tags( $html, true ) ) && false === stripos( $html, '<img' ) && false === stripos( $html, '<iframe' ) ) {
			return '' !== $c->empty_text ? '<div class="tk-ct is-empty"><p>' . esc_html( $c->empty_text ) . '</p></div>' : '';
		}

		$body_id = 'tk-ct-' . sanitize_html_class( $uid );

		if ( ! $c->collapse ) {
			return '<div class="tk-ct"><div class="tk-ct__body" id="' . esc_attr( $body_id ) . '">' . $html . '</div></div>';
		}

		$data = (string) wp_json_encode( [ 'more' => $c->more_text, 'less' => $c->less_text, 'showLess' => $c->show_less ] );

		return '<div class="tk-ct is-collapsible is-clamped tk-ct--toggle-' . esc_attr( $c->toggle_style ) . '" data-tk-ct="' . esc_attr( $data ) . '">'
			. '<div class="tk-ct__clip"><div class="tk-ct__body" id="' . esc_attr( $body_id ) . '">' . $html . '</div></div>'
			. '<div class="tk-ct__more">'
			. '<button type="button" class="tk-ct__toggle" aria-expanded="false" aria-controls="' . esc_attr( $body_id ) . '">'
			. '<span class="tk-ct__toggle-text">' . esc_html( $c->more_text ) . '</span>' . $icon . '</button>'
			. '</div></div>';
	}
}
