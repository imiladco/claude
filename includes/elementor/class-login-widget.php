<?php
namespace Darvazeh\Elementor;

use Darvazeh\Front\Assets;
use Darvazeh\Front\Form;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «فرم ورود دروازه».
 *
 * زبانهٔ «محتوا»: متن‌ها، لوگو، تصویر کناری، رفتار بعد از ورود و مرحلهٔ
 * پیش‌نمایش. زبانهٔ «استایل»: کارت، رنگ‌ها، عنوان و متن، ورودی، دکمه،
 * خانه‌های کد و ستون تصویر. خالی گذاشتن هر گزینه یعنی «مطابق تنظیمات
 * افزونه». استایل‌ها متغیرهای --dvz-* روی کارت را عوض می‌کنند تا همهٔ
 * مرحله‌ها (حتی آن‌هایی که بعداً ساخته می‌شوند) یکدست بمانند.
 */
class Login_Widget extends Widget_Base {

	public function get_name() {
		return 'darvazeh-login';
	}

	public function get_title() {
		return esc_html__( 'فرم ورود دروازه', 'darvazeh' );
	}

	public function get_icon() {
		return 'eicon-lock-user';
	}

	public function get_categories() {
		return [ Module::CATEGORY ];
	}

	public function get_keywords() {
		return [ 'login', 'otp', 'sms', 'ورود', 'ثبت نام', 'پیامک', 'دروازه' ];
	}

	public function get_style_depends() {
		return [ Assets::HANDLE ];
	}

	public function get_script_depends() {
		return [ Assets::HANDLE ];
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	/* ================= محتوا ================= */

	protected function register_controls() {
		$this->content_texts();
		$this->content_logo();
		$this->content_image();
		$this->content_behavior();

		$this->style_card();
		$this->style_colors();
		$this->style_texts();
		$this->style_input();
		$this->style_button();
		$this->style_otp();
		$this->style_media();
	}

	private function content_texts(): void {
		$this->start_controls_section( 'section_texts', [ 'label' => esc_html__( 'متن‌ها', 'darvazeh' ) ] );

		$hint = esc_html__( 'خالی: از تنظیمات افزونه', 'darvazeh' );
		foreach ( [
			'title'       => esc_html__( 'عنوان', 'darvazeh' ),
			'subtitle'    => esc_html__( 'زیرعنوان', 'darvazeh' ),
			'placeholder' => esc_html__( 'راهنمای فیلد شماره', 'darvazeh' ),
			'button'      => esc_html__( 'متن دکمه', 'darvazeh' ),
			'code_title'  => esc_html__( 'عنوان مرحلهٔ کد', 'darvazeh' ),
			'code_text'   => esc_html__( 'توضیح مرحلهٔ کد', 'darvazeh' ),
		] as $key => $label ) {
			$this->add_control(
				$key,
				[
					'label'       => $label,
					'type'        => Controls_Manager::TEXT,
					'placeholder' => $hint,
					'label_block' => true,
					'description' => 'code_text' === $key ? esc_html__( '{phone} جای شمارهٔ کاربر می‌نشیند.', 'darvazeh' ) : '',
					'dynamic'     => [ 'active' => true ],
				]
			);
		}
		$this->add_control(
			'terms',
			[
				'label'   => esc_html__( 'متن قوانین زیر فرم', 'darvazeh' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					''    => esc_html__( 'مطابق تنظیمات افزونه', 'darvazeh' ),
					'yes' => esc_html__( 'نمایش', 'darvazeh' ),
					'no'  => esc_html__( 'پنهان', 'darvazeh' ),
				],
			]
		);
		$this->end_controls_section();
	}

	private function content_logo(): void {
		$this->start_controls_section( 'section_logo', [ 'label' => esc_html__( 'لوگو', 'darvazeh' ) ] );
		$this->add_control(
			'show_logo',
			[
				'label'        => esc_html__( 'نمایش لوگو', 'darvazeh' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			]
		);
		$this->add_control(
			'logo',
			[
				'label'       => esc_html__( 'تصویر لوگو', 'darvazeh' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => esc_html__( 'خالی: لوگوی تنظیمات افزونه یا لوگوی سایت', 'darvazeh' ),
				'condition'   => [ 'show_logo' => 'yes' ],
				'dynamic'     => [ 'active' => true ],
			]
		);
		$this->end_controls_section();
	}

	private function content_image(): void {
		$this->start_controls_section( 'section_image', [ 'label' => esc_html__( 'تصویر کناری', 'darvazeh' ) ] );
		$this->add_control(
			'image_side',
			[
				'label'   => esc_html__( 'جای تصویر', 'darvazeh' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					''      => esc_html__( 'مطابق تنظیمات افزونه', 'darvazeh' ),
					'end'   => esc_html__( 'چپ فرم', 'darvazeh' ),
					'start' => esc_html__( 'راست فرم', 'darvazeh' ),
					'none'  => esc_html__( 'بدون تصویر', 'darvazeh' ),
				],
			]
		);
		$this->add_control(
			'image',
			[
				'label'     => esc_html__( 'تصویر', 'darvazeh' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ 'image_side!' => 'none' ],
				'dynamic'   => [ 'active' => true ],
			]
		);
		$this->add_control(
			'watermark',
			[
				'label'       => esc_html__( 'متن پس‌زمینه', 'darvazeh' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'خالی: از تنظیمات افزونه', 'darvazeh' ),
				'description' => esc_html__( 'نوشتهٔ درشت و کم‌رنگ پشت تصویر؛ مثلاً نام برند.', 'darvazeh' ),
				'condition'   => [ 'image_side!' => 'none' ],
			]
		);
		$this->add_control(
			'image_mobile',
			[
				'label'     => esc_html__( 'تصویر در موبایل', 'darvazeh' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''     => esc_html__( 'مطابق تنظیمات افزونه', 'darvazeh' ),
					'hide' => esc_html__( 'پنهان', 'darvazeh' ),
					'top'  => esc_html__( 'نوار بالای فرم', 'darvazeh' ),
				],
				'condition' => [ 'image_side!' => 'none' ],
			]
		);
		$this->end_controls_section();
	}

	private function content_behavior(): void {
		$this->start_controls_section( 'section_behavior', [ 'label' => esc_html__( 'رفتار', 'darvazeh' ) ] );
		$this->add_control(
			'redirect',
			[
				'label'       => esc_html__( 'انتقال پس از ورود', 'darvazeh' ),
				'type'        => Controls_Manager::URL,
				'options'     => false,
				'placeholder' => esc_html__( 'خالی: تنظیمات افزونه یا همین صفحه', 'darvazeh' ),
				'dynamic'     => [ 'active' => true ],
			]
		);
		$this->add_control(
			'preview_step',
			[
				'label'       => esc_html__( 'مرحلهٔ پیش‌نمایش', 'darvazeh' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'separator'   => 'before',
				'options'     => [
					''               => esc_html__( 'شماره موبایل', 'darvazeh' ),
					'code'           => esc_html__( 'کد تأیید', 'darvazeh' ),
					'password'       => esc_html__( 'رمز عبور', 'darvazeh' ),
					'register'       => esc_html__( 'تکمیل ثبت‌نام', 'darvazeh' ),
					'staff_password' => esc_html__( 'رمز حساب مدیریتی', 'darvazeh' ),
					'done'           => esc_html__( 'ورود موفق', 'darvazeh' ),
				],
				'description' => esc_html__( 'فقط در ویرایشگر، برای طراحی همهٔ مرحله‌ها. در سایت همیشه از شماره شروع می‌شود.', 'darvazeh' ),
			]
		);
		$this->end_controls_section();
	}

	/* ================= استایل ================= */

	private function section( string $id, string $label ): void {
		$this->start_controls_section( $id, [ 'label' => $label, 'tab' => Controls_Manager::TAB_STYLE ] );
	}

	/** کنترل اسلایدر که یک متغیر CSS روی کارت می‌سازد */
	private function var_slider( string $id, string $label, string $var, array $range, bool $responsive = true ): void {
		$args = [
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => $range ],
			'selectors'  => [ '{{WRAPPER}} .dvz-card' => $var . ': {{SIZE}}{{UNIT}};' ],
		];
		$responsive ? $this->add_responsive_control( $id, $args ) : $this->add_control( $id, $args );
	}

	private function var_color( string $id, string $label, string $var ): void {
		$this->add_control(
			$id,
			[
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .dvz-card' => $var . ': {{VALUE}};' ],
			]
		);
	}

	private function style_card(): void {
		$this->section( 'style_card', esc_html__( 'کارت', 'darvazeh' ) );
		$this->add_responsive_control(
			'card_width',
			[
				'label'      => esc_html__( 'بیشینهٔ عرض', 'darvazeh' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1400 ], '%' => [ 'min' => 30, 'max' => 100 ] ],
				'selectors'  => [ '{{WRAPPER}} .dvz-auth' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->var_slider( 'card_height', esc_html__( 'کمینهٔ ارتفاع', 'darvazeh' ), '--dvz-card-h', [ 'min' => 0, 'max' => 900 ] );
		$this->var_slider( 'pane_width', esc_html__( 'عرض ستون فرم', 'darvazeh' ), '--dvz-pane-w', [ 'min' => 260, 'max' => 640 ] );
		$this->var_slider( 'pane_pad', esc_html__( 'فاصلهٔ درونی', 'darvazeh' ), '--dvz-pad', [ 'min' => 8, 'max' => 64 ] );
		$this->add_control(
			'align',
			[
				'label'     => esc_html__( 'جای کارت', 'darvazeh' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'right'  => [ 'title' => esc_html__( 'راست', 'darvazeh' ), 'icon' => 'eicon-h-align-right' ],
					'center' => [ 'title' => esc_html__( 'وسط', 'darvazeh' ), 'icon' => 'eicon-h-align-center' ],
					'left'   => [ 'title' => esc_html__( 'چپ', 'darvazeh' ), 'icon' => 'eicon-h-align-left' ],
				],
				'selectors_dictionary' => [
					'right'  => 'margin-inline: 0 auto;',
					'center' => 'margin-inline: auto;',
					'left'   => 'margin-inline: auto 0;',
				],
				'selectors' => [ '{{WRAPPER}} .dvz-auth' => '{{VALUE}}' ],
			]
		);
		$this->var_color( 'card_bg', esc_html__( 'پس‌زمینه', 'darvazeh' ), '--dvz-bg' );
		$this->var_color( 'card_line', esc_html__( 'رنگ خط‌ها', 'darvazeh' ), '--dvz-line' );
		$this->add_group_control( Group_Control_Border::get_type(), [ 'name' => 'card_border', 'selector' => '{{WRAPPER}} .dvz-card' ] );
		$this->var_slider( 'card_radius', esc_html__( 'گردی گوشه', 'darvazeh' ), '--dvz-radius', [ 'min' => 0, 'max' => 40 ], false );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => 'card_shadow', 'selector' => '{{WRAPPER}} .dvz-card' ] );
		$this->end_controls_section();
	}

	private function style_colors(): void {
		$this->section( 'style_colors', esc_html__( 'رنگ‌ها', 'darvazeh' ) );
		$this->var_color( 'c_primary', esc_html__( 'رنگ اصلی (دکمه و فوکوس)', 'darvazeh' ), '--dvz-primary' );
		$this->var_color( 'c_link', esc_html__( 'پیوندها', 'darvazeh' ), '--dvz-link' );
		$this->var_color( 'c_text', esc_html__( 'متن', 'darvazeh' ), '--dvz-text' );
		$this->var_color( 'c_muted', esc_html__( 'متن کم‌رنگ', 'darvazeh' ), '--dvz-muted' );
		$this->var_color( 'c_error', esc_html__( 'خطا', 'darvazeh' ), '--dvz-error' );
		$this->end_controls_section();
	}

	private function style_texts(): void {
		$this->section( 'style_texts', esc_html__( 'لوگو و متن‌ها', 'darvazeh' ) );
		$this->var_slider( 'logo_width', esc_html__( 'عرض لوگو', 'darvazeh' ), '--dvz-logo-w', [ 'min' => 40, 'max' => 260 ] );
		$this->add_responsive_control(
			'logo_align',
			[
				'label'     => esc_html__( 'جای لوگو', 'darvazeh' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'start'  => [ 'title' => esc_html__( 'راست', 'darvazeh' ), 'icon' => 'eicon-text-align-right' ],
					'center' => [ 'title' => esc_html__( 'وسط', 'darvazeh' ), 'icon' => 'eicon-text-align-center' ],
					'end'    => [ 'title' => esc_html__( 'چپ', 'darvazeh' ), 'icon' => 'eicon-text-align-left' ],
				],
				'selectors' => [ '{{WRAPPER}} .dvz-logo' => 'text-align: {{VALUE}};' ],
			]
		);
		$this->add_control( 'h_title', [ 'label' => esc_html__( 'عنوان', 'darvazeh' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'title_typo', 'selector' => '{{WRAPPER}} .dvz-title, {{WRAPPER}} .dvz-timer' ] );
		$this->add_control( 'h_sub', [ 'label' => esc_html__( 'زیرعنوان و توضیح', 'darvazeh' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'sub_typo', 'selector' => '{{WRAPPER}} .dvz-sub, {{WRAPPER}} .dvz-label' ] );
		$this->add_control( 'h_foot', [ 'label' => esc_html__( 'متن پایین فرم', 'darvazeh' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'foot_typo', 'selector' => '{{WRAPPER}} .dvz-foot, {{WRAPPER}} .dvz-links' ] );
		$this->end_controls_section();
	}

	private function style_input(): void {
		$this->section( 'style_input', esc_html__( 'فیلدها', 'darvazeh' ) );
		$this->var_slider( 'ctl_height', esc_html__( 'ارتفاع فیلد و دکمه', 'darvazeh' ), '--dvz-ctl-h', [ 'min' => 32, 'max' => 72 ] );
		$this->var_slider( 'ctl_radius', esc_html__( 'گردی فیلد و دکمه', 'darvazeh' ), '--dvz-ctl-radius', [ 'min' => 0, 'max' => 36 ], false );
		$this->var_color( 'field_bg', esc_html__( 'پس‌زمینه', 'darvazeh' ), '--dvz-field' );
		$this->var_color( 'field_line', esc_html__( 'رنگ کادر', 'darvazeh' ), '--dvz-field-line' );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'input_typo', 'selector' => '{{WRAPPER}} .dvz-auth .dvz-input' ] );
		$this->end_controls_section();
	}

	private function style_button(): void {
		$this->section( 'style_button', esc_html__( 'دکمه', 'darvazeh' ) );
		$this->add_responsive_control(
			'btn_width',
			[
				'label'     => esc_html__( 'عرض', 'darvazeh' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''     => esc_html__( 'پیش‌فرض (موبایل تمام‌عرض)', 'darvazeh' ),
					'auto' => esc_html__( 'به اندازهٔ متن', 'darvazeh' ),
					'100%' => esc_html__( 'تمام‌عرض', 'darvazeh' ),
				],
				'selectors' => [ '{{WRAPPER}} .dvz-auth .dvz-btn' => 'width: {{VALUE}};' ],
			]
		);
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'btn_typo', 'selector' => '{{WRAPPER}} .dvz-auth .dvz-btn' ] );
		$this->add_responsive_control(
			'btn_pad',
			[
				'label'      => esc_html__( 'فاصلهٔ افقی متن', 'darvazeh' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 8, 'max' => 64 ] ],
				'selectors'  => [ '{{WRAPPER}} .dvz-auth .dvz-btn' => 'padding-inline: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->start_controls_tabs( 'btn_tabs' );
		foreach ( [ 'normal' => esc_html__( 'عادی', 'darvazeh' ), 'hover' => esc_html__( 'هاور', 'darvazeh' ) ] as $state => $label ) {
			$suffix = 'hover' === $state ? ':hover' : '';
			$this->start_controls_tab( 'btn_' . $state, [ 'label' => $label ] );
			$this->add_control(
				'btn_color_' . $state,
				[
					'label'     => esc_html__( 'رنگ متن', 'darvazeh' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .dvz-auth .dvz-btn' . $suffix => 'color: {{VALUE}};' ],
				]
			);
			$this->add_control(
				'btn_bg_' . $state,
				[
					'label'     => esc_html__( 'پس‌زمینه', 'darvazeh' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .dvz-auth .dvz-btn' . $suffix => 'background-color: {{VALUE}};' . ( 'hover' === $state ? ' filter: none;' : '' ) ],
				]
			);
			$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => 'btn_shadow_' . $state, 'selector' => '{{WRAPPER}} .dvz-auth .dvz-btn' . $suffix ] );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function style_otp(): void {
		$this->section( 'style_otp', esc_html__( 'خانه‌های کد', 'darvazeh' ) );
		$this->add_responsive_control(
			'otp_size',
			[
				'label'      => esc_html__( 'بیشینهٔ عرض هر خانه', 'darvazeh' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 28, 'max' => 80 ] ],
				'selectors'  => [ '{{WRAPPER}} .dvz-otp__boxes span' => 'flex-basis: {{SIZE}}{{UNIT}}; max-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->add_responsive_control(
			'otp_gap',
			[
				'label'      => esc_html__( 'فاصله', 'darvazeh' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 32 ] ],
				'selectors'  => [ '{{WRAPPER}} .dvz-otp__boxes' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->add_control(
			'otp_justify',
			[
				'label'     => esc_html__( 'چینش', 'darvazeh' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''              => esc_html__( 'پیش‌فرض', 'darvazeh' ),
					'flex-end'      => esc_html__( 'راست', 'darvazeh' ),
					'center'        => esc_html__( 'وسط', 'darvazeh' ),
					'space-between' => esc_html__( 'پخش در عرض', 'darvazeh' ),
				],
				'selectors' => [ '{{WRAPPER}} .dvz-otp__boxes' => 'justify-content: {{VALUE}};' ],
			]
		);
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'otp_typo', 'selector' => '{{WRAPPER}} .dvz-otp__boxes span' ] );
		$this->end_controls_section();
	}

	private function style_media(): void {
		$this->section( 'style_media', esc_html__( 'ستون تصویر', 'darvazeh' ) );
		$this->var_color( 'panel_bg', esc_html__( 'پس‌زمینه', 'darvazeh' ), '--dvz-panel' );
		$this->add_control(
			'img_fit',
			[
				'label'     => esc_html__( 'اندازهٔ تصویر', 'darvazeh' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''        => esc_html__( 'کامل دیده شود', 'darvazeh' ),
					'cover'   => esc_html__( 'پر کردن ستون', 'darvazeh' ),
				],
				'selectors' => [ '{{WRAPPER}} .dvz-media__img' => 'object-fit: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'img_pos',
			[
				'label'     => esc_html__( 'جای تصویر در ستون', 'darvazeh' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''              => esc_html__( 'پایین', 'darvazeh' ),
					'center center' => esc_html__( 'وسط', 'darvazeh' ),
					'center top'    => esc_html__( 'بالا', 'darvazeh' ),
				],
				'selectors' => [ '{{WRAPPER}} .dvz-media__img' => 'object-position: {{VALUE}};' ],
			]
		);
		$this->add_control( 'h_mark', [ 'label' => esc_html__( 'متن پس‌زمینه', 'darvazeh' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control(
			'mark_color',
			[
				'label'     => esc_html__( 'رنگ', 'darvazeh' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .dvz-media__mark' => 'color: {{VALUE}};' ],
			]
		);
		$this->add_responsive_control(
			'mark_size',
			[
				'label'      => esc_html__( 'اندازه', 'darvazeh' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 32, 'max' => 260 ] ],
				'selectors'  => [ '{{WRAPPER}} .dvz-media__mark' => 'font-size: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();
	}

	/* ================= خروجی ================= */

	protected function render() {
		$s    = $this->get_settings_for_display();
		$args = [
			'title'       => (string) ( $s['title'] ?? '' ),
			'placeholder' => (string) ( $s['placeholder'] ?? '' ),
			'button'      => (string) ( $s['button'] ?? '' ),
			'code_title'  => (string) ( $s['code_title'] ?? '' ),
			'code_text'   => (string) ( $s['code_text'] ?? '' ),
			'show_logo'   => 'yes' === ( $s['show_logo'] ?? 'yes' ),
			'logo'        => (string) ( $s['logo']['url'] ?? '' ),
			'image'       => (string) ( $s['image']['url'] ?? '' ),
			'redirect'    => (string) ( $s['redirect']['url'] ?? '' ),
			'preview'     => Module::editing(),
			'step'        => (string) ( $s['preview_step'] ?? '' ),
		];
		if ( '' !== (string) ( $s['subtitle'] ?? '' ) ) {
			$args['subtitle'] = (string) $s['subtitle'];
		}
		if ( '' !== (string) ( $s['watermark'] ?? '' ) ) {
			$args['watermark'] = (string) $s['watermark'];
		}
		foreach ( [ 'image_side', 'image_mobile' ] as $key ) {
			if ( '' !== (string) ( $s[ $key ] ?? '' ) ) {
				$args[ $key ] = (string) $s[ $key ];
			}
		}
		if ( in_array( $s['terms'] ?? '', [ 'yes', 'no' ], true ) ) {
			$args['terms'] = 'yes' === $s['terms'];
		}
		echo Form::render( $args ); // phpcs:ignore WordPress.Security.EscapeOutput -- Form escapes
	}
}
