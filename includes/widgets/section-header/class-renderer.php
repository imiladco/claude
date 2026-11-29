<?php
namespace Tekto_Core\Widgets\Section_Header;

use Tekto_Core\Widgets\Header\Header_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ سربرگ فیلتر: بخش‌های مشترک سربرگ + تب‌های دسته‌بندی.
 * ساختار کلی در Header_Renderer توضیح داده شده.
 */
final class Renderer {

	/**
	 * @param array $tabs  خروجی Tabs::build
	 * @param array{icon:string,link_icon:string} $icons
	 * @param array<string,string> $link_attrs ویژگی‌های لینک «مشاهده همه»
	 */
	public static function render( Config $c, array $tabs, array $icons, array $link_attrs ): string {
		return Header_Renderer::open( $c, 'tabs' )
			. '<div class="tk-sh__head">' . Header_Renderer::heading( $c, $icons['icon'] ?? '' ) . Header_Renderer::link( $c, $icons['link_icon'] ?? '', $link_attrs ) . '</div>'
			. self::tabs( $c, $tabs, $link_attrs['href'] ?? '' )
			. '</div>';
	}

	private static function tabs( Config $c, array $tabs, string $all_url ): string {
		if ( ! $c->show_tabs || ( ! $tabs && ! $c->show_all ) ) {
			return '';
		}

		$items = [];
		if ( $c->show_all ) {
			// «همه» = دستهٔ خالی، یعنی برگشت به تنظیمات خودِ اسلایدر
			$items[] = [ 'label' => '' !== $c->all_text ? $c->all_text : __( 'همه دسته ها', 'tekto-core' ), 'url' => $all_url, 'filters' => [ 'categories' => [] ] ];
		}
		foreach ( $tabs as $tab ) {
			$items[] = [ 'label' => $tab['label'], 'url' => $tab['url'], 'filters' => [ 'categories' => [ (int) $tab['id'] ] ] ];
		}

		return Header_Renderer::options( $items, 'tabs', '' !== $c->sync_id, '' !== $c->title ? $c->title : __( 'دسته‌بندی‌ها', 'tekto-core' ), 'tk-sh__tabs' );
	}
}
