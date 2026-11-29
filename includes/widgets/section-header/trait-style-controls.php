<?php
namespace Tekto_Core\Widgets\Section_Header;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/section-header.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_head_style();
		$this->register_text_style();
		$this->register_link_style();
		$this->register_tabs_style();
	}

	private function register_head_style(): void {
		$this->start_controls_section( 'section_style_head', [
			'label' => esc_html__( 'چیدمان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'rows_gap', [
			'label'      => esc_html__( 'فاصلهٔ سطر عنوان و تب‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'heading_gap', [
			'label'      => esc_html__( 'فاصلهٔ آیکون، عنوان و توضیح', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__heading' => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'desc_display', [
			'label'                => esc_html__( 'توضیح', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'show',
			'mobile_default'       => 'hide',
			'toggle'               => false,
			'options'              => [
				'show'  => [ 'title' => esc_html__( 'کنار عنوان', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'below' => [ 'title' => esc_html__( 'زیر عنوان', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
				'hide'  => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show'  => '--tk-sh-desc: block; --tk-sh-desc-basis: auto; --tk-sh-divider: block;',
				'below' => '--tk-sh-desc: block; --tk-sh-desc-basis: 100%; --tk-sh-divider: none;',
				'hide'  => '--tk-sh-desc: none; --tk-sh-desc-basis: auto; --tk-sh-divider: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-sh' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ پیش‌فرض موبایل پنهان.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'link_variant', [
			'label'                => esc_html__( 'متن لینک', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'full',
			'mobile_default'       => 'short',
			'toggle'               => false,
			'options'              => [
				'full'  => [ 'title' => esc_html__( 'متن کامل', 'tekto-core' ), 'icon' => 'eicon-text' ],
				'short' => [ 'title' => esc_html__( 'متن کوتاه', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
			],
			'selectors_dictionary' => [
				'full'  => '--tk-sh-link-full: inline; --tk-sh-link-short: none;',
				'short' => '--tk-sh-link-full: none; --tk-sh-link-short: inline;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-sh' => '{{VALUE}}' ],
			'condition'            => [ 'show_link' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	private function register_text_style(): void {
		$this->start_controls_section( 'section_style_text', [
			'label' => esc_html__( 'عنوان و توضیح', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_text_style( 'title', '{{WRAPPER}} .tk-sh__title' );

		$this->add_control( 'heading_desc_style', [
			'label'     => esc_html__( 'توضیح', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_text_style( 'desc', '{{WRAPPER}} .tk-sh__desc' );

		$this->add_control( 'divider_color', [
			'label'     => esc_html__( 'رنگ خط جداکننده', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .tk-sh__divider' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'divider_height', [
			'label'      => esc_html__( 'ارتفاع خط', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__divider' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_icon_style', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'icon_type!' => 'none' ],
		] );

		$this->add_icon_style( 'icon', '{{WRAPPER}} .tk-sh__icon', [ 'icon_type!' => 'none' ] );

		$this->add_control( 'icons_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVGها', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای آیکون چندرنگ آپلودی.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	private function register_link_style(): void {
		$this->start_controls_section( 'section_style_link', [
			'label'     => esc_html__( 'لینک «مشاهده همه»', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_text_style( 'link', '{{WRAPPER}} .tk-sh__link' );

		$this->add_control( 'link_color_hover', [
			'label'     => esc_html__( 'رنگ هاور', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-sh__link:hover, {{WRAPPER}} .tk-sh__link:focus-visible' => 'color: {{VALUE}};' ],
		] );

		$this->add_icon_style( 'link_icon', '{{WRAPPER}} .tk-sh__link-icon', [ 'link_icon_type!' => 'none' ] );

		$this->end_controls_section();
	}

	private function register_tabs_style(): void {
		$this->start_controls_section( 'section_style_tabs', [
			'label'     => esc_html__( 'تب‌ها', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'tab_typography',
			'selector' => '{{WRAPPER}} .tk-sh__tab',
		] );

		$this->start_controls_tabs( 'tab_states' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '{{WRAPPER}} .tk-sh__tab' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), '{{WRAPPER}} .tk-sh__tab:hover, {{WRAPPER}} .tk-sh__tab:focus-visible' ],
			'active' => [ esc_html__( 'فعال', 'tekto-core' ), '{{WRAPPER}} .tk-sh__tab.is-active' ],
		] as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;
			$this->start_controls_tab( 'tab_state_' . $state, [ 'label' => $label ] );

			$this->add_control( 'tab_color' . $suffix, [
				'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			] );

			$this->add_control( 'tab_bg' . $suffix, [
				'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			] );

			if ( 'active' === $state ) {
				$this->add_control( 'tab_indicator_color', [
					'label'     => esc_html__( 'رنگ خط زیر تب فعال', 'tekto-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .tk-sh__tab.is-active' => '--tk-sh-indicator: {{VALUE}};' ],
				] );
			}

			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_responsive_control( 'tab_indicator_width', [
			'label'      => esc_html__( 'ضخامت خط تب فعال', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 8 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .tk-sh' => '--tk-sh-indicator-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'tabs_gap', [
			'label'      => esc_html__( 'فاصلهٔ تب‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__tabs' => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'tab_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی تب', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__tab' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'tab_radius', [
			'label'      => esc_html__( 'گردی گوشهٔ تب', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__tab' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'tabs_justify', [
			'label'     => esc_html__( 'تراز تب‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-sh__tabs' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_control( 'track_color', [
			'label'     => esc_html__( 'رنگ خط زیر تب‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .tk-sh__tabs' => '--tk-sh-track: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'track_width', [
			'label'      => esc_html__( 'ضخامت خط زیر تب‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__tabs' => '--tk-sh-track-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	private function add_text_style( string $prefix, string $selector ): void {
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => $prefix . '_typography',
			'selector' => $selector,
		] );

		$this->add_control( $prefix . '_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $selector => 'color: {{VALUE}};' ],
		] );
	}

	private function add_icon_style( string $prefix, string $selector, array $condition ): void {
		$this->add_responsive_control( $prefix . '_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'selectors'  => [ $selector => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => $condition,
		] );

		$this->add_control( $prefix . '_color', [
			'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $selector => 'color: {{VALUE}};' ],
			'condition' => $condition + [ 'icons_original_colors!' => 'yes' ],
		] );
	}
}
