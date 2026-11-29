<?php
namespace Tekto_Core\Widgets\Breadcrumb;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «بردکرامپ» (مسیر صفحه).
 *
 *   تنظیمات → Config ؛ وردپرس → Context ؛ Config + Context → Trail → Renderer
 */
class Breadcrumb extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-breadcrumb';
	}

	public function get_title(): string {
		return esc_html__( 'بردکرامپ', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-breadcrumbs';
	}

	public function get_keywords(): array {
		return [ 'breadcrumb', 'breadcrumbs', 'path', 'navigation', 'trail', 'بردکرامپ', 'مسیر', 'ناوبری', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-breadcrumb' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-breadcrumb' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$this->render_trail();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core breadcrumb: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش بردکرامپ؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_trail(): void {
		$devices = Responsive::devices();
		$c       = Config::from_settings( $this->get_settings_for_display(), $devices );
		$editing = $this->is_edit_mode();
		$ctx     = $this->context( $c, $editing );

		if ( $c->hide_on_front && Context::FRONT === $ctx->type ) {
			if ( $editing ) {
				$this->editor_notice( __( 'این بردکرامپ در صفحهٔ اصلی پنهان است (تنظیمات › نمایش).', 'tekto-core' ) );
			} else {
				return;
			}
		}

		$crumbs = Trail::build( $c, $ctx );
		$parts  = [
			'home_icon' => Icons::wrap( Icons::inner( $c->home_icon_type, $c->home_icon, 'home' ), 'tk-bc__home-icon' ),
			'sep'       => self::separator( $c ),
			'back'      => Icons::wrap( Icons::design( 'chevron-right' ), 'tk-bc__back' ),
		];

		echo Renderer::render( $c, $crumbs, Renderer::mode_css( '.elementor-element-' . $this->get_id(), $c, count( $crumbs ), $devices ), $parts ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
	}

	private function context( Config $c, bool $editing ): Context {
		if ( $editing && 'auto' !== $c->preview ) {
			$sample = Context::sample( $c->preview );
			if ( $sample ) {
				return $sample;
			}
			$this->editor_notice( __( 'نمونه‌ای برای این پیش‌نمایش پیدا نشد؛ مسیر همین صفحه نمایش داده می‌شود.', 'tekto-core' ) );
		}

		return Context::detect();
	}

	private static function separator( Config $c ): string {
		switch ( $c->sep_type ) {
			case Config::SEP_ICON:
				$inner = Icons::wrap( Icons::inner( $c->sep_icon_type, $c->sep_icon, 'chevron-left' ), 'tk-bc__sep-icon' );
				break;
			case Config::SEP_TEXT:
				$inner = esc_html( $c->sep_text );
				break;
			default:
				$inner = '';
		}

		return '<span class="tk-bc__sep" aria-hidden="true">' . $inner . '</span>';
	}
}
