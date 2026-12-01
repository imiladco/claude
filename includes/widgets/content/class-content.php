<?php
namespace Tekto_Core\Widgets\Content;

use Tekto_Core\Suggest\Box;
use Tekto_Core\Suggest\Box_Controls;
use Tekto_Core\Suggest\Meta_Box;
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

	use Box_Controls;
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
		return [ 'tekto-content', 'tekto-suggest' ];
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

			$post    = Source::post( $c->source );
			$suggest = $this->suggest_setup( $settings, $post );
			$raw     = $suggest ? Box::with_context( $suggest['box'], static function () use ( $c, $post ) {
				return Source::html( $c, $post );
			} ) : Source::html( $c, $post );
			$html = Enhancer::apply( $raw, $c, $post ? (int) get_post_thumbnail_id( $post ) : 0 );
			if ( $suggest ) {
				// قاب بعد از Enhancer: شناسهٔ تیتر، جدول و لینک‌های قالب دست نخورند
				$html = Box::release( $html );
				if ( false === strpos( $html, 'class="tk-sg' ) ) {
					$html = Box::insert( $html, Box::render( $post, $suggest['box'] ), $suggest['rule'] );
				}
			}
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

	/** @return array{box:array,rule:array}|null */
	private function suggest_setup( array $s, ?\WP_Post $post ): ?array {
		if ( 'yes' !== ( $s['suggest_on'] ?? '' ) || ! $post || ! in_array( $post->post_type, Meta_Box::post_types(), true ) ) {
			return null;
		}
		$box            = self::suggest_options( $s, 'suggest_' );
		$box['editing'] = $this->is_edit_mode();
		if ( ! $box['listing'] ) {
			return null;
		}

		return [
			'box'  => $box,
			'rule' => [
				'mode'  => 'paragraph' === ( $s['suggest_mode'] ?? '' ) ? 'paragraph' : 'percent',
				'n'     => max( 1, (int) ( $s['suggest_n'] ?? 3 ) ),
				'pct'   => (int) ( $s['suggest_pct']['size'] ?? 40 ),
				'min'   => max( 1, (int) ( $s['suggest_min'] ?? 4 ) ),
				'short' => 'none' === ( $s['suggest_short'] ?? '' ) ? 'none' : 'end',
			],
		];
	}
}
