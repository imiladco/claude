<?php
namespace Tekto_Core\Widgets\List_Sort;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Integrations\List_Sort as Sort;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\List_Link_Controls;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «مرتب‌سازی فهرست»: «↑↓ مرتب سازی : جدید ترین» با پنل انتخاب
 * (کشویی در دسکتاپ، پنل پایین صفحه در موبایل)؛ پارامتر orderby خودِ ووکامرس.
 */
class List_Sort extends Widget_Base {

	use List_Link_Controls;
	use Style_Kit;

	public function get_name(): string {
		return 'tekto-list-sort';
	}

	public function get_title(): string {
		return esc_html__( 'مرتب‌سازی فهرست', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-sort-amount-desc';
	}

	public function get_keywords(): array {
		return [ 'sort', 'order', 'orderby', 'shop', 'مرتب', 'ترتیب', 'جدیدترین', 'ارزان', 'فروشگاه', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-list-sort', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-loop', 'tekto-list-sort' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_sort', [ 'label' => esc_html__( 'مرتب‌سازی', 'tekto-core' ) ] );
		$this->add_control( 'mode', [
			'label'   => esc_html__( 'نمایش', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'dropdown',
			'options' => [ 'dropdown' => esc_html__( 'کشویی (طرح)', 'tekto-core' ), 'inline' => esc_html__( 'همهٔ گزینه‌ها کنار هم', 'tekto-core' ) ],
		] );
		$this->add_control( 'mobile_mode', [
			'label'       => esc_html__( 'در موبایل', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'sheet',
			'options'     => [ 'sheet' => esc_html__( 'پنل از پایین صفحه', 'tekto-core' ), 'dropdown' => esc_html__( 'همان کشویی', 'tekto-core' ) ],
			'description' => esc_html__( 'پنل پایین صفحه: با انگشت شست در دسترس، با کشیدن به پایین بسته می‌شود.', 'tekto-core' ),
			'condition'   => [ 'mode' => 'dropdown' ],
		] );
		$this->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'مرتب سازی :', 'tekto-core' ) ] );
		$this->add_control( 'sheet_title', [ 'label' => esc_html__( 'عنوان پنل (موبایل / صفحه‌خوان)', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'مرتب‌سازی بر اساس', 'tekto-core' ) ] );
		$this->add_control( 'icon_type', [
			'label'   => esc_html__( 'آیکون', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => Icons::DESIGN,
			'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو (↑↓ متحرک)', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ],
		] );
		$this->add_control( 'icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ 'icon_type' => Icons::CUSTOM ] ] );
		$this->add_control( 'marker', [
			'label'   => esc_html__( 'نشانهٔ گزینهٔ فعال', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => [ 'auto' => esc_html__( 'خودکار: کشویی تیک، پنل موبایل دایره (طرح)', 'tekto-core' ), 'check' => esc_html__( 'تیک', 'tekto-core' ), 'radio' => esc_html__( 'دایره (رادیو)', 'tekto-core' ) ],
		] );
		$this->add_control( 'show_check', [ 'label' => esc_html__( 'نمایش نشانه', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );

		$r = new Repeater();
		$r->add_control( 'sort', [ 'label' => esc_html__( 'ترتیب', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'date', 'options' => array_diff_key( Config::names(), [ 'relevance' => 1 ] ) ] );
		$r->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خالی = طبق ترتیب', 'tekto-core' ) ] );
		$this->add_control( 'sorts', [
			'label'       => esc_html__( 'گزینه‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'default'     => Config::defaults(),
			'title_field' => '{{{ label || sort }}}',
			'separator'   => 'before',
		] );
		$this->add_control( 'relevance_label', [
			'label'       => esc_html__( 'برچسب «مرتبط‌ترین» (هنگام جستجو)', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'مرتبط‌ترین', 'tekto-core' ),
			'description' => esc_html__( 'وقتی کاربر جستجو کرده، این گزینه اول فهرست می‌آید و پیش‌فرض است.', 'tekto-core' ),
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_list', [ 'label' => esc_html__( 'اتصال به فهرست', 'tekto-core' ) ] );
		$this->list_link_controls();
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w  = '{{WRAPPER}} .tk-so';
		$t  = $w . ' .tk-so__trigger';
		$p  = $w . ' .tk-so__panel';
		$o  = $w . ' .tk-so__option';

		$this->kit_section( 'st_layout', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->add_responsive_control( 'st_align', [
			'label'                => esc_html__( 'جا', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'   => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'  => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'end'     => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'stretch' => [ 'title' => esc_html__( 'تمام‌عرض', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors_dictionary' => [
				'start'   => 'justify-content: flex-start; --tk-so-grow: 0 1 auto;',
				'center'  => 'justify-content: center; --tk-so-grow: 0 1 auto;',
				'end'     => 'justify-content: flex-end; --tk-so-grow: 0 1 auto;',
				'stretch' => 'justify-content: flex-start; --tk-so-grow: 1 1 auto;',
			],
			'selectors'            => [ $w => '{{VALUE}}' ],
		] );
		$this->add_responsive_control( 'st_panel_align', [
			'label'                => esc_html__( 'جای پنل نسبت به دکمه', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start'   => [ 'title' => esc_html__( 'هم‌تراز راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'end'     => [ 'title' => esc_html__( 'هم‌تراز چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'stretch' => [ 'title' => esc_html__( 'هم‌عرض دکمه', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors_dictionary' => [
				'start'   => 'inset-inline-start: 0; inset-inline-end: auto; width: var(--tk-so-panel-w, max(100%, 220px));',
				'end'     => 'inset-inline-start: auto; inset-inline-end: 0; width: var(--tk-so-panel-w, max(100%, 220px));',
				'stretch' => 'inset-inline-start: 0; inset-inline-end: 0; width: auto;',
			],
			'selectors'            => [ $w . ':not(.is-sheet) .tk-so__panel' => '{{VALUE}}' ],
			'condition'            => [ 'mode' => 'dropdown' ],
		] );
		$this->end_controls_section();

		$this->kit_section( 'st_trigger', esc_html__( 'دکمه', 'tekto-core' ), [ 'mode' => 'dropdown' ] );
		$this->kit_slider( 'st_trigger_h', esc_html__( 'ارتفاع', 'tekto-core' ), $t, 'min-height', 24, 100 );
		$this->kit_slider( 'st_trigger_gap', esc_html__( 'فاصلهٔ آیکون و متن', 'tekto-core' ), $t, 'gap', 0, 40 );
		$this->kit_box( 'st_trigger', $t, [ 'bg', 'shadow' ] );
		$this->kit_states( 'st_trigger', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $t ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $t . ':hover' ],
			'open'   => [ esc_html__( 'باز', 'tekto-core' ), $w . '.is-open .tk-so__trigger' ],
		], [ 'bg', 'border', 'shadow' ] );
		$this->kit_color( 'st_ring', esc_html__( 'هالهٔ حالت باز', 'tekto-core' ), $w, '--tk-so-ring' );
		$this->end_controls_section();

		$this->kit_section( 'st_icon', esc_html__( 'آیکون', 'tekto-core' ), [ 'icon_type!' => Icons::NONE ] );
		$this->kit_slider( 'st_icon_size', esc_html__( 'اندازه', 'tekto-core' ), $w . ' .tk-so__icon', 'font-size', 8, 60 );
		$this->kit_color( 'st_icon_color', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-so__icon' );
		$this->kit_color( 'st_icon_color_open', esc_html__( 'رنگ در حالت باز', 'tekto-core' ), $w . '.is-open .tk-so__icon' );
		$this->end_controls_section();

		$this->kit_section( 'st_text', esc_html__( 'برچسب و مقدار', 'tekto-core' ) );
		$this->kit_typo( 'st_label_typo', $w . ' .tk-so__label', esc_html__( 'برچسب', 'tekto-core' ) );
		$this->kit_color( 'st_label_color', esc_html__( 'رنگ برچسب', 'tekto-core' ), $w . ' .tk-so__label' );
		$this->kit_typo( 'st_value_typo', $w . ' .tk-so__value', esc_html__( 'مقدار', 'tekto-core' ) );
		$this->kit_color( 'st_value_color', esc_html__( 'رنگ مقدار', 'tekto-core' ), $w . ' .tk-so__value' );
		$this->kit_color( 'st_value_color_open', esc_html__( 'رنگ مقدار در حالت باز', 'tekto-core' ), $w . '.is-open .tk-so__value' );
		$this->kit_slider( 'st_label_gap', esc_html__( 'فاصلهٔ برچسب و مقدار', 'tekto-core' ), $w, '--tk-so-label-gap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->end_controls_section();

		$this->kit_section( 'st_panel', esc_html__( 'پنل گزینه‌ها', 'tekto-core' ), [ 'mode' => 'dropdown' ] );
		$this->kit_slider( 'st_panel_w', esc_html__( 'عرض', 'tekto-core' ), $w, '--tk-so-panel-w: {{SIZE}}{{UNIT}};', 120, 480, [ 'px', '%' ] );
		$this->kit_slider( 'st_panel_offset', esc_html__( 'فاصله از دکمه', 'tekto-core' ), $w, '--tk-so-offset: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_box( 'st_panel', $p );
		$this->add_control( 'st_anim', [
			'label'        => esc_html__( 'انیمیشن باز شدن', 'tekto-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'pop',
			'options'      => [ 'pop' => esc_html__( 'پاپ (کشسانی)', 'tekto-core' ), 'slide' => esc_html__( 'لغزش', 'tekto-core' ), 'fade' => esc_html__( 'محو', 'tekto-core' ), 'none' => esc_html__( 'بدون انیمیشن', 'tekto-core' ) ],
			'prefix_class' => 'tk-so-anim-',
		] );
		$this->kit_slider( 'st_dur', esc_html__( 'سرعت (ms)', 'tekto-core' ), $w, '--tk-so-dur: {{SIZE}}ms;', 0, 800, [ 'px' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_options', esc_html__( 'گزینه‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_opt_typo', $o );
		$this->kit_dims( 'st_opt_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $o, 'padding' );
		$this->kit_slider( 'st_opt_radius', esc_html__( 'گردی', 'tekto-core' ), $w, '--tk-so-opt-r: {{SIZE}}{{UNIT}};', 0, 30 );
		$this->kit_slider( 'st_opt_gap', esc_html__( 'فاصلهٔ گزینه‌ها', 'tekto-core' ), $w . ' .tk-so__list', 'gap', 0, 30 );
		$this->start_controls_tabs( 'st_opt_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), '--tk-so-opt-c', '' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), '--tk-so-opt-hover-c', '--tk-so-glide' ],
			'active' => [ esc_html__( 'فعال', 'tekto-core' ), '--tk-so-opt-active-c', '--tk-so-opt-active-bg' ],
		] as $state => [ $label, $color, $bg ] ) {
			$this->start_controls_tab( 'st_opt_tab_' . $state, [ 'label' => $label ] );
			$this->kit_color( 'st_opt_color_' . $state, esc_html__( 'رنگ متن', 'tekto-core' ), $w, $color );
			if ( '' !== $bg ) {
				$this->kit_color( 'st_opt_bg_' . $state, 'hover' === $state ? esc_html__( 'هایلایت لغزان', 'tekto-core' ) : esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, $bg );
			}
			if ( 'active' === $state ) {
				$this->kit_color( 'st_check_color', esc_html__( 'رنگ تیک', 'tekto-core' ), $w, '--tk-so-check' );
				$this->kit_color( 'st_bar_color', esc_html__( 'خط زیر (حالت کنار هم)', 'tekto-core' ), $w, '--tk-so-bar', [ 'condition' => [ 'mode' => 'inline' ] ] );
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->kit_section( 'st_sheet', esc_html__( 'پنل پایین صفحه (موبایل)', 'tekto-core' ), [ 'mode' => 'dropdown', 'mobile_mode' => 'sheet' ] );
		$this->kit_typo( 'st_sheet_title_typo', $w . ' .tk-so__title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_sheet_title_color', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-so__title' );
		$this->kit_color( 'st_sheet_bg', esc_html__( 'پس‌زمینهٔ پنل', 'tekto-core' ), $w, '--tk-so-sheet-bg' );
		$this->kit_color( 'st_backdrop', esc_html__( 'رنگ پشت پنل', 'tekto-core' ), $w, '--tk-so-backdrop' );
		$this->kit_slider( 'st_sheet_radius', esc_html__( 'گردی بالای پنل', 'tekto-core' ), $w, '--tk-so-sheet-r: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s = $this->get_settings_for_display();
			$c = Config::from_settings( $s );
			if ( ! $c->options ) {
				$this->editor_notice( __( 'هیچ گزینهٔ مرتب‌سازی‌ای تعریف نشده.', 'tekto-core' ) );
				return;
			}
			echo Renderer::render( // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; icons are trusted SVG.
				$c,
				$this->get_id(),
				Renderer::icon( $s ),
				Icons::design( 'check' ),
				Icons::design( 'x' )
			);

			// ترتیب پیش‌فرض فروشگاه جزو گزینه‌ها نیست: برچسب دکمه با فهرست نمی‌خواند
			$sorts = array_column( $c->options, 'sort' );
			if ( ! in_array( Sort::store_default(), $sorts, true ) && ( $this->is_edit_mode() || ( function_exists( 'current_user_can' ) && current_user_can( 'edit_theme_options' ) ) ) ) {
				printf(
					'<div class="tk-editor-notice tk-so-why" role="note">%s</div>',
					esc_html( sprintf(
						/* translators: %s: default sort name */
						__( 'ترتیب پیش‌فرض فروشگاه «%s» است و جزو گزینه‌های این ویجت نیست. در نمای سفارشی‌سازی › ووکامرس › کاتالوگ محصول «ترتیب پیش‌فرض محصولات» را روی یکی از همین گزینه‌ها (مثلاً «جدیدترین») بگذارید، یا آن را به گزینه‌ها اضافه کنید. (فقط مدیر سایت می‌بیند.)', 'tekto-core' ),
						Config::name( Sort::store_default() )
					) )
				);
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core list sort: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش مرتب‌سازی؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
