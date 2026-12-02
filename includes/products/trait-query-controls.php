<?php
namespace Tekto_Core\Products;

use Elementor\Controls_Manager;
use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های مشترک «قالب کارت»، «محصولات» و «همگام‌سازی» برای ویجت‌های
 * کارت محصول (اسلایدر، لیست). نام کنترل‌ها بین ویجت‌ها یکی است.
 */
trait Query_Controls {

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

	/** @param bool $with_count false = تعداد را خودِ ویجت (مثلاً برای هر دستگاه) دارد */
	private function register_items_section( bool $with_count = true ): void {
		$this->start_controls_section( 'section_items', [
			'label' => esc_html__( 'محصولات', 'tekto-core' ),
		] );

if ( $with_count ) {
					$this->add_control( 'posts_per_page', [
				'label'   => esc_html__( 'تعداد', 'tekto-core' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => Query_Options::MAX_ITEMS,
				'default' => 8,
			] );
		}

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

		$this->add_control( 'cat_scope', [
			'label'       => esc_html__( 'محصولات از', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'custom',
			'options'     => [
				'custom'  => esc_html__( 'دسته‌های انتخابی (یا همه)', 'tekto-core' ),
				'current' => esc_html__( 'دستهٔ محصول فعلی (صفحهٔ محصول)', 'tekto-core' ),
			],
			'separator'   => 'before',
			'description' => esc_html__( 'دستهٔ محصول فعلی: در صفحهٔ محصول، محصولات هم‌دسته با همان محصول (خودش نمایش داده نمی‌شود).', 'tekto-core' ),
		] );

		$this->add_control( 'current_terms', [
			'label'     => esc_html__( 'کدام دسته', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'deepest',
			'options'   => [
				'deepest' => esc_html__( 'دقیق‌ترین دستهٔ محصول (مرتبط‌ترین)', 'tekto-core' ),
				'parent'  => esc_html__( 'یک دسته بالاتر (گسترده‌تر)', 'tekto-core' ),
				'all'     => esc_html__( 'همهٔ دسته‌های محصول', 'tekto-core' ),
			],
			'condition' => [ 'cat_scope' => 'current' ],
		] );

		$this->add_control( 'categories', [
			'label'       => esc_html__( 'دسته‌بندی‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::hierarchical_options( 'product_cat' ),
			'condition'   => [ 'cat_scope' => 'custom' ],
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
