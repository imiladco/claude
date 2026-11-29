<?php
namespace Tekto_Core\Widgets\Header;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های مشترک سربرگ‌های اسلایدر (عنوان، لینک «مشاهده همه»،
 * همگام‌سازی). نام کنترل‌ها با نسخه‌های قبلی یکی است؛ صفحه‌های ذخیره‌شده
 * چیزی از دست نمی‌دهند.
 */
trait Content_Controls {

	/**
	 * @param array{title:string,description:?string,icon_label:string} $args
	 *        description = null یعنی این سربرگ توضیح ندارد
	 */
	private function register_heading_section( array $args ): void {
		$this->start_controls_section( 'section_heading', [
			'label' => esc_html__( 'عنوان', 'tekto-core' ),
		] );

		$this->add_control( 'title', [
			'label'       => esc_html__( 'عنوان', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => $args['title'],
			'dynamic'     => [ 'active' => true ],
			'label_block' => true,
		] );

		$this->add_control( 'title_tag', [
			'label'   => esc_html__( 'تگ HTML', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ],
		] );

		if ( null !== $args['description'] ) {
			$this->add_control( 'description', [
				'label'       => esc_html__( 'توضیح', 'tekto-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $args['description'],
				'dynamic'     => [ 'active' => true ],
				'label_block' => true,
			] );
		}

		$this->add_control( 'show_divider', [
			'label'   => esc_html( $args['divider_label'] ?? __( 'خط بین عنوان و توضیح', 'tekto-core' ) ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_icon_controls( 'icon', $args['icon_label'] );

		$this->end_controls_section();
	}

	/** @param array{show?:string} $args show = پیش‌فرض کلید نمایش ('yes' یا '') */
	private function register_link_section( array $args = [] ): void {
		$this->start_controls_section( 'section_link', [
			'label' => esc_html__( 'لینک «مشاهده همه»', 'tekto-core' ),
		] );

		$this->add_control( 'show_link', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => $args['show'] ?? 'yes',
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

	private function register_sync_section( string $note ): void {
		$this->start_controls_section( 'section_sync', [
			'label' => esc_html__( 'همگام‌سازی', 'tekto-core' ),
		] );

		$this->add_control( 'sync_id', [
			'label'       => esc_html__( 'شناسهٔ همگام‌سازی', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'offers',
			'description' => esc_html__( 'همان شناسهٔ اسلایدر محصولات. ویجت‌ها و اسلایدرهای هم‌شناسه با هم کار می‌کنند؛ چند سربرگ (مثلاً دسته و ترتیب) می‌توانند یک اسلایدر را با هم کنترل کنند.', 'tekto-core' ),
		] );

		$this->add_control( 'sync_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html( $note ),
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
