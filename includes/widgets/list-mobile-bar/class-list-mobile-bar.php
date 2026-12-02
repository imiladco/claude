<?php
namespace Tekto_Core\Widgets\List_Mobile_Bar;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\List_Link_Controls;
use Tekto_Core\Widgets\List_Sort\Config as Sort_Config;
use Tekto_Core\Widgets\List_Toggles\Config as Toggles_Config;
use Tekto_Core\Widgets\Product_Filter\Config as Filter_Config;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «نوار فیلتر موبایل»: «فیلتر ها» | «↓≡ پیش فرض» — هر کدام پنلی از
 * پایین صفحه. همهٔ فیلترها (سوییچ‌ها، بخش‌ها، قیمت) یک‌جا انتخاب و با
 * «نمایش N کالا» اعمال می‌شوند؛ عدد پیش از اعمال پیش‌نمایش می‌شود.
 */
class List_Mobile_Bar extends Widget_Base {

	use List_Link_Controls;
	use Style_Kit;

	public function get_name(): string {
		return 'tekto-list-mobile-bar';
	}

	public function get_title(): string {
		return esc_html__( 'نوار فیلتر و ترتیب موبایل', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-filter';
	}

	public function get_keywords(): array {
		return [ 'mobile', 'filter', 'sort', 'sheet', 'موبایل', 'فیلتر', 'مرتب', 'ترتیب', 'فروشگاه', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-filter', 'tekto-price-filter', 'tekto-list-toggles', 'tekto-list-sort', 'tekto-list-mobile-bar', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-loop', 'tekto-product-filter', 'tekto-price-filter', 'tekto-list-sort', 'tekto-list-mobile-bar' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_bar', [ 'label' => esc_html__( 'نوار', 'tekto-core' ) ] );
		$this->add_control( 'show_on', [
			'label'        => esc_html__( 'نمایش در', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'mobile',
			'options'      => [ 'mobile' => esc_html__( 'فقط موبایل', 'tekto-core' ), 'tablet' => esc_html__( 'موبایل و تبلت', 'tekto-core' ), 'all' => esc_html__( 'همه', 'tekto-core' ) ],
			'description'  => esc_html__( 'ویجت‌های فیلتر، سوییچ و مرتب‌سازی دسکتاپ را با «پیشرفته › واکنش‌گرا» در موبایل پنهان کنید. در ویرایشگر همیشه دیده می‌شود.', 'tekto-core' ),
		] );
		$this->add_control( 'editor_preview', [
			'label'       => esc_html__( 'پیش‌نمایش در ویرایشگر', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'main',
			'options'     => [
				'none' => esc_html__( 'فقط نوار', 'tekto-core' ),
				'main' => esc_html__( 'پنل فیلتر ها باز', 'tekto-core' ),
				'sub'  => esc_html__( 'پنل یک بخش باز (اولین بخش)', 'tekto-core' ),
				'sort' => esc_html__( 'پنل ترتیب باز', 'tekto-core' ),
			],
			'description' => esc_html__( 'فقط در ویرایشگر: پنل انتخابی باز زیر نوار می‌ماند تا تغییرات تب استایل را همان لحظه ببینید. روی سایت اثری ندارد.', 'tekto-core' ),
		] );
		$this->add_control( 'bar_position', [
			'label'       => esc_html__( 'جای نوار', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'inline',
			'options'     => [ 'inline' => esc_html__( 'همین‌جا در صفحه', 'tekto-core' ), 'fixed' => esc_html__( 'ثابت پایین صفحه', 'tekto-core' ), 'smart' => esc_html__( 'ثابت پایین؛ با اسکرول به پایین کنار می‌رود', 'tekto-core' ) ],
			'description' => esc_html__( 'ثابت پایین: دکمه‌ها همیشه زیر انگشت شست‌اند.', 'tekto-core' ),
		] );
		$this->add_control( 'filters_text', [ 'label' => esc_html__( 'متن دکمهٔ فیلتر', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'فیلتر ها', 'tekto-core' ) ] );
		$this->add_control( 'filters_icon_type', [ 'label' => esc_html__( 'آیکون فیلتر', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ] ] );
		$this->add_control( 'filters_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ 'filters_icon_type' => Icons::CUSTOM ] ] );
		$this->add_control( 'show_badge', [ 'label' => esc_html__( 'تعداد فیلترهای فعال روی دکمه', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->add_control( 'sort_icon_type', [ 'label' => esc_html__( 'آیکون ترتیب', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو (↓≡)', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ], 'condition' => [ 'show_sort' => 'yes' ] ] );
		$this->add_control( 'sort_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ 'show_sort' => 'yes', 'sort_icon_type' => Icons::CUSTOM ] ] );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_filters', [ 'label' => esc_html__( 'پنل فیلتر ها', 'tekto-core' ) ] );
		$this->add_control( 'sheet_title', [ 'label' => esc_html__( 'عنوان پنل', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'فیلتر ها', 'tekto-core' ) ] );

		$t = new Repeater();
		$t->add_control( 'type', [ 'label' => esc_html__( 'نوع', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'stock', 'options' => [ 'stock' => esc_html__( 'فقط کالاهای موجود', 'tekto-core' ), 'term' => esc_html__( 'کلاس حمل / برچسب… (ارسال رایگان)', 'tekto-core' ), 'sale' => esc_html__( 'فقط تخفیف‌دار', 'tekto-core' ), 'featured' => esc_html__( 'فقط ویژه', 'tekto-core' ) ] ] );
		$t->add_control( 'term', [ 'label' => esc_html__( 'کدام', 'tekto-core' ), 'type' => Controls_Manager::SELECT2, 'options' => Toggles_Config::term_options(), 'label_block' => true, 'condition' => [ 'type' => 'term' ] ] );
		$t->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خالی = طبق نوع', 'tekto-core' ) ] );
		$this->add_control( 'toggles', [
			'label'       => esc_html__( 'سوییچ‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $t->get_controls(),
			'default'     => [
				[ '_id' => 'stock', 'type' => 'stock', 'label' => esc_html__( 'کالاهای موجود', 'tekto-core' ) ],
				[ '_id' => 'free', 'type' => 'term', 'term' => '', 'label' => esc_html__( 'ارسال رایگان', 'tekto-core' ) ],
			],
			'title_field' => '{{{ label || type }}}',
		] );

		$g = new Repeater();
		$g->add_control( 'type', [ 'label' => esc_html__( 'بخش', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'sub', 'options' => [ 'cat' => esc_html__( 'دسته های اصلی', 'tekto-core' ), 'sub' => esc_html__( 'دسته های فرعی', 'tekto-core' ), 'branch' => esc_html__( 'شاخه', 'tekto-core' ), 'tax' => esc_html__( 'برند / ویژگی / برچسب', 'tekto-core' ) ] ] );
		$g->add_control( 'taxonomy', [ 'label' => esc_html__( 'طبقه‌بندی', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'options' => self::taxonomy_options(), 'default' => Filter_Config::brand_taxonomy(), 'condition' => [ 'type' => 'tax' ] ] );
		$g->add_control( 'title', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خالی = طبق بخش', 'tekto-core' ) ] );
		$g->add_control( 'search', [ 'label' => esc_html__( 'جستجو در گزینه‌ها', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$g->add_control( 'orderby', [ 'label' => esc_html__( 'ترتیب گزینه‌ها', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'menu', 'options' => [ 'menu' => esc_html__( 'ترتیب ووکامرس', 'tekto-core' ), 'name' => esc_html__( 'الفبایی', 'tekto-core' ), 'count' => esc_html__( 'بیشترین محصول', 'tekto-core' ) ] ] );
		$this->add_control( 'groups', [
			'label'       => esc_html__( 'بخش‌های فیلتر', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $g->get_controls(),
			'default'     => Config::default_groups(),
			'title_field' => '{{{ title || ( { cat: "دسته های اصلی", sub: "دسته های فرعی", branch: "شاخه", tax: "برند" } )[ type ] }}}',
			'description' => esc_html__( 'هر بخش در پنل خودش باز می‌شود؛ بخشی که گزینه‌ای ندارد نمایش داده نمی‌شود (مثلاً شاخه تا زیر دسته‌ای نیست).', 'tekto-core' ),
		] );
		$this->add_control( 'counts', [ 'label' => esc_html__( 'عدد کنار گزینه‌ها', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'none', 'options' => [ 'none' => esc_html__( 'بدون عدد (طرح)', 'tekto-core' ), 'context' => esc_html__( 'با فیلترهای فعال', 'tekto-core' ), 'total' => esc_html__( 'کل', 'tekto-core' ) ] ] );
		$this->add_control( 'show_price', [ 'label' => esc_html__( 'محدوده قیمت', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'price_title', [ 'label' => esc_html__( 'عنوان قیمت', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'محدوده قیمت', 'tekto-core' ), 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_control( 'price_unit', [ 'label' => esc_html__( 'نمایش مبلغ', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'full', 'options' => [ 'full' => esc_html__( 'عدد کامل', 'tekto-core' ), 'auto' => esc_html__( 'با حروف (میلیون / هزار)', 'tekto-core' ) ], 'condition' => [ 'show_price' => 'yes' ] ] );
		$this->add_control( 'show_text', [ 'label' => esc_html__( 'دکمهٔ اعمال', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'نمایش {count} کالا', 'tekto-core' ), 'description' => esc_html__( '{count} = تعداد کالا با همین انتخاب‌ها، پیش از اعمال.', 'tekto-core' ), 'separator' => 'before' ] );
		$this->add_control( 'none_text', [ 'label' => esc_html__( 'وقتی کالایی نیست', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کالایی یافت نشد', 'tekto-core' ) ] );
		$this->add_control( 'clear_text', [ 'label' => esc_html__( 'دکمهٔ حذف', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'حذف فیلتر ها', 'tekto-core' ) ] );
		$this->add_control( 'commit_text', [ 'label' => esc_html__( 'دکمهٔ ثبت (پنل هر بخش)', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'ثبت فیلتر', 'tekto-core' ) ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_sort', [ 'label' => esc_html__( 'ترتیب', 'tekto-core' ) ] );
		$this->add_control( 'show_sort', [ 'label' => esc_html__( 'دکمهٔ ترتیب', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'sort_title', [ 'label' => esc_html__( 'عنوان پنل', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'مرتب سازی بر اساس', 'tekto-core' ), 'condition' => [ 'show_sort' => 'yes' ] ] );
		$r = new Repeater();
		$r->add_control( 'sort', [ 'label' => esc_html__( 'ترتیب', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'date', 'options' => array_diff_key( Sort_Config::names(), [ 'relevance' => 1 ] ) ] );
		$r->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT ] );
		$this->add_control( 'sorts', [
			'label'       => esc_html__( 'گزینه‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'default'     => Config::default_sorts(),
			'title_field' => '{{{ label || sort }}}',
			'description' => esc_html__( '«پربازدید ترین» از متای views افزونهٔ آمار بازدید (مثل WP-PostViews) می‌خواند.', 'tekto-core' ),
			'condition'   => [ 'show_sort' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_list', [ 'label' => esc_html__( 'اتصال به فهرست', 'tekto-core' ) ] );
		$this->list_link_controls();
		$this->end_controls_section();

		$this->style_controls();
	}

	private static function taxonomy_options(): array {
		$out = [];
		foreach ( \Tekto_Core\Integrations\List_Terms::taxonomies() as $tax ) {
			if ( 'product_cat' === $tax ) {
				continue;
			}
			$obj         = function_exists( 'get_taxonomy' ) ? get_taxonomy( $tax ) : null;
			$out[ $tax ] = $obj && isset( $obj->labels->singular_name ) ? $obj->labels->singular_name . ' (' . $tax . ')' : $tax;
		}

		return $out;
	}

	private function style_controls(): void {
		$w   = '{{WRAPPER}} .tk-mb';
		$bar = $w . ' .tk-mb__bar';
		$btn = $w . ' .tk-mb__btn, ' . $w . ' .tk-so__trigger';
		$pf  = $w . ' .tk-pf';
		$so  = $w . ' .tk-so';

		/* ---------- ۱. نوار ---------- */
		$this->kit_section( 'st_bar', esc_html__( 'نوار', 'tekto-core' ) );
		$this->add_control( 'st_bar_layout', [
			'label'        => esc_html__( 'چیدمان دکمه‌ها', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'between',
			'options'      => [ 'between' => esc_html__( 'دو سر (طرح)', 'tekto-core' ), 'fill' => esc_html__( 'هر کدام نصف', 'tekto-core' ), 'start' => esc_html__( 'کنار هم', 'tekto-core' ) ],
			'prefix_class' => 'tk-mb-layout-',
		] );
		$this->kit_slider( 'st_bar_gap', esc_html__( 'فاصلهٔ دکمه‌ها', 'tekto-core' ), $bar, 'gap', 0, 40 );
		$this->kit_box( 'st_bar', $bar );
		$this->kit_color( 'st_fixed_bg', esc_html__( 'پس‌زمینهٔ نوار ثابت پایین', 'tekto-core' ), $w, '--tk-mb-fixed-bg', [ 'condition' => [ 'bar_position!' => 'inline' ] ] );
		$this->end_controls_section();

		/* ---------- ۲. دکمه‌های نوار ---------- */
		$this->kit_section( 'st_btn', esc_html__( 'دکمه‌های فیلتر و ترتیب', 'tekto-core' ) );
		$this->kit_typo( 'st_btn_typo', $w . ' .tk-mb__btn-text, ' . $w . ' .tk-so__trigger .tk-so__value', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_slider( 'st_btn_h', esc_html__( 'ارتفاع', 'tekto-core' ), $btn, 'min-height', 28, 80 );
		$this->kit_slider( 'st_btn_inner', esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ), $btn, 'gap', 0, 24 );
		$this->kit_dims( 'st_btn_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $btn, 'padding' );
		$this->kit_dims( 'st_btn_radius', esc_html__( 'گردی', 'tekto-core' ), $btn, 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_btn_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $btn, 'border-width', 0, 4 );
		$this->kit_heading( 'st_btn_icon_h', esc_html__( 'آیکون', 'tekto-core' ) );
		$this->kit_slider( 'st_btn_icon', esc_html__( 'اندازه', 'tekto-core' ), $w . ' .tk-mb__icon, ' . $w . ' .tk-so__trigger .tk-so__icon', 'font-size', 10, 40 );
		$this->kit_states( 'st_btn', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $btn ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' .tk-mb__btn:hover, ' . $w . ' .tk-so__trigger:hover' ],
			'open'   => [ esc_html__( 'باز', 'tekto-core' ), $w . ' .tk-mb__btn[aria-expanded="true"], ' . $w . ' .tk-so.is-open .tk-so__trigger' ],
		], [ 'color', 'bg', 'border', 'icon', 'shadow' ], '%s .tk-mb__icon, %s .tk-so__icon' );
		$this->kit_heading( 'st_badge_h', esc_html__( 'نشان تعداد فیلترها روی دکمه', 'tekto-core' ) );
		$this->kit_color( 'st_badge_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w . ' .tk-mb__badge', 'background-color', [ 'condition' => [ 'show_badge' => 'yes' ] ] );
		$this->kit_color( 'st_badge_c', esc_html__( 'رنگ عدد', 'tekto-core' ), $w . ' .tk-mb__badge', 'color', [ 'condition' => [ 'show_badge' => 'yes' ] ] );
		$this->end_controls_section();

		/* ---------- ۳. پنل‌ها ---------- */
		$this->kit_section( 'st_sheet', esc_html__( 'پنل‌ها (فیلتر، بخش‌ها، ترتیب)', 'tekto-core' ) );
		$this->kit_color( 'st_sheet_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-mb-sheet-bg' );
		$this->kit_slider( 'st_sheet_r', esc_html__( 'گردی بالا', 'tekto-core' ), $w, '--tk-mb-sheet-r: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'st_sheet_pad', esc_html__( 'فاصلهٔ کناره‌ها', 'tekto-core' ), $w, '--tk-mb-sheet-pad: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_slider( 'st_sheet_max', esc_html__( 'بیشترین ارتفاع (٪ صفحه)', 'tekto-core' ), $w, '--tk-mb-sheet-max: {{SIZE}}dvh;', 40, 100, [ 'px' ] );
		$this->kit_shadow( 'st_sheet_shadow', $w . ' .tk-mb__sheet, ' . $so . '.is-sheet .tk-so__panel', '', esc_html__( 'سایه', 'tekto-core' ) );
		$this->kit_heading( 'st_backdrop_h', esc_html__( 'پشت پنل', 'tekto-core' ) );
		$this->kit_color( 'st_backdrop', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-mb-backdrop' );
		$this->kit_slider( 'st_blur', esc_html__( 'تاری صفحهٔ پشت', 'tekto-core' ), $w, '--tk-mb-blur: {{SIZE}}{{UNIT}};', 0, 20 );
		$this->kit_heading( 'st_motion_h', esc_html__( 'حرکت', 'tekto-core' ) );
		$this->kit_slider( 'st_dur', esc_html__( 'سرعت باز و بسته شدن (ms)', 'tekto-core' ), $w, '--tk-mb-dur: {{SIZE}}ms;', 150, 900, [ 'px' ] );
		$this->kit_color( 'st_handle', esc_html__( 'دستگیرهٔ کشیدن (شفاف = پنهان)', 'tekto-core' ), $w, '--tk-mb-handle' );
		$this->end_controls_section();

		/* ---------- ۴. سربرگ پنل ---------- */
		$this->kit_section( 'st_head', esc_html__( 'سربرگ پنل', 'tekto-core' ) );
		$this->kit_typo( 'st_title_typo', $w . ' .tk-mb__title, ' . $so . '.is-sheet .tk-so__title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-mb__title, ' . $so . '.is-sheet .tk-so__title' );
		$this->kit_slider( 'st_head_top', esc_html__( 'فاصلهٔ بالا', 'tekto-core' ), $w, '--tk-mb-head-top: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_slider( 'st_head_bottom', esc_html__( 'فاصلهٔ پایین', 'tekto-core' ), $w, '--tk-mb-head-bottom: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_heading( 'st_close_h', esc_html__( 'دکمهٔ ✕', 'tekto-core' ) );
		$this->kit_slider( 'st_close', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-mb-close: {{SIZE}}{{UNIT}};', 24, 64 );
		$this->kit_slider( 'st_close_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w, '--tk-mb-close-icon: {{SIZE}}{{UNIT}};', 10, 32 );
		$this->kit_slider( 'st_close_r', esc_html__( 'گردی', 'tekto-core' ), $w, '--tk-mb-close-r: {{SIZE}}{{UNIT}};', 0, 32 );
		$this->kit_color( 'st_close_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-mb-close-bg' );
		$this->kit_color( 'st_close_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $w, '--tk-mb-close-c' );
		$this->kit_color( 'st_close_b', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w, '--tk-mb-close-border' );
		$this->kit_heading( 'st_div_h', esc_html__( 'خط زیر سربرگ', 'tekto-core' ) );
		$this->add_control( 'st_div_style', [
			'label'     => esc_html__( 'نوع', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [ '' => esc_html__( 'خط‌چین (طرح)', 'tekto-core' ), 'solid' => esc_html__( 'ممتد', 'tekto-core' ), 'dotted' => esc_html__( 'نقطه‌چین', 'tekto-core' ), 'none' => esc_html__( 'بدون خط', 'tekto-core' ) ],
			'selectors' => [ $w => '--tk-mb-divider-style: {{VALUE}};' ],
		] );
		$this->kit_color( 'st_div_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-mb-divider' );
		$this->kit_slider( 'st_div_w', esc_html__( 'ضخامت', 'tekto-core' ), $w, '--tk-mb-divider-w: {{SIZE}}{{UNIT}};', 0, 4 );
		$this->end_controls_section();

		/* ---------- ۵. ردیف‌ها و سوییچ‌ها ---------- */
		$this->kit_section( 'st_rows', esc_html__( 'ردیف‌ها و سوییچ‌های پنل فیلتر', 'tekto-core' ) );
		$this->kit_typo( 'st_row_typo', $w . ' .tk-mb__row-title' );
		$this->kit_color( 'st_row_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-mb__row-title' );
		$this->kit_slider( 'st_row_gap', esc_html__( 'فاصلهٔ ردیف‌ها', 'tekto-core' ), $w, '--tk-mb-row-gap: {{SIZE}}{{UNIT}};', 0, 48 );
		$this->kit_slider( 'st_row_h', esc_html__( 'کمترین ارتفاع ردیف', 'tekto-core' ), $w, '--tk-mb-row-h: {{SIZE}}{{UNIT}};', 20, 90 );
		$this->kit_slider( 'st_body_top', esc_html__( 'فاصلهٔ ردیف اول از خط بالا', 'tekto-core' ), $w . ' .tk-mb__body', 'padding-top', 0, 48 );
		$this->kit_color( 'st_row_sep', esc_html__( 'خط بین ردیف‌ها', 'tekto-core' ), $w, '--tk-mb-row-sep' );
		$this->kit_slider( 'st_chev', esc_html__( 'اندازهٔ فلش', 'tekto-core' ), $w, '--tk-mb-chev: {{SIZE}}{{UNIT}};', 8, 32 );
		$this->kit_color( 'st_chev_c', esc_html__( 'رنگ فلش', 'tekto-core' ), $w, '--tk-mb-chev-c' );
		$this->kit_color( 'st_rbadge_bg', esc_html__( 'نشان تعداد انتخاب: زمینه', 'tekto-core' ), $w, '--tk-mb-badge-bg' );
		$this->kit_color( 'st_rbadge_c', esc_html__( 'نشان تعداد انتخاب: عدد', 'tekto-core' ), $w, '--tk-mb-badge-c' );
		$this->kit_heading( 'st_sw_h', esc_html__( 'کلید', 'tekto-core' ) );
		$lt = $w . ' .tk-mb__toggles';
		$this->kit_slider( 'st_sw_w', esc_html__( 'عرض', 'tekto-core' ), $lt, '--tk-lt-sw-w: {{SIZE}}{{UNIT}};', 24, 80 );
		$this->kit_slider( 'st_sw_hh', esc_html__( 'ارتفاع', 'tekto-core' ), $lt, '--tk-lt-sw-h: {{SIZE}}{{UNIT}};', 12, 44 );
		$this->kit_slider( 'st_knob', esc_html__( 'اندازهٔ دایره', 'tekto-core' ), $lt, '--tk-lt-knob: {{SIZE}}{{UNIT}};', 8, 40 );
		$this->start_controls_tabs( 'st_sw_tabs' );
		foreach ( [ 'off' => esc_html__( 'خاموش', 'tekto-core' ), 'on' => esc_html__( 'روشن', 'tekto-core' ) ] as $state => $label ) {
			$this->start_controls_tab( 'st_sw_tab_' . $state, [ 'label' => $label ] );
			$this->kit_color( 'st_sw_bg_' . $state, esc_html__( 'زمینه', 'tekto-core' ), $lt, '--tk-lt-' . $state . '-bg' );
			$this->kit_color( 'st_sw_knob_' . $state, esc_html__( 'دایره', 'tekto-core' ), $lt, '--tk-lt-' . $state . '-knob' );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->kit_slider( 'st_sw_dur', esc_html__( 'سرعت انیمیشن کلید (ms)', 'tekto-core' ), $lt, '--tk-lt-dur: {{SIZE}}ms;', 0, 800, [ 'px' ] );
		$this->end_controls_section();

		/* ---------- ۶. گزینه‌های بخش‌ها ---------- */
		$this->kit_section( 'st_opts', esc_html__( 'گزینه‌های بخش‌ها (چک‌باکس)', 'tekto-core' ) );
		$this->kit_typo( 'st_opt_typo', $pf . ' .tk-pf__name' );
		$this->kit_slider( 'st_opt_gap', esc_html__( 'فاصلهٔ گزینه‌ها', 'tekto-core' ), $pf, '--tk-pf-row-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->start_controls_tabs( 'st_opt_tabs' );
		$this->start_controls_tab( 'st_opt_tab_normal', [ 'label' => esc_html__( 'عادی', 'tekto-core' ) ] );
		$this->kit_color( 'st_opt_c', esc_html__( 'رنگ متن', 'tekto-core' ), $pf . ' .tk-pf__name' );
		$this->kit_color( 'st_box_bg', esc_html__( 'زمینهٔ چک‌باکس', 'tekto-core' ), $pf, '--tk-pf-box-bg' );
		$this->kit_color( 'st_box_edge', esc_html__( 'حاشیهٔ چک‌باکس', 'tekto-core' ), $pf, '--tk-pf-box-edge' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'st_opt_tab_on', [ 'label' => esc_html__( 'انتخاب‌شده', 'tekto-core' ) ] );
		$this->kit_color( 'st_opt_c_on', esc_html__( 'رنگ متن', 'tekto-core' ), $pf . ' .tk-pf__item.is-selected .tk-pf__name' );
		$this->kit_color( 'st_box_on', esc_html__( 'زمینهٔ چک‌باکس', 'tekto-core' ), $pf, '--tk-pf-box-on: {{VALUE}}; --tk-pf-box-on-edge: {{VALUE}};' );
		$this->kit_color( 'st_check', esc_html__( 'رنگ تیک', 'tekto-core' ), $pf, '--tk-pf-check' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->kit_slider( 'st_box', esc_html__( 'اندازهٔ چک‌باکس', 'tekto-core' ), $pf, '--tk-pf-box: {{SIZE}}{{UNIT}};', 12, 36 );
		$this->kit_slider( 'st_box_r', esc_html__( 'گردی چک‌باکس', 'tekto-core' ), $pf, '--tk-pf-box-radius: {{SIZE}}{{UNIT}};', 0, 18 );
		$this->end_controls_section();

		/* ---------- ۷. محدودهٔ قیمت ---------- */
		$pr = $w . ' .tk-pr';
		$this->kit_section( 'st_price', esc_html__( 'محدوده قیمت', 'tekto-core' ), [ 'show_price' => 'yes' ] );
		$this->kit_color( 'st_pr_track', esc_html__( 'رنگ نوار', 'tekto-core' ), $pr, '--tk-pr-track-c' );
		$this->kit_color( 'st_pr_range', esc_html__( 'رنگ بازهٔ انتخابی', 'tekto-core' ), $pr, '--tk-pr-range-c' );
		$this->kit_color( 'st_pr_thumb', esc_html__( 'رنگ حلقهٔ دستگیره', 'tekto-core' ), $pr, '--tk-pr-thumb-edge' );
		$this->kit_slider( 'st_pr_thumb_s', esc_html__( 'اندازهٔ دستگیره', 'tekto-core' ), $pr, '--tk-pr-thumb: {{SIZE}}{{UNIT}};', 12, 40 );
		$this->kit_typo( 'st_pr_labels', $pr . ' .tk-pr__labels', esc_html__( 'مبلغ زیر نوار', 'tekto-core' ) );
		$this->kit_color( 'st_pr_labels_c', esc_html__( 'رنگ مبلغ', 'tekto-core' ), $pr . ' .tk-pr__labels' );
		$this->kit_typo( 'st_pr_input', $pr . ' .tk-pr__input', esc_html__( 'عدد خانه‌ها', 'tekto-core' ) );
		$this->kit_color( 'st_pr_box_b', esc_html__( 'حاشیهٔ خانه‌ها', 'tekto-core' ), $pr . ' .tk-pr__box', 'border-color' );
		$this->end_controls_section();

		/* ---------- ۸. دکمه‌های پایین پنل ---------- */
		$f = $w . ' .tk-mb__foot button';
		$this->kit_section( 'st_foot', esc_html__( 'دکمه‌های پایین پنل', 'tekto-core' ) );
		$this->add_control( 'st_foot_layout', [
			'label'        => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'end',
			'options'      => [ 'end' => esc_html__( 'سمت چپ (طرح)', 'tekto-core' ), 'fill' => esc_html__( 'تمام‌عرض', 'tekto-core' ) ],
			'prefix_class' => 'tk-mb-foot-',
		] );
		$this->kit_typo( 'st_foot_typo', $f );
		$this->kit_slider( 'st_foot_h', esc_html__( 'ارتفاع', 'tekto-core' ), $f, 'min-height', 32, 80 );
		$this->kit_dims( 'st_foot_radius', esc_html__( 'گردی', 'tekto-core' ), $f, 'border-radius', [ 'px' ] );
		$this->kit_slider( 'st_foot_gap', esc_html__( 'فاصلهٔ دو دکمه', 'tekto-core' ), $w . ' .tk-mb__foot', 'gap', 0, 32 );
		$this->kit_slider( 'st_foot_top', esc_html__( 'فاصله از بالا (آخرین ردیف)', 'tekto-core' ), $w, '--tk-mb-foot-top: {{SIZE}}{{UNIT}};', 0, 64 );
		$this->kit_slider( 'st_foot_bottom', esc_html__( 'فاصله از پایین صفحه', 'tekto-core' ), $w, '--tk-mb-foot-bottom: {{SIZE}}{{UNIT}};', 0, 64 );
		$this->start_controls_tabs( 'st_foot_tabs' );
		$this->start_controls_tab( 'st_go_tab', [ 'label' => esc_html__( 'نمایش / ثبت', 'tekto-core' ) ] );
		$this->kit_color( 'st_go_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-mb-accent' );
		$this->kit_color( 'st_go_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-mb__foot .tk-mb__show, ' . $w . ' .tk-mb__foot .tk-mb__commit' );
		$this->kit_shadow( 'st_go_shadow', $w . ' .tk-mb__foot .tk-mb__show, ' . $w . ' .tk-mb__foot .tk-mb__commit' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'st_clear_tab', [ 'label' => esc_html__( 'حذف فیلتر ها', 'tekto-core' ) ] );
		$this->kit_color( 'st_clear_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w . ' .tk-mb__clear', 'background-color' );
		$this->kit_color( 'st_clear_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-mb__clear' );
		$this->kit_color( 'st_clear_b', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w . ' .tk-mb__clear', 'border-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---------- ۹. پنل ترتیب ---------- */
		$this->kit_section( 'st_sort', esc_html__( 'گزینه‌های ترتیب', 'tekto-core' ), [ 'show_sort' => 'yes' ] );
		$this->kit_typo( 'st_sort_typo', $so . ' .tk-so__option' );
		$this->kit_dims( 'st_sort_pad', esc_html__( 'فاصلهٔ داخلی گزینه', 'tekto-core' ), $so . '.is-sheet .tk-so__option', 'padding', [ 'px' ] );
		$this->start_controls_tabs( 'st_sort_tabs' );
		$this->start_controls_tab( 'st_sort_tab_n', [ 'label' => esc_html__( 'عادی', 'tekto-core' ) ] );
		$this->kit_color( 'st_sort_c', esc_html__( 'رنگ متن', 'tekto-core' ), $so, '--tk-so-sheet-c' );
		$this->kit_color( 'st_radio_edge', esc_html__( 'حلقهٔ دایره', 'tekto-core' ), $so, '--tk-so-radio-edge' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'st_sort_tab_a', [ 'label' => esc_html__( 'فعال', 'tekto-core' ) ] );
		$this->kit_color( 'st_sort_c_on', esc_html__( 'رنگ متن', 'tekto-core' ), $so, '--tk-so-opt-active-c' );
		$this->kit_color( 'st_radio_on', esc_html__( 'رنگ دایره و حلقه', 'tekto-core' ), $so, '--tk-so-check' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->kit_slider( 'st_radio', esc_html__( 'اندازهٔ دایره', 'tekto-core' ), $so . ' .tk-so__radio', 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};', 12, 32 );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s     = $this->get_settings_for_display();
			$c     = Config::from_settings( $s );
			$pages = List_Source::pages( $c->source, $c->query_id, $c->jet_query );
			$count = null !== $pages ? (int) $pages['items'] : ( $this->is_edit_mode() ? 120 : null );

			$html = Renderer::render( $c, $count, $this->get_id(), Renderer::icons( $s ) );
			if ( $this->is_edit_mode() ) {
				$html = Renderer::editor_preview( $html, (string) ( $s['editor_preview'] ?? 'main' ) );
			}
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
			if ( $this->is_edit_mode() && 'all' !== $c->show_on ) {
				$this->editor_notice( 'tablet' === $c->show_on ? __( 'این نوار روی سایت فقط در موبایل و تبلت دیده می‌شود.', 'tekto-core' ) : __( 'این نوار روی سایت فقط در موبایل دیده می‌شود.', 'tekto-core' ) );
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core mobile bar: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش نوار موبایل؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
