<?php
namespace Tekto_Core\Widgets\Category_Showcase;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا. نام کنترل‌ها در tests/fixtures/category-showcase-controls.txt.
 *
 * چیدمان و شکل کنترل‌های واکنش‌گرای CSS‌اند (selectors_dictionary → متغیرهای
 * --tk-cats-*)، پس با نقاط شکست خودِ سایت کار می‌کنند و اسکریپتی لازم ندارند.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->source_section();
		$this->display_section();
		$this->layout_section();
		$this->scroll_section();
		$this->motion_section();
	}

	/* ---------------- منبع ---------------- */

	private function source_section(): void {
		$this->start_controls_section( 'section_source', [ 'label' => esc_html__( 'منبع آیتم‌ها', 'tekto-core' ) ] );

		$terms = taxonomy_exists( Source::taxonomy() ) ? Terms::hierarchical_options( Source::taxonomy() ) : [];
		$terms = array_map( static function ( $label ) {
			return (string) preg_replace( '/ \(\d+\)$/', '', $label ); // تعداد در عنوان ردیف لازم نیست
		}, $terms );

		$this->add_control( 'source', [
			'label'   => esc_html__( 'آیتم‌ها از', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => Config::SOURCE_TERMS,
			'options' => [
				Config::SOURCE_TERMS  => esc_html__( 'دسته‌بندی محصولات', 'tekto-core' ),
				Config::SOURCE_CUSTOM => esc_html__( 'آیتم‌های دستی (همین ویجت)', 'tekto-core' ),
				Config::SOURCE_JET    => esc_html__( 'کوئری جت‌انجین (Query Builder)', 'tekto-core' ),
			],
		] );

		$this->add_control( 'pick', [
			'label'     => esc_html__( 'کدام دسته‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => Config::PICK_TOP,
			'options'   => [
				Config::PICK_TOP      => esc_html__( 'همهٔ دسته‌های اصلی', 'tekto-core' ),
				Config::PICK_ALL      => esc_html__( 'همهٔ دسته‌ها (با زیرمجموعه‌ها)', 'tekto-core' ),
				Config::PICK_CHILDREN => esc_html__( 'زیرمجموعه‌های یک دسته', 'tekto-core' ),
				Config::PICK_CURRENT  => esc_html__( 'زیرمجموعه‌های دستهٔ صفحه (آرشیو)', 'tekto-core' ),
				Config::PICK_MANUAL   => esc_html__( 'فقط انتخاب دستی', 'tekto-core' ),
			],
			'condition' => [ 'source' => Config::SOURCE_TERMS ],
		] );

		$this->add_control( 'parent', [
			'label'       => esc_html__( 'دستهٔ والد', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $terms,
			'label_block' => true,
			'condition'   => [ 'source' => Config::SOURCE_TERMS, 'pick' => Config::PICK_CHILDREN ],
		] );

		$this->add_control( 'current_leaf', [
			'label'       => esc_html__( 'دستهٔ بی‌زیرمجموعه', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => Config::LEAF_SIBLINGS,
			'options'     => [
				Config::LEAF_SIBLINGS => esc_html__( 'دسته‌های هم‌سطح (خودش فعال)', 'tekto-core' ),
				Config::LEAF_TOP      => esc_html__( 'دسته‌های اصلی', 'tekto-core' ),
				Config::LEAF_NONE     => esc_html__( 'ویجت پنهان شود', 'tekto-core' ),
			],
			'description' => esc_html__( 'بیرون از صفحهٔ دسته، دسته‌های اصلی نمایش داده می‌شوند.', 'tekto-core' ),
			'condition'   => [ 'source' => Config::SOURCE_TERMS, 'pick' => Config::PICK_CURRENT ],
		] );

		// ردیف‌های ترتیب: کشیدن و رها کردن در خود پنل = ترتیب دلخواه
		$rows = new Repeater();
		$rows->add_control( 'term', [
			'label'       => esc_html__( 'دسته', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $terms,
			'label_block' => true,
		] );
		$rows->add_control( 'hide', [
			'label'       => esc_html__( 'پنهان کردن این دسته', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'برای حذف یک دسته از «همه».', 'tekto-core' ),
		] );
		$rows->add_control( 'title', [
			'label'       => esc_html__( 'نام نمایشی', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی = نام دسته', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
			'condition'   => [ 'hide!' => 'yes' ],
		] );
		$rows->add_control( 'image', [
			'label'       => esc_html__( 'تصویر جایگزین', 'tekto-core' ),
			'type'        => Controls_Manager::MEDIA,
			'dynamic'     => [ 'active' => true ],
			'description' => esc_html__( 'خالی = تصویر دسته (PNG بدون پس‌زمینه بهترین نتیجه را دارد).', 'tekto-core' ),
			'condition'   => [ 'hide!' => 'yes' ],
		] );
		$rows->add_control( 'link', [
			'label'       => esc_html__( 'لینک جایگزین', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => esc_html__( 'خالی = صفحهٔ دسته', 'tekto-core' ),
			'condition'   => [ 'hide!' => 'yes' ],
		] );
		$rows->add_control( 'badge', [
			'label'       => esc_html__( 'برچسب', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مثلاً «جدید» یا «٪ تخفیف»', 'tekto-core' ),
			'condition'   => [ 'hide!' => 'yes' ],
		] );

		$names = wp_json_encode( (object) $terms );
		$this->add_control( 'terms', [
			'label'         => esc_html__( 'دسته‌ها و ترتیب', 'tekto-core' ),
			'type'          => Controls_Manager::REPEATER,
			'fields'        => $rows->get_controls(),
			'default'       => [],
			'prevent_empty' => false,
			'title_field'   => '<# var tkN = ' . ( $names ? $names : '{}' ) . '; #>{{{ ( hide === "yes" ? "⊘ " : "" ) + ( title || tkN[ term ] || "—" ) }}}',
			'condition'     => [ 'source' => Config::SOURCE_TERMS ],
		] );

		$this->add_control( 'terms_help_manual', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'فقط همین دسته‌ها، به همین ترتیب. برای جابه‌جایی، ردیف‌ها را بکشید.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => Config::SOURCE_TERMS, 'pick' => Config::PICK_MANUAL ],
		] );

		$this->add_control( 'terms_help_auto', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'ترتیب دلخواه: دسته‌هایی که اینجا اضافه کنید به همین ترتیب اول می‌آیند (کشیدن ردیف‌ها = جابه‌جایی) و بقیه با «مرتب‌سازی» پشتشان. هر ردیف می‌تواند نام، تصویر و لینک را عوض کند یا دسته را پنهان کند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => Config::SOURCE_TERMS, 'pick!' => Config::PICK_MANUAL ],
		] );

		$auto = [ 'source' => Config::SOURCE_TERMS, 'pick!' => Config::PICK_MANUAL ];

		$this->add_control( 'orderby', [
			'label'     => esc_html__( 'مرتب‌سازی بقیه', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'menu_order',
			'separator' => 'before',
			'options'   => [
				'menu_order' => esc_html__( 'ترتیب ووکامرس (کشیدن در محصولات ← دسته‌ها)', 'tekto-core' ),
				'name'       => esc_html__( 'الفبایی', 'tekto-core' ),
				'count'      => esc_html__( 'تعداد محصول', 'tekto-core' ),
				'id'         => esc_html__( 'تاریخ ساخت', 'tekto-core' ),
				'rand'       => esc_html__( 'تصادفی', 'tekto-core' ),
			],
			'condition' => $auto,
		] );

		$this->add_control( 'order', [
			'label'     => esc_html__( 'جهت', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'ASC',
			'toggle'    => false,
			'options'   => [
				'ASC'  => [ 'title' => esc_html__( 'صعودی', 'tekto-core' ), 'icon' => 'eicon-arrow-up' ],
				'DESC' => [ 'title' => esc_html__( 'نزولی', 'tekto-core' ), 'icon' => 'eicon-arrow-down' ],
			],
			'condition' => $auto + [ 'orderby!' => 'rand' ],
		] );

		$this->add_control( 'exclude', [
			'label'       => esc_html__( 'حذف دسته‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'options'     => $terms,
			'label_block' => true,
			'condition'   => $auto,
		] );

		$this->add_control( 'hide_empty', [
			'label'     => esc_html__( 'پنهان کردن دستهٔ بی‌محصول', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $auto,
		] );

		$this->add_control( 'hide_default', [
			'label'     => esc_html__( 'پنهان کردن «دسته‌بندی نشده»', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $auto,
		] );

		$this->add_control( 'image_meta', [
			'label'       => esc_html__( 'فیلد تصویر دسته', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'thumbnail_id',
			'separator'   => 'before',
			'description' => esc_html__( 'کلید متای تصویر، مثلاً فیلد رسانه‌ای که با جت‌انجین روی دسته‌ها ساخته‌اید. خالی یا بی‌مقدار = تصویر بندانگشتی دسته در ووکامرس.', 'tekto-core' ),
			'condition'   => [ 'source' => Config::SOURCE_TERMS ],
		] );

		$this->custom_items_control();
		$this->jet_controls();

		$this->add_control( 'limit', [
			'label'       => esc_html__( 'حداکثر تعداد', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'default'     => 0,
			'separator'   => 'before',
			'description' => esc_html__( 'صفر = همه.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	private function custom_items_control(): void {
		$r = new Repeater();
		$r->add_control( 'title', [
			'label'       => esc_html__( 'نام', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'دسته', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
		] );
		$r->add_control( 'image', [
			'label'   => esc_html__( 'تصویر', 'tekto-core' ),
			'type'    => Controls_Manager::MEDIA,
			'dynamic' => [ 'active' => true ],
		] );
		$r->add_control( 'link', [
			'label'   => esc_html__( 'لینک', 'tekto-core' ),
			'type'    => Controls_Manager::URL,
			'dynamic' => [ 'active' => true ],
		] );
		$r->add_control( 'badge', [
			'label' => esc_html__( 'برچسب', 'tekto-core' ),
			'type'  => Controls_Manager::TEXT,
		] );
		$r->add_control( 'active', [
			'label'       => esc_html__( 'همیشه فعال', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'بدون این، آیتمی فعال می‌شود که لینکش همین صفحه باشد.', 'tekto-core' ),
		] );

		$sample = [];
		foreach ( [ 'ابزار اندازه گیری', 'لحیم کاری', 'قطعات الکترونیک', 'فیوز و کلید', 'کابل و سیم' ] as $name ) {
			$sample[] = [ 'title' => $name ];
		}

		$this->add_control( 'items', [
			'label'       => esc_html__( 'آیتم‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'default'     => $sample,
			'title_field' => '{{{ title }}}',
			'condition'   => [ 'source' => Config::SOURCE_CUSTOM ],
		] );
	}

	private function jet_controls(): void {
		$jet = [ 'source' => Config::SOURCE_JET ];

		if ( ! Jet_Engine::is_active() ) {
			$this->add_control( 'jet_missing', [
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'جت‌انجین نصب یا فعال نیست.', 'tekto-core' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				'condition'       => $jet,
			] );
		}

		$this->add_control( 'jet_query', [
			'label'       => esc_html__( 'کوئری', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [ '' => esc_html__( '— انتخاب کنید —', 'tekto-core' ) ] + Jet_Engine::query_options(),
			'description' => esc_html__( 'جت‌انجین ← Query Builder. کوئری ترم (مثلاً دسته‌های محصول با شرط متا) یا هر نوع دیگری؛ ترتیب و فیلترها همان تنظیمات کوئری است.', 'tekto-core' ),
			'condition'   => $jet,
		] );

		$fields = [
			'jet_title' => [ esc_html__( 'فیلد نام', 'tekto-core' ), esc_html__( 'خالی = نام ترم / عنوان نوشته', 'tekto-core' ) ],
			'jet_image' => [ esc_html__( 'فیلد تصویر', 'tekto-core' ), esc_html__( 'خالی = تصویر دسته / تصویر شاخص', 'tekto-core' ) ],
			'jet_link'  => [ esc_html__( 'فیلد لینک', 'tekto-core' ), esc_html__( 'خالی = صفحهٔ ترم / نوشته', 'tekto-core' ) ],
		];
		foreach ( $fields as $id => [ $label, $placeholder ] ) {
			$this->add_control( $id, [
				'label'       => $label,
				'type'        => Controls_Manager::TEXT,
				'placeholder' => $placeholder,
				'label_block' => true,
				'condition'   => $jet,
			] );
		}

		$this->add_control( 'jet_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'نام فیلد متای جت‌انجین (یا ستون کوئری SQL/محتوای سفارشی). فیلد رسانه با هر قالب ذخیره (شناسه، نشانی یا هر دو) خوانده می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => $jet,
		] );
	}

	/* ---------------- نمایش آیتم ---------------- */

	private function display_section(): void {
		$this->start_controls_section( 'section_display', [ 'label' => esc_html__( 'نمایش آیتم', 'tekto-core' ) ] );

		$listings = Jet_Engine::is_active() ? Jet_Engine::listing_options( '' ) : [];

		$this->add_control( 'template', [
			'label'     => esc_html__( 'قالب آیتم', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'options'   => [
				'design'  => esc_html__( 'طرح تکتو', 'tekto-core' ),
				'listing' => esc_html__( 'قالب Listing جت‌انجین', 'tekto-core' ),
			],
			'condition' => [ 'source!' => Config::SOURCE_CUSTOM ],
		] );

		$this->add_control( 'listing_id', [
			'label'       => esc_html__( 'قالب Listing', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $listings,
			'label_block' => true,
			'description' => $listings
				? esc_html__( 'منبع قالب باید با آیتم‌ها یکی باشد (برای دسته‌ها: Terms ← product_cat). چیدمان، پیمایش و حالت فعال ویجت روی قالب هم کار می‌کند.', 'tekto-core' )
				: esc_html__( 'قالب Listing منتشرشده‌ای پیدا نشد.', 'tekto-core' ),
			'condition'   => [ 'source!' => Config::SOURCE_CUSTOM, 'template' => 'listing' ],
		] );

		$design = [ 'template!' => 'listing' ];

		$this->add_control( 'image_size', [
			'label'     => esc_html__( 'اندازهٔ تصویر', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'medium',
			'options'   => [
				'thumbnail'    => esc_html__( 'کوچک', 'tekto-core' ),
				'medium'       => esc_html__( 'متوسط', 'tekto-core' ),
				'medium_large' => esc_html__( 'متوسط بزرگ', 'tekto-core' ),
				'large'        => esc_html__( 'بزرگ', 'tekto-core' ),
				'full'         => esc_html__( 'اصلی', 'tekto-core' ),
			],
			'condition' => $design,
		] );

		$this->add_control( 'placeholder', [
			'label'       => esc_html__( 'حرف اول برای آیتم بی‌تصویر', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'condition'   => $design,
		] );

		$this->add_control( 'show_name', [
			'label'     => esc_html__( 'نام', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
			'condition' => $design,
		] );

		$this->add_control( 'show_count', [
			'label'     => esc_html__( 'تعداد محصول', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => $design + [ 'source!' => Config::SOURCE_CUSTOM ],
		] );

		$this->add_control( 'count_format', [
			'label'       => esc_html__( 'قالب تعداد', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '{n} کالا',
			'description' => esc_html__( '{n} = تعداد.', 'tekto-core' ),
			'condition'   => $design + [ 'source!' => Config::SOURCE_CUSTOM, 'show_count' => 'yes' ],
		] );

		$this->add_control( 'link_mode', [
			'label'     => esc_html__( 'لینک', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'item',
			'separator' => 'before',
			'options'   => [
				'item' => esc_html__( 'صفحهٔ هر آیتم', 'tekto-core' ),
				'none' => esc_html__( 'بدون لینک', 'tekto-core' ),
			],
			'condition' => $design,
		] );

		$this->add_control( 'new_tab', [
			'label'     => esc_html__( 'باز شدن در تب جدید', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => $design + [ 'link_mode!' => 'none' ],
		] );

		$this->add_control( 'active', [
			'label'       => esc_html__( 'آیتم فعال', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => Config::ACTIVE_CURRENT,
			'separator'   => 'before',
			'options'     => [
				Config::ACTIVE_CURRENT => esc_html__( 'دستهٔ صفحهٔ جاری (یا والدش)', 'tekto-core' ),
				Config::ACTIVE_FIRST   => esc_html__( 'همیشه اولی', 'tekto-core' ),
				Config::ACTIVE_NONE    => esc_html__( 'هیچ‌کدام', 'tekto-core' ),
			],
			'description' => esc_html__( 'در ویرایشگر اگر آیتمی فعال نباشد، اولی فعال نشان داده می‌شود تا استایلش دیده شود.', 'tekto-core' ),
		] );

		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'عنوان دسترس‌پذیری', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'دسته‌بندی‌ها', 'tekto-core' ),
			'description' => esc_html__( 'برای صفحه‌خوان؛ دیده نمی‌شود.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/* ---------------- چیدمان ---------------- */

	private function layout_section(): void {
		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'چیدمان و شکل', 'tekto-core' ) ] );

		$root = '{{WRAPPER}} .tk-cats';

		$this->add_responsive_control( 'layout', [
			'label'                => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'fit',
			'tablet_default'       => 'scroll',
			'mobile_default'       => 'scroll',
			'options'              => [
				'fit'    => esc_html__( 'پخش در عرض (اسکرول اگر جا نشد)', 'tekto-core' ),
				'scroll' => esc_html__( 'ردیف اسکرولی', 'tekto-core' ),
				'grid'   => esc_html__( 'شبکه', 'tekto-core' ),
				'wrap'   => esc_html__( 'چندردیفی', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'fit'    => '--tk-cats-display: flex; --tk-cats-wrap: nowrap; --tk-cats-ovf: auto; --tk-cats-ovf-y: hidden; --tk-cats-justify-d: space-between;',
				'scroll' => '--tk-cats-display: flex; --tk-cats-wrap: nowrap; --tk-cats-ovf: auto; --tk-cats-ovf-y: hidden; --tk-cats-justify-d: flex-start;',
				'grid'   => '--tk-cats-display: grid; --tk-cats-wrap: wrap; --tk-cats-ovf: visible; --tk-cats-ovf-y: visible; --tk-cats-justify-d: stretch;',
				'wrap'   => '--tk-cats-display: flex; --tk-cats-wrap: wrap; --tk-cats-ovf: visible; --tk-cats-ovf-y: visible; --tk-cats-justify-d: center;',
			],
			'selectors'            => [ $root => '{{VALUE}}' ],
			'description'          => esc_html__( 'طرح: دسکتاپ پخش در عرض، موبایل ردیف اسکرولی.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'columns', [
			'label'          => esc_html__( 'ستون‌های شبکه', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 12,
			'default'        => 8,
			'tablet_default' => 6,
			'mobile_default' => 4,
			'selectors'      => [ $root => '--tk-cats-cols: {{VALUE}};' ],
			'description'    => esc_html__( 'فقط در چیدمان شبکه.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'justify', [
			'label'     => esc_html__( 'جای آیتم‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start'    => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'      => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'space-between' => [ 'title' => esc_html__( 'پخش', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors' => [ $root => '--tk-cats-justify: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'shape', [
			'label'                => esc_html__( 'شکل', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'square',
			'tablet_default'       => 'square',
			'mobile_default'       => 'circle',
			'toggle'               => false,
			'separator'            => 'before',
			'options'              => [
				'square' => [ 'title' => esc_html__( 'کاشی گوشه‌گرد', 'tekto-core' ), 'icon' => 'eicon-square' ],
				'circle' => [ 'title' => esc_html__( 'دایره', 'tekto-core' ), 'icon' => 'eicon-circle' ],
			],
			'selectors_dictionary' => [
				'square' => '--tk-cats-r: var(--tk-cats-sq-r, 16px); --tk-cats-bg: var(--tk-cats-sq-bg, #fff); --tk-cats-bc: var(--tk-cats-sq-bc, #ebe9eb); --tk-cats-bw: var(--tk-cats-sq-bw, 1px);',
				'circle' => '--tk-cats-r: 50%; --tk-cats-bg: var(--tk-cats-ci-bg, #fff5f0); --tk-cats-bc: var(--tk-cats-ci-bc, transparent); --tk-cats-bw: var(--tk-cats-ci-bw, 0px);',
			],
			'selectors'            => [ $root => '{{VALUE}}' ],
			'description'          => esc_html__( 'رنگ و حاشیهٔ هر شکل جدا در تب استایل.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'active_style', [
			'label'                => esc_html__( 'نشان آیتم فعال', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'border',
			'tablet_default'       => 'border',
			'mobile_default'       => 'ring',
			'options'              => [
				'border' => esc_html__( 'حاشیهٔ رنگی', 'tekto-core' ),
				'ring'   => esc_html__( 'حلقهٔ گرادیانی', 'tekto-core' ),
				'none'   => esc_html__( 'فقط رنگ نام', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'border' => '--tk-cats-ring: 0; --tk-cats-act-bc: var(--tk-cats-accent); --tk-cats-act-gap: 0px; --tk-cats-act-bg: var(--tk-cats-bg);',
				'ring'   => '--tk-cats-ring: 1; --tk-cats-act-bc: transparent; --tk-cats-act-gap: calc(var(--tk-cats-ring-w, 2px) + var(--tk-cats-ring-gap, 2px)); --tk-cats-act-bg: var(--tk-cats-ring-fill, #fff);',
				'none'   => '--tk-cats-ring: 0; --tk-cats-act-bc: var(--tk-cats-bc); --tk-cats-act-gap: 0px; --tk-cats-act-bg: var(--tk-cats-bg);',
			],
			'selectors'            => [ $root => '{{VALUE}}' ],
		] );

		$this->add_responsive_control( 'size', [
			'label'          => esc_html__( 'اندازهٔ کاشی', 'tekto-core' ),
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 32, 'max' => 240 ] ],
			'default'        => [ 'size' => 80, 'unit' => 'px' ],
			'tablet_default' => [ 'size' => 72, 'unit' => 'px' ],
			'mobile_default' => [ 'size' => 64, 'unit' => 'px' ],
			'selectors'      => [ $root => '--tk-cats-size: {{SIZE}}{{UNIT}};' ],
			'description'    => esc_html__( 'در شبکه، کاشی عرض ستون را پر می‌کند و این حداکثر است.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'gap', [
			'label'          => esc_html__( 'فاصلهٔ آیتم‌ها', 'tekto-core' ),
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ 'px' ],
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'        => [ 'size' => 16, 'unit' => 'px' ],
			'tablet_default' => [ 'size' => 20, 'unit' => 'px' ],
			'mobile_default' => [ 'size' => 20, 'unit' => 'px' ],
			'selectors'      => [ $root => '--tk-cats-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'       => esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'   => [ $root => '--tk-cats-row-gap: {{SIZE}}{{UNIT}};' ],
			'description' => esc_html__( 'شبکه و چندردیفی.', 'tekto-core' ),
		] );

		$this->add_control( 'image_heading', [
			'label'     => esc_html__( 'جای تصویر', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'template!' => 'listing' ],
		] );

		$this->add_control( 'image_anchor', [
			'label'                => esc_html__( 'جای تصویر', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'corner',
			'options'              => [
				'corner'     => esc_html__( 'گوشهٔ پایین راست، بریده (طرح)', 'tekto-core' ),
				'corner-end' => esc_html__( 'گوشهٔ پایین چپ، بریده', 'tekto-core' ),
				'bottom'     => esc_html__( 'پایین وسط', 'tekto-core' ),
				'center'     => esc_html__( 'وسط', 'tekto-core' ),
				'cover'      => esc_html__( 'پر کردن کامل کادر', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'corner'     => '--tk-cats-is: var(--tk-cats-ix); --tk-cats-ie: auto; --tk-cats-it: auto; --tk-cats-ib: var(--tk-cats-iy); --tk-cats-itr: 0; --tk-cats-fit: contain; --tk-cats-op: var(--tk-cats-start) bottom;',
				'corner-end' => '--tk-cats-is: auto; --tk-cats-ie: var(--tk-cats-ix); --tk-cats-it: auto; --tk-cats-ib: var(--tk-cats-iy); --tk-cats-itr: 0; --tk-cats-fit: contain; --tk-cats-op: var(--tk-cats-end) bottom;',
				'bottom'     => '--tk-cats-is: 50%; --tk-cats-ie: auto; --tk-cats-it: auto; --tk-cats-ib: var(--tk-cats-iy); --tk-cats-itr: calc(50% * var(--tk-cats-dir, -1)); --tk-cats-fit: contain; --tk-cats-op: bottom;',
				'center'     => '--tk-cats-is: 50%; --tk-cats-ie: auto; --tk-cats-it: 50%; --tk-cats-ib: auto; --tk-cats-itr: calc(50% * var(--tk-cats-dir, -1)) -50%; --tk-cats-fit: contain; --tk-cats-op: center;',
				'cover'      => '--tk-cats-is: 0; --tk-cats-ie: 0; --tk-cats-it: 0; --tk-cats-ib: 0; --tk-cats-itr: 0; --tk-cats-fit: cover; --tk-cats-op: center; --tk-cats-img-w: 100%; --tk-cats-img-h: 100%;',
			],
			'selectors'            => [ $root => '{{VALUE}}' ],
			'condition'            => [ 'template!' => 'listing' ],
		] );

		$img = [ 'template!' => 'listing', 'image_anchor!' => 'cover' ];

		$this->add_responsive_control( 'image_w', [
			'label'      => esc_html__( 'اندازهٔ تصویر', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 20, 'max' => 160 ] ],
			'selectors'  => [ $root => '--tk-cats-img-w: {{SIZE}}%; --tk-cats-img-h: {{SIZE}}%;' ],
			'condition'  => $img,
		] );

		$this->add_responsive_control( 'image_x', [
			'label'       => esc_html__( 'جابه‌جایی افقی', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => -60, 'max' => 60 ] ],
			'selectors'   => [ $root => '--tk-cats-ix: {{SIZE}}%;' ],
			'description' => esc_html__( 'منفی = بیرون‌زدگی و بریده شدن، مثل طرح.', 'tekto-core' ),
			'condition'   => [ 'template!' => 'listing', 'image_anchor' => [ 'corner', 'corner-end' ] ],
		] );

		$this->add_responsive_control( 'image_y', [
			'label'      => esc_html__( 'جابه‌جایی عمودی', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => -60, 'max' => 60 ] ],
			'selectors'  => [ $root => '--tk-cats-iy: {{SIZE}}%;' ],
			'condition'  => [ 'template!' => 'listing', 'image_anchor' => [ 'corner', 'corner-end', 'bottom' ] ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- پیمایش ---------------- */

	private function scroll_section(): void {
		$this->start_controls_section( 'section_scroll', [ 'label' => esc_html__( 'پیمایش ردیف', 'tekto-core' ) ] );

		$this->add_control( 'scroll_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'وقتی آیتم‌ها در عرض جا نشوند (ردیف اسکرولی یا پخش در عرض).', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_control( 'arrows', [
			'label'       => esc_html__( 'فلش‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'فقط وقتی جا نشود و روی دستگاه‌های دارای ماوس.', 'tekto-core' ),
		] );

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

		$this->add_control( 'fade_edges', [
			'label'       => esc_html__( 'محو شدن لبه‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'لبه‌ای که آیتم پنهان دارد نرم محو می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'drag', [
			'label'   => esc_html__( 'کشیدن با ماوس', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'snap', [
			'label'       => esc_html__( 'قفل روی آیتم (Snap)', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'بعد از اسکرول لمسی، ردیف روی لبهٔ یک آیتم می‌ایستد.', 'tekto-core' ),
		] );

		$this->add_control( 'scroll_active', [
			'label'       => esc_html__( 'آوردن آیتم فعال به دید', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'اگر آیتم فعال بیرون از دید باشد، ردیف هنگام بارگذاری تا آن اسکرول می‌شود (بدون تکان صفحه).', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/* ---------------- انیمیشن ---------------- */

	private function motion_section(): void {
		$this->start_controls_section( 'section_motion', [ 'label' => esc_html__( 'انیمیشن', 'tekto-core' ) ] );

		$this->add_control( 'hover_fx', [
			'label'   => esc_html__( 'هاور', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'zoom',
			'options' => [
				'zoom'      => esc_html__( 'بزرگ شدن تصویر', 'tekto-core' ),
				'lift'      => esc_html__( 'بالا آمدن کاشی', 'tekto-core' ),
				'lift-zoom' => esc_html__( 'هر دو', 'tekto-core' ),
				'none'      => esc_html__( 'بدون حرکت', 'tekto-core' ),
			],
		] );

		$this->add_control( 'entrance', [
			'label'       => esc_html__( 'ورود', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'fade-up',
			'options'     => [
				'fade-up' => esc_html__( 'محو و بالا آمدن پشت‌سرهم', 'tekto-core' ),
				'fade'    => esc_html__( 'محو پشت‌سرهم', 'tekto-core' ),
				'zoom'    => esc_html__( 'بزرگ شدن پشت‌سرهم', 'tekto-core' ),
				'none'    => esc_html__( 'بدون انیمیشن', 'tekto-core' ),
			],
			'description' => esc_html__( 'وقتی ویجت به دید می‌رسد. با «کاهش حرکت» سیستم‌عامل خاموش می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'stagger', [
			'label'      => esc_html__( 'فاصلهٔ ورود هر آیتم (میلی‌ثانیه)', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 200, 'step' => 5 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-cats' => '--tk-cats-stagger: {{SIZE}}ms;' ],
			'condition'  => [ 'entrance!' => 'none' ],
		] );

		$this->add_control( 'duration', [
			'label'      => esc_html__( 'سرعت انیمیشن‌ها (میلی‌ثانیه)', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 100, 'max' => 1200, 'step' => 20 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-cats' => '--tk-cats-dur: {{SIZE}}ms;' ],
		] );

		$this->end_controls_section();
	}
}
