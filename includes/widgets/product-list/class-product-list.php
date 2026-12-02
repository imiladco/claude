<?php
namespace Tekto_Core\Widgets\Product_List;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;
use Tekto_Core\Widgets\Product_Slider\Items;
use Tekto_Core\Widgets\Product_Slider\Listing_Styles;
use Tekto_Core\Widgets\Product_Slider\Rest;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «لیست محصولات»: گرید کارت‌های قالب Listing جت‌انجین + «مشاهده همه».
 *
 * کوئری، رندر Listing، استایل اتمی و همگام‌سازی همان اسلایدر است
 * (Items، Listing_Styles، Rest)؛ فقط چیدمان فرق دارد.
 */
class Product_List extends Widget_Base {

	use \Tekto_Core\Products\Query_Controls;
	use List_Controls;

	public function get_name(): string {
		return Rest::LIST;
	}

	public function get_title(): string {
		return esc_html__( 'لیست محصولات', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	public function get_keywords(): array {
		return [ 'products', 'grid', 'list', 'listing', 'jetengine', 'محصولات', 'لیست', 'گرید', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-list' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-list' ];
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render(): void {
		try {
			$this->render_list();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product list: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش لیست؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_list(): void {
		$devices = Responsive::devices();
		$config  = Config::from_settings( $this->get_settings_for_display(), $devices );
		$config->set_context();

		if ( ! $config->listing_id ) {
			if ( ! $this->is_edit_mode() ) {
				return;
			}
			$this->editor_notice( __( 'یک قالب Listing جت‌انجین انتخاب کنید؛ تا آن موقع کارت نمونه نمایش داده می‌شود.', 'tekto-core' ) );
			$items = [];
			for ( $i = 1; $i <= $config->count; $i++ ) {
				/* translators: %d: card number */
				$items[] = '<div class="tk-pl__placeholder">' . esc_html( sprintf( __( 'کارت %d', 'tekto-core' ), $i ) ) . '</div>';
			}
		} else {
			$items = Items::render( $config, Items::posts( $config ) );
		}

		$styles = $config->listing_id ? Listing_Styles::late_styles( $config->listing_id, $this->is_edit_mode() ) : '';

		$data = [
			'element' => $this->get_id(),
			'post'    => $this->document_id(),
			'rest'    => Rest::url(),
			'context' => $config->context,
		];

		$more_icon = Icons::wrap( Icons::inner( $config->more_icon_type, $config->more_icon, 'chevron-left' ), 'tk-pl__more-icon' . ( Icons::DESIGN === $config->more_icon_type ? ' is-design' : '' ), $config->original_colors );
		$count_css = Renderer::count_css( '.elementor-element-' . $this->get_id(), $config->visible, $devices );

		echo $styles . Renderer::render( $config, $items, $data, $count_css, $more_icon, $this->link_attrs( 'tk_pl_more', $config->more_link ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; items are Elementor/JetEngine output.
	}

	private function document_id(): int {
		$document = \Elementor\Plugin::$instance->documents->get_current();

		return $document ? (int) $document->get_main_id() : (int) get_the_ID();
	}
}
