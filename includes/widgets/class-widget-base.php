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

	/**
	 * بدون دیواید اضافهٔ elementor-widget-container (المنتور ۳.۲۴+)؛
	 * در نسخه‌های قدیمی‌تر المنتور این متد صدا زده نمی‌شود و بی‌اثر است.
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * خروجی وابسته به محتوا (محصول، کاربر، لیستینگ) است؛ کش عنصر المنتور
	 * نباید آن را بین صفحه‌ها یا آیتم‌های لیستینگ جابه‌جا کند.
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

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
