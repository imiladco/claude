<?php
namespace Cnckaran_Core\Widgets;

use Cnckaran_Core\Widgets_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پایهٔ مشترک همهٔ ویجت‌های سی‌ان‌سی کاران؛ هر رفتار عمومی فقط یک جا تعریف شود.
 */
abstract class Widget_Base extends \Elementor\Widget_Base {

	public function get_categories(): array {
		return [ Widgets_Manager::CATEGORY ];
	}

	/*
	 * عمداً has_widget_inner_wrapper() و is_dynamic_content() بازتعریف
	 * نمی‌شوند:
	 *  - has_widget_inner_wrapper = false ویجت را به پشتهٔ کنترل
	 *    «common-optimized» می‌برد. افزونه‌هایی که به تب Advanced کنترل
	 *    اضافه می‌کنند (مثل Dynamic Visibility جت‌انجین) فقط به «common»
	 *    قلاب می‌زنند و پنل المنتور روی لودینگ می‌ماند.
	 *  - is_dynamic_content در المنتور به‌طور پیش‌فرض true است.
	 */

	protected function is_edit_mode(): bool {
		$elementor = \Elementor\Plugin::$instance;

		return ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() )
			|| ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() );
	}

	/** پیام راهنما فقط در ویرایشگر؛ بازدیدکننده هیچ‌وقت نمی‌بیند */
	protected function editor_notice( string $message ): void {
		if ( $this->is_edit_mode() ) {
			printf( '<div class="ck-editor-notice">%s</div>', esc_html( $message ) );
		}
	}

	/**
	 * ویژگی‌های لینک را خودِ المنتور می‌سازد تا target، nofollow، ویژگی‌های
	 * سفارشی و لینک‌های پویا (مثل باز کردن پاپ‌آپ) درست کار کنند.
	 *
	 * @param array $link مقدار کنترل URL المنتور
	 * @return array<string,string>
	 */
	protected function link_attrs( string $key, array $link ): array {
		if ( '' === trim( (string) ( $link['url'] ?? '' ) ) ) {
			return [];
		}

		$this->add_link_attributes( $key, $link );

		$attrs = [];
		foreach ( (array) $this->get_render_attributes( $key ) as $name => $values ) {
			$attrs[ $name ] = implode( ' ', (array) $values );
		}

		return $attrs;
	}
}
