<?php
namespace Tekto_Core\Widgets\Order_Result;

use Elementor\Controls_Manager;
use Tekto_Core\Checkout\Result;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Number_Formatter;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «نتیجهٔ سفارش»: پرداخت موفق/ناموفق، خلاصهٔ سفارش، فهرست کالاها،
 * مشخصات ارسال و دکمه‌های پیگیری، فاکتور و پرداخت دوباره.
 *
 * سفارش، امنیت و قلاب‌های ووکامرس در Checkout\Result است.
 */
class Order_Result extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-order-result';
	}

	public function get_title(): string {
		return esc_html__( 'نتیجهٔ سفارش', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-check-circle';
	}

	public function get_keywords(): array {
		return [ 'thank you', 'order received', 'result', 'woocommerce', 'تشکر', 'نتیجه', 'سفارش', 'پرداخت', 'موفق', 'ناموفق', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-order-result' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-order-result' ];
	}

	private function icon_control( string $id, string $label, string $design_label, array $condition = [], string $default = Icons::DESIGN ): void {
		$this->add_control( $id . '_type', [ 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => $default, 'options' => [ Icons::DESIGN => $design_label, Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ], 'condition' => $condition ] );
		$this->add_control( $id, [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => $condition + [ $id . '_type' => Icons::CUSTOM ] ] );
	}

	private static function icon( array $s, string $id, string $design, string $default = Icons::DESIGN ): string {
		return Icons::inner( Icons::type( $s[ $id . '_type' ] ?? $default ), is_array( $s[ $id ] ?? null ) ? $s[ $id ] : [], $design );
	}

	protected function register_controls(): void {
		$text = static function ( string $label, string $default, array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ];
		};
		$area = static function ( string $label, string $default, array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::TEXTAREA, 'default' => $default, 'rows' => 3 ];
		};
		$sw = static function ( string $label, string $default = 'yes', array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::SWITCHER, 'default' => $default ];
		};
		$open = function ( string $id, string $label, array $condition ) {
			$this->add_responsive_control( $id, [
				'label'          => $label,
				'type'           => Controls_Manager::SELECT,
				'default'        => 'yes',
				'tablet_default' => 'yes',
				'mobile_default' => 'yes',
				'options'        => [ 'yes' => esc_html__( 'باز', 'tekto-core' ), 'no' => esc_html__( 'بسته', 'tekto-core' ) ],
				'condition'      => $condition,
			] );
		};
		$hl = esc_html__( 'متن داخل { } به رنگ وضعیت نمایش داده می‌شود.', 'tekto-core' );

		/* ---------- کلی ---------- */
		$this->start_controls_section( 'section_result', [ 'label' => esc_html__( 'نتیجهٔ سفارش', 'tekto-core' ) ] );
		$this->add_control( 'editor_state', [ 'label' => esc_html__( 'نمایش در ویرایشگر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'success', 'options' => [ 'success' => esc_html__( 'پرداخت موفق', 'tekto-core' ), 'failed' => esc_html__( 'پرداخت ناموفق', 'tekto-core' ), 'none' => esc_html__( 'سفارش پیدا نشد', 'tekto-core' ), 'login' => esc_html__( 'نیاز به ورود', 'tekto-core' ) ], 'description' => esc_html__( 'فقط برای استایل‌دادن؛ در سایت سفارش واقعی مشتری.', 'tekto-core' ) ] );
		$this->add_control( 'title_tag', [ 'label' => esc_html__( 'تگ عنوان اصلی', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'h1', 'options' => [ 'h1' => 'h1', 'h2' => 'h2', 'h3' => 'h3', 'div' => 'div' ] ] );
		$this->add_control( 'pending_mode', [ 'label' => esc_html__( 'سفارش «در انتظار پرداخت»', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'failed', 'options' => [ 'failed' => esc_html__( 'ناموفق نشان داده شود', 'tekto-core' ), 'success' => esc_html__( 'موفق نشان داده شود', 'tekto-core' ) ], 'description' => esc_html__( 'وقتی مشتری از درگاه برگشته ولی پرداخت تأیید نشده. سفارش‌های ناموفق و لغوشده همیشه ناموفق‌اند.', 'tekto-core' ) ] );
		$this->add_control( 'hooks', $sw( esc_html__( 'اطلاعات درگاه و افزونه‌ها', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'مثل شمارهٔ حساب «انتقال بانکی» یا کد پیگیری درگاه؛ زیر خلاصهٔ سفارش.', 'tekto-core' ) ] ) );
		$this->add_control( 'page_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'این برگه با اولین ذخیره خودکار «صفحهٔ نتیجهٔ سفارش» ووکامرس می‌شود. تغییر آن: ووکامرس › پیکربندی › پیشرفته › «نتیجهٔ سفارش (تکتو)».', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$this->end_controls_section();

		/* ---------- موفق ---------- */
		$this->start_controls_section( 'section_ok', [ 'label' => esc_html__( 'پرداخت موفق', 'tekto-core' ) ] );
		$this->icon_control( 'ok_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'نشان تیک (طرح)', 'tekto-core' ) );
		$this->add_control( 'ok_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'پرداخت با {موفقیت} انجام شد', 'tekto-core' ), [ 'description' => $hl ] ) );
		$this->add_control( 'ok_text', $area( esc_html__( 'توضیح', 'tekto-core' ), esc_html__( 'می توانید وضعیت سفارش را از بخش پیگیری سفارش ها مشاهده کنید', 'tekto-core' ) ) );
		$this->add_control( 'ok_ship', $sw( esc_html__( 'مشخصات ارسال', 'tekto-core' ) ) );
		$this->add_control( 'ok_invoice', $sw( esc_html__( 'دکمهٔ فاکتور', 'tekto-core' ) ) );
		$this->add_control( 'ok_track', $sw( esc_html__( 'دکمهٔ پیگیری سفارش', 'tekto-core' ) ) );
		$this->end_controls_section();

		/* ---------- ناموفق ---------- */
		$this->start_controls_section( 'section_fail', [ 'label' => esc_html__( 'پرداخت ناموفق', 'tekto-core' ) ] );
		$this->icon_control( 'fail_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'نشان ضربدر (طرح)', 'tekto-core' ) );
		$this->add_control( 'fail_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'خرید شما {ناموفق} بود', 'tekto-core' ), [ 'description' => $hl ] ) );
		$this->add_control( 'fail_text', $area( esc_html__( 'توضیح', 'tekto-core' ), esc_html__( 'جهت دریافت جزییات بیشتر ، می توانید وضعیت خرید را درون پنل کاربری ، از قسمت سفارشات مشاهده کنید', 'tekto-core' ) ) );
		$this->add_control( 'fail_ship', $sw( esc_html__( 'مشخصات ارسال', 'tekto-core' ), '' ) );
		$this->add_control( 'fail_invoice', $sw( esc_html__( 'دکمهٔ فاکتور', 'tekto-core' ), '' ) );
		$this->add_control( 'fail_track', $sw( esc_html__( 'دکمهٔ پیگیری سفارش', 'tekto-core' ) ) );
		$this->add_control( 'fail_retry', $sw( esc_html__( 'دکمهٔ پرداخت دوباره', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'فقط وقتی سفارش هنوز قابل پرداخت است؛ مشتری به درگاه برمی‌گردد.', 'tekto-core' ) ] ) );
		$this->end_controls_section();

		/* ---------- خلاصه ---------- */
		$this->start_controls_section( 'section_summary', [ 'label' => esc_html__( 'خلاصهٔ سفارش', 'tekto-core' ) ] );
		$this->add_control( 'show_amount', $sw( esc_html__( 'مبلغ', 'tekto-core' ) ) );
		$this->add_control( 'label_amount', $text( esc_html__( 'عنوان مبلغ', 'tekto-core' ), esc_html__( 'مبلغ پرداختی', 'tekto-core' ), [ 'condition' => [ 'show_amount' => 'yes' ] ] ) );
		$this->add_control( 'show_number', $sw( esc_html__( 'کد سفارش', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$this->add_control( 'label_number', $text( esc_html__( 'عنوان (دسکتاپ)', 'tekto-core' ), esc_html__( 'کد سفارش', 'tekto-core' ), [ 'condition' => [ 'show_number' => 'yes' ] ] ) );
		$this->add_control( 'label_number_m', $text( esc_html__( 'عنوان (موبایل)', 'tekto-core' ), esc_html__( 'کد سفارش شما', 'tekto-core' ), [ 'condition' => [ 'show_number' => 'yes' ] ] ) );
		$this->add_control( 'number_prefix', $text( esc_html__( 'پیشوند', 'tekto-core' ), '#', [ 'condition' => [ 'show_number' => 'yes' ] ] ) );
		$this->add_control( 'show_date', $sw( esc_html__( 'تاریخ', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$this->add_control( 'label_date', $text( esc_html__( 'عنوان تاریخ', 'tekto-core' ), esc_html__( 'تاریخ تراکنش', 'tekto-core' ), [ 'condition' => [ 'show_date' => 'yes' ] ] ) );
		$this->add_control( 'calendar', [ 'label' => esc_html__( 'تقویم', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'jalali', 'options' => [ 'jalali' => esc_html__( 'شمسی', 'tekto-core' ), 'wp' => esc_html__( 'تنظیمات وردپرس', 'tekto-core' ) ], 'condition' => [ 'show_date' => 'yes' ] ] );
		$this->add_control( 'date_format', $text( esc_html__( 'قالب تاریخ', 'tekto-core' ), 'j F Y', [ 'description' => esc_html__( 'j روز، F نام ماه، Y سال، H:i ساعت. خالی = قالب وردپرس.', 'tekto-core' ), 'condition' => [ 'show_date' => 'yes' ] ] ) );
		$this->add_control( 'show_count', $sw( esc_html__( 'تعداد', 'tekto-core' ), 'yes', [ 'separator' => 'before' ] ) );
		$this->add_control( 'label_count', $text( esc_html__( 'عنوان تعداد', 'tekto-core' ), esc_html__( 'تعداد سفارشات', 'tekto-core' ), [ 'condition' => [ 'show_count' => 'yes' ] ] ) );
		$this->add_control( 'count_format', $text( esc_html__( 'قالب', 'tekto-core' ), esc_html__( '{n} سفارش', 'tekto-core' ), [ 'condition' => [ 'show_count' => 'yes' ] ] ) );
		$this->add_control( 'count_mode', [ 'label' => esc_html__( 'شمارش', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'qty', 'options' => [ 'qty' => esc_html__( 'مجموع تعداد کالاها', 'tekto-core' ), 'lines' => esc_html__( 'تعداد ردیف‌ها', 'tekto-core' ) ], 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->end_controls_section();

		/* ---------- کالاها ---------- */
		$this->start_controls_section( 'section_items', [ 'label' => esc_html__( 'لیست سفارشات', 'tekto-core' ) ] );
		$this->add_control( 'items', $sw( esc_html__( 'نمایش', 'tekto-core' ) ) );
		$c = [ 'items' => 'yes' ];
		$this->add_control( 'items_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'لیست سفارشات', 'tekto-core' ), [ 'condition' => $c ] ) );
		$this->add_control( 'items_fold', $sw( esc_html__( 'جمع‌شونده', 'tekto-core' ), 'yes', [ 'condition' => $c ] ) );
		$open( 'items_open', esc_html__( 'حالت اولیه', 'tekto-core' ), $c + [ 'items_fold' => 'yes' ] );
		$this->add_control( 'show_image', $sw( esc_html__( 'تصویر', 'tekto-core' ), 'yes', [ 'condition' => $c, 'separator' => 'before' ] ) );
		$this->add_control( 'image_size', [ 'label' => esc_html__( 'اندازهٔ فایل تصویر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'woocommerce_thumbnail', 'options' => [ 'woocommerce_gallery_thumbnail' => esc_html__( 'کوچک', 'tekto-core' ), 'woocommerce_thumbnail' => esc_html__( 'متوسط', 'tekto-core' ), 'woocommerce_single' => esc_html__( 'بزرگ', 'tekto-core' ) ], 'condition' => $c + [ 'show_image' => 'yes' ] ] );
		$this->add_control( 'show_link', $sw( esc_html__( 'لینک به محصول', 'tekto-core' ), 'yes', [ 'condition' => $c ] ) );
		$this->add_control( 'show_meta', $sw( esc_html__( 'ویژگی‌ها (رنگ، اندازه…)', 'tekto-core' ), 'yes', [ 'condition' => $c ] ) );
		$this->add_control( 'qty_label', $text( esc_html__( 'عنوان تعداد', 'tekto-core' ), esc_html__( 'تعداد :', 'tekto-core' ), [ 'condition' => $c ] ) );
		$this->add_control( 'qty_format', $text( esc_html__( 'قالب تعداد', 'tekto-core' ), esc_html__( '{n} عدد', 'tekto-core' ), [ 'condition' => $c ] ) );
		$this->end_controls_section();

		/* ---------- ارسال ---------- */
		$this->start_controls_section( 'section_ship', [ 'label' => esc_html__( 'مشخصات ارسال', 'tekto-core' ) ] );
		$this->add_control( 'ship_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'مشخصات ارسال', 'tekto-core' ) ) );
		$this->add_control( 'ship_fold', $sw( esc_html__( 'جمع‌شونده', 'tekto-core' ) ) );
		$open( 'ship_open', esc_html__( 'حالت اولیه', 'tekto-core' ), [ 'ship_fold' => 'yes' ] );
		$this->add_control( 'chips_h', [ 'label' => esc_html__( 'برچسب‌های زیر نشانی', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		foreach ( [
			'state'    => [ esc_html__( 'استان', 'tekto-core' ), 'yes' ],
			'city'     => [ esc_html__( 'شهر', 'tekto-core' ), 'yes' ],
			'phone'    => [ esc_html__( 'شماره تماس', 'tekto-core' ), 'yes' ],
			'postcode' => [ esc_html__( 'کد پستی', 'tekto-core' ), '' ],
			'method'   => [ esc_html__( 'روش ارسال', 'tekto-core' ), '' ],
		] as $k => [ $label, $def ] ) {
			$this->add_control( 'chip_' . $k, $sw( $label, $def ) );
			$this->add_control( 'chip_' . $k . '_label', $text( esc_html__( 'متن آن', 'tekto-core' ), $label, [ 'condition' => [ 'chip_' . $k => 'yes' ] ] ) );
		}
		$this->end_controls_section();

		/* ---------- دکمه‌ها ---------- */
		$this->start_controls_section( 'section_buttons', [ 'label' => esc_html__( 'دکمه‌ها', 'tekto-core' ) ] );
		$this->add_control( 'track_text', $text( esc_html__( 'پیگیری سفارش', 'tekto-core' ), esc_html__( 'پیگیری سفارش', 'tekto-core' ) ) );
		$this->add_control( 'track_url', [ 'label' => esc_html__( 'لینک پیگیری', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'placeholder' => esc_html__( 'خالی = صفحهٔ همین سفارش در حساب کاربری', 'tekto-core' ), 'description' => esc_html__( '{id} شناسه، {number} شمارهٔ سفارش و {key} کلید سفارش جایگزین می‌شوند.', 'tekto-core' ) ] );
		$this->icon_control( 'track_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'فلش', 'tekto-core' ), [], Icons::NONE );
		$this->add_control( 'invoice_text', $text( esc_html__( 'فاکتور', 'tekto-core' ), esc_html__( 'مشاهده فاکتور', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->add_control( 'invoice_mode', [ 'label' => esc_html__( 'کار دکمهٔ فاکتور', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'print', 'options' => [ 'print' => esc_html__( 'چاپ / ذخیرهٔ PDF همین صفحه', 'tekto-core' ), 'view' => esc_html__( 'صفحهٔ سفارش در حساب کاربری', 'tekto-core' ), 'url' => esc_html__( 'لینک دلخواه (افزونهٔ فاکتور)', 'tekto-core' ) ] ] );
		$this->add_control( 'invoice_url', $text( esc_html__( 'لینک فاکتور', 'tekto-core' ), '', [ 'placeholder' => 'https://example.com/invoice/?order={id}&key={key}', 'condition' => [ 'invoice_mode' => 'url' ] ] ) );
		$this->icon_control( 'invoice_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'برگه (طرح)', 'tekto-core' ) );
		$this->add_control( 'retry_text', $text( esc_html__( 'پرداخت دوباره', 'tekto-core' ), esc_html__( 'پرداخت دوباره', 'tekto-core' ), [ 'separator' => 'before' ] ) );
		$this->icon_control( 'retry_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'کارت (طرح)', 'tekto-core' ) );
		$this->end_controls_section();

		/* ---------- بدون سفارش / ورود ---------- */
		$this->start_controls_section( 'section_none', [ 'label' => esc_html__( 'سفارش پیدا نشد و ورود', 'tekto-core' ) ] );
		$this->add_control( 'none_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'سفارشی برای نمایش پیدا نشد', 'tekto-core' ) ) );
		$this->add_control( 'none_text', $area( esc_html__( 'توضیح', 'tekto-core' ), esc_html__( 'اگر سفارشی ثبت کرده‌اید، وضعیت آن را از بخش سفارش‌های حساب کاربری ببینید.', 'tekto-core' ) ) );
		$this->add_control( 'none_btn', $text( esc_html__( 'دکمه', 'tekto-core' ), esc_html__( 'بازگشت به فروشگاه', 'tekto-core' ) ) );
		$this->add_control( 'login_title', $text( esc_html__( 'عنوان نیاز به ورود', 'tekto-core' ), esc_html__( 'برای دیدن این سفارش وارد حساب کاربری شوید', 'tekto-core' ), [ 'separator' => 'before', 'description' => esc_html__( 'سفارش مشتری ثبت‌نامی فقط به خود او نمایش داده می‌شود (رفتار ووکامرس).', 'tekto-core' ) ] ) );
		$this->end_controls_section();

		/* ---------- ارقام ---------- */
		$this->start_controls_section( 'section_numbers', [ 'label' => esc_html__( 'قیمت و ارقام', 'tekto-core' ) ] );
		$this->add_control( 'currency_text', $text( esc_html__( 'متن واحد پول', 'tekto-core' ), esc_html__( 'تومان', 'tekto-core' ), [ 'placeholder' => esc_html__( 'خالی = نماد ووکامرس', 'tekto-core' ) ] ) );
		$this->add_control( 'digits', [ 'label' => esc_html__( 'ارقام', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'fa', 'options' => [ 'fa' => esc_html__( 'فارسی', 'tekto-core' ), 'en' => esc_html__( 'انگلیسی', 'tekto-core' ) ] ] );
		$this->add_control( 'thousand_separator', [ 'label' => esc_html__( 'جداکنندهٔ هزارگان', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => '.', 'options' => [ '' => esc_html__( 'تنظیمات ووکامرس', 'tekto-core' ), '.' => esc_html__( 'نقطه (۱.۰۰۰) — طرح', 'tekto-core' ), ',' => esc_html__( 'ویرگول (۱,۰۰۰)', 'tekto-core' ), '٬' => esc_html__( 'جداکنندهٔ فارسی (۱٬۰۰۰)', 'tekto-core' ), ' ' => esc_html__( 'فاصله (۱ ۰۰۰)', 'tekto-core' ), 'none' => esc_html__( 'بدون جداکننده', 'tekto-core' ) ] ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-or';

		/* رنگ‌ها و چیدمان */
		$this->kit_section( 'st_layout', esc_html__( 'رنگ‌ها و چیدمان', 'tekto-core' ) );
		$this->kit_color( 'st_ok', esc_html__( 'رنگ موفق', 'tekto-core' ), $w, '--tk-or-ok' );
		$this->kit_color( 'st_ok_soft', esc_html__( 'رنگ کم‌رنگ موفق (دایرهٔ آیکون)', 'tekto-core' ), $w, '--tk-or-ok-soft' );
		$this->kit_color( 'st_fail', esc_html__( 'رنگ ناموفق', 'tekto-core' ), $w, '--tk-or-fail' );
		$this->kit_color( 'st_fail_soft', esc_html__( 'رنگ کم‌رنگ ناموفق', 'tekto-core' ), $w, '--tk-or-fail-soft' );
		$this->kit_color( 'st_accent', esc_html__( 'رنگ دکمهٔ اصلی', 'tekto-core' ), $w, '--tk-or-accent' );
		$this->kit_color( 'st_text', esc_html__( 'رنگ متن', 'tekto-core' ), $w, '--tk-or-text' );
		$this->kit_color( 'st_muted', esc_html__( 'رنگ متن کم‌رنگ', 'tekto-core' ), $w, '--tk-or-muted' );
		$this->kit_color( 'st_page_bg', esc_html__( 'رنگ پس‌زمینهٔ صفحه', 'tekto-core' ), $w, '--tk-or-page', [ 'description' => esc_html__( 'برای فاصلهٔ دور دایرهٔ آیکون روی خط کادر.', 'tekto-core' ) ] );
		$this->kit_slider( 'st_max', esc_html__( 'حداکثر عرض', 'tekto-core' ), $w, 'max-width', 320, 1600, [ 'px', '%' ], [ 'separator' => 'before' ] );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ بخش‌ها', 'tekto-core' ), $w, '--tk-or-gap: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->end_controls_section();

		/* کادر نتیجه */
		$this->kit_section( 'st_hero', esc_html__( 'کادر نتیجه', 'tekto-core' ) );
		$this->kit_box( 'st_hero_box', $w . ' .tk-or__hero', [ 'border' ] );
		$this->kit_slider( 'st_hero_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $w . ' .tk-or__hero', 'border-width', 0, 6 );
		$this->kit_heading( 'st_badge_h', esc_html__( 'آیکون', 'tekto-core' ) );
		$this->kit_slider( 'st_badge', esc_html__( 'اندازهٔ دایره', 'tekto-core' ), $w, '--tk-or-badge: {{SIZE}}{{UNIT}};', 48, 200 );
		$this->kit_slider( 'st_badge_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w, '--tk-or-badge-icon: {{SIZE}}{{UNIT}};', 16, 140 );
		$this->kit_slider( 'st_badge_ring', esc_html__( 'فاصلهٔ دور دایره', 'tekto-core' ), $w, '--tk-or-ring: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_heading( 'st_title_h', esc_html__( 'عنوان و توضیح', 'tekto-core' ) );
		$this->kit_typo( 'st_title', $w . ' .tk-or__title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-or__title' );
		$this->kit_typo( 'st_hl', $w . ' .tk-or__hl', esc_html__( 'بخش رنگی', 'tekto-core' ) );
		$this->kit_typo( 'st_htext', $w . ' .tk-or__text', esc_html__( 'توضیح', 'tekto-core' ) );
		$this->kit_color( 'st_htext_c', esc_html__( 'رنگ توضیح', 'tekto-core' ), $w . ' .tk-or__text' );
		$this->kit_slider( 'st_htext_w', esc_html__( 'حداکثر عرض توضیح', 'tekto-core' ), $w . ' .tk-or__text', 'max-width', 160, 900 );
		$this->end_controls_section();

		/* خلاصه */
		$this->kit_section( 'st_sum', esc_html__( 'خلاصهٔ سفارش', 'tekto-core' ) );
		$this->kit_box( 'st_sum_box', $w . ' .tk-or__summary' );
		$this->kit_color( 'st_sum_sep', esc_html__( 'رنگ خط جداکننده', 'tekto-core' ), $w . ' .tk-or__summary', '--tk-or-sep' );
		$this->kit_slider( 'st_sum_rgap', esc_html__( 'فاصلهٔ ردیف‌ها (موبایل)', 'tekto-core' ), $w . ' .tk-or__summary', 'row-gap', 0, 40 );
		$this->kit_typo( 'st_sum_l', $w . ' .tk-or__stat-label', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_sum_lc', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-or__stat-label' );
		$this->kit_typo( 'st_sum_v', $w . ' .tk-or__stat-value', esc_html__( 'مقدار', 'tekto-core' ) );
		$this->kit_color( 'st_sum_vc', esc_html__( 'رنگ مقدار', 'tekto-core' ), $w . ' .tk-or__stat-value' );
		$this->end_controls_section();

		/* عنوان بخش‌ها */
		$this->kit_section( 'st_folds', esc_html__( 'عنوان بخش‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_fold_t', $w . ' .tk-or__fold-title' );
		$this->kit_color( 'st_fold_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-or__fold-title' );
		$this->kit_color( 'st_fold_ic', esc_html__( 'رنگ فلش', 'tekto-core' ), $w . ' .tk-or__chev' );
		$this->kit_slider( 'st_fold_is', esc_html__( 'اندازهٔ فلش', 'tekto-core' ), $w . ' .tk-or__chev', 'font-size', 10, 40 );
		$this->end_controls_section();

		/* کالاها */
		$this->kit_section( 'st_items', esc_html__( 'لیست سفارشات', 'tekto-core' ), [ 'items' => 'yes' ] );
		$this->kit_slider( 'st_img', esc_html__( 'اندازهٔ تصویر', 'tekto-core' ), $w, '--tk-or-img: {{SIZE}}{{UNIT}};', 32, 200 );
		$this->kit_dims( 'st_img_r', esc_html__( 'گردی تصویر', 'tekto-core' ), $w . ' .tk-or__thumb', 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_item_gap', esc_html__( 'فاصلهٔ کالاها', 'tekto-core' ), $w . ' .tk-or__list', 'gap', 0, 60 );
		$this->kit_color( 'st_item_div', esc_html__( 'رنگ جداکنندهٔ کالاها', 'tekto-core' ), $w, '--tk-or-item-div' );
		$this->kit_typo( 'st_name', $w . ' .tk-or__name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_color( 'st_name_c', esc_html__( 'رنگ نام', 'tekto-core' ), $w . ' .tk-or__name' );
		$this->kit_typo( 'st_meta', $w . ' .tk-or__meta', esc_html__( 'ویژگی‌ها', 'tekto-core' ) );
		$this->kit_color( 'st_meta_c', esc_html__( 'رنگ ویژگی‌ها', 'tekto-core' ), $w . ' .tk-or__meta' );
		$this->kit_typo( 'st_qty', $w . ' .tk-or__qty', esc_html__( 'تعداد', 'tekto-core' ) );
		$this->kit_typo( 'st_price', $w . ' .tk-or__price .tk-or__amount', esc_html__( 'قیمت', 'tekto-core' ) );
		$this->kit_color( 'st_price_c', esc_html__( 'رنگ قیمت', 'tekto-core' ), $w . ' .tk-or__price .tk-or__amount' );
		$this->kit_typo( 'st_cur', $w . ' .tk-or__currency', esc_html__( 'واحد پول', 'tekto-core' ) );
		$this->end_controls_section();

		/* ارسال */
		$this->kit_section( 'st_ship', esc_html__( 'مشخصات ارسال', 'tekto-core' ) );
		$this->kit_box( 'st_ship_box', $w . ' .tk-or__ship' );
		$this->kit_heading( 'st_addr_h', esc_html__( 'کادر نشانی', 'tekto-core' ) );
		$this->kit_box( 'st_addr_box', $w . ' .tk-or__addr' );
		$this->kit_typo( 'st_addr_name', $w . ' .tk-or__addr-name', esc_html__( 'نام', 'tekto-core' ) );
		$this->kit_typo( 'st_addr_text', $w . ' .tk-or__addr-text', esc_html__( 'نشانی', 'tekto-core' ) );
		$this->kit_color( 'st_addr_text_c', esc_html__( 'رنگ نشانی', 'tekto-core' ), $w . ' .tk-or__addr-text' );
		$this->kit_heading( 'st_chip_h', esc_html__( 'برچسب‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_chip', $w . ' .tk-or__chip' );
		$this->kit_color( 'st_chip_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-or__chip' );
		$this->kit_color( 'st_chip_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w . ' .tk-or__chip', 'background-color' );
		$this->kit_dims( 'st_chip_r', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-or__chip', 'border-radius', [ 'px' ] );
		$this->kit_dims( 'st_chip_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-or__chip', 'padding', [ 'px' ] );
		$this->end_controls_section();

		/* دکمه‌ها */
		$this->kit_section( 'st_btns', esc_html__( 'دکمه‌ها', 'tekto-core' ) );
		$this->add_responsive_control( 'st_btn_align', [
			'label'     => esc_html__( 'جای دکمه‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-text-align-right' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-text-align-left' ],
				'stretch'    => [ 'title' => esc_html__( 'تمام‌عرض', 'tekto-core' ), 'icon' => 'eicon-text-align-justify' ],
			],
			'selectors_dictionary' => [
				'flex-start' => '--tk-or-btn-align: flex-start; --tk-or-btn-grow: 0; --tk-or-btn-max: 210px;',
				'center'     => '--tk-or-btn-align: center; --tk-or-btn-grow: 0; --tk-or-btn-max: 210px;',
				'flex-end'   => '--tk-or-btn-align: flex-end; --tk-or-btn-grow: 0; --tk-or-btn-max: 210px;',
				'stretch'    => '--tk-or-btn-align: stretch; --tk-or-btn-grow: 1; --tk-or-btn-max: none;',
			],
			'selectors' => [ $w . ' .tk-or__actions' => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'st_btn_gap', esc_html__( 'فاصلهٔ دکمه‌ها', 'tekto-core' ), $w . ' .tk-or__actions', 'gap', 0, 40 );
		$this->kit_slider( 'st_btn_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w . ' .tk-or__btn', 'min-height', 32, 80 );
		$this->kit_slider( 'st_btn_w', esc_html__( 'حداقل عرض', 'tekto-core' ), $w . ' .tk-or__btn', 'min-width', 0, 400 );
		$this->kit_dims( 'st_btn_r', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-or__btn', 'border-radius', [ 'px' ] );
		$this->kit_dims( 'st_btn_p', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w . ' .tk-or__btn', 'padding', [ 'px' ] );
		$this->kit_typo( 'st_btn_t', $w . ' .tk-or__btn' );
		$this->kit_slider( 'st_btn_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w . ' .tk-or__btn-icon', 'font-size', 10, 40 );
		$this->start_controls_tabs( 'st_btn_tabs' );
		foreach ( [
			'p'  => [ esc_html__( 'اصلی', 'tekto-core' ), '.tk-or__btn--primary' ],
			'ph' => [ esc_html__( 'اصلی هاور', 'tekto-core' ), '.tk-or__btn--primary:hover' ],
			'g'  => [ esc_html__( 'دوم', 'tekto-core' ), '.tk-or__btn--ghost' ],
			'gh' => [ esc_html__( 'دوم هاور', 'tekto-core' ), '.tk-or__btn--ghost:hover' ],
		] as $k => [ $label, $sel ] ) {
			$this->start_controls_tab( 'st_btn_tab_' . $k, [ 'label' => $label ] );
			$this->kit_color( 'st_btn_' . $k . '_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' ' . $sel );
			$this->kit_color( 'st_btn_' . $k . '_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w . ' ' . $sel, 'background-color' );
			$this->kit_color( 'st_btn_' . $k . '_b', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w . ' ' . $sel, 'border-color' );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* اطلاعات درگاه */
		$this->kit_section( 'st_extra', esc_html__( 'اطلاعات درگاه و افزونه‌ها', 'tekto-core' ), [ 'hooks' => 'yes' ] );
		$this->kit_box( 'st_extra_box', $w . ' .tk-or__extra' );
		$this->kit_typo( 'st_extra_t', $w . ' .tk-or__extra' );
		$this->end_controls_section();
	}

	/* ================= تنظیمات ← پیکربندی ================= */

	/** پیکربندی رندرر از تنظیمات (بدون تنظیمات = پیش‌فرض طرح؛ برای اندپوینت ووکامرس) */
	public static function build_config( array $s ): array {
		$yes = static function ( string $k, string $def = 'yes' ) use ( $s ): bool {
			return 'yes' === ( $s[ $k ] ?? $def );
		};
		$t = static function ( string $k, string $def ) use ( $s ): string {
			return array_key_exists( $k, $s ) ? trim( (string) $s[ $k ] ) : $def;
		};
		$open = static function ( string $k ) use ( $s ): array {
			return [ 'd' => 'no' !== ( $s[ $k ] ?? 'yes' ), 'm' => 'no' !== ( $s[ $k . '_mobile' ] ?? ( $s[ $k ] ?? 'yes' ) ) ];
		};
		$sep = (string) ( $s['thousand_separator'] ?? '.' );
		$fmt = Number_Formatter::from_woocommerce( '' === $sep ? null : ( 'none' === $sep ? '' : $sep ), 'en' !== ( $s['digits'] ?? 'fa' ) );
		$cur = $t( 'currency_text', __( 'تومان', 'tekto-core' ) );
		if ( '' === $cur && function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$cur = html_entity_decode( (string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		}
		$chips = [];
		foreach ( [ 'state' => [ __( 'استان', 'tekto-core' ), 'yes' ], 'city' => [ __( 'شهر', 'tekto-core' ), 'yes' ], 'phone' => [ __( 'شماره تماس', 'tekto-core' ), 'yes' ], 'postcode' => [ __( 'کد پستی', 'tekto-core' ), '' ], 'method' => [ __( 'روش ارسال', 'tekto-core' ), '' ] ] as $k => [ $label, $def ] ) {
			if ( $yes( 'chip_' . $k, $def ) ) {
				$chips[ $k ] = $t( 'chip_' . $k . '_label', $label );
			}
		}
		$track = (array) ( $s['track_url'] ?? [] );

		return [
			'tag'          => in_array( $s['title_tag'] ?? '', [ 'h1', 'h2', 'h3', 'div' ], true ) ? $s['title_tag'] : 'h1',
			'format'       => $fmt->to_array(),
			'pending_fail' => 'success' !== ( $s['pending_mode'] ?? 'failed' ),
			'calendar'     => 'wp' === ( $s['calendar'] ?? '' ) ? 'wp' : 'jalali',
			'date_format'  => $t( 'date_format', 'j F Y' ),
			'count_mode'   => 'lines' === ( $s['count_mode'] ?? '' ) ? 'lines' : 'qty',
			'image_size'   => in_array( $s['image_size'] ?? '', [ 'woocommerce_gallery_thumbnail', 'woocommerce_thumbnail', 'woocommerce_single' ], true ) ? $s['image_size'] : 'woocommerce_thumbnail',
			'invoice_mode' => in_array( $s['invoice_mode'] ?? '', [ 'view', 'url' ], true ) ? $s['invoice_mode'] : 'print',
			'invoice_url'  => trim( (string) ( $s['invoice_url'] ?? '' ) ),
			'track_url'    => trim( (string) ( $track['url'] ?? '' ) ),
			'track_blank'  => ! empty( $track['is_external'] ),
			'chips'        => $chips,
			'open'         => [ 'items' => $open( 'items_open' ), 'ship' => $open( 'ship_open' ) ],
			'parts'        => [
				'hooks'       => $yes( 'hooks' ),
				'amount'      => $yes( 'show_amount' ),
				'number'      => $yes( 'show_number' ),
				'date'        => $yes( 'show_date' ),
				'count'       => $yes( 'show_count' ),
				'items'       => $yes( 'items' ),
				'items_fold'  => $yes( 'items_fold' ),
				'image'       => $yes( 'show_image' ),
				'link'        => $yes( 'show_link' ),
				'meta'        => $yes( 'show_meta' ),
				'ship_fold'   => $yes( 'ship_fold' ),
				'ok_ship'     => $yes( 'ok_ship' ),
				'ok_invoice'  => $yes( 'ok_invoice' ),
				'ok_track'    => $yes( 'ok_track' ),
				'fail_ship'   => $yes( 'fail_ship', '' ),
				'fail_invoice' => $yes( 'fail_invoice', '' ),
				'fail_track'  => $yes( 'fail_track' ),
				'fail_retry'  => $yes( 'fail_retry' ),
			],
			'texts'        => [
				'currency'      => $cur,
				'ok_title'      => $t( 'ok_title', __( 'پرداخت با {موفقیت} انجام شد', 'tekto-core' ) ),
				'ok_text'       => $t( 'ok_text', __( 'می توانید وضعیت سفارش را از بخش پیگیری سفارش ها مشاهده کنید', 'tekto-core' ) ),
				'fail_title'    => $t( 'fail_title', __( 'خرید شما {ناموفق} بود', 'tekto-core' ) ),
				'fail_text'     => $t( 'fail_text', __( 'جهت دریافت جزییات بیشتر ، می توانید وضعیت خرید را درون پنل کاربری ، از قسمت سفارشات مشاهده کنید', 'tekto-core' ) ),
				'amount'        => $t( 'label_amount', __( 'مبلغ پرداختی', 'tekto-core' ) ),
				'number'        => $t( 'label_number', __( 'کد سفارش', 'tekto-core' ) ),
				'number_m'      => $t( 'label_number_m', __( 'کد سفارش شما', 'tekto-core' ) ),
				'prefix'        => $t( 'number_prefix', '#' ),
				'date'          => $t( 'label_date', __( 'تاریخ تراکنش', 'tekto-core' ) ),
				'count'         => $t( 'label_count', __( 'تعداد سفارشات', 'tekto-core' ) ),
				'count_format'  => $t( 'count_format', __( '{n} سفارش', 'tekto-core' ) ),
				'items'         => $t( 'items_title', __( 'لیست سفارشات', 'tekto-core' ) ),
				'qty_label'     => $t( 'qty_label', __( 'تعداد :', 'tekto-core' ) ),
				'qty_format'    => $t( 'qty_format', __( '{n} عدد', 'tekto-core' ) ),
				'ship'          => $t( 'ship_title', __( 'مشخصات ارسال', 'tekto-core' ) ),
				'track'         => $t( 'track_text', __( 'پیگیری سفارش', 'tekto-core' ) ),
				'invoice'       => $t( 'invoice_text', __( 'مشاهده فاکتور', 'tekto-core' ) ),
				'retry'         => $t( 'retry_text', __( 'پرداخت دوباره', 'tekto-core' ) ),
				'none_title'    => $t( 'none_title', __( 'سفارشی برای نمایش پیدا نشد', 'tekto-core' ) ),
				'none_text'     => $t( 'none_text', __( 'اگر سفارشی ثبت کرده‌اید، وضعیت آن را از بخش سفارش‌های حساب کاربری ببینید.', 'tekto-core' ) ),
				'none_btn'      => $t( 'none_btn', __( 'بازگشت به فروشگاه', 'tekto-core' ) ),
				'login_title'   => $t( 'login_title', __( 'برای دیدن این سفارش وارد حساب کاربری شوید', 'tekto-core' ) ),
			],
			'icons'        => [
				'ok'      => self::icon( $s, 'ok_icon', 'rosette-check' ),
				'fail'    => self::icon( $s, 'fail_icon', 'rosette-x' ),
				'none'    => Icons::design( 'info' ),
				'track'   => self::icon( $s, 'track_icon', 'arrow-right', Icons::NONE ),
				'invoice' => self::icon( $s, 'invoice_icon', 'file-text' ),
				'retry'   => self::icon( $s, 'retry_icon', 'credit-card' ),
				'chevron' => Icons::design( 'chevron-down' ),
			],
		];
	}

	/* ================= خروجی ================= */

	protected function render(): void {
		try {
			$this->render_result();
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core order result: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'نمایش نتیجهٔ سفارش با خطا روبه‌رو شد.', 'tekto-core' ) );
		}
	}

	private function render_result(): void {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}
		$s   = $this->get_settings_for_display();
		$cfg = self::build_config( $s );
		$r   = new Renderer( $cfg );

		if ( $this->is_edit_mode() ) {
			$state = (string) ( $s['editor_state'] ?? 'success' );
			echo $this->editor_hint(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			if ( 'none' === $state ) {
				echo $r->none( self::shop_url() ); // phpcs:ignore WordPress.Security.EscapeOutput
			} elseif ( 'login' === $state ) {
				echo $r->gate( 'login', '<p class="tk-or__gate-note">' . esc_html__( '(فرم ورود ووکامرس اینجا نمایش داده می‌شود.)', 'tekto-core' ) . '</p>' ); // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo $r->page( Result::sample( 'failed' === $state ) + [ 'track_url' => '#', 'invoice_url' => '#' ], [ '', '' ] ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			return;
		}

		echo self::output( $cfg ); // phpcs:ignore WordPress.Security.EscapeOutput -- built by Renderer.
	}

	/** خروجی سایت برای یک پیکربندی (ویجت یا اندپوینت ووکامرس) */
	public static function output( array $cfg ): string {
		$r   = new Renderer( $cfg );
		$res = Result::resolve();
		$o   = $res['order'];
		if ( 'login' === $res['status'] && $o ) {
			ob_start();
			woocommerce_login_form( [ 'redirect' => self::current_url( $o ) ] );
			return $r->gate( 'login', (string) ob_get_clean() );
		}
		if ( 'verify' === $res['status'] && $o ) {
			ob_start();
			wc_get_template( 'checkout/form-verify-email.php', [ 'failed_submission' => $res['failed_verify'], 'verify_url' => self::current_url( $o ) ] );
			return $r->gate( 'verify', (string) ob_get_clean() );
		}
		if ( 'ok' !== $res['status'] || ! $o ) {
			return $r->none( self::shop_url() );
		}
		$view = Result::view( $o, (bool) $cfg['pending_fail'] );
		$view['track_url']   = self::fill( (string) $cfg['track_url'], $o );
		$view['invoice_url'] = 'url' === $cfg['invoice_mode'] ? self::fill( (string) $cfg['invoice_url'], $o ) : '';
		if ( '' === $view['track_url'] ) {
			$view['track_url'] = $view['customer'] ? $view['view_url'] : ( function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : '' );
		}
		if ( ! empty( $res['preview'] ) ) {
			// قلاب‌ها (پیکسل خرید و…) برای مدیر اجرا نمی‌شوند
			$note = '<div class="tk-editor-notice tk-or__hint">' . esc_html__( 'پیش‌نمایش مدیر فروشگاه: مشتری همین صفحه را می‌بیند. اطلاعات افزونه‌ها و درگاه (مثل شمارهٔ حساب) در پیش‌نمایش اجرا نمی‌شوند.', 'tekto-core' ) . '</div>';

			return $note . $r->page( $view, [ '', '' ] );
		}
		$hooks = Result::hooks( $o );
		if ( empty( $cfg['parts']['hooks'] ) ) {
			$hooks[1] = '';
		}

		return $r->page( $view, $hooks );
	}

	private static function current_url( $order ): string {
		$mine = Result::url_for( $order );

		return '' !== $mine ? $mine : (string) $order->get_checkout_order_received_url();
	}

	private static function shop_url(): string {
		return function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}

	private static function fill( string $url, $order ): string {
		if ( '' === $url ) {
			return '';
		}

		return str_replace( [ '{id}', '{number}', '{key}' ], [ rawurlencode( (string) $order->get_id() ), rawurlencode( (string) $order->get_order_number() ), rawurlencode( (string) $order->get_order_key() ) ], $url );
	}

	/** راهنمای ویرایشگر: آیا این برگه صفحهٔ نتیجه است */
	private function editor_hint(): string {
		$page = Result::page_id();
		$here = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		if ( $page && $page === $here ) {
			return '';
		}
		$msg = $page
			? sprintf( /* translators: %s page title */ __( 'صفحهٔ نتیجهٔ سفارش الان برگهٔ «%s» است و مشتری به این برگه نمی‌آید. تغییر: ووکامرس › پیکربندی › پیشرفته › «نتیجهٔ سفارش (تکتو)».', 'tekto-core' ), get_the_title( $page ) )
			: __( 'این برگه بعد از ذخیره (با وضعیت منتشرشده) خودکار صفحهٔ نتیجهٔ سفارش ووکامرس می‌شود.', 'tekto-core' );

		return '<div class="tk-editor-notice tk-or__hint">' . esc_html( $msg ) . '</div>';
	}
}
