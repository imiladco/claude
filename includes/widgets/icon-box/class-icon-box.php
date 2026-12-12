<?php
namespace Tekto_Core\Widgets\Icon_Box;

use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «باکس آیکون»: آیکون (طرح تکتو، کتابخانه، SVG یا تصویر) + عنوان +
 * توضیح، با کنترل کامل چیدمان فلکس برای هر دستگاه.
 *
 *   تنظیمات → Config → Renderer؛ ظاهر در assets/css/widgets/icon-box.css
 */
class Icon_Box extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-icon-box';
	}

	public function get_title(): string {
		return esc_html__( 'باکس آیکون', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-icon-box';
	}

	public function get_keywords(): array {
		return [ 'icon', 'box', 'feature', 'service', 'guarantee', 'باکس', 'آیکون', 'ویژگی', 'ضمانت', 'خدمات', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-icon-box' ];
	}

	/** شمارش عدد و وسط‌چینی اسکرول (فقط وقتی لازم است کاری می‌کند). */
	public function get_script_depends(): array {
		return [ 'tekto-icon-box' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c = Config::from_settings( $this->get_settings_for_display() );

			echo Renderer::render( $c, $c->has_link() ? $this->link_attrs( 'tk_ib_link', $c->link ) : [] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core icon box: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش باکس آیکون؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
