<?php
namespace Tekto_Core\Widgets\Product_Spec_Cards;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Products\Product_Resolver;
use Tekto_Core\Products\Product_State;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Product_Specs\Config as Specs_Config;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «مشخصات کلیدی»: چند مشخصهٔ مهم محصول در کارت‌های «برچسب / مقدار»
 * با سرتیتر «مشخصات فنی» و «مشاهده همه» که به جدول کامل مشخصات می‌پرد.
 * داده و همگامی با گونه همان ویجت «مشخصات فنی» است.
 */
class Product_Spec_Cards extends Widget_Base {

	use Style_Kit;

	public const TARGET = '#specs, .elementor-widget-tekto-product-specs';

	public function get_name(): string {
		return 'tekto-product-spec-cards';
	}

	public function get_title(): string {
		return esc_html__( 'مشخصات کلیدی (کارتی)', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	public function get_keywords(): array {
		return [ 'specs', 'attributes', 'cards', 'key features', 'مشخصات', 'ویژگی', 'کلیدی', 'کارت', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-spec-cards' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-specs', 'tekto-jump' ];
	}

	private static function key_options(): array {
		$out = [ 'brand' => esc_html__( 'برند', 'tekto-core' ), 'sku' => esc_html__( 'کد محصول', 'tekto-core' ), 'weight' => esc_html__( 'وزن', 'tekto-core' ), 'dimensions' => esc_html__( 'ابعاد', 'tekto-core' ) ];
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( (array) wc_get_attribute_taxonomies() as $a ) {
				$out[ 'pa_' . $a->attribute_name ] = $a->attribute_label;
			}
		}

		return $out;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_cards', [ 'label' => esc_html__( 'مشخصات', 'tekto-core' ) ] );
		$this->add_control( 'product_source', [ 'label' => esc_html__( 'محصول', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ] ] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => [ 'product_source' => 'manual' ] ] );
		$this->add_control( 'pick', [
			'label'       => esc_html__( 'کدام مشخصات و به چه ترتیب', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => self::key_options(),
			'description' => esc_html__( 'خالی = به ترتیب خود محصول (برند، ویژگی‌ها، …). مشخصه‌ای که محصول ندارد خودکار رد می‌شود.', 'tekto-core' ),
			'separator'   => 'before',
		] );
		$this->add_control( 'count', [ 'label' => esc_html__( 'تعداد کارت‌ها (۰ = همه)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 24, 'default' => 3 ] );
		$this->add_control( 'show_brand', [ 'label' => esc_html__( 'برند', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_control( 'brand_label', [ 'label' => esc_html__( 'برچسب برند', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'برند', 'tekto-core' ), 'condition' => [ 'show_brand' => 'yes' ] ] );
		$this->add_control( 'show_attributes', [ 'label' => esc_html__( 'ویژگی‌های محصول', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'only_visible', [ 'label' => esc_html__( 'فقط ویژگی‌های «نمایش در صفحهٔ محصول»', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'show_attributes' => 'yes' ] ] );
		$this->add_control( 'variation_attrs', [ 'label' => esc_html__( 'ویژگی‌های گونه‌ساز (با انتخاب گونه زنده)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'condition' => [ 'show_attributes' => 'yes' ] ] );
		$this->add_control( 'show_sku', [ 'label' => esc_html__( 'کد محصول (SKU)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->add_control( 'sku_label', [ 'label' => esc_html__( 'برچسب کد', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'کد محصول', 'tekto-core' ), 'condition' => [ 'show_sku' => 'yes' ] ] );
		$this->add_control( 'show_weight', [ 'label' => esc_html__( 'وزن', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->add_control( 'show_dimensions', [ 'label' => esc_html__( 'ابعاد', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$r = new Repeater();
		$r->add_control( 'label', [ 'label' => esc_html__( 'برچسب', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ] ] );
		$r->add_control( 'value', [ 'label' => esc_html__( 'مقدار', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ] ] );
		$this->add_control( 'custom_rows', [ 'label' => esc_html__( 'کارت‌های سفارشی', 'tekto-core' ), 'type' => Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ label }}}', 'separator' => 'before' ] );
		$this->add_control( 'custom_at', [ 'label' => esc_html__( 'جای کارت‌های سفارشی', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'after', 'options' => [ 'before' => esc_html__( 'اول', 'tekto-core' ), 'after' => esc_html__( 'آخر', 'tekto-core' ) ] ] );
		$this->add_control( 'glue', [ 'label' => esc_html__( 'جداکنندهٔ چند مقدار', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => '، ' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'سرتیتر و «مشاهده همه»', 'tekto-core' ) ] );
		$this->add_control( 'show_head', [ 'label' => esc_html__( 'سرتیتر', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$h = [ 'show_head' => 'yes' ];
		$this->add_control( 'title', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'مشخصات فنی', 'tekto-core' ), 'condition' => $h ] );
		$this->add_control( 'tag', [ 'label' => esc_html__( 'تگ عنوان', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'h2', 'options' => array_combine( Renderer::TAGS, Renderer::TAGS ), 'condition' => $h ] );
		$this->add_control( 'dot', [ 'label' => esc_html__( 'نقطه کنار عنوان', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-sc-dot-', 'condition' => $h ] );
		$this->add_control( 'show_more', [ 'label' => esc_html__( 'لینک «مشاهده همه»', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before', 'condition' => $h ] );
		$m = $h + [ 'show_more' => 'yes' ];
		$this->add_control( 'more_text', [ 'label' => esc_html__( 'متن', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'مشاهده همه', 'tekto-core' ), 'condition' => $m ] );
		$this->add_control( 'more_mobile', [ 'label' => esc_html__( 'متن در موبایل', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'همه', 'tekto-core' ), 'description' => esc_html__( 'خالی = همان متن بالا.', 'tekto-core' ), 'condition' => $m ] );
		$this->add_control( 'link', [ 'label' => esc_html__( 'با کلیک', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'section', 'options' => [ 'section' => esc_html__( 'پرش نرم به جدول کامل مشخصات همین صفحه', 'tekto-core' ), 'url' => esc_html__( 'لینک دلخواه', 'tekto-core' ) ], 'condition' => $m ] );
		$this->add_control( 'target', [ 'label' => esc_html__( 'بخش مقصد', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => self::TARGET, 'description' => esc_html__( 'شناسه یا انتخابگر CSS؛ چند مورد با ویرگول = اولین موردی که در صفحه هست.', 'tekto-core' ), 'condition' => $m + [ 'link' => 'section' ] ] );
		$this->add_control( 'url', [ 'label' => esc_html__( 'لینک', 'tekto-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ], 'condition' => $m + [ 'link' => 'url' ] ] );
		$this->add_control( 'arrow_type', [ 'label' => esc_html__( 'آیکون', 'tekto-core' ), 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'فلش (طرح)', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ), Icons::NONE => esc_html__( 'بدون آیکون', 'tekto-core' ) ], 'condition' => $m ] );
		$this->add_control( 'arrow', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => $m + [ 'arrow_type' => Icons::CUSTOM ] ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w    = '{{WRAPPER}} .tk-sc';
		$card = $w . ' .tk-sc__card';

		$this->kit_section( 'st_head', esc_html__( 'سرتیتر', 'tekto-core' ), [ 'show_head' => 'yes' ] );
		$this->kit_slider( 'st_head_gap', esc_html__( 'فاصله تا کارت‌ها', 'tekto-core' ), $w . ' .tk-sc__head', 'margin-bottom', 0, 80 );
		$this->kit_typo( 'st_title_typo', $w . ' .tk-sc__title', esc_html__( 'عنوان', 'tekto-core' ) );
		$this->kit_color( 'st_title_c', esc_html__( 'رنگ عنوان', 'tekto-core' ), $w . ' .tk-sc__title' );
		$this->kit_slider( 'st_dot', esc_html__( 'اندازهٔ نقطه', 'tekto-core' ), $w, '--tk-sc-dot: {{SIZE}}{{UNIT}};', 2, 16 );
		$this->kit_color( 'st_dot_c', esc_html__( 'رنگ نقطه', 'tekto-core' ), $w, '--tk-sc-dot-c' );
		$this->kit_heading( 'st_more_h', esc_html__( '«مشاهده همه»', 'tekto-core' ) );
		$this->kit_typo( 'st_more_typo', $w . ' .tk-sc__more' );
		$this->kit_slider( 'st_arrow', esc_html__( 'اندازهٔ فلش', 'tekto-core' ), $w, '--tk-sc-arrow: {{SIZE}}{{UNIT}};', 8, 40 );
		$this->kit_slider( 'st_arrow_gap', esc_html__( 'فاصلهٔ متن و فلش', 'tekto-core' ), $w . ' .tk-sc__more', 'gap', 0, 40 );
		$this->kit_states( 'st_more', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $w . ' .tk-sc__more' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $w . ' .tk-sc__more:hover' ],
		], [ 'color' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_grid', esc_html__( 'چیدمان کارت‌ها', 'tekto-core' ) );
		$this->add_responsive_control( 'st_cols', [ 'label' => esc_html__( 'ستون‌ها', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 8, 'selectors' => [ $w => '--tk-sc-cols: {{VALUE}};' ] ] );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ کارت‌ها', 'tekto-core' ), $w . ' .tk-sc__grid', 'gap', 0, 60 );
		$this->add_control( 'st_scroll', [ 'label' => esc_html__( 'موبایل: کارت‌های بیشتر با اسکرول افقی', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'prefix_class' => 'tk-sc-scroll-', 'description' => esc_html__( 'به‌جای رفتن به سطر بعد (وقتی تعداد کارت‌ها از ستون‌ها بیشتر است).', 'tekto-core' ) ] );
		$this->end_controls_section();

		$this->kit_section( 'st_card', esc_html__( 'کارت', 'tekto-core' ) );
		$this->kit_slider( 'st_card_gap', esc_html__( 'فاصلهٔ برچسب و مقدار', 'tekto-core' ), $card, 'gap', 0, 48 );
		$this->kit_slider( 'st_card_h', esc_html__( 'کمترین ارتفاع', 'tekto-core' ), $card, 'min-height', 0, 300 );
		$this->kit_box( 'st_card', $card );
		$this->kit_color( 'st_card_hover', esc_html__( 'رنگ حاشیهٔ هاور', 'tekto-core' ), $card . ':hover', 'border-color' );
		$this->end_controls_section();

		$this->kit_section( 'st_text', esc_html__( 'برچسب و مقدار', 'tekto-core' ) );
		$this->kit_typo( 'st_label_typo', $w . ' .tk-sc__label', esc_html__( 'برچسب', 'tekto-core' ) );
		$this->kit_color( 'st_label_c', esc_html__( 'رنگ برچسب', 'tekto-core' ), $w . ' .tk-sc__label' );
		$this->kit_typo( 'st_value_typo', $w . ' .tk-sc__value', esc_html__( 'مقدار', 'tekto-core' ) );
		$this->kit_color( 'st_value_c', esc_html__( 'رنگ مقدار', 'tekto-core' ), $w . ' .tk-sc__value' );
		$this->add_responsive_control( 'st_lines', [ 'label' => esc_html__( 'بیشترین خط مقدار (بعد … )', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 6, 'selectors' => [ $w => '--tk-sc-lines: {{VALUE}};' ] ] );
		$this->kit_color( 'st_value_live', esc_html__( 'رنگ لحظهٔ تغییر با گونه', 'tekto-core' ), $w, '--tk-sc-flash' );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$c       = Specs_Config::from_settings( array_merge( $s, [ 'limit' => 0, 'links' => '' ] ) );
			$product = Product_Resolver::resolve( $c->product_id );
			$keys    = array_values( array_filter( array_map( 'sanitize_key', (array) ( $s['pick'] ?? [] ) ) ) );
			$rows    = $product ? Renderer::pick( $c->rows( $product ), $keys, max( 0, (int) ( $s['count'] ?? 3 ) ) ) : [];
			if ( ! $rows ) {
				if ( ! $this->is_edit_mode() ) {
					return;
				}
				$this->editor_notice( $product ? __( 'این محصول مشخصه‌ای برای نمایش ندارد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) : __( 'محصولی پیدا نشد؛ نمونه نمایش داده می‌شود.', 'tekto-core' ) );
				$rows = [
					[ 'key' => 'sample', 'label' => __( 'برند', 'tekto-core' ), 'value' => __( 'اشنایدر الکتریک', 'tekto-core' ) ],
					[ 'key' => 'sample', 'label' => __( 'نوع اندازه‌گیری', 'tekto-core' ), 'value' => __( 'چندمنظوره (AC/DC)', 'tekto-core' ) ],
					[ 'key' => 'sample', 'label' => __( 'بازه جریان AC', 'tekto-core' ), 'value' => __( 'تا ۶۰۰A', 'tekto-core' ) ],
				];
			}

			$link   = 'url' === ( $s['link'] ?? 'section' ) ? 'url' : 'section';
			$target = trim( (string) ( $s['target'] ?? '' ) ) ?: self::TARGET;
			if ( 'url' === $link ) {
				$href = (string) ( ( (array) ( $s['url'] ?? [] ) )['url'] ?? '' );
			} else {
				$first = trim( explode( ',', $target )[0] );
				$href  = preg_match( '/^#[A-Za-z][\w-]*$/', $first ) ? $first : '#specs';
			}
			$more = trim( (string) ( $s['more_text'] ?? '' ) );

			echo Renderer::render( $rows, [ // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; values built escaped in Config::rows().
				'product'     => $product ? (int) $product->get_id() : 0,
				'glue'        => $c->glue,
				'head'        => 'yes' === ( $s['show_head'] ?? 'yes' ),
				'title'       => trim( (string) ( $s['title'] ?? '' ) ),
				'tag'         => (string) ( $s['tag'] ?? 'h2' ),
				'more'        => 'yes' === ( $s['show_more'] ?? 'yes' ) && '' !== $more,
				'more_text'   => $more,
				'more_mobile' => trim( (string) ( $s['more_mobile'] ?? '' ) ),
				'href'        => $href,
				'jump'        => 'section' === $link ? $target : '',
				'arrow'       => Icons::wrap( Icons::inner( Icons::type( $s['arrow_type'] ?? Icons::DESIGN ), is_array( $s['arrow'] ?? null ) ? $s['arrow'] : [], 'chevron-left' ), 'tk-sc__svg' ),
			] );

			if ( $product && $product->is_type( 'variable' ) && Product_State::is_page_product( (int) $product->get_id(), $this->is_edit_mode() ) ) {
				echo Product_State::script( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with hex-escaped tags.
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core spec cards: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش مشخصات؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
