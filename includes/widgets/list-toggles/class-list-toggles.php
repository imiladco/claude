<?php
namespace Tekto_Core\Widgets\List_Toggles;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Widgets\List_Link_Controls;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «سوییچ‌های فیلتر و تعداد کالا»: «ارسال رایگان»، «کالاهای موجود»،
 * «تخفیف‌دار»… و «۱۲۰ کالا یافت شد»؛ همگام با فهرست و بقیهٔ فیلترها («و»).
 */
class List_Toggles extends Widget_Base {

	use List_Link_Controls;
	use Style_Kit;

	public function get_name(): string {
		return 'tekto-list-toggles';
	}

	public function get_title(): string {
		return esc_html__( 'سوییچ فیلتر و تعداد کالا', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-toggle';
	}

	public function get_keywords(): array {
		return [ 'toggle', 'switch', 'stock', 'free shipping', 'count', 'result', 'filter', 'سوییچ', 'موجود', 'ارسال رایگان', 'تعداد', 'یافت شد', 'فیلتر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-list-toggles', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-loop', 'tekto-list-toggles' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_toggles', [ 'label' => esc_html__( 'سوییچ‌ها', 'tekto-core' ) ] );

		$r = new Repeater();
		$r->add_control( 'type', [
			'label'   => esc_html__( 'نوع', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'stock',
			'options' => [
				'stock'    => esc_html__( 'فقط کالاهای موجود', 'tekto-core' ),
				'term'     => esc_html__( 'کلاس حمل / برچسب / برند… (مثلاً ارسال رایگان)', 'tekto-core' ),
				'sale'     => esc_html__( 'فقط تخفیف‌دار', 'tekto-core' ),
				'featured' => esc_html__( 'فقط محصولات ویژه', 'tekto-core' ),
			],
		] );
		$r->add_control( 'term', [
			'label'       => esc_html__( 'کدام', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => Config::term_options(),
			'label_block' => true,
			'condition'   => [ 'type' => 'term' ],
			'description' => esc_html__( '«ارسال رایگان»: در ووکامرس › تنظیمات › حمل‌ونقل › کلاس‌های حمل یک کلاس «ارسال رایگان» بسازید و به محصولاتش بدهید (یا برچسب «ارسال رایگان»). خودکار = همان را خودش پیدا می‌کند.', 'tekto-core' ),
		] );
		$r->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خالی = طبق نوع', 'tekto-core' ) ] );

		$this->add_control( 'toggles', [
			'label'       => esc_html__( 'سوییچ‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'default'     => Config::defaults(),
			'title_field' => '{{{ label || ( { stock: "کالاهای موجود", sale: "تخفیف‌دار", featured: "محصولات ویژه", term: "ارسال رایگان" } )[ type ] }}}',
		] );
		$this->add_control( 'switch_side', [
			'label'   => esc_html__( 'جای کلید', 'tekto-core' ),
			'type'    => Controls_Manager::CHOOSE,
			'default' => 'after',
			'toggle'  => false,
			'options' => [
				'before' => [ 'title' => esc_html__( 'راستِ برچسب', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'after'  => [ 'title' => esc_html__( 'چپِ برچسب (طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_count', [ 'label' => esc_html__( 'تعداد کالا', 'tekto-core' ) ] );
		$this->add_control( 'show_count', [ 'label' => esc_html__( 'نمایش تعداد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'count_before', [ 'label' => esc_html__( 'متن پیش از عدد', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_control( 'count_after', [ 'label' => esc_html__( 'متن پس از عدد', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کالا یافت شد', 'tekto-core' ), 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_control( 'count_zero', [ 'label' => esc_html__( 'وقتی چیزی نیست', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کالایی یافت نشد', 'tekto-core' ), 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_control( 'count_side', [
			'label'     => esc_html__( 'جای تعداد', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'end',
			'toggle'    => false,
			'options'   => [
				'start' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'end'   => [ 'title' => esc_html__( 'چپ (طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'condition' => [ 'show_count' => 'yes' ],
		] );
		$this->add_control( 'divider', [ 'label' => esc_html__( 'خط جداکننده', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_count' => 'yes' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_list', [ 'label' => esc_html__( 'اتصال به فهرست', 'tekto-core' ) ] );
		$this->list_link_controls();
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-lt';

		$this->kit_section( 'st_layout', esc_html__( 'چیدمان', 'tekto-core' ) );
		$this->add_responsive_control( 'st_justify', [
			'label'     => esc_html__( 'جا', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start'    => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'        => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'      => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'space-between' => [ 'title' => esc_html__( 'دو سر', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ],
			],
			'selectors' => [ $w => 'justify-content: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'st_count_line', [
			'label'                => esc_html__( 'تعداد', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'inline',
			'tablet_default'       => 'inline',
			'mobile_default'       => 'own',
			'options'              => [ 'inline' => esc_html__( 'کنار سوییچ‌ها', 'tekto-core' ), 'own' => esc_html__( 'در خط جدا', 'tekto-core' ) ],
			'prefix_class'         => 'tk-lt-count%s-',
			'condition'            => [ 'show_count' => 'yes' ],
		] );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ سوییچ‌ها از هم', 'tekto-core' ), $w, '--tk-lt-gap: {{SIZE}}{{UNIT}};', 0, 120 );
		$this->kit_slider( 'st_inner_gap', esc_html__( 'فاصلهٔ برچسب تا کلید', 'tekto-core' ), $w, '--tk-lt-inner: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_count_gap', esc_html__( 'فاصلهٔ تعداد / جداکننده', 'tekto-core' ), $w, '--tk-lt-count-gap: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->kit_slider( 'st_row_gap', esc_html__( 'فاصلهٔ سطرها (وقتی می‌شکند)', 'tekto-core' ), $w, 'row-gap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->end_controls_section();

		$this->kit_section( 'st_box', esc_html__( 'کادر', 'tekto-core' ) );
		$this->kit_box( 'st_box', $w );
		$this->end_controls_section();

		$this->kit_section( 'st_switch', esc_html__( 'کلید', 'tekto-core' ) );
		$this->kit_slider( 'st_sw_w', esc_html__( 'عرض', 'tekto-core' ), $w, '--tk-lt-sw-w: {{SIZE}}{{UNIT}};', 24, 120 );
		$this->kit_slider( 'st_sw_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w, '--tk-lt-sw-h: {{SIZE}}{{UNIT}};', 12, 60 );
		$this->kit_slider( 'st_knob', esc_html__( 'اندازهٔ دایره', 'tekto-core' ), $w, '--tk-lt-knob: {{SIZE}}{{UNIT}};', 8, 56 );
		$this->kit_slider( 'st_knob_gap', esc_html__( 'فاصلهٔ دایره از لبه', 'tekto-core' ), $w, '--tk-lt-knob-gap: {{SIZE}}{{UNIT}};', 0, 16 );
		$this->kit_slider( 'st_sw_radius', esc_html__( 'گردی', 'tekto-core' ), $w, '--tk-lt-sw-r: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_slider( 'st_sw_dur', esc_html__( 'سرعت انیمیشن (ms)', 'tekto-core' ), $w, '--tk-lt-dur: {{SIZE}}ms;', 0, 800, [ 'px' ] );
		$this->start_controls_tabs( 'st_sw_tabs' );
		foreach ( [ 'off' => esc_html__( 'خاموش', 'tekto-core' ), 'on' => esc_html__( 'روشن', 'tekto-core' ) ] as $state => $label ) {
			$this->start_controls_tab( 'st_sw_tab_' . $state, [ 'label' => $label ] );
			$this->kit_color( 'st_sw_bg_' . $state, esc_html__( 'رنگ زمینه', 'tekto-core' ), $w, '--tk-lt-' . $state . '-bg' );
			$this->kit_color( 'st_sw_knob_' . $state, esc_html__( 'رنگ دایره', 'tekto-core' ), $w, '--tk-lt-' . $state . '-knob' );
			$this->kit_color( 'st_sw_border_' . $state, esc_html__( 'رنگ حاشیه', 'tekto-core' ), $w, '--tk-lt-' . $state . '-border' );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->kit_slider( 'st_sw_border', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $w, '--tk-lt-sw-bw: {{SIZE}}{{UNIT}};', 0, 4 );
		$this->kit_shadow( 'st_knob_shadow', $w . ' .tk-lt__knob', '', esc_html__( 'سایهٔ دایره', 'tekto-core' ) );
		$this->kit_color( 'st_focus', esc_html__( 'حلقهٔ فوکوس (کیبورد)', 'tekto-core' ), $w, '--tk-lt-focus' );
		$this->end_controls_section();

		$this->kit_section( 'st_label', esc_html__( 'برچسب', 'tekto-core' ) );
		$this->kit_typo( 'st_label_typo', $w . ' .tk-lt__label' );
		$this->kit_color( 'st_label_color', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-lt__label' );
		$this->kit_color( 'st_label_color_on', esc_html__( 'رنگ وقتی روشن است', 'tekto-core' ), $w . ' .tk-lt__toggle.is-on .tk-lt__label' );
		$this->kit_color( 'st_label_color_hover', esc_html__( 'رنگ هاور', 'tekto-core' ), $w . ' .tk-lt__toggle:hover .tk-lt__label' );
		$this->end_controls_section();

		$this->kit_section( 'st_count', esc_html__( 'تعداد', 'tekto-core' ), [ 'show_count' => 'yes' ] );
		$this->kit_typo( 'st_num_typo', $w . ' .tk-lt__num', esc_html__( 'عدد', 'tekto-core' ) );
		$this->kit_color( 'st_num_color', esc_html__( 'رنگ عدد', 'tekto-core' ), $w . ' .tk-lt__num' );
		$this->kit_typo( 'st_text_typo', $w . ' .tk-lt__text', esc_html__( 'متن', 'tekto-core' ) );
		$this->kit_color( 'st_text_color', esc_html__( 'رنگ متن', 'tekto-core' ), $w . ' .tk-lt__text' );
		$this->kit_slider( 'st_num_gap', esc_html__( 'فاصلهٔ عدد و متن', 'tekto-core' ), $w . ' .tk-lt__count', 'gap', 0, 30 );
		$this->end_controls_section();

		$this->kit_section( 'st_divider', esc_html__( 'خط جداکننده', 'tekto-core' ), [ 'show_count' => 'yes', 'divider' => 'yes' ] );
		$this->kit_color( 'st_div_color', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-lt__divider', 'background-color' );
		$this->kit_slider( 'st_div_w', esc_html__( 'ضخامت', 'tekto-core' ), $w . ' .tk-lt__divider', 'width', 1, 8 );
		$this->kit_slider( 'st_div_h', esc_html__( 'ارتفاع', 'tekto-core' ), $w . ' .tk-lt__divider', 'height', 8, 80 );
		$this->end_controls_section();
	}

	/** پارامترهای نشانی جز شمارهٔ صفحه (فرم بدون جاوااسکریپت) */
	private static function kept( array $get ): array {
		$out = [];
		foreach ( $get as $key => $value ) {
			if ( ! is_string( $key ) || in_array( $key, [ 'paged', 'page', 'product-page' ], true ) || ! preg_match( '/^[A-Za-z0-9_\-]{1,64}$/', $key ) || ! is_scalar( $value ) ) {
				continue;
			}
			$out[ $key ] = sanitize_text_field( wp_unslash( (string) $value ) );
		}

		return array_slice( $out, 0, 30, true );
	}

	/** راهنما برای ویرایشگر و مدیر سایت؛ بازدیدکننده نمی‌بیند */
	private function admin_note( string $message ): void {
		if ( $this->is_edit_mode() || ( function_exists( 'current_user_can' ) && current_user_can( 'edit_theme_options' ) ) ) {
			printf( '<div class="tk-editor-notice tk-lt-why" role="note">%s</div>', esc_html( $message ) );
		}
	}

	protected function render(): void {
		try {
			$c     = Config::from_settings( $this->get_settings_for_display() );
			$pages = List_Source::pages( $c->source, $c->query_id, $c->jet_query );
			$count = null !== $pages ? (int) $pages['items'] : ( $this->is_edit_mode() ? 120 : null );

			if ( ! $c->toggles && null === $count && ! $this->is_edit_mode() ) {
				return;
			}
			echo Renderer::render( $c, $count, $this->get_id(), self::kept( $_GET ) ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.Security.NonceVerification.Recommended -- Renderer escapes; read-only.

			if ( $c->missing ) {
				$this->admin_note( sprintf(
					/* translators: %s: toggle labels */
					__( 'سوییچ «%s» نمایش داده نمی‌شود: کلاس حمل یا برچسبی به نام «ارسال رایگان» پیدا نشد. در ووکامرس › تنظیمات › حمل‌ونقل › کلاس‌های حمل بسازید و به محصولات بدهید، یا در تنظیمات همین سوییچ «کدام» را انتخاب کنید. (فقط مدیر سایت می‌بیند.)', 'tekto-core' ),
					implode( '، ', $c->missing )
				) );
			}
			if ( null === $pages && $c->show_count ) {
				$why = List_Source::why( $c->source, null, $c->query_id, $c->jet_query );
				if ( '' !== $why ) {
					$this->admin_note( __( 'تعداد کالا:', 'tekto-core' ) . ' ' . $why );
				}
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core list toggles: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش سوییچ‌ها؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
