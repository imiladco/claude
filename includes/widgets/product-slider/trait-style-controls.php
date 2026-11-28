<?php
namespace Tekto_Core\Widgets\Product_Slider;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب استایل. ظاهر کارت داخل قالب Listing است؛ اینجا فقط
 * اسلایدر و فلش‌ها. پیش‌فرض‌های طرح در assets/css/widgets/product-slider.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_slider_style();
		$this->register_arrows_position_style();
		$this->register_arrows_style();
	}

	private function register_slider_style(): void {
		$this->start_controls_section( 'section_style_slider', [
			'label' => esc_html__( 'اسلایدر', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'bleed_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'سایه و بالا آمدن کارت هنگام هاور (داخل قالب Listing) بیرون از کادر اسلایدر می‌افتد و بریده می‌شود. این فضا آن را نشان می‌دهد، بی‌آنکه چیدمان صفحه جابه‌جا شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_responsive_control( 'bleed_y', [
			'label'      => esc_html__( 'فضای سایه — بالا و پایین', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-bleed-y: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'bleed_x', [
			'label'      => esc_html__( 'فضای سایه — دو طرف', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-bleed-x: {{SIZE}}px;' ],
		] );

		$this->add_control( 'equal_height', [
			'label'        => esc_html__( 'هم‌ارتفاع کردن کارت‌ها', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'tk-ps-equal-',
		] );

		$this->end_controls_section();
	}

	private function register_arrows_position_style(): void {
		$this->start_controls_section( 'section_style_arrows_position', [
			'label' => esc_html__( 'جای فلش‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'arrows_justify', [
			'label'     => esc_html__( 'افقی', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'space-between' => [ 'title' => esc_html__( 'دو طرف (طبق طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'flex-start'    => [ 'title' => esc_html__( 'کنار هم — راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'        => [ 'title' => esc_html__( 'کنار هم — وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'      => [ 'title' => esc_html__( 'کنار هم — چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-ps__nav' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'arrows_align', [
			'label'     => esc_html__( 'عمودی', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'بالا', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-v-align-middle' ],
				'flex-end'   => [ 'title' => esc_html__( 'پایین', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-ps__nav' => 'align-items: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'arrows_offset_x', [
			'label'       => esc_html__( 'فاصله از لبه', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => -120, 'max' => 120 ] ],
			'description' => esc_html__( 'منفی = بیرون از اسلایدر. در طرح، نصف فلش بیرون است.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-arrows-x: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrows_offset_y', [
			'label'       => esc_html__( 'جابه‌جایی عمودی', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => -200, 'max' => 200 ] ],
			'description' => esc_html__( 'مثلاً برای وسط تصویر کارت به‌جای وسط کل کارت، یا بالای اسلایدر کنار عنوان بخش (منفی).', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-arrows-y: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrows_gap', [
			'label'      => esc_html__( 'فاصلهٔ دو فلش', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps__nav' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'arrows_justify!' => 'space-between' ],
		] );

		$this->end_controls_section();
	}

	private function register_arrows_style(): void {
		$this->start_controls_section( 'section_style_arrows', [
			'label' => esc_html__( 'ظاهر فلش‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'arrow_size', [
			'label'      => esc_html__( 'اندازهٔ دکمه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps__arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrow_icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps__arrow' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'arrow_tabs' );

		$states = [
			'normal'   => [ esc_html__( 'عادی', 'tekto-core' ), '{{WRAPPER}} .tk-ps__arrow' ],
			'hover'    => [ esc_html__( 'هاور', 'tekto-core' ), '{{WRAPPER}} .tk-ps__arrow:hover, {{WRAPPER}} .tk-ps__arrow:focus-visible' ],
			'disabled' => [ esc_html__( 'ته اسلایدر', 'tekto-core' ), '{{WRAPPER}} .tk-ps__arrow.is-disabled' ],
		];

		foreach ( $states as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;

			$this->start_controls_tab( 'arrow_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'arrow_bg' . $suffix, [
				'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			] );

			$this->add_control( 'arrow_color' . $suffix, [
				'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
				'condition' => [ 'arrows_original_colors!' => 'yes' ],
			] );

			$this->add_control( 'arrow_edge_color' . $suffix, [
				'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
			] );

			if ( 'disabled' === $state ) {
				$this->add_control( 'arrow_disabled_opacity', [
					'label'     => esc_html__( 'شفافیت', 'tekto-core' ),
					'type'      => Controls_Manager::SLIDER,
					'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
					'selectors' => [ $selector => 'opacity: {{SIZE}};' ],
				] );
			} else {
				$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
					'name'     => 'arrow_shadow' . $suffix,
					'selector' => $selector,
				] );
			}

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'arrow_border',
			'selector'  => '{{WRAPPER}} .tk-ps__arrow',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'arrow_radius', [
			'label'      => esc_html__( 'گردی گوشه', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps__arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'arrows_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVG', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای آیکون چندرنگ آپلودی.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}
}
