<?php
namespace Cnckaran_Core\Widgets\Product_Slider;

use Cnckaran_Core\Integrations\Jet_Engine;
use Cnckaran_Core\Support\Skeleton;
use Cnckaran_Core\Support\Terms;
use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا. نام کنترل‌ها در tests/fixtures/product-slider-controls.txt.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_card_section();
		$this->register_items_section();
		$this->register_slider_section();
		$this->register_arrows_section();
		$this->register_skeleton_section();
		$this->register_empty_section();
		$this->register_sync_section();
	}

	private function register_card_section(): void {
		$builtin = [ 'card_source' => 'builtin' ];

		$this->start_controls_section( 'section_listing', [
			'label' => esc_html__( 'کارت', 'cnckaran-core' ),
		] );

		$this->add_control( 'card_source', [
			'label'   => esc_html__( 'کارت محصول', 'cnckaran-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'builtin',
			'options' => [
				'builtin' => esc_html__( 'کارت طرح سی‌ان‌سی کاران', 'cnckaran-core' ),
				'listing' => esc_html__( 'قالب Listing جت‌انجین', 'cnckaran-core' ),
			],
		] );

		$this->add_control( 'listing_id', [
			'label'       => esc_html__( 'قالب Listing', 'cnckaran-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'multiple'    => false,
			'options'     => is_admin() ? Jet_Engine::listing_options() : [],
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید. به جت‌انجین نیاز دارد و ظاهر کارت داخل همان قالب طراحی می‌شود.', 'cnckaran-core' ),
			'condition'   => [ 'card_source' => 'listing' ],
		] );

		$this->add_control( 'image_size', [
			'label'     => esc_html__( 'اندازهٔ تصویر', 'cnckaran-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'woocommerce_thumbnail',
			'options'   => self::image_sizes(),
			'condition' => $builtin,
		] );

		$this->add_control( 'image_blank', [
			'label'       => esc_html__( 'تصویر محصول بی‌عکس', 'cnckaran-core' ),
			'type'        => Controls_Manager::MEDIA,
			'description' => esc_html__( 'خالی = نقشهٔ فنی طرح.', 'cnckaran-core' ),
			'condition'   => $builtin,
		] );

		$this->add_control( 'card_title_tag', [
			'label'     => esc_html__( 'تگ نام محصول', 'cnckaran-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'h3',
			'options'   => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'p' => 'p' ],
			'condition' => $builtin,
		] );

		$this->add_control( 'show_category', [
			'label'     => esc_html__( 'دستهٔ محصول', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $builtin,
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_badge', [
			'label'     => esc_html__( 'برچسب روی تصویر', 'cnckaran-core' ),
			'condition' => $builtin,
		] );

		$this->add_control( 'badge_type', [
			'label'   => esc_html__( 'برچسب', 'cnckaran-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'none',
			'options' => [
				'none' => esc_html__( 'بدون برچسب', 'cnckaran-core' ),
				'term' => esc_html__( 'از ویژگی محصول (مثلاً «ساخت ژاپن»)', 'cnckaran-core' ),
				'sale' => esc_html__( 'فقط محصول تخفیف‌دار', 'cnckaran-core' ),
				'text' => esc_html__( 'متن ثابت', 'cnckaran-core' ),
			],
		] );

		$this->add_control( 'badge_taxonomy', [
			'label'       => esc_html__( 'کدام ویژگی', 'cnckaran-core' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => Terms::product_taxonomies(),
			'description' => esc_html__( 'ویژگی را در محصولات ← ویژگی‌ها بسازید. محصولی که مقدار ندارد برچسب نمی‌گیرد.', 'cnckaran-core' ),
			'condition'   => [ 'badge_type' => 'term' ],
		] );

		$this->add_control( 'badge_prefix', [
			'label'     => esc_html__( 'متن پیش از مقدار', 'cnckaran-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'ساخت', 'cnckaran-core' ),
			'condition' => [ 'badge_type' => 'term' ],
		] );

		$this->add_control( 'badge_text', [
			'label'     => esc_html__( 'متن', 'cnckaran-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'فروش ویژه', 'cnckaran-core' ),
			'condition' => [ 'badge_type' => [ 'sale', 'text' ] ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_buy', [
			'label'     => esc_html__( 'قیمت و دکمه', 'cnckaran-core' ),
			'condition' => $builtin,
		] );

		$this->add_control( 'show_price', [
			'label'   => esc_html__( 'قیمت', 'cnckaran-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$price = [ 'show_price' => 'yes' ];

		$this->add_control( 'price_persian', [
			'label'     => esc_html__( 'ارقام فارسی', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $price,
		] );

		$this->add_control( 'show_old_price', [
			'label'     => esc_html__( 'قیمت پیش از تخفیف', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $price,
		] );

		foreach ( [
			'currency_text' => [ __( 'واحد پول', 'cnckaran-core' ), '', __( 'از ووکامرس', 'cnckaran-core' ) ],
			'from_text'     => [ __( 'پیش از قیمت محصول متغیر', 'cnckaran-core' ), __( 'از', 'cnckaran-core' ), '' ],
			'ask_note'      => [ __( 'به‌جای قیمتِ اعلام‌نشده', 'cnckaran-core' ), __( 'قیمت روز', 'cnckaran-core' ), '' ],
			'out_note'      => [ __( 'به‌جای قیمتِ ناموجود', 'cnckaran-core' ), __( 'ناموجود', 'cnckaran-core' ), '' ],
		] as $name => [ $label, $default, $placeholder ] ) {
			$this->add_control( $name, [
				'label'       => esc_html( $label ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html( $default ),
				'placeholder' => esc_html( $placeholder ),
				'condition'   => $price,
			] );
		}

		$this->add_control( 'show_button', [
			'label'     => esc_html__( 'دکمه', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		$button = [ 'show_button' => 'yes' ];

		$this->add_control( 'add_icon_type', [
			'label'     => esc_html__( 'آیکون افزودن به سبد', 'cnckaran-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'options'   => [
				'design' => esc_html__( 'بعلاوه (طرح)', 'cnckaran-core' ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'cnckaran-core' ),
			],
			'condition' => $button,
		] );

		$this->add_control( 'add_icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'cnckaran-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => $button + [ 'add_icon_type' => 'custom' ],
		] );

		$this->add_control( 'add_icon_original', [
			'label'     => esc_html__( 'حفظ رنگ‌های اصلی SVG', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => $button + [ 'add_icon_type' => 'custom' ],
		] );

		$this->add_control( 'ask_text', [
			'label'     => esc_html__( 'دکمهٔ محصول بی‌قیمت', 'cnckaran-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'استعلام', 'cnckaran-core' ),
			'condition' => $button,
		] );

		$this->add_control( 'ask_link', [
			'label'       => esc_html__( 'لینک استعلام', 'cnckaran-core' ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => 'https://wa.me/98912…?text={name}',
			'description' => esc_html__( 'در لینک می‌توانید {name}، {sku}، {url} و {id} بگذارید تا مشخصات همان محصول جایشان بنشیند؛ مثلاً پیام آمادهٔ واتساپ. خالی = صفحهٔ محصول.', 'cnckaran-core' ),
			'condition'   => $button,
		] );

		$this->end_controls_section();
	}

	/** @return array<string,string> */
	private static function image_sizes(): array {
		$out = [];
		foreach ( is_admin() ? wp_get_registered_image_subsizes() : [] as $name => $size ) {
			$out[ $name ] = sprintf( '%s (%d×%d)', $name, $size['width'], $size['height'] );
		}

		return $out + [ 'full' => esc_html__( 'اندازهٔ اصلی', 'cnckaran-core' ) ];
	}

	private function register_skeleton_section(): void {
		$this->start_controls_section( 'section_skeleton', [
			'label' => esc_html__( 'اسکلتون (حالت بارگذاری)', 'cnckaran-core' ),
		] );

		$this->add_control( 'skeleton_filter', [
			'label'       => esc_html__( 'هنگام عوض شدن فیلتر', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'خاموش = کارت‌های قبلی کم‌رنگ می‌شوند.', 'cnckaran-core' ),
		] );

		$this->add_control( 'skeleton_load', [
			'label'   => esc_html__( 'در بارگذاری اول صفحه', 'cnckaran-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'skeleton_images', [
			'label'       => esc_html__( 'پشت تصویرهای در راه', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'تا رسیدن هر تصویر، جایش می‌درخشد (کارت طرح).', 'cnckaran-core' ),
			'condition'   => [ 'card_source' => 'builtin' ],
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'sk_type', [
			'label'   => esc_html__( 'نوع', 'cnckaran-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'line',
			'options' => [
				'image' => esc_html__( 'تصویر (با نسبت)', 'cnckaran-core' ),
				'line'  => esc_html__( 'خط متن', 'cnckaran-core' ),
				'block' => esc_html__( 'دکمه / شکل', 'cnckaran-core' ),
			],
		] );

		$repeater->add_control( 'sk_ratio', [
			'label'       => esc_html__( 'نسبت عرض به ارتفاع', 'cnckaran-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0.1,
			'max'         => 10,
			'step'        => 0.05,
			'default'     => 1.25,
			'description' => esc_html__( '۱ = مربع، ۱٫۲۵ = پنج به چهار (طرح)', 'cnckaran-core' ),
			'condition'   => [ 'sk_type' => 'image' ],
		] );

		foreach ( [
			'sk_width'  => [ __( 'عرض', 'cnckaran-core' ), [ 'px', '%' ], 400, [ 'size' => 100, 'unit' => '%' ], [] ],
			'sk_height' => [ __( 'ارتفاع', 'cnckaran-core' ), [ 'px' ], 200, [ 'size' => 14, 'unit' => 'px' ], [ 'sk_type!' => 'image' ] ],
			'sk_radius' => [ __( 'گردی', 'cnckaran-core' ), [ 'px', '%' ], 60, [ 'size' => 7, 'unit' => 'px' ], [] ],
		] as $name => [ $label, $units, $max, $default, $condition ] ) {
			$repeater->add_control( $name, [
				'label'      => esc_html( $label ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => $units,
				'range'      => [ 'px' => [ 'min' => 0, 'max' => $max ], '%' => [ 'min' => 0, 'max' => 100 ] ],
				'default'    => $default,
				'condition'  => $condition,
			] );
		}

		$repeater->add_control( 'sk_same_row', [
			'label'       => esc_html__( 'کنار قطعهٔ قبلی', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'در همان ردیف، سمت مقابل؛ مثل دکمه کنار قیمت.', 'cnckaran-core' ),
		] );

		foreach ( [
			'sk_top'   => [ __( 'فاصله از بالا', 'cnckaran-core' ), 10 ],
			'sk_inset' => [ __( 'تورفتگی دو طرف', 'cnckaran-core' ), 8 ],
		] as $name => [ $label, $default ] ) {
			$repeater->add_control( $name, [
				'label'      => esc_html( $label ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'default'    => [ 'size' => $default, 'unit' => 'px' ],
				'condition'  => [ 'sk_same_row!' => 'yes' ],
			] );
		}

		$repeater->add_control( 'sk_push', [
			'label'     => esc_html__( 'چسبیده به پایین کارت', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'sk_same_row!' => 'yes' ],
		] );

		$this->add_control( 'skeleton_items', [
			'label'       => esc_html__( 'قطعه‌های اسکلتونِ کارت', 'cnckaran-core' ),
			'type'        => Controls_Manager::REPEATER,
			'separator'   => 'before',
			'fields'      => $repeater->get_controls(),
			'default'     => Skeleton::defaults(),
			'title_field' => '{{{ { image: "تصویر", line: "خط متن", block: "دکمه / شکل" }[ sk_type ] }}}',
		] );

		$this->add_skeleton_preview();

		$this->end_controls_section();
	}

	private function register_slider_section(): void {
		$this->start_controls_section( 'section_slider', [
			'label' => esc_html__( 'اسلایدر', 'cnckaran-core' ),
		] );

		$this->add_responsive_control( 'slides_per_view', [
			'label'          => esc_html__( 'تعداد کارت در نما', 'cnckaran-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 12,
			'step'           => 0.05,
			'default'        => Config::PER_VIEW_DEFAULTS['desktop'],
			'tablet_default' => Config::PER_VIEW_DEFAULTS['tablet'],
			'mobile_default' => Config::PER_VIEW_DEFAULTS['mobile'],
			'description'    => esc_html__( 'عدد اعشاری (مثلاً ۱٫۵۵) کارت بعدی را نیمه نشان می‌دهد تا معلوم باشد اسلایدر ادامه دارد.', 'cnckaran-core' ),
			'selectors'      => [ '{{WRAPPER}} .ck-ps' => '--ck-ps-per-view: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'space_between', [
			'label'          => esc_html__( 'فاصلهٔ کارت‌ها', 'cnckaran-core' ),
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => [ 'size' => Config::GAP_DEFAULTS['desktop'], 'unit' => 'px' ],
			'tablet_default' => [ 'size' => Config::GAP_DEFAULTS['tablet'], 'unit' => 'px' ],
			'mobile_default' => [ 'size' => Config::GAP_DEFAULTS['mobile'], 'unit' => 'px' ],
			'selectors'      => [ '{{WRAPPER}} .ck-ps' => '--ck-ps-gap: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'slides_per_group', [
			'label'       => esc_html__( 'جابه‌جایی با هر کلیک', 'cnckaran-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 12,
			'default'     => 1,
			'description' => esc_html__( 'چند کارت با هر کلیک فلش رد شود.', 'cnckaran-core' ),
		] );

		$this->add_control( 'loop', [
			'label'     => esc_html__( 'چرخشی (بی‌پایان)', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'separator' => 'before',
		] );

		$this->add_control( 'autoplay', [
			'label' => esc_html__( 'پخش خودکار', 'cnckaran-core' ),
			'type'  => Controls_Manager::SWITCHER,
		] );

		$this->add_control( 'autoplay_delay', [
			'label'     => esc_html__( 'فاصلهٔ پخش (میلی‌ثانیه)', 'cnckaran-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1000,
			'step'      => 500,
			'default'   => 4000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'pause_on_hover', [
			'label'     => esc_html__( 'توقف هنگام هاور', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'speed', [
			'label'   => esc_html__( 'سرعت حرکت (میلی‌ثانیه)', 'cnckaran-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 100,
			'step'    => 50,
			'default' => 500,
		] );

		$this->add_control( 'grab_cursor', [
			'label'   => esc_html__( 'نشانگر کشیدن', 'cnckaran-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'keyboard', [
			'label'   => esc_html__( 'کنترل با کیبورد', 'cnckaran-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();
	}

	private function register_arrows_section(): void {
		$this->start_controls_section( 'section_arrows', [
			'label' => esc_html__( 'فلش‌ها', 'cnckaran-core' ),
		] );

		$this->add_responsive_control( 'arrows_display', [
			'label'                => esc_html__( 'نمایش', 'cnckaran-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'show',
			'mobile_default'       => 'hide',
			'toggle'               => false,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'cnckaran-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'cnckaran-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show' => '--ck-ps-arrows: flex;',
				'hide' => '--ck-ps-arrows: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .ck-ps' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ پیش‌فرض موبایل پنهان (کشیدن با انگشت).', 'cnckaran-core' ),
		] );

		$this->add_responsive_control( 'arrows_visibility', [
			'label'                => esc_html__( 'ظاهر شدن', 'cnckaran-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'always',
			'toggle'               => false,
			'options'              => [
				'always' => [ 'title' => esc_html__( 'همیشه', 'cnckaran-core' ), 'icon' => 'eicon-lock' ],
				'hover'  => [ 'title' => esc_html__( 'هنگام هاور اسلایدر', 'cnckaran-core' ), 'icon' => 'eicon-cursor-move' ],
			],
			'selectors_dictionary' => [
				'always' => '--ck-ps-arrows-idle: 1; --ck-ps-arrows-shift: 0px;',
				'hover'  => '--ck-ps-arrows-idle: 0; --ck-ps-arrows-shift: 8px;',
			],
			'selectors'            => [ '{{WRAPPER}} .ck-ps' => '{{VALUE}}' ],
			'description'          => esc_html__( 'روی صفحه‌های لمسی (بدون هاور) همیشه نمایش داده می‌شوند.', 'cnckaran-core' ),
		] );

		$this->add_control( 'arrows_disabled', [
			'label'        => esc_html__( 'فلشِ ته اسلایدر', 'cnckaran-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'hide',
			'options'      => [
				'dim'  => esc_html__( 'کم‌رنگ', 'cnckaran-core' ),
				'hide' => esc_html__( 'پنهان', 'cnckaran-core' ),
			],
			'description'  => esc_html__( 'وقتی اسلایدر چرخشی نیست و به اول یا آخر رسیده.', 'cnckaran-core' ),
			'prefix_class' => 'ck-ps-disabled-',
		] );

		foreach ( [ 'prev' => __( 'فلش قبلی', 'cnckaran-core' ), 'next' => __( 'فلش بعدی', 'cnckaran-core' ) ] as $key => $label ) {
			$this->add_control( $key . '_icon_type', [
				'label'     => esc_html( $label ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'design',
				'separator' => 'before',
				'options'   => [
					'design' => esc_html__( 'فلش طرح', 'cnckaran-core' ),
					'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'cnckaran-core' ),
				],
			] );

			$this->add_control( $key . '_icon', [
				'label'     => esc_html__( 'انتخاب آیکون', 'cnckaran-core' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'condition' => [ $key . '_icon_type' => 'custom' ],
			] );
		}

		$this->end_controls_section();
	}
}
