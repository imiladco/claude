<?php
namespace Tekto_Core\Widgets\Post_Showcase;

use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;
use Tekto_Core\Widgets\Product_Slider\Listing_Styles;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «ویترین مقالات»: مقاله‌ها با دو قالب Listing جت‌انجین (کارت معمولی و
 * کارت ویژه). دسکتاپ: کارت ویژه وسط و معمولی‌ها کنار؛ موبایل: اسلایدر.
 *
 *   تنظیمات → Config → Query → Jet_Engine::render_listing → Renderer
 */
class Post_Showcase extends Widget_Base {

	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-post-showcase';
	}

	public function get_title(): string {
		return esc_html__( 'ویترین مقالات', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-posts-carousel';
	}

	public function get_keywords(): array {
		return [ 'posts', 'blog', 'articles', 'carousel', 'slider', 'jet', 'listing', 'مقاله', 'مقالات', 'وبلاگ', 'اسلایدر', 'ویترین', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-post-showcase' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-post-showcase' ];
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
				error_log( 'Tekto Core post showcase: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش ویترین مقالات؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_showcase(): void {
		$devices = Responsive::devices();
		$c       = Config::from_settings( $this->get_settings_for_display(), $devices );
		$editing = $this->is_edit_mode();
		$styles  = '';

		$listings = [
			Config::CARD_NORMAL   => $c->needs( Config::CARD_NORMAL ) ? $c->listing_id : 0,
			Config::CARD_FEATURED => $c->needs( Config::CARD_FEATURED ) ? $c->featured_listing_id : 0,
		];
		$listings = array_map( static function ( $id ) {
			return $id && Jet_Engine::is_listing( $id ) ? $id : 0;
		}, $listings );

		if ( ! array_filter( $listings ) ) {
			if ( ! $editing ) {
				return;
			}
			$this->editor_notice( __( 'قالب‌های Listing جت‌انجین (کارت معمولی و کارت ویژه) را انتخاب کنید؛ تا آن موقع کارت نمونه نمایش داده می‌شود.', 'tekto-core' ) );
			$slides = self::placeholders( $c->count );
		} else {
			$slides = [];
			foreach ( Query::posts( $c, $this->current_post() ) as $post ) {
				$slide = [];
				foreach ( $listings as $card => $id ) {
					$slide[ $card ] = $id ? Jet_Engine::render_listing( $id, $post ) : '';
				}
				$slides[] = $slide;
			}
			foreach ( array_filter( $listings ) as $id ) {
				$styles .= Listing_Styles::late_styles( $id, $editing );
			}
		}

		$css   = Renderer::device_css( '.elementor-element-' . $this->get_id(), $c, $devices, Renderer::available( $slides ) );
		$icons = [
			'prev' => Icons::wrap( Icons::design( 'chevron-right' ), 'tk-ps__arrow-icon' ),
			'next' => Icons::wrap( Icons::design( 'chevron-left' ), 'tk-ps__arrow-icon' ),
		];

		echo $styles . Renderer::render( $c, $slides, $css, Renderer::data( $c, $devices ), $icons ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; cards are Elementor/JetEngine output.
	}

	private function current_post(): int {
		if ( function_exists( 'is_singular' ) && is_singular() ) {
			return (int) get_queried_object_id();
		}

		return 0;
	}

	private static function placeholders( int $count ): array {
		$slides = [];
		for ( $i = 1; $i <= max( 1, min( $count, Config::MAX_ITEMS ) ); $i++ ) {
			/* translators: %d: card number */
			$label    = esc_html( sprintf( __( 'مقالهٔ %d', 'tekto-core' ), $i ) );
			$slides[] = [
				Config::CARD_NORMAL   => '<div class="tk-ps__placeholder">' . $label . ' — ' . esc_html__( 'کارت معمولی', 'tekto-core' ) . '</div>',
				Config::CARD_FEATURED => '<div class="tk-ps__placeholder is-featured">' . $label . ' — ' . esc_html__( 'کارت ویژه', 'tekto-core' ) . '</div>',
			];
		}

		return $slides;
	}
}
