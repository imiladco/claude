<?php
namespace Tekto_Core\Widgets\Site_Header;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Header\Categories;
use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوای «هدر سایت».
 */
trait Controls {

	private function icon_control( string $id, string $label, string $design_label, array $condition = [], string $default = Icons::DESIGN, bool $none = true ): void {
		$opts = [ Icons::DESIGN => $design_label, Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ) ];
		if ( $none ) {
			$opts[ Icons::NONE ] = esc_html__( 'بدون آیکون', 'tekto-core' );
		}
		$this->add_control( $id . '_type', [ 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => $default, 'options' => $opts, 'condition' => $condition ] );
		$this->add_control( $id, [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => $condition + [ $id . '_type' => Icons::CUSTOM ] ] );
	}

	private function content_controls(): void {
		$text = static function ( string $label, string $default, array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ];
		};
		$sw = static function ( string $label, string $default = 'yes', array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::SWITCHER, 'default' => $default ];
		};
		$num = static function ( string $label, int $default, int $min, int $max, array $extra = [] ): array {
			return $extra + [ 'label' => $label, 'type' => Controls_Manager::NUMBER, 'default' => $default, 'min' => $min, 'max' => $max ];
		};

		/* ---------- کلی ---------- */
		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'هدر', 'tekto-core' ) ] );
		$this->add_control( 'bp', [
			'label'       => esc_html__( 'چیدمان موبایل از', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'tablet',
			'options'     => [ 'tablet' => esc_html__( 'تبلت و کوچک‌تر', 'tekto-core' ), 'mobile' => esc_html__( 'فقط موبایل', 'tekto-core' ) ],
			'description' => esc_html__( 'هدر دسکتاپ برای جا شدن همهٔ بخش‌ها حدود ۱۱۰۰ پیکسل عرض لازم دارد.', 'tekto-core' ),
		] );
		$this->add_control( 'editor_state', [
			'label'       => esc_html__( 'نمایش در ویرایشگر', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => '',
			'separator'   => 'before',
			'options'     => [
				''               => esc_html__( 'بسته (عادی)', 'tekto-core' ),
				'mega'           => esc_html__( 'دسته‌بندی کالاها باز', 'tekto-core' ),
				'search'         => esc_html__( 'جستجو: پرطرفدار', 'tekto-core' ),
				'search_history' => esc_html__( 'جستجو: اخیر', 'tekto-core' ),
				'search_loading' => esc_html__( 'جستجو: در حال جستجو', 'tekto-core' ),
				'search_results' => esc_html__( 'جستجو: نتیجه', 'tekto-core' ),
				'search_empty'   => esc_html__( 'جستجو: بدون نتیجه', 'tekto-core' ),
				'cart'           => esc_html__( 'سبد خرید باز', 'tekto-core' ),
				'cart_empty'     => esc_html__( 'سبد خرید خالی', 'tekto-core' ),
				'account'        => esc_html__( 'منوی حساب کاربری', 'tekto-core' ),
				'm_cats'         => esc_html__( 'موبایل: دسته‌بندی', 'tekto-core' ),
				'm_sub'          => esc_html__( 'موبایل: زیردسته‌ها', 'tekto-core' ),
			],
			'description' => esc_html__( 'فقط برای استایل‌دادن؛ در سایت همه بسته‌اند. حالت‌های موبایل را در نمای موبایل ویرایشگر ببینید.', 'tekto-core' ),
		] );
		$this->add_control( 'motion', $sw( esc_html__( 'انیمیشن‌ها', 'tekto-core' ), 'yes', [
			'separator'   => 'before',
			'description' => esc_html__( 'باز و بسته شدن نرم لایه‌ها، ورود پله‌ای آیتم‌ها و ریزحرکت‌ها. برای کاربرانی که «کاهش حرکت» را در دستگاه روشن کرده‌اند همیشه خاموش است.', 'tekto-core' ),
		] ) );
		$this->add_control( 'editor_user', [ 'label' => esc_html__( 'کاربر در ویرایشگر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'guest', 'options' => [ 'guest' => esc_html__( 'مهمان', 'tekto-core' ), 'user' => esc_html__( 'واردشده', 'tekto-core' ) ] ] );
		$this->end_controls_section();

		/* ---------- لوگو ---------- */
		$this->start_controls_section( 'section_logo', [ 'label' => esc_html__( 'لوگو', 'tekto-core' ) ] );
		$this->add_control( 'logo', [ 'label' => esc_html__( 'تصویر لوگو', 'tekto-core' ), 'type' => Controls_Manager::MEDIA, 'description' => esc_html__( 'خالی = لوگوی سایت (سفارشی‌سازی › هویت سایت)، وگرنه نام سایت.', 'tekto-core' ) ] );
		$this->add_control( 'logo_mobile', [ 'label' => esc_html__( 'لوگوی موبایل (اختیاری)', 'tekto-core' ), 'type' => Controls_Manager::MEDIA ] );
		$this->add_control( 'logo_link', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::URL, 'placeholder' => esc_html__( 'خالی = صفحهٔ اصلی', 'tekto-core' ), 'dynamic' => [ 'active' => true ] ] );
		$this->add_control( 'logo_alt', $text( esc_html__( 'متن جایگزین', 'tekto-core' ), '', [ 'placeholder' => esc_html__( 'خالی = نام سایت', 'tekto-core' ) ] ) );
		$this->end_controls_section();

		/* ---------- دسته‌بندی ---------- */
		$this->start_controls_section( 'section_cats', [ 'label' => esc_html__( 'دسته‌بندی کالاها', 'tekto-core' ) ] );
		$this->add_control( 'cats', $sw( esc_html__( 'نمایش', 'tekto-core' ) ) );
		$c = [ 'cats' => 'yes' ];
		$this->add_control( 'cats_label', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'دسته بندی کالا ها', 'tekto-core' ), [ 'condition' => $c ] ) );
		$this->icon_control( 'cats_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'چهارخانه (طرح)', 'tekto-core' ), $c );
		$this->add_control( 'cats_trigger', [ 'label' => esc_html__( 'باز شدن', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'hover', 'options' => [ 'hover' => esc_html__( 'با نگه داشتن نشانگر', 'tekto-core' ), 'click' => esc_html__( 'با کلیک', 'tekto-core' ) ], 'condition' => $c ] );
		$this->add_control( 'cats_source', [ 'label' => esc_html__( 'منبع', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'terms', 'separator' => 'before', 'options' => [ 'terms' => esc_html__( 'دسته‌های محصول ووکامرس', 'tekto-core' ), 'menu' => esc_html__( 'فهرست (منوی) وردپرس', 'tekto-core' ) ], 'condition' => $c ] );
		$this->add_control( 'cats_menu', [ 'label' => esc_html__( 'فهرست', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => self::menu_options(), 'description' => esc_html__( 'سطح ۱ = دسته، سطح ۲ = گروه (عنوان نارنجی)، سطح ۳ = لینک‌ها. تصویر از دستهٔ محصولی که آیتم به آن لینک است.', 'tekto-core' ), 'condition' => $c + [ 'cats_source' => 'menu' ] ] );
		$t = $c + [ 'cats_source' => 'terms' ];
		$this->add_control( 'cats_include', [ 'label' => esc_html__( 'فقط این دسته‌ها (به همین ترتیب)', 'tekto-core' ), 'type' => Controls_Manager::SELECT2, 'multiple' => true, 'label_block' => true, 'options' => Categories::options(), 'description' => esc_html__( 'خالی = همهٔ دسته‌های اصلی. زیردسته‌ها گروه‌ها و نوه‌ها لینک‌ها می‌شوند.', 'tekto-core' ), 'condition' => $t ] );
		$this->add_control( 'cats_exclude', [ 'label' => esc_html__( 'به‌جز این دسته‌ها', 'tekto-core' ), 'type' => Controls_Manager::SELECT2, 'multiple' => true, 'label_block' => true, 'options' => Categories::options(), 'condition' => $t ] );
		$this->add_control( 'cats_orderby', [ 'label' => esc_html__( 'ترتیب', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'menu_order', 'options' => [ 'menu_order' => esc_html__( 'ترتیب ووکامرس (کشیدن و رها کردن)', 'tekto-core' ), 'name' => esc_html__( 'نام', 'tekto-core' ), 'count' => esc_html__( 'بیشترین محصول', 'tekto-core' ) ], 'condition' => $t ] );
		$this->add_control( 'cats_hide_empty', $sw( esc_html__( 'پنهان کردن دسته‌های خالی', 'tekto-core' ), 'yes', [ 'condition' => $t ] ) );
		$this->add_control( 'cats_limit', $num( esc_html__( 'تعداد دسته‌ها (۰ = همه)', 'tekto-core' ), 0, 0, 50, [ 'condition' => $t ] ) );
		$this->add_control( 'cats_groups', $num( esc_html__( 'تعداد گروه هر دسته (۰ = همه)', 'tekto-core' ), 0, 0, 30, [ 'condition' => $t ] ) );
		$this->add_control( 'cats_links', $num( esc_html__( 'تعداد لینک هر گروه (۰ = همه)', 'tekto-core' ), 6, 0, 50, [ 'condition' => $t ] ) );
		$this->add_control( 'cats_images', $sw( esc_html__( 'تصویر دسته‌ها', 'tekto-core' ), 'yes', [ 'separator' => 'before', 'condition' => $c ] ) );
		$this->add_control( 'cats_all', $text( esc_html__( 'لینک «همه»', 'tekto-core' ), esc_html__( 'همه کالا های {name}', 'tekto-core' ), [ 'description' => esc_html__( '{name} = نام دسته. خالی = بدون لینک.', 'tekto-core' ), 'condition' => $c ] ) );
		$this->add_control( 'cats_mobile', $sw( esc_html__( 'در منوی موبایل', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'دکمهٔ همبرگری و «دسته‌بندی» نوار پایین فهرست دسته‌ها را باز می‌کنند.', 'tekto-core' ), 'condition' => $c ] ) );
		$this->end_controls_section();

		/* ---------- جستجو ---------- */
		$this->start_controls_section( 'section_search', [ 'label' => esc_html__( 'جستجو', 'tekto-core' ) ] );
		$this->add_control( 'search', $sw( esc_html__( 'نمایش', 'tekto-core' ) ) );
		$s = [ 'search' => 'yes' ];
		$this->add_control( 'search_placeholder', $text( esc_html__( 'متن راهنما', 'tekto-core' ), esc_html__( 'دنبال چه محصولی می گردی؟', 'tekto-core' ), [ 'condition' => $s ] ) );
		$this->add_control( 'search_hint', $text( esc_html__( 'متن هنگام نگه داشتن نشانگر', 'tekto-core' ), esc_html__( 'برای جستجو کلیک کنید', 'tekto-core' ), [ 'condition' => $s, 'description' => esc_html__( 'با نگه داشتن نشانگر یا فوکوس روی فیلد هدر، متن فعلی با انیمیشن جایش را به این می‌دهد. خالی = بدون تغییر.', 'tekto-core' ) ] ) );
		$this->add_control( 'search_rotate', $sw( esc_html__( 'چرخش متن راهنما', 'tekto-core' ), 'yes', [ 'condition' => $s, 'description' => esc_html__( 'متن فیلد هدر بین متن راهنما و جستجوهای پرطرفدار جابه‌جا می‌شود.', 'tekto-core' ) ] ) );
		$this->add_control( 'search_rotate_text', $text( esc_html__( 'قالب متن چرخشی', 'tekto-core' ), esc_html__( 'جستجو برای «{term}»', 'tekto-core' ), [ 'condition' => $s + [ 'search_rotate' => 'yes' ], 'description' => esc_html__( '{term} = عبارت پرطرفدار', 'tekto-core' ) ] ) );
		$this->add_control( 'search_rotate_ms', $num( esc_html__( 'فاصلهٔ چرخش (میلی‌ثانیه)', 'tekto-core' ), 3200, 1500, 10000, [ 'condition' => $s + [ 'search_rotate' => 'yes' ], 'step' => 100 ] ) );
		$this->add_control( 'search_min', $num( esc_html__( 'شروع جستجو از چند حرف', 'tekto-core' ), 2, 1, 5, [ 'condition' => $s ] ) );
		$this->add_control( 'search_count', $num( esc_html__( 'تعداد پیشنهاد', 'tekto-core' ), 6, 1, 12, [ 'condition' => $s ] ) );
		$this->add_control( 'search_in', $text( esc_html__( 'پیشوند دسته', 'tekto-core' ), esc_html__( 'در دسته', 'tekto-core' ), [ 'condition' => $s ] ) );
		$this->add_control( 'search_target', [ 'label' => esc_html__( 'صفحهٔ نتیجه (Enter)', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'shop', 'options' => [ 'shop' => esc_html__( 'فروشگاه با جستجو (قالب فروشگاه می‌ماند)', 'tekto-core' ), 'wp' => esc_html__( 'جستجوی وردپرس', 'tekto-core' ), 'custom' => esc_html__( 'نشانی دلخواه', 'tekto-core' ) ], 'condition' => $s ] );
		$this->add_control( 'search_url', $text( esc_html__( 'نشانی', 'tekto-core' ), '', [ 'placeholder' => 'https://example.com/search/?q={q}', 'description' => esc_html__( '{q} = عبارت جستجو.', 'tekto-core' ), 'condition' => $s + [ 'search_target' => 'custom' ] ] ) );

		$this->add_control( 'history_h', [ 'label' => esc_html__( 'جستجوهای اخیر', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'condition' => $s ] );
		$this->add_control( 'history', $sw( esc_html__( 'نمایش', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'فقط روی دستگاه خود بازدیدکننده نگه داشته می‌شود.', 'tekto-core' ), 'condition' => $s ] ) );
		$h = $s + [ 'history' => 'yes' ];
		$this->add_control( 'history_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'جستجو های اخیر', 'tekto-core' ), [ 'condition' => $h ] ) );
		$this->add_control( 'history_clear', $text( esc_html__( 'حذف همه', 'tekto-core' ), esc_html__( 'حذف همه', 'tekto-core' ), [ 'condition' => $h ] ) );
		$this->add_control( 'history_more', $text( esc_html__( 'بارگذاری بیشتر', 'tekto-core' ), esc_html__( 'بارگذاری بیشتر', 'tekto-core' ), [ 'condition' => $h ] ) );
		$this->add_control( 'history_page', $num( esc_html__( 'تعداد در هر بار', 'tekto-core' ), 3, 1, 20, [ 'condition' => $h ] ) );
		$this->add_control( 'history_max', $num( esc_html__( 'حداکثر نگه‌داری', 'tekto-core' ), 15, 1, 50, [ 'condition' => $h ] ) );

		$this->add_control( 'popular_h', [ 'label' => esc_html__( 'جستجوهای پرطرفدار', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'condition' => $s ] );
		$this->add_control( 'popular_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'جستجو های پرطرفدار', 'tekto-core' ), [ 'condition' => $s ] ) );
		$rep = new Repeater();
		$rep->add_control( 'text', [ 'label' => esc_html__( 'عبارت', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ] );
		$rep->add_control( 'link', [ 'label' => esc_html__( 'لینک (اختیاری)', 'tekto-core' ), 'type' => Controls_Manager::URL, 'placeholder' => esc_html__( 'خالی = جستجوی همین عبارت', 'tekto-core' ), 'dynamic' => [ 'active' => true ] ] );
		$this->add_control( 'popular', [
			'label'       => esc_html__( 'عبارت‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ text }}}',
			'default'     => array_map( static function ( $t ) {
				return [ 'text' => $t ];
			}, [ __( 'مولتی‌متر دیجیتال', 'tekto-core' ), __( 'سیم و کابل برق', 'tekto-core' ), __( 'کنتاکتور اشنایدر', 'tekto-core' ), __( 'لامپ LED', 'tekto-core' ), __( 'انبردست عایق برق', 'tekto-core' ) ] ),
			'condition'   => $s,
		] );
		$this->add_control( 'popular_always', $sw( esc_html__( 'همراه جستجوهای اخیر هم', 'tekto-core' ), '', [ 'description' => esc_html__( 'طرح: وقتی سابقه هست فقط «اخیر» دیده می‌شود.', 'tekto-core' ), 'condition' => $s ] ) );

		$this->add_control( 'banner_h', [ 'label' => esc_html__( 'بنر', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'condition' => $s ] );
		$this->add_control( 'banner', $sw( esc_html__( 'نمایش', 'tekto-core' ), 'yes', [ 'condition' => $s ] ) );
		$this->add_control( 'banner_source', [
			'label'     => esc_html__( 'محتوای بنر', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'design',
			'options'   => [ 'design' => esc_html__( 'طرح آماده', 'tekto-core' ), 'template' => esc_html__( 'قالب المنتور', 'tekto-core' ) ],
			'condition' => $s + [ 'banner' => 'yes' ],
		] );
		$this->add_control( 'banner_template', [
			'label'       => esc_html__( 'قالب', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => self::template_options(),
			'default'     => '',
			'label_block' => true,
			'condition'   => $s + [ 'banner' => 'yes', 'banner_source' => 'template' ],
			'description' => esc_html__( 'از «قالب‌ها ← قالب‌های ذخیره‌شده» یک قالب (بخش یا کانتینر) بسازید. عرض بنر همان عرض پنجرهٔ جستجوست: ۵۴۰ پیکسل دسکتاپ و تمام‌عرض در موبایل. ویجت‌های پویا (اسلایدر، شمارش معکوس و…) هم کار می‌کنند.', 'tekto-core' ),
		] );
		$b = $s + [ 'banner' => 'yes', 'banner_source' => 'design' ];
		$this->add_control( 'banner_image', [ 'label' => esc_html__( 'تصویر', 'tekto-core' ), 'type' => Controls_Manager::MEDIA, 'condition' => $b ] );
		$this->add_control( 'banner_title', [ 'label' => esc_html__( 'متن', 'tekto-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => esc_html__( '{ابزار حرفه‌ای}، برای اجرای بی‌نقص هر پروژه', 'tekto-core' ), 'description' => esc_html__( 'متن داخل { } پررنگ می‌شود.', 'tekto-core' ), 'condition' => $b ] );
		$this->add_control( 'banner_btn', $text( esc_html__( 'دکمه', 'tekto-core' ), esc_html__( 'خرید کن!', 'tekto-core' ), [ 'condition' => $b ] ) );
		$this->icon_control( 'banner_icon', esc_html__( 'آیکون دکمه', 'tekto-core' ), esc_html__( 'فروشگاه (طرح)', 'tekto-core' ), $b );
		$this->add_control( 'banner_link', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'condition' => $b ] );

		$this->add_control( 'empty_h', [ 'label' => esc_html__( 'بدون نتیجه', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before', 'condition' => $s ] );
		$this->add_control( 'empty_image', [ 'label' => esc_html__( 'تصویر', 'tekto-core' ), 'type' => Controls_Manager::MEDIA, 'description' => esc_html__( 'خالی = تصویر طرح.', 'tekto-core' ), 'condition' => $s ] );
		$this->add_control( 'empty_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'کالای مورد نظر شما موجود نمی باشد', 'tekto-core' ), [ 'condition' => $s ] ) );
		$this->add_control( 'empty_text', [ 'label' => esc_html__( 'توضیح', 'tekto-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3, 'default' => esc_html__( 'جستجوی شما باید شامل کلمات کلیدی باشد ، اگر مایلید به صفحه محصولات رجوع کنید تا از طریق فیلتر ها محصول مورد نظر خود را بیابید', 'tekto-core' ), 'condition' => $s ] );
		$this->add_control( 'empty_btn', $text( esc_html__( 'دکمه', 'tekto-core' ), esc_html__( 'کالا های مشابه', 'tekto-core' ), [ 'condition' => $s ] ) );
		$this->add_control( 'empty_link', [ 'label' => esc_html__( 'لینک دکمه', 'tekto-core' ), 'type' => Controls_Manager::URL, 'placeholder' => esc_html__( 'خالی = صفحهٔ فروشگاه', 'tekto-core' ), 'dynamic' => [ 'active' => true ], 'condition' => $s ] );
		$this->end_controls_section();

		/* ---------- سبد خرید ---------- */
		$this->start_controls_section( 'section_cart', [ 'label' => esc_html__( 'سبد خرید', 'tekto-core' ) ] );
		$this->add_control( 'cart', $sw( esc_html__( 'نمایش', 'tekto-core' ) ) );
		$k = [ 'cart' => 'yes' ];
		$this->icon_control( 'cart_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'فروشگاه (طرح)', 'tekto-core' ), $k );
		$this->add_control( 'cart_open', [ 'label' => esc_html__( 'سبد کوچک', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'hover', 'options' => [ 'hover' => esc_html__( 'با نگه داشتن نشانگر', 'tekto-core' ), 'click' => esc_html__( 'با کلیک', 'tekto-core' ), 'link' => esc_html__( 'بدون سبد کوچک (رفتن به سبد)', 'tekto-core' ) ], 'condition' => $k ] );
		$this->add_control( 'cart_count_mode', [ 'label' => esc_html__( 'شمارنده', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'qty', 'options' => [ 'qty' => esc_html__( 'مجموع تعداد کالاها', 'tekto-core' ), 'lines' => esc_html__( 'تعداد ردیف‌ها', 'tekto-core' ) ], 'condition' => $k ] );
		$this->add_control( 'cart_zero', $sw( esc_html__( 'شمارندهٔ صفر', 'tekto-core' ), 'yes', [ 'condition' => $k ] ) );
		$kp = $k + [ 'cart_open!' => 'link' ];
		$this->add_control( 'cart_title', $text( esc_html__( 'عنوان', 'tekto-core' ), esc_html__( 'سبد خرید شما', 'tekto-core' ), [ 'separator' => 'before', 'condition' => $kp ] ) );
		$this->add_control( 'cart_pill', $text( esc_html__( 'برچسب تعداد', 'tekto-core' ), esc_html__( '{n} محصول', 'tekto-core' ), [ 'description' => esc_html__( '{n} = تعداد. خالی = بدون برچسب.', 'tekto-core' ), 'condition' => $kp ] ) );
		$this->add_control( 'cart_old', $sw( esc_html__( 'قیمت قبل از تخفیف', 'tekto-core' ), 'yes', [ 'condition' => $kp ] ) );
		$this->add_control( 'cart_badge', $text( esc_html__( 'برچسب تخفیف', 'tekto-core' ), '%{percent}', [ 'description' => esc_html__( '{percent} = درصد. خالی = بدون برچسب.', 'tekto-core' ), 'condition' => $kp + [ 'cart_old' => 'yes' ] ] ) );
		$this->add_control( 'cart_price', [ 'label' => esc_html__( 'قیمت هر ردیف', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'line', 'options' => [ 'line' => esc_html__( 'جمع ردیف (قیمت × تعداد)', 'tekto-core' ), 'unit' => esc_html__( 'قیمت واحد', 'tekto-core' ) ], 'condition' => $kp ] );
		$this->add_control( 'cart_total', $text( esc_html__( 'عنوان مبلغ', 'tekto-core' ), esc_html__( 'مبلغ نهایی پرداخت:', 'tekto-core' ), [ 'condition' => $kp ] ) );
		$this->add_control( 'cart_btn', $text( esc_html__( 'دکمه', 'tekto-core' ), esc_html__( 'تکمیل خرید', 'tekto-core' ), [ 'condition' => $kp ] ) );
		$this->add_control( 'cart_btn_to', [ 'label' => esc_html__( 'دکمه می‌رود به', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'checkout', 'options' => [ 'checkout' => esc_html__( 'تسویه حساب', 'tekto-core' ), 'cart' => esc_html__( 'سبد خرید', 'tekto-core' ) ], 'condition' => $kp ] );
		$this->add_control( 'cart_empty', $text( esc_html__( 'متن سبد خالی', 'tekto-core' ), esc_html__( 'سبد خرید شما خالی است.', 'tekto-core' ), [ 'condition' => $kp ] ) );
		$this->add_control( 'cart_empty_btn', $text( esc_html__( 'دکمهٔ سبد خالی', 'tekto-core' ), esc_html__( 'مشاهده محصولات', 'tekto-core' ), [ 'condition' => $kp ] ) );
		$this->add_control( 'currency_text', $text( esc_html__( 'واحد پول', 'tekto-core' ), esc_html__( 'تومان', 'tekto-core' ), [ 'separator' => 'before', 'condition' => $k ] ) );
		$this->add_control( 'digits', [ 'label' => esc_html__( 'ارقام', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'fa', 'options' => [ 'fa' => esc_html__( 'فارسی', 'tekto-core' ), 'en' => esc_html__( 'لاتین', 'tekto-core' ) ], 'condition' => $k ] );
		$this->add_control( 'thousand_separator', $text( esc_html__( 'جداکنندهٔ هزارگان', 'tekto-core' ), '.', [ 'label_block' => false, 'condition' => $k ] ) );
		$this->end_controls_section();

		/* ---------- حساب کاربری ---------- */
		$this->start_controls_section( 'section_account', [ 'label' => esc_html__( 'حساب کاربری', 'tekto-core' ) ] );
		$this->add_control( 'account', $sw( esc_html__( 'نمایش', 'tekto-core' ) ) );
		$a = [ 'account' => 'yes' ];
		$this->icon_control( 'account_icon', esc_html__( 'آیکون', 'tekto-core' ), esc_html__( 'کاربر (طرح)', 'tekto-core' ), $a );
		$this->add_control( 'account_label', $text( esc_html__( 'عنوان کوچک', 'tekto-core' ), esc_html__( 'حساب کاربری', 'tekto-core' ), [ 'condition' => $a ] ) );
		$this->add_control( 'account_guest', $text( esc_html__( 'متن مهمان', 'tekto-core' ), esc_html__( 'ورود یا عضویت', 'tekto-core' ), [ 'condition' => $a ] ) );
		$this->add_control( 'account_login', [ 'label' => esc_html__( 'لینک ورود', 'tekto-core' ), 'type' => Controls_Manager::URL, 'placeholder' => esc_html__( 'خالی = حساب کاربری ووکامرس', 'tekto-core' ), 'dynamic' => [ 'active' => true ], 'condition' => $a ] );
		$this->add_control( 'account_name', [ 'label' => esc_html__( 'نام کاربر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'full', 'options' => [ 'full' => esc_html__( 'نام و نام خانوادگی', 'tekto-core' ), 'first' => esc_html__( 'نام', 'tekto-core' ), 'display' => esc_html__( 'نام نمایشی', 'tekto-core' ) ], 'condition' => $a ] );
		$this->add_control( 'account_open', [ 'label' => esc_html__( 'منوی کاربر واردشده', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'hover', 'options' => [ 'hover' => esc_html__( 'با نگه داشتن نشانگر', 'tekto-core' ), 'click' => esc_html__( 'با کلیک', 'tekto-core' ), 'link' => esc_html__( 'بدون منو (رفتن به حساب)', 'tekto-core' ) ], 'condition' => $a ] );

		$rep = new Repeater();
		$rep->add_control( 'text', [ 'label' => esc_html__( 'متن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ] );
		$rep->add_control( 'icon_key', [ 'label' => esc_html__( 'آیکون', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'bag', 'options' => [ 'bag' => esc_html__( 'کیف خرید', 'tekto-core' ), 'map-pin' => esc_html__( 'نشانی', 'tekto-core' ), 'heart' => esc_html__( 'قلب', 'tekto-core' ), 'user' => esc_html__( 'کاربر', 'tekto-core' ), 'file-text' => esc_html__( 'سند', 'tekto-core' ), 'credit-card' => esc_html__( 'کارت', 'tekto-core' ), 'message' => esc_html__( 'پیام', 'tekto-core' ), 'custom' => esc_html__( 'دلخواه', 'tekto-core' ), 'none' => esc_html__( 'بدون آیکون', 'tekto-core' ) ] ] );
		$rep->add_control( 'icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ 'icon_key' => 'custom' ] ] );
		$rep->add_control( 'to', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'orders', 'options' => [ 'dashboard' => esc_html__( 'پیشخوان حساب', 'tekto-core' ), 'orders' => esc_html__( 'سفارش‌ها', 'tekto-core' ), 'edit-address' => esc_html__( 'آدرس‌ها', 'tekto-core' ), 'edit-account' => esc_html__( 'جزئیات حساب', 'tekto-core' ), 'downloads' => esc_html__( 'دانلودها', 'tekto-core' ), 'custom' => esc_html__( 'نشانی دلخواه', 'tekto-core' ) ] ] );
		$rep->add_control( 'url', [ 'label' => esc_html__( 'نشانی', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'condition' => [ 'to' => 'custom' ] ] );
		$this->add_control( 'account_items', [
			'label'       => esc_html__( 'آیتم‌های منو', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ text }}}',
			'separator'   => 'before',
			'default'     => [
				[ 'text' => __( 'سفارش ها', 'tekto-core' ), 'icon_key' => 'bag', 'to' => 'orders' ],
				[ 'text' => __( 'آدرس', 'tekto-core' ), 'icon_key' => 'map-pin', 'to' => 'edit-address' ],
			],
			'condition'   => $a,
		] );
		$this->add_control( 'account_head', $sw( esc_html__( 'کادر نام (لینک به حساب)', 'tekto-core' ), 'yes', [ 'condition' => $a ] ) );
		$this->add_control( 'logout', $sw( esc_html__( 'خروج', 'tekto-core' ), 'yes', [ 'condition' => $a ] ) );
		$this->add_control( 'logout_text', $text( esc_html__( 'متن خروج', 'tekto-core' ), esc_html__( 'خروج از حساب کاربری', 'tekto-core' ), [ 'condition' => $a + [ 'logout' => 'yes' ] ] ) );
		$this->end_controls_section();

		/* ---------- موبایل ---------- */
		$this->start_controls_section( 'section_mobile', [ 'label' => esc_html__( 'موبایل', 'tekto-core' ) ] );
		$this->add_control( 'm_menu', $sw( esc_html__( 'دکمهٔ همبرگری', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'فهرست دسته‌ها را باز می‌کند.', 'tekto-core' ) ] ) );
		$this->icon_control( 'm_menu_icon', esc_html__( 'آیکون همبرگری', 'tekto-core' ), esc_html__( 'سه خط (طرح)', 'tekto-core' ), [ 'm_menu' => 'yes' ] );
		$this->add_control( 'm_user', $sw( esc_html__( 'دکمهٔ حساب کاربری', 'tekto-core' ) ) );
		$this->add_control( 'm_cart', $sw( esc_html__( 'دکمهٔ سبد خرید در هدر', 'tekto-core' ), '' ) );
		$this->add_control( 'm_search', $sw( esc_html__( 'ردیف جستجو', 'tekto-core' ) ) );
		$this->add_control( 'nav_h', [ 'label' => esc_html__( 'نوار پایین', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'nav', $sw( esc_html__( 'نمایش', 'tekto-core' ), 'yes', [ 'description' => esc_html__( 'ثابت پایین صفحه در چیدمان موبایل.', 'tekto-core' ) ] ) );
		$n = [ 'nav' => 'yes' ];
		$this->add_control( 'nav_hide', [
			'label'       => esc_html__( 'پنهان در', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'default'     => [ 'product' ],
			'options'     => [ 'product' => esc_html__( 'محصول تکی', 'tekto-core' ), 'archive' => esc_html__( 'فروشگاه و دسته‌ها', 'tekto-core' ) ],
			'condition'   => $n,
		] );
		$this->add_control( 'nav_autohide', $sw( esc_html__( 'پنهان شدن هنگام اسکرول به پایین', 'tekto-core' ), 'yes', [ 'condition' => $n, 'description' => esc_html__( 'با اسکرول به بالا دوباره ظاهر می‌شود.', 'tekto-core' ) ] ) );
		foreach ( [
			'home'    => [ esc_html__( 'خانه', 'tekto-core' ), esc_html__( 'صفحهٔ اصلی', 'tekto-core' ) ],
			'cats'    => [ esc_html__( 'دسته‌بندی', 'tekto-core' ), esc_html__( 'دسته‌بندی کالاها', 'tekto-core' ) ],
			'cart'    => [ esc_html__( 'سبد خرید', 'tekto-core' ), esc_html__( 'سبد خرید', 'tekto-core' ) ],
			'account' => [ esc_html__( 'حساب کاربری', 'tekto-core' ), esc_html__( 'حساب کاربری', 'tekto-core' ) ],
		] as $key => [ $label, $aria ] ) {
			$this->add_control( 'nav_' . $key, $sw( $label, 'yes', [ 'condition' => $n ] ) );
			$this->add_control( 'nav_' . $key . '_label', $text( esc_html__( 'نام (برای صفحه‌خوان)', 'tekto-core' ), $aria, [ 'condition' => $n + [ 'nav_' . $key => 'yes' ] ] ) );
		}
		$this->end_controls_section();

		$this->mpages_section( $sw, $text );
		$this->icons_section();
	}

	/**
	 * «موبایل: محصول تکی و فروشگاه» — نوار جایگزین هدر موبایل در این صفحه‌ها.
	 */
	private function mpages_section( callable $sw, callable $text ): void {
		$this->start_controls_section( 'section_mpages', [ 'label' => esc_html__( 'موبایل: محصول تکی و فروشگاه', 'tekto-core' ) ] );
		$this->add_control( 'm_preview', [
			'label'       => esc_html__( 'پیش‌نمایش در ویرایشگر', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => '',
			'options'     => [ '' => esc_html__( 'خودکار (صفحه‌ای که ویرایش می‌شود)', 'tekto-core' ), 'normal' => esc_html__( 'صفحهٔ عادی', 'tekto-core' ), 'product' => esc_html__( 'محصول تکی', 'tekto-core' ), 'archive' => esc_html__( 'فروشگاه و دسته‌ها', 'tekto-core' ) ],
			'description' => esc_html__( 'خودکار: در محصول یا قالب محصول تکی/آرشیو محصولات، نمای موبایل همان هدر سایت را نشان می‌دهد. انتخاب محصول/فروشگاه نوار را در همهٔ نماها (حتی دسکتاپ) نشان می‌دهد. در سایت نوع صفحه همیشه خودکار است.', 'tekto-core' ),
		] );

		/* محصول تکی */
		$this->add_control( 'mp_h', [ 'label' => esc_html__( 'محصول تکی', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'm_product', [
			'label'   => esc_html__( 'هدر', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'compact',
			'options' => [ 'compact' => esc_html__( 'طرح: بازگشت، جستجو و سبد', 'tekto-core' ), 'default' => esc_html__( 'مثل صفحه‌های دیگر', 'tekto-core' ) ],
		] );
		$c = [ 'm_product' => 'compact' ];
		$this->add_control( 'mp_search', $sw( esc_html__( 'دکمهٔ جستجو', 'tekto-core' ), 'yes', [ 'condition' => $c ] ) );
		$this->add_control( 'mp_cart', $sw( esc_html__( 'دکمهٔ سبد خرید', 'tekto-core' ), 'yes', [ 'condition' => $c ] ) );
		$this->add_control( 'mp_user', $sw( esc_html__( 'دکمهٔ حساب کاربری', 'tekto-core' ), '', [ 'condition' => $c ] ) );
		$this->add_control( 'mp_logo', $sw( esc_html__( 'لوگو در وسط', 'tekto-core' ), '', [ 'condition' => $c ] ) );
		$this->add_control( 'mp_sticky', $sw( esc_html__( 'چسبیدن بالای صفحه هنگام اسکرول', 'tekto-core' ), 'yes', [
			'condition'   => $c,
			'description' => esc_html__( 'با اسکرول، نوار بالای صفحه ثابت می‌ماند (ارتفاع ۴۸، خط ممتد زیرش؛ از تب استایل ← «حالت چسبیده»). منوی بخش‌ها درست زیرش می‌چسبد.', 'tekto-core' ),
		] ) );

		/* فروشگاه */
		$this->add_control( 'ma_h', [ 'label' => esc_html__( 'فروشگاه، دسته‌ها و جستجوی محصول', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'm_archive', [
			'label'   => esc_html__( 'هدر', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'search',
			'options' => [ 'search' => esc_html__( 'طرح: بازگشت و فیلد جستجو', 'tekto-core' ), 'default' => esc_html__( 'مثل صفحه‌های دیگر', 'tekto-core' ) ],
			'description' => esc_html__( 'به جستجوی فعال (بخش «جستجو») نیاز دارد.', 'tekto-core' ),
		] );
		$a = [ 'm_archive' => 'search' ];
		$this->add_control( 'ma_text', $text( esc_html__( 'متن فیلد', 'tekto-core' ), '', [ 'condition' => $a, 'placeholder' => esc_html__( 'خالی = متن راهنمای جستجو', 'tekto-core' ), 'description' => esc_html__( '{cat} = نام دستهٔ صفحه؛ مثل «جستجو در {cat}». متن دلخواه ثابت می‌ماند (عبارت‌های پرطرفدار در آن نمی‌چرخند).', 'tekto-core' ) ] ) );
		$this->add_control( 'ma_cat', $sw( esc_html__( 'جستجو فقط در همین دسته', 'tekto-core' ), '', [ 'condition' => $a, 'description' => esc_html__( 'در صفحهٔ دسته، نتیجه‌های پنجرهٔ جستجو و صفحهٔ نتایج به همان دسته محدود می‌شوند.', 'tekto-core' ) ] ) );
		$this->add_control( 'ma_cart', $sw( esc_html__( 'دکمهٔ سبد خرید کنار فیلد', 'tekto-core' ), '', [ 'condition' => $a ] ) );

		/* سبد */
		$this->add_control( 'mc_h', [ 'label' => esc_html__( 'نشانگر سبد', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'm_badge', [
			'label'   => esc_html__( 'روی آیکون سبد', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'dot',
			'options' => [ 'dot' => esc_html__( 'نقطه وقتی سبد کالا دارد (طرح)', 'tekto-core' ), 'count' => esc_html__( 'تعداد کالا', 'tekto-core' ), 'none' => esc_html__( 'هیچ', 'tekto-core' ) ],
		] );

		/* بازگشت */
		$this->add_control( 'mb_h', [ 'label' => esc_html__( 'دکمهٔ بازگشت (✕)', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_control( 'mb_show', $sw( esc_html__( 'نمایش', 'tekto-core' ) ) );
		$b = [ 'mb_show' => 'yes' ];
		$this->add_control( 'mb_side', [
			'label'     => esc_html__( 'جا', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'start',
			'toggle'    => false,
			'options'   => [
				'start' => [ 'title' => esc_html__( 'ابتدای سطر (طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'end'   => [ 'title' => esc_html__( 'انتهای سطر', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'condition' => $b,
		] );
		$this->add_control( 'mb_mode', [
			'label'       => esc_html__( 'کار دکمه', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'history',
			'options'     => [ 'history' => esc_html__( 'صفحهٔ قبلی مرورگر (طرح)', 'tekto-core' ), 'link' => esc_html__( 'همیشه رفتن به نشانی', 'tekto-core' ) ],
			'description' => esc_html__( 'اگر صفحهٔ قبلی از این سایت نباشد (ورود مستقیم، گوگل، زبانهٔ تازه) به نشانی می‌رود.', 'tekto-core' ),
			'condition'   => $b,
		] );
		$this->add_control( 'mb_url', [
			'label'       => esc_html__( 'نشانی', 'tekto-core' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => esc_html__( 'خالی = خودکار', 'tekto-core' ),
			'options'     => false,
			'description' => esc_html__( 'خودکار: محصول ← دستهٔ محصول؛ دسته ← دستهٔ والد؛ فروشگاه ← صفحهٔ اصلی.', 'tekto-core' ),
			'condition'   => $b,
		] );
		$this->add_control( 'mb_label', $text( esc_html__( 'نام (برای صفحه‌خوان)', 'tekto-core' ), esc_html__( 'بازگشت', 'tekto-core' ), [ 'condition' => $b ] ) );
		$this->end_controls_section();
	}

	/** بخش «آیکون‌ها»: همهٔ آیکون‌های رابط، گروه‌بندی‌شده */
	private function icons_section(): void {
		$this->start_controls_section( 'section_icons', [ 'label' => esc_html__( 'آیکون‌ها', 'tekto-core' ) ] );
		$this->add_control( 'ic_note', [ 'type' => Controls_Manager::RAW_HTML, 'raw' => esc_html__( 'آیکون‌های اصلی (دسته‌ها، سبد، حساب، همبرگری، دکمهٔ بنر) در بخش خودشان هستند. آیکون‌های ضروری گزینهٔ «بدون آیکون» ندارند؛ «دلخواه» خالی به آیکون طرح برمی‌گردد.', 'tekto-core' ), 'content_classes' => 'elementor-descriptor' ] );
		$groups = [
			'general' => esc_html__( 'عمومی', 'tekto-core' ),
			'search'  => esc_html__( 'جستجو', 'tekto-core' ),
			'cart'    => esc_html__( 'سبد خرید', 'tekto-core' ),
			'account' => esc_html__( 'حساب کاربری', 'tekto-core' ),
			'mobile'  => esc_html__( 'نوار موبایل محصول و فروشگاه', 'tekto-core' ),
			'nav'     => esc_html__( 'نوار پایین موبایل', 'tekto-core' ),
		];
		$names  = [
			'search'      => esc_html__( 'ذره‌بین جستجو', 'tekto-core' ),
			'chev'        => esc_html__( 'فلش بازشو (دسته‌ها، بیشتر)', 'tekto-core' ),
			'arrow'       => esc_html__( 'فلش لینک‌ها', 'tekto-core' ),
			'close'       => esc_html__( 'بستن', 'tekto-core' ),
			'loader'      => esc_html__( 'در حال جستجو', 'tekto-core' ),
			'history'     => esc_html__( 'جستجوی اخیر', 'tekto-core' ),
			'remove'      => esc_html__( 'حذف جستجوی اخیر', 'tekto-core' ),
			'clear'       => esc_html__( 'پاک کردن همه', 'tekto-core' ),
			'result'      => esc_html__( 'کنار هر نتیجه', 'tekto-core' ),
			'plus'        => esc_html__( 'افزایش تعداد', 'tekto-core' ),
			'minus'       => esc_html__( 'کاهش تعداد', 'tekto-core' ),
			'trash'       => esc_html__( 'حذف از سبد', 'tekto-core' ),
			'cart_empty'  => esc_html__( 'سبد خالی', 'tekto-core' ),
			'logout'      => esc_html__( 'خروج', 'tekto-core' ),
			'back'        => esc_html__( 'بازگشت (✕)', 'tekto-core' ),
			'm_cart'      => esc_html__( 'سبد خرید', 'tekto-core' ),
			'm_search'    => esc_html__( 'جستجو', 'tekto-core' ),
			'nav_home'    => esc_html__( 'خانه', 'tekto-core' ),
			'nav_cats'    => esc_html__( 'دسته‌بندی', 'tekto-core' ),
			'nav_cart'    => esc_html__( 'سبد خرید', 'tekto-core' ),
			'nav_account' => esc_html__( 'حساب کاربری', 'tekto-core' ),
		];
		$last = '';
		foreach ( Site_Header::UI_ICONS as $k => [ $design, $group, $none ] ) {
			if ( $group !== $last ) {
				$this->add_control( 'ic_h_' . $group, [ 'label' => $groups[ $group ], 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
				$last = $group;
			}
			$this->icon_control( 'ic_' . $k, $names[ $k ], '' === $design ? esc_html__( 'همان آیکون اصلی', 'tekto-core' ) : esc_html__( 'طرح', 'tekto-core' ), [], Icons::DESIGN, $none );
		}
		$this->end_controls_section();
	}

	/** قالب‌های ذخیره‌شدهٔ المنتور (به‌جز کیت سایت) */
	private static function template_options(): array {
		$out = [ '' => esc_html__( '— انتخاب قالب —', 'tekto-core' ) ];
		if ( ! function_exists( 'get_posts' ) ) {
			return $out;
		}
		$posts = get_posts( [
			'post_type'      => 'elementor_library',
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );
		foreach ( (array) $posts as $p ) {
			if ( ! is_object( $p ) || ! Site_Header::template_ok( (int) $p->ID ) ) {
				continue;
			}
			$type = (string) get_post_meta( (int) $p->ID, '_elementor_template_type', true );
			$out[ (string) $p->ID ] = ( '' !== (string) $p->post_title ? (string) $p->post_title : '#' . $p->ID ) . ( '' !== $type ? ' (' . $type . ')' : '' );
		}

		return $out;
	}

	/** فهرست‌های وردپرس برای انتخاب */
	private static function menu_options(): array {
		$out = [ '' => esc_html__( '— انتخاب —', 'tekto-core' ) ];
		if ( function_exists( 'wp_get_nav_menus' ) ) {
			foreach ( (array) wp_get_nav_menus() as $m ) {
				if ( is_object( $m ) && isset( $m->term_id ) ) {
					$out[ (string) $m->term_id ] = (string) $m->name;
				}
			}
		}

		return $out;
	}
}
