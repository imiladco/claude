<?php
namespace Tekto_Core\Widgets\Sort_Header;

use Tekto_Core\Widgets\Header\Header_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ سربرگ ترتیب: عنوان + گزینه‌های ترتیب (جای توضیح) + «مشاهده همه».
 */
final class Renderer {

	/**
	 * @param array{icon:string,link_icon:string} $icons
	 * @param array<string,string> $link_attrs
	 */
	public static function render( Config $c, array $icons, array $link_attrs ): string {
		$options = '';

		if ( $c->show_options && $c->options ) {
			$items = [];
			foreach ( $c->options as $i => $option ) {
				$items[] = [ 'label' => $option['label'], 'filters' => $option['filters'], 'active' => $i === $c->active ];
			}
			$options = Header_Renderer::options( $items, 'pills', '' !== $c->sync_id, __( 'ترتیب نمایش', 'tekto-core' ) );
		}

		return Header_Renderer::open( $c, 'pills', [ 'applyOnLoad' => $c->apply_on_load ] )
			. '<div class="tk-sh__head">' . Header_Renderer::heading( $c, $icons['icon'] ?? '', $options ) . Header_Renderer::link( $c, $icons['link_icon'] ?? '', $link_attrs ) . '</div>'
			. '</div>';
	}
}
