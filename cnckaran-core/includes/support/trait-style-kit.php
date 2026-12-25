<?php
namespace Cnckaran_Core\Support;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * میان‌بُر کنترل‌های تکراری تب استایل، تا همهٔ ویجت‌ها کنترل‌های یک‌شکل
 * داشته باشند. هیچ پیش‌فرضی اینجا نیست؛ پیش‌فرض‌های طرح در CSS هستند.
 */
trait Style_Kit {

	private function style_section( string $id, string $label, array $condition = [] ): void {
		$this->start_controls_section( $id, [
			'label'     => $label,
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => $condition,
		] );
	}

	private function kit_heading( string $id, string $label, array $condition = [] ): void {
		$this->add_control( $id, [
			'label'     => $label,
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => $condition,
		] );
	}

	private function kit_typography( string $name, string $selector, array $condition = [] ): void {
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => $name,
			'selector'  => $selector,
			'condition' => $condition,
		] );
	}

	/** @param string|array<string,string> $selectors رشته = انتخابگر، با $css؛ آرایه = همان selectors المنتور */
	private function kit_color( string $name, string $label, $selectors, string $css = 'color: {{VALUE}};', array $condition = [] ): void {
		$this->add_control( $name, [
			'label'     => $label,
			'type'      => Controls_Manager::COLOR,
			'selectors' => is_array( $selectors ) ? $selectors : [ $selectors => $css ],
			'condition' => $condition,
		] );
	}

	private function kit_size( string $name, string $label, string $selector, string $css, array $range = [ 0, 100 ], array $extra = [] ): void {
		$this->add_responsive_control( $name, $extra + [
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', '%' ],
			'range'      => [ 'px' => [ 'min' => $range[0], 'max' => $range[1], 'step' => $range[2] ?? 1 ] ],
			'selectors'  => [ $selector => $css ],
		] );
	}

	/** عدد بی‌واحد (شفافیت، بزرگ‌نمایی، ثانیه…) */
	private function kit_number( string $name, string $label, string $selector, string $css, array $range, array $condition = [] ): void {
		$this->add_control( $name, [
			'label'     => $label,
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => $range[0], 'max' => $range[1], 'step' => $range[2] ?? 1 ] ],
			'selectors' => [ $selector => $css ],
			'condition' => $condition,
		] );
	}

	private function kit_padding( string $name, string $label, string $selector, string $property = 'padding', array $condition = [] ): void {
		$this->add_responsive_control( $name, [
			'label'      => $label,
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ $selector => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			'condition'  => $condition,
		] );
	}

	private function kit_radius( string $name, string $selector, array $condition = [] ): void {
		$this->kit_padding( $name, esc_html__( 'گردی گوشه', 'cnckaran-core' ), $selector, 'border-radius', $condition );
	}

	private function kit_border( string $name, string $selector ): void {
		$this->add_group_control( Group_Control_Border::get_type(), [ 'name' => $name, 'selector' => $selector ] );
	}

	private function kit_shadow( string $name, string $selector ): void {
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => $name, 'selector' => $selector ] );
	}

	private function kit_background( string $name, string $selector ): void {
		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => $name,
			'types'    => [ 'classic', 'gradient' ],
			'exclude'  => [ 'image' ],
			'selector' => $selector,
		] );
	}

	/**
	 * زبانه‌های حالت (عادی/هاور/…).
	 *
	 * @param array<string,array{0:string,1:callable}> $states پسوند => [برچسب، سازندهٔ کنترل‌ها(پسوند)]
	 */
	private function kit_states( string $id, array $states ): void {
		$this->start_controls_tabs( $id );
		foreach ( $states as $key => [ $label, $build ] ) {
			$this->start_controls_tab( $id . '_' . $key, [ 'label' => $label ] );
			$build( 'normal' === $key ? '' : '_' . $key );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
	}
}
