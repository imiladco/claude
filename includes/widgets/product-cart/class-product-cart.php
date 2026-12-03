<?php
namespace Tekto_Core\Widgets\Product_Cart;

use Elementor\Controls_Manager;
use Tekto_Core\Products\Cart_Lines;
use Tekto_Core\Products\Price_Calculator;
use Tekto_Core\Products\Price_Data;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Products\Product_State;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Product_Price\Config as Price_Config;
use Tekto_Core\Widgets\Product_Price\Renderer as Price_Renderer;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «افزودن به سبد خرید» (رفتار دیجی‌کالا): پیش از افزودن دکمه، پس از
 * افزودن کادر تعداد که مستقیم تعداد همان کالا در سبد را عوض می‌کند (در
 * کمترین تعداد: حذف). قیمت همان ویجت قیمت است و با گونهٔ انتخاب‌شده زنده
 * عوض می‌شود. در موبایل نوار چسبیده به پایین صفحه.
 *
 * سبد با Store API رسمی ووکامرس تغییر می‌کند و سبد کوچک قالب (fragments)
 * پس از هر تغییر تازه می‌شود.
 */
class Product_Cart extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-cart';
	}

	public function get_title(): string {
		return esc_html__( 'افزودن به سبد خرید', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-add-to-cart';
	}

	public function get_keywords(): array {
		return [ 'cart', 'add to cart', 'buy', 'quantity', 'price', 'سبد', 'خرید', 'افزودن', 'تعداد', 'قیمت', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-price', 'tekto-product-cart' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-price', 'tekto-product-cart' ];
	}

	private function icon_control( string $id, string $label, string $design_label, array $cond = [] ): void {
		$this->add_control( $id . '_type', [
			'label'   => $label,
			'type'    => Controls_Manager::SELECT,
			'default' => Icons::DESIGN,
			'options' => [ Icons::DESIGN => $design_label, Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ],
		] + ( $cond ? [ 'condition' => $cond ] : [] ) );
		$this->add_control( $id, [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => $cond + [ $id . '_type' => Icons::CUSTOM ] ] );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_cart', [ 'label' => esc_html__( 'افزودن به سبد', 'tekto-core' ) ] );
		$this->add_control( 'product_source', [ 'label' => esc_html__( 'محصول', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ] ] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => [ 'product_source' => 'manual' ] ] );
		$this->add_control( 'editor_state', [
			'label'       => esc_html__( 'نمایش در ویرایشگر', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'button',
			'options'     => [ 'button' => esc_html__( 'دکمهٔ افزودن', 'tekto-core' ), 'qty' => esc_html__( 'کالا در سبد (کادر تعداد)', 'tekto-core' ), 'toast' => esc_html__( 'کادر تعداد + پیام افزوده شد', 'tekto-core' ), 'toast_updated' => esc_html__( 'کادر تعداد + پیام به‌روزرسانی سبد', 'tekto-core' ), 'toast_removed' => esc_html__( 'دکمه + پیام حذف از سبد', 'tekto-core' ), 'toast_error' => esc_html__( 'دکمه + پیام خطا', 'tekto-core' ), 'off' => esc_html__( 'ناموجود', 'tekto-core' ) ],
			'description' => esc_html__( 'فقط برای استایل‌دادن؛ در سایت حالت واقعی سبد نمایش داده می‌شود.', 'tekto-core' ),
			'separator'   => 'before',
		] );
		$this->add_control( 'btn_text', [ 'label' => esc_html__( 'متن دکمه', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'اضافه به سبد', 'tekto-core' ), 'separator' => 'before' ] );
		$this->icon_control( 'btn_icon', esc_html__( 'آیکون دکمه', 'tekto-core' ), esc_html__( 'فروشگاه (طرح)', 'tekto-core' ) );
		$this->add_control( 'off_text', [ 'label' => esc_html__( 'متن دکمه در حالت ناموجود', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'ناموجود', 'tekto-core' ) ] );
		$this->add_control( 'select_text', [
			'label'       => esc_html__( 'پیام «گونه را انتخاب کنید»', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'لطفاً {attrs} را انتخاب کنید.', 'tekto-core' ),
			'description' => esc_html__( 'برای محصول متغیر وقتی همهٔ ویژگی‌ها انتخاب نشده؛ {attrs} = نام ویژگی‌های انتخاب‌نشده.', 'tekto-core' ),
		] );
		$this->add_control( 'after_add', [
			'label'   => esc_html__( 'پس از افزودن', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'stay',
			'options' => [ 'stay' => esc_html__( 'ماندن در صفحه (طرح)', 'tekto-core' ), 'cart' => esc_html__( 'رفتن به سبد خرید', 'tekto-core' ), 'checkout' => esc_html__( 'رفتن به تسویه حساب', 'tekto-core' ) ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_qty', [ 'label' => esc_html__( 'کادر تعداد (کالا در سبد)', 'tekto-core' ) ] );
		$this->add_control( 'qty_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'وقتی کالا در سبد است، هر تغییر تعداد مستقیم در سبد خرید ثبت می‌شود. پیش‌فرض: یک عدد (یا کمترین تعداد مجاز محصول).', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$this->add_responsive_control( 'qty_mode', [
			'label'          => esc_html__( 'کادر تعداد', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'always',
			'tablet_default' => 'always',
			'mobile_default' => 'cart',
			'options'        => [ 'always' => esc_html__( 'همیشه بالای دکمه (طرح دسکتاپ)', 'tekto-core' ), 'cart' => esc_html__( 'پس از افزودن، به‌جای دکمه (طرح موبایل)', 'tekto-core' ) ],
			'prefix_class'   => 'tk-pc-qty%s-',
			'description'    => esc_html__( '«همیشه»: پیش از افزودن تعداد خرید را انتخاب می‌کند و پس از افزودن تعداد کالا در سبد را.', 'tekto-core' ),
		] );
		$this->add_control( 'in_cart', [
			'label'        => esc_html__( 'وقتی کالا در سبد است (کادر «همیشه»)', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'view',
			'options'      => [
				'view' => esc_html__( 'دکمه ← «مشاهده سبد خرید»؛ کادر تعداد = تعداد در سبد', 'tekto-core' ),
				'add'  => esc_html__( 'دکمه افزودن می‌ماند؛ کادر تعداد = تعداد افزودن بعدی', 'tekto-core' ),
				'hide' => esc_html__( 'دکمه پنهان؛ کادر تعداد = تعداد در سبد', 'tekto-core' ),
			],
			'prefix_class' => 'tk-pc-incart-',
			'description'  => esc_html__( 'موبایل (کادر «پس از افزودن») همیشه سبک دیجی‌کالا است.', 'tekto-core' ),
		] );
		$this->add_control( 'in_text', [ 'label' => esc_html__( 'متن دکمهٔ رفتن به سبد', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'مشاهده سبد خرید', 'tekto-core' ), 'condition' => [ 'in_cart' => 'view' ] ] );
		$this->add_control( 'qty_after', [
			'label'     => esc_html__( 'تعداد پس از هر افزودن', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'reset',
			'options'   => [ 'reset' => esc_html__( 'برگردد به ۱ (کمترین تعداد)', 'tekto-core' ), 'keep' => esc_html__( 'همان بماند (افزودن دوباره با همان تعداد)', 'tekto-core' ) ],
			'condition' => [ 'in_cart' => 'add' ],
		] );
		$this->add_control( 'note', [ 'label' => esc_html__( 'نمایش «… عدد در سبد شماست»', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'in_cart' => 'add' ] ] );
		$this->add_control( 'note_text', [ 'label' => esc_html__( 'متن آن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( '{n} عدد از این کالا در {cart} شماست', 'tekto-core' ), 'description' => esc_html__( '{n} = تعداد، {cart} = لینک سبد خرید', 'tekto-core' ), 'condition' => [ 'in_cart' => 'add', 'note' => 'yes' ] ] );
		$this->add_control( 'qty_input', [ 'label' => esc_html__( 'تایپ تعداد در کادر', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'added_text', [ 'label' => esc_html__( 'متن دکمه پس از افزودن (لحظه‌ای)', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'به سبد اضافه شد', 'tekto-core' ) ] );
		$this->add_control( 'max_text', [ 'label' => esc_html__( 'پیام سقف موجودی', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'حداکثر {n} عدد قابل سفارش است', 'tekto-core' ) ] );
		$this->add_control( 'trash_mode', [
			'label'   => esc_html__( 'در کمترین تعداد', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'trash',
			'options' => [ 'trash' => esc_html__( 'آیکون حذف (طرح)', 'tekto-core' ), 'minus' => esc_html__( 'همان آیکون منفی (حذف می‌کند)', 'tekto-core' ) ],
		] );
		$this->icon_control( 'plus_icon', esc_html__( 'آیکون افزایش', 'tekto-core' ), esc_html__( '+ (طرح)', 'tekto-core' ) );
		$this->icon_control( 'minus_icon', esc_html__( 'آیکون کاهش', 'tekto-core' ), esc_html__( '− (طرح)', 'tekto-core' ) );
		$this->icon_control( 'trash_icon', esc_html__( 'آیکون حذف', 'tekto-core' ), esc_html__( 'سطل (طرح)', 'tekto-core' ) );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی در تعداد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_price', [ 'label' => esc_html__( 'قیمت', 'tekto-core' ) ] );
		$this->add_control( 'show_price', [ 'label' => esc_html__( 'نمایش قیمت', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$on = [ 'show_price' => 'yes' ];
		$this->add_control( 'variable_mode', [ 'label' => esc_html__( 'محصول متغیر پیش از انتخاب', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Price_Calculator::MODE_MIN, 'options' => [ Price_Calculator::MODE_MIN => esc_html__( 'کمترین قیمت', 'tekto-core' ), Price_Calculator::MODE_RANGE => esc_html__( 'بازهٔ قیمت', 'tekto-core' ) ], 'condition' => $on ] );
		$this->add_control( 'show_prefix', [ 'label' => esc_html__( 'پیشوند کمترین قیمت', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => $on + [ 'variable_mode' => Price_Calculator::MODE_MIN ] ] );
		$this->add_control( 'variable_prefix', [ 'label' => esc_html__( 'پیشوند', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'از', 'tekto-core' ), 'condition' => $on + [ 'variable_mode' => Price_Calculator::MODE_MIN, 'show_prefix' => 'yes' ] ] );
		$this->add_control( 'show_old', [ 'label' => esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => $on ] );
		$this->add_control( 'show_badge', [ 'label' => esc_html__( 'بج درصد تخفیف', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => $on ] );
		$this->add_control( 'badge_format', [ 'label' => esc_html__( 'قالب بج', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '%{percent}', 'condition' => $on + [ 'show_badge' => 'yes' ] ] );
		$this->add_control( 'currency_text', [ 'label' => esc_html__( 'متن واحد پول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'تومان', 'tekto-core' ), 'placeholder' => esc_html__( 'خالی = نماد ووکامرس', 'tekto-core' ), 'condition' => $on ] );
		$this->add_control( 'digits', [ 'label' => esc_html__( 'ارقام قیمت', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'fa', 'options' => [ 'fa' => esc_html__( 'فارسی', 'tekto-core' ), 'en' => esc_html__( 'انگلیسی', 'tekto-core' ) ], 'condition' => $on ] );
		$this->add_control( 'thousand_separator', [
			'label'     => esc_html__( 'جداکنندهٔ هزارگان', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '.',
			'options'   => [ '' => esc_html__( 'تنظیمات ووکامرس', 'tekto-core' ), '.' => esc_html__( 'نقطه (۱.۰۰۰) — طرح', 'tekto-core' ), ',' => esc_html__( 'ویرگول (۱,۰۰۰)', 'tekto-core' ), '٬' => esc_html__( 'جداکنندهٔ فارسی (۱٬۰۰۰)', 'tekto-core' ), ' ' => esc_html__( 'فاصله (۱ ۰۰۰)', 'tekto-core' ), 'none' => esc_html__( 'بدون جداکننده', 'tekto-core' ) ],
			'condition' => $on,
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'چیدمان و موبایل', 'tekto-core' ) ] );
		$this->add_responsive_control( 'layout', [
			'label'          => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'stack',
			'tablet_default' => 'stack',
			'mobile_default' => 'row',
			'options'        => [ 'stack' => esc_html__( 'قیمت بالا، دکمه پایین', 'tekto-core' ), 'row' => esc_html__( 'کنار هم (دکمه راست، قیمت چپ)', 'tekto-core' ) ],
			'prefix_class'   => 'tk-pc-layout%s-',
			'description'    => esc_html__( 'طرح: دسکتاپ زیر هم، موبایل کنار هم.', 'tekto-core' ),
		] );
		$this->add_responsive_control( 'bar', [
			'label'          => esc_html__( 'جای ویجت', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'inline',
			'tablet_default' => 'inline',
			'mobile_default' => 'fixed',
			'options'        => [ 'inline' => esc_html__( 'سر جای خودش', 'tekto-core' ), 'fixed' => esc_html__( 'چسبیده به پایین صفحه', 'tekto-core' ) ],
			'prefix_class'   => 'tk-pc-bar%s-',
			'description'    => esc_html__( 'طرح موبایل: همیشه چسبیده به پایین. انتهای صفحه به اندازهٔ نوار جا باز می‌شود تا چیزی زیرش پنهان نماند.', 'tekto-core' ),
		] );
		$this->add_control( 'bar_escape', [
			'label'       => esc_html__( 'نوار چسبیده حتی وقتی ستون والد پنهان است', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'اگر ستون یا بخشِ دربرگیرنده در این دستگاه پنهان باشد (مثلاً «پنهان در موبایل» برای ستون کناری صفحهٔ محصول)، نوار چسبیده به پایین باز هم نمایش داده می‌شود. پنهان کردن خود این ویجت همچنان آن را پنهان می‌کند.', 'tekto-core' ),
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_toast', [ 'label' => esc_html__( 'پیام‌ها', 'tekto-core' ) ] );
		$this->add_control( 'toast', [ 'label' => esc_html__( 'پیام افزوده شد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$t = [ 'toast' => 'yes' ];
		$this->add_control( 'toast_text', [ 'label' => esc_html__( 'متن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کالا به {cart} شما اضافه شد !', 'tekto-core' ), 'description' => esc_html__( '{cart} = لینک سبد خرید', 'tekto-core' ), 'condition' => $t ] );
		$this->icon_control( 'toast_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'فروشگاه (طرح)', 'tekto-core' ), $t );

		$this->add_control( 'toast_update', [ 'label' => esc_html__( 'پیام به‌روزرسانی سبد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before', 'description' => esc_html__( 'پس از تغییر تعداد با + و −؛ یک بار، وقتی سبد واقعاً ذخیره شد (نه با هر کلیک).', 'tekto-core' ) ] );
		$u = [ 'toast_update' => 'yes' ];
		$this->add_control( 'toast_update_text', [ 'label' => esc_html__( 'متن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( '{cart} به‌روزرسانی شد', 'tekto-core' ), 'description' => esc_html__( '{cart} = لینک سبد خرید، {n} = تعداد جدید', 'tekto-core' ), 'condition' => $u ] );
		$this->icon_control( 'toast_update_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'تازه‌سازی (طرح)', 'tekto-core' ), $u );

		$this->add_control( 'toast_remove', [ 'label' => esc_html__( 'پیام حذف از سبد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$r = [ 'toast_remove' => 'yes' ];
		$this->add_control( 'toast_remove_text', [ 'label' => esc_html__( 'متن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کالا از {cart} شما حذف شد', 'tekto-core' ), 'description' => esc_html__( '{cart} = لینک سبد خرید', 'tekto-core' ), 'condition' => $r ] );
		$this->icon_control( 'toast_remove_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'سطل (طرح)', 'tekto-core' ), $r );

		$this->add_control( 'toast_error_h', [ 'label' => esc_html__( 'پیام خطا', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'description' => esc_html__( 'همیشه نمایش داده می‌شود (مثلاً ناموجود شدن یا قطع اینترنت).', 'tekto-core' ) ] );
		$this->icon_control( 'toast_error_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'اطلاعات (طرح)', 'tekto-core' ) );

		$this->add_control( 'toast_common_h', [ 'label' => esc_html__( 'همهٔ پیام‌ها', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'toast_link', [ 'label' => esc_html__( 'متن لینک {cart}', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'سبد خرید', 'tekto-core' ) ] );
		$this->add_control( 'toast_time', [ 'label' => esc_html__( 'مدت نمایش (ثانیه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 4, 'min' => 1, 'max' => 20, 'step' => 0.5 ] );
		$this->add_responsive_control( 'toast_pos', [
			'label'          => esc_html__( 'جای پیام', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'corner',
			'tablet_default' => 'corner',
			'mobile_default' => 'above',
			'options'        => [ 'above' => esc_html__( 'بالای ویجت / نوار (طرح موبایل)', 'tekto-core' ), 'corner' => esc_html__( 'گوشهٔ پایین صفحه', 'tekto-core' ), 'top' => esc_html__( 'بالای صفحه', 'tekto-core' ) ],
			'prefix_class'   => 'tk-pc-toast%s-',
		] );
		$this->add_control( 'toast_close', [ 'label' => esc_html__( 'دکمهٔ بستن (×)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'description' => esc_html__( 'بدون آن هم با لمس پیام بسته می‌شود.', 'tekto-core' ) ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w   = '{{WRAPPER}} .tk-pc';
		$bar = $w . ' .tk-pc__bar';
		$add = $w . ' .tk-pc__add';
		$qty = $w . ' .tk-pc__qty';
		$p   = $w . ' .tk-price';
		$ts  = $w . ' .tk-pc__toast';

		$this->kit_section( 'st_layout', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ قیمت و دکمه', 'tekto-core' ), $bar, 'gap', 0, 80 );
		$this->kit_slider( 'st_action_gap', esc_html__( 'فاصلهٔ کادر تعداد و دکمه', 'tekto-core' ), $w . ' .tk-pc__action', 'gap', 0, 80 );
		$this->kit_slider( 'st_action_w', esc_html__( 'عرض دکمه / کادر تعداد (کنار هم)', 'tekto-core' ), $w, '--tk-pc-action-w: {{SIZE}}{{UNIT}};', 80, 600, [ '%', 'px' ] );
		$this->kit_box( 'st_box', $bar );
		$this->kit_heading( 'st_fixed_h', esc_html__( 'نوار چسبیده به پایین', 'tekto-core' ) );
		$this->kit_color( 'st_fixed_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-pc-fixed-bg' );
		$this->kit_color( 'st_fixed_line', esc_html__( 'خط بالای نوار', 'tekto-core' ), $w, '--tk-pc-fixed-line' );
		$this->kit_dims( 'st_fixed_pad', esc_html__( 'فاصلهٔ داخلی نوار', 'tekto-core' ), $w, '--tk-pc-fixed-pad', [ 'px' ] );
		$this->kit_shadow( 'st_fixed_shadow', $w, '--tk-pc-fixed-shadow', esc_html__( 'سایهٔ نوار', 'tekto-core' ) );
		$this->add_control( 'st_fixed_z', [ 'label' => esc_html__( 'z-index', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'selectors' => [ $w => '--tk-pc-z: {{VALUE}};' ] ] );
		$this->end_controls_section();

		$this->kit_section( 'st_price', esc_html__( 'قیمت', 'tekto-core' ), [ 'show_price' => 'yes' ] );
		$this->kit_slider( 'st_price_gap', esc_html__( 'فاصلهٔ خط‌ها (کنار هم)', 'tekto-core' ), $w, '--tk-pc-price-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_typo( 'st_cur_typo', $p . ' .tk-price__current .tk-price__amount', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_color( 'st_cur_c', esc_html__( 'رنگ قیمت', 'tekto-core' ), $p . ' .tk-price__current .tk-price__amount' );
		$this->kit_typo( 'st_curr_typo', $p . ' .tk-price__currency', esc_html__( 'واحد پول', 'tekto-core' ) );
		$this->kit_color( 'st_curr_c', esc_html__( 'رنگ واحد پول', 'tekto-core' ), $p . ' .tk-price__currency, ' . $p . ' .tk-price__prefix' );
		$this->kit_typo( 'st_old_typo', $p . ' .tk-price__old', esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ) );
		$this->kit_color( 'st_old_c', esc_html__( 'رنگ قیمت پیش از تخفیف', 'tekto-core' ), $p . ' .tk-price__old' );
		$this->kit_heading( 'st_badge_h', esc_html__( 'بج تخفیف', 'tekto-core' ) );
		$this->kit_typo( 'st_badge_typo', $p . ' .tk-price__badge' );
		$this->kit_color( 'st_badge_c', esc_html__( 'رنگ متن', 'tekto-core' ), $p . ' .tk-price__badge' );
		$this->kit_color( 'st_badge_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $p . ' .tk-price__badge', 'background-color' );
		$this->kit_slider( 'st_badge_hgt', esc_html__( 'ارتفاع', 'tekto-core' ), $p . ' .tk-price__badge', 'height', 12, 60 );
		$this->kit_dims( 'st_badge_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $p . ' .tk-price__badge', 'padding' );
		$this->kit_dims( 'st_badge_r', esc_html__( 'گردی', 'tekto-core' ), $p . ' .tk-price__badge', 'border-radius', [ 'px', '%' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_button', esc_html__( 'دکمهٔ افزودن', 'tekto-core' ) );
		$this->kit_slider( 'st_btn_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-pc-h: {{SIZE}}{{UNIT}};', 32, 140 );
		$this->kit_typo( 'st_btn_typo', $add );
		$this->kit_dims( 'st_btn_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $add, 'padding' );
		$this->kit_dims( 'st_btn_r', esc_html__( 'گردی', 'tekto-core' ), $add, 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_btn_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $add, '--tk-pc-icon: {{SIZE}}{{UNIT}};', 10, 48 );
		$this->kit_slider( 'st_btn_igap', esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ), $add, 'gap', 0, 40 );
		$this->kit_border_style( 'st_btn_border', $add );
		$this->kit_slider( 'st_btn_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $add, 'border-width', 0, 6, [ 'px' ], [ 'condition' => [ 'st_btn_border!' => [ '', 'none' ] ] ] );
		$this->kit_states( 'st_btn', [
			'normal'   => [ esc_html__( 'عادی', 'tekto-core' ), $add ],
			'hover'    => [ esc_html__( 'هاور', 'tekto-core' ), $add . ':hover' ],
			'disabled' => [ esc_html__( 'ناموجود', 'tekto-core' ), $add . ':disabled, ' . $add . '[aria-disabled="true"]' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_qty', esc_html__( 'کادر تعداد', 'tekto-core' ) );
		$this->kit_box( 'st_qty_box', $qty );
		$this->kit_heading( 'st_num_h', esc_html__( 'عدد', 'tekto-core' ) );
		$this->kit_typo( 'st_num_typo', $qty . ' .tk-pc__num' );
		$this->kit_color( 'st_num_c', esc_html__( 'رنگ عدد', 'tekto-core' ), $qty . ' .tk-pc__num' );
		$this->kit_slider( 'st_num_w', esc_html__( 'عرض خانهٔ عدد', 'tekto-core' ), $qty . ' .tk-pc__num', 'width', 30, 400, [ '%', 'px' ] );
		$this->kit_slider( 'st_num_hgt', esc_html__( 'ارتفاع خانهٔ عدد', 'tekto-core' ), $qty . ' .tk-pc__num', 'height', 20, 120 );
		$this->kit_box( 'st_num', $qty . ' .tk-pc__num', [ 'pad', 'shadow' ] );
		$this->kit_heading( 'st_step_h', esc_html__( 'دکمه‌های + و حذف', 'tekto-core' ) );
		$this->kit_slider( 'st_step_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $qty, '--tk-pc-step-icon: {{SIZE}}{{UNIT}};', 10, 48 );
		$this->kit_slider( 'st_step_w', esc_html__( 'عرض ناحیهٔ کلیک', 'tekto-core' ), $qty, '--tk-pc-step-w: {{SIZE}}{{UNIT}};', 24, 120 );
		$this->kit_color( 'st_plus_c', esc_html__( 'رنگ +', 'tekto-core' ), $qty . ' .tk-pc__step--plus' );
		$this->kit_color( 'st_minus_c', esc_html__( 'رنگ −', 'tekto-core' ), $qty . ' .tk-pc__step--minus' );
		$this->kit_color( 'st_trash_c', esc_html__( 'رنگ حذف', 'tekto-core' ), $qty . ' .tk-pc__step--minus.is-trash' );
		$this->kit_color( 'st_step_hover', esc_html__( 'رنگ هاور', 'tekto-core' ), $qty . ' .tk-pc__step:not(:disabled):hover' );
		$this->end_controls_section();

		$this->kit_section( 'st_toast', esc_html__( 'پیام‌ها', 'tekto-core' ) );
		$this->kit_box( 'st_toast_box', $ts );
		$this->kit_slider( 'st_toast_w', esc_html__( 'بیشترین عرض (گوشه / بالای صفحه)', 'tekto-core' ), $w, '--tk-pc-toast-w: {{SIZE}}{{UNIT}};', 200, 800 );
		$this->kit_slider( 'st_toast_off', esc_html__( 'فاصله از نوار / لبه', 'tekto-core' ), $w, '--tk-pc-toast-gap: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->kit_slider( 'st_toast_gap', esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ), $ts, 'gap', 0, 40 );
		$this->kit_slider( 'st_toast_minh', esc_html__( 'کمترین ارتفاع', 'tekto-core' ), $ts, 'min-height', 0, 160 );

		$this->kit_heading( 'st_ttext_h', esc_html__( 'متن و لینک', 'tekto-core' ) );
		$this->kit_typo( 'st_toast_typo', $ts . ' .tk-pc__toast-text' );
		$this->kit_color( 'st_toast_c', esc_html__( 'رنگ متن', 'tekto-core' ), $ts . ' .tk-pc__toast-text' );
		$this->kit_typo( 'st_tlink_typo', $ts . ' .tk-pc__toast-link', esc_html__( 'تایپوگرافی لینک', 'tekto-core' ) );
		$this->kit_color( 'st_toast_link', esc_html__( 'رنگ لینک (خالی = رنگ اصلی پیام)', 'tekto-core' ), $ts . ' .tk-pc__toast-link' );
		$this->kit_color( 'st_tlink_hover', esc_html__( 'رنگ هاور لینک', 'tekto-core' ), $ts . ' .tk-pc__toast-link:hover' );
		$this->add_control( 'st_tlink_line', [
			'label'        => esc_html__( 'زیرخط لینک', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'hover',
			'options'      => [ 'hover' => esc_html__( 'فقط هاور', 'tekto-core' ), 'always' => esc_html__( 'همیشه', 'tekto-core' ), 'none' => esc_html__( 'هرگز', 'tekto-core' ) ],
			'prefix_class' => 'tk-pc-tlink-',
		] );

		$this->kit_heading( 'st_ttype_h', esc_html__( 'رنگ هر پیام', 'tekto-core' ) );
		$types = [
			'added'   => [ esc_html__( 'افزوده', 'tekto-core' ), 'st_ticon_c', '--tk-pc-ok' ],
			'updated' => [ esc_html__( 'به‌روز', 'tekto-core' ), 'st_tupd_c', '--tk-pc-upd' ],
			'removed' => [ esc_html__( 'حذف', 'tekto-core' ), 'st_trem_c', '--tk-pc-rem' ],
			'error'   => [ esc_html__( 'خطا', 'tekto-core' ), 'st_ticon_err', '--tk-pc-err' ],
		];
		$this->start_controls_tabs( 'st_ttype_tabs' );
		foreach ( $types as $type => [ $label, $accent, $var ] ) {
			$one = $ts . '.is-type-' . $type;
			$this->start_controls_tab( 'st_ttype_tab_' . $type, [ 'label' => $label ] );
			$this->kit_color( $accent, esc_html__( 'رنگ اصلی (آیکون، لینک، نوار زمان)', 'tekto-core' ), $ts, $var );
			$this->kit_color( 'st_tbg_' . $type, esc_html__( 'پس‌زمینه', 'tekto-core' ), $one, 'background-color' );
			$this->kit_color( 'st_tc_' . $type, esc_html__( 'رنگ متن', 'tekto-core' ), $one . ' .tk-pc__toast-text' );
			$this->kit_color( 'st_tbc_' . $type, esc_html__( 'رنگ حاشیه', 'tekto-core' ), $one, 'border-color' );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->kit_heading( 'st_ticon_h', esc_html__( 'آیکون', 'tekto-core' ) );
		$this->add_control( 'st_ticon_style', [
			'label'        => esc_html__( 'قاب آیکون', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'outline',
			'options'      => [ 'outline' => esc_html__( 'خطی (طرح)', 'tekto-core' ), 'soft' => esc_html__( 'پس‌زمینهٔ کم‌رنگ', 'tekto-core' ), 'solid' => esc_html__( 'توپُر', 'tekto-core' ), 'plain' => esc_html__( 'بدون قاب', 'tekto-core' ) ],
			'prefix_class' => 'tk-pc-ticon-',
		] );
		$frame = [ 'condition' => [ 'st_ticon_style!' => 'plain' ] ];
		$this->kit_slider( 'st_ticon_box', esc_html__( 'اندازهٔ قاب', 'tekto-core' ), $ts, '--tk-pc-ticon-box: {{SIZE}}{{UNIT}};', 20, 100, [ 'px' ], $frame );
		$this->kit_slider( 'st_ticon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $ts, '--tk-pc-ticon: {{SIZE}}{{UNIT}};', 10, 60 );
		$this->kit_slider( 'st_ticon_bw', esc_html__( 'ضخامت خط قاب', 'tekto-core' ), $ts, '--tk-pc-ticon-bw: {{SIZE}}{{UNIT}};', 0, 6, [ 'px' ], [ 'condition' => [ 'st_ticon_style' => 'outline' ] ] );
		$this->kit_dims( 'st_ticon_r', esc_html__( 'گردی قاب', 'tekto-core' ), $ts . ' .tk-pc__toast-icon', 'border-radius', [ 'px', '%' ], $frame );
		$this->kit_color( 'st_ticon_fg', esc_html__( 'رنگ آیکون روی قاب توپُر', 'tekto-core' ), $ts, '--tk-pc-ticon-fg', [ 'condition' => [ 'st_ticon_style' => 'solid' ] ] );

		$this->kit_heading( 'st_tbar_h', esc_html__( 'نوار زمان', 'tekto-core' ) );
		$this->kit_slider( 'st_tbar', esc_html__( 'ضخامت (۰ = بدون نوار)', 'tekto-core' ), $ts, '--tk-pc-tbar: {{SIZE}}{{UNIT}};', 0, 8 );
		$this->add_control( 'st_tbar_pos', [
			'label'        => esc_html__( 'جای نوار', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'bottom',
			'options'      => [ 'bottom' => esc_html__( 'پایین', 'tekto-core' ), 'top' => esc_html__( 'بالا', 'tekto-core' ) ],
			'prefix_class' => 'tk-pc-tbar-',
		] );
		$this->kit_color( 'st_tbar_c', esc_html__( 'رنگ (خالی = رنگ اصلی پیام)', 'tekto-core' ), $ts, '--tk-pc-tbar-c' );
		$this->kit_color( 'st_tbar_track', esc_html__( 'رنگ زمینهٔ نوار', 'tekto-core' ), $ts, '--tk-pc-tbar-track' );

		$this->kit_heading( 'st_tclose_h', esc_html__( 'دکمهٔ بستن', 'tekto-core' ) );
		$this->kit_slider( 'st_tclose', esc_html__( 'اندازه', 'tekto-core' ), $ts, '--tk-pc-tclose: {{SIZE}}{{UNIT}};', 8, 40, [ 'px' ], [ 'condition' => [ 'toast_close' => 'yes' ] ] );
		$this->kit_color( 'st_tclose_c', esc_html__( 'رنگ', 'tekto-core' ), $ts . ' .tk-pc__toast-close', 'color', [ 'condition' => [ 'toast_close' => 'yes' ] ] );
		$this->kit_color( 'st_tclose_hc', esc_html__( 'رنگ هاور', 'tekto-core' ), $ts . ' .tk-pc__toast-close:hover', 'color', [ 'condition' => [ 'toast_close' => 'yes' ] ] );
		$this->add_control( 'st_tclose_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'برای نمایش دکمه، «دکمهٔ بستن» را در تب محتوا › پیام‌ها روشن کنید.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor', 'condition' => [ 'toast_close!' => 'yes' ] ] );

		$this->kit_heading( 'st_tanim_h', esc_html__( 'انیمیشن', 'tekto-core' ) );
		$this->add_control( 'st_tanim', [
			'label'        => esc_html__( 'ورود', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'slide',
			'options'      => [ 'slide' => esc_html__( 'لغزش با جهش (طرح)', 'tekto-core' ), 'fade' => esc_html__( 'محو', 'tekto-core' ), 'scale' => esc_html__( 'بزرگ شدن', 'tekto-core' ), 'none' => esc_html__( 'بدون انیمیشن', 'tekto-core' ) ],
			'prefix_class' => 'tk-pc-tanim-',
		] );
		$this->add_control( 'st_tdur', [
			'label'     => esc_html__( 'مدت (میلی‌ثانیه)', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 0,
			'max'       => 2000,
			'step'      => 50,
			'condition' => [ 'st_tanim!' => 'none' ],
			'selectors' => [ $ts => '--tk-pc-tdur: {{VALUE}}ms;' ],
		] );
		$this->end_controls_section();
	}

	private function icon( array $s, string $id, string $design ): string {
		return Icons::inner( Icons::type( $s[ $id . '_type' ] ?? Icons::DESIGN ), is_array( $s[ $id ] ?? null ) ? $s[ $id ] : [], $design );
	}

	protected function render(): void {
		try {
			$this->render_cart();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product cart: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش افزودن به سبد؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	private function render_cart(): void {
		$s       = $this->get_settings_for_display();
		$edit    = $this->is_edit_mode();
		$manual  = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
		$product = Product_Resolver::resolve( $manual );
		$type    = $product ? (string) $product->get_type() : '';

		// گروهی و انواع ناشناخته: فرم خود ووکامرس (تا صفحه هرگز بی‌دکمه نماند)
		if ( $product && ! in_array( $type, [ 'simple', 'variable', 'external' ], true ) ) {
			if ( $edit ) {
				$this->editor_notice( __( 'این نوع محصول با فرم خود ووکامرس نمایش داده می‌شود.', 'tekto-core' ) );
			}
			if ( function_exists( 'woocommerce_template_single_add_to_cart' ) ) {
				woocommerce_template_single_add_to_cart();
			}
			return;
		}
		if ( ! $product && ! $edit ) {
			return;
		}
		if ( ! $product ) {
			$this->editor_notice( __( 'محصولی پیدا نشد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
		}

		$id      = $product ? (int) $product->get_id() : 0;
		$data    = $product ? Product_State::data( $product ) : null;
		$base    = $data ? $data['base'] : [ 'min' => 1, 'in_stock' => true, 'purchasable' => true ];
		$persian = 'yes' === ( $s['persian_digits'] ?? 'yes' );
		$state   = $edit ? (string) ( $s['editor_state'] ?? 'button' ) : '';
		$lines   = $product && ! $edit ? Cart_Lines::for_product( $id ) : [];

		// قیمت: همان ویجت قیمت (با گونه زنده عوض می‌شود)
		$price_html = '';
		if ( 'yes' === ( $s['show_price'] ?? 'yes' ) ) {
			$pc    = Price_Config::from_settings( array_merge( $s, [ 'product_source' => 'auto', 'live_variation' => 'yes', 'stock_mode' => 'show', 'empty_text' => '', 'free_text' => '' ] ) );
			$price = $product ? Price_Calculator::calculate( $product, $pc->variable_mode ) : null;
			if ( ( ! $price || ! $price->has_price() ) && $edit ) {
				$price = Price_Data::sample();
			}
			$price_html = ( new Price_Renderer( $pc ) )->render( $price, $product ? $id : 0 );
		}

		// تعداد اولیه: سطر همان کالا/گونهٔ پیش‌فرض در سبد
		$min   = max( 1, (int) ( $base['min'] ?? 1 ) );
		$qty   = 0;
		$avail = (bool) ( $base['in_stock'] ?? true ) && (bool) ( $base['purchasable'] ?? true );
		if ( 'simple' === $type ) {
			foreach ( $lines as $l ) {
				$qty = $l['qty'];
			}
		} elseif ( 'variable' === $type && $data ) {
			$avail = (bool) array_filter( $data['variations'], static function ( $v ) {
				return $v['in_stock'] && false !== $v['purchasable'];
			} );
		}
		if ( 'external' === $type ) {
			$avail = true;
		}
		$preview = 0 === strpos( $state, 'toast' ) ? ( 'toast' === $state ? 'added' : substr( $state, 6 ) ) : '';
		if ( 'qty' === $state || 'added' === $preview || 'updated' === $preview ) {
			$qty = max( 3, $min );
		}
		if ( 'off' === $state ) {
			$avail = false;
		}

		$labels = [
			'plus'  => __( 'افزایش تعداد', 'tekto-core' ),
			'minus' => __( 'کاهش تعداد', 'tekto-core' ),
			'trash' => __( 'حذف از سبد خرید', 'tekto-core' ),
			'qty'   => __( 'تعداد در سبد خرید', 'tekto-core' ),
		];
		$ends   = Cart_Lines::endpoints();
		$link   = (string) ( $s['toast_link'] ?? '' );
		$toasts = [
			'added'   => Renderer::toast( (string) ( $s['toast_text'] ?? '' ) ?: __( 'کالا به {cart} شما اضافه شد !', 'tekto-core' ), $link, $ends['cart'] ),
			'updated' => Renderer::toast( (string) ( $s['toast_update_text'] ?? '' ) ?: __( '{cart} به‌روزرسانی شد', 'tekto-core' ), $link, $ends['cart'] ),
			'removed' => Renderer::toast( (string) ( $s['toast_remove_text'] ?? '' ) ?: __( 'کالا از {cart} شما حذف شد', 'tekto-core' ), $link, $ends['cart'] ),
		];
		$text   = trim( (string) ( $s['btn_text'] ?? '' ) );
		if ( '' === $text ) {
			$text = $product ? (string) $product->single_add_to_cart_text() : __( 'اضافه به سبد', 'tekto-core' );
		}
		if ( 'external' === $type && '' === trim( (string) ( $s['btn_text'] ?? '' ) ) ) {
			$text = (string) $product->single_add_to_cart_text();
		}

		$cfg = [
			'product'  => $id,
			'type'     => $type ?: 'simple',
			'lines'    => $lines,
			'min'      => $min,
			'max'      => isset( $base['max'] ) ? $base['max'] : null,
			'persian'  => $persian,
			'trash'    => 'minus' !== ( $s['trash_mode'] ?? 'trash' ),
			'after'    => in_array( $s['after_add'] ?? '', [ 'cart', 'checkout' ], true ) ? $s['after_add'] : 'stay',
			'toast'    => 'yes' === ( $s['toast'] ?? 'yes' ),
			'toastUpd' => 'yes' === ( $s['toast_update'] ?? 'yes' ),
			'toastRem' => 'yes' === ( $s['toast_remove'] ?? 'yes' ),
			'time'     => max( 1, min( 20, (float) ( $s['toast_time'] ?? 4 ) ) ),
			'select'   => (string) ( $s['select_text'] ?? '' ) ?: __( 'لطفاً {attrs} را انتخاب کنید.', 'tekto-core' ),
			'offText'  => (string) ( $s['off_text'] ?? '' ),
			'error'    => __( 'افزودن به سبد انجام نشد؛ دوباره تلاش کنید.', 'tekto-core' ),
			'editor'   => $edit,
			'escape'   => 'yes' === ( $s['bar_escape'] ?? 'yes' ),
			'inCart'   => in_array( $s['in_cart'] ?? '', [ 'add', 'hide' ], true ) ? $s['in_cart'] : 'view',
			'reset'    => 'keep' !== ( $s['qty_after'] ?? 'reset' ),
			'note'     => 'add' === ( $s['in_cart'] ?? '' ) && 'yes' === ( $s['note'] ?? 'yes' ) ? ( (string) ( $s['note_text'] ?? '' ) ?: __( '{n} عدد از این کالا در {cart} شماست', 'tekto-core' ) ) : '',
			'cartText' => (string) ( $s['toast_link'] ?? '' ) ?: __( 'سبد خرید', 'tekto-core' ),
			'added'    => (string) ( $s['added_text'] ?? '' ),
			'maxText'  => (string) ( $s['max_text'] ?? '' ),
			'offline'  => __( 'اتصال اینترنت برقرار نیست؛ دوباره تلاش کنید.', 'tekto-core' ),
			'timeout'  => __( 'پاسخی از سرور نرسید؛ دوباره تلاش کنید.', 'tekto-core' ),
		] + $ends;

		$icons = [
			'add'   => Icons::wrap( $this->icon( $s, 'btn_icon', 'store' ), 'tk-pc__icon' ),
			'plus'  => Icons::wrap( $this->icon( $s, 'plus_icon', 'plus' ), 'tk-pc__icon' ),
			'minus' => Icons::wrap( $this->icon( $s, 'minus_icon', 'minus' ), 'tk-pc__icon' ),
			'trash' => Icons::wrap( $this->icon( $s, 'trash_icon', 'trash' ), 'tk-pc__icon' ),
			'toast' => Icons::wrap( $this->icon( $s, 'toast_icon', 'store' ), 'tk-pc__icon' ),
			'toast_updated' => Icons::wrap( $this->icon( $s, 'toast_update_icon', 'refresh' ), 'tk-pc__icon' ),
			'toast_removed' => Icons::wrap( $this->icon( $s, 'toast_remove_icon', 'trash' ), 'tk-pc__icon' ),
			'error' => Icons::wrap( $this->icon( $s, 'toast_error_icon', 'info' ), 'tk-pc__icon' ),
			'done'  => Icons::wrap( Icons::design( 'check' ), 'tk-pc__icon' ),
		];

		$classes = [];
		if ( '' !== $preview ) {
			$classes[] = 'is-editor-toast';
		}
		if ( $edit ) {
			$classes[] = 'is-editor';
		}

		echo Renderer::render( [ // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
			'cfg'      => $cfg,
			'price'    => $price_html,
			'action'   => $product ? (string) $product->get_permalink() : '',
			'id'       => $id,
			'text'     => $text,
			'disabled' => ! $avail,
			'off_text' => (string) ( $s['off_text'] ?? '' ),
			'in_text'  => 'view' === ( $s['in_cart'] ?? 'view' ) ? (string) ( $s['in_text'] ?? '' ) : '',
			'input'    => 'yes' === ( $s['qty_input'] ?? 'yes' ),
			'qty'      => $qty,
			'min'      => $min,
			'icons'    => $icons,
			'labels'   => $labels,
			'toast'    => $toasts['added'],
			'toasts'   => $toasts,
			'close'    => 'yes' === ( $s['toast_close'] ?? '' ) ? __( 'بستن پیام', 'tekto-core' ) : '',
			'preview'  => $preview,
			'preview_error' => __( 'این کالا دیگر موجود نیست.', 'tekto-core' ),
			'href'     => 'external' === $type ? (string) $product->get_product_url() : '',
			'classes'  => $classes,
		] );

		if ( ! $edit && $cfg['escape'] ) {
			echo self::escape_script(); // phpcs:ignore WordPress.Security.EscapeOutput -- static script.
		}

		if ( $product && Product_State::is_page_product( $id, $edit ) ) {
			echo Product_State::script( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with hex-escaped tags.
		}
	}

	/**
	 * ستون والد پنهان + نوار چسبیده: همان لحظهٔ رسیدن مارکاپ (نه پس از بار
	 * شدن اسکریپت‌های فوتر) المان ویجت به ظرفی در body می‌رود؛ product-cart.js
	 * همین را ادامه می‌دهد (برگشت با تغییر اندازه). چسبیده بودن از کلاس‌های
	 * prefix خوانده می‌شود تا به بار شدن CSS وابسته نباشد. ویژگی‌ها: از
	 * تأخیر/تجمیع افزونه‌های بهینه‌سازی (WP Rocket، LiteSpeed، Cloudflare) مستثنا.
	 */
	public static function escape_script(): string {
		// بدون «&»: محتوای محصول از the_content می‌گذرد و wptexturize آن را به &#038; تبدیل می‌کند
		$js = '(function(s){var w=s.parentNode?s.parentNode.closest(".elementor-widget-tekto-product-cart"):null;'
			. 'if(!w||w.tektoAnchor||!w.parentElement)return;var c=" "+w.className+" ",W=window.innerWidth,'
			. 'v=function(d){var m=c.match(new RegExp(" tk-pc-bar"+(d?"-"+d:"")+"-(fixed|inline) "));return m?m[1]:""},'
			. 'f=(W<=767?v("mobile"):"")||(W<=1024?v("tablet"):"")||v("");'
			. 'if(f!=="fixed"||getComputedStyle(w).display==="none")return;'
			. 'var h=false;for(var n=w.parentElement;n;n=n.parentElement){if(n===document.body)break;if(getComputedStyle(n).display==="none"){h=true;break}}'
			. 'if(!h)return;var d=w.parentElement.closest("[data-elementor-id]"),a=document.createComment("tekto-product-cart"),p=document.createElement("div");'
			. 'p.className=(d?d.className:"elementor")+" tk-pc-portal";p.setAttribute("dir",getComputedStyle(w).direction||"rtl");'
			. 'w.parentNode.insertBefore(a,w);p.appendChild(w);document.body.appendChild(p);w.tektoAnchor=a;w.tektoPortal=p;s.parentNode.removeChild(s)'
			. '})(document.currentScript)';

		return '<script data-no-optimize="1" data-no-defer="1" data-cfasync="false" nowprocket>' . $js . '</script>';
	}
}
