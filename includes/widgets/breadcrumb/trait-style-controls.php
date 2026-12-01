<?php
namespace Tekto_Core\Widgets\Breadcrumb;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/breadcrumb.css.
 */
trait Style_Controls {

	/** همهٔ آیتم‌ها (لینک، بدون لینک، فعلی) */
	private static $all = '{{WRAPPER}} .tk-bc__link, {{WRAPPER}} .tk-bc__text, {{WRAPPER}} .tk-bc__current';

	/** آیتم‌های پیش از صفحهٔ فعلی */
	private static $crumbs = '{{WRAPPER}} .tk-bc__item:not(.is-current) .tk-bc__link, {{WRAPPER}} .tk-bc__text';

	private function register_style_controls(): void {
		$this->register_layout_style();
		$this->register_items_style();
		$this->register_current_style();
		$this->register_parent_style();
		$this->register_home_style();
		$this->register_sep_style();
		$this->register_more_style();
		$this->register_box_style();
	}

	/* ---------------- چیدمان ---------------- */

	private function register_layout_style(): void {
		$this->start_controls_section( 'section_style_layout', [
			'label' => esc_html__( 'چیدمان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'align', [
			'label'     => esc_html__( 'جای مسیر', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-justify: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'gap', [
			'label'       => esc_html__( 'فاصلهٔ دو طرف جداکننده', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'selectors'   => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'       => esc_html__( 'فاصلهٔ خط‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'description' => esc_html__( 'در حالت «شکستن به خط بعد».', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-row-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_max_width', [
			'label'       => esc_html__( 'حداکثر عرض هر آیتم', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em', 'ch' ],
			'range'       => [ 'px' => [ 'min' => 40, 'max' => 500 ], 'ch' => [ 'min' => 4, 'max' => 60 ] ],
			'description' => esc_html__( 'عنوان‌های بلندتر با «…» کوتاه می‌شوند (متن کامل در راهنمای ماوس).', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-item-max: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'current_max_width', [
			'label'      => esc_html__( 'حداکثر عرض صفحهٔ فعلی', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'ch', '%' ],
			'range'      => [ 'px' => [ 'min' => 40, 'max' => 900 ], 'ch' => [ 'min' => 4, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-current-max: {{SIZE}}{{UNIT}}; --tk-bc-current-ws: nowrap;' ],
		] );

		$this->add_control( 'scroll_fade', [
			'label'       => esc_html__( 'محو لبه‌ها در حالت اسکرول', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'separator'   => 'before',
			'description' => esc_html__( 'صفر = بدون محو.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-fade: {{SIZE}}px;' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- آیتم‌ها ---------------- */

	private function register_items_style(): void {
		$this->start_controls_section( 'section_style_items', [
			'label' => esc_html__( 'آیتم‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'items_typography',
			'selector' => self::$all,
		] );

		$this->start_controls_tabs( 'items_tabs' );

		$states = [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), self::$crumbs ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), '{{WRAPPER}} .tk-bc__item:not(.is-current) .tk-bc__link:hover, {{WRAPPER}} .tk-bc__item:not(.is-current) .tk-bc__link:focus-visible' ],
		];

		foreach ( $states as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;

			$this->start_controls_tab( 'items_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'item_color' . $suffix, [
				'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			] );

			$this->add_control( 'item_bg' . $suffix, [
				'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			] );

			$this->add_control( 'item_edge_color' . $suffix, [
				'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
			] );

			if ( 'hover' === $state ) {
				$this->add_control( 'item_underline', [
					'label'     => esc_html__( 'زیرخط', 'tekto-core' ),
					'type'      => Controls_Manager::SWITCHER,
					'selectors' => [ $selector => 'text-decoration: underline; text-underline-offset: .3em;' ],
				] );
			}

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_responsive_control( 'item_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'separator'  => 'before',
			'selectors'  => [ self::$all => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'item_border',
			'selector' => self::$all,
		] );

		$this->add_responsive_control( 'item_radius', [
			'label'      => esc_html__( 'گردی گوشه‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ self::$all => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'transition', [
			'label'      => esc_html__( 'مدت انیمیشن هاور', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'ms' ],
			'range'      => [ 'ms' => [ 'min' => 0, 'max' => 1000, 'step' => 50 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-duration: {{SIZE}}ms;' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- صفحهٔ فعلی ---------------- */

	private function register_current_style(): void {
		$this->start_controls_section( 'section_style_current', [
			'label' => esc_html__( 'صفحهٔ فعلی', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$current = '{{WRAPPER}} .tk-bc__item.is-current > .tk-bc__current, {{WRAPPER}} .tk-bc__item.is-current > .tk-bc__link';

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'current_typography',
			'selector' => $current,
		] );

		$this->add_control( 'current_color', [
			'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $current => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'current_bg', [
			'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $current => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'current_edge_color', [
			'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $current => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- آخرین والد (مثلاً دستهٔ نوشته) ---------------- */

	private function register_parent_style(): void {
		$this->start_controls_section( 'section_style_parent', [
			'label' => esc_html__( 'آخرین دسته (والدِ صفحهٔ فعلی)', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'parent_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'آخرین حلقهٔ لینک‌دار پیش از صفحهٔ فعلی؛ در نوشته همان دستهٔ نوشته (خانه › وبلاگ › «دسته»). خالی = مثل بقیهٔ آیتم‌ها. «خانه» را شامل نمی‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$parent = '{{WRAPPER}} .tk-bc__item.is-parent:not(.is-current):not(.is-home) > .tk-bc__link';

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'parent_typography',
			'selector' => $parent,
		] );

		$this->start_controls_tabs( 'parent_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $parent ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $parent . ':hover, ' . $parent . ':focus-visible' ],
		] as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;
			$this->start_controls_tab( 'parent_tab_' . $state, [ 'label' => $label ] );
			foreach ( [
				'color' => [ esc_html__( 'رنگ متن', 'tekto-core' ), 'color' ],
				'bg'    => [ esc_html__( 'پس‌زمینه', 'tekto-core' ), 'background-color' ],
				'edge'  => [ esc_html__( 'رنگ حاشیه', 'tekto-core' ), 'border-color' ],
			] as $prop => [ $prop_label, $css ] ) {
				$this->add_control( 'parent_' . $prop . $suffix, [
					'label'     => $prop_label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $selector => $css . ': {{VALUE}};' ],
				] );
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_control( 'parent_underline', [
			'label'     => esc_html__( 'زیرخط', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'selectors' => [ $parent => 'text-decoration: underline; text-underline-offset: .3em;' ],
			'separator' => 'before',
		] );

		$this->end_controls_section();
	}

	/* ---------------- خانه ---------------- */

	private function register_home_style(): void {
		$this->start_controls_section( 'section_style_home', [
			'label'     => esc_html__( 'خانه', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_home' => 'yes' ],
		] );

		$home = '{{WRAPPER}} .tk-bc__item.is-home > .tk-bc__link, {{WRAPPER}} .tk-bc__item.is-home > .tk-bc__text';

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'home_typography',
			'selector' => $home,
		] );

		$this->add_control( 'home_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $home => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'home_color_hover', [
			'label'     => esc_html__( 'رنگ هاور', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-bc__item.is-home > .tk-bc__link:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'home_icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 64 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-home-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'home_icon_type!' => 'none' ],
		] );

		$this->add_responsive_control( 'home_icon_gap', [
			'label'      => esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-home-gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'home_icon_type!' => 'none' ],
		] );

		$this->add_control( 'home_icon_color', [
			'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-bc__home-icon' => 'color: {{VALUE}};' ],
			'condition' => [ 'home_icon_type!' => 'none' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- جداکننده ---------------- */

	private function register_sep_style(): void {
		$this->start_controls_section( 'section_style_sep', [
			'label' => esc_html__( 'جداکننده', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'sep_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-sep-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'sep_line_width', [
			'label'      => esc_html__( 'ضخامت خط', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 8 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-sep-w: {{SIZE}}px;' ],
			'condition'  => [ 'sep_type' => 'line' ],
		] );

		$this->add_responsive_control( 'sep_line_height', [
			'label'      => esc_html__( 'ارتفاع خط', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-sep-h: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'sep_type' => 'line' ],
		] );

		$this->add_responsive_control( 'sep_line_rotate', [
			'label'      => esc_html__( 'کج شدن خط', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'deg' ],
			'range'      => [ 'deg' => [ 'min' => -45, 'max' => 45 ] ],
			'description' => esc_html__( 'مثلاً ۲۰ درجه برای جداکنندهٔ «/» گرافیکی.', 'tekto-core' ),
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-sep-rotate: {{SIZE}}deg;' ],
			'condition'  => [ 'sep_type' => 'line' ],
		] );

		$this->add_responsive_control( 'sep_size', [
			'label'      => esc_html__( 'اندازه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 48 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => '--tk-bc-sep-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'sep_type!' => 'line' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- دکمهٔ «…» ---------------- */

	private function register_more_style(): void {
		$this->start_controls_section( 'section_style_more', [
			'label' => esc_html__( 'دکمهٔ «…» و بازگشت', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'more_color', [
			'label'     => esc_html__( 'رنگ «…»', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-bc__more-btn' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'more_bg', [
			'label'     => esc_html__( 'پس‌زمینهٔ «…»', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-bc__more-btn' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'more_bg_hover', [
			'label'     => esc_html__( 'پس‌زمینهٔ هاور «…»', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-bc__more-btn:hover, {{WRAPPER}} .tk-bc__more-btn:focus-visible' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'more_radius', [
			'label'      => esc_html__( 'گردی «…»', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc__more-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'back_color', [
			'label'     => esc_html__( 'رنگ فلش بازگشت', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .tk-bc__back' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'back_size', [
			'label'      => esc_html__( 'اندازهٔ فلش بازگشت', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc__back' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- باکس ---------------- */

	private function register_box_style(): void {
		$this->start_controls_section( 'section_style_box', [
			'label' => esc_html__( 'باکس', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => 'box_bg',
			'types'    => [ 'classic', 'gradient' ],
			'exclude'  => [ 'image' ],
			'selector' => '{{WRAPPER}} .tk-bc',
		] );

		$this->add_responsive_control( 'box_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'box_border',
			'selector' => '{{WRAPPER}} .tk-bc',
		] );

		$this->add_responsive_control( 'box_radius', [
			'label'      => esc_html__( 'گردی گوشه‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-bc' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .tk-bc',
		] );

		$this->end_controls_section();
	}
}
