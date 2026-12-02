<?php
namespace Tekto_Core\Widgets\Product_Timer;

use Elementor\Controls_Manager;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Products\Product_State;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «تایمر تخفیف محصول»: «٪ تخفیف های ویژه ۰۲ : ۱۲ : ۵۶ : ۳۲ ⏱» با خطی
 * که دور کادر می‌چرخد (یا پیشرفت زمان)؛ همگام با گونهٔ انتخاب‌شده.
 */
class Product_Timer extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-timer';
	}

	public function get_title(): string {
		return esc_html__( 'تایمر تخفیف محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-countdown';
	}

	public function get_keywords(): array {
		return [ 'timer', 'countdown', 'sale', 'discount', 'product', 'تایمر', 'تخفیف', 'شمارش', 'محصول', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-timer', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-timer' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_timer', [ 'label' => esc_html__( 'تایمر', 'tekto-core' ) ] );
		$this->add_control( 'product_source', [ 'label' => esc_html__( 'محصول', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ] ] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => [ 'product_source' => 'manual' ] ] );
		$this->add_control( 'show_title', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'title', [ 'label' => esc_html__( 'متن عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'تخفیف های ویژه', 'tekto-core' ), 'condition' => [ 'show_title' => 'yes' ] ] );
		foreach ( [ 'badge' => [ esc_html__( 'آیکون عنوان', 'tekto-core' ), 'discount' ], 'clock' => [ esc_html__( 'آیکون تایمر', 'tekto-core' ), 'stopwatch' ] ] as $k => [ $label, $design ] ) {
			$this->add_control( $k . '_icon_type', [ 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ] ] );
			$this->add_control( $k . '_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ $k . '_icon_type' => Icons::CUSTOM ] ] );
		}
		$this->add_control( 'units_heading', [ 'label' => esc_html__( 'واحدها', 'tekto-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		foreach ( [ 'days' => esc_html__( 'روز', 'tekto-core' ), 'hours' => esc_html__( 'ساعت', 'tekto-core' ), 'minutes' => esc_html__( 'دقیقه', 'tekto-core' ), 'seconds' => esc_html__( 'ثانیه', 'tekto-core' ) ] as $u => $label ) {
			$this->add_control( 'show_' . $u, [ 'label' => $label, 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		}
		$this->add_control( 'hide_zero_days', [ 'label' => esc_html__( 'روزِ صفر پنهان شود', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'condition' => [ 'show_days' => 'yes' ] ] );
		$this->add_control( 'separator', [ 'label' => esc_html__( 'جداکننده', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => ':' ] );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'roll', [ 'label' => esc_html__( 'غلتیدن رقم‌ها', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_sale', [ 'label' => esc_html__( 'تخفیف و پایان', 'tekto-core' ) ] );
		$this->add_control( 'sale_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'زمان از «پایان فروش ویژه» خودِ محصول در ووکامرس خوانده می‌شود (ویرایش محصول › قیمت فروش ویژه › زمان‌بندی). محصول بدون تخفیف زمان‌دار: تایمر نمایش داده نمی‌شود. محصول متغیر: با انتخاب هر گونه، زمان همان گونه.', 'tekto-core' ),
			'content_classes' => 'elementor-descriptor',
		] );
		$this->add_control( 'pick', [
			'label'   => esc_html__( 'محصول متغیر پیش از انتخاب گونه', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'earliest',
			'options' => [ 'earliest' => esc_html__( 'زودترین پایان تخفیف گونه‌ها', 'tekto-core' ), 'latest' => esc_html__( 'دیرترین پایان', 'tekto-core' ) ],
		] );
		$this->add_control( 'on_end', [
			'label'   => esc_html__( 'وقتی تمام شد', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'hide',
			'options' => [ 'hide' => esc_html__( 'پنهان شود', 'tekto-core' ), 'message' => esc_html__( 'پیام', 'tekto-core' ), 'zero' => esc_html__( 'صفرها بمانند', 'tekto-core' ) ],
		] );
		$this->add_control( 'end_text', [ 'label' => esc_html__( 'پیام پایان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'زمان تخفیف به پایان رسید', 'tekto-core' ), 'condition' => [ 'on_end' => 'message' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_line', [ 'label' => esc_html__( 'خط قرمز', 'tekto-core' ) ] );
		$this->add_control( 'line', [
			'label'   => esc_html__( 'رفتار', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'orbit',
			'options' => [ 'orbit' => esc_html__( 'چرخش دور کادر', 'tekto-core' ), 'progress' => esc_html__( 'پیشرفت زمان (پایین کادر)', 'tekto-core' ), 'none' => esc_html__( 'بدون خط', 'tekto-core' ) ],
		] );
		$this->add_control( 'segments', [ 'label' => esc_html__( 'تعداد خط', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => '1', 'options' => [ '1' => esc_html__( 'یک خط', 'tekto-core' ), '2' => esc_html__( 'دو خط روبه‌روی هم', 'tekto-core' ) ], 'condition' => [ 'line' => 'orbit' ] ] );
		$this->add_control( 'line_length', [ 'label' => esc_html__( 'طول خط (٪ دور کادر)', 'tekto-core' ), 'type' => Controls_Manager::SLIDER, 'range' => [ 'px' => [ 'min' => 5, 'max' => 95 ] ], 'default' => [ 'size' => 33 ], 'condition' => [ 'line' => 'orbit' ] ] );
		$this->add_control( 'lap', [ 'label' => esc_html__( 'زمان هر دور (ثانیه)', 'tekto-core' ), 'type' => Controls_Manager::SLIDER, 'range' => [ 'px' => [ 'min' => 1, 'max' => 30, 'step' => 0.5 ] ], 'default' => [ 'size' => 6 ], 'condition' => [ 'line' => 'orbit' ] ] );
		$this->add_control( 'laps', [ 'label' => esc_html__( 'تعداد دور (۰ = همیشه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 20, 'default' => 0, 'condition' => [ 'line' => 'orbit' ] ] );
		$this->add_control( 'window', [
			'label'       => esc_html__( 'بازهٔ نوار وقتی شروع تخفیف معلوم نیست (روز)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 90,
			'default'     => 7,
			'description' => esc_html__( 'نوار از شروع تا پایان تخفیف کوتاه می‌شود؛ اگر تاریخ شروع ثبت نشده، این چند روزِ آخر.', 'tekto-core' ),
			'condition'   => [ 'line' => 'progress' ],
		] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-pt';

		$this->kit_section( 'st_box', esc_html__( 'کادر', 'tekto-core' ) );
		$this->kit_box( 'st_box', $w );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ بخش‌ها', 'tekto-core' ), $w, 'column-gap', 0, 80 );
		$this->add_responsive_control( 'st_layout', [
			'label'                => esc_html__( 'چیدمان', 'tekto-core' ),
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'between',
			'options'              => [ 'between' => esc_html__( 'دو سر (طرح)', 'tekto-core' ), 'start' => esc_html__( 'کنار هم', 'tekto-core' ), 'center' => esc_html__( 'وسط', 'tekto-core' ), 'stack' => esc_html__( 'زیر هم', 'tekto-core' ) ],
			'selectors_dictionary' => [
				'between' => 'flex-direction: row; justify-content: space-between; text-align: start; --tk-pt-push: auto;',
				'start'   => 'flex-direction: row; justify-content: flex-start; --tk-pt-push: 0;',
				'center'  => 'flex-direction: row; justify-content: center; --tk-pt-push: 0;',
				'stack'   => 'flex-direction: column; justify-content: center; text-align: center; --tk-pt-push: 0;',
			],
			'selectors'            => [ $w => '{{VALUE}}' ],
		] );
		$this->end_controls_section();

		$this->kit_section( 'st_head', esc_html__( 'عنوان و آیکون آن', 'tekto-core' ) );
		$this->kit_typo( 'st_title_typo', $w . ' .tk-pt__title' );
		$this->kit_color( 'st_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-pt__title' );
		$this->kit_slider( 'st_badge_size', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w . ' .tk-pt__badge', 'font-size', 10, 64 );
		$this->kit_color( 'st_badge_c', esc_html__( 'رنگ آیکون', 'tekto-core' ), $w . ' .tk-pt__badge' );
		$this->kit_slider( 'st_head_gap', esc_html__( 'فاصلهٔ آیکون و عنوان', 'tekto-core' ), $w . ' .tk-pt__head', 'gap', 0, 32 );
		$this->end_controls_section();

		$this->kit_section( 'st_digits', esc_html__( 'رقم‌ها', 'tekto-core' ) );
		$this->kit_typo( 'st_num_typo', $w . ' .tk-pt__num' );
		$this->kit_color( 'st_num_c', esc_html__( 'رنگ رقم', 'tekto-core' ), $w . ' .tk-pt__num' );
		$this->kit_color( 'st_sep_c', esc_html__( 'رنگ جداکننده', 'tekto-core' ), $w . ' .tk-pt__sep' );
		$this->kit_slider( 'st_sep_size', esc_html__( 'اندازهٔ جداکننده', 'tekto-core' ), $w . ' .tk-pt__sep', 'font-size', 8, 48 );
		$this->kit_slider( 'st_sep_gap', esc_html__( 'فاصلهٔ دو طرف جداکننده', 'tekto-core' ), $w . ' .tk-pt__timer', 'gap', 0, 40 );
		$this->kit_heading( 'st_cell_h', esc_html__( 'خانهٔ هر رقم (اختیاری)', 'tekto-core' ) );
		$this->kit_box( 'st_cell', $w . ' .tk-pt__unit' );
		$this->kit_slider( 'st_cell_w', esc_html__( 'کمترین عرض', 'tekto-core' ), $w . ' .tk-pt__unit', 'min-width', 0, 100 );
		$this->end_controls_section();

		$this->kit_section( 'st_clock', esc_html__( 'آیکون تایمر', 'tekto-core' ) );
		$this->kit_slider( 'st_clock_size', esc_html__( 'اندازه', 'tekto-core' ), $w . ' .tk-pt__clock', 'font-size', 10, 64 );
		$this->kit_color( 'st_clock_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-pt__clock' );
		$this->kit_slider( 'st_clock_gap', esc_html__( 'فاصله از رقم‌ها', 'tekto-core' ), $w . ' .tk-pt__clock', 'margin-inline-start', 0, 40 );
		$this->add_control( 'st_clock_tick', [ 'label' => esc_html__( 'عقربه تیک بزند', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-pt-tick-' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_line', esc_html__( 'خط قرمز', 'tekto-core' ), [ 'line!' => 'none' ] );
		$this->kit_color( 'st_line_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-pt-line' );
		$this->kit_slider( 'st_line_w', esc_html__( 'ضخامت', 'tekto-core' ), $w, '--tk-pt-line-w: {{SIZE}}px;', 1, 10, [ 'px' ] );
		$this->add_control( 'st_line_cap', [
			'label'     => esc_html__( 'سر خط', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'round',
			'options'   => [ 'round' => esc_html__( 'گرد', 'tekto-core' ), 'butt' => esc_html__( 'صاف', 'tekto-core' ) ],
			'selectors' => [ $w => '--tk-pt-cap: {{VALUE}};' ],
		] );
		$this->add_control( 'st_line_glow', [ 'label' => esc_html__( 'درخشش', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'prefix_class' => 'tk-pt-glow-' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_msg', esc_html__( 'پیام پایان', 'tekto-core' ), [ 'on_end' => 'message' ] );
		$this->kit_typo( 'st_msg_typo', $w . ' .tk-pt__message' );
		$this->kit_color( 'st_msg_c', esc_html__( 'رنگ', 'tekto-core' ), $w . ' .tk-pt__message' );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$c       = Config::from_settings( $s );
			$product = Product_Resolver::resolve( $c->product_id );
			$now     = time();
			$end     = null;
			$start   = null;
			$data    = null;
			if ( $product ) {
				$data            = Product_State::data( $product, $now );
				[ $end, $start ] = $c->sale( $data );
			}
			$variable = $product && $product->is_type( 'variable' );
			if ( null === $end && ! $variable ) {
				if ( ! $this->is_edit_mode() ) {
					return; // تخفیف زمان‌داری نیست
				}
				$this->editor_notice( $product ? __( 'این محصول تخفیف زمان‌دار ندارد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) : __( 'محصولی پیدا نشد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
				$end   = $now + 2 * DAY_IN_SECONDS + 12 * HOUR_IN_SECONDS + 56 * MINUTE_IN_SECONDS + 32;
				$start = $now - 2 * DAY_IN_SECONDS;
			}

			$icon = static function ( string $k, string $design, string $class ) use ( $s ): string {
				$type = Icons::type( $s[ $k . '_icon_type' ] ?? Icons::DESIGN );
				return Icons::wrap( Icons::inner( $type, is_array( $s[ $k . '_icon' ] ?? null ) ? $s[ $k . '_icon' ] : [], $design ), $class . ( Icons::DESIGN === $type ? ' is-design' : '' ) );
			};
			echo Renderer::render( $c, $end, $start, $now, $product ? (int) $product->get_id() : 0, [ 'badge' => $icon( 'badge', 'discount', 'tk-pt__badge' ), 'clock' => $icon( 'clock', 'stopwatch', 'tk-pt__clock' ) ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.

			if ( $variable && Product_State::is_page_product( (int) $product->get_id(), $this->is_edit_mode() ) ) {
				echo Product_State::script( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with hex-escaped tags.
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product timer: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش تایمر؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
