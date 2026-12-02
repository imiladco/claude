<?php
namespace Tekto_Core\Widgets\Product_Specs;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Products\Product_State;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «مشخصات فنی»: ویژگی‌های محصول در ردیف‌های «برچسب — مقدار»؛ ویژگی‌های
 * گونه‌ساز با انتخاب گونه فقط مقدار انتخاب‌شده را نشان می‌دهند.
 */
class Product_Specs extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-specs';
	}

	public function get_title(): string {
		return esc_html__( 'مشخصات فنی محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-info';
	}

	public function get_keywords(): array {
		return [ 'specs', 'attributes', 'features', 'product', 'مشخصات', 'ویژگی', 'فنی', 'محصول', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-specs', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-specs' ];
	}

	private static function attribute_options(): array {
		$out = [];
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( (array) wc_get_attribute_taxonomies() as $a ) {
				$out[ 'pa_' . $a->attribute_name ] = $a->attribute_label;
			}
		}

		return $out;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_specs', [ 'label' => esc_html__( 'مشخصات', 'tekto-core' ) ] );
		$this->add_control( 'product_source', [ 'label' => esc_html__( 'محصول', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ] ] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => [ 'product_source' => 'manual' ] ] );

		$this->add_control( 'show_brand', [ 'label' => esc_html__( 'برند', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before', 'description' => esc_html__( 'از طبقه‌بندی برند (برندهای ووکامرس، Perfect Brands، YITH…).', 'tekto-core' ) ] );
		$this->add_control( 'brand_label', [ 'label' => esc_html__( 'برچسب برند', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'برند', 'tekto-core' ), 'condition' => [ 'show_brand' => 'yes' ] ] );
		$this->add_control( 'show_attributes', [ 'label' => esc_html__( 'ویژگی‌های محصول', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'only_visible', [ 'label' => esc_html__( 'فقط ویژگی‌های «نمایش در صفحهٔ محصول»', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_attributes' => 'yes' ] ] );
		$this->add_control( 'variation_attrs', [
			'label'       => esc_html__( 'ویژگی‌های گونه‌ساز (رنگ، سایز…)', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'با انتخاب گونه فقط مقدار انتخاب‌شده نمایش داده می‌شود؛ پیش از انتخاب همهٔ مقدارها.', 'tekto-core' ),
			'condition'   => [ 'show_attributes' => 'yes' ],
		] );
		$this->add_control( 'exclude', [ 'label' => esc_html__( 'این ویژگی‌ها نمایش داده نشوند', 'tekto-core' ), 'type' => Controls_Manager::SELECT2, 'multiple' => true, 'label_block' => true, 'options' => self::attribute_options(), 'condition' => [ 'show_attributes' => 'yes' ] ] );
		$this->add_control( 'show_sku', [ 'label' => esc_html__( 'کد محصول (SKU)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'separator' => 'before', 'description' => esc_html__( 'با انتخاب گونه، کد همان گونه.', 'tekto-core' ) ] );
		$this->add_control( 'sku_label', [ 'label' => esc_html__( 'برچسب کد', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کد محصول', 'tekto-core' ), 'condition' => [ 'show_sku' => 'yes' ] ] );
		$this->add_control( 'show_weight', [ 'label' => esc_html__( 'وزن', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->add_control( 'show_dimensions', [ 'label' => esc_html__( 'ابعاد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );

		$r = new Repeater();
		$r->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ] ] );
		$r->add_control( 'value', [ 'label' => esc_html__( 'مقدار', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'description' => esc_html__( 'می‌تواند از فیلد جت‌انجین / ACF (Dynamic Tags) بیاید؛ خالی = ردیف نمایش داده نمی‌شود.', 'tekto-core' ) ] );
		$this->add_control( 'custom_rows', [ 'label' => esc_html__( 'ردیف‌های سفارشی', 'tekto-core' ), 'type' => Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ label }}}', 'separator' => 'before' ] );
		$this->add_control( 'custom_at', [ 'label' => esc_html__( 'جای ردیف‌های سفارشی', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'after', 'options' => [ 'before' => esc_html__( 'اول', 'tekto-core' ), 'after' => esc_html__( 'آخر', 'tekto-core' ) ] ] );

		$this->add_control( 'links', [ 'label' => esc_html__( 'مقدارها لینک به بایگانی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'separator' => 'before', 'description' => esc_html__( 'برند و ویژگی‌های طبقه‌بندی‌شده.', 'tekto-core' ) ] );
		$this->add_control( 'glue', [ 'label' => esc_html__( 'جداکنندهٔ چند مقدار', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '، ' ] );
		$this->add_control( 'limit', [ 'label' => esc_html__( 'تعداد ردیف اولیه (۰ = همه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 50, 'default' => 0, 'separator' => 'before' ] );
		$this->add_control( 'more_text', [ 'label' => esc_html__( 'متن «همه»', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'مشاهده همه مشخصات', 'tekto-core' ), 'condition' => [ 'limit!' => 0 ] ] );
		$this->add_control( 'less_text', [ 'label' => esc_html__( 'متن «بستن»', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'بستن', 'tekto-core' ), 'condition' => [ 'limit!' => 0 ] ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-sp';
		$r = $w . ' .tk-sp__row';

		$this->kit_section( 'st_box', esc_html__( 'کادر', 'tekto-core' ) );
		$this->kit_box( 'st_box', $w );
		$this->end_controls_section();

		$this->kit_section( 'st_rows', esc_html__( 'ردیف‌ها', 'tekto-core' ) );
		$this->add_responsive_control( 'st_layout', [
			'label'                => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'side',
			'options'              => [ 'side' => esc_html__( 'برچسب کنار مقدار (طرح)', 'tekto-core' ), 'stack' => esc_html__( 'برچسب بالای مقدار', 'tekto-core' ), 'between' => esc_html__( 'دو سر', 'tekto-core' ) ],
			'selectors_dictionary' => [
				'side'    => 'grid-template-columns: var(--tk-sp-label-w, 140px) minmax(0, 1fr); --tk-sp-end: start;',
				'stack'   => 'grid-template-columns: minmax(0, 1fr); --tk-sp-end: start;',
				'between' => 'grid-template-columns: auto minmax(0, 1fr); --tk-sp-end: end;',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'st_label_w', esc_html__( 'عرض ستون برچسب', 'tekto-core' ), $w, '--tk-sp-label-w: {{SIZE}}{{UNIT}};', 40, 400, [ 'px', '%' ] );
		$this->kit_slider( 'st_row_gap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $w . ' .tk-sp__list', 'row-gap', 0, 48 );
		$this->kit_slider( 'st_col_gap', esc_html__( 'فاصلهٔ برچسب و مقدار', 'tekto-core' ), $r, 'column-gap', 0, 80 );
		$this->kit_dims( 'st_row_pad', esc_html__( 'فاصلهٔ داخلی ردیف', 'tekto-core' ), $r, 'padding' );
		$this->kit_dims( 'st_row_radius', esc_html__( 'گردی ردیف', 'tekto-core' ), $r, 'border-radius', [ 'px' ] );
		$this->kit_heading( 'st_sep_h', esc_html__( 'خط بین ردیف‌ها', 'tekto-core' ) );
		$this->kit_border_style( 'st_sep_style', $r . ':not(:last-child)', 'border-bottom-style' );
		$this->kit_color( 'st_sep_c', esc_html__( 'رنگ', 'tekto-core' ), $r . ':not(:last-child)', 'border-bottom-color' );
		$this->kit_slider( 'st_sep_w', esc_html__( 'ضخامت', 'tekto-core' ), $r . ':not(:last-child)', 'border-bottom-width', 0, 4 );
		$this->kit_heading( 'st_zebra_h', esc_html__( 'پس‌زمینه', 'tekto-core' ) );
		$this->kit_color( 'st_row_bg', esc_html__( 'همهٔ ردیف‌ها', 'tekto-core' ), $r, 'background-color' );
		$this->kit_color( 'st_row_bg_even', esc_html__( 'ردیف‌های زوج (راه‌راه)', 'tekto-core' ), $r . ':nth-child(even)', 'background-color' );
		$this->kit_color( 'st_row_bg_hover', esc_html__( 'هاور', 'tekto-core' ), $r . ':hover', 'background-color' );
		$this->end_controls_section();

		$this->kit_section( 'st_label', esc_html__( 'برچسب', 'tekto-core' ) );
		$this->kit_typo( 'st_label_typo', $w . ' .tk-sp__label' );
		$this->kit_color( 'st_label_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-sp__label' );
		$this->end_controls_section();

		$this->kit_section( 'st_value', esc_html__( 'مقدار', 'tekto-core' ) );
		$this->kit_typo( 'st_value_typo', $w . ' .tk-sp__value' );
		$this->kit_color( 'st_value_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-sp__value' );
		$this->kit_color( 'st_link_c', esc_html__( 'رنگ لینک', 'tekto-core' ), $w . ' .tk-sp__link', 'color', [ 'condition' => [ 'links' => 'yes' ] ] );
		$this->kit_color( 'st_link_hc', esc_html__( 'رنگ لینک (هاور)', 'tekto-core' ), $w . ' .tk-sp__link:hover', 'color', [ 'condition' => [ 'links' => 'yes' ] ] );
		$this->kit_color( 'st_value_live', esc_html__( 'رنگ لحظهٔ تغییر با گونه', 'tekto-core' ), $w, '--tk-sp-flash' );
		$this->end_controls_section();

		$m = $w . ' .tk-sp__more';
		$this->kit_section( 'st_more', esc_html__( 'دکمهٔ «همه مشخصات»', 'tekto-core' ), [ 'limit!' => 0 ] );
		$this->kit_typo( 'st_more_typo', $m );
		$this->kit_align( 'st_more_align', esc_html__( 'جا', 'tekto-core' ), $w, '--tk-sp-more-align: {{VALUE}};' );
		$this->kit_slider( 'st_more_space', esc_html__( 'فاصله از بالا', 'tekto-core' ), $m, 'margin-top', 0, 48 );
		$this->kit_box( 'st_more', $m );
		$this->kit_states( 'st_more', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $m ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $m . ':hover' ],
		], [ 'color', 'bg', 'border' ] );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$c       = Config::from_settings( $s );
			$product = Product_Resolver::resolve( $c->product_id );
			$rows    = $product ? $c->rows( $product ) : [];
			if ( ! $rows ) {
				if ( ! $this->is_edit_mode() ) {
					return;
				}
				$this->editor_notice( $product ? __( 'این محصول ویژگی‌ای برای نمایش ندارد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) : __( 'محصولی پیدا نشد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
				$rows = array_fill( 0, 5, [ 'key' => 'sample', 'label' => __( 'برند', 'tekto-core' ), 'value' => __( 'اشنایدر الکتریک', 'tekto-core' ) ] );
			}
			echo Renderer::render( $c, $rows, $product ? (int) $product->get_id() : 0, $this->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; values built escaped in Config::rows().

			if ( $product && $product->is_type( 'variable' ) && Product_State::is_page_product( (int) $product->get_id(), $this->is_edit_mode() ) ) {
				echo Product_State::script( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with hex-escaped tags.
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product specs: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش مشخصات؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
