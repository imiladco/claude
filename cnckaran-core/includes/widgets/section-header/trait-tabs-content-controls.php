<?php
namespace Cnckaran_Core\Widgets\Section_Header;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Cnckaran_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا: بخش‌های مشترک سربرگ + تب‌های دسته‌بندی، کلید وضعیت و اسکلتون.
 * نام کنترل‌ها در tests/fixtures/section-header-controls.txt.
 */
trait Tabs_Content_Controls {

	private function register_content_controls(): void {
		$this->register_heading_section( [
			'title'       => __( 'جدیدترین‌ها', 'cnckaran-core' ),
			'description' => __( 'تازه‌رسیده‌های انبار', 'cnckaran-core' ),
			'designs'     => [
				'flame'        => esc_html__( 'شعله', 'cnckaran-core' ),
				'globe'        => esc_html__( 'کره', 'cnckaran-core' ),
				'cog'          => esc_html__( 'چرخ‌دنده', 'cnckaran-core' ),
				'shield-check' => esc_html__( 'سپر و تیک', 'cnckaran-core' ),
				'box'          => esc_html__( 'جعبه', 'cnckaran-core' ),
				'truck'        => esc_html__( 'کامیون', 'cnckaran-core' ),
			],
		] );
		$this->register_link_section();
		$this->register_tabs_section();
		$this->register_cond_section();
		$this->register_header_skeleton_section();
		$this->register_sync_section( __( 'اگر خودِ اسلایدر به چند دسته محدود شده، تب فقط داخل همان دسته‌ها جست‌وجو می‌کند؛ دستهٔ تب را بیرون از آن‌ها انتخاب نکنید.', 'cnckaran-core' ) );
	}

	private function register_tabs_section(): void {
		$this->start_controls_section( 'section_tabs', [
			'label' => esc_html__( 'تب‌های دسته‌بندی', 'cnckaran-core' ),
		] );

		$this->add_control( 'show_tabs', [
			'label'   => esc_html__( 'نمایش', 'cnckaran-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'categories', [
			'label'       => esc_html__( 'دسته‌بندی‌ها', 'cnckaran-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::editor_options( 'product_cat' ),
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید؛ هر تعداد دسته، اصلی یا زیرشاخه.', 'cnckaran-core' ),
			'condition'   => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'tabs_order', [
			'label'     => esc_html__( 'ترتیب', 'cnckaran-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'tree',
			'options'   => [
				'tree'  => esc_html__( 'مثل درخت دسته‌ها', 'cnckaran-core' ),
				'name'  => esc_html__( 'الفبایی', 'cnckaran-core' ),
				'count' => esc_html__( 'بیشترین محصول', 'cnckaran-core' ),
			],
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'show_all', [
			'label'     => esc_html__( 'تب «همه»', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'all_text', [
			'label'     => esc_html__( 'متن تب «همه»', 'cnckaran-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'همهٔ قطعات', 'cnckaran-core' ),
			'condition' => [ 'show_tabs' => 'yes', 'show_all' => 'yes' ],
		] );

		$this->add_control( 'hide_empty', [
			'label'     => esc_html__( 'پنهان کردن دستهٔ بی‌محصول', 'cnckaran-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'show_count', [
			'label'       => esc_html__( 'شمارندهٔ محصول کنار تب فعال', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'تعداد واقعی نتیجه را اسلایدرِ هم‌شناسه می‌دهد.', 'cnckaran-core' ),
			'condition'   => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_responsive_control( 'tabs_overflow', [
			'label'                => esc_html__( 'تب‌های زیاد', 'cnckaran-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'scroll',
			'toggle'               => false,
			'options'              => [
				'scroll' => [ 'title' => esc_html__( 'اسکرول افقی', 'cnckaran-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'wrap'   => [ 'title' => esc_html__( 'چند ردیف', 'cnckaran-core' ), 'icon' => 'eicon-wrap' ],
			],
			'selectors_dictionary' => [
				'scroll' => 'flex-wrap: nowrap; overflow-x: auto; overflow-y: hidden;',
				'wrap'   => 'flex-wrap: wrap; overflow: visible;',
			],
			'selectors'            => [ '{{WRAPPER}} .ck-sh__tabs' => '{{VALUE}}' ],
			'condition'            => [ 'show_tabs' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	private function register_cond_section(): void {
		$this->start_controls_section( 'section_cond', [
			'label' => esc_html__( 'کلید وضعیت (نو / استوک)', 'cnckaran-core' ),
		] );

		$this->add_control( 'show_cond', [
			'label'   => esc_html__( 'نمایش', 'cnckaran-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$repeater = new Repeater();
		$repeater->add_control( 'cond_label', [
			'label' => esc_html__( 'متن', 'cnckaran-core' ),
			'type'  => Controls_Manager::TEXT,
		] );
		$repeater->add_control( 'cond_type', [
			'label'   => esc_html__( 'نمایش محصولات', 'cnckaran-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'term',
			'options' => [
				'all'  => esc_html__( 'همه', 'cnckaran-core' ),
				'term' => esc_html__( 'با یک ویژگی یا برچسب', 'cnckaran-core' ),
			],
		] );
		$repeater->add_control( 'cond_term', [
			'label'       => esc_html__( 'ویژگی یا برچسب', 'cnckaran-core' ),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'options'     => Terms::product_term_options(),
			'condition'   => [ 'cond_type' => 'term' ],
		] );

		$this->add_control( 'cond_items', [
			'label'       => esc_html__( 'گزینه‌ها', 'cnckaran-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ cond_label }}}',
			'default'     => [
				[ 'cond_label' => esc_html__( 'همه', 'cnckaran-core' ), 'cond_type' => 'all' ],
				[ 'cond_label' => esc_html__( 'نو', 'cnckaran-core' ), 'cond_type' => 'term' ],
				[ 'cond_label' => esc_html__( 'استوک', 'cnckaran-core' ), 'cond_type' => 'term' ],
			],
			'description' => esc_html__( 'در ووکامرس یک ویژگی (مثلاً «وضعیت» با مقدارهای نو و استوک) بسازید، به محصولات بدهید و اینجا انتخابش کنید. گزینهٔ اول، گزینهٔ فعال است.', 'cnckaran-core' ),
			'condition'   => [ 'show_cond' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	private function register_header_skeleton_section(): void {
		$this->start_controls_section( 'section_skeleton', [
			'label' => esc_html__( 'اسکلتون (حالت بارگذاری)', 'cnckaran-core' ),
		] );

		$this->add_control( 'skeleton', [
			'label'       => esc_html__( 'در بارگذاری اول صفحه', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'شکلش خودکار از محتوای همین سربرگ ساخته می‌شود (هر تب، عنوان و کلید، هم‌اندازهٔ خودش)؛ پس با رسیدن محتوا چیزی جابه‌جا نمی‌شود.', 'cnckaran-core' ),
		] );

		$this->add_skeleton_preview();

		$this->end_controls_section();
	}
}
