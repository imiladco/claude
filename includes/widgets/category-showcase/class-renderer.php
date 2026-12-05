<?php
namespace Tekto_Core\Widgets\Category_Showcase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ ویجت نمایش دسته‌بندی‌ها. تصویر، ویژگی‌های لینک و قالب Listing را
 * صدازننده آماده می‌کند؛ اینجا فقط ساختار و escape.
 *
 *   .tk-cats[data-tk-cats].tk-cats--hover-{fx}.tk-cats--in-{entrance}
 *     .tk-cats__viewport
 *       ul.tk-cats__list
 *         li.tk-cats__item(.is-active)
 *           a.tk-cats__link | span.tk-cats__link
 *             span.tk-cats__tile
 *               span.tk-cats__media   img.tk-cats__img | span.tk-cats__ph
 *               span.tk-cats__badge
 *             span.tk-cats__text  span.tk-cats__name + span.tk-cats__count
 *         li.tk-cats__item.tk-cats__item--listing   (قالب Listing جت‌انجین)
 *     button.tk-cats__arrow--prev / --next
 */
final class Renderer {

	/**
	 * @param array $items آیتم‌های Source با کلیدهای افزوده: img (HTML)،
	 *                     attrs (ویژگی‌های لینک)، listing (HTML قالب)
	 * @param array{prev:string,next:string} $icons
	 */
	public static function render( Config $c, array $items, array $icons ): string {
		$classes = [
			'tk-cats',
			'tk-cats--hover-' . $c->hover,
			'tk-cats--in-' . $c->entrance,
		];
		if ( $c->fade ) {
			$classes[] = 'tk-cats--fade';
		}
		if ( $c->snap ) {
			$classes[] = 'tk-cats--snap';
		}
		if ( $c->listing_id ) {
			$classes[] = 'tk-cats--listing';
		}
		// ورود از همان اولین نقاشی آماده است تا آیتم‌ها پیش از اجرای اسکریپت
		// دیده نشوند و بعد دوباره با انیمیشن نیایند. اسکریپت اگر نتواند انیمیشن
		// را اجرا کند (کاهش حرکت، مرورگر قدیمی) این کلاس را برمی‌دارد.
		if ( 'none' !== $c->entrance && ! $c->editing ) {
			$classes[] = 'is-armed';
		}

		$label = '' !== $c->label ? $c->label : __( 'دسته‌بندی‌ها', 'tekto-core' );
		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-tk-cats="' . esc_attr( (string) wp_json_encode( $c->script() ) ) . '">';
		$html .= '<div class="tk-cats__viewport"><ul class="tk-cats__list" role="list" aria-label="' . esc_attr( $label ) . '">';

		foreach ( array_values( $items ) as $i => $item ) {
			$html .= self::item( $c, $item, $i );
		}

		$html .= '</ul></div>';

		if ( $c->arrows ) {
			$html .= '<button type="button" class="tk-cats__arrow tk-cats__arrow--prev" aria-label="' . esc_attr__( 'دسته‌های قبلی', 'tekto-core' ) . '" hidden>' . $icons['prev'] . '</button>'
				. '<button type="button" class="tk-cats__arrow tk-cats__arrow--next" aria-label="' . esc_attr__( 'دسته‌های بعدی', 'tekto-core' ) . '" hidden>' . $icons['next'] . '</button>';
		}

		return $html . '</div>';
	}

	private static function item( Config $c, array $item, int $i ): string {
		$active = ! empty( $item['active'] );
		$open   = '<li class="tk-cats__item' . ( $active ? ' is-active' : '' ) . ( isset( $item['listing'] ) ? ' tk-cats__item--listing' : '' ) . '" style="--i:' . (int) $i . '">';

		if ( isset( $item['listing'] ) ) {
			return $open . $item['listing'] . '</li>';
		}

		$name  = (string) $item['name'];
		$inner = '<span class="tk-cats__tile">'
			. '<span class="tk-cats__media">' . self::media( $c, $item ) . '</span>'
			. ( '' !== (string) ( $item['badge'] ?? '' ) ? '<span class="tk-cats__badge">' . esc_html( $item['badge'] ) . '</span>' : '' )
			. '</span>';

		$text = '';
		if ( $c->show_name && '' !== $name ) {
			$text .= '<span class="tk-cats__name">' . esc_html( $name ) . '</span>';
		}
		if ( $c->show_count && null !== ( $item['count'] ?? null ) ) {
			$text .= '<span class="tk-cats__count">' . esc_html( self::count( $c, (int) $item['count'] ) ) . '</span>';
		}
		if ( '' !== $text ) {
			$inner .= '<span class="tk-cats__text">' . $text . '</span>';
		}

		$attrs = (array) ( $item['attrs'] ?? [] );
		if ( ! $attrs && '' !== (string) ( $item['url'] ?? '' ) ) {
			$attrs = [ 'href' => (string) $item['url'] ];
			if ( $c->new_tab ) {
				$attrs['target'] = '_blank';
				$attrs['rel']    = 'noopener';
			}
		}

		// نام پنهان است: نام دسته برای صفحه‌خوان و راهنمای اشاره‌گر
		$extra = ! $c->show_name && '' !== $name ? ' aria-label="' . esc_attr( $name ) . '" title="' . esc_attr( $name ) . '"' : '';

		if ( empty( $attrs['href'] ) ) {
			return $open . '<span class="tk-cats__link"' . $extra . '>' . $inner . '</span></li>';
		}

		$attr_html = '';
		foreach ( $attrs as $key => $value ) {
			$key = preg_replace( '/[^a-z0-9_\-:]/', '', strtolower( (string) $key ) );
			if ( '' === $key || 'class' === $key ) {
				continue;
			}
			$attr_html .= ' ' . $key . '="' . ( 'href' === $key ? esc_url( (string) $value ) : esc_attr( (string) $value ) ) . '"';
		}

		return $open . '<a class="tk-cats__link"' . $attr_html . ( $active ? ' aria-current="page"' : '' ) . $extra . '>' . $inner . '</a></li>';
	}

	private static function media( Config $c, array $item ): string {
		if ( '' !== (string) ( $item['img'] ?? '' ) ) {
			return (string) $item['img'];
		}

		if ( ! $c->placeholder ) {
			return '';
		}

		$name    = trim( (string) $item['name'] );
		$initial = '' !== $name ? ( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 ) ) : '';

		return '<span class="tk-cats__ph" aria-hidden="true">' . esc_html( $initial ) . '</span>';
	}

	private static function count( Config $c, int $n ): string {
		$format = '' !== $c->count_format ? $c->count_format : __( '{n} کالا', 'tekto-core' );

		return str_replace( '{n}', function_exists( 'number_format_i18n' ) ? number_format_i18n( $n ) : (string) $n, $format );
	}
}
