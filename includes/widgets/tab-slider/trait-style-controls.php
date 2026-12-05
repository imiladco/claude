<?php
namespace Tekto_Core\Widgets\Tab_Slider;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. تقریباً همه چیز متغیر CSS روی .tk-ts است (پیش‌فرض‌های طرح در
 * assets/css/widgets/tab-slider.css)، پس حالت‌ها و نقاط شکست بدون جنگ
 * specificity روی هم سوار می‌شوند.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->style_layout();
		$this->style_tabs_row();
		if ( $this->ts_text() ) {
			$this->style_text_tab();
			$this->style_ink();
		} else {
			$this->style_tile();
			$this->style_active();
			$this->style_name();
		}
		$this->style_slide();
		$this->style_arrows();
		$this->style_dots();
	}

	private function ts_root(): string {
		return '{{WRAPPER}} .tk-ts';
	}

	/* ---------------- چیدمان کلی ---------------- */

	private function style_layout(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_layout', esc_html__( 'چیدمان کلی', 'tekto-core' ) );

		$this->kit_slider( 'tabs_space', esc_html__( 'فاصلهٔ تب‌ها تا اسلاید', 'tekto-core' ), $r, '--tk-ts-space: {{SIZE}}{{UNIT}};', 0, 120 );
		$this->kit_slider( 'dots_space', esc_html__( 'فاصلهٔ نقطه‌ها تا اسلاید', 'tekto-core' ), $r, '--tk-ts-dots-space: {{SIZE}}{{UNIT}};', 0, 80 );

		$this->end_controls_section();
	}

	/* ---------------- ردیف تب‌ها ---------------- */

	private function style_tabs_row(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_tabs', esc_html__( 'ردیف تب‌ها', 'tekto-core' ), [ 'show_tabs' => 'yes' ] );

		$this->add_responsive_control( 'tabs_justify', [
			'label'                => esc_html__( 'پخش تب‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'   => [ 'title' => esc_html__( 'از شروع', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-start-h' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-center-h' ],
				'end'     => [ 'title' => esc_html__( 'از پایان', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-end-h' ],
				'between' => [ 'title' => esc_html__( 'پخش در کل عرض (طرح)', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-between-h' ],
				'evenly'  => [ 'title' => esc_html__( 'فاصلهٔ مساوی', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-evenly-h' ],
			],
			'selectors_dictionary' => [
				'start'   => '--tk-ts-tabs-justify: flex-start;',
				'center'  => '--tk-ts-tabs-justify: center;',
				'end'     => '--tk-ts-tabs-justify: flex-end;',
				'between' => '--tk-ts-tabs-justify: space-between;',
				'evenly'  => '--tk-ts-tabs-justify: space-evenly;',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
			'description'          => esc_html__( 'وقتی تب‌ها جا نشوند، ردیف خودش اسکرولی می‌شود (مثل موبایل طرح).', 'tekto-core' ),
		] );
		$this->kit_slider( 'tabs_gap', esc_html__( 'فاصلهٔ بین تب‌ها', 'tekto-core' ), $r, '--tk-ts-tabs-gap: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->kit_slider( 'tabs_pad', esc_html__( 'فاصلهٔ بالا و پایین ردیف', 'tekto-core' ), $r, '--tk-ts-tabs-pad: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'tabs_edge', esc_html__( 'فاصلهٔ کناری ردیف اسکرولی', 'tekto-core' ), $r, '--tk-ts-tabs-edge: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'tabs_fade', esc_html__( 'محو لبه‌های ردیف اسکرولی', 'tekto-core' ), $r, '--tk-ts-fade: {{SIZE}}{{UNIT}};', 0, 120, [ 'px' ], [ 'description' => esc_html__( 'صفر = بدون محو.', 'tekto-core' ) ] );

		$this->end_controls_section();
	}

	/* ---------------- دایرهٔ تب ---------------- */

	private function style_tile(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_tile', esc_html__( 'دایره و تصویر تب', 'tekto-core' ), [ 'show_tabs' => 'yes' ] );

		$this->kit_slider( 'tile_size', esc_html__( 'اندازه', 'tekto-core' ), $r, '--tk-ts-size: {{SIZE}}{{UNIT}};', 32, 200 );
		$this->kit_slider( 'tile_radius', esc_html__( 'گردی', 'tekto-core' ), $r, '--tk-ts-tile-r: {{SIZE}}{{UNIT}};', 0, 100, [ 'px', '%' ], [ 'description' => esc_html__( '۵۰٪ = دایره (طرح).', 'tekto-core' ) ] );
		$this->kit_color( 'tile_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-ts-tile-bg' );
		$this->kit_color( 'tile_bc', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $r, '--tk-ts-tile-bc' );
		$this->kit_slider( 'tile_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $r, '--tk-ts-tile-bw: {{SIZE}}{{UNIT}};', 0, 8 );
		$this->kit_shadow( 'tile_shadow', '{{WRAPPER}} .tk-ts__media', '', esc_html__( 'سایه', 'tekto-core' ) );

		$this->kit_heading( 'img_heading', esc_html__( 'تصویر', 'tekto-core' ) );
		$this->add_control( 'img_layout', [
			'label'                => esc_html__( 'جای تصویر', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'corner',
			'options'              => [
				'corner' => esc_html__( 'گوشهٔ پایین، کمی بیرون‌زده (طرح)', 'tekto-core' ),
				'center' => esc_html__( 'وسط دایره', 'tekto-core' ),
				'cover'  => esc_html__( 'پر کردن دایره', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'corner' => '',
				'center' => '--tk-ts-img-w: 72%; --tk-ts-img-h: 72%; --tk-ts-is: 14%; --tk-ts-ib: 14%; --tk-ts-op: center;',
				'cover'  => '--tk-ts-img-w: 100%; --tk-ts-img-h: 100%; --tk-ts-is: 0%; --tk-ts-ib: 0%; --tk-ts-fit: cover; --tk-ts-op: center;',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'img_scale', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $r, '--tk-ts-img-w: {{SIZE}}%; --tk-ts-img-h: {{SIZE}}%;', 30, 140, [ 'px' ], [ 'description' => esc_html__( 'درصد از دایره.', 'tekto-core' ) ] );
		$this->add_control( 'img_gray', [
			'label'       => esc_html__( 'سیاه‌وسفید تب‌های غیرفعال', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'   => [ $r => '--tk-ts-gray: {{SIZE}}%;' ],
		] );
		$this->add_control( 'img_opacity', [
			'label'     => esc_html__( 'شفافیت تصویر غیرفعال', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'selectors' => [ $r => '--tk-ts-img-op: {{SIZE}};' ],
		] );
		$this->kit_color( 'ph_color', esc_html__( 'رنگ حرف تب بی‌تصویر', 'tekto-core' ), '{{WRAPPER}} .tk-ts__ph' );

		$this->kit_heading( 'tile_hover_heading', esc_html__( 'هاور', 'tekto-core' ) );
		$this->kit_color( 'tile_h_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-ts-tile-h-bg' );
		$this->kit_slider( 'tile_h_lift', esc_html__( 'بالا آمدن', 'tekto-core' ), $r, '--tk-ts-lift: -{{SIZE}}{{UNIT}};', 0, 20 );
		$this->add_control( 'tile_h_zoom', [
			'label'     => esc_html__( 'بزرگ‌نمایی تصویر', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.4, 'step' => 0.01 ] ],
			'selectors' => [ $r => '--tk-ts-zoom: {{SIZE}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- تب فعال و حلقه ---------------- */

	private function style_active(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_active', esc_html__( 'تب فعال و حلقهٔ زمان', 'tekto-core' ), [ 'show_tabs' => 'yes' ] );

		$this->add_control( 'ring_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'با پخش خودکار، حلقهٔ گرادیانی دور تب فعال هم‌زمان با زمان اسلاید پر می‌شود؛ بدون آن، حلقه کامل است.', 'tekto-core' ),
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
				'design' => '',
				'custom' => '--tk-ts-ring-stops: var(--tk-ts-ring-1, #ff491a), var(--tk-ts-ring-2, #00bc7d);',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_color( 'ring_c1', esc_html__( 'رنگ شروع', 'tekto-core' ), $r, '--tk-ts-ring-1', [ 'condition' => [ 'ring_preset' => 'custom' ] ] );
		$this->kit_color( 'ring_c2', esc_html__( 'رنگ پایان', 'tekto-core' ), $r, '--tk-ts-ring-2', [ 'condition' => [ 'ring_preset' => 'custom' ] ] );
		$this->add_control( 'ring_angle', [
			'label'      => esc_html__( 'زاویهٔ گرادیان', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'deg' ],
			'range'      => [ 'deg' => [ 'min' => 0, 'max' => 360 ] ],
			'selectors'  => [ $r => '--tk-ts-ring-a: {{SIZE}}deg;' ],
		] );
		$this->kit_slider( 'ring_w', esc_html__( 'ضخامت حلقه', 'tekto-core' ), $r, '--tk-ts-ring-w: {{SIZE}}{{UNIT}};', 1, 8 );
		$this->kit_slider( 'ring_gap', esc_html__( 'فاصلهٔ حلقه تا دایره', 'tekto-core' ), $r, '--tk-ts-ring-gap: {{SIZE}}{{UNIT}};', 0, 10 );
		$this->kit_color( 'ring_track', esc_html__( 'رنگ مسیر حلقه (قسمت پرنشده)', 'tekto-core' ), $r, '--tk-ts-ring-track' );
		$this->kit_color( 'ring_fill', esc_html__( 'پس‌زمینهٔ دایرهٔ فعال', 'tekto-core' ), $r, '--tk-ts-ring-fill' );

		$this->kit_heading( 'active_more_heading', esc_html__( 'نام و حرکت', 'tekto-core' ) );
		$this->kit_color( 'a_name', esc_html__( 'رنگ نام فعال', 'tekto-core' ), $r, '--tk-ts-name-a' );
		$this->add_control( 'a_weight', [
			'label'     => esc_html__( 'وزن نام فعال', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [ '' => esc_html__( 'پیش‌فرض', 'tekto-core' ), '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ],
			'selectors' => [ '{{WRAPPER}} .tk-ts__tab.is-active .tk-ts__name' => 'font-weight: {{VALUE}};' ],
		] );
		$this->add_control( 'a_pop', [
			'label'                => esc_html__( 'حرکت تصویر هنگام فعال شدن', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => '',
			'options'              => [
				''     => esc_html__( 'جهش فنری (پیش‌فرض)', 'tekto-core' ),
				'tilt' => esc_html__( 'چرخش کوتاه', 'tekto-core' ),
				'none' => esc_html__( 'بدون', 'tekto-core' ),
			],
			'selectors_dictionary' => [ '' => '', 'tilt' => '--tk-ts-pop-name: tk-ts-img-tilt;', 'none' => '--tk-ts-pop-name: none;' ],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_shadow( 'a_shadow', '{{WRAPPER}} .tk-ts__tab.is-active .tk-ts__media', '', esc_html__( 'سایه', 'tekto-core' ) );

		$this->end_controls_section();
	}

	/* ---------------- نام تب ---------------- */

	private function style_name(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_name', esc_html__( 'نام تب', 'tekto-core' ), [ 'show_tabs' => 'yes' ] );

		$this->kit_typo( 'name_typo', '{{WRAPPER}} .tk-ts__name' );
		$this->kit_color( 'name_color', esc_html__( 'رنگ', 'tekto-core' ), $r, '--tk-ts-name' );
		$this->kit_color( 'name_hover', esc_html__( 'رنگ هاور', 'tekto-core' ), $r, '--tk-ts-name-h' );
		$this->kit_slider( 'name_gap', esc_html__( 'فاصله تا دایره', 'tekto-core' ), $r, '--tk-ts-name-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'name_w', esc_html__( 'حداکثر عرض نام', 'tekto-core' ), $r, '--tk-ts-name-w: {{SIZE}}{{UNIT}};', 40, 300 );
		$this->add_control( 'name_lines', [
			'label'     => esc_html__( 'خطوط نام', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '',
			'options'   => [ '' => esc_html__( 'یک خط (طرح)', 'tekto-core' ), '2' => esc_html__( 'دو خط', 'tekto-core' ), '3' => esc_html__( 'سه خط', 'tekto-core' ) ],
			'selectors' => [ $r => '--tk-ts-lines: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- تب متنی (ویجت «تب‌های متنی») ---------------- */

	private function style_text_tab(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_text_tab', esc_html__( 'تب‌ها', 'tekto-core' ), [ 'show_tabs' => 'yes' ] );

		$this->kit_typo( 'tt_typo', '{{WRAPPER}} .tk-ts__name' );
		$this->kit_color( 'tt_color', esc_html__( 'رنگ', 'tekto-core' ), $r, '--tk-ts-name' );
		$this->kit_color( 'tt_hover', esc_html__( 'رنگ هاور', 'tekto-core' ), $r, '--tk-ts-name-h' );
		$this->kit_color( 'tt_active', esc_html__( 'رنگ تب فعال', 'tekto-core' ), $r, '--tk-ts-name-a' );
		$this->add_control( 'tt_weight', [
			'label'     => esc_html__( 'وزن تب فعال', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [ '' => esc_html__( 'پیش‌فرض', 'tekto-core' ), '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ],
			'selectors' => [ '{{WRAPPER}} .tk-ts__tab.is-active .tk-ts__name' => 'font-weight: {{VALUE}};' ],
		] );

		$this->kit_heading( 'tt_box_heading', esc_html__( 'کادر تب', 'tekto-core' ) );
		$this->kit_slider( 'tt_px', esc_html__( 'فاصلهٔ داخلی کناری', 'tekto-core' ), $r, '--tk-ts-tt-px: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'tt_py', esc_html__( 'فاصلهٔ داخلی بالا', 'tekto-core' ), $r, '--tk-ts-tt-py: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_color( 'tt_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-ts-tt-bg' );
		$this->kit_color( 'tt_bg_h', esc_html__( 'پس‌زمینهٔ هاور', 'tekto-core' ), $r, '--tk-ts-tt-bg-h' );
		$this->kit_color( 'tt_bg_a', esc_html__( 'پس‌زمینهٔ تب فعال', 'tekto-core' ), $r, '--tk-ts-tt-bg-a' );
		$this->kit_slider( 'tt_radius', esc_html__( 'گردی', 'tekto-core' ), $r, '--tk-ts-tt-r: {{SIZE}}{{UNIT}};', 0, 40 );

		$this->end_controls_section();
	}

	/* ---------------- خط زیر تب فعال ---------------- */

	private function style_ink(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_ink', esc_html__( 'خط زیر تب فعال', 'tekto-core' ), [ 'show_tabs' => 'yes' ] );

		$this->add_control( 'ink_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'خط با کشیدگی نرم به زیر تب جدید سُر می‌خورد؛ با پخش خودکار، هم‌زمان با زمان اسلاید پر می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );
		$this->add_control( 'ink_mode', [
			'label'                => esc_html__( 'عرض خط', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'fixed',
			'options'              => [
				'fixed' => esc_html__( 'ثابت (طرح)', 'tekto-core' ),
				'text'  => esc_html__( 'هم‌اندازهٔ متن', 'tekto-core' ),
				'tab'   => esc_html__( 'هم‌اندازهٔ کادر تب', 'tekto-core' ),
				'none'  => esc_html__( 'بدون خط', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'fixed' => '',
				'text'  => '--tk-ts-ink-w: var(--tk-ts-ink-nw, var(--tk-ts-ink-fw));',
				'tab'   => '--tk-ts-ink-w: var(--tk-ts-ink-tw, var(--tk-ts-ink-fw));',
				'none'  => '--tk-ts-ink-o: 0;',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'ink_fw', esc_html__( 'عرض', 'tekto-core' ), $r, '--tk-ts-ink-fw: {{SIZE}}{{UNIT}};', 8, 200, [ 'px' ], [ 'condition' => [ 'ink_mode' => 'fixed' ] ] );
		$this->kit_slider( 'ink_h', esc_html__( 'ضخامت', 'tekto-core' ), $r, '--tk-ts-ink-h: {{SIZE}}{{UNIT}};', 1, 10, [ 'px' ], [ 'condition' => [ 'ink_mode!' => 'none' ] ] );
		$this->kit_slider( 'ink_radius', esc_html__( 'گردی سرها', 'tekto-core' ), $r, '--tk-ts-ink-r: {{SIZE}}{{UNIT}};', 0, 10, [ 'px' ], [ 'condition' => [ 'ink_mode!' => 'none' ] ] );
		$this->kit_slider( 'ink_gap', esc_html__( 'فاصله تا متن', 'tekto-core' ), $r, '--tk-ts-ink-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->add_control( 'ink_fill', [
			'label'                => esc_html__( 'رنگ خط', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'solid',
			'options'              => [
				'solid'    => esc_html__( 'تک‌رنگ (طرح)', 'tekto-core' ),
				'gradient' => esc_html__( 'گرادیان رنگی طرح', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'solid'    => '',
				'gradient' => '--tk-ts-ink-bg: linear-gradient(90deg, #ff491a, #fb2c36, #fe9a00, #00bc7d);',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
			'condition'            => [ 'ink_mode!' => 'none' ],
		] );
		$this->kit_color( 'ink_color', esc_html__( 'رنگ', 'tekto-core' ), $r, '--tk-ts-ink-c', [ 'condition' => [ 'ink_mode!' => 'none', 'ink_fill' => 'solid' ] ] );
		$this->kit_color( 'ink_track', esc_html__( 'رنگ قسمت پرنشده (پخش خودکار)', 'tekto-core' ), $r, '--tk-ts-ink-track', [ 'condition' => [ 'ink_mode!' => 'none', 'progress' => 'ink', 'autoplay' => 'yes' ] ] );
		$this->add_control( 'ink_motion', [
			'label'                => esc_html__( 'حرکت خط', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => '',
			'options'              => [
				''      => esc_html__( 'سُر خوردن با کشیدگی (پیش‌فرض)', 'tekto-core' ),
				'glide' => esc_html__( 'فقط سُر خوردن', 'tekto-core' ),
				'none'  => esc_html__( 'پرش بدون حرکت', 'tekto-core' ),
			],
			'selectors_dictionary' => [ '' => '', 'glide' => '--tk-ts-ink-stretch: none;', 'none' => '--tk-ts-ink-stretch: none; --tk-ts-ink-t: 0s;' ],
			'selectors'            => [ $r => '{{VALUE}}' ],
			'condition'            => [ 'ink_mode!' => 'none' ],
		] );

		$this->kit_heading( 'base_heading', esc_html__( 'خط زمینهٔ زیر ردیف', 'tekto-core' ) );
		$this->kit_color( 'base_color', esc_html__( 'رنگ', 'tekto-core' ), $r, '--tk-ts-base-c', [ 'description' => esc_html__( 'خالی = بدون خط زمینه (طرح).', 'tekto-core' ) ] );
		$this->kit_slider( 'base_h', esc_html__( 'ضخامت', 'tekto-core' ), $r, '--tk-ts-base-h: {{SIZE}}{{UNIT}};', 1, 6 );

		$this->end_controls_section();
	}

	/* ---------------- کادر اسلاید ---------------- */

	private function style_slide(): void {
		$r   = $this->ts_root();
		$sel = '{{WRAPPER}} .tk-ts__slide';
		$this->kit_section( 'section_style_slide', esc_html__( 'کادر اسلاید', 'tekto-core' ) );

		$this->add_control( 'slide_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'اسلاید به‌طور پیش‌فرض خام است (بدون پس‌زمینه و فاصله)؛ ظاهر را معمولاً در کانتینر خودِ هر اسلاید بدهید. این تنظیمات برای قابی مشترک دور همهٔ اسلایدهاست.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->kit_color( 'slide_color', esc_html__( 'پس‌زمینه', 'tekto-core' ), $r, '--tk-ts-panel-bg' );
		$this->kit_slider( 'slide_min_h', esc_html__( 'حداقل ارتفاع', 'tekto-core' ), $r, '--tk-ts-min-h: {{SIZE}}{{UNIT}};', 0, 900, [ 'px', 'vh' ] );
		$this->kit_dims( 'slide_radius', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), $r, '--tk-ts-radius', [ 'px', '%' ] );
		$this->kit_dims( 'slide_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $sel, 'padding' );
		$this->kit_border_style( 'slide_border', $sel );
		$this->kit_dims( 'slide_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $sel, 'border-width', [ 'px' ], [ 'condition' => [ 'slide_border!' => [ '', 'none' ] ] ] );
		$this->kit_color( 'slide_border_c', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $sel, 'border-color', [ 'condition' => [ 'slide_border!' => [ '', 'none' ] ] ] );
		$this->kit_shadow( 'slide_shadow', '{{WRAPPER}} .tk-ts__viewport', '', esc_html__( 'سایه', 'tekto-core' ) );
		$this->add_control( 'slide_align', [
			'label'                => esc_html__( 'جای محتوا در ارتفاع', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'  => [ 'title' => esc_html__( 'بالا', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'center' => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-v-align-middle' ],
				'end'    => [ 'title' => esc_html__( 'پایین', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'selectors_dictionary' => [ 'start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end' ],
			'selectors'            => [ $r => '--tk-ts-slide-justify: {{VALUE}};' ],
			'description'          => esc_html__( 'اسلایدها هم‌قد بلندترینشان‌اند تا صفحه با هر جابه‌جایی نپرد.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/* ---------------- فلش‌ها ---------------- */

	private function style_arrows(): void {
		$r   = $this->ts_root();
		$sel = '{{WRAPPER}} .tk-ts .tk-ts__arrow';
		$this->kit_section( 'section_style_arrows', esc_html__( 'فلش‌ها', 'tekto-core' ), [ 'arrows' => 'yes' ] );

		$this->add_responsive_control( 'arrows_position', [
			'label'                => esc_html__( 'جای فلش‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'options'              => [
				''             => esc_html__( 'گوشهٔ پایین پایان (طرح)', 'tekto-core' ),
				'bottom-start' => esc_html__( 'گوشهٔ پایین شروع', 'tekto-core' ),
				'top-end'      => esc_html__( 'گوشهٔ بالا پایان', 'tekto-core' ),
				'sides'        => esc_html__( 'دو طرف، وسط ارتفاع', 'tekto-core' ),
				'below'        => esc_html__( 'زیر اسلاید، وسط', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				''             => '',
				'bottom-start' => '--tk-ts-arrows-align: flex-end; --tk-ts-arrows-justify: flex-start; --tk-ts-arrows-pos: absolute;',
				'top-end'      => '--tk-ts-arrows-align: flex-start; --tk-ts-arrows-justify: flex-end; --tk-ts-arrows-pos: absolute;',
				'sides'        => '--tk-ts-arrows-align: center; --tk-ts-arrows-justify: space-between; --tk-ts-arrows-pos: absolute;',
				'below'        => '--tk-ts-arrows-align: center; --tk-ts-arrows-justify: center; --tk-ts-arrows-pos: static;',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'arrow_size', esc_html__( 'اندازهٔ دکمه', 'tekto-core' ), $r, '--tk-ts-arrow: {{SIZE}}{{UNIT}};', 24, 96 );
		$this->kit_slider( 'arrow_icon_size', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $r, '--tk-ts-arrow-icon: {{SIZE}}{{UNIT}};', 8, 48 );
		$this->kit_slider( 'arrow_gap', esc_html__( 'فاصلهٔ دو فلش', 'tekto-core' ), $r, '--tk-ts-arrow-gap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'arrow_x', esc_html__( 'فاصله از لبهٔ کناری', 'tekto-core' ), $r, '--tk-ts-arrow-x: {{SIZE}}{{UNIT}};', -60, 160 );
		$this->kit_slider( 'arrow_y', esc_html__( 'فاصله از لبهٔ بالا/پایین', 'tekto-core' ), $r, '--tk-ts-arrow-y: {{SIZE}}{{UNIT}};', -60, 160 );
		$this->kit_slider( 'arrow_radius', esc_html__( 'گردی', 'tekto-core' ), $r, '--tk-ts-arrow-r: {{SIZE}}{{UNIT}};', 0, 48, [ 'px', '%' ] );
		$this->kit_states( 'arrow', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $sel ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $sel . ':hover' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );

		$this->end_controls_section();
	}

	/* ---------------- نقطه‌ها ---------------- */

	private function style_dots(): void {
		$r = $this->ts_root();
		$this->kit_section( 'section_style_dots', esc_html__( 'نقطه‌ها', 'tekto-core' ), [ 'dots' => 'yes' ] );

		$this->add_responsive_control( 'dots_justify', [
			'label'                => esc_html__( 'جای نقطه‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'  => [ 'title' => esc_html__( 'شروع', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center' => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'end'    => [ 'title' => esc_html__( 'پایان', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors_dictionary' => [ 'start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end' ],
			'selectors'            => [ $r => '--tk-ts-dots-justify: {{VALUE}};' ],
		] );
		$this->add_control( 'dots_inside', [
			'label'       => esc_html__( 'روی اسلاید', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'selectors'   => [ $r => '--tk-ts-dots-pos: absolute;' ],
			'description' => esc_html__( 'نقطه‌ها داخل کادر، پایین اسلاید.', 'tekto-core' ),
		] );
		$this->kit_slider( 'dot_size', esc_html__( 'اندازهٔ نقطه', 'tekto-core' ), $r, '--tk-ts-dot: {{SIZE}}{{UNIT}};', 4, 24 );
		$this->kit_slider( 'dot_active_w', esc_html__( 'پهنای نقطهٔ فعال', 'tekto-core' ), $r, '--tk-ts-dot-w: {{SIZE}}{{UNIT}};', 4, 80 );
		$this->kit_slider( 'dot_gap', esc_html__( 'فاصلهٔ نقطه‌ها', 'tekto-core' ), $r, '--tk-ts-dot-gap: {{SIZE}}{{UNIT}};', 0, 30 );
		$this->kit_color( 'dot_color', esc_html__( 'رنگ', 'tekto-core' ), $r, '--tk-ts-dot-c' );
		$this->kit_color( 'dot_hover', esc_html__( 'رنگ هاور', 'tekto-core' ), $r, '--tk-ts-dot-h' );
		$this->kit_color( 'dot_active', esc_html__( 'رنگ فعال', 'tekto-core' ), $r, '--tk-ts-dot-a' );
		$this->kit_color( 'dot_track', esc_html__( 'مسیر نقطهٔ فعال (با پر شدن زمان)', 'tekto-core' ), $r, '--tk-ts-dot-track', [ 'condition' => [ 'progress' => [ 'dots', 'both' ] ] ] );

		$this->end_controls_section();
	}
}
