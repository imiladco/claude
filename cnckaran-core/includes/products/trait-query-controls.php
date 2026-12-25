<?php
namespace Cnckaran_Core\Products;

use Elementor\Controls_Manager;
use Cnckaran_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های مشترک «محصولات» و «همگام‌سازی» برای ویجت‌های کارت محصول.
 */
trait Query_Controls {

	private function register_items_section(): void {
		$this->start_controls_section( 'section_items', [
			'label' => esc_html__( 'محصولات', 'cnckaran-core' ),
		] );

		$this->add_control( 'posts_per_page', [
			'label'   => esc_html__( 'تعداد', 'cnckaran-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => Query_Options::MAX_ITEMS,
			'default' => 8,
		] );

		$this->add_control( 'orderby', [
			'label'   => esc_html__( 'مرتب‌سازی', 'cnckaran-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'date',
			'options' => [
				'date'       => esc_html__( 'جدیدترین', 'cnckaran-core' ),
				'popularity' => esc_html__( 'پرفروش‌ترین', 'cnckaran-core' ),
				'rating'     => esc_html__( 'بیشترین امتیاز', 'cnckaran-core' ),
				'price'      => esc_html__( 'ارزان‌ترین', 'cnckaran-core' ),
				'price-desc' => esc_html__( 'گران‌ترین', 'cnckaran-core' ),
				'title'      => esc_html__( 'نام', 'cnckaran-core' ),
				'menu_order' => esc_html__( 'ترتیب دستی ووکامرس', 'cnckaran-core' ),
				'rand'       => esc_html__( 'تصادفی', 'cnckaran-core' ),
			],
		] );

		$this->add_control( 'order', [
			'label'     => esc_html__( 'جهت', 'cnckaran-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'DESC',
			'options'   => [
				'DESC' => esc_html__( 'نزولی', 'cnckaran-core' ),
				'ASC'  => esc_html__( 'صعودی', 'cnckaran-core' ),
			],
			'condition' => [ 'orderby' => [ 'date', 'title', 'menu_order' ] ],
		] );

		$this->add_control( 'cat_scope', [
			'label'       => esc_html__( 'محصولات از', 'cnckaran-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'custom',
			'options'     => [
				'custom'  => esc_html__( 'دسته‌های انتخابی (یا همه)', 'cnckaran-core' ),
				'current' => esc_html__( 'دستهٔ محصول فعلی (صفحهٔ محصول)', 'cnckaran-core' ),
			],
			'separator'   => 'before',
			'description' => esc_html__( 'دستهٔ محصول فعلی: در صفحهٔ محصول، محصولات هم‌دسته با همان محصول (خودش نمایش داده نمی‌شود).', 'cnckaran-core' ),
		] );

		$this->add_control( 'current_terms', [
			'label'     => esc_html__( 'کدام دسته', 'cnckaran-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'deepest',
			'options'   => [
				'deepest' => esc_html__( 'دقیق‌ترین دستهٔ محصول (مرتبط‌ترین)', 'cnckaran-core' ),
				'parent'  => esc_html__( 'یک دسته بالاتر (گسترده‌تر)', 'cnckaran-core' ),
				'all'     => esc_html__( 'همهٔ دسته‌های محصول', 'cnckaran-core' ),
			],
			'condition' => [ 'cat_scope' => 'current' ],
		] );

		$this->add_control( 'categories', [
			'label'       => esc_html__( 'دسته‌بندی‌ها', 'cnckaran-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::editor_options( 'product_cat' ),
			'condition'   => [ 'cat_scope' => 'custom' ],
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید (نام والد هم پیدا می‌شود). هر تعداد دسته، اصلی یا زیرشاخه. خالی = همهٔ دسته‌ها.', 'cnckaran-core' ),
		] );

		$this->add_control( 'include_children', [
			'label'       => esc_html__( 'زیرشاخه‌ها هم', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'با انتخاب یک دستهٔ اصلی، محصولات زیرشاخه‌هایش هم نمایش داده شوند.', 'cnckaran-core' ),
		] );

		$this->add_control( 'product_terms', [
			'label'       => esc_html__( 'فقط با این ویژگی‌ها', 'cnckaran-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::product_term_options(),
			'description' => esc_html__( 'ویژگی، برچسب یا برند ووکامرس؛ مثلاً «وضعیت › استوک» برای قفسهٔ استوک وارداتی. خالی = بدون محدودیت.', 'cnckaran-core' ),
		] );

		$this->add_control( 'on_sale', [
			'label'       => esc_html__( 'فقط محصولات تخفیف‌دار', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'محصول متغیر وقتی یکی از گزینه‌هایش تخفیف داشته باشد هم نمایش داده می‌شود. با دسته‌بندی‌ها ترکیب می‌شود.', 'cnckaran-core' ),
		] );

		$this->add_control( 'hide_out_of_stock', [
			'label' => esc_html__( 'پنهان کردن ناموجودها', 'cnckaran-core' ),
			'type'  => Controls_Manager::SWITCHER,
		] );

		$this->end_controls_section();
	}

	private function register_empty_section(): void {
		$this->start_controls_section( 'section_empty', [
			'label' => esc_html__( 'نبود محصول', 'cnckaran-core' ),
		] );

		$this->add_control( 'empty_text', [
			'label'       => esc_html__( 'عنوان', 'cnckaran-core' ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => esc_html__( 'در این دسته قطعه‌ای موجود نیست.', 'cnckaran-core' ),
			'description' => esc_html__( 'مثلاً وقتی فیلتر همگام نتیجه‌ای ندارد.', 'cnckaran-core' ),
		] );

		$this->add_control( 'empty_desc', [
			'label'   => esc_html__( 'توضیح', 'cnckaran-core' ),
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => esc_html__( 'مشخصات را برای کارشناس بفرستید تا تأمینش کنیم.', 'cnckaran-core' ),
		] );

		$this->add_control( 'empty_button', [
			'label'   => esc_html__( 'متن دکمه', 'cnckaran-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'درخواست تأمین', 'cnckaran-core' ),
		] );

		$this->add_control( 'empty_link', [
			'label'       => esc_html__( 'لینک دکمه', 'cnckaran-core' ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'description' => esc_html__( 'بدون لینک، دکمه نمایش داده نمی‌شود.', 'cnckaran-core' ),
		] );

		$this->end_controls_section();
	}

	private function register_sync_section(): void {
		$this->start_controls_section( 'section_sync', [
			'label' => esc_html__( 'همگام‌سازی', 'cnckaran-core' ),
		] );

		$this->add_control( 'sync_id', [
			'label'       => esc_html__( 'شناسهٔ همگام‌سازی', 'cnckaran-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'newest',
			'description' => esc_html__( 'ویجت‌هایی با همین شناسه (مثلاً «سربرگ فیلتر») این اسلایدر را کنترل می‌کنند. چند اسلایدر در یک صفحه شناسه‌های جدا داشته باشند. فقط حروف انگلیسی، عدد، - و _.', 'cnckaran-core' ),
		] );

		$this->end_controls_section();
	}
}
