<?php
namespace Tekto_Core\Widgets\Product_Slider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ اسلایدر؛ بدون وابستگی به المنتور.
 *
 *   .tk-ps[data-tk-ps]
 *     .tk-ps__viewport.swiper            (کلاس swiper-container برای سوایپرهای قدیمی‌تر)
 *       .swiper-wrapper
 *         .swiper-slide.tk-ps__slide     خروجی قالب Listing
 *     .tk-ps__empty
 *     .tk-ps__nav                        لایهٔ فلش‌ها روی اسلایدر
 *       button.tk-ps__arrow--prev / --next
 *
 * پیش از اجرای اسکریپت (یا بدون آن) اسلایدها با CSS و همان متغیرهای
 * «تعداد در نما» و «فاصله» چیده می‌شوند، پس صفحه هنگام بارگذاری نمی‌پرد.
 */
final class Renderer {

	/**
	 * @param string[] $slides HTML هر اسلاید
	 * @param array    $data   دادهٔ اسکریپت
	 * @param array{prev:string,next:string} $arrows HTML آیکون فلش‌ها (داخل span.tk-icon)
	 */
	public static function render( Config $c, array $slides, array $data, array $arrows ): string {
		$html  = '<div class="tk-ps' . ( $slides ? '' : ' tk-ps--empty' ) . '" data-tk-ps="' . esc_attr( (string) wp_json_encode( $data ) ) . '"';
		$html .= '' !== $c->sync_id ? ' data-tk-sync="' . esc_attr( $c->sync_id ) . '"' : '';
		$html .= ' aria-roledescription="carousel">';

		$html .= '<div class="tk-ps__viewport swiper swiper-container"><div class="swiper-wrapper">';
		$html .= self::slides( $slides );
		$html .= '</div></div>';

		$html .= '<div class="tk-ps__empty"' . ( $slides ? ' hidden' : '' ) . '>' . esc_html( $c->empty_text ) . '</div>';

		$html .= '<div class="tk-ps__nav">'
			. '<button type="button" class="tk-ps__arrow tk-ps__arrow--prev" aria-label="' . esc_attr__( 'قبلی', 'tekto-core' ) . '">' . $arrows['prev'] . '</button>'
			. '<button type="button" class="tk-ps__arrow tk-ps__arrow--next" aria-label="' . esc_attr__( 'بعدی', 'tekto-core' ) . '">' . $arrows['next'] . '</button>'
			. '</div>';

		return $html . '</div>';
	}

	/** فقط اسلایدها؛ پاسخ ایجکس هم همین را برمی‌گرداند */
	public static function slides( array $slides ): string {
		$html  = '';
		$total = count( $slides );

		foreach ( array_values( $slides ) as $i => $slide ) {
			/* translators: 1: slide number, 2: total */
			$label = sprintf( __( '%1$d از %2$d', 'tekto-core' ), $i + 1, $total );
			$html .= '<div class="swiper-slide tk-ps__slide" role="group" aria-label="' . esc_attr( $label ) . '">' . $slide . '</div>';
		}

		return $html;
	}
}
