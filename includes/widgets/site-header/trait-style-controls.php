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
 * .tk-hdp-{{ID}} است و متغیرهای سراسری روی هر دو گذاشته می‌شوند.
 *
 * ساختار: بخش «سراسری» توکن‌هایی می‌گذارد که همهٔ هدر از آن‌ها می‌خواند
 * (رنگ‌ها، فونت، گردی پایه، ضخامت حاشیه، ضخامت خط آیکون، لایه‌های شناور،
 * لبهٔ اشاره‌گر)؛ بخش‌های بعدی هر جزء را جداگانه بازنویسی می‌کنند.
 *
 * رنگ دکمه‌ها و لینک‌ها از متغیر خوانده می‌شود تا قالب سایت (مثل Hello با
 * button:hover) آن را عوض نکند؛ ui_states / ui_color هر دو را می‌نویسند.
 */
trait Style_Controls {

	/**
	 * پسوند را به هر جزء selector چندتایی می‌چسباند:
	 * sx( 'A, B', ' .x' ) → 'A .x, B .x' (نه 'A, B .x')
	 */
	private static function sx( string $sel, string $suffix ): string {
		return implode( ', ', array_map( static function ( $one ) use ( $suffix ) {
			return trim( $one ) . $suffix;
		}, explode( ',', $sel ) ) );
	}

	/** نگاشت رنگ مقاوم در برابر قالب: حالت عادی یا هاور/فعال */
	private static function ui_map( bool $hover ): array {
		$c = 'color: {{VALUE}}; --tk-hd-b-c: {{VALUE}}; --tk-hd-a-c: {{VALUE}};' . ( $hover ? ' --tk-hd-a-hc: {{VALUE}};' : '' );

		return [ 'color' => $c, 'bg' => 'background-color: {{VALUE}}; --tk-hd-b-bg: {{VALUE}};', 'icon' => 'color: {{VALUE}};' ];
	}

	private function ui_color( string $id, string $label, string $selector, bool $hover = false, array $extra = [] ): void {
		$this->kit_color( $id, $label, $selector, self::ui_map( $hover )['color'], $extra );
	}

	private function ui_bg( string $id, string $label, string $selector, array $extra = [] ): void {
		$this->kit_color( $id, $label, $selector, self::ui_map( false )['bg'], $extra );
	}

	/**
	 * تب‌های حالت برای دکمه/لینک؛ حالت n عادی، بقیه هاور/فعال.
	 *
	 * @param array<string,string> $map ویژگی جدا برای موردی مثل border (متغیر)
	 */
	private function ui_states( string $p, array $states, array $props = [ 'color', 'bg', 'border' ], string $icon_sel = '', array $map = [] ): void {
		$css = [];
		foreach ( array_keys( $states ) as $k ) {
			$css[ $k ] = $map + self::ui_map( 'n' !== $k );
		}
		$this->kit_states( $p, $states, $props, $icon_sel, $css );
	}

	private function style_controls(): void {
		$w   = '{{WRAPPER}} .tk-hd';
		$p   = '.tk-hdp-{{ID}}';
		$all = $w . ', ' . $p;

		$this->style_global( $w, $p, $all );
		$this->style_bar( $w, $p, $all );
		$this->style_cats( $w, $p, $all );
		$this->style_search( $w, $p, $all );
		$this->style_cart( $w, $p, $all );
		$this->style_account( $w, $p, $all );
		$this->style_mobile( $w, $p, $all );
	}

	/* ================= سراسری ================= */

	private function style_global( string $w, string $p, string $all ): void {
		$this->kit_section( 'st_colors', esc_html__( 'سراسری (کل هدر)', 'tekto-core' ) );
		$this->add_control( 'st_g_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'این‌ها پایهٔ همهٔ بخش‌ها هستند (هدر، لایه‌ها، پنجرهٔ جستجو، پنل‌ها و نوار موبایل). هر بخش پایین‌تر می‌تواند جداگانه بازنویسی کند.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );

		$this->kit_heading( 'st_g_ch', esc_html__( 'رنگ‌ها', 'tekto-core' ) );
		foreach ( [
			'accent'      => esc_html__( 'رنگ اصلی (نارنجی)', 'tekto-core' ),
			'text'        => esc_html__( 'متن', 'tekto-core' ),
			'muted'       => esc_html__( 'متن کم‌رنگ', 'tekto-core' ),
			'placeholder' => esc_html__( 'متن راهنمای فیلدها', 'tekto-core' ),
			'line'        => esc_html__( 'خط و حاشیه', 'tekto-core' ),
			'soft'        => esc_html__( 'پس‌زمینهٔ کم‌رنگ (هاور)', 'tekto-core' ),
			'focus'       => esc_html__( 'فوکوس و تایپ', 'tekto-core' ),
			'ok'          => esc_html__( 'سبز (شمارنده و دکمهٔ خرید)', 'tekto-core' ),
			'danger'      => esc_html__( 'قرمز (حذف، خروج، تخفیف)', 'tekto-core' ),
			'bar'         => esc_html__( 'نوار کنار عنوان گروه‌ها', 'tekto-core' ),
			'surface'     => esc_html__( 'پس‌زمینهٔ کادرها و پنجره‌ها', 'tekto-core' ),
			'overlay'     => esc_html__( 'لایهٔ تیرهٔ پشت پنجره‌ها', 'tekto-core' ),
		] as $k => $label ) {
			$this->kit_color( 'st_c_' . $k, $label, $all, '--tk-hd-' . $k );
		}

		$this->kit_heading( 'st_g_fh', esc_html__( 'فونت و شکل', 'tekto-core' ) );
		$this->add_control( 'st_g_font', [ 'label' => esc_html__( 'خانوادهٔ فونت', 'tekto-core' ), 'type' => Controls_Manager::FONT, 'default' => '', 'selectors' => [ $all => 'font-family: "{{VALUE}}", sans-serif;' ] ] );
		$this->kit_slider( 'st_g_r', esc_html__( 'گردی پایه', 'tekto-core' ), $all, '--tk-hd-r: {{SIZE}}{{UNIT}};', 0, 40, [ 'px' ], [ 'description' => esc_html__( 'همهٔ گردی‌ها (دکمه‌ها، فیلد، چیپ‌ها، لایه‌ها…) به نسبت طرح از این ساخته می‌شوند. طرح: ۱۲.', 'tekto-core' ) ] );
		$this->kit_slider( 'st_g_bw', esc_html__( 'ضخامت حاشیه‌ها', 'tekto-core' ), $all, '--tk-hd-bw: {{SIZE}}{{UNIT}};', 0, 4 );
		$this->add_responsive_control( 'st_g_stroke', [
			'label'     => esc_html__( 'ضخامت خط آیکون‌های طرح', 'tekto-core' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.5, 'max' => 3, 'step' => 0.25 ] ],
			'selectors' => [ $all => '--tk-hd-stroke: {{SIZE}};' ],
		] );

		$this->kit_heading( 'st_g_ph', esc_html__( 'لایه‌های شناور (مگامنو، سبد، حساب، پنجره‌ها)', 'tekto-core' ) );
		$this->kit_color( 'st_g_pop_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $all, '--tk-hd-pop-bg' );
		$this->kit_color( 'st_g_pop_bc', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $all, '--tk-hd-pop-bc' );
		$this->kit_slider( 'st_g_pop_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $all, '--tk-hd-pop-bw: {{SIZE}}{{UNIT}};', 0, 4 );
		$this->kit_slider( 'st_g_pop_r', esc_html__( 'گردی', 'tekto-core' ), $all, '--tk-hd-pop-r: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_shadow( 'st_g_pop_sh', $all, '--tk-hd-pop-sh', esc_html__( 'سایه', 'tekto-core' ) );
		$this->kit_slider( 'st_g_drop', esc_html__( 'فاصله از هدر', 'tekto-core' ), $w, '--tk-hd-drop: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_g_blur', esc_html__( 'محوی پشت پنجره‌ها', 'tekto-core' ), $p, '--tk-hd-blur: {{SIZE}}{{UNIT}};', 0, 20 );

		$this->kit_heading( 'st_g_kh', esc_html__( 'لبهٔ اشاره‌گر لایه‌ها', 'tekto-core' ) );
		$this->add_control( 'st_caret_off', [ 'label' => esc_html__( 'پنهان کردن', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'selectors' => [ self::sx( $w, ' .tk-hd__caret' ) => 'display: none;' ] ] );
		$k = [ 'condition' => [ 'st_caret_off' => '' ] ];
		$this->kit_slider( 'st_caret_w', esc_html__( 'عرض', 'tekto-core' ), $w, '--tk-hd-caret-w: {{SIZE}}{{UNIT}};', 12, 60, [ 'px' ], $k );
		$this->kit_slider( 'st_caret_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-hd-caret-h: {{SIZE}}{{UNIT}};', 4, 30, [ 'px' ], $k );
		$this->end_controls_section();
	}

	/* ================= نوار هدر، دکمه‌ها، شمارنده ================= */

	private function style_bar( string $w, string $p, string $all ): void {
		$this->kit_section( 'st_bar', esc_html__( 'نوار هدر', 'tekto-core' ) );
		$this->kit_heading( 'st_bar_dh', esc_html__( 'دسکتاپ', 'tekto-core' ) );
		$d = self::sx( $w, ' .tk-hd__bar--d' );
		$this->kit_slider( 'st_bar_h', esc_html__( 'حداقل ارتفاع', 'tekto-core' ), $d, 'min-height', 40, 160 );
		$this->kit_slider( 'st_bar_gap', esc_html__( 'فاصلهٔ بخش‌ها', 'tekto-core' ), $d, '--tk-hd-gap: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->kit_box( 'st_bar_box', $d, [ 'radius' ] );
		$this->kit_slider( 'st_logo_w', esc_html__( 'عرض لوگو', 'tekto-core' ), self::sx( $d, ' .tk-hd__logo' ), '--tk-hd-logo: {{SIZE}}{{UNIT}};', 40, 400 );
		$this->kit_typo( 'st_logo_t', self::sx( $w, ' .tk-hd__logo-text' ), esc_html__( 'لوگوی متنی', 'tekto-core' ) );
		$this->kit_color( 'st_logo_c', esc_html__( 'رنگ لوگوی متنی', 'tekto-core' ), self::sx( $w, ' .tk-hd__logo-text' ) );
		$this->add_control( 'st_hide_seps', [ 'label' => esc_html__( 'پنهان کردن خط‌های جداکننده', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'separator' => 'before', 'selectors' => [ self::sx( $w, ' .tk-hd__sep' ) => 'display: none;' ] ] );
		$this->kit_color( 'st_sep_c', esc_html__( 'رنگ جداکننده', 'tekto-core' ), $w, '--tk-hd-sep', [ 'condition' => [ 'st_hide_seps' => '' ] ] );
		$this->kit_slider( 'st_sep_h', esc_html__( 'ارتفاع جداکننده', 'tekto-core' ), $w, '--tk-hd-sep-h: {{SIZE}}{{UNIT}};', 8, 80, [ 'px' ], [ 'condition' => [ 'st_hide_seps' => '' ] ] );
		$this->kit_heading( 'st_bar_mh', esc_html__( 'موبایل', 'tekto-core' ) );
		$m = self::sx( $w, ' .tk-hd__bar--m' );
		$this->kit_slider( 'st_mbar_gap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $m, 'row-gap', 0, 60 );
		$this->kit_box( 'st_mbar_box', $m, [ 'radius' ] );
		$this->kit_slider( 'st_mlogo_w', esc_html__( 'عرض لوگو', 'tekto-core' ), self::sx( $m, ' .tk-hd__logo' ), '--tk-hd-logo: {{SIZE}}{{UNIT}};', 40, 300 );
		$this->end_controls_section();

		/* دکمه‌های آیکونی */
		$this->kit_section( 'st_btn', esc_html__( 'دکمه‌های آیکونی', 'tekto-core' ) );
		$b = self::sx( $all, ' .tk-hd__btn' );
		$this->kit_slider( 'st_btn_s', esc_html__( 'اندازه', 'tekto-core' ), $all, '--tk-hd-btn: {{SIZE}}{{UNIT}};', 32, 90 );
		$this->kit_slider( 'st_btn_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $all, '--tk-hd-btn-icon: {{SIZE}}{{UNIT}};', 12, 48 );
		$this->kit_dims( 'st_btn_r', esc_html__( 'گردی', 'tekto-core' ), $b, 'border-radius', [ 'px', '%' ] );
		$this->kit_border_style( 'st_btn_border', $b );
		$this->kit_dims( 'st_btn_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $b, 'border-width', [ 'px' ] );
		$this->ui_states( 'st_btn', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $b ],
			'h' => [ esc_html__( 'هاور / باز', 'tekto-core' ), self::sx( $b, ':hover' ) . ', ' . self::sx( $all, ' .tk-hd__btn[aria-expanded="true"]' ) ],
		], [ 'color', 'bg', 'border', 'icon', 'shadow' ], '%s .tk-hd__btn-icon' );
		$this->kit_heading( 'st_count_h', esc_html__( 'شمارندهٔ سبد', 'tekto-core' ) );
		$n = self::sx( $all, ' .tk-hd__count' );
		$this->kit_color( 'st_count_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $n, 'background-color' );
		$this->kit_color( 'st_count_c', esc_html__( 'رنگ', 'tekto-core' ), $n );
		$this->kit_color( 'st_count_bc', esc_html__( 'رنگ دور (جدا از دکمه)', 'tekto-core' ), $n, 'box-shadow: 0 0 0 2px {{VALUE}};' );
		$this->kit_slider( 'st_count_s', esc_html__( 'اندازه', 'tekto-core' ), $n, 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 12, 40 );
		$this->kit_dims( 'st_count_r', esc_html__( 'گردی', 'tekto-core' ), $n, 'border-radius', [ 'px', '%' ] );
		$this->kit_typo( 'st_count_t', $n );
		$this->end_controls_section();
	}

	/* ================= دسته‌بندی ================= */

	private function style_cats( string $w, string $p, string $all ): void {
		$this->kit_section( 'st_cats', esc_html__( 'دکمهٔ دسته‌بندی کالاها', 'tekto-core' ), [ 'cats' => 'yes' ] );
		$t = self::sx( $w, ' .tk-hd__cats-btn' );
		$this->kit_typo( 'st_cats_t', $t );
		$this->kit_slider( 'st_cats_gap', esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ), $t, 'gap', 0, 30 );
		$this->ui_states( 'st_cats', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $t ],
			'h' => [ esc_html__( 'هاور / باز', 'tekto-core' ), self::sx( $t, '[aria-expanded="true"]' ) . ', ' . self::sx( $t, ':hover' ) ],
		], [ 'color', 'icon' ], '%s .tk-hd__cats-icon' );
		$this->kit_slider( 'st_cats_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), self::sx( $t, ' .tk-hd__cats-icon' ), 'font-size', 10, 40 );
		$this->kit_heading( 'st_chev_h', esc_html__( 'فلش', 'tekto-core' ) );
		$this->kit_slider( 'st_chev_s', esc_html__( 'اندازه', 'tekto-core' ), $t, '--tk-hd-chev-s: {{SIZE}}{{UNIT}};', 8, 32 );
		$this->kit_color( 'st_chev_c', esc_html__( 'رنگ', 'tekto-core' ), $t, '--tk-hd-chev-c' );
		$this->kit_color( 'st_chev_ac', esc_html__( 'رنگ (باز)', 'tekto-core' ), $t, '--tk-hd-chev-ac' );
		$this->kit_heading( 'st_ulh', esc_html__( 'خط زیر (باز)', 'tekto-core' ) );
		$this->kit_color( 'st_cats_ul', esc_html__( 'رنگ', 'tekto-core' ), $t, '--tk-hd-underline' );
		$this->kit_slider( 'st_ul_w', esc_html__( 'عرض', 'tekto-core' ), $t, '--tk-hd-ul-w: {{SIZE}}{{UNIT}};', 0, 160 );
		$this->kit_slider( 'st_ul_h', esc_html__( 'ضخامت', 'tekto-core' ), $t, '--tk-hd-ul-h: {{SIZE}}{{UNIT}};', 0, 8 );
		$this->kit_slider( 'st_ul_off', esc_html__( 'فاصله از متن', 'tekto-core' ), $t, '--tk-hd-ul-off: {{SIZE}}{{UNIT}};', -10, 40 );
		$this->end_controls_section();

		/* مگامنو */
		$this->kit_section( 'st_mega', esc_html__( 'پنل دسته‌ها (دسکتاپ)', 'tekto-core' ), [ 'cats' => 'yes' ] );
		$m = self::sx( $w, ' .tk-hd__mega' );
		$this->kit_slider( 'st_mega_off', esc_html__( 'فاصله از هدر', 'tekto-core' ), $m, '--tk-hd-drop: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_box( 'st_mega_box', $m );
		$this->kit_heading( 'st_chip_h', esc_html__( 'دسته‌های اصلی', 'tekto-core' ) );
		$c = self::sx( $m, ' .tk-hd__chip' );
		$this->kit_typo( 'st_chip_t', $c );
		$this->kit_slider( 'st_chip_gap', esc_html__( 'فاصله', 'tekto-core' ), self::sx( $m, ' .tk-hd__chips' ), 'gap', 0, 40 );
		$this->kit_slider( 'st_chip_img', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $all, '--tk-hd-cat-img: {{SIZE}}{{UNIT}};', 16, 80 );
		$this->kit_dims( 'st_chip_ir', esc_html__( 'گردی تصویر', 'tekto-core' ), self::sx( $all, ' .tk-hd__cat-img' ), 'border-radius', [ 'px', '%' ] );
		$this->kit_dims( 'st_chip_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $c, 'padding', [ 'px' ] );
		$this->kit_dims( 'st_chip_r', esc_html__( 'گردی', 'tekto-core' ), $c, 'border-radius', [ 'px' ] );
		$this->ui_states( 'st_chip', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $c ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $c, ':hover' ) ],
			'a' => [ esc_html__( 'فعال', 'tekto-core' ), self::sx( $c, '.is-active' ) ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->kit_heading( 'st_sub_h', esc_html__( 'کادر زیردسته‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_sub_mt', esc_html__( 'فاصله از دسته‌ها', 'tekto-core' ), self::sx( $m, ' .tk-hd__sub' ), 'margin-top', 0, 80 );
		$this->kit_box( 'st_sub_box', self::sx( $m, ' .tk-hd__sub' ) );
		$this->add_responsive_control( 'st_cols', [ 'label' => esc_html__( 'تعداد ستون', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 8, 'selectors' => [ $m => '--tk-hd-cols: {{VALUE}};' ] ] );
		$this->kit_slider( 'st_cols_gap', esc_html__( 'فاصلهٔ ستون‌ها', 'tekto-core' ), self::sx( $m, ' .tk-hd__groups' ), 'column-gap', 0, 120 );
		$this->kit_slider( 'st_rows_gap', esc_html__( 'فاصلهٔ ردیف گروه‌ها', 'tekto-core' ), self::sx( $m, ' .tk-hd__groups' ), 'row-gap', 0, 120 );
		$this->end_controls_section();

		/* گروه‌ها و لینک‌ها (دسکتاپ و موبایل) */
		$this->kit_section( 'st_groups', esc_html__( 'گروه‌ها و لینک‌ها', 'tekto-core' ), [ 'cats' => 'yes' ] );
		$a = self::sx( $all, ' .tk-hd__all' );
		$this->kit_typo( 'st_all_t', $a, esc_html__( 'لینک «همه»', 'tekto-core' ) );
		$this->ui_color( 'st_all_c', esc_html__( 'رنگ لینک «همه»', 'tekto-core' ), $a );
		$this->ui_color( 'st_all_hc', esc_html__( 'رنگ لینک «همه» (هاور)', 'tekto-core' ), self::sx( $a, ':hover' ), true );
		$this->kit_slider( 'st_all_mb', esc_html__( 'فاصلهٔ زیر لینک «همه»', 'tekto-core' ), $a, 'margin-bottom', 0, 60 );
		$g = self::sx( $all, ' .tk-hd__group-title' );
		$this->kit_typo( 'st_gt_t', $g, esc_html__( 'عنوان گروه', 'tekto-core' ) );
		$this->ui_color( 'st_gt_c', esc_html__( 'رنگ عنوان گروه', 'tekto-core' ), $g );
		$this->ui_color( 'st_gt_hc', esc_html__( 'رنگ عنوان گروه (هاور)', 'tekto-core' ), self::sx( $g, ':hover' ), true );
		$this->kit_slider( 'st_gt_bw', esc_html__( 'ضخامت نوار کنار عنوان', 'tekto-core' ), $all, '--tk-hd-bar-w: {{SIZE}}{{UNIT}};', 0, 10 );
		$l = self::sx( $all, ' .tk-hd__group-link' );
		$this->kit_typo( 'st_gl_t', $l, esc_html__( 'لینک', 'tekto-core' ) );
		$this->ui_color( 'st_gl_c', esc_html__( 'رنگ لینک', 'tekto-core' ), $l );
		$this->ui_color( 'st_gl_hc', esc_html__( 'رنگ لینک (هاور)', 'tekto-core' ), self::sx( $l, ':hover' ), true );
		$this->kit_slider( 'st_gl_gap', esc_html__( 'فاصلهٔ لینک‌ها', 'tekto-core' ), self::sx( $all, ' .tk-hd__group-links' ), 'gap', 0, 40 );
		$this->kit_slider( 'st_gl_mt', esc_html__( 'فاصلهٔ عنوان تا لینک‌ها', 'tekto-core' ), self::sx( $all, ' .tk-hd__group-links' ), 'margin-top', 0, 40 );
		$this->end_controls_section();
	}

	/* ================= جستجو ================= */

	private function style_search( string $w, string $p, string $all ): void {
		$this->kit_section( 'st_field', esc_html__( 'فیلد جستجو', 'tekto-core' ), [ 'search' => 'yes' ] );
		$f  = self::sx( $all, ' .tk-hd__field' );
		$fh = self::sx( $w, ' .tk-hd__field' );
		$this->kit_slider( 'st_field_w', esc_html__( 'عرض (دسکتاپ)', 'tekto-core' ), self::sx( $w, ' .tk-hd__bar--d .tk-hd__field' ), 'width', 160, 900, [ 'px', '%' ] );
		$this->kit_slider( 'st_field_h', esc_html__( 'ارتفاع', 'tekto-core' ), $all, '--tk-hd-field: {{SIZE}}{{UNIT}};', 32, 90 );
		$this->kit_dims( 'st_field_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $fh, 'padding', [ 'px' ] );
		$this->kit_dims( 'st_field_r', esc_html__( 'گردی', 'tekto-core' ), $f, 'border-radius', [ 'px' ] );
		$this->kit_dims( 'st_field_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $f, 'border-width', [ 'px' ] );
		$this->kit_typo( 'st_field_t', $f . ', ' . self::sx( $all, ' .tk-hd__input' ) );
		$this->kit_color( 'st_field_c', esc_html__( 'رنگ متن تایپ‌شده', 'tekto-core' ), self::sx( $all, ' .tk-hd__input' ) );
		$this->kit_color( 'st_field_pc', esc_html__( 'رنگ متن راهنما', 'tekto-core' ), $all, '--tk-hd-placeholder' );
		$this->kit_color( 'st_field_hint', esc_html__( 'رنگ متن هاور («برای جستجو کلیک کنید»)', 'tekto-core' ), $w, '--tk-hd-hint' );
		$this->kit_heading( 'st_field_ih', esc_html__( 'آیکون', 'tekto-core' ) );
		$this->kit_color( 'st_field_ic', esc_html__( 'رنگ', 'tekto-core' ), $all, '--tk-hd-field-ic' );
		$this->kit_slider( 'st_field_is', esc_html__( 'اندازه', 'tekto-core' ), self::sx( $all, ' .tk-hd__field-icon' ), 'font-size: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 12, 40 );
		$this->kit_color( 'st_field_mbg', esc_html__( 'پس‌زمینه (موبایل)', 'tekto-core' ), $all, '--tk-hd-field-mbg' );
		$this->kit_heading( 'st_field_sh', esc_html__( 'حالت‌ها', 'tekto-core' ) );
		$this->ui_states( 'st_field', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), self::sx( $w, ' .tk-hd__bar--d .tk-hd__field' ) . ', ' . self::sx( $p, ' .tk-hd__field' ) ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $fh, ':hover' ) ],
			'f' => [ esc_html__( 'تایپ', 'tekto-core' ), self::sx( $p, ' .tk-hd__field--input:focus-within' ) ],
		], [ 'bg', 'border', 'shadow' ] );
		$this->kit_color( 'st_field_fb', esc_html__( 'رنگ حاشیه و نوار پیشرفت هنگام تایپ', 'tekto-core' ), $all, '--tk-hd-focus' );
		$this->end_controls_section();

		/* پنجرهٔ جستجو */
		$this->kit_section( 'st_dlg', esc_html__( 'پنجرهٔ جستجو', 'tekto-core' ), [ 'search' => 'yes' ] );
		$d = self::sx( $p, ' .tk-hd__dlg-box' );
		$this->kit_slider( 'st_dlg_w', esc_html__( 'عرض (دسکتاپ)', 'tekto-core' ), $p, '--tk-hd-dlg-w: {{SIZE}}{{UNIT}};', 320, 1200 );
		$this->kit_slider( 'st_dlg_top', esc_html__( 'فاصله از بالا (دسکتاپ)', 'tekto-core' ), $p, '--tk-hd-dlg-top: {{SIZE}}{{UNIT}};', 0, 300 );
		$this->kit_box( 'st_dlg_box', $d );
		$this->kit_slider( 'st_dlg_gap', esc_html__( 'فاصلهٔ بخش‌ها', 'tekto-core' ), self::sx( $p, ' .tk-hd__dlg-body' ), 'gap', 0, 60 );
		$this->ui_color( 'st_dlg_x', esc_html__( 'رنگ دکمهٔ بستن', 'tekto-core' ), self::sx( $p, ' .tk-hd__dlg-x' ) );
		$this->ui_color( 'st_dlg_xh', esc_html__( 'رنگ دکمهٔ بستن (هاور)', 'tekto-core' ), self::sx( $p, ' .tk-hd__dlg-x:hover' ), true );
		$this->kit_typo( 'st_dlg_ht', self::sx( $p, ' .tk-hd__dlg-title' ), esc_html__( 'عنوان پنل موبایل', 'tekto-core' ) );
		$this->kit_heading( 'st_dlg_th', esc_html__( 'عنوان بخش‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_dlg_tt', self::sx( $p, ' .tk-hd__sec-title' ) );
		$this->kit_color( 'st_dlg_tc', esc_html__( 'رنگ', 'tekto-core' ), self::sx( $p, ' .tk-hd__sec-title' ) );
		$this->kit_heading( 'st_load_h', esc_html__( 'در حال جستجو', 'tekto-core' ) );
		$this->kit_color( 'st_spin_c', esc_html__( 'رنگ چرخنده', 'tekto-core' ), self::sx( $p, ' .tk-hd__spinner' ) );
		$this->kit_slider( 'st_spin_s', esc_html__( 'اندازهٔ چرخنده', 'tekto-core' ), self::sx( $p, ' .tk-hd__spinner' ), 'font-size', 12, 64 );
		$this->kit_color( 'st_prog_c', esc_html__( 'رنگ نوار پیشرفت', 'tekto-core' ), $p, '--tk-hd-progress' );

		$this->kit_heading( 'st_pop_h', esc_html__( 'عبارت‌های پرطرفدار', 'tekto-core' ) );
		$q = self::sx( $p, ' .tk-hd__tag' );
		$this->kit_typo( 'st_tag_t', $q );
		$this->kit_slider( 'st_tag_gap', esc_html__( 'فاصله', 'tekto-core' ), self::sx( $p, ' .tk-hd__tags' ), 'gap', 0, 30 );
		$this->kit_dims( 'st_tag_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $q, 'padding', [ 'px' ] );
		$this->kit_dims( 'st_tag_r', esc_html__( 'گردی', 'tekto-core' ), $q, 'border-radius', [ 'px' ] );
		$this->ui_states( 'st_tag', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $q ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $q, ':hover' ) ],
		], [ 'color', 'bg', 'border', 'shadow' ] );

		$this->kit_heading( 'st_rec_h', esc_html__( 'جستجوهای اخیر', 'tekto-core' ) );
		$r = self::sx( $p, ' .tk-hd__recent-item' );
		$this->kit_slider( 'st_rec_gap', esc_html__( 'فاصله', 'tekto-core' ), self::sx( $p, ' .tk-hd__recent-list' ), 'gap', 0, 30 );
		$this->kit_box( 'st_rec_box', $r );
		$this->kit_typo( 'st_rec_t', self::sx( $r, ' .tk-hd__recent-text' ) );
		$this->ui_color( 'st_rec_c', esc_html__( 'رنگ متن', 'tekto-core' ), self::sx( $r, ' .tk-hd__recent-text' ) );
		$this->ui_color( 'st_rec_hc', esc_html__( 'رنگ متن (هاور)', 'tekto-core' ), self::sx( $r, ' .tk-hd__recent-text:hover' ), true );
		$this->kit_color( 'st_rec_ic', esc_html__( 'رنگ آیکون', 'tekto-core' ), self::sx( $r, ' .tk-hd__recent-icon' ) );
		$this->ui_color( 'st_rec_x', esc_html__( 'رنگ حذف', 'tekto-core' ), self::sx( $r, ' .tk-hd__recent-x' ) );
		$this->ui_color( 'st_rec_xh', esc_html__( 'رنگ حذف (هاور)', 'tekto-core' ), self::sx( $r, ' .tk-hd__recent-x:hover' ), true );
		$this->kit_typo( 'st_clear_t', self::sx( $p, ' .tk-hd__clear' ), esc_html__( '«حذف همه»', 'tekto-core' ) );
		$this->ui_color( 'st_clear_c', esc_html__( 'رنگ «حذف همه»', 'tekto-core' ), self::sx( $p, ' .tk-hd__clear' ) );
		$this->kit_typo( 'st_more_t', self::sx( $p, ' .tk-hd__more' ), esc_html__( 'بارگذاری بیشتر', 'tekto-core' ) );
		$this->ui_color( 'st_more_c', esc_html__( 'رنگ «بارگذاری بیشتر»', 'tekto-core' ), self::sx( $p, ' .tk-hd__more' ) );

		$this->kit_heading( 'st_res_h', esc_html__( 'نتیجه‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_res_t', self::sx( $p, ' .tk-hd__res-name' ), esc_html__( 'نام محصول', 'tekto-core' ) );
		$this->ui_color( 'st_res_c', esc_html__( 'رنگ نام', 'tekto-core' ), self::sx( $p, ' .tk-hd__res-name' ) );
		$this->ui_color( 'st_res_hc', esc_html__( 'رنگ نام (هاور)', 'tekto-core' ), self::sx( $p, ' .tk-hd__res-name:hover' ), true );
		$this->kit_color( 'st_res_mark', esc_html__( 'رنگ برجسته‌سازی واژهٔ جستجو', 'tekto-core' ), $p, '--tk-hd-mark' );
		$this->kit_typo( 'st_res_ct', self::sx( $p, ' .tk-hd__res-cat' ), esc_html__( 'دسته', 'tekto-core' ) );
		$this->kit_color( 'st_res_ctc', esc_html__( 'رنگ «در دستهٔ»', 'tekto-core' ), self::sx( $p, ' .tk-hd__res-cat' ) );
		$this->ui_color( 'st_res_cc', esc_html__( 'رنگ نام دسته', 'tekto-core' ), self::sx( $p, ' .tk-hd__res-cat a' ) );
		$this->kit_color( 'st_res_ic', esc_html__( 'رنگ آیکون', 'tekto-core' ), self::sx( $p, ' .tk-hd__res-icon' ) );
		$this->kit_color( 'st_res_aic', esc_html__( 'رنگ آیکون (انتخاب‌شده)', 'tekto-core' ), self::sx( $p, ' .tk-hd__res.is-active .tk-hd__res-icon' ) . ', ' . self::sx( $p, ' .tk-hd__res:hover .tk-hd__res-icon' ) );
		$this->kit_color( 'st_res_abg', esc_html__( 'پس‌زمینهٔ ردیف انتخاب‌شده', 'tekto-core' ), self::sx( $p, ' .tk-hd__res.is-active' ) . ', ' . self::sx( $p, ' .tk-hd__res:hover' ), 'background-color' );
		$this->kit_color( 'st_res_bar', esc_html__( 'نوار ردیف انتخاب‌شده', 'tekto-core' ), $p, '--tk-hd-res-bar' );
		$this->kit_dims( 'st_res_r', esc_html__( 'گردی ردیف', 'tekto-core' ), self::sx( $p, ' .tk-hd__res' ), 'border-radius', [ 'px' ] );

		$this->kit_heading( 'st_empty_h', esc_html__( 'بدون نتیجه', 'tekto-core' ) );
		$this->kit_slider( 'st_empty_img', esc_html__( 'عرض تصویر', 'tekto-core' ), self::sx( $p, ' .tk-hd__empty-img' ), 'width', 60, 400 );
		$this->kit_typo( 'st_empty_t', self::sx( $p, ' .tk-hd__empty-title' ), esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_empty_tc', esc_html__( 'رنگ عنوان', 'tekto-core' ), self::sx( $p, ' .tk-hd__empty-title' ) );
		$this->kit_typo( 'st_empty_x', self::sx( $p, ' .tk-hd__empty-text' ), esc_html__( 'توضیح', 'tekto-core' ) );
		$this->kit_color( 'st_empty_xc', esc_html__( 'رنگ توضیح', 'tekto-core' ), self::sx( $p, ' .tk-hd__empty-text' ) );
		$e = self::sx( $p, ' .tk-hd__empty-btn' );
		$this->kit_typo( 'st_empty_bt', $e, esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_dims( 'st_empty_bp', esc_html__( 'فاصلهٔ داخلی دکمه', 'tekto-core' ), $e, 'padding', [ 'px' ] );
		$this->kit_dims( 'st_empty_br', esc_html__( 'گردی دکمه', 'tekto-core' ), $e, 'border-radius', [ 'px' ] );
		$this->ui_states( 'st_empty_b', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $e ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $e, ':hover' ) ],
		], [ 'color', 'bg', 'border' ] );

		$this->kit_heading( 'st_ban_h', esc_html__( 'بنر', 'tekto-core' ) );
		$this->kit_slider( 'st_ban_mt', esc_html__( 'فاصله از بالا (پنجرهٔ دسکتاپ)', 'tekto-core' ), $p, '--tk-hd-ban-mt: {{SIZE}}{{UNIT}};', 0, 120 );
		$this->kit_slider( 'st_ban_mtm', esc_html__( 'فاصله از بالا (پنل موبایل)', 'tekto-core' ), $p, '--tk-hd-ban-mt-m: {{SIZE}}{{UNIT}};', 0, 160 );
		$this->kit_box( 'st_ban_box', self::sx( $p, ' .tk-hd__banner' ) );
		$this->kit_typo( 'st_ban_t', self::sx( $p, ' .tk-hd__banner-title' ), esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_color( 'st_ban_c', esc_html__( 'رنگ متن', 'tekto-core' ), self::sx( $p, ' .tk-hd__banner-title' ) );
		$this->kit_slider( 'st_ban_img', esc_html__( 'عرض تصویر', 'tekto-core' ), self::sx( $p, ' .tk-hd__banner-img' ), 'width', 60, 500, [ 'px', '%' ] );
		$bb = self::sx( $p, ' .tk-hd__banner-btn' );
		$this->kit_typo( 'st_ban_bt', $bb, esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_dims( 'st_ban_bp', esc_html__( 'فاصلهٔ داخلی دکمه', 'tekto-core' ), $bb, 'padding', [ 'px' ] );
		$this->kit_dims( 'st_ban_br', esc_html__( 'گردی دکمه', 'tekto-core' ), $bb, 'border-radius', [ 'px' ] );
		$this->kit_color( 'st_ban_bc', esc_html__( 'رنگ دکمه', 'tekto-core' ), $bb );
		$this->kit_color( 'st_ban_bbg', esc_html__( 'پس‌زمینهٔ دکمه', 'tekto-core' ), $bb, 'background-color' );
		$this->kit_color( 'st_ban_bic', esc_html__( 'رنگ آیکون دکمه', 'tekto-core' ), self::sx( $bb, ' .tk-icon' ) );
		$this->end_controls_section();
	}

	/* ================= سبد کوچک ================= */

	private function style_cart( string $w, string $p, string $all ): void {
		$this->kit_section( 'st_cart', esc_html__( 'سبد خرید کوچک', 'tekto-core' ), [ 'cart' => 'yes', 'cart_open!' => 'link' ] );
		$k = self::sx( $w, ' .tk-hd__cart-pop' );
		$this->kit_slider( 'st_cart_w', esc_html__( 'عرض', 'tekto-core' ), $k, 'width', 280, 900 );
		$this->kit_slider( 'st_cart_mh', esc_html__( 'حداکثر ارتفاع فهرست', 'tekto-core' ), self::sx( $k, ' .tk-hd__lines' ), 'max-height', 120, 900 );
		$this->kit_box( 'st_cart_box', $k );
		$this->kit_typo( 'st_cart_tt', self::sx( $k, ' .tk-hd__cart-title' ), esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_cart_tc', esc_html__( 'رنگ عنوان', 'tekto-core' ), self::sx( $k, ' .tk-hd__cart-title' ) );
		$this->kit_typo( 'st_pill_t', self::sx( $k, ' .tk-hd__pill' ), esc_html__( 'برچسب تعداد', 'tekto-core' ) );
		$this->kit_color( 'st_pill_c', esc_html__( 'رنگ برچسب', 'tekto-core' ), self::sx( $k, ' .tk-hd__pill' ) );
		$this->kit_color( 'st_pill_bg', esc_html__( 'پس‌زمینهٔ برچسب', 'tekto-core' ), self::sx( $k, ' .tk-hd__pill' ), 'background-color' );
		$this->kit_dims( 'st_pill_r', esc_html__( 'گردی برچسب', 'tekto-core' ), self::sx( $k, ' .tk-hd__pill' ), 'border-radius', [ 'px' ] );

		$this->kit_heading( 'st_line_h', esc_html__( 'کالاها', 'tekto-core' ) );
		$this->kit_slider( 'st_line_img', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $k, '--tk-hd-thumb: {{SIZE}}{{UNIT}};', 32, 160 );
		$this->kit_dims( 'st_line_ir', esc_html__( 'گردی تصویر', 'tekto-core' ), self::sx( $k, ' .tk-hd__thumb' ), 'border-radius', [ 'px', '%' ] );
		$this->kit_color( 'st_line_ibg', esc_html__( 'پس‌زمینهٔ تصویر', 'tekto-core' ), self::sx( $k, ' .tk-hd__thumb' ), 'background-color' );
		$this->kit_color( 'st_line_div', esc_html__( 'رنگ خط جداکننده', 'tekto-core' ), $k, '--tk-hd-divider' );
		$this->kit_typo( 'st_line_n', self::sx( $k, ' .tk-hd__line-name' ), esc_html__( 'نام', 'tekto-core' ) );
		$this->ui_color( 'st_line_nc', esc_html__( 'رنگ نام', 'tekto-core' ), self::sx( $k, ' .tk-hd__line-name' ) );
		$this->ui_color( 'st_line_nhc', esc_html__( 'رنگ نام (هاور)', 'tekto-core' ), self::sx( $k, ' .tk-hd__line-name:hover' ), true );

		$this->kit_heading( 'st_step_h', esc_html__( 'دکمه‌های تعداد', 'tekto-core' ) );
		$st = self::sx( $k, ' .tk-hd__step' );
		$this->kit_slider( 'st_step_s', esc_html__( 'اندازه', 'tekto-core' ), $k, '--tk-hd-step: {{SIZE}}{{UNIT}};', 24, 60 );
		$this->kit_slider( 'st_step_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), self::sx( $st, ' .tk-hd__step-icon' ), 'font-size', 10, 36 );
		$this->kit_dims( 'st_step_r', esc_html__( 'گردی', 'tekto-core' ), $st . ', ' . self::sx( $k, ' .tk-hd__qty-n' ), 'border-radius', [ 'px', '%' ] );
		$this->ui_states( 'st_step', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $st ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $st, ':hover:not(:disabled)' ) ],
		], [ 'color', 'bg', 'border' ], '', [ 'border' => '--tk-hd-step-bc: {{VALUE}};' ] );
		$this->ui_color( 'st_trash_c', esc_html__( 'رنگ حذف', 'tekto-core' ), self::sx( $st, '.is-trash' ) );
		$this->kit_typo( 'st_qty_t', self::sx( $k, ' .tk-hd__qty-n' ), esc_html__( 'عدد', 'tekto-core' ) );
		$this->kit_color( 'st_qty_c', esc_html__( 'رنگ عدد', 'tekto-core' ), self::sx( $k, ' .tk-hd__qty-n' ) );
		$this->kit_color( 'st_qty_bg', esc_html__( 'پس‌زمینهٔ عدد', 'tekto-core' ), self::sx( $k, ' .tk-hd__qty-n' ), '--tk-hd-b-bg' );

		$this->kit_heading( 'st_price_h', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_typo( 'st_old_t', self::sx( $k, ' .tk-hd__old' ), esc_html__( 'قیمت قبلی', 'tekto-core' ) );
		$this->kit_color( 'st_old_c', esc_html__( 'رنگ قیمت قبلی', 'tekto-core' ), self::sx( $k, ' .tk-hd__old' ) );
		$this->kit_typo( 'st_off_t', self::sx( $k, ' .tk-hd__off' ), esc_html__( 'برچسب تخفیف', 'tekto-core' ) );
		$this->kit_color( 'st_off_c', esc_html__( 'رنگ برچسب تخفیف', 'tekto-core' ), self::sx( $k, ' .tk-hd__off' ) );
		$this->kit_color( 'st_off_bg', esc_html__( 'پس‌زمینهٔ برچسب تخفیف', 'tekto-core' ), self::sx( $k, ' .tk-hd__off' ), 'background-color' );
		$this->kit_typo( 'st_now_t', self::sx( $k, ' .tk-hd__now .tk-hd__amount' ), esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_color( 'st_now_c', esc_html__( 'رنگ قیمت', 'tekto-core' ), self::sx( $k, ' .tk-hd__now .tk-hd__amount' ) );
		$this->kit_typo( 'st_cur_t', self::sx( $w, ' .tk-hd__cur' ), esc_html__( 'واحد پول', 'tekto-core' ) );
		$this->kit_color( 'st_cur_c', esc_html__( 'رنگ واحد پول', 'tekto-core' ), self::sx( $w, ' .tk-hd__cur' ) );

		$this->kit_heading( 'st_foot_h', esc_html__( 'جمع و دکمه', 'tekto-core' ) );
		$this->kit_typo( 'st_total_l', self::sx( $k, ' .tk-hd__total-label' ), esc_html__( 'عنوان مبلغ', 'tekto-core' ) );
		$this->kit_color( 'st_total_lc', esc_html__( 'رنگ عنوان مبلغ', 'tekto-core' ), self::sx( $k, ' .tk-hd__total-label' ) );
		$this->kit_typo( 'st_total_v', self::sx( $k, ' .tk-hd__total .tk-hd__amount' ), esc_html__( 'مبلغ', 'tekto-core' ) );
		$this->kit_color( 'st_total_vc', esc_html__( 'رنگ مبلغ', 'tekto-core' ), self::sx( $k, ' .tk-hd__total .tk-hd__amount' ) );
		$g = self::sx( $k, ' .tk-hd__go' );
		$this->kit_typo( 'st_go_t', $g, esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_slider( 'st_go_w', esc_html__( 'عرض دکمه', 'tekto-core' ), $g, 'min-width', 80, 500 );
		$this->kit_slider( 'st_go_h', esc_html__( 'ارتفاع دکمه', 'tekto-core' ), $g, 'min-height', 32, 100 );
		$this->kit_dims( 'st_go_r', esc_html__( 'گردی دکمه', 'tekto-core' ), $g, 'border-radius', [ 'px' ] );
		$this->ui_states( 'st_go', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $g ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $g, ':hover' ) ],
		], [ 'color', 'bg', 'shadow' ] );

		$this->kit_heading( 'st_cempty_h', esc_html__( 'سبد خالی', 'tekto-core' ) );
		$this->kit_color( 'st_cempty_ic', esc_html__( 'رنگ آیکون', 'tekto-core' ), self::sx( $k, ' .tk-hd__cart-empty-icon' ) );
		$this->kit_slider( 'st_cempty_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), self::sx( $k, ' .tk-hd__cart-empty-icon' ), 'font-size', 16, 120 );
		$this->kit_typo( 'st_cempty_t', self::sx( $k, ' .tk-hd__cart-empty-text' ), esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_color( 'st_cempty_c', esc_html__( 'رنگ متن', 'tekto-core' ), self::sx( $k, ' .tk-hd__cart-empty-text' ) );
		$this->kit_typo( 'st_shop_t', self::sx( $k, ' .tk-hd__shop' ), esc_html__( 'لینک فروشگاه', 'tekto-core' ) );
		$this->ui_color( 'st_shop_c', esc_html__( 'رنگ لینک فروشگاه', 'tekto-core' ), self::sx( $k, ' .tk-hd__shop' ) );
		$this->ui_color( 'st_shop_hc', esc_html__( 'رنگ لینک فروشگاه (هاور)', 'tekto-core' ), self::sx( $k, ' .tk-hd__shop:hover' ), true );
		$this->end_controls_section();
	}

	/* ================= حساب کاربری ================= */

	private function style_account( string $w, string $p, string $all ): void {
		$this->kit_section( 'st_acc', esc_html__( 'حساب کاربری', 'tekto-core' ), [ 'account' => 'yes' ] );
		$this->kit_slider( 'st_acc_gap', esc_html__( 'فاصلهٔ دکمه و متن', 'tekto-core' ), self::sx( $w, ' .tk-hd__acc-trigger' ), 'gap', 0, 40 );
		$this->kit_typo( 'st_acc_lt', self::sx( $w, ' .tk-hd__acc-label' ), esc_html__( 'عنوان کوچک', 'tekto-core' ) );
		$this->kit_color( 'st_acc_lc', esc_html__( 'رنگ عنوان کوچک', 'tekto-core' ), self::sx( $w, ' .tk-hd__acc-label' ) );
		$this->kit_typo( 'st_acc_nt', self::sx( $w, ' .tk-hd__acc-name' ), esc_html__( 'نام / ورود', 'tekto-core' ) );
		$this->kit_color( 'st_acc_nc', esc_html__( 'رنگ نام', 'tekto-core' ), self::sx( $w, ' .tk-hd__acc-name' ) );
		$this->kit_color( 'st_acc_nhc', esc_html__( 'رنگ نام (هاور)', 'tekto-core' ), self::sx( $w, ' .tk-hd__acc-trigger:hover .tk-hd__acc-name' ) );

		$this->kit_heading( 'st_menu_h', esc_html__( 'منو (کشویی و پنل موبایل)', 'tekto-core' ) );
		$this->kit_slider( 'st_menu_w', esc_html__( 'عرض منوی کشویی', 'tekto-core' ), self::sx( $w, ' .tk-hd__acc-pop' ), 'width', 200, 600 );
		$this->kit_box( 'st_menu_box', self::sx( $w, ' .tk-hd__acc-pop' ) );
		$u = self::sx( $all, ' .tk-hd__menu-user' );
		$this->kit_box( 'st_mhead_box', $u, [ 'shadow' ] );
		$this->kit_typo( 'st_mhead_t', $u, esc_html__( 'کادر نام', 'tekto-core' ) );
		$this->ui_color( 'st_mhead_c', esc_html__( 'رنگ کادر نام', 'tekto-core' ), $u );
		$i = self::sx( $all, ' .tk-hd__menu-item' );
		$this->kit_typo( 'st_mitem_t', $i, esc_html__( 'آیتم‌ها', 'tekto-core' ) );
		$this->kit_dims( 'st_mitem_p', esc_html__( 'فاصلهٔ داخلی آیتم', 'tekto-core' ), $i, 'padding', [ 'px' ] );
		$this->kit_slider( 'st_mitem_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), self::sx( $i, ' .tk-hd__menu-icon' ), 'font-size', 12, 40 );
		$this->ui_states( 'st_mitem', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $i ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $i, ':hover' ) ],
		], [ 'color', 'icon' ], '%s .tk-hd__menu-icon' );
		$this->kit_color( 'st_mitem_div', esc_html__( 'رنگ خط‌چین', 'tekto-core' ), $all, '--tk-hd-menu-div' );
		$this->ui_color( 'st_logout_c', esc_html__( 'رنگ خروج', 'tekto-core' ), self::sx( $all, ' .tk-hd__menu-item--logout' ), true );

		$this->kit_heading( 'st_sheet_h', esc_html__( 'پنل پایین موبایل', 'tekto-core' ) );
		$sb = self::sx( $p, ' .tk-hd__sheet-box' );
		$this->kit_color( 'st_sheet_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $sb, 'background-color' );
		$this->kit_dims( 'st_sheet_r', esc_html__( 'گردی', 'tekto-core' ), $sb, 'border-radius', [ 'px' ] );
		$this->kit_dims( 'st_sheet_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $sb, 'padding', [ 'px' ] );
		$this->kit_color( 'st_grip_c', esc_html__( 'رنگ دستگیره', 'tekto-core' ), $p, '--tk-hd-grip' );
		$this->end_controls_section();
	}

	/* ================= موبایل ================= */

	/** «نوار موبایل محصول و فروشگاه»: سطر، دکمه‌ها، جداکننده، نشانگر سبد، ✕، فیلد، لوگو */
	private function style_pbar( string $w ): void {
		$this->kit_section( 'st_pbar', esc_html__( 'نوار موبایل محصول و فروشگاه', 'tekto-core' ) );
		$this->add_control( 'st_pbar_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'برای دیدن تغییرات، در «موبایل: محصول تکی و فروشگاه ← پیش‌نمایش در ویرایشگر» حالت را انتخاب کنید و نمای موبایل ویرایشگر را باز کنید.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$bars = self::sx( $w, ' .tk-hd__bar--product' ) . ', ' . self::sx( $w, ' .tk-hd__bar--archive' );

		/* سطر */
		$this->kit_heading( 'st_prow_h', esc_html__( 'سطر', 'tekto-core' ) );
		$this->kit_slider( 'st_pbar_h', esc_html__( 'حداقل ارتفاع', 'tekto-core' ), $w, '--tk-hd-prow-h: {{SIZE}}{{UNIT}};', 40, 120 );
		$this->kit_slider( 'st_prow_g', esc_html__( 'فاصلهٔ ✕ تا بقیه', 'tekto-core' ), $w, '--tk-hd-prow-gap: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_box( 'st_prow_box', $bars );

		/* دکمه‌ها */
		$this->kit_heading( 'st_pbtn_h', esc_html__( 'دکمه‌ها (جستجو، سبد، حساب)', 'tekto-core' ) );
		$pb  = implode( ', ', [ self::sx( $w, ' .tk-hd__psearch' ), self::sx( $w, ' .tk-hd__pcart' ), self::sx( $w, ' .tk-hd__puser' ) ] );
		$pbh = implode( ', ', [ self::sx( $w, ' .tk-hd__psearch:hover' ), self::sx( $w, ' .tk-hd__pcart:hover' ), self::sx( $w, ' .tk-hd__puser:hover' ) ] );
		$this->kit_slider( 'st_pbtn_box', esc_html__( 'اندازهٔ کادر دکمه', 'tekto-core' ), $w, '--tk-hd-pbtn: {{SIZE}}{{UNIT}};', 24, 72 );
		$this->kit_slider( 'st_pbar_ss', esc_html__( 'اندازهٔ آیکون جستجو', 'tekto-core' ), $w, '--tk-hd-psearch: {{SIZE}}{{UNIT}};', 14, 56 );
		$this->kit_slider( 'st_pbar_is', esc_html__( 'اندازهٔ آیکون سبد', 'tekto-core' ), $w, '--tk-hd-picon: {{SIZE}}{{UNIT}};', 14, 56 );
		$this->kit_slider( 'st_pbar_us', esc_html__( 'اندازهٔ آیکون حساب', 'tekto-core' ), $w, '--tk-hd-puser: {{SIZE}}{{UNIT}};', 14, 56 );
		$this->kit_slider( 'st_pbar_g', esc_html__( 'فاصلهٔ دکمه‌ها', 'tekto-core' ), $w, '--tk-hd-pstart-gap: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_dims( 'st_pbtn_r', esc_html__( 'گردی', 'tekto-core' ), $pb, 'border-radius', [ 'px', '%' ] );
		$this->kit_border_style( 'st_pbtn_bs', $pb );
		$this->kit_dims( 'st_pbtn_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $pb, 'border-width', [ 'px' ], [ 'condition' => [ 'st_pbtn_bs!' => [ '', 'none' ] ] ] );
		$this->ui_states( 'st_pbtn', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $pb ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), $pbh ],
		], [ 'color', 'bg', 'border', 'shadow' ] );

		/* جداکننده */
		$this->kit_heading( 'st_psep_h', esc_html__( 'جداکنندهٔ دکمه‌ها', 'tekto-core' ) );
		$sep = self::sx( $w, ' .tk-hd__ptools .tk-hd__sep' );
		$this->kit_color( 'st_psep_c', esc_html__( 'رنگ', 'tekto-core' ), $sep, 'background-color' );
		$this->kit_slider( 'st_psep_hh', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-hd-psep-h: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_slider( 'st_psep_w', esc_html__( 'ضخامت (۰ = پنهان)', 'tekto-core' ), $sep, 'width', 0, 6 );

		/* نشانگر سبد */
		$this->kit_heading( 'st_pdot_h', esc_html__( 'نشانگر سبد', 'tekto-core' ) );
		$this->kit_color( 'st_pbar_dot', esc_html__( 'رنگ نقطه', 'tekto-core' ), $w, '--tk-hd-dot-c' );
		$this->kit_slider( 'st_pbar_ds', esc_html__( 'اندازهٔ نقطه', 'tekto-core' ), $w, '--tk-hd-dot: {{SIZE}}{{UNIT}};', 4, 24 );
		$this->kit_color( 'st_pdot_ring', esc_html__( 'رنگ دور نقطه / شمارنده', 'tekto-core' ), $w, '--tk-hd-dot-ring' );
		$this->kit_slider( 'st_pdot_rw', esc_html__( 'ضخامت دور', 'tekto-core' ), $w, '--tk-hd-dot-rw: {{SIZE}}{{UNIT}};', 0, 6 );
		$cnt = self::sx( $w, ' .tk-hd__pcart .tk-hd__count' );
		$this->kit_color( 'st_pcnt_bg', esc_html__( 'پس‌زمینهٔ شمارنده', 'tekto-core' ), $cnt, 'background-color', [ 'condition' => [ 'm_badge' => 'count' ] ] );
		$this->kit_color( 'st_pcnt_c', esc_html__( 'رنگ عدد', 'tekto-core' ), $cnt, 'color', [ 'condition' => [ 'm_badge' => 'count' ] ] );
		$this->kit_typo( 'st_pcnt_t', $cnt, esc_html__( 'تایپوگرافی شمارنده', 'tekto-core' ) );

		/* بازگشت */
		$this->kit_heading( 'st_back_h', esc_html__( 'دکمهٔ بازگشت (✕)', 'tekto-core' ) );
		$bk = self::sx( $w, ' .tk-hd__back' );
		$this->kit_slider( 'st_back_box', esc_html__( 'اندازهٔ کادر', 'tekto-core' ), $w, '--tk-hd-back-box: {{SIZE}}{{UNIT}};', 24, 72 );
		$this->kit_slider( 'st_back_s', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w, '--tk-hd-back-s: {{SIZE}}{{UNIT}};', 14, 56 );
		$this->add_responsive_control( 'st_back_pull', [
			'label'       => esc_html__( 'جابه‌جایی به سمت لبه', 'tekto-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => -24, 'max' => 24 ] ],
			'description' => esc_html__( 'منفی = نزدیک‌تر به لبهٔ صفحه (آیکون با لبهٔ محتوا هم‌تراز می‌شود).', 'tekto-core' ),
			'selectors'   => [ $w => '--tk-hd-back-pull: {{SIZE}}{{UNIT}};' ],
		] );
		$this->kit_dims( 'st_back_r', esc_html__( 'گردی', 'tekto-core' ), $bk, 'border-radius', [ 'px', '%' ] );
		$this->kit_border_style( 'st_back_bs', $bk );
		$this->kit_dims( 'st_back_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $bk, 'border-width', [ 'px' ], [ 'condition' => [ 'st_back_bs!' => [ '', 'none' ] ] ] );
		$this->ui_states( 'st_back', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $bk ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $bk, ':hover' ) ],
		], [ 'color', 'bg', 'border' ] );

		/* فیلد فروشگاه */
		$this->kit_heading( 'st_pfield_h', esc_html__( 'فیلد جستجوی فروشگاه', 'tekto-core' ) );
		$f = self::sx( $w, ' .tk-hd__bar--archive .tk-hd__field' );
		$this->kit_slider( 'st_pfield_hh', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-hd-field-m: {{SIZE}}{{UNIT}};', 36, 96 );
		$this->kit_dims( 'st_pfield_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), self::sx( $w, ' .tk-hd__bar--archive button.tk-hd__field' ), 'padding', [ 'px' ] );
		$this->kit_dims( 'st_pfield_r', esc_html__( 'گردی', 'tekto-core' ), $f, 'border-radius', [ 'px' ] );
		$this->kit_dims( 'st_pfield_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), self::sx( $w, ' .tk-hd__bar--archive button.tk-hd__field' ), 'border-width', [ 'px' ] );
		$this->kit_typo( 'st_pfield_t', $f );
		$this->kit_color( 'st_pfield_ic', esc_html__( 'رنگ آیکون', 'tekto-core' ), $f, '--tk-hd-field-ic' );
		$this->kit_slider( 'st_pfield_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), self::sx( $f, ' .tk-hd__field-icon' ), 'font-size: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 12, 40 );
		$this->kit_color( 'st_pfield_hint', esc_html__( 'رنگ متن هاور («برای جستجو کلیک کنید»)', 'tekto-core' ), $f, '--tk-hd-hint' );
		$this->ui_states( 'st_pfield', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $f ],
			'h' => [ esc_html__( 'هاور', 'tekto-core' ), self::sx( $f, ':hover' ) ],
		], [ 'color', 'bg', 'border', 'shadow' ] );

		/* لوگو */
		$this->kit_heading( 'st_plogo_h', esc_html__( 'لوگو (محصول تکی)', 'tekto-core' ) );
		$this->kit_slider( 'st_plogo_w', esc_html__( 'عرض لوگو', 'tekto-core' ), $w, '--tk-hd-plogo: {{SIZE}}{{UNIT}};', 40, 240 );

		/* چسبیده هنگام اسکرول — فقط در این حالت، به‌جای کادر «سطر» */
		$on = [ 'condition' => [ 'm_product' => 'compact', 'mp_sticky' => 'yes' ] ];
		$this->kit_heading( 'st_stick_h', esc_html__( 'حالت چسبیده (هنگام اسکرول، محصول تکی)', 'tekto-core' ) );
		$this->add_control( 'st_stick_note', $on + [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'فقط وقتی صفحه اسکرول شده و نوار بالای صفحه چسبیده اعمال می‌شود؛ نوار تمام‌عرض است.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$this->kit_slider( 'st_stick_hh', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-hd-st-h: {{SIZE}}{{UNIT}};', 32, 120, [ 'px' ], $on );
		$this->kit_slider( 'st_stick_px', esc_html__( 'فاصلهٔ داخلی کناری', 'tekto-core' ), $w, '--tk-hd-st-px: {{SIZE}}{{UNIT}};', 0, 64, [ 'px' ], $on );
		$this->kit_color( 'st_stick_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-hd-st-bg', $on );
		$this->kit_slider( 'st_stick_bw', esc_html__( 'ضخامت خط پایین (۰ = بدون خط)', 'tekto-core' ), $w, '--tk-hd-st-bw: {{SIZE}}{{UNIT}};', 0, 6, [ 'px' ], $on );
		$this->kit_color( 'st_stick_bc', esc_html__( 'رنگ خط پایین', 'tekto-core' ), $w, '--tk-hd-st-bc', $on );
		$this->kit_shadow( 'st_stick_sh', $w, '--tk-hd-st-shadow', esc_html__( 'سایه', 'tekto-core' ) );
		$this->end_controls_section();
	}

	private function style_mobile( string $w, string $p, string $all ): void {
		/* پنل دسته‌ها در موبایل */
		$this->kit_section( 'st_rows', esc_html__( 'پنل دسته‌ها (موبایل)', 'tekto-core' ), [ 'cats' => 'yes' ] );
		$r = self::sx( $p, ' .tk-hd__row' );
		$this->kit_slider( 'st_rows_g', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), self::sx( $p, ' .tk-hd__rows' ), 'gap', 0, 40 );
		$this->kit_slider( 'st_row_h', esc_html__( 'حداقل ارتفاع ردیف', 'tekto-core' ), $r, 'min-height', 40, 120 );
		$this->kit_dims( 'st_row_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $r, '--tk-hd-row-p', [ 'px' ] );
		$this->kit_dims( 'st_row_r', esc_html__( 'گردی', 'tekto-core' ), $r, 'border-radius', [ 'px' ] );
		$this->kit_typo( 'st_row_t', $r );
		$this->kit_slider( 'st_row_img', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $r, '--tk-hd-cat-img: {{SIZE}}{{UNIT}};', 16, 80 );
		$this->ui_states( 'st_row', [
			'n' => [ esc_html__( 'عادی', 'tekto-core' ), $r ],
			'h' => [ esc_html__( 'هاور / فعال', 'tekto-core' ), self::sx( $r, ':hover' ) . ', ' . self::sx( $r, '.is-active' ) ],
		], [ 'color', 'bg', 'border', 'shadow' ], '', [ 'border' => '--tk-hd-row-bc: {{VALUE}};' ] );
		$this->end_controls_section();

		/* نوار موبایل محصول تکی و فروشگاه */
		$this->style_pbar( $w );

		/* نوار پایین */
		$this->kit_section( 'st_nav', esc_html__( 'نوار پایین موبایل', 'tekto-core' ), [ 'nav' => 'yes' ] );
		$n = self::sx( $p, '.tk-hd__nav' );
		$this->kit_color( 'st_nav_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $n, 'background-color' );
		$this->kit_color( 'st_nav_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $n, '--tk-hd-nav-c' );
		$this->kit_color( 'st_nav_ac', esc_html__( 'رنگ آیکون فعال', 'tekto-core' ), $n, '--tk-hd-nav-active' );
		$this->kit_color( 'st_nav_dot', esc_html__( 'رنگ نقطهٔ فعال', 'tekto-core' ), $n, '--tk-hd-nav-dot' );
		$this->kit_color( 'st_nav_sep', esc_html__( 'رنگ جداکننده', 'tekto-core' ), $n, '--tk-hd-nav-sep' );
		$this->kit_slider( 'st_nav_h', esc_html__( 'ارتفاع', 'tekto-core' ), $p, '--tk-hd-nav-h: {{SIZE}}{{UNIT}};', 44, 110 );
		$this->kit_slider( 'st_nav_is', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $n, '--tk-hd-nav-icon: {{SIZE}}{{UNIT}};', 14, 40 );
		$this->kit_slider( 'st_nav_off', esc_html__( 'فاصله از لبه‌ها', 'tekto-core' ), $p, '--tk-hd-nav-off: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_dims( 'st_nav_r', esc_html__( 'گردی', 'tekto-core' ), $n, 'border-radius', [ 'px' ] );
		$this->kit_shadow( 'st_nav_sh', $n );
		$this->kit_heading( 'st_navc_h', esc_html__( 'شمارندهٔ سبد', 'tekto-core' ) );
		$this->kit_color( 'st_navc_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), self::sx( $n, ' .tk-hd__count' ), 'background-color' );
		$this->kit_color( 'st_navc_c', esc_html__( 'رنگ', 'tekto-core' ), self::sx( $n, ' .tk-hd__count' ) );
		$this->kit_color( 'st_navc_bc', esc_html__( 'رنگ دور', 'tekto-core' ), self::sx( $n, ' .tk-hd__count' ), 'box-shadow: 0 0 0 2px {{VALUE}};' );
		$this->end_controls_section();
	}
}
