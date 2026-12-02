<?php
namespace Tekto_Core\Widgets\Product_Slider;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «اسلایدر محصولات»: کارت‌ها از قالب Listing جت‌انجین، اسلایدر
 * سوایپرِ خودِ المنتور.
 *
 *   تنظیمات → Config → Items (کوئری + رندر Listing) → Renderer → product-slider.js
 *
 * همگام‌سازی: ویجت‌های دیگر با شناسهٔ همگام‌سازی رویداد tekto:sync
 * می‌فرستند و اسکریپت از Rest اسلایدهای تازه می‌گیرد.
 */
class Product_Slider extends Widget_Base {

	use \Tekto_Core\Products\Query_Controls;
	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return Rest::WIDGET;
	}

	public function get_title(): string {
		return esc_html__( 'اسلایدر محصولات', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-slider-push';
	}

	public function get_keywords(): array {
		return [ 'slider', 'carousel', 'products', 'listing', 'jetengine', 'اسلایدر', 'محصولات', 'لیستینگ', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-slider' ];
	}

	public function get_script_depends(): array {
		// swiper جدا (نه وابستگی اسکریپت ما)، تا اگر نسخه‌ای از المنتور آن را با
		// نام دیگری ثبت کرده باشد اسکریپت ما بی‌صدا حذف نشود
		return [ 'swiper', 'tekto-product-slider' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$this->render_slider();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product slider: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش اسلایدر؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_slider(): void {
		$devices = Responsive::devices();
		$config  = Config::from_settings( $this->get_settings_for_display(), $devices );
		$config->set_context();

		if ( ! $config->listing_id ) {
			if ( ! $this->is_edit_mode() ) {
				return;
			}
			$this->editor_notice( __( 'یک قالب Listing جت‌انجین انتخاب کنید؛ تا آن موقع کارت نمونه نمایش داده می‌شود.', 'tekto-core' ) );
			$slides = $this->placeholders( $config );
		} else {
			$slides = Items::render( $config, Items::posts( $config ) );
		}

		// CSS المان‌های اتمیِ قالب Listing، اگر مسیر عادی <head> آن را نیاورده باشد
		$styles = $config->listing_id ? Listing_Styles::late_styles( $config->listing_id, $this->is_edit_mode() ) : '';

		$data = [
			'element' => $this->get_id(),
			'post'    => $this->document_id(),
			'rest'    => Rest::url(),
			'context' => $config->context,
			'swiper'  => $config->swiper( $devices ),
		];

		$arrows = [
			'prev' => $this->arrow_icon( $config->prev_icon_type, $config->prev_icon, 'chevron-right', $config->original_colors ),
			'next' => $this->arrow_icon( $config->next_icon_type, $config->next_icon, 'chevron-left', $config->original_colors ),
		];

		echo $styles . Renderer::render( $config, $slides, $data, $arrows ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; slides are Elementor/JetEngine output.
	}

	/** سندی که ویجت داخلش ذخیره شده؛ مسیر ایجکس تنظیمات را از همان می‌خواند */
	private function document_id(): int {
		$document = \Elementor\Plugin::$instance->documents->get_current();

		return $document ? (int) $document->get_main_id() : (int) get_the_ID();
	}

	private function arrow_icon( string $type, array $icon, string $design, bool $original ): string {
		$type = Icons::NONE === $type ? Icons::DESIGN : $type;

		return Icons::wrap( Icons::inner( $type, $icon, $design ), 'tk-ps__arrow-icon' . ( Icons::DESIGN === $type ? ' is-design' : '' ), $original );
	}

	/** @return string[] */
	private function placeholders( Config $config ): array {
		$out = [];
		for ( $i = 1, $n = min( $config->count, 8 ); $i <= $n; $i++ ) {
			/* translators: %d: card number */
			$out[] = '<div class="tk-ps__placeholder">' . esc_html( sprintf( __( 'کارت %d', 'tekto-core' ), $i ) ) . '</div>';
		}

		return $out;
	}
}
