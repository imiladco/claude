<?php
namespace Tekto_Core\Widgets\Brands;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «برندها»: اسلایدر لوگوی برندهای ووکامرس.
 *
 *   تنظیمات → Config → Brands_Source → Renderer → brands.js
 */
class Brands extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-brands';
	}

	public function get_title(): string {
		return esc_html__( 'برندها', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-logo';
	}

	public function get_keywords(): array {
		return [ 'brands', 'logo', 'carousel', 'woocommerce', 'برند', 'لوگو', 'اسلایدر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-brands' ];
	}

	public function get_script_depends(): array {
		return [ 'swiper', 'tekto-brands' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$this->render_brands();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core brands: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش برندها؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_brands(): void {
		$devices = Responsive::devices();
		$config  = Config::from_settings( $this->get_settings_for_display(), $devices );
		$items   = Brands_Source::items( $config );

		if ( ! $items ) {
			$this->editor_notice( '' === Brands_Source::taxonomy()
				? __( 'برندی در فروشگاه تعریف نشده (محصولات ← برندها).', 'tekto-core' )
				: __( 'برندی با این تنظیمات پیدا نشد.', 'tekto-core' ) );
			return;
		}

		foreach ( $items as $i => $item ) {
			$items[ $i ]['logo'] = $item['image']
				? (string) wp_get_attachment_image( $item['image'], $config->image_size, false, [
					'class'    => 'tk-brands__logo',
					'alt'      => $item['name'],
					'loading'  => 'lazy',
					'decoding' => 'async',
				] )
				: '';
		}

		$o     = $config->original_colors;
		$icons = [
			'icon' => Icons::wrap( Icons::inner( $config->icon_type, $config->icon, 'award' ), 'tk-brands__icon', $o ),
			'prev' => Icons::wrap( Icons::inner( $config->prev_icon_type, $config->prev_icon, 'chevron-right' ), 'tk-brands__arrow-icon' . ( Icons::DESIGN === $config->prev_icon_type ? ' is-design' : '' ), $o ),
			'next' => Icons::wrap( Icons::inner( $config->next_icon_type, $config->next_icon, 'chevron-left' ), 'tk-brands__arrow-icon' . ( Icons::DESIGN === $config->next_icon_type ? ' is-design' : '' ), $o ),
		];

		echo Renderer::render( $config, $items, [ 'swiper' => $config->swiper( $devices ) ], $icons ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; logos from wp_get_attachment_image.
	}
}
