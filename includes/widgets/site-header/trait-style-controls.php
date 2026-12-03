<?php
namespace Tekto_Core\Widgets\Site_Header;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب استایل «هدر سایت».
 *
 * پنجرهٔ جستجو، منوی کشویی حساب در موبایل و نوار پایین به body منتقل
 * می‌شوند (تا داخل هدر چسبان یا بخش ترنسفرم‌شده گیر نکنند)؛ selector آن‌ها
 * .tk-hdp-{{ID}} است و متغیرهای رنگ روی هر دو گذاشته می‌شوند.
 */
trait Style_Controls {

	private function style_controls(): void {
		$w   = '{{WRAPPER}} .tk-hd';
		$p   = '.tk-hdp-{{ID}}';
		$all = $w . ', ' . $p;

		/* رنگ‌های پایه */
		$this->kit_section( 'st_colors', esc_html__( 'رنگ‌های پایه', 'tekto-core' ) );
		foreach ( [
			'accent'  => esc_html__( 'رنگ اصلی (نارنجی)', 'tekto-core' ),
			'text'    => esc_html__( 'متن', 'tekto-core' ),
			'muted'   => esc_html__( 'متن کم‌رنگ', 'tekto-core' ),
			'line'    => esc_html__( 'خط و حاشیه', 'tekto-core' ),
			'soft'    => esc_html__( 'پس‌زمینهٔ کم‌رنگ', 'tekto-core' ),
			'ok'      => esc_html__( 'سبز (شمارنده و دکمهٔ خرید)', 'tekto-core' ),
			'danger'  => esc_html__( 'قرمز (حذف، خروج، تخفیف)', 'tekto-core' ),
			'bar'     => esc_html__( 'نوار کنار عنوان گروه‌ها', 'tekto-core' ),
			'surface' => esc_html__( 'پس‌زمینهٔ پنجره‌ها', 'tekto-core' ),
			'overlay' => esc_html__( 'لایهٔ تیرهٔ پشت پنجره‌ها', 'tekto-core' ),
		] as $k => $label ) {
			$this->kit_color( 'st_c_' . $k, $label, $all, '--tk-hd-' . $k );
		}
		$this->end_controls_section();

		/* هدر */
		$this->kit_section( 'st_bar', esc_html__( 'نوار هدر', 'tekto-core' ) );
		$this->kit_heading( 'st_bar_dh', esc_html__( 'دسکتاپ', 'tekto-core' ) );
		$this->kit_slider( 'st_bar_h', esc_html__( 'حداقل ارتفاع', 'tekto-core' ), $w . ' .tk-hd__bar--d', 'min-height', 40, 160 );
		$this->kit_slider( 'st_bar_gap', esc_html__( 'فاصلهٔ بخش‌ها', 'tekto-core' ), $w . ' .tk-hd__bar--d', '--tk-hd-gap: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->kit_dims( 'st_bar_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-hd__bar--d', 'padding', [ 'px', '%' ] );
		$this->kit_slider( 'st_logo_w', esc_html__( 'عرض لوگو', 'tekto-core' ), $w . ' .tk-hd__bar--d .tk-hd__logo', '--tk-hd-logo: {{SIZE}}{{UNIT}};', 40, 400 );
		$this->add_control( 'st_hide_seps', [ 'label' => esc_html__( 'پنهان کردن خط‌های جداکننده', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'selectors' => [ $w . ' .tk-hd__sep' => 'display: none;' ] ] );
		$this->kit_color( 'st_sep_c', esc_html__( 'رنگ جداکننده', 'tekto-core' ), $w, '--tk-hd-sep', [ 'condition' => [ 'st_hide_seps' => '' ] ] );
		$this->kit_slider( 'st_sep_h', esc_html__( 'ارتفاع جداکننده', 'tekto-core' ), $w, '--tk-hd-sep-h: {{SIZE}}{{UNIT}};', 8, 80, [ 'px' ], [ 'condition' => [ 'st_hide_seps' => '' ] ] );
		$this->kit_heading( 'st_bar_mh', esc_html__( 'موبایل', 'tekto-core' ) );
		$this->kit_slider( 'st_mbar_gap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $w . ' .tk-hd__bar--m', 'row-gap', 0, 60 );
		$this->kit_dims( 'st_mbar_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-hd__bar--m', 'padding', [ 'px', '%' ] );
		$this->kit_slider( 'st_mlogo_w', esc_html__( 'عرض لوگو', 'tekto-core' ), $w . ' .tk-hd__bar--m .tk-hd__logo', '--tk-hd-logo: {{SIZE}}{{UNIT}};', 40, 300 );
		$this->end_controls_section();

		/* دکمه‌های آیکونی */
		$this->kit_section( 'st_btn', esc_html__( 'دکمه‌های آیکونی', 'tekto-core' ) );
		$b = $all . ' .tk-hd__btn';
		$this->kit_slider( 'st_btn_s', esc_html__( 'اندازه', 'tekto-core' ), $all, '--tk-hd-btn: {{SIZE}}{{UNIT}};', 32, 90 );
		$this->kit_slider( 'st_btn_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $all, '--tk-hd-btn-icon: {{SIZE}}{{UNIT}};', 12, 48 );
		$this->kit_dims( 'st_btn_r', esc_html__( 'گردی', 'tekto-core' ), $b, 'border-radius', [ 'px', '%' ] );
		$this->kit_border_style( 'st_btn_border', $b );
		$this->kit_dims( 'st_btn_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $b, 'border-width', [ 'px' ] );
		$this->kit_states( 'st_btn', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $b ],
			'h' => [ esc_html__( 'هاور / باز', 'tekto-core' ), $b . ':hover, ' . $all . ' .tk-hd__btn[aria-expanded="true"]' ],
		] );
		$this->kit_heading( 'st_count_h', esc_html__( 'شمارندهٔ سبد', 'tekto-core' ) );
		$this->kit_color( 'st_count_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $all . ' .tk-hd__count', 'background-color' );
		$this->kit_color( 'st_count_c', esc_html__( 'رنگ', 'tekto-core' ), $all . ' .tk-hd__count' );
		$this->kit_slider( 'st_count_s', esc_html__( 'اندازه', 'tekto-core' ), $all . ' .tk-hd__count', 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 12, 40 );
		$this->kit_dims( 'st_count_r', esc_html__( 'گردی', 'tekto-core' ), $all . ' .tk-hd__count', 'border-radius', [ 'px', '%' ] );
		$this->kit_typo( 'st_count_t', $all . ' .tk-hd__count' );
		$this->end_controls_section();

		/* دسته‌بندی کالاها */
		$this->kit_section( 'st_cats', esc_html__( 'دسته‌بندی کالاها', 'tekto-core' ), [ 'cats' => 'yes' ] );
		$t = $w . ' .tk-hd__cats-btn';
		$this->kit_typo( 'st_cats_t', $t );
		$this->kit_color( 'st_cats_c', esc_html__( 'رنگ', 'tekto-core' ), $t );
		$this->kit_color( 'st_cats_oc', esc_html__( 'رنگ باز', 'tekto-core' ), $t . '[aria-expanded="true"], ' . $t . ':hover' );
		$this->kit_color( 'st_cats_ic', esc_html__( 'رنگ آیکون', 'tekto-core' ), $t . ' .tk-hd__cats-icon' );
		$this->kit_slider( 'st_cats_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $t . ' .tk-hd__cats-icon', 'font-size', 10, 40 );
		$this->kit_color( 'st_cats_ul', esc_html__( 'رنگ خط زیر (باز)', 'tekto-core' ), $t, '--tk-hd-underline' );
		$this->end_controls_section();

		/* مگامنو */
		$this->kit_section( 'st_mega', esc_html__( 'پنل دسته‌ها (دسکتاپ)', 'tekto-core' ), [ 'cats' => 'yes' ] );
		$m = $w . ' .tk-hd__mega';
		$this->kit_slider( 'st_mega_off', esc_html__( 'فاصله از هدر', 'tekto-core' ), $m, '--tk-hd-drop: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_box( 'st_mega_box', $m );
		$this->kit_heading( 'st_chip_h', esc_html__( 'دسته‌های اصلی', 'tekto-core' ) );
		$c = $m . ' .tk-hd__chip';
		$this->kit_typo( 'st_chip_t', $c );
		$this->kit_slider( 'st_chip_gap', esc_html__( 'فاصله', 'tekto-core' ), $m . ' .tk-hd__chips', 'gap', 0, 40 );
		$this->kit_slider( 'st_chip_img', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $all, '--tk-hd-cat-img: {{SIZE}}{{UNIT}};', 16, 80 );
		$this->kit_dims( 'st_chip_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $c, 'padding', [ 'px' ] );
		$this->kit_dims( 'st_chip_r', esc_html__( 'گردی', 'tekto-core' ), $c, 'border-radius', [ 'px' ] );
		$this->kit_states( 'st_chip', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $c ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), $c . ':hover' ],
			'a' => [ esc_html__( 'فعال', 'tekto-core' ), $c . '.is-active' ],
		] );
		$this->kit_heading( 'st_sub_h', esc_html__( 'کادر زیردسته‌ها', 'tekto-core' ) );
		$this->kit_box( 'st_sub_box', $m . ' .tk-hd__sub' );
		$this->add_responsive_control( 'st_cols', [ 'label' => esc_html__( 'تعداد ستون', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 8, 'selectors' => [ $m => '--tk-hd-cols: {{VALUE}};' ] ] );
		$this->kit_slider( 'st_cols_gap', esc_html__( 'فاصلهٔ ستون‌ها', 'tekto-core' ), $m . ' .tk-hd__groups', 'column-gap', 0, 120 );
		$this->end_controls_section();

		/* گروه‌ها و لینک‌ها (دسکتاپ و موبایل) */
		$this->kit_section( 'st_groups', esc_html__( 'گروه‌ها و لینک‌ها', 'tekto-core' ), [ 'cats' => 'yes' ] );
		$this->kit_typo( 'st_all_t', $all . ' .tk-hd__all', esc_html__( 'لینک «همه»', 'tekto-core' ) );
		$this->kit_color( 'st_all_c', esc_html__( 'رنگ لینک «همه»', 'tekto-core' ), $all . ' .tk-hd__all' );
		$this->kit_typo( 'st_gt_t', $all . ' .tk-hd__group-title', esc_html__( 'عنوان گروه', 'tekto-core' ) );
		$this->kit_color( 'st_gt_c', esc_html__( 'رنگ عنوان گروه', 'tekto-core' ), $all . ' .tk-hd__group-title' );
		$this->kit_slider( 'st_gt_bw', esc_html__( 'ضخامت نوار کنار عنوان', 'tekto-core' ), $all, '--tk-hd-bar-w: {{SIZE}}{{UNIT}};', 0, 10 );
		$this->kit_typo( 'st_gl_t', $all . ' .tk-hd__group-link', esc_html__( 'لینک', 'tekto-core' ) );
		$this->kit_color( 'st_gl_c', esc_html__( 'رنگ لینک', 'tekto-core' ), $all . ' .tk-hd__group-link' );
		$this->kit_color( 'st_gl_hc', esc_html__( 'رنگ لینک (هاور)', 'tekto-core' ), $all . ' .tk-hd__group-link:hover' );
		$this->kit_slider( 'st_gl_gap', esc_html__( 'فاصلهٔ لینک‌ها', 'tekto-core' ), $all . ' .tk-hd__group-links', 'gap', 0, 40 );
		$this->end_controls_section();

		/* فیلد جستجو */
		$this->kit_section( 'st_field', esc_html__( 'فیلد جستجو', 'tekto-core' ), [ 'search' => 'yes' ] );
		$f = $all . ' .tk-hd__field';
		$this->kit_slider( 'st_field_w', esc_html__( 'عرض (دسکتاپ)', 'tekto-core' ), $w . ' .tk-hd__bar--d .tk-hd__field', 'width', 160, 900, [ 'px', '%' ] );
		$this->kit_slider( 'st_field_h', esc_html__( 'ارتفاع', 'tekto-core' ), $all, '--tk-hd-field: {{SIZE}}{{UNIT}};', 32, 90 );
		$this->kit_dims( 'st_field_r', esc_html__( 'گردی', 'tekto-core' ), $f, 'border-radius', [ 'px' ] );
		$this->kit_typo( 'st_field_t', $f . ', ' . $all . ' .tk-hd__input' );
		$this->kit_color( 'st_field_c', esc_html__( 'رنگ متن', 'tekto-core' ), $all . ' .tk-hd__input' );
		$this->kit_color( 'st_field_pc', esc_html__( 'رنگ متن راهنما', 'tekto-core' ), $all, '--tk-hd-placeholder' );
		$this->kit_color( 'st_field_ic', esc_html__( 'رنگ آیکون', 'tekto-core' ), $f . ' .tk-hd__field-icon' );
		$this->kit_color( 'st_field_bg', esc_html__( 'پس‌زمینه (دسکتاپ)', 'tekto-core' ), $w . ' .tk-hd__bar--d .tk-hd__field, ' . $p . ' .tk-hd__field', 'background-color' );
		$this->kit_color( 'st_field_mbg', esc_html__( 'پس‌زمینه (موبایل)', 'tekto-core' ), $all, '--tk-hd-field-mbg' );
		$this->kit_color( 'st_field_b', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $f, 'border-color' );
		$this->kit_color( 'st_field_fb', esc_html__( 'رنگ حاشیه هنگام تایپ', 'tekto-core' ), $all, '--tk-hd-focus' );
		$this->end_controls_section();

		/* پنجرهٔ جستجو */
		$this->kit_section( 'st_dlg', esc_html__( 'پنجرهٔ جستجو', 'tekto-core' ), [ 'search' => 'yes' ] );
		$d = $p . ' .tk-hd__dlg-box';
		$this->kit_slider( 'st_dlg_w', esc_html__( 'عرض (دسکتاپ)', 'tekto-core' ), $p, '--tk-hd-dlg-w: {{SIZE}}{{UNIT}};', 320, 1200 );
		$this->kit_slider( 'st_dlg_top', esc_html__( 'فاصله از بالا (دسکتاپ)', 'tekto-core' ), $p, '--tk-hd-dlg-top: {{SIZE}}{{UNIT}};', 0, 300 );
		$this->kit_box( 'st_dlg_box', $d, [ 'bg' ] );
		$this->kit_heading( 'st_dlg_th', esc_html__( 'عنوان بخش‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_dlg_tt', $p . ' .tk-hd__sec-title' );
		$this->kit_color( 'st_dlg_tc', esc_html__( 'رنگ', 'tekto-core' ), $p . ' .tk-hd__sec-title' );
		$this->kit_heading( 'st_pop_h', esc_html__( 'عبارت‌های پرطرفدار', 'tekto-core' ) );
		$q = $p . ' .tk-hd__tag';
		$this->kit_typo( 'st_tag_t', $q );
		$this->kit_dims( 'st_tag_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $q, 'padding', [ 'px' ] );
		$this->kit_dims( 'st_tag_r', esc_html__( 'گردی', 'tekto-core' ), $q, 'border-radius', [ 'px' ] );
		$this->kit_states( 'st_tag', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $q ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), $q . ':hover' ],
		] );
		$this->kit_heading( 'st_rec_h', esc_html__( 'جستجوهای اخیر', 'tekto-core' ) );
		$r = $p . ' .tk-hd__recent-item';
		$this->kit_box( 'st_rec_box', $r, [ 'shadow' ] );
		$this->kit_typo( 'st_rec_t', $r . ' .tk-hd__recent-text' );
		$this->kit_color( 'st_rec_c', esc_html__( 'رنگ متن', 'tekto-core' ), $r . ' .tk-hd__recent-text' );
		$this->kit_color( 'st_clear_c', esc_html__( 'رنگ «حذف همه»', 'tekto-core' ), $p . ' .tk-hd__clear' );
		$this->kit_typo( 'st_more_t', $p . ' .tk-hd__more', esc_html__( 'بارگذاری بیشتر', 'tekto-core' ) );
		$this->kit_heading( 'st_res_h', esc_html__( 'نتیجه‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_res_t', $p . ' .tk-hd__res-name', esc_html__( 'نام محصول', 'tekto-core' ) );
		$this->kit_color( 'st_res_c', esc_html__( 'رنگ نام', 'tekto-core' ), $p . ' .tk-hd__res-name' );
		$this->kit_typo( 'st_res_ct', $p . ' .tk-hd__res-cat', esc_html__( 'دسته', 'tekto-core' ) );
		$this->kit_color( 'st_res_cc', esc_html__( 'رنگ دسته', 'tekto-core' ), $p . ' .tk-hd__res-cat a' );
		$this->kit_color( 'st_res_abg', esc_html__( 'پس‌زمینهٔ ردیف انتخاب‌شده', 'tekto-core' ), $p . ' .tk-hd__res.is-active, ' . $p . ' .tk-hd__res:hover', 'background-color' );
		$this->kit_heading( 'st_empty_h', esc_html__( 'بدون نتیجه', 'tekto-core' ) );
		$this->kit_slider( 'st_empty_img', esc_html__( 'عرض تصویر', 'tekto-core' ), $p . ' .tk-hd__empty-img', 'width', 60, 400 );
		$this->kit_typo( 'st_empty_t', $p . ' .tk-hd__empty-title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_typo( 'st_empty_x', $p . ' .tk-hd__empty-text', esc_html__( 'توضیح', 'tekto-core' ) );
		$this->kit_color( 'st_empty_xc', esc_html__( 'رنگ توضیح', 'tekto-core' ), $p . ' .tk-hd__empty-text' );
		$this->kit_heading( 'st_ban_h', esc_html__( 'بنر', 'tekto-core' ) );
		$this->kit_box( 'st_ban_box', $p . ' .tk-hd__banner' );
		$this->kit_typo( 'st_ban_t', $p . ' .tk-hd__banner-title', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_color( 'st_ban_c', esc_html__( 'رنگ متن', 'tekto-core' ), $p . ' .tk-hd__banner-title' );
		$this->kit_slider( 'st_ban_img', esc_html__( 'عرض تصویر', 'tekto-core' ), $p . ' .tk-hd__banner-img', 'width', 60, 500, [ 'px', '%' ] );
		$this->kit_typo( 'st_ban_bt', $p . ' .tk-hd__banner-btn', esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_color( 'st_ban_bc', esc_html__( 'رنگ دکمه', 'tekto-core' ), $p . ' .tk-hd__banner-btn' );
		$this->kit_color( 'st_ban_bbg', esc_html__( 'پس‌زمینهٔ دکمه', 'tekto-core' ), $p . ' .tk-hd__banner-btn', 'background-color' );
		$this->kit_color( 'st_ban_bic', esc_html__( 'رنگ آیکون دکمه', 'tekto-core' ), $p . ' .tk-hd__banner-btn .tk-icon' );
		$this->end_controls_section();

		/* سبد کوچک */
		$this->kit_section( 'st_cart', esc_html__( 'سبد خرید کوچک', 'tekto-core' ), [ 'cart' => 'yes', 'cart_open!' => 'link' ] );
		$k = $w . ' .tk-hd__cart-pop';
		$this->kit_slider( 'st_cart_w', esc_html__( 'عرض', 'tekto-core' ), $k, 'width', 280, 900 );
		$this->kit_slider( 'st_cart_mh', esc_html__( 'حداکثر ارتفاع فهرست', 'tekto-core' ), $k . ' .tk-hd__lines', 'max-height', 120, 900 );
		$this->kit_box( 'st_cart_box', $k );
		$this->kit_typo( 'st_cart_tt', $k . ' .tk-hd__cart-title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_cart_tc', esc_html__( 'رنگ عنوان', 'tekto-core' ), $k . ' .tk-hd__cart-title' );
		$this->kit_typo( 'st_pill_t', $k . ' .tk-hd__pill', esc_html__( 'برچسب تعداد', 'tekto-core' ) );
		$this->kit_color( 'st_pill_c', esc_html__( 'رنگ برچسب', 'tekto-core' ), $k . ' .tk-hd__pill' );
		$this->kit_color( 'st_pill_bg', esc_html__( 'پس‌زمینهٔ برچسب', 'tekto-core' ), $k . ' .tk-hd__pill', 'background-color' );
		$this->kit_heading( 'st_line_h', esc_html__( 'کالاها', 'tekto-core' ) );
		$this->kit_slider( 'st_line_img', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $k, '--tk-hd-thumb: {{SIZE}}{{UNIT}};', 32, 160 );
		$this->kit_color( 'st_line_div', esc_html__( 'رنگ خط جداکننده', 'tekto-core' ), $k, '--tk-hd-divider' );
		$this->kit_typo( 'st_line_n', $k . ' .tk-hd__line-name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_color( 'st_line_nc', esc_html__( 'رنگ نام', 'tekto-core' ), $k . ' .tk-hd__line-name' );
		$this->kit_slider( 'st_step_s', esc_html__( 'اندازهٔ دکمه‌های تعداد', 'tekto-core' ), $k, '--tk-hd-step: {{SIZE}}{{UNIT}};', 24, 60 );
		$this->kit_color( 'st_trash_c', esc_html__( 'رنگ حذف', 'tekto-core' ), $k . ' .tk-hd__step.is-trash' );
		$this->kit_typo( 'st_old_t', $k . ' .tk-hd__old', esc_html__( 'قیمت قبلی', 'tekto-core' ) );
		$this->kit_color( 'st_old_c', esc_html__( 'رنگ قیمت قبلی', 'tekto-core' ), $k . ' .tk-hd__old' );
		$this->kit_color( 'st_off_bg', esc_html__( 'پس‌زمینهٔ برچسب تخفیف', 'tekto-core' ), $k . ' .tk-hd__off', 'background-color' );
		$this->kit_typo( 'st_now_t', $k . ' .tk-hd__now .tk-hd__amount', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_color( 'st_now_c', esc_html__( 'رنگ قیمت', 'tekto-core' ), $k . ' .tk-hd__now .tk-hd__amount' );
		$this->kit_typo( 'st_cur_t', $w . ' .tk-hd__cur', esc_html__( 'واحد پول', 'tekto-core' ) );
		$this->kit_heading( 'st_foot_h', esc_html__( 'جمع و دکمه', 'tekto-core' ) );
		$this->kit_typo( 'st_total_l', $k . ' .tk-hd__total-label', esc_html__( 'عنوان مبلغ', 'tekto-core' ) );
		$this->kit_typo( 'st_total_v', $k . ' .tk-hd__total .tk-hd__amount', esc_html__( 'مبلغ', 'tekto-core' ) );
		$g = $k . ' .tk-hd__go';
		$this->kit_typo( 'st_go_t', $g, esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_slider( 'st_go_w', esc_html__( 'عرض دکمه', 'tekto-core' ), $g, 'min-width', 80, 500 );
		$this->kit_slider( 'st_go_h', esc_html__( 'ارتفاع دکمه', 'tekto-core' ), $g, 'min-height', 32, 100 );
		$this->kit_dims( 'st_go_r', esc_html__( 'گردی دکمه', 'tekto-core' ), $g, 'border-radius', [ 'px' ] );
		$this->kit_states( 'st_go', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $g ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), $g . ':hover' ],
		], [ 'color', 'bg' ] );
		$this->end_controls_section();

		/* حساب کاربری */
		$this->kit_section( 'st_acc', esc_html__( 'حساب کاربری', 'tekto-core' ), [ 'account' => 'yes' ] );
		$this->kit_typo( 'st_acc_lt', $w . ' .tk-hd__acc-label', esc_html__( 'عنوان کوچک', 'tekto-core' ) );
		$this->kit_color( 'st_acc_lc', esc_html__( 'رنگ عنوان کوچک', 'tekto-core' ), $w . ' .tk-hd__acc-label' );
		$this->kit_typo( 'st_acc_nt', $w . ' .tk-hd__acc-name', esc_html__( 'نام / ورود', 'tekto-core' ) );
		$this->kit_color( 'st_acc_nc', esc_html__( 'رنگ نام', 'tekto-core' ), $w . ' .tk-hd__acc-name' );
		$this->kit_heading( 'st_menu_h', esc_html__( 'منو (کشویی و پنل موبایل)', 'tekto-core' ) );
		$this->kit_slider( 'st_menu_w', esc_html__( 'عرض منوی کشویی', 'tekto-core' ), $w . ' .tk-hd__acc-pop', 'width', 200, 600 );
		$this->kit_box( 'st_menu_box', $w . ' .tk-hd__acc-pop' );
		$this->kit_box( 'st_mhead_box', $all . ' .tk-hd__menu-user', [ 'shadow' ] );
		$this->kit_typo( 'st_mhead_t', $all . ' .tk-hd__menu-user', esc_html__( 'کادر نام', 'tekto-core' ) );
		$this->kit_typo( 'st_mitem_t', $all . ' .tk-hd__menu-item', esc_html__( 'آیتم‌ها', 'tekto-core' ) );
		$this->kit_color( 'st_mitem_c', esc_html__( 'رنگ آیتم', 'tekto-core' ), $all . ' .tk-hd__menu-item' );
		$this->kit_color( 'st_mitem_hc', esc_html__( 'رنگ آیتم (هاور)', 'tekto-core' ), $all . ' .tk-hd__menu-item:hover' );
		$this->kit_color( 'st_mitem_ic', esc_html__( 'رنگ آیکون', 'tekto-core' ), $all . ' .tk-hd__menu-item .tk-icon' );
		$this->kit_color( 'st_mitem_div', esc_html__( 'رنگ خط‌چین', 'tekto-core' ), $all, '--tk-hd-menu-div' );
		$this->kit_color( 'st_logout_c', esc_html__( 'رنگ خروج', 'tekto-core' ), $all . ' .tk-hd__menu-item--logout' );
		$this->kit_heading( 'st_sheet_h', esc_html__( 'پنل پایین موبایل', 'tekto-core' ) );
		$this->kit_dims( 'st_sheet_r', esc_html__( 'گردی', 'tekto-core' ), $p . ' .tk-hd__sheet-box', 'border-radius', [ 'px' ] );
		$this->kit_dims( 'st_sheet_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $p . ' .tk-hd__sheet-box', 'padding', [ 'px' ] );
		$this->end_controls_section();

		/* نوار پایین */
		$this->kit_section( 'st_nav', esc_html__( 'نوار پایین موبایل', 'tekto-core' ), [ 'nav' => 'yes' ] );
		$n = $p . '.tk-hd__nav';
		$this->kit_color( 'st_nav_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $n, 'background-color' );
		$this->kit_color( 'st_nav_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $n, '--tk-hd-nav-c' );
		$this->kit_color( 'st_nav_ac', esc_html__( 'رنگ آیکون فعال', 'tekto-core' ), $n, '--tk-hd-nav-active' );
		$this->kit_color( 'st_nav_sep', esc_html__( 'رنگ جداکننده', 'tekto-core' ), $n, '--tk-hd-nav-sep' );
		$this->kit_slider( 'st_nav_h', esc_html__( 'ارتفاع', 'tekto-core' ), $p, '--tk-hd-nav-h: {{SIZE}}{{UNIT}};', 44, 110 );
		$this->kit_slider( 'st_nav_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $n, '--tk-hd-nav-icon: {{SIZE}}{{UNIT}};', 14, 40 );
		$this->kit_slider( 'st_nav_off', esc_html__( 'فاصله از لبه‌ها', 'tekto-core' ), $p, '--tk-hd-nav-off: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_dims( 'st_nav_r', esc_html__( 'گردی', 'tekto-core' ), $n, 'border-radius', [ 'px' ] );
		$this->kit_shadow( 'st_nav_sh', $n );
		$this->end_controls_section();
	}
}
