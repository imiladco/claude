<?php
namespace Tekto_Core\Widgets\Blog_Header;

use Tekto_Core\Integrations\Loop_Filter;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Header\Header_Renderer;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «سربرگ فیلتر بلاگ»: همان ظاهر سربرگ فیلتر محصولات، با تب‌های دستهٔ
 * نوشته که Loop Grid المنتور (با Query ID یکسان) را فیلتر می‌کنند.
 *
 *   تب ──tekto:sync──▶ loop.js ──fetch صفحه با tkf_{id}──▶ جایگزینی لوپ گرید
 *   سرور: Loop_Filter پارامتر را به کوئری همان لوپ گرید اضافه می‌کند.
 *
 * در صفحهٔ آرشیو دسته‌ها (همان طبقه‌بندی): لوپ گرید به دستهٔ صفحه محدود
 * می‌شود، تب همان دسته فعال است و تب‌ها لینک سادهٔ صفحهٔ دسته‌اند (بدون ایجکس).
 */
class Blog_Header extends Widget_Base {

	use \Tekto_Core\Widgets\Header\Content_Controls;
	use \Tekto_Core\Widgets\Header\Style_Controls;
	use \Tekto_Core\Widgets\Section_Header\Tabs_Style_Controls;
	use Blog_Controls;

	public function get_name(): string {
		return 'tekto-blog-header';
	}

	public function get_title(): string {
		return esc_html__( 'سربرگ فیلتر بلاگ', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-tabs';
	}

	public function get_keywords(): array {
		return [ 'blog', 'posts', 'loop grid', 'filter', 'tabs', 'categories', 'بلاگ', 'مقالات', 'فیلتر', 'دسته', 'سربرگ', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-section-header', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-section-header', 'tekto-loop' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c       = Config::from_settings( $this->get_settings_for_display() );
			$param   = Loop_Filter::param( $c->query_id );
			$current = isset( $_GET[ $param ] ) ? absint( $_GET[ $param ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
			// صفحهٔ دسته: لوپ گرید را Loop_Filter به همین دسته محدود می‌کند؛ تب‌ها لینک ساده‌اند
			$archive = $this->is_edit_mode() ? null : Tabs::archive_term( $c );
			$terms   = $c->show_tabs ? Tabs::terms( $c ) : [];
			$items   = ! $c->show_tabs ? [] : ( $archive ? Tabs::archive_items( $c, $terms, $archive ) : Tabs::items( $c, $terms, self::page_url(), $current ) );

			$icon  = Icons::wrap( Icons::inner( $c->icon_type, $c->icon, 'script' ), 'tk-sh__icon', $c->original_colors );
			$arrow = Icons::wrap( Icons::inner( $c->link_icon_type, $c->link_icon, 'chevron-left' ), 'tk-sh__link-icon', $c->original_colors );
			$extra = $archive ? [ 'archive' => true ] : [ 'loop' => [ 'param' => $param, 'target' => $c->target, 'updateUrl' => $c->update_url ] ];

			echo Header_Renderer::open( $c, 'tabs', $extra ) // phpcs:ignore WordPress.Security.EscapeOutput -- Header_Renderer escapes.
				. '<div class="tk-sh__head">' . Header_Renderer::heading( $c, $icon ) . Header_Renderer::link( $c, $arrow, $this->link_attrs( 'tk_bh_link', $c->link ) ) . '</div>'
				. ( $items ? Header_Renderer::options( $items, 'tabs', ! $archive, '' !== $c->title ? $c->title : __( 'دسته‌بندی‌ها', 'tekto-core' ), 'tk-sh__tabs', ! $archive ) : '' )
				. '</div>';

			if ( $this->is_edit_mode() && $c->show_tabs && ! $items ) {
				$this->editor_notice( __( 'دسته‌ای برای تب‌ها پیدا نشد (دسته‌های خالی پنهان‌اند).', 'tekto-core' ) );
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core blog header: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش سربرگ؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	/** نشانی فعلی درخواست (برای ساختن نشانی تب‌ها) */
	private static function page_url(): string {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( (string) $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- escaped on output.
		$host = isset( $_SERVER['HTTP_HOST'] ) ? wp_unslash( (string) $_SERVER['HTTP_HOST'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- escaped on output.
		if ( '' === $host || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return home_url( '/' );
		}

		return set_url_scheme( 'http://' . $host . $uri );
	}
}
