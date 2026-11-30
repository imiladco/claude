<?php
namespace Tekto_Core\Widgets\Post_Meta;

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: آیتم‌ها (رپیتر با گزینه‌های مخصوص هر نوع) و نمایش کلی.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->start_controls_section( 'section_items', [
			'label' => esc_html__( 'آیتم‌ها', 'tekto-core' ),
		] );

		$this->add_control( 'items', [
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $this->item_fields(),
			'default'     => [
				[ 'type' => 'category' ],
				[ 'type' => 'date' ],
				[ 'type' => 'author' ],
				[ 'type' => 'reading_time', 'shape' => 'boxed' ],
			],
			'title_field' => '{{{ ({category:"دسته‌بندی",date:"تاریخ و ساعت",author:"نویسنده",reading_time:"زمان مطالعه",comments:"دیدگاه‌ها",custom:"سفارشی"})[type] || type }}}{{{ shape ? " · " + ({plain:"ساده",boxed:"باکس"})[shape] : "" }}}',
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_display', [
			'label' => esc_html__( 'نمایش', 'tekto-core' ),
		] );

		$this->add_control( 'shape', [
			'label'       => esc_html__( 'شکل آیتم‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'plain',
			'toggle'      => false,
			'options'     => [
				'plain' => [ 'title' => esc_html__( 'ساده', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
				'boxed' => [ 'title' => esc_html__( 'داخل باکس', 'tekto-core' ), 'icon' => 'eicon-button' ],
			],
			'description' => esc_html__( 'هر آیتم می‌تواند شکل خودش را داشته باشد (مثلاً نویسنده ساده و زمان مطالعه داخل باکس).', 'tekto-core' ),
		] );

		$this->add_control( 'separator', [
			'label'   => esc_html__( 'جداکننده', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'line',
			'options' => [
				'line' => esc_html__( 'خط (طرح)', 'tekto-core' ),
				'dot'  => esc_html__( 'نقطه', 'tekto-core' ),
				'text' => esc_html__( 'متن', 'tekto-core' ),
				'none' => esc_html__( 'بدون جداکننده', 'tekto-core' ),
			],
		] );

		$this->add_control( 'sep_text', [
			'label'     => esc_html__( 'متن جداکننده', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => '/',
			'condition' => [ 'separator' => 'text' ],
		] );

		$this->add_control( 'persian_digits', [
			'label'   => esc_html__( 'ارقام فارسی', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'source', [
			'label'       => esc_html__( 'اطلاعات کدام مطلب', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => [
				'auto'    => esc_html__( 'خودکار (آیتم لیستینگ جت‌انجین یا همین صفحه)', 'tekto-core' ),
				'current' => esc_html__( 'همیشه همین صفحه', 'tekto-core' ),
			],
			'description' => esc_html__( 'داخل کارت‌های لیستینگ، اطلاعات همان کارت. در ویرایشگرِ قالب‌ها آخرین نوشته برای پیش‌نمایش.', 'tekto-core' ),
		] );

		$this->end_controls_section();
	}

	private function item_fields(): array {
		$r = new Repeater();

		$r->add_control( 'type', [
			'label'   => esc_html__( 'نوع', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'category',
			'options' => [
				'category'     => esc_html__( 'دسته‌بندی', 'tekto-core' ),
				'date'         => esc_html__( 'تاریخ و ساعت', 'tekto-core' ),
				'author'       => esc_html__( 'نویسنده', 'tekto-core' ),
				'reading_time' => esc_html__( 'زمان مطالعه', 'tekto-core' ),
				'comments'     => esc_html__( 'تعداد دیدگاه', 'tekto-core' ),
				'custom'       => esc_html__( 'متن سفارشی', 'tekto-core' ),
			],
		] );

		$r->add_control( 'shape', [
			'label'   => esc_html__( 'شکل', 'tekto-core' ),
			'type'    => Controls_Manager::CHOOSE,
			'default' => '',
			'options' => [
				'plain' => [ 'title' => esc_html__( 'ساده', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
				'boxed' => [ 'title' => esc_html__( 'داخل باکس', 'tekto-core' ), 'icon' => 'eicon-button' ],
			],
			'description' => esc_html__( 'هیچ‌کدام = شکل کلی (بخش نمایش).', 'tekto-core' ),
		] );

		/* --- دسته --- */
		$r->add_control( 'taxonomy', [
			'label'     => esc_html__( 'طبقه‌بندی', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'auto',
			'options'   => [
				'auto'          => esc_html__( 'خودکار (دستهٔ نوشته / دستهٔ محصول)', 'tekto-core' ),
				'category'      => esc_html__( 'دسته‌بندی نوشته', 'tekto-core' ),
				'post_tag'      => esc_html__( 'برچسب نوشته', 'tekto-core' ),
				'product_cat'   => esc_html__( 'دسته‌بندی محصول', 'tekto-core' ),
				'product_tag'   => esc_html__( 'برچسب محصول', 'tekto-core' ),
				'product_brand' => esc_html__( 'برند', 'tekto-core' ),
			],
			'condition' => [ 'type' => 'category' ],
		] );

		$r->add_control( 'terms', [
			'label'       => esc_html__( 'چند دسته', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'one',
			'toggle'      => false,
			'options'     => [
				'one' => [ 'title' => esc_html__( 'فقط دستهٔ اصلی', 'tekto-core' ), 'icon' => 'eicon-dot-circle-o' ],
				'all' => [ 'title' => esc_html__( 'همه', 'tekto-core' ), 'icon' => 'eicon-editor-list-ul' ],
			],
			'description' => esc_html__( 'دستهٔ اصلی = همان که در Yoast / Rank Math اصلی زده‌اید، وگرنه اولین.', 'tekto-core' ),
			'condition'   => [ 'type' => 'category' ],
		] );

		$r->add_control( 'terms_sep', [
			'label'     => esc_html__( 'جداکنندهٔ دسته‌ها', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => '، ',
			'condition' => [ 'type' => 'category', 'terms' => 'all' ],
		] );

		/* --- تاریخ --- */
		$r->add_control( 'date_style', [
			'label'       => esc_html__( 'حالت نمایش', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'datetime',
			'toggle'      => false,
			'options'     => [
				'datetime' => [ 'title' => esc_html__( 'تاریخ و ساعت: ۱۲ تیر ۱۴۰۵ ، ۱۱:۴۵', 'tekto-core' ), 'icon' => 'eicon-clock-o' ],
				'icon'     => [ 'title' => esc_html__( 'تاریخ با آیکون تقویم: 📅 ۱۴ مهر ۱۴۰۵', 'tekto-core' ), 'icon' => 'eicon-calendar' ],
			],
			'description' => esc_html__( 'دو طرح آماده؛ قالب تاریخ، ساعت و آیکون پایین‌تر قابل تغییرند.', 'tekto-core' ),
			'condition'   => [ 'type' => 'date' ],
		] );

		$r->add_control( 'date_source', [
			'label'     => esc_html__( 'کدام تاریخ', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'published',
			'options'   => [
				'published' => esc_html__( 'انتشار', 'tekto-core' ),
				'modified'  => esc_html__( 'آخرین به‌روزرسانی', 'tekto-core' ),
			],
			'condition' => [ 'type' => 'date' ],
		] );

		$r->add_control( 'calendar', [
			'label'     => esc_html__( 'تقویم', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'jalali',
			'toggle'    => false,
			'options'   => [
				'jalali'    => [ 'title' => esc_html__( 'شمسی', 'tekto-core' ), 'icon' => 'eicon-calendar' ],
				'gregorian' => [ 'title' => esc_html__( 'میلادی (وردپرس)', 'tekto-core' ), 'icon' => 'eicon-globe' ],
			],
			'condition' => [ 'type' => 'date' ],
		] );

		$r->add_control( 'date_format', [
			'label'     => esc_html__( 'قالب تاریخ', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'j F Y',
			'options'   => [
				'j F Y'    => esc_html__( '۱۲ تیر ۱۴۰۵', 'tekto-core' ),
				'l j F Y'  => esc_html__( 'جمعه ۱۲ تیر ۱۴۰۵', 'tekto-core' ),
				'j F'      => esc_html__( '۱۲ تیر', 'tekto-core' ),
				'Y/m/d'    => esc_html__( '۱۴۰۵/۰۴/۱۲', 'tekto-core' ),
				'relative' => esc_html__( 'نسبی: ۳ روز پیش', 'tekto-core' ),
				'custom'   => esc_html__( 'دلخواه', 'tekto-core' ),
			],
			'condition' => [ 'type' => 'date' ],
		] );

		$r->add_control( 'date_custom', [
			'label'       => esc_html__( 'قالب دلخواه', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => 'j F Y',
			'description' => esc_html__( 'نشانه‌های تاریخ PHP: j روز، F نام ماه، m ماه عددی، Y سال، l نام روز.', 'tekto-core' ),
			'condition'   => [ 'type' => 'date', 'date_format' => 'custom' ],
		] );

		$r->add_control( 'show_time', [
			'label'     => esc_html__( 'ساعت', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'type' => 'date', 'date_style' => 'datetime', 'date_format!' => 'relative' ],
		] );

		$r->add_control( 'time_format', [
			'label'     => esc_html__( 'قالب ساعت', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'H:i',
			'options'   => [
				'H:i'    => esc_html__( '۱۱:۴۵ (۲۴ ساعته)', 'tekto-core' ),
				'g:i A'  => esc_html__( '۱۱:۴۵ ق.ظ', 'tekto-core' ),
				'custom' => esc_html__( 'دلخواه', 'tekto-core' ),
			],
			'condition' => [ 'type' => 'date', 'date_style' => 'datetime', 'date_format!' => 'relative', 'show_time' => 'yes' ],
		] );

		$r->add_control( 'time_custom', [
			'label'     => esc_html__( 'قالب ساعت دلخواه', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => 'H:i',
			'condition' => [ 'type' => 'date', 'date_style' => 'datetime', 'date_format!' => 'relative', 'show_time' => 'yes', 'time_format' => 'custom' ],
		] );

		$r->add_control( 'dt_sep', [
			'label'       => esc_html__( 'جداکنندهٔ تاریخ و ساعت', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '،',
			'description' => esc_html__( 'فاصلهٔ دو طرفش از تب استایل.', 'tekto-core' ),
			'condition'   => [ 'type' => 'date', 'date_style' => 'datetime', 'date_format!' => 'relative', 'show_time' => 'yes' ],
		] );

		/* --- نویسنده --- */
		$r->add_control( 'avatar', [
			'label'     => esc_html__( 'تصویر پروفایل', 'tekto-core' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => [ 'type' => 'author' ],
		] );

		$r->add_control( 'default_avatar', [
			'label'       => esc_html__( 'تصویر پیش‌فرض', 'tekto-core' ),
			'type'        => Controls_Manager::MEDIA,
			'description' => esc_html__( 'برای نویسنده‌هایی که تصویر پروفایل ندارند؛ مستقیم از همین سایت. اگر خالی باشد، دایرهٔ رنگی با حرف اول نام.', 'tekto-core' ),
			'condition'   => [ 'type' => 'author', 'avatar' => 'yes' ],
		] );

		$r->add_control( 'avatar_source', [
			'label'       => esc_html__( 'منبع تصویر', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => [
				'auto'    => esc_html__( 'پروفایل نویسنده، وگرنه پیش‌فرض', 'tekto-core' ),
				'default' => esc_html__( 'همیشه تصویر پیش‌فرض', 'tekto-core' ),
			],
			'description' => esc_html__( 'پروفایل = افزونهٔ آواتار محلی یا Gravatar (فقط اگر نویسنده واقعاً Gravatar دارد؛ یک بار بررسی و ذخیره می‌شود). «همیشه پیش‌فرض» هیچ درخواستی به Gravatar نمی‌فرستد.', 'tekto-core' ),
			'condition'   => [ 'type' => 'author', 'avatar' => 'yes' ],
		] );

		/* --- زمان مطالعه --- */
		$r->add_control( 'rt_style', [
			'label'       => esc_html__( 'حالت نمایش', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'inline',
			'toggle'      => false,
			'options'     => [
				'inline' => [ 'title' => esc_html__( 'در خط: ⏱ ۶ دقیقه مطالعه', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
				'badge'  => [ 'title' => esc_html__( 'نشان عمودی: عدد بالا، زمان‌سنج پایین', 'tekto-core' ), 'icon' => 'eicon-ellipsis-v' ],
			],
			'description' => esc_html__( 'نشان عمودی برای روی تصویر کارت؛ ظاهرش در استایل › نشان زمان مطالعه. با «موقعیت» المنتور (تب پیشرفته) روی تصویر بگذارید.', 'tekto-core' ),
			'condition'   => [ 'type' => 'reading_time' ],
		] );

		$r->add_control( 'rt_badge_label', [
			'label'       => esc_html__( 'متن زیر عدد', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'خالی (طرح) یا مثلاً: دقیقه', 'tekto-core' ),
			'condition'   => [ 'type' => 'reading_time', 'rt_style' => 'badge' ],
		] );

		$r->add_control( 'rt_text', [
			'label'       => esc_html__( 'متن', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '%s دقیقه مطالعه',
			'description' => esc_html__( '%s جای عدد (برجسته) است. در نشان عمودی برای صفحه‌خوان‌ها خوانده می‌شود.', 'tekto-core' ),
			'condition'   => [ 'type' => 'reading_time' ],
		] );

		$r->add_control( 'wpm', [
			'label'       => esc_html__( 'سرعت خواندن (کلمه در دقیقه)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 50,
			'max'         => 1000,
			'default'     => 200,
			'condition'   => [ 'type' => 'reading_time' ],
		] );

		$r->add_control( 'rt_meta', [
			'label'       => esc_html__( 'فیلد دستی (اختیاری)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'reading_time',
			'description' => esc_html__( 'نام متافیلد (مثلاً فیلد جت‌انجین) که عدد دقیقه را دارد؛ اگر پر بود به‌جای محاسبهٔ خودکار.', 'tekto-core' ),
			'condition'   => [ 'type' => 'reading_time' ],
		] );

		/* --- دیدگاه --- */
		$r->add_control( 'cm_text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => '%s دیدگاه',
			'condition' => [ 'type' => 'comments' ],
		] );

		$r->add_control( 'cm_zero', [
			'label'     => esc_html__( 'متن بدون دیدگاه', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => 'بدون دیدگاه',
			'condition' => [ 'type' => 'comments' ],
		] );

		/* --- سفارشی --- */
		$r->add_control( 'text', [
			'label'     => esc_html__( 'متن', 'tekto-core' ),
			'type'      => Controls_Manager::TEXT,
			'dynamic'   => [ 'active' => true ],
			'condition' => [ 'type' => 'custom' ],
		] );

		$r->add_control( 'link', [
			'label'     => esc_html__( 'لینک', 'tekto-core' ),
			'type'      => Controls_Manager::URL,
			'dynamic'   => [ 'active' => true ],
			'condition' => [ 'type' => 'custom' ],
		] );

		/* --- مشترک --- */
		$r->add_control( 'linked', [
			'label'       => esc_html__( 'لینک‌دار', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'دسته ← صفحهٔ دسته، نویسنده ← نوشته‌های نویسنده، دیدگاه ← بخش دیدگاه‌ها.', 'tekto-core' ),
			'condition'   => [ 'type' => [ 'category', 'author', 'comments' ] ],
		] );

		$r->add_control( 'before', [
			'label'       => esc_html__( 'پیش‌متن', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => esc_html__( 'مثلاً: نویسنده:', 'tekto-core' ),
			'separator'   => 'before',
		] );

		$r->add_control( 'icon_type', [
			'label'   => esc_html__( 'آیکون', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => [
				'auto'   => esc_html__( 'پیش‌فرض طرح', 'tekto-core' ),
				'none'   => esc_html__( 'بدون آیکون', 'tekto-core' ),
				'design' => esc_html__( 'آیکون طرح تکتو', 'tekto-core' ),
				'custom' => esc_html__( 'کتابخانه / آپلود SVG', 'tekto-core' ),
			],
			'description' => esc_html__( 'پیش‌فرض طرح: زمان مطالعه با زمان‌سنج، تاریخِ «با آیکون» با تقویم، بقیه بدون آیکون.', 'tekto-core' ),
		] );

		$r->add_control( 'icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => [ 'icon_type' => 'custom' ],
		] );

		$r->add_control( 'hide_mobile', [
			'label' => esc_html__( 'پنهان در موبایل', 'tekto-core' ),
			'type'  => Controls_Manager::SWITCHER,
		] );

		return $r->get_controls();
	}
}
