<?php
namespace Tekto_Core\Widgets\Reviews;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های «نظرات کاربران». پیش‌فرض‌های طرح در assets/css/widgets/reviews.css.
 */
trait Controls {

	protected function register_controls(): void {
		$this->start_controls_section( 'section_list', [ 'label' => esc_html__( 'فهرست', 'tekto-core' ) ] );

		$this->add_control( 'per_page', [
			'label'   => esc_html__( 'تعداد در هر بار', 'tekto-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 30,
			'default' => 5,
		] );

		$this->add_control( 'sort', [
			'label'   => esc_html__( 'مرتب‌سازی', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'newest',
			'options' => [
				'newest'      => esc_html__( 'جدیدترین', 'tekto-core' ),
				'helpful'     => esc_html__( 'مفیدترین (بیشترین لایک)', 'tekto-core' ),
				'rating_high' => esc_html__( 'بیشترین امتیاز', 'tekto-core' ),
				'rating_low'  => esc_html__( 'کمترین امتیاز', 'tekto-core' ),
				'oldest'      => esc_html__( 'قدیمی‌ترین', 'tekto-core' ),
			],
		] );

		$this->add_control( 'show_sort', [
			'label'       => esc_html__( 'انتخاب مرتب‌سازی برای بازدیدکننده', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
		] );

		$this->add_control( 'more_text', [
			'label'   => esc_html__( 'متن دکمهٔ بیشتر', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'نمایش نظرات بیشتر', 'tekto-core' ),
		] );

		$this->add_control( 'empty_text', [
			'label'   => esc_html__( 'متن نبودن نظر', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'هنوز نظری ثبت نشده است؛ اولین نفر باشید.', 'tekto-core' ),
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_card', [ 'label' => esc_html__( 'کارت نظر', 'tekto-core' ) ] );

		$this->add_control( 'access', [
			'label'       => esc_html__( 'چه کسی می‌تواند پاسخ بدهد', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'everyone',
			'options'     => [
				'everyone' => esc_html__( 'همه (بدون نیاز به ورود)', 'tekto-core' ),
				'site'     => esc_html__( 'طبق تنظیمات گفت‌وگوی وردپرس', 'tekto-core' ),
			],
			'description' => esc_html__( '«همه»: مهمان‌ها با نام (و ایمیل اگر در تنظیمات گفت‌وگو لازم باشد) پاسخ می‌دهند؛ تأیید مدیر و ضداسپم وردپرس سر جایشان هستند. دیدگاهِ بسته‌شدهٔ یک نوشته همیشه بسته می‌ماند.', 'tekto-core' ),
		] );
		$this->add_control( 'show_votes', [ 'label' => esc_html__( 'لایک و دیسلایک', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_replies', [ 'label' => esc_html__( 'پاسخ‌ها و تعداد پاسخ', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'reply_open', [
			'label'       => esc_html__( 'فرم پاسخ همیشه باز', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'خاموش = با «پاسخ به این پیام» باز می‌شود. پاسخ فقط وقتی «دیدگاه‌های تودرتو» در تنظیمات گفت‌وگو روشن باشد.', 'tekto-core' ),
		] );

		$this->add_control( 'decimal', [
			'label'       => esc_html__( 'امتیاز با یک رقم اعشار', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( '«۴.۰» مثل طرح؛ خاموش = «۴».', 'tekto-core' ),
			'separator'   => 'before',
		] );

		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );

		$this->add_control( 'relative_days', [
			'label'       => esc_html__( 'زمان نسبی تا (روز)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 365,
			'placeholder' => '7',
			'description' => esc_html__( '«۲ ساعت پیش» تا این تعداد روز، بعد تاریخ شمسی. ۰ = همیشه تاریخ.', 'tekto-core' ),
		] );

		$this->add_control( 'date_format', [
			'label'       => esc_html__( 'قالب تاریخ', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'Y/n/j',
			'description' => esc_html__( 'Y/n/j = ۱۴۰۵/۸/۲۳ (طرح)؛ j F Y = ۲۳ آبان ۱۴۰۵.', 'tekto-core' ),
		] );

		$this->add_control( 'heading_badges', [ 'label' => esc_html__( 'نشان‌ها', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'badge_user', [ 'label' => esc_html__( 'کاربر', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کاربر', 'tekto-core' ) ] );
		$this->add_control( 'badge_staff', [ 'label' => esc_html__( 'مدیر / پشتیبانی', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'پشتیبانی', 'tekto-core' ) ] );
		$this->add_control( 'badges_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'خالی = بدون نشان. پشتیبانی = کاربرانی که دیدگاه‌ها را مدیریت می‌کنند (مدیر، ویرایشگر).', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_control( 'staff_name', [
			'label'       => esc_html__( 'نام پاسخ‌های پشتیبانی', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی = نام سایت', 'tekto-core' ),
			'separator'   => 'before',
		] );

		$this->add_control( 'staff_logo', [
			'label'       => esc_html__( 'لوگوی پاسخ‌های پشتیبانی', 'tekto-core' ),
			'type'        => Controls_Manager::MEDIA,
			'description' => esc_html__( 'خالی = نماد سایت (Site Icon).', 'tekto-core' ),
		] );

		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$colors = [
			'card_bg'      => [ esc_html__( 'پس‌زمینهٔ کارت', 'tekto-core' ), '--tk-rv-bg' ],
			'card_edge'    => [ esc_html__( 'رنگ حاشیه و خطوط', 'tekto-core' ), '--tk-rv-edge' ],
			'name_color'   => [ esc_html__( 'رنگ نام', 'tekto-core' ), '--tk-rv-name' ],
			'text_color'   => [ esc_html__( 'رنگ متن', 'tekto-core' ), '--tk-rv-text' ],
			'muted_color'  => [ esc_html__( 'رنگ زمان و شمارنده‌ها', 'tekto-core' ), '--tk-rv-muted' ],
			'star_color'   => [ esc_html__( 'رنگ ستاره', 'tekto-core' ), '--tk-rv-star' ],
			'badge_user'   => [ esc_html__( 'نشان کاربر/خریدار', 'tekto-core' ), '--tk-rv-badge-user' ],
			'badge_staff'  => [ esc_html__( 'نشان پشتیبانی', 'tekto-core' ), '--tk-rv-badge-staff' ],
			'reply_bg'     => [ esc_html__( 'پس‌زمینهٔ پاسخ‌ها و فرم پاسخ', 'tekto-core' ), '--tk-rv-soft' ],
			'accent_color' => [ esc_html__( 'رنگ تأکید (رأی من، دکمه‌ها)', 'tekto-core' ), '--tk-rv-accent' ],
		];

		$sizes = [
			'card_radius' => [ esc_html__( 'گردی کارت', 'tekto-core' ), '--tk-rv-radius', 0, 40 ],
			'card_pad'    => [ esc_html__( 'فاصلهٔ داخلی کارت', 'tekto-core' ), '--tk-rv-pad', 8, 60 ],
			'card_gap'    => [ esc_html__( 'فاصلهٔ کارت‌ها', 'tekto-core' ), '--tk-rv-gap', 0, 60 ],
			'avatar_size' => [ esc_html__( 'اندازهٔ تصویر کاربر', 'tekto-core' ), '--tk-rv-avatar', 20, 80 ],
		];

		$this->start_controls_section( 'section_style_card', [ 'label' => esc_html__( 'کارت', 'tekto-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		foreach ( $colors as $key => [ $label, $var ] ) {
			$this->add_control( $key . '_c', [
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .tk-rv' => $var . ': {{VALUE}};' ],
			] );
		}
		foreach ( $sizes as $key => [ $label, $var, $min, $max ] ) {
			$this->add_responsive_control( $key, [
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => $min, 'max' => $max ] ],
				'selectors'  => [ '{{WRAPPER}} .tk-rv' => $var . ': {{SIZE}}px;' ],
			] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_text', [ 'label' => esc_html__( 'متن‌ها', 'tekto-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'name_typo', 'label' => esc_html__( 'نام', 'tekto-core' ), 'selector' => '{{WRAPPER}} .tk-rv__name' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'text_typo', 'label' => esc_html__( 'متن نظر', 'tekto-core' ), 'selector' => '{{WRAPPER}} .tk-rv__text' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'meta_typo', 'label' => esc_html__( 'زمان و دکمه‌ها', 'tekto-core' ), 'selector' => '{{WRAPPER}} .tk-rv__time, {{WRAPPER}} .tk-rv__foot' ] );
		$this->end_controls_section();
	}
}
