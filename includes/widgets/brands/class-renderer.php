<?php
namespace Tekto_Core\Widgets\Brands;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ ویجت برندها؛ تصویر را صدازننده می‌سازد (wp_get_attachment_image).
 *
 *   .tk-brands[data-tk-brands].tk-brands--highlight-{center|hover|none}
 *     .tk-brands__head          آیکون + عنوان | .tk-brands__nav (دو فلش)
 *     .tk-brands__viewport.swiper
 *       .swiper-wrapper
 *         .swiper-slide.tk-brands__slide
 *           a.tk-brands__item   img.tk-brands__logo | span.tk-brands__name
 */
final class Renderer {

	/**
	 * @param array $items خروجی Brands_Source::items، هر کدام با 'logo' (HTML تصویر یا خالی)
	 * @param array{icon:string,prev:string,next:string} $icons
	 */
	public static function render( Config $c, array $items, array $data, array $icons ): string {
		$html  = '<div class="tk-brands tk-brands--highlight-' . esc_attr( $c->highlight ) . '" data-tk-brands="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
		$html .= self::head( $c, $icons );
		$html .= '<div class="tk-brands__viewport swiper swiper-container" aria-roledescription="carousel" aria-label="' . esc_attr( '' !== $c->title ? $c->title : __( 'برندها', 'tekto-core' ) ) . '"><div class="swiper-wrapper">';

		foreach ( $items as $item ) {
			$html .= '<div class="swiper-slide tk-brands__slide">' . self::item( $c, $item ) . '</div>';
		}

		return $html . '</div></div></div>';
	}

	private static function head( Config $c, array $icons ): string {
		$heading = '';
		if ( '' !== $c->title || '' !== $icons['icon'] ) {
			$heading = '<div class="tk-brands__heading">' . $icons['icon']
				. ( '' !== $c->title ? '<' . $c->title_tag . ' class="tk-brands__title">' . esc_html( $c->title ) . '</' . $c->title_tag . '>' : '' )
				. '</div>';
		}

		$nav = '';
		if ( $c->show_arrows ) {
			$nav = '<div class="tk-brands__nav">'
				. '<button type="button" class="tk-brands__arrow tk-brands__arrow--prev" aria-label="' . esc_attr__( 'برند قبلی', 'tekto-core' ) . '">' . $icons['prev'] . '</button>'
				. '<button type="button" class="tk-brands__arrow tk-brands__arrow--next" aria-label="' . esc_attr__( 'برند بعدی', 'tekto-core' ) . '">' . $icons['next'] . '</button>'
				. '</div>';
		}

		return '' === $heading . $nav ? '' : '<div class="tk-brands__head">' . $heading . $nav . '</div>';
	}

	private static function item( Config $c, array $item ): string {
		$inner = '' !== ( $item['logo'] ?? '' )
			? $item['logo']
			: '<span class="tk-brands__name">' . esc_html( $item['name'] ) . '</span>';

		if ( '' === $item['url'] ) {
			return '<span class="tk-brands__item">' . $inner . '</span>';
		}

		return '<a class="tk-brands__item" href="' . esc_url( $item['url'] ) . '" title="' . esc_attr( $item['name'] ) . '"'
			. ( $c->new_tab ? ' target="_blank" rel="noopener"' : '' ) . '>' . $inner . '</a>';
	}
}
