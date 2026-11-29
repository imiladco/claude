<?php
namespace Tekto_Core\Widgets\Section_Header;

use Elementor\Controls_Manager;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب محتوا: بخش‌های مشترک سربرگ + تب‌های دسته‌بندی.
 * نام کنترل‌ها در tests/fixtures/section-header-controls.txt.
 */
trait Tabs_Content_Controls {

	private function register_content_controls(): void {
		$this->register_heading_section( [
			'title'       => __( 'جدید ترین ها', 'tekto-core' ),
			'description' => __( 'محصولاتی که این روزها بیشتر از همه انتخاب شده‌اند', 'tekto-core' ),
			'icon_label'  => __( 'شعله (طرح تکتو)', 'tekto-core' ),
		] );
		$this->register_link_section();
		$this->register_tabs_section();
		$this->register_sync_section( __( 'اگر خودِ اسلایدر به چند دسته محدود شده، تب فقط داخل همان دسته‌ها جست‌وجو می‌کند؛ دستهٔ تب را بیرون از آن‌ها انتخاب نکنید.', 'tekto-core' ) );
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
				'scroll' => 'flex-wrap: nowrap; overflow-x: auto; overflow-y: hidden;',
				'wrap'   => 'flex-wrap: wrap; overflow: visible;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-sh__tabs' => '{{VALUE}}' ],
			'condition'            => [ 'show_tabs' => 'yes' ],
		] );

		$this->end_controls_section();
	}
}
