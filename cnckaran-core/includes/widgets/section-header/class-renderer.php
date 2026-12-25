<?php
namespace Cnckaran_Core\Widgets\Section_Header;

use Cnckaran_Core\Widgets\Header\Header_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ سربرگ فیلتر: بخش‌های مشترک سربرگ + تب‌های دسته‌بندی + کلید وضعیت.
 * ساختار کلی در Header_Renderer توضیح داده شده.
 */
final class Renderer {

	/**
	 * @param array $tabs  خروجی Tabs::build
	 * @param array{icon:string,link_icon:string} $icons
	 * @param array<string,string> $link_attrs ویژگی‌های لینک «مشاهده همه»
	 * @param bool  $edit  ویرایشگر: گزینه‌های ناقص هم دیده شوند
	 */
	public static function render( Config $c, array $tabs, array $icons, array $link_attrs, bool $edit = false ): string {
		$tabs_html = self::tabs( $c, $tabs, $link_attrs['href'] ?? '' );
		$cond      = self::cond_items( $c, $edit );
		$cond_html = self::cond( $cond );

		// گزینهٔ اول «همه» نیست، پس اسلایدر باید از همان اول با آن هماهنگ شود
		$apply = '' !== $c->sync_id && ( ( '' !== $tabs_html && ! $c->show_all ) || ( $cond && $cond[0]['term'] > 0 ) );
		$class = trim( ( $c->skeleton ? 'ck-sh--sk' : '' ) . ( $edit && $c->skeleton_preview ? ' is-sk-preview' : '' ) );

		return Header_Renderer::open( $c, 'tabs', [ 'applyOnLoad' => $apply ], $class )
			. '<div class="ck-sh__head">' . Header_Renderer::heading( $c, $icons['icon'] ?? '' ) . Header_Renderer::link( $c, $icons['link_icon'] ?? '', $link_attrs ) . '</div>'
			. ( '' !== $tabs_html . $cond_html ? '<div class="ck-sh__dock">' . $tabs_html . $cond_html . '</div>' : '' )
			. '</div>';
	}

	private static function tabs( Config $c, array $tabs, string $all_url ): string {
		if ( ! $c->show_tabs || ( ! $tabs && ! $c->show_all ) ) {
			return '';
		}

		$items = [];
		if ( $c->show_all ) {
			// «همه» = دستهٔ خالی، یعنی برگشت به تنظیمات خودِ اسلایدر
			$items[] = [ 'label' => '' !== $c->all_text ? $c->all_text : __( 'همهٔ قطعات', 'cnckaran-core' ), 'url' => $all_url, 'filters' => [ 'categories' => [] ] ];
		}
		foreach ( $tabs as $tab ) {
			$items[] = [ 'label' => $tab['label'], 'url' => $tab['url'], 'filters' => [ 'categories' => [ (int) $tab['id'] ] ] ];
		}

		return Header_Renderer::options( $items, 'tabs', '' !== $c->sync_id, '' !== $c->title ? $c->title : __( 'دسته‌بندی‌ها', 'cnckaran-core' ), 'ck-sh__tabs', $c->show_count );
	}

	/**
	 * گزینه‌های قابل نمایش کلید وضعیت. گزینه‌ای که هنوز ترم ندارد روی سایت
	 * نمی‌آید (کلیکش کاری نمی‌کرد)، و کلیدِ تک‌گزینه‌ای بی‌معناست.
	 *
	 * @return array<int,array{label:string,all:bool,term:int}>
	 */
	public static function cond_items( Config $c, bool $edit ): array {
		if ( ! $c->show_cond || ( '' === $c->sync_id && ! $edit ) ) {
			return [];
		}

		$items = array_values( array_filter( $c->cond, static function ( $item ) use ( $edit ) {
			return $edit || $item['all'] || $item['term'] > 0;
		} ) );
		foreach ( $items as &$item ) {
			$item['term'] = $item['all'] ? 0 : $item['term'];
		}
		unset( $item );

		return count( $items ) > 1 ? $items : [];
	}

	private static function cond( array $items ): string {
		if ( ! $items ) {
			return '';
		}

		$html = '<div class="ck-sh__cond" role="group" aria-label="' . esc_attr__( 'وضعیت', 'cnckaran-core' ) . '">';
		foreach ( $items as $i => $item ) {
			$html .= '<button type="button" class="ck-sh__cond-item" aria-pressed="' . ( 0 === $i ? 'true' : 'false' ) . '" data-filters="' . esc_attr( (string) wp_json_encode( [ 'term' => $item['term'] ] ) ) . '">' . esc_html( $item['label'] ) . '</button>';
		}

		return $html . '</div>';
	}
}
