<?php
namespace Tekto_Core\Widgets\Content;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: منبع ← بهبود خروجی ← باز و بسته.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_source', [
			'label' => esc_html__( 'محتوا', 'tekto-core' ),
		] );

		$this->add_control( 'source', [
			'label'   => esc_html__( 'منبع', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => [
				'auto'    => esc_html__( 'محتوای نوشته / توضیحات کامل محصول', 'tekto-core' ),
				'short'   => esc_html__( 'توضیح کوتاه محصول', 'tekto-core' ),
				'excerpt' => esc_html__( 'چکیده', 'tekto-core' ),
				'custom'  => esc_html__( 'متن دلخواه', 'tekto-core' ),
			],
		] );

		$this->add_control( 'source_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'در قالب نوشته یا محصول، محتوای همان صفحه؛ داخل کارت لیستینگ جت‌انجین، محتوای همان کارت.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source!' => 'custom' ],
		] );

		$this->add_control( 'custom_content', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::WYSIWYG,
			'dynamic'   => [ 'active' => true ],
			'default'   => '<h3>مقدمه</h3><p>متن نمونه برای دیدن استایل‌ها.</p>',
			'condition' => [ 'source' => 'custom' ],
		] );

		$this->add_control( 'words_limit', [
			'label'       => esc_html__( 'کوتاه کردن به (کلمه)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 2000,
			'placeholder' => esc_html__( 'بدون محدودیت', 'tekto-core' ),
			'description' => esc_html__( 'فقط متن ساده می‌ماند (برای خلاصه در کارت‌ها).', 'tekto-core' ),
		] );

		$this->add_control( 'empty_text', [
			'label'       => esc_html__( 'متن نبودن محتوا', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی = چیزی نمایش داده نشود', 'tekto-core' ),
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_output', [
			'label' => esc_html__( 'بهبود خروجی', 'tekto-core' ),
		] );

		$this->add_control( 'table_scroll', [
			'label'       => esc_html__( 'جدول واکنش‌گرا', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'جدول عریض اسکرول افقی می‌گیرد و صفحه را عریض نمی‌کند.', 'tekto-core' ),
		] );

		$this->add_control( 'table_cards', [
			'label'       => esc_html__( 'جدول در موبایل: کارت‌های ستونی', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'هر ستون یک کارت؛ کارت‌ها با کشیدن و نقطه‌ها جابه‌جا می‌شوند (طرح موبایل). دستگاه‌ها: استایل › جدول.', 'tekto-core' ),
			'condition'   => [ 'table_scroll' => 'yes' ],
		] );

		$this->add_control( 'skip_featured', [
			'label'       => esc_html__( 'بدون تصویر شاخص', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'اگر تصویر شاخص داخل متن هم آمده، حذفش می‌کند (معمولاً بالای صفحه جدا نمایش داده می‌شود).', 'tekto-core' ),
			'condition'   => [ 'source' => 'auto' ],
		] );

		$this->add_control( 'heading_ids', [
			'label'       => esc_html__( 'شناسه برای تیترها', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'لینک مستقیم به هر بخش (#نام-تیتر) و فهرست مطالب.', 'tekto-core' ),
		] );

		$this->add_control( 'external_new_tab', [
			'label'   => esc_html__( 'لینک‌های بیرونی در تب جدید', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'lazy_images', [
			'label'   => esc_html__( 'بارگذاری تنبل تصاویر', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'the_content_filters', [
			'label'       => esc_html__( 'سازگاری با افزونه‌ها (the_content)', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای افزونه‌هایی مثل فهرست مطالب خودکار. خاموش (پیشنهادی) = بدون چیزهایی که افزونه‌ها به انتهای متن می‌چسبانند. برگه‌های ساخته‌شده با المنتور همیشه امن پردازش می‌شوند.', 'tekto-core' ),
			'condition'   => [ 'source' => 'auto' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_collapse', [
			'label' => esc_html__( 'باز و بسته («مشاهده بیشتر»)', 'tekto-core' ),
		] );

		$this->add_control( 'collapse', [
			'label'       => esc_html__( 'فعال', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'متن بلند تا «ارتفاع بسته» نشان داده می‌شود و با دکمه باز می‌شود. اگر متن فقط کمی بلندتر باشد (کمتر از حدود دو خط) بسته نمی‌شود و دکمه نمی‌گیرد.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'collapse_height', [
			'label'      => esc_html__( 'ارتفاع بسته', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 80, 'max' => 1200 ] ],
			'description' => esc_html__( 'خالی = ۴۲۰ پیکسل. برای هر دستگاه جدا.', 'tekto-core' ),
			'selectors'  => [ '{{WRAPPER}} .tk-ct' => '--tk-ct-collapse: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'collapse' => 'yes' ],
		] );

		$this->add_control( 'more_text', [
			'label'     => esc_html__( 'متن باز کردن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'مشاهده بیشتر', 'tekto-core' ),
			'condition' => [ 'collapse' => 'yes' ],
		] );

		$this->add_control( 'show_less', [
			'label'       => esc_html__( 'دکمهٔ بستن بعد از باز شدن', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'خاموش = بعد از باز شدن دکمه محو می‌شود و متن باز می‌ماند.', 'tekto-core' ),
			'condition' => [ 'collapse' => 'yes' ],
		] );

		$this->add_control( 'less_text', [
			'label'     => esc_html__( 'متن بستن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'بستن', 'tekto-core' ),
			'condition' => [ 'collapse' => 'yes', 'show_less' => 'yes' ],
		] );

		$this->end_controls_section();

		$this->register_suggest_controls();
	}

	/** محصول پیشنهادی وسط متن (درج خودکار یا جای شورت‌کد) */
	private function register_suggest_controls(): void {
		$this->start_controls_section( 'section_suggest', [ 'label' => esc_html__( 'محصول پیشنهادی وسط متن', 'tekto-core' ) ] );

		$this->add_control( 'suggest_on', [
			'label'       => esc_html__( 'نمایش محصول پیشنهادی', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'فقط برای نوشته‌ها. اگر شورت‌کد [tekto_suggest] در متن باشد، همان‌جا می‌آید و درج خودکار انجام نمی‌شود.', 'tekto-core' ),
		] );

		$on = [ 'suggest_on' => 'yes' ];
		$this->suggest_content_controls( 'suggest_', $on );

		$this->add_control( 'suggest_place_heading', [
			'label'     => esc_html__( 'جای درج خودکار', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => $on,
		] );
		$this->add_control( 'suggest_mode', [
			'label'     => esc_html__( 'بعد از', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'percent',
			'toggle'    => false,
			'options'   => [
				'percent'   => [ 'title' => esc_html__( 'درصدی از متن (برای کوتاه و بلند)', 'tekto-core' ), 'icon' => 'eicon-percentage' ],
				'paragraph' => [ 'title' => esc_html__( 'پاراگراف شمارهٔ…', 'tekto-core' ), 'icon' => 'eicon-editor-paragraph' ],
			],
			'condition' => $on,
		] );
		$this->add_control( 'suggest_pct', [
			'label'       => esc_html__( 'درصد متن', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 10, 'max' => 90, 'step' => 5 ] ],
			'default'     => [ 'unit' => '%', 'size' => 40 ],
			'description' => esc_html__( 'بعد از پاراگرافی که در این نقطهٔ متن است؛ نوشتهٔ ۱۰ پاراگرافی با ۴۰٪ ← بعد از پاراگراف ۴.', 'tekto-core' ),
			'condition'   => $on + [ 'suggest_mode' => 'percent' ],
		] );
		$this->add_control( 'suggest_n', [
			'label'     => esc_html__( 'شمارهٔ پاراگراف', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1,
			'max'       => 50,
			'default'   => 3,
			'condition' => $on + [ 'suggest_mode' => 'paragraph' ],
		] );
		$this->add_control( 'suggest_min', [
			'label'       => esc_html__( 'نوشتهٔ کوتاه: کمتر از (پاراگراف)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 30,
			'default'     => 4,
			'condition'   => $on,
		] );
		$this->add_control( 'suggest_short', [
			'label'     => esc_html__( 'در نوشتهٔ کوتاه', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'end',
			'options'   => [
				'end'  => esc_html__( 'انتهای متن', 'tekto-core' ),
				'none' => esc_html__( 'نمایش داده نشود', 'tekto-core' ),
			],
			'condition' => $on,
		] );
		$this->add_control( 'suggest_place_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'همیشه بین پاراگراف‌های اصلی؛ هیچ‌وقت داخل جدول، فهرست یا نقل‌قول. اگر نقطهٔ انتخابی آخر متن باشد، انتهای متن.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => $on,
		] );

		$this->end_controls_section();
	}
}
