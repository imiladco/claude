<?php
namespace Tekto_Core\Widgets\Social;

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: شبکه‌ها (پروفایل یا اشتراک‌گذاری)، برچسب و جداکننده.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_networks', [
			'label' => esc_html__( 'شبکه‌ها', 'tekto-core' ),
		] );

		$this->add_control( 'mode', [
			'label'   => esc_html__( 'کاربرد', 'tekto-core' ),
			'type'    => Controls_Manager::CHOOSE,
			'default' => 'profiles',
			'toggle'  => false,
			'options' => [
				'profiles' => [ 'title' => esc_html__( 'لینک به صفحه‌های ما', 'tekto-core' ), 'icon' => 'eicon-person' ],
				'share'    => [ 'title' => esc_html__( 'اشتراک‌گذاری این صفحه', 'tekto-core' ), 'icon' => 'eicon-share' ],
			],
		] );

		$this->add_control( 'mode_note_profiles', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'فقط نام کاربری یا شماره را بنویسید؛ لینک خودش ساخته می‌شود (لینک کامل هم قبول است). شبکهٔ بدون شناسه نمایش داده نمی‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'mode' => 'profiles' ],
		] );

		$this->add_control( 'mode_note_share', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'هر دکمه صفحهٔ فعلی (یا محصول کارت لیستینگ) را در آن شبکه به اشتراک می‌گذارد. «کپی لینک»، «اشتراک‌گذاری» (منوی اشتراک گوشی) و «ذخیره» (علاقه‌مندی‌ها) هم هست.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'mode' => 'share' ],
		] );

		$this->add_control( 'items', [
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $this->network_fields( false ),
			'default'     => [
				[ 'network' => 'instagram', 'value' => 'tekto' ],
				[ 'network' => 'facebook', 'value' => 'tekto' ],
				[ 'network' => 'whatsapp', 'value' => '09120000000' ],
			],
			'title_field' => '{{{ label || network }}}',
			'condition'   => [ 'mode' => 'profiles' ],
		] );

		$this->add_control( 'share_items', [
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $this->network_fields( true ),
			'default'     => [
				[ 'network' => 'whatsapp' ],
				[ 'network' => 'telegram' ],
				[ 'network' => 'x' ],
				[ 'network' => 'copy' ],
				[ 'network' => 'share' ],
			],
			'title_field' => '{{{ label || network }}}',
			'condition'   => [ 'mode' => 'share' ],
		] );

		$this->add_control( 'share_source', [
			'label'     => esc_html__( 'چه چیزی به اشتراک گذاشته شود', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'page',
			'options'   => [
				'page' => esc_html__( 'صفحهٔ فعلی', 'tekto-core' ),
				'item' => esc_html__( 'آیتم لیستینگ جت‌انجین (داخل کارت)', 'tekto-core' ),
			],
			'condition' => [ 'mode' => 'share' ],
		] );

		$this->add_control( 'share_title', [
			'label'       => esc_html__( 'متن همراه', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => esc_html__( 'خالی = عنوان صفحه', 'tekto-core' ),
			'condition'   => [ 'mode' => 'share' ],
		] );

		$this->add_control( 'copied_text', [
			'label'       => esc_html__( 'پیام بعد از کپی', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'لینک کپی شد', 'tekto-core' ),
			'condition'   => [ 'mode' => 'share' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_display', [
			'label' => esc_html__( 'نمایش', 'tekto-core' ),
		] );

		$this->add_control( 'label_mode', [
			'label'       => esc_html__( 'نام شبکه', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'none',
			'toggle'      => false,
			'options'     => [
				'none'    => [ 'title' => esc_html__( 'فقط آیکون', 'tekto-core' ), 'icon' => 'eicon-favorite' ],
				'text'    => [ 'title' => esc_html__( 'آیکون و نام', 'tekto-core' ), 'icon' => 'eicon-icon-box' ],
				'tooltip' => [ 'title' => esc_html__( 'نام در راهنمای هاور', 'tekto-core' ), 'icon' => 'eicon-commenting-o' ],
			],
			'description' => esc_html__( 'نام برای صفحه‌خوان‌ها همیشه هست.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'label_display', [
			'label'                => esc_html__( 'نام در این دستگاه', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show' => '--tk-social-label: initial;',
				'hide' => '--tk-social-label: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-social' => '{{VALUE}}' ],
			'description'          => esc_html__( 'مثلاً دسکتاپ با نام، موبایل فقط آیکون.', 'tekto-core' ),
			'condition'            => [ 'label_mode' => 'text' ],
		] );

		$this->add_control( 'show_sep', [
			'label'   => esc_html__( 'خط جداکننده', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'new_tab', [
			'label'     => esc_html__( 'باز شدن در تب جدید', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		$this->add_control( 'nofollow', [
			'label' => esc_html__( 'nofollow', 'tekto-core' ),
			'type'  => Controls_Manager::SWITCHER,
		] );

		$this->add_control( 'original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVG آپلودی', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'برای لوگوهای چندرنگی که جای آیکون شبکه آپلود کرده‌اید.', 'tekto-core' ),
		] );

		$this->add_control( 'save_heading', [
			'label'     => esc_html__( 'دکمهٔ ذخیره', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'saved_text', [
			'label'       => esc_html__( 'پیام پس از ذخیره', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'به علاقه‌مندی‌ها اضافه شد', 'tekto-core' ),
			'description' => esc_html__( 'در راهنمای هاور و برای صفحه‌خوان‌ها؛ فقط وقتی آیتم «ذخیره» دارید.', 'tekto-core' ),
		] );

		$this->add_control( 'unsaved_text', [
			'label'       => esc_html__( 'پیام پس از برداشتن', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'از علاقه‌مندی‌ها برداشته شد', 'tekto-core' ),
		] );

		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'برچسب دسترس‌پذیری', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'شبکه‌های اجتماعی', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	private function network_fields( bool $share ): array {
		$r = new Repeater();

		$options = Networks::options( $share );
		if ( $share ) {
			$options = array_intersect_key( $options, array_flip( array_merge( Networks::shareable(), [ Networks::CUSTOM ] ) ) );
		}

		$r->add_control( 'network', [
			'label'   => esc_html__( 'شبکه', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => $share ? 'whatsapp' : 'instagram',
			'options' => array_map( 'esc_html', $options ),
		] );

		if ( ! $share ) {
			$r->add_control( 'value', [
				'label'       => esc_html__( 'شناسه، شماره یا لینک', 'tekto-core' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => [ 'active' => true ],
				'label_block' => true,
				'placeholder' => 'tekto',
				'description' => esc_html__( 'اینستاگرام/تلگرام/…: نام کاربری بدون @. واتساپ و تلفن: شماره (۰۹۱۲… هم درست است). ایمیل: نشانی ایمیل. نقشه و وب‌سایت: لینک.', 'tekto-core' ),
				'condition'   => [ 'network!' => [ 'custom', 'save' ] ],
			] );

			$r->add_control( 'message', [
				'label'       => esc_html__( 'پیام آماده', 'tekto-core' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'dynamic'     => [ 'active' => true ],
				'placeholder' => esc_html__( 'سلام، دربارهٔ … سؤال داشتم', 'tekto-core' ),
				'description' => esc_html__( 'در پنجرهٔ گفت‌وگوی واتساپ از قبل نوشته می‌شود.', 'tekto-core' ),
				'condition'   => [ 'network' => 'whatsapp' ],
			] );
		}

		$r->add_control( 'link', [
			'label'       => esc_html__( 'لینک', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'options'     => false,
			'description' => $share ? esc_html__( '{url} و {title} با نشانی و عنوان صفحه جایگزین می‌شوند.', 'tekto-core' ) : '',
			'condition'   => [ 'network' => 'custom' ],
		] );

		$r->add_control( 'label', [
			'label'       => esc_html__( 'نام', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی = نام شبکه', 'tekto-core' ),
		] );

		$r->add_control( 'icon', [
			'label'       => esc_html__( 'آیکون جایگزین', 'tekto-core' ),
			'type'        => Controls_Manager::ICONS,
			'skin'        => 'inline',
			'description' => esc_html__( 'خالی = آیکون طرح تکتو. برای ایتا، بله، روبیکا و آپارات می‌توانید لوگوی رسمی را آپلود کنید.', 'tekto-core' ),
		] );

		$r->add_control( 'save_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'محصول صفحه (یا کارت لیستینگ) را در علاقه‌مندی‌ها ذخیره می‌کند؛ مهمان در مرورگر، کاربر واردشده در حسابش. همان لیست در بخش علاقه‌مندی‌های صفحهٔ سبد خرید نمایش داده می‌شود. بیرون از صفحهٔ محصول نمایش داده نمی‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'network' => 'save' ],
		] );

		$r->add_control( 'label_saved', [
			'label'       => esc_html__( 'نام پس از ذخیره', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'ذخیره شده', 'tekto-core' ),
			'condition'   => [ 'network' => 'save' ],
		] );

		$r->add_control( 'icon_saved', [
			'label'       => esc_html__( 'آیکون پس از ذخیره', 'tekto-core' ),
			'type'        => Controls_Manager::ICONS,
			'skin'        => 'inline',
			'description' => esc_html__( 'خالی = نشانک توپر.', 'tekto-core' ),
			'condition'   => [ 'network' => 'save' ],
		] );

		$r->add_control( 'item_colors', [
			'label'     => esc_html__( 'رنگ اختصاصی این آیتم', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$colors = [
			'item_color'       => [ esc_html__( 'آیکون', 'tekto-core' ), '--tk-social-color', null ],
			'item_color_hover' => [ esc_html__( 'آیکون (هاور)', 'tekto-core' ), '--tk-social-hover', null ],
			'item_bg'          => [ esc_html__( 'پس‌زمینه', 'tekto-core' ), '--tk-social-bg', null ],
			'item_bg_hover'    => [ esc_html__( 'پس‌زمینه (هاور)', 'tekto-core' ), '--tk-social-bg-hover', null ],
			'item_color_on'    => [ esc_html__( 'آیکون (ذخیره‌شده)', 'tekto-core' ), '--tk-social-on', [ 'network' => 'save' ] ],
			'item_bg_on'       => [ esc_html__( 'پس‌زمینه (ذخیره‌شده)', 'tekto-core' ), '--tk-social-bg-on', [ 'network' => 'save' ] ],
		];

		foreach ( $colors as $key => [ $label, $var, $cond ] ) {
			$r->add_control( $key, [
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .tk-social__link' => $var . ': {{VALUE}};' ],
			] + ( $cond ? [ 'condition' => $cond ] : [] ) );
		}

		return $r->get_controls();
	}
}
