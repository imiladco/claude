<?php
namespace Tekto_Core\Widgets\Post_Showcase;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. ظاهر خود کارت‌ها داخل قالب‌های Listing است؛ این‌جا چیدمان،
 * حالت کارت‌های غیرفعال، نقطه‌ها و فلش‌ها. پیش‌فرض‌ها در
 * assets/css/widgets/post-showcase.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_slides_style();
		$this->register_dots_style();
		$this->register_arrows_style();
	}

	/* ---------------- کارت‌ها ---------------- */

	private function register_slides_style(): void {
		$this->start_controls_section( 'section_style_slides', [
			'label' => esc_html__( 'کارت‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'align', [
			'label'       => esc_html__( 'تراز عمودی کارت‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'options'     => [
				'flex-start' => [ 'title' => esc_html__( 'بالا', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-v-align-middle' ],
				'flex-end'   => [ 'title' => esc_html__( 'پایین', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
				'stretch'    => [ 'title' => esc_html__( 'هم‌قد', 'tekto-core' ), 'icon' => 'eicon-v-align-stretch' ],
			],
			'description' => esc_html__( 'کارت ویژه و معمولی ارتفاع متفاوت دارند؛ طرح: بالا.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-align: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_inactive', [
			'label'     => esc_html__( 'کارت‌های غیرفعال (کناری)', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'inactive_opacity', [
			'label'     => esc_html__( 'شفافیت', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.2, 'max' => 1, 'step' => 0.05 ] ],
			'selectors' => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-inactive-opacity: {{SIZE}};' ],
		] );

		$this->add_control( 'inactive_gray', [
			'label'     => esc_html__( 'خاکستری', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units' => [ '%' ],
			'range'     => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors' => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-inactive-gray: {{SIZE}}%;' ],
		] );

		$this->add_control( 'inactive_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'فقط در حالت «کارت ویژه وسط»؛ با هاور کامل می‌شوند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_responsive_control( 'viewport_pad', [
			'label'       => esc_html__( 'فضای سایه', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'separator'   => 'before',
			'description' => esc_html__( 'اگر سایهٔ کارت‌ها بریده می‌شود بیشترش کنید.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-pad: {{SIZE}}px;' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- نقطه‌ها ---------------- */

	private function register_dots_style(): void {
		$this->start_controls_section( 'section_style_dots', [
			'label' => esc_html__( 'نقطه‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'dots_style', [
			'label'        => esc_html__( 'شکل', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'dynamic',
			'options'      => [
				'dynamic' => esc_html__( 'پویا: کوچک شدن نقطه‌های دور (طرح)', 'tekto-core' ),
				'simple'  => esc_html__( 'ساده', 'tekto-core' ),
				'pill'    => esc_html__( 'نقطهٔ فعال کشیده', 'tekto-core' ),
			],
			'prefix_class' => 'tk-ps-dots-',
		] );

		$this->add_responsive_control( 'dot_size', [
			'label'      => esc_html__( 'اندازه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 24 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-dot: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'dot_gap', [
			'label'      => esc_html__( 'فاصله', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-dot-gap: {{SIZE}}px;' ],
		] );

		$this->add_control( 'dot_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-dot-color: {{VALUE}};' ],
		] );

		$this->add_control( 'dot_active_color', [
			'label'     => esc_html__( 'رنگ فعال', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-dot-active: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'dots_offset', [
			'label'      => esc_html__( 'فاصله از کارت‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-nav-offset: {{SIZE}}px;' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- فلش‌ها ---------------- */

	private function register_arrows_style(): void {
		$this->start_controls_section( 'section_style_arrows', [
			'label' => esc_html__( 'فلش‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'arrows_position', [
			'label'        => esc_html__( 'جا', 'tekto-core' ),
			'type'         => Controls_Manager::CHOOSE,
			'default'      => 'sides',
			'toggle'       => false,
			'options'      => [
				'sides'  => [ 'title' => esc_html__( 'دو طرف کارت وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'bottom' => [ 'title' => esc_html__( 'پایین، کنار نقطه‌ها', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'prefix_class' => 'tk-ps-arrows-',
		] );

		$this->add_responsive_control( 'arrow_size', [
			'label'      => esc_html__( 'اندازه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 96 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-arrow: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'arrow_icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps__arrow' => 'font-size: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'arrow_offset', [
			'label'      => esc_html__( 'فاصله از لبه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -60, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-arrow-offset: {{SIZE}}px;' ],
			'condition'  => [ 'arrows_position' => 'sides' ],
		] );

		$this->start_controls_tabs( 'arrow_tabs' );

		foreach ( [ 'normal' => esc_html__( 'عادی', 'tekto-core' ), 'hover' => esc_html__( 'هاور', 'tekto-core' ) ] as $state => $label ) {
			$suffix   = 'normal' === $state ? '' : '_' . $state;
			$selector = 'normal' === $state ? '{{WRAPPER}} .tk-ps__arrow' : '{{WRAPPER}} .tk-ps__arrow:hover, {{WRAPPER}} .tk-ps__arrow:focus-visible';

			$this->start_controls_tab( 'arrow_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'arrow_color' . $suffix, [
				'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			] );

			$this->add_control( 'arrow_bg' . $suffix, [
				'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			] );

			$this->add_control( 'arrow_edge' . $suffix, [
				'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
			] );

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'arrow_border',
			'selector'  => '{{WRAPPER}} .tk-ps__arrow',
			'separator' => 'before',
		] );

		$this->add_control( 'arrow_radius', [
			'label'      => esc_html__( 'گردی', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ps__arrow' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'arrow_shadow',
			'selector' => '{{WRAPPER}} .tk-ps__arrow',
		] );

		$this->end_controls_section();
	}
}
