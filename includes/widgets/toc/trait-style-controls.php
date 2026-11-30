<?php
namespace Tekto_Core\Widgets\Toc;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/toc.css.
 */
trait Style_Controls {

	private function var_color( string $id, string $label, string $var ): void {
		$this->add_control( $id, [
			'label'     => $label,
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-toc' => $var . ': {{VALUE}};' ],
		] );
	}

	private function var_size( string $id, string $label, string $var, int $min, int $max ): void {
		$this->add_responsive_control( $id, [
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => $min, 'max' => $max ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-toc' => $var . ': {{SIZE}}px;' ],
		] );
	}

	private function register_style_controls(): void {
		$this->start_controls_section( 'section_style_box', [
			'label' => esc_html__( 'باکس', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->var_color( 'box_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), '--tk-toc-bg' );
		$this->var_color( 'box_edge', esc_html__( 'رنگ حاشیه', 'tekto-core' ), '--tk-toc-edge' );
		$this->var_color( 'box_edge_open', esc_html__( 'رنگ حاشیه (باز)', 'tekto-core' ), '--tk-toc-edge-open' );
		$this->var_size( 'box_edge_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), '--tk-toc-edge-w', 0, 6 );
		$this->var_size( 'box_radius', esc_html__( 'گردی', 'tekto-core' ), '--tk-toc-radius', 0, 40 );
		$this->var_size( 'box_pad_x', esc_html__( 'فاصلهٔ داخلی افقی', 'tekto-core' ), '--tk-toc-pad-x', 0, 60 );
		$this->var_size( 'box_pad_y', esc_html__( 'فاصلهٔ داخلی عمودی', 'tekto-core' ), '--tk-toc-pad-y', 0, 60 );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .tk-toc',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_head', [
			'label' => esc_html__( 'سربرگ', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .tk-toc__title',
		] );
		$this->var_color( 'title_color', esc_html__( 'رنگ عنوان', 'tekto-core' ), '--tk-toc-title' );
		$this->var_color( 'icon_color', esc_html__( 'رنگ آیکون و فلش', 'tekto-core' ), '--tk-toc-icon' );
		$this->var_size( 'icon_size', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), '--tk-toc-icon-size', 10, 48 );
		$this->var_size( 'icon_gap', esc_html__( 'فاصلهٔ آیکون و عنوان', 'tekto-core' ), '--tk-toc-icon-gap', 0, 30 );
		$this->var_size( 'head_gap', esc_html__( 'فاصلهٔ سربرگ تا فهرست', 'tekto-core' ), '--tk-toc-head-gap', 0, 60 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_items', [
			'label' => esc_html__( 'آیتم‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'item_typography',
			'selector' => '{{WRAPPER}} .tk-toc__link',
		] );
		$this->var_color( 'item_color', esc_html__( 'رنگ', 'tekto-core' ), '--tk-toc-item' );
		$this->var_color( 'item_hover', esc_html__( 'رنگ هاور', 'tekto-core' ), '--tk-toc-item-hover' );
		$this->var_color( 'item_active', esc_html__( 'رنگ بخش فعلی', 'tekto-core' ), '--tk-toc-active' );
		$this->var_color( 'dot_color', esc_html__( 'رنگ نقطهٔ بخش فعلی', 'tekto-core' ), '--tk-toc-dot' );
		$this->var_size( 'dot_size', esc_html__( 'اندازهٔ نقطه', 'tekto-core' ), '--tk-toc-dot-size', 0, 16 );
		$this->var_color( 'num_color', esc_html__( 'رنگ شماره', 'tekto-core' ), '--tk-toc-num' );
		$this->var_size( 'item_gap', esc_html__( 'فاصلهٔ آیتم‌ها', 'tekto-core' ), '--tk-toc-gap', 0, 40 );
		$this->var_size( 'sub_indent', esc_html__( 'تورفتگی زیرسطح‌ها', 'tekto-core' ), '--tk-toc-indent', 0, 60 );
		$this->var_size( 'list_max', esc_html__( 'حداکثر ارتفاع فهرست (اسکرول)', 'tekto-core' ), '--tk-toc-max', 120, 900 );
		$this->end_controls_section();
	}
}
