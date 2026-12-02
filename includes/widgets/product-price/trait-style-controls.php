<?php
namespace Tekto_Core\Widgets\Product_Price;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب استایل.
 *
 * پیش‌فرض‌های طرح در assets/css/widgets/product-price.css هستند، نه در
 * default کنترل‌ها؛ پس تا کاربر چیزی را عوض نکرده، المنتور هیچ CSS
 * اضافه‌ای نمی‌سازد و تغییر طرح فقط یک فایل را عوض می‌کند. هر کنترلی که
 * در دسکتاپ و موبایل فرق دارد ریسپانسیو است.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_layout_style();
		$this->register_current_style();
		$this->register_old_style();
		$this->register_badge_style();
		$this->register_message_style();
	}

	/* ---------------- چیدمان ---------------- */

	private function register_layout_style(): void {
		$this->start_controls_section( 'section_style_layout', [
			'label' => esc_html__( 'چیدمان', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'heading_layout_box', [
			'label' => esc_html__( 'کل ویجت', 'tekto-core' ),
			'type'  => Controls_Manager::HEADING,
		] );

		$this->add_flex_controls( 'box', '{{WRAPPER}} .tk-price', true );

		$this->add_control( 'heading_layout_old', [
			'label'     => esc_html__( 'بج + قیمت پیشین', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_flex_controls( 'old_group', '{{WRAPPER}} .tk-price__old-group', false );

		$this->add_control( 'heading_layout_current', [
			'label'     => esc_html__( 'قیمت فعلی + واحد پول', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_flex_controls( 'current', '{{WRAPPER}} .tk-price__current', false );

		$this->end_controls_section();
	}

	/**
	 * جهت، تراز اصلی، تراز عرضی و فاصله — همه ریسپانسیو.
	 *
	 * «معکوس» جای دو بخش را بدون تغییر مارکاپ عوض می‌کند؛ مثلاً قیمت فعلی
	 * در موبایل بالا و در دسکتاپ کنار.
	 */
	private function add_flex_controls( string $prefix, string $selector, bool $with_justify ): void {
		$this->add_responsive_control( $prefix . '_direction', [
			'label'     => esc_html__( 'جهت', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'row'            => [ 'title' => esc_html__( 'افقی', 'tekto-core' ), 'icon' => 'eicon-arrow-left' ],
				'row-reverse'    => [ 'title' => esc_html__( 'افقی معکوس', 'tekto-core' ), 'icon' => 'eicon-arrow-right' ],
				'column'         => [ 'title' => esc_html__( 'عمودی', 'tekto-core' ), 'icon' => 'eicon-arrow-down' ],
				'column-reverse' => [ 'title' => esc_html__( 'عمودی معکوس', 'tekto-core' ), 'icon' => 'eicon-arrow-up' ],
			],
			'selectors' => [ $selector => 'flex-direction: {{VALUE}};' ],
		] + ( $with_justify ? [
			// قیمت تنها (بی‌تخفیف) در چیدمان افقی سمت چپ بماند؛ در عمودی نه
			'selectors_dictionary' => [
				'row'            => 'row; --tk-price-push: auto',
				'row-reverse'    => 'row-reverse; --tk-price-push: auto',
				'column'         => 'column; --tk-price-push: 0',
				'column-reverse' => 'column-reverse; --tk-price-push: 0',
			],
		] : [] ) );

		if ( $with_justify ) {
			$this->add_responsive_control( $prefix . '_justify', [
				'label'     => esc_html__( 'تراز اصلی', 'tekto-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start'    => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-start-h' ],
					'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-center-h' ],
					'flex-end'      => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-end-h' ],
					'space-between' => [ 'title' => esc_html__( 'دو طرف', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-between-h' ],
				],
				// «دو طرف»: قیمت حتی بی‌تخفیف هم سمت چپ؛ بقیه دقیقاً همان تراز
				'selectors_dictionary' => [
					'flex-start'    => 'flex-start; --tk-price-push: 0',
					'center'        => 'center; --tk-price-push: 0',
					'flex-end'      => 'flex-end; --tk-price-push: 0',
					'space-between' => 'space-between; --tk-price-push: auto',
				],
				'selectors' => [ $selector => 'justify-content: {{VALUE}};' ],
			] );
		}

		$this->add_responsive_control( $prefix . '_align', [
			'label'     => esc_html__( 'تراز عرضی', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-start-v' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-center-v' ],
				'flex-end'   => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-end-v' ],
				'baseline'   => [ 'title' => esc_html__( 'خط پایهٔ متن', 'tekto-core' ), 'icon' => 'eicon-text-align-justify' ],
			],
			'selectors' => [ $selector => 'align-items: {{VALUE}};' ],
		] );

		$this->add_responsive_control( $prefix . '_gap', [
			'label'      => esc_html__( 'فاصله', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ], 'em' => [ 'min' => 0, 'max' => 5, 'step' => 0.1 ] ],
			'selectors'  => [ $selector => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
	}

	/* ---------------- قیمت فعلی ---------------- */

	private function register_current_style(): void {
		$this->start_controls_section( 'section_style_current', [
			'label' => esc_html__( 'قیمت فعلی', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_text_style( 'current', '{{WRAPPER}} .tk-price__current .tk-price__amount' );

		$this->add_control( 'heading_current_currency', [
			'label'     => esc_html__( 'واحد پول', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_text_style( 'current_currency', '{{WRAPPER}} .tk-price__current .tk-price__currency' );

		$this->add_control( 'heading_current_extra', [
			'label'     => esc_html__( 'پیشوند و جداکنندهٔ بازه', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_text_style( 'current_extra', '{{WRAPPER}} .tk-price__prefix, {{WRAPPER}} .tk-price__separator' );

		$this->end_controls_section();
	}

	/* ---------------- قیمت پیشین ---------------- */

	private function register_old_style(): void {
		$this->start_controls_section( 'section_style_old', [
			'label' => esc_html__( 'قیمت پیشین', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_text_style( 'old', '{{WRAPPER}} .tk-price__old' );

		$this->add_control( 'old_strike', [
			'label'     => esc_html__( 'خط روی قیمت', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '',
			'separator' => 'before',
			'options'   => [
				''             => esc_html__( 'پیش‌فرض (خط‌خورده)', 'tekto-core' ),
				'line-through' => esc_html__( 'خط‌خورده', 'tekto-core' ),
				'none'         => esc_html__( 'بدون خط', 'tekto-core' ),
			],
			'selectors' => [ '{{WRAPPER}} .tk-price__old' => 'text-decoration-line: {{VALUE}};' ],
		] );

		$this->add_control( 'old_strike_color', [
			'label'     => esc_html__( 'رنگ خط', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-price__old' => 'text-decoration-color: {{VALUE}};' ],
			'condition' => [ 'old_strike!' => 'none' ],
		] );

		$this->add_responsive_control( 'old_strike_width', [
			'label'      => esc_html__( 'ضخامت خط', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 6, 'step' => 0.5 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-price__old' => 'text-decoration-thickness: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'old_strike!' => 'none' ],
		] );

		$this->add_control( 'heading_old_currency', [
			'label'     => esc_html__( 'واحد پول', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'currency_on_old' => 'yes' ],
		] );

		$this->add_text_style( 'old_currency', '{{WRAPPER}} .tk-price__old .tk-price__currency', [ 'currency_on_old' => 'yes' ] );

		$this->end_controls_section();
	}

	/* ---------------- بج تخفیف ---------------- */

	private function register_badge_style(): void {
		$this->start_controls_section( 'section_style_badge', [
			'label'     => esc_html__( 'بج تخفیف', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_badge' => 'yes' ],
		] );

		$this->add_text_style( 'badge', '{{WRAPPER}} .tk-price__badge' );
		$this->add_box_style( 'badge', '{{WRAPPER}} .tk-price__badge' );

		$this->add_responsive_control( 'badge_min_width', [
			'label'      => esc_html__( 'حداقل عرض', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-price__badge' => 'min-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'badge_height', [
			'label'      => esc_html__( 'ارتفاع', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-price__badge' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- پیام ---------------- */

	private function register_message_style(): void {
		$this->start_controls_section( 'section_style_message', [
			'label' => esc_html__( 'متن ناموجود / بدون قیمت', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_text_style( 'message', '{{WRAPPER}} .tk-price__message' );
		$this->add_box_style( 'message', '{{WRAPPER}} .tk-price__message' );

		$this->end_controls_section();
	}

	/* ---------------- بلوک‌های مشترک ---------------- */

	/** تایپوگرافی + رنگ */
	private function add_text_style( string $prefix, string $selector, array $condition = [] ): void {
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => $prefix . '_typography',
			'selector'  => $selector,
			'condition' => $condition,
		] );

		$this->add_control( $prefix . '_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $selector => 'color: {{VALUE}};' ],
			'condition' => $condition,
		] );
	}

	/** پس‌زمینه، حاشیه، رادیوس، سایه و پدینگ */
	private function add_box_style( string $prefix, string $selector ): void {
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

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => $prefix . '_shadow',
			'selector' => $selector,
		] );

		$this->add_responsive_control( $prefix . '_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}
}
