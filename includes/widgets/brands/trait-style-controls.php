<?php
namespace Tekto_Core\Widgets\Brands;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/brands.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_head_style();
		$this->register_arrows_style();
		$this->register_items_style();
		$this->register_fade_style();
	}

	private function register_head_style(): void {
		$this->start_controls_section( 'section_style_head', [
			'label' => esc_html__( 'عنوان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'head_gap', [
			'label'      => esc_html__( 'فاصلهٔ عنوان تا برندها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .tk-brands__title',
		] );

		$this->add_control( 'title_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-brands__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .tk-brands__icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'icon_type!' => 'none' ],
		] );

		$this->add_control( 'icon_color', [
			'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-brands__icon' => 'color: {{VALUE}};' ],
			'condition' => [ 'icon_type!' => 'none', 'icons_original_colors!' => 'yes' ],
		] );

		$this->add_responsive_control( 'icon_gap', [
			'label'      => esc_html__( 'آیکون ↔ عنوان', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__heading' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'icon_type!' => 'none' ],
		] );

		$this->add_control( 'icons_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVGها', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای آیکون چندرنگ آپلودی.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	private function register_arrows_style(): void {
		$this->start_controls_section( 'section_style_arrows', [
			'label'     => esc_html__( 'فلش‌ها', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_arrows' => 'yes' ],
		] );

		$this->add_responsive_control( 'arrows_display', [
			'label'                => esc_html__( 'نمایش', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'show',
			'toggle'               => false,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [ 'show' => 'flex', 'hide' => 'none' ],
			'selectors'            => [ '{{WRAPPER}} .tk-brands__nav' => 'display: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'arrow_size', [
			'label'      => esc_html__( 'اندازهٔ دکمه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrow_icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__arrow' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrows_gap', [
			'label'      => esc_html__( 'فاصلهٔ دو فلش', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__nav' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'arrow_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '{{WRAPPER}} .tk-brands__arrow' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), '{{WRAPPER}} .tk-brands__arrow:hover, {{WRAPPER}} .tk-brands__arrow:focus-visible' ],
		] as $state => [ $label, $selector ] ) {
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
				'condition' => [ 'icons_original_colors!' => 'yes' ],
			] );

			$this->add_control( 'arrow_edge_color' . $suffix, [
				'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
			] );

			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'arrow_border',
			'selector'  => '{{WRAPPER}} .tk-brands__arrow',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'arrow_radius', [
			'label'      => esc_html__( 'گردی گوشه', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	private function register_items_style(): void {
		$this->start_controls_section( 'section_style_items', [
			'label' => esc_html__( 'برندها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'item_height', [
			'label'      => esc_html__( 'ارتفاع کادر', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 30, 'max' => 240 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__item' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_width', [
			'label'       => esc_html__( 'عرض کادر', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => 40, 'max' => 400 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
			'description' => esc_html__( 'خالی = تمام عرض هر اسلاید (بیشتر از عرض اسلاید نمی‌شود؛ برای کادر پهن‌تر «تعداد در نما» را کم کنید). لوگو کل فضای کادر منهای فاصلهٔ داخلی را با حفظ نسبت پر می‌کند.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-brands__item' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'logo_max_height', [
			'label'      => esc_html__( 'حداکثر ارتفاع لوگو', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 200 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__logo' => 'max-height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'logo_max_width', [
			'label'      => esc_html__( 'حداکثر عرض لوگو', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 10, 'max' => 100 ], 'px' => [ 'min' => 20, 'max' => 400 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__logo' => 'max-width: {{SIZE}}{{UNIT}};' ],
			'description' => esc_html__( 'اختیاری؛ خالی = لوگو تا لبهٔ فاصلهٔ داخلی کادر.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'item_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_radius', [
			'label'      => esc_html__( 'گردی گوشه', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .tk-brands__item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'transition', [
			'label'     => esc_html__( 'مدت انتقال (ثانیه)', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 2, 'step' => 0.05 ] ],
			'selectors' => [ '{{WRAPPER}} .tk-brands__item, {{WRAPPER}} .tk-brands__logo' => 'transition-duration: {{SIZE}}s;' ],
		] );

		$this->start_controls_tabs( 'item_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '{{WRAPPER}} .tk-brands__item' ],
			'active' => [ esc_html__( 'پررنگ (وسط / هاور)', 'tekto-core' ), '{{WRAPPER}} .tk-brands__slide.swiper-slide-active .tk-brands__item, {{WRAPPER}} .tk-brands__item:hover, {{WRAPPER}} .tk-brands__item:focus-visible' ],
		] as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;
			$this->start_controls_tab( 'item_tab_' . $state, [ 'label' => $label ] );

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

			$this->add_control( 'logo_grayscale' . $suffix, [
				'label'      => esc_html__( 'سیاه‌وسفید (٪)', 'tekto-core' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
				'selectors'  => [ $selector => '--tk-brands-gray: {{SIZE}}%;' ],
			] );

			$this->add_control( 'logo_opacity' . $suffix, [
				'label'     => esc_html__( 'شفافیت لوگو', 'tekto-core' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
				'selectors' => [ $selector => '--tk-brands-opacity: {{SIZE}};' ],
			] );

			$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
				'name'     => 'item_shadow' . $suffix,
				'selector' => $selector,
			] );

			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'item_border',
			'selector'  => '{{WRAPPER}} .tk-brands__item',
			'separator' => 'before',
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'name_typography',
			'label'    => esc_html__( 'نام (برند بدون لوگو)', 'tekto-core' ),
			'selector' => '{{WRAPPER}} .tk-brands__name',
		] );

		$this->end_controls_section();
	}

	private function register_fade_style(): void {
		$this->start_controls_section( 'section_style_fade', [
			'label' => esc_html__( 'محو لبه‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'fade_width', [
			'label'       => esc_html__( 'پهنای محو', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 300 ], '%' => [ 'min' => 0, 'max' => 40 ] ],
			'description' => esc_html__( 'برندهای دو لبه کم‌کم محو می‌شوند. صفر = بدون محو.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-brands' => '--tk-brands-fade: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}
}
