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
		$w = '{{WRAPPER}} .tk-mb';
		$b = $w . ' .tk-mb__btn, ' . $w . ' .tk-so__trigger';

		$this->kit_section( 'st_bar', esc_html__( 'نوار و دکمه‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_bar_gap', esc_html__( 'فاصلهٔ دو دکمه', 'tekto-core' ), $w . ' .tk-mb__bar', 'gap', 0, 40 );
		$this->add_control( 'st_bar_layout', [
			'label'                => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'between',
			'options'              => [ 'between' => esc_html__( 'دو سر (طرح)', 'tekto-core' ), 'fill' => esc_html__( 'هر کدام نصف', 'tekto-core' ), 'start' => esc_html__( 'کنار هم', 'tekto-core' ) ],
			'prefix_class'         => 'tk-mb-layout-',
		] );
		$this->kit_slider( 'st_btn_h', esc_html__( 'ارتفاع دکمه', 'tekto-core' ), $b, 'min-height', 28, 80 );
		$this->kit_typo( 'st_btn_typo', $w . ' .tk-mb__btn-text, ' . $w . ' .tk-so__value', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_slider( 'st_btn_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w . ' .tk-mb__icon, ' . $w . ' .tk-so__icon', 'font-size', 10, 40 );
		$this->kit_dims( 'st_btn_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $b, 'padding' );
		$this->kit_dims( 'st_btn_radius', esc_html__( 'گردی', 'tekto-core' ), $b, 'border-radius', [ 'px' ] );
		$this->kit_states( 'st_btn', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $b ],
			'active' => [ esc_html__( 'فشرده / باز', 'tekto-core' ), $w . ' .tk-mb__btn:active, ' . $w . ' .tk-mb__btn[aria-expanded="true"], ' . $w . ' .tk-so.is-open .tk-so__trigger' ],
		], [ 'color', 'bg', 'border' ] );
		$this->kit_color( 'st_btn_icon_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $w . ' .tk-mb__icon, ' . $w . ' .tk-so__icon' );
		$this->kit_color( 'st_badge_bg', esc_html__( 'رنگ نشان تعداد', 'tekto-core' ), $w, '--tk-mb-accent' );
		$this->end_controls_section();

		$s = $w . ' .tk-mb__sheet';
		$this->kit_section( 'st_sheet', esc_html__( 'پنل‌ها', 'tekto-core' ) );
		$this->kit_color( 'st_sheet_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-mb-sheet-bg' );
		$this->kit_color( 'st_backdrop', esc_html__( 'رنگ پشت پنل', 'tekto-core' ), $w, '--tk-mb-backdrop' );
		$this->kit_slider( 'st_sheet_r', esc_html__( 'گردی بالا', 'tekto-core' ), $w, '--tk-mb-sheet-r: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'st_sheet_pad', esc_html__( 'فاصلهٔ داخلی کناره‌ها', 'tekto-core' ), $s, 'padding-inline', 0, 48 );
		$this->kit_typo( 'st_title_typo', $s . ' .tk-mb__title, {{WRAPPER}} .tk-so.is-sheet .tk-so__title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $s . ' .tk-mb__title, {{WRAPPER}} .tk-so.is-sheet .tk-so__title' );
		$this->kit_color( 'st_divider_c', esc_html__( 'رنگ خط‌چین زیر عنوان', 'tekto-core' ), $w, '--tk-mb-divider' );
		$this->kit_heading( 'st_rows_h', esc_html__( 'ردیف‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_row_typo', $s . ' .tk-mb__row-title' );
		$this->kit_color( 'st_row_c', esc_html__( 'رنگ', 'tekto-core' ), $s . ' .tk-mb__row-title' );
		$this->kit_slider( 'st_row_h', esc_html__( 'ارتفاع ردیف', 'tekto-core' ), $w, '--tk-mb-row-h: {{SIZE}}{{UNIT}};', 32, 90 );
		$this->kit_color( 'st_chev_c', esc_html__( 'رنگ فلش', 'tekto-core' ), $s . ' .tk-mb__chev' );
		$this->end_controls_section();

		$this->kit_section( 'st_foot', esc_html__( 'دکمه‌های پایین پنل', 'tekto-core' ) );
		$this->kit_typo( 'st_foot_typo', $w . ' .tk-mb__foot button' );
		$this->kit_dims( 'st_foot_radius', esc_html__( 'گردی', 'tekto-core' ), $w . ' .tk-mb__foot button', 'border-radius', [ 'px' ] );
		$this->kit_slider( 'st_foot_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w . ' .tk-mb__foot button', 'min-height', 32, 80 );
		$this->add_control( 'st_foot_layout', [
			'label'        => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'end',
			'options'      => [ 'end' => esc_html__( 'سمت چپ (طرح)', 'tekto-core' ), 'fill' => esc_html__( 'تمام‌عرض', 'tekto-core' ) ],
			'prefix_class' => 'tk-mb-foot-',
		] );
		$this->kit_heading( 'st_go_h', esc_html__( 'نمایش / ثبت', 'tekto-core' ) );
		$this->kit_color( 'st_go_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-mb-accent' );
		$this->kit_color( 'st_go_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-mb__show, ' . $w . ' .tk-mb__commit' );
		$this->kit_heading( 'st_clear_h', esc_html__( 'حذف فیلتر ها', 'tekto-core' ) );
		$this->kit_color( 'st_clear_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w . ' .tk-mb__clear', 'background-color' );
		$this->kit_color( 'st_clear_c', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-mb__clear' );
		$this->kit_color( 'st_clear_b', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w . ' .tk-mb__clear', 'border-color' );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s     = $this->get_settings_for_display();
			$c     = Config::from_settings( $s );
			$pages = List_Source::pages( $c->source, $c->query_id, $c->jet_query );
			$count = null !== $pages ? (int) $pages['items'] : ( $this->is_edit_mode() ? 120 : null );

			echo Renderer::render( $c, $count, $this->get_id(), Renderer::icons( $s ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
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
