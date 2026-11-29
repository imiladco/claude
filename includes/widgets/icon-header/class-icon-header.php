<?php
namespace Tekto_Core\Widgets\Icon_Header;

use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Header\Header_Renderer;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «سربرگ آیکون»: آیکون + عنوان، با توضیح و لینک اختیاری.
 * همان کلاس‌ها، کنترل‌ها و استایل سربرگ‌های فیلتر و ترتیب را دارد، پس در
 * یک صفحه همه هم‌شکل می‌مانند.
 */
class Icon_Header extends Widget_Base {

	use \Tekto_Core\Widgets\Header\Content_Controls;
	use \Tekto_Core\Widgets\Header\Style_Controls;

	public function get_name(): string {
		return 'tekto-icon-header';
	}

	public function get_title(): string {
		return esc_html__( 'سربرگ آیکون', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-heading';
	}

	public function get_keywords(): array {
		return [ 'heading', 'title', 'icon', 'section', 'سربرگ', 'عنوان', 'آیکون', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-section-header' ];
	}

	protected function register_controls(): void {
		$this->register_heading_section( [
			'title'       => __( 'کالاهای پیشنهادی', 'tekto-core' ),
			'description' => '',
			'icon_label'  => __( 'جعبه (طرح تکتو)', 'tekto-core' ),
		] );
		$this->register_link_section( [ 'show' => '' ] );

		$this->register_head_style( true );
		$this->register_text_style( true );
		$this->register_link_style();
	}

	protected function render(): void {
		try {
			$c     = Config::from_settings( $this->get_settings_for_display() );
			$icon  = Icons::wrap( Icons::inner( $c->icon_type, $c->icon, 'box' ), 'tk-sh__icon', $c->original_colors );
			$arrow = Icons::wrap( Icons::inner( $c->link_icon_type, $c->link_icon, 'chevron-left' ), 'tk-sh__link-icon', $c->original_colors );

			echo Header_Renderer::open( $c, 'icon' ) // phpcs:ignore WordPress.Security.EscapeOutput -- Header_Renderer escapes.
				. '<div class="tk-sh__head">' . Header_Renderer::heading( $c, $icon ) . Header_Renderer::link( $c, $arrow, $this->link_attrs( 'tk_sh_link', $c->link ) ) . '</div>'
				. '</div>';
		} catch ( \Throwable $e ) {
			$this->editor_notice( __( 'خطا در نمایش سربرگ؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
