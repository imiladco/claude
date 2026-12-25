<?php
namespace Cnckaran_Core\Widgets\Section_Header;

use Cnckaran_Core\Support\Icons;
use Cnckaran_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «سربرگ بخش»: آیکون + عنوان + توضیح + «مشاهده همه»، و تب‌های
 * دسته‌بندی که اسلایدرهای هم‌شناسه را فیلتر می‌کنند.
 *
 *   تنظیمات → Config → Tabs → Renderer → section-header.js ──cnckaran:sync──▶ اسلایدر
 */
class Section_Header extends Widget_Base {

	use \Cnckaran_Core\Support\Style_Kit;
	use \Cnckaran_Core\Support\Skeleton_Controls;
	use \Cnckaran_Core\Widgets\Header\Content_Controls;
	use \Cnckaran_Core\Widgets\Header\Style_Controls;
	use Tabs_Content_Controls;
	use Tabs_Style_Controls;

	public function get_name(): string {
		return 'cnckaran-section-header';
	}

	public function get_title(): string {
		return esc_html__( 'سربرگ فیلتر اسلایدر محصولات', 'cnckaran-core' );
	}

	public function get_icon(): string {
		return 'eicon-tabs';
	}

	public function get_keywords(): array {
		return [ 'heading', 'tabs', 'categories', 'filter', 'section', 'سربرگ', 'عنوان', 'تب', 'دسته', 'فیلتر', 'سی‌ان‌سی کاران' ];
	}

	public function get_style_depends(): array {
		return [ 'cnckaran-section-header' ];
	}

	public function get_script_depends(): array {
		return [ 'cnckaran-section-header' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$config = Config::from_settings( $this->get_settings_for_display() );
			$edit   = $this->is_edit_mode();
			$icons  = [
				'icon'      => Icons::wrap( Icons::inner( $config->icon_type, $config->icon, $config->icon_design ), 'ck-sh__icon', $config->original_colors ),
				'link_icon' => Icons::wrap( Icons::inner( $config->link_icon_type, $config->link_icon, 'chevron-left' ), 'ck-sh__link-icon', $config->original_colors ),
			];

			if ( '' === $config->sync_id && ( $config->show_tabs || $config->show_cond ) ) {
				$this->editor_notice( __( 'شناسهٔ همگام‌سازی خالی است؛ همان شناسه را در این سربرگ و اسلایدر محصولات بنویسید تا فیلترها کار کنند.', 'cnckaran-core' ) );
			}
			if ( $config->show_cond && array_filter( $config->cond, static function ( $item ) {
				return ! $item['all'] && ! $item['term'];
			} ) ) {
				$this->editor_notice( __( 'برای گزینه‌های «نو / استوک» ویژگی انتخاب نشده؛ تا آن موقع روی سایت نمایش داده نمی‌شوند.', 'cnckaran-core' ) );
			}

			echo Renderer::render( $config, Tabs::build( $config ), $icons, $this->link_attrs( 'ck_sh_link', $config->link ), $edit ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'CNC Karan Core section header: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش سربرگ؛ جزئیات در debug.log.', 'cnckaran-core' ) );
		}
	}
}
