<?php
namespace Tekto_Core\Widgets\Product_Filter;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\List_Link_Controls;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «فیلتر محصولات» (چک‌باکس): دسته‌های اصلی، زیر دسته‌ها، شاخه‌ها و هر
 * طبقه‌بندی محصول (برند…)؛ داخل هر بخش «یکی از»، بین بخش‌ها و با جستجو و
 * بقیهٔ فیلترها «و». همگام با فهرست بدون بارگذاری صفحه (product-filter.js).
 */
class Product_Filter extends Widget_Base {

	use List_Link_Controls;
	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-filter';
	}

	public function get_title(): string {
		return esc_html__( 'فیلتر محصولات', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-filter';
	}

	public function get_keywords(): array {
		return [ 'filter', 'facet', 'checkbox', 'category', 'brand', 'shop', 'jetengine', 'فیلتر', 'دسته', 'برند', 'شاخه', 'فروشگاه', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-filter', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-loop', 'tekto-product-filter' ];
	}

	protected function register_controls(): void {
		$this->content_controls();
		$this->style_controls();
	}

	/** طبقه‌بندی‌های محصول برای انتخاب در بخش «طبقه‌بندی» */
	private static function taxonomy_options(): array {
		$out = [];
		foreach ( List_Terms::taxonomies() as $tax ) {
			if ( 'product_cat' === $tax ) {
				continue;
			}
			$obj         = get_taxonomy( $tax );
			$out[ $tax ] = ( $obj && isset( $obj->labels->name ) ? $obj->labels->name : $tax ) . ' (' . $tax . ')';
		}

		return $out;
	}

	private function content_controls(): void {
		$brand = Config::brand_taxonomy();
		$taxes = self::taxonomy_options();

		$this->start_controls_section( 'section_groups', [ 'label' => esc_html__( 'بخش‌های فیلتر', 'tekto-core' ) ] );

		$r = new Repeater();
		$r->add_control( 'enabled', [ 'label' => esc_html__( 'فعال', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$r->add_control( 'type', [
			'label'   => esc_html__( 'نوع', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'sub',
			'options' => [
				'cat'    => esc_html__( 'دسته‌های اصلی', 'tekto-core' ),
				'sub'    => esc_html__( 'دسته‌های فرعی (زیرِ دستهٔ صفحه)', 'tekto-core' ),
				'branch' => esc_html__( 'شاخه (زیرِ دسته‌های فرعی)', 'tekto-core' ),
				'tax'    => esc_html__( 'برند / ویژگی / برچسب', 'tekto-core' ),
			],
		] );
		$r->add_control( 'taxonomy', [
			'label'       => esc_html__( 'طبقه‌بندی', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => $taxes,
			'default'     => $brand,
			'description' => esc_html__( 'برند ووکامرس، برند افزونه‌ها یا ویژگی‌های محصول (pa_…).', 'tekto-core' ),
			'condition'   => [ 'type' => 'tax' ],
		] );
		$r->add_control( 'title', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خالی = پیش‌فرض نوع', 'tekto-core' ) ] );
		$r->add_control( 'all_label', [ 'label' => esc_html__( 'متن گزینهٔ «همه»', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'همه دسته ها', 'tekto-core' ) ] );
		$r->add_control( 'logic', [
			'label'       => esc_html__( 'چند انتخاب در همین بخش', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'or',
			'toggle'      => false,
			'options'     => [
				'or'  => [ 'title' => esc_html__( 'یکی از این‌ها (یا)', 'tekto-core' ), 'icon' => 'eicon-plus-circle-o' ],
				'and' => [ 'title' => esc_html__( 'همهٔ این‌ها با هم (و)', 'tekto-core' ), 'icon' => 'eicon-check-circle-o' ],
			],
			'description' => esc_html__( '«و» فقط برای برند/ویژگی (مثلاً محصولی که هم «ضدآب» است هم «بی‌سیم»). بین بخش‌ها همیشه «و».', 'tekto-core' ),
			'condition'   => [ 'type' => 'tax' ],
		] );
		$r->add_control( 'orderby', [
			'label'   => esc_html__( 'ترتیب گزینه‌ها', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'menu',
			'options' => [
				'menu'  => esc_html__( 'ترتیب دلخواه ووکامرس (کشیدن و رها کردن)', 'tekto-core' ),
				'name'  => esc_html__( 'الفبایی', 'tekto-core' ),
				'count' => esc_html__( 'بیشترین محصول', 'tekto-core' ),
			],
		] );
		$r->add_control( 'state', [
			'label'   => esc_html__( 'حالت اولیه', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'open',
			'options' => [
				'open'          => esc_html__( 'باز', 'tekto-core' ),
				'closed_mobile' => esc_html__( 'باز؛ در موبایل بسته', 'tekto-core' ),
				'closed'        => esc_html__( 'بسته', 'tekto-core' ),
			],
		] );
		$r->add_control( 'collapsible', [ 'label' => esc_html__( 'باز و بسته شود', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$r->add_control( 'limit', [
			'label'       => esc_html__( '«نمایش بیشتر» بعد از', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'placeholder' => '0',
			'description' => esc_html__( '۰ = همه با اسکرول (ارتفاع در تب استایل).', 'tekto-core' ),
		] );
		$r->add_control( 'search', [ 'label' => esc_html__( 'جستجو داخل بخش', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'description' => esc_html__( 'برای بخش‌های بلند (بیش از ۶ گزینه).', 'tekto-core' ) ] );
		$r->add_control( 'hide_empty', [ 'label' => esc_html__( 'پنهان کردن ترم‌های بی‌محصول', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$r->add_control( 'hide_alone', [ 'label' => esc_html__( 'بخش بی‌گزینه پنهان شود', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'مثلاً «شاخه» وقتی دسته زیرشاخه ندارد.', 'tekto-core' ) ] );
		$r->add_control( 'only_shop', [ 'label' => esc_html__( 'فقط در فروشگاه (نه داخل دسته)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'type' => 'cat' ] ] );
		$r->add_control( 'exclude', [ 'label' => esc_html__( 'حذف این ترم‌ها (شناسه)', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => '12, 45' ] );

		$this->add_control( 'groups', [
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ "yes" === enabled ? "" : "⏸ " }}}{{{ title || ( { cat: "دسته‌های اصلی", sub: "دسته‌های فرعی", branch: "شاخه", tax: "طبقه‌بندی" } )[ type ] }}}',
			'default'     => array_values( array_filter( [
				[ 'type' => 'cat', 'title' => esc_html__( 'دسته های اصلی', 'tekto-core' ), 'all_label' => esc_html__( 'همه دسته ها', 'tekto-core' ) ],
				[ 'type' => 'sub', 'title' => esc_html__( 'دسته های فرعی', 'tekto-core' ), 'all_label' => esc_html__( 'همه دسته ها', 'tekto-core' ) ],
				[ 'type' => 'branch', 'title' => esc_html__( 'شاخه', 'tekto-core' ), 'all_label' => esc_html__( 'همه شاخه ها', 'tekto-core' ) ],
				'' !== $brand ? [ 'type' => 'tax', 'taxonomy' => $brand, 'title' => esc_html__( 'برند', 'tekto-core' ), 'all_label' => esc_html__( 'همه برندها', 'tekto-core' ) ] : null,
			] ) ),
		] );
		$this->add_control( 'groups_help', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'ترتیب بخش‌ها را با کشیدن عوض کنید. داخل هر بخش «یکی از»، بین بخش‌ها و با جستجو «و». با عوض شدن دستهٔ اصلی، فرعی‌ها و شاخه‌ها خودشان به‌روز می‌شوند.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_behavior', [ 'label' => esc_html__( 'رفتار', 'tekto-core' ) ] );
		$this->add_control( 'apply', [
			'label'       => esc_html__( 'اعمال فیلتر', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'instant',
			'toggle'      => false,
			'options'     => [
				'instant' => [ 'title' => esc_html__( 'فوری با هر انتخاب', 'tekto-core' ), 'icon' => 'eicon-flash' ],
				'button'  => [ 'title' => esc_html__( 'با دکمهٔ «اعمال فیلتر»', 'tekto-core' ), 'icon' => 'eicon-button' ],
			],
		] );
		$this->add_control( 'counts', [
			'label'   => esc_html__( 'تعداد کنار گزینه‌ها', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'none',
			'options' => [
				'none'    => esc_html__( 'نمایش داده نشود (طرح)', 'tekto-core' ),
				'context' => esc_html__( 'با فیلترهای فعال (دقیق)', 'tekto-core' ),
				'total'   => esc_html__( 'کل محصولات ترم', 'tekto-core' ),
			],
		] );
		$this->add_control( 'zero', [
			'label'       => esc_html__( 'گزینه‌ای که نتیجه ندارد', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'hide',
			'options'     => [
				'hide'    => esc_html__( 'نمایش داده نشود', 'tekto-core' ),
				'disable' => esc_html__( 'کم‌رنگ و غیرفعال', 'tekto-core' ),
				'show'    => esc_html__( 'عادی', 'tekto-core' ),
			],
			'description' => esc_html__( 'بر اساس فیلترهای فعال حساب می‌شود، حتی وقتی تعداد نمایش داده نمی‌شود.', 'tekto-core' ),
		] );
		$this->add_control( 'show_all', [ 'label' => esc_html__( 'گزینهٔ «همه» در هر بخش', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'chips', [ 'label' => esc_html__( 'فیلترهای فعال بالای ویجت (با حذف تکی و «حذف همه»)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->add_control( 'remember', [ 'label' => esc_html__( 'باز/بسته بودن بخش‌ها به خاطر بماند', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_texts', [ 'label' => esc_html__( 'متن‌ها و آیکون‌ها', 'tekto-core' ) ] );
		foreach ( [
			'apply_text'         => [ esc_html__( 'دکمهٔ اعمال', 'tekto-core' ), esc_html__( 'اعمال فیلتر', 'tekto-core' ) ],
			'chips_title'        => [ esc_html__( 'عنوان فیلترهای فعال', 'tekto-core' ), esc_html__( 'فیلترهای فعال', 'tekto-core' ) ],
			'clear_text'         => [ esc_html__( 'حذف همه', 'tekto-core' ), esc_html__( 'حذف همه', 'tekto-core' ) ],
			'more_text'          => [ esc_html__( 'نمایش بیشتر', 'tekto-core' ), esc_html__( 'نمایش بیشتر', 'tekto-core' ) ],
			'less_text'          => [ esc_html__( 'نمایش کمتر', 'tekto-core' ), esc_html__( 'نمایش کمتر', 'tekto-core' ) ],
			'search_placeholder' => [ esc_html__( 'راهنمای جستجوی داخل بخش', 'tekto-core' ), esc_html__( 'جستجو …', 'tekto-core' ) ],
		] as $key => [ $label, $default ] ) {
			$this->add_control( $key, [ 'label' => $label, 'type' => Controls_Manager::TEXT, 'default' => $default ] );
		}
		foreach ( [
			'check'   => esc_html__( 'آیکون تیک', 'tekto-core' ),
			'chevron' => esc_html__( 'آیکون باز و بسته', 'tekto-core' ),
		] as $key => $label ) {
			$this->add_control( $key . '_icon_type', [
				'label'     => $label,
				'type'      => Controls_Manager::SELECT,
				'default'   => Icons::DESIGN,
				'options'   => [ Icons::DESIGN => esc_html__( 'طرح تکتو', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه (کتابخانه / SVG)', 'tekto-core' ) ],
				'separator' => 'before',
			] );
			$this->add_control( $key . '_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'condition' => [ $key . '_icon_type' => Icons::CUSTOM ] ] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'section_list', [ 'label' => esc_html__( 'اتصال به فهرست', 'tekto-core' ) ] );
		$this->list_link_controls();
		$this->end_controls_section();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-pf';
		$g = $w . ' .tk-pf__group';

		$this->kit_section( 'st_group', esc_html__( 'کادر هر بخش', 'tekto-core' ) );
		$this->kit_slider( 'st_groups_gap', esc_html__( 'فاصلهٔ بخش‌ها', 'tekto-core' ), $w, 'gap', 0, 80 );
		$this->kit_box( 'st_group', $g );
		$this->end_controls_section();

		$this->kit_section( 'st_head', esc_html__( 'عنوان بخش', 'tekto-core' ) );
		$this->kit_typo( 'st_title_typo', $g . ' .tk-pf__title' );
		$this->kit_color( 'st_title_color', esc_html__( 'رنگ', 'tekto-core' ), $g . ' .tk-pf__title' );
		$this->kit_slider( 'st_head_space', esc_html__( 'فاصله تا گزینه‌ها', 'tekto-core' ), $w, '--tk-pf-head-space: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_heading( 'st_chev_h', esc_html__( 'آیکون باز و بسته', 'tekto-core' ) );
		$this->kit_slider( 'st_chev_size', esc_html__( 'اندازه', 'tekto-core' ), $g . ' .tk-pf__chevron', 'font-size', 8, 40 );
		$this->kit_color( 'st_chev_color', esc_html__( 'رنگ', 'tekto-core' ), $g . ' .tk-pf__chevron' );
		$this->kit_heading( 'st_badge_h', esc_html__( 'تعداد انتخاب‌ها کنار عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_badge_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $g . ' .tk-pf__badge', 'background-color' );
		$this->kit_color( 'st_badge_color', esc_html__( 'رنگ', 'tekto-core' ), $g . ' .tk-pf__badge' );
		$this->end_controls_section();

		$this->kit_section( 'st_opts', esc_html__( 'گزینه‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_opt_typo', $g . ' .tk-pf__name' );
		$this->kit_slider( 'st_opt_gap', esc_html__( 'فاصلهٔ گزینه‌ها', 'tekto-core' ), $w, '--tk-pf-row-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'st_opt_box_gap', esc_html__( 'فاصلهٔ چک‌باکس و متن', 'tekto-core' ), $g . ' .tk-pf__opt', 'gap', 0, 30 );
		$this->start_controls_tabs( 'st_opt_tabs' );
		foreach ( [
			'normal'   => [ esc_html__( 'عادی', 'tekto-core' ), $g . ' .tk-pf__name' ],
			'hover'    => [ esc_html__( 'هاور', 'tekto-core' ), $g . ' .tk-pf__item:not(.is-disabled) .tk-pf__opt:hover .tk-pf__name' ],
			'selected' => [ esc_html__( 'انتخاب‌شده', 'tekto-core' ), $g . ' .tk-pf__item.is-selected .tk-pf__name' ],
			'disabled' => [ esc_html__( 'بی‌نتیجه', 'tekto-core' ), $g . ' .tk-pf__item.is-disabled .tk-pf__name' ],
		] as $state => [ $label, $sel ] ) {
			$this->start_controls_tab( 'st_opt_tab_' . $state, [ 'label' => $label ] );
			$this->kit_color( 'st_opt_color_' . $state, esc_html__( 'رنگ', 'tekto-core' ), $sel );
			if ( 'selected' === $state ) {
				$this->kit_typo( 'st_opt_typo_selected', $sel );
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->kit_heading( 'st_count_h', esc_html__( 'تعداد کنار گزینه', 'tekto-core' ) );
		$this->kit_typo( 'st_count_typo', $g . ' .tk-pf__count' );
		$this->kit_color( 'st_count_color', esc_html__( 'رنگ', 'tekto-core' ), $g . ' .tk-pf__count' );
		$this->kit_color( 'st_count_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $g . ' .tk-pf__count', 'background-color' );
		$this->end_controls_section();

		$b = $g . ' .tk-pf__box';
		$this->kit_section( 'st_box', esc_html__( 'چک‌باکس', 'tekto-core' ) );
		$this->kit_slider( 'st_box_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-pf-box: {{SIZE}}{{UNIT}};', 12, 40 );
		$this->kit_slider( 'st_box_radius', esc_html__( 'گردی', 'tekto-core' ), $w, '--tk-pf-box-radius: {{SIZE}}{{UNIT}};', 0, 20 );
		$this->kit_slider( 'st_box_border', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $w, '--tk-pf-box-border: {{SIZE}}{{UNIT}};', 0, 4 );
		$this->kit_slider( 'st_check_size', esc_html__( 'اندازهٔ تیک', 'tekto-core' ), $b, 'font-size', 6, 30 );
		$this->start_controls_tabs( 'st_box_tabs' );
		foreach ( [
			'normal'  => [ esc_html__( 'عادی', 'tekto-core' ), '--tk-pf-box-bg', '--tk-pf-box-edge', '' ],
			'hover'   => [ esc_html__( 'هاور', 'tekto-core' ), '--tk-pf-box-bg-hover', '--tk-pf-box-edge-hover', '' ],
			'checked' => [ esc_html__( 'تیک‌خورده', 'tekto-core' ), '--tk-pf-box-on', '--tk-pf-box-on-edge', '--tk-pf-check' ],
		] as $state => [ $label, $bg, $edge, $check ] ) {
			$this->start_controls_tab( 'st_box_tab_' . $state, [ 'label' => $label ] );
			$this->kit_color( 'st_box_bg_' . $state, esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, $bg );
			$this->kit_color( 'st_box_edge_' . $state, esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w, $edge );
			if ( '' !== $check ) {
				$this->kit_color( 'st_check_color', esc_html__( 'رنگ تیک', 'tekto-core' ), $w, $check );
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_control( 'st_box_pop', [
			'label'     => esc_html__( 'انیمیشن تیک خوردن', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'pop',
			'options'   => [ 'pop' => esc_html__( 'پرش کوچک', 'tekto-core' ), 'draw' => esc_html__( 'کشیده شدن تیک', 'tekto-core' ), 'none' => esc_html__( 'بدون انیمیشن', 'tekto-core' ) ],
			'prefix_class' => 'tk-pf-anim-',
			'separator' => 'before',
		] );
		$this->end_controls_section();

		$this->kit_section( 'st_scroll', esc_html__( 'اسکرول', 'tekto-core' ) );
		$this->kit_slider( 'st_max_height', esc_html__( 'حداکثر ارتفاع گزینه‌ها', 'tekto-core' ), $w, '--tk-pf-max: {{SIZE}}{{UNIT}};', 80, 800, [ 'px', 'vh' ] );
		$this->kit_slider( 'st_scrollbar_w', esc_html__( 'ضخامت نوار اسکرول', 'tekto-core' ), $w, '--tk-pf-bar: {{SIZE}}{{UNIT}};', 2, 12 );
		$this->kit_color( 'st_scrollbar_thumb', esc_html__( 'رنگ نوار', 'tekto-core' ), $w, '--tk-pf-thumb' );
		$this->kit_color( 'st_scrollbar_track', esc_html__( 'رنگ مسیر نوار', 'tekto-core' ), $w, '--tk-pf-track' );
		$this->add_control( 'st_fade', [
			'label'        => esc_html__( 'محو شدن لبهٔ پایین هنگام اسکرول', 'tekto-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'tk-pf-fade-',
		] );
		$this->end_controls_section();

		$this->kit_section( 'st_search', esc_html__( 'جستجو داخل بخش و «نمایش بیشتر»', 'tekto-core' ) );
		$this->kit_typo( 'st_search_typo', $g . ' .tk-pf__search' );
		$this->kit_box( 'st_search', $g . ' .tk-pf__search', [ 'shadow' ] );
		$this->kit_heading( 'st_more_h', esc_html__( 'نمایش بیشتر', 'tekto-core' ) );
		$this->kit_typo( 'st_more_typo', $g . ' .tk-pf__more' );
		$this->kit_color( 'st_more_color', esc_html__( 'رنگ', 'tekto-core' ), $g . ' .tk-pf__more' );
		$this->end_controls_section();

		$ch = $w . ' .tk-pf__chip';
		$this->kit_section( 'st_chips', esc_html__( 'فیلترهای فعال', 'tekto-core' ), [ 'chips' => 'yes' ] );
		$this->kit_box( 'st_chips_box', $w . ' .tk-pf__chips', [ 'shadow' ] );
		$this->kit_typo( 'st_chips_title_typo', $w . ' .tk-pf__chips-title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_clear_color', esc_html__( 'رنگ «حذف همه»', 'tekto-core' ), $w . ' .tk-pf__clear' );
		$this->kit_heading( 'st_chip_h', esc_html__( 'هر فیلتر', 'tekto-core' ) );
		$this->kit_typo( 'st_chip_typo', $ch );
		$this->kit_dims( 'st_chip_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $ch, 'padding' );
		$this->kit_dims( 'st_chip_radius', esc_html__( 'گردی', 'tekto-core' ), $ch, 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_chip', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $ch ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $ch . ':hover' ],
		] );
		$this->end_controls_section();

		$ap = $w . ' .tk-pf__apply';
		$this->kit_section( 'st_apply', esc_html__( 'دکمهٔ اعمال فیلتر', 'tekto-core' ), [ 'apply' => 'button' ] );
		$this->kit_typo( 'st_apply_typo', $ap );
		$this->kit_slider( 'st_apply_h', esc_html__( 'ارتفاع', 'tekto-core' ), $ap, 'min-height', 32, 90 );
		$this->kit_dims( 'st_apply_radius', esc_html__( 'گردی', 'tekto-core' ), $ap, 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_apply', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $ap ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $ap . ':hover' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s     = $this->get_settings_for_display();
			$c     = Config::from_settings( $s );
			$icons = [
				'check'   => Icons::wrap( Icons::inner( Icons::type( $s['check_icon_type'] ?? Icons::DESIGN ), is_array( $s['check_icon'] ?? null ) ? $s['check_icon'] : [], 'check' ) ?: Icons::design( 'check' ), 'tk-pf__check' ),
				'chevron' => Icons::wrap( Icons::inner( Icons::type( $s['chevron_icon_type'] ?? Icons::DESIGN ), is_array( $s['chevron_icon'] ?? null ) ? $s['chevron_icon'] : [], 'chevron-down' ) ?: Icons::design( 'chevron-down' ), 'tk-pf__chevron-icon' ),
			];
			$html  = Renderer::render( $c, $this->get_id(), $icons, $this->is_edit_mode() );

			if ( '' === $html ) {
				$this->editor_notice( __( 'بخشی برای نمایش نیست.', 'tekto-core' ) );
				return;
			}
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product filter: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش فیلتر؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
