<?php
namespace Tekto_Core\Widgets\Loop_Pagination;

use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Integrations\Loop_Filter;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «صفحه‌بندی»: برای بلاگ و فروشگاه — Loop Grid المنتور، صفحه‌های
 * آرشیو (Listing Grid جت‌انجین در فروشگاه/دسته‌ها) یا کوئری Query Builder.
 * تعداد صفحه‌ها از خودِ فهرست (List_Source)؛ کلیک بدون بارگذاری صفحه،
 * فهرست و صفحه‌بندی را جایگزین می‌کند (loop.js).
 *
 * نام داخلی tekto-loop-pagination برای سازگاری با صفحه‌های ذخیره‌شده ثابت است.
 */
class Loop_Pagination extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-loop-pagination';
	}

	public function get_title(): string {
		return esc_html__( 'صفحه‌بندی', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-post-navigation';
	}

	public function get_keywords(): array {
		return [ 'pagination', 'pages', 'loop grid', 'listing grid', 'jetengine', 'shop', 'products', 'blog', 'صفحه‌بندی', 'صفحه', 'فروشگاه', 'محصولات', 'بلاگ', 'مقالات', 'تکتو' ];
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
			$data    = [ 'query' => $c->key(), 'source' => $c->source, 'target' => $c->target, 'ajax' => $c->ajax, 'scroll' => $c->scroll, 'offset' => $c->scroll_offset ];

			$admin = ! $editing && function_exists( 'current_user_can' ) && current_user_can( 'edit_theme_options' );

			$build = static function () use ( $c, $icons, $data, $editing, $admin ) {
				$pages = List_Source::pages( $c->source, $c->query_id, $c->jet_query );
				if ( $pages ) {
					$total   = $pages['total'];
					$current = $pages['current'];
				} elseif ( $editing ) {
					$total   = 12; // پیش‌نمایش طرح در ویرایشگر
					$current = 1;
				} else {
					$total   = 0;
					$current = 1;
				}

				$html = $total > 0 || $editing ? Renderer::render( $c, $current, $total, static function ( int $n ) use ( $editing ) {
					return $editing ? '#' : (string) get_pagenum_link( $n );
				}, $icons, $data ) : '';

				if ( '' !== $html ) {
					return $html;
				}

				// چرا پنهان است؟ فقط مدیر سایت می‌بیند (بازدیدکننده هیچ‌وقت)
				$why  = $admin ? List_Source::why( $c->source, $pages, $c->query_id, $c->jet_query ) : '';
				$note = '' !== $why ? '<div class="tk-editor-notice tk-pg-why" role="note"><strong>' . esc_html__( 'صفحه‌بندی (فقط مدیر سایت می‌بیند):', 'tekto-core' ) . '</strong> ' . esc_html( $why ) . '</div>' : '';

				// جای خالی پنهان بماند تا فیلتر بعدی بتواند صفحه‌بندی را برگرداند
				// (المنتور ویجتِ بی‌خروجی را کلاً حذف می‌کند)
				return $note . '<nav class="tk-pg is-empty" data-tk-loop="' . esc_attr( (string) wp_json_encode( $data ) ) . '" hidden></nav>';
			};

			$ready = null !== List_Source::pages( $c->source, $c->query_id, $c->jet_query );
			if ( $editing && ! $ready ) {
				$this->editor_notice( __( 'پیش‌نمایش نمونه (۱۲ صفحه). در سایت تعداد صفحه‌ها از همان فهرست خوانده می‌شود.', 'tekto-core' ) );
			}

			// لوپ گرید هنوز رندر نشده (صفحه‌بندی بالای آن است): بعد از رندر کل صفحه.
			// آرشیو و جت‌انجین همیشه آماده‌اند (کوئری اصلی / شمارش مستقل از صفحه).
			echo $ready || $editing || List_Source::LOOP !== $c->source ? $build() : Loop_Filter::defer( $build ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core loop pagination: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش صفحه‌بندی؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
