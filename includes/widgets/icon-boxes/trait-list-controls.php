<?php
namespace Tekto_Core\Widgets\Icon_Boxes;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل، بخش‌های خودِ فهرست: چیدمان آیتم‌ها کنار هم و جداکننده.
 * همه با متغیرهای --tk-ibs-* (پیش‌فرض‌های طرح در icon-boxes.css)؛ ظاهر هر
 * آیتم را بخش‌های بعدی (تب استایل باکس آیکون) می‌سازند.
 */
trait List_Controls {

	private function register_list_controls(): void {
		$this->register_list_layout_style();
		$this->register_list_sep_style();
	}

	private function register_list_layout_style(): void {
		$this->start_controls_section( 'section_style_list', [
			'label' => esc_html__( 'چیدمان فهرست', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'list_mode', [
			'label'                => esc_html__( 'حالت', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( 'برای هر دستگاه جدا. ردیف: آیتم‌ها در یک خط پخش می‌شوند و جداکننده وسط فاصله‌ها می‌نشیند (طرح). گرید: ستون‌های هم‌عرض. اسکرول: یک ردیف که با انگشت کشیده می‌شود. اسکرول وسط‌چین (طرح موبایل آمار): هر آیتم به اندازهٔ محتوا، آیتم وسط در مرکز و کناری‌ها از لبه‌ها پیدا؛ با کشیدن هر آیتم وسط می‌ایستد.', 'tekto-core' ),
			'default'              => 'row',
			'tablet_default'       => 'grid',
			'mobile_default'       => 'grid',
			'toggle'               => false,
			'options'              => [
				'row'    => [ 'title' => esc_html__( 'ردیف پخش', 'tekto-core' ), 'icon' => 'eicon-navigation-horizontal' ],
				'grid'   => [ 'title' => esc_html__( 'گرید', 'tekto-core' ), 'icon' => 'eicon-gallery-grid' ],
				'scroll' => [ 'title' => esc_html__( 'اسکرول افقی', 'tekto-core' ), 'icon' => 'eicon-slider-push' ],
				'center' => [ 'title' => esc_html__( 'اسکرول وسط‌چین', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
			],
			'selectors_dictionary' => [
				'row'    => '--tk-ibs-display: flex; --tk-ibs-overflow: visible; --tk-ibs-shrink: 1; --tk-ibs-snap: none; --tk-ibs-sep-gate: initial; --tk-ibs-snap-align: start; --tk-ibs-start: none; --tk-ibs-item-max: none;',
				'grid'   => '--tk-ibs-display: grid; --tk-ibs-overflow: visible; --tk-ibs-shrink: 1; --tk-ibs-snap: none; --tk-ibs-sep-gate: none; --tk-ibs-snap-align: start; --tk-ibs-start: none; --tk-ibs-item-max: none;',
				'scroll' => '--tk-ibs-display: flex; --tk-ibs-overflow: auto; --tk-ibs-shrink: 0; --tk-ibs-snap: x mandatory; --tk-ibs-sep-gate: initial; --tk-ibs-snap-align: start; --tk-ibs-start: none; --tk-ibs-item-max: none;',
				// جداکننده و هم‌عرضی ندارد؛ فاصلهٔ طرح ۵۶px (کنترل «فاصلهٔ افقی» بر آن غالب است)
				'center' => '--tk-ibs-display: flex; --tk-ibs-overflow: auto; --tk-ibs-shrink: 0; --tk-ibs-snap: x mandatory; --tk-ibs-sep-gate: none; --tk-ibs-snap-align: center; --tk-ibs-start: middle; --tk-ibs-item-max: 80%; --tk-ibs-grow: 0; --tk-ibs-basis: auto; --tk-ibs-justify: flex-start; --tk-ibs-gap: 56px;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ibs' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'columns', [
			'label'          => esc_html__( 'تعداد ستون (گرید)', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 8,
			'default'        => 4,
			'tablet_default' => 2,
			'mobile_default' => 2,
			'selectors'      => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-cols: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'list_justify', [
			'label'       => esc_html__( 'پخش آیتم‌ها (ردیف و اسکرول)', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( 'خالی = دو طرف (طرح): اولی و آخری به لبه‌ها، بقیه با فاصلهٔ برابر.', 'tekto-core' ),
			'options'     => [
				'flex-start'    => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-start-h' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-center-h' ],
				'flex-end'      => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-end-h' ],
				'space-between' => [ 'title' => esc_html__( 'دو طرف', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-between-h' ],
				'space-around'  => [ 'title' => esc_html__( 'فاصلهٔ اطراف', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-around-h' ],
				'space-evenly'  => [ 'title' => esc_html__( 'فاصلهٔ یکسان', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-evenly-h' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-justify: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'list_items', [
			'label'       => esc_html__( 'تراز عمودی آیتم‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( '«کشیده» = آیتم‌های یک ردیف هم‌قد (برای قاب و پس‌زمینهٔ آیتم).', 'tekto-core' ),
			'options'     => [
				'flex-start' => [ 'title' => esc_html__( 'بالا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-start-v' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-center-v' ],
				'flex-end'   => [ 'title' => esc_html__( 'پایین', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-end-v' ],
				'stretch'    => [ 'title' => esc_html__( 'کشیده', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-stretch-v' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-items: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'list_gap', [
			'label'       => esc_html__( 'فاصلهٔ افقی', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'description' => esc_html__( 'در ردیف و اسکرول، حداقل فاصلهٔ آیتم تا جداکننده.', 'tekto-core' ),
			'size_units'  => [ 'px', 'em', 'rem' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'selectors'   => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'list_row_gap', [
			'label'      => esc_html__( 'فاصلهٔ عمودی (گرید)', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-row-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_width', [
			'label'       => esc_html__( 'عرض هر آیتم (ردیف و اسکرول)', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'description' => esc_html__( 'خالی = به اندازهٔ محتوا. در اسکرول مثلاً ۷۵٪ تا آیتم بعدی کمی پیدا باشد.', 'tekto-core' ),
			'size_units'  => [ 'px', '%', 'vw' ],
			'range'       => [ 'px' => [ 'min' => 80, 'max' => 600 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
			'selectors'   => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-item-w: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_equal', [
			'label'                => esc_html__( 'آیتم‌ها هم‌عرض (ردیف)', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( 'کل عرض بین آیتم‌ها برابر تقسیم می‌شود.', 'tekto-core' ),
			'options'              => [
				'no'  => [ 'title' => esc_html__( 'به اندازهٔ محتوا', 'tekto-core' ), 'icon' => 'eicon-shrink' ],
				'yes' => [ 'title' => esc_html__( 'هم‌عرض', 'tekto-core' ), 'icon' => 'eicon-grow' ],
			],
			'selectors_dictionary' => [
				'no'  => '--tk-ibs-grow: 0; --tk-ibs-basis: initial;',
				'yes' => '--tk-ibs-grow: 1; --tk-ibs-basis: 0%;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ibs' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'list_bleed', [
			'label'       => esc_html__( 'بیرون زدن تا لبهٔ صفحه (اسکرول)', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'description' => esc_html__( 'فهرست به همین اندازه از دو طرف ستون بیرون می‌زند تا آیتم‌های کناری از لبهٔ صفحه بریده شوند (طرح موبایل). برابر فاصلهٔ داخلی بخش/ستون بگذارید.', 'tekto-core' ),
			'size_units'  => [ 'px', 'vw' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'   => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-bleed: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'list_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی فهرست', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .tk-ibs' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	private function register_list_sep_style(): void {
		$this->start_controls_section( 'section_style_sep', [
			'label' => esc_html__( 'جداکننده', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'divider', [
			'label'        => esc_html__( 'جداکننده بین آیتم‌ها', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => esc_html__( 'در حالت گرید خودبه‌خود پنهان است.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'divider_display', [
			'label'                => esc_html__( 'نمایش', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show' => '--tk-ibs-sep-show: block;',
				'hide' => '--tk-ibs-sep-show: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ibs' => '{{VALUE}}' ],
			'condition'            => [ 'divider' => 'yes' ],
		] );

		$this->add_control( 'divider_style', [
			'label'     => esc_html__( 'نوع خط', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				''       => esc_html__( 'پیش‌فرض (ساده)', 'tekto-core' ),
				'solid'  => esc_html__( 'ساده', 'tekto-core' ),
				'dashed' => esc_html__( 'خط‌چین', 'tekto-core' ),
				'dotted' => esc_html__( 'نقطه‌چین', 'tekto-core' ),
			],
			'selectors' => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-sep-style: {{VALUE}};' ],
			'condition' => [ 'divider' => 'yes' ],
		] );

		$this->add_control( 'divider_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-sep-c: {{VALUE}};' ],
			'condition' => [ 'divider' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_weight', [
			'label'      => esc_html__( 'ضخامت', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-sep-w: {{SIZE}}px;' ],
			'condition'  => [ 'divider' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_height', [
			'label'       => esc_html__( 'ارتفاع', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'description' => esc_html__( 'درصد = نسبت به ارتفاع ردیف (۱۰۰٪ = تمام‌قد).', 'tekto-core' ),
			'size_units'  => [ 'px', '%', 'em' ],
			'range'       => [ 'px' => [ 'min' => 4, 'max' => 200 ], '%' => [ 'min' => 5, 'max' => 100 ] ],
			'selectors'   => [ '{{WRAPPER}} .tk-ibs' => '--tk-ibs-sep-h: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'divider' => 'yes' ],
		] );

		$this->end_controls_section();
	}
}
