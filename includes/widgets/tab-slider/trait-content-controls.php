<?php
namespace Tekto_Core\Widgets\Tab_Slider;

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: اسلایدها (تکرارشوندهٔ تودرتو؛ هر ردیف = یک تب + یک کانتینر)،
 * تب‌ها، ناوبری و حرکت.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->content_slides();
		$this->content_tabs();
		$this->content_nav();
		$this->content_motion();
	}

	/** نمایش/پنهان واکنش‌گرا که فقط یک متغیر display را عوض می‌کند */
	private function ts_display( string $id, string $label, string $var, string $show, array $defaults, array $condition ): void {
		$this->add_responsive_control( $id, [
			'label'                => $label,
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'toggle'               => false,
			'default'              => $defaults[0],
			'tablet_default'       => $defaults[1],
			'mobile_default'       => $defaults[2],
			'selectors_dictionary' => [ 'show' => $var . ': ' . $show . ';', 'hide' => $var . ': none;' ],
			'selectors'            => [ '{{WRAPPER}} .tk-ts' => '{{VALUE}}' ],
			'condition'            => $condition,
		] );
	}

	/* ---------------- اسلایدها ---------------- */

	private function content_slides(): void {
		$text = $this->ts_text();
		$this->start_controls_section( 'section_slides', [ 'label' => $text ? esc_html__( 'تب‌ها و محتوا', 'tekto-core' ) : esc_html__( 'اسلایدها', 'tekto-core' ) ] );

		$this->add_control( 'slides_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => $text
				? esc_html__( 'محتوای هر تب یک کانتینر المنتور است: در پیش‌نمایش هر ویجتی را داخلش بکشید. با انتخاب ردیف، همان تب باز می‌شود.', 'tekto-core' )
				: esc_html__( 'هر اسلاید یک کانتینر المنتور است: در پیش‌نمایش هر ویجتی را داخلش بکشید. با انتخاب ردیف، همان اسلاید باز می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$repeater = new Repeater();
		$repeater->add_control( 'tab_title', [
			'label'       => esc_html__( 'عنوان تب', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'عنوان تب', 'tekto-core' ),
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );
		if ( ! $this->ts_text() ) {
			$repeater->add_control( 'tab_image', [
				'label'   => esc_html__( 'تصویر تب', 'tekto-core' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => [ 'active' => true ],
			] );
		}
		$repeater->add_control( 'slide_bg', [
			'label'       => $text ? esc_html__( 'رنگ کادر محتوای همین تب', 'tekto-core' ) : esc_html__( 'رنگ کادر همین اسلاید', 'tekto-core' ),
			'type'        => Controls_Manager::COLOR,
			'selectors'   => [ '{{WRAPPER}} {{CURRENT_ITEM}}' => '--tk-ts-slide-bg: {{VALUE}};' ],
			'description' => esc_html__( 'خالی = رنگ «کادر اسلاید» در تب استایل.', 'tekto-core' ),
		] );

		$defaults = [];
		foreach ( $this->ts_tabs() as $title ) {
			$defaults[] = [ 'tab_title' => $title ];
		}

		$this->add_control( 'slides', [
			'label'       => $text ? esc_html__( 'تب‌ها', 'tekto-core' ) : esc_html__( 'اسلایدها', 'tekto-core' ),
			// همان کنترل تکرارشوندهٔ تودرتوی المنتور (Control_Nested_Repeater::CONTROL_TYPE)
			'type'        => 'nested-elements-repeater',
			'fields'      => $repeater->get_controls(),
			'default'     => $defaults,
			'title_field' => '{{{ tab_title }}}',
			'button_text' => $text ? esc_html__( 'افزودن تب', 'tekto-core' ) : esc_html__( 'افزودن اسلاید', 'tekto-core' ),
		] );

		$this->add_control( 'start_slide', [
			'label'     => $text ? esc_html__( 'تب فعال در شروع', 'tekto-core' ) : esc_html__( 'اسلاید شروع', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1,
			'max'       => 50,
			'default'   => 1,
			'separator' => 'before',
		] );
		$this->add_control( 'aria_label', [
			'label'       => $text ? esc_html__( 'نام گروه تب‌ها (صفحه‌خوان)', 'tekto-core' ) : esc_html__( 'نام اسلایدر (صفحه‌خوان)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مثلاً: پیشنهادهای ویژه', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/* ---------------- تب‌ها ---------------- */

	private function content_tabs(): void {
		$this->start_controls_section( 'section_tabs', [ 'label' => esc_html__( 'تب‌ها', 'tekto-core' ) ] );

		$this->add_control( 'show_tabs', [
			'label'   => esc_html__( 'ردیف تب‌ها', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->ts_display( 'tabs_display', esc_html__( 'نمایش در این دستگاه', 'tekto-core' ), '--tk-ts-tabs-display', 'block', [ 'show', 'show', 'show' ], [ 'show_tabs' => 'yes' ] );
		$this->add_responsive_control( 'tabs_position', [
			'label'                => esc_html__( 'جای تب‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'top'    => [ 'title' => esc_html__( 'بالای اسلاید (طرح)', 'tekto-core' ), 'icon' => 'eicon-v-align-top' ],
				'bottom' => [ 'title' => esc_html__( 'زیر اسلاید', 'tekto-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'selectors_dictionary' => [
				'top'    => '--tk-ts-tabs-order: -1; --tk-ts-tabs-mt: 0px; --tk-ts-tabs-mb: var(--tk-ts-space);',
				'bottom' => '--tk-ts-tabs-order: 3; --tk-ts-tabs-mt: var(--tk-ts-space); --tk-ts-tabs-mb: 0px;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ts' => '{{VALUE}}' ],
			'condition'            => [ 'show_tabs' => 'yes' ],
		] );
		if ( ! $this->ts_text() ) {
		$this->add_control( 'tab_image_size', [
			'label'     => esc_html__( 'اندازهٔ فایل تصویر', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'medium',
			'options'   => [
				'thumbnail'    => esc_html__( 'بندانگشتی', 'tekto-core' ),
				'medium'       => esc_html__( 'متوسط', 'tekto-core' ),
				'medium_large' => esc_html__( 'متوسط بزرگ', 'tekto-core' ),
				'large'        => esc_html__( 'بزرگ', 'tekto-core' ),
				'full'         => esc_html__( 'اصلی', 'tekto-core' ),
			],
			'condition' => [ 'show_tabs' => 'yes' ],
		] );
		$this->add_control( 'tab_placeholder', [
			'label'       => esc_html__( 'حرف اول برای تب بی‌تصویر', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'condition'   => [ 'show_tabs' => 'yes' ],
		] );
		}

		$this->end_controls_section();
	}

	/* ---------------- ناوبری ---------------- */

	private function content_nav(): void {
		$this->start_controls_section( 'section_nav', [ 'label' => esc_html__( 'فلش‌ها و نقطه‌ها', 'tekto-core' ) ] );

		$on = $this->ts_text() ? '' : 'yes';
		$this->add_control( 'arrows', [
			'label'   => esc_html__( 'فلش‌ها', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => $on,
		] );
		$this->ts_display( 'arrows_display', esc_html__( 'نمایش فلش‌ها در این دستگاه', 'tekto-core' ), '--tk-ts-arrows-display', 'flex', [ 'show', 'hide', 'hide' ], [ 'arrows' => 'yes' ] );

		foreach ( [ 'prev_icon' => __( 'فلش قبلی (طرح تکتو)', 'tekto-core' ), 'next_icon' => __( 'فلش بعدی (طرح تکتو)', 'tekto-core' ) ] as $prefix => $label ) {
			$this->add_control( $prefix . '_type', [
				'label'     => esc_html( $label ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'design',
				'options'   => [ 'design' => esc_html( $label ), 'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ) ],
				'condition' => [ 'arrows' => 'yes' ],
			] );
			$this->add_control( $prefix, [
				'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'condition' => [ 'arrows' => 'yes', $prefix . '_type' => 'custom' ],
			] );
		}

		$this->add_control( 'dots', [
			'label'     => esc_html__( 'نقطه‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => $on,
			'separator' => 'before',
		] );
		$this->ts_display( 'dots_display', esc_html__( 'نمایش نقطه‌ها در این دستگاه', 'tekto-core' ), '--tk-ts-dots-display', 'flex', [ 'hide', 'show', 'show' ], [ 'dots' => 'yes' ] );
		$this->add_control( 'dots_dynamic', [
			'label'       => esc_html__( 'نقطه‌های دور کوچک‌تر', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'مثل طرح: نقطه‌هایی که از اسلاید فعال دورترند ریزتر می‌شوند.', 'tekto-core' ),
			'condition'   => [ 'dots' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- حرکت ---------------- */

	private function content_motion(): void {
		$this->start_controls_section( 'section_motion', [ 'label' => esc_html__( 'انیمیشن و پخش خودکار', 'tekto-core' ) ] );

		$this->add_control( 'intro', [
			'label'       => esc_html__( 'انیمیشن ورود هنگام بارگذاری', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'تب‌ها پله‌ای ظاهر می‌شوند و محتوای اسلاید اول وارد می‌شود (فقط CSS؛ بدون تأخیر در بارگذاری).', 'tekto-core' ),
		] );
		$this->add_control( 'effect', [
			'label'   => esc_html__( 'جابه‌جایی اسلاید', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => $this->ts_text() ? 'fade' : 'slide',
			'options' => [
				'slide'   => esc_html__( 'کشویی با عمق (پارالاکس)', 'tekto-core' ),
				'fade'    => esc_html__( 'محو نرم', 'tekto-core' ),
				'curtain' => esc_html__( 'پرده (باز شدن از سمت حرکت)', 'tekto-core' ),
				'zoom'    => esc_html__( 'زوم سینمایی', 'tekto-core' ),
			],
		] );
		$this->add_control( 'speed', [
			'label'   => esc_html__( 'مدت جابه‌جایی (میلی‌ثانیه)', 'tekto-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 150,
			'max'     => 3000,
			'step'    => 50,
			'default' => 700,
		] );
		$this->add_control( 'easing', [
			'label'   => esc_html__( 'منحنی حرکت', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'smooth',
			'options' => [
				'smooth' => esc_html__( 'نرم (پیش‌فرض)', 'tekto-core' ),
				'snappy' => esc_html__( 'سریع و قاطع', 'tekto-core' ),
				'spring' => esc_html__( 'فنری', 'tekto-core' ),
				'linear' => esc_html__( 'یکنواخت', 'tekto-core' ),
			],
		] );
		$this->add_control( 'content_motion', [
			'label'       => esc_html__( 'ورود محتوای اسلاید', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'rise',
			'options'     => [
				'rise' => esc_html__( 'بالا آمدن پله‌ای', 'tekto-core' ),
				'blur' => esc_html__( 'از مه بیرون آمدن', 'tekto-core' ),
				'zoom' => esc_html__( 'بزرگ شدن پله‌ای', 'tekto-core' ),
				'none' => esc_html__( 'بدون', 'tekto-core' ),
			],
			'description' => esc_html__( 'ویجت‌های داخل کانتینر اسلاید یکی‌یکی وارد می‌شوند.', 'tekto-core' ),
			'separator'   => 'before',
		] );
		$this->add_control( 'content_stagger', [
			'label'     => esc_html__( 'فاصلهٔ ورود هر بخش (میلی‌ثانیه)', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 0,
			'max'       => 400,
			'step'      => 10,
			'default'   => 90,
			'condition' => [ 'content_motion!' => 'none' ],
		] );

		$this->add_control( 'autoplay', [
			'label'     => esc_html__( 'پخش خودکار', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => $this->ts_text() ? '' : 'yes',
			'separator' => 'before',
			'description' => esc_html__( 'در ویرایشگر خاموش است تا اسلاید زیر دستتان عوض نشود.', 'tekto-core' ),
		] );
		$this->add_control( 'autoplay_delay', [
			'label'     => esc_html__( 'ماندن روی هر اسلاید (میلی‌ثانیه)', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1500,
			'max'       => 30000,
			'step'      => 500,
			'default'   => 6000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'pause_hover', [
			'label'     => esc_html__( 'توقف با رفتن ماوس روی اسلایدر', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'progress', [
			'label'     => esc_html__( 'نمایش زمان باقی‌مانده', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => $this->ts_text() ? 'ink' : 'ring',
			'options'   => $this->ts_text() ? [
				'ink'  => esc_html__( 'پر شدن خط زیر تب فعال', 'tekto-core' ),
				'dots' => esc_html__( 'پر شدن نقطهٔ فعال', 'tekto-core' ),
				'none' => esc_html__( 'هیچ', 'tekto-core' ),
			] : [
				'ring' => esc_html__( 'پر شدن حلقهٔ تب فعال', 'tekto-core' ),
				'dots' => esc_html__( 'پر شدن نقطهٔ فعال', 'tekto-core' ),
				'both' => esc_html__( 'هر دو', 'tekto-core' ),
				'none' => esc_html__( 'هیچ', 'tekto-core' ),
			],
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'loop', [
			'label'     => esc_html__( 'چرخشی (بعد از آخری، اولی)', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'swipe', [
			'label'   => esc_html__( 'کشیدن با انگشت', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'mouse_drag', [
			'label'       => esc_html__( 'کشیدن با ماوس', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => '',
			'description' => esc_html__( 'خاموش بماند اگر داخل اسلاید متن قابل انتخاب دارید.', 'tekto-core' ),
			'condition'   => [ 'swipe' => 'yes' ],
		] );

		$this->end_controls_section();
	}
}
