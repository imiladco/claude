<?php
namespace Tekto_Core\Widgets\Breadcrumb;

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا. ترتیب بخش‌ها همان ترتیب فکر کردن به مسیر است:
 * منبع ← خانه ← قوانین سلسله‌مراتب ← آیتم‌های سفارشی ← صفحهٔ فعلی ←
 * نمایش در دستگاه‌ها ← جداکننده ← برچسب‌ها و سئو.
 * زیر هر قانون یک «نقشهٔ مسیر» زنده است که با تغییر گزینه‌ها عوض می‌شود.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_source_section();
		$this->register_home_section();
		$this->register_rules_section();
		$this->register_extra_section();
		$this->register_manual_section();
		$this->register_current_section();
		$this->register_display_section();
		$this->register_separator_section();
		$this->register_labels_section();
	}

	/* ---------------- منبع ---------------- */

	private function register_source_section(): void {
		$this->start_controls_section( 'section_source', [
			'label' => esc_html__( 'منبع مسیر', 'tekto-core' ),
		] );

		$this->add_control( 'source', [
			'label'   => esc_html__( 'مسیر از کجا بیاید؟', 'tekto-core' ),
			'type'    => Controls_Manager::CHOOSE,
			'default' => 'auto',
			'toggle'  => false,
			'options' => [
				'auto'   => [ 'title' => esc_html__( 'خودکار (طبق ساختار سایت)', 'tekto-core' ), 'icon' => 'eicon-sitemap' ],
				'manual' => [ 'title' => esc_html__( 'دستی', 'tekto-core' ), 'icon' => 'eicon-bullet-list' ],
			],
		] );

		$this->add_control( 'source_note_auto', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'برای هر صفحه خودش مسیر را می‌سازد: محصول، دستهٔ محصول، فروشگاه، نوشته، برگه، پست‌تایپ‌های جت‌انجین، جست‌وجو، ۴۰۴، نویسنده، تاریخ، صفحه‌بندی و صفحه‌های حساب کاربری. یک بار در قالب سربرگ یا قالب‌ها بگذارید.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => 'auto' ],
		] );

		$this->add_control( 'source_note_manual', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'مسیر را خودتان در بخش «مسیر دستی» می‌چینید؛ آخرین آیتم صفحهٔ فعلی است.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'preview', [
			'label'       => esc_html__( 'پیش‌نمایش در ویرایشگر', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'separator'   => 'before',
			'options'     => [
				'auto'        => esc_html__( 'همین صفحه', 'tekto-core' ),
				'product'     => esc_html__( 'آخرین محصول', 'tekto-core' ),
				'product_cat' => esc_html__( 'یک دستهٔ زیرمجموعهٔ محصول', 'tekto-core' ),
				'post'        => esc_html__( 'آخرین نوشته', 'tekto-core' ),
				'search'      => esc_html__( 'صفحهٔ جست‌وجو', 'tekto-core' ),
				'404'         => esc_html__( 'صفحهٔ ۴۰۴', 'tekto-core' ),
			],
			'description' => esc_html__( 'فقط داخل ویرایشگر؛ برای طراحی در قالب سربرگ یا قالب محصول. در سایت همیشه مسیر واقعی هر صفحه نمایش داده می‌شود.', 'tekto-core' ),
			'condition'   => [ 'source' => 'auto' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- خانه ---------------- */

	private function register_home_section(): void {
		$this->start_controls_section( 'section_home', [
			'label' => esc_html__( 'خانه (اولین آیتم)', 'tekto-core' ),
		] );

		$this->add_control( 'show_home', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'home_text', [
			'label'       => esc_html__( 'متن', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => esc_html__( 'خالی = نام سایت', 'tekto-core' ),
			'condition'   => [ 'show_home' => 'yes' ],
		] );

		$this->add_control( 'home_link', [
			'label'       => esc_html__( 'لینک', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => esc_html__( 'خالی = صفحهٔ اصلی سایت', 'tekto-core' ),
			'options'     => false,
			'condition'   => [ 'show_home' => 'yes' ],
		] );

		$this->add_control( 'home_icon_type', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'none',
			'options'   => [
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html__( 'خانه (طرح تکتو)', 'tekto-core' ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
			'condition' => [ 'show_home' => 'yes' ],
		] );

		$this->add_control( 'home_icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => [ 'show_home' => 'yes', 'home_icon_type' => 'custom' ],
		] );

		$this->add_responsive_control( 'home_display', [
			'label'                => esc_html__( 'نمایش خانه', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'description'          => esc_html__( 'مثلاً دسکتاپ «آیکون و متن»، موبایل «فقط آیکون» برای جای بیشتر. متن برای صفحه‌خوان‌ها همیشه می‌ماند.', 'tekto-core' ),
			'options'              => [
				'both' => [ 'title' => esc_html__( 'آیکون و متن', 'tekto-core' ), 'icon' => 'eicon-info-box' ],
				'icon' => [ 'title' => esc_html__( 'فقط آیکون', 'tekto-core' ), 'icon' => 'eicon-home' ],
				'text' => [ 'title' => esc_html__( 'فقط متن', 'tekto-core' ), 'icon' => 'eicon-t-letter' ],
			],
			'selectors_dictionary' => [
				'both' => '--tk-bc-home-icon: inline-flex; --tk-bc-home-label-pos: static; --tk-bc-home-label-size: auto; --tk-bc-home-label-clip: auto;',
				'icon' => '--tk-bc-home-icon: inline-flex; --tk-bc-home-label-pos: absolute; --tk-bc-home-label-size: 1px; --tk-bc-home-label-clip: inset(50%);',
				'text' => '--tk-bc-home-icon: none; --tk-bc-home-label-pos: static; --tk-bc-home-label-size: auto; --tk-bc-home-label-clip: auto;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-bc' => '{{VALUE}}' ],
			'condition'            => [ 'show_home' => 'yes', 'home_icon_type!' => 'none' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- قوانین سلسله‌مراتب ---------------- */

	private function register_rules_section(): void {
		$this->start_controls_section( 'section_rules', [
			'label'     => esc_html__( 'قوانین سلسله‌مراتب', 'tekto-core' ),
			'condition' => [ 'source' => 'auto' ],
		] );

		$this->add_control( 'rules_intro', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'برای هر نوع صفحه مشخص کنید چه پله‌هایی بین «خانه» و صفحهٔ فعلی بیاید. نقشهٔ زیر هر بخش با تغییر گزینه‌ها به‌روز می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		/* --- محصولات --- */
		$this->add_control( 'heading_rules_products', [
			'label'     => esc_html__( 'محصولات و دسته‌های محصول', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'shop_step', [
			'label'   => esc_html__( 'پلهٔ «فروشگاه»', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'shop_text', [
			'label'       => esc_html__( 'متن فروشگاه', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی = عنوان برگهٔ فروشگاه', 'tekto-core' ),
			'condition'   => [ 'shop_step' => 'yes' ],
		] );

		$this->add_control( 'product_taxonomy', [
			'label'   => esc_html__( 'مسیر محصول از', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'product_cat',
			'options' => [
				'product_cat'   => esc_html__( 'دسته‌بندی محصول', 'tekto-core' ),
				'product_brand' => esc_html__( 'برند', 'tekto-core' ),
				'product_tag'   => esc_html__( 'برچسب محصول', 'tekto-core' ),
				'none'          => esc_html__( 'هیچ (مستقیم محصول)', 'tekto-core' ),
			],
		] );

		$this->add_map( 'products', [
			'base'  => [ 'خانه' ],
			'step'  => [ 'shop_step', 'فروشگاه' ],
			'tax'   => 'product_taxonomy',
			'terms' => [ 'دستهٔ والد', 'دسته' ],
			'last'  => 'محصول',
		] );

		/* --- دسته (مشترک) --- */
		$this->add_control( 'heading_rules_terms', [
			'label'     => esc_html__( 'انتخاب دسته', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'term_choice', [
			'label'       => esc_html__( 'اگر چند دسته داشت', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'primary',
			'options'     => [
				'primary' => esc_html__( 'دستهٔ اصلی سئو', 'tekto-core' ),
				'deepest' => esc_html__( 'عمیق‌ترین دسته', 'tekto-core' ),
				'first'   => esc_html__( 'اولین دسته', 'tekto-core' ),
			],
			'description' => esc_html__( 'دستهٔ اصلی = همان که در Yoast یا Rank Math «اصلی» زده‌اید؛ اگر نبود عمیق‌ترین دسته. برای محصول، نوشته و پست‌تایپ‌ها.', 'tekto-core' ),
		] );

		$this->add_control( 'term_ancestors', [
			'label'       => esc_html__( 'همهٔ والدهای دسته', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'خاموش = فقط خودِ دسته، بدون دسته‌های بالاتر.', 'tekto-core' ),
		] );

		/* --- نوشته‌ها --- */
		$this->add_control( 'heading_rules_posts', [
			'label'     => esc_html__( 'نوشته‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'blog_step', [
			'label'       => esc_html__( 'پلهٔ «وبلاگ»', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'برای نوشته‌ها و دسته‌های نوشته: خانه › وبلاگ › دسته › نوشته.', 'tekto-core' ),
		] );

		$this->add_control( 'blog_text', [
			'label'       => esc_html__( 'متن «وبلاگ»', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی = عنوان برگهٔ نوشته‌ها یا «وبلاگ»', 'tekto-core' ),
			'condition'   => [ 'blog_step' => 'yes' ],
		] );

		$this->add_control( 'blog_link', [
			'label'       => esc_html__( 'لینک «وبلاگ»', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => esc_html__( 'https://…/blog/', 'tekto-core' ),
			'options'     => false,
			'dynamic'     => [ 'active' => true ],
			'description' => esc_html__( 'خالی = «برگهٔ نوشته‌ها» از تنظیمات › خواندن. اگر صفحهٔ وبلاگ را با المنتور ساخته‌اید و آنجا تنظیم نشده، لینکش را اینجا بدهید.', 'tekto-core' ),
			'condition'   => [ 'blog_step' => 'yes' ],
		] );

		$this->add_control( 'post_taxonomy', [
			'label'   => esc_html__( 'مسیر نوشته از', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'category',
			'options' => [
				'category' => esc_html__( 'دسته‌بندی', 'tekto-core' ),
				'post_tag' => esc_html__( 'برچسب', 'tekto-core' ),
				'none'     => esc_html__( 'هیچ (مستقیم نوشته)', 'tekto-core' ),
			],
		] );

		$this->add_map( 'posts', [
			'base'  => [ 'خانه' ],
			'step'  => [ 'blog_step', 'وبلاگ' ],
			'tax'   => 'post_taxonomy',
			'terms' => [ 'دستهٔ والد', 'دسته' ],
			'last'  => 'نوشته',
		] );

		/* --- برگه‌ها --- */
		$this->add_control( 'heading_rules_pages', [
			'label'     => esc_html__( 'برگه‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'page_ancestors', [
			'label'   => esc_html__( 'برگه‌های والد', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		foreach ( [ 'yes' => 'خانه › برگهٔ والد › برگه', '' => 'خانه › برگه' ] as $value => $map ) {
			$this->add_control( 'map_pages' . ( 'yes' === $value ? '_on' : '_off' ), [
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => self::map_html( $map ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => [ 'page_ancestors' => $value ],
			] );
		}

		/* --- پست‌تایپ‌های دیگر --- */
		$this->add_control( 'heading_rules_cpt', [
			'label'     => esc_html__( 'پست‌تایپ‌های دیگر (جت‌انجین و…)', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'cpt_archive', [
			'label'       => esc_html__( 'پلهٔ آرشیو پست‌تایپ', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'فقط اگر پست‌تایپ آرشیو داشته باشد.', 'tekto-core' ),
		] );

		$this->add_control( 'cpt_taxonomy', [
			'label'       => esc_html__( 'دسته', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'description' => esc_html__( 'خودکار = اولین طبقه‌بندی سلسله‌مراتبیِ آن پست‌تایپ.', 'tekto-core' ),
			'options' => [
				'auto' => esc_html__( 'خودکار', 'tekto-core' ),
				'none' => esc_html__( 'بدون دسته', 'tekto-core' ),
			],
		] );

		/* --- صفحه‌بندی --- */
		$this->add_control( 'show_paged', [
			'label'       => esc_html__( 'پلهٔ «صفحهٔ ۲، ۳…»', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => esc_html__( 'در آرشیوهای صفحه‌بندی‌شده، آرشیو لینک‌دار می‌شود و شمارهٔ صفحه آخر می‌آید.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/**
	 * نقشهٔ زندهٔ مسیر: برای هر ترکیب گزینه‌ها یک RAW_HTML با شرط.
	 *
	 * @param array{base:string[],step:array{0:string,1:string},tax:string,terms:string[],last:string} $m
	 */
	private function add_map( string $id, array $m ): void {
		[ $step_key, $step_label ] = $m['step'];

		foreach ( [ 'yes', '' ] as $step ) {
			foreach ( [ 'all', 'one', 'none' ] as $terms ) {
				$parts = $m['base'];
				if ( 'yes' === $step ) {
					$parts[] = $step_label;
				}
				if ( 'all' === $terms ) {
					$parts = array_merge( $parts, $m['terms'] );
				} elseif ( 'one' === $terms ) {
					$parts[] = end( $m['terms'] );
				}
				$parts[] = $m['last'];

				$condition = [ $step_key => $step ];
				if ( 'none' === $terms ) {
					$condition[ $m['tax'] ] = 'none';
				} else {
					$condition[ $m['tax'] . '!' ] = 'none';
					$condition['term_ancestors']  = 'all' === $terms ? 'yes' : '';
				}

				$this->add_control( 'map_' . $id . '_' . ( 'yes' === $step ? 'step' : 'nostep' ) . '_' . $terms, [
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => self::map_html( implode( ' › ', $parts ) ),
					'content_classes' => 'elementor-descriptor',
					'condition'       => $condition,
				] );
			}
		}
	}

	private static function map_html( string $map ): string {
		return '<div style="padding:6px 8px;border-radius:4px;background:rgba(127,127,127,.12);font-size:11px;line-height:1.7">'
			. esc_html__( 'نقشه:', 'tekto-core' ) . ' <b>' . esc_html( $map ) . '</b></div>';
	}

	/* ---------------- آیتم‌های سفارشی ---------------- */

	private function register_extra_section(): void {
		$this->start_controls_section( 'section_extra', [
			'label'     => esc_html__( 'آیتم‌های سفارشی', 'tekto-core' ),
			'condition' => [ 'source' => 'auto' ],
		] );

		$this->add_control( 'extra_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'پله‌های ثابتی که به مسیر خودکار اضافه می‌شوند؛ مثلاً «مجله» بعد از خانه فقط در نوشته‌ها، یا «پیشنهادها» قبل از صفحهٔ فعلی.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'text', [
			'label'   => esc_html__( 'متن', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'آیتم', 'tekto-core' ),
			'dynamic' => [ 'active' => true ],
		] );

		$repeater->add_control( 'link', [
			'label'   => esc_html__( 'لینک', 'tekto-core' ),
			'type'    => Controls_Manager::URL,
			'dynamic' => [ 'active' => true ],
			'options' => false,
		] );

		$repeater->add_control( 'position', [
			'label'   => esc_html__( 'جای آیتم', 'tekto-core' ),
			'type'    => Controls_Manager::CHOOSE,
			'default' => 'after_home',
			'toggle'  => false,
			'options' => [
				'after_home'     => [ 'title' => esc_html__( 'بعد از خانه', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'before_current' => [ 'title' => esc_html__( 'قبل از صفحهٔ فعلی', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
		] );

		$repeater->add_control( 'context', [
			'label'   => esc_html__( 'فقط در', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'all',
			'options' => [
				'all'      => esc_html__( 'همهٔ صفحه‌ها', 'tekto-core' ),
				'products' => esc_html__( 'محصولات، فروشگاه و دسته‌های محصول', 'tekto-core' ),
				'posts'    => esc_html__( 'نوشته‌ها و دسته‌های نوشته', 'tekto-core' ),
				'pages'    => esc_html__( 'برگه‌ها', 'tekto-core' ),
				'archives' => esc_html__( 'آرشیوها', 'tekto-core' ),
			],
		] );

		$this->add_control( 'extra_items', [
			'type'          => Controls_Manager::REPEATER,
			'fields'        => $repeater->get_controls(),
			'default'       => [],
			'title_field'   => '{{{ text }}}',
			'prevent_empty' => false,
		] );

		$this->end_controls_section();
	}

	/* ---------------- مسیر دستی ---------------- */

	private function register_manual_section(): void {
		$this->start_controls_section( 'section_manual', [
			'label'     => esc_html__( 'مسیر دستی', 'tekto-core' ),
			'condition' => [ 'source' => 'manual' ],
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'text', [
			'label'   => esc_html__( 'متن', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'آیتم', 'tekto-core' ),
			'dynamic' => [ 'active' => true ],
		] );

		$repeater->add_control( 'link', [
			'label'   => esc_html__( 'لینک', 'tekto-core' ),
			'type'    => Controls_Manager::URL,
			'dynamic' => [ 'active' => true ],
			'options' => false,
		] );

		$this->add_control( 'manual_items', [
			'label'       => esc_html__( 'آیتم‌ها (بعد از خانه، به ترتیب)', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => [
				[ 'text' => esc_html__( 'ابزار اندازه گیری', 'tekto-core' ) ],
			],
			'title_field' => '{{{ text }}}',
		] );

		$this->end_controls_section();
	}

	/* ---------------- صفحهٔ فعلی ---------------- */

	private function register_current_section(): void {
		$this->start_controls_section( 'section_current', [
			'label' => esc_html__( 'صفحهٔ فعلی (آخرین آیتم)', 'tekto-core' ),
		] );

		$this->add_control( 'show_current', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'current_text', [
			'label'       => esc_html__( 'متن جایگزین', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => esc_html__( 'خالی = عنوان صفحه', 'tekto-core' ),
			'condition'   => [ 'show_current' => 'yes' ],
		] );

		$this->add_control( 'link_current', [
			'label'       => esc_html__( 'لینک داشته باشد', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'معمولاً خاموش؛ لینک به همین صفحه کاربرد ندارد.', 'tekto-core' ),
			'condition'   => [ 'show_current' => 'yes', 'source' => 'auto' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- نمایش در دستگاه‌ها ---------------- */

	private function register_display_section(): void {
		$this->start_controls_section( 'section_display', [
			'label' => esc_html__( 'نمایش در دستگاه‌ها', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'display_mode', [
			'label'          => esc_html__( 'وقتی جا کم است', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'wrap',
			'mobile_default' => 'scroll',
			'options'        => [
				'wrap'   => esc_html__( 'شکستن به خط بعد', 'tekto-core' ),
				'scroll' => esc_html__( 'یک خط با اسکرول افقی', 'tekto-core' ),
				'line'   => esc_html__( 'یک خط، کوتاه شدن عنوان‌ها با «…»', 'tekto-core' ),
				'parent' => esc_html__( 'فقط «بازگشت به والد»', 'tekto-core' ),
			],
			'description'    => esc_html__( 'اسکرول: صفحهٔ فعلی همیشه دیده می‌شود و لبه‌ها محو می‌شوند. یک خط: اول پله‌های قبلی کوتاه می‌شوند، بعد صفحهٔ فعلی. «بازگشت به والد»: فقط یک لینک ‹ به پلهٔ قبل؛ مناسب موبایل.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'max_items', [
			'label'       => esc_html__( 'جمع کردن آیتم‌های میانی', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 2,
			'max'         => 20,
			'placeholder' => esc_html__( 'همه', 'tekto-core' ),
			'description' => esc_html__( 'بیشترین تعداد آیتم قابل‌مشاهده؛ بقیهٔ آیتم‌های وسط به «…» تبدیل می‌شوند و با کلیک باز می‌شوند. خالی = همه.', 'tekto-core' ),
		] );

		$this->add_control( 'hide_on_front', [
			'label'     => esc_html__( 'پنهان در صفحهٔ اصلی', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'separator' => 'before',
		] );

		$this->end_controls_section();
	}

	/* ---------------- جداکننده ---------------- */

	private function register_separator_section(): void {
		$this->start_controls_section( 'section_separator', [
			'label' => esc_html__( 'جداکننده', 'tekto-core' ),
		] );

		$this->add_control( 'sep_type', [
			'label'   => esc_html__( 'نوع', 'tekto-core' ),
			'type'    => Controls_Manager::CHOOSE,
			'default' => 'line',
			'toggle'  => false,
			'options' => [
				'line' => [ 'title' => esc_html__( 'خط (طرح تکتو)', 'tekto-core' ), 'icon' => 'eicon-divider' ],
				'icon' => [ 'title' => esc_html__( 'آیکون', 'tekto-core' ), 'icon' => 'eicon-chevron-left' ],
				'text' => [ 'title' => esc_html__( 'متن', 'tekto-core' ), 'icon' => 'eicon-t-letter' ],
			],
		] );

		$this->add_control( 'sep_icon_type', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'options'   => [
				'design' => esc_html__( 'فلش (طرح تکتو)', 'tekto-core' ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
			'condition' => [ 'sep_type' => 'icon' ],
		] );

		$this->add_control( 'sep_icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => [ 'sep_type' => 'icon', 'sep_icon_type' => 'custom' ],
		] );

		$this->add_control( 'sep_text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => '/',
			'condition' => [ 'sep_type' => 'text' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- برچسب‌ها و سئو ---------------- */

	private function register_labels_section(): void {
		$this->start_controls_section( 'section_labels', [
			'label' => esc_html__( 'برچسب‌ها و سئو', 'tekto-core' ),
		] );

		$labels = [
			'label_search' => [ esc_html__( 'جست‌وجو', 'tekto-core' ), 'نتایج جست‌وجو برای «%s»' ],
			'label_404'    => [ esc_html__( 'صفحهٔ ۴۰۴', 'tekto-core' ), 'صفحه پیدا نشد' ],
			'label_author' => [ esc_html__( 'نویسنده', 'tekto-core' ), 'نوشته‌های %s' ],
			'label_paged'  => [ esc_html__( 'صفحه‌بندی', 'tekto-core' ), 'صفحهٔ %s' ],
		];

		foreach ( $labels as $key => [ $label, $placeholder ] ) {
			$this->add_control( $key, [
				'label'       => $label,
				'type'        => Controls_Manager::TEXT,
				'placeholder' => $placeholder,
				'condition'   => [ 'source' => 'auto' ],
			] );
		}

		$this->add_control( 'labels_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( '%s جای عبارت جست‌وجو، نام نویسنده یا شمارهٔ صفحه است.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => 'auto' ],
		] );

		$this->add_control( 'schema', [
			'label'       => esc_html__( 'اسکیمای BreadcrumbList', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'separator'   => 'before',
			'options'     => [
				'auto'      => esc_html__( 'خودکار (اگر افزونهٔ سئو نمی‌سازد)', 'tekto-core' ),
				'jsonld'    => 'JSON-LD',
				'microdata' => 'Microdata',
				'none'      => esc_html__( 'خاموش', 'tekto-core' ),
			],
			'description' => esc_html__( 'Yoast، Rank Math و SEOPress خودشان BreadcrumbList می‌سازند؛ «خودکار» با آن‌ها چیزی اضافه نمی‌کند تا اسکیمای تکراری ساخته نشود.', 'tekto-core' ),
		] );

		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'برچسب دسترس‌پذیری', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مسیر صفحه', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}
}
