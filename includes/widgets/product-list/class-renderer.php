<?php
namespace Tekto_Core\Widgets\Product_List;

use Tekto_Core\Widgets\Header\Header_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ لیست محصولات؛ بدون وابستگی به المنتور.
 *
 *   .tk-pl[data-tk-pl]
 *     style                         تعداد کارت هر دستگاه (با نقاط شکست واقعی سایت)
 *     .tk-pl__grid
 *       .tk-pl__item × N            خروجی قالب Listing
 *       a.tk-pl__more               «مشاهده همه»: کاشی آخر گرید یا ردیف تمام‌عرض
 *     .tk-pl__empty
 */
final class Renderer {

	/**
	 * @param string[] $items
	 * @param array<string,string> $more_attrs ویژگی‌های لینک «مشاهده همه»
	 */
	public static function render( Config $c, array $items, array $data, string $count_css, string $more_icon, array $more_attrs ): string {
		$html  = '<div class="tk-pl' . ( $items ? '' : ' tk-pl--empty' ) . '" data-tk-pl="' . esc_attr( (string) wp_json_encode( $data ) ) . '"';
		$html .= '' !== $c->sync_id ? ' data-tk-sync="' . esc_attr( $c->sync_id ) . '"' : '';
		$html .= '>';

		if ( '' !== $count_css ) {
			$html .= '<style>' . $count_css . '</style>';
		}

		$html .= '<div class="tk-pl__grid">' . self::items( $items ) . self::more( $c, $more_icon, $more_attrs ) . '</div>';
		$html .= '<div class="tk-pl__empty"' . ( $items ? ' hidden' : '' ) . '>' . esc_html( $c->empty_text ) . '</div>';

		return $html . '</div>';
	}

	/** فقط کارت‌ها؛ پاسخ ایجکس هم همین را برمی‌گرداند */
	public static function items( array $items ): string {
		$html = '';
		foreach ( $items as $item ) {
			$html .= '<div class="tk-pl__item">' . $item . '</div>';
		}

		return $html;
	}

	private static function more( Config $c, string $icon, array $attrs ): string {
		if ( ! $c->show_more || '' === $c->more_text ) {
			return '';
		}

		$tag  = isset( $attrs['href'] ) && '' !== $attrs['href'] ? 'a' : 'span';
		$text = '<span class="tk-pl__more-text">' . esc_html( $c->more_text ) . '</span>';

		return '<' . $tag . ' class="tk-pl__more"' . Header_Renderer::attrs( $attrs ) . '>'
			. ( $c->more_icon_after ? $text . $icon : $icon . $text )
			. '</' . $tag . '>';
	}

	/**
	 * CSS تعداد کارت هر دستگاه.
	 *
	 * یک کوئری با بیشترین تعداد زده می‌شود و هر دستگاه کارت‌های اضافه را با
	 * nth-child پنهان می‌کند (کاشی «مشاهده همه» کلاس دیگری دارد و شمرده
	 * نمی‌شود). Elementor برای عدد کنترل نمی‌تواند «n+۱» بسازد، پس CSS اینجا
	 * با نقاط شکست فعال خودِ سایت ساخته می‌شود.
	 *
	 * @param array<string,int>      $visible دستگاه => تعداد
	 * @param array<string,int|null> $devices خروجی Responsive::devices()
	 */
	public static function count_css( string $scope, array $visible, array $devices ): string {
		$css = '';
		foreach ( $devices as $device => $max ) {
			$n    = (int) ( $visible[ $device ] ?? 0 );
			$rule = $scope . ' .tk-pl__item{display:block}' . $scope . ' .tk-pl__item:nth-child(n+' . ( $n + 1 ) . '){display:none}';
			$css .= null === $max ? $rule : '@media (max-width:' . (int) $max . 'px){' . $rule . '}';
		}

		return $css;
	}
}
