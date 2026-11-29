<?php
namespace Tekto_Core\Widgets\Product_Slider;

use Elementor\Controls_Manager;
use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا. نام کنترل‌ها در tests/fixtures/product-slider-controls.txt.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_listing_section();
		$this->register_items_section();
		$this->register_slider_section();
		$this->register_arrows_section();
		$this->register_sync_section();
	}

	private function register_listing_section(): void {
		$this->start_controls_section( 'section_listing', [
			'label' => esc_html__( 'قالب کارت', 'tekto-core' ),
		] );

		$this->add_control( 'listing_id', [
			'label'       => esc_html__( 'قالب Listing جت‌انجین', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'multiple'    => false,
			'options'     => Jet_Engine::listing_options(),
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید. قالب‌های محصول اول آمده‌اند. هاور، دکمه و ظاهر کارت داخل همین قالب طراحی می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'listing_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'قالب Listing را از جت‌انجین ← Listings با منبع «Posts / Products» بسازید. ویجت‌های قیمت، دکمه و تایمر تکتو داخل قالب خودکار محصولِ همان کارت را نشان می‌دهند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->end_controls_section();
	}

	private function register_items_section(): void {
		$this->start_controls_section( 'section_items', [
			'label' => esc_html__( 'محصولات', 'tekto-core' ),
		] );

		$this->add_control( 'posts_per_page', [
			'label'   => esc_html__( 'تعداد', 'tekto-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => Config::MAX_ITEMS,
			'default' => 8,
		] );

		$this->add_control( 'orderby', [
			'label'   => esc_html__( 'مرتب‌سازی', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'date',
			'options' => [
				'date'       => esc_html__( 'جدیدترین', 'tekto-core' ),
				'popularity' => esc_html__( 'پرفروش‌ترین', 'tekto-core' ),
				'rating'     => esc_html__( 'بیشترین امتیاز', 'tekto-core' ),
				'price'      => esc_html__( 'ارزان‌ترین', 'tekto-core' ),
				'price-desc' => esc_html__( 'گران‌ترین', 'tekto-core' ),
				'title'      => esc_html__( 'نام', 'tekto-core' ),
				'menu_order' => esc_html__( 'ترتیب دستی ووکامرس', 'tekto-core' ),
				'rand'       => esc_html__( 'تصادفی', 'tekto-core' ),
			],
		] );

		$this->add_control( 'order', [
			'label'     => esc_html__( 'جهت', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'DESC',
			'options'   => [
				'DESC' => esc_html__( 'نزولی', 'tekto-core' ),
				'ASC'  => esc_html__( 'صعودی', 'tekto-core' ),
			],
			'condition' => [ 'orderby' => [ 'date', 'title', 'menu_order' ] ],
		] );

		$this->add_control( 'categories', [
			'label'       => esc_html__( 'دسته‌بندی‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::hierarchical_options( 'product_cat' ),
			'separator'   => 'before',
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید (نام والد هم پیدا می‌شود). هر تعداد دسته، اصلی یا زیرشاخه. خالی = همهٔ دسته‌ها.', 'tekto-core' ),
		] );

		$this->add_control( 'include_children', [
			'label'       => esc_html__( 'زیرشاخه‌ها هم', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'با انتخاب یک دستهٔ اصلی، محصولات زیرشاخه‌هایش هم نمایش داده شوند.', 'tekto-core' ),
		] );

		$this->add_control( 'on_sale', [
			'label'       => esc_html__( 'فقط محصولات تخفیف‌دار', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'محصول متغیر وقتی یکی از گزینه‌هایش تخفیف داشته باشد هم نمایش داده می‌شود. با دسته‌بندی‌ها ترکیب می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'hide_out_of_stock', [
			'label' => esc_html__( 'پنهان کردن ناموجودها', 'tekto-core' ),
			'type'  => Controls_Manager::SWITCHER,
		] );

		$this->add_control( 'empty_text', [
			'label'       => esc_html__( 'متن نبود محصول', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'محصولی پیدا نشد.', 'tekto-core' ),
			'description' => esc_html__( 'مثلاً وقتی فیلتر همگام نتیجه‌ای ندارد.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	private function register_slider_section(): void {
		$this->start_controls_section( 'section_slider', [
			'label' => esc_html__( 'اسلایدر', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'slides_per_view', [
			'label'          => esc_html__( 'تعداد کارت در نما', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 12,
			'step'           => 0.05,
			'default'        => Config::PER_VIEW_DEFAULTS['desktop'],
			'tablet_default' => Config::PER_VIEW_DEFAULTS['tablet'],
			'mobile_default' => Config::PER_VIEW_DEFAULTS['mobile'],
			'description'    => esc_html__( 'عدد اعشاری (مثلاً ۱٫۸۵) کارت بعدی را نیمه نشان می‌دهد تا معلوم باشد اسلایدر ادامه دارد.', 'tekto-core' ),
			'selectors'      => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-per-view: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'space_between', [
			'label'          => esc_html__( 'فاصلهٔ کارت‌ها', 'tekto-core' ),
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => [ 'size' => Config::GAP_DEFAULTS['desktop'], 'unit' => 'px' ],
			'tablet_default' => [ 'size' => Config::GAP_DEFAULTS['tablet'], 'unit' => 'px' ],
			'mobile_default' => [ 'size' => Config::GAP_DEFAULTS['mobile'], 'unit' => 'px' ],
			'selectors'      => [ '{{WRAPPER}} .tk-ps' => '--tk-ps-gap: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'slides_per_group', [
			'label'       => esc_html__( 'جابه‌جایی با هر کلیک', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 12,
			'default'     => 1,
			'description' => esc_html__( 'چند کارت با هر کلیک فلش رد شود.', 'tekto-core' ),
		] );

		$this->add_control( 'loop', [
			'label'     => esc_html__( 'چرخشی (بی‌پایان)', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'separator' => 'before',
		] );

		$this->add_control( 'autoplay', [
			'label' => esc_html__( 'پخش خودکار', 'tekto-core' ),
			'type'  => Controls_Manager::SWITCHER,
		] );

		$this->add_control( 'autoplay_delay', [
			'label'     => esc_html__( 'فاصلهٔ پخش (میلی‌ثانیه)', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1000,
			'step'      => 500,
			'default'   => 4000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'pause_on_hover', [
			'label'     => esc_html__( 'توقف هنگام هاور', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'speed', [
			'label'   => esc_html__( 'سرعت حرکت (میلی‌ثانیه)', 'tekto-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 100,
			'step'    => 50,
			'default' => 500,
		] );

		$this->add_control( 'grab_cursor', [
			'label'   => esc_html__( 'نشانگر کشیدن', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'keyboard', [
			'label'   => esc_html__( 'کنترل با کیبورد', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();
	}

	private function register_arrows_section(): void {
		$this->start_controls_section( 'section_arrows', [
			'label' => esc_html__( 'فلش‌ها', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'arrows_display', [
			'label'                => esc_html__( 'نمایش', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'show',
			'mobile_default'       => 'hide',
			'toggle'               => false,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show' => '--tk-ps-arrows: flex;',
				'hide' => '--tk-ps-arrows: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ps' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ پیش‌فرض موبایل پنهان (کشیدن با انگشت).', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'arrows_visibility', [
			'label'                => esc_html__( 'ظاهر شدن', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'always',
			'toggle'               => false,
			'options'              => [
				'always' => [ 'title' => esc_html__( 'همیشه', 'tekto-core' ), 'icon' => 'eicon-lock' ],
				'hover'  => [ 'title' => esc_html__( 'هنگام هاور اسلایدر', 'tekto-core' ), 'icon' => 'eicon-cursor-move' ],
			],
			'selectors_dictionary' => [
				'always' => '--tk-ps-arrows-idle: 1; --tk-ps-arrows-shift: 0px;',
				'hover'  => '--tk-ps-arrows-idle: 0; --tk-ps-arrows-shift: 8px;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ps' => '{{VALUE}}' ],
			'description'          => esc_html__( 'روی صفحه‌های لمسی (بدون هاور) همیشه نمایش داده می‌شوند.', 'tekto-core' ),
		] );

		$this->add_control( 'arrows_disabled', [
			'label'        => esc_html__( 'فلشِ ته اسلایدر', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'dim',
			'options'      => [
				'dim'  => esc_html__( 'کم‌رنگ', 'tekto-core' ),
				'hide' => esc_html__( 'پنهان', 'tekto-core' ),
			],
			'description'  => esc_html__( 'وقتی اسلایدر چرخشی نیست و به اول یا آخر رسیده.', 'tekto-core' ),
			'prefix_class' => 'tk-ps-disabled-',
		] );

		foreach ( [ 'prev' => __( 'فلش قبلی', 'tekto-core' ), 'next' => __( 'فلش بعدی', 'tekto-core' ) ] as $key => $label ) {
			$this->add_control( $key . '_icon_type', [
				'label'     => esc_html( $label ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'design',
				'separator' => 'before',
				'options'   => [
					'design' => esc_html__( 'فلش طرح تکتو', 'tekto-core' ),
					'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
				],
			] );

			$this->add_control( $key . '_icon', [
				'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'condition' => [ $key . '_icon_type' => 'custom' ],
			] );
		}

		$this->end_controls_section();
	}

	private function register_sync_section(): void {
		$this->start_controls_section( 'section_sync', [
			'label' => esc_html__( 'همگام‌سازی', 'tekto-core' ),
		] );

		$this->add_control( 'sync_id', [
			'label'       => esc_html__( 'شناسهٔ همگام‌سازی', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'offers',
			'description' => esc_html__( 'ویجت‌هایی با همین شناسه (مثلاً فیلتر دسته‌بندی) این اسلایدر را کنترل می‌کنند. چند اسلایدر در یک صفحه شناسه‌های جدا داشته باشند. فقط حروف انگلیسی، عدد، - و _.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}
}
