<?php
namespace Tekto_Core\Widgets;

use Tekto_Core\Widgets_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پایهٔ مشترک همهٔ ویجت‌های تکتو؛ هر رفتار عمومی فقط یک جا تعریف شود.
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
			printf( '<div class="tk-editor-notice">%s</div>', esc_html( $message ) );
		}
	}
}
