<?php
namespace Darban\Elementor;

use Darban\Front\Assets;
use Darban\Front\Form;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «فرم ورود دربان».
 *
 * زبانهٔ «محتوا»: متن‌ها، لوگو، تصویر کناری، رفتار بعد از ورود و مرحلهٔ
 * پیش‌نمایش. زبانهٔ «استایل»: کارت، رنگ‌ها، عنوان و متن، ورودی، دکمه،
 * خانه‌های کد و ستون تصویر. خالی گذاشتن هر گزینه یعنی «مطابق تنظیمات
 * افزونه». استایل‌ها متغیرهای --dbn-* روی کارت را عوض می‌کنند تا همهٔ
 * مرحله‌ها (حتی آن‌هایی که بعداً ساخته می‌شوند) یکدست بمانند.
 */
class Login_Widget extends Widget_Base {

	public function get_name() {
		return 'darban-login';
	}

	public function get_title() {
		return esc_html__( 'فرم ورود دربان', 'darban' );
	}

	public function get_icon() {
		return 'eicon-lock-user';
	}

	public function get_categories() {
		return [ Module::CATEGORY ];
	}

	public function get_keywords() {
		return [ 'login', 'otp', 'sms', 'ورود', 'ثبت نام', 'پیامک', 'دربان' ];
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
		$this->start_controls_section( 'section_texts', [ 'label' => esc_html__( 'متن‌ها', 'darban' ) ] );

		$hint = esc_html__( 'خالی: از تنظیمات افزونه', 'darban' );
		foreach ( [
			'title'       => esc_html__( 'عنوان', 'darban' ),
			'subtitle'    => esc_html__( 'زیرعنوان', 'darban' ),
			'placeholder' => esc_html__( 'راهنمای فیلد شماره', 'darban' ),
			'button'      => esc_html__( 'متن دکمه', 'darban' ),
			'code_title'  => esc_html__( 'عنوان مرحلهٔ کد', 'darban' ),
			'code_text'   => esc_html__( 'توضیح مرحلهٔ کد', 'darban' ),
		] as $key => $label ) {
			$this->add_control(
				$key,
				[
					'label'       => $label,
					'type'        => Controls_Manager::TEXT,
					'placeholder' => $hint,
					'label_block' => true,
					'description' => 'code_text' === $key ? esc_html__( '{phone} جای شمارهٔ کاربر می‌نشیند.', 'darban' ) : '',
					'dynamic'     => [ 'active' => true ],
				]
			);
		}
		$this->add_control(
			'terms',
			[
				'label'   => esc_html__( 'متن قوانین زیر فرم', 'darban' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					''    => esc_html__( 'مطابق تنظیمات افزونه', 'darban' ),
					'yes' => esc_html__( 'نمایش', 'darban' ),
					'no'  => esc_html__( 'پنهان', 'darban' ),
				],
			]
		);
		$this->end_controls_section();
	}

	private function content_logo(): void {
		$this->start_controls_section( 'section_logo', [ 'label' => esc_html__( 'لوگو', 'darban' ) ] );
		$this->add_control(
			'show_logo',
			[
				'label'        => esc_html__( 'نمایش لوگو', 'darban' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			]
		);
		$this->add_control(
			'logo',
			[
				'label'       => esc_html__( 'تصویر لوگو', 'darban' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => esc_html__( 'خالی: لوگوی تنظیمات افزونه یا لوگوی سایت', 'darban' ),
				'condition'   => [ 'show_logo' => 'yes' ],
				'dynamic'     => [ 'active' => true ],
			]
		);
		$this->end_controls_section();
	}

	private function content_image(): void {
		$this->start_controls_section( 'section_image', [ 'label' => esc_html__( 'تصویر کناری', 'darban' ) ] );
		$this->add_control(
			'image_side',
			[
				'label'   => esc_html__( 'جای تصویر', 'darban' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					''      => esc_html__( 'مطابق تنظیمات افزونه', 'darban' ),
					'end'   => esc_html__( 'چپ فرم', 'darban' ),
					'start' => esc_html__( 'راست فرم', 'darban' ),
					'none'  => esc_html__( 'بدون تصویر', 'darban' ),
				],
			]
		);
		$this->add_control(
			'image',
			[
				'label'     => esc_html__( 'تصویر', 'darban' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ 'image_side!' => 'none' ],
				'dynamic'   => [ 'active' => true ],
			]
		);
		$this->add_control(
			'watermark',
			[
				'label'       => esc_html__( 'متن پس‌زمینه', 'darban' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'خالی: از تنظیمات افزونه', 'darban' ),
				'description' => esc_html__( 'نوشتهٔ درشت و کم‌رنگ پشت تصویر؛ مثلاً نام برند.', 'darban' ),
				'condition'   => [ 'image_side!' => 'none' ],
			]
		);
		$this->add_control(
			'image_mobile',
			[
				'label'     => esc_html__( 'تصویر در موبایل', 'darban' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''     => esc_html__( 'مطابق تنظیمات افزونه', 'darban' ),
					'hide' => esc_html__( 'پنهان', 'darban' ),
					'top'  => esc_html__( 'نوار بالای فرم', 'darban' ),
				],
				'condition' => [ 'image_side!' => 'none' ],
			]
		);
		$this->end_controls_section();
	}

	private function content_behavior(): void {
		$this->start_controls_section( 'section_behavior', [ 'label' => esc_html__( 'رفتار', 'darban' ) ] );
		$this->add_control(
			'redirect',
			[
				'label'       => esc_html__( 'انتقال پس از ورود', 'darban' ),
				'type'        => Controls_Manager::URL,
				'options'     => false,
				'placeholder' => esc_html__( 'خالی: تنظیمات افزونه یا همین صفحه', 'darban' ),
				'dynamic'     => [ 'active' => true ],
			]
		);
		$this->add_control(
			'preview_step',
			[
				'label'       => esc_html__( 'مرحلهٔ پیش‌نمایش', 'darban' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'separator'   => 'before',
				'options'     => [
					''               => esc_html__( 'شماره موبایل', 'darban' ),
					'code'           => esc_html__( 'کد تأیید', 'darban' ),
					'password'       => esc_html__( 'رمز عبور', 'darban' ),
					'register'       => esc_html__( 'تکمیل ثبت‌نام', 'darban' ),
					'staff_password' => esc_html__( 'رمز حساب مدیریتی', 'darban' ),
					'done'           => esc_html__( 'ورود موفق', 'darban' ),
				],
				'description' => esc_html__( 'فقط در ویرایشگر، برای طراحی همهٔ مرحله‌ها. در سایت همیشه از شماره شروع می‌شود.', 'darban' ),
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
			'selectors'  => [ '{{WRAPPER}} .dbn-card' => $var . ': {{SIZE}}{{UNIT}};' ],
		];
		$responsive ? $this->add_responsive_control( $id, $args ) : $this->add_control( $id, $args );
	}

	private function var_color( string $id, string $label, string $var ): void {
		$this->add_control(
			$id,
			[
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .dbn-card' => $var . ': {{VALUE}};' ],
			]
		);
	}

	private function style_card(): void {
		$this->section( 'style_card', esc_html__( 'کارت', 'darban' ) );
		$this->add_responsive_control(
			'card_width',
			[
				'label'      => esc_html__( 'بیشینهٔ عرض', 'darban' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1400 ], '%' => [ 'min' => 30, 'max' => 100 ] ],
				'selectors'  => [ '{{WRAPPER}} .dbn-auth' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->var_slider( 'card_height', esc_html__( 'کمینهٔ ارتفاع', 'darban' ), '--dbn-card-h', [ 'min' => 0, 'max' => 900 ] );
		$this->add_responsive_control(
			'pane_width',
			[
				'label'       => esc_html__( 'عرض ستون فرم', 'darban' ),
				'description' => esc_html__( 'بقیهٔ عرض کارت مال ستون تصویر است. درصد یعنی سهم از عرض کارت.', 'darban' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px', '%' ],
				'range'       => [ 'px' => [ 'min' => 260, 'max' => 900 ], '%' => [ 'min' => 25, 'max' => 75 ] ],
				'selectors'   => [ '{{WRAPPER}} .dbn-card' => '--dbn-pane-w: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->var_slider( 'pane_pad', esc_html__( 'فاصلهٔ درونی', 'darban' ), '--dbn-pad', [ 'min' => 8, 'max' => 64 ] );
		$this->add_control(
			'align',
			[
				'label'     => esc_html__( 'جای کارت', 'darban' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'right'  => [ 'title' => esc_html__( 'راست', 'darban' ), 'icon' => 'eicon-h-align-right' ],
					'center' => [ 'title' => esc_html__( 'وسط', 'darban' ), 'icon' => 'eicon-h-align-center' ],
					'left'   => [ 'title' => esc_html__( 'چپ', 'darban' ), 'icon' => 'eicon-h-align-left' ],
				],
				'selectors_dictionary' => [
					'right'  => 'margin-inline: 0 auto;',
					'center' => 'margin-inline: auto;',
					'left'   => 'margin-inline: auto 0;',
				],
				'selectors' => [ '{{WRAPPER}} .dbn-auth' => '{{VALUE}}' ],
			]
		);
		$this->var_color( 'card_bg', esc_html__( 'پس‌زمینه', 'darban' ), '--dbn-bg' );
		$this->var_color( 'card_line', esc_html__( 'رنگ خط‌ها', 'darban' ), '--dbn-line' );
		$this->add_group_control( Group_Control_Border::get_type(), [ 'name' => 'card_border', 'selector' => '{{WRAPPER}} .dbn-card' ] );
		$this->var_slider( 'card_radius', esc_html__( 'گردی گوشه', 'darban' ), '--dbn-radius', [ 'min' => 0, 'max' => 40 ], false );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => 'card_shadow', 'selector' => '{{WRAPPER}} .dbn-card' ] );
		$this->end_controls_section();
	}

	private function style_colors(): void {
		$this->section( 'style_colors', esc_html__( 'رنگ‌ها', 'darban' ) );
		$this->var_color( 'c_primary', esc_html__( 'رنگ اصلی (دکمه و فوکوس)', 'darban' ), '--dbn-primary' );
		$this->var_color( 'c_link', esc_html__( 'پیوندها', 'darban' ), '--dbn-link' );
		$this->var_color( 'c_text', esc_html__( 'متن', 'darban' ), '--dbn-text' );
		$this->var_color( 'c_muted', esc_html__( 'متن کم‌رنگ', 'darban' ), '--dbn-muted' );
		$this->var_color( 'c_error', esc_html__( 'خطا', 'darban' ), '--dbn-error' );
		$this->end_controls_section();
	}

	private function style_texts(): void {
		$this->section( 'style_texts', esc_html__( 'لوگو و متن‌ها', 'darban' ) );
		$this->var_slider( 'logo_width', esc_html__( 'عرض لوگو', 'darban' ), '--dbn-logo-w', [ 'min' => 40, 'max' => 260 ] );
		$this->add_responsive_control(
			'logo_align',
			[
				'label'     => esc_html__( 'جای لوگو', 'darban' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'start'  => [ 'title' => esc_html__( 'راست', 'darban' ), 'icon' => 'eicon-text-align-right' ],
					'center' => [ 'title' => esc_html__( 'وسط', 'darban' ), 'icon' => 'eicon-text-align-center' ],
					'end'    => [ 'title' => esc_html__( 'چپ', 'darban' ), 'icon' => 'eicon-text-align-left' ],
				],
				'selectors' => [ '{{WRAPPER}} .dbn-logo' => 'text-align: {{VALUE}};' ],
			]
		);
		$this->add_control( 'h_title', [ 'label' => esc_html__( 'عنوان', 'darban' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'title_typo', 'selector' => '{{WRAPPER}} .dbn-title, {{WRAPPER}} .dbn-timer' ] );
		$this->add_control( 'h_sub', [ 'label' => esc_html__( 'زیرعنوان و توضیح', 'darban' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'sub_typo', 'selector' => '{{WRAPPER}} .dbn-sub, {{WRAPPER}} .dbn-label' ] );
		$this->add_control( 'h_foot', [ 'label' => esc_html__( 'متن پایین فرم', 'darban' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'foot_typo', 'selector' => '{{WRAPPER}} .dbn-foot, {{WRAPPER}} .dbn-links' ] );
		$this->end_controls_section();
	}

	private function style_input(): void {
		$this->section( 'style_input', esc_html__( 'فیلدها', 'darban' ) );
		$this->var_slider( 'ctl_height', esc_html__( 'ارتفاع فیلد و دکمه', 'darban' ), '--dbn-ctl-h', [ 'min' => 32, 'max' => 72 ] );
		$this->var_slider( 'ctl_radius', esc_html__( 'گردی فیلد و دکمه', 'darban' ), '--dbn-ctl-radius', [ 'min' => 0, 'max' => 36 ], false );
		$this->add_responsive_control(
			'field_border_w',
			[
				'label'      => esc_html__( 'ضخامت کادر', 'darban' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
				'selectors'  => [ '{{WRAPPER}} .dbn-auth .dbn-input, {{WRAPPER}} .dbn-otp__boxes span' => 'border-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'input_typo', 'selector' => '{{WRAPPER}} .dbn-auth .dbn-input' ] );
		$this->add_control(
			'placeholder_color',
			[
				'label'     => esc_html__( 'رنگ متن راهنما', 'darban' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .dbn-auth .dbn-input::placeholder' => 'color: {{VALUE}};' ],
			]
		);

		// عادی / هنگام تایپ (فوکوس)؛ خانه‌های کد هم همین حالت را می‌گیرند
		$focus = '{{WRAPPER}} .dbn-auth .dbn-input:focus, {{WRAPPER}} .dbn-auth .dbn-otp__boxes span.is-on';
		$this->start_controls_tabs( 'field_tabs', [ 'separator' => 'before' ] );

		$this->start_controls_tab( 'field_normal', [ 'label' => esc_html__( 'عادی', 'darban' ) ] );
		$this->var_color( 'field_bg', esc_html__( 'پس‌زمینه', 'darban' ), '--dbn-field' );
		$this->var_color( 'field_line', esc_html__( 'رنگ کادر', 'darban' ), '--dbn-field-line' );
		$this->add_control(
			'field_text',
			[
				'label'     => esc_html__( 'رنگ متن', 'darban' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .dbn-auth .dbn-input, {{WRAPPER}} .dbn-otp__boxes span' => 'color: {{VALUE}};' ],
			]
		);
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => 'field_shadow', 'selector' => '{{WRAPPER}} .dbn-auth .dbn-input:not(:focus), {{WRAPPER}} .dbn-otp__boxes span:not(.is-on)' ] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'field_focus', [ 'label' => esc_html__( 'هنگام تایپ', 'darban' ) ] );
		$this->var_color( 'focus_bg', esc_html__( 'پس‌زمینه', 'darban' ), '--dbn-focus-bg' );
		$this->var_color( 'focus_line', esc_html__( 'رنگ کادر و سایه', 'darban' ), '--dbn-focus-line' );
		$this->var_color( 'focus_text', esc_html__( 'رنگ متن', 'darban' ), '--dbn-focus-text' );
		$this->add_control(
			'focus_shadow',
			[
				'label'                => esc_html__( 'سایه', 'darban' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '',
				'options'              => [
					''       => esc_html__( 'هاله (پیش‌فرض)', 'darban' ),
					'ring'   => esc_html__( 'حلقهٔ کم‌رنگ', 'darban' ),
					'line'   => esc_html__( 'فقط کادر پررنگ', 'darban' ),
					'none'   => esc_html__( 'بدون سایه', 'darban' ),
					'custom' => esc_html__( 'دلخواه…', 'darban' ),
				],
				'selectors_dictionary' => [
					'ring'   => '0 0 0 3px var(--dbn-focus-ring)',
					'line'   => '0 0 0 1px var(--dbn-focus-c)',
					'none'   => 'none',
					'custom' => 'none',
				],
				// یک کلاس بیشتر از قاعدهٔ تنظیمات افزونه (.dbn-auth--focus-* .dbn-card)
				'selectors'            => [ '{{WRAPPER}} .dbn-auth .dbn-card' => '--dbn-focus-shadow: {{VALUE}};' ],
			]
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'focus_box',
				'selector'  => $focus,
				'condition' => [ 'focus_shadow' => 'custom' ],
			]
		);
		$this->add_responsive_control(
			'focus_border_w',
			[
				'label'      => esc_html__( 'ضخامت کادر', 'darban' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 4 ] ],
				'selectors'  => [ $focus => 'border-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function style_button(): void {
		$this->section( 'style_button', esc_html__( 'دکمه', 'darban' ) );
		$this->add_responsive_control(
			'btn_width',
			[
				'label'     => esc_html__( 'عرض', 'darban' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''     => esc_html__( 'پیش‌فرض (موبایل تمام‌عرض)', 'darban' ),
					'auto' => esc_html__( 'به اندازهٔ متن', 'darban' ),
					'100%' => esc_html__( 'تمام‌عرض', 'darban' ),
				],
				'selectors' => [ '{{WRAPPER}} .dbn-auth .dbn-btn' => 'width: {{VALUE}};' ],
			]
		);
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'btn_typo', 'selector' => '{{WRAPPER}} .dbn-auth .dbn-btn' ] );
		$this->add_responsive_control(
			'btn_pad',
			[
				'label'      => esc_html__( 'فاصلهٔ افقی متن', 'darban' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 8, 'max' => 64 ] ],
				'selectors'  => [ '{{WRAPPER}} .dbn-auth .dbn-btn' => 'padding-inline: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->start_controls_tabs( 'btn_tabs' );
		foreach ( [ 'normal' => esc_html__( 'عادی', 'darban' ), 'hover' => esc_html__( 'هاور', 'darban' ) ] as $state => $label ) {
			$suffix = 'hover' === $state ? ':hover' : '';
			$this->start_controls_tab( 'btn_' . $state, [ 'label' => $label ] );
			$this->add_control(
				'btn_color_' . $state,
				[
					'label'     => esc_html__( 'رنگ متن', 'darban' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .dbn-auth .dbn-btn' . $suffix => 'color: {{VALUE}};' ],
				]
			);
			$this->add_control(
				'btn_bg_' . $state,
				[
					'label'     => esc_html__( 'پس‌زمینه', 'darban' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .dbn-auth .dbn-btn' . $suffix => 'background-color: {{VALUE}};' . ( 'hover' === $state ? ' filter: none;' : '' ) ],
				]
			);
			$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => 'btn_shadow_' . $state, 'selector' => '{{WRAPPER}} .dbn-auth .dbn-btn' . $suffix ] );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function style_otp(): void {
		$this->section( 'style_otp', esc_html__( 'خانه‌های کد', 'darban' ) );
		$this->add_responsive_control(
			'otp_size',
			[
				'label'       => esc_html__( 'اندازهٔ هر خانه (مربع)', 'darban' ),
				'description' => esc_html__( 'ضلع هر مربع؛ مثلاً ۵۸. اگر جا کم باشد مربع‌ها با هم کوچک می‌شوند. خالی = هم‌قد فیلدها.', 'darban' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px' ],
				'range'       => [ 'px' => [ 'min' => 28, 'max' => 96 ] ],
				'selectors'   => [ '{{WRAPPER}} .dbn-card' => '--dbn-otp-w: {{SIZE}}px; --dbn-otp-mw: {{SIZE}}px; --dbn-otp-h: auto; --dbn-otp-mh: auto; --dbn-otp-ar: 1; --dbn-otp-mar: 1; --dbn-otp-fs: max(16px, calc({{SIZE}}px * .36)); --dbn-otp-mfs: max(16px, calc({{SIZE}}px * .36));' ],
			]
		);
		$this->add_responsive_control(
			'otp_gap',
			[
				'label'      => esc_html__( 'فاصله', 'darban' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 32 ] ],
				'selectors'  => [ '{{WRAPPER}} .dbn-card' => '--dbn-otp-gap: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->add_control(
			'otp_justify',
			[
				'label'     => esc_html__( 'چینش', 'darban' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''              => esc_html__( 'پیش‌فرض', 'darban' ),
					'flex-end'      => esc_html__( 'راست', 'darban' ),
					'center'        => esc_html__( 'وسط', 'darban' ),
					'space-between' => esc_html__( 'پخش در عرض', 'darban' ),
				],
				'selectors' => [ '{{WRAPPER}} .dbn-otp__boxes' => 'justify-content: {{VALUE}};' ],
			]
		);
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'otp_typo', 'selector' => '{{WRAPPER}} .dbn-otp__boxes span' ] );
		$this->end_controls_section();
	}

	private function style_media(): void {
		$this->section( 'style_media', esc_html__( 'ستون تصویر', 'darban' ) );
		$this->var_color( 'panel_bg', esc_html__( 'پس‌زمینه', 'darban' ), '--dbn-panel' );
		$this->add_control(
			'img_fit',
			[
				'label'     => esc_html__( 'اندازهٔ تصویر', 'darban' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''        => esc_html__( 'کامل دیده شود', 'darban' ),
					'cover'   => esc_html__( 'پر کردن ستون', 'darban' ),
				],
				'selectors' => [ '{{WRAPPER}} .dbn-media__img' => 'object-fit: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'img_pos',
			[
				'label'     => esc_html__( 'جای تصویر در ستون', 'darban' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''              => esc_html__( 'پایین', 'darban' ),
					'center center' => esc_html__( 'وسط', 'darban' ),
					'center top'    => esc_html__( 'بالا', 'darban' ),
				],
				'selectors' => [ '{{WRAPPER}} .dbn-media__img' => 'object-position: {{VALUE}};' ],
			]
		);
		$this->add_control( 'h_mark', [ 'label' => esc_html__( 'متن پس‌زمینه', 'darban' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control(
			'mark_color',
			[
				'label'     => esc_html__( 'رنگ', 'darban' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .dbn-media__mark' => 'color: {{VALUE}};' ],
			]
		);
		$this->add_responsive_control(
			'mark_size',
			[
				'label'      => esc_html__( 'اندازه', 'darban' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 32, 'max' => 260 ] ],
				'selectors'  => [ '{{WRAPPER}} .dbn-media__mark' => 'font-size: {{SIZE}}{{UNIT}};' ],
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
