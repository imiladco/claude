<?php
namespace Tekto_Core\Widgets\Suggest;

use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Suggest\Box;
use Tekto_Core\Suggest\Box_Controls;
use Tekto_Core\Widgets\Content\Source;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «محصول پیشنهادی»: یک محصول مرتبط با نوشتهٔ فعلی (دستی ← خودکار از
 * عنوان ← تصادفی) در قالب جت‌انجین، داخل قاب با عنوان روی لبه.
 *
 * برای وسطِ متن نوشته: همین گزینه‌ها در ویجت «توضیحات و محتوا» (درج خودکار)
 * یا شورت‌کد [tekto_suggest] در متن.
 */
class Suggest extends Widget_Base {

	use Box_Controls;

	public function get_name(): string {
		return 'tekto-suggest';
	}

	public function get_title(): string {
		return esc_html__( 'محصول پیشنهادی', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-related';
	}

	public function get_keywords(): array {
		return [ 'suggest', 'related', 'product', 'recommend', 'jet', 'پیشنهادی', 'محصول', 'مرتبط', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-suggest' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_suggest', [ 'label' => esc_html__( 'محصول پیشنهادی', 'tekto-core' ) ] );
		$this->suggest_content_controls();
		$this->end_controls_section();

		$this->suggest_style_controls();
	}

	protected function render(): void {
		try {
			$o            = self::suggest_options( $this->get_settings_for_display() );
			$o['editing'] = $this->is_edit_mode();

			if ( ! $o['listing'] || ! Jet_Engine::is_listing( $o['listing'] ) ) {
				$this->editor_notice( __( 'قالب محصول (Listing جت‌انجین با منبع Products) را انتخاب کنید.', 'tekto-core' ) );
				return;
			}

			$post = Source::post( 'auto' );
			$post = $post && in_array( $post->post_type, \Tekto_Core\Suggest\Meta_Box::post_types(), true ) ? $post : null;
			$html = Box::render( $post, $o );

			if ( '' === $html ) {
				$this->editor_notice( __( 'محصول موجودی برای نمایش پیدا نشد.', 'tekto-core' ) );
				return;
			}

			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Box escapes; listing is Elementor output.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core suggest: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش محصول پیشنهادی؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
