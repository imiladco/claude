<?php
namespace Tekto_Core\Widgets\Text_Links;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: فهرست لینک‌ها (متن، لینک، فعال) و تشخیص خودکار صفحهٔ فعلی.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_links', [ 'label' => esc_html__( 'لینک‌ها', 'tekto-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'text', [
			'label'       => esc_html__( 'متن', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'لینک', 'tekto-core' ),
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );
		$repeater->add_control( 'link_type', [
			'label'       => esc_html__( 'مقصد', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'url',
			'options'     => [
				'url'         => esc_html__( 'نشانی دلخواه', 'tekto-core' ),
				'product_cat' => esc_html__( 'دستهٔ محصول', 'tekto-core' ),
				'category'    => esc_html__( 'دستهٔ وبلاگ', 'tekto-core' ),
			],
			'description' => esc_html__( 'با انتخاب دسته، نشانی همیشه خودکار ساخته می‌شود؛ با عوض شدن دامنه یا نامک دسته هم درست می‌ماند.', 'tekto-core' ),
		] );
		$repeater->add_control( 'link', [
			'label'       => esc_html__( 'لینک', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => esc_html__( 'https://…', 'tekto-core' ),
			'dynamic'     => [ 'active' => true ],
			'condition'   => [ 'link_type' => 'url' ],
		] );
		$repeater->add_control( 'product_cat', [
			'label'       => esc_html__( 'دستهٔ محصول', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => Terms::hierarchical_options( 'product_cat' ),
			'label_block' => true,
			'condition'   => [ 'link_type' => 'product_cat' ],
		] );
		$repeater->add_control( 'category', [
			'label'       => esc_html__( 'دستهٔ وبلاگ', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => Terms::hierarchical_options( 'category' ),
			'label_block' => true,
			'condition'   => [ 'link_type' => 'category' ],
		] );
		$repeater->add_control( 'active', [
			'label'       => esc_html__( 'همیشه فعال', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'مثل حالت هاور، با رنگ تیره و خط زیرین می‌ماند.', 'tekto-core' ),
		] );

		$defaults = [];
		foreach ( [ 'ابزار اندازه گیری', 'ابزار لحیم کاری', 'ابزار دستی', 'کابل و سیم', 'کنتاکتور و رله', 'قطعات الکترونیک', 'تابلو برق' ] as $i => $text ) {
			$defaults[] = [ 'text' => $text, 'link' => [ 'url' => '#' ], 'active' => 0 === $i ? 'yes' : '' ];
		}

		$this->add_control( 'items', [
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => $defaults,
			'title_field' => '{{{ text }}}',
			'button_text' => esc_html__( 'افزودن لینک', 'tekto-core' ),
		] );

		$this->add_control( 'auto_active', [
			'label'        => esc_html__( 'فعال شدن خودکار لینک صفحهٔ فعلی', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'separator'    => 'before',
			'description'  => esc_html__( 'لینکی که به همین صفحه می‌رود فعال دیده می‌شود.', 'tekto-core' ),
		] );
		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'نام فهرست (صفحه‌خوان)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مثلاً: دسته‌بندی‌ها', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}
}
