<?php
namespace Tekto_Core\Widgets\Header;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ مشترک سربرگ‌های اسلایدر؛ بدون وابستگی به المنتور.
 *
 *   .tk-sh[data-tk-sh]
 *     .tk-sh__head
 *       .tk-sh__heading                 آیکون + عنوان + جداکننده + (توضیح | گزینه‌ها)
 *       a.tk-sh__link                   متن کامل/کوتاه + آیکون
 *     .tk-sh__options--tabs|--pills     [role=tablist]
 *       button.tk-sh__option[data-filters]  > .tk-sh__label
 *       .tk-sh__indicator               خط/قرصِ لغزان زیر گزینهٔ فعال
 *
 * هر گزینه فیلترهای خودش را به‌صورت JSON دارد ({"categories":[12]} یا
 * {"orderby":"price","on_sale":false})؛ اسکریپت همان را با tekto:sync
 * می‌فرستد و لازم نیست نوع سربرگ را بداند.
 */
final class Header_Renderer {

	/** @param array $extra دادهٔ اضافهٔ اسکریپت (مثلاً applyOnLoad) */
	public static function open( Base_Config $c, string $variant, array $extra = [] ): string {
		$data = [ 'sync' => $c->sync_id, 'followLink' => $c->link_follows_tab ] + $extra;

		return '<div class="tk-sh tk-sh--' . esc_attr( $variant ) . '" data-tk-sh="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
	}

	/** @param string $extra HTML که بعد از عنوان می‌آید (مثلاً گزینه‌های ترتیب) */
	public static function heading( Base_Config $c, string $icon, string $extra = '' ): string {
		$html = '<div class="tk-sh__heading">' . $icon;

		if ( '' !== $c->title ) {
			$html .= '<' . $c->title_tag . ' class="tk-sh__title">' . esc_html( $c->title ) . '</' . $c->title_tag . '>';
		}

		$after = '' !== $c->description ? '<p class="tk-sh__desc">' . esc_html( $c->description ) . '</p>' : $extra;

		if ( '' !== $after ) {
			if ( $c->show_divider && '' !== $c->title ) {
				$html .= '<span class="tk-sh__divider" aria-hidden="true"></span>';
			}
			$html .= $after;
		}

		return $html . '</div>';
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

		return '<' . $tag . ' class="tk-sh__link"' . self::attrs( $attrs ) . '>'
			. '<span class="tk-sh__link-text"><span class="tk-sh__link-full">' . esc_html( $c->link_text ) . '</span><span class="tk-sh__link-short">' . esc_html( $short ) . '</span></span>'
			. $icon . '</' . $tag . '>';
	}

	/**
	 * گروه گزینه‌ها (تب‌های دسته یا قرص‌های ترتیب).
	 *
	 * @param array<int,array{label:string,url?:string,filters:array,active?:bool}> $items
	 * @param string $variant tabs | pills
	 * @param bool   $sync    false = گزینه‌ها لینک ساده‌اند (اگر url دارند)
	 * @param bool   $fallback بدون گزینهٔ فعال، اولی فعال شود
	 */
	public static function options( array $items, string $variant, bool $sync, string $label, string $extra_class = '', bool $fallback = true ): string {
		if ( ! $items ) {
			return '';
		}

		$active_index = $fallback ? 0 : -1;
		foreach ( array_values( $items ) as $i => $item ) {
			if ( ! empty( $item['active'] ) ) {
				$active_index = $i;
				break;
			}
		}

		$html = '<div class="tk-sh__options tk-sh__options--' . esc_attr( $variant ) . ( '' !== $extra_class ? ' ' . esc_attr( $extra_class ) : '' ) . '"' . ( $sync ? ' role="tablist"' : '' ) . ' aria-label="' . esc_attr( $label ) . '">';

		foreach ( array_values( $items ) as $i => $item ) {
			$active = $i === $active_index;
			$class  = 'tk-sh__option tk-sh__tab' . ( $active ? ' is-active' : '' );
			$text   = '<span class="tk-sh__label">' . esc_html( $item['label'] ) . '</span>';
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

		return $html . '<span class="tk-sh__indicator" aria-hidden="true"></span></div>';
	}

	/** @param array<string,string> $attrs */
	public static function attrs( array $attrs ): string {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			if ( ! preg_match( '/^[a-z][a-z0-9_:.-]*$/i', (string) $name ) || preg_match( '/^(on|class$|style$)/i', (string) $name ) ) {
				continue;
			}
			$out .= ' ' . $name . '="' . ( in_array( $name, [ 'href', 'data-default-href' ], true ) ? esc_url( (string) $value ) : esc_attr( (string) $value ) ) . '"';
		}

		return $out;
	}
}
