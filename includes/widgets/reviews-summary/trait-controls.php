<?php
namespace Tekto_Core\Widgets\Reviews_Summary;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های «خلاصه و ثبت نظر». پیش‌فرض‌های طرح در reviews.css.
 */
trait Controls {

	protected function register_controls(): void {
		$this->start_controls_section( 'section_summary', [ 'label' => esc_html__( 'خلاصه', 'tekto-core' ) ] );

		$this->add_responsive_control( 'layout', [
			'label'                => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'card' => [ 'title' => esc_html__( 'کارت + دکمهٔ جدا (ستون کناری)', 'tekto-core' ), 'icon' => 'eicon-call-to-action' ],
				'bar'  => [ 'title' => esc_html__( 'نوار افقی', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
			],
			'selectors_dictionary' => [
				'card' => '--tk-rvs-dir: column; --tk-rvs-stars: flex; --tk-rvs-one: none; --tk-rvs-main-edge: transparent; --tk-rvs-main-pad: 0; --tk-rvs-box-edge: var(--tk-rvs-edge); --tk-rvs-box-pad: var(--tk-rvs-pad); --tk-rvs-btn-edge: var(--tk-rvs-accent); --tk-rvs-btn-h: var(--tk-rvs-btn-height); --tk-rvs-btn-grow: 1;',
				'bar'  => '--tk-rvs-dir: row; --tk-rvs-stars: none; --tk-rvs-one: inline-flex; --tk-rvs-main-edge: var(--tk-rvs-edge); --tk-rvs-main-pad: 16px 24px; --tk-rvs-box-edge: transparent; --tk-rvs-box-pad: 0; --tk-rvs-btn-edge: transparent; --tk-rvs-btn-h: auto; --tk-rvs-btn-grow: 0;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-rvs' => '{{VALUE}}' ],
			'description'          => esc_html__( 'کارت: امتیاز و ستاره‌ها در کادر، دکمه زیرش (طرح ستون کناری). نوار: «⭐ ۴.۵ از ۱۲۴ نظر … + ثبت نظر» در یک ردیف.', 'tekto-core' ),
		] );

		$this->add_control( 'show_title', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'title', [ 'label' => esc_html__( 'متن عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'نظرات کاربران', 'tekto-core' ), 'condition' => [ 'show_title' => 'yes' ] ] );
		$this->add_control( 'count_text', [
			'label'       => esc_html__( 'متن تعداد', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'از %s نظر کاربران', 'tekto-core' ),
			'description' => esc_html__( '%s جای تعداد نظرها.', 'tekto-core' ),
		] );
		$this->add_control( 'empty_text', [ 'label' => esc_html__( 'متن بدون نظر', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'هنوز نظری ثبت نشده است', 'tekto-core' ) ] );
		$this->add_control( 'decimal', [ 'label' => esc_html__( 'امتیاز با یک رقم اعشار', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );

		$this->add_control( 'show_button', [ 'label' => esc_html__( 'دکمهٔ ثبت نظر', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'button_text', [ 'label' => esc_html__( 'متن دکمه', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'ثبت نظر', 'tekto-core' ), 'condition' => [ 'show_button' => 'yes' ] ] );
		$this->add_control( 'access', [
			'label'       => esc_html__( 'چه کسی می‌تواند نظر بدهد', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'everyone',
			'options'     => [
				'everyone' => esc_html__( 'همه (بدون نیاز به ورود)', 'tekto-core' ),
				'site'     => esc_html__( 'طبق تنظیمات گفت‌وگوی وردپرس', 'tekto-core' ),
			],
			'description' => esc_html__( '«همه»: مهمان‌ها با نام (و ایمیل اگر در تنظیمات گفت‌وگو لازم باشد) نظر می‌دهند؛ تأیید مدیر و ضداسپم وردپرس سر جایشان هستند. دیدگاهِ بسته‌شدهٔ یک نوشته همیشه بسته می‌ماند.', 'tekto-core' ),
			'condition'   => [ 'show_button' => 'yes' ],
		] );
		$this->add_control( 'blocked', [
			'label'       => esc_html__( 'وقتی کاربر اجازهٔ نظر ندارد', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'message',
			'options'     => [
				'message' => esc_html__( 'دکمه بماند؛ پیام دلیل (دیدگاه بسته، ورود لازم)', 'tekto-core' ),
				'hide'    => esc_html__( 'دکمه پنهان شود', 'tekto-core' ),
			],
			'description' => esc_html__( 'مثلاً وقتی دیدگاه این نوشته بسته است (یا با «طبق تنظیمات وردپرس»، ورود لازم است).', 'tekto-core' ),
			'condition'   => [ 'show_button' => 'yes' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_form', [ 'label' => esc_html__( 'پنجرهٔ ثبت نظر', 'tekto-core' ), 'condition' => [ 'show_button' => 'yes' ] ] );
		$this->add_control( 'form_title', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'نظر خود را ثبت کنید', 'tekto-core' ) ] );
		$this->add_control( 'show_product', [ 'label' => esc_html__( 'تصویر شاخص و عنوان نوشته', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'post_rating', [
			'label'       => esc_html__( 'انتخاب امتیاز (ستاره)', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'اختیاری است؛ میانگین از نظرهایی که امتیاز دارند حساب می‌شود.', 'tekto-core' ),
		] );
		$this->add_control( 'placeholder', [ 'label' => esc_html__( 'راهنمای متن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'متن توضیحات خود را وارد کنید', 'tekto-core' ) ] );
		$this->add_control( 'submit_text', [ 'label' => esc_html__( 'دکمهٔ ثبت', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'ثبت نظر', 'tekto-core' ) ] );
		$this->add_control( 'cancel_text', [ 'label' => esc_html__( 'دکمهٔ انصراف', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'انصراف', 'tekto-core' ) ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'رنگ‌ها و اندازه‌ها', 'tekto-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		foreach ( [
			'edge_c'   => [ esc_html__( 'رنگ حاشیه', 'tekto-core' ), '--tk-rvs-edge' ],
			'accent_c' => [ esc_html__( 'رنگ دکمه (نارنجی)', 'tekto-core' ), '--tk-rvs-accent' ],
			'star_c'   => [ esc_html__( 'رنگ ستاره', 'tekto-core' ), '--tk-rvs-star' ],
			'title_c'  => [ esc_html__( 'رنگ عنوان و امتیاز', 'tekto-core' ), '--tk-rvs-dark' ],
			'muted_c'  => [ esc_html__( 'رنگ متن تعداد', 'tekto-core' ), '--tk-rvs-muted' ],
			'dot_c'    => [ esc_html__( 'رنگ نقطهٔ عنوان', 'tekto-core' ), '--tk-rvs-dot' ],
		] as $key => [ $label, $var ] ) {
			$this->add_control( $key, [ 'label' => $label, 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .tk-rvs' => $var . ': {{VALUE}};' ] ] );
		}
		foreach ( [
			'radius'     => [ esc_html__( 'گردی', 'tekto-core' ), '--tk-rvs-radius', 0, 40 ],
			'pad'        => [ esc_html__( 'فاصلهٔ داخلی کادر', 'tekto-core' ), '--tk-rvs-pad', 0, 60 ],
			'btn_height' => [ esc_html__( 'ارتفاع دکمه', 'tekto-core' ), '--tk-rvs-btn-height', 32, 100 ],
			'star_size'  => [ esc_html__( 'اندازهٔ ستاره‌ها', 'tekto-core' ), '--tk-rvs-star-size', 10, 40 ],
		] as $key => [ $label, $var, $min, $max ] ) {
			$this->add_responsive_control( $key, [ 'label' => $label, 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => $min, 'max' => $max ] ], 'selectors' => [ '{{WRAPPER}} .tk-rvs' => $var . ': {{SIZE}}px;' ] ] );
		}
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'title_typo', 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'selector' => '{{WRAPPER}} .tk-rvs__title' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'avg_typo', 'label' => esc_html__( 'عدد امتیاز', 'tekto-core' ), 'selector' => '{{WRAPPER}} .tk-rvs__avg' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'btn_typo', 'label' => esc_html__( 'دکمه', 'tekto-core' ), 'selector' => '{{WRAPPER}} .tk-rvs__open' ] );
		$this->end_controls_section();
	}
}
