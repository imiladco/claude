<?php
namespace Tekto_Core\Widgets\Section_Header;

use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «سربرگ بخش»: آیکون + عنوان + توضیح + «مشاهده همه»، و تب‌های
 * دسته‌بندی که اسلایدرهای هم‌شناسه را فیلتر می‌کنند.
 *
 *   تنظیمات → Config → Tabs → Renderer → section-header.js ──tekto:sync──▶ اسلایدر
 */
class Section_Header extends Widget_Base {

	use \Tekto_Core\Widgets\Header\Content_Controls;
	use \Tekto_Core\Widgets\Header\Style_Controls;
	use Tabs_Content_Controls;
	use Tabs_Style_Controls;

	public function get_name(): string {
		return 'tekto-section-header';
	}

	public function get_title(): string {
		return esc_html__( 'سربرگ فیلتر اسلایدر محصولات', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-tabs';
	}

	public function get_keywords(): array {
		return [ 'heading', 'tabs', 'categories', 'filter', 'section', 'سربرگ', 'عنوان', 'تب', 'دسته', 'فیلتر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-section-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-section-header' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$config = Config::from_settings( $this->get_settings_for_display() );
			$icons  = [
				'icon'      => Icons::wrap( Icons::inner( $config->icon_type, $config->icon, 'flame' ), 'tk-sh__icon', $config->original_colors ),
				'link_icon' => Icons::wrap( Icons::inner( $config->link_icon_type, $config->link_icon, 'chevron-left' ), 'tk-sh__link-icon', $config->original_colors ),
			];

			echo Renderer::render( $config, Tabs::build( $config ), $icons, $this->link_attrs( 'tk_sh_link', $config->link ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core section header: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش سربرگ؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
