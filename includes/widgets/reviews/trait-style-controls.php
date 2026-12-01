<?php
namespace Tekto_Core\Widgets\Reviews;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل «نظرات کاربران» — بخش به بخش، به ترتیب کارت: فهرست، کارت،
 * سربرگ (تصویر/نام/زمان)، نشان‌ها، امتیاز، متن، پایین کارت (پاسخ و رأی)،
 * پاسخ‌ها و فرم پاسخ، دکمهٔ بیشتر، پیام بدون نظر.
 * پیش‌فرض‌های طرح در reviews.css؛ خالی = همان طرح.
 */
trait Style_Controls {

	use Style_Kit;

	private function style_controls(): void {
		$w    = '{{WRAPPER}} .tk-rv';
		$card = $w . ' .tk-rv__card';

		/* ---------- فهرست و مرتب‌سازی ---------- */
		$this->kit_section( 'st_list', esc_html__( 'فهرست و مرتب‌سازی', 'tekto-core' ) );
		$this->kit_slider( 'card_gap', esc_html__( 'فاصلهٔ کارت‌ها', 'tekto-core' ), $w, '--tk-rv-gap', 0, 80 );
		$this->kit_heading( 'st_sort_h', esc_html__( 'انتخاب مرتب‌سازی', 'tekto-core' ) );
		$this->kit_align( 'st_sort_align', esc_html__( 'جا', 'tekto-core' ), $w . ' .tk-rv__toolbar', 'justify-content: {{VALUE}};' );
		$this->kit_slider( 'st_sort_space', esc_html__( 'فاصله تا کارت‌ها', 'tekto-core' ), $w . ' .tk-rv__toolbar', 'margin-bottom', 0, 60 );
		$this->kit_typo( 'st_sort_typo', $w . ' .tk-rv__sort, ' . $w . ' .tk-rv__sort select' );
		$this->kit_color( 'st_sort_label', esc_html__( 'رنگ برچسب', 'tekto-core' ), $w . ' .tk-rv__sort' );
		$this->kit_color( 'st_sort_text', esc_html__( 'رنگ متن انتخاب', 'tekto-core' ), $w . ' .tk-rv__sort select' );
		$this->kit_box( 'st_sort', $w . ' .tk-rv__sort select', [ 'shadow' ] );
		$this->end_controls_section();

		/* ---------- کارت ---------- */
		$this->kit_section( 'st_card', esc_html__( 'کارت نظر', 'tekto-core' ) );
		$this->kit_slider( 'card_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w, '--tk-rv-pad', 0, 80 );
		$this->kit_slider( 'card_radius', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), $w, '--tk-rv-radius', 0, 60 );
		$this->kit_border_style( 'st_card_border', $card );
		$this->kit_slider( 'st_card_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $card, 'border-width', 0, 10, [ 'px' ], [ 'condition' => [ 'st_card_border!' => 'none' ] ] );

		$this->start_controls_tabs( 'st_card_tabs' );
		$this->start_controls_tab( 'st_card_normal', [ 'label' => esc_html__( 'عادی', 'tekto-core' ) ] );
		$this->kit_color( 'card_bg_c', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-rv-bg' );
		$this->kit_color( 'card_edge_c', esc_html__( 'رنگ حاشیه و خطوط', 'tekto-core' ), $w, '--tk-rv-edge' );
		$this->kit_shadow( 'st_card_shadow', $card );
		$this->end_controls_tab();
		$this->start_controls_tab( 'st_card_hover', [ 'label' => esc_html__( 'هاور', 'tekto-core' ) ] );
		$this->kit_color( 'st_card_bg_hover', esc_html__( 'پس‌زمینه', 'tekto-core' ), $card . ':hover', 'background-color' );
		$this->kit_color( 'st_card_edge_hover', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $card . ':hover', 'border-color' );
		$this->kit_shadow( 'st_card_shadow_hover', $card . ':hover' );
		$this->kit_slider( 'st_card_lift', esc_html__( 'بالا آمدن', 'tekto-core' ), $card . ':hover', 'transform: translateY(-{{SIZE}}{{UNIT}});', 0, 12 );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---------- سربرگ کارت ---------- */
		$this->kit_section( 'st_head', esc_html__( 'سربرگ: تصویر، نام و زمان', 'tekto-core' ) );
		$this->add_responsive_control( 'st_time_place', [
			'label'                => esc_html__( 'جای زمان', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'inline' => [ 'title' => esc_html__( 'کنار نام، با خط جداکننده (طرح دسکتاپ)', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
				'below'  => [ 'title' => esc_html__( 'زیر نام (طرح موبایل)', 'tekto-core' ), 'icon' => 'eicon-ellipsis-v' ],
			],
			'selectors_dictionary' => [
				'inline' => '--tk-rv-who-dir: row; --tk-rv-who-align: center; --tk-rv-time-pad: 17px; --tk-rv-sep: block;',
				'below'  => '--tk-rv-who-dir: column; --tk-rv-who-align: flex-start; --tk-rv-time-pad: 0px; --tk-rv-sep: none;',
			],
			'selectors'            => [ $w => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'st_head_gap', esc_html__( 'فاصلهٔ تصویر و نام', 'tekto-core' ), $card . ' > .tk-rv__head', 'gap', 0, 40 );

		$this->kit_heading( 'st_avatar_h', esc_html__( 'تصویر کاربر', 'tekto-core' ) );
		$this->kit_slider( 'avatar_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-rv-avatar', 20, 120 );
		$this->kit_dims( 'st_avatar_radius', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-rv__avatar', 'border-radius', [ 'px', '%' ] );
		$this->kit_border_style( 'st_avatar_border', $w . ' .tk-rv__avatar' );
		$this->kit_slider( 'st_avatar_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $w . ' .tk-rv__avatar', 'border-width', 0, 8, [ 'px' ], [ 'condition' => [ 'st_avatar_border!' => [ '', 'none' ] ] ] );
		$this->kit_color( 'st_avatar_border_c', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w . ' .tk-rv__avatar', 'border-color', [ 'condition' => [ 'st_avatar_border!' => [ '', 'none' ] ] ] );

		$this->kit_heading( 'st_staff_avatar_h', esc_html__( 'لوگوی پشتیبانی (پاسخ مدیر)', 'tekto-core' ) );
		$this->kit_color( 'st_staff_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-rv-staff-bg' );
		$this->kit_color( 'st_staff_edge', esc_html__( 'رنگ حلقه', 'tekto-core' ), $w, '--tk-rv-staff-edge' );
		$this->kit_slider( 'st_staff_ring', esc_html__( 'ضخامت حلقه', 'tekto-core' ), $w, '--tk-rv-staff-ring', 0, 8 );
		$this->kit_slider( 'st_staff_pad', esc_html__( 'فاصلهٔ لوگو تا حلقه', 'tekto-core' ), $w, '--tk-rv-staff-pad', 0, 30 );

		$this->kit_heading( 'st_name_h', esc_html__( 'نام', 'tekto-core' ) );
		$this->start_controls_tabs( 'st_name_tabs' );
		$this->start_controls_tab( 'st_name_user', [ 'label' => esc_html__( 'کاربر', 'tekto-core' ) ] );
		$this->kit_typo( 'name_typo', $w . ' .tk-rv__name' );
		$this->kit_color( 'name_color_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-rv-name' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'st_name_staff', [ 'label' => esc_html__( 'پشتیبانی', 'tekto-core' ) ] );
		$this->kit_typo( 'st_staff_name_typo', $w . ' .tk-rv__name--staff' );
		$this->kit_color( 'st_staff_name_color', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-rv-staff-name' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->kit_slider( 'st_name_gap', esc_html__( 'فاصلهٔ نام و نشان', 'tekto-core' ), $w . ' .tk-rv__line', 'column-gap', 0, 40 );

		$this->kit_heading( 'st_time_h', esc_html__( 'زمان', 'tekto-core' ) );
		$this->kit_typo( 'st_time_typo', $w . ' .tk-rv__time' );
		$this->kit_color( 'st_time_color', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-rv__time' );
		$this->kit_color( 'st_sep_color', esc_html__( 'رنگ خط جداکننده', 'tekto-core' ), $w . ' .tk-rv__time::before', 'background-color' );
		$this->end_controls_section();

		/* ---------- نشان‌ها ---------- */
		$badge = $w . ' .tk-rv__badge';
		$this->kit_section( 'st_badge', esc_html__( 'نشان‌ها (کاربر / پشتیبانی)', 'tekto-core' ) );
		$this->kit_typo( 'st_badge_typo', $badge );
		$this->kit_dims( 'st_badge_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $badge, 'padding' );
		$this->kit_dims( 'st_badge_radius', esc_html__( 'گردی', 'tekto-core' ), $badge, 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_badge_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $badge, 'border-width', 0, 6 );
		$this->start_controls_tabs( 'st_badge_tabs' );
		foreach ( [
			'user'  => [ esc_html__( 'کاربر', 'tekto-core' ), 'badge_user_c', '--tk-rv-badge-user' ],
			'staff' => [ esc_html__( 'پشتیبانی', 'tekto-core' ), 'badge_staff_c', '--tk-rv-badge-staff' ],
		] as $kind => [ $label, $old, $var ] ) {
			$this->start_controls_tab( 'st_badge_tab_' . $kind, [ 'label' => $label ] );
			$this->kit_color( $old, esc_html__( 'رنگ متن و حاشیه', 'tekto-core' ), $w, $var );
			$this->kit_color( 'st_badge_bg_' . $kind, esc_html__( 'پس‌زمینه', 'tekto-core' ), $badge . '--' . $kind, 'background-color' );
			$this->kit_color( 'st_badge_edge_' . $kind, esc_html__( 'رنگ حاشیهٔ جدا', 'tekto-core' ), $badge . '--' . $kind, 'border-color' );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---------- امتیاز ---------- */
		$score = $w . ' .tk-rv__score';
		$this->kit_section( 'st_score', esc_html__( 'امتیاز', 'tekto-core' ) );
		$this->kit_typo( 'st_score_typo', $score );
		$this->kit_color( 'st_score_color', esc_html__( 'رنگ عدد', 'tekto-core' ), $score );
		$this->kit_color( 'star_color_c', esc_html__( 'رنگ ستاره', 'tekto-core' ), $w, '--tk-rv-star' );
		$this->kit_slider( 'st_score_star', esc_html__( 'اندازهٔ ستاره', 'tekto-core' ), $w . ' .tk-rv__star', 'font-size', 8, 48 );
		$this->kit_slider( 'st_score_stroke', esc_html__( 'ضخامت خط ستارهٔ توخالی', 'tekto-core' ), $w, '--tk-star-stroke: {{SIZE}};', 1, 4, [ 'px' ], [ 'range' => [ 'px' => [ 'min' => 1, 'max' => 4, 'step' => 0.1 ] ], 'condition' => [ 'star_type' => 'outline' ] ] );
		$this->kit_slider( 'st_score_gap', esc_html__( 'فاصلهٔ ستاره و عدد', 'tekto-core' ), $score, 'gap', 0, 24 );
		$this->kit_heading( 'st_score_box_h', esc_html__( 'کادر', 'tekto-core' ) );
		$this->kit_box( 'st_score', $score );
		$this->end_controls_section();

		/* ---------- متن نظر ---------- */
		$this->kit_section( 'st_text', esc_html__( 'متن نظر', 'tekto-core' ) );
		$this->kit_typo( 'text_typo', $w . ' .tk-rv__text' );
		$this->kit_color( 'text_color_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-rv-text' );
		$this->kit_color( 'st_link_color', esc_html__( 'رنگ لینک‌ها', 'tekto-core' ), $w . ' .tk-rv__text a' );
		$this->kit_slider( 'st_text_space', esc_html__( 'فاصله از سربرگ', 'tekto-core' ), $w . ' .tk-rv__text', 'margin-top', 0, 60 );
		$this->add_responsive_control( 'st_text_align', [
			'label'     => esc_html__( 'تراز', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'start'   => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-text-align-right' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
				'justify' => [ 'title' => esc_html__( 'هم‌تراز', 'tekto-core' ), 'icon' => 'eicon-text-align-justify' ],
			],
			'selectors' => [ $w . ' .tk-rv__text' => 'text-align: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* ---------- پایین کارت ---------- */
		$foot = $w . ' .tk-rv__foot';
		$act  = $w . ' :is(.tk-rv__reply-toggle, .tk-rv__vote)';
		$this->kit_section( 'st_foot', esc_html__( 'پایین کارت: پاسخ و رأی', 'tekto-core' ) );
		$this->kit_typo( 'meta_typo', $foot );
		$this->kit_slider( 'st_foot_space', esc_html__( 'فاصله از متن', 'tekto-core' ), $foot, 'margin-top', 0, 60 );
		$this->kit_align( 'st_foot_justify', esc_html__( 'چیدمان', 'tekto-core' ), $foot, 'justify-content: {{VALUE}};' );
		$this->kit_slider( 'st_foot_icon', esc_html__( 'اندازهٔ آیکون‌ها', 'tekto-core' ), $w . ' :is(.tk-rv__reply-icon, .tk-rv__vote-icon)', 'font-size', 10, 40 );
		$this->kit_slider( 'st_votes_gap', esc_html__( 'فاصلهٔ دکمه‌های رأی', 'tekto-core' ), $w . ' .tk-rv__votes', 'gap', 0, 40 );
		$this->kit_color( 'muted_color_c', esc_html__( 'رنگ آیکون‌ها و شمارنده‌ها', 'tekto-core' ), $w, '--tk-rv-muted', [ 'separator' => 'before' ] );
		$this->start_controls_tabs( 'st_act_tabs' );
		$this->start_controls_tab( 'st_act_normal', [ 'label' => esc_html__( 'عادی', 'tekto-core' ) ] );
		$this->kit_color( 'st_act_color', esc_html__( 'رنگ متن دکمه‌ها', 'tekto-core' ), $act );
		$this->end_controls_tab();
		$this->start_controls_tab( 'st_act_hover', [ 'label' => esc_html__( 'هاور', 'tekto-core' ) ] );
		$this->kit_color( 'st_act_color_hover', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' :is(.tk-rv__reply-toggle, .tk-rv__vote):hover' );
		$this->kit_color( 'st_act_icon_hover', esc_html__( 'رنگ آیکون', 'tekto-core' ), $w . ' :is(.tk-rv__reply-toggle, .tk-rv__vote):hover :is(.tk-rv__reply-icon, .tk-rv__vote-icon)' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'st_act_active', [ 'label' => esc_html__( 'رأی من', 'tekto-core' ) ] );
		$this->kit_color( 'accent_color_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-rv-accent' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---------- پاسخ‌ها و فرم پاسخ ---------- */
		$soft = $w . ' :is(.tk-rv__reply, .tk-rv__reply-form)';
		$this->kit_section( 'st_reply', esc_html__( 'پاسخ‌ها و فرم پاسخ', 'tekto-core' ) );
		$this->kit_color( 'reply_bg_c', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-rv-soft' );
		$this->kit_border_style( 'st_reply_border', $soft );
		$this->kit_slider( 'st_reply_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $soft, 'border-width', 0, 6, [ 'px' ], [ 'condition' => [ 'st_reply_border!' => [ '', 'none' ] ] ] );
		$this->kit_color( 'st_reply_border_c', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $soft, 'border-color', [ 'condition' => [ 'st_reply_border!' => [ '', 'none' ] ] ] );
		$this->kit_dims( 'st_reply_radius', esc_html__( 'گردی', 'tekto-core' ), $soft, 'border-radius', [ 'px' ] );
		$this->kit_dims( 'st_reply_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $soft, 'padding' );
		$this->kit_slider( 'st_reply_space', esc_html__( 'فاصله از کارت', 'tekto-core' ), $soft, 'margin-top', 0, 60 );
		$this->kit_slider( 'st_reply_indent', esc_html__( 'تورفتگی پاسخ‌ها', 'tekto-core' ), $w . ' .tk-rv__replies', 'padding-inline-start', 0, 120 );

		$this->kit_heading( 'st_rform_h', esc_html__( 'فرم پاسخ', 'tekto-core' ) );
		$this->kit_typo( 'st_rform_typo', $w . ' .tk-rv__reply-form textarea' );
		$this->kit_color( 'st_rform_color', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-rv__reply-form textarea' );
		$this->kit_color( 'st_rform_ph', esc_html__( 'رنگ راهنما', 'tekto-core' ), $w . ' .tk-rv__reply-form :is(textarea, input)::placeholder' );
		$this->kit_typo( 'st_rsubmit_typo', $w . ' .tk-rv__reply-submit', esc_html__( 'دکمهٔ ثبت پاسخ', 'tekto-core' ) );
		$this->kit_color( 'st_rsubmit_color', esc_html__( 'رنگ دکمهٔ ثبت پاسخ', 'tekto-core' ), $w . ' .tk-rv__reply-submit' );
		$this->kit_color( 'st_rsubmit_hover', esc_html__( 'رنگ دکمه در هاور', 'tekto-core' ), $w . ' .tk-rv__reply-submit:hover' );
		$this->kit_color( 'st_rguest_bg', esc_html__( 'پس‌زمینهٔ فیلد نام/ایمیل', 'tekto-core' ), $w . ' .tk-rv__guest input', 'background-color' );
		$this->kit_color( 'st_rguest_edge', esc_html__( 'حاشیهٔ فیلد نام/ایمیل', 'tekto-core' ), $w . ' .tk-rv__guest input', 'border-color' );
		$this->end_controls_section();

		/* ---------- دکمهٔ نمایش بیشتر ---------- */
		$more = $w . ' .tk-rv__more';
		$this->kit_section( 'st_more', esc_html__( 'دکمهٔ نمایش بیشتر', 'tekto-core' ) );
		$this->kit_typo( 'st_more_typo', $more );
		$this->add_responsive_control( 'st_more_width', [
			'label'                => esc_html__( 'عرض و جا', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'full'   => [ 'title' => esc_html__( 'تمام‌عرض', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'start'  => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center' => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'end'    => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors_dictionary' => [
				'full'   => 'width: 100%; margin-inline: 0;',
				'start'  => 'width: auto; margin-inline: 0 auto;',
				'center' => 'width: auto; margin-inline: auto;',
				'end'    => 'width: auto; margin-inline: auto 0;',
			],
			'selectors'            => [ $more => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'st_more_space', esc_html__( 'فاصله از کارت‌ها', 'tekto-core' ), $more, 'margin-top', 0, 80 );
		$this->kit_dims( 'st_more_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $more, 'padding' );
		$this->kit_dims( 'st_more_radius', esc_html__( 'گردی', 'tekto-core' ), $more, 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_more_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $more, 'border-width', 0, 6 );
		$this->kit_states( 'st_more', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $more ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $more . ':hover' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		/* ---------- بدون نظر ---------- */
		$empty = $w . ' .tk-rv__empty';
		$this->kit_section( 'st_empty', esc_html__( 'پیام «هنوز نظری نیست»', 'tekto-core' ) );
		$this->kit_typo( 'st_empty_typo', $empty );
		$this->kit_color( 'st_empty_color', esc_html__( 'رنگ متن', 'tekto-core' ), $empty );
		$this->kit_box( 'st_empty', $empty, [ 'shadow' ] );
		$this->end_controls_section();
	}
}
