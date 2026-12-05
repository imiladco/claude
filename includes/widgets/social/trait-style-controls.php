<?php
namespace Tekto_Core\Widgets\Social;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/social.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_layout_style();
		$this->register_icon_style();
		$this->register_frame_style();
		$this->register_sep_style();
		$this->register_label_style();
		$this->register_tooltip_style();
	}

	private static function hover( string $el = '.tk-social__link' ): string {
		return '{{WRAPPER}} ' . $el . ':hover, {{WRAPPER}} ' . $el . ':focus-visible';
	}

	/* ---------------- چیدمان ---------------- */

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
				'column' => [ 'title' => esc_html__( 'عمودی', 'tekto-core' ), 'icon' => 'eicon-ellipsis-v' ],
			],
			'selectors_dictionary' => [
				'row'    => '--tk-social-dir: row; --tk-social-sep-x: var(--tk-social-sep-w); --tk-social-sep-y: var(--tk-social-sep-h); --tk-social-sep-m: 0 var(--tk-social-gap);',
				'column' => '--tk-social-dir: column; --tk-social-sep-x: var(--tk-social-sep-h); --tk-social-sep-y: var(--tk-social-sep-w); --tk-social-sep-m: var(--tk-social-gap) 0;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-social' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'align', [
			'label'                => esc_html__( 'جای آیکون‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'   => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'end'     => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'stretch' => [ 'title' => esc_html__( 'پخش در کل عرض', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors_dictionary' => [
				'start'   => '--tk-social-justify: flex-start; --tk-social-grow: 0;',
				'center'  => '--tk-social-justify: center; --tk-social-grow: 0;',
				'end'     => '--tk-social-justify: flex-end; --tk-social-grow: 0;',
				'stretch' => '--tk-social-justify: space-between; --tk-social-grow: 1; --tk-social-sep-m: 0 auto;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-social' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'item_fill', [
			'label'                => esc_html__( 'عرض آیتم‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( '«پر کردن کل عرض»: همهٔ آیتم‌ها هم‌عرض می‌شوند و کل عرض ویجت را پر می‌کنند؛ با قاب و «حداقل ارتفاع» کارت‌های بزرگ آیکون می‌سازد.', 'tekto-core' ),
			'options'              => [
				'auto' => [ 'title' => esc_html__( 'به اندازهٔ آیکون', 'tekto-core' ), 'icon' => 'eicon-shrink' ],
				'fill' => [ 'title' => esc_html__( 'پر کردن کل عرض (هم‌عرض)', 'tekto-core' ), 'icon' => 'eicon-grow' ],
			],
			'selectors_dictionary' => [
				'auto' => '--tk-social-item-basis: auto; --tk-social-first-grow: 0; --tk-social-link-flex: 0 0 auto; --tk-social-items: center;',
				'fill' => '--tk-social-grow: 1; --tk-social-item-basis: 0%; --tk-social-first-grow: 1; --tk-social-link-flex: 1 1 0%; --tk-social-items: stretch; --tk-social-justify: flex-start;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-social' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'item_min_height', [
			'label'       => esc_html__( 'حداقل ارتفاع هر آیتم', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 400 ] ],
			'description' => esc_html__( 'آیکون وسط کادر می‌ماند.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-social' => '--tk-social-link-h: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'gap', [
			'label'       => esc_html__( 'فاصله', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'description' => esc_html__( 'دو طرف خط جداکننده؛ بدون خط، فاصلهٔ آیکون‌ها دو برابر این است.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-social' => '--tk-social-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'wrap', [
			'label'     => esc_html__( 'شکستن به خط بعد', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'nowrap' => [ 'title' => esc_html__( 'نشکند', 'tekto-core' ), 'icon' => 'eicon-flex eicon-nowrap' ],
				'wrap'   => [ 'title' => esc_html__( 'بشکند', 'tekto-core' ), 'icon' => 'eicon-flex eicon-wrap' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-social' => '--tk-social-wrap: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'      => esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-row-gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'wrap' => 'wrap' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- آیکون ---------------- */

	private function register_icon_style(): void {
		$this->start_controls_section( 'section_style_icon', [
			'label' => esc_html__( 'آیکون و رنگ', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'color_mode', [
			'label'        => esc_html__( 'حالت رنگ', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'brand-hover',
			'options'      => [
				'mono'        => esc_html__( 'تک‌رنگ', 'tekto-core' ),
				'brand-hover' => esc_html__( 'تک‌رنگ، رنگ برند هنگام هاور', 'tekto-core' ),
				'brand'       => esc_html__( 'رنگ برند هر شبکه', 'tekto-core' ),
				'fill-hover'  => esc_html__( 'قاب رنگ برند هنگام هاور', 'tekto-core' ),
				'fill'        => esc_html__( 'قاب رنگ برند (آیکون سفید)', 'tekto-core' ),
			],
			'prefix_class' => 'tk-social-color-',
			'description'  => esc_html__( 'رنگ برند = رنگ رسمی هر شبکه (سبز واتساپ، صورتی اینستاگرام…). رنگ‌های پایین و رنگ اختصاصی هر آیتم بر این‌ها مقدم‌اند.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => esc_html__( 'اندازه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'icon_stroke', [
			'label'       => esc_html__( 'ضخامت خط', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.05 ] ],
			'description' => esc_html__( 'آیکون‌های طرح تکتو.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} .tk-social__icon svg' => 'stroke-width: {{SIZE}};' ],
		] );

		$this->start_controls_tabs( 'icon_tabs' );

		// همهٔ رنگ‌ها متغیرند تا بر حالت رنگ مقدم و زیر رنگ اختصاصی آیتم باشند
		$vars = [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '--tk-social-color', '--tk-social-bg', '--tk-social-edge' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), '--tk-social-hover', '--tk-social-bg-hover', '--tk-social-edge-hover' ],
			'active' => [ esc_html__( 'ذخیره‌شده', 'tekto-core' ), '--tk-social-on', '--tk-social-bg-on', '--tk-social-edge-on' ],
		];

		foreach ( $vars as $state => [ $label, $color ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;

			$this->start_controls_tab( 'icon_tab_' . $state, [ 'label' => $label ] );

			if ( 'active' === $state ) {
				$this->add_control( 'active_note', [
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'دکمهٔ «ذخیره» وقتی محصول در علاقه‌مندی‌هاست.', 'tekto-core' ),
					'content_classes' => 'elementor-descriptor',
				] );
			}

			$this->add_control( 'icon_color' . $suffix, [
				'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .tk-social__link' => $color . ': {{VALUE}};' ],
			] );

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_control( 'frame_colors_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'رنگ پس‌زمینه و حاشیهٔ کادر (عادی/هاور/ذخیره‌شده): بخش «قاب آیکون».', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_control( 'hover_animation', [
			'label'        => esc_html__( 'انیمیشن هاور', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => '',
			'separator'    => 'before',
			'options'      => [
				''       => esc_html__( 'بدون انیمیشن', 'tekto-core' ),
				'lift'   => esc_html__( 'بالا آمدن', 'tekto-core' ),
				'grow'   => esc_html__( 'بزرگ شدن', 'tekto-core' ),
				'rotate' => esc_html__( 'چرخش کوتاه', 'tekto-core' ),
				'pulse'  => esc_html__( 'تپش', 'tekto-core' ),
				'shake'  => esc_html__( 'لرزش', 'tekto-core' ),
			],
			'prefix_class' => 'tk-social-anim-',
		] );

		$this->add_control( 'transition', [
			'label'      => esc_html__( 'مدت انیمیشن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'ms' ],
			'range'      => [ 'ms' => [ 'min' => 0, 'max' => 1000, 'step' => 50 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-duration: {{SIZE}}ms;' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- قاب ---------------- */

	private function register_frame_style(): void {
		$this->start_controls_section( 'section_style_frame', [
			'label' => esc_html__( 'قاب آیکون', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'shape', [
			'label'        => esc_html__( 'شکل', 'tekto-core' ),
			'type'         => Controls_Manager::CHOOSE,
			'default'      => 'none',
			'toggle'       => false,
			'options'      => [
				'none'    => [ 'title' => esc_html__( 'بدون قاب (طرح)', 'tekto-core' ), 'icon' => 'eicon-ban' ],
				'circle'  => [ 'title' => esc_html__( 'دایره', 'tekto-core' ), 'icon' => 'eicon-circle-o' ],
				'rounded' => [ 'title' => esc_html__( 'گوشه‌گرد', 'tekto-core' ), 'icon' => 'eicon-square' ],
				'square'  => [ 'title' => esc_html__( 'مربع', 'tekto-core' ), 'icon' => 'eicon-stop' ],
			],
			'prefix_class' => 'tk-social-shape-',
		] );

		$this->add_responsive_control( 'frame_size', [
			'label'      => esc_html__( 'اندازهٔ قاب', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 160 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-frame: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'shape!' => 'none' ],
		] );

		$this->add_responsive_control( 'frame_radius', [
			'label'      => esc_html__( 'گردی', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-radius: {{SIZE}}{{UNIT}};', '{{WRAPPER}} .tk-social__link' => '--tk-social-r: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'shape' => 'rounded' ],
		] );

		// رنگ حاشیه به متغیر می‌رود (نه border-color مستقیم) تا هاور و
		// ذخیره‌شده بتوانند عوضش کنند و در هاور بی‌رنگ نشود
		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'frame_border',
			'selector'       => '{{WRAPPER}} .tk-social__link',
			'fields_options' => [
				'color' => [ 'selectors' => [ '{{SELECTOR}}' => '--tk-social-edge: {{VALUE}};' ] ],
			],
		] );

		$this->start_controls_tabs( 'frame_tabs', [ 'separator' => 'before' ] );

		$states = [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '--tk-social-bg', '--tk-social-edge' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), '--tk-social-bg-hover', '--tk-social-edge-hover' ],
			'active' => [ esc_html__( 'ذخیره‌شده', 'tekto-core' ), '--tk-social-bg-on', '--tk-social-edge-on' ],
		];

		foreach ( $states as $state => [ $label, $bg, $edge ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;

			$this->start_controls_tab( 'frame_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'frame_bg' . $suffix, [
				'label'     => esc_html__( 'پس‌زمینهٔ کادر', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .tk-social__link' => $bg . ': {{VALUE}};' ],
			] );

			$this->add_control( 'frame_edge_color' . $suffix, [
				'label'       => esc_html__( 'رنگ حاشیهٔ کادر', 'tekto-core' ),
				'type'        => Controls_Manager::COLOR,
				'description' => 'normal' === $state ? esc_html__( 'حاشیه با «نوع حاشیه» بالا دیده می‌شود.', 'tekto-core' ) : '',
				'selectors'   => [ '{{WRAPPER}} .tk-social__link' => $edge . ': {{VALUE}};' ],
			] );

			if ( 'normal' === $state ) {
				$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
					'name'     => 'frame_shadow',
					'selector' => '{{WRAPPER}} .tk-social__link',
				] );
			} elseif ( 'hover' === $state ) {
				$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
					'name'     => 'frame_shadow_hover',
					'label'    => esc_html__( 'سایهٔ هاور', 'tekto-core' ),
					'selector' => self::hover(),
				] );
			}

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* ---------------- جداکننده ---------------- */

	private function register_sep_style(): void {
		$this->start_controls_section( 'section_style_sep', [
			'label'     => esc_html__( 'خط جداکننده', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_sep' => 'yes' ],
		] );

		$this->add_control( 'sep_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-social' => '--tk-social-sep-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'sep_width', [
			'label'      => esc_html__( 'ضخامت', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 8 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-sep-w: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'sep_height', [
			'label'      => esc_html__( 'طول', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', '%' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-sep-h: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- نام ---------------- */

	private function register_label_style(): void {
		$this->start_controls_section( 'section_style_label', [
			'label'     => esc_html__( 'نام شبکه', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'label_mode' => 'text' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'label_typography',
			'selector' => '{{WRAPPER}} .tk-social__label',
		] );

		$this->add_control( 'label_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-social__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'label_color_hover', [
			'label'     => esc_html__( 'رنگ هاور', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-social__link:hover .tk-social__label, {{WRAPPER}} .tk-social__link:focus-visible .tk-social__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'label_gap', [
			'label'      => esc_html__( 'فاصله از آیکون', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-social' => '--tk-social-label-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'label_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی دکمه', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'description' => esc_html__( 'برای دکمه‌های قرصیِ «آیکون و نام» همراه پس‌زمینه.', 'tekto-core' ),
			'selectors'  => [ '{{WRAPPER}} .tk-social--label-text .tk-social__link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- راهنمای هاور ---------------- */

	private function register_tooltip_style(): void {
		$this->start_controls_section( 'section_style_tooltip', [
			'label'     => esc_html__( 'راهنمای هاور', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'label_mode' => 'tooltip' ],
		] );

		$this->add_control( 'tooltip_position', [
			'label'        => esc_html__( 'جا', 'tekto-core' ),
			'type'         => Controls_Manager::CHOOSE,
			'default'      => 'top',
			'toggle'       => false,
			'options'      => [
				'top'    => [ 'title' => esc_html__( 'بالا', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'bottom' => [ 'title' => esc_html__( 'پایین', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'prefix_class' => 'tk-social-tip-',
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'tooltip_typography',
			'selector' => '{{WRAPPER}} .tk-social__link[data-tooltip]::after',
		] );

		$this->add_control( 'tooltip_color', [
			'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-social' => '--tk-social-tip-color: {{VALUE}};' ],
		] );

		$this->add_control( 'tooltip_bg', [
			'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-social' => '--tk-social-tip-bg: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}
}
