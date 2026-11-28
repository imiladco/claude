<?php
namespace Tekto_Core\Widgets\Button;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا. نام کنترل‌ها در tests/fixtures/button-controls.txt.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_button_section();
		$this->register_cart_section();
		$this->register_icon_section();
		$this->register_extra_section();
	}

	private function register_button_section(): void {
		$this->start_controls_section( 'section_button', [
			'label' => esc_html__( 'دکمه', 'tekto-core' ),
		] );

		$this->add_control( 'text', [
			'label'       => esc_html__( 'متن', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'خرید کن!', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
			'description' => esc_html__( 'خالی = دکمهٔ فقط‌آیکون.', 'tekto-core' ),
		] );

		$this->add_control( 'action', [
			'label'   => esc_html__( 'عملکرد', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'link',
			'options' => [
				'link'        => esc_html__( 'لینک', 'tekto-core' ),
				'add_to_cart' => esc_html__( 'افزودن محصول به سبد', 'tekto-core' ),
			],
		] );

		$this->add_control( 'link', [
			'label'       => esc_html__( 'لینک', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => 'https://',
			'condition'   => [ 'action' => 'link' ],
		] );

		$this->end_controls_section();
	}

	private function register_cart_section(): void {
		$this->start_controls_section( 'section_cart', [
			'label'     => esc_html__( 'افزودن به سبد', 'tekto-core' ),
			'condition' => [ 'action' => 'add_to_cart' ],
		] );

		$this->add_control( 'cart_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'محصول ساده بدون رفتن به صفحه به سبد اضافه می‌شود؛ محصول متغیر یا گروهی به صفحهٔ محصول می‌رود تا مشتری گزینه را انتخاب کند. به ووکامرس نیاز دارد.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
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

		$this->add_control( 'quantity', [
			'label'   => esc_html__( 'تعداد', 'tekto-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'default' => 1,
		] );

		$this->add_control( 'text_source', [
			'label'   => esc_html__( 'متن دکمه', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'custom',
			'options' => [
				'custom'      => esc_html__( 'متن خودم', 'tekto-core' ),
				'woocommerce' => esc_html__( 'متن ووکامرس (بسته به نوع محصول)', 'tekto-core' ),
			],
		] );

		$this->add_control( 'hide_view_cart', [
			'label'        => esc_html__( 'پنهان کردن لینک «مشاهده سبد»', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'description'  => esc_html__( 'لینکی که ووکامرس بعد از افزودن کنار دکمه می‌گذارد.', 'tekto-core' ),
			'prefix_class' => 'tk-button-hide-view-cart-',
		] );

		$this->add_control( 'oos_mode', [
			'label'     => esc_html__( 'محصول ناموجود', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'link',
			'separator' => 'before',
			'options'   => [
				'link'     => esc_html__( 'لینک به صفحهٔ محصول', 'tekto-core' ),
				'disabled' => esc_html__( 'دکمهٔ غیرفعال', 'tekto-core' ),
				'hide'     => esc_html__( 'پنهان', 'tekto-core' ),
			],
		] );

		$this->add_control( 'oos_text', [
			'label'       => esc_html__( 'متن ناموجود', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'ناموجود', 'tekto-core' ),
			'description' => esc_html__( 'خالی = همان متن دکمه.', 'tekto-core' ),
			'condition'   => [ 'oos_mode!' => 'hide' ],
		] );

		$this->end_controls_section();
	}

	private function register_icon_section(): void {
		$this->start_controls_section( 'section_icon', [
			'label' => esc_html__( 'آیکون', 'tekto-core' ),
		] );

		$this->add_control( 'icon_type', [
			'label'   => esc_html__( 'آیکون', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'design',
			'options' => [
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html__( 'فروشگاه (طرح تکتو)', 'tekto-core' ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
		] );

		$this->add_control( 'icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => [ 'icon_type' => 'custom' ],
		] );

		$this->add_control( 'icon_position', [
			'label'     => esc_html__( 'جای آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'after',
			'toggle'    => false,
			'options'   => [
				'before' => [ 'title' => esc_html__( 'قبل از متن', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'after'  => [ 'title' => esc_html__( 'بعد از متن', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'condition' => [ 'icon_type!' => 'none' ],
		] );

		$this->end_controls_section();
	}

	private function register_extra_section(): void {
		$this->start_controls_section( 'section_extra', [
			'label' => esc_html__( 'بیشتر', 'tekto-core' ),
		] );

		$this->add_control( 'hover_animation', [
			'label' => esc_html__( 'انیمیشن هاور', 'tekto-core' ),
			'type'  => Controls_Manager::HOVER_ANIMATION,
		] );

		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'برچسب دسترسی‌پذیری', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'description' => esc_html__( 'متنی که صفحه‌خوان به‌جای متن دکمه می‌خواند؛ برای دکمهٔ فقط‌آیکون لازم است.', 'tekto-core' ),
		] );

		$this->add_control( 'button_css_id', [
			'label'       => esc_html__( 'شناسهٔ دکمه (ID)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'dynamic'     => [ 'active' => true ],
			'description' => esc_html__( 'برای ردیابی کلیک (مثلاً در گوگل آنالیتیکس). بدون # و فاصله.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}
}
