<?php
namespace Cnckaran_Core\Widgets\Header;

use Cnckaran_Core\Support\Attrs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ مشترک سربرگ‌ها؛ بدون وابستگی به المنتور.
 *
 *   .ck-sh[data-ck-sh]
 *     .ck-sh__head
 *       .ck-sh__icon · .ck-sh__title · .ck-sh__divider · .ck-sh__desc · a.ck-sh__link
 *     .ck-sh__dock                      ردیف فیلترها با خط زیرش
 *       .ck-sh__options--tabs [role=tablist]
 *         button.ck-sh__option[data-filters]  > .ck-sh__label + .ck-sh__count
 *         .ck-sh__indicator             خطِ لغزان زیر گزینهٔ فعال
 *       .ck-sh__cond                    کلید وضعیت (همه / نو / استوک)
 *
 * فرزندان head عمداً هم‌سطح‌اند: «توضیح زیر عنوان» فقط چیدمان را از flex به
 * grid می‌برد و مارکاپ برای هر دستگاه یکی می‌ماند.
 *
 * هر گزینه فیلترهای خودش را به‌صورت JSON دارد ({"categories":[12]} یا
 * {"term":34})؛ اسکریپت همان را با cnckaran:sync می‌فرستد.
 */
final class Header_Renderer {

	/** @param array $extra دادهٔ اضافهٔ اسکریپت (مثلاً applyOnLoad) */
	public static function open( Base_Config $c, string $variant, array $extra = [], string $class = '' ): string {
		$data = [ 'sync' => $c->sync_id, 'followLink' => $c->link_follows_tab ] + $extra;

		return '<div class="ck-sh ck-sh--' . esc_attr( $variant . ( '' !== $class ? ' ' . $class : '' ) ) . '" data-ck-sh="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
	}

	public static function heading( Base_Config $c, string $icon ): string {
		$html = $icon;

		if ( '' !== $c->title ) {
			$html .= '<' . $c->title_tag . ' class="ck-sh__title">' . esc_html( $c->title ) . '</' . $c->title_tag . '>';
		}

		if ( '' !== $c->description ) {
			if ( $c->show_divider && '' !== $c->title ) {
				$html .= '<span class="ck-sh__divider" aria-hidden="true"></span>';
			}
			$html .= '<p class="ck-sh__desc">' . esc_html( $c->description ) . '</p>';
		}

		return $html;
	}

	public static function link( Base_Config $c, string $icon, array $attrs ): string {
		if ( ! $c->show_link || '' === $c->link_text ) {
			return '';
		}

		$short = '' !== $c->link_text_short ? $c->link_text_short : $c->link_text;
		$tag   = isset( $attrs['href'] ) && '' !== $attrs['href'] ? 'a' : 'span';

		if ( 'a' === $tag ) {
			$attrs['data-default-href'] = $attrs['href'];
		}

		return '<' . $tag . ' class="ck-sh__link"' . Attrs::html( $attrs ) . '>'
			. '<span class="ck-sh__link-text"><span class="ck-sh__link-full">' . esc_html( $c->link_text ) . '</span><span class="ck-sh__link-short">' . esc_html( $short ) . '</span></span>'
			. $icon . '</' . $tag . '>';
	}

	/**
	 * گروه گزینه‌ها (تب‌های دسته).
	 *
	 * @param array<int,array{label:string,url?:string,filters:array,active?:bool}> $items
	 * @param string $variant فعلاً فقط tabs
	 * @param bool   $sync    false = گزینه‌ها لینک ساده‌اند (اگر url دارند)
	 * @param bool   $badge    شمارندهٔ محصول کنار گزینهٔ فعال؛ عددش را اسلایدر می‌دهد
	 */
	public static function options( array $items, string $variant, bool $sync, string $label, string $extra_class = '', bool $badge = false ): string {
		if ( ! $items ) {
			return '';
		}

		$active_index = 0;
		foreach ( array_values( $items ) as $i => $item ) {
			if ( ! empty( $item['active'] ) ) {
				$active_index = $i;
				break;
			}
		}

		$html = '<div class="ck-sh__options ck-sh__options--' . esc_attr( $variant ) . ( '' !== $extra_class ? ' ' . esc_attr( $extra_class ) : '' ) . '"' . ( $sync ? ' role="tablist"' : '' ) . ' aria-label="' . esc_attr( $label ) . '">';

		foreach ( array_values( $items ) as $i => $item ) {
			$active = $i === $active_index;
			$class  = 'ck-sh__option ck-sh__tab' . ( $active ? ' is-active' : '' );
			$text   = '<span class="ck-sh__label">' . esc_html( $item['label'] ) . '</span>' . ( $sync && $badge ? '<sup class="ck-sh__count" aria-hidden="true"></sup>' : '' );
			$url    = (string) ( $item['url'] ?? '' );

			if ( $sync ) {
				$html .= '<button type="button" role="tab" class="' . $class . '" aria-selected="' . ( $active ? 'true' : 'false' ) . '" tabindex="' . ( $active ? '0' : '-1' ) . '"'
					. ' data-filters="' . esc_attr( (string) wp_json_encode( (object) $item['filters'] ) ) . '"'
					. ( '' !== $url ? ' data-href="' . esc_url( $url ) . '"' : '' ) . '>' . $text . '</button>';
			} elseif ( '' !== $url ) {
				$html .= '<a class="' . $class . '" href="' . esc_url( $url ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . $text . '</a>';
			} else {
				$html .= '<span class="' . $class . '">' . $text . '</span>';
			}
		}

		return $html . '<span class="ck-sh__indicator" aria-hidden="true"></span></div>';
	}
}
