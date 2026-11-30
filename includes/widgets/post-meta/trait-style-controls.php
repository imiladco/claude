<?php
namespace Tekto_Core\Widgets\Post_Meta;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/post-meta.css.
 * رنگ و اندازهٔ هر آیتم جدا را با کلاس tk-pm__item--{نوع} در CSS سفارشی
 * می‌شود عوض کرد؛ این‌جا تنظیمات مشترک.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_layout_style();
		$this->register_text_style();
		$this->register_icon_style();
		$this->register_box_style();
		$this->register_badge_style();
		$this->register_sep_style();
	}

	private function register_badge_style(): void {
		$this->start_controls_section( 'section_style_badge', [
			'label' => esc_html__( 'نشان زمان مطالعه (عمودی)', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$vars = [
			'badge_width'     => [ esc_html__( 'عرض', 'tekto-core' ), '--tk-pm-badge-w', [ 'min' => 24, 'max' => 120 ] ],
			'badge_height'    => [ esc_html__( 'حداقل ارتفاع', 'tekto-core' ), '--tk-pm-badge-h', [ 'min' => 24, 'max' => 200 ] ],
			'badge_padding'   => [ esc_html__( 'فاصلهٔ داخلی بالا و پایین', 'tekto-core' ), '--tk-pm-badge-pad', [ 'min' => 0, 'max' => 40 ] ],
			'badge_gap'       => [ esc_html__( 'فاصلهٔ عدد و آیکون', 'tekto-core' ), '--tk-pm-badge-gap', [ 'min' => 0, 'max' => 40 ] ],
			'badge_radius'    => [ esc_html__( 'گردی', 'tekto-core' ), '--tk-pm-badge-r', [ 'min' => 0, 'max' => 60 ] ],
			'badge_num_size'  => [ esc_html__( 'اندازهٔ عدد', 'tekto-core' ), '--tk-pm-badge-num-size', [ 'min' => 10, 'max' => 60 ] ],
			'badge_icon_size' => [ esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), '--tk-pm-badge-icon-size', [ 'min' => 10, 'max' => 60 ] ],
		];

		foreach ( $vars as $key => [ $label, $var, $range ] ) {
			$this->add_responsive_control( $key, [
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => $range ],
				'selectors'  => [ '{{WRAPPER}} .tk-pm' => $var . ': {{SIZE}}px;' ],
			] );
		}

		$colors = [
			'badge_bg'         => [ esc_html__( 'پس‌زمینه', 'tekto-core' ), '--tk-pm-badge-bg' ],
			'badge_num_color'  => [ esc_html__( 'رنگ عدد', 'tekto-core' ), '--tk-pm-badge-num' ],
			'badge_icon_color' => [ esc_html__( 'رنگ آیکون', 'tekto-core' ), '--tk-pm-badge-icon' ],
		];

		foreach ( $colors as $key => [ $label, $var ] ) {
			$this->add_control( $key, [
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .tk-pm' => $var . ': {{VALUE}};' ],
			] );
		}

		$this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), [
			'name'     => 'badge_shadow',
			'selector' => '{{WRAPPER}} .tk-pm__item.is-badge .tk-pm__box',
		] );

		$this->end_controls_section();
	}

	private function register_layout_style(): void {
		$this->start_controls_section( 'section_style_layout', [
			'label' => esc_html__( 'چیدمان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'direction', [
			'label'                => esc_html__( 'جهت', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'row'    => [ 'title' => esc_html__( 'افقی', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
				'column' => [ 'title' => esc_html__( 'عمودی (زیر هم)', 'tekto-core' ), 'icon' => 'eicon-ellipsis-v' ],
			],
			'selectors_dictionary' => [
				'row'    => '--tk-pm-dir: row; --tk-pm-sep-display: inline-block; --tk-pm-align: center;',
				'column' => '--tk-pm-dir: column; --tk-pm-sep-display: none; --tk-pm-align: flex-start;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-pm' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'align', [
			'label'     => esc_html__( 'جای آیتم‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start'    => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'      => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'space-between' => [ 'title' => esc_html__( 'دو طرف', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-justify: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'gap', [
			'label'       => esc_html__( 'فاصله', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'description' => esc_html__( 'دو طرف جداکننده.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'      => esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-row-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	private function register_text_style(): void {
		$this->start_controls_section( 'section_style_text', [
			'label' => esc_html__( 'متن', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typography',
			'selector' => '{{WRAPPER}} .tk-pm__item.is-plain .tk-pm__box',
			'label'    => esc_html__( 'تایپوگرافی آیتم‌های ساده', 'tekto-core' ),
		] );

		$this->add_control( 'text_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-color: {{VALUE}};' ],
		] );

		$this->add_control( 'link_hover', [
			'label'     => esc_html__( 'رنگ لینک هنگام هاور', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-link-hover: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_num', [
			'label'     => esc_html__( 'عدد برجسته (زمان مطالعه، دیدگاه)', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'num_typography',
			'selector' => '{{WRAPPER}} .tk-pm__num',
		] );

		$this->add_control( 'num_color', [
			'label'     => esc_html__( 'رنگ عدد', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-num: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_date', [
			'label'     => esc_html__( 'تاریخ و ساعت', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'dt_gap', [
			'label'      => esc_html__( 'فاصلهٔ دو طرف «،»', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-dt-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'time_color', [
			'label'     => esc_html__( 'رنگ ساعت', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm__time' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_before', [
			'label'     => esc_html__( 'پیش‌متن', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'before_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm__before' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	private function register_icon_style(): void {
		$this->start_controls_section( 'section_style_icon', [
			'label' => esc_html__( 'آیکون و تصویر نویسنده', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-icon: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'icon_color', [
			'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm__icon' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'icon_gap', [
			'label'      => esc_html__( 'فاصلهٔ آیکون/تصویر تا متن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-inner-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'avatar_size', [
			'label'      => esc_html__( 'اندازهٔ تصویر نویسنده', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 96 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-avatar: {{SIZE}}px;' ],
		] );

		$this->add_control( 'avatar_radius', [
			'label'      => esc_html__( 'گردی تصویر', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm__avatar' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'avatar_border',
			'selector' => '{{WRAPPER}} .tk-pm__avatar',
		] );

		$this->end_controls_section();
	}

	private function register_box_style(): void {
		$this->start_controls_section( 'section_style_box', [
			'label' => esc_html__( 'باکس', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$box = '{{WRAPPER}} .tk-pm__item.is-boxed .tk-pm__box';

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'box_typography',
			'selector' => $box,
		] );

		$this->add_responsive_control( 'box_height', [
			'label'      => esc_html__( 'ارتفاع', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-box-h: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'box_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی افقی', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-box-pad: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'box_bg', [
			'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-box-bg: {{VALUE}};' ],
		] );

		$this->add_control( 'box_edge', [
			'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-box-edge: {{VALUE}};' ],
		] );

		$this->add_control( 'box_edge_width', [
			'label'      => esc_html__( 'ضخامت حاشیه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-box-edge-w: {{SIZE}}px;' ],
		] );

		$this->add_control( 'box_radius', [
			'label'      => esc_html__( 'گردی', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-box-r: {{SIZE}}px;' ],
		] );

		$this->end_controls_section();
	}

	private function register_sep_style(): void {
		$this->start_controls_section( 'section_style_sep', [
			'label'     => esc_html__( 'جداکننده', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'separator!' => 'none' ],
		] );

		$this->add_control( 'sep_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-sep-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'sep_width', [
			'label'      => esc_html__( 'ضخامت / اندازهٔ نقطه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 12 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-sep-w: {{SIZE}}px;' ],
			'condition'  => [ 'separator!' => 'text' ],
		] );

		$this->add_responsive_control( 'sep_height', [
			'label'      => esc_html__( 'طول خط', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pm' => '--tk-pm-sep-h: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'separator' => 'line' ],
		] );

		$this->end_controls_section();
	}
}
