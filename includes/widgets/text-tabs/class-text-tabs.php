<?php
namespace Tekto_Core\Widgets\Text_Tabs;

use Tekto_Core\Widgets\Tab_Slider\Tab_Slider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «تب‌های متنی»: ردیف عنوان‌های متنی با خط زیرین نارنجی که زیر تب
 * فعال سُر می‌خورد؛ محتوای هر تب یک کانتینر المنتور است.
 *
 * همان موتور اسلایدر تب‌دار (مارکاپ، دسترس‌پذیری، کشیدن، پخش خودکار) با
 * پیش‌فرض‌های آرام‌تر: جابه‌جایی محو، بدون فلش و نقطه و پخش خودکار.
 */
class Text_Tabs extends Tab_Slider {

	/** عنوان‌های طرح */
	private const TABS = [ 'ابزار اندازه گیری', 'ابزار لحیم کاری', 'ابزار دستی', 'کابل و سیم', 'کنتاکتور و رله', 'قطعات الکترونیک', 'تابلو برق' ];

	public function get_name(): string {
		return 'tekto-text-tabs';
	}

	public function get_title(): string {
		return esc_html__( 'تب‌های متنی', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-tabs';
	}

	public function get_keywords(): array {
		return [ 'tabs', 'tab', 'text', 'underline', 'تب', 'زبانه', 'tekto' ];
	}

	protected function ts_text(): bool {
		return true;
	}

	protected function ts_tabs(): array {
		return self::TABS;
	}
}
