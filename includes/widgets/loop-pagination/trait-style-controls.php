<?php
namespace Tekto_Core\Widgets\Loop_Pagination;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/loop-pagination.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->start_controls_section( 'section_style_layout', [
			'label' => esc_html__( 'چیدمان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'align', [
			'label'     => esc_html__( 'جا', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start'    => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'      => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'space-between' => [ 'title' => esc_html__( 'قبلی و بعدی در دو سر', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-pg' => '--tk-pg-justify: {{VALUE}};' ],
		] );

		$sliders = [
			'gap'       => [ esc_html__( 'فاصلهٔ دکمه‌ها', 'tekto-core' ), '--tk-pg-gap', 0, 40 ],
			'size'      => [ esc_html__( 'اندازهٔ دکمه (ارتفاع و حداقل عرض)', 'tekto-core' ), '--tk-pg-size', 24, 80 ],
			'pad'       => [ esc_html__( 'فاصلهٔ داخلی افقی قبلی/بعدی', 'tekto-core' ), '--tk-pg-pad', 0, 40 ],
			'radius'    => [ esc_html__( 'گردی', 'tekto-core' ), '--tk-pg-radius', 0, 40 ],
			'edge_w'    => [ esc_html__( 'ضخامت حاشیه', 'tekto-core' ), '--tk-pg-edge-w', 0, 6 ],
			'icon_size' => [ esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), '--tk-pg-icon', 8, 40 ],
			'icon_gap'  => [ esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ), '--tk-pg-icon-gap', 0, 30 ],
		];

		foreach ( $sliders as $key => [ $label, $var, $min, $max ] ) {
			$this->add_responsive_control( $key, [
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => $min, 'max' => $max ] ],
				'selectors'  => [ '{{WRAPPER}} .tk-pg' => $var . ': {{SIZE}}px;' ],
			] );
		}

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_items', [
			'label' => esc_html__( 'دکمه‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'item_typography',
			'selector' => '{{WRAPPER}} .tk-pg__item, {{WRAPPER}} .tk-pg__counter',
		] );

		$this->start_controls_tabs( 'item_states' );

		$states = [
			'normal'   => esc_html__( 'عادی', 'tekto-core' ),
			'hover'    => esc_html__( 'هاور', 'tekto-core' ),
			'current'  => esc_html__( 'فعلی', 'tekto-core' ),
			'disabled' => esc_html__( 'غیرفعال', 'tekto-core' ),
		];

		foreach ( $states as $state => $label ) {
			$this->start_controls_tab( 'item_state_' . $state, [ 'label' => $label ] );

			foreach ( [ 'color' => esc_html__( 'رنگ متن', 'tekto-core' ), 'bg' => esc_html__( 'پس‌زمینه', 'tekto-core' ), 'edge' => esc_html__( 'رنگ حاشیه', 'tekto-core' ) ] as $prop => $prop_label ) {
				$this->add_control( 'item_' . $prop . '_' . $state, [
					'label'     => $prop_label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .tk-pg' => '--tk-pg-' . $prop . '-' . $state . ': {{VALUE}};' ],
				] );
			}

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'      => 'item_shadow',
			'selector'  => '{{WRAPPER}} .tk-pg__item:not(.tk-pg__dots)',
			'separator' => 'before',
		] );

		$this->add_control( 'dots_plain', [
			'label'     => esc_html__( '«…» بدون قاب', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'selectors' => [ '{{WRAPPER}} .tk-pg' => '--tk-pg-dots-edge: transparent; --tk-pg-dots-bg: transparent;' ],
		] );

		$this->end_controls_section();
	}
}
