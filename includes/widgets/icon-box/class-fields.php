<?php
namespace Tekto_Core\Widgets\Icon_Box;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فیلدهای محتوای یک باکس آیکون (آیکون، متن، لینک) که هم ویجت «باکس آیکون»
 * و هم هر آیتم رپیترِ «باکس‌های آیکون» از آن می‌سازند؛ $t ویجت یا Repeater
 * است (هر دو add_control دارند). نام‌ها همان کلیدهای Config::from_settings.
 */
final class Fields {

	/** @param \Elementor\Controls_Stack|\Elementor\Repeater $t */
	public static function media( $t ): void {
	$t->add_control( 'media_type', [
		'label'   => esc_html__( 'نوع', 'tekto-core' ),
		'type'    => Controls_Manager::CHOOSE,
		'default' => 'design',
		'toggle'  => false,
		'options' => [
			'none'   => [ 'title' => esc_html__( 'بدون آیکون', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			'design' => [ 'title' => esc_html__( 'آیکون‌های طرح تکتو', 'tekto-core' ), 'icon' => 'eicon-star' ],
			'custom' => [ 'title' => esc_html__( 'کتابخانه / آپلود SVG', 'tekto-core' ), 'icon' => 'eicon-favorite' ],
			'image'  => [ 'title' => esc_html__( 'تصویر', 'tekto-core' ), 'icon' => 'eicon-image' ],
			'stat'   => [ 'title' => esc_html__( 'عدد (آمار)', 'tekto-core' ), 'icon' => 'eicon-number-field' ],
		],
	] );

	$t->add_control( 'design_icon', [
		'label'     => esc_html__( 'آیکون طرح', 'tekto-core' ),
		'type'      => Controls_Manager::SELECT,
		'default'   => 'shield-check',
		'options'   => [
			'shield-check' => esc_html__( 'سپر و تیک (ضمانت اصالت)', 'tekto-core' ),
			'truck'        => esc_html__( 'کامیون (ارسال)', 'tekto-core' ),
			'headset'      => esc_html__( 'هدست (پشتیبانی)', 'tekto-core' ),
			'credit-card'  => esc_html__( 'کارت (پرداخت)', 'tekto-core' ),
			'return'       => esc_html__( 'بازگشت (مرجوعی)', 'tekto-core' ),
			'lock'         => esc_html__( 'قفل (امنیت)', 'tekto-core' ),
			'award'        => esc_html__( 'مدال (کیفیت)', 'tekto-core' ),
			'box'          => esc_html__( 'جعبه', 'tekto-core' ),
			'discount'     => esc_html__( 'تخفیف', 'tekto-core' ),
			'store'        => esc_html__( 'فروشگاه', 'tekto-core' ),
			'home'         => esc_html__( 'خانه', 'tekto-core' ),
			'stopwatch'    => esc_html__( 'زمان‌سنج', 'tekto-core' ),
			'gauge'        => esc_html__( 'سرعت‌سنج', 'tekto-core' ),
			'flame'        => esc_html__( 'شعله', 'tekto-core' ),
		],
		'condition' => [ 'media_type' => 'design' ],
	] );

	$t->add_control( 'design_icon_note', [
		'type'            => Controls_Manager::RAW_HTML,
		'raw'             => esc_html__( 'آیکون‌های دورنگ (مثل تیکِ سپر) رنگ تأکید جدا دارند: استایل › آیکون › رنگ تأکید.', 'tekto-core' ),
		'content_classes' => 'elementor-descriptor',
		'condition'       => [ 'media_type' => 'design' ],
	] );

	$t->add_control( 'icon', [
		'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
		'type'      => Controls_Manager::ICONS,
		'default'   => [ 'value' => 'fas fa-shield-alt', 'library' => 'fa-solid' ],
		'condition' => [ 'media_type' => 'custom' ],
	] );

	$t->add_control( 'original_colors', [
		'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVG', 'tekto-core' ),
		'type'        => Controls_Manager::SWITCHER,
		'description' => esc_html__( 'برای آیکون‌های چندرنگ؛ رنگ‌های تب استایل روی آن اعمال نمی‌شود.', 'tekto-core' ),
		'condition'   => [ 'media_type' => 'custom' ],
	] );

	$t->add_control( 'image', [
		'label'     => esc_html__( 'تصویر', 'tekto-core' ),
		'type'      => Controls_Manager::MEDIA,
		'dynamic'   => [ 'active' => true ],
		'condition' => [ 'media_type' => 'image' ],
	] );

	$t->add_control( 'stat_value', [
		'label'       => esc_html__( 'عدد', 'tekto-core' ),
		'type'        => Controls_Manager::TEXT,
		'default'     => '10',
		'dynamic'     => [ 'active' => true ],
		'placeholder' => '10.000',
		'description' => esc_html__( 'همان‌طور که نوشته شود دیده می‌شود (مثلاً 10.000 یا 98)؛ کنار عنوان می‌نشیند و توضیح زیرش. نوع ارقام و شمارش از صفر: بخش «اعداد».', 'tekto-core' ),
		'condition'   => [ 'media_type' => 'stat' ],
	] );

	$t->add_control( 'stat_prefix', [
		'label'       => esc_html__( 'پیشوند', 'tekto-core' ),
		'type'        => Controls_Manager::TEXT,
		'default'     => '',
		'placeholder' => esc_html__( 'قبل از عدد؛ مثلاً ~', 'tekto-core' ),
		'condition'   => [ 'media_type' => 'stat' ],
	] );

	$t->add_control( 'stat_suffix', [
		'label'       => esc_html__( 'پسوند', 'tekto-core' ),
		'type'        => Controls_Manager::TEXT,
		'default'     => '+',
		'placeholder' => esc_html__( '+ یا % یا هزار', 'tekto-core' ),
		'description' => esc_html__( 'بعد از عدد، با رنگ تأکید (طرح: + و % نارنجی).', 'tekto-core' ),
		'condition'   => [ 'media_type' => 'stat' ],
	] );

	$t->add_control( 'image_alt', [
		'label'       => esc_html__( 'متن جایگزین (alt)', 'tekto-core' ),
		'type'        => Controls_Manager::TEXT,
		'placeholder' => esc_html__( 'خالی = متن جایگزین کتابخانه یا عنوان', 'tekto-core' ),
		'condition'   => [ 'media_type' => 'image' ],
	] );
	}

	/**
	 * گزینه‌های مشترک عددها (نوع ارقام، شمارش از صفر). در «باکس‌های آیکون»
	 * یک بار برای همهٔ آیتم‌ها؛ در «باکس آیکون» فقط وقتی نوع «عدد» است.
	 *
	 * @param \Elementor\Controls_Stack $t
	 */
	public static function stat_options( $t, array $condition = [] ): void {
	$t->add_control( 'stat_digits', [
		'label'     => esc_html__( 'ارقام', 'tekto-core' ),
		'type'      => Controls_Manager::SELECT,
		'default'   => 'fa',
		'options'   => [
			'fa'  => esc_html__( 'فارسی (۱۲۳)', 'tekto-core' ),
			'en'  => esc_html__( 'لاتین (123)', 'tekto-core' ),
			'raw' => esc_html__( 'همان‌طور که نوشته شده', 'tekto-core' ),
		],
		'condition' => $condition,
	] );

	$t->add_control( 'stat_count', [
		'label'        => esc_html__( 'شمارش از صفر', 'tekto-core' ),
		'type'         => Controls_Manager::SWITCHER,
		'return_value' => 'yes',
		'description'  => esc_html__( 'وقتی عدد در صفحه دیده شد از صفر تا خودش می‌شمارد؛ با «کاهش حرکت» سیستم‌عامل و بدون جاوااسکریپت همان عدد نهایی دیده می‌شود.', 'tekto-core' ),
		'condition'    => $condition,
	] );

	$t->add_control( 'stat_duration', [
		'label'     => esc_html__( 'مدت شمارش (میلی‌ثانیه)', 'tekto-core' ),
		'type'      => Controls_Manager::NUMBER,
		'min'       => 300,
		'max'       => 6000,
		'step'      => 100,
		'default'   => 1600,
		'condition' => $condition + [ 'stat_count' => 'yes' ],
	] );
	}

	/** @param \Elementor\Controls_Stack|\Elementor\Repeater $t */
	public static function text( $t ): void {
	$t->add_control( 'title', [
		'label'       => esc_html__( 'عنوان', 'tekto-core' ),
		'type'        => Controls_Manager::TEXT,
		'default'     => esc_html__( 'ضمانت اصالت کالا', 'tekto-core' ),
		'dynamic'     => [ 'active' => true ],
		'label_block' => true,
	] );

	$t->add_control( 'description', [
		'label'       => esc_html__( 'توضیح', 'tekto-core' ),
		'type'        => Controls_Manager::TEXTAREA,
		'default'     => esc_html__( 'قطعه اصلی از شبکه تأمین معتبر', 'tekto-core' ),
		'dynamic'     => [ 'active' => true ],
		'rows'        => 3,
		'description' => esc_html__( 'خط جدید = شکست خط. تگ‌های ساده (strong، em، span، mark، br) مجازند.', 'tekto-core' ),
	] );
	}

	/** @param \Elementor\Controls_Stack|\Elementor\Repeater $t */
	public static function link( $t ): void {
	$t->add_control( 'link', [
		'label'       => esc_html__( 'لینک', 'tekto-core' ),
		'type'        => Controls_Manager::URL,
		'dynamic'     => [ 'active' => true ],
		'placeholder' => 'https://',
	] );

	$t->add_control( 'link_area', [
		'label'       => esc_html__( 'محدودهٔ کلیک', 'tekto-core' ),
		'type'        => Controls_Manager::CHOOSE,
		'default'     => 'box',
		'toggle'      => false,
		'options'     => [
			'box'   => [ 'title' => esc_html__( 'کل باکس', 'tekto-core' ), 'icon' => 'eicon-square' ],
			'title' => [ 'title' => esc_html__( 'فقط عنوان', 'tekto-core' ), 'icon' => 'eicon-t-letter' ],
		],
		'description' => esc_html__( 'لینک روی عنوان ساخته می‌شود؛ در حالت «کل باکس» تمام باکس کلیک‌پذیر است. عنوان باید خالی نباشد.', 'tekto-core' ),
		'condition'   => [ 'link[url]!' => '' ],
	] );
	}
}
