<?php
namespace Tekto_Core\Widgets\Loop_Pagination;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: اتصال به فهرست ← شماره‌ها ← قبلی و بعدی ← موبایل.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_loop', [
			'label' => esc_html__( 'اتصال به فهرست', 'tekto-core' ),
		] );

		$this->add_control( 'source', [
			'label'       => esc_html__( 'فهرست با', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'loop',
			'options'     => [
				'loop'    => esc_html__( 'Loop Grid المنتور (Query ID)', 'tekto-core' ),
				'archive' => esc_html__( 'صفحهٔ آرشیو: فروشگاه، دستهٔ محصول، بلاگ (Listing Grid جت‌انجین / قالب آرشیو)', 'tekto-core' ),
				'jet'     => esc_html__( 'کوئری Query Builder جت‌انجین', 'tekto-core' ),
			],
			'label_block' => true,
		] );

		$this->add_control( 'source_help_archive', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'برای فروشگاه و دسته‌های محصول: در Listing Grid جت‌انجین «Use as Archive Template» را روشن کنید و «Posts number» را با تعداد محصول در هر صفحهٔ ووکامرس یکی بگذارید (یا خالی). صفحه‌بندی از کوئری اصلی همان صفحه خوانده می‌شود؛ فیلترها و مرتب‌سازی ووکامرس هم روی همان اعمال می‌شوند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => 'archive' ],
		] );

		$this->add_control( 'query_id', [
			'label'       => esc_html__( 'Query ID', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => 'tekto_blog',
			'description' => esc_html__( 'همان Query ID ویجت Loop Grid (و سربرگ فیلتر بلاگ). در Loop Grid صفحه‌بندی خودش را روی «None» بگذارید.', 'tekto-core' ),
			'condition'   => [ 'source' => 'loop' ],
		] );

		$this->add_control( 'jet_query', [
			'label'       => esc_html__( 'شناسهٔ کوئری (Query Builder)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'description' => esc_html__( 'عدد آخر نشانی صفحهٔ ویرایش کوئری در جت‌انجین › Query Builder (…&id=12). همان کوئری‌ای که Listing Grid با «Use Custom Query» از آن استفاده می‌کند.', 'tekto-core' ),
			'condition'   => [ 'source' => 'jet' ],
		] );

		$this->add_control( 'target', [
			'label'       => esc_html__( 'کدام فهرست (اختیاری)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '#products-grid',
			'description' => esc_html__( 'خالی = نزدیک‌ترین Loop Grid / Listing Grid پیش از همین صفحه‌بندی.', 'tekto-core' ),
		] );

		$this->add_control( 'ajax', [
			'label'       => esc_html__( 'بدون بارگذاری صفحه', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'فقط فهرست و صفحه‌بندی عوض می‌شوند و نشانی صفحه به‌روز می‌شود. خاموش = لینک عادی.', 'tekto-core' ),
		] );

		$this->add_control( 'scroll_top', [
			'label'     => esc_html__( 'رفتن به بالای فهرست', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'ajax' => 'yes' ],
		] );

		$this->add_control( 'scroll_offset', [
			'label'       => esc_html__( 'فاصله از بالای صفحه (px)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 400,
			'placeholder' => '100',
			'description' => esc_html__( 'برای سربرگ چسبان سایت.', 'tekto-core' ),
			'condition'   => [ 'ajax' => 'yes', 'scroll_top' => 'yes' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_numbers', [
			'label' => esc_html__( 'شماره‌ها', 'tekto-core' ),
		] );

		$this->add_control( 'mid_size', [
			'label'       => esc_html__( 'صفحه‌های دو طرف صفحهٔ فعلی', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 4,
			'placeholder' => '1',
		] );

		$this->add_control( 'end_size', [
			'label'       => esc_html__( 'صفحه‌های اول و آخر', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 3,
			'placeholder' => '1',
			'description' => esc_html__( 'بقیه «…» می‌شوند. طرح: ۱ ۲ … ۱۲', 'tekto-core' ),
		] );

		$this->add_control( 'persian_digits', [
			'label'   => esc_html__( 'ارقام فارسی', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'hide_single', [
			'label'   => esc_html__( 'پنهان وقتی فقط یک صفحه است', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_arrows', [
			'label' => esc_html__( 'قبلی و بعدی', 'tekto-core' ),
		] );

		$this->add_control( 'show_arrows', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_responsive_control( 'arrows_style', [
			'label'                => esc_html__( 'شکل', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'text' => [ 'title' => esc_html__( 'آیکون و متن (طرح)', 'tekto-core' ), 'icon' => 'eicon-button' ],
				'icon' => [ 'title' => esc_html__( 'فقط آیکون', 'tekto-core' ), 'icon' => 'eicon-chevron-left' ],
			],
			'selectors_dictionary' => [
				'text' => '--tk-pg-arrow-label: inline; --tk-pg-arrow-pad: var(--tk-pg-pad);',
				'icon' => '--tk-pg-arrow-label: none; --tk-pg-arrow-pad: 0;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-pg' => '{{VALUE}}' ],
			'description'          => esc_html__( 'فقط آیکون برای عرض‌های خیلی کم.', 'tekto-core' ),
			'condition'            => [ 'show_arrows' => 'yes' ],
		] );

		$this->add_control( 'prev_text', [
			'label'     => esc_html__( 'متن قبلی', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'قبلی', 'tekto-core' ),
			'condition' => [ 'show_arrows' => 'yes' ],
		] );

		$this->add_control( 'next_text', [
			'label'     => esc_html__( 'متن بعدی', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'بعدی', 'tekto-core' ),
			'condition' => [ 'show_arrows' => 'yes' ],
		] );

		$this->add_control( 'edge', [
			'label'       => esc_html__( 'در صفحهٔ اول / آخر', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'disable',
			'toggle'      => false,
			'options'     => [
				'disable' => [ 'title' => esc_html__( 'کم‌رنگ و غیرفعال', 'tekto-core' ), 'icon' => 'eicon-ban' ],
				'hide'    => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-eye-slash' ],
			],
			'condition'   => [ 'show_arrows' => 'yes' ],
		] );

		$this->add_control( 'arrow_icon_type', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'options'   => [
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html__( 'فلش (طرح تکتو)', 'tekto-core' ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
			'condition' => [ 'show_arrows' => 'yes' ],
		] );

		$this->add_control( 'arrow_icon', [
			'label'       => esc_html__( 'آیکون «بعدی»', 'tekto-core' ),
			'type'        => Controls_Manager::ICONS,
			'skin'        => 'inline',
			'description' => esc_html__( '«قبلی» همین آیکون، برعکس.', 'tekto-core' ),
			'condition'   => [ 'show_arrows' => 'yes', 'arrow_icon_type' => 'custom' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_compact', [
			'label' => esc_html__( 'حالت فشرده (موبایل)', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'layout', [
			'label'                => esc_html__( 'نمایش', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'numbers' => [ 'title' => esc_html__( 'شماره‌ها (طرح)', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
				'compact' => [ 'title' => esc_html__( 'فشرده: قبلی · ۲ از ۱۲ · بعدی', 'tekto-core' ), 'icon' => 'eicon-navigation-horizontal' ],
			],
			'selectors_dictionary' => [
				'numbers' => '--tk-pg-numbers: contents; --tk-pg-counter: none;',
				'compact' => '--tk-pg-numbers: none; --tk-pg-counter: inline-flex;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-pg' => '{{VALUE}}' ],
			'description'          => esc_html__( 'مثلاً دسکتاپ شماره‌ها، موبایل فشرده (برای صفحه‌های زیاد).', 'tekto-core' ),
		] );

		$this->add_control( 'counter_text', [
			'label'       => esc_html__( 'متن شمارنده', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '%1$s از %2$s',
			'description' => esc_html__( '%1$s صفحهٔ فعلی، %2$s تعداد صفحه‌ها.', 'tekto-core' ),
		] );

		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'برچسب دسترس‌پذیری', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'صفحه‌بندی', 'tekto-core' ),
			'separator'   => 'before',
		] );

		$this->end_controls_section();
	}
}
