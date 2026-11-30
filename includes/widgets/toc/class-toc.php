<?php
namespace Tekto_Core\Widgets\Toc;

use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Content\Source;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «فهرست مطالب»: تیترهای مطلب با شماره، جمع‌شونده، با برجسته شدن
 * بخش فعلی هنگام اسکرول.
 *
 *   محتوای مطلب → Headings (همان شناسه‌های «توضیحات و محتوا») → Renderer → toc.js
 */
class Toc extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-toc';
	}

	public function get_title(): string {
		return esc_html__( 'فهرست مطالب', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-table-of-contents';
	}

	public function get_keywords(): array {
		return [ 'toc', 'table of contents', 'headings', 'anchor', 'فهرست', 'مطالب', 'تیتر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-toc' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-toc' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c        = Config::from_settings( $this->get_settings_for_display() );
			$editing  = $this->is_edit_mode();
			$headings = 'post' === $c->source ? Headings::from_post( Source::post( 'auto' ), $c->levels ) : [];

			if ( $editing && ! $headings ) {
				for ( $i = 1; $i <= 7; $i++ ) {
					/* translators: %d: link number */
					$headings[] = [ 'level' => 2, 'id' => 'sample-' . $i, 'text' => sprintf( __( 'لینک شماره %d', 'tekto-core' ), $i ) ];
				}
				if ( 'post' === $c->source ) {
					$this->editor_notice( __( 'پیش‌نمایش نمونه؛ در صفحهٔ مطلب تیترهای واقعی آن نمایش داده می‌شوند.', 'tekto-core' ) );
				}
			}

			// از محتوای مطلب تیتر کافی نیامد: جاوااسکریپت از صفحه می‌سازد (یا پنهان می‌ماند)
			$scan = 'page' === $c->source || ( ! $editing && count( $headings ) < $c->min_items );
			if ( $scan && 'post' === $c->source ) {
				$headings = [];
			}

			$data = [
				'scan'      => $scan,
				'selector'  => $c->selector,
				'levels'    => $c->levels,
				'min'       => $c->min_items,
				'numbering' => $c->numbering,
				'persian'   => $c->persian_digits,
				'offset'    => $c->offset,
				'hash'      => $c->update_hash,
				'spy'       => $c->scrollspy,
				'open'      => $c->open,
			];
			$icons = [
				'icon'    => Icons::wrap( Icons::inner( $c->icon_type, $c->icon, 'toc' ), 'tk-toc__icon' ),
				'chevron' => Icons::wrap( Icons::design( 'chevron-down' ), 'tk-toc__chevron' ),
			];

			echo Renderer::render( $c, $headings, $this->get_id(), $icons, $data ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core toc: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش فهرست مطالب؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
