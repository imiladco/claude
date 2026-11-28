<?php
namespace Tekto_Core\Widgets\Product_Price;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا.
 *
 * نام هر کنترل کلید ذخیرهٔ تنظیم کاربر است؛ تغییرش یعنی صفحه‌های موجود
 * آن تنظیم را بی‌صدا از دست می‌دهند. tests/fixtures/product-price-controls.txt
 * فهرست فعلی را نگه می‌دارد.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_product_section();
		$this->register_display_section();
		$this->register_states_section();
	}

	private function register_product_section(): void {
		$this->start_controls_section( 'section_product', [
			'label' => esc_html__( 'محصول', 'tekto-core' ),
		] );

		$this->add_control( 'product_source', [
			'label'   => esc_html__( 'منبع محصول', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => [
				'auto'   => esc_html__( 'خودکار (لیستینگ جت‌انجین / محصول جاری)', 'tekto-core' ),
				'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ),
			],
		] );

		$this->add_control( 'product_id', [
			'label'     => esc_html__( 'شناسهٔ محصول', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'dynamic'   => [ 'active' => true ],
			'condition' => [ 'product_source' => 'manual' ],
		] );

		$this->add_control( 'source_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'داخل Listing Item جت‌انجین، محصولِ همان آیتم لیست نمایش داده می‌شود؛ در قالب تک‌محصول، محصولِ صفحه.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'product_source' => 'auto' ],
		] );

		$this->add_control( 'heading_variable', [
			'label'     => esc_html__( 'محصول متغیر', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'variable_mode', [
			'label'   => esc_html__( 'نمایش قیمت', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'min',
			'options' => [
				'min'   => esc_html__( 'ارزان‌ترین گزینه', 'tekto-core' ),
				'range' => esc_html__( 'بازه (کمترین تا بیشترین)', 'tekto-core' ),
			],
		] );

		$this->add_control( 'show_prefix', [
			'label'     => esc_html__( 'نمایش پیشوند', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'variable_mode' => 'min' ],
		] );

		$this->add_control( 'variable_prefix', [
			'label'     => esc_html__( 'پیشوند', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'از', 'tekto-core' ),
			'condition' => [ 'variable_mode' => 'min', 'show_prefix' => 'yes' ],
		] );

		$this->add_control( 'range_separator', [
			'label'     => esc_html__( 'جداکنندهٔ بازه', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'تا', 'tekto-core' ),
			'condition' => [ 'variable_mode' => 'range' ],
		] );

		$this->add_control( 'live_variation', [
			'label'       => esc_html__( 'به‌روزرسانی با انتخاب گزینه', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'در صفحهٔ محصول، با انتخاب رنگ/سایز، قیمت همان گزینه نمایش داده می‌شود.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	private function register_display_section(): void {
		$this->start_controls_section( 'section_display', [
			'label' => esc_html__( 'نمایش', 'tekto-core' ),
		] );

		$this->add_control( 'show_old', [
			'label'       => esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'فقط وقتی محصول تخفیف دارد نمایش داده می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'show_badge', [
			'label'   => esc_html__( 'بج درصد تخفیف', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'badge_format', [
			'label'       => esc_html__( 'قالب بج', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '%{percent}',
			'description' => esc_html__( '{percent} جای عدد درصد می‌نشیند؛ مثلاً %{percent} یا {percent}٪ تخفیف', 'tekto-core' ),
			'condition'   => [ 'show_badge' => 'yes' ],
		] );

		$this->add_control( 'badge_min', [
			'label'       => esc_html__( 'حداقل درصد برای نمایش بج', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 99,
			'default'     => 1,
			'condition'   => [ 'show_badge' => 'yes' ],
		] );

		$this->add_control( 'heading_currency', [
			'label'     => esc_html__( 'واحد پول', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'currency_text', [
			'label'       => esc_html__( 'متن واحد پول', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی = نماد ووکامرس', 'tekto-core' ),
		] );

		$this->add_control( 'currency_on_current', [
			'label'   => esc_html__( 'کنار قیمت فعلی', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'currency_on_old', [
			'label'     => esc_html__( 'کنار قیمت پیشین', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'show_old' => 'yes' ],
		] );

		$this->add_control( 'heading_number', [
			'label'     => esc_html__( 'عدد', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'digits', [
			'label'   => esc_html__( 'ارقام', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'fa',
			'options' => [
				'fa' => esc_html__( 'فارسی (۱۲۳)', 'tekto-core' ),
				'en' => esc_html__( 'لاتین (123)', 'tekto-core' ),
			],
		] );

		$this->add_control( 'thousand_separator', [
			'label'   => esc_html__( 'جداکنندهٔ هزارگان', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '',
			'options' => [
				''     => esc_html__( 'تنظیمات ووکامرس', 'tekto-core' ),
				'.'    => esc_html__( 'نقطه (۱.۰۰۰)', 'tekto-core' ),
				','    => esc_html__( 'ویرگول (۱,۰۰۰)', 'tekto-core' ),
				'٬'    => esc_html__( 'جداکنندهٔ فارسی (۱٬۰۰۰)', 'tekto-core' ),
				' '    => esc_html__( 'فاصله (۱ ۰۰۰)', 'tekto-core' ),
				'none' => esc_html__( 'بدون جداکننده', 'tekto-core' ),
			],
		] );

		$this->end_controls_section();
	}

	private function register_states_section(): void {
		$this->start_controls_section( 'section_states', [
			'label' => esc_html__( 'حالت‌های خاص', 'tekto-core' ),
		] );

		$this->add_control( 'free_text', [
			'label'       => esc_html__( 'متن قیمت صفر', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'رایگان', 'tekto-core' ),
			'description' => esc_html__( 'خالی = خودِ عدد صفر نمایش داده می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'empty_text', [
			'label'       => esc_html__( 'متن محصول بدون قیمت', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مثلاً: تماس بگیرید', 'tekto-core' ),
			'description' => esc_html__( 'خالی = ویجت چیزی نمایش نمی‌دهد.', 'tekto-core' ),
		] );

		$this->add_control( 'stock_mode', [
			'label'     => esc_html__( 'محصول ناموجود', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'show',
			'separator' => 'before',
			'options'   => [
				'show' => esc_html__( 'قیمت نمایش داده شود', 'tekto-core' ),
				'both' => esc_html__( 'قیمت + متن ناموجود', 'tekto-core' ),
				'text' => esc_html__( 'فقط متن ناموجود', 'tekto-core' ),
				'hide' => esc_html__( 'هیچ‌چیز نمایش داده نشود', 'tekto-core' ),
			],
		] );

		$this->add_control( 'stock_text', [
			'label'     => esc_html__( 'متن ناموجود', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'ناموجود', 'tekto-core' ),
			'condition' => [ 'stock_mode' => [ 'both', 'text' ] ],
		] );

		$this->end_controls_section();
	}
}
