<?php
namespace Tekto_Core\Widgets\Category_Showcase;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. همه چیز متغیر CSS روی .tk-cats است (پیش‌فرض‌های طرح در
 * assets/css/widgets/category-showcase.css)، پس حالت‌ها، شکل‌ها و
 * نقاط شکست بدون جنگ specificity با هم جمع می‌شوند.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->style_tile();
		$this->style_states();
		$this->style_ring();
		$this->style_image();
		$this->style_text();
		$this->style_badge();
		$this->style_arrows();
		$this->style_row();
	}

	private function cats_root(): string {
		return '{{WRAPPER}} .tk-cats';
	}

	/* ---------------- کاشی ---------------- */

	private function style_tile(): void {
		$r = $this->cats_root();
		$this->kit_section( 'section_style_tile', esc_html__( 'کاشی و دایره', 'tekto-core' ), [ 'template!' => 'listing' ] );

		$this->add_control( 'tile_square_heading', [ 'label' => esc_html__( 'کاشی گوشه‌گرد', 'tekto-core' ), 'type' => Controls_Manager::HEADING ] );
		$this->kit_color( 'sq_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-cats-sq-bg' );
		$this->kit_color( 'sq_bc', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $r, '--tk-cats-sq-bc' );
		$this->kit_slider( 'sq_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $r, '--tk-cats-sq-bw: {{SIZE}}{{UNIT}};', 0, 8 );
		$this->kit_slider( 'sq_r', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), $r, '--tk-cats-sq-r: {{SIZE}}{{UNIT}};', 0, 80, [ 'px', '%' ] );

		$this->kit_heading( 'tile_circle_heading', esc_html__( 'دایره', 'tekto-core' ) );
		$this->kit_color( 'ci_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-cats-ci-bg' );
		$this->kit_color( 'ci_bc', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $r, '--tk-cats-ci-bc' );
		$this->kit_slider( 'ci_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $r, '--tk-cats-ci-bw: {{SIZE}}{{UNIT}};', 0, 8 );

		$this->kit_heading( 'tile_more_heading', esc_html__( 'هر دو', 'tekto-core' ) );
		$this->add_control( 'tile_gradient', [
			'label'       => esc_html__( 'نور ملایم داخل کادر', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'selectors'   => [ $r => '--tk-cats-sheen: linear-gradient(160deg, rgb(255 255 255 / 0.7), rgb(255 255 255 / 0) 55%);' ],
			'description' => esc_html__( 'برق روشن گوشهٔ بالا، برای پس‌زمینه‌های رنگی.', 'tekto-core' ),
		] );
		$this->kit_shadow( 'tile_shadow', '{{WRAPPER}} .tk-cats__media', '', esc_html__( 'سایه', 'tekto-core' ) );

		$this->end_controls_section();
	}

	/* ---------------- حالت‌ها ---------------- */

	private function style_states(): void {
		$r = $this->cats_root();
		$this->kit_section( 'section_style_states', esc_html__( 'هاور و آیتم فعال', 'tekto-core' ), [ 'template!' => 'listing' ] );

		$this->start_controls_tabs( 'state_tabs' );

		$this->start_controls_tab( 'state_tab_hover', [ 'label' => esc_html__( 'هاور', 'tekto-core' ) ] );
		$this->kit_color( 'h_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-cats-h-bg' );
		$this->kit_color( 'h_bc', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $r, '--tk-cats-h-bc' );
		$this->kit_color( 'h_name', esc_html__( 'رنگ نام', 'tekto-core' ), $r, '--tk-cats-name-h' );
		$this->kit_slider( 'h_lift', esc_html__( 'بالا آمدن', 'tekto-core' ), $r, '--tk-cats-lift: -{{SIZE}}{{UNIT}};', 0, 20, [ 'px' ], [ 'condition' => [ 'hover_fx' => [ 'lift', 'lift-zoom' ] ] ] );
		$this->add_control( 'h_zoom', [
			'label'     => esc_html__( 'بزرگ‌نمایی تصویر', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.4, 'step' => 0.01 ] ],
			'selectors' => [ $r => '--tk-cats-zoom: {{SIZE}};' ],
			'condition' => [ 'hover_fx' => [ 'zoom', 'lift-zoom' ] ],
		] );
		$this->kit_shadow( 'h_shadow', '{{WRAPPER}} .tk-cats__link:hover .tk-cats__media', '', esc_html__( 'سایه', 'tekto-core' ) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'state_tab_active', [ 'label' => esc_html__( 'فعال', 'tekto-core' ) ] );
		$this->kit_color( 'accent', esc_html__( 'رنگ حاشیهٔ فعال', 'tekto-core' ), $r, '--tk-cats-accent' );
		$this->kit_slider( 'a_bw', esc_html__( 'ضخامت حاشیهٔ فعال', 'tekto-core' ), $r, '--tk-cats-a-bw: {{SIZE}}{{UNIT}};', 0, 8 );
		$this->kit_color( 'a_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-cats-a-bg' );
		$this->kit_color( 'a_name', esc_html__( 'رنگ نام', 'tekto-core' ), $r, '--tk-cats-name-a' );
		$this->add_control( 'a_weight', [
			'label'     => esc_html__( 'وزن نام', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [ '' => esc_html__( 'پیش‌فرض', 'tekto-core' ), '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ],
			'selectors' => [ '{{WRAPPER}} .tk-cats__item.is-active .tk-cats__name' => 'font-weight: {{VALUE}};' ],
		] );
		$this->kit_shadow( 'a_shadow', '{{WRAPPER}} .tk-cats__item.is-active .tk-cats__media', '', esc_html__( 'سایه', 'tekto-core' ) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function style_ring(): void {
		$r = $this->cats_root();
		$this->kit_section( 'section_style_ring', esc_html__( 'حلقهٔ گرادیانی (فعال)', 'tekto-core' ), [ 'template!' => 'listing' ] );

		$this->add_control( 'ring_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'وقتی «نشان آیتم فعال» = حلقهٔ گرادیانی (پیش‌فرض موبایل طرح).', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );
		$this->add_control( 'ring_preset', [
			'label'                => esc_html__( 'رنگ حلقه', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'design',
			'options'              => [
				'design' => esc_html__( 'گرادیان طرح (نارنجی، قرمز، زرد، سبز)', 'tekto-core' ),
				'custom' => esc_html__( 'دو رنگ دلخواه', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'design' => '--tk-cats-ring-stops: #ff491a -106.55%, #fb2c36 -9.92%, #fe9a00 38.4%, #00bc7d 86.71%;',
				'custom' => '--tk-cats-ring-stops: var(--tk-cats-ring-1, #ff491a), var(--tk-cats-ring-2, #00bc7d);',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_color( 'ring_c1', esc_html__( 'رنگ شروع', 'tekto-core' ), $r, '--tk-cats-ring-1', [ 'condition' => [ 'ring_preset' => 'custom' ] ] );
		$this->kit_color( 'ring_c2', esc_html__( 'رنگ پایان', 'tekto-core' ), $r, '--tk-cats-ring-2', [ 'condition' => [ 'ring_preset' => 'custom' ] ] );
		$this->add_control( 'ring_angle', [
			'label'      => esc_html__( 'زاویه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'deg' ],
			'default'    => [ 'size' => 77.53, 'unit' => 'deg' ],
			'range'      => [ 'deg' => [ 'min' => 0, 'max' => 360, 'step' => 0.01 ] ],
			'selectors'  => [ $r => '--tk-cats-ring-a: {{SIZE}}deg;' ],
		] );
		$this->kit_slider( 'ring_w', esc_html__( 'ضخامت حلقه', 'tekto-core' ), $r, '--tk-cats-ring-w: {{SIZE}}{{UNIT}};', 1, 8 );
		$this->kit_slider( 'ring_gap', esc_html__( 'فاصلهٔ حلقه تا دایره', 'tekto-core' ), $r, '--tk-cats-ring-gap: {{SIZE}}{{UNIT}};', 0, 10 );
		$this->kit_color( 'ring_fill', esc_html__( 'پس‌زمینهٔ دایرهٔ فعال', 'tekto-core' ), $r, '--tk-cats-ring-fill' );
		$this->add_control( 'ring_spin', [
			'label'       => esc_html__( 'چرخش آرام حلقه', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'prefix_class' => 'tk-cats-spin-',
			'return_value' => 'yes',
		] );

		$this->end_controls_section();
	}

	/* ---------------- تصویر ---------------- */

	private function style_image(): void {
		$r = $this->cats_root();
		$this->kit_section( 'section_style_image', esc_html__( 'تصویر', 'tekto-core' ), [ 'template!' => 'listing' ] );

		$this->add_control( 'img_gray', [
			'label'       => esc_html__( 'سیاه‌وسفید آیتم‌های غیرفعال', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'   => [ $r => '--tk-cats-gray: {{SIZE}}%;' ],
			'description' => esc_html__( 'هاور و فعال رنگی می‌شوند.', 'tekto-core' ),
		] );
		$this->add_control( 'img_opacity', [
			'label'     => esc_html__( 'شفافیت غیرفعال', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'selectors' => [ $r => '--tk-cats-img-op: {{SIZE}};' ],
		] );
		$this->add_control( 'img_drop', [
			'label'     => esc_html__( 'سایهٔ زیر تصویر', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'selectors' => [ $r => '--tk-cats-drop: drop-shadow(0 6px 8px rgb(12 9 12 / 0.16));' ],
		] );

		$this->kit_heading( 'ph_heading', esc_html__( 'آیتم بی‌تصویر', 'tekto-core' ) );
		$this->kit_color( 'ph_color', esc_html__( 'رنگ حرف', 'tekto-core' ), '{{WRAPPER}} .tk-cats__ph' );
		$this->kit_typo( 'ph_typo', '{{WRAPPER}} .tk-cats__ph' );

		$this->end_controls_section();
	}

	/* ---------------- نام و تعداد ---------------- */

	private function style_text(): void {
		$r = $this->cats_root();
		$this->kit_section( 'section_style_text', esc_html__( 'نام و تعداد', 'tekto-core' ), [ 'template!' => 'listing' ] );

		$this->kit_typo( 'name_typo', '{{WRAPPER}} .tk-cats__name' );
		$this->kit_color( 'name_color', esc_html__( 'رنگ', 'tekto-core' ), $r, '--tk-cats-name' );
		$this->kit_slider( 'name_gap', esc_html__( 'فاصله تا کاشی', 'tekto-core' ), $r, '--tk-cats-name-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'name_w', esc_html__( 'حداکثر عرض نام', 'tekto-core' ), $r, '--tk-cats-name-w: {{SIZE}}{{UNIT}};', 40, 300 );
		$this->add_control( 'name_lines', [
			'label'     => esc_html__( 'خطوط نام', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '',
			'options'   => [ '' => esc_html__( 'دو خط (پیش‌فرض)', 'tekto-core' ), '1' => esc_html__( 'یک خط با …', 'tekto-core' ), '3' => esc_html__( 'سه خط', 'tekto-core' ) ],
			'selectors' => [ $r => '--tk-cats-lines: {{VALUE}};' ],
		] );
		$this->kit_align( 'name_align', esc_html__( 'چینش', 'tekto-core' ), '{{WRAPPER}} .tk-cats__link', '--tk-cats-align: {{VALUE}};' );

		$this->kit_heading( 'count_heading', esc_html__( 'تعداد محصول', 'tekto-core' ) );
		$this->kit_typo( 'count_typo', '{{WRAPPER}} .tk-cats__count' );
		$this->kit_color( 'count_color', esc_html__( 'رنگ', 'tekto-core' ), '{{WRAPPER}} .tk-cats__count' );

		$this->end_controls_section();
	}

	/* ---------------- برچسب ---------------- */

	private function style_badge(): void {
		$sel = '{{WRAPPER}} .tk-cats__badge';
		$this->kit_section( 'section_style_badge', esc_html__( 'برچسب', 'tekto-core' ), [ 'template!' => 'listing', 'source!' => Config::SOURCE_JET ] );

		$this->kit_typo( 'badge_typo', $sel );
		$this->kit_color( 'badge_color', esc_html__( 'رنگ متن', 'tekto-core' ), $sel );
		$this->kit_color( 'badge_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $sel, 'background' );
		$this->kit_dims( 'badge_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $sel, 'padding', [ 'px' ] );
		$this->kit_slider( 'badge_radius', esc_html__( 'گردی', 'tekto-core' ), $sel, 'border-radius', 0, 40 );
		$this->kit_slider( 'badge_top', esc_html__( 'فاصله از بالا', 'tekto-core' ), $sel, 'top', -30, 60 );

		$this->end_controls_section();
	}

	/* ---------------- فلش‌ها ---------------- */

	private function style_arrows(): void {
		$sel = '{{WRAPPER}} .tk-cats .tk-cats__arrow';
		$this->kit_section( 'section_style_arrows', esc_html__( 'فلش‌ها', 'tekto-core' ), [ 'arrows' => 'yes' ] );

		$this->kit_slider( 'arrow_size', esc_html__( 'اندازهٔ دکمه', 'tekto-core' ), $this->cats_root(), '--tk-cats-arrow: {{SIZE}}{{UNIT}};', 20, 72 );
		$this->kit_slider( 'arrow_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $sel, 'font-size', 8, 40 );
		$this->kit_slider( 'arrow_offset', esc_html__( 'فاصله از لبه', 'tekto-core' ), $this->cats_root(), '--tk-cats-arrow-x: {{SIZE}}{{UNIT}};', -60, 60 );
		$this->kit_slider( 'arrow_radius', esc_html__( 'گردی', 'tekto-core' ), $sel, 'border-radius', 0, 40, [ 'px', '%' ] );
		$this->kit_states( 'arrow', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $sel ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $sel . ':hover' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );

		$this->end_controls_section();
	}

	/* ---------------- ردیف ---------------- */

	private function style_row(): void {
		$r = $this->cats_root();
		$this->kit_section( 'section_style_row', esc_html__( 'ردیف', 'tekto-core' ) );

		$this->kit_slider( 'row_pad', esc_html__( 'فاصلهٔ بالا و پایین ردیف', 'tekto-core' ), $r, '--tk-cats-pad: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'row_edge', esc_html__( 'فاصلهٔ کناری ردیف اسکرولی', 'tekto-core' ), $r, '--tk-cats-edge: {{SIZE}}{{UNIT}};', 0, 60, [ 'px' ], [ 'description' => esc_html__( 'اولین و آخرین آیتم از لبه فاصله می‌گیرند (مثلاً هم‌تراز حاشیهٔ صفحه در موبایل).', 'tekto-core' ) ] );
		$this->kit_slider( 'fade_size', esc_html__( 'پهنای محو لبه‌ها', 'tekto-core' ), $r, '--tk-cats-fade: {{SIZE}}{{UNIT}};', 0, 160, [ 'px' ], [ 'condition' => [ 'fade_edges' => 'yes' ] ] );

		$this->end_controls_section();
	}
}
