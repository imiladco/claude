<?php
namespace Tekto_Core\Widgets\Section_Header;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های استایل: بخش‌های مشترک سربرگ + تب‌ها.
 */
trait Tabs_Style_Controls {

	private function register_style_controls(): void {
		$this->register_head_style( true );
		$this->register_text_style( true );
		$this->register_link_style();
		$this->register_tabs_style();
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

			// عادی و فعال از متغیر می‌خوانند تا انیمیشن «جوهر» هم همین رنگ‌ها را بگیرد
			$color_selectors = [
				'normal' => [ '{{WRAPPER}} .tk-sh__options' => '--tk-sh-idle: {{VALUE}};' ],
				'hover'  => [ $selector => 'color: {{VALUE}};' ],
				'active' => [ '{{WRAPPER}} .tk-sh__options' => '--tk-sh-active: {{VALUE}};' ],
			];

			$this->add_control( 'tab_color' . $suffix, [
				'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => $color_selectors[ $state ],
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
					'selectors' => [ '{{WRAPPER}} .tk-sh' => '--tk-sh-indicator: {{VALUE}};' ],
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
}
