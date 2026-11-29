<?php
namespace Tekto_Core\Widgets\Section_Header;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ سربرگ بخش؛ بدون وابستگی به المنتور.
 *
 *   .tk-sh[data-tk-sh]
 *     .tk-sh__head
 *       .tk-sh__heading        آیکون + عنوان + جداکننده + توضیح
 *       a.tk-sh__link          متن کامل/کوتاه + آیکون
 *     .tk-sh__tabs[role=tablist]
 *       button.tk-sh__tab[role=tab]     با شناسهٔ همگام‌سازی
 *       a.tk-sh__tab                     بدون آن: لینک به صفحهٔ دسته
 */
final class Renderer {

	/**
	 * @param array $tabs  خروجی Tabs::build
	 * @param array{icon:string,link_icon:string} $icons
	 * @param array<string,string> $link_attrs ویژگی‌های لینک «مشاهده همه»
	 */
	public static function render( Config $c, array $tabs, array $icons, array $link_attrs ): string {
		$html  = '<div class="tk-sh" data-tk-sh="' . esc_attr( (string) wp_json_encode( [ 'sync' => $c->sync_id, 'followLink' => $c->link_follows_tab ] ) ) . '">';
		$html .= '<div class="tk-sh__head">' . self::heading( $c, $icons['icon'] ?? '' ) . self::link( $c, $icons['link_icon'] ?? '', $link_attrs ) . '</div>';
		$html .= self::tabs( $c, $tabs, $link_attrs['href'] ?? '' );

		return $html . '</div>';
	}

	private static function heading( Config $c, string $icon ): string {
		$html = '<div class="tk-sh__heading">' . $icon;

		if ( '' !== $c->title ) {
			$html .= '<' . $c->title_tag . ' class="tk-sh__title">' . esc_html( $c->title ) . '</' . $c->title_tag . '>';
		}

		if ( '' !== $c->description ) {
			if ( $c->show_divider && '' !== $c->title ) {
				$html .= '<span class="tk-sh__divider" aria-hidden="true"></span>';
			}
			$html .= '<p class="tk-sh__desc">' . esc_html( $c->description ) . '</p>';
		}

		return $html . '</div>';
	}

	private static function link( Config $c, string $icon, array $attrs ): string {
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

	private static function tabs( Config $c, array $tabs, string $all_url ): string {
		if ( ! $c->show_tabs || ( ! $tabs && ! $c->show_all ) ) {
			return '';
		}

		$sync  = '' !== $c->sync_id;
		$items = [];

		if ( $c->show_all ) {
			$items[] = [ 'id' => 0, 'label' => '' !== $c->all_text ? $c->all_text : __( 'همه دسته ها', 'tekto-core' ), 'url' => $all_url ];
		}
		$items = array_merge( $items, $tabs );

		$label = '' !== $c->title ? $c->title : __( 'دسته‌بندی‌ها', 'tekto-core' );
		$html  = '<div class="tk-sh__tabs"' . ( $sync ? ' role="tablist"' : '' ) . ' aria-label="' . esc_attr( $label ) . '">';

		foreach ( array_values( $items ) as $i => $tab ) {
			$active = 0 === $i;
			$class  = 'tk-sh__tab' . ( $active ? ' is-active' : '' );
			$text   = esc_html( $tab['label'] );

			if ( $sync ) {
				$html .= '<button type="button" role="tab" class="' . $class . '" aria-selected="' . ( $active ? 'true' : 'false' ) . '" tabindex="' . ( $active ? '0' : '-1' ) . '"'
					. ' data-cat="' . (int) $tab['id'] . '"' . ( '' !== $tab['url'] ? ' data-href="' . esc_url( $tab['url'] ) . '"' : '' ) . '>' . $text . '</button>';
			} elseif ( '' !== $tab['url'] ) {
				$html .= '<a class="' . $class . '" href="' . esc_url( $tab['url'] ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . $text . '</a>';
			} else {
				$html .= '<span class="' . $class . '">' . $text . '</span>';
			}
		}

		return $html . '</div>';
	}

	/** @param array<string,string> $attrs */
	private static function attrs( array $attrs ): string {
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
