<?php
namespace Tekto_Core\Widgets\Button;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/button.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_layout_style();
		$this->register_button_style();
		$this->register_icon_style();
		$this->register_cart_style();
	}

	/* ---------------- چیدمان ---------------- */

	private function register_layout_style(): void {
		$this->start_controls_section( 'section_style_layout', [
			'label' => esc_html__( 'چیدمان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'align', [
			'label'                => esc_html__( 'جای دکمه', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'   => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'end'     => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'stretch' => [ 'title' => esc_html__( 'تمام‌عرض', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors_dictionary' => [
				'start'   => '--tk-button-justify: flex-start; --tk-button-width: auto;',
				'center'  => '--tk-button-justify: center; --tk-button-width: auto;',
				'end'     => '--tk-button-justify: flex-end; --tk-button-width: auto;',
				'stretch' => '--tk-button-justify: stretch; --tk-button-width: 100%;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-button-wrap' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'content_justify', [
			'label'       => esc_html__( 'تراز محتوای دکمه', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( 'وقتی دکمه از محتوایش پهن‌تر است (تمام‌عرض یا عرض دستی).', 'tekto-core' ),
			'options'     => [
				'flex-start'    => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-start-h' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-center-h' ],
				'flex-end'      => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-end-h' ],
				'space-between' => [ 'title' => esc_html__( 'دو طرف', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-between-h' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-button' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'width', [
			'label'      => esc_html__( 'عرض', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'vw' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 800 ], '%' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-button' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'min_height', [
			'label'      => esc_html__( 'حداقل ارتفاع', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-button' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'icon_gap', [
			'label'      => esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-button' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- دکمه ---------------- */

	private function register_button_style(): void {
		$this->start_controls_section( 'section_style_button', [
			'label' => esc_html__( 'دکمه', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'typography',
			'selector' => '{{WRAPPER}} .tk-button',
		] );

		$this->add_group_control( Group_Control_Text_Shadow::get_type(), [
			'name'     => 'text_shadow',
			'selector' => '{{WRAPPER}} .tk-button',
		] );

		$this->start_controls_tabs( 'button_tabs' );

		$states = [
			'normal'   => [ esc_html__( 'عادی', 'tekto-core' ), '{{WRAPPER}} .tk-button' ],
			'hover'    => [ esc_html__( 'هاور', 'tekto-core' ), '{{WRAPPER}} .tk-button:hover, {{WRAPPER}} .tk-button:focus-visible' ],
			'disabled' => [ esc_html__( 'غیرفعال', 'tekto-core' ), '{{WRAPPER}} .tk-button.is-disabled' ],
		];

		foreach ( $states as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;

			$this->start_controls_tab( 'button_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'text_color' . $suffix, [
				'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			] );

			$this->add_group_control( Group_Control_Background::get_type(), [
				'name'           => 'background' . $suffix,
				'types'          => [ 'classic', 'gradient' ],
				'exclude'        => [ 'image' ],
				'selector'       => $selector,
				'fields_options' => [ 'background' => [ 'label' => esc_html__( 'پس‌زمینه', 'tekto-core' ) ] ],
			] );

			if ( 'normal' !== $state ) {
				$this->add_control( 'border_color' . $suffix, [
					'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
				] );
			}

			$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
				'name'     => 'shadow' . $suffix,
				'selector' => $selector,
			] );

			if ( 'hover' === $state ) {
				$this->add_responsive_control( 'hover_lift', [
					'label'      => esc_html__( 'جابه‌جایی عمودی', 'tekto-core' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px' ],
					'range'      => [ 'px' => [ 'min' => -20, 'max' => 20 ] ],
					'selectors'  => [ $selector => 'transform: translateY({{SIZE}}{{UNIT}});' ],
				] );

				$this->add_control( 'transition', [
					'label'      => esc_html__( 'مدت انتقال (ثانیه)', 'tekto-core' ),
					'type'       => Controls_Manager::SLIDER,
					'range'      => [ 'px' => [ 'min' => 0, 'max' => 2, 'step' => 0.05 ] ],
					'selectors'  => [ '{{WRAPPER}} .tk-button, {{WRAPPER}} .tk-button__icon' => 'transition-duration: {{SIZE}}s;' ],
				] );
			}

			if ( 'disabled' === $state ) {
				$this->add_control( 'disabled_opacity', [
					'label'     => esc_html__( 'شفافیت', 'tekto-core' ),
					'type'      => Controls_Manager::SLIDER,
					'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
					'selectors' => [ $selector => 'opacity: {{SIZE}};' ],
				] );
			}

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'border',
			'selector'  => '{{WRAPPER}} .tk-button',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'radius', [
			'label'      => esc_html__( 'گردی گوشه', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- آیکون ---------------- */

	private function register_icon_style(): void {
		$this->start_controls_section( 'section_style_icon', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'icon_type!' => 'none' ],
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => esc_html__( 'اندازه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-button__icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'icon_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVG', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'برای آیکون چندرنگ. خاموش = رنگ آیکون از تنظیمات زیر می‌آید، حتی اگر SVG رنگ خودش را داشته باشد.', 'tekto-core' ),
		] );

		$this->add_control( 'icon_stroke', [
			'label'       => esc_html__( 'ضخامت خط آیکون', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.5, 'max' => 4, 'step' => 0.25 ] ],
			'description' => esc_html__( 'برای آیکون‌های خطی مثل آیکون طرح.', 'tekto-core' ),
			// روی خودِ pathها هم، چون SVGهای آپلودی stroke-width را آنجا می‌گذارند
			'selectors'   => [ '{{WRAPPER}} .tk-button__icon svg, {{WRAPPER}} .tk-button__icon svg [stroke-width]' => 'stroke-width: {{SIZE}};' ],
		] );

		$this->start_controls_tabs( 'icon_tabs' );

		$this->start_controls_tab( 'icon_tab_normal', [ 'label' => esc_html__( 'عادی', 'tekto-core' ) ] );
		$this->add_control( 'icon_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-button__icon' => 'color: {{VALUE}};' ],
			'condition' => [ 'icon_original_colors!' => 'yes' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'icon_tab_hover', [ 'label' => esc_html__( 'هاور', 'tekto-core' ) ] );
		$this->add_control( 'icon_color_hover', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-button:hover .tk-button__icon, {{WRAPPER}} .tk-button:focus-visible .tk-button__icon' => 'color: {{VALUE}};' ],
			'condition' => [ 'icon_original_colors!' => 'yes' ],
		] );
		$this->add_control( 'icon_hover_shift', [
			'label'      => esc_html__( 'جابه‌جایی افقی', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -20, 'max' => 20 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-button:hover .tk-button__icon' => 'translate: {{SIZE}}{{UNIT}} 0;' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control( 'icon_rotate', [
			'label'      => esc_html__( 'چرخش', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'deg' ],
			'range'      => [ 'deg' => [ 'min' => -180, 'max' => 180 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .tk-button__icon' => 'rotate: {{SIZE}}deg;' ],
		] );

		$this->add_control( 'icon_flip_rtl', [
			'label'        => esc_html__( 'قرینه در راست‌به‌چپ', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'description'  => esc_html__( 'برای آیکون‌های جهت‌دار مثل فلش.', 'tekto-core' ),
			'prefix_class' => 'tk-button-flip-rtl-',
		] );

		$this->end_controls_section();
	}

	/* ---------------- افزودن به سبد ---------------- */

	private function register_cart_style(): void {
		$this->start_controls_section( 'section_style_cart', [
			'label'     => esc_html__( 'وضعیت افزودن به سبد', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'action' => 'add_to_cart' ],
		] );

		$this->add_control( 'loading_opacity', [
			'label'     => esc_html__( 'شفافیت هنگام افزودن', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'selectors' => [ '{{WRAPPER}} .tk-button.loading' => 'opacity: {{SIZE}};' ],
		] );

		$this->add_control( 'added_text_color', [
			'label'     => esc_html__( 'رنگ متن پس از افزودن', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-button.added' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'added_background', [
			'label'     => esc_html__( 'پس‌زمینه پس از افزودن', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-button.added' => 'background: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}
}
