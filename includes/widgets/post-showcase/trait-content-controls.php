<?php
namespace Tekto_Core\Widgets\Post_Showcase;

use Elementor\Controls_Manager;
use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: قالب کارت‌ها ← مقالات ← نمایش در دستگاه‌ها ← رفتار.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_cards_section();
		$this->register_query_section();
		$this->register_display_section();
		$this->register_behaviour_section();
	}

	/* ---------------- قالب کارت‌ها ---------------- */

	private function register_cards_section(): void {
		$this->start_controls_section( 'section_cards', [
			'label' => esc_html__( 'قالب کارت‌ها', 'tekto-core' ),
		] );

		$options = Jet_Engine::listing_options( 'post' );

		$this->add_control( 'listing_id', [
			'label'       => esc_html__( 'کارت معمولی', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'multiple'    => false,
			'options'     => $options,
			'description' => esc_html__( 'تصویر بالا و متن پایین؛ کارت‌های کناری در حالت «ویژه وسط».', 'tekto-core' ),
		] );

		$this->add_control( 'featured_listing_id', [
			'label'       => esc_html__( 'کارت ویژه', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'multiple'    => false,
			'options'     => $options,
			'description' => esc_html__( 'تصویر بزرگ با باکس متن روی آن؛ کارت وسط دسکتاپ و کارت‌های اسلایدر موبایل.', 'tekto-core' ),
		] );

		$this->add_control( 'cards_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'هر دو را در جت‌انجین ← Listings با منبع «Posts» بسازید (دسته، نویسنده، زمان مطالعه، تاریخ و دکمه داخل همین قالب‌ها). با یک قالب هم کار می‌کند: همان برای همه استفاده می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->end_controls_section();
	}

	/* ---------------- مقالات ---------------- */

	private function register_query_section(): void {
		$this->start_controls_section( 'section_query', [
			'label' => esc_html__( 'مقالات', 'tekto-core' ),
		] );

		$this->add_control( 'source', [
			'label'   => esc_html__( 'کدام مقاله‌ها', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'latest',
			'options' => [
				'latest'  => esc_html__( 'جدیدترین‌ها', 'tekto-core' ),
				'terms'   => esc_html__( 'از دسته‌ها / برچسب‌های مشخص', 'tekto-core' ),
				'manual'  => esc_html__( 'انتخاب دستی', 'tekto-core' ),
				'related' => esc_html__( 'مرتبط با نوشتهٔ فعلی (هم‌دسته)', 'tekto-core' ),
			],
		] );

		$this->add_control( 'post_type', [
			'label'     => esc_html__( 'نوع محتوا', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'post',
			'options'   => self::post_type_options(),
			'condition' => [ 'source' => [ 'latest', 'terms' ] ],
		] );

		$this->add_control( 'categories', [
			'label'       => esc_html__( 'دسته‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'multiple'    => true,
			'options'     => Terms::hierarchical_options( 'category' ),
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید؛ هر تعداد دسته.', 'tekto-core' ),
			'condition'   => [ 'source' => 'terms' ],
		] );

		$this->add_control( 'include_children', [
			'label'     => esc_html__( 'زیردسته‌ها هم', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'source' => 'terms' ],
		] );

		$this->add_control( 'tags', [
			'label'       => esc_html__( 'برچسب‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'multiple'    => true,
			'options'     => Terms::hierarchical_options( 'post_tag' ),
			'description' => esc_html__( 'با دسته‌ها هم‌زمان: مقاله‌هایی که هر دو را دارند.', 'tekto-core' ),
			'condition'   => [ 'source' => 'terms' ],
		] );

		$this->add_control( 'manual_ids', [
			'label'       => esc_html__( 'مقاله‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'multiple'    => true,
			'options'     => self::recent_post_options(),
			'description' => esc_html__( 'به همین ترتیب نمایش داده می‌شوند. ۲۰۰ مقالهٔ آخر برای جست‌وجو.', 'tekto-core' ),
			'condition'   => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'related_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'برای قالب نوشتهٔ تکی: مقاله‌های هم‌دستهٔ همان نوشته. اگر دسته نداشت، جدیدترین‌ها.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'source' => 'related' ],
		] );

		$this->add_responsive_control( 'items_count', [
			'label'          => esc_html__( 'تعداد مقاله', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => Config::MAX_ITEMS,
			'default'        => 3,
			'mobile_default' => 6,
			'separator'      => 'before',
			'description'    => esc_html__( 'برای هر دستگاه جدا (طرح: دسکتاپ ۳، موبایل ۶). یک کوئری با بیشترین عدد زده می‌شود و هر دستگاه فقط به تعداد خودش نشان می‌دهد. در انتخاب دستی، حداکثر از اول فهرست.', 'tekto-core' ),
		] );

		$this->add_control( 'offset', [
			'label'       => esc_html__( 'رد کردن چند مقالهٔ اول', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'description' => esc_html__( 'مثلاً وقتی جدیدترین مقاله جای دیگری از صفحه است.', 'tekto-core' ),
			'condition'   => [ 'source!' => 'manual' ],
		] );

		$this->add_control( 'orderby', [
			'label'     => esc_html__( 'مرتب‌سازی', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'date',
			'options'   => [
				'date'          => esc_html__( 'تاریخ انتشار', 'tekto-core' ),
				'modified'      => esc_html__( 'آخرین به‌روزرسانی', 'tekto-core' ),
				'comment_count' => esc_html__( 'بیشترین دیدگاه', 'tekto-core' ),
				'title'         => esc_html__( 'عنوان', 'tekto-core' ),
				'menu_order'    => esc_html__( 'ترتیب دستی', 'tekto-core' ),
				'rand'          => esc_html__( 'تصادفی', 'tekto-core' ),
			],
			'condition' => [ 'source!' => 'manual' ],
		] );

		$this->add_control( 'order', [
			'label'     => esc_html__( 'جهت', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'DESC',
			'options'   => [
				'DESC' => esc_html__( 'نزولی (جدید به قدیم)', 'tekto-core' ),
				'ASC'  => esc_html__( 'صعودی', 'tekto-core' ),
			],
			'condition' => [ 'source!' => 'manual', 'orderby!' => 'rand' ],
		] );

		$this->add_control( 'exclude_current', [
			'label'     => esc_html__( 'بدون نوشتهٔ فعلی', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		$this->add_control( 'ignore_sticky', [
			'label'       => esc_html__( 'نادیده گرفتن نوشته‌های سنجاق‌شده', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'خاموش = نوشته‌های سنجاق‌شده اول می‌آیند.', 'tekto-core' ),
			'condition'   => [ 'source!' => 'manual' ],
		] );

		$this->add_control( 'empty_text', [
			'label'       => esc_html__( 'متن نبودن مقاله', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مقاله‌ای پیدا نشد.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/* ---------------- نمایش در دستگاه‌ها ---------------- */

	private function register_display_section(): void {
		$this->start_controls_section( 'section_display', [
			'label' => esc_html__( 'نمایش در دستگاه‌ها', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'display_mode', [
			'label'          => esc_html__( 'حالت', 'tekto-core' ),
			'type'           => Controls_Manager::CHOOSE,
			'default'        => 'spotlight',
			'mobile_default' => 'slider',
			'toggle'         => false,
			'options'        => [
				'spotlight' => [ 'title' => esc_html__( 'کارت ویژه وسط', 'tekto-core' ), 'icon' => 'eicon-slider-3d' ],
				'slider'    => [ 'title' => esc_html__( 'اسلایدر یک‌شکل', 'tekto-core' ), 'icon' => 'eicon-slider-push' ],
			],
			'description'    => esc_html__( 'ویژه وسط: سه کارت ثابت، وسطی کارت ویژه و پهن‌تر، کناری‌ها کارت معمولی (طرح دسکتاپ). اسلایدر: کارت‌ها با کشیدن و نقطه‌ها جابه‌جا می‌شوند (طرح موبایل).', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'center_width', [
			'label'       => esc_html__( 'عرض کارت وسط (٪)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 30,
			'max'         => 90,
			'step'        => 1,
			'placeholder' => '49',
			'description' => esc_html__( 'بقیهٔ عرض بین دو کارت کناری تقسیم می‌شود.', 'tekto-core' ),
			'condition'   => [ 'display_mode' => 'spotlight' ],
		] );

		$this->add_responsive_control( 'slider_card', [
			'label'          => esc_html__( 'قالب کارت اسلایدر', 'tekto-core' ),
			'type'           => Controls_Manager::CHOOSE,
			'default'        => 'featured',
			'toggle'         => false,
			'options'        => [
				'normal'   => [ 'title' => esc_html__( 'کارت معمولی', 'tekto-core' ), 'icon' => 'eicon-image-box' ],
				'featured' => [ 'title' => esc_html__( 'کارت ویژه', 'tekto-core' ), 'icon' => 'eicon-call-to-action' ],
			],
		] );

		$this->add_responsive_control( 'per_view', [
			'label'          => esc_html__( 'تعداد کارت در دید', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 6,
			'step'           => 0.05,
			'default'        => 3,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'description'    => esc_html__( 'اعشار مجاز: ۱٫۱۵ یعنی کمی از کارت بعدی پیدا باشد. در حالت اسلایدر.', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'gap', [
			'label'          => esc_html__( 'فاصلهٔ کارت‌ها (px)', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 0,
			'max'            => 120,
			'placeholder'    => '36',
			'mobile_default' => 16,
		] );

		$this->add_responsive_control( 'show_dots', [
			'label'                => esc_html__( 'نقطه‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'separator'            => 'before',
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [ 'show' => '--tk-ps-dots: flex;', 'hide' => '--tk-ps-dots: none;' ],
			'selectors'            => [ '{{WRAPPER}} .tk-ps' => '{{VALUE}}' ],
			'description'          => esc_html__( 'پیش‌فرض: دسکتاپ پنهان، موبایل نمایش (طبق طرح).', 'tekto-core' ),
		] );

		$this->add_responsive_control( 'show_arrows', [
			'label'                => esc_html__( 'فلش‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [ 'show' => '--tk-ps-arrows: inline-flex;', 'hide' => '--tk-ps-arrows: none;' ],
			'selectors'            => [ '{{WRAPPER}} .tk-ps' => '{{VALUE}}' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- رفتار ---------------- */

	private function register_behaviour_section(): void {
		$this->start_controls_section( 'section_behaviour', [
			'label' => esc_html__( 'رفتار اسلایدر', 'tekto-core' ),
		] );

		$this->add_control( 'spotlight_rotate', [
			'label'       => esc_html__( 'چرخش در حالت «ویژه وسط»', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => '',
			'description' => esc_html__( 'خاموش (طرح): سه کارت ثابت و کلیک روی هر کارت مقاله را باز می‌کند. روشن: با کلیک روی کارت کناری، کشیدن یا فلش، کارت دیگری وسط می‌آید (برای بیش از ۳ مقاله).', 'tekto-core' ),
		] );

		$this->add_control( 'start', [
			'label'       => esc_html__( 'شروع از', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'second',
			'toggle'      => false,
			'options'     => [
				'first'  => [ 'title' => esc_html__( 'اولین مقاله', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'second' => [ 'title' => esc_html__( 'دومین مقاله', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
			],
			'description' => esc_html__( '«دومین»: در حالت ویژه وسط دو طرف کارت دارد (طبق طرح)؛ اسلایدر همیشه از اول شروع می‌کند.', 'tekto-core' ),
		] );

		$this->add_control( 'side_click', [
			'label'     => esc_html__( 'کلیک روی کارت کناری', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'activate',
			'condition' => [ 'spotlight_rotate' => 'yes' ],
			'options' => [
				'activate' => esc_html__( 'آوردن به وسط', 'tekto-core' ),
				'link'     => esc_html__( 'باز کردن مقاله', 'tekto-core' ),
			],
		] );

		$this->add_control( 'drag', [
			'label'   => esc_html__( 'کشیدن با انگشت / ماوس', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'loop', [
			'label'       => esc_html__( 'برگشت به اول', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'بعد از آخرین مقاله، اولی.', 'tekto-core' ),
		] );

		$this->add_control( 'autoplay', [
			'label'       => esc_html__( 'پخش خودکار (ثانیه)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 30,
			'step'        => 0.5,
			'placeholder' => '0',
			'description' => esc_html__( 'خالی یا صفر = خاموش. برای کسانی که «کاهش حرکت» را روشن کرده‌اند اجرا نمی‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'pause_on_hover', [
			'label'     => esc_html__( 'توقف هنگام هاور', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'autoplay!' => [ '', '0', 0 ] ],
		] );

		$this->add_control( 'speed', [
			'label'       => esc_html__( 'سرعت حرکت (میلی‌ثانیه)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 2000,
			'step'        => 50,
			'placeholder' => '500',
		] );

		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'برچسب دسترس‌پذیری', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مقالات', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	/** @return array<string,string> */
	private static function post_type_options(): array {
		$out = [ 'post' => esc_html__( 'نوشته‌ها', 'tekto-core' ) ];
		if ( ! function_exists( 'get_post_types' ) ) {
			return $out;
		}
		foreach ( (array) get_post_types( [ 'public' => true ], 'objects' ) as $name => $type ) {
			if ( in_array( $name, [ 'attachment', 'elementor_library', 'jet-engine', 'e-landing-page' ], true ) || isset( $out[ $name ] ) ) {
				continue;
			}
			$out[ $name ] = esc_html( isset( $type->labels->name ) ? (string) $type->labels->name : (string) $name );
		}

		return $out;
	}

	/** @return array<int,string> */
	private static function recent_post_options(): array {
		$posts = get_posts( [ 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 200, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true ] );
		$out   = [];
		foreach ( (array) $posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$out[ $post->ID ] = '' !== $post->post_title ? $post->post_title : '#' . $post->ID;
			}
		}

		return $out;
	}
}
