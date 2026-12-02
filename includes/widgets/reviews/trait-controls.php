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
				'users'    => esc_html__( 'فقط کاربران واردشده', 'tekto-core' ),
				'site'     => esc_html__( 'طبق تنظیمات وردپرس', 'tekto-core' ),
			],
			'description' => esc_html__( 'برای پاسخ به نظرها؛ بر تنظیمات عمومی سایت مقدم است. تأیید مدیر و ضداسپم وردپرس سر جایشان هستند؛ دیدگاهِ بسته‌شدهٔ یک مطلب همیشه بسته می‌ماند.', 'tekto-core' ),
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
		$this->star_controls();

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
}
