<?php
namespace Tekto_Core\Widgets\Toc;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: تیترها ← سربرگ و باز/بسته ← شماره‌ها ← رفتار.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_headings', [
			'label' => esc_html__( 'تیترها', 'tekto-core' ),
		] );

		$this->add_control( 'source', [
			'label'   => esc_html__( 'تیترها از', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'post',
			'options' => [
				'post' => esc_html__( 'محتوای مطلب (پیشنهادی)', 'tekto-core' ),
				'page' => esc_html__( 'همین صفحه (با جاوااسکریپت)', 'tekto-core' ),
			],
			'description' => esc_html__( 'محتوای مطلب: همان شناسه‌های ویجت «توضیحات و محتوا»، بدون جاوااسکریپت هم ساخته می‌شود. همین صفحه: تیترهای داخل بخش انتخابی صفحه (برای محتوای ساخته‌شده با المنتور).', 'tekto-core' ),
		] );

		$this->add_control( 'selector', [
			'label'       => esc_html__( 'بخش محتوا (CSS)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '.tk-ct__body',
			'description' => esc_html__( 'خالی = محتوای ویجت «توضیحات و محتوا» یا محتوای نوشتهٔ قالب. برای المنتور: یک کلاس به کانتینر محتوا بدهید.', 'tekto-core' ),
		] );

		$this->add_control( 'levels', [
			'label'       => esc_html__( 'سطح تیترها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'default'     => [ '2', '3' ],
			'options'     => [ '2' => 'H2', '3' => 'H3', '4' => 'H4' ],
			'description' => esc_html__( 'سطح‌های پایین‌تر زیرمجموعهٔ سطح بالاتر نمایش داده می‌شوند.', 'tekto-core' ),
		] );

		$this->add_control( 'min_items', [
			'label'       => esc_html__( 'حداقل تیتر برای نمایش', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 10,
			'default'     => 2,
			'description' => esc_html__( 'مطلب با تیتر کمتر فهرست ندارد.', 'tekto-core' ),
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_box', [
			'label' => esc_html__( 'سربرگ و باز/بسته', 'tekto-core' ),
		] );

		$this->add_control( 'title', [
			'label'   => esc_html__( 'عنوان', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'فهرست مطالب', 'tekto-core' ),
		] );

		$this->add_control( 'title_tag', [
			'label'   => esc_html__( 'تگ عنوان', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'div',
			'options' => [ 'div' => 'div', 'p' => 'p', 'span' => 'span', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4' ],
			'description' => esc_html__( 'H نزنید تا خودِ عنوان وارد فهرست‌ها و ساختار تیترهای صفحه نشود.', 'tekto-core' ),
		] );

		$this->add_control( 'icon_type', [
			'label'   => esc_html__( 'آیکون', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'design',
			'options' => [
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html__( 'فهرست (طرح تکتو)', 'tekto-core' ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
		] );

		$this->add_control( 'icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => [ 'icon_type' => 'custom' ],
		] );

		$this->add_control( 'collapsible', [
			'label'     => esc_html__( 'باز و بسته شدن', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		foreach ( [ 'desktop' => esc_html__( 'باز در دسکتاپ', 'tekto-core' ), 'tablet' => esc_html__( 'باز در تبلت', 'tekto-core' ), 'mobile' => esc_html__( 'باز در موبایل', 'tekto-core' ) ] as $device => $label ) {
			$this->add_control( 'open_' . $device, [
				'label'     => $label,
				'type'      => Controls_Manager::SWITCHER,
				'condition' => [ 'collapsible' => 'yes' ],
			] );
		}

		$this->end_controls_section();

		$this->start_controls_section( 'section_numbers', [
			'label' => esc_html__( 'شماره‌ها', 'tekto-core' ),
		] );

		$this->add_control( 'numbering', [
			'label'   => esc_html__( 'شماره‌گذاری', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'flat',
			'options' => [
				'flat'   => esc_html__( '۱. ۲. ۳. (طرح)', 'tekto-core' ),
				'nested' => esc_html__( '۱. و ۱.۱. برای زیرسطح‌ها', 'tekto-core' ),
				'none'   => esc_html__( 'بدون شماره', 'tekto-core' ),
			],
		] );

		$this->add_control( 'persian_digits', [
			'label'     => esc_html__( 'ارقام فارسی', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'numbering!' => 'none' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_behaviour', [
			'label' => esc_html__( 'رفتار', 'tekto-core' ),
		] );

		$this->add_control( 'offset', [
			'label'       => esc_html__( 'فاصله از بالای صفحه هنگام پرش (px)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 400,
			'placeholder' => '100',
			'description' => esc_html__( 'برای سربرگ چسبان سایت.', 'tekto-core' ),
		] );

		$this->add_control( 'scrollspy', [
			'label'       => esc_html__( 'برجسته کردن بخش فعلی', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'هنگام اسکرول، تیتر بخشی که می‌خوانید نارنجی با نقطه می‌شود (طرح).', 'tekto-core' ),
		] );

		$this->add_control( 'update_hash', [
			'label' => esc_html__( 'به‌روز کردن نشانی (#بخش)', 'tekto-core' ),
			'type'  => Controls_Manager::SWITCHER,
		] );

		$this->add_responsive_control( 'sticky', [
			'label'                => esc_html__( 'چسبان هنگام اسکرول', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'yes' => [ 'title' => esc_html__( 'چسبان', 'tekto-core' ), 'icon' => 'eicon-pin' ],
				'no'  => [ 'title' => esc_html__( 'عادی', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'yes' => 'position: sticky; top: var(--tk-toc-sticky-top, 100px); z-index: 5;',
				'no'  => 'position: static;',
			],
			'selectors'            => [ '{{WRAPPER}}' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای ستون کناری؛ ستون باید از فهرست بلندتر باشد.', 'tekto-core' ),
		] );

		$this->add_control( 'sticky_top', [
			'label'      => esc_html__( 'فاصلهٔ چسبان از بالا', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 300 ] ],
			'selectors'  => [ '{{WRAPPER}}' => '--tk-toc-sticky-top: {{SIZE}}px;' ],
		] );

		$this->end_controls_section();
	}
}
