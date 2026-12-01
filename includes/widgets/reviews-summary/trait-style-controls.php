<?php
namespace Tekto_Core\Widgets\Reviews_Summary;

use Elementor\Controls_Manager;
use Tekto_Core\Widgets\Reviews\Style_Kit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل «خلاصه و ثبت نظر» — به ترتیب چیزی که دیده می‌شود: عنوان، قاب
 * امتیاز، عدد و تعداد، ستاره‌ها، دکمه، و پنجرهٔ ثبت نظر (بخش به بخش).
 * پیش‌فرض‌های طرح در reviews.css؛ خالی گذاشتن هر کنترل = همان طرح.
 */
trait Style_Controls {

	use Style_Kit;

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-rvs';

		/* ---------- عنوان ---------- */
		$this->kit_section( 'st_title', esc_html__( 'عنوان', 'tekto-core' ), [ 'show_title' => 'yes' ] );
		$this->kit_typo( 'title_typo', $w . ' .tk-rvs__title' );
		$this->kit_color( 'title_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-rvs__title' );
		$this->kit_align( 'st_title_align', esc_html__( 'جا', 'tekto-core' ), $w . ' .tk-rvs__title', 'justify-content: {{VALUE}};' );
		$this->kit_slider( 'st_title_space', esc_html__( 'فاصله تا قاب', 'tekto-core' ), $w . ' .tk-rvs__title', 'margin-bottom', 0, 100 );

		$this->kit_heading( 'st_dot_h', esc_html__( 'نقطهٔ کنار عنوان', 'tekto-core' ) );
		$this->add_control( 'st_dot_off', [
			'label'     => esc_html__( 'بدون نقطه', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'selectors' => [ $w . ' .tk-rvs__dot' => 'display: none;' ],
		] );
		$this->kit_color( 'dot_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-rvs-dot', [ 'condition' => [ 'st_dot_off' => '' ] ] );
		$this->kit_slider( 'st_dot_size', esc_html__( 'اندازه', 'tekto-core' ), $w . ' .tk-rvs__dot', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 2, 30, [ 'px' ], [ 'condition' => [ 'st_dot_off' => '' ] ] );
		$this->kit_slider( 'st_dot_gap', esc_html__( 'فاصله تا متن', 'tekto-core' ), $w . ' .tk-rvs__title', 'gap', 0, 40, [ 'px' ], [ 'condition' => [ 'st_dot_off' => '' ] ] );
		$this->end_controls_section();

		/* ---------- قاب امتیاز ---------- */
		$this->kit_section( 'st_frame', esc_html__( 'قاب امتیاز', 'tekto-core' ) );
		$this->add_control( 'st_frame_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'در چیدمان «کارت» کادر امتیاز است و در چیدمان «نواری» کل نوار (امتیاز + دکمه).', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );
		$this->kit_color( 'st_frame_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-rvs-frame-bg' );
		$this->kit_border_style( 'st_frame_border', $w, '--tk-rvs-frame-style' );
		$this->kit_slider( 'st_frame_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $w, '--tk-rvs-frame-w', 0, 10, [ 'px' ], [ 'condition' => [ 'st_frame_border!' => 'none' ] ] );
		$this->kit_color( 'edge_c', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w, '--tk-rvs-edge', [ 'condition' => [ 'st_frame_border!' => 'none' ] ] );
		$this->kit_slider( 'radius', esc_html__( 'گردی گوشه‌ها (قاب و دکمه)', 'tekto-core' ), $w, '--tk-rvs-radius', 0, 60 );
		$this->kit_dims( 'st_frame_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w, '--tk-rvs-frame-pad' );
		$this->kit_shadow( 'st_frame_shadow', $w, '--tk-rvs-frame-shadow' );
		$this->kit_align( 'st_frame_align', esc_html__( 'جای محتوا', 'tekto-core' ), $w . ' .tk-rvs__box', 'align-items: {{VALUE}};' );
		$this->kit_slider( 'st_frame_rows', esc_html__( 'فاصلهٔ امتیاز و ستاره‌ها', 'tekto-core' ), $w . ' .tk-rvs__box', 'gap', 0, 60 );
		$this->kit_slider( 'st_frame_btn_gap', esc_html__( 'فاصلهٔ قاب و دکمه', 'tekto-core' ), $w . ' .tk-rvs__main', 'gap', 0, 80 );
		$this->end_controls_section();

		/* ---------- عدد و تعداد ---------- */
		$this->kit_section( 'st_score', esc_html__( 'عدد امتیاز و تعداد', 'tekto-core' ) );
		$this->kit_heading( 'st_avg_h', esc_html__( 'عدد امتیاز', 'tekto-core' ) );
		$this->kit_typo( 'avg_typo', $w . ' .tk-rvs__avg' );
		$this->kit_color( 'st_avg_color', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-rvs__avg' );
		$this->kit_heading( 'st_count_h', esc_html__( 'متن تعداد', 'tekto-core' ) );
		$this->kit_typo( 'st_count_typo', $w . ' .tk-rvs__count' );
		$this->kit_color( 'muted_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-rvs-muted' );
		$this->kit_slider( 'st_score_gap', esc_html__( 'فاصلهٔ عدد و متن', 'tekto-core' ), $w . ' .tk-rvs__summary', 'gap', 0, 40, [ 'px' ], [ 'separator' => 'before' ] );
		$this->add_responsive_control( 'st_score_order', [
			'label'     => esc_html__( 'ترتیب', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'row'         => [ 'title' => esc_html__( 'عدد، بعد متن', 'tekto-core' ), 'icon' => 'eicon-arrow-left' ],
				'row-reverse' => [ 'title' => esc_html__( 'متن، بعد عدد', 'tekto-core' ), 'icon' => 'eicon-arrow-right' ],
				'column'      => [ 'title' => esc_html__( 'زیر هم', 'tekto-core' ), 'icon' => 'eicon-arrow-down' ],
			],
			'selectors' => [ $w . ' .tk-rvs__summary' => 'flex-direction: {{VALUE}};' ],
		] );
		$this->kit_color( 'st_empty_color', esc_html__( 'رنگ متن «هنوز نظری نیست»', 'tekto-core' ), $w . ' .tk-rvs__summary.is-empty .tk-rvs__count', 'color', [ 'separator' => 'before' ] );
		$this->end_controls_section();

		/* ---------- ستاره‌ها ---------- */
		$this->kit_section( 'st_stars', esc_html__( 'ستاره‌ها', 'tekto-core' ) );
		$this->kit_color( 'star_c', esc_html__( 'رنگ ستارهٔ پر', 'tekto-core' ), $w, '--tk-rvs-star' );
		$this->kit_color( 'st_star_empty', esc_html__( 'رنگ ستارهٔ خالی', 'tekto-core' ), $w . ' .tk-rvs__s-empty' );
		$this->kit_slider( 'star_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-rvs-star-size', 8, 60 );
		$this->kit_slider( 'st_star_stroke', esc_html__( 'ضخامت خط ستارهٔ توخالی', 'tekto-core' ), $w . ', #tk-rvm-{{ID}}', '--tk-star-stroke: {{SIZE}};', 1, 4, [ 'px' ], [ 'range' => [ 'px' => [ 'min' => 1, 'max' => 4, 'step' => 0.1 ] ], 'condition' => [ 'star_type' => 'outline' ] ] );
		$this->kit_slider( 'st_star_gap', esc_html__( 'فاصلهٔ ستاره‌ها', 'tekto-core' ), $w . ' .tk-rvs__stars', 'gap', 0, 30 );
		$this->kit_slider( 'st_one_size', esc_html__( 'اندازهٔ تک‌ستاره (چیدمان نواری)', 'tekto-core' ), $w . ' .tk-rvs__star-one', 'font-size', 8, 60, [ 'px' ], [ 'separator' => 'before' ] );
		$this->end_controls_section();

		/* ---------- دکمهٔ ثبت نظر ---------- */
		$btn = $w . ' .tk-rvs__open';
		$this->kit_section( 'st_btn', esc_html__( 'دکمهٔ ثبت نظر', 'tekto-core' ), [ 'show_button' => 'yes' ] );
		$this->kit_typo( 'btn_typo', $btn );
		$this->kit_color( 'accent_c', esc_html__( 'رنگ اصلی دکمه', 'tekto-core' ), $w, '--tk-rvs-accent', [ 'description' => esc_html__( 'متن، آیکون و حاشیه؛ برای هر حالت جدا از تب‌های پایین.', 'tekto-core' ) ] );
		$this->add_responsive_control( 'st_btn_width', [
			'label'                => esc_html__( 'عرض', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'full' => [ 'title' => esc_html__( 'تمام‌عرض', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'auto' => [ 'title' => esc_html__( 'به اندازهٔ متن', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
			],
			'selectors_dictionary' => [ 'full' => 'flex-grow: 1; align-self: stretch;', 'auto' => 'flex-grow: 0; align-self: center;' ],
			'selectors'            => [ $btn => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'btn_height', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-rvs-btn-height', 24, 120 );
		$this->kit_dims( 'st_btn_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $btn, 'padding' );
		$this->kit_dims( 'st_btn_radius', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), $btn, 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_btn_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $btn, 'border-width', 0, 10 );

		$this->kit_states( 'st_btn', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $btn ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $btn . ':hover, ' . $btn . ':focus-visible' ],
		], [ 'color', 'bg', 'border', 'icon', 'shadow' ], '%s .tk-rvs__plus' );

		$this->kit_heading( 'st_btn_icon_h', esc_html__( 'آیکون +', 'tekto-core' ) );
		$this->add_control( 'st_btn_icon_off', [
			'label'     => esc_html__( 'بدون آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'selectors' => [ $btn . ' .tk-rvs__plus' => 'display: none;' ],
		] );
		$this->kit_slider( 'st_btn_icon_size', esc_html__( 'اندازه', 'tekto-core' ), $btn . ' .tk-rvs__plus', 'font-size', 8, 48, [ 'px' ], [ 'condition' => [ 'st_btn_icon_off' => '' ] ] );
		$this->kit_slider( 'st_btn_icon_gap', esc_html__( 'فاصله تا متن', 'tekto-core' ), $btn, 'gap', 0, 40, [ 'px' ], [ 'condition' => [ 'st_btn_icon_off' => '' ] ] );
		$this->add_control( 'st_btn_icon_spin', [
			'label'     => esc_html__( 'چرخش آیکون در هاور', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'selectors' => [ $btn . ':hover .tk-rvs__plus' => 'transform: rotate(90deg);' ],
			'condition' => [ 'st_btn_icon_off' => '' ],
		] );
		$this->end_controls_section();

		$this->modal_style_controls();
	}

	/** پنجره به body منتقل می‌شود؛ پس selectorها با شناسهٔ خودش (#tk-rvm-{{ID}}) */
	private function modal_style_controls(): void {
		$m = '#tk-rvm-{{ID}}';

		$this->kit_section( 'st_modal', esc_html__( 'پنجرهٔ ثبت نظر: قاب', 'tekto-core' ), [ 'show_button' => 'yes' ] );
		$this->kit_color( 'st_modal_overlay', esc_html__( 'رنگ پشت پنجره', 'tekto-core' ), $m . ' .tk-rvm__backdrop', 'background-color' );
		$this->add_control( 'st_modal_blur', [
			'label'     => esc_html__( 'محو کردن صفحه پشت پنجره', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'selectors' => [ $m . ' .tk-rvm__backdrop' => 'backdrop-filter: blur({{SIZE}}px); -webkit-backdrop-filter: blur({{SIZE}}px);' ],
		] );
		$this->kit_slider( 'st_modal_width', esc_html__( 'عرض پنجره', 'tekto-core' ), $m . ' .tk-rvm__panel', 'width: min({{SIZE}}{{UNIT}}, 100%);', 280, 1000, [ 'px', 'vw' ], [ 'separator' => 'before' ] );
		$this->kit_box( 'st_panel', $m . ' .tk-rvm__panel', [ 'border' ] );
		$this->add_control( 'st_modal_center', [
			'label'       => esc_html__( 'در موبایل هم وسط صفحه', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'خاموش = از پایین صفحه باز می‌شود (طرح موبایل).', 'tekto-core' ),
			'selectors'   => [
				'(mobile)' . $m                    => 'align-items: center; padding: 16px;',
				'(mobile)' . $m . ' .tk-rvm__panel' => 'border-radius: 16px; max-height: calc(100vh - 32px);',
			],
			'separator'   => 'before',
		] );

		$this->kit_heading( 'st_mhead_h', esc_html__( 'عنوان و جداکننده', 'tekto-core' ) );
		$this->kit_typo( 'st_mtitle_typo', $m . ' .tk-rvm__title' );
		$this->kit_color( 'st_mtitle_color', esc_html__( 'رنگ عنوان', 'tekto-core' ), $m . ' .tk-rvm__title' );
		$this->kit_border_style( 'st_mdiv_style', $m . ' .tk-rvm__head', 'border-bottom-style' );
		$this->kit_color( 'st_mdiv_color', esc_html__( 'رنگ جداکننده', 'tekto-core' ), $m . ' .tk-rvm__head', 'border-bottom-color', [ 'condition' => [ 'st_mdiv_style!' => 'none' ] ] );
		$this->kit_slider( 'st_mdiv_space', esc_html__( 'فاصلهٔ زیر عنوان', 'tekto-core' ), $m . ' .tk-rvm__head', 'padding-bottom', 0, 60 );

		$this->kit_heading( 'st_close_h', esc_html__( 'دکمهٔ بستن', 'tekto-core' ) );
		$this->kit_slider( 'st_close_size', esc_html__( 'اندازهٔ دکمه', 'tekto-core' ), $m . ' .tk-rvm__close', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 24, 80 );
		$this->kit_slider( 'st_close_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $m . ' .tk-rvm__close', 'font-size', 8, 40 );
		$this->kit_dims( 'st_close_radius', esc_html__( 'گردی', 'tekto-core' ), $m . ' .tk-rvm__close', 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_close', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $m . ' .tk-rvm__close' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $m . ' .tk-rvm__close:hover' ],
		] );

		$this->kit_heading( 'st_post_h', esc_html__( 'تصویر و عنوان نوشته', 'tekto-core' ) );
		$this->kit_slider( 'st_thumb_size', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $m . ' .tk-rvm__thumb-box', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 24, 160 );
		$this->kit_dims( 'st_thumb_radius', esc_html__( 'گردی تصویر', 'tekto-core' ), $m . ' .tk-rvm__thumb-box', 'border-radius', [ 'px', '%' ] );
		$this->kit_typo( 'st_post_typo', $m . ' .tk-rvm__name' );
		$this->kit_color( 'st_post_color', esc_html__( 'رنگ عنوان نوشته', 'tekto-core' ), $m . ' .tk-rvm__name' );
		$this->end_controls_section();

		/* فیلدها */
		$f = $m . ' :is(.tk-rvm__input, .tk-rvm__text)';
		$this->kit_section( 'st_fields', esc_html__( 'پنجرهٔ ثبت نظر: فیلدها و ستاره‌ها', 'tekto-core' ), [ 'show_button' => 'yes' ] );
		$this->kit_typo( 'st_field_typo', $f );
		$this->kit_slider( 'st_field_height', esc_html__( 'ارتفاع نام و ایمیل', 'tekto-core' ), $m . ' .tk-rvm__input', 'height', 32, 90 );
		$this->kit_slider( 'st_text_height', esc_html__( 'ارتفاع متن نظر', 'tekto-core' ), $m . ' .tk-rvm__text', 'min-height', 60, 400 );
		$this->kit_dims( 'st_field_radius', esc_html__( 'گردی', 'tekto-core' ), $f . ', ' . $m . ' .tk-rvm__rating', 'border-radius', [ 'px' ] );
		$this->kit_slider( 'st_field_gap', esc_html__( 'فاصلهٔ فیلدها', 'tekto-core' ), $m . ' .tk-rvm__form', 'gap', 0, 60 );
		$this->kit_states( 'st_field', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $f ],
			'focus'  => [ esc_html__( 'فوکوس / پر شده', 'tekto-core' ), $m . ' :is(.tk-rvm__input, .tk-rvm__text):focus, ' . $m . ' .tk-rvm__input:not(:placeholder-shown)' ],
		] );
		$this->kit_color( 'st_label_color', esc_html__( 'رنگ برچسب و راهنما', 'tekto-core' ), $m . ' .tk-rvm__label, ' . $m . ' .tk-rvm__text::placeholder, ' . $m . ' .tk-rvm__input:focus::placeholder', 'color', [ 'separator' => 'before' ] );
		$this->kit_color( 'st_label_active', esc_html__( 'رنگ برچسب روی لبه', 'tekto-core' ), $m . ' .tk-rvm__input:is(:focus, :not(:placeholder-shown)) + .tk-rvm__label' );

		$this->kit_heading( 'st_pick_h', esc_html__( 'انتخاب ستاره', 'tekto-core' ) );
		$this->kit_color( 'st_pick_color', esc_html__( 'رنگ ستاره', 'tekto-core' ), $m, '--tk-rv-star' );
		$this->kit_color( 'st_pick_off', esc_html__( 'رنگ ستارهٔ انتخاب‌نشده (آیکون دلخواه)', 'tekto-core' ), $m, '--tk-rvm-star-off', [ 'condition' => [ 'star_type' => 'custom' ] ] );
		$this->kit_slider( 'st_pick_size', esc_html__( 'اندازه', 'tekto-core' ), $m . ' .tk-rvm__stars label', 'font-size', 12, 60 );
		$this->kit_slider( 'st_pick_gap', esc_html__( 'فاصله', 'tekto-core' ), $m . ' .tk-rvm__stars', 'gap', 0, 40 );
		$this->kit_color( 'st_pick_bg', esc_html__( 'پس‌زمینهٔ کادر', 'tekto-core' ), $m . ' .tk-rvm__rating', 'background-color' );
		$this->kit_color( 'st_pick_edge', esc_html__( 'حاشیهٔ کادر', 'tekto-core' ), $m . ' .tk-rvm__rating', 'border-color' );
		$this->kit_align( 'st_pick_align', esc_html__( 'جا', 'tekto-core' ), $m . ' .tk-rvm__stars', 'justify-content: {{VALUE}};' );
		$this->end_controls_section();

		/* دکمه‌ها و پیام */
		$this->kit_section( 'st_mbtn', esc_html__( 'پنجرهٔ ثبت نظر: دکمه‌ها و پیام', 'tekto-core' ), [ 'show_button' => 'yes' ] );
		$b = $m . ' :is(.tk-rvm__submit, .tk-rvm__cancel)';
		$this->kit_typo( 'st_mbtn_typo', $b );
		$this->kit_slider( 'st_mbtn_height', esc_html__( 'ارتفاع', 'tekto-core' ), $b, 'height', 32, 90 );
		$this->kit_slider( 'st_mbtn_minw', esc_html__( 'حداقل عرض', 'tekto-core' ), $b, 'min-width', 60, 300 );
		$this->kit_dims( 'st_mbtn_radius', esc_html__( 'گردی', 'tekto-core' ), $b, 'border-radius', [ 'px', '%' ] );
		$this->add_responsive_control( 'st_mbtn_layout', [
			'label'                => esc_html__( 'چیدمان دکمه‌ها', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start' => [ 'title' => esc_html__( 'کنار هم، اول ردیف', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'end'   => [ 'title' => esc_html__( 'کنار هم، آخر ردیف', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'fill'  => [ 'title' => esc_html__( 'تمام‌عرض، کنار هم', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors_dictionary' => [
				'start' => '--tk-rvm-btn-justify: flex-start; --tk-rvm-btn-grow: 0;',
				'end'   => '--tk-rvm-btn-justify: flex-end; --tk-rvm-btn-grow: 0;',
				'fill'  => '--tk-rvm-btn-justify: stretch; --tk-rvm-btn-grow: 1;',
			],
			'selectors'            => [ $m => '{{VALUE}}' ],
		] );

		$this->kit_heading( 'st_submit_h', esc_html__( 'دکمهٔ ثبت', 'tekto-core' ) );
		$this->kit_states( 'st_submit', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $m . ' .tk-rvm__submit' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $m . ' .tk-rvm__submit:hover' ],
		] );
		$this->kit_heading( 'st_cancel_h', esc_html__( 'دکمهٔ انصراف', 'tekto-core' ) );
		$this->kit_states( 'st_cancel', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $m . ' .tk-rvm__cancel' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $m . ' .tk-rvm__cancel:hover' ],
		] );

		$this->kit_heading( 'st_msg_h', esc_html__( 'پیام‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_msg_typo', $m . ' .tk-rvm__msg' );
		$this->kit_color( 'st_msg_ok', esc_html__( 'رنگ موفقیت', 'tekto-core' ), $m . ' .tk-rvm__msg.is-ok' );
		$this->kit_color( 'st_msg_err', esc_html__( 'رنگ خطا', 'tekto-core' ), $m . ' .tk-rvm__msg.is-error, ' . $m . ' .tk-rvm__rating.is-invalid', 'color: {{VALUE}}; border-color: {{VALUE}};' );
		$this->end_controls_section();
	}
}
