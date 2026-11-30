<?php
namespace Tekto_Core\Widgets\Loop_Pagination;

use Tekto_Core\Integrations\Loop_Filter;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «صفحه‌بندی بلاگ»: صفحه‌بندی Loop Grid المنتور با Query ID یکسان.
 * تعداد صفحه‌ها از خودِ کوئری لوپ گرید (Loop_Filter)؛ کلیک بدون بارگذاری
 * صفحه، لوپ گرید و صفحه‌بندی را جایگزین می‌کند (loop.js).
 */
class Loop_Pagination extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-loop-pagination';
	}

	public function get_title(): string {
		return esc_html__( 'صفحه‌بندی بلاگ', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-post-navigation';
	}

	public function get_keywords(): array {
		return [ 'pagination', 'pages', 'loop grid', 'blog', 'صفحه‌بندی', 'صفحه', 'بلاگ', 'مقالات', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-loop-pagination', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-loop' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c       = Config::from_settings( $this->get_settings_for_display() );
			$editing = $this->is_edit_mode();
			$icon    = Icons::inner( $c->arrow_icon_type, $c->arrow_icon, 'chevron-left' );
			$icons   = [
				'prev' => Icons::wrap( Icons::DESIGN === $c->arrow_icon_type ? Icons::design( 'chevron-right' ) : $icon, 'tk-pg__icon tk-pg__icon--prev' . ( Icons::DESIGN === $c->arrow_icon_type ? '' : ' is-mirrored' ) ),
				'next' => Icons::wrap( $icon, 'tk-pg__icon tk-pg__icon--next' ),
			];
			$data    = [ 'query' => $c->query_id, 'target' => $c->target, 'ajax' => $c->ajax, 'scroll' => $c->scroll, 'offset' => $c->scroll_offset ];

			$build = static function () use ( $c, $icons, $data, $editing ) {
				$query = Loop_Filter::query( $c->query_id );
				if ( $query ) {
					$total   = (int) ( $query->max_num_pages ?? 0 );
					$current = Loop_Filter::current_page();
				} elseif ( $editing ) {
					$total   = 12; // پیش‌نمایش طرح در ویرایشگر
					$current = 1;
				} else {
					return '';
				}

				$html = Renderer::render( $c, $current, $total, static function ( int $n ) use ( $editing ) {
					return $editing ? '#' : (string) get_pagenum_link( $n );
				}, $icons, $data );

				// یک صفحه: جای خالی پنهان بماند تا فیلتر بعدی بتواند صفحه‌بندی را برگرداند
				// (المنتور ویجتِ بی‌خروجی را کلاً حذف می‌کند)
				return '' !== $html ? $html : '<nav class="tk-pg is-empty" data-tk-loop="' . esc_attr( (string) wp_json_encode( $data ) ) . '" hidden></nav>';
			};

			if ( $editing && ! Loop_Filter::query( $c->query_id ) ) {
				$this->editor_notice( __( 'پیش‌نمایش نمونه (۱۲ صفحه). در سایت تعداد صفحه‌ها از Loop Grid با همین Query ID خوانده می‌شود.', 'tekto-core' ) );
			}

			// لوپ گرید هنوز رندر نشده (صفحه‌بندی بالای آن است): بعد از رندر کل صفحه
			echo Loop_Filter::query( $c->query_id ) || $editing ? $build() : Loop_Filter::defer( $build ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core loop pagination: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش صفحه‌بندی؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
