<?php
namespace Tekto_Core\Widgets\Sort_Header;

use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «سربرگ ترتیب اسلایدر محصولات»: عنوان + گزینه‌های ترتیب +
 * «مشاهده همه». همان اسکریپت و استایل سربرگ فیلتر را دارد.
 *
 *   تنظیمات → Config → Renderer → section-header.js ──tekto:sync──▶ اسلایدر
 */
class Sort_Header extends Widget_Base {

	use \Tekto_Core\Widgets\Header\Content_Controls;
	use \Tekto_Core\Widgets\Header\Style_Controls;
	use Sort_Controls;

	public function get_name(): string {
		return 'tekto-sort-header';
	}

	public function get_title(): string {
		return esc_html__( 'سربرگ ترتیب اسلایدر محصولات', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-sort-amount-desc';
	}

	public function get_keywords(): array {
		return [ 'heading', 'sort', 'order', 'section', 'سربرگ', 'ترتیب', 'مرتب', 'عنوان', 'تکتو' ];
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
				'icon'      => Icons::wrap( Icons::inner( $config->icon_type, $config->icon, 'gauge' ), 'tk-sh__icon', $config->original_colors ),
				'link_icon' => Icons::wrap( Icons::inner( $config->link_icon_type, $config->link_icon, 'chevron-left' ), 'tk-sh__link-icon', $config->original_colors ),
			];

			echo Renderer::render( $config, $icons, $this->link_attrs( 'tk_sh_link', $config->link ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core sort header: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش سربرگ؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
