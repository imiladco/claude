<?php
namespace Cnckaran_Core\Widgets\Section_Header;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های استایل: بخش‌های مشترک سربرگ + ردیف فیلترها، تب‌ها، شمارنده،
 * کلید وضعیت و اسکلتون.
 */
trait Tabs_Style_Controls {

	private function register_style_controls(): void {
		$this->register_head_style();
		$this->register_icon_style();
		$this->register_text_style();
		$this->register_link_style();
		$this->register_dock_style();
		$this->register_tabs_style();
		$this->register_count_style();
		$this->register_cond_style();
		$this->register_skeleton_style();
	}

	private function register_dock_style(): void {
		$root = '{{WRAPPER}} .ck-sh';

		$this->style_section( 'section_style_dock', esc_html__( 'ردیف فیلترها', 'cnckaran-core' ) );

		$this->add_responsive_control( 'dock_layout', [
			'label'                => esc_html__( 'تب‌ها و کلید وضعیت', 'cnckaran-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'row',
			'mobile_default'       => 'column',
			'toggle'               => false,
			'options'              => [
				'row'    => [ 'title' => esc_html__( 'کنار هم', 'cnckaran-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'column' => [ 'title' => esc_html__( 'زیر هم', 'cnckaran-core' ), 'icon' => 'eicon-v-align-stretch' ],
			],
			'selectors_dictionary' => [
				'row'    => '--ck-sh-dock-dir: row; --ck-sh-dock-align: center; --ck-sh-dock-line: var(--ck-sh-track-width); --ck-sh-tabs-line: 0px;',
				'column' => '--ck-sh-dock-dir: column; --ck-sh-dock-align: stretch; --ck-sh-dock-line: 0px; --ck-sh-tabs-line: var(--ck-sh-track-width);',
			],
			'selectors'            => [ $root => '{{VALUE}}' ],
		] );
		$this->kit_size( 'dock_gap', esc_html__( 'فاصلهٔ تب‌ها و کلید', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh__dock', 'gap: {{SIZE}}{{UNIT}};' );
		$this->kit_color( 'track_color', esc_html__( 'رنگ خط زیر ردیف', 'cnckaran-core' ), $root, '--ck-sh-track: {{VALUE}};' );
		$this->kit_size( 'track_width', esc_html__( 'ضخامت خط زیر ردیف', 'cnckaran-core' ), $root, '--ck-sh-track-width: {{SIZE}}px;', [ 0, 6 ], [ 'size_units' => [ 'px' ] ] );

		$this->end_controls_section();
	}

	private function register_tabs_style(): void {
		$root = '{{WRAPPER}} .ck-sh';
		$tab  = '{{WRAPPER}} .ck-sh__tab';

		$this->style_section( 'section_style_tabs', esc_html__( 'تب‌ها', 'cnckaran-core' ), [ 'show_tabs' => 'yes' ] );

		$this->kit_typography( 'tab_typography', $tab );

		// عادی و فعال از متغیر می‌خوانند تا انیمیشن «جوهر» هم همین رنگ‌ها را بگیرد
		$this->kit_states( 'tab_states', [
			'normal' => [ esc_html__( 'عادی', 'cnckaran-core' ), function () use ( $root, $tab ) {
				$this->kit_color( 'tab_color', esc_html__( 'رنگ متن', 'cnckaran-core' ), $root, '--ck-sh-idle: {{VALUE}};' );
				$this->kit_color( 'tab_bg', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $tab, 'background-color: {{VALUE}};' );
			} ],
			'hover'  => [ esc_html__( 'هاور', 'cnckaran-core' ), function () use ( $root, $tab ) {
				$hover = $tab . ':hover, ' . $tab . ':focus-visible';
				$this->kit_color( 'tab_color_hover', esc_html__( 'رنگ متن', 'cnckaran-core' ), $hover );
				$this->kit_color( 'tab_bg_hover', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $hover, 'background-color: {{VALUE}};' );
				$this->kit_color( 'tab_underline_hover', esc_html__( 'خط زیر تب', 'cnckaran-core' ), $root, '--ck-sh-hover-line: {{VALUE}};' );
			} ],
			'active' => [ esc_html__( 'فعال', 'cnckaran-core' ), function () use ( $root, $tab ) {
				$active = $tab . '.is-active';
				$this->kit_color( 'tab_color_active', esc_html__( 'رنگ متن', 'cnckaran-core' ), $root, '--ck-sh-active: {{VALUE}};' );
				$this->kit_color( 'tab_bg_active', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $active, 'background-color: {{VALUE}};' );
				$this->add_control( 'tab_weight_active', [
					'label'     => esc_html__( 'ضخامت متن', 'cnckaran-core' ),
					'type'      => Controls_Manager::SELECT,
					'default'   => '',
					'options'   => [ '' => esc_html__( 'طرح (۸۰۰)', 'cnckaran-core' ), '400' => '400', '500' => '500', '600' => '600', '700' => '700', '900' => '900' ],
					'selectors' => [ $active => 'font-weight: {{VALUE}};' ],
				] );
				$this->kit_color( 'tab_indicator_color', esc_html__( 'رنگ خط', 'cnckaran-core' ), $root, '--ck-sh-indicator: {{VALUE}}; --ck-sh-indicator-2: {{VALUE}};' );
				$this->kit_color( 'tab_indicator_color_2', esc_html__( 'رنگ دوم خط (گرادیان)', 'cnckaran-core' ), $root . '.ck-sh', '--ck-sh-indicator-2: {{VALUE}};' );
				$this->kit_color( 'tab_glow', esc_html__( 'درخشش خط', 'cnckaran-core' ), $root, '--ck-sh-glow: {{VALUE}};' );
			} ],
		] );

		$this->kit_size( 'tab_indicator_width', esc_html__( 'ضخامت خط تب فعال', 'cnckaran-core' ), $root, '--ck-sh-indicator-width: {{SIZE}}px;', [ 0, 8 ], [ 'size_units' => [ 'px' ], 'separator' => 'before' ] );
		$this->kit_size( 'tabs_gap', esc_html__( 'فاصلهٔ تب‌ها', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh__tabs', 'column-gap: {{SIZE}}{{UNIT}};', [ 0, 80 ] );
		$this->kit_size( 'tab_height', esc_html__( 'ارتفاع تب', 'cnckaran-core' ), $tab, 'height: {{SIZE}}px;', [ 24, 90 ], [ 'size_units' => [ 'px' ] ] );
		$this->kit_padding( 'tab_padding', esc_html__( 'فاصلهٔ داخلی تب', 'cnckaran-core' ), $tab );
		$this->kit_radius( 'tab_radius', $tab );
		$this->add_responsive_control( 'tabs_justify', [
			'label'     => esc_html__( 'تراز تب‌ها', 'cnckaran-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'ابتدا', 'cnckaran-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'cnckaran-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'انتها', 'cnckaran-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .ck-sh__tabs' => 'justify-content: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	private function register_count_style(): void {
		$count = '{{WRAPPER}} .ck-sh__count';

		$this->style_section( 'section_style_count', esc_html__( 'شمارندهٔ تب فعال', 'cnckaran-core' ), [ 'show_tabs' => 'yes', 'show_count' => 'yes' ] );
		$this->kit_typography( 'count_typography', $count );
		$this->kit_color( 'count_color', esc_html__( 'رنگ عدد', 'cnckaran-core' ), $count );
		$this->kit_color( 'count_bg', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $count, 'background-color: {{VALUE}};' );
		$this->kit_size( 'count_size', esc_html__( 'اندازه', 'cnckaran-core' ), $count, 'min-width: {{SIZE}}px; height: {{SIZE}}px;', [ 12, 50 ], [ 'size_units' => [ 'px' ] ] );
		$this->kit_padding( 'count_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $count );
		$this->kit_radius( 'count_radius', $count );
		$this->end_controls_section();
	}

	private function register_cond_style(): void {
		$box  = '{{WRAPPER}} .ck-sh__cond';
		$item = '{{WRAPPER}} .ck-sh .ck-sh__cond-item';

		$this->style_section( 'section_style_cond', esc_html__( 'کلید وضعیت', 'cnckaran-core' ), [ 'show_cond' => 'yes' ] );

		$this->kit_typography( 'cond_typography', $item );
		$tabs = [];
		foreach ( [
			'normal' => [ __( 'عادی', 'cnckaran-core' ), $item ],
			'hover'  => [ __( 'هاور', 'cnckaran-core' ), $item . ':hover, ' . $item . ':focus-visible' ],
			'active' => [ __( 'فعال', 'cnckaran-core' ), $item . '[aria-pressed="true"]' ],
		] as $key => [ $label, $selector ] ) {
			$tabs[ $key ] = [ esc_html( $label ), function ( $suffix ) use ( $selector ) {
				$this->kit_color( 'cond_color' . $suffix, esc_html__( 'رنگ متن', 'cnckaran-core' ), $selector );
				$this->kit_color( 'cond_bg' . $suffix, esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $selector, 'background-color: {{VALUE}};' );
			} ];
		}
		$this->kit_states( 'cond_tabs', $tabs );
		$this->kit_size( 'cond_height', esc_html__( 'ارتفاع گزینه', 'cnckaran-core' ), $item, 'height: {{SIZE}}px;', [ 20, 80 ], [ 'size_units' => [ 'px' ], 'separator' => 'before' ] );
		$this->kit_padding( 'cond_item_padding', esc_html__( 'فاصلهٔ داخلی گزینه', 'cnckaran-core' ), $item );
		$this->kit_radius( 'cond_item_radius', $item );

		$this->kit_heading( 'heading_cond_box', esc_html__( 'قاب', 'cnckaran-core' ) );
		$this->kit_color( 'cond_box_bg', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $box, 'background-color: {{VALUE}};' );
		$this->kit_color( 'cond_box_ring', esc_html__( 'رنگ خط دور', 'cnckaran-core' ), $box, '--ck-sh-cond-ring: {{VALUE}};' );
		$this->kit_size( 'cond_gap', esc_html__( 'فاصلهٔ گزینه‌ها', 'cnckaran-core' ), $box, 'gap: {{SIZE}}px;', [ 0, 30 ], [ 'size_units' => [ 'px' ] ] );
		$this->kit_padding( 'cond_box_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $box );
		$this->kit_radius( 'cond_box_radius', $box );

		$this->end_controls_section();
	}

	private function register_skeleton_style(): void {
		$this->style_section( 'section_style_skeleton', esc_html__( 'اسکلتون', 'cnckaran-core' ), [ 'skeleton' => 'yes' ] );
		$this->add_skeleton_look( '{{WRAPPER}} .ck-sh' );
		$this->kit_size( 'skeleton_radius', esc_html__( 'گردی شکل‌ها', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh', '--ck-sk-radius: {{SIZE}}px;', [ 0, 30 ], [ 'size_units' => [ 'px' ] ] );
		$this->end_controls_section();
	}
}
