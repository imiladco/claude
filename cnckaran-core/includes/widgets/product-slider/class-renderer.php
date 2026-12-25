<?php
namespace Cnckaran_Core\Widgets\Product_Slider;

use Cnckaran_Core\Support\Skeleton;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ اسلایدر؛ بدون وابستگی به المنتور.
 *
 *   .ck-ps[data-ck-ps]
 *     .ck-ps__viewport.swiper            (کلاس swiper-container برای سوایپرهای قدیمی‌تر)
 *       .swiper-wrapper
 *         .swiper-slide.ck-ps__slide     کارت محصول یا خروجی قالب Listing
 *     .ck-ps__skeleton                   کارت‌های اسکلتون روی همان جا
 *     .ck-ps__empty
 *     .ck-ps__nav                        لایهٔ فلش‌ها روی اسلایدر
 *       button.ck-ps__arrow--prev / --next
 *
 * پیش از اجرای اسکریپت (یا بدون آن) اسلایدها با CSS و همان متغیرهای
 * «تعداد در نما» و «فاصله» چیده می‌شوند، پس صفحه هنگام بارگذاری نمی‌پرد.
 */
final class Renderer {

	/**
	 * @param string[] $slides HTML هر اسلاید
	 * @param array    $data   دادهٔ اسکریپت
	 * @param array{prev:string,next:string} $arrows HTML آیکون فلش‌ها (داخل span.ck-icon)
	 * @param string $empty_button HTML دکمهٔ «نبود محصول»
	 * @param bool   $preview      اسکلتون ثابت در ویرایشگر
	 */
	public static function render( Config $c, array $slides, array $data, array $arrows, string $empty_button = '', bool $preview = false ): string {
		$class = 'ck-ps ck-ps--' . ( 'listing' === $c->card_source ? 'listing' : 'card' )
			. ( $slides ? '' : ' ck-ps--empty' )
			. ( $c->skeleton_load ? ' ck-ps--sk-load' : '' )
			. ( $c->skeleton_filter ? ' ck-ps--sk-filter' : '' )
			. ( $preview ? ' is-sk-preview' : '' );

		$html  = '<div class="' . esc_attr( $class ) . '" data-ck-ps="' . esc_attr( (string) wp_json_encode( $data ) ) . '"';
		$html .= '' !== $c->sync_id ? ' data-ck-sync="' . esc_attr( $c->sync_id ) . '"' : '';
		$html .= ' aria-roledescription="carousel">';

		$html .= '<div class="ck-ps__viewport swiper swiper-container"><div class="swiper-wrapper">';
		$html .= self::slides( $slides );
		$html .= '</div></div>';

		if ( $c->skeleton_load || $c->skeleton_filter || $preview ) {
			$html .= '<div class="ck-ps__skeleton" aria-hidden="true">' . str_repeat( Skeleton::card( $c->skeleton_items ), $c->skeleton_count() ) . '</div>';
		}

		$html .= '<div class="ck-ps__empty"' . ( $slides ? ' hidden' : '' ) . '>'
			. ( '' !== $c->empty_text ? '<b class="ck-ps__empty-title">' . esc_html( $c->empty_text ) . '</b>' : '' )
			. ( '' !== $c->empty_desc ? '<p class="ck-ps__empty-desc">' . esc_html( $c->empty_desc ) . '</p>' : '' )
			. $empty_button . '</div>';

		$html .= '<div class="ck-ps__nav">'
			. '<button type="button" class="ck-ps__arrow ck-ps__arrow--prev" aria-label="' . esc_attr__( 'قبلی', 'cnckaran-core' ) . '">' . $arrows['prev'] . '</button>'
			. '<button type="button" class="ck-ps__arrow ck-ps__arrow--next" aria-label="' . esc_attr__( 'بعدی', 'cnckaran-core' ) . '">' . $arrows['next'] . '</button>'
			. '</div>';

		return $html . '</div>';
	}

	/** فقط اسلایدها؛ پاسخ ایجکس هم همین را برمی‌گرداند */
	public static function slides( array $slides ): string {
		$html  = '';
		$total = count( $slides );

		foreach ( array_values( $slides ) as $i => $slide ) {
			/* translators: 1: slide number, 2: total */
			$label = sprintf( __( '%1$d از %2$d', 'cnckaran-core' ), $i + 1, $total );
			$html .= '<div class="swiper-slide ck-ps__slide" role="group" aria-label="' . esc_attr( $label ) . '">' . $slide . '</div>';
		}

		return $html;
	}
}
