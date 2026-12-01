<?php
namespace Tekto_Core\Widgets\Reviews_Summary;

use Tekto_Core\Reviews\Rest;
use Tekto_Core\Reviews\Store;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «خلاصه و ثبت نظر»: میانگین امتیاز، تعداد نظرها، ستاره‌ها و دکمهٔ
 * «ثبت نظر» که پنجرهٔ فرم را باز می‌کند.
 */
class Reviews_Summary extends Widget_Base {

	use Controls, Style_Controls;

	public function get_name(): string {
		return 'tekto-reviews-summary';
	}

	public function get_title(): string {
		return esc_html__( 'خلاصه و ثبت نظر', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-rating';
	}

	public function get_keywords(): array {
		return [ 'reviews', 'rating', 'comment form', 'نظر', 'ثبت نظر', 'امتیاز', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-reviews' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-reviews' ];
	}

	protected function render(): void {
		try {
			$c    = Config::from_settings( $this->get_settings_for_display() );
			$post = \Tekto_Core\Widgets\Content\Source::post( 'auto' );
			if ( ! $post || in_array( $post->post_type, [ 'elementor_library', 'jet-engine' ], true ) ) {
				$this->editor_notice( __( 'این ویجت را در قالب تک‌نوشته (یا خود نوشته) بگذارید.', 'tekto-core' ) );
				return;
			}

			echo Renderer::render( $c, $post, Store::stats( $post ), Store::can_review( $post, false, 'everyone' === $c->access ), $this->get_id(), [ // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
				'rest'    => Rest::url(),
				'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'post'    => $post->ID,
				'decimal' => $c->decimal,
				'persian' => $c->persian,
				'count'   => $c->count_text,
				'element' => $this->get_id(),
				'document' => $this->document_id(),
			] );
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core reviews summary: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش خلاصهٔ نظرات؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function document_id(): int {
		$document = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ? \Elementor\Plugin::$instance->documents->get_current() : null;

		return $document ? (int) $document->get_main_id() : (int) get_the_ID();
	}
}
