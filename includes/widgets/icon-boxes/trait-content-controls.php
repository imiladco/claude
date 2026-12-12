<?php
namespace Tekto_Core\Widgets\Icon_Boxes;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Widgets\Icon_Box\Fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: رپیتر آیتم‌ها (هر آیتم همهٔ فیلدهای باکس آیکون + رنگ اختصاصی)
 * و تنظیمات مشترک متن.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_items', [
			'label' => esc_html__( 'آیتم‌ها', 'tekto-core' ),
		] );

		$this->add_control( 'boxes', [
			'label'       => esc_html__( 'آیتم‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $this->item_fields(),
			'default'     => [
				[ 'design_icon' => 'shield-check', 'title' => esc_html__( 'ضمانت اصالت کالا', 'tekto-core' ), 'description' => esc_html__( 'قطعه اصلی از شبکه تأمین معتبر', 'tekto-core' ) ],
				[ 'design_icon' => 'truck', 'title' => esc_html__( 'ارسال به سراسر ایران', 'tekto-core' ), 'description' => esc_html__( 'بسته‌بندی ایمن قطعات حساس', 'tekto-core' ) ],
				[ 'design_icon' => 'return', 'title' => esc_html__( 'بازگشت کالا', 'tekto-core' ), 'description' => esc_html__( 'طبق رویه بازگشت کالا', 'tekto-core' ) ],
				[ 'design_icon' => 'headset', 'title' => esc_html__( 'پشتیبانی فنی', 'tekto-core' ), 'description' => esc_html__( 'راهنمایی در انتخاب قطعه', 'tekto-core' ) ],
			],
			'title_field' => '{{{ title || description }}}',
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_text', [
			'label' => esc_html__( 'متن و دسترس‌پذیری', 'tekto-core' ),
		] );

		$tags = [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ];

		$this->add_control( 'title_tag', [
			'label'   => esc_html__( 'تگ عنوان', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h3',
			'options' => $tags,
		] );

		$this->add_control( 'description_tag', [
			'label'   => esc_html__( 'تگ توضیح', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'p',
			'options' => [ 'p' => 'p', 'div' => 'div', 'span' => 'span' ],
		] );

		$this->add_control( 'heading_stat', [
			'label'       => esc_html__( 'اعداد (آیتم‌های نوع «عدد»)', 'tekto-core' ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );

		Fields::stat_options( $this );

		$this->add_control( 'aria_label', [
			'label'       => esc_html__( 'برچسب فهرست (صفحه‌خوان)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مثلاً: مزایای خرید', 'tekto-core' ),
			'separator'   => 'before',
		] );

		$this->end_controls_section();
	}

	/** فیلدهای هر آیتم: همان باکس آیکون، به‌اضافهٔ رنگ اختصاصی همان آیتم */
	private function item_fields(): array {
		$r = new Repeater();

		Fields::media( $r );

		$r->add_control( 'heading_item_text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		Fields::text( $r );

		$r->add_control( 'heading_item_link', [
			'label'     => esc_html__( 'لینک', 'tekto-core' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		Fields::link( $r );

		$r->add_control( 'heading_item_colors', [
			'label'       => esc_html__( 'رنگ اختصاصی این آیتم', 'tekto-core' ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );

		$r->add_control( 'item_colors_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'خالی = رنگ‌های تب استایل که برای همهٔ آیتم‌هاست.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$item = '{{WRAPPER}} {{CURRENT_ITEM}}';

		$r->add_control( 'item_icon_color', [
			'label'     => esc_html__( 'رنگ آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $item . ' .tk-ib__icon' => 'color: {{VALUE}};' ],
			'condition' => [ 'media_type!' => [ 'none', 'image', 'stat' ] ],
		] );

		$r->add_control( 'item_stat_color', [
			'label'     => esc_html__( 'رنگ عدد', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $item . ' .tk-ib__stat' => 'color: {{VALUE}};' ],
			'condition' => [ 'media_type' => 'stat' ],
		] );

		$r->add_control( 'item_affix_color', [
			'label'     => esc_html__( 'رنگ پیشوند و پسوند', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $item . ' .tk-ib__affix' => 'color: {{VALUE}};' ],
			'condition' => [ 'media_type' => 'stat' ],
		] );

		$r->add_control( 'item_icon_accent', [
			'label'     => esc_html__( 'رنگ تأکید آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $item . ' .tk-ib__icon' => '--tk-icon-accent: {{VALUE}};' ],
			'condition' => [ 'media_type' => 'design' ],
		] );

		$r->add_control( 'item_frame_bg', [
			'label'     => esc_html__( 'پس‌زمینهٔ قاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $item . ' .tk-ib__media' => 'background-color: {{VALUE}};' ],
			'condition' => [ 'media_type!' => [ 'none', 'stat' ] ],
		] );

		$r->add_control( 'item_title_color', [
			'label'     => esc_html__( 'رنگ عنوان', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $item . ' .tk-ib__title' => 'color: {{VALUE}};' ],
		] );

		$r->add_control( 'item_bg', [
			'label'     => esc_html__( 'پس‌زمینهٔ آیتم', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $item => 'background-color: {{VALUE}};' ],
		] );

		return $r->get_controls();
	}
}
