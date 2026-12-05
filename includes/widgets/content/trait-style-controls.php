<?php
namespace Tekto_Core\Widgets\Content;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل: یک بخش برای هر جزء متن غنی. پیش‌فرض‌ها (طرح تکتو) در
 * assets/css/widgets/content.css؛ کنترل‌ها بیشتر متغیرهای --tk-ct-* را
 * عوض می‌کنند تا قوانین پایه ساده و قابل‌پیش‌بینی بمانند.
 */
trait Style_Controls {

	/** @var string انتخابگر بدنهٔ متن */
	private static $b = '{{WRAPPER}} .tk-ct__body';

	private function register_style_controls(): void {
		$this->style_text();
		$this->style_headings();
		$this->style_links();
		$this->style_inline();
		$this->style_lists();
		$this->style_table();
		$this->style_quote();
		$this->style_media();
		$this->style_code();
		$this->style_toggle();
		$this->suggest_style_controls( 'suggest_', [ 'suggest_on' => 'yes' ], true );
	}

	/* ---------------- کمکی ---------------- */

	private function section( string $id, string $label, array $condition = [] ): void {
		$this->start_controls_section( $id, [ 'label' => $label, 'tab' => Controls_Manager::TAB_STYLE, 'condition' => $condition ] );
	}

	private function color( string $id, string $label, string $var ): void {
		$this->add_control( $id, [
			'label'     => $label,
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tk-ct' => $var . ': {{VALUE}};' ],
		] );
	}

	private function size( string $id, string $label, string $var, int $min, int $max, array $units = [ 'px' ], bool $responsive = true ): void {
		$args = [
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => $units,
			'range'      => [ 'px' => [ 'min' => $min, 'max' => $max ], 'em' => [ 'min' => 0, 'max' => 10, 'step' => 0.05 ], '%' => [ 'min' => 0, 'max' => 100 ], 'ch' => [ 'min' => 20, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ct' => $var . ': {{SIZE}}{{UNIT}};' ],
		];
		$responsive ? $this->add_responsive_control( $id, $args ) : $this->add_control( $id, $args );
	}

	private function typo( string $name, string $selector, string $label = '' ): void {
		$args = [ 'name' => $name, 'selector' => $selector ];
		if ( '' !== $label ) {
			$args['label'] = $label;
		}
		$this->add_group_control( Group_Control_Typography::get_type(), $args );
	}

	private function heading( string $id, string $label ): void {
		$this->add_control( $id, [ 'label' => $label, 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
	}

	/* ---------------- متن ---------------- */

	private function style_text(): void {
		$this->section( 'section_style_text', esc_html__( 'متن و پاراگراف', 'tekto-core' ) );

		$this->typo( 'text_typography', self::$b );
		$this->color( 'text_color', esc_html__( 'رنگ متن', 'tekto-core' ), '--tk-ct-text' );

		$this->add_responsive_control( 'text_align', [
			'label'     => esc_html__( 'چینش', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'start'   => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-text-align-right' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
				'end'     => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-text-align-left' ],
				'justify' => [ 'title' => esc_html__( 'هم‌تراز', 'tekto-core' ), 'icon' => 'eicon-text-align-justify' ],
			],
			'selectors' => [ self::$b => 'text-align: {{VALUE}};' ],
		] );

		$this->size( 'p_gap', esc_html__( 'فاصلهٔ پاراگراف‌ها', 'tekto-core' ), '--tk-ct-gap', 0, 80, [ 'px', 'em' ] );
		$this->size( 'max_width', esc_html__( 'حداکثر عرض متن', 'tekto-core' ), '--tk-ct-max', 300, 1600, [ 'px', 'ch', '%' ] );

		$this->add_control( 'max_width_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'خط‌های ۶۰ تا ۸۰ حرفی (حدود 70ch) خواناترند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->end_controls_section();
	}

	/* ---------------- تیترها ---------------- */

	private function style_headings(): void {
		$this->section( 'section_style_headings', esc_html__( 'تیترها', 'tekto-core' ) );

		$this->typo( 'headings_typography', self::$b . ' :is(h1,h2,h3,h4,h5,h6):where(:not(.tk-sg *))', esc_html__( 'تایپوگرافی همهٔ تیترها', 'tekto-core' ) );
		$this->color( 'headings_color', esc_html__( 'رنگ', 'tekto-core' ), '--tk-ct-heading' );
		$this->size( 'heading_top', esc_html__( 'فاصلهٔ بالای تیتر', 'tekto-core' ), '--tk-ct-h-top', 0, 120, [ 'px', 'em' ] );
		$this->size( 'heading_bottom', esc_html__( 'فاصلهٔ زیر تیتر', 'tekto-core' ), '--tk-ct-h-bottom', 0, 80, [ 'px', 'em' ] );

		$this->heading( 'heading_levels', esc_html__( 'اندازهٔ هر سطح', 'tekto-core' ) );
		foreach ( [ 1, 2, 3, 4, 5, 6 ] as $level ) {
			$this->size( 'h' . $level . '_size', 'H' . $level, '--tk-ct-h' . $level, 10, 72, [ 'px', 'em' ] );
		}

		$this->heading( 'heading_numbers_heading', esc_html__( 'شماره‌گذاری خودکار', 'tekto-core' ) );
		$this->add_control( 'heading_numbers', [
			'label'        => esc_html__( 'شماره‌گذاری', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => '',
			'options'      => [
				''     => esc_html__( 'خاموش', 'tekto-core' ),
				'h2'   => esc_html__( 'تیترهای H2: ۱. ۲. ۳.', 'tekto-core' ),
				'h2h3' => esc_html__( 'H2 و H3: ۱. و ۱.۱.', 'tekto-core' ),
			],
			'prefix_class' => 'tk-ct-num-',
			'description'  => esc_html__( 'شماره با ارقام فارسی جلوی تیتر می‌آید؛ لازم نیست در متن تایپ شود.', 'tekto-core' ),
		] );
		$this->color( 'heading_number_color', esc_html__( 'رنگ شماره', 'tekto-core' ), '--tk-ct-num' );

		$this->end_controls_section();
	}

	/* ---------------- لینک ---------------- */

	private function style_links(): void {
		$this->section( 'section_style_links', esc_html__( 'لینک‌ها', 'tekto-core' ) );

		$this->color( 'link_color', esc_html__( 'رنگ', 'tekto-core' ), '--tk-ct-link' );
		$this->color( 'link_hover', esc_html__( 'رنگ هاور', 'tekto-core' ), '--tk-ct-link-hover' );

		$this->add_control( 'link_line', [
			'label'                => esc_html__( 'زیرخط', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => '',
			'options'              => [
				''       => esc_html__( 'همیشه', 'tekto-core' ),
				'hover'  => esc_html__( 'فقط هاور', 'tekto-core' ),
				'none'   => esc_html__( 'هرگز', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'hover' => '--tk-ct-link-line: none; --tk-ct-link-line-hover: underline;',
				'none'  => '--tk-ct-link-line: none; --tk-ct-link-line-hover: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ct' => '{{VALUE}}' ],
		] );

		$this->size( 'link_offset', esc_html__( 'فاصلهٔ زیرخط', 'tekto-core' ), '--tk-ct-link-offset', 0, 12, [ 'px' ], false );

		$this->end_controls_section();
	}

	/* ---------------- پررنگ، برجسته ---------------- */

	private function style_inline(): void {
		$this->section( 'section_style_inline', esc_html__( 'پررنگ و برجسته', 'tekto-core' ) );

		$this->color( 'bold_color', esc_html__( 'رنگ متن پررنگ', 'tekto-core' ), '--tk-ct-bold' );
		$this->add_control( 'bold_weight', [
			'label'     => esc_html__( 'ضخامت متن پررنگ', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '',
			'options'   => [ '' => esc_html__( 'پیش‌فرض', 'tekto-core' ), '500' => '500', '600' => '600', '700' => '700', '800' => '800', '900' => '900' ],
			'selectors' => [ '{{WRAPPER}} .tk-ct' => '--tk-ct-bold-weight: {{VALUE}};' ],
		] );

		$this->heading( 'heading_mark', esc_html__( 'های‌لایت (mark)', 'tekto-core' ) );
		$this->color( 'mark_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), '--tk-ct-mark-bg' );
		$this->color( 'mark_color', esc_html__( 'رنگ متن', 'tekto-core' ), '--tk-ct-mark' );

		$this->end_controls_section();
	}

	/* ---------------- فهرست ---------------- */

	private function style_lists(): void {
		$this->section( 'section_style_lists', esc_html__( 'فهرست‌ها', 'tekto-core' ) );

		$this->add_control( 'ul_marker', [
			'label'        => esc_html__( 'نشانهٔ فهرست نقطه‌ای', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'dot',
			'options'      => [
				'dot'    => esc_html__( 'دایرهٔ رنگی (طرح)', 'tekto-core' ),
				'check'  => esc_html__( 'تیک', 'tekto-core' ),
				'dash'   => esc_html__( 'خط تیره', 'tekto-core' ),
				'native' => esc_html__( 'پیش‌فرض مرورگر', 'tekto-core' ),
			],
			'prefix_class' => 'tk-ct-ul-',
		] );

		$this->add_control( 'ol_marker', [
			'label'        => esc_html__( 'شمارهٔ فهرست عددی', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'persian',
			'options'      => [
				'persian' => esc_html__( 'ارقام فارسی ۱. ۲.', 'tekto-core' ),
				'badge'   => esc_html__( 'دایرهٔ شماره‌دار', 'tekto-core' ),
				'native'  => esc_html__( 'پیش‌فرض مرورگر', 'tekto-core' ),
			],
			'prefix_class' => 'tk-ct-ol-',
		] );

		$this->color( 'marker_color', esc_html__( 'رنگ نشانه', 'tekto-core' ), '--tk-ct-marker' );
		$this->size( 'marker_size', esc_html__( 'اندازهٔ نشانه', 'tekto-core' ), '--tk-ct-marker-size', 4, 30 );
		$this->size( 'list_indent', esc_html__( 'تورفتگی', 'tekto-core' ), '--tk-ct-indent', 0, 80 );
		$this->size( 'list_gap', esc_html__( 'فاصلهٔ آیتم‌ها', 'tekto-core' ), '--tk-ct-li-gap', 0, 40 );

		$this->end_controls_section();
	}

	/* ---------------- جدول ---------------- */

	private function style_table(): void {
		$this->section( 'section_style_table', esc_html__( 'جدول', 'tekto-core' ) );

		$this->color( 'table_edge', esc_html__( 'رنگ قاب و خطوط', 'tekto-core' ), '--tk-ct-tb-edge' );
		$this->size( 'table_edge_w', esc_html__( 'ضخامت خطوط', 'tekto-core' ), '--tk-ct-tb-edge-w', 0, 6 );
		$this->size( 'table_radius', esc_html__( 'گردی قاب', 'tekto-core' ), '--tk-ct-tb-radius', 0, 40 );

		$this->add_control( 'table_lines', [
			'label'                => esc_html__( 'خطوط داخلی', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => '',
			'options'              => [
				''     => esc_html__( 'بین ردیف‌ها (طرح)', 'tekto-core' ),
				'grid' => esc_html__( 'ردیف و ستون', 'tekto-core' ),
				'none' => esc_html__( 'بدون خط', 'tekto-core' ),
			],
			'prefix_class'         => 'tk-ct-tb-',
		] );

		$this->add_responsive_control( 'table_align', [
			'label'     => esc_html__( 'چینش متن خانه‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'start'  => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-text-align-right' ],
				'center' => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
				'end'    => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-text-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-ct' => '--tk-ct-tb-align: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'table_cell_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی خانه‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ self::$b . ' :is(th,td):where(:not(.tk-sg *))' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->size( 'table_min', esc_html__( 'حداقل عرض (اسکرول در موبایل)', 'tekto-core' ), '--tk-ct-tb-min', 0, 1200 );

		$this->heading( 'heading_table_mobile', esc_html__( 'نمایش در دستگاه‌ها', 'tekto-core' ) );
		$this->add_responsive_control( 'table_layout', [
			'label'                => esc_html__( 'شکل جدول', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'table' => [ 'title' => esc_html__( 'جدول', 'tekto-core' ), 'icon' => 'eicon-table' ],
				'cards' => [ 'title' => esc_html__( 'کارت‌های ستونی', 'tekto-core' ), 'icon' => 'eicon-slides' ],
			],
			'selectors_dictionary' => [
				'table' => '--tk-ct-tb-table: block; --tk-ct-cards: none;',
				'cards' => '--tk-ct-tb-table: none; --tk-ct-cards: grid;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-ct' => '{{VALUE}}' ],
			'description'          => esc_html__( 'پیش‌فرض: دسکتاپ جدول، موبایل کارت (طرح). نیاز به «جدول در موبایل: کارت‌های ستونی» در تب محتوا.', 'tekto-core' ),
		] );
		$this->size( 'card_width', esc_html__( 'عرض هر کارت', 'tekto-core' ), '--tk-ct-card-w', 120, 600, [ '%', 'px' ] );
		$this->size( 'card_gap', esc_html__( 'فاصلهٔ کارت‌ها', 'tekto-core' ), '--tk-ct-card-gap', 0, 60 );
		$this->color( 'dots_color', esc_html__( 'رنگ نقطه‌ها', 'tekto-core' ), '--tk-ct-dot' );
		$this->color( 'dots_active', esc_html__( 'رنگ نقطهٔ فعال', 'tekto-core' ), '--tk-ct-dot-active' );

		$this->heading( 'heading_table_head', esc_html__( 'ردیف سرستون', 'tekto-core' ) );
		$this->color( 'th_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), '--tk-ct-th-bg' );
		$this->color( 'th_color', esc_html__( 'رنگ متن', 'tekto-core' ), '--tk-ct-th' );
		$this->typo( 'th_typography', self::$b . ' th:where(:not(.tk-sg *))' );

		$this->heading( 'heading_table_cells', esc_html__( 'خانه‌ها', 'tekto-core' ) );
		$this->color( 'td_color', esc_html__( 'رنگ متن', 'tekto-core' ), '--tk-ct-td' );
		$this->color( 'td_bg', esc_html__( 'پس‌زمینهٔ همهٔ ردیف‌ها', 'tekto-core' ), '--tk-ct-td-bg' );
		$this->color( 'td_stripe', esc_html__( 'پس‌زمینهٔ ردیف‌های زوج (راه‌راه)', 'tekto-core' ), '--tk-ct-td-stripe' );
		$this->color( 'td_hover', esc_html__( 'پس‌زمینهٔ هاور ردیف', 'tekto-core' ), '--tk-ct-td-hover' );
		$this->typo( 'td_typography', self::$b . ' td:where(:not(.tk-sg *))' );

		$this->add_control( 'first_col_bold', [
			'label'     => esc_html__( 'ستون اول پررنگ', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'selectors' => [ self::$b . ' td:first-child:where(:not(.tk-sg *))' => 'color: var(--tk-ct-th); font-weight: 600;' ],
		] );

		$this->end_controls_section();
	}

	/* ---------------- نقل‌قول ---------------- */

	private function style_quote(): void {
		$this->section( 'section_style_quote', esc_html__( 'نقل‌قول', 'tekto-core' ) );

		$this->color( 'quote_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), '--tk-ct-q-bg' );
		$this->color( 'quote_accent', esc_html__( 'رنگ خط کنار', 'tekto-core' ), '--tk-ct-q-accent' );
		$this->size( 'quote_accent_w', esc_html__( 'ضخامت خط کنار', 'tekto-core' ), '--tk-ct-q-accent-w', 0, 12 );
		$this->size( 'quote_radius', esc_html__( 'گردی', 'tekto-core' ), '--tk-ct-q-radius', 0, 40 );
		$this->size( 'quote_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), '--tk-ct-q-pad', 0, 60 );
		$this->color( 'quote_color', esc_html__( 'رنگ متن', 'tekto-core' ), '--tk-ct-q' );
		$this->typo( 'quote_typography', self::$b . ' blockquote:where(:not(.tk-sg *))' );

		$this->end_controls_section();
	}

	/* ---------------- تصویر و گالری ---------------- */

	private function style_media(): void {
		$this->section( 'section_style_media', esc_html__( 'تصاویر و گالری', 'tekto-core' ) );

		$this->size( 'img_radius', esc_html__( 'گردی تصاویر', 'tekto-core' ), '--tk-ct-img-radius', 0, 60 );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'img_shadow',
			'selector' => self::$b . ' img:where(:not(.tk-sg *))',
		] );
		$this->size( 'gallery_gap', esc_html__( 'فاصلهٔ تصاویر گالری', 'tekto-core' ), '--tk-ct-gallery-gap', 0, 80 );
		$this->size( 'figure_gap', esc_html__( 'فاصلهٔ تصویر با متن', 'tekto-core' ), '--tk-ct-figure-gap', 0, 120, [ 'px', 'em' ] );

		$this->heading( 'heading_caption', esc_html__( 'زیرنویس تصویر', 'tekto-core' ) );
		$this->color( 'caption_color', esc_html__( 'رنگ', 'tekto-core' ), '--tk-ct-caption' );
		$this->typo( 'caption_typography', self::$b . ' figcaption:where(:not(.tk-sg *))' );
		$this->add_responsive_control( 'caption_align', [
			'label'     => esc_html__( 'چینش', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'start'  => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-text-align-right' ],
				'center' => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
				'end'    => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-text-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-ct' => '--tk-ct-caption-align: {{VALUE}};' ],
		] );
		$this->size( 'caption_gap', esc_html__( 'فاصله از تصویر', 'tekto-core' ), '--tk-ct-caption-gap', 0, 60 );

		$this->end_controls_section();
	}

	/* ---------------- کد و خط ---------------- */

	private function style_code(): void {
		$this->section( 'section_style_code', esc_html__( 'کد و خط جداکننده', 'tekto-core' ) );

		$this->color( 'code_bg', esc_html__( 'پس‌زمینهٔ کد', 'tekto-core' ), '--tk-ct-code-bg' );
		$this->color( 'code_color', esc_html__( 'رنگ کد', 'tekto-core' ), '--tk-ct-code' );
		$this->size( 'code_radius', esc_html__( 'گردی بلوک کد', 'tekto-core' ), '--tk-ct-code-radius', 0, 30 );

		$this->heading( 'heading_hr', esc_html__( 'خط جداکننده (hr)', 'tekto-core' ) );
		$this->color( 'hr_color', esc_html__( 'رنگ', 'tekto-core' ), '--tk-ct-hr' );
		$this->size( 'hr_width', esc_html__( 'ضخامت', 'tekto-core' ), '--tk-ct-hr-w', 1, 10 );
		$this->size( 'hr_gap', esc_html__( 'فاصلهٔ بالا و پایین', 'tekto-core' ), '--tk-ct-hr-gap', 0, 120 );

		$this->end_controls_section();
	}

	/* ---------------- مشاهده بیشتر ---------------- */

	private function style_toggle(): void {
		$this->section( 'section_style_toggle', esc_html__( 'باز و بسته و دکمهٔ «مشاهده بیشتر»', 'tekto-core' ), [ 'collapse' => 'yes' ] );

		$this->add_control( 'toggle_style', [
			'label'   => esc_html__( 'ظاهر دکمه', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'link',
			'options' => [
				'link'   => esc_html__( 'متن و فلش (طرح)', 'tekto-core' ),
				'button' => esc_html__( 'دکمهٔ قاب‌دار', 'tekto-core' ),
				'bar'    => esc_html__( 'میله با خط دو طرف', 'tekto-core' ),
			],
		] );

		$this->add_responsive_control( 'toggle_align', [
			'label'     => esc_html__( 'جا', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .tk-ct' => '--tk-ct-toggle-align: {{VALUE}};' ],
			'condition' => [ 'toggle_style!' => 'bar' ],
		] );

		$this->size( 'toggle_space', esc_html__( 'فاصله از متن', 'tekto-core' ), '--tk-ct-toggle-space', 0, 80 );

		$this->heading( 'heading_toggle_motion', esc_html__( 'محو انتها و حرکت', 'tekto-core' ) );
		$this->size( 'fade_height', esc_html__( 'ارتفاع محو انتهای متن', 'tekto-core' ), '--tk-ct-fade-h', 0, 300 );
		$this->add_control( 'fade_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'محو با ماسک شفاف است و روی هر پس‌زمینه‌ای (رنگی، تصویر) درست دیده می‌شود.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );
		$this->add_control( 'toggle_duration', [
			'label'      => esc_html__( 'مدت باز و بسته شدن', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'ms' ],
			'range'      => [ 'ms' => [ 'min' => 0, 'max' => 1500, 'step' => 50 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-ct' => '--tk-ct-dur: {{SIZE}}ms;' ],
		] );

		$this->heading( 'heading_toggle_button', esc_html__( 'دکمه', 'tekto-core' ) );
		$this->typo( 'toggle_typography', '{{WRAPPER}} .tk-ct__toggle' );
		$this->size( 'toggle_icon_size', esc_html__( 'اندازهٔ فلش', 'tekto-core' ), '--tk-ct-toggle-icon', 8, 40 );
		$this->size( 'toggle_gap', esc_html__( 'فاصلهٔ متن و فلش', 'tekto-core' ), '--tk-ct-toggle-gap', 0, 30 );

		$this->add_responsive_control( 'toggle_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .tk-ct__toggle' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->size( 'toggle_radius', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), '--tk-ct-toggle-r', 0, 60 );
		$this->size( 'toggle_border_w', esc_html__( 'ضخامت قاب', 'tekto-core' ), '--tk-ct-toggle-bw', 0, 6 );

		$this->start_controls_tabs( 'toggle_tabs' );
		foreach ( [ '' => esc_html__( 'عادی', 'tekto-core' ), '_hover' => esc_html__( 'هاور', 'tekto-core' ) ] as $state => $label ) {
			$this->start_controls_tab( 'toggle_tab' . ( $state ?: '_normal' ), [ 'label' => $label ] );
			$this->color( '' === $state ? 'toggle_color' : 'toggle_hover', esc_html__( 'رنگ', 'tekto-core' ), '--tk-ct-toggle' . str_replace( '_', '-', $state ) ); // نام‌های قدیمی: تنظیم ذخیره‌شده بماند
			$this->color( 'toggle_bg' . $state, esc_html__( 'پس‌زمینه', 'tekto-core' ), '--tk-ct-toggle-bg' . str_replace( '_', '-', $state ) );
			$this->color( 'toggle_bc' . $state, esc_html__( 'رنگ قاب / خط', 'tekto-core' ), '--tk-ct-toggle-bc' . str_replace( '_', '-', $state ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->end_controls_section();
	}
}
