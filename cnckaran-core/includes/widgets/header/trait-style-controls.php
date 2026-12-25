<?php
namespace Cnckaran_Core\Widgets\Header;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های استایل مشترک سربرگ‌ها: چیدمان، آیکون، عنوان و توضیح، لینک.
 * به Support\Style_Kit نیاز دارد. پیش‌فرض‌ها در
 * assets/css/widgets/section-header.css.
 */
trait Style_Controls {

	private function register_head_style(): void {
		$root = '{{WRAPPER}} .ck-sh';

		$this->style_section( 'section_style_head', esc_html__( 'چیدمان', 'cnckaran-core' ) );

		$this->kit_size( 'rows_gap', esc_html__( 'فاصلهٔ سطر عنوان و فیلترها', 'cnckaran-core' ), $root, 'row-gap: {{SIZE}}{{UNIT}};' );
		$this->kit_size( 'bottom_gap', esc_html__( 'فاصلهٔ پایین سربرگ', 'cnckaran-core' ), $root, 'margin-bottom: {{SIZE}}{{UNIT}};' );
		$this->kit_size( 'icon_gap', esc_html__( 'آیکون ↔ عنوان', 'cnckaran-core' ), $root, '--ck-sh-icon-gap: {{SIZE}}{{UNIT}};', [ 0, 60 ], [ 'condition' => [ 'icon_type!' => 'none' ] ] );
		$this->kit_size( 'divider_gap_before', esc_html__( 'عنوان ↔ خط جداکننده', 'cnckaran-core' ), $root, '--ck-sh-divider-before: {{SIZE}}{{UNIT}};', [ 0, 60 ] );
		$this->kit_size( 'divider_gap_after', esc_html__( 'خط جداکننده ↔ توضیح', 'cnckaran-core' ), $root, '--ck-sh-divider-after: {{SIZE}}{{UNIT}};', [ 0, 60 ], [ 'condition' => [ 'show_divider' => 'yes' ] ] );

		$this->add_responsive_control( 'desc_display', [
			'label'                => esc_html__( 'توضیح', 'cnckaran-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'show',
			'mobile_default'       => 'below',
			'toggle'               => false,
			'options'              => [
				'show'  => [ 'title' => esc_html__( 'کنار عنوان', 'cnckaran-core' ), 'icon' => 'eicon-h-align-left' ],
				'below' => [ 'title' => esc_html__( 'زیر عنوان', 'cnckaran-core' ), 'icon' => 'eicon-v-align-bottom' ],
				'hide'  => [ 'title' => esc_html__( 'پنهان', 'cnckaran-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show'  => '--ck-sh-head: flex; --ck-sh-desc: block; --ck-sh-divider: block; --ck-sh-desc-start: var(--ck-sh-divider-before);',
				'below' => '--ck-sh-head: grid; --ck-sh-desc: block; --ck-sh-divider: none; --ck-sh-desc-start: 0px;',
				'hide'  => '--ck-sh-head: flex; --ck-sh-desc: none; --ck-sh-divider: none; --ck-sh-desc-start: 0px;',
			],
			'selectors'            => [ $root => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ پیش‌فرض موبایل زیر عنوان.', 'cnckaran-core' ),
		] );

		$this->add_responsive_control( 'link_variant', [
			'label'                => esc_html__( 'متن لینک', 'cnckaran-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'full',
			'mobile_default'       => 'short',
			'toggle'               => false,
			'options'              => [
				'full'  => [ 'title' => esc_html__( 'متن کامل', 'cnckaran-core' ), 'icon' => 'eicon-text' ],
				'short' => [ 'title' => esc_html__( 'متن کوتاه', 'cnckaran-core' ), 'icon' => 'eicon-ellipsis-h' ],
			],
			'selectors_dictionary' => [
				'full'  => '--ck-sh-link-full: inline; --ck-sh-link-short: none;',
				'short' => '--ck-sh-link-full: none; --ck-sh-link-short: inline;',
			],
			'selectors'            => [ $root => '{{VALUE}}' ],
			'condition'            => [ 'show_link' => 'yes' ],
		] );

		$this->end_controls_section();
	}

	private function register_icon_style(): void {
		$icon = '{{WRAPPER}} .ck-sh__icon';

		$this->style_section( 'section_style_icon', esc_html__( 'آیکون', 'cnckaran-core' ), [ 'icon_type!' => 'none' ] );

		$this->add_control( 'icon_look', [
			'label'        => esc_html__( 'ظاهر آماده', 'cnckaran-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'amber',
			'options'      => [
				'amber' => esc_html__( 'نارنجی (جدیدترین‌ها)', 'cnckaran-core' ),
				'soft'  => esc_html__( 'آبی ملایم (استوک، برندها)', 'cnckaran-core' ),
				'plain' => esc_html__( 'بدون قاب', 'cnckaran-core' ),
			],
			'prefix_class' => 'ck-sh-icon-',
			'description'  => esc_html__( 'تنظیم‌های زیر روی همین ظاهر می‌نشینند.', 'cnckaran-core' ),
		] );
		$this->kit_size( 'icon_size', esc_html__( 'اندازهٔ آیکون', 'cnckaran-core' ), $icon, 'font-size: {{SIZE}}{{UNIT}};', [ 6, 80 ], [ 'size_units' => [ 'px', 'em' ] ] );
		$this->kit_size( 'icon_box', esc_html__( 'اندازهٔ قاب', 'cnckaran-core' ), $icon, 'width: {{SIZE}}px; height: {{SIZE}}px;', [ 10, 120 ], [ 'size_units' => [ 'px' ] ] );
		$this->kit_color( 'icon_color', esc_html__( 'رنگ آیکون', 'cnckaran-core' ), $icon, 'color: {{VALUE}};', [ 'icons_original_colors!' => 'yes' ] );
		$this->kit_background( 'icon_bg', $icon );
		$this->kit_radius( 'icon_radius', $icon );
		$this->kit_border( 'icon_border', $icon );
		$this->kit_shadow( 'icon_shadow', $icon );
		$this->add_control( 'icons_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVGها', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای آیکون چندرنگ آپلودی.', 'cnckaran-core' ),
		] );

		$this->end_controls_section();
	}

	private function register_text_style(): void {
		$divider = '{{WRAPPER}} .ck-sh__divider';

		$this->style_section( 'section_style_text', esc_html__( 'عنوان و توضیح', 'cnckaran-core' ) );

		$this->kit_typography( 'title_typography', '{{WRAPPER}} .ck-sh__title' );
		$this->kit_color( 'title_color', esc_html__( 'رنگ عنوان', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh__title' );
		$this->kit_heading( 'heading_desc_style', esc_html__( 'توضیح', 'cnckaran-core' ) );
		$this->kit_typography( 'desc_typography', '{{WRAPPER}} .ck-sh__desc' );
		$this->kit_color( 'desc_color', esc_html__( 'رنگ توضیح', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh__desc' );

		$with = [ 'show_divider' => 'yes' ];
		$this->kit_heading( 'heading_divider_style', esc_html__( 'خط جداکننده', 'cnckaran-core' ), $with );
		$this->kit_color( 'divider_color', esc_html__( 'رنگ', 'cnckaran-core' ), $divider, 'background-color: {{VALUE}};', $with );
		$this->kit_size( 'divider_width', esc_html__( 'ضخامت', 'cnckaran-core' ), $divider, 'width: {{SIZE}}px;', [ 1, 8 ], [ 'size_units' => [ 'px' ], 'condition' => $with ] );
		$this->kit_size( 'divider_height', esc_html__( 'ارتفاع', 'cnckaran-core' ), $divider, 'height: {{SIZE}}px;', [ 4, 60 ], [ 'size_units' => [ 'px' ], 'condition' => $with ] );

		$this->end_controls_section();
	}

	private function register_link_style(): void {
		$link  = '{{WRAPPER}} .ck-sh__link';
		$hover = $link . ':hover, ' . $link . ':focus-visible';

		$this->style_section( 'section_style_link', esc_html__( 'لینک «مشاهدهٔ همه»', 'cnckaran-core' ), [ 'show_link' => 'yes' ] );

		$this->kit_typography( 'link_typography', $link );
		$this->kit_states( 'link_tabs', [
			'normal' => [ esc_html__( 'عادی', 'cnckaran-core' ), function () use ( $link ) {
				$this->kit_color( 'link_color', esc_html__( 'رنگ متن', 'cnckaran-core' ), $link );
				$this->kit_color( 'link_icon_color', esc_html__( 'رنگ آیکون', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh__link-icon' );
				$this->kit_color( 'link_bg', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $link, 'background-color: {{VALUE}};' );
			} ],
			'hover'  => [ esc_html__( 'هاور', 'cnckaran-core' ), function () use ( $hover, $link ) {
				$this->kit_color( 'link_color_hover', esc_html__( 'رنگ متن', 'cnckaran-core' ), $hover );
				$this->kit_color( 'link_icon_color_hover', esc_html__( 'رنگ آیکون', 'cnckaran-core' ), $link . ':hover .ck-sh__link-icon' );
				$this->kit_color( 'link_bg_hover', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $hover, 'background-color: {{VALUE}};' );
				$this->kit_color( 'link_edge_hover', esc_html__( 'رنگ حاشیه', 'cnckaran-core' ), $hover, 'border-color: {{VALUE}};' );
			} ],
		] );
		$this->kit_size( 'link_icon_size', esc_html__( 'اندازهٔ آیکون', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh__link-icon', 'font-size: {{SIZE}}{{UNIT}};', [ 6, 60 ], [ 'size_units' => [ 'px', 'em' ], 'separator' => 'before' ] );
		$this->kit_size( 'link_gap', esc_html__( 'فاصلهٔ آیکون', 'cnckaran-core' ), $link, 'gap: {{SIZE}}{{UNIT}};', [ 0, 40 ] );
		$this->kit_size( 'link_shift', esc_html__( 'جابه‌جایی آیکون هنگام هاور', 'cnckaran-core' ), '{{WRAPPER}} .ck-sh', '--ck-sh-link-shift: {{SIZE}}px;', [ 0, 16 ], [ 'size_units' => [ 'px' ] ] );
		$this->kit_padding( 'link_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $link );
		$this->kit_radius( 'link_radius', $link );
		$this->kit_border( 'link_border', $link );

		$this->end_controls_section();
	}
}
