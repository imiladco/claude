<?php
namespace Tekto_Core\Widgets\Price_Filter;

use Elementor\Controls_Manager;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\List_Link_Controls;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «فیلتر قیمت»: نوار دوسر و دو خانهٔ «از/تا»، همگام با فهرست و بقیهٔ
 * فیلترها («و»)؛ پارامترهای min_price و max_price خودِ ووکامرس.
 */
class Price_Filter extends Widget_Base {

	use List_Link_Controls;
	use Style_Kit;

	public function get_name(): string {
		return 'tekto-price-filter';
	}

	public function get_title(): string {
		return esc_html__( 'فیلتر قیمت', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-price-list';
	}

	public function get_keywords(): array {
		return [ 'price', 'filter', 'range', 'slider', 'shop', 'قیمت', 'فیلتر', 'محدوده', 'فروشگاه', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-filter', 'tekto-price-filter', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-loop', 'tekto-price-filter' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_price', [ 'label' => esc_html__( 'فیلتر قیمت', 'tekto-core' ) ] );
		$this->add_control( 'title', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'محدوده قیمت', 'tekto-core' ) ] );
		$this->add_control( 'show_title', [ 'label' => esc_html__( 'نمایش عنوان', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'collapsible', [ 'label' => esc_html__( 'باز و بسته شود', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_title' => 'yes' ] ] );
		$this->add_control( 'state', [
			'label'     => esc_html__( 'حالت اولیه', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'open',
			'options'   => [ 'open' => esc_html__( 'باز', 'tekto-core' ), 'closed_mobile' => esc_html__( 'باز؛ در موبایل بسته', 'tekto-core' ), 'closed' => esc_html__( 'بسته', 'tekto-core' ) ],
			'condition' => [ 'show_title' => 'yes', 'collapsible' => 'yes' ],
		] );

		$this->add_control( 'unit', [
			'label'       => esc_html__( 'نمایش مبلغ', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'full',
			'options'     => [
				'full'    => esc_html__( 'عدد کامل: «۱۲,۸۰۰,۰۰۰ تومان»', 'tekto-core' ),
				'auto'    => esc_html__( 'با حروف: «۱۲ میلیون و ۸۰۰ هزار تومان»', 'tekto-core' ),
				'compact' => esc_html__( 'کوتاه: «۱۲٫۸ میلیون تومان»', 'tekto-core' ),
				'1000'    => esc_html__( 'همه به هزار: «۱۲٬۸۰۰ هزار تومان»', 'tekto-core' ),
				'1000000' => esc_html__( 'همه به میلیون: «۱۲٫۸ میلیون تومان»', 'tekto-core' ),
			],
			'description' => esc_html__( 'هر مبلغ با واحد خودش (هزار، میلیون، میلیارد). واحد پول از ووکامرس › تنظیمات › واحد پول خوانده می‌شود (تومان، ریال، هزار تومان…)، پس صفرها و حروف همیشه با قیمت محصولات یکی است. در هوشمند/کوتاه/کامل خانه‌ها عدد کامل می‌گیرند و هنگام تایپ جداکننده می‌خورند.', 'tekto-core' ),
			'separator'   => 'before',
		] );
		$this->add_control( 'label_suffix', [ 'label' => esc_html__( 'نام واحد پول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خالی = طبق ووکامرس (تومان)', 'tekto-core' ) ] );
		$this->add_control( 'input_suffix', [ 'label' => esc_html__( 'واحد داخل خانه‌ها', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خالی = خودکار', 'tekto-core' ) ] );
		$this->add_control( 'from_label', [ 'label' => esc_html__( 'برچسب «از»', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'از قیمت :', 'tekto-core' ) ] );
		$this->add_control( 'to_label', [ 'label' => esc_html__( 'برچسب «تا»', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'تا قیمت :', 'tekto-core' ) ] );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );

		$this->add_control( 'show_slider', [ 'label' => esc_html__( 'نوار دوسر', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'show_labels', [ 'label' => esc_html__( 'مبلغ زیر نوار', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_inputs', [ 'label' => esc_html__( 'خانه‌های «از / تا»', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );

		$this->add_control( 'bounds', [
			'label'       => esc_html__( 'دو سر نوار', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => [ 'auto' => esc_html__( 'خودکار: ارزان‌ترین و گران‌ترین محصولِ همین فهرست', 'tekto-core' ), 'fixed' => esc_html__( 'ثابت', 'tekto-core' ) ],
			'description' => esc_html__( 'خودکار با دسته، جستجو و فیلترهای دیگر عوض می‌شود.', 'tekto-core' ),
			'separator'   => 'before',
		] );
		$this->add_control( 'in_stock', [
			'label'       => esc_html__( 'فقط محصولات موجود', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => esc_html__( 'یک محصول ناموجودِ گران یا ارزان دو سر نوار را کش نمی‌دهد.', 'tekto-core' ),
			'condition'   => [ 'bounds' => 'auto' ],
		] );
		$this->add_control( 'fixed_min', [ 'label' => esc_html__( 'کمترین (مبلغ کامل، مثلاً تومان)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 0, 'condition' => [ 'bounds' => 'fixed' ] ] );
		$this->add_control( 'fixed_max', [ 'label' => esc_html__( 'بیشترین (مبلغ کامل)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 700000, 'condition' => [ 'bounds' => 'fixed' ] ] );
		$this->add_control( 'scale', [
			'label'       => esc_html__( 'مقیاس نوار', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'smart',
			'options'     => [ 'smart' => esc_html__( 'هوشمند (لگاریتمی برای بازهٔ پهن)', 'tekto-core' ), 'linear' => esc_html__( 'خطی', 'tekto-core' ) ],
			'description' => esc_html__( 'وقتی قیمت‌ها از چندصد هزار تا ده‌ها میلیون است، در حالت هوشمند بازهٔ ارزان‌تر (که بیشتر محصولات آن‌جاست) جای بیشتری روی نوار می‌گیرد و کشیدن دقیق‌تر است.', 'tekto-core' ),
		] );
		$this->add_control( 'step', [ 'label' => esc_html__( 'گام (مبلغ کامل)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'placeholder' => esc_html__( 'خالی = خودکار و متناسب با هر مبلغ', 'tekto-core' ) ] );

		$this->add_control( 'apply', [
			'label'     => esc_html__( 'اعمال', 'tekto-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'instant',
			'toggle'    => false,
			'options'   => [
				'instant' => [ 'title' => esc_html__( 'فوری: با رها کردن نوار یا پایان تایپ', 'tekto-core' ), 'icon' => 'eicon-flash' ],
				'button'  => [ 'title' => esc_html__( 'با دکمه', 'tekto-core' ), 'icon' => 'eicon-button' ],
			],
			'separator' => 'before',
		] );
		$this->add_control( 'apply_text', [ 'label' => esc_html__( 'متن دکمه', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'اعمال', 'tekto-core' ), 'condition' => [ 'apply' => 'button' ] ] );
		$this->add_control( 'remember', [ 'label' => esc_html__( 'باز/بسته بودن به خاطر بماند', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'chevron_icon_type', [ 'label' => esc_html__( 'آیکون باز و بسته', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ) ] ] );
		$this->add_control( 'chevron_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'condition' => [ 'chevron_icon_type' => Icons::CUSTOM ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_list', [ 'label' => esc_html__( 'اتصال به فهرست', 'tekto-core' ) ] );
		$this->list_link_controls();
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-pr';
		$g = $w . ' .tk-pf__group';

		$this->kit_section( 'st_box', esc_html__( 'کادر', 'tekto-core' ) );
		$this->kit_box( 'st_box', $g );
		$this->end_controls_section();

		$this->kit_section( 'st_head', esc_html__( 'عنوان', 'tekto-core' ), [ 'show_title' => 'yes' ] );
		$this->kit_typo( 'st_title_typo', $g . ' .tk-pf__title' );
		$this->kit_color( 'st_title_color', esc_html__( 'رنگ', 'tekto-core' ), $g . ' .tk-pf__title' );
		$this->kit_slider( 'st_head_space', esc_html__( 'فاصله تا نوار', 'tekto-core' ), $w, '--tk-pr-head-space: {{SIZE}}{{UNIT}};', 0, 80 );
		$this->kit_slider( 'st_chev_size', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $g . ' .tk-pf__chevron', 'font-size', 8, 40 );
		$this->kit_color( 'st_chev_color', esc_html__( 'رنگ آیکون', 'tekto-core' ), $g . ' .tk-pf__chevron' );
		$this->end_controls_section();

		$this->kit_section( 'st_slider', esc_html__( 'نوار دوسر', 'tekto-core' ), [ 'show_slider' => 'yes' ] );
		$this->kit_slider( 'st_track_h', esc_html__( 'ضخامت نوار', 'tekto-core' ), $w, '--tk-pr-track: {{SIZE}}{{UNIT}};', 1, 16 );
		$this->kit_color( 'st_track_c', esc_html__( 'رنگ نوار', 'tekto-core' ), $w, '--tk-pr-track-c' );
		$this->kit_color( 'st_range_c', esc_html__( 'رنگ بازهٔ انتخابی', 'tekto-core' ), $w, '--tk-pr-range-c' );
		$this->kit_heading( 'st_thumb_h', esc_html__( 'دستگیره‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_thumb_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-pr-thumb: {{SIZE}}{{UNIT}};', 10, 40 );
		$this->kit_slider( 'st_thumb_border', esc_html__( 'ضخامت حلقه', 'tekto-core' ), $w, '--tk-pr-thumb-border: {{SIZE}}{{UNIT}};', 0, 10 );
		$this->kit_color( 'st_thumb_edge', esc_html__( 'رنگ حلقه', 'tekto-core' ), $w, '--tk-pr-thumb-edge' );
		$this->kit_color( 'st_thumb_fill', esc_html__( 'رنگ داخل', 'tekto-core' ), $w, '--tk-pr-thumb-fill' );
		$this->kit_color( 'st_thumb_halo', esc_html__( 'هاله هنگام کشیدن', 'tekto-core' ), $w, '--tk-pr-halo' );
		$this->end_controls_section();

		$this->kit_section( 'st_labels', esc_html__( 'مبلغ زیر نوار', 'tekto-core' ), [ 'show_labels' => 'yes' ] );
		$this->kit_typo( 'st_labels_typo', $w . ' .tk-pr__labels' );
		$this->kit_color( 'st_labels_color', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-pr__labels' );
		$this->kit_slider( 'st_labels_space', esc_html__( 'فاصله از نوار', 'tekto-core' ), $w . ' .tk-pr__labels', 'margin-top', 0, 60 );
		$this->end_controls_section();

		$b = $w . ' .tk-pr__box';
		$this->kit_section( 'st_fields', esc_html__( 'خانه‌های «از / تا»', 'tekto-core' ), [ 'show_inputs' => 'yes' ] );
		$this->kit_slider( 'st_fields_space', esc_html__( 'فاصله از بالا', 'tekto-core' ), $w . ' .tk-pr__fields', 'margin-top', 0, 80 );
		$this->kit_slider( 'st_fields_gap', esc_html__( 'فاصلهٔ دو خانه', 'tekto-core' ), $w . ' .tk-pr__fields', 'gap', 0, 40 );
		$this->kit_typo( 'st_label_typo', $w . ' .tk-pr__label', esc_html__( 'برچسب', 'tekto-core' ) );
		$this->kit_color( 'st_label_color', esc_html__( 'رنگ برچسب', 'tekto-core' ), $w . ' .tk-pr__label' );
		$this->kit_slider( 'st_label_w', esc_html__( 'عرض برچسب', 'tekto-core' ), $w, '--tk-pr-label-w: {{SIZE}}{{UNIT}};', 0, 200, [ 'px', '%' ] );
		$this->kit_heading( 'st_field_head', esc_html__( 'خانه', 'tekto-core' ) );
		$this->kit_typo( 'st_input_typo', $w . ' .tk-pr__input', esc_html__( 'عدد', 'tekto-core' ) );
		$this->kit_color( 'st_input_color', esc_html__( 'رنگ عدد', 'tekto-core' ), $w . ' .tk-pr__input' );
		$this->kit_typo( 'st_suffix_typo', $w . ' .tk-pr__suffix', esc_html__( 'واحد', 'tekto-core' ) );
		$this->kit_color( 'st_suffix_color', esc_html__( 'رنگ واحد', 'tekto-core' ), $w . ' .tk-pr__suffix' );
		$this->kit_slider( 'st_field_h', esc_html__( 'ارتفاع', 'tekto-core' ), $b, 'height', 32, 90 );
		$this->kit_dims( 'st_field_radius', esc_html__( 'گردی', 'tekto-core' ), $b, 'border-radius', [ 'px' ] );
		$this->kit_slider( 'st_field_border', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $b, 'border-width', 0, 4 );
		$this->kit_states( 'st_field', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $b ],
			'focus'  => [ esc_html__( 'فوکوس', 'tekto-core' ), $b . ':focus-within' ],
		], [ 'bg', 'border' ] );
		$this->kit_color( 'st_caret', esc_html__( 'رنگ نشانگر تایپ', 'tekto-core' ), $w . ' .tk-pr__input', 'caret-color' );
		$this->end_controls_section();

		$ap = $w . ' .tk-pr__apply';
		$this->kit_section( 'st_apply', esc_html__( 'دکمهٔ اعمال', 'tekto-core' ), [ 'apply' => 'button' ] );
		$this->kit_typo( 'st_apply_typo', $ap );
		$this->kit_dims( 'st_apply_radius', esc_html__( 'گردی', 'tekto-core' ), $ap, 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_apply', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $ap ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $ap . ':hover' ],
		] );
		$this->end_controls_section();
	}

	/** پارامترهای نشانی جز قیمت و شمارهٔ صفحه (فرم بدون جاوااسکریپت) */
	private static function kept( array $get ): array {
		$out = [];
		foreach ( $get as $key => $value ) {
			if ( ! is_string( $key ) || in_array( $key, [ 'min_price', 'max_price', 'tk_pmin', 'tk_pmax', 'tk_pu', 'paged', 'page', 'product-page' ], true ) || ! preg_match( '/^[A-Za-z0-9_\-]{1,64}$/', $key ) || ! is_scalar( $value ) ) {
				continue;
			}
			$out[ $key ] = sanitize_text_field( wp_unslash( (string) $value ) );
		}

		return array_slice( $out, 0, 30, true );
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$c       = Config::from_settings( $s );
			$v       = Renderer::values( $c, $this->is_edit_mode() );
			if ( $v['empty'] ) {
				return; // فهرست محصولی ندارد
			}
			$chevron = Icons::wrap( Icons::inner( Icons::type( $s['chevron_icon_type'] ?? Icons::DESIGN ), is_array( $s['chevron_icon'] ?? null ) ? $s['chevron_icon'] : [], 'chevron-down' ) ?: Icons::design( 'chevron-down' ), 'tk-pf__chevron-icon' );

			echo Renderer::render( $c, $v, $this->get_id(), $chevron, self::kept( $_GET ) ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.Security.NonceVerification.Recommended -- Renderer escapes; read-only.

			// فقط مدیر سایت: واحد فروشگاه و دو سر نوار به همان شکلی که کنار محصولات دیده می‌شود
			if ( ! $this->is_edit_mode() && function_exists( 'current_user_can' ) && current_user_can( 'edit_theme_options' ) && function_exists( 'wc_price' ) ) {
				$shop = static function ( float $n ) {
					return trim( wp_strip_all_tags( html_entity_decode( (string) wc_price( $n ), ENT_QUOTES, 'UTF-8' ) ) );
				};
				printf(
					'<div class="tk-editor-notice tk-pr-why" role="note"><strong>%s</strong> %s</div>',
					esc_html__( 'فیلتر قیمت (فقط مدیر سایت می‌بیند):', 'tekto-core' ),
					esc_html( sprintf(
						/* translators: 1: min in shop format, 2: max in shop format, 3: min in filter, 4: max in filter */
						__( 'ارزان‌ترین و گران‌ترینِ این فهرست در فروشگاه: %1$s تا %2$s — در نوار: %3$s تا %4$s.', 'tekto-core' ),
						$shop( $v['min'] / max( 1, $c->currency_factor ) ),
						$shop( $v['max'] / max( 1, $c->currency_factor ) ),
						Renderer::money( $v['min'], $c ),
						Renderer::money( $v['max'], $c )
					) )
				);
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core price filter: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش فیلتر قیمت؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
