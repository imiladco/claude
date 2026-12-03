<?php
namespace Tekto_Core\Widgets\Cart_Page;

use Elementor\Controls_Manager;
use Tekto_Core\Products\Cart_Lines;
use Tekto_Core\Products\Cart_View;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Number_Formatter;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «صفحهٔ سبد خرید» (یکجا): فهرست کالاها با تعداد و حذف (با بازگردانی)،
 * «جزییات پرداخت» با سود خرید و ثبت سفارش، حالت سبد خالی، و در موبایل نوار
 * پایین با کشوی جزییات. تغییرها با همان مدل مشترک سبد (Store API ووکامرس)
 * که ویجت «افزودن به سبد» دارد.
 */
class Cart_Page extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-cart-page';
	}

	public function get_title(): string {
		return esc_html__( 'صفحهٔ سبد خرید', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-cart';
	}

	public function get_keywords(): array {
		return [ 'cart', 'basket', 'checkout', 'woocommerce', 'سبد', 'خرید', 'پرداخت', 'سفارش', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-cart-page' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-cart-store', 'tekto-jump', 'tekto-cart-page' ];
	}

	private function icon_control( string $id, string $label, string $design_label, array $condition = [] ): void {
		$this->add_control( $id . '_type', [ 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => $design_label, Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ], 'condition' => $condition ] );
		$this->add_control( $id, [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => $condition + [ $id . '_type' => Icons::CUSTOM ] ] );
	}

	private function link_controls( string $p, string $default_target, array $condition ): void {
		$this->add_control( $p . '_link', [ 'label' => esc_html__( 'با کلیک', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'section', 'options' => [ 'section' => esc_html__( 'پرش نرم به بخشی از همین صفحه', 'tekto-core' ), 'url' => esc_html__( 'لینک دلخواه', 'tekto-core' ) ], 'condition' => $condition ] );
		$this->add_control( $p . '_target', [ 'label' => esc_html__( 'بخش مقصد', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => $default_target, 'label_block' => true, 'description' => esc_html__( 'شناسه یا انتخابگر CSS؛ مثلاً بخش علاقه‌مندی‌ها با شناسهٔ wishlist.', 'tekto-core' ), 'condition' => $condition + [ $p . '_link' => 'section' ] ] );
		$this->add_control( $p . '_url', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'condition' => $condition + [ $p . '_link' => 'url' ] ] );
	}

	protected function register_controls(): void {
		$text = static function ( string $label, string $default, array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ];
		};

		$this->start_controls_section( 'section_cart', [ 'label' => esc_html__( 'سبد خرید', 'tekto-core' ) ] );
		$this->add_control( 'editor_state', [ 'label' => esc_html__( 'نمایش در ویرایشگر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'items', 'options' => [ 'items' => esc_html__( 'سبد با کالا (نمونه)', 'tekto-core' ), 'empty' => esc_html__( 'سبد خالی', 'tekto-core' ), 'error' => esc_html__( 'کالای ناموجود', 'tekto-core' ) ], 'description' => esc_html__( 'فقط برای استایل‌دادن؛ در سایت سبد واقعی بازدیدکننده.', 'tekto-core' ) ] );
		$this->add_control( 'title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'سبد خرید شما', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->icon_control( 'title_icon', esc_html__( 'آیکون عنوان', 'tekto-core' ), esc_html__( 'فروشگاه (طرح)', 'tekto-core' ) );
		$this->add_control( 'price_mode', [ 'label' => esc_html__( 'قیمت هر ردیف', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'line', 'options' => [ 'line' => esc_html__( 'قیمت × تعداد', 'tekto-core' ), 'unit' => esc_html__( 'قیمت یک عدد', 'tekto-core' ) ], 'separator' => 'before' ] );
		$this->add_control( 'badge_format', $text( esc_html__( 'قالب بج تخفیف', 'tekto-core' ), '%{percent}' ) );
		$this->add_control( 'currency_text', $text( esc_html__( 'متن واحد پول', 'tekto-core' ), esc_html__( 'تومان', 'tekto-core' ), [ 'placeholder' => esc_html__( 'خالی = نماد ووکامرس', 'tekto-core' ) ] ) );
		$this->add_control( 'digits', [ 'label' => esc_html__( 'ارقام', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'fa', 'options' => [ 'fa' => esc_html__( 'فارسی', 'tekto-core' ), 'en' => esc_html__( 'انگلیسی', 'tekto-core' ) ] ] );
		$this->add_control( 'thousand_separator', [ 'label' => esc_html__( 'جداکنندهٔ هزارگان', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => '.', 'options' => [ '' => esc_html__( 'تنظیمات ووکامرس', 'tekto-core' ), '.' => esc_html__( 'نقطه (۱.۰۰۰) — طرح', 'tekto-core' ), ',' => esc_html__( 'ویرگول (۱,۰۰۰)', 'tekto-core' ), '٬' => esc_html__( 'جداکنندهٔ فارسی (۱٬۰۰۰)', 'tekto-core' ), 'none' => esc_html__( 'بدون جداکننده', 'tekto-core' ) ] ] );
		$this->add_control( 'qty_input', [ 'label' => esc_html__( 'تایپ تعداد در کادر', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'undo', [ 'label' => esc_html__( 'بازگردانی کالای حذف‌شده', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'پس از حذف، چند ثانیه «… حذف شد — بازگردانی».', 'tekto-core' ) ] );
		$this->add_control( 'undo_text', $text( esc_html__( 'متن حذف', 'tekto-core' ), esc_html__( '«{name}» از سبد حذف شد.', 'tekto-core' ), [ 'condition' => [ 'undo' => 'yes' ] ] ) );
		$this->add_control( 'undo_btn', $text( esc_html__( 'متن دکمهٔ بازگردانی', 'tekto-core' ), esc_html__( 'بازگردانی', 'tekto-core' ), [ 'condition' => [ 'undo' => 'yes' ] ] ) );
		$this->add_control( 'undo_time', [ 'label' => esc_html__( 'مدت (ثانیه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 6, 'min' => 2, 'max' => 30, 'condition' => [ 'undo' => 'yes' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_corner', [ 'label' => esc_html__( 'دکمهٔ گوشهٔ سرتیتر', 'tekto-core' ) ] );
		$this->add_control( 'show_corner', [ 'label' => esc_html__( 'نمایش', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'طرح: آیکون فهرست علاقه‌مندی‌ها با عدد؛ عدد را می‌شود از جت‌انجین (Dynamic Tags) داد.', 'tekto-core' ) ] );
		$c = [ 'show_corner' => 'yes' ];
		$this->icon_control( 'corner_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'فهرست علاقه‌مندی (طرح)', 'tekto-core' ), $c );
		$this->add_control( 'corner_badge', $text( esc_html__( 'عدد روی آیکون', 'tekto-core' ), '', [ 'dynamic' => [ 'active' => true ], 'description' => esc_html__( 'خالی = بدون عدد.', 'tekto-core' ), 'condition' => $c ] ) );
		$this->add_control( 'corner_label', $text( esc_html__( 'برچسب (برای صفحه‌خوان)', 'tekto-core' ), esc_html__( 'علاقه‌مندی‌ها', 'tekto-core' ), [ 'condition' => $c ] ) );
		$this->link_controls( 'corner', '#wishlist', $c );
		$this->end_controls_section();

		$this->start_controls_section( 'section_empty', [ 'label' => esc_html__( 'سبد خالی', 'tekto-core' ) ] );
		$this->add_control( 'empty_image', [ 'label' => esc_html__( 'تصویر', 'tekto-core' ), 'type' => Controls_Manager::MEDIA, 'description' => esc_html__( 'خالی = آیکون سبد.', 'tekto-core' ) ] );
		$this->add_control( 'empty_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'هنوز هیچ محصولی را به سبد اضافه نکرده اید', 'tekto-core' ) ) );
		$this->add_control( 'empty_text', $text( esc_html__( 'متن', 'tekto-core' ), esc_html__( 'با تماشای لیست زیر محصول خود را انتخاب کنید', 'tekto-core' ) ) );
		$this->add_control( 'show_empty_btn', [ 'label' => esc_html__( 'دکمه', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$e = [ 'show_empty_btn' => 'yes' ];
		$this->add_control( 'empty_btn_text', $text( esc_html__( 'متن دکمه', 'tekto-core' ), esc_html__( 'مشاهده لیست', 'tekto-core' ), [ 'condition' => $e ] ) );
		$this->icon_control( 'empty_btn_icon', esc_html__( 'آیکون دکمه', 'tekto-core' ), esc_html__( 'فهرست علاقه‌مندی (طرح)', 'tekto-core' ), $e );
		$this->link_controls( 'empty_btn', '#wishlist', $e );
		$this->end_controls_section();

		$this->start_controls_section( 'section_summary', [ 'label' => esc_html__( 'جزییات پرداخت', 'tekto-core' ) ] );
		$this->add_control( 'summary_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'جزییات پرداخت', 'tekto-core' ) ) );
		$this->add_control( 'row_items', $text( esc_html__( 'ردیف مجموع قیمت کالاها', 'tekto-core' ), esc_html__( 'مجموع قیمت کالا ها ({n})', 'tekto-core' ), [ 'description' => esc_html__( 'قیمت پیش از تخفیف؛ {n} = تعداد کالا', 'tekto-core' ) ] ) );
		$this->add_control( 'savings', [ 'label' => esc_html__( 'ردیف سود خرید', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'row_savings', $text( esc_html__( 'متن آن', 'tekto-core' ), esc_html__( 'سود شما از خرید', 'tekto-core' ), [ 'condition' => [ 'savings' => 'yes' ] ] ) );
		$this->icon_control( 'savings_icon', esc_html__( 'آیکون سود', 'tekto-core' ), esc_html__( 'سکه (طرح)', 'tekto-core' ), [ 'savings' => 'yes' ] );
		$this->add_control( 'extra_rows', [ 'label' => esc_html__( 'کوپن، ارسال و کارمزد (اگر هست)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$x = [ 'extra_rows' => 'yes' ];
		$this->add_control( 'row_coupon', $text( esc_html__( 'ردیف کوپن', 'tekto-core' ), esc_html__( 'تخفیف کد', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'row_shipping', $text( esc_html__( 'ردیف ارسال', 'tekto-core' ), esc_html__( 'هزینهٔ ارسال', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'free_text', $text( esc_html__( 'ارسال رایگان', 'tekto-core' ), esc_html__( 'رایگان', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'row_fees', $text( esc_html__( 'ردیف کارمزد', 'tekto-core' ), esc_html__( 'هزینه‌های دیگر', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'row_total', $text( esc_html__( 'ردیف مجموع', 'tekto-core' ), esc_html__( 'مجموع سبد خرید', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'checkout_text', $text( esc_html__( 'دکمهٔ ثبت سفارش', 'tekto-core' ), esc_html__( 'ثبت سفارش', 'tekto-core' ) ) );
		$this->add_control( 'note', [ 'label' => esc_html__( 'یادداشت', 'tekto-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => esc_html__( 'مبلغ سفارش هنوز پرداخت نشده و در صورت اتمام موجودی، کالاها از سبد حذف می‌شوند', 'tekto-core' ) ] );
		$this->icon_control( 'note_icon', esc_html__( 'آیکون یادداشت', 'tekto-core' ), esc_html__( 'اطلاعات (طرح)', 'tekto-core' ) );
		$this->add_control( 'errors_text', $text( esc_html__( 'پیام کالای ناموجود', 'tekto-core' ), esc_html__( 'موجودی برخی کالاها تغییر کرده؛ پیش از ثبت سفارش آن‌ها را اصلاح یا حذف کنید.', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'چیدمان و موبایل', 'tekto-core' ) ] );
		$this->add_responsive_control( 'layout', [
			'label'          => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'side',
			'tablet_default' => 'stack',
			'mobile_default' => 'stack',
			'options'        => [ 'side' => esc_html__( 'جزییات پرداخت کنار سبد', 'tekto-core' ), 'stack' => esc_html__( 'زیر هم', 'tekto-core' ) ],
			'prefix_class'   => 'tk-cart-layout%s-',
		] );
		$this->add_responsive_control( 'summary_mode', [
			'label'          => esc_html__( 'جزییات پرداخت', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'card',
			'tablet_default' => 'card',
			'mobile_default' => 'bar',
			'options'        => [ 'card' => esc_html__( 'کارت در صفحه', 'tekto-core' ), 'bar' => esc_html__( 'نوار پایین صفحه + کشو (طرح موبایل)', 'tekto-core' ) ],
			'prefix_class'   => 'tk-cart-sum%s-',
		] );
		$this->add_control( 'sticky', [ 'label' => esc_html__( 'کارت جزییات هنگام اسکرول بچسبد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-cart-sticky-' ] );
		$this->add_control( 'sticky_top', [ 'label' => esc_html__( 'فاصله از بالا (px)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 24, 'selectors' => [ '{{WRAPPER}} .tk-cart' => '--tk-cart-sticky-top: {{VALUE}}px;' ], 'condition' => [ 'sticky' => 'yes' ] ] );
		$this->add_control( 'bar_count', $text( esc_html__( 'متن نوار موبایل', 'tekto-core' ), esc_html__( 'جمع {n} کالا', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w   = '{{WRAPPER}} .tk-cart';
		$m   = $w . ' .tk-cart__main';
		$s   = $w . ' .tk-cart__summary';
		$it  = $w . ' .tk-cart__item';
		$q   = $w . ' .tk-cart__qty';
		$btn = $w . ' .tk-cart__checkout';

		$this->kit_section( 'st_layout', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ دو ستون', 'tekto-core' ), $w, 'gap', 0, 80 );
		$this->kit_slider( 'st_sum_w', esc_html__( 'عرض جزییات پرداخت', 'tekto-core' ), $w, '--tk-cart-sum-w: {{SIZE}}{{UNIT}};', 200, 600, [ 'px', '%' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_main', esc_html__( 'کارت سبد', 'tekto-core' ) );
		$this->kit_box( 'st_main', $m );
		$this->kit_heading( 'st_head_h', esc_html__( 'سرتیتر', 'tekto-core' ) );
		$this->kit_slider( 'st_head_gap', esc_html__( 'فاصله تا کالاها', 'tekto-core' ), $w . ' .tk-cart__head', 'margin-bottom', 0, 80 );
		$this->kit_typo( 'st_title_typo', $w . ' .tk-cart__title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-cart__title' );
		$this->kit_color( 'st_title_icon_c', esc_html__( 'رنگ آیکون عنوان', 'tekto-core' ), $w . ' .tk-cart__title-icon' );
		$this->kit_slider( 'st_title_icon', esc_html__( 'اندازهٔ آیکون عنوان', 'tekto-core' ), $w . ' .tk-cart__title-icon', 'font-size', 10, 48 );
		$this->kit_heading( 'st_corner_h', esc_html__( 'دکمهٔ گوشه', 'tekto-core' ) );
		$this->kit_slider( 'st_corner_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w . ' .tk-cart__corner', 'font-size', 10, 48 );
		$this->kit_color( 'st_corner_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $w . ' .tk-cart__corner' );
		$this->kit_color( 'st_badge_bg', esc_html__( 'پس‌زمینهٔ عدد', 'tekto-core' ), $w . ' .tk-cart__corner-badge', 'background-color' );
		$this->kit_color( 'st_badge_c', esc_html__( 'رنگ عدد', 'tekto-core' ), $w . ' .tk-cart__corner-badge' );
		$this->end_controls_section();

		$this->kit_section( 'st_items', esc_html__( 'کالاها', 'tekto-core' ) );
		$this->kit_slider( 'st_item_pad', esc_html__( 'فاصلهٔ عمودی هر کالا', 'tekto-core' ), $it, '--tk-cart-item-pad: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_color( 'st_item_line', esc_html__( 'خط بین کالاها', 'tekto-core' ), $w, '--tk-cart-line' );
		$this->kit_slider( 'st_thumb', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $w, '--tk-cart-thumb: {{SIZE}}{{UNIT}};', 40, 200 );
		$this->kit_dims( 'st_thumb_r', esc_html__( 'گردی تصویر', 'tekto-core' ), $w . ' .tk-cart__thumb', 'border-radius', [ 'px', '%' ] );
		$this->kit_typo( 'st_name_typo', $w . ' .tk-cart__name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_color( 'st_name_c', esc_html__( 'رنگ نام', 'tekto-core' ), $w . ' .tk-cart__name' );
		$this->kit_typo( 'st_meta_typo', $w . ' .tk-cart__meta', esc_html__( 'گونه (رنگ : قرمز)', 'tekto-core' ) );
		$this->kit_color( 'st_meta_c', esc_html__( 'رنگ گونه', 'tekto-core' ), $w . ' .tk-cart__meta' );
		$this->kit_color( 'st_error_c', esc_html__( 'رنگ خطای کالا', 'tekto-core' ), $w, '--tk-cart-error' );
		$this->end_controls_section();

		$this->kit_section( 'st_price', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_typo( 'st_now_typo', $w . ' .tk-cart__now .tk-cart__amount', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_color( 'st_now_c', esc_html__( 'رنگ قیمت', 'tekto-core' ), $w . ' .tk-cart__now .tk-cart__amount' );
		$this->kit_typo( 'st_cur_typo', $w . ' .tk-cart__currency', esc_html__( 'واحد پول', 'tekto-core' ) );
		$this->kit_color( 'st_cur_c', esc_html__( 'رنگ واحد پول', 'tekto-core' ), $w . ' .tk-cart__currency' );
		$this->kit_typo( 'st_old_typo', $w . ' .tk-cart__old', esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ) );
		$this->kit_color( 'st_old_c', esc_html__( 'رنگ قیمت پیش از تخفیف', 'tekto-core' ), $w . ' .tk-cart__old' );
		$this->kit_typo( 'st_badge_typo', $w . ' .tk-cart__badge', esc_html__( 'بج تخفیف', 'tekto-core' ) );
		$this->kit_color( 'st_tbadge_bg', esc_html__( 'پس‌زمینهٔ بج', 'tekto-core' ), $w . ' .tk-cart__badge', 'background-color' );
		$this->kit_color( 'st_tbadge_c', esc_html__( 'رنگ بج', 'tekto-core' ), $w . ' .tk-cart__badge' );
		$this->end_controls_section();

		$this->kit_section( 'st_qty', esc_html__( 'کادر تعداد', 'tekto-core' ) );
		$this->kit_slider( 'st_qty_size', esc_html__( 'اندازهٔ دکمه‌ها', 'tekto-core' ), $w, '--tk-cart-qty: {{SIZE}}{{UNIT}};', 24, 64 );
		$this->kit_slider( 'st_qty_gap', esc_html__( 'فاصله', 'tekto-core' ), $q, 'gap', 0, 24 );
		$this->kit_dims( 'st_qty_r', esc_html__( 'گردی', 'tekto-core' ), $q . ' .tk-cart__step, ' . $q . ' .tk-cart__num', 'border-radius', [ 'px', '%' ] );
		$this->kit_color( 'st_qty_border', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $q . ' .tk-cart__step, ' . $q . ' .tk-cart__num', 'border-color' );
		$this->kit_color( 'st_qty_c', esc_html__( 'رنگ + و −', 'tekto-core' ), $q . ' .tk-cart__step' );
		$this->kit_color( 'st_trash_c', esc_html__( 'رنگ حذف', 'tekto-core' ), $q . ' .tk-cart__step.is-trash' );
		$this->kit_typo( 'st_num_typo', $q . ' .tk-cart__num-input', esc_html__( 'عدد', 'tekto-core' ) );
		$this->end_controls_section();

		$this->kit_section( 'st_sum', esc_html__( 'جزییات پرداخت', 'tekto-core' ) );
		$this->kit_box( 'st_sum', $s );
		$this->kit_typo( 'st_sum_title_typo', $w . ' .tk-cart__sum-title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_sum_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-cart__sum-title' );
		$this->kit_slider( 'st_rows_gap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $w . ' .tk-cart__rows', 'row-gap', 0, 48 );
		$this->kit_typo( 'st_row_label_typo', $w . ' .tk-cart__row-label', esc_html__( 'برچسب ردیف', 'tekto-core' ) );
		$this->kit_color( 'st_row_label_c', esc_html__( 'رنگ برچسب', 'tekto-core' ), $w . ' .tk-cart__row-label' );
		$this->kit_typo( 'st_row_value_typo', $w . ' .tk-cart__row-value .tk-cart__amount', esc_html__( 'مبلغ ردیف', 'tekto-core' ) );
		$this->kit_color( 'st_row_value_c', esc_html__( 'رنگ مبلغ', 'tekto-core' ), $w . ' .tk-cart__row-value .tk-cart__amount' );
		$this->kit_color( 'st_savings_c', esc_html__( 'رنگ ردیف سود', 'tekto-core' ), $w, '--tk-cart-save' );
		$this->kit_heading( 'st_btn_h', esc_html__( 'دکمهٔ ثبت سفارش', 'tekto-core' ) );
		$this->kit_typo( 'st_btn_typo', $btn );
		$this->kit_slider( 'st_btn_h2', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-cart-btn-h: {{SIZE}}{{UNIT}};', 32, 100 );
		$this->kit_dims( 'st_btn_r', esc_html__( 'گردی', 'tekto-core' ), $btn, 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_btn', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $btn ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $btn . ':hover' ],
		], [ 'color', 'bg', 'shadow' ] );
		$this->kit_heading( 'st_note_h', esc_html__( 'یادداشت', 'tekto-core' ) );
		$this->kit_typo( 'st_note_typo', $w . ' .tk-cart__note' );
		$this->kit_color( 'st_note_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-cart__note' );
		$this->end_controls_section();

		$this->kit_section( 'st_empty', esc_html__( 'سبد خالی', 'tekto-core' ) );
		$this->kit_slider( 'st_empty_art', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $w, '--tk-cart-art: {{SIZE}}{{UNIT}};', 60, 400 );
		$this->kit_typo( 'st_empty_title_typo', $w . ' .tk-cart__empty-title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_empty_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-cart__empty-title' );
		$this->kit_typo( 'st_empty_text_typo', $w . ' .tk-cart__empty-text', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_color( 'st_empty_text_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-cart__empty-text' );
		$this->kit_box( 'st_empty_box', $w . ' .tk-cart__empty' );
		$this->kit_heading( 'st_empty_btn_h', esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_typo( 'st_empty_btn_typo', $w . ' .tk-cart__empty-btn' );
		$this->kit_states( 'st_empty_btn', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $w . ' .tk-cart__empty-btn' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' .tk-cart__empty-btn:hover' ],
		], [ 'color', 'bg', 'border' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_bar', esc_html__( 'نوار و کشوی موبایل', 'tekto-core' ) );
		$this->kit_color( 'st_bar_bg', esc_html__( 'پس‌زمینهٔ نوار', 'tekto-core' ), $w, '--tk-cart-bar-bg' );
		$this->kit_color( 'st_bar_line', esc_html__( 'خط بالای نوار', 'tekto-core' ), $w, '--tk-cart-bar-line' );
		$this->kit_color( 'st_bar_count_c', esc_html__( 'رنگ «جمع n کالا»', 'tekto-core' ), $w . ' .tk-cart__bar-count' );
		$this->kit_typo( 'st_bar_count_typo', $w . ' .tk-cart__bar-count' );
		$this->kit_color( 'st_sheet_bg', esc_html__( 'پس‌زمینهٔ کشو', 'tekto-core' ), $w, '--tk-cart-sheet-bg' );
		$this->kit_color( 'st_backdrop', esc_html__( 'پردهٔ پشت کشو', 'tekto-core' ), $w, '--tk-cart-backdrop' );
		$this->add_control( 'st_z', [ 'label' => esc_html__( 'z-index', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'selectors' => [ $w => '--tk-cart-z: {{VALUE}};' ] ] );
		$this->end_controls_section();
	}

	private function icon( array $s, string $id, string $design ): string {
		return Icons::wrap( Icons::inner( Icons::type( $s[ $id . '_type' ] ?? Icons::DESIGN ), is_array( $s[ $id ] ?? null ) ? $s[ $id ] : [], $design ), 'tk-cart__svg' );
	}

	private static function link( array $s, string $p, string $fallback ): array {
		if ( 'url' === ( $s[ $p . '_link' ] ?? 'section' ) ) {
			return [ 'href' => (string) ( ( (array) ( $s[ $p . '_url' ] ?? [] ) )['url'] ?? '' ), 'jump' => '' ];
		}
		$target = trim( (string) ( $s[ $p . '_target' ] ?? '' ) ) ?: $fallback;
		$first  = trim( explode( ',', $target )[0] );

		return [ 'href' => preg_match( '/^#[A-Za-z][\w-]*$/', $first ) ? $first : $fallback, 'jump' => $target ];
	}

	protected function render(): void {
		try {
			$this->render_cart();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core cart page: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش سبد خرید؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_cart(): void {
		$s    = $this->get_settings_for_display();
		$edit = $this->is_edit_mode();
		if ( $edit ) {
			$state = (string) ( $s['editor_state'] ?? 'items' );
			$view  = 'empty' === $state ? [ 'lines' => [], 'totals' => Cart_View::sample()['totals'] ] : Cart_View::sample();
			if ( 'error' === $state ) {
				$view['lines'][1]['error'] = __( 'ناموجود شد؛ برای ثبت سفارش از سبد حذفش کنید.', 'tekto-core' );
				$view['totals']['errors']  = 1;
			}
		} else {
			$cart = function_exists( 'WC' ) && WC() && isset( WC()->cart ) ? WC()->cart : null;
			if ( $cart && method_exists( $cart, 'calculate_totals' ) && ! did_action( 'woocommerce_before_calculate_totals' ) ) {
				$cart->calculate_totals();
			}
			$view = Cart_View::build( $cart );
		}

		$sep = (string) ( $s['thousand_separator'] ?? '.' );
		$fmt = Number_Formatter::from_woocommerce( '' === $sep ? null : ( 'none' === $sep ? '' : $sep ), 'en' !== ( $s['digits'] ?? 'fa' ) );
		$cur = trim( (string) ( $s['currency_text'] ?? '' ) );
		if ( '' === $cur && function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$cur = html_entity_decode( (string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		}
		$t = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};
		$texts = [
			'title'        => $t( 'title', __( 'سبد خرید شما', 'tekto-core' ) ),
			'currency'     => $cur,
			'badge'        => false !== strpos( (string) ( $s['badge_format'] ?? '' ), '{percent}' ) ? (string) $s['badge_format'] : '%{percent}',
			'summary'      => $t( 'summary_title', __( 'جزییات پرداخت', 'tekto-core' ) ),
			'row_items'    => $t( 'row_items', __( 'مجموع قیمت کالا ها ({n})', 'tekto-core' ) ),
			'row_savings'  => $t( 'row_savings', __( 'سود شما از خرید', 'tekto-core' ) ),
			'row_coupon'   => $t( 'row_coupon', __( 'تخفیف کد', 'tekto-core' ) ),
			'row_shipping' => $t( 'row_shipping', __( 'هزینهٔ ارسال', 'tekto-core' ) ),
			'free'         => $t( 'free_text', __( 'رایگان', 'tekto-core' ) ),
			'row_fees'     => $t( 'row_fees', __( 'هزینه‌های دیگر', 'tekto-core' ) ),
			'row_total'    => $t( 'row_total', __( 'مجموع سبد خرید', 'tekto-core' ) ),
			'checkout'     => $t( 'checkout_text', __( 'ثبت سفارش', 'tekto-core' ) ),
			'note'         => trim( (string) ( $s['note'] ?? '' ) ),
			'errors'       => $t( 'errors_text', __( 'موجودی برخی کالاها تغییر کرده؛ پیش از ثبت سفارش آن‌ها را اصلاح یا حذف کنید.', 'tekto-core' ) ),
			'empty_title'  => $t( 'empty_title', __( 'هنوز هیچ محصولی را به سبد اضافه نکرده اید', 'tekto-core' ) ),
			'empty_text'   => trim( (string) ( $s['empty_text'] ?? '' ) ),
			'bar_count'    => $t( 'bar_count', __( 'جمع {n} کالا', 'tekto-core' ) ),
		];

		$empty_img = '';
		$media     = (array) ( $s['empty_image'] ?? [] );
		if ( ! empty( $media['id'] ) ) {
			$empty_img = wp_get_attachment_image( (int) $media['id'], 'medium', false, [ 'class' => 'tk-cart__empty-img', 'loading' => 'lazy', 'alt' => '' ] );
		} elseif ( ! empty( $media['url'] ) ) {
			$empty_img = '<img class="tk-cart__empty-img" src="' . esc_url( (string) $media['url'] ) . '" alt="" loading="lazy">';
		}
		if ( '' === $empty_img ) {
			$empty_img = Icons::wrap( Icons::design( 'cart' ), 'tk-cart__empty-icon' );
		}

		$o = [
			'texts'        => $texts,
			'icons'        => [
				'title'     => $this->icon( $s, 'title_icon', 'store' ),
				'corner'    => $this->icon( $s, 'corner_icon', 'list-heart' ),
				'empty_btn' => $this->icon( $s, 'empty_btn_icon', 'list-heart' ),
				'savings'   => $this->icon( $s, 'savings_icon', 'coin' ),
				'note'      => $this->icon( $s, 'note_icon', 'info' ),
				'plus'      => Icons::wrap( Icons::design( 'plus' ), 'tk-cart__svg' ),
				'minus'     => Icons::wrap( Icons::design( 'minus' ), 'tk-cart__svg' ),
				'trash'     => Icons::wrap( Icons::design( 'trash' ), 'tk-cart__svg' ),
				'close'     => Icons::wrap( Icons::design( 'x' ), 'tk-cart__svg' ),
				'chevron'   => Icons::wrap( Icons::design( 'chevron-down' ), 'tk-cart__svg' ),
			],
			'corner'       => 'yes' === ( $s['show_corner'] ?? 'yes' ) ? self::link( $s, 'corner', '#wishlist' ) + [ 'badge' => trim( (string) ( $s['corner_badge'] ?? '' ) ), 'label' => $t( 'corner_label', __( 'علاقه‌مندی‌ها', 'tekto-core' ) ) ] : null,
			'empty_btn'    => 'yes' === ( $s['show_empty_btn'] ?? 'yes' ) ? self::link( $s, 'empty_btn', '#wishlist' ) + [ 'text' => $t( 'empty_btn_text', __( 'مشاهده لیست', 'tekto-core' ) ) ] : null,
			'empty_image'  => $empty_img,
			'placeholder'  => function_exists( 'wc_placeholder_img' ) ? (string) wc_placeholder_img( 'woocommerce_thumbnail', [ 'class' => 'tk-cart__img' ] ) : '',
			'price_mode'   => (string) ( $s['price_mode'] ?? 'line' ),
			'extra_rows'   => 'yes' === ( $s['extra_rows'] ?? 'yes' ),
			'savings'      => 'yes' === ( $s['savings'] ?? 'yes' ),
			'checkout_url' => function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : '',
		];
		if ( isset( $s['qty_input'] ) && 'yes' !== $s['qty_input'] ) {
			$o['readonly'] = true;
		}

		$cfg = [
			'uid'      => 'tk-cart-' . $this->get_id(),
			'editor'   => $edit,
			'format'   => $fmt->to_array(),
			'currency' => $cur,
			'badge'    => $texts['badge'],
			'mode'     => 'unit' === $o['price_mode'] ? 'unit' : 'line',
			'rowItems' => $texts['row_items'],
			'barCount' => $texts['bar_count'],
			'free'     => $texts['free'],
			'extra'    => $o['extra_rows'],
			'savings'  => $o['savings'],
			'input'    => 'yes' === ( $s['qty_input'] ?? 'yes' ),
			'undo'     => 'yes' === ( $s['undo'] ?? 'yes' ),
			'undoText' => $t( 'undo_text', __( '«{name}» از سبد حذف شد.', 'tekto-core' ) ),
			'undoBtn'  => $t( 'undo_btn', __( 'بازگردانی', 'tekto-core' ) ),
			'undoTime' => max( 2, min( 30, (int) ( $s['undo_time'] ?? 6 ) ) ),
			'error'    => __( 'تغییر سبد انجام نشد؛ دوباره تلاش کنید.', 'tekto-core' ),
			'offline'  => __( 'اتصال اینترنت برقرار نیست؛ دوباره تلاش کنید.', 'tekto-core' ),
			'timeout'  => __( 'پاسخی از سرور نرسید؛ دوباره تلاش کنید.', 'tekto-core' ),
		] + Cart_Lines::endpoints();

		echo ( new Renderer( $fmt, $o ) )->render( $view, $cfg ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
	}
}
