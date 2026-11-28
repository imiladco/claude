<?php
namespace Tekto_Core\Widgets\Offer_Timer;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/offer-timer.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_box_style();
		$this->register_title_style();
		$this->register_timer_style();
		$this->register_digits_style();
		$this->register_urgent_style();
		$this->register_link_style();
		$this->register_misc_style();
	}

	/* ---------------- کادر و چیدمان ---------------- */

	private function register_box_style(): void {
		$this->start_controls_section( 'section_style_box', [
			'label' => esc_html__( 'کادر و چیدمان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'layout', [
			'label'                => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'inline',
			'mobile_default'       => 'stacked',
			'toggle'               => false,
			'options'              => [
				'inline'  => [ 'title' => esc_html__( 'یک ردیف (عنوان | تایمر | لینک)', 'tekto-core' ), 'icon' => 'eicon-navigation-horizontal' ],
				'stacked' => [ 'title' => esc_html__( 'دو ردیف (عنوان و لینک، تایمر زیرش)', 'tekto-core' ), 'icon' => 'eicon-navigation-vertical' ],
				'center'  => [ 'title' => esc_html__( 'ستونی وسط‌چین', 'tekto-core' ), 'icon' => 'eicon-align-center-h' ],
			],
			'selectors_dictionary' => [
				'inline'  => '--tk-offer-areas: "title space timer divider link"; --tk-offer-cols: auto 1fr auto auto auto; --tk-offer-divider: block; --tk-offer-timer-border: 0; --tk-offer-timer-padding: 0; --tk-offer-timer-justify: flex-start; --tk-offer-text-align: start;',
				'stacked' => '--tk-offer-areas: "title link" "timer timer"; --tk-offer-cols: 1fr auto; --tk-offer-divider: none; --tk-offer-timer-border: 1px solid var(--tk-offer-line); --tk-offer-timer-padding: 12px 16px; --tk-offer-timer-justify: center; --tk-offer-text-align: start;',
				'center'  => '--tk-offer-areas: "title" "timer" "link"; --tk-offer-cols: 1fr; --tk-offer-divider: none; --tk-offer-timer-border: 0; --tk-offer-timer-padding: 0; --tk-offer-timer-justify: center; --tk-offer-text-align: center;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-offer' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ پیش‌فرض موبایل دو ردیف.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'column_gap', [
			'label'      => esc_html__( 'فاصلهٔ افقی بخش‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-offer' => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'      => esc_html__( 'فاصلهٔ عمودی بخش‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-offer' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_box_controls( 'box', '{{WRAPPER}} .tk-offer' );

		$this->end_controls_section();
	}

	/* ---------------- عنوان ---------------- */

	private function register_title_style(): void {
		$this->start_controls_section( 'section_style_title', [
			'label' => esc_html__( 'عنوان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .tk-offer__title-text',
		] );

		$this->add_control( 'title_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'title_color_hover', [
			'label'     => esc_html__( 'رنگ هاور (با لینک)', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__title-link:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_icon_style( 'title', '{{WRAPPER}} .tk-offer__title-icon', '{{WRAPPER}} .tk-offer__title-link, {{WRAPPER}} .tk-offer__title' );

		$this->end_controls_section();
	}

	/* ---------------- کادر تایمر ---------------- */

	private function register_timer_style(): void {
		$this->start_controls_section( 'section_style_timer', [
			'label' => esc_html__( 'کادر تایمر', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'timer_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'در چیدمان دو ردیف، تایمر به‌طور پیش‌فرض کادر خاکستری دارد؛ اینجا برای هر دستگاه عوضش کنید.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_responsive_control( 'timer_justify', [
			'label'     => esc_html__( 'تراز', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-offer__timer' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_box_controls( 'timer', '{{WRAPPER}} .tk-offer__timer' );

		$this->add_icon_style( 'timer', '{{WRAPPER}} .tk-offer__timer-icon', '{{WRAPPER}} .tk-offer__timer' );

		$this->end_controls_section();
	}

	/* ---------------- اعداد ---------------- */

	private function register_digits_style(): void {
		$this->start_controls_section( 'section_style_digits', [
			'label' => esc_html__( 'اعداد', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'num_typography',
			'selector' => '{{WRAPPER}} .tk-offer__num',
		] );

		$this->add_control( 'num_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__num' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'units_gap', [
			'label'      => esc_html__( 'فاصلهٔ عدد و جداکننده', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-offer__units' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_unit_box', [
			'label'       => esc_html__( 'کادر هر عدد', 'tekto-core' ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );

		$this->add_control( 'unit_box_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'برای ظاهر «کارتی» (هر عدد در یک کادر).', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_responsive_control( 'unit_min_width', [
			'label'      => esc_html__( 'حداقل عرض', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-offer__unit' => 'min-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_box_controls( 'unit', '{{WRAPPER}} .tk-offer__unit' );

		$this->add_control( 'heading_sep', [
			'label'     => esc_html__( 'جداکننده', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'sep_typography',
			'selector' => '{{WRAPPER}} .tk-offer__sep',
		] );

		$this->add_control( 'sep_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__sep' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_label', [
			'label'     => esc_html__( 'برچسب واحدها', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'show_labels' => 'yes' ],
		] );

		$this->add_responsive_control( 'label_position', [
			'label'                => esc_html__( 'جای برچسب', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'below'  => [ 'title' => esc_html__( 'زیر عدد', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
				'beside' => [ 'title' => esc_html__( 'کنار عدد', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors_dictionary' => [
				'below'  => 'flex-direction: column;',
				'beside' => 'flex-direction: row; align-items: baseline;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-offer__unit' => '{{VALUE}}' ],
			'condition'            => [ 'show_labels' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'label_typography',
			'selector'  => '{{WRAPPER}} .tk-offer__label',
			'condition' => [ 'show_labels' => 'yes' ],
		] );

		$this->add_control( 'label_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__label' => 'color: {{VALUE}};' ],
			'condition' => [ 'show_labels' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- حالت فوری ---------------- */

	private function register_urgent_style(): void {
		$this->start_controls_section( 'section_style_urgent', [
			'label' => esc_html__( 'حالت فوری', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'urgent_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'وقتی زمان باقی‌مانده از مقدار «حالت فوری» (تب محتوا ← اعداد تایمر) کمتر شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_control( 'urgent_num_color', [
			'label'     => esc_html__( 'رنگ اعداد', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer--urgent .tk-offer__num, {{WRAPPER}} .tk-offer--urgent .tk-offer__sep' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'urgent_unit_bg', [
			'label'     => esc_html__( 'پس‌زمینهٔ کادر هر عدد', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer--urgent .tk-offer__unit' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'urgent_border', [
			'label'     => esc_html__( 'رنگ حاشیهٔ کادر', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer--urgent' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'urgent_pulse', [
			'label'        => esc_html__( 'تپش آیکون تایمر', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'tk-offer-pulse-',
		] );

		$this->end_controls_section();
	}

	/* ---------------- لینک و جداکننده ---------------- */

	private function register_link_style(): void {
		$this->start_controls_section( 'section_style_link', [
			'label'     => esc_html__( 'لینک «مشاهده همه»', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'link_typography',
			'selector' => '{{WRAPPER}} .tk-offer__link',
		] );

		$this->add_control( 'link_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__link' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'link_color_hover', [
			'label'     => esc_html__( 'رنگ هاور', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__link:hover, {{WRAPPER}} .tk-offer__link:focus-visible' => 'color: {{VALUE}};' ],
		] );

		$this->add_icon_style( 'link', '{{WRAPPER}} .tk-offer__link-icon', '{{WRAPPER}} .tk-offer__link' );

		$this->add_control( 'link_icon_hover_shift', [
			'label'      => esc_html__( 'جابه‌جایی آیکون هنگام هاور', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => -12, 'max' => 12 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-offer__link:hover .tk-offer__link-icon' => 'translate: {{SIZE}}{{UNIT}} 0;' ],
		] );

		$this->add_control( 'heading_divider', [
			'label'     => esc_html__( 'خط جداکننده', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'show_divider' => 'yes' ],
		] );

		$this->add_control( 'divider_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__divider' => 'background-color: {{VALUE}};' ],
			'condition' => [ 'show_divider' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_width', [
			'label'      => esc_html__( 'ضخامت', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-offer__divider' => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'show_divider' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_height', [
			'label'      => esc_html__( 'ارتفاع', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-offer__divider' => 'height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'show_divider' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- پیام پایان و آیکون‌ها ---------------- */

	private function register_misc_style(): void {
		$this->start_controls_section( 'section_style_misc', [
			'label' => esc_html__( 'پیام پایان و آیکون‌ها', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'end_typography',
			'selector' => '{{WRAPPER}} .tk-offer__end',
		] );

		$this->add_control( 'end_color', [
			'label'     => esc_html__( 'رنگ پیام پایان', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-offer__end' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'icons_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVGها', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای آیکون‌های چندرنگ؛ خاموش = رنگ آیکون‌ها از تنظیمات همین تب.', 'tekto-core' ),
		] );

		$this->add_control( 'icons_flip_rtl', [
			'label'        => esc_html__( 'قرینهٔ آیکون لینک در راست‌به‌چپ', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'description'  => esc_html__( 'اگر آیکون انتخابی شما فلش راست است و باید به چپ اشاره کند.', 'tekto-core' ),
			'prefix_class' => 'tk-offer-flip-rtl-',
		] );

		$this->end_controls_section();
	}

	/* ---------------- بلوک‌های مشترک ---------------- */

	private function add_icon_style( string $prefix, string $selector, string $gap_selector ): void {
		$this->add_control( 'heading_' . $prefix . '_icon_style', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ $prefix . '_icon_type!' => 'none' ],
		] );

		$this->add_responsive_control( $prefix . '_icon_size', [
			'label'      => esc_html__( 'اندازه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'selectors'  => [ $selector => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ $prefix . '_icon_type!' => 'none' ],
		] );

		$this->add_control( $prefix . '_icon_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $selector => 'color: {{VALUE}};' ],
			'condition' => [ $prefix . '_icon_type!' => 'none', 'icons_original_colors!' => 'yes' ],
		] );

		$this->add_responsive_control( $prefix . '_icon_gap', [
			'label'      => esc_html__( 'فاصله تا متن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ $gap_selector => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ $prefix . '_icon_type!' => 'none' ],
		] );
	}

	private function add_box_controls( string $prefix, string $selector ): void {
		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'           => $prefix . '_background',
			'types'          => [ 'classic', 'gradient' ],
			'exclude'        => [ 'image' ],
			'selector'       => $selector,
			'separator'      => 'before',
			'fields_options' => [ 'background' => [ 'label' => esc_html__( 'پس‌زمینه', 'tekto-core' ) ] ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => $prefix . '_border',
			'selector' => $selector,
		] );

		$this->add_responsive_control( $prefix . '_radius', [
			'label'      => esc_html__( 'گردی گوشه', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( $prefix . '_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => $prefix . '_shadow',
			'selector' => $selector,
		] );
	}
}
