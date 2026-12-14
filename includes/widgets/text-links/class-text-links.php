<?php
namespace Tekto_Core\Widgets\Text_Links;

use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «لینک‌های متنی»: چند متن لینک‌دار کنار هم؛ با هاور (و برای لینک
 * فعال) خط کوتاه نارنجی زیر متن می‌آید.
 */
class Text_Links extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-text-links';
	}

	public function get_title(): string {
		return esc_html__( 'لینک‌های متنی', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-editor-link';
	}

	public function get_keywords(): array {
		return [ 'links', 'link', 'menu', 'text', 'underline', 'لینک', 'منو', 'متن', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-text-links' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$c       = Config::from_settings( $this->get_settings_for_display() );
			$current = $c->auto ? $this->current_url() : '';
			$links   = [];
			foreach ( $c->items as $i => $item ) {
				if ( '' !== $item['taxonomy'] ) {
					$item['link']           = [ 'url' => $this->term_url( $item['taxonomy'], $item['term'] ) ];
					$c->items[ $i ]['link'] = $item['link'];
				}
				$links[ $i ] = $this->link_attrs( 'tk_tl_' . $i, $item['link'] );
				if ( '' !== $current && ! $item['active'] && Config::is_current( (string) ( $item['link']['url'] ?? '' ), $current ) ) {
					$c->items[ $i ]['active'] = true;
					$c->items[ $i ]['page']   = true;
				}
			}

			$html = Renderer::render( $c, $links );
			if ( '' === $html && $this->is_edit_mode() ) {
				$this->editor_notice( __( 'لینکی تعریف نشده؛ از تب محتوا اضافه کنید.', 'tekto-core' ) );
			}

			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core text links: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش لینک‌ها؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	/** نشانی زندهٔ دسته از روی شناسه؛ دستهٔ پاک‌شده یا انتخاب‌نشده = بدون لینک */
	private function term_url( string $taxonomy, int $id ): string {
		if ( $id <= 0 ) {
			return '';
		}
		$term = get_term( $id, $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			return '';
		}
		$url = get_term_link( $term );

		return is_string( $url ) ? $url : '';
	}

	/** نشانی صفحهٔ فعلی (در ویرایشگر خالی: پیش‌نمایش صفحهٔ دیگری است) */
	private function current_url(): string {
		if ( $this->is_edit_mode() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}

		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared, never printed.
		return ( is_ssl() ? 'https://' : 'http://' ) . $host . wp_unslash( (string) $_SERVER['REQUEST_URI'] );
	}
}
