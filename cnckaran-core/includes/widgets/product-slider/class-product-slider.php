<?php
namespace Cnckaran_Core\Widgets\Product_Slider;

use Cnckaran_Core\Support\Attrs;
use Cnckaran_Core\Support\Icons;
use Cnckaran_Core\Support\Responsive;
use Cnckaran_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «اسلایدر محصولات»: کارت‌ها از کارت خودِ افزونه یا قالب Listing
 * جت‌انجین، اسلایدر سوایپرِ خودِ المنتور.
 *
 *   تنظیمات → Config → Items (کوئری + کارت) → Renderer → product-slider.js
 *
 * همگام‌سازی: ویجت‌های دیگر با شناسهٔ همگام‌سازی رویداد cnckaran:sync
 * می‌فرستند و اسکریپت از Rest اسلایدهای تازه می‌گیرد.
 */
class Product_Slider extends Widget_Base {

	use \Cnckaran_Core\Products\Query_Controls;
	use \Cnckaran_Core\Support\Style_Kit;
	use \Cnckaran_Core\Support\Skeleton_Controls;
	use Content_Controls;
	use Style_Controls;

	public function get_name(): string {
		return Rest::WIDGET;
	}

	public function get_title(): string {
		return esc_html__( 'اسلایدر محصولات', 'cnckaran-core' );
	}

	public function get_icon(): string {
		return 'eicon-slider-push';
	}

	public function get_keywords(): array {
		return [ 'slider', 'carousel', 'products', 'listing', 'jetengine', 'اسلایدر', 'محصولات', 'لیستینگ', 'سی‌ان‌سی کاران' ];
	}

	public function get_style_depends(): array {
		return [ 'cnckaran-product-slider' ];
	}

	public function get_script_depends(): array {
		// swiper جدا (نه وابستگی اسکریپت ما)، تا اگر نسخه‌ای از المنتور آن را با
		// نام دیگری ثبت کرده باشد اسکریپت ما بی‌صدا حذف نشود
		return [ 'swiper', 'wc-add-to-cart', 'cnckaran-product-slider' ];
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
				error_log( 'CNC Karan Core product slider: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش اسلایدر؛ جزئیات در debug.log.', 'cnckaran-core' ) );
		}
	}

	private function render_slider(): void {
		$devices = Responsive::devices();
		$config  = Config::from_settings( $this->get_settings_for_display(), $devices );
		$config->set_context();

		$total = 0;

		if ( 'listing' === $config->card_source && ! $config->listing_id ) {
			if ( ! $this->is_edit_mode() ) {
				return;
			}
			$this->editor_notice( __( 'یک قالب Listing جت‌انجین انتخاب کنید؛ تا آن موقع کارت نمونه نمایش داده می‌شود.', 'cnckaran-core' ) );
			$slides = $this->placeholders( $config );
		} else {
			$query  = Items::query( $config );
			$slides = Items::render( $config, $query->posts );
			$total  = (int) $query->found_posts;
		}

		// CSS المان‌های اتمیِ قالب Listing، اگر مسیر عادی <head> آن را نیاورده باشد
		$styles = 'listing' === $config->card_source && $config->listing_id ? Listing_Styles::late_styles( $config->listing_id, $this->is_edit_mode() ) : '';

		$data = [
			'element' => $this->get_id(),
			'post'    => $this->document_id(),
			'rest'    => Rest::url(),
			'context' => $config->context,
			'total'   => $total,
			'images'  => $config->skeleton_images && 'builtin' === $config->card_source,
			'swiper'  => $config->swiper( $devices ),
		];

		$arrows = [
			'prev' => $this->arrow_icon( $config->prev_icon_type, $config->prev_icon, 'chevron-right', $config->original_colors ),
			'next' => $this->arrow_icon( $config->next_icon_type, $config->next_icon, 'chevron-left', $config->original_colors ),
		];

		echo $styles . Renderer::render( $config, $slides, $data, $arrows, $this->empty_button( $config ), $config->skeleton_preview && $this->is_edit_mode() ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; slides are Elementor/JetEngine output.
	}

	private function empty_button( Config $config ): string {
		$link  = $this->get_settings_for_display( 'empty_link' );
		$attrs = $this->link_attrs( 'ck_ps_empty', is_array( $link ) ? $link : [] );

		return '' !== $config->empty_button && $attrs ? '<a class="ck-ps__empty-button"' . Attrs::html( $attrs ) . '>' . esc_html( $config->empty_button ) . '</a>' : '';
	}

	/** سندی که ویجت داخلش ذخیره شده؛ مسیر ایجکس تنظیمات را از همان می‌خواند */
	private function document_id(): int {
		$document = \Elementor\Plugin::$instance->documents->get_current();

		return $document ? (int) $document->get_main_id() : (int) get_the_ID();
	}

	private function arrow_icon( string $type, array $icon, string $design, bool $original ): string {
		$type = Icons::NONE === $type ? Icons::DESIGN : $type;

		return Icons::wrap( Icons::inner( $type, $icon, $design ), 'ck-ps__arrow-icon' . ( Icons::DESIGN === $type ? ' is-design' : '' ), $original );
	}

	/** @return string[] */
	private function placeholders( Config $config ): array {
		$out = [];
		for ( $i = 1, $n = min( $config->count, 8 ); $i <= $n; $i++ ) {
			/* translators: %d: card number */
			$out[] = '<div class="ck-ps__placeholder">' . esc_html( sprintf( __( 'کارت %d', 'cnckaran-core' ), $i ) ) . '</div>';
		}

		return $out;
	}
}
