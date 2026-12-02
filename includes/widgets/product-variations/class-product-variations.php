<?php
namespace Tekto_Core\Widgets\Product_Variations;

use Elementor\Controls_Manager;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Products\Product_State;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «انتخاب گونه محصول»: ویژگی‌های متغیر به‌صورت دکمه (قطر، سایز…) یا
 * نمونهٔ رنگ (رنگ‌ها از نوع ویژگی «رنگ / تصویر» ووکامرس)؛ همگام با گالری،
 * قیمت، تایمر، مشخصات و سبد خرید از راه وضعیت مشترک محصول.
 */
class Product_Variations extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-variations';
	}

	public function get_title(): string {
		return esc_html__( 'انتخاب گونه محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-variations';
	}

	public function get_keywords(): array {
		return [ 'variation', 'swatch', 'attribute', 'color', 'size', 'گونه', 'ویژگی', 'رنگ', 'سایز', 'متغیر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-variations', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-variations' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_variations', [ 'label' => esc_html__( 'انتخاب گونه', 'tekto-core' ) ] );
		$this->add_control( 'product_source', [ 'label' => esc_html__( 'محصول', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ] ] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => [ 'product_source' => 'manual' ] ] );
		$this->add_control( 'style', [
			'label'       => esc_html__( 'نمایش', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => [ 'auto' => esc_html__( 'خودکار: رنگ برای ویژگی‌های رنگی، دکمه برای بقیه', 'tekto-core' ), 'buttons' => esc_html__( 'همه دکمه', 'tekto-core' ), 'swatches' => esc_html__( 'همه نمونهٔ رنگ', 'tekto-core' ) ],
			'separator'   => 'before',
			'description' => esc_html__( 'ویژگی رنگی: ووکامرس › محصولات › ویژگی‌ها › ویرایش ویژگی › نوع: «رنگ / تصویر»؛ سپس در «پیکربندی مقادیر» برای هر مقدار رنگ (یا تصویر) را انتخاب کنید.', 'tekto-core' ),
		] );
		$this->add_control( 'button_label', [
			'label'       => esc_html__( 'متن دکمه‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'short',
			'options'     => [
				'short' => esc_html__( 'بدون واحد مشترک (۶ — عنوان: ۶ میلی متر)', 'tekto-core' ),
				'full'  => esc_html__( 'نام کامل', 'tekto-core' ),
			],
			'description' => esc_html__( 'اگر همهٔ گزینه‌ها واحد یکسانی دارند (مثل «میلی متر»)، روی دکمه فقط عدد می‌آید و نام کامل در عنوان.', 'tekto-core' ),
		] );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی در گزینه‌ها', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'placeholder', [ 'label' => esc_html__( 'متن پیش از انتخاب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'انتخاب کنید', 'tekto-core' ) ] );
		$this->add_control( 'deselect', [ 'label' => esc_html__( 'کلیک دوباره = برداشتن انتخاب', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->add_control( 'unavailable', [
			'label'       => esc_html__( 'گزینهٔ ناممکن با انتخاب‌های دیگر', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'disable',
			'options'     => [ 'disable' => esc_html__( 'کم‌رنگ و غیرفعال', 'tekto-core' ), 'hide' => esc_html__( 'پنهان', 'tekto-core' ) ],
			'description' => esc_html__( 'مثلاً «قطر ۱۴» که در رنگ قرمز ساخته نمی‌شود.', 'tekto-core' ),
			'separator'   => 'before',
		] );
		$this->add_control( 'oos', [
			'label'   => esc_html__( 'گونهٔ ناموجود', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'mark',
			'options' => [ 'mark' => esc_html__( 'خط‌خورده ولی قابل انتخاب', 'tekto-core' ), 'disable' => esc_html__( 'خط‌خورده و غیرفعال', 'tekto-core' ) ],
		] );
		$this->add_control( 'oos_text', [ 'label' => esc_html__( 'برچسب ناموجود (کنار نام)', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'ناموجود', 'tekto-core' ) ] );
		$this->add_control( 'no_match_text', [ 'label' => esc_html__( 'پیام ترکیب ناموجود', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'این ترکیب موجود نیست؛ گزینهٔ دیگری انتخاب کنید.', 'tekto-core' ) ] );
		$this->add_control( 'show_reset', [ 'label' => esc_html__( 'دکمهٔ «پاک کردن انتخاب»', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'reset_text', [ 'label' => esc_html__( 'متن آن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'پاک کردن انتخاب', 'tekto-core' ), 'condition' => [ 'show_reset' => 'yes' ] ] );
		$this->add_control( 'check_icon_type', [ 'label' => esc_html__( 'تیک رنگ انتخاب‌شده', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ) ] ] );
		$this->add_control( 'check_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ 'check_icon_type' => Icons::CUSTOM ] ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-pv';
		$b = $w . ' .tk-pv__opt--button';
		$c = $w . ' .tk-pv__opt--swatch';

		$this->kit_section( 'st_layout', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->kit_slider( 'st_attr_gap', esc_html__( 'فاصلهٔ ویژگی‌ها', 'tekto-core' ), $w, 'row-gap', 0, 80 );
		$this->kit_slider( 'st_head_gap', esc_html__( 'فاصلهٔ عنوان تا گزینه‌ها', 'tekto-core' ), $w . ' .tk-pv__head', 'margin-bottom', 0, 48 );
		$this->kit_align( 'st_align', esc_html__( 'جا', 'tekto-core' ), $w . ' .tk-pv__options', 'justify-content: {{VALUE}};' );
		$this->kit_box( 'st_box', $w );
		$this->end_controls_section();

		$this->kit_section( 'st_head', esc_html__( 'عنوان ویژگی', 'tekto-core' ) );
		$this->kit_typo( 'st_label_typo', $w . ' .tk-pv__label', esc_html__( 'نام ویژگی', 'tekto-core' ) );
		$this->kit_color( 'st_label_c', esc_html__( 'رنگ نام', 'tekto-core' ), $w . ' .tk-pv__label' );
		$this->kit_typo( 'st_value_typo', $w . ' .tk-pv__value', esc_html__( 'مقدار انتخاب‌شده', 'tekto-core' ) );
		$this->kit_color( 'st_value_c', esc_html__( 'رنگ مقدار', 'tekto-core' ), $w . ' .tk-pv__value' );
		$this->kit_color( 'st_value_empty_c', esc_html__( 'رنگ «انتخاب کنید»', 'tekto-core' ), $w . ' .tk-pv__value.is-empty' );
		$this->kit_heading( 'st_dot_h', esc_html__( 'نقطهٔ کنار عنوان', 'tekto-core' ) );
		$this->kit_slider( 'st_dot', esc_html__( 'اندازه (۰ = بدون نقطه)', 'tekto-core' ), $w, '--tk-pv-dot: {{SIZE}}{{UNIT}};', 0, 20 );
		$this->kit_color( 'st_dot_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-pv-dot-c' );
		$this->kit_color( 'st_dot_on', esc_html__( 'رنگ پس از انتخاب', 'tekto-core' ), $w, '--tk-pv-dot-on' );
		$this->end_controls_section();

		$this->kit_section( 'st_buttons', esc_html__( 'دکمه‌ها (قطر، سایز…)', 'tekto-core' ) );
		$this->kit_slider( 'st_btn_size', esc_html__( 'اندازه (کمترین عرض و ارتفاع)', 'tekto-core' ), $w, '--tk-pv-btn: {{SIZE}}{{UNIT}};', 24, 120 );
		$this->kit_slider( 'st_btn_gap', esc_html__( 'فاصلهٔ دکمه‌ها', 'tekto-core' ), $w . ' .tk-pv__attr--button .tk-pv__options', 'gap', 0, 40 );
		$this->kit_typo( 'st_btn_typo', $b );
		$this->kit_dims( 'st_btn_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $b, 'padding' );
		$this->kit_dims( 'st_btn_radius', esc_html__( 'گردی', 'tekto-core' ), $b, 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_btn_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $b, 'border-width', 0, 4 );
		$this->kit_states( 'st_btn', [
			'normal'   => [ esc_html__( 'عادی', 'tekto-core' ), $b ],
			'hover'    => [ esc_html__( 'هاور', 'tekto-core' ), $b . ':hover' ],
			'selected' => [ esc_html__( 'انتخاب‌شده', 'tekto-core' ), $b . '.is-selected' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_swatch', esc_html__( 'نمونه‌های رنگ', 'tekto-core' ) );
		$this->kit_slider( 'st_sw_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-pv-sw: {{SIZE}}{{UNIT}};', 20, 100 );
		$this->kit_slider( 'st_sw_gap', esc_html__( 'فاصلهٔ نمونه‌ها', 'tekto-core' ), $w . ' .tk-pv__attr--color .tk-pv__options', 'gap', 0, 40 );
		$this->kit_slider( 'st_sw_radius', esc_html__( 'گردی (۵۰٪ = دایره)', 'tekto-core' ), $w, '--tk-pv-sw-r: {{SIZE}}{{UNIT}};', 0, 50, [ 'px', '%' ] );
		$this->add_control( 'st_sw_mark', [
			'label'        => esc_html__( 'نشانهٔ انتخاب', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'check',
			'options'      => [ 'check' => esc_html__( 'تیک (طرح)', 'tekto-core' ), 'ring' => esc_html__( 'حلقه دور نمونه', 'tekto-core' ), 'both' => esc_html__( 'هر دو', 'tekto-core' ) ],
			'prefix_class' => 'tk-pv-mark-',
		] );
		$this->kit_color( 'st_check_c', esc_html__( 'رنگ تیک', 'tekto-core' ), $w, '--tk-pv-check' );
		$this->kit_slider( 'st_check_size', esc_html__( 'اندازهٔ تیک', 'tekto-core' ), $w, '--tk-pv-check-size: {{SIZE}}{{UNIT}};', 8, 40 );
		$this->kit_color( 'st_ring_c', esc_html__( 'رنگ حلقه', 'tekto-core' ), $w, '--tk-pv-ring' );
		$this->kit_color( 'st_sw_edge', esc_html__( 'حاشیهٔ رنگ‌های روشن', 'tekto-core' ), $w, '--tk-pv-edge' );
		$this->kit_shadow( 'st_sw_shadow', $c . ' .tk-pv__swatch' );
		$this->add_control( 'st_tip', [ 'label' => esc_html__( 'نام رنگ با هاور (راهنما)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-pv-tip-' ] );
		$this->kit_color( 'st_tip_bg', esc_html__( 'زمینهٔ راهنما', 'tekto-core' ), $w, '--tk-pv-tip-bg', [ 'condition' => [ 'st_tip' => 'yes' ] ] );
		$this->end_controls_section();

		$this->kit_section( 'st_states', esc_html__( 'ناموجود و ناممکن', 'tekto-core' ) );
		$this->add_control( 'st_off_opacity', [
			'label'     => esc_html__( 'شفافیت گزینهٔ ناممکن', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'selectors' => [ $w => '--tk-pv-off: {{SIZE}};' ],
		] );
		$this->kit_color( 'st_strike_c', esc_html__( 'رنگ خط ناموجود', 'tekto-core' ), $w, '--tk-pv-strike' );
		$this->kit_color( 'st_status_c', esc_html__( 'رنگ پیام', 'tekto-core' ), $w . ' .tk-pv__status' );
		$this->kit_typo( 'st_status_typo', $w . ' .tk-pv__status', esc_html__( 'پیام', 'tekto-core' ) );
		$this->end_controls_section();

		$r = $w . ' .tk-pv__reset';
		$this->kit_section( 'st_reset', esc_html__( 'پاک کردن انتخاب', 'tekto-core' ), [ 'show_reset' => 'yes' ] );
		$this->kit_typo( 'st_reset_typo', $r );
		$this->kit_states( 'st_reset', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $r ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $r . ':hover' ],
		], [ 'color' ] );
		$this->end_controls_section();
	}

	/** نمونه برای ویرایشگر (طرح): قطر ۶ تا ۱۴، و شش رنگ */
	private static function sample(): array {
		$opt = static function ( $v, $l, $color = '' ) {
			return [ 'value' => $v, 'label' => $l ] + ( '' !== $color ? [ 'color' => $color ] : [] );
		};

		return [
			'id'         => 0,
			'defaults'   => [ 'attribute_d' => '6', 'attribute_color' => 'red' ],
			'attributes' => [
				[ 'name' => 'attribute_d', 'label' => __( 'قطر', 'tekto-core' ), 'visual' => false, 'options' => [ $opt( '6', '6' ), $opt( '8', '8' ), $opt( '10', '10' ), $opt( '12', '12' ), $opt( '14', '14' ) ] ],
				[ 'name' => 'attribute_color', 'label' => __( 'رنگ', 'tekto-core' ), 'visual' => true, 'options' => [ $opt( 'red', 'قرمز', '#ff2d3a' ), $opt( 'cream', 'کرم', '#e0c2a6' ), $opt( 'navy', 'سرمه‌ای', '#001f3f' ), $opt( 'green', 'سبز', '#18c77b' ), $opt( 'salmon', 'نارنجی', '#d97661' ), $opt( 'brown', 'قهوه‌ای', '#352622' ) ] ],
			],
		];
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$manual  = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
			$product = Product_Resolver::resolve( $manual );
			$data    = $product && $product->is_type( 'variable' ) ? Product_State::data( $product ) : null;
			if ( ! $data || ! $data['attributes'] ) {
				if ( ! $this->is_edit_mode() ) {
					return; // فقط محصول متغیر
				}
				$this->editor_notice( $product ? __( 'این محصول متغیر نیست؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) : __( 'محصولی پیدا نشد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
				$data = self::sample();
			}
			$check = Icons::wrap( Icons::inner( Icons::type( $s['check_icon_type'] ?? Icons::DESIGN ), is_array( $s['check_icon'] ?? null ) ? $s['check_icon'] : [], 'check' ) ?: Icons::design( 'check' ), 'tk-pv__check-icon' );
			echo Renderer::render( $data, Renderer::selected( $data, $_GET ), $s, $this->get_id(), $check ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.Security.NonceVerification.Recommended -- Renderer escapes; read-only.

			if ( $product && $data['id'] && Product_State::is_page_product( (int) $product->get_id(), $this->is_edit_mode() ) ) {
				echo Product_State::script( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with hex-escaped tags.
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product variations: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش گونه‌ها؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
