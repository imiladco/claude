<?php
namespace Tekto_Core\Widgets\Content;

use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «توضیحات و محتوا»: محتوای نوشته/برگه، توضیحات محصول (کامل یا
 * کوتاه)، چکیده یا متن دلخواه، با استایل کامل همهٔ اجزای متن غنی:
 * تیترها، پاراگراف، لینک، فهرست، جدول، نقل‌قول، تصویر و گالری، کد، خط.
 *
 *   تنظیمات → Config → Source (HTML) → Enhancer → Renderer
 */
class Content extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-content';
	}

	public function get_title(): string {
		return esc_html__( 'توضیحات و محتوا', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-post-content';
	}

	public function get_keywords(): array {
		return [ 'content', 'description', 'post', 'article', 'product', 'text', 'table', 'توضیحات', 'محتوا', 'مقاله', 'متن', 'جدول', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-content' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-content' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$settings = $this->get_settings_for_display();
			$c        = Config::from_settings( $settings );
			if ( 'custom' === $c->source ) {
				$c->custom = (string) $this->parse_text_editor( $c->custom );
			}

			$post = Source::post( $c->source );
			$html = Enhancer::apply( Source::html( $c, $post ), $c, $post ? (int) get_post_thumbnail_id( $post ) : 0 );
			$out  = Renderer::render( $c, $html, $this->get_id(), Icons::wrap( Icons::design( 'chevron-left' ), 'tk-ct__toggle-icon' ) );

			if ( '' === $out && $this->is_edit_mode() ) {
				$this->editor_notice( __( 'محتوایی برای نمایش پیدا نشد. ویجت را در قالب نوشته/محصول بگذارید یا «متن دلخواه» را انتخاب کنید.', 'tekto-core' ) );
			}

			echo $out; // phpcs:ignore WordPress.Security.EscapeOutput -- post content by its author; Renderer escapes its own parts.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core content: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش محتوا؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
