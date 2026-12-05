<?php
namespace Tekto_Core\Widgets\Text_Links;

use Elementor\Controls_Manager;
use Tekto_Core\Widgets\Reviews\Style_Kit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل؛ همه متغیر CSS روی .tk-tl (پیش‌فرض‌های طرح در
 * assets/css/widgets/text-links.css).
 */
trait Style_Controls {

	use Style_Kit;

	private function register_style_controls(): void {
		$r = '{{WRAPPER}} .tk-tl';

		/* ---------- چیدمان ---------- */
		$this->kit_section( 'section_style_row', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->add_responsive_control( 'row_justify', [
			'label'                => esc_html__( 'جای لینک‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'   => [ 'title' => esc_html__( 'از شروع (طرح)', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-start-h' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-center-h' ],
				'end'     => [ 'title' => esc_html__( 'از پایان', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-end-h' ],
				'between' => [ 'title' => esc_html__( 'پخش در کل عرض', 'tekto-core' ), 'icon' => 'eicon-flex eicon-justify-space-between-h' ],
			],
			'selectors_dictionary' => [ 'start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'between' => 'space-between' ],
			'selectors'            => [ $r => '--tk-tl-justify: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'row_overflow', [
			'label'                => esc_html__( 'وقتی جا نمی‌شوند', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'options'              => [
				''       => esc_html__( 'پیش‌فرض (دسکتاپ: خط بعد، موبایل: اسکرول)', 'tekto-core' ),
				'wrap'   => esc_html__( 'رفتن به خط بعد', 'tekto-core' ),
				'scroll' => esc_html__( 'اسکرول افقی در یک ردیف', 'tekto-core' ),
			],
			'selectors_dictionary' => [ '' => '', 'wrap' => '--tk-tl-wrap: wrap; --tk-tl-ox: visible;', 'scroll' => '--tk-tl-wrap: nowrap; --tk-tl-ox: auto;' ],
			'selectors'            => [ $r => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'row_gap', esc_html__( 'فاصلهٔ بین لینک‌ها', 'tekto-core' ), $r, '--tk-tl-gap: {{SIZE}}{{UNIT}};', 0, 120 );
		$this->kit_slider( 'row_vgap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $r, '--tk-tl-vgap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->end_controls_section();

		/* ---------- لینک‌ها ---------- */
		$this->kit_section( 'section_style_links', esc_html__( 'لینک‌ها', 'tekto-core' ) );
		$this->kit_typo( 'link_typo', '{{WRAPPER}} .tk-tl .tk-tl__text' );
		$this->kit_states( 'link', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $r ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $r ],
			'active' => [ esc_html__( 'فعال', 'tekto-core' ), $r ],
		], [ 'color', 'bg' ], '', [
			'normal' => [ 'color' => '--tk-tl-c', 'bg' => '--tk-tl-bg' ],
			'hover'  => [ 'color' => '--tk-tl-c-h', 'bg' => '--tk-tl-bg-h' ],
			'active' => [ 'color' => '--tk-tl-c-a', 'bg' => '--tk-tl-bg-a' ],
		] );
		$this->add_control( 'link_weight_a', [
			'label'     => esc_html__( 'وزن لینک فعال', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [ '' => esc_html__( 'پیش‌فرض', 'tekto-core' ), '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ],
			'selectors' => [ '{{WRAPPER}} .tk-tl__link.is-active .tk-tl__text' => 'font-weight: {{VALUE}};' ],
			'separator' => 'before',
		] );
		$this->kit_slider( 'link_px', esc_html__( 'فاصلهٔ داخلی کناری', 'tekto-core' ), $r, '--tk-tl-px: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'link_py', esc_html__( 'فاصلهٔ داخلی بالا', 'tekto-core' ), $r, '--tk-tl-py: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'link_radius', esc_html__( 'گردی', 'tekto-core' ), $r, '--tk-tl-r: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->end_controls_section();

		/* ---------- خط زیرین ---------- */
		$this->kit_section( 'section_style_line', esc_html__( 'خط زیرین', 'tekto-core' ) );
		$this->add_control( 'line_show', [
			'label'        => esc_html__( 'نمایش خط', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'both',
			'options'      => [
				'both'   => esc_html__( 'هاور و لینک فعال (طرح)', 'tekto-core' ),
				'hover'  => esc_html__( 'فقط هاور', 'tekto-core' ),
				'active' => esc_html__( 'فقط لینک فعال', 'tekto-core' ),
				'none'   => esc_html__( 'بدون خط', 'tekto-core' ),
			],
			'prefix_class' => 'tk-tl-line-',
		] );
		$this->add_control( 'line_width', [
			'label'                => esc_html__( 'عرض خط', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'fixed',
			'options'              => [ 'fixed' => esc_html__( 'ثابت (طرح)', 'tekto-core' ), 'text' => esc_html__( 'هم‌اندازهٔ متن', 'tekto-core' ) ],
			'selectors_dictionary' => [ 'fixed' => '', 'text' => '--tk-tl-line-w: 100%;' ],
			'selectors'            => [ $r => '{{VALUE}}' ],
			'condition'            => [ 'line_show!' => 'none' ],
		] );
		$on = [ 'condition' => [ 'line_show!' => 'none' ] ];
		$this->kit_slider( 'line_w', esc_html__( 'عرض', 'tekto-core' ), $r, '--tk-tl-line-w: {{SIZE}}{{UNIT}};', 4, 200, [ 'px' ], [ 'condition' => [ 'line_show!' => 'none', 'line_width' => 'fixed' ] ] );
		$this->kit_slider( 'line_h', esc_html__( 'ضخامت', 'tekto-core' ), $r, '--tk-tl-line-h: {{SIZE}}{{UNIT}};', 1, 10, [ 'px' ], $on );
		$this->kit_slider( 'line_gap', esc_html__( 'فاصله تا متن', 'tekto-core' ), $r, '--tk-tl-line-gap: {{SIZE}}{{UNIT}};', 0, 40, [ 'px' ], $on );
		$this->kit_slider( 'line_radius', esc_html__( 'گردی سرها', 'tekto-core' ), $r, '--tk-tl-line-r: {{SIZE}}{{UNIT}};', 0, 10, [ 'px' ], $on );
		$this->add_control( 'line_fill', [
			'label'                => esc_html__( 'رنگ خط', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'solid',
			'options'              => [ 'solid' => esc_html__( 'تک‌رنگ (طرح)', 'tekto-core' ), 'gradient' => esc_html__( 'گرادیان رنگی', 'tekto-core' ) ],
			'selectors_dictionary' => [ 'solid' => '', 'gradient' => '--tk-tl-line-bg: linear-gradient(90deg, #ff491a, #fb2c36, #fe9a00, #00bc7d);' ],
			'selectors'            => [ $r => '{{VALUE}}' ],
			'condition'            => [ 'line_show!' => 'none' ],
		] );
		$this->kit_color( 'line_color', esc_html__( 'رنگ', 'tekto-core' ), $r, '--tk-tl-line-c', [ 'condition' => [ 'line_show!' => 'none', 'line_fill' => 'solid' ] ] );
		$this->kit_color( 'line_color_h', esc_html__( 'رنگ در هاور (اگر فرق دارد)', 'tekto-core' ), $r, '--tk-tl-line-c-h', [ 'condition' => [ 'line_show!' => 'none', 'line_fill' => 'solid' ] ] );
		$this->add_control( 'line_motion', [
			'label'                => esc_html__( 'ظاهر شدن خط', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'grow',
			'options'              => [
				'grow'  => esc_html__( 'باز شدن از وسط', 'tekto-core' ),
				'start' => esc_html__( 'کشیده شدن از شروع', 'tekto-core' ),
				'fade'  => esc_html__( 'محو', 'tekto-core' ),
				'rise'  => esc_html__( 'بالا آمدن', 'tekto-core' ),
				'none'  => esc_html__( 'بدون حرکت', 'tekto-core' ),
			],
			'selectors_dictionary' => [
				'grow'  => '',
				'start' => '--tk-tl-line-origin: var(--tk-tl-start);',
				'fade'  => '--tk-tl-line-from: none; --tk-tl-line-o: 0;',
				'rise'  => '--tk-tl-line-from: translateY(5px); --tk-tl-line-o: 0;',
				'none'  => '--tk-tl-line-t: 0s;',
			],
			'selectors'            => [ $r => '{{VALUE}}' ],
			'condition'            => [ 'line_show!' => 'none' ],
		] );
		$this->end_controls_section();
	}
}
