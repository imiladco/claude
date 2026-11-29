<?php
namespace Tekto_Core\Widgets\Product_List;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های لیست محصولات (چیدمان و «مشاهده همه»). نام کنترل‌ها در
 * tests/fixtures/product-list-controls.txt.
 */
trait List_Controls {

	private function register_content_controls(): void {
		$this->register_listing_section();
		$this->register_items_section( false );
		$this->register_layout_section();
		$this->register_more_section();
		$this->register_sync_section();
	}

	private function register_style_controls(): void {
		$this->register_grid_style();
		$this->register_more_style();
	}

	private function register_layout_section(): void {
		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'چیدمان', 'tekto-core' ) ] );

		$this->add_responsive_control( 'items_count', [
			'label'          => esc_html__( 'تعداد کارت', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => Config::MAX_ITEMS,
			'default'        => Config::COUNT_DEFAULTS['desktop'],
			'tablet_default' => Config::COUNT_DEFAULTS['tablet'],
			'mobile_default' => Config::COUNT_DEFAULTS['mobile'],
			'description'    => esc_html__( 'برای هر دستگاه جدا (بدون شمردن «مشاهده همه»).', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'columns', [
			'label'          => esc_html__( 'ستون‌ها', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 8,
			'default'        => 3,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'selectors'      => [ '{{WRAPPER}} .tk-pl' => '--tk-pl-cols: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	private function register_more_section(): void {
		$this->start_controls_section( 'section_more', [ 'label' => esc_html__( '«مشاهده همه»', 'tekto-core' ) ] );

		$this->add_control( 'show_more', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'more_text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'مشاهده همه', 'tekto-core' ),
			'dynamic'   => [ 'active' => true ],
			'condition' => [ 'show_more' => 'yes' ],
		] );

		$this->add_control( 'more_link', [
			'label'     => esc_html__( 'لینک', 'tekto-core' ),
			'type'      => Controls_Manager::URL,
			'dynamic'   => [ 'active' => true ],
			'default'   => [ 'url' => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '' ],
			'condition' => [ 'show_more' => 'yes' ],
		] );

		$this->add_responsive_control( 'more_layout', [
			'label'                => esc_html__( 'جای دکمه', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'tile',
			'mobile_default'       => 'row',
			'toggle'               => false,
			'options'              => [
				'tile' => [ 'title' => esc_html__( 'کاشی آخر گرید (هم‌اندازهٔ کارت)', 'tekto-core' ), 'icon' => 'eicon-gallery-grid' ],
				'row'  => [ 'title' => esc_html__( 'ردیف تمام‌عرض زیر لیست', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors_dictionary' => [
				'tile' => '--tk-pl-more-span: span var(--tk-pl-more-cols, 1); --tk-pl-more-auto: auto;',
				'row'  => '--tk-pl-more-span: 1 / -1; --tk-pl-more-auto: 50px;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-pl' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ طبق طرح، دسکتاپ کاشی و موبایل ردیف.', 'tekto-core' ),
			'condition'            => [ 'show_more' => 'yes' ],
		] );

		$this->add_responsive_control( 'more_cols', [
			'label'       => esc_html__( 'عرض کاشی (ستون)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 8,
			'description' => esc_html__( 'در حالت کاشی، چند ستون جا بگیرد.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-pl' => '--tk-pl-more-cols: {{VALUE}};' ],
			'condition'   => [ 'show_more' => 'yes' ],
		] );

		$this->add_responsive_control( 'more_position', [
			'label'                => esc_html__( 'ترتیب', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'last',
			'toggle'               => false,
			'options'              => [
				'first' => [ 'title' => esc_html__( 'اولین خانه', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'last'  => [ 'title' => esc_html__( 'آخرین خانه', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'selectors_dictionary' => [ 'first' => '-1', 'last' => '0' ],
			'selectors'            => [ '{{WRAPPER}} .tk-pl__more' => 'order: {{VALUE}};' ],
			'condition'            => [ 'show_more' => 'yes' ],
		] );

		$this->add_control( 'more_icon_type', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'separator' => 'before',
			'options'   => [
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html__( 'فلش (طرح تکتو)', 'tekto-core' ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
			'condition' => [ 'show_more' => 'yes' ],
		] );

		$this->add_control( 'more_icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => [ 'show_more' => 'yes', 'more_icon_type' => 'custom' ],
		] );

		$this->add_control( 'more_icon_position', [
			'label'     => esc_html__( 'جای آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'after',
			'toggle'    => false,
			'options'   => [
				'before' => [ 'title' => esc_html__( 'قبل از متن', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'after'  => [ 'title' => esc_html__( 'بعد از متن', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'condition' => [ 'show_more' => 'yes', 'more_icon_type!' => 'none' ],
		] );

		$this->end_controls_section();
	}

	private function register_grid_style(): void {
		$this->start_controls_section( 'section_style_grid', [
			'label' => esc_html__( 'گرید', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'column_gap', [
			'label'      => esc_html__( 'فاصلهٔ ستون‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pl__grid' => 'column-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'      => esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pl__grid' => 'row-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'equal_height', [
			'label'        => esc_html__( 'هم‌ارتفاع کردن کارت‌ها', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'tk-pl-equal-',
		] );

		$this->end_controls_section();
	}

	private function register_more_style(): void {
		$this->start_controls_section( 'section_style_more', [
			'label'     => esc_html__( '«مشاهده همه»', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_more' => 'yes' ],
		] );

		$this->add_control( 'heading_more_box', [
			'label' => esc_html__( 'کادر', 'tekto-core' ),
			'type'  => Controls_Manager::HEADING,
		] );

		$this->add_responsive_control( 'more_row_height', [
			'label'       => esc_html__( 'ارتفاع', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em', 'vh' ],
			'range'       => [ 'px' => [ 'min' => 24, 'max' => 400 ] ],
			'description' => esc_html__( 'برای هر دستگاه جدا. خالی: در حالت کاشی هم‌قد کارت‌های همان ردیف، در حالت ردیف ۵۰ پیکسل.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-pl' => '--tk-pl-more-h: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'more_justify', [
			'label'     => esc_html__( 'تراز محتوا', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-pl__more' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_more_text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'more_typography',
			'selector' => '{{WRAPPER}} .tk-pl__more',
		] );

		$this->add_control( 'heading_more_icon', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'more_icon_type!' => 'none' ],
		] );

		$this->add_responsive_control( 'more_icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pl__more-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'more_icon_type!' => 'none' ],
		] );

		$this->add_responsive_control( 'more_icon_gap', [
			'label'      => esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-pl__more' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'more_icon_type!' => 'none' ],
		] );

		$this->add_control( 'heading_more_states', [
			'label'     => esc_html__( 'رنگ‌ها و افکت هاور', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->start_controls_tabs( 'more_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '{{WRAPPER}} .tk-pl__more' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), '{{WRAPPER}} .tk-pl__more:hover, {{WRAPPER}} .tk-pl__more:focus-visible' ],
		] as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;
			$this->start_controls_tab( 'more_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'more_color' . $suffix, [
				'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
			] );

			$this->add_control( 'more_icon_color' . $suffix, [
				'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ ( 'normal' === $state ? '{{WRAPPER}} .tk-pl__more-icon' : '{{WRAPPER}} .tk-pl__more:hover .tk-pl__more-icon' ) => 'color: {{VALUE}};' ],
				'condition' => [ 'more_icon_type!' => 'none', 'icons_original_colors!' => 'yes' ],
			] );

			$this->add_group_control( Group_Control_Background::get_type(), [
				'name'           => 'more_background' . $suffix,
				'types'          => [ 'classic', 'gradient' ],
				'selector'       => $selector,
				'fields_options' => [ 'background' => [ 'label' => esc_html__( 'پس‌زمینه (رنگ، گرادیان یا تصویر الگو)', 'tekto-core' ) ] ],
			] );

			$this->add_control( 'more_edge_color' . $suffix, [
				'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
			] );

			$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
				'name'     => 'more_shadow' . $suffix,
				'selector' => $selector,
			] );

			if ( 'hover' === $state ) {
				$this->add_control( 'more_hover_lift', [
					'label'      => esc_html__( 'بالا آمدن', 'tekto-core' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px' ],
					'range'      => [ 'px' => [ 'min' => -12, 'max' => 12 ] ],
					'selectors'  => [ '{{WRAPPER}} .tk-pl__more:hover' => 'transform: translateY({{SIZE}}{{UNIT}});' ],
				] );

				$this->add_control( 'more_hover_shift', [
					'label'      => esc_html__( 'جابه‌جایی آیکون', 'tekto-core' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px' ],
					'range'      => [ 'px' => [ 'min' => -16, 'max' => 16 ] ],
					'selectors'  => [ '{{WRAPPER}} .tk-pl__more:hover .tk-pl__more-icon' => 'translate: {{SIZE}}{{UNIT}} 0;' ],
				] );
			}

			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'more_border',
			'selector'  => '{{WRAPPER}} .tk-pl__more',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'more_radius', [
			'label'      => esc_html__( 'گردی گوشه', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .tk-pl__more' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'more_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-pl__more' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'icons_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVG', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای آیکون چندرنگ آپلودی.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}
}
