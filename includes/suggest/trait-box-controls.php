<?php
namespace Tekto_Core\Suggest;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Tekto_Core\Integrations\Jet_Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های «محصولات پیشنهادی» — مشترک ویجت مستقل (پیشوند خالی) و ویجت
 * «توضیحات و محتوا» (پیشوند suggest_).
 */
trait Box_Controls {

	/** تنظیمات خام → گزینه‌های Box::render */
	public static function suggest_options( array $s, string $p = '' ): array {
		$on = static function ( string $key, bool $default ) use ( $s, $p ): bool {
			return array_key_exists( $p . $key, $s ) ? 'yes' === $s[ $p . $key ] : $default;
		};
		$steps = [];
		foreach ( Finder::STEPS as $step ) {
			if ( $on( 'step_' . $step, true ) ) {
				$steps[] = $step;
			}
		}
		$title = isset( $s[ $p . 'title' ] ) && is_scalar( $s[ $p . 'title' ] ) ? trim( (string) $s[ $p . 'title' ] ) : __( 'محصولات پیشنهادی', 'tekto-core' );

		return [
			'title'          => $title,
			'show_title'     => $on( 'show_title', true ),
			'listing'        => absint( $s[ $p . 'listing_id' ] ?? 0 ),
			'listing_mobile' => absint( $s[ $p . 'listing_mobile' ] ?? 0 ),
			'steps'          => $steps,
		];
	}

	/** انتخاب قالب، عنوان و مراحل انتخاب محصول (داخل یک بخش باز) */
	private function suggest_content_controls( string $p = '', array $condition = [] ): void {
		$c       = static function ( array $more = [] ) use ( $condition ): array {
			return $condition || $more ? [ 'condition' => $condition + $more ] : [];
		};
		$options = Jet_Engine::listing_options( 'product' );

		$this->add_control( $p . 'listing_id', [
			'label'       => esc_html__( 'قالب محصول (جت‌انجین)', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'options'     => $options,
			'description' => esc_html__( 'یک Listing با منبع «Products». مثل طرح: تصویر کنار عنوان و قیمت.', 'tekto-core' ),
		] + $c() );

		$this->add_control( $p . 'listing_mobile', [
			'label'       => esc_html__( 'قالب موبایل (اختیاری)', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'options'     => $options,
			'description' => esc_html__( 'خالی = همان قالب. مثلاً نسخهٔ عمودی (تصویر بالا) برای موبایل.', 'tekto-core' ),
		] + $c() );

		$this->add_control( $p . 'show_title', [
			'label'     => esc_html__( 'عنوان روی قاب', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] + $c() );

		$this->add_control( $p . 'title', [
			'label'   => esc_html__( 'متن عنوان', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'محصولات پیشنهادی', 'tekto-core' ),
			'dynamic' => [ 'active' => true ],
		] + $c( [ $p . 'show_title' => 'yes' ] ) );

		$this->add_control( $p . 'steps_heading', [
			'label'     => esc_html__( 'انتخاب محصول (به ترتیب)', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] + $c() );

		foreach ( [
			'manual' => [ esc_html__( '۱. انتخاب دستی در ویرایش نوشته', 'tekto-core' ), esc_html__( 'کادر «محصول پیشنهادی» کنار ویرایشگر نوشته.', 'tekto-core' ) ],
			'auto'   => [ esc_html__( '۲. تشخیص خودکار از عنوان', 'tekto-core' ), esc_html__( 'دسته‌ها و محصولات هم‌نام با عنوان نوشته؛ یک بار محاسبه و ذخیره می‌شود.', 'tekto-core' ) ],
			'random' => [ esc_html__( '۳. یک محصول تصادفی', 'tekto-core' ), esc_html__( 'وقتی مراحل قبل محصول موجودی نداشتند.', 'tekto-core' ) ],
		] as $step => [ $label, $desc ] ) {
			$this->add_control( $p . 'step_' . $step, [
				'label'       => $label,
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => $desc,
			] + $c() );
		}

		$this->add_control( $p . 'steps_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'فقط محصولات موجود و قابل‌نمایش؛ هر بار یکی از نامزدهای همان مرحله به‌صورت تصادفی. اگر سایت کش صفحه دارد، تا پاک شدن کش همان محصول می‌ماند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] + $c() );
	}

	/** بخش‌های استایل قاب و عنوان */
	private function suggest_style_controls( string $p = '', array $condition = [], bool $spacing = false ): void {
		$w    = '{{WRAPPER}} .tk-sg';
		$args = static function ( string $label ) use ( $condition ): array {
			return [ 'label' => $label, 'tab' => Controls_Manager::TAB_STYLE ] + ( $condition ? [ 'condition' => $condition ] : [] );
		};
		$px = static function ( int $min, int $max ): array {
			return [ 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => $min, 'max' => $max ] ] ];
		};

		/* قاب */
		$this->start_controls_section( $p . 'section_style_frame', $args( esc_html__( 'محصول پیشنهادی: قاب', 'tekto-core' ) ) );
		if ( $spacing ) {
			$this->add_responsive_control( $p . 'space_top', [ 'label' => esc_html__( 'فاصله از متن بالا', 'tekto-core' ), 'selectors' => [ $w => '--tk-sg-space-top: {{SIZE}}{{UNIT}};' ] ] + $px( 0, 160 ) );
			$this->add_responsive_control( $p . 'space_bottom', [ 'label' => esc_html__( 'فاصله از متن پایین', 'tekto-core' ), 'selectors' => [ $w => '--tk-sg-space-bottom: {{SIZE}}{{UNIT}};' ] ] + $px( 0, 160 ) );
		}
		$this->add_control( $p . 'frame_bg', [ 'label' => esc_html__( 'پس‌زمینه', 'tekto-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ $w => '--tk-sg-bg: {{VALUE}};' ], 'separator' => $spacing ? 'before' : 'default' ] );
		$this->add_control( $p . 'frame_style', [
			'label'     => esc_html__( 'نوع حاشیه', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				''       => esc_html__( 'پیش‌فرض (ممتد)', 'tekto-core' ),
				'dashed' => esc_html__( 'خط‌چین', 'tekto-core' ),
				'dotted' => esc_html__( 'نقطه‌چین', 'tekto-core' ),
				'double' => esc_html__( 'دوخطی', 'tekto-core' ),
				'none'   => esc_html__( 'بدون حاشیه', 'tekto-core' ),
			],
			'selectors' => [ $w => '--tk-sg-edge-style: {{VALUE}};' ],
		] );
		$this->add_control( $p . 'frame_edge_w', [ 'label' => esc_html__( 'ضخامت حاشیه', 'tekto-core' ), 'selectors' => [ $w => '--tk-sg-edge-w: {{SIZE}}{{UNIT}};' ], 'condition' => [ $p . 'frame_style!' => 'none' ] ] + $px( 0, 10 ) );
		$this->add_control( $p . 'frame_edge_c', [ 'label' => esc_html__( 'رنگ حاشیه', 'tekto-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ $w => '--tk-sg-edge: {{VALUE}};' ], 'condition' => [ $p . 'frame_style!' => 'none' ] ] );
		$this->add_responsive_control( $p . 'frame_radius', [ 'label' => esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), 'selectors' => [ $w => '--tk-sg-radius: {{SIZE}}{{UNIT}};' ] ] + $px( 0, 60 ) );
		$this->add_responsive_control( $p . 'frame_pad', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'selectors'  => [ $w => '--tk-sg-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => $p . 'frame_shadow', 'selector' => $w . ' .tk-sg__frame' ] );
		$this->end_controls_section();

		/* عنوان */
		$this->start_controls_section( $p . 'section_style_title', $args( esc_html__( 'محصول پیشنهادی: عنوان', 'tekto-core' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => $p . 'title_typo', 'selector' => $w . ' .tk-sg__title > span' ] );
		$this->add_control( $p . 'title_color', [ 'label' => esc_html__( 'رنگ', 'tekto-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ $w => '--tk-sg-title-color: {{VALUE}};' ] ] );
		$this->add_control( $p . 'title_bg', [
			'label'       => esc_html__( 'زمینهٔ پشت عنوان', 'tekto-core' ),
			'type'        => Controls_Manager::COLOR,
			'selectors'   => [ $w => '--tk-sg-title-bg: {{VALUE}};' ],
			'description' => esc_html__( 'هم‌رنگ زمینهٔ صفحه، تا خط قاب پشت عنوان قطع شود.', 'tekto-core' ),
		] );
		$this->add_responsive_control( $p . 'title_align', [
			'label'     => esc_html__( 'جا', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط (طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ $w => '--tk-sg-title-align: {{VALUE}};' ],
		] );
		$this->add_responsive_control( $p . 'title_inset', [ 'label' => esc_html__( 'فاصله از گوشهٔ قاب', 'tekto-core' ), 'selectors' => [ $w => '--tk-sg-title-inset: {{SIZE}}{{UNIT}};' ] ] + $px( 0, 120 ) );
		$this->add_responsive_control( $p . 'title_pad', [
			'label'      => esc_html__( 'فاصلهٔ دو طرف متن', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ $w => '--tk-sg-title-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}
}
