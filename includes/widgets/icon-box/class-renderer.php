<?php
namespace Tekto_Core\Widgets\Icon_Box;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML باکس آیکون:
 *
 *   div.tk-ib[.has-link.is-link-box]
 *     div.tk-ib__media > span.tk-icon.tk-ib__icon | img.tk-ib__image
 *     div.tk-ib__body
 *       h3.tk-ib__title [> a.tk-ib__link]
 *       p.tk-ib__desc
 *
 * نوع «عدد» (آمار، مثل «+۱۰ دسته‌بندی تخصصی»): عدد قاب آیکون ندارد و کنار
 * عنوان می‌نشیند، توضیح زیر هر دو:
 *
 *   div.tk-ib.is-stat
 *     div.tk-ib__body
 *       div.tk-ib__head
 *         span.tk-ib__stat[data-tk-count] > span.tk-ib__affix.is-prefix, span.tk-ib__num, span.tk-ib__affix.is-suffix
 *         h3.tk-ib__title
 *       p.tk-ib__desc
 *
 * بخش‌های عدد فلکس‌اند، پس ترتیب دیداری پیشوند/عدد/پسوند در راست‌به‌چپ
 * درست است و به الگوریتم دوطرفهٔ متن («+» و «%» خنثی‌اند) وابسته نیست.
 *
 * لینک کل باکس یک لینکِ واقعی روی عنوان است که با ::after روی کل باکس کشیده
 * می‌شود؛ صفحه‌خوان‌ها فقط عنوان را می‌خوانند و متن انتخاب‌پذیر می‌ماند.
 */
final class Renderer {

	private const DESC_TAGS = [ 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'span' => [ 'class' => [], 'style' => [] ], 'mark' => [], 'small' => [], 'u' => [] ];

	/**
	 * @param array<string,string> $link_attrs ویژگی‌های آمادهٔ لینک (href, target, rel)
	 * @param string[]             $extra      کلاس‌های افزوده (آیتم «باکس‌های آیکون»)
	 * @param string               $attrs      ویژگی‌های آمادهٔ افزوده، با فاصلهٔ اول (role…)
	 */
	public static function render( Config $c, array $link_attrs, array $extra = [], string $attrs = '' ): string {
		$stat  = Config::MEDIA_STAT === $c->media ? self::stat( $c ) : '';
		$media = '' === $stat ? self::media( $c ) : '';
		$title = self::title( $c, $link_attrs );
		$body  = ( '' !== $stat ? '<div class="tk-ib__head">' . $stat . $title . '</div>' : $title ) . self::description( $c );

		if ( '' === $media && '' === $body ) {
			return '';
		}

		$classes = [ 'tk-ib' ];
		if ( '' !== $stat ) {
			$classes[] = 'is-stat';
		} elseif ( '' === $media ) {
			$classes[] = 'is-no-media';
		}
		if ( $c->has_link() && '' !== $c->title ) {
			$classes[] = 'has-link';
			$classes[] = Config::AREA_BOX === $c->link_area ? 'is-link-box' : 'is-link-title';
		}

		$classes = array_merge( $classes, $extra );

		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $attrs . '>'
			. ( '' !== $media ? '<div class="tk-ib__media">' . $media . '</div>' : '' )
			. ( '' !== $body ? '<div class="tk-ib__body">' . $body . '</div>' : '' )
			. '</div>';
	}

	public static function stat( Config $c ): string {
		if ( '' === $c->stat_value ) {
			return '';
		}
		$affix = static fn( string $text, string $side ): string => '' !== $text ? '<span class="tk-ib__affix is-' . $side . '">' . esc_html( $text ) . '</span>' : '';
		$count = $c->stat_count ? ' data-tk-count="' . (int) $c->stat_count . '"' : '';

		return '<span class="tk-ib__stat"' . $count . '>'
			. $affix( $c->stat_prefix, 'prefix' )
			. '<span class="tk-ib__num">' . esc_html( $c->stat_value ) . '</span>'
			. $affix( $c->stat_suffix, 'suffix' )
			. '</span>';
	}

	public static function media( Config $c ): string {
		if ( Config::MEDIA_STAT === $c->media ) {
			return '';
		}
		if ( Config::MEDIA_IMAGE === $c->media ) {
			return self::image( $c );
		}

		return Icons::wrap( Icons::inner( $c->media, $c->icon, $c->design_icon ), 'tk-ib__icon', $c->original_colors );
	}

	private static function image( Config $c ): string {
		$alt = '' !== $c->image_alt ? $c->image_alt : $c->title;

		if ( $c->image['id'] && function_exists( 'wp_get_attachment_image' ) ) {
			$html = (string) wp_get_attachment_image( $c->image['id'], 'full', false, [ 'class' => 'tk-ib__image', 'alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async' ] );
			if ( '' !== $html ) {
				return $html;
			}
		}

		if ( '' === $c->image['url'] ) {
			return '';
		}

		return '<img class="tk-ib__image" src="' . esc_url( $c->image['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
	}

	private static function title( Config $c, array $link_attrs ): string {
		if ( '' === $c->title ) {
			return '';
		}

		$text = esc_html( $c->title );

		if ( $c->has_link() && $link_attrs ) {
			$attrs = '';
			foreach ( $link_attrs as $name => $value ) {
				$attrs .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
			}
			$text = '<a class="tk-ib__link"' . $attrs . '>' . $text . '</a>';
		}

		return '<' . $c->title_tag . ' class="tk-ib__title">' . $text . '</' . $c->title_tag . '>';
	}

	private static function description( Config $c ): string {
		if ( '' === $c->description ) {
			return '';
		}

		$html = nl2br( wp_kses( $c->description, self::DESC_TAGS ), false );

		return '<' . $c->description_tag . ' class="tk-ib__desc">' . $html . '</' . $c->description_tag . '>';
	}
}
