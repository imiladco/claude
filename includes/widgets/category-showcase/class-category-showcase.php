<?php
namespace Tekto_Core\Widgets\Category_Showcase;

use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «نمایش دسته‌بندی‌ها»: ردیف کاشی/دایرهٔ دسته‌ها با تصویر.
 *
 *   تنظیمات → Config → Source (دسته‌ها | دستی | جت‌انجین) → Renderer → category-showcase.js
 */
class Category_Showcase extends Widget_Base {

	use Style_Kit;
	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-category-showcase';
	}

	public function get_title(): string {
		return esc_html__( 'نمایش دسته‌بندی‌ها', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	public function get_keywords(): array {
		return [ 'category', 'categories', 'product category', 'showcase', 'jetengine', 'دسته', 'دسته‌بندی', 'دسته بندی', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-category-showcase' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-category-showcase' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$this->render_showcase();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core category showcase: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش دسته‌بندی‌ها؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_showcase(): void {
		$c     = Config::from_settings( $this->get_settings_for_display() );
		$edit  = $this->is_edit_mode();
		$c->editing = $edit;
		$items = Source::items( $c, $edit );

		if ( ! $items ) {
			$this->editor_notice( $this->empty_message( $c ) );
			return;
		}

		foreach ( $items as $i => $item ) {
			if ( $c->listing_id && is_object( $item['object'] ) ) {
				$html = Jet_Engine::render_listing( $c->listing_id, $item['object'] );
				if ( '' !== trim( $html ) ) {
					$items[ $i ]['listing'] = $html;
					continue;
				}
			}

			$items[ $i ]['img'] = $this->image( $c, $item );
			if ( $item['link'] ) {
				$items[ $i ]['attrs'] = $this->link_attrs( 'tk-cats-' . $item['key'] . '-' . $i, $item['link'] );
			}
		}

		$o     = false;
		$icons = [
			'prev' => Icons::wrap( Icons::inner( $c->prev_icon_type, $c->prev_icon, 'chevron-right' ), 'tk-cats__arrow-icon', $o ),
			'next' => Icons::wrap( Icons::inner( $c->next_icon_type, $c->next_icon, 'chevron-left' ), 'tk-cats__arrow-icon', $o ),
		];

		echo Renderer::render( $c, $items, $icons ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; images from wp_get_attachment_image, listing from Elementor.
	}

	private function image( Config $c, array $item ): string {
		if ( $item['image'] ) {
			return (string) wp_get_attachment_image( $item['image'], $c->image_size, false, [
				'class'    => 'tk-cats__img',
				'alt'      => '',
				'loading'  => 'lazy',
				'decoding' => 'async',
			] );
		}

		if ( '' !== $item['image_url'] ) {
			return '<img class="tk-cats__img" src="' . esc_url( $item['image_url'] ) . '" alt="" loading="lazy" decoding="async">';
		}

		return '';
	}

	private function empty_message( Config $c ): string {
		if ( Config::SOURCE_CUSTOM === $c->source ) {
			return __( 'آیتمی تعریف نشده؛ از «آیتم‌ها» اضافه کنید.', 'tekto-core' );
		}

		if ( Config::SOURCE_JET === $c->source ) {
			if ( ! Jet_Engine::is_active() ) {
				return __( 'جت‌انجین فعال نیست.', 'tekto-core' );
			}
			return $c->jet_query ? __( 'کوئری جت‌انجین آیتمی برنگرداند.', 'tekto-core' ) : __( 'یک کوئری جت‌انجین انتخاب کنید.', 'tekto-core' );
		}

		if ( Config::PICK_MANUAL === $c->pick ) {
			return __( 'دسته‌ای انتخاب نشده؛ از «دسته‌ها و ترتیب» اضافه کنید.', 'tekto-core' );
		}

		return __( 'دسته‌ای با این تنظیمات پیدا نشد.', 'tekto-core' );
	}
}
