<?php
namespace Tekto_Core\Widgets\Blog_Header;

use Elementor\Controls_Manager;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: عنوان (مشترک سربرگ‌ها) ← تب‌های دسته ← اتصال به Loop Grid.
 */
trait Blog_Controls {

	private function register_content_controls(): void {
		$this->register_heading_section( [
			'title'       => __( 'آخرین مقالات تکتو', 'tekto-core' ),
			'description' => __( 'محصولاتی که این روزها بیشتر از همه انتخاب شده‌اند', 'tekto-core' ),
			'icon_label'  => __( 'طومار (طرح تکتو)', 'tekto-core' ),
		] );
		$this->register_link_section( [ 'show' => '' ] );
		$this->register_blog_tabs_section();
		$this->register_loop_section();
	}

	private function register_blog_tabs_section(): void {
		$this->start_controls_section( 'section_tabs', [
			'label' => esc_html__( 'تب‌های دسته‌بندی', 'tekto-core' ),
		] );

		$this->add_control( 'show_tabs', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'source', [
			'label'     => esc_html__( 'کدام دسته‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'auto',
			'toggle'    => false,
			'options'   => [
				'auto'   => [ 'title' => esc_html__( 'همهٔ دسته‌ها (خودکار)', 'tekto-core' ), 'icon' => 'eicon-sitemap' ],
				'manual' => [ 'title' => esc_html__( 'انتخاب دستی', 'tekto-core' ), 'icon' => 'eicon-check-circle-o' ],
			],
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'taxonomy', [
			'label'     => esc_html__( 'طبقه‌بندی', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'category',
			'options'   => [
				'category' => esc_html__( 'دسته‌بندی نوشته‌ها', 'tekto-core' ),
				'post_tag' => esc_html__( 'برچسب نوشته‌ها', 'tekto-core' ),
			],
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'exclude', [
			'label'       => esc_html__( 'به‌جز این دسته‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::hierarchical_options( 'category' ),
			'description' => esc_html__( 'دسته‌های جدید خودکار اضافه می‌شوند؛ این‌ها هرگز تب نمی‌شوند.', 'tekto-core' ),
			'condition'   => [ 'show_tabs' => 'yes', 'source' => 'auto', 'taxonomy' => 'category' ],
		] );

		$this->add_control( 'only_top', [
			'label'     => esc_html__( 'فقط دسته‌های اصلی (بدون زیردسته)', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'show_tabs' => 'yes', 'source' => 'auto' ],
		] );

		$this->add_control( 'categories', [
			'label'       => esc_html__( 'دسته‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::hierarchical_options( 'category' ),
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید.', 'tekto-core' ),
			'condition'   => [ 'show_tabs' => 'yes', 'source' => 'manual', 'taxonomy' => 'category' ],
		] );

		$this->add_control( 'tags', [
			'label'       => esc_html__( 'برچسب‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::hierarchical_options( 'post_tag' ),
			'condition'   => [ 'show_tabs' => 'yes', 'source' => 'manual', 'taxonomy' => 'post_tag' ],
		] );

		$this->add_control( 'hide_empty', [
			'label'     => esc_html__( 'پنهان کردن دسته‌های خالی', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'tabs_order', [
			'label'     => esc_html__( 'ترتیب', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'tree',
			'options'   => [
				'tree'      => esc_html__( 'مثل درخت دسته‌ها', 'tekto-core' ),
				'name'      => esc_html__( 'الفبایی', 'tekto-core' ),
				'count'     => esc_html__( 'بیشترین نوشته', 'tekto-core' ),
				'selection' => esc_html__( 'به ترتیب انتخاب (دستی)', 'tekto-core' ),
			],
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'limit', [
			'label'       => esc_html__( 'حداکثر تعداد تب', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 50,
			'placeholder' => esc_html__( 'همه', 'tekto-core' ),
			'condition'   => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'show_count', [
			'label'     => esc_html__( 'تعداد نوشته کنار نام', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'show_all', [
			'label'     => esc_html__( 'تب «همه»', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'all_text', [
			'label'     => esc_html__( 'متن تب «همه»', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'همه دسته ها', 'tekto-core' ),
			'condition' => [ 'show_tabs' => 'yes', 'show_all' => 'yes' ],
		] );

		$this->add_responsive_control( 'tabs_overflow', [
			'label'                => esc_html__( 'تب‌های زیاد', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'scroll',
			'toggle'               => false,
			'options'              => [
				'scroll' => [ 'title' => esc_html__( 'اسکرول افقی', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'wrap'   => [ 'title' => esc_html__( 'چند ردیف', 'tekto-core' ), 'icon' => 'eicon-wrap' ],
			],
			'selectors_dictionary' => [
				'scroll' => 'flex-wrap: nowrap; overflow-x: auto; overflow-y: hidden;',
				'wrap'   => 'flex-wrap: wrap; overflow: visible;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-sh__tabs' => '{{VALUE}}' ],
			'condition'            => [ 'show_tabs' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	private function register_loop_section(): void {
		$this->start_controls_section( 'section_loop', [
			'label' => esc_html__( 'اتصال به Loop Grid', 'tekto-core' ),
		] );

		$this->add_control( 'query_id', [
			'label'       => esc_html__( 'Query ID', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => 'tekto_blog',
			'description' => esc_html__( 'در ویجت Loop Grid ← Query ← Query ID دقیقاً همین را بنویسید. برای چند بلاگ در یک صفحه، شناسه‌های جدا.', 'tekto-core' ),
		] );

		$this->add_control( 'loop_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'با کلیک روی تب فقط همان Loop Grid با نوشته‌های آن دسته دوباره بارگذاری می‌شود. Posts و Archive Posts المنتور پرو هم پشتیبانی می‌شوند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_control( 'target', [
			'label'       => esc_html__( 'کدام Loop Grid (اختیاری)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '#blog-grid',
			'description' => esc_html__( 'خالی = اولین Loop Grid بعد از همین سربرگ. اگر چند تا هست، یک CSS ID به Loop Grid بدهید (تب پیشرفته) و این‌جا با # بنویسید.', 'tekto-core' ),
		] );

		$this->add_control( 'update_url', [
			'label'       => esc_html__( 'به‌روز کردن نشانی صفحه', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'نشانی صفحه دستهٔ انتخاب‌شده را نگه می‌دارد؛ قابل اشتراک و با رفرش همان دسته باز می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'archive_heading', [
			'label'     => esc_html__( 'در صفحهٔ دسته‌بندی', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'archive_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'همین سربرگ و Loop Grid را در قالب آرشیو دسته‌ها هم بگذارید: Loop Grid فقط نوشته‌های همان دسته را نشان می‌دهد، تب همان دسته فعال است و کلیک روی تب‌ها (بدون ایجکس) به صفحهٔ دستهٔ دیگر می‌رود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_control( 'archive_all', [
			'label'       => esc_html__( 'نشانی تب «همه» در صفحهٔ دسته', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'options'     => false,
			'label_block' => true,
			'placeholder' => esc_html__( 'خالی = برگهٔ نوشته‌ها (تنظیمات خواندن)', 'tekto-core' ),
			'condition'   => [ 'show_tabs' => 'yes', 'show_all' => 'yes' ],
		] );

		$this->end_controls_section();
	}
}
