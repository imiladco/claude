<?php
namespace Tekto_Core\Widgets\Section_Header;

use Elementor\Controls_Manager;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا. نام کنترل‌ها در tests/fixtures/section-header-controls.txt.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_heading_section();
		$this->register_link_section();
		$this->register_tabs_section();
		$this->register_sync_section();
	}

	private function register_heading_section(): void {
		$this->start_controls_section( 'section_heading', [
			'label' => esc_html__( 'عنوان', 'tekto-core' ),
		] );

		$this->add_control( 'title', [
			'label'       => esc_html__( 'عنوان', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'جدید ترین ها', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
		] );

		$this->add_control( 'title_tag', [
			'label'   => esc_html__( 'تگ HTML', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ],
		] );

		$this->add_control( 'description', [
			'label'       => esc_html__( 'توضیح', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'محصولاتی که این روزها بیشتر از همه انتخاب شده‌اند', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
		] );

		$this->add_control( 'show_divider', [
			'label'   => esc_html__( 'خط بین عنوان و توضیح', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_icon_controls( 'icon', __( 'شعله (طرح تکتو)', 'tekto-core' ) );

		$this->end_controls_section();
	}

	private function register_link_section(): void {
		$this->start_controls_section( 'section_link', [
			'label' => esc_html__( 'لینک «مشاهده همه»', 'tekto-core' ),
		] );

		$this->add_control( 'show_link', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'link_text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'مشاهده همه', 'tekto-core' ),
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_control( 'link_text_short', [
			'label'     => esc_html__( 'متن کوتاه', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'همه', 'tekto-core' ),
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_control( 'link', [
			'label'     => esc_html__( 'لینک', 'tekto-core' ),
			'type'      => Controls_Manager::URL,
			'dynamic'   => [ 'active' => true ],
			'default'   => [ 'url' => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '' ],
			'condition' => [ 'show_link' => 'yes' ],
		] );

		$this->add_control( 'link_follows_tab', [
			'label'       => esc_html__( 'دنبال کردن تب فعال', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'با انتخاب یک دسته، لینک به صفحهٔ همان دسته می‌رود؛ با «همه» به لینک بالا برمی‌گردد.', 'tekto-core' ),
			'condition'   => [ 'show_link' => 'yes' ],
		] );

		$this->add_icon_controls( 'link_icon', __( 'فلش (طرح تکتو)', 'tekto-core' ), [ 'show_link' => 'yes' ] );

		$this->end_controls_section();
	}

	private function register_tabs_section(): void {
		$this->start_controls_section( 'section_tabs', [
			'label' => esc_html__( 'تب‌های دسته‌بندی', 'tekto-core' ),
		] );

		$this->add_control( 'show_tabs', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'categories', [
			'label'       => esc_html__( 'دسته‌بندی‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => Terms::hierarchical_options( 'product_cat' ),
			'description' => esc_html__( 'برای جست‌وجو تایپ کنید؛ هر تعداد دسته، اصلی یا زیرشاخه.', 'tekto-core' ),
			'condition'   => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'tabs_order', [
			'label'     => esc_html__( 'ترتیب', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'tree',
			'options'   => [
				'tree'  => esc_html__( 'مثل درخت دسته‌ها', 'tekto-core' ),
				'name'  => esc_html__( 'الفبایی', 'tekto-core' ),
				'count' => esc_html__( 'بیشترین محصول', 'tekto-core' ),
			],
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'show_all', [
			'label'     => esc_html__( 'تب «همه»', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'show_tabs' => 'yes' ],
		] );

		$this->add_control( 'all_text', [
			'label'     => esc_html__( 'متن تب «همه»', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => esc_html__( 'همه دسته ها', 'tekto-core' ),
			'condition' => [ 'show_tabs' => 'yes', 'show_all' => 'yes' ],
		] );

		$this->add_control( 'hide_empty', [
			'label'     => esc_html__( 'پنهان کردن دستهٔ بی‌محصول', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'condition' => [ 'show_tabs' => 'yes' ],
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
				'scroll' => 'flex-wrap: nowrap; overflow-x: auto;',
				'wrap'   => 'flex-wrap: wrap; overflow-x: visible;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-sh__tabs' => '{{VALUE}}' ],
			'condition'            => [ 'show_tabs' => 'yes' ],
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
			'description' => esc_html__( 'همان شناسهٔ اسلایدر محصولات؛ با کلیک روی تب، اسلایدرهای همین شناسه همان دسته را نشان می‌دهند. خالی = تب‌ها لینک به صفحهٔ دسته‌اند.', 'tekto-core' ),
		] );

		$this->add_control( 'sync_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'اگر خودِ اسلایدر به چند دسته محدود شده، تب فقط داخل همان دسته‌ها جست‌وجو می‌کند؛ دستهٔ تب را بیرون از آن‌ها انتخاب نکنید.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->end_controls_section();
	}

	private function add_icon_controls( string $prefix, string $design_label, array $condition = [] ): void {
		$this->add_control( $prefix . '_type', [
			'label'     => esc_html__( 'آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'separator' => 'before',
			'options'   => [
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html( $design_label ),
				'custom' => esc_html__( 'انتخاب از کتابخانه / آپلود SVG', 'tekto-core' ),
			],
			'condition' => $condition,
		] );

		$this->add_control( $prefix, [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => $condition + [ $prefix . '_type' => 'custom' ],
		] );
	}
}
