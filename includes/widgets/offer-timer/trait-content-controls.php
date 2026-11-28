<?php
namespace Tekto_Core\Widgets\Offer_Timer;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا. نام کنترل‌ها در tests/fixtures/offer-timer-controls.txt.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_source_section();
		$this->register_end_section();
		$this->register_numbers_section();
		$this->register_title_section();
		$this->register_timer_icon_section();
		$this->register_link_section();
	}

	/* ---------------- زمان تایمر ---------------- */

	private function register_source_section(): void {
		$this->start_controls_section( 'section_source', [
			'label' => esc_html__( 'زمان تایمر', 'tekto-core' ),
		] );

		$this->add_control( 'source', [
			'label'   => esc_html__( 'منبع', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'sale',
			'options' => [
				'sale'     => esc_html__( 'خودکار: پایان تخفیف محصولات', 'tekto-core' ),
				'date'     => esc_html__( 'دستی: تا تاریخ مشخص', 'tekto-core' ),
				'duration' => esc_html__( 'دستی: مدت (روز / ساعت / دقیقه)', 'tekto-core' ),
			],
		] );

		/* --- خودکار --- */

		$this->add_control( 'sale_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'از «تاریخ پایان فروش ویژه» محصولات ووکامرس خوانده می‌شود؛ گزینه‌های محصول متغیر هم جدا بررسی می‌شوند. با ذخیرهٔ هر محصول به‌روز می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => 'sale' ],
		] );

		$this->add_control( 'sale_scope', [
			'label'     => esc_html__( 'محصولات', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'all',
			'options'   => [
				'all'        => esc_html__( 'همهٔ محصولات', 'tekto-core' ),
				'categories' => esc_html__( 'دسته‌های مشخص', 'tekto-core' ),
				'products'   => esc_html__( 'محصولات مشخص', 'tekto-core' ),
				'current'    => esc_html__( 'محصول جاری (صفحهٔ محصول / آیتم لیستینگ)', 'tekto-core' ),
			],
			'condition' => [ 'source' => 'sale' ],
		] );

		$this->add_control( 'sale_categories', [
			'label'       => esc_html__( 'دسته‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => self::category_options(),
			'condition'   => [ 'source' => 'sale', 'sale_scope' => 'categories' ],
		] );

		$this->add_control( 'sale_products', [
			'label'       => esc_html__( 'شناسهٔ محصولات', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '12, 34, 56',
			'dynamic'     => [ 'active' => true ],
			'condition'   => [ 'source' => 'sale', 'sale_scope' => 'products' ],
		] );

		$this->add_control( 'sale_pick', [
			'label'     => esc_html__( 'کدام تخفیف', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'latest',
			'options'   => [
				'latest'   => esc_html__( 'دیرترین پایان', 'tekto-core' ),
				'earliest' => esc_html__( 'زودترین پایان (فوری‌ترین)', 'tekto-core' ),
			],
			'condition' => [ 'source' => 'sale' ],
		] );

		/* --- تاریخ --- */

		$this->add_control( 'end_date', [
			'label'          => esc_html__( 'تاریخ و ساعت پایان', 'tekto-core' ),
			'type'           => Controls_Manager::DATE_TIME,
			'picker_options' => [ 'enableTime' => true, 'time_24hr' => true ],
			'description'    => self::timezone_note(),
			'condition'      => [ 'source' => 'date' ],
		] );

		$this->add_control( 'start_date', [
			'label'          => esc_html__( 'شروع نمایش (اختیاری)', 'tekto-core' ),
			'type'           => Controls_Manager::DATE_TIME,
			'picker_options' => [ 'enableTime' => true, 'time_24hr' => true ],
			'description'    => esc_html__( 'تا این زمان، ویجت نمایش داده نمی‌شود.', 'tekto-core' ),
			'condition'      => [ 'source' => 'date' ],
		] );

		/* --- مدت --- */

		foreach ( [ 'days' => [ __( 'روز', 'tekto-core' ), 1 ], 'hours' => [ __( 'ساعت', 'tekto-core' ), 0 ], 'minutes' => [ __( 'دقیقه', 'tekto-core' ), 0 ] ] as $unit => [ $label, $default ] ) {
			$this->add_control( 'duration_' . $unit, [
				'label'     => esc_html( $label ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => $default,
				'condition' => [ 'source' => 'duration' ],
			] );
		}

		$this->add_control( 'duration_per', [
			'label'     => esc_html__( 'شروع شمارش', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'everyone',
			'options'   => [
				'everyone' => esc_html__( 'برای همه یکسان', 'tekto-core' ),
				'visitor'  => esc_html__( 'از اولین بازدید هر کاربر', 'tekto-core' ),
			],
			'condition' => [ 'source' => 'duration' ],
		] );

		$this->add_control( 'cycle_anchor', [
			'label'          => esc_html__( 'زمان شروع', 'tekto-core' ),
			'type'           => Controls_Manager::DATE_TIME,
			'picker_options' => [ 'enableTime' => true, 'time_24hr' => true ],
			'description'    => esc_html__( 'خالی = چرخه‌ها از نیمه‌شب شروع می‌شوند؛ مثلاً مدت ۱ روزه هر شب ساعت ۰۰:۰۰ از نو.', 'tekto-core' ),
			'condition'      => [ 'source' => 'duration', 'duration_per' => 'everyone' ],
		] );

		/* --- تکرار --- */

		$this->add_control( 'restart', [
			'label'       => esc_html__( 'شروع دوباره پس از پایان', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => esc_html__( 'در حالت مدت، با همان مدت از نو؛ در حالت تاریخ، با فاصلهٔ زیر.', 'tekto-core' ),
			'condition'   => [ 'source!' => 'sale' ],
		] );

		foreach ( [ 'days' => [ __( 'تکرار هر … روز', 'tekto-core' ), 1 ], 'hours' => [ __( 'و … ساعت', 'tekto-core' ), 0 ], 'minutes' => [ __( 'و … دقیقه', 'tekto-core' ), 0 ] ] as $unit => [ $label, $default ] ) {
			$this->add_control( 'repeat_' . $unit, [
				'label'     => esc_html( $label ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => $default,
				'condition' => [ 'source' => 'date', 'restart' => 'yes' ],
			] );
		}

		$this->end_controls_section();
	}

	/* ---------------- پایان ---------------- */

	private function register_end_section(): void {
		$this->start_controls_section( 'section_end', [
			'label' => esc_html__( 'پس از پایان تایمر', 'tekto-core' ),
		] );

		$this->add_control( 'end_action', [
			'label'       => esc_html__( 'رفتار', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'hide',
			'options'     => [
				'hide'       => esc_html__( 'کل ویجت پنهان شود', 'tekto-core' ),
				'message'    => esc_html__( 'به‌جای اعداد پیام نمایش داده شود', 'tekto-core' ),
				'hide_timer' => esc_html__( 'فقط تایمر پنهان شود', 'tekto-core' ),
				'zero'       => esc_html__( 'روی صفر بماند', 'tekto-core' ),
			],
			'description' => esc_html__( 'در ویرایشگر همیشه نمایش داده می‌شود تا بشود استایلش را داد.', 'tekto-core' ),
		] );

		$this->add_control( 'end_text', [
			'label'     => esc_html__( 'پیام', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'این پیشنهاد به پایان رسید', 'tekto-core' ),
			'dynamic'   => [ 'active' => true ],
			'condition' => [ 'end_action' => 'message' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- اعداد ---------------- */

	private function register_numbers_section(): void {
		$this->start_controls_section( 'section_numbers', [
			'label' => esc_html__( 'اعداد تایمر', 'tekto-core' ),
		] );

		$units = [ 'days' => __( 'روز', 'tekto-core' ), 'hours' => __( 'ساعت', 'tekto-core' ), 'minutes' => __( 'دقیقه', 'tekto-core' ), 'seconds' => __( 'ثانیه', 'tekto-core' ) ];

		foreach ( $units as $unit => $label ) {
			$this->add_control( 'show_' . $unit, [
				/* translators: %s: unit name */
				'label'   => esc_html( sprintf( __( 'نمایش %s', 'tekto-core' ), $label ) ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			] );
		}

		$this->add_control( 'units_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'واحدِ پنهان در واحد بزرگ‌ترِ بعدی جمع می‌شود؛ مثلاً بدون «روز»، ۵۰ ساعت نمایش داده می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_control( 'hide_empty_days', [
			'label'     => esc_html__( 'پنهان کردن روز وقتی صفر است', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'show_days' => 'yes' ],
		] );

		$this->add_control( 'leading_zero', [
			'label'     => esc_html__( 'صفر پیشرو (۰۲)', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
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

		$this->add_control( 'separator', [
			'label'   => esc_html__( 'جداکننده', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => ':',
		] );

		$this->add_control( 'units_order', [
			'label'   => esc_html__( 'ترتیب', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'ltr',
			'options' => [
				'ltr' => esc_html__( 'روز در چپ، ثانیه در راست (مثل ساعت)', 'tekto-core' ),
				'rtl' => esc_html__( 'روز در راست، ثانیه در چپ', 'tekto-core' ),
			],
		] );

		$this->add_control( 'show_labels', [
			'label'     => esc_html__( 'برچسب واحدها (روز، ساعت…)', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'separator' => 'before',
		] );

		foreach ( $units as $unit => $label ) {
			$this->add_control( 'label_' . $unit, [
				/* translators: %s: unit name */
				'label'       => esc_html( sprintf( __( 'برچسب %s', 'tekto-core' ), $label ) ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html( $label ),
				'condition'   => [ 'show_labels' => 'yes', 'show_' . $unit => 'yes' ],
			] );
		}

		$this->add_control( 'urgent_hours', [
			'label'       => esc_html__( 'حالت فوری از … ساعت مانده', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'step'        => 0.25,
			'default'     => 0,
			'separator'   => 'before',
			'description' => esc_html__( 'صفر = خاموش. استایلش در تب استایل ← «حالت فوری».', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/* ---------------- عنوان ---------------- */

	private function register_title_section(): void {
		$this->start_controls_section( 'section_title', [
			'label' => esc_html__( 'عنوان', 'tekto-core' ),
		] );

		$this->add_control( 'title', [
			'label'       => esc_html__( 'متن', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'تخفیف های ویژه', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
		] );

		$this->add_control( 'title_tag', [
			'label'   => esc_html__( 'تگ HTML', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ],
		] );

		$this->add_control( 'title_link', [
			'label'   => esc_html__( 'لینک عنوان', 'tekto-core' ),
			'type'    => Controls_Manager::URL,
			'dynamic' => [ 'active' => true ],
		] );

		$this->add_icon_controls( 'title', __( 'تخفیف (طرح تکتو)', 'tekto-core' ) );

		$this->end_controls_section();
	}

	private function register_timer_icon_section(): void {
		$this->start_controls_section( 'section_timer_icon', [
			'label' => esc_html__( 'آیکون تایمر', 'tekto-core' ),
		] );

		$this->add_icon_controls( 'timer', __( 'کرنومتر (طرح تکتو)', 'tekto-core' ) );

		$this->add_control( 'timer_icon_position', [
			'label'     => esc_html__( 'جای آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'after',
			'toggle'    => false,
			'options'   => [
				'before' => [ 'title' => esc_html__( 'قبل از اعداد', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'after'  => [ 'title' => esc_html__( 'بعد از اعداد', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'condition' => [ 'timer_icon_type!' => 'none' ],
		] );

		$this->end_controls_section();
	}

	private function register_link_section(): void {
		$this->start_controls_section( 'section_link', [
			'label' => esc_html__( 'لینک «مشاهده همه»', 'tekto-core' ),
		] );

		$this->add_control( 'show_link', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'link_text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'مشاهده همه', 'tekto-core' ),
			'dynamic'   => [ 'active' => true ],
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_control( 'link_text_short', [
			'label'     => esc_html__( 'متن کوتاه', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'همه', 'tekto-core' ),
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_responsive_control( 'link_text_variant', [
			'label'                => esc_html__( 'کدام متن', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'full',
			'mobile_default'       => 'short',
			'toggle'               => false,
			'options'              => [
				'full'  => [ 'title' => esc_html__( 'متن کامل', 'tekto-core' ), 'icon' => 'eicon-text' ],
				'short' => [ 'title' => esc_html__( 'متن کوتاه', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
			],
			'selectors_dictionary' => [
				'full'  => '--tk-offer-link-full: inline; --tk-offer-link-short: none;',
				'short' => '--tk-offer-link-full: none; --tk-offer-link-short: inline;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-offer' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ پیش‌فرض موبایل «همه».', 'tekto-core' ),
			'condition'            => [ 'show_link' => 'yes' ],
		] );

		$this->add_control( 'link', [
			'label'     => esc_html__( 'لینک', 'tekto-core' ),
			'type'      => Controls_Manager::URL,
			'dynamic'   => [ 'active' => true ],
			'default'   => [ 'url' => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '' ],
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_icon_controls( 'link', __( 'فلش (طرح تکتو)', 'tekto-core' ), [ 'show_link' => 'yes' ] );

		$this->add_control( 'show_divider', [
			'label'       => esc_html__( 'خط جداکننده', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'بین تایمر و لینک، فقط در چیدمان افقی.', 'tekto-core' ),
			'condition'   => [ 'show_link' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	/** نوع آیکون + انتخاب آیکون، با یک الگو برای هر سه جای آیکون */
	private function add_icon_controls( string $prefix, string $design_label, array $condition = [] ): void {
		$this->add_control( $prefix . '_icon_type', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'separator' => 'before',
			'options'   => [
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html( $design_label ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
			'condition' => $condition,
		] );

		$this->add_control( $prefix . '_icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => $condition + [ $prefix . '_icon_type' => 'custom' ],
		] );
	}

	/** @return array<int,string> */
	private static function category_options(): array {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return [];
		}

		$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 300 ] );
		if ( is_wp_error( $terms ) ) {
			return [];
		}

		$options = [];
		foreach ( $terms as $term ) {
			$options[ $term->term_id ] = $term->name;
		}

		return $options;
	}

	private static function timezone_note(): string {
		/* translators: %s: timezone name */
		return esc_html( sprintf( __( 'به وقت سایت (%s) — از تنظیمات ← عمومی.', 'tekto-core' ), function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC' ) );
	}
}
