<?php
namespace Tekto_Core\Widgets\Header;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های استایل مشترک سربرگ‌های اسلایدر. پیش‌فرض‌ها در
 * assets/css/widgets/section-header.css (هر دو سربرگ همان کلاس‌های tk-sh را دارند).
 */
trait Style_Controls {

	private function register_head_style( bool $with_description ): void {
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
			'label'       => esc_html__( 'فاصلهٔ پایهٔ سطر عنوان', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'description' => esc_html__( 'برای همهٔ فاصله‌های زیر، مگر آنکه جدا تنظیم شوند.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-sh' => '--tk-sh-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$gaps = [
			'icon_gap'            => [ __( 'آیکون ↔ عنوان', 'tekto-core' ), '--tk-sh-icon-gap', [ 'icon_type!' => 'none' ] ],
			'divider_gap_before'  => [ __( 'عنوان ↔ خط جداکننده', 'tekto-core' ), '--tk-sh-divider-before', [] ],
			'divider_gap_after'   => [ $with_description ? __( 'خط جداکننده ↔ توضیح', 'tekto-core' ) : __( 'خط جداکننده ↔ گزینه‌ها', 'tekto-core' ), '--tk-sh-divider-after', [ 'show_divider' => 'yes' ] ],
		];

		foreach ( $gaps as $name => [ $label, $var, $condition ] ) {
			$this->add_responsive_control( $name, [
				'label'      => esc_html( $label ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
				'selectors'  => [ '{{WRAPPER}} .tk-sh' => $var . ': {{SIZE}}{{UNIT}};' ],
				'condition'  => $condition,
			] );
		}


		if ( $with_description ) {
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
		}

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

	private function register_text_style( bool $with_description ): void {
		$this->start_controls_section( 'section_style_text', [
			'label' => esc_html__( 'عنوان و توضیح', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_text_style( 'title', '{{WRAPPER}} .tk-sh__title' );

		if ( $with_description ) {
			$this->add_control( 'heading_desc_style', [
				'label'     => esc_html__( 'توضیح', 'tekto-core' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			] );

			$this->add_text_style( 'desc', '{{WRAPPER}} .tk-sh__desc' );
		}

		$this->add_control( 'divider_color', [
			'label'     => esc_html__( 'رنگ خط جداکننده', 'tekto-core' ),
			'condition' => [ 'show_divider' => 'yes' ],
			'type'      => Controls_Manager::COLOR,
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .tk-sh__divider' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'divider_width', [
			'label'      => esc_html__( 'ضخامت خط', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 8 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__divider' => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'show_divider' => 'yes' ],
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
