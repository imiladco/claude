<?php
namespace Tekto_Core\Widgets\Checkout;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Checkout\Address_Book;
use Tekto_Core\Checkout\Config;
use Tekto_Core\Checkout\View;
use Tekto_Core\Products\Cart_Lines;
use Tekto_Core\Products\Wishlist;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Number_Formatter;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Order_Result\Order_Result;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «صفحهٔ پرداخت» (یکجا): تحویل‌گیرنده با دفترچهٔ آدرس، کالاها با
 * تغییر تعداد، روش‌های ارسال (زمان تحویل و برچسب از تنظیمات ووکامرس)،
 * کد تخفیف، جمع‌ها، روش‌های پرداخت و ثبت سفارش؛ در موبایل بخش‌های جدا،
 * نوار پایین و کشوی جزییات.
 *
 * ثبت سفارش همان فرایند کلاسیک ووکامرس است (Checkout\Flow).
 */
class Checkout extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-checkout';
	}

	public function get_title(): string {
		return esc_html__( 'صفحهٔ پرداخت', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-checkout';
	}

	public function get_keywords(): array {
		return [ 'checkout', 'payment', 'shipping', 'woocommerce', 'پرداخت', 'تسویه', 'ارسال', 'سفارش', 'آدرس', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-checkout' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-cart-store', 'tekto-checkout' ];
	}

	private function icon_control( string $id, string $label, string $design_label, array $condition = [], bool $none = true, string $note = '' ): void {
		$options = [ Icons::DESIGN => $design_label, Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ) ] + ( $none ? [ Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ] : [] );
		$this->add_control( $id . '_type', [ 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => $options, 'condition' => $condition ] + ( '' !== $note ? [ 'description' => $note ] : [] ) );
		$this->add_control( $id, [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => $condition + [ $id . '_type' => Icons::CUSTOM ] ] );
	}

	private function icon( array $s, string $id, string $design ): string {
		return Icons::inner( Icons::type( $s[ $id . '_type' ] ?? Icons::DESIGN ), is_array( $s[ $id ] ?? null ) ? $s[ $id ] : [], $design );
	}

	/** کلید فیلد ← برچسب کنترل */
	private static function field_options(): array {
		return [
			'first_name' => esc_html__( 'نام', 'tekto-core' ),
			'last_name'  => esc_html__( 'نام خانوادگی', 'tekto-core' ),
			'phone'      => esc_html__( 'شماره تماس', 'tekto-core' ),
			'email'      => esc_html__( 'ایمیل', 'tekto-core' ),
			'state'      => esc_html__( 'استان', 'tekto-core' ),
			'city'       => esc_html__( 'شهرستان / شهر', 'tekto-core' ),
			'address'    => esc_html__( 'نشانی دقیق', 'tekto-core' ),
			'unit'       => esc_html__( 'پلاک / واحد', 'tekto-core' ),
			'postcode'   => esc_html__( 'کد پستی', 'tekto-core' ),
			'title'      => esc_html__( 'نام آدرس (دفترچهٔ آدرس)', 'tekto-core' ),
			'company'    => esc_html__( 'نام شرکت', 'tekto-core' ),
			'notes'      => esc_html__( 'توضیحات سفارش', 'tekto-core' ),
			'heading'    => esc_html__( '— عنوان میان فیلدها —', 'tekto-core' ),
		];
	}

	protected function register_controls(): void {
		$text = static function ( string $label, string $default, array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ];
		};
		$sw = static function ( string $label, string $default = 'yes', array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::SWITCHER, 'default' => $default ];
		};
		$resp_sw = function ( string $id, string $label, string $desk, string $mob, string $prefix ) {
			$this->add_responsive_control( $id, [
				'label'          => $label,
				'type'           => Controls_Manager::SELECT,
				'default'        => $desk,
				'tablet_default' => $desk,
				'mobile_default' => $mob,
				'options'        => [ 'yes' => esc_html__( 'بله', 'tekto-core' ), 'no' => esc_html__( 'خیر', 'tekto-core' ) ],
				'prefix_class'   => $prefix . '%s-',
			] );
		};

		/* ---------- کلی ---------- */
		$this->start_controls_section( 'section_checkout', [ 'label' => esc_html__( 'صفحهٔ پرداخت', 'tekto-core' ) ] );
		$this->add_control( 'editor_state', [ 'label' => esc_html__( 'نمایش در ویرایشگر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'form', 'options' => [ 'form' => esc_html__( 'فرم (نمونه)', 'tekto-core' ), 'filled' => esc_html__( 'فرم پرشده', 'tekto-core' ), 'errors' => esc_html__( 'خطای فیلدها', 'tekto-core' ), 'book' => esc_html__( 'دفترچهٔ آدرس', 'tekto-core' ), 'coupon' => esc_html__( 'کد تخفیف اعمال‌شده', 'tekto-core' ), 'sheet' => esc_html__( 'کشوی جزییات (موبایل)', 'tekto-core' ) ], 'description' => esc_html__( 'فقط برای استایل‌دادن؛ در سایت سبد و اطلاعات واقعی بازدیدکننده.', 'tekto-core' ) ] );
		$this->add_control( 'title_tag', [ 'label' => esc_html__( 'تگ عنوان‌ها', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => [ 'h1' => 'h1', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4', 'div' => 'div' ] ] );
		$this->add_control( 'show_head', $sw( esc_html__( 'سرتیتر «ارسال و پرداخت»', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$h = [ 'show_head' => 'yes' ];
		$this->add_control( 'head_text', $text( esc_html__( 'متن سرتیتر', 'tekto-core' ), esc_html__( 'ارسال و پرداخت', 'tekto-core' ), [ 'condition' => $h ] ) );
		$this->icon_control( 'back_icon', esc_html__( 'آیکون بازگشت', 'tekto-core' ), esc_html__( 'فلش (طرح)', 'tekto-core' ), $h );
		$this->add_control( 'back_url', [ 'label' => esc_html__( 'لینک بازگشت', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'description' => esc_html__( 'خالی = سبد خرید', 'tekto-core' ), 'condition' => $h ] );
		$this->icon_control( 'chevron_icon', esc_html__( 'آیکون فلش', 'tekto-core' ), esc_html__( 'فلش رو به پایین (طرح)', 'tekto-core' ), [], false, esc_html__( 'لیست‌های کشویی، بخش‌های تاشوی موبایل و نوار پایین. آیکون دلخواه رو به پایین باشد؛ در حالت باز خودش می‌چرخد.', 'tekto-core' ) );
		$this->end_controls_section();

		/* ---------- تحویل گیرنده ---------- */
		$this->start_controls_section( 'section_fields', [ 'label' => esc_html__( 'تحویل گیرنده و فیلدها', 'tekto-core' ) ] );
		$this->add_control( 'receiver_title', $text( esc_html__( 'عنوان کارت', 'tekto-core' ), esc_html__( 'تحویل گیرنده', 'tekto-core' ) ) );
		$r = new Repeater();
		$r->add_control( 'field', [ 'label' => esc_html__( 'فیلد', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'first_name', 'options' => self::field_options() ] );
		$r->add_control( 'heading', [ 'label' => esc_html__( 'متن عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'condition' => [ 'field' => 'heading' ] ] );
		$r->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'description' => esc_html__( 'خالی = برچسب ووکامرس', 'tekto-core' ), 'condition' => [ 'field!' => 'heading' ] ] );
		$r->add_control( 'placeholder', [ 'label' => esc_html__( 'متن راهنمای لیست کشویی', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'condition' => [ 'field' => [ 'state', 'city' ] ] ] );
		$r->add_control( 'required', [ 'label' => esc_html__( 'الزامی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'field!' => 'heading' ] ] );
		$r->add_responsive_control( 'width', [
			'label'          => esc_html__( 'عرض', 'tekto-core' ),
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ '%' ],
			'range'          => [ '%' => [ 'min' => 20, 'max' => 100 ] ],
			'default'        => [ 'unit' => '%', 'size' => 50 ],
			'mobile_default' => [ 'unit' => '%', 'size' => 100 ],
			'selectors'      => [ '{{WRAPPER}} .tk-co__fields > {{CURRENT_ITEM}}' => '--tk-co-w: {{SIZE}};' ],
		] );
		$this->add_control( 'fields', [
			'label'       => esc_html__( 'فیلدها (ترتیب با کشیدن)', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'default'     => Config::default_fields(),
			'title_field' => '{{{ "heading" === field ? "— " + heading + " —" : ( label || field ) }}}',
			'separator'   => 'before',
		] );
		$this->add_control( 'fields_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'فیلدهای حذف‌شده از فهرست در ووکامرس هم الزامی نیستند. کشور اگر فقط یک کشور مجاز باشد پنهان است. فیلدهای افزونه‌های دیگر بعد از این فیلدها نمایش داده می‌شوند.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$this->add_control( 'phone_mode', [ 'label' => esc_html__( 'شماره تماس', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'mobile', 'options' => [ 'mobile' => esc_html__( 'موبایل ایران (۰۹…؛ ۹۸+ هم پذیرفته)', 'tekto-core' ), 'any' => esc_html__( 'هر شماره (قاعدهٔ ووکامرس)', 'tekto-core' ) ], 'separator' => 'before' ] );
		$this->add_control( 'postcode_mode', [ 'label' => esc_html__( 'کد پستی', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'ten', 'options' => [ 'ten' => esc_html__( '۱۰ رقمی ایران', 'tekto-core' ), 'any' => esc_html__( 'قاعدهٔ ووکامرس', 'tekto-core' ) ] ] );
		$this->add_control( 'city_mode', [ 'label' => esc_html__( 'شهرستان', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار: لیست ووکامرس فارسی (اگر فعال است)، وگرنه متنی', 'tekto-core' ), 'text' => esc_html__( 'همیشه فیلد متنی', 'tekto-core' ) ], 'description' => esc_html__( 'با افزونهٔ ووکامرس فارسی (شهرهای ایران)، شهرها با انتخاب استان بار می‌شوند.', 'tekto-core' ) ] );
		$this->add_control( 'optional_text', $text( esc_html__( 'نشان فیلد اختیاری', 'tekto-core' ), esc_html__( '( اختیاری )', 'tekto-core' ) ) );
		$this->add_control( 'err_required', $text( esc_html__( 'خطای فیلد خالی', 'tekto-core' ), esc_html__( '{label} را وارد کنید.', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'err_phone', $text( esc_html__( 'خطای موبایل', 'tekto-core' ), esc_html__( 'شمارهٔ موبایل را درست وارد کنید؛ مثل ۰۹۱۲۳۴۵۶۷۸۹', 'tekto-core' ), [ 'condition' => [ 'phone_mode' => 'mobile' ] ] ) );
		$this->add_control( 'err_postcode', $text( esc_html__( 'خطای کد پستی', 'tekto-core' ), esc_html__( 'کد پستی باید ۱۰ رقم باشد.', 'tekto-core' ), [ 'condition' => [ 'postcode_mode' => 'ten' ] ] ) );
		$this->end_controls_section();

		/* ---------- دفترچهٔ آدرس ---------- */
		$this->start_controls_section( 'section_book', [ 'label' => esc_html__( 'دفترچهٔ آدرس', 'tekto-core' ) ] );
		$this->add_control( 'book', $sw( esc_html__( 'دفترچهٔ آدرس مشتری', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'مشتری واردشده: آدرس هر سفارش با «نام آدرس» ذخیره می‌شود و دفعهٔ بعد با یک لمس انتخاب می‌شود.', 'tekto-core' ) ] ) );
		$b = [ 'book' => 'yes' ];
		$this->add_control( 'book_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'آدرس‌های من', 'tekto-core' ), [ 'condition' => $b ] ) );
		$this->add_control( 'book_new', $text( esc_html__( 'گزینهٔ آدرس جدید', 'tekto-core' ), esc_html__( 'آدرس جدید', 'tekto-core' ), [ 'condition' => $b ] ) );
		$this->add_control( 'book_confirm', $text( esc_html__( 'پرسش حذف', 'tekto-core' ), esc_html__( 'این آدرس حذف شود؟', 'tekto-core' ), [ 'condition' => $b ] ) );
		$this->end_controls_section();

		/* ---------- کالاها ---------- */
		$this->start_controls_section( 'section_items', [ 'label' => esc_html__( 'سبد خرید / خلاصه سفارش', 'tekto-core' ) ] );
		$this->add_control( 'items_title', $text( esc_html__( 'عنوان (دسکتاپ و تبلت)', 'tekto-core' ), esc_html__( 'سبد خرید شما', 'tekto-core' ) ) );
		$this->add_control( 'items_title_mobile', $text( esc_html__( 'عنوان (موبایل)', 'tekto-core' ), esc_html__( 'خلاصه سفارش', 'tekto-core' ) ) );
		$this->icon_control( 'items_icon', esc_html__( 'آیکون عنوان', 'tekto-core' ), esc_html__( 'فروشگاه (طرح)', 'tekto-core' ) );
		$resp_sw( 'items_edit', esc_html__( 'تغییر تعداد و حذف', 'tekto-core' ), 'yes', 'no', 'tk-co-edit' );
		$this->add_control( 'qty_static', $text( esc_html__( 'متن تعداد (بدون تغییر)', 'tekto-core' ), esc_html__( '{n} عدد', 'tekto-core' ), [ 'description' => esc_html__( 'وقتی تغییر تعداد خاموش است؛ برای تعداد ۱ نمایش داده نمی‌شود.', 'tekto-core' ) ] ) );
		$this->add_control( 'show_image', $sw( esc_html__( 'تصویر', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$this->add_control( 'image_size', [ 'label' => esc_html__( 'اندازهٔ فایل تصویر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'woocommerce_thumbnail', 'options' => [ 'woocommerce_gallery_thumbnail' => esc_html__( 'کوچک', 'tekto-core' ), 'woocommerce_thumbnail' => esc_html__( 'متوسط', 'tekto-core' ), 'woocommerce_single' => esc_html__( 'بزرگ', 'tekto-core' ) ], 'condition' => [ 'show_image' => 'yes' ] ] );
		$this->add_control( 'show_link', $sw( esc_html__( 'لینک به صفحهٔ محصول', 'tekto-core' ) ) );
		$this->add_control( 'show_variation', $sw( esc_html__( 'گونه (رنگ : قرمز)', 'tekto-core' ) ) );
		$this->add_control( 'show_badge', $sw( esc_html__( 'بج درصد تخفیف', 'tekto-core' ) ) );
		$this->add_control( 'badge_format', $text( esc_html__( 'قالب بج', 'tekto-core' ), '%{percent}', [ 'condition' => [ 'show_badge' => 'yes' ] ] ) );
		$this->add_control( 'show_old', $sw( esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ) ) );
		$this->add_control( 'price_mode', [ 'label' => esc_html__( 'قیمت هر ردیف', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'line', 'options' => [ 'line' => esc_html__( 'قیمت × تعداد', 'tekto-core' ), 'unit' => esc_html__( 'قیمت یک عدد', 'tekto-core' ) ] ] );
		$this->add_control( 'items_open', $sw( esc_html__( 'موبایل: باز در ابتدا', 'tekto-core' ), 'yes', [ 'separator' => 'before', 'description' => esc_html__( 'در موبایل با فلش کنار عنوان باز و بسته می‌شود.', 'tekto-core' ) ] ) );
		$this->add_control( 'show_corner', $sw( esc_html__( 'دکمهٔ گوشه (علاقه‌مندی‌ها)', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$c = [ 'show_corner' => 'yes' ];
		$this->icon_control( 'corner_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'فهرست علاقه‌مندی (طرح)', 'tekto-core' ), $c );
		$this->add_control( 'corner_url', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'description' => esc_html__( 'خالی = علاقه‌مندی‌های صفحهٔ سبد (#wishlist)', 'tekto-core' ), 'condition' => $c ] );
		$this->add_control( 'corner_label', $text( esc_html__( 'برچسب (صفحه‌خوان)', 'tekto-core' ), esc_html__( 'علاقه‌مندی‌ها', 'tekto-core' ), [ 'condition' => $c ] ) );
		$this->end_controls_section();

		/* ---------- ارسال ---------- */
		$this->start_controls_section( 'section_ship', [ 'label' => esc_html__( 'روش‌های ارسال', 'tekto-core' ) ] );
		$this->add_control( 'ship_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'روش های ارسال', 'tekto-core' ) ) );
		$this->add_control( 'ship_cost', $sw( esc_html__( 'هزینهٔ هر روش', 'tekto-core' ), '', [ 'description' => esc_html__( 'طرح: بدون هزینه (هزینه در ردیف «هزینهٔ ارسال» جمع‌ها).', 'tekto-core' ) ] ) );
		$this->add_control( 'free_text', $text( esc_html__( 'برچسب رایگان', 'tekto-core' ), esc_html__( 'رایگان', 'tekto-core' ) ) );
		$this->add_control( 'ship_address', $text( esc_html__( 'پیش از ورود نشانی', 'tekto-core' ), esc_html__( 'برای دیدن روش‌های ارسال، استان و شهر را وارد کنید.', 'tekto-core' ), [ 'description' => esc_html__( 'وقتی در ووکامرس «پنهان کردن هزینهٔ ارسال تا ورود نشانی» روشن است.', 'tekto-core' ) ] ) );
		$this->add_control( 'ship_none', $text( esc_html__( 'بدون روش ارسال', 'tekto-core' ), esc_html__( 'برای این آدرس روش ارسالی نیست؛ استان و شهر را بررسی کنید.', 'tekto-core' ) ) );
		$this->add_control( 'ship_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( '«زمان تحویل» و «برچسب» هر روش در ووکامرس › تنظیمات › حمل‌ونقل › ویرایش روش.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$this->end_controls_section();

		/* ---------- کد تخفیف ---------- */
		$this->start_controls_section( 'section_coupon', [ 'label' => esc_html__( 'کد تخفیف', 'tekto-core' ) ] );
		$this->add_control( 'coupon', $sw( esc_html__( 'نمایش', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'فقط اگر کد تخفیف در ووکامرس فعال باشد.', 'tekto-core' ) ] ) );
		$k = [ 'coupon' => 'yes' ];
		$this->add_control( 'coupon_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'کد تخفیف', 'tekto-core' ), [ 'condition' => $k ] ) );
		$this->add_control( 'coupon_ph', $text( esc_html__( 'متن داخل کادر', 'tekto-core' ), esc_html__( 'کد تخفیف دارید ؟', 'tekto-core' ), [ 'condition' => $k ] ) );
		$this->add_control( 'coupon_btn', $text( esc_html__( 'دکمه', 'tekto-core' ), esc_html__( 'افزودن', 'tekto-core' ), [ 'condition' => $k ] ) );
		$this->add_control( 'coupon_open', $sw( esc_html__( 'موبایل: باز در ابتدا', 'tekto-core' ), 'yes', [ 'condition' => $k ] ) );
		$this->add_control( 'coupon_empty', $text( esc_html__( 'خطای کادر خالی', 'tekto-core' ), esc_html__( 'کد تخفیف را وارد کنید.', 'tekto-core' ), [ 'condition' => $k ] ) );
		$this->end_controls_section();

		/* ---------- جمع‌ها ---------- */
		$this->start_controls_section( 'section_totals', [ 'label' => esc_html__( 'جمع‌ها', 'tekto-core' ) ] );
		$this->add_control( 'row_items', $text( esc_html__( 'مجموع قیمت کالاها', 'tekto-core' ), esc_html__( 'مجموع قیمت کالا ها ({n})', 'tekto-core' ), [ 'description' => esc_html__( 'قیمت پیش از تخفیف؛ {n} = تعداد', 'tekto-core' ) ] ) );
		$this->add_control( 'savings', $sw( esc_html__( 'ردیف سود خرید', 'tekto-core' ) ) );
		$this->add_control( 'row_savings', $text( esc_html__( 'متن آن', 'tekto-core' ), esc_html__( 'سود شما از خرید', 'tekto-core' ), [ 'condition' => [ 'savings' => 'yes' ] ] ) );
		$this->icon_control( 'savings_icon', esc_html__( 'آیکون سود', 'tekto-core' ), esc_html__( 'سکه (طرح)', 'tekto-core' ), [ 'savings' => 'yes' ] );
		$this->add_control( 'row_shipping_on', $sw( esc_html__( 'ردیف هزینهٔ ارسال', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$this->add_control( 'row_shipping', $text( esc_html__( 'متن آن', 'tekto-core' ), esc_html__( 'هزینهٔ ارسال', 'tekto-core' ), [ 'condition' => [ 'row_shipping_on' => 'yes' ] ] ) );
		$this->add_control( 'row_coupon_on', $sw( esc_html__( 'ردیف هر کد تخفیف', 'tekto-core' ) ) );
		$this->add_control( 'row_coupon', $text( esc_html__( 'متن آن', 'tekto-core' ), esc_html__( 'کد تخفیف {code}', 'tekto-core' ), [ 'condition' => [ 'row_coupon_on' => 'yes' ] ] ) );
		$this->add_control( 'row_total', $text( esc_html__( 'مجموع', 'tekto-core' ), esc_html__( 'مجموع سبد خرید', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'row_total_side', $sw( esc_html__( 'ردیف مجموع در فهرست جمع‌ها', 'tekto-core' ), 'yes', [ 'prefix_class' => 'tk-co-sidetotal-', 'description' => esc_html__( 'مجموع کنار دکمهٔ ثبت همیشه نمایش داده می‌شود.', 'tekto-core' ) ] ) );
		$this->end_controls_section();

		/* ---------- پرداخت ---------- */
		$this->start_controls_section( 'section_pay', [ 'label' => esc_html__( 'روش‌های پرداخت و ثبت', 'tekto-core' ) ] );
		$this->add_control( 'pay_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'روش های پرداخت', 'tekto-core' ) ) );
		$resp_sw( 'pay_title_show', esc_html__( 'نمایش عنوان', 'tekto-core' ), 'no', 'yes', 'tk-co-paytitle' );
		$this->add_control( 'pay_desc', $sw( esc_html__( 'توضیح درگاه', 'tekto-core' ) ) );
		$this->add_control( 'pay_icons', $sw( esc_html__( 'آیکون درگاه (از افزونهٔ درگاه)', 'tekto-core' ) ) );
		$this->icon_control( 'pay_icon', esc_html__( 'آیکون درگاه‌های بدون لوگو', 'tekto-core' ), esc_html__( 'کارت بانکی (طرح)', 'tekto-core' ) );
		$g = new Repeater();
		$g->add_control( 'gateway', [ 'label' => esc_html__( 'شناسهٔ درگاه', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'description' => esc_html__( 'مثل bacs یا cod؛ در ووکامرس › تنظیمات › پرداخت‌ها.', 'tekto-core' ) ] );
		$g->add_control( 'image', [ 'label' => esc_html__( 'لوگو', 'tekto-core' ), 'type' => Controls_Manager::MEDIA ] );
		$this->add_control( 'pay_logos', [ 'label' => esc_html__( 'لوگوی دلخواه درگاه‌ها', 'tekto-core' ), 'type' => Controls_Manager::REPEATER, 'fields' => $g->get_controls(), 'default' => [], 'title_field' => '{{{ gateway }}}' ] );
		$this->add_control( 'pay_none', $text( esc_html__( 'بدون درگاه', 'tekto-core' ), esc_html__( 'روش پرداختی در دسترس نیست؛ با فروشگاه تماس بگیرید.', 'tekto-core' ) ) );
		$this->add_control( 'submit_text', $text( esc_html__( 'دکمهٔ ثبت', 'tekto-core' ), esc_html__( 'پرداخت و تکمیل سفارش', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'privacy', $sw( esc_html__( 'متن حریم خصوصی ووکامرس', 'tekto-core' ), '' ) );
		$this->add_control( 'terms_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'چک‌باکس شرایط و قوانین (اگر در سفارشی‌سازی › ووکامرس › پرداخت صفحه‌اش تعیین شده باشد) همیشه بالای دکمه نمایش داده می‌شود؛ متن حریم خصوصی هم از همان‌جا خوانده می‌شود.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$this->end_controls_section();

		/* ---------- موبایل ---------- */
		$this->start_controls_section( 'section_mobile', [ 'label' => esc_html__( 'نوار پایین موبایل', 'tekto-core' ) ] );
		$this->add_control( 'bar', $sw( esc_html__( 'نوار ثبت سفارش در موبایل', 'tekto-core' ) ) );
		$m = [ 'bar' => 'yes' ];
		$this->add_control( 'bar_submit', $text( esc_html__( 'دکمهٔ نوار', 'tekto-core' ), esc_html__( 'ثبت سفارش', 'tekto-core' ), [ 'condition' => $m ] ) );
		$this->add_control( 'bar_count', $text( esc_html__( 'متن تعداد', 'tekto-core' ), esc_html__( 'جمع {n} کالا', 'tekto-core' ), [ 'condition' => $m ] ) );
		$this->add_control( 'sheet_title', $text( esc_html__( 'عنوان کشوی جزییات', 'tekto-core' ), esc_html__( 'جزییات پرداخت', 'tekto-core' ), [ 'condition' => $m ] ) );
		$this->end_controls_section();

		/* ---------- قیمت و ارقام ---------- */
		$this->start_controls_section( 'section_numbers', [ 'label' => esc_html__( 'قیمت و ارقام', 'tekto-core' ) ] );
		$this->add_control( 'currency_text', $text( esc_html__( 'متن واحد پول', 'tekto-core' ), esc_html__( 'تومان', 'tekto-core' ), [ 'placeholder' => esc_html__( 'خالی = نماد ووکامرس', 'tekto-core' ) ] ) );
		$this->add_control( 'digits', [ 'label' => esc_html__( 'ارقام', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'fa', 'options' => [ 'fa' => esc_html__( 'فارسی', 'tekto-core' ), 'en' => esc_html__( 'انگلیسی', 'tekto-core' ) ] ] );
		$this->add_control( 'thousand_separator', [ 'label' => esc_html__( 'جداکنندهٔ هزارگان', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => '.', 'options' => [ '' => esc_html__( 'تنظیمات ووکامرس', 'tekto-core' ), '.' => esc_html__( 'نقطه (۱.۰۰۰) — طرح', 'tekto-core' ), ',' => esc_html__( 'ویرگول (۱,۰۰۰)', 'tekto-core' ), '٬' => esc_html__( 'جداکنندهٔ فارسی (۱٬۰۰۰)', 'tekto-core' ), ' ' => esc_html__( 'فاصله (۱ ۰۰۰)', 'tekto-core' ), 'none' => esc_html__( 'بدون جداکننده', 'tekto-core' ) ] ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w    = '{{WRAPPER}} .tk-co';
		$card = $w . ' .tk-co__card';
		$side = $w . ' .tk-co__side';
		$f    = $w . ' .tk-co__field';
		$in   = $w . ' .tk-co__input';
		$opt  = $w . ' .tk-co__opt';
		$it   = $w . ' .tk-co__item';
		$st   = $w . ' .tk-co__step';
		$btn  = $w . ' .tk-co__submit:not(.tk-co__submit--bar)';
		$bar  = $w . ' .tk-co__bar';

		/* چیدمان و رنگ‌ها */
		$this->kit_section( 'st_layout', esc_html__( 'چیدمان و رنگ‌های اصلی', 'tekto-core' ) );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ ستون‌ها', 'tekto-core' ), $w . ' .tk-co__form', 'column-gap', 0, 100 );
		$this->kit_slider( 'st_rgap', esc_html__( 'فاصلهٔ کارت‌ها', 'tekto-core' ), $w, '--tk-co-gap: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->kit_slider( 'st_side_w', esc_html__( 'عرض ستون کناری', 'tekto-core' ), $w, '--tk-co-side-w: {{SIZE}}{{UNIT}};', 260, 640, [ 'px', '%' ] );
		$this->add_control( 'st_sticky', [ 'label' => esc_html__( 'ستون کناری چسبان (دسکتاپ)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-co-sticky-' ] );
		$this->kit_slider( 'st_sticky_top', esc_html__( 'فاصلهٔ چسبیدن از بالا', 'tekto-core' ), $w, '--tk-co-sticky: {{SIZE}}{{UNIT}};', 0, 200, [ 'px' ], [ 'condition' => [ 'st_sticky' => 'yes' ] ] );
		$this->kit_color( 'st_accent', esc_html__( 'رنگ انتخاب (رادیو، کادر انتخاب‌شده، تمرکز)', 'tekto-core' ), $w, '--tk-co-accent' );
		$this->kit_color( 'st_ok', esc_html__( 'رنگ دکمهٔ ثبت و سود', 'tekto-core' ), $w, '--tk-co-ok' );
		$this->kit_color( 'st_error', esc_html__( 'رنگ خطا و حذف', 'tekto-core' ), $w, '--tk-co-error' );
		$this->kit_color( 'st_line', esc_html__( 'رنگ خط‌ها و حاشیه‌ها', 'tekto-core' ), $w, '--tk-co-line' );
		$this->kit_color( 'st_muted', esc_html__( 'رنگ متن‌های کم‌رنگ', 'tekto-core' ), $w, '--tk-co-muted' );
		$this->end_controls_section();

		/* کارت‌ها */
		$this->kit_section( 'st_cards', esc_html__( 'کارت‌ها (تحویل گیرنده، سبد، ستون کناری)', 'tekto-core' ) );
		$this->kit_box( 'st_card', $card . ', ' . $side );
		$this->kit_dims( 'st_mcard_m', esc_html__( 'فاصلهٔ بیرونی کادر تحویل گیرنده (موبایل)', 'tekto-core' ), $w, '--tk-co-m-card-m', [ 'px' ], [ 'description' => esc_html__( 'طرح: ۱۶ از کناره‌ها و ۳۲ تا جداکنندهٔ پایین. گردی، حاشیه و فاصلهٔ داخلی این کادر در موبایل را با کنترل‌های بالا در حالت موبایل بدهید.', 'tekto-core' ) ] );
		$this->kit_heading( 'st_sec_h', esc_html__( 'بخش‌های موبایل (ارسال، تخفیف، پرداخت، خلاصه)', 'tekto-core' ) );
		$this->kit_dims( 'st_sec_pad', esc_html__( 'فاصلهٔ داخلی هر بخش', 'tekto-core' ), $w, '--tk-co-sec-pad', [ 'px' ] );
		$this->kit_slider( 'st_sec_sep', esc_html__( 'ضخامت جداکننده', 'tekto-core' ), $w, '--tk-co-sep: {{SIZE}}{{UNIT}};', 0, 16 );
		$this->kit_color( 'st_sec_sep_c', esc_html__( 'رنگ جداکننده', 'tekto-core' ), $w, '--tk-co-sep-c' );
		$this->kit_heading( 'st_divider_h', esc_html__( 'خط میان بخش‌های ستون کناری (دسکتاپ)', 'tekto-core' ) );
		$this->kit_slider( 'st_divider', esc_html__( 'ضخامت', 'tekto-core' ), $w, '--tk-co-div: {{SIZE}}{{UNIT}};', 0, 6 );
		$this->kit_slider( 'st_divider_gap', esc_html__( 'فاصله', 'tekto-core' ), $w, '--tk-co-div-gap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->end_controls_section();

		/* سرتیتر و عنوان‌ها */
		$this->kit_section( 'st_titles', esc_html__( 'سرتیتر و عنوان‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_head_typo', $w . ' .tk-co__title', esc_html__( 'سرتیتر «ارسال و پرداخت»', 'tekto-core' ) );
		$this->kit_color( 'st_head_c', esc_html__( 'رنگ سرتیتر', 'tekto-core' ), $w . ' .tk-co__head' );
		$this->kit_slider( 'st_back', esc_html__( 'اندازهٔ آیکون بازگشت', 'tekto-core' ), $w . ' .tk-co__back', 'font-size', 10, 48 );
		$this->kit_color( 'st_back_c', esc_html__( 'رنگ آیکون بازگشت', 'tekto-core' ), $w . ' .tk-co__head .tk-co__back' );
		$this->kit_box( 'st_headbox', $w . ' .tk-co__head' );
		$this->kit_heading( 'st_sec_t_h', esc_html__( 'عنوان بخش‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_sec_typo', $w . ' .tk-co__sec-title' );
		$this->kit_color( 'st_sec_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-co__sec-title' );
		$this->kit_slider( 'st_sec_gap', esc_html__( 'فاصله تا محتوا', 'tekto-core' ), $w, '--tk-co-title-gap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_title_icon', esc_html__( 'اندازهٔ آیکون عنوان سبد', 'tekto-core' ), $w . ' .tk-co__title-icon', 'font-size', 10, 48 );
		$this->kit_color( 'st_title_icon_c', esc_html__( 'رنگ آیکون عنوان سبد', 'tekto-core' ), $w . ' .tk-co__title-icon' );
		$this->kit_slider( 'st_fold', esc_html__( 'اندازهٔ فلش باز و بسته (موبایل)', 'tekto-core' ), $w . ' .tk-co__fold-btn', 'font-size', 10, 40 );
		$this->kit_color( 'st_fold_c', esc_html__( 'رنگ فلش باز و بسته', 'tekto-core' ), $w . ' .tk-co__fold-btn' );
		$this->kit_typo( 'st_fhead_typo', $w . ' .tk-co__fields-head', esc_html__( 'عنوان میان فیلدها', 'tekto-core' ) );
		$this->kit_color( 'st_fhead_c', esc_html__( 'رنگ عنوان میان فیلدها', 'tekto-core' ), $w . ' .tk-co__fields-head' );
		$this->kit_heading( 'st_corner_h', esc_html__( 'دکمهٔ گوشه', 'tekto-core' ) );
		$this->kit_slider( 'st_corner', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w . ' .tk-co__corner', 'font-size', 10, 48 );
		$this->kit_color( 'st_corner_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-co__corner' );
		$this->kit_color( 'st_corner_bbg', esc_html__( 'پس‌زمینهٔ عدد', 'tekto-core' ), $w . ' .tk-co__corner-badge', 'background-color' );
		$this->kit_color( 'st_corner_bc', esc_html__( 'رنگ عدد', 'tekto-core' ), $w . ' .tk-co__corner-badge' );
		$this->end_controls_section();

		/* فیلدها */
		$this->kit_section( 'st_fields', esc_html__( 'فیلدها', 'tekto-core' ) );
		$this->kit_slider( 'st_fgap', esc_html__( 'فاصلهٔ افقی', 'tekto-core' ), $w, '--tk-co-fgap-x: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_fgap_y', esc_html__( 'فاصلهٔ عمودی', 'tekto-core' ), $w, '--tk-co-fgap-y: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_fh', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-co-fh: {{SIZE}}{{UNIT}};', 32, 90 );
		$this->kit_typo( 'st_in_typo', $in, esc_html__( 'متن واردشده', 'tekto-core' ) );
		$this->kit_typo( 'st_label_typo', $w . ' .tk-co__label', esc_html__( 'برچسب', 'tekto-core' ) );
		$this->kit_dims( 'st_in_r', esc_html__( 'گردی', 'tekto-core' ), $in, 'border-radius', [ 'px' ] );
		$this->kit_slider( 'st_in_pad', esc_html__( 'فاصلهٔ متن از لبه', 'tekto-core' ), $w, '--tk-co-fpad: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'st_in_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $in, 'border-width', 0, 4 );
		$this->start_controls_tabs( 'st_in_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'خالی', 'tekto-core' ), $in, $w . ' .tk-co__label' ],
			'filled' => [ esc_html__( 'پرشده', 'tekto-core' ), $f . '.is-filled .tk-co__input', $f . '.is-filled .tk-co__label' ],
			'focus'  => [ esc_html__( 'تمرکز', 'tekto-core' ), $in . ':focus', $in . ':focus + .tk-co__label' ],
			'error'  => [ esc_html__( 'خطا', 'tekto-core' ), $f . '.woocommerce-invalid .tk-co__input', $f . '.woocommerce-invalid .tk-co__label' ],
		] as $k => [ $label, $sel, $lsel ] ) {
			$this->start_controls_tab( 'st_in_tab_' . $k, [ 'label' => $label ] );
			$this->kit_color( 'st_in_bg_' . $k, esc_html__( 'پس‌زمینه', 'tekto-core' ), $sel, 'background-color' );
			$this->kit_color( 'st_in_bc_' . $k, esc_html__( 'حاشیه', 'tekto-core' ), $sel, 'border-color' );
			$this->kit_color( 'st_in_c_' . $k, esc_html__( 'متن', 'tekto-core' ), $sel );
			$this->kit_color( 'st_in_lc_' . $k, esc_html__( 'برچسب', 'tekto-core' ), $lsel );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->kit_color( 'st_req_c', esc_html__( 'رنگ ستارهٔ الزامی', 'tekto-core' ), $w . ' .tk-co__req', 'color', [ 'separator' => 'before' ] );
		$this->kit_color( 'st_req_on_c', esc_html__( 'رنگ ستاره در فیلد پرشده', 'tekto-core' ), $f . '.is-filled .tk-co__req, ' . $in . ':not(:placeholder-shown) + .tk-co__label .tk-co__req' );
		$this->kit_slider( 'st_chev', esc_html__( 'اندازهٔ فلش لیست کشویی', 'tekto-core' ), $w . ' .tk-co__chevron', 'font-size', 10, 32 );
		$this->kit_color( 'st_chev_c', esc_html__( 'رنگ فلش لیست کشویی', 'tekto-core' ), $w . ' .tk-co__chevron' );
		$this->kit_color( 'st_chev_on_c', esc_html__( 'رنگ فلش (پرشده)', 'tekto-core' ), $f . '.is-filled .tk-co__chevron' );
		$this->kit_color( 'st_label_bg', esc_html__( 'پس‌زمینهٔ برچسب شناور', 'tekto-core' ), $w, '--tk-co-label-bg', [ 'description' => esc_html__( 'هم‌رنگ پس‌زمینهٔ کارت', 'tekto-core' ) ] );
		$this->kit_typo( 'st_err_typo', $w . ' .checkout-inline-error-message', esc_html__( 'پیام خطا', 'tekto-core' ) );
		$this->end_controls_section();

		/* دفترچهٔ آدرس */
		$this->kit_section( 'st_book', esc_html__( 'دفترچهٔ آدرس', 'tekto-core' ), [ 'book' => 'yes' ] );
		$this->kit_typo( 'st_book_t', $w . ' .tk-co__book-title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_typo( 'st_addr_t', $w . ' .tk-co__addr-title', esc_html__( 'نام آدرس', 'tekto-core' ) );
		$this->kit_typo( 'st_addr_l', $w . ' .tk-co__addr-line, ' . $w . ' .tk-co__addr-who', esc_html__( 'متن آدرس', 'tekto-core' ) );
		$this->kit_box( 'st_addr', $w . ' .tk-co__addr', [ 'shadow' ] );
		$this->kit_color( 'st_addr_on_bg', esc_html__( 'پس‌زمینهٔ انتخاب‌شده', 'tekto-core' ), $w . ' .tk-co__addr.is-active', 'background-color' );
		$this->kit_color( 'st_addr_on_bc', esc_html__( 'حاشیهٔ انتخاب‌شده', 'tekto-core' ), $w . ' .tk-co__addr.is-active', 'border-color' );
		$this->end_controls_section();

		/* کالاها */
		$this->kit_section( 'st_items', esc_html__( 'کالاها', 'tekto-core' ) );
		$this->kit_slider( 'st_item_pad', esc_html__( 'فاصلهٔ عمودی هر کالا', 'tekto-core' ), $w, '--tk-co-item-pad: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_item_gap', esc_html__( 'فاصلهٔ تصویر و متن', 'tekto-core' ), $it, 'column-gap', 0, 60 );
		$this->kit_slider( 'st_item_line', esc_html__( 'ضخامت خط بین کالاها', 'tekto-core' ), $w, '--tk-co-item-line: {{SIZE}}{{UNIT}};', 0, 6 );
		$this->kit_slider( 'st_thumb', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $w, '--tk-co-thumb: {{SIZE}}{{UNIT}};', 40, 200 );
		$this->kit_box( 'st_thumb', $w . ' .tk-co__thumb', [ 'shadow' ] );
		$this->kit_typo( 'st_name_typo', $w . ' .tk-co__name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_color( 'st_name_c', esc_html__( 'رنگ نام', 'tekto-core' ), $w . ' .tk-co__name' );
		$this->kit_typo( 'st_meta_typo', $w . ' .tk-co__meta', esc_html__( 'گونه', 'tekto-core' ) );
		$this->kit_color( 'st_meta_c', esc_html__( 'رنگ گونه', 'tekto-core' ), $w . ' .tk-co__meta' );
		$this->kit_typo( 'st_now_typo', $w . ' .tk-co__now .tk-co__amount', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_color( 'st_now_c', esc_html__( 'رنگ قیمت', 'tekto-core' ), $w . ' .tk-co__now' );
		$this->kit_typo( 'st_old_typo', $w . ' .tk-co__old', esc_html__( 'قیمت پیش از تخفیف', 'tekto-core' ) );
		$this->kit_color( 'st_old_c', esc_html__( 'رنگ قیمت پیش از تخفیف', 'tekto-core' ), $w . ' .tk-co__old' );
		$this->kit_typo( 'st_badge_typo', $w . ' .tk-co__badge', esc_html__( 'بج تخفیف', 'tekto-core' ) );
		$this->kit_color( 'st_badge_bg', esc_html__( 'پس‌زمینهٔ بج', 'tekto-core' ), $w . ' .tk-co__badge', 'background-color' );
		$this->kit_color( 'st_badge_c', esc_html__( 'رنگ بج', 'tekto-core' ), $w . ' .tk-co__badge' );
		$this->kit_heading( 'st_qty_h', esc_html__( 'تعداد و حذف', 'tekto-core' ) );
		$this->kit_slider( 'st_step', esc_html__( 'اندازهٔ دکمه‌ها', 'tekto-core' ), $w, '--tk-co-step: {{SIZE}}{{UNIT}};', 24, 60 );
		$this->kit_slider( 'st_step_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $st, 'font-size', 10, 32 );
		$this->kit_box( 'st_step', $st . ', ' . $w . ' .tk-co__num', [ 'shadow', 'pad' ] );
		$this->kit_color( 'st_step_c', esc_html__( 'رنگ +', 'tekto-core' ), $st . '--plus' );
		$this->kit_color( 'st_trash_c', esc_html__( 'رنگ حذف', 'tekto-core' ), $st . '--minus' );
		$this->kit_typo( 'st_num_typo', $w . ' .tk-co__num, ' . $w . ' .tk-co__qty-static', esc_html__( 'عدد', 'tekto-core' ) );
		$this->end_controls_section();

		/* گزینه‌ها: ارسال و پرداخت */
		$this->kit_section( 'st_opts', esc_html__( 'گزینه‌های ارسال و پرداخت', 'tekto-core' ) );
		$this->kit_slider( 'st_opt_gap', esc_html__( 'فاصلهٔ گزینه‌ها', 'tekto-core' ), $w . ' .tk-co__opts', 'gap', 0, 40 );
		$this->kit_dims( 'st_opt_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-co__opt-label', 'padding', [ 'px' ] );
		$this->kit_dims( 'st_opt_r', esc_html__( 'گردی', 'tekto-core' ), $opt, 'border-radius', [ 'px' ] );
		$this->kit_slider( 'st_opt_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $opt, 'border-width', 0, 4 );
		$this->start_controls_tabs( 'st_opt_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $opt ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $opt . ':hover' ],
			'on'     => [ esc_html__( 'انتخاب‌شده', 'tekto-core' ), $opt . '.is-checked' ],
		] as $k => [ $label, $sel ] ) {
			$this->start_controls_tab( 'st_opt_tab_' . $k, [ 'label' => $label ] );
			$this->kit_color( 'st_opt_bg_' . $k, esc_html__( 'پس‌زمینه', 'tekto-core' ), $sel, 'background-color' );
			$this->kit_color( 'st_opt_bc_' . $k, esc_html__( 'حاشیه', 'tekto-core' ), $sel, 'border-color' );
			$this->kit_color( 'st_opt_radio_' . $k, esc_html__( 'رادیو', 'tekto-core' ), $sel . ' .tk-co__radio', 'color' );
			$this->kit_shadow( 'st_opt_sh_' . $k, $sel );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->kit_slider( 'st_radio', esc_html__( 'اندازهٔ رادیو', 'tekto-core' ), $w, '--tk-co-radio: {{SIZE}}{{UNIT}};', 12, 32, [ 'px' ], [ 'separator' => 'before' ] );
		$this->kit_slider( 'st_radio_bw', esc_html__( 'ضخامت حاشیهٔ رادیو', 'tekto-core' ), $w, '--tk-co-radio-bw: {{SIZE}}{{UNIT}};', 0, 6 );
		$this->kit_slider( 'st_radio_bw_on', esc_html__( 'ضخامت حاشیهٔ رادیو (انتخاب‌شده)', 'tekto-core' ), $w, '--tk-co-radio-bw-on: {{SIZE}}{{UNIT}};', 0, 6 );
		$this->kit_color( 'st_radio_off', esc_html__( 'رنگ رادیو انتخاب‌نشده', 'tekto-core' ), $w, '--tk-co-radio-off' );
		$this->kit_typo( 'st_opt_name', $w . ' .tk-co__opt-name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_color( 'st_opt_name_c', esc_html__( 'رنگ نام', 'tekto-core' ), $w . ' .tk-co__opt-name' );
		$this->kit_typo( 'st_opt_desc', $w . ' .tk-co__opt-desc', esc_html__( 'توضیح / زمان تحویل', 'tekto-core' ) );
		$this->kit_color( 'st_opt_desc_c', esc_html__( 'رنگ توضیح', 'tekto-core' ), $w . ' .tk-co__opt-desc' );
		$this->kit_slider( 'st_pay_icon', esc_html__( 'اندازهٔ لوگوی درگاه', 'tekto-core' ), $w, '--tk-co-pay-icon: {{SIZE}}{{UNIT}};', 14, 64 );
		$this->kit_heading( 'st_tag_h', esc_html__( 'برچسب روش ارسال', 'tekto-core' ) );
		$this->kit_typo( 'st_tag_typo', $w . ' .tk-co__tag' );
		$this->kit_dims( 'st_tag_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-co__tag', 'padding', [ 'px' ] );
		$this->kit_dims( 'st_tag_r', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-co__tag', 'border-radius', [ 'px' ] );
		foreach ( [ 'orange' => esc_html__( 'نارنجی', 'tekto-core' ), 'green' => esc_html__( 'سبز (و رایگان)', 'tekto-core' ), 'blue' => esc_html__( 'آبی', 'tekto-core' ) ] as $tone => $label ) {
			$this->kit_color( 'st_tag_' . $tone . '_c', sprintf( /* translators: %s tone */ esc_html__( 'متن %s', 'tekto-core' ), $label ), $w . ' .tk-co__tag--' . $tone );
			$this->kit_color( 'st_tag_' . $tone . '_bg', sprintf( /* translators: %s tone */ esc_html__( 'پس‌زمینهٔ %s', 'tekto-core' ), $label ), $w . ' .tk-co__tag--' . $tone, 'background-color' );
		}
		$this->end_controls_section();

		/* کد تخفیف */
		$this->kit_section( 'st_coupon', esc_html__( 'کد تخفیف', 'tekto-core' ), [ 'coupon' => 'yes' ] );
		$this->kit_box( 'st_cbox', $w . ' .tk-co__coupon-box', [ 'shadow' ] );
		$this->kit_slider( 'st_cbox_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w . ' .tk-co__coupon-box', 'min-height', 32, 90 );
		$this->kit_typo( 'st_cin_typo', $w . ' .tk-co__coupon-input', esc_html__( 'متن کادر', 'tekto-core' ) );
		$this->kit_typo( 'st_cbtn_typo', $w . ' .tk-co__coupon-apply', esc_html__( 'دکمه', 'tekto-core' ) );
		$this->kit_color( 'st_cbtn_c', esc_html__( 'رنگ دکمه', 'tekto-core' ), $w . ' .tk-co__coupon-apply' );
		$this->kit_color( 'st_chip_bg', esc_html__( 'پس‌زمینهٔ کد اعمال‌شده', 'tekto-core' ), $w . ' .tk-co__chip', 'background-color' );
		$this->kit_color( 'st_chip_c', esc_html__( 'رنگ کد اعمال‌شده', 'tekto-core' ), $w . ' .tk-co__chip' );
		$this->end_controls_section();

		/* جمع‌ها */
		$this->kit_section( 'st_totals', esc_html__( 'جمع‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_row_gap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $w . ' .tk-co__rows', 'row-gap', 0, 40 );
		$this->kit_typo( 'st_row_label', $w . ' .tk-co__row-label', esc_html__( 'عنوان ردیف', 'tekto-core' ) );
		$this->kit_color( 'st_row_label_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-co__row-label' );
		$this->kit_typo( 'st_row_value', $w . ' .tk-co__row-value .tk-co__amount', esc_html__( 'مبلغ', 'tekto-core' ) );
		$this->kit_color( 'st_row_value_c', esc_html__( 'رنگ مبلغ', 'tekto-core' ), $w . ' .tk-co__row-value' );
		$this->kit_typo( 'st_cur_typo', $w . ' .tk-co__currency', esc_html__( 'واحد پول', 'tekto-core' ) );
		$this->kit_color( 'st_save_c', esc_html__( 'رنگ ردیف سود', 'tekto-core' ), $w . ' .tk-co__row--savings' );
		$this->kit_heading( 'st_grand_h', esc_html__( 'مجموع نهایی (کنار دکمه)', 'tekto-core' ) );
		$this->kit_typo( 'st_grand_l', $w . ' .tk-co__grand-label', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_typo( 'st_grand_v', $w . ' .tk-co__grand .tk-co__amount', esc_html__( 'مبلغ', 'tekto-core' ) );
		$this->kit_color( 'st_grand_c', esc_html__( 'رنگ مبلغ', 'tekto-core' ), $w . ' .tk-co__grand .tk-co__total' );
		$this->end_controls_section();

		/* دکمهٔ ثبت */
		$this->kit_section( 'st_btn', esc_html__( 'دکمهٔ ثبت سفارش', 'tekto-core' ) );
		$this->kit_slider( 'st_btn_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-co-btn-h: {{SIZE}}{{UNIT}};', 36, 90 );
		$this->kit_typo( 'st_btn_typo', $w . ' .tk-co__submit' );
		$this->kit_dims( 'st_btn_r', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-co__submit', 'border-radius', [ 'px' ] );
		$this->kit_states( 'st_btn', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $w . ' .tk-co__submit' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' .tk-co__submit:hover' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		/* نوار موبایل و کشو */
		$this->kit_section( 'st_bar', esc_html__( 'نوار پایین و کشوی موبایل', 'tekto-core' ), [ 'bar' => 'yes' ] );
		$this->kit_box( 'st_bar', $bar );
		$this->kit_slider( 'st_bar_btn_w', esc_html__( 'عرض دکمه', 'tekto-core' ), $w, '--tk-co-bar-btn: {{SIZE}}{{UNIT}};', 60, 360, [ 'px', '%' ] );
		$this->kit_slider( 'st_bar_btn_h', esc_html__( 'ارتفاع دکمه', 'tekto-core' ), $w, '--tk-co-bar-btn-h: {{SIZE}}{{UNIT}};', 32, 80 );
		$this->kit_typo( 'st_bar_count', $w . ' .tk-co__bar-count', esc_html__( 'متن تعداد', 'tekto-core' ) );
		$this->kit_color( 'st_bar_count_c', esc_html__( 'رنگ متن تعداد', 'tekto-core' ), $w . ' .tk-co__bar-count' );
		$this->kit_typo( 'st_bar_total', $w . ' .tk-co__bar-total .tk-co__amount', esc_html__( 'مبلغ', 'tekto-core' ) );
		$this->kit_heading( 'st_sheet_h', esc_html__( 'کشوی جزییات', 'tekto-core' ) );
		$this->kit_box( 'st_sheet', $w . ' .tk-co__sheet-panel', [ 'border' ] );
		$this->kit_color( 'st_backdrop', esc_html__( 'رنگ پشت کشو', 'tekto-core' ), $w . ' .tk-co__backdrop', 'background-color' );
		$this->end_controls_section();

		/* پیام‌های ووکامرس */
		$this->kit_section( 'st_notices', esc_html__( 'پیام‌های خطا و اطلاع', 'tekto-core' ) );
		$this->kit_box( 'st_notice', $w . ' .woocommerce-NoticeGroup .woocommerce-error, ' . $w . ' .woocommerce-NoticeGroup .woocommerce-message, ' . $w . ' .woocommerce-NoticeGroup .woocommerce-info' );
		$this->kit_typo( 'st_notice_typo', $w . ' .woocommerce-NoticeGroup' );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$this->render_checkout();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core checkout: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش صفحهٔ پرداخت؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}

	/** تنظیمات ← پیکربندی نرمال (Config) که سرور هم استفاده می‌کند */
	public function build_config( array $s ): array {
		$t = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};
		$sep = (string) ( $s['thousand_separator'] ?? '.' );
		$fmt = Number_Formatter::from_woocommerce( '' === $sep ? null : ( 'none' === $sep ? '' : $sep ), 'en' !== ( $s['digits'] ?? 'fa' ) );
		$cur = trim( (string) ( $s['currency_text'] ?? '' ) );
		if ( '' === $cur && function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$cur = html_entity_decode( (string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		}
		$logos = [];
		foreach ( (array) ( $s['pay_logos'] ?? [] ) as $row ) {
			$id  = sanitize_key( (string) ( $row['gateway'] ?? '' ) );
			$url = (string) ( ( (array) ( $row['image'] ?? [] ) )['url'] ?? '' );
			if ( '' !== $id && '' !== $url ) {
				$logos[ $id ] = $url;
			}
		}
		$yes = static function ( string $key, string $default = 'yes' ) use ( $s ): bool {
			return 'yes' === ( $s[ $key ] ?? $default );
		};

		return [
			'v'          => 1,
			'fields'     => Config::fields( (array) ( $s['fields'] ?? Config::default_fields() ) ),
			'phone'      => 'any' === ( $s['phone_mode'] ?? '' ) ? 'any' : 'mobile',
			'postcode'   => 'any' === ( $s['postcode_mode'] ?? '' ) ? 'any' : 'ten',
			'city'       => 'text' === ( $s['city_mode'] ?? '' ) ? 'text' : 'auto',
			'book'       => $yes( 'book' ),
			'tag'        => (string) ( $s['title_tag'] ?? 'h2' ),
			'format'     => $fmt->to_array(),
			'image_size' => in_array( $s['image_size'] ?? '', [ 'woocommerce_gallery_thumbnail', 'woocommerce_thumbnail', 'woocommerce_single' ], true ) ? $s['image_size'] : 'woocommerce_thumbnail',
			'price_mode' => 'unit' === ( $s['price_mode'] ?? '' ) ? 'unit' : 'line',
			'pay_icons'  => $logos,
			'placeholder' => function_exists( 'wc_placeholder_img' ) ? (string) wc_placeholder_img( 'woocommerce_thumbnail', [ 'class' => 'tk-co__img' ] ) : '',
			'parts'      => [
				'head'         => $yes( 'show_head' ),
				'image'        => $yes( 'show_image' ),
				'link'         => $yes( 'show_link' ),
				'variation'    => $yes( 'show_variation' ),
				'badge'        => $yes( 'show_badge' ),
				'old'          => $yes( 'show_old' ),
				'items_open'   => $yes( 'items_open' ),
				'coupon'       => $yes( 'coupon' ),
				'coupon_open'  => $yes( 'coupon_open' ),
				'ship_cost'    => $yes( 'ship_cost', '' ),
				'savings'      => $yes( 'savings' ),
				'row_shipping' => $yes( 'row_shipping_on' ),
				'row_coupon'   => $yes( 'row_coupon_on' ),
				'pay_desc'     => $yes( 'pay_desc' ),
				'pay_icons'    => $yes( 'pay_icons' ),
				'bar'          => $yes( 'bar' ),
			],
			'texts'      => [
				'currency'     => $cur,
				'head'         => $t( 'head_text', __( 'ارسال و پرداخت', 'tekto-core' ) ),
				'back'         => __( 'بازگشت به سبد خرید', 'tekto-core' ),
				'receiver'     => $t( 'receiver_title', __( 'تحویل گیرنده', 'tekto-core' ) ),
				'optional'     => trim( (string) ( $s['optional_text'] ?? __( '( اختیاری )', 'tekto-core' ) ) ),
				'book'         => $t( 'book_title', __( 'آدرس‌های من', 'tekto-core' ) ),
				'book_new'     => $t( 'book_new', __( 'آدرس جدید', 'tekto-core' ) ),
				'items'        => $t( 'items_title', __( 'سبد خرید شما', 'tekto-core' ) ),
				'items_mobile' => $t( 'items_title_mobile', __( 'خلاصه سفارش', 'tekto-core' ) ),
				'qty_static'   => $t( 'qty_static', __( '{n} عدد', 'tekto-core' ) ),
				'badge'        => false !== strpos( (string) ( $s['badge_format'] ?? '' ), '{percent}' ) ? (string) $s['badge_format'] : '%{percent}',
				'ship'         => $t( 'ship_title', __( 'روش های ارسال', 'tekto-core' ) ),
				'ship_address' => $t( 'ship_address', __( 'برای دیدن روش‌های ارسال، استان و شهر را وارد کنید.', 'tekto-core' ) ),
				'ship_none'    => $t( 'ship_none', __( 'برای این آدرس روش ارسالی نیست؛ استان و شهر را بررسی کنید.', 'tekto-core' ) ),
				'free'         => $t( 'free_text', __( 'رایگان', 'tekto-core' ) ),
				'coupon'       => $t( 'coupon_title', __( 'کد تخفیف', 'tekto-core' ) ),
				'coupon_ph'    => $t( 'coupon_ph', __( 'کد تخفیف دارید ؟', 'tekto-core' ) ),
				'coupon_btn'   => $t( 'coupon_btn', __( 'افزودن', 'tekto-core' ) ),
				'row_items'    => $t( 'row_items', __( 'مجموع قیمت کالا ها ({n})', 'tekto-core' ) ),
				'row_savings'  => $t( 'row_savings', __( 'سود شما از خرید', 'tekto-core' ) ),
				'row_shipping' => $t( 'row_shipping', __( 'هزینهٔ ارسال', 'tekto-core' ) ),
				'row_coupon'   => $t( 'row_coupon', __( 'کد تخفیف {code}', 'tekto-core' ) ),
				'row_total'    => $t( 'row_total', __( 'مجموع سبد خرید', 'tekto-core' ) ),
				'pay'          => $t( 'pay_title', __( 'روش های پرداخت', 'tekto-core' ) ),
				'pay_none'     => $t( 'pay_none', __( 'روش پرداختی در دسترس نیست؛ با فروشگاه تماس بگیرید.', 'tekto-core' ) ),
				'submit'       => $t( 'submit_text', __( 'پرداخت و تکمیل سفارش', 'tekto-core' ) ),
				'submit_bar'   => $t( 'bar_submit', __( 'ثبت سفارش', 'tekto-core' ) ),
				'bar_count'    => $t( 'bar_count', __( 'جمع {n} کالا', 'tekto-core' ) ),
				'sheet'        => $t( 'sheet_title', __( 'جزییات پرداخت', 'tekto-core' ) ),
				'err_required' => $t( 'err_required', __( '{label} را وارد کنید.', 'tekto-core' ) ),
				'err_phone'    => $t( 'err_phone', __( 'شمارهٔ موبایل را درست وارد کنید؛ مثل ۰۹۱۲۳۴۵۶۷۸۹', 'tekto-core' ) ),
				'err_postcode' => $t( 'err_postcode', __( 'کد پستی باید ۱۰ رقم باشد.', 'tekto-core' ) ),
			],
			'icons'      => [
				'back'    => $this->icon( $s, 'back_icon', 'arrow-right' ),
				'items'   => $this->icon( $s, 'items_icon', 'store' ),
				'corner'  => $this->icon( $s, 'corner_icon', 'list-heart' ),
				'savings' => $this->icon( $s, 'savings_icon', 'coin' ),
				'plus'    => Icons::wrap( Icons::design( 'plus' ), 'tk-co__svg' ),
				'minus'   => Icons::wrap( Icons::design( 'minus' ), 'tk-co__svg' ),
				'trash'   => Icons::wrap( Icons::design( 'trash' ), 'tk-co__svg' ),
				'chevron' => Icons::wrap( $this->icon( $s, 'chevron_icon', 'chevron-down' ) ?: Icons::design( 'chevron-down' ), 'tk-co__svg' ),
				'close'   => Icons::wrap( Icons::design( 'x' ), 'tk-co__svg' ),
				'card'    => $this->icon( $s, 'pay_icon', 'credit-card' ),
			],
		];
	}

	private function render_checkout(): void {
		$s    = $this->get_settings_for_display();
		$edit = $this->is_edit_mode();
		$wc   = function_exists( 'WC' ) ? WC() : null;
		if ( ! $wc ) {
			return;
		}

		// «سفارش دریافت شد» بدون برگهٔ نتیجهٔ جدا: همان طرح نتیجهٔ سفارش با تنظیمات پیش‌فرض
		if ( ! $edit && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
			wp_enqueue_style( 'tekto-order-result' );
			wp_enqueue_script( 'tekto-order-result' );
			echo Order_Result::output( Order_Result::build_config( [ 'currency_text' => (string) ( $s['currency_text'] ?? '' ), 'digits' => (string) ( $s['digits'] ?? 'fa' ), 'thousand_separator' => (string) ( $s['thousand_separator'] ?? '.' ) ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- built by Renderer.
			return;
		}

		// «پرداخت سفارش» همان خروجی ووکامرس
		if ( ! $edit && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			echo '<div class="tk-co-endpoint woocommerce">' . \WC_Shortcodes::checkout( [] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce output.
			return;
		}

		$cfg = $this->build_config( $s );
		Config::activate( $cfg );
		$state = $edit ? (string) ( $s['editor_state'] ?? 'form' ) : '';

		if ( $edit ) {
			$view = View::sample();
			$view['totals']['shipping'] = 120000.0;
			$view['totals']['total']   += 120000.0;
			if ( 'coupon' === $state ) {
				$view['coupons']           = [ [ 'code' => 'TEKTO10', 'amount' => 444800.0 ] ];
				$view['totals']['coupon']  = 444800.0;
				$view['totals']['savings'] += 444800.0;
				$view['totals']['total']   -= 444800.0;
			}
		} else {
			if ( ! isset( $wc->cart ) || ! $wc->cart || $wc->cart->is_empty() ) {
				echo '<div class="tk-co tk-co--empty"><p class="tk-co__empty-cart">' . esc_html__( 'سبد خرید شما خالی است.', 'tekto-core' ) . '</p><a class="tk-co__submit" href="' . esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ) . '">' . esc_html__( 'بازگشت به فروشگاه', 'tekto-core' ) . '</a></div>';
				return;
			}
			$checkout = $wc->checkout();
			if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
				echo '<div class="tk-co woocommerce">' . esc_html( (string) apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'برای ثبت سفارش باید وارد حساب کاربری شوید.', 'tekto-core' ) ) ) . '</div>';
				return;
			}
			$wc->cart->calculate_shipping();
			$wc->cart->calculate_totals();
			$view = View::build();
			wp_enqueue_script( 'wc-checkout' );
		}

		$renderer = new Renderer( $cfg );
		$hints    = $edit ? $this->editor_hints( $cfg ) : '';
		$uid      = 'tk-co-' . $this->get_id();
		$errors   = 'errors' === $state ? [
			'billing_first_name' => str_replace( '{label}', __( 'نام', 'tekto-core' ), $cfg['texts']['err_required'] ),
			'billing_phone'      => $cfg['texts']['err_phone'],
			'billing_postcode'   => $cfg['texts']['err_postcode'],
		] : [];

		// ---------- فیلدها
		$book    = [];
		$chosen  = '';
		$user    = get_current_user_id();
		$book_on = $cfg['book'] && ( $edit ? 'book' === $state : $user > 0 );
		if ( $book_on ) {
			$book = $edit ? Address_Book::sample() : Address_Book::all( $user );
		}
		$filled = $edit && in_array( $state, [ 'filled', 'book', 'errors' ], true ) ? Address_Book::to_fields( Address_Book::sample()[0] ) : [];
		if ( 'errors' === $state ) {
			$filled = array_merge( $filled, [ 'billing_first_name' => '', 'billing_phone' => '0912', 'billing_postcode' => '12345' ] );
		}
		if ( $book && ! $edit ) {
			$now = [];
			foreach ( Address_Book::KEYS as $k ) {
				$now[ 'billing_' . $k ] = (string) $wc->checkout()->get_value( 'billing_' . $k );
			}
			foreach ( $book as $a ) {
				$f = Address_Book::to_fields( $a );
				unset( $f['billing_tekto_title'] );
				if ( array_intersect_key( $now, $f ) == array_intersect_key( $f, $now ) ) { // phpcs:ignore Universal.Operators.StrictComparisons
					$chosen = $a['id'];
					break;
				}
			}
		} elseif ( $book && $edit ) {
			$chosen = $book[0]['id'];
		}

		$groups  = $edit ? $this->editor_fields( $cfg ) : (array) $wc->checkout()->get_checkout_fields();
		$billing = (array) ( $groups['billing'] ?? [] );
		$order   = (array) ( $groups['order'] ?? [] );
		$value   = static function ( string $key ) use ( $edit, $wc, $filled ): string {
			if ( $edit ) {
				return (string) ( $filled[ $key ] ?? '' );
			}
			$v = $wc->checkout()->get_value( $key );
			return is_scalar( $v ) ? (string) $v : '';
		};
		$html = '';
		$done = [];
		foreach ( $cfg['fields'] as $f ) {
			if ( 'heading' === $f['type'] ) {
				$html .= $renderer->heading( $f['text'], 'elementor-repeater-item-' . $f['id'] );
				continue;
			}
			$key = $f['wc'];
			$def = 'order_comments' === $key ? ( $order[ $key ] ?? null ) : ( $billing[ $key ] ?? null );
			if ( null === $def ) {
				continue;
			}
			$done[ $key ] = true;
			$html        .= $renderer->field( $key, (array) $def, $value( $key ), 'elementor-repeater-item-' . $f['id'], (string) ( $errors[ $key ] ?? '' ) );
		}
		// کشور
		$country_html = '';
		if ( isset( $billing['billing_country'] ) ) {
			$allowed = $edit ? [ 'IR' => 'Iran' ] : (array) $wc->countries->get_allowed_countries();
			$country = $edit ? 'IR' : ( (string) $value( 'billing_country' ) ?: (string) $wc->countries->get_base_country() );
			if ( count( $allowed ) <= 1 ) {
				$country_html = '<input type="hidden" name="billing_country" id="billing_country" value="' . esc_attr( (string) ( array_key_first( $allowed ) ?: $country ) ) . '">';
			} else {
				$def            = (array) $billing['billing_country'];
				$def['type']    = 'select';
				$def['options'] = $allowed;
				$html           = $renderer->field( 'billing_country', $def, $country, 'tk-co__field--wide' ) . $html;
			}
		}
		// فیلدهای افزونه‌های دیگر
		foreach ( $billing as $key => $def ) {
			if ( isset( $done[ $key ] ) || 'billing_country' === $key || in_array( $key, Config::CORE, true ) || ! function_exists( 'woocommerce_form_field' ) ) {
				continue;
			}
			$def          = (array) $def;
			$def['class'] = array_merge( (array) ( $def['class'] ?? [] ), [ 'tk-co__field', 'tk-co__field--ext' ] );
			$html        .= (string) woocommerce_form_field( $key, $def + [ 'return' => true ], $value( $key ) );
		}

		// ---------- حساب کاربری (ساخت حساب هنگام خرید)
		$account = '';
		if ( ! $edit && ! is_user_logged_in() && $wc->checkout()->is_registration_enabled() ) {
			ob_start();
			if ( ! $wc->checkout()->is_registration_required() ) {
				echo '<p class="form-row tk-co__check"><label><input class="input-checkbox" id="createaccount" type="checkbox" name="createaccount" value="1"' . checked( ( true === $wc->checkout()->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true, false ) . '> <span>' . esc_html__( 'ساخت حساب کاربری', 'tekto-core' ) . '</span></label></p>';
			}
			if ( $wc->checkout()->get_checkout_fields( 'account' ) ) {
				echo '<div class="create-account tk-co__account">';
				foreach ( $wc->checkout()->get_checkout_fields( 'account' ) as $key => $field ) {
					woocommerce_form_field( $key, $field, $wc->checkout()->get_value( $key ) );
				}
				echo '</div>';
			}
			$account = (string) ob_get_clean();
		}

		// ---------- قلاب‌های ووکامرس (اعلان‌ها، ورود، افزونه‌ها)
		$before = '';
		$terms  = '';
		$hooks  = [ 'before_submit' => '', 'after_submit' => '' ];
		if ( ! $edit ) {
			$checkout = $wc->checkout();
			remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
			ob_start();
			do_action( 'woocommerce_before_checkout_form', $checkout );
			$before = (string) ob_get_clean();
			add_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
			$privacy = 'yes' === ( $s['privacy'] ?? '' );
			$p_prio  = has_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text' );
			if ( ! $privacy && false !== $p_prio ) {
				remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', (int) $p_prio );
			}
			ob_start();
			wc_get_template( 'checkout/terms.php' );
			$terms = '<div class="tk-co__terms">' . ob_get_clean() . '</div>';
			if ( ! $privacy && false !== $p_prio ) {
				add_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', (int) $p_prio );
			}
			ob_start();
			do_action( 'woocommerce_review_order_before_submit' );
			$hooks['before_submit'] = (string) ob_get_clean();
			ob_start();
			do_action( 'woocommerce_review_order_after_submit' );
			$hooks['after_submit'] = (string) ob_get_clean();
		}

		$back = (string) ( ( (array) ( $s['back_url'] ?? [] ) )['url'] ?? '' );
		$wish = null;
		if ( 'yes' === ( $s['show_corner'] ?? 'yes' ) ) {
			$curl = (string) ( ( (array) ( $s['corner_url'] ?? [] ) )['url'] ?? '' );
			$wish = [
				'href'  => '' !== $curl ? $curl : ( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() . '#wishlist' : '#wishlist' ),
				'count' => $edit ? 2 : count( Wishlist::ids() ),
				'label' => trim( (string) ( $s['corner_label'] ?? '' ) ) ?: __( 'علاقه‌مندی‌ها', 'tekto-core' ),
			];
		}

		$js = [
			'uid'      => $uid,
			'editor'   => $edit,
			'rest'     => esc_url_raw( rest_url( 'tekto/v1/addresses/' ) ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'confirm'  => trim( (string) ( $s['book_confirm'] ?? '' ) ) ?: __( 'این آدرس حذف شود؟', 'tekto-core' ),
			'couponEmpty' => trim( (string) ( $s['coupon_empty'] ?? '' ) ) ?: __( 'کد تخفیف را وارد کنید.', 'tekto-core' ),
			'error'    => __( 'انجام نشد؛ دوباره تلاش کنید.', 'tekto-core' ),
			'offline'  => __( 'اتصال اینترنت برقرار نیست؛ دوباره تلاش کنید.', 'tekto-core' ),
			'sheet'    => 'sheet' === $state,
		] + Cart_Lines::endpoints();

		echo $hints; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in editor_hints.
		echo $renderer->page( $view, [ // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
			'ref'          => $edit ? '' : Config::store( $cfg ),
			'uid'          => $uid,
			'js'           => $js,
			'action'       => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
			'nonce'        => $edit ? '' : wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce', true, false ),
			'country'      => $country_html,
			'fields'       => $html,
			'book'         => $book,
			'book_on'      => $book_on,
			'chosen'       => $chosen,
			'account'      => $account,
			'before'       => $before,
			'terms'        => $terms,
			'hooks'        => $hooks,
			'back'         => '' !== $back ? $back : ( function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : '' ),
			'wish'         => $wish,
			'editor_state' => $state,
		] );
		Config::activate( null );
	}

	/**
	 * راهنمای ویرایشگر: بخش‌هایی که در نمونه دیده می‌شوند ولی با تنظیمات
	 * فعلی ووکامرس در سایت نمایش داده نمی‌شوند.
	 */
	private function editor_hints( array $cfg ): string {
		$out = [];
		if ( ! empty( $cfg['parts']['coupon'] ) && function_exists( 'wc_coupons_enabled' ) && ! wc_coupons_enabled() ) {
			$out[] = __( 'کد تخفیف در ووکامرس خاموش است؛ این بخش در سایت دیده نمی‌شود. روشن کردن: ووکامرس › پیکربندی › عمومی › «فعال‌سازی کدهای تخفیف».', 'tekto-core' );
		}
		if ( function_exists( 'wc_shipping_enabled' ) && ! wc_shipping_enabled() ) {
			$out[] = __( 'حمل‌ونقل در ووکامرس خاموش است؛ روش‌های ارسال در سایت دیده نمی‌شوند. روشن کردن: ووکامرس › پیکربندی › عمومی › «مکان(های) حمل‌ونقل».', 'tekto-core' );
		} elseif ( class_exists( '\\WC_Shipping_Zones' ) && ! self::has_shipping_methods() ) {
			$out[] = __( 'هیچ روش ارسال فعالی تعریف نشده؛ روش‌های ارسال در سایت دیده نمی‌شوند. افزودن: ووکامرس › پیکربندی › حمل‌ونقل › ناحیه‌های حمل‌ونقل.', 'tekto-core' );
		}
		if ( ! $out ) {
			return '';
		}
		$html = '';
		foreach ( $out as $m ) {
			$html .= '<div class="tk-editor-notice tk-co__hint">' . esc_html( $m ) . '</div>';
		}

		return $html;
	}

	private static function has_shipping_methods(): bool {
		$zones   = (array) \WC_Shipping_Zones::get_zones();
		$zones[] = [ 'shipping_methods' => ( new \WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) ];
		foreach ( $zones as $z ) {
			foreach ( (array) ( $z['shipping_methods'] ?? [] ) as $m ) {
				if ( is_object( $m ) && 'yes' === ( $m->enabled ?? 'yes' ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/** تعریف فیلدها در ویرایشگر (بدون ووکامرس واقعی) */
	private function editor_fields( array $cfg ): array {
		$billing = [];
		$order   = [];
		$states  = [ 'THR' => 'تهران', 'ESF' => 'اصفهان', 'FRS' => 'فارس', 'KHZ' => 'خوزستان' ];
		foreach ( $cfg['fields'] as $f ) {
			if ( 'field' !== $f['type'] ) {
				continue;
			}
			$def = [ 'label' => '' !== $f['label'] ? $f['label'] : $f['key'], 'required' => $f['required'], 'placeholder' => $f['placeholder'], 'type' => 'text' ];
			if ( 'state' === $f['key'] ) {
				$def['type']    = 'state';
				$def['options'] = $states;
			} elseif ( 'phone' === $f['key'] ) {
				$def['type'] = 'tel';
			} elseif ( 'notes' === $f['key'] ) {
				$def['type'] = 'textarea';
			} elseif ( 'city' === $f['key'] && 'auto' === $cfg['city'] ) {
				$def['type']    = 'select';
				$def['options'] = [ 'تهران' => 'تهران', 'شمیرانات' => 'شمیرانات', 'ری' => 'ری' ];
			}
			if ( 'order_comments' === $f['wc'] ) {
				$order[ $f['wc'] ] = $def;
			} else {
				$billing[ $f['wc'] ] = $def;
			}
		}
		$billing['billing_country'] = [ 'type' => 'country', 'label' => 'کشور', 'required' => true ];

		return [ 'billing' => $billing, 'order' => $order ];
	}
}
