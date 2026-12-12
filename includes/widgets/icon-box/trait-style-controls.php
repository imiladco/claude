<?php
namespace Tekto_Core\Widgets\Icon_Box;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل. پیش‌فرض‌های طرح در assets/css/widgets/icon-box.css به‌صورت
 * متغیر CSS است و کنترل‌ها فقط همان متغیرها را عوض می‌کنند؛ پس هر کنترلِ
 * خالی یعنی «طرح تکتو» و پاک‌کردنش همیشه به طرح برمی‌گردد.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_layout_style();
		$this->register_box_style();
		$this->register_icon_style();
		$this->register_stat_style();
		$this->register_title_style();
		$this->register_desc_style();
	}

	/**
	 * «باکس‌های آیکون» (تکرارشونده) همین تب را برای هر آیتم بازمی‌گیرد. آن‌جا
	 * نوع آیکون و متن‌ها در هر آیتم جداست، پس شرط‌های وابسته به آن‌ها برداشته
	 * می‌شود؛ عرض/جای باکس و هم‌قدی را چیدمان فهرست تعیین می‌کند.
	 */
	protected function ib_list(): bool {
		return false;
	}

	private function ib_when( array $condition ): array {
		return $this->ib_list() ? [] : $condition;
	}

	/** حالت هاور کل باکس (با فوکوس صفحه‌کلید هم) */
	private static function hover( string $inner = '' ): string {
		return '{{WRAPPER}} .tk-ib:hover' . $inner . ', {{WRAPPER}} .tk-ib:focus-within' . $inner;
	}

	/* ---------------- چیدمان (فلکس) ---------------- */

	private function register_layout_style(): void {
		$this->start_controls_section( 'section_style_layout', [
			'label' => $this->ib_list() ? esc_html__( 'چیدمان داخل هر آیتم (فلکس)', 'tekto-core' ) : esc_html__( 'چیدمان (فلکس)', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'layout', [
			'label'                => esc_html__( 'جای آیکون', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ مثلاً دسکتاپ کنار متن، موبایل بالای متن. تراز و چینش متن هم متناسب با آن تنظیم می‌شود و پایین‌تر قابل تغییر است.', 'tekto-core' ),
			'options'              => [
				'start'  => [ 'title' => esc_html__( 'ابتدا (کنار متن)', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'top'    => [ 'title' => esc_html__( 'بالا', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'end'    => [ 'title' => esc_html__( 'انتها (کنار متن)', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'bottom' => [ 'title' => esc_html__( 'پایین', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'selectors_dictionary' => [
				'start'  => '--tk-ib-dir: row; --tk-ib-items: center; --tk-ib-text-align: start;',
				'end'    => '--tk-ib-dir: row-reverse; --tk-ib-items: center; --tk-ib-text-align: start;',
				'top'    => '--tk-ib-dir: column; --tk-ib-items: center; --tk-ib-text-align: center;',
				'bottom' => '--tk-ib-dir: column-reverse; --tk-ib-items: center; --tk-ib-text-align: center;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ib' => '{{VALUE}}' ],
		] );

		$this->add_control( 'heading_layout_align', [
			'label'     => esc_html__( 'تراز', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'justify', [
			'label'       => esc_html__( 'چینش در محور اصلی', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( 'justify-content — آیکون کنار متن: افقی؛ آیکون بالا/پایین: عمودی (با حداقل ارتفاع دیده می‌شود).', 'tekto-core' ),
			'options'     => [
				'flex-start'    => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-start-h' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-center-h' ],
				'flex-end'      => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-end-h' ],
				'space-between' => [ 'title' => esc_html__( 'دو طرف', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-between-h' ],
				'space-around'  => [ 'title' => esc_html__( 'فاصلهٔ اطراف', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-around-h' ],
				'space-evenly'  => [ 'title' => esc_html__( 'فاصلهٔ یکسان', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-evenly-h' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-justify: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'items', [
			'label'       => esc_html__( 'تراز در محور فرعی', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( 'align-items — آیکون کنار متن: بالا/وسط/پایینِ متن؛ آیکون بالا: راست/وسط/چپ.', 'tekto-core' ),
			'options'     => [
				'flex-start' => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-start-v' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-center-v' ],
				'flex-end'   => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-end-v' ],
				'stretch'    => [ 'title' => esc_html__( 'کشیده', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-stretch-v' ],
				'baseline'   => [ 'title' => esc_html__( 'خط پایهٔ متن', 'tekto-core' ), 'icon' => 'eicon-text-align-justify' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-items: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'media_align', [
			'label'       => esc_html__( 'تراز جداگانهٔ آیکون', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( 'align-self — فقط آیکون را جابه‌جا می‌کند، متن سر جایش می‌ماند.', 'tekto-core' ),
			'options'     => [
				'flex-start' => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-start-v' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-center-v' ],
				'flex-end'   => [ 'title' => esc_html__( 'انتها', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-end-v' ],
				'stretch'    => [ 'title' => esc_html__( 'کشیده', 'tekto-core' ), 'icon' => 'eicon-flex eicon-align-stretch-v' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-ib__media' => 'align-self: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'wrap', [
			'label'       => esc_html__( 'شکستن خط', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( 'flex-wrap — با «بشکند» وقتی جا تنگ است متن زیر آیکون می‌رود.', 'tekto-core' ),
			'options'     => [
				'nowrap'       => [ 'title' => esc_html__( 'نشکند', 'tekto-core' ), 'icon' => 'eicon-flex eicon-nowrap' ],
				'wrap'         => [ 'title' => esc_html__( 'بشکند', 'tekto-core' ), 'icon' => 'eicon-flex eicon-wrap' ],
				'wrap-reverse' => [ 'title' => esc_html__( 'برعکس بشکند', 'tekto-core' ), 'icon' => 'eicon-arrow-up' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-wrap: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'text_align', [
			'label'     => esc_html__( 'چینش متن', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'start'   => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-text-align-right' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
				'end'     => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-text-align-left' ],
				'justify' => [ 'title' => esc_html__( 'هم‌تراز', 'tekto-core' ), 'icon' => 'eicon-text-align-justify' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-text-align: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_layout_spacing', [
			'label'     => esc_html__( 'فاصله‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'gap', [
			'label'      => esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ], 'em' => [ 'min' => 0, 'max' => 8, 'step' => 0.1 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'body_gap', [
			'label'      => esc_html__( 'فاصلهٔ عنوان و توضیح', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ], 'em' => [ 'min' => 0, 'max' => 5, 'step' => 0.1 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-body-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_layout_size', [
			'label'     => esc_html__( 'اندازه', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		if ( ! $this->ib_list() ) {
			$this->add_responsive_control( 'box_width', [
				'label'      => esc_html__( 'عرض باکس', 'tekto-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'vw' ],
				'range'      => [ 'px' => [ 'min' => 80, 'max' => 1200 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
				'selectors'  => [ '{{WRAPPER}} .tk-ib' => 'width: {{SIZE}}{{UNIT}};' ],
			] );

			$this->add_responsive_control( 'box_position', [
				'label'                => esc_html__( 'جای باکس', 'tekto-core' ),
				'type'                 => Controls_Manager::CHOOSE,
				'description'          => esc_html__( 'وقتی عرض باکس از ستون کمتر است.', 'tekto-core' ),
				'options'              => [
					'start'  => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
					'center' => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
					'end'    => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				],
				'selectors_dictionary' => [
					'start'  => 'margin-inline-start: 0; margin-inline-end: auto;',
					'center' => 'margin-inline: auto;',
					'end'    => 'margin-inline-start: auto; margin-inline-end: 0;',
				],
				'selectors'            => [ '{{WRAPPER}} .tk-ib' => '{{VALUE}}' ],
			] );
		}

		$this->add_responsive_control( 'min_height', [
			'label'      => esc_html__( 'حداقل ارتفاع', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 600 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );

		if ( ! $this->ib_list() ) {
			$this->add_control( 'full_height', [
				'label'        => esc_html__( 'هم‌قد با ستون', 'tekto-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'description'  => esc_html__( 'چند باکس کنار هم در یک ردیف هم‌ارتفاع می‌شوند.', 'tekto-core' ),
				'return_value' => 'yes',
				'selectors'    => [ '{{WRAPPER}}, {{WRAPPER}} > .elementor-widget-container, {{WRAPPER}} .tk-ib' => 'height: 100%;' ],
			] );
		}

		$this->add_responsive_control( 'body_size', [
			'label'                => esc_html__( 'عرض بخش متن', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'auto' => [ 'title' => esc_html__( 'به اندازهٔ محتوا', 'tekto-core' ), 'icon' => 'eicon-shrink' ],
				'grow' => [ 'title' => esc_html__( 'پر کردن فضای باقی‌مانده', 'tekto-core' ), 'icon' => 'eicon-grow' ],
			],
			'selectors_dictionary' => [
				'auto' => '--tk-ib-body-flex: 0 1 auto;',
				'grow' => '--tk-ib-body-flex: 1 1 0%;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ib' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'body_max_width', [
			'label'      => esc_html__( 'حداکثر عرض متن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'ch' ],
			'range'      => [ 'px' => [ 'min' => 60, 'max' => 900 ], 'ch' => [ 'min' => 10, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib__body' => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'body_justify', [
			'label'       => esc_html__( 'تراز عمودی متن', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'description' => esc_html__( 'وقتی بخش متن از محتوایش بلندتر است (تراز «کشیده» یا هم‌قد با ستون).', 'tekto-core' ),
			'options'     => [
				'flex-start'    => [ 'title' => esc_html__( 'بالا', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-v-align-middle' ],
				'flex-end'      => [ 'title' => esc_html__( 'پایین', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
				'space-between' => [ 'title' => esc_html__( 'دو سر', 'tekto-core' ), 'icon' => 'eicon-v-align-stretch' ],
			],
			'selectors'   => [ '{{WRAPPER}} .tk-ib__body' => 'justify-content: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- باکس ---------------- */

	private function register_box_style(): void {
		$this->start_controls_section( 'section_style_box', [
			'label' => $this->ib_list() ? esc_html__( 'هر آیتم', 'tekto-core' ) : esc_html__( 'باکس', 'tekto-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'box_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'box_border',
			'selector' => '{{WRAPPER}} .tk-ib',
		] );

		$this->add_responsive_control( 'box_radius', [
			'label'      => esc_html__( 'گردی گوشه‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'box_tabs' );

		$this->start_controls_tab( 'box_tab_normal', [ 'label' => esc_html__( 'عادی', 'tekto-core' ) ] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => 'box_bg',
			'types'    => [ 'classic', 'gradient' ],
			'exclude'  => [ 'image' ],
			'selector' => '{{WRAPPER}} .tk-ib',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .tk-ib',
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'box_tab_hover', [ 'label' => esc_html__( 'هاور', 'tekto-core' ) ] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => 'box_bg_hover',
			'types'    => [ 'classic', 'gradient' ],
			'exclude'  => [ 'image' ],
			'selector' => self::hover(),
		] );

		$this->add_control( 'box_border_color_hover', [
			'label'     => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ self::hover() => 'border-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'box_shadow_hover',
			'selector' => self::hover(),
		] );

		$this->add_control( 'box_hover_lift', [
			'label'      => esc_html__( 'بالا آمدن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-lift: -{{SIZE}}px;' ],
		] );

		$this->add_control( 'box_hover_scale', [
			'label'     => esc_html__( 'بزرگ‌نمایی', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.9, 'max' => 1.15, 'step' => 0.01 ] ],
			'selectors' => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-scale: {{SIZE}};' ],
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control( 'transition', [
			'label'      => esc_html__( 'مدت انیمیشن هاور', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'ms' ],
			'range'      => [ 'ms' => [ 'min' => 0, 'max' => 1500, 'step' => 50 ] ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-duration: {{SIZE}}ms;' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- آیکون ---------------- */

	private function register_icon_style(): void {
		$this->start_controls_section( 'section_style_icon', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => $this->ib_when( [ 'media_type!' => [ 'none', 'stat' ] ] ),
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => esc_html__( 'اندازه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 240 ], 'em' => [ 'min' => 0.5, 'max' => 12, 'step' => 0.1 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-icon-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'icon_stroke', [
			'label'     => esc_html__( 'ضخامت خط', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.05 ] ],
			'selectors' => [ '{{WRAPPER}} .tk-ib__icon svg' => 'stroke-width: {{SIZE}};' ],
			'condition' => $this->ib_when( [ 'media_type' => 'design' ] ),
		] );

		$this->add_control( 'icon_rotate', [
			'label'      => esc_html__( 'چرخش', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'deg' ],
			'range'      => [ 'deg' => [ 'min' => -180, 'max' => 180 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-icon-rotate: {{SIZE}}deg;' ],
		] );

		$this->add_responsive_control( 'image_radius', [
			'label'      => esc_html__( 'گردی تصویر', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib__image' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			'condition'  => $this->ib_when( [ 'media_type' => 'image' ] ),
		] );

		$this->add_control( 'icon_hover_animation', [
			'label'        => esc_html__( 'انیمیشن هاور', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => '',
			'description'  => esc_html__( 'با رفتن ماوس روی کل باکس اجرا می‌شود.', 'tekto-core' ),
			'options'      => [
				''        => esc_html__( 'بدون انیمیشن', 'tekto-core' ),
				'lift'    => esc_html__( 'بالا آمدن', 'tekto-core' ),
				'grow'    => esc_html__( 'بزرگ شدن', 'tekto-core' ),
				'shrink'  => esc_html__( 'کوچک شدن', 'tekto-core' ),
				'rotate'  => esc_html__( 'چرخش کوتاه', 'tekto-core' ),
				'spin'    => esc_html__( 'یک دور کامل', 'tekto-core' ),
				'flip'    => esc_html__( 'ورق خوردن', 'tekto-core' ),
				'pulse'   => esc_html__( 'تپش', 'tekto-core' ),
				'shake'   => esc_html__( 'لرزش', 'tekto-core' ),
				'bounce'  => esc_html__( 'جهش', 'tekto-core' ),
			],
			'prefix_class' => 'tk-ib-anim-',
			'separator'    => 'before',
		] );

		$this->add_control( 'heading_icon_frame', [
			'label'     => esc_html__( 'قاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'frame_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'قاب با تعیین اندازه یا پس‌زمینه ظاهر می‌شود؛ آیکون همیشه وسط آن است.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_responsive_control( 'frame_size', [
			'label'      => esc_html__( 'اندازهٔ قاب', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 300 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib__media' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'frame_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی قاب', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib__media' => 'padding: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'frame_border',
			'selector' => '{{WRAPPER}} .tk-ib__media',
		] );

		$this->add_responsive_control( 'frame_radius', [
			'label'      => esc_html__( 'گردی قاب', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib__media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'icon_tabs', [ 'separator' => 'before' ] );

		$states = [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '{{WRAPPER}} .tk-ib__icon', '{{WRAPPER}} .tk-ib__media' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), self::hover( ' .tk-ib__icon' ), self::hover( ' .tk-ib__media' ) ],
		];

		foreach ( $states as $state => [ $label, $icon, $frame ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;

			$this->start_controls_tab( 'icon_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'icon_color' . $suffix, [
				'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $icon => 'color: {{VALUE}};' ],
				'condition' => $this->ib_when( [ 'media_type!' => 'image' ] ),
			] );

			$this->add_control( 'icon_accent' . $suffix, [
				'label'       => esc_html__( 'رنگ تأکید', 'tekto-core' ),
				'type'        => Controls_Manager::COLOR,
				'description' => 'normal' === $state ? esc_html__( 'بخش دوم آیکون‌های دورنگ طرح (تیک سپر، دکمه‌های کارت…).', 'tekto-core' ) : '',
				'selectors'   => [ $icon => '--tk-icon-accent: {{VALUE}};' ],
				'condition'   => $this->ib_when( [ 'media_type' => 'design' ] ),
			] );

			$this->add_group_control( Group_Control_Background::get_type(), [
				'name'     => 'frame_bg' . $suffix,
				'label'    => esc_html__( 'پس‌زمینهٔ قاب', 'tekto-core' ),
				'types'    => [ 'classic', 'gradient' ],
				'exclude'  => [ 'image' ],
				'selector' => $frame,
			] );

			$this->add_control( 'frame_edge_color' . $suffix, [
				'label'     => esc_html__( 'رنگ حاشیهٔ قاب', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $frame => 'border-color: {{VALUE}};' ],
			] );

			$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
				'name'     => 'frame_shadow' . $suffix,
				'selector' => $frame,
			] );

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* ---------------- عدد (آمار) ---------------- */

	private function register_stat_style(): void {
		$this->start_controls_section( 'section_style_stat', [
			'label'     => $this->ib_list() ? esc_html__( 'عدد (آیتم‌های آماری)', 'tekto-core' ) : esc_html__( 'عدد', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => $this->ib_when( [ 'media_type' => 'stat' ] ),
		] );

		$this->add_responsive_control( 'stat_position', [
			'label'                => esc_html__( 'جای عدد', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( 'پیش‌فرض (طرح): کنار عنوان، روی یک خط پایه. توضیح همیشه زیر هر دو است.', 'tekto-core' ),
			'options'              => [
				'beside' => [ 'title' => esc_html__( 'کنار عنوان', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'above'  => [ 'title' => esc_html__( 'بالای عنوان', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'below'  => [ 'title' => esc_html__( 'زیر عنوان', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'selectors_dictionary' => [
				'beside' => '--tk-ib-head-dir: row; --tk-ib-head-items: baseline; --tk-ib-head-gap-auto: 16px;',
				'above'  => '--tk-ib-head-dir: column; --tk-ib-head-items: var(--tk-ib-head-h, center); --tk-ib-head-gap-auto: 4px;',
				'below'  => '--tk-ib-head-dir: column-reverse; --tk-ib-head-items: var(--tk-ib-head-h, center); --tk-ib-head-gap-auto: 4px;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ib' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'stat_align', [
			'label'                => esc_html__( 'تراز عدد و عنوان', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( 'پیش‌فرض: وسط. چینش توضیح در «چیدمان › چینش متن».', 'tekto-core' ),
			'options'              => [
				'start'  => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-text-align-right' ],
				'center' => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
				'end'    => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-text-align-left' ],
			],
			'selectors_dictionary' => [
				'start'  => '--tk-ib-head-justify: flex-start; --tk-ib-head-h: flex-start;',
				'center' => '--tk-ib-head-justify: center; --tk-ib-head-h: center;',
				'end'    => '--tk-ib-head-justify: flex-end; --tk-ib-head-h: flex-end;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ib' => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'stat_gap', [
			'label'      => esc_html__( 'فاصلهٔ عدد و عنوان', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ], 'em' => [ 'min' => 0, 'max' => 4, 'step' => 0.1 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib' => '--tk-ib-head-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'stat_typography',
			'label'    => esc_html__( 'تایپوگرافی عدد', 'tekto-core' ),
			'selector' => '{{WRAPPER}} .tk-ib__stat',
		] );

		$this->start_controls_tabs( 'stat_tabs' );

		foreach ( [ 'normal' => esc_html__( 'عادی', 'tekto-core' ), 'hover' => esc_html__( 'هاور باکس', 'tekto-core' ) ] as $state => $label ) {
			$sel = static fn( string $el ): string => 'hover' === $state ? self::hover( ' ' . $el ) : '{{WRAPPER}} ' . $el;
			$sfx = 'hover' === $state ? '_hover' : '';
			$this->start_controls_tab( 'stat_tab_' . $state, [ 'label' => $label ] );
			$this->add_control( 'stat_color' . $sfx, [
				'label'     => esc_html__( 'رنگ عدد', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $sel( '.tk-ib__stat' ) => 'color: {{VALUE}};' ],
			] );
			$this->add_control( 'affix_color' . $sfx, [
				'label'     => esc_html__( 'رنگ پیشوند و پسوند', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $sel( '.tk-ib__affix' ) => 'color: {{VALUE}};' ],
			] );
			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_responsive_control( 'affix_size', [
			'label'       => esc_html__( 'اندازهٔ پیشوند و پسوند', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'description' => esc_html__( 'em = نسبت به عدد.', 'tekto-core' ),
			'size_units'  => [ 'em', 'px' ],
			'range'       => [ 'em' => [ 'min' => 0.3, 'max' => 2, 'step' => 0.05 ], 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'separator'   => 'before',
			'selectors'   => [ '{{WRAPPER}} .tk-ib__affix' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'affix_gap', [
			'label'      => esc_html__( 'فاصلهٔ پیشوند/پسوند تا عدد', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ib__stat' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- عنوان و توضیح ---------------- */

	private function register_title_style(): void {
		$this->register_text_style( 'title', esc_html__( 'عنوان', 'tekto-core' ), '.tk-ib__title', [ 'title!' => '' ] );
	}

	private function register_desc_style(): void {
		$this->register_text_style( 'desc', esc_html__( 'توضیح', 'tekto-core' ), '.tk-ib__desc', [ 'description!' => '' ] );
	}

	private function register_text_style( string $p, string $label, string $el, array $condition ): void {
		$this->start_controls_section( 'section_style_' . $p, [
			'label'     => $label,
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => $this->ib_when( $condition ),
		] );

		$this->add_responsive_control( $p . '_display', [
			'label'                => esc_html__( 'نمایش', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( 'مثلاً توضیح را فقط در موبایل پنهان کنید.', 'tekto-core' ),
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show' => '--tk-ib-' . $p . '-display: initial;',
				'hide' => '--tk-ib-' . $p . '-display: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ib' => '{{VALUE}}' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => $p . '_typography',
			'selector' => '{{WRAPPER}} ' . $el,
		] );

		$this->add_group_control( Group_Control_Text_Shadow::get_type(), [
			'name'     => $p . '_shadow',
			'selector' => '{{WRAPPER}} ' . $el,
		] );

		$this->start_controls_tabs( $p . '_tabs' );

		$this->start_controls_tab( $p . '_tab_normal', [ 'label' => esc_html__( 'عادی', 'tekto-core' ) ] );
		$this->add_control( $p . '_color', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} ' . $el => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( $p . '_tab_hover', [ 'label' => esc_html__( 'هاور باکس', 'tekto-core' ) ] );
		$this->add_control( $p . '_color_hover', [
			'label'     => esc_html__( 'رنگ', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ self::hover( ' ' . $el ) => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( $p . '_lines', [
			'label'       => esc_html__( 'حداکثر تعداد خط', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 10,
			'separator'   => 'before',
			'description' => esc_html__( 'متن بلندتر با «…» کوتاه می‌شود؛ خالی = بدون محدودیت.', 'tekto-core' ),
			'selectors'   => [ '{{WRAPPER}} ' . $el => '--tk-ib-lines: {{VALUE}}; --tk-ib-box: -webkit-box; --tk-ib-overflow: hidden;' ],
		] );

		$this->add_responsive_control( $p . '_margin', [
			'label'      => esc_html__( 'فاصلهٔ بیرونی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} ' . $el => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}
}
