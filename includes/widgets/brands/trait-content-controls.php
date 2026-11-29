<?php
namespace Tekto_Core\Widgets\Brands;

use Elementor\Controls_Manager;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا. نام کنترل‌ها در tests/fixtures/brands-controls.txt.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_heading', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ) ] );

		$this->add_control( 'title', [
			'label'       => esc_html__( 'عنوان', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'برند های معتبر', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
		] );

		$this->add_control( 'title_tag', [
			'label'   => esc_html__( 'تگ HTML', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ],
		] );

		$this->add_brand_icon_controls( 'icon', __( 'نشان (طرح تکتو)', 'tekto-core' ), true );

		$this->end_controls_section();

		$this->start_controls_section( 'section_brands', [ 'label' => esc_html__( 'برندها', 'tekto-core' ) ] );

		$taxonomy = Brands_Source::taxonomy();

		if ( '' === $taxonomy ) {
			$this->add_control( 'brands_missing', [
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'برندی پیدا نشد. ووکامرس ۹٫۶ به بعد برند را خودش دارد (محصولات ← برندها).', 'tekto-core' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
			] );
		}

		$this->add_control( 'brands', [
			'label'       => esc_html__( 'برندها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => '' !== $taxonomy ? Terms::hierarchical_options( $taxonomy ) : [],
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید. خالی = همهٔ برندها. تصویر هر برند از محصولات ← برندها می‌آید.', 'tekto-core' ),
		] );

		$this->add_control( 'brands_order', [
			'label'   => esc_html__( 'ترتیب', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'name',
			'options' => [
				'name'     => esc_html__( 'الفبایی', 'tekto-core' ),
				'count'    => esc_html__( 'بیشترین محصول', 'tekto-core' ),
				'selected' => esc_html__( 'به ترتیب انتخاب بالا', 'tekto-core' ),
			],
		] );

		$this->add_control( 'hide_empty', [
			'label'   => esc_html__( 'پنهان کردن برند بی‌محصول', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'only_with_logo', [
			'label'       => esc_html__( 'فقط برندهای دارای لوگو', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'خاموش = برند بدون لوگو با نامش نمایش داده می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'limit', [
			'label'       => esc_html__( 'حداکثر تعداد', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'default'     => 0,
			'description' => esc_html__( 'صفر = همه.', 'tekto-core' ),
		] );

		$this->add_control( 'image_size', [
			'label'   => esc_html__( 'اندازهٔ تصویر', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'medium',
			'options' => [
				'thumbnail'    => esc_html__( 'کوچک', 'tekto-core' ),
				'medium'       => esc_html__( 'متوسط', 'tekto-core' ),
				'medium_large' => esc_html__( 'متوسط بزرگ', 'tekto-core' ),
				'full'         => esc_html__( 'اصلی', 'tekto-core' ),
			],
		] );

		$this->add_control( 'link_mode', [
			'label'     => esc_html__( 'لینک هر برند', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'archive',
			'separator' => 'before',
			'options'   => [
				'archive' => esc_html__( 'صفحهٔ برند', 'tekto-core' ),
				'pattern' => esc_html__( 'الگوی دلخواه (مثلاً فروشگاه با فیلتر برند)', 'tekto-core' ),
				'none'    => esc_html__( 'بدون لینک', 'tekto-core' ),
			],
		] );

		$this->add_control( 'link_pattern', [
			'label'       => esc_html__( 'الگوی لینک', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '/shop/?brand={slug}',
			'description' => esc_html__( '{slug} نامک برند و {id} شناسهٔ آن می‌شود.', 'tekto-core' ),
			'label_block' => true,
			'condition'   => [ 'link_mode' => 'pattern' ],
		] );

		$this->add_control( 'new_tab', [
			'label'     => esc_html__( 'باز شدن در تب جدید', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'link_mode!' => 'none' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_slider', [ 'label' => esc_html__( 'اسلایدر', 'tekto-core' ) ] );

		$this->add_control( 'highlight', [
			'label'   => esc_html__( 'برند پررنگ', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'center',
			'options' => [
				'center' => esc_html__( 'برند وسط (و هاور) — طبق طرح', 'tekto-core' ),
				'hover'  => esc_html__( 'فقط هنگام هاور', 'tekto-core' ),
				'none'   => esc_html__( 'همه رنگی', 'tekto-core' ),
			],
		] );

		$this->add_responsive_control( 'slides_per_view', [
			'label'          => esc_html__( 'تعداد در نما', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 12,
			'step'           => 0.1,
			'default'        => Config::PER_VIEW_DEFAULTS['desktop'],
			'tablet_default' => Config::PER_VIEW_DEFAULTS['tablet'],
			'mobile_default' => Config::PER_VIEW_DEFAULTS['mobile'],
			'description'    => esc_html__( 'با «برند وسط»، عدد فرد قرینه‌تر است.', 'tekto-core' ),
			'selectors'      => [ '{{WRAPPER}} .tk-brands' => '--tk-brands-per-view: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'space_between', [
			'label'          => esc_html__( 'فاصله', 'tekto-core' ),
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => [ 'size' => Config::GAP_DEFAULTS['desktop'], 'unit' => 'px' ],
			'tablet_default' => [ 'size' => Config::GAP_DEFAULTS['tablet'], 'unit' => 'px' ],
			'mobile_default' => [ 'size' => Config::GAP_DEFAULTS['mobile'], 'unit' => 'px' ],
			'selectors'      => [ '{{WRAPPER}} .tk-brands' => '--tk-brands-gap: {{SIZE}}px;' ],
		] );

		$this->add_control( 'loop', [
			'label'   => esc_html__( 'چرخشی', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'autoplay', [
			'label'   => esc_html__( 'پخش خودکار', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'autoplay_delay', [
			'label'     => esc_html__( 'فاصلهٔ پخش (میلی‌ثانیه)', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1000,
			'step'      => 500,
			'default'   => 3000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'speed', [
			'label'   => esc_html__( 'سرعت حرکت (میلی‌ثانیه)', 'tekto-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 100,
			'step'    => 50,
			'default' => 600,
		] );

		$this->add_control( 'show_arrows', [
			'label'     => esc_html__( 'فلش‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		$this->add_brand_icon_controls( 'prev_icon', __( 'فلش قبلی (طرح تکتو)', 'tekto-core' ), false, [ 'show_arrows' => 'yes' ] );
		$this->add_brand_icon_controls( 'next_icon', __( 'فلش بعدی (طرح تکتو)', 'tekto-core' ), false, [ 'show_arrows' => 'yes' ] );

		$this->end_controls_section();
	}

	private function add_brand_icon_controls( string $prefix, string $design_label, bool $allow_none, array $condition = [] ): void {
		$options = [ 'design' => esc_html( $design_label ), 'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ) ];
		if ( $allow_none ) {
			$options = [ 'none' => esc_html__( 'بدون آیکون', 'tekto-core' ) ] + $options;
		}

		$this->add_control( $prefix . '_type', [
			'label'     => esc_html( $allow_none ? __( 'آیکون', 'tekto-core' ) : $design_label ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'options'   => $options,
			'condition' => $condition,
		] );

		$this->add_control( $prefix, [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => $condition + [ $prefix . '_type' => 'custom' ],
		] );
	}
}
