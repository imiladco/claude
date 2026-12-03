<?php
namespace Tekto_Core\Widgets\Cart_Page;

use Elementor\Controls_Manager;
use Tekto_Core\Products\Cart_Lines;
use Tekto_Core\Products\Cart_View;
use Tekto_Core\Products\Wishlist;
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

	/** مرتب‌سازی کارت‌های علاقه‌مندی (همان قاعدهٔ cart-page.js) */
	public static function sort_cards( array $cards, string $sort ): array {
		usort( $cards, static function ( $a, $b ) use ( $sort ) {
			$sale = static function ( $c ) {
				return $c['regular'] > $c['price'] ? (int) round( ( $c['regular'] - $c['price'] ) / $c['regular'] * 100 ) : 0;
			};
			switch ( $sort ) {
				case 'sale':
					return [ $sale( $b ), $a['order'] ] <=> [ $sale( $a ), $b['order'] ];
				case 'newest':
					return [ $b['date'], $a['order'] ] <=> [ $a['date'], $b['order'] ];
				case 'cheap':
					return [ $a['price'], $a['order'] ] <=> [ $b['price'], $b['order'] ];
				case 'expensive':
					return [ $b['price'], $a['order'] ] <=> [ $a['price'], $b['order'] ];
				default:
					return $a['order'] <=> $b['order'];
			}
		} );

		return $cards;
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
		$sw = static function ( string $label, string $default = 'yes', array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::SWITCHER, 'default' => $default ];
		};

		/* ---------- سبد خرید ---------- */
		$this->start_controls_section( 'section_cart', [ 'label' => esc_html__( 'سبد خرید', 'tekto-core' ) ] );
		$this->add_control( 'editor_state', [ 'label' => esc_html__( 'نمایش در ویرایشگر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'items', 'options' => [ 'items' => esc_html__( 'سبد با کالا (نمونه)', 'tekto-core' ), 'empty' => esc_html__( 'سبد خالی', 'tekto-core' ), 'error' => esc_html__( 'کالای ناموجود', 'tekto-core' ), 'undo' => esc_html__( 'کالای حذف‌شده (بازگردانی)', 'tekto-core' ) ], 'description' => esc_html__( 'فقط برای استایل‌دادن؛ در سایت سبد واقعی بازدیدکننده.', 'tekto-core' ) ] );
		$this->add_control( 'title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'سبد خرید شما', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'title_tag', [ 'label' => esc_html__( 'تگ عنوان‌ها', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => [ 'h1' => 'h1', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4', 'div' => 'div' ] ] );
		$this->icon_control( 'title_icon', esc_html__( 'آیکون عنوان', 'tekto-core' ), esc_html__( 'فروشگاه (طرح)', 'tekto-core' ) );
		$this->add_control( 'title_count', $sw( esc_html__( 'تعداد کالا کنار عنوان', 'tekto-core' ), '' ) );

		$this->add_control( 'items_h', [ 'label' => esc_html__( 'هر کالا', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'show_image', $sw( esc_html__( 'تصویر', 'tekto-core' ) ) );
		$this->add_control( 'image_size', [ 'label' => esc_html__( 'اندازهٔ فایل تصویر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'woocommerce_thumbnail', 'options' => [ 'woocommerce_gallery_thumbnail' => esc_html__( 'کوچک', 'tekto-core' ), 'woocommerce_thumbnail' => esc_html__( 'متوسط (پیش‌فرض)', 'tekto-core' ), 'woocommerce_single' => esc_html__( 'بزرگ', 'tekto-core' ) ], 'condition' => [ 'show_image' => 'yes' ] ] );
		$this->add_control( 'show_link', $sw( esc_html__( 'نام و تصویر لینک به صفحهٔ محصول', 'tekto-core' ) ) );
		$this->add_control( 'show_variation', $sw( esc_html__( 'گونه (رنگ : قرمز)', 'tekto-core' ) ) );
		$this->add_control( 'show_badge', $sw( esc_html__( 'بج درصد تخفیف', 'tekto-core' ) ) );
		$this->add_control( 'show_old', $sw( esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ) ) );
		$this->add_control( 'price_mode', [ 'label' => esc_html__( 'قیمت هر ردیف', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'line', 'options' => [ 'line' => esc_html__( 'قیمت × تعداد', 'tekto-core' ), 'unit' => esc_html__( 'قیمت یک عدد', 'tekto-core' ) ] ] );
		$this->add_control( 'badge_format', $text( esc_html__( 'قالب بج تخفیف', 'tekto-core' ), '%{percent}', [ 'condition' => [ 'show_badge' => 'yes' ] ] ) );

		$this->add_control( 'qty_h', [ 'label' => esc_html__( 'تعداد و حذف', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'qty_input', $sw( esc_html__( 'تایپ تعداد در کادر', 'tekto-core' ) ) );
		$this->add_control( 'trash_mode', [ 'label' => esc_html__( 'در کمترین تعداد', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'trash', 'options' => [ 'trash' => esc_html__( 'آیکون حذف (طرح)', 'tekto-core' ), 'minus' => esc_html__( 'همان آیکون منفی (حذف می‌کند)', 'tekto-core' ) ] ] );
		$this->icon_control( 'plus_icon', esc_html__( 'آیکون افزایش', 'tekto-core' ), esc_html__( '+ (طرح)', 'tekto-core' ) );
		$this->icon_control( 'minus_icon', esc_html__( 'آیکون کاهش', 'tekto-core' ), esc_html__( '− (طرح)', 'tekto-core' ) );
		$this->icon_control( 'trash_icon', esc_html__( 'آیکون حذف', 'tekto-core' ), esc_html__( 'سطل (طرح)', 'tekto-core' ) );
		$this->add_control( 'undo', $sw( esc_html__( 'بازگردانی کالای حذف‌شده', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'پس از حذف، چند ثانیه «… حذف شد — بازگردانی».', 'tekto-core' ) ] ) );
		$this->add_control( 'undo_text', $text( esc_html__( 'متن حذف', 'tekto-core' ), esc_html__( '«{name}» از سبد حذف شد.', 'tekto-core' ), [ 'condition' => [ 'undo' => 'yes' ] ] ) );
		$this->add_control( 'undo_btn', $text( esc_html__( 'متن دکمهٔ بازگردانی', 'tekto-core' ), esc_html__( 'بازگردانی', 'tekto-core' ), [ 'condition' => [ 'undo' => 'yes' ] ] ) );
		$this->add_control( 'undo_time', [ 'label' => esc_html__( 'مدت (ثانیه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 6, 'min' => 2, 'max' => 30, 'condition' => [ 'undo' => 'yes' ] ] );

		$this->add_control( 'continue', $sw( esc_html__( 'لینک «ادامهٔ خرید» زیر کالاها', 'tekto-core' ), '', [ 'separator' => 'before' ] ) );
		$this->add_control( 'continue_text', $text( esc_html__( 'متن آن', 'tekto-core' ), esc_html__( 'ادامهٔ خرید', 'tekto-core' ), [ 'condition' => [ 'continue' => 'yes' ] ] ) );
		$this->add_control( 'continue_url', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'description' => esc_html__( 'خالی = فروشگاه', 'tekto-core' ), 'condition' => [ 'continue' => 'yes' ] ] );
		$this->icon_control( 'continue_icon', esc_html__( 'آیکون آن', 'tekto-core' ), esc_html__( 'فلش (طرح)', 'tekto-core' ), [ 'continue' => 'yes' ] );
		$this->end_controls_section();

		/* ---------- قیمت و ارقام ---------- */
		$this->start_controls_section( 'section_numbers', [ 'label' => esc_html__( 'قیمت و ارقام', 'tekto-core' ) ] );
		$this->add_control( 'currency_text', $text( esc_html__( 'متن واحد پول', 'tekto-core' ), esc_html__( 'تومان', 'tekto-core' ), [ 'placeholder' => esc_html__( 'خالی = نماد ووکامرس', 'tekto-core' ) ] ) );
		$this->add_control( 'digits', [ 'label' => esc_html__( 'ارقام', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'fa', 'options' => [ 'fa' => esc_html__( 'فارسی', 'tekto-core' ), 'en' => esc_html__( 'انگلیسی', 'tekto-core' ) ] ] );
		$this->add_control( 'thousand_separator', [ 'label' => esc_html__( 'جداکنندهٔ هزارگان', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => '.', 'options' => [ '' => esc_html__( 'تنظیمات ووکامرس', 'tekto-core' ), '.' => esc_html__( 'نقطه (۱.۰۰۰) — طرح', 'tekto-core' ), ',' => esc_html__( 'ویرگول (۱,۰۰۰)', 'tekto-core' ), '٬' => esc_html__( 'جداکنندهٔ فارسی (۱٬۰۰۰)', 'tekto-core' ), ' ' => esc_html__( 'فاصله (۱ ۰۰۰)', 'tekto-core' ), 'none' => esc_html__( 'بدون جداکننده', 'tekto-core' ) ] ] );
		$this->end_controls_section();

		/* ---------- دکمهٔ گوشه ---------- */
		$this->start_controls_section( 'section_corner', [ 'label' => esc_html__( 'دکمهٔ گوشهٔ سرتیتر', 'tekto-core' ) ] );
		$this->add_control( 'show_corner', $sw( esc_html__( 'نمایش', 'tekto-core' ) ) );
		$c = [ 'show_corner' => 'yes' ];
		$this->icon_control( 'corner_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'فهرست علاقه‌مندی (طرح)', 'tekto-core' ), $c );
		$this->add_control( 'corner_auto', $sw( esc_html__( 'عدد = تعداد علاقه‌مندی‌ها', 'tekto-core' ), 'yes', [ 'condition' => $c ] ) );
		$this->add_control( 'corner_badge', $text( esc_html__( 'عدد دلخواه', 'tekto-core' ), '', [ 'dynamic' => [ 'active' => true ], 'description' => esc_html__( 'خالی = بدون عدد.', 'tekto-core' ), 'condition' => $c + [ 'corner_auto!' => 'yes' ] ] ) );
		$this->add_control( 'corner_label', $text( esc_html__( 'برچسب (برای صفحه‌خوان)', 'tekto-core' ), esc_html__( 'علاقه‌مندی‌ها', 'tekto-core' ), [ 'condition' => $c ] ) );
		$this->link_controls( 'corner', '#wishlist', $c );
		$this->end_controls_section();

		/* ---------- سبد خالی ---------- */
		$this->start_controls_section( 'section_empty', [ 'label' => esc_html__( 'سبد خالی', 'tekto-core' ) ] );
		$this->add_control( 'empty_image', [ 'label' => esc_html__( 'تصویر', 'tekto-core' ), 'type' => Controls_Manager::MEDIA, 'description' => esc_html__( 'خالی = آیکون سبد.', 'tekto-core' ) ] );
		$this->add_control( 'empty_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'هنوز هیچ محصولی را به سبد اضافه نکرده اید', 'tekto-core' ) ) );
		$this->add_control( 'empty_text', $text( esc_html__( 'متن', 'tekto-core' ), esc_html__( 'با تماشای لیست زیر محصول خود را انتخاب کنید', 'tekto-core' ) ) );
		$this->add_control( 'show_empty_btn', $sw( esc_html__( 'دکمه', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$e = [ 'show_empty_btn' => 'yes' ];
		$this->add_control( 'empty_btn_text', $text( esc_html__( 'متن دکمه', 'tekto-core' ), esc_html__( 'مشاهده لیست', 'tekto-core' ), [ 'condition' => $e ] ) );
		$this->icon_control( 'empty_btn_icon', esc_html__( 'آیکون دکمه', 'tekto-core' ), esc_html__( 'فهرست علاقه‌مندی (طرح)', 'tekto-core' ), $e );
		$this->link_controls( 'empty_btn', '#wishlist', $e );
		$this->end_controls_section();

		/* ---------- جزییات پرداخت ---------- */
		$this->start_controls_section( 'section_summary', [ 'label' => esc_html__( 'جزییات پرداخت', 'tekto-core' ) ] );
		$this->add_control( 'summary_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'جزییات پرداخت', 'tekto-core' ) ) );
		$this->add_control( 'row_items', $text( esc_html__( 'ردیف مجموع قیمت کالاها', 'tekto-core' ), esc_html__( 'مجموع قیمت کالا ها ({n})', 'tekto-core' ), [ 'description' => esc_html__( 'قیمت پیش از تخفیف؛ {n} = تعداد کالا', 'tekto-core' ) ] ) );
		$this->add_control( 'savings', $sw( esc_html__( 'ردیف سود خرید', 'tekto-core' ) ) );
		$this->add_control( 'row_savings', $text( esc_html__( 'متن آن', 'tekto-core' ), esc_html__( 'سود شما از خرید', 'tekto-core' ), [ 'condition' => [ 'savings' => 'yes' ] ] ) );
		$this->add_control( 'savings_percent', $sw( esc_html__( 'درصد سود کنار مبلغ', 'tekto-core' ), '', [ 'condition' => [ 'savings' => 'yes' ] ] ) );
		$this->icon_control( 'savings_icon', esc_html__( 'آیکون سود', 'tekto-core' ), esc_html__( 'سکه (طرح)', 'tekto-core' ), [ 'savings' => 'yes' ] );
		$this->add_control( 'extra_rows', $sw( esc_html__( 'کوپن، ارسال و کارمزد (اگر هست)', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$x = [ 'extra_rows' => 'yes' ];
		$this->add_control( 'row_coupon', $text( esc_html__( 'ردیف کوپن', 'tekto-core' ), esc_html__( 'تخفیف کد', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'row_shipping', $text( esc_html__( 'ردیف ارسال', 'tekto-core' ), esc_html__( 'هزینهٔ ارسال', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'free_text', $text( esc_html__( 'ارسال رایگان', 'tekto-core' ), esc_html__( 'رایگان', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'row_fees', $text( esc_html__( 'ردیف کارمزد', 'tekto-core' ), esc_html__( 'هزینه‌های دیگر', 'tekto-core' ), [ 'condition' => $x ] ) );
		$this->add_control( 'row_total', $text( esc_html__( 'ردیف مجموع', 'tekto-core' ), esc_html__( 'مجموع سبد خرید', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'checkout_text', $text( esc_html__( 'دکمهٔ ثبت سفارش', 'tekto-core' ), esc_html__( 'ثبت سفارش', 'tekto-core' ) ) );
		$this->add_control( 'checkout_url', [ 'label' => esc_html__( 'لینک دکمه', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'description' => esc_html__( 'خالی = تسویه حساب ووکامرس', 'tekto-core' ) ] );
		$this->icon_control( 'checkout_icon', esc_html__( 'آیکون دکمه', 'tekto-core' ), esc_html__( 'بدون آیکون (طرح)', 'tekto-core' ) );
		$this->add_control( 'note', [ 'label' => esc_html__( 'یادداشت', 'tekto-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => esc_html__( 'مبلغ سفارش هنوز پرداخت نشده و در صورت اتمام موجودی، کالاها از سبد حذف می‌شوند', 'tekto-core' ), 'separator' => 'before' ] );
		$this->icon_control( 'note_icon', esc_html__( 'آیکون یادداشت', 'tekto-core' ), esc_html__( 'اطلاعات (طرح)', 'tekto-core' ) );
		$this->add_control( 'errors_text', $text( esc_html__( 'پیام کالای ناموجود', 'tekto-core' ), esc_html__( 'موجودی برخی کالاها تغییر کرده؛ پیش از ثبت سفارش آن‌ها را اصلاح یا حذف کنید.', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->end_controls_section();

		/* ---------- علاقه‌مندی‌ها ---------- */
		$this->start_controls_section( 'section_wish', [ 'label' => esc_html__( 'علاقه‌مندی‌ها (جت‌انجین)', 'tekto-core' ) ] );
		$this->add_control( 'wish', $sw( esc_html__( 'نمایش علاقه‌مندی‌ها', 'tekto-core' ) ) );
		$w = [ 'wish' => 'yes' ];
		$this->add_control( 'wish_store', $text( esc_html__( 'نامک Data Store', 'tekto-core' ), 'wishlist', [ 'description' => esc_html__( 'جت‌انجین › Data Stores: نامک (slug) لیست. «نوع فروشگاه» را «کوکی‌ها» بگذارید (مهمان و واردشده هر دو؛ با گزینهٔ زیر برای واردشده‌ها در دیتابیس هم ذخیره می‌شود). «ذخیره‌سازی محلی» فقط در مرورگر است و سرور آن را نمی‌بیند. دکمهٔ افزودن: «دکمهٔ ذخیره داده» جت‌انجین با همین فروشگاه.', 'tekto-core' ), 'condition' => $w ] ) );
		$this->add_control( 'wish_sync', $sw( esc_html__( 'ذخیره در حساب کاربری (دیتابیس) برای واردشده‌ها', 'tekto-core' ), 'yes', [ 'condition' => $w, 'description' => esc_html__( 'با نوع فروشگاه «کوکی‌ها»: مهمان‌ها در کوکی، کاربران واردشده در دیتابیس هم؛ با ورود، لیست مهمان به حساب منتقل و در همهٔ دستگاه‌های کاربر یکی می‌شود.', 'tekto-core' ) ] ) );
		$this->add_control( 'wish_anchor', $text( esc_html__( 'شناسهٔ بخش (برای پرش)', 'tekto-core' ), 'wishlist', [ 'condition' => $w ] ) );
		$this->add_control( 'wish_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'علاقه مندی ها', 'tekto-core' ), [ 'condition' => $w ] ) );
		$this->icon_control( 'wish_icon', esc_html__( 'آیکون عنوان', 'tekto-core' ), esc_html__( 'نشان (طرح)', 'tekto-core' ), $w );
		$this->add_control( 'wish_count', $text( esc_html__( 'متن تعداد', 'tekto-core' ), esc_html__( '{n} کالا', 'tekto-core' ), [ 'description' => esc_html__( 'خالی = بدون تعداد.', 'tekto-core' ), 'condition' => $w ] ) );
		$this->add_control( 'wish_sorts', [
			'label'       => esc_html__( 'مرتب‌سازی‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'default'     => [ 'sale', 'newest', 'cheap' ],
			'options'     => [ 'added' => esc_html__( 'تازه‌ترین افزوده', 'tekto-core' ), 'sale' => esc_html__( 'فروش ویژه', 'tekto-core' ), 'newest' => esc_html__( 'جدیدترین', 'tekto-core' ), 'cheap' => esc_html__( 'ارزان‌ترین', 'tekto-core' ), 'expensive' => esc_html__( 'گران‌ترین', 'tekto-core' ) ],
			'description' => esc_html__( 'به همین ترتیب؛ یکی یا هیچ = بدون تب مرتب‌سازی.', 'tekto-core' ),
			'condition'   => $w,
		] );
		$this->add_control( 'wish_sort', [ 'label' => esc_html__( 'مرتب‌سازی پیش‌فرض', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'newest', 'options' => [ 'added' => esc_html__( 'تازه‌ترین افزوده', 'tekto-core' ), 'sale' => esc_html__( 'فروش ویژه', 'tekto-core' ), 'newest' => esc_html__( 'جدیدترین', 'tekto-core' ), 'cheap' => esc_html__( 'ارزان‌ترین', 'tekto-core' ), 'expensive' => esc_html__( 'گران‌ترین', 'tekto-core' ) ], 'condition' => $w ] );
		foreach ( [ 'added' => __( 'تازه‌ترین افزوده', 'tekto-core' ), 'sale' => __( 'فروش ویژه', 'tekto-core' ), 'newest' => __( 'جدید ترین', 'tekto-core' ), 'cheap' => __( 'ارزان ترین', 'tekto-core' ), 'expensive' => __( 'گران ترین', 'tekto-core' ) ] as $k => $d ) {
			/* translators: %s sort name */
			$this->add_control( 'wish_sort_' . $k, $text( sprintf( esc_html__( 'متن «%s»', 'tekto-core' ), $d ), $d, [ 'condition' => $w ] ) );
		}
		$this->add_control( 'wish_sheet', $text( esc_html__( 'عنوان کشوی مرتب‌سازی (موبایل)', 'tekto-core' ), esc_html__( 'مرتب سازی بر اساس', 'tekto-core' ), [ 'condition' => $w ] ) );
		$this->add_control( 'wish_cards_h', [ 'label' => esc_html__( 'کارت‌ها', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'condition' => $w ] );
		$this->add_responsive_control( 'wish_layout', [ 'label' => esc_html__( 'چیدمان', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'scroll', 'options' => [ 'scroll' => esc_html__( 'اسکرول افقی (طرح)', 'tekto-core' ), 'grid' => esc_html__( 'شبکه', 'tekto-core' ) ], 'prefix_class' => 'tk-wish-layout%s-', 'condition' => $w ] );
		$this->add_responsive_control( 'wish_cols', [ 'label' => esc_html__( 'کارت در هر ردیف/صفحه', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 8, 'step' => 0.1, 'selectors' => [ '{{WRAPPER}} .tk-cart' => '--tk-wish-cols: {{VALUE}};' ], 'description' => esc_html__( 'اعشار (مثلاً ۲٫۵) در اسکرول افقی: لبهٔ کارت بعدی پیدا شود (طرح).', 'tekto-core' ), 'condition' => $w ] );
		$this->add_control( 'wish_cat', $sw( esc_html__( 'دسته‌بندی', 'tekto-core' ), 'yes', [ 'condition' => $w ] ) );
		$this->add_control( 'wish_badge', $sw( esc_html__( 'بج تخفیف', 'tekto-core' ), 'yes', [ 'condition' => $w ] ) );
		$this->add_control( 'wish_old', $sw( esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ), 'yes', [ 'condition' => $w ] ) );
		$this->add_control( 'wish_oos', $text( esc_html__( 'متن ناموجود', 'tekto-core' ), esc_html__( 'ناموجود', 'tekto-core' ), [ 'condition' => $w ] ) );
		$this->icon_control( 'wish_remove_icon', esc_html__( 'آیکون حذف از لیست', 'tekto-core' ), esc_html__( 'سطل (طرح)', 'tekto-core' ), $w );
		$this->add_responsive_control( 'wish_remove_show', [
			'label'                => esc_html__( 'دکمهٔ حذف از لیست', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'yes',
			'tablet_default'       => 'yes',
			'mobile_default'       => 'no',
			'options'              => [ 'yes' => esc_html__( 'نمایش', 'tekto-core' ), 'no' => esc_html__( 'پنهان (طرح موبایل)', 'tekto-core' ) ],
			'selectors_dictionary' => [ 'yes' => 'inline-flex', 'no' => 'none' ],
			'selectors'            => [ '{{WRAPPER}} .tk-cart__card-remove' => 'display: {{VALUE}};' ],
			'condition'            => [ 'wish' => 'yes' ],
		] );
		$this->add_control( 'wish_empty', $text( esc_html__( 'متن لیست خالی', 'tekto-core' ), esc_html__( 'هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.', 'tekto-core' ), [ 'condition' => $w ] ) );
		$this->add_control( 'wish_login_text', $text( esc_html__( 'پیام مهمان (فروشگاه «متای کاربر»)', 'tekto-core' ), esc_html__( 'برای دیدن و ذخیرهٔ علاقه‌مندی‌ها وارد حساب کاربری خود شوید.', 'tekto-core' ), [ 'condition' => $w, 'description' => esc_html__( 'لیست «متای کاربر» در دیتابیس و در حساب هر کاربر است؛ مهمان این پیام را می‌بیند.', 'tekto-core' ) ] ) );
		$this->add_control( 'wish_login_btn', $text( esc_html__( 'متن دکمهٔ ورود', 'tekto-core' ), esc_html__( 'ورود / ثبت‌نام', 'tekto-core' ), [ 'condition' => $w ] ) );
		$this->add_control( 'wish_hide_empty', $sw( esc_html__( 'پنهان شدن بخش وقتی لیست خالی است', 'tekto-core' ), '', [ 'condition' => $w ] ) );
		$this->end_controls_section();

		/* ---------- چیدمان و موبایل ---------- */
		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'چیدمان و موبایل', 'tekto-core' ) ] );
		$this->add_responsive_control( 'layout', [
			'label'          => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'side',
			'tablet_default' => 'stack',
			'mobile_default' => 'stack',
			'options'        => [ 'side' => esc_html__( 'جزییات پرداخت کنار سبد', 'tekto-core' ), 'stack' => esc_html__( 'زیر هم', 'tekto-core' ) ],
			'prefix_class'   => 'tk-cart-layout%s-',
			'description'    => esc_html__( '«کنار هم» اگر ستون جا نداشته باشد خودکار زیر هم می‌شود.', 'tekto-core' ),
		] );
		$this->add_control( 'summary_side', [ 'label' => esc_html__( 'جای جزییات پرداخت (کنار هم)', 'tekto-core' ), 'type' => Controls_Manager::CHOOSE, 'default' => 'end', 'toggle' => false, 'options' => [ 'start' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ], 'end' => [ 'title' => esc_html__( 'چپ (طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ] ], 'prefix_class' => 'tk-cart-sumside-' ] );
		$this->add_responsive_control( 'summary_mode', [
			'label'          => esc_html__( 'جزییات پرداخت', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'card',
			'tablet_default' => 'card',
			'mobile_default' => 'bar',
			'options'        => [ 'card' => esc_html__( 'کارت در صفحه', 'tekto-core' ), 'bar' => esc_html__( 'نوار پایین صفحه + کشو (طرح موبایل)', 'tekto-core' ) ],
			'prefix_class'   => 'tk-cart-sum%s-',
		] );
		$this->add_control( 'sticky_h', [ 'label' => esc_html__( 'چسبیدن جزییات پرداخت هنگام اسکرول', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'sticky', $sw( esc_html__( 'فعال', 'tekto-core' ), 'yes', [ 'prefix_class' => 'tk-cart-sticky-', 'description' => esc_html__( 'در چیدمان «کنار هم»: کارت جزییات کنار کالاها همراه اسکرول می‌آید و دکمهٔ ثبت سفارش همیشه دم دست است.', 'tekto-core' ) ] ) );
		$st = [ 'sticky' => 'yes' ];
		$this->add_control( 'sticky_header', $sw( esc_html__( 'زیر هدر چسبان قرار بگیرد (تشخیص خودکار)', 'tekto-core' ), 'yes', [ 'condition' => $st ] ) );
		$this->add_control( 'sticky_top', [ 'label' => esc_html__( 'فاصلهٔ اضافه از بالا (px)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 24, 'min' => 0, 'max' => 200, 'condition' => $st ] );
		$this->add_control( 'sticky_bottom', [ 'label' => esc_html__( 'فاصله از پایین صفحه (px)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 24, 'min' => 0, 'max' => 200, 'condition' => $st, 'description' => esc_html__( 'وقتی کارت از صفحه بلندتر است، از پایین می‌چسبد تا دکمهٔ ثبت سفارش دیده شود.', 'tekto-core' ) ] );
		$this->add_control( 'bar_count', $text( esc_html__( 'متن نوار موبایل', 'tekto-core' ), esc_html__( 'جمع {n} کالا', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'bar_total', $sw( esc_html__( 'مبلغ در نوار موبایل', 'tekto-core' ) ) );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w    = '{{WRAPPER}} .tk-cart';
		$m    = $w . ' .tk-cart__main';
		$s    = $w . ' .tk-cart__summary';
		$it   = $w . ' .tk-cart__item';
		$q    = $w . ' .tk-cart__qty';
		$st   = $q . ' .tk-cart__step';
		$btn  = $w . ' .tk-cart__checkout';
		$wish = $w . ' .tk-cart__wish';
		$card = $w . ' .tk-cart__card';

		/* چیدمان */
		$this->kit_section( 'st_layout', esc_html__( 'چیدمان کلی', 'tekto-core' ) );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ ستون‌ها', 'tekto-core' ), $w, 'gap', 0, 100 );
		$this->kit_slider( 'st_sum_w', esc_html__( 'عرض جزییات پرداخت', 'tekto-core' ), $w, '--tk-cart-sum-w: {{SIZE}}{{UNIT}};', 200, 640, [ 'px', '%' ] );
		$this->kit_color( 'st_accent', esc_html__( 'رنگ اصلی (دکمه، تمرکز)', 'tekto-core' ), $w, '--tk-cart-accent' );
		$this->kit_color( 'st_danger', esc_html__( 'رنگ حذف و خطا', 'tekto-core' ), $w, '--tk-cart-error' );
		$this->end_controls_section();

		/* کارت سبد و سرتیتر */
		$this->kit_section( 'st_main', esc_html__( 'کارت سبد', 'tekto-core' ) );
		$this->kit_box( 'st_main', $m );
		$this->end_controls_section();

		$this->kit_section( 'st_head', esc_html__( 'سرتیترها', 'tekto-core' ) );
		$this->kit_slider( 'st_head_gap', esc_html__( 'فاصله تا محتوا', 'tekto-core' ), $w . ' .tk-cart__head, ' . $wish . ' .tk-cart__wish-head', 'margin-bottom', 0, 80 );
		$this->kit_typo( 'st_title_typo', $w . ' .tk-cart__title, ' . $w . ' .tk-cart__sum-title, ' . $wish . ' .tk-cart__wish-title', esc_html__( 'عنوان‌ها', 'tekto-core' ) );
		$this->kit_color( 'st_title_c', esc_html__( 'رنگ عنوان‌ها', 'tekto-core' ), $w . ' .tk-cart__title, ' . $w . ' .tk-cart__sum-title, ' . $wish . ' .tk-cart__wish-title' );
		$this->kit_slider( 'st_title_icon', esc_html__( 'اندازهٔ آیکون عنوان', 'tekto-core' ), $w . ' .tk-cart__title-icon, ' . $wish . ' .tk-cart__wish-icon', 'font-size', 10, 48 );
		$this->kit_color( 'st_title_icon_c', esc_html__( 'رنگ آیکون عنوان', 'tekto-core' ), $w . ' .tk-cart__title-icon, ' . $wish . ' .tk-cart__wish-icon' );
		$this->kit_slider( 'st_title_gap', esc_html__( 'فاصلهٔ آیکون و عنوان', 'tekto-core' ), $w . ' .tk-cart__title, ' . $wish . ' .tk-cart__wish-title', 'gap', 0, 32 );
		$this->kit_heading( 'st_tcount_h', esc_html__( 'تعداد کنار عنوان', 'tekto-core' ) );
		$this->kit_typo( 'st_tcount_typo', $w . ' .tk-cart__title-count, ' . $wish . ' .tk-cart__wish-count' );
		$this->kit_color( 'st_tcount_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-cart__title-count, ' . $wish . ' .tk-cart__wish-count' );
		$this->kit_heading( 'st_corner_h', esc_html__( 'دکمهٔ گوشه', 'tekto-core' ) );
		$this->kit_slider( 'st_corner_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w . ' .tk-cart__corner', 'font-size', 10, 48 );
		$this->kit_states( 'st_corner', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $w . ' .tk-cart__corner' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' .tk-cart__corner:hover' ],
		], [ 'color', 'bg' ] );
		$this->kit_dims( 'st_corner_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-cart__corner', 'padding', [ 'px' ] );
		$this->kit_dims( 'st_corner_r', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-cart__corner', 'border-radius', [ 'px', '%' ] );
		$this->kit_color( 'st_badge_bg', esc_html__( 'پس‌زمینهٔ عدد', 'tekto-core' ), $w . ' .tk-cart__corner-badge', 'background-color' );
		$this->kit_color( 'st_badge_c', esc_html__( 'رنگ عدد', 'tekto-core' ), $w . ' .tk-cart__corner-badge' );
		$this->kit_typo( 'st_cbadge_typo', $w . ' .tk-cart__corner-badge', esc_html__( 'عدد', 'tekto-core' ) );
		$this->end_controls_section();

		/* کالاها */
		$this->kit_section( 'st_items', esc_html__( 'کالاها', 'tekto-core' ) );
		$this->kit_slider( 'st_item_pad', esc_html__( 'فاصلهٔ عمودی هر کالا', 'tekto-core' ), $w, '--tk-cart-item-pad: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_item_gap', esc_html__( 'فاصلهٔ تصویر، متن و قیمت', 'tekto-core' ), $it, 'column-gap', 0, 60 );
		$this->kit_border_style( 'st_line_style', $it, 'border-bottom-style' );
		$this->kit_slider( 'st_line_w', esc_html__( 'ضخامت خط بین کالاها', 'tekto-core' ), $it, 'border-bottom-width', 0, 6 );
		$this->kit_color( 'st_item_line', esc_html__( 'رنگ خط بین کالاها', 'tekto-core' ), $w, '--tk-cart-line' );
		$this->kit_color( 'st_item_hover', esc_html__( 'پس‌زمینهٔ هاور کالا', 'tekto-core' ), $it . ':hover', 'background-color' );
		$this->kit_heading( 'st_thumb_h', esc_html__( 'تصویر', 'tekto-core' ) );
		$this->kit_slider( 'st_thumb', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-cart-thumb: {{SIZE}}{{UNIT}};', 40, 220 );
		$this->add_control( 'st_thumb_fit', [ 'label' => esc_html__( 'برش', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'options' => [ '' => esc_html__( 'کامل (پیش‌فرض)', 'tekto-core' ), 'cover' => esc_html__( 'پر کردن قاب', 'tekto-core' ) ], 'selectors' => [ $w . ' .tk-cart__thumb img' => 'object-fit: {{VALUE}};' ] ] );
		$this->kit_box( 'st_thumb', $w . ' .tk-cart__thumb', [ 'shadow' ] );
		$this->kit_heading( 'st_name_h', esc_html__( 'نام و گونه', 'tekto-core' ) );
		$this->kit_typo( 'st_name_typo', $w . ' .tk-cart__name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_states( 'st_name', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $w . ' .tk-cart__name' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' a.tk-cart__name:hover' ],
		], [ 'color' ] );
		$this->add_responsive_control( 'st_name_lines', [ 'label' => esc_html__( 'بیشترین خط نام', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 5, 'selectors' => [ $w => '--tk-cart-name-lines: {{VALUE}};' ] ] );
		$this->kit_typo( 'st_meta_typo', $w . ' .tk-cart__meta', esc_html__( 'گونه', 'tekto-core' ) );
		$this->kit_color( 'st_meta_c', esc_html__( 'رنگ گونه', 'tekto-core' ), $w . ' .tk-cart__meta' );
		$this->kit_slider( 'st_meta_gap', esc_html__( 'فاصلهٔ نام و گونه', 'tekto-core' ), $w . ' .tk-cart__meta', 'margin-top', 0, 30 );
		$this->kit_typo( 'st_error_typo', $w . ' .tk-cart__error', esc_html__( 'خطای کالا', 'tekto-core' ) );
		$this->end_controls_section();

		/* قیمت */
		$this->kit_section( 'st_price', esc_html__( 'قیمت و بج', 'tekto-core' ) );
		$this->kit_typo( 'st_now_typo', $w . ' .tk-cart__now .tk-cart__amount, ' . $card . '-now .tk-cart__amount', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_color( 'st_now_c', esc_html__( 'رنگ قیمت', 'tekto-core' ), $w . ' .tk-cart__now .tk-cart__amount, ' . $card . '-now .tk-cart__amount' );
		$this->kit_typo( 'st_cur_typo', $w . ' .tk-cart__now .tk-cart__currency, ' . $card . '-now .tk-cart__currency', esc_html__( 'تومانِ قیمت کالاها', 'tekto-core' ) );
		$this->kit_color( 'st_cur_c', esc_html__( 'رنگ تومانِ قیمت کالاها', 'tekto-core' ), $w . ' .tk-cart__now .tk-cart__currency, ' . $card . '-now .tk-cart__currency' );
		$this->kit_typo( 'st_old_typo', $w . ' .tk-cart__old', esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ) );
		$this->kit_color( 'st_old_c', esc_html__( 'رنگ قیمت پیش از تخفیف', 'tekto-core' ), $w . ' .tk-cart__old' );
		$this->kit_slider( 'st_price_gap', esc_html__( 'فاصلهٔ خط‌های قیمت', 'tekto-core' ), $w . ' .tk-cart__price', 'gap', 0, 24 );
		$this->kit_heading( 'st_tbadge_h', esc_html__( 'بج تخفیف', 'tekto-core' ) );
		$this->kit_typo( 'st_badge_typo', $w . ' .tk-cart__badge' );
		$this->kit_color( 'st_tbadge_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w . ' .tk-cart__badge', 'background-color' );
		$this->kit_color( 'st_tbadge_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-cart__badge' );
		$this->kit_slider( 'st_tbadge_h2', esc_html__( 'ارتفاع', 'tekto-core' ), $w . ' .tk-cart__badge', 'height', 12, 40 );
		$this->kit_dims( 'st_tbadge_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-cart__badge', 'padding', [ 'px' ] );
		$this->kit_dims( 'st_tbadge_r', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-cart__badge', 'border-radius', [ 'px', '%' ] );
		$this->end_controls_section();

		/* تعداد */
		$this->kit_section( 'st_qty', esc_html__( 'کادر تعداد', 'tekto-core' ) );
		$this->kit_slider( 'st_qty_size', esc_html__( 'اندازهٔ خانه‌ها', 'tekto-core' ), $w, '--tk-cart-qty: {{SIZE}}{{UNIT}};', 24, 72 );
		$this->kit_slider( 'st_qty_icon', esc_html__( 'اندازهٔ آیکون‌ها', 'tekto-core' ), $st, 'font-size', 10, 40 );
		$this->kit_slider( 'st_qty_gap', esc_html__( 'فاصلهٔ خانه‌ها', 'tekto-core' ), $q, 'gap', 0, 24 );
		$this->kit_slider( 'st_qty_space', esc_html__( 'فاصله از قیمت', 'tekto-core' ), $w . ' .tk-cart__buy', 'gap', 0, 60 );
		$this->kit_dims( 'st_qty_r', esc_html__( 'گردی', 'tekto-core' ), $st . ', ' . $q . ' .tk-cart__num', 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_qty_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $st . ', ' . $q . ' .tk-cart__num', 'border-width', 0, 4 );
		$this->kit_states( 'st_step', [
			'normal'   => [ esc_html__( 'عادی', 'tekto-core' ), $st ],
			'hover'    => [ esc_html__( 'هاور', 'tekto-core' ), $st . ':not(:disabled):hover' ],
			'trash'    => [ esc_html__( 'حذف', 'tekto-core' ), $st . '.is-trash' ],
			'disabled' => [ esc_html__( 'غیرفعال', 'tekto-core' ), $st . ':disabled' ],
		], [ 'color', 'bg', 'border' ] );
		$this->kit_heading( 'st_num_h', esc_html__( 'خانهٔ عدد', 'tekto-core' ) );
		$this->kit_typo( 'st_num_typo', $q . ' .tk-cart__num-input' );
		$this->kit_color( 'st_num_c', esc_html__( 'رنگ عدد', 'tekto-core' ), $q . ' .tk-cart__num-input' );
		$this->kit_color( 'st_num_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $q . ' .tk-cart__num', 'background-color' );
		$this->kit_color( 'st_num_border', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $q . ' .tk-cart__num', 'border-color' );
		$this->kit_slider( 'st_num_w', esc_html__( 'عرض', 'tekto-core' ), $q . ' .tk-cart__num', 'width', 24, 120 );
		$this->kit_heading( 'st_undo_h', esc_html__( 'ردیف «حذف شد — بازگردانی»', 'tekto-core' ) );
		$this->kit_box( 'st_undo', $w . ' .tk-cart__undo', [ 'shadow' ] );
		$this->kit_typo( 'st_undo_typo', $w . ' .tk-cart__undo' );
		$this->kit_color( 'st_undo_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-cart__undo' );
		$this->kit_color( 'st_undo_btn_c', esc_html__( 'رنگ «بازگردانی»', 'tekto-core' ), $w . ' .tk-cart__undo-btn' );
		$this->end_controls_section();

		/* پیام خطا */
		$this->kit_section( 'st_alert', esc_html__( 'پیام خطا (ناموجودی)', 'tekto-core' ) );
		$this->kit_box( 'st_alert', $w . ' .tk-cart__alert', [ 'shadow' ] );
		$this->kit_typo( 'st_alert_typo', $w . ' .tk-cart__alert' );
		$this->kit_color( 'st_alert_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-cart__alert' );
		$this->end_controls_section();

		/* جزییات پرداخت */
		$this->kit_section( 'st_sum', esc_html__( 'جزییات پرداخت', 'tekto-core' ) );
		$this->kit_box( 'st_sum', $s );
		$this->kit_slider( 'st_sum_head_gap', esc_html__( 'فاصلهٔ عنوان تا ردیف‌ها', 'tekto-core' ), $w . ' .tk-cart__sum-head', 'margin-bottom', 0, 60 );
		$this->kit_slider( 'st_rows_gap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $w . ' .tk-cart__rows', 'row-gap', 0, 48 );
		$this->kit_border_style( 'st_rows_sep', $w . ' .tk-cart__row--total', 'border-top-style' );
		$this->kit_color( 'st_rows_sep_c', esc_html__( 'رنگ خط بالای مجموع', 'tekto-core' ), $w . ' .tk-cart__row--total', 'border-top-color' );
		$this->kit_dims( 'st_rows_sep_pad', esc_html__( 'فاصله از خط', 'tekto-core' ), $w . ' .tk-cart__row--total', 'padding', [ 'px' ] );
		$this->kit_typo( 'st_row_label_typo', $w . ' .tk-cart__row-label', esc_html__( 'برچسب ردیف', 'tekto-core' ) );
		$this->kit_color( 'st_row_label_c', esc_html__( 'رنگ برچسب', 'tekto-core' ), $w . ' .tk-cart__row:not(.tk-cart__row--savings) .tk-cart__row-label' );
		$this->kit_typo( 'st_row_value_typo', $w . ' .tk-cart__row-value .tk-cart__amount', esc_html__( 'مبلغ ردیف', 'tekto-core' ) );
		$this->kit_color( 'st_row_value_c', esc_html__( 'رنگ مبلغ', 'tekto-core' ), $w . ' .tk-cart__row:not(.tk-cart__row--savings) .tk-cart__row-value .tk-cart__amount' );
		$this->kit_typo( 'st_row_cur_typo', $w . ' .tk-cart__row-value .tk-cart__currency', esc_html__( 'تومانِ ردیف‌ها', 'tekto-core' ) );
		$this->kit_color( 'st_row_cur_c', esc_html__( 'رنگ تومانِ ردیف‌ها', 'tekto-core' ), $w . ' .tk-cart__row:not(.tk-cart__row--savings) .tk-cart__row-value .tk-cart__currency' );
		$this->kit_slider( 'st_row_cur_gap', esc_html__( 'فاصلهٔ مبلغ و تومان', 'tekto-core' ), $w . ' .tk-cart__row-value', 'column-gap', 0, 24 );
		$this->kit_typo( 'st_total_typo', $w . ' .tk-cart__row--total .tk-cart__row-label, ' . $w . ' .tk-cart__row--total .tk-cart__amount', esc_html__( 'ردیف مجموع', 'tekto-core' ) );
		$this->kit_color( 'st_total_c', esc_html__( 'رنگ ردیف مجموع', 'tekto-core' ), $w . ' .tk-cart__row--total .tk-cart__amount' );
		$this->kit_typo( 'st_total_cur_typo', $w . ' .tk-cart__row--total .tk-cart__currency', esc_html__( 'تومانِ مجموع', 'tekto-core' ) );
		$this->kit_color( 'st_total_cur_c', esc_html__( 'رنگ تومانِ مجموع', 'tekto-core' ), $w . ' .tk-cart__row--total .tk-cart__currency' );
		$this->kit_heading( 'st_savings_h', esc_html__( 'ردیف سود خرید', 'tekto-core' ) );
		// مستقیم روی همهٔ اجزا (قوی‌تر از رنگ عمومی برچسب و مبلغ ردیف‌ها)
		$sv = $w . ' .tk-cart__rows .tk-cart__row--savings';
		$this->add_control( 'st_savings_c', [
			'label'     => esc_html__( 'رنگ کل ردیف (متن، مبلغ، تومان، آیکون)', 'tekto-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				$w => '--tk-cart-save: {{VALUE}};',
				$sv . ' .tk-cart__row-label, ' . $sv . ' .tk-cart__row-icon, ' . $sv . ' .tk-cart__amount, ' . $sv . ' .tk-cart__currency' => 'color: {{VALUE}};',
			],
		] );
		$this->kit_color( 'st_savings_label_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-label, ' . $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-text' );
		$this->kit_color( 'st_savings_amount_c', esc_html__( 'رنگ مبلغ', 'tekto-core' ), $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-value .tk-cart__amount' );
		$this->kit_color( 'st_savings_cur_c', esc_html__( 'رنگ تومان', 'tekto-core' ), $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-value .tk-cart__currency' );
		$this->kit_color( 'st_savings_icon_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-icon' );
		$this->kit_slider( 'st_savings_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w . ' .tk-cart__row-icon', 'font-size', 10, 40 );
		$this->kit_typo( 'st_savings_label_typo', $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-text', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_typo( 'st_savings_amount_typo', $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-value .tk-cart__amount', esc_html__( 'مبلغ', 'tekto-core' ) );
		$this->kit_typo( 'st_savings_cur_typo', $w . ' .tk-cart__rows .tk-cart__row--savings .tk-cart__row-value .tk-cart__currency', esc_html__( 'تومان', 'tekto-core' ) );
		$this->kit_color( 'st_savings_pct_bg', esc_html__( 'پس‌زمینهٔ درصد سود', 'tekto-core' ), $w . ' .tk-cart__save-pct', 'background-color', [ 'condition' => [ 'savings_percent' => 'yes' ] ] );
		$this->kit_color( 'st_savings_pct_c', esc_html__( 'رنگ درصد سود', 'tekto-core' ), $w . ' .tk-cart__save-pct', 'color', [ 'condition' => [ 'savings_percent' => 'yes' ] ] );
		$this->kit_heading( 'st_note_h', esc_html__( 'یادداشت', 'tekto-core' ) );
		$this->kit_typo( 'st_note_typo', $w . ' .tk-cart__note' );
		$this->kit_color( 'st_note_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-cart__note' );
		$this->kit_color( 'st_note_icon_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $w . ' .tk-cart__note-icon' );
		$this->kit_slider( 'st_note_gap', esc_html__( 'فاصله از دکمه', 'tekto-core' ), $w . ' .tk-cart__note', 'margin-top', 0, 60 );
		$this->end_controls_section();

		/* دکمهٔ ثبت سفارش */
		$this->kit_section( 'st_btn', esc_html__( 'دکمهٔ ثبت سفارش', 'tekto-core' ) );
		$this->kit_typo( 'st_btn_typo', $btn );
		$this->kit_slider( 'st_btn_h2', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-cart-btn-h: {{SIZE}}{{UNIT}};', 32, 100 );
		$this->kit_dims( 'st_btn_r', esc_html__( 'گردی', 'tekto-core' ), $btn, 'border-radius', [ 'px', '%' ] );
		$this->kit_border_style( 'st_btn_border', $btn );
		$this->kit_slider( 'st_btn_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $btn, 'border-width', 0, 6, [ 'px' ], [ 'condition' => [ 'st_btn_border!' => [ '', 'none' ] ] ] );
		$this->kit_slider( 'st_btn_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $btn . ' .tk-cart__checkout-icon', 'font-size', 10, 40 );
		$this->kit_states( 'st_btn', [
			'normal'   => [ esc_html__( 'عادی', 'tekto-core' ), $btn ],
			'hover'    => [ esc_html__( 'هاور', 'tekto-core' ), $btn . ':hover' ],
			'disabled' => [ esc_html__( 'غیرفعال', 'tekto-core' ), $btn . '.is-disabled' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		/* سبد خالی */
		$this->kit_section( 'st_empty', esc_html__( 'سبد خالی', 'tekto-core' ) );
		$this->kit_box( 'st_empty_box', $w . ' .tk-cart__empty' );
		$this->kit_slider( 'st_empty_art', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $w, '--tk-cart-art: {{SIZE}}{{UNIT}};', 60, 400 );
		$this->kit_color( 'st_empty_icon_c', esc_html__( 'رنگ آیکون (بدون تصویر)', 'tekto-core' ), $w . ' .tk-cart__empty-icon' );
		$this->kit_typo( 'st_empty_title_typo', $w . ' .tk-cart__empty-title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_empty_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-cart__empty-title' );
		$this->kit_typo( 'st_empty_text_typo', $w . ' .tk-cart__empty-text', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_color( 'st_empty_text_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-cart__empty-text' );
		$this->kit_heading( 'st_empty_btn_h', esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_typo( 'st_empty_btn_typo', $w . ' .tk-cart__empty-btn' );
		$this->kit_dims( 'st_empty_btn_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-cart__empty-btn', 'padding', [ 'px' ] );
		$this->kit_dims( 'st_empty_btn_r', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-cart__empty-btn', 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_empty_btn', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $w . ' .tk-cart__empty-btn' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' .tk-cart__empty-btn:hover' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		/* علاقه‌مندی‌ها */
		$this->kit_section( 'st_wish', esc_html__( 'علاقه‌مندی‌ها', 'tekto-core' ), [ 'wish' => 'yes' ] );
		$this->kit_box( 'st_wish', $wish );
		$this->kit_heading( 'st_sep_h', esc_html__( 'خط جداکننده از سبد', 'tekto-core' ) );
		$this->add_responsive_control( 'st_sep', [
			'label'                => esc_html__( 'نمایش', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'options'              => [ '' => esc_html__( 'پیش‌فرض (فقط موبایل)', 'tekto-core' ), 'block' => esc_html__( 'نمایش', 'tekto-core' ), 'none' => esc_html__( 'پنهان', 'tekto-core' ) ],
			'selectors'            => [ $w => '--tk-cart-sep: {{VALUE}};' ],
		] );
		$this->kit_slider( 'st_sep_w', esc_html__( 'ضخامت', 'tekto-core' ), $w, '--tk-cart-sep-w: {{SIZE}}{{UNIT}};', 0, 16 );
		$this->kit_color( 'st_sep_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-cart-sep-c' );
		$this->kit_slider( 'st_sep_bleed', esc_html__( 'بیرون‌زدگی از دو طرف (منفی = تمام‌عرض)', 'tekto-core' ), $w, '--tk-cart-sep-bleed: {{SIZE}}{{UNIT}};', -60, 60 );
		$this->kit_slider( 'st_sep_gap', esc_html__( 'فاصلهٔ سبد و علاقه‌مندی‌ها', 'tekto-core' ), $w, '--tk-cart-col-gap: {{SIZE}}{{UNIT}};', 0, 120 );
		$this->kit_heading( 'st_tabs_h', esc_html__( 'تب‌های مرتب‌سازی', 'tekto-core' ) );
		$this->kit_typo( 'st_tab_typo', $wish . ' .tk-cart__sort' );
		$this->kit_slider( 'st_tab_gap', esc_html__( 'فاصلهٔ تب‌ها', 'tekto-core' ), $wish . ' .tk-cart__sorts', 'gap', 0, 40 );
		$this->kit_dims( 'st_tab_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $wish . ' .tk-cart__sort', 'padding', [ 'px' ] );
		$this->kit_dims( 'st_tab_r', esc_html__( 'گردی', 'tekto-core' ), $wish . ' .tk-cart__sort', 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_tab', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $wish . ' .tk-cart__sort' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $wish . ' .tk-cart__sort:hover' ],
			'active' => [ esc_html__( 'فعال', 'tekto-core' ), $wish . ' .tk-cart__sort.is-active' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->kit_heading( 'st_cards_h', esc_html__( 'کارت‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_cards_gap', esc_html__( 'فاصلهٔ کارت‌ها', 'tekto-core' ), $w, '--tk-wish-gap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_box( 'st_card', $card );
		$this->kit_color( 'st_card_hover', esc_html__( 'رنگ حاشیهٔ هاور', 'tekto-core' ), $card . ':hover', 'border-color' );
		$this->kit_shadow( 'st_card_hover_shadow', $card . ':hover', '', esc_html__( 'سایهٔ هاور', 'tekto-core' ) );
		$this->kit_slider( 'st_card_img', esc_html__( 'ارتفاع تصویر', 'tekto-core' ), $w, '--tk-wish-img: {{SIZE}}{{UNIT}};', 60, 400 );
		$this->kit_typo( 'st_card_cat_typo', $card . '-cat', esc_html__( 'دسته‌بندی', 'tekto-core' ) );
		$this->kit_color( 'st_card_cat_c', esc_html__( 'رنگ دسته‌بندی', 'tekto-core' ), $card . '-cat' );
		$this->kit_typo( 'st_card_name_typo', $card . '-name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_states( 'st_card_name', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $card . '-name' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $card . ':hover ' . '.tk-cart__card-name' ],
		], [ 'color' ] );
		$this->kit_heading( 'st_rm_h', esc_html__( 'دکمهٔ حذف از لیست', 'tekto-core' ) );
		$this->kit_slider( 'st_rm_size', esc_html__( 'اندازه', 'tekto-core' ), $card . '-remove', '--tk-wish-rm: {{SIZE}}{{UNIT}};', 24, 64 );
		$this->kit_dims( 'st_rm_r', esc_html__( 'گردی', 'tekto-core' ), $card . '-remove', 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_rm', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $card . '-remove' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $card . '-remove:hover' ],
		], [ 'color', 'bg', 'border' ] );
		$this->kit_heading( 'st_wempty_h', esc_html__( 'لیست خالی', 'tekto-core' ) );
		$this->kit_typo( 'st_wempty_typo', $wish . ' .tk-cart__wish-empty' );
		$this->kit_color( 'st_wempty_c', esc_html__( 'رنگ', 'tekto-core' ), $wish . ' .tk-cart__wish-empty' );
		$this->end_controls_section();

		/* نوار و کشوها */
		$this->kit_section( 'st_bar', esc_html__( 'نوار و کشوهای موبایل', 'tekto-core' ) );
		$this->kit_color( 'st_bar_bg', esc_html__( 'پس‌زمینهٔ نوار', 'tekto-core' ), $w, '--tk-cart-bar-bg' );
		$this->kit_color( 'st_bar_line', esc_html__( 'خط بالای نوار', 'tekto-core' ), $w, '--tk-cart-bar-line' );
		$this->kit_dims( 'st_bar_pad', esc_html__( 'فاصلهٔ داخلی نوار', 'tekto-core' ), $w . ' .tk-cart__bar', 'padding', [ 'px' ] );
		$this->kit_shadow( 'st_bar_shadow', $w . ' .tk-cart__bar', '', esc_html__( 'سایهٔ نوار', 'tekto-core' ) );
		$this->kit_slider( 'st_bar_btn_w', esc_html__( 'عرض دکمهٔ نوار', 'tekto-core' ), $w . ' .tk-cart__checkout--bar', 'flex-basis', 20, 100, [ '%' ] );
		$this->kit_typo( 'st_bar_count_typo', $w . ' .tk-cart__bar-count', esc_html__( '«جمع n کالا»', 'tekto-core' ) );
		$this->kit_color( 'st_bar_count_c', esc_html__( 'رنگ «جمع n کالا»', 'tekto-core' ), $w . ' .tk-cart__bar-count' );
		$this->kit_typo( 'st_bar_total_typo', $w . ' .tk-cart__bar-total .tk-cart__amount', esc_html__( 'مبلغ نوار', 'tekto-core' ) );
		$this->kit_color( 'st_bar_total_c', esc_html__( 'رنگ مبلغ نوار', 'tekto-core' ), $w . ' .tk-cart__bar-total .tk-cart__amount' );
		$this->kit_typo( 'st_bar_cur_typo', $w . ' .tk-cart__bar-total .tk-cart__currency', esc_html__( 'تومانِ نوار', 'tekto-core' ) );
		$this->kit_color( 'st_bar_cur_c', esc_html__( 'رنگ تومانِ نوار', 'tekto-core' ), $w . ' .tk-cart__bar-total .tk-cart__currency' );
		$this->kit_heading( 'st_sheet_h', esc_html__( 'کشوها (جزییات پرداخت، مرتب‌سازی)', 'tekto-core' ) );
		$this->kit_color( 'st_sheet_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-cart-sheet-bg' );
		$this->kit_dims( 'st_sheet_r', esc_html__( 'گردی بالا', 'tekto-core' ), $w, '--tk-cart-sheet-r', [ 'px' ] );
		$this->kit_color( 'st_backdrop', esc_html__( 'پردهٔ پشت', 'tekto-core' ), $w, '--tk-cart-backdrop' );
		$this->kit_color( 'st_radio_c', esc_html__( 'رنگ گزینهٔ فعال مرتب‌سازی', 'tekto-core' ), $w, '--tk-wish-active' );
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
			if ( 'undo' === $state ) {
				array_pop( $view['lines'] );
				$view['totals'] = array_merge( $view['totals'], [ 'count' => 1, 'regular' => 2458000.0, 'items' => 2224000.0, 'total' => 2224000.0, 'savings' => 234000.0 ] );
			}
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

		// علاقه‌مندی‌ها
		$wish  = null;
		$sorts = [];
		if ( 'yes' === ( $s['wish'] ?? 'yes' ) ) {
			$store = sanitize_key( (string) ( $s['wish_store'] ?? 'wishlist' ) ) ?: 'wishlist';
			if ( ! $edit ) {
				Wishlist::set_sync( $store, 'yes' === ( $s['wish_sync'] ?? 'yes' ) );
			}
			if ( $edit ) {
				$state_msg = [
					'inactive' => __( 'علاقه‌مندی‌ها: ماژول Data Stores جت‌انجین فعال نیست (جت‌انجین › ماژول‌ها).', 'tekto-core' ),
					/* translators: %s store slug */
					'missing'  => sprintf( __( 'علاقه‌مندی‌ها: Data Store با نامک «%s» پیدا نشد؛ نامک را دقیقاً مثل جت‌انجین بنویسید.', 'tekto-core' ), $store ),
					'local'    => __( 'علاقه‌مندی‌ها: نوع این Data Store «ذخیره‌سازی محلی» است که فقط در مرورگر می‌ماند و سرور آن را نمی‌بیند؛ در جت‌انجین › Data Stores نوع را «متای کاربر» (در دیتابیس، برای کاربران واردشده) یا «کوکی‌ها» بگذارید.', 'tekto-core' ),
				][ Wishlist::status( $store ) ] ?? '';
				if ( '' !== $state_msg ) {
					$this->editor_notice( $state_msg );
				}
			}
			$cards = $edit ? Wishlist::sample() : Wishlist::cards( Wishlist::ids( $store ) );
			foreach ( (array) ( $s['wish_sorts'] ?? [ 'sale', 'newest', 'cheap' ] ) as $k ) {
				if ( in_array( $k, [ 'added', 'sale', 'newest', 'cheap', 'expensive' ], true ) ) {
					$sorts[ $k ] = $t( 'wish_sort_' . $k, $k );
				}
			}
			$sort = (string) ( $s['wish_sort'] ?? 'newest' );
			if ( $sorts && ! isset( $sorts[ $sort ] ) ) {
				$sort = (string) array_key_first( $sorts );
			}
			$login = null;
			if ( ! $edit && ! is_user_logged_in() && 'user' === Wishlist::status( $store ) ) {
				$back  = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : '';
				$here  = (string) ( get_permalink( get_queried_object_id() ) ?: home_url( '/' ) );
				$login = [
					'text' => $t( 'wish_login_text', __( 'برای دیدن و ذخیرهٔ علاقه‌مندی‌ها وارد حساب کاربری خود شوید.', 'tekto-core' ) ),
					'btn'  => trim( (string) ( $s['wish_login_btn'] ?? '' ) ),
					'href' => '' !== $back ? add_query_arg( 'redirect_to', rawurlencode( $here ), $back ) : wp_login_url( $here ),
				];
			}
			if ( $cards || $login || 'yes' !== ( $s['wish_hide_empty'] ?? '' ) ) {
				$wish = [
					'cards'       => self::sort_cards( $cards, $sorts ? $sort : 'added' ),
					'store'       => $store,
					'anchor'      => sanitize_html_class( (string) ( $s['wish_anchor'] ?? 'wishlist' ) ),
					'title'       => $t( 'wish_title', __( 'علاقه مندی ها', 'tekto-core' ) ),
					'count'       => trim( (string) ( $s['wish_count'] ?? '' ) ),
					'sorts'       => $sorts,
					'sort'        => $sort,
					'sheet_title' => $t( 'wish_sheet', __( 'مرتب سازی بر اساس', 'tekto-core' ) ),
					'empty'       => $t( 'wish_empty', __( 'هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.', 'tekto-core' ) ),
					'login'       => $login,
					'parts'       => [ 'cat' => 'yes' === ( $s['wish_cat'] ?? 'yes' ), 'badge' => 'yes' === ( $s['wish_badge'] ?? 'yes' ), 'old' => 'yes' === ( $s['wish_old'] ?? 'yes' ) ],
				];
			}
		}
		$corner = null;
		if ( 'yes' === ( $s['show_corner'] ?? 'yes' ) ) {
			$auto   = 'yes' === ( $s['corner_auto'] ?? 'yes' ) && $wish;
			$corner = self::link( $s, 'corner', '#wishlist' ) + [
				'badge' => $auto ? (string) count( $wish['cards'] ) : trim( (string) ( $s['corner_badge'] ?? '' ) ),
				'auto'  => $auto,
				'label' => $t( 'corner_label', __( 'علاقه‌مندی‌ها', 'tekto-core' ) ),
			];
		}
		$checkout = (string) ( ( (array) ( $s['checkout_url'] ?? [] ) )['url'] ?? '' );
		$cont     = (string) ( ( (array) ( $s['continue_url'] ?? [] ) )['url'] ?? '' );
		$texts['oos'] = $t( 'wish_oos', __( 'ناموجود', 'tekto-core' ) );

		$o = [
			'texts'        => $texts,
			'tag'          => (string) ( $s['title_tag'] ?? 'h2' ),
			'title_count'  => 'yes' === ( $s['title_count'] ?? '' ),
			'image_size'   => in_array( $s['image_size'] ?? '', [ 'woocommerce_gallery_thumbnail', 'woocommerce_thumbnail', 'woocommerce_single' ], true ) ? $s['image_size'] : 'woocommerce_thumbnail',
			'parts'        => [
				'image'     => 'yes' === ( $s['show_image'] ?? 'yes' ),
				'link'      => 'yes' === ( $s['show_link'] ?? 'yes' ),
				'variation' => 'yes' === ( $s['show_variation'] ?? 'yes' ),
				'badge'     => 'yes' === ( $s['show_badge'] ?? 'yes' ),
				'old'       => 'yes' === ( $s['show_old'] ?? 'yes' ),
			],
			'trash'        => 'minus' !== ( $s['trash_mode'] ?? 'trash' ),
			'savings_percent' => 'yes' === ( $s['savings_percent'] ?? '' ),
			'bar_total'    => 'yes' === ( $s['bar_total'] ?? 'yes' ),
			'continue'     => 'yes' === ( $s['continue'] ?? '' ) ? [ 'href' => '' !== $cont ? $cont : ( function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' ) ), 'text' => $t( 'continue_text', __( 'ادامهٔ خرید', 'tekto-core' ) ) ] : null,
			'wishlist'     => $wish,
			'editor_undo'  => $edit && 'undo' === ( $s['editor_state'] ?? '' ),
			'icons'        => [
				'title'     => $this->icon( $s, 'title_icon', 'store' ),
				'corner'    => $this->icon( $s, 'corner_icon', 'list-heart' ),
				'empty_btn' => $this->icon( $s, 'empty_btn_icon', 'list-heart' ),
				'savings'   => $this->icon( $s, 'savings_icon', 'coin' ),
				'note'      => $this->icon( $s, 'note_icon', 'info' ),
				'plus'      => $this->icon( $s, 'plus_icon', 'plus' ),
				'minus'     => $this->icon( $s, 'minus_icon', 'minus' ),
				'trash'     => $this->icon( $s, 'trash_icon', 'trash' ),
				'checkout'  => Icons::NONE === ( $s['checkout_icon_type'] ?? Icons::NONE ) || Icons::DESIGN === ( $s['checkout_icon_type'] ?? '' ) ? '' : $this->icon( $s, 'checkout_icon', 'store' ),
				'continue'  => $this->icon( $s, 'continue_icon', 'chevron-right' ),
				'wish'      => $this->icon( $s, 'wish_icon', 'bookmark' ),
				'sort'      => Icons::wrap( Icons::design( 'sort-lines' ), 'tk-cart__svg' ),
				'card_remove' => $this->icon( $s, 'wish_remove_icon', 'trash' ),
				'close'     => Icons::wrap( Icons::design( 'x' ), 'tk-cart__svg' ),
				'chevron'   => Icons::wrap( Icons::design( 'chevron-down' ), 'tk-cart__svg' ),
			],
			'corner'       => $corner,
			'empty_btn'    => 'yes' === ( $s['show_empty_btn'] ?? 'yes' ) ? self::link( $s, 'empty_btn', '#wishlist' ) + [ 'text' => $t( 'empty_btn_text', __( 'مشاهده لیست', 'tekto-core' ) ) ] : null,
			'empty_image'  => $empty_img,
			'placeholder'  => function_exists( 'wc_placeholder_img' ) ? (string) wc_placeholder_img( 'woocommerce_thumbnail', [ 'class' => 'tk-cart__img' ] ) : '',
			'price_mode'   => (string) ( $s['price_mode'] ?? 'line' ),
			'extra_rows'   => 'yes' === ( $s['extra_rows'] ?? 'yes' ),
			'savings'      => 'yes' === ( $s['savings'] ?? 'yes' ),
			'checkout_url' => '' !== $checkout ? $checkout : ( function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : '' ),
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
			'trash'    => $o['trash'],
			'sticky'   => 'yes' === ( $s['sticky'] ?? 'yes' ) ? [
				'header' => 'yes' === ( $s['sticky_header'] ?? 'yes' ),
				'top'    => max( 0, (int) ( $s['sticky_top'] ?? 24 ) ),
				'bottom' => max( 0, (int) ( $s['sticky_bottom'] ?? 24 ) ),
			] : null,
			'parts'    => $o['parts'],
			'wishRest' => esc_url_raw( rest_url( Wishlist::NAMESPACE . '/wishlist/remove' ) ),
			'wishNonce' => wp_create_nonce( 'tekto_wishlist' ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'wishError' => __( 'حذف از علاقه‌مندی‌ها انجام نشد؛ دوباره تلاش کنید.', 'tekto-core' ),
		] + Cart_Lines::endpoints();

		echo ( new Renderer( $fmt, $o ) )->render( $view, $cfg ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
	}
}
