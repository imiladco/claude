<?php
namespace Tekto_Core\Widgets\Product_Faq;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Products\Faq_Source;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «سوالات متداول»: سوال‌های هر محصول از فیلد repeater متاباکس
 * جت‌انجین + سوال‌های ثابت خود ویجت (برای همهٔ محصولات)، به‌صورت آکاردئون.
 * داده‌های ساخت‌یافتهٔ FAQPage هم برای نتایج گوگل چاپ می‌شود.
 */
class Product_Faq extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-faq';
	}

	public function get_title(): string {
		return esc_html__( 'سوالات متداول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-accordion';
	}

	public function get_keywords(): array {
		return [ 'faq', 'accordion', 'question', 'jetengine', 'سوال', 'متداول', 'پرسش', 'آکاردئون', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-faq' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-faq' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_faq', [ 'label' => esc_html__( 'سوالات', 'tekto-core' ) ] );
		$this->add_control( 'source', [
			'label'   => esc_html__( 'منبع سوال‌ها', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'both',
			'options' => [ 'both' => esc_html__( 'سوالات محصول (جت‌انجین) + سوالات ثابت', 'tekto-core' ), 'meta' => esc_html__( 'فقط سوالات محصول', 'tekto-core' ), 'fixed' => esc_html__( 'فقط سوالات ثابت', 'tekto-core' ) ],
		] );
		$meta = [ 'source!' => 'fixed' ];
		$this->add_control( 'product_source', [ 'label' => esc_html__( 'محصول', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ], 'condition' => $meta ] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => $meta + [ 'product_source' => 'manual' ] ] );

		$found = Faq_Source::options();
		$this->add_control( 'jet_field', [
			'label'       => esc_html__( 'فیلد repeater جت‌انجین', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => $found ? (string) array_key_first( $found ) : 'custom',
			'options'     => $found + [ 'custom' => esc_html__( 'نام دستی…', 'tekto-core' ) ],
			'description' => $found ? esc_html__( 'فیلدهای repeater متاباکس‌های محصول که پیدا شد.', 'tekto-core' ) : esc_html__( 'فیلد repeater در متاباکس محصول پیدا نشد؛ نام فیلد را دستی بنویسید.', 'tekto-core' ),
			'condition'   => $meta,
		] );
		$this->add_control( 'jet_field_custom', [ 'label' => esc_html__( 'نام فیلد (meta key)', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'faq', 'condition' => $meta + [ 'jet_field' => 'custom' ] ] );
		$this->add_control( 'q_key', [ 'label' => esc_html__( 'نام زیرفیلد سوال', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خودکار', 'tekto-core' ), 'condition' => $meta ] );
		$this->add_control( 'a_key', [ 'label' => esc_html__( 'نام زیرفیلد جواب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'خودکار', 'tekto-core' ), 'description' => esc_html__( 'خالی = خودکار: اولین فیلد متنی سوال و اولین متن چندخطی/ویرایشگر جواب.', 'tekto-core' ), 'condition' => $meta ] );

		$r = new Repeater();
		$r->add_control( 'question', [ 'label' => esc_html__( 'سوال', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'dynamic' => [ 'active' => true ] ] );
		$r->add_control( 'answer', [ 'label' => esc_html__( 'جواب', 'tekto-core' ), 'type' => Controls_Manager::WYSIWYG, 'dynamic' => [ 'active' => true ] ] );
		$this->add_control( 'fixed', [
			'label'       => esc_html__( 'سوالات ثابت (برای همهٔ محصولات)', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ question }}}',
			'default'     => [],
			'separator'   => 'before',
			'condition'   => [ 'source!' => 'meta' ],
		] );
		$this->add_control( 'fixed_position', [ 'label' => esc_html__( 'جای سوالات ثابت', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'after', 'options' => [ 'after' => esc_html__( 'بعد از سوالات محصول', 'tekto-core' ), 'before' => esc_html__( 'قبل از سوالات محصول', 'tekto-core' ) ], 'condition' => [ 'source' => 'both' ] ] );
		$this->add_control( 'fixed_when', [ 'label' => esc_html__( 'نمایش سوالات ثابت', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'always', 'options' => [ 'always' => esc_html__( 'همیشه', 'tekto-core' ), 'empty' => esc_html__( 'فقط وقتی محصول سوالی ندارد', 'tekto-core' ) ], 'condition' => [ 'source' => 'both' ] ] );
		$this->add_control( 'limit', [ 'label' => esc_html__( 'بیشترین تعداد (۰ = همه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 0, 'separator' => 'before' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_behavior', [ 'label' => esc_html__( 'نمایش و رفتار', 'tekto-core' ) ] );
		$this->add_control( 'single', [ 'label' => esc_html__( 'فقط یک سوال باز (آکاردئون)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'open', [ 'label' => esc_html__( 'باز در شروع', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'first', 'options' => [ 'first' => esc_html__( 'سوال اول (طرح)', 'tekto-core' ), 'none' => esc_html__( 'همه بسته', 'tekto-core' ), 'all' => esc_html__( 'همه باز', 'tekto-core' ) ] ] );
		$this->add_control( 'numbers', [ 'label' => esc_html__( 'شماره‌گذاری', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'number_format', [ 'label' => esc_html__( 'قالب شماره', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '{n}.', 'description' => esc_html__( '{n} = شماره؛ مثلاً {n}. یا {n}-', 'tekto-core' ), 'condition' => [ 'numbers' => 'yes' ] ] );
		$this->add_control( 'persian_digits', [ 'label' => esc_html__( 'ارقام فارسی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'tag', [ 'label' => esc_html__( 'تگ سوال', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'h3', 'options' => array_combine( Renderer::TAGS, Renderer::TAGS ) ] );
		$this->add_control( 'icon_type', [ 'label' => esc_html__( 'آیکون', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'فلش (طرح)', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ] ] );
		$this->add_control( 'icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ 'icon_type' => Icons::CUSTOM ], 'description' => esc_html__( 'در حالت باز ۱۸۰ درجه می‌چرخد.', 'tekto-core' ) ] );
		$this->add_control( 'schema', [ 'label' => esc_html__( 'داده‌های ساخت‌یافتهٔ FAQ برای گوگل', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'اگر افزونهٔ سئو (Rank Math، Yoast) هم FAQ همین صفحه را می‌سازد خاموش کنید تا تکراری نشود.', 'tekto-core' ), 'separator' => 'before' ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w  = '{{WRAPPER}} .tk-faq';
		$it = $w . ' .tk-faq__item';
		$q  = $w . ' .tk-faq__q';

		$this->kit_section( 'st_list', esc_html__( 'فهرست', 'tekto-core' ) );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ سوال‌ها', 'tekto-core' ), $w, 'gap', 0, 60 );
		$this->end_controls_section();

		$this->kit_section( 'st_item', esc_html__( 'کادر سوال', 'tekto-core' ) );
		$this->add_responsive_control( 'item_style', [
			'label'          => esc_html__( 'ظاهر سوال‌ها', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'boxes',
			'mobile_default' => 'lines',
			'options'        => [
				'boxes' => esc_html__( 'کادرهای جدا (طرح دسکتاپ)', 'tekto-core' ),
				'lines' => esc_html__( 'خط جداکننده (طرح موبایل)', 'tekto-core' ),
			],
			'prefix_class'   => 'tk-faq-style%s-',
			'description'    => esc_html__( 'خط جداکننده: بی‌کادر و بی‌فاصله، فقط یک خط بین سوال‌ها.', 'tekto-core' ),
		] );
		$this->kit_color( 'st_sep_c', esc_html__( 'رنگ خط جداکننده', 'tekto-core' ), $w, '--tk-faq-sep-c' );
		$this->kit_slider( 'st_sep_w', esc_html__( 'ضخامت خط جداکننده', 'tekto-core' ), $w, '--tk-faq-sep-w: {{SIZE}}{{UNIT}};', 0, 6 );
		$this->add_responsive_control( 'st_item_pad', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ $w => '--tk-faq-pt: {{TOP}}{{UNIT}}; --tk-faq-pr: {{RIGHT}}{{UNIT}}; --tk-faq-pb: {{BOTTOM}}{{UNIT}}; --tk-faq-pl: {{LEFT}}{{UNIT}};' ],
		] );
		$this->kit_slider( 'st_qa_gap', esc_html__( 'فاصلهٔ سوال و جواب', 'tekto-core' ), $w, '--tk-faq-gap: {{SIZE}}{{UNIT}};', 0, 60 );
		$this->kit_dims( 'st_item_r', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), $it, 'border-radius', [ 'px', '%' ] );
		$this->kit_slider( 'st_item_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $it, 'border-width', 0, 6 );
		$this->kit_states( 'st_item', [
			'normal' => [ esc_html__( 'بسته', 'tekto-core' ), $it ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $it . ':hover' ],
			'open'   => [ esc_html__( 'باز', 'tekto-core' ), $it . '[open]' ],
		], [ 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_q', esc_html__( 'سوال', 'tekto-core' ) );
		$this->kit_slider( 'st_q_gap', esc_html__( 'فاصلهٔ متن و آیکون', 'tekto-core' ), $q, 'gap', 0, 60 );
		$this->kit_typo( 'st_q_typo', $q . ' .tk-faq__title', esc_html__( 'سوال بسته', 'tekto-core' ) );
		$this->kit_typo( 'st_q_open_typo', $it . '[open] .tk-faq__title', esc_html__( 'سوال باز', 'tekto-core' ) );
		$this->kit_states( 'st_qc', [
			'normal' => [ esc_html__( 'بسته', 'tekto-core' ), $q ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $q . ':hover' ],
			'open'   => [ esc_html__( 'باز', 'tekto-core' ), $it . '[open] > .tk-faq__q' ],
		], [ 'color' ] );
		$this->kit_color( 'st_num_c', esc_html__( 'رنگ شماره', 'tekto-core' ), $q . ' .tk-faq__num' );
		$this->end_controls_section();

		$this->kit_section( 'st_icon', esc_html__( 'آیکون', 'tekto-core' ), [ 'icon_type!' => Icons::NONE ] );
		$this->kit_slider( 'st_icon_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-faq-icon: {{SIZE}}{{UNIT}};', 10, 48 );
		$this->kit_color( 'st_icon_c', esc_html__( 'رنگ (بسته)', 'tekto-core' ), $w, '--tk-faq-icon-c' );
		$this->kit_color( 'st_icon_open', esc_html__( 'رنگ (باز)', 'tekto-core' ), $w, '--tk-faq-icon-open' );
		$this->add_control( 'st_icon_rotate', [ 'label' => esc_html__( 'چرخش در حالت باز', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-faq-rotate-' ] );
		$this->end_controls_section();

		$a = $w . ' .tk-faq__a-inner';
		$this->kit_section( 'st_a', esc_html__( 'جواب', 'tekto-core' ) );
		$this->kit_typo( 'st_a_typo', $a );
		$this->kit_color( 'st_a_c', esc_html__( 'رنگ', 'tekto-core' ), $a );
		$this->kit_color( 'st_a_link', esc_html__( 'رنگ لینک', 'tekto-core' ), $a . ' a' );
		$this->add_control( 'st_a_speed', [ 'label' => esc_html__( 'سرعت باز شدن (میلی‌ثانیه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 1500, 'selectors' => [ $w => '--tk-faq-speed: {{VALUE}}ms;' ] ] );
		$this->end_controls_section();
	}

	/** نمونهٔ ویرایشگر (از طرح) */
	private static function sample(): array {
		return [
			[ 'q' => __( 'سیم افشان نسوز چه تفاوتی با سیم افشان معمولی دارد؟', 'tekto-core' ), 'a' => __( 'تفاوت اصلی در نوع عایق و مقاومت حرارتی آن است. سیم افشان نسوز با عایق مناسب برای شرایط دمایی بالاتر طراحی می‌شود و در تجهیزات الکتریکی و صنعتی کاربرد دارد. میزان تحمل حرارت به جنس عایق و مشخصات فنی سازنده بستگی دارد', 'tekto-core' ) ],
			[ 'q' => __( 'آیا این سیم برای سیم‌کشی داخل تابلو برق مناسب است؟', 'tekto-core' ), 'a' => __( 'بله؛ با رعایت سطح مقطع مناسب جریان مصرفی.', 'tekto-core' ) ],
			[ 'q' => __( 'حداکثر دمای قابل‌تحمل سیم افشان نسوز چقدر است؟', 'tekto-core' ), 'a' => __( 'بسته به جنس عایق، معمولاً تا ۱۸۰ درجهٔ سانتی‌گراد.', 'tekto-core' ) ],
			[ 'q' => __( 'آیا امکان خرید این محصول در رنگ‌ها و متراژهای مختلف وجود دارد؟', 'tekto-core' ), 'a' => __( 'بله؛ از بخش انتخاب گونه رنگ و متراژ را انتخاب کنید.', 'tekto-core' ) ],
		];
	}

	/** سوال‌های نهایی: محصول + ثابت (بدون تکرار) */
	public static function collect( array $s, int $product_id ): array {
		$source = in_array( $s['source'] ?? '', [ 'both', 'meta', 'fixed' ], true ) ? $s['source'] : 'both';
		$meta   = [];
		if ( 'fixed' !== $source ) {
			$field = 'custom' === ( $s['jet_field'] ?? 'custom' ) ? trim( (string) ( $s['jet_field_custom'] ?? '' ) ) : (string) $s['jet_field'];
			$meta  = Faq_Source::items( $product_id, $field, trim( (string) ( $s['q_key'] ?? '' ) ), trim( (string) ( $s['a_key'] ?? '' ) ) );
		}
		$fixed = [];
		if ( 'meta' !== $source && ( 'fixed' === $source || 'empty' !== ( $s['fixed_when'] ?? 'always' ) || ! $meta ) ) {
			foreach ( (array) ( $s['fixed'] ?? [] ) as $row ) {
				$q = trim( (string) ( $row['question'] ?? '' ) );
				$a = trim( (string) ( $row['answer'] ?? '' ) );
				if ( '' !== $q && '' !== $a ) {
					$fixed[] = [ 'q' => $q, 'a' => $a ];
				}
			}
		}
		$all  = 'before' === ( $s['fixed_position'] ?? 'after' ) ? array_merge( $fixed, $meta ) : array_merge( $meta, $fixed );
		$seen = [];
		$out  = [];
		foreach ( $all as $it ) {
			$k = md5( wp_strip_all_tags( $it['q'] ) );
			if ( ! isset( $seen[ $k ] ) ) {
				$seen[ $k ] = true;
				$out[]      = $it;
			}
		}
		$limit = max( 0, (int) ( $s['limit'] ?? 0 ) );

		return $limit ? array_slice( $out, 0, $limit ) : $out;
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$edit    = $this->is_edit_mode();
			$manual  = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
			$product = 'fixed' === ( $s['source'] ?? 'both' ) ? null : Product_Resolver::resolve( $manual );
			$items   = self::collect( $s, $product ? (int) $product->get_id() : 0 );
			if ( ! $items ) {
				if ( ! $edit ) {
					return;
				}
				$this->editor_notice( __( 'سوالی پیدا نشد (فیلد جت‌انجین محصول خالی است و سوال ثابتی نیست)؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
				$items = self::sample();
			}
			$icon = Icons::wrap( Icons::inner( Icons::type( $s['icon_type'] ?? Icons::DESIGN ), is_array( $s['icon'] ?? null ) ? $s['icon'] : [], 'chevron-down' ), 'tk-faq__icon-svg' );

			echo Renderer::render( $items, [ // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
				'uid'           => $this->get_id(),
				'single'        => 'yes' === ( $s['single'] ?? 'yes' ),
				'open'          => (string) ( $s['open'] ?? 'first' ),
				'numbers'       => 'yes' === ( $s['numbers'] ?? 'yes' ),
				'number_format' => (string) ( $s['number_format'] ?? '' ) ?: '{n}.',
				'persian'       => 'yes' === ( $s['persian_digits'] ?? 'yes' ),
				'tag'           => (string) ( $s['tag'] ?? 'h3' ),
				'icon'          => $icon,
				'schema'        => ! $edit && 'yes' === ( $s['schema'] ?? 'yes' ),
			] );
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product FAQ: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش سوالات؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
