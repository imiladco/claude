<?php
namespace Tekto_Core\Widgets\Product_Search;

use Elementor\Controls_Manager;
use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\List_Link_Controls;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «جستجوی محصول»: جست‌وجو داخل همان فهرست (در دسته = فقط همان دسته)،
 * همگام با فهرست، صفحه‌بندی و فیلترهای دیگر (همه «و»)؛ هنگام تایپ بدون
 * بارگذاری صفحه (product-search.js + loop.js).
 */
class Product_Search extends Widget_Base {

	use List_Link_Controls;
	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-search';
	}

	public function get_title(): string {
		return esc_html__( 'جستجوی محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-site-search';
	}

	public function get_keywords(): array {
		return [ 'search', 'product', 'shop', 'filter', 'jetengine', 'جستجو', 'جست‌وجو', 'محصول', 'فروشگاه', 'فیلتر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-search', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-loop', 'tekto-product-search' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_search', [ 'label' => esc_html__( 'جستجو', 'tekto-core' ) ] );

		$this->add_control( 'scope', [
			'label'       => esc_html__( 'جستجو در', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'list',
			'options'     => [
				'list' => esc_html__( 'همین فهرست (در دسته: فقط همان دسته) — همگام', 'tekto-core' ),
				'shop' => esc_html__( 'کل فروشگاه (مثلاً جستجوی سربرگ سایت)', 'tekto-core' ),
			],
			'description' => esc_html__( 'همراه همهٔ فیلترهای فعال (مرتب‌سازی، قیمت، موجودی…) با شرط «و». بیرون از صفحه‌های فروشگاه همیشه به فروشگاه می‌رود.', 'tekto-core' ),
		] );

		$this->add_control( 'placeholder_shop', [
			'label'   => esc_html__( 'متن راهنما در فروشگاه', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'جستجو در محصولات …', 'tekto-core' ),
		] );
		$this->add_control( 'placeholder_term', [
			'label'       => esc_html__( 'متن راهنما در دسته', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => esc_html__( 'جستجو در این دسته …', 'tekto-core' ),
			'description' => esc_html__( '%s = نام دسته؛ مثلاً «جستجو در %s …».', 'tekto-core' ),
			'condition'   => [ 'scope' => 'list' ],
		] );

		$this->add_control( 'live', [
			'label'       => esc_html__( 'نتیجه هنگام تایپ', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => esc_html__( 'خاموش = با Enter یا دکمهٔ جستجو.', 'tekto-core' ),
			'condition'   => [ 'scope' => 'list' ],
		] );
		$this->add_control( 'min_chars', [
			'label'     => esc_html__( 'حداقل حروف', 'tekto-core' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1,
			'max'       => 5,
			'default'   => 2,
			'condition' => [ 'scope' => 'list', 'live' => 'yes' ],
		] );
		$this->add_control( 'delay', [
			'label'       => esc_html__( 'مکث پس از تایپ (میلی‌ثانیه)', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 150,
			'max'         => 1500,
			'step'        => 50,
			'default'     => 400,
			'description' => esc_html__( 'درخواست فقط وقتی تایپ متوقف شد؛ درخواست قبلی لغو می‌شود.', 'tekto-core' ),
			'condition'   => [ 'scope' => 'list', 'live' => 'yes' ],
		] );
		$this->add_control( 'status', [
			'label'       => esc_html__( 'پیام زیر جستجو', 'tekto-core' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'empty',
			'options'     => [
				'empty' => esc_html__( 'فقط «نتیجه‌ای پیدا نشد»', 'tekto-core' ),
				'all'   => esc_html__( 'تعداد نتیجه‌ها هم («۱۲ نتیجه برای …»)', 'tekto-core' ),
				'none'  => esc_html__( 'هیچ (فقط برای صفحه‌خوان)', 'tekto-core' ),
			],
			'separator'   => 'before',
		] );

		$this->add_control( 'label', [
			'label'   => esc_html__( 'برچسب (برای صفحه‌خوان)', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'جستجوی محصول', 'tekto-core' ),
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_icons', [ 'label' => esc_html__( 'آیکون‌ها', 'tekto-core' ) ] );
		$this->add_control( 'icons', [
			'label'       => esc_html__( 'رفتار آیکون‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'morph',
			'toggle'      => false,
			'options'     => [
				'morph' => [ 'title' => esc_html__( 'تبدیل در یک جا: جستجو ↔ پاک کردن ↔ بارگذاری', 'tekto-core' ), 'icon' => 'eicon-sync' ],
				'both'  => [ 'title' => esc_html__( 'کنار هم: پاک کردن با انیمیشن ظاهر می‌شود', 'tekto-core' ), 'icon' => 'eicon-ellipsis-h' ],
			],
			'description' => esc_html__( 'تبدیل: با شروع تایپ آیکون جستجو به «پاک کردن» تبدیل می‌شود (Enter جستجو می‌کند) و هنگام بارگذاری به چرخنده.', 'tekto-core' ),
		] );
		foreach ( [
			'search' => [ esc_html__( 'آیکون جستجو', 'tekto-core' ), esc_html__( 'ذره‌بین (طرح تکتو)', 'tekto-core' ) ],
			'clear'  => [ esc_html__( 'آیکون پاک کردن', 'tekto-core' ), esc_html__( 'ضربدر (طرح تکتو)', 'tekto-core' ) ],
		] as $key => [ $label, $design ] ) {
			$this->add_control( $key . '_icon_type', [
				'label'     => $label,
				'type'      => Controls_Manager::SELECT,
				'default'   => Icons::DESIGN,
				'options'   => [
					Icons::DESIGN => $design,
					Icons::CUSTOM => esc_html__( 'دلخواه (کتابخانه / آپلود SVG)', 'tekto-core' ),
				],
				'separator' => 'before',
			] );
			$this->add_control( $key . '_icon', [
				'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'condition' => [ $key . '_icon_type' => Icons::CUSTOM ],
			] );
		}
		$this->add_control( 'busy_icon_type', [
			'label'     => esc_html__( 'آیکون بارگذاری', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'spinner',
			'options'   => [
				'spinner' => esc_html__( 'حلقهٔ چرخان', 'tekto-core' ),
				'custom'  => esc_html__( 'آیکون دلخواه (می‌چرخد)', 'tekto-core' ),
			],
			'separator' => 'before',
		] );
		$this->add_control( 'busy_icon', [
			'label'     => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'      => Controls_Manager::ICONS,
			'skin'      => 'inline',
			'condition' => [ 'busy_icon_type' => 'custom' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_list', [ 'label' => esc_html__( 'اتصال به فهرست', 'tekto-core' ), 'condition' => [ 'scope' => 'list' ] ] );
		$this->list_link_controls();
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$f = '{{WRAPPER}} .tk-ps';

		$this->kit_section( 'st_box', esc_html__( 'کادر', 'tekto-core' ) );
		$this->kit_slider( 'st_height', esc_html__( 'ارتفاع', 'tekto-core' ), $f, 'min-height', 36, 120 );
		$this->kit_dims( 'st_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $f, 'padding' );
		$this->kit_dims( 'st_radius', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), $f, 'border-radius', [ 'px', '%' ] );
		$this->kit_border_style( 'st_border', $f );
		$this->kit_slider( 'st_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $f, 'border-width', 0, 6, [ 'px' ], [ 'condition' => [ 'st_border!' => 'none' ] ] );
		$this->kit_states( 'st_box', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $f ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $f . ':hover' ],
			'focus'  => [ esc_html__( 'فوکوس', 'tekto-core' ), $f . ':focus-within' ],
		], [ 'bg', 'border', 'shadow' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_text', esc_html__( 'متن و راهنما', 'tekto-core' ) );
		$this->kit_typo( 'st_text_typo', $f . ' .tk-ps__input' );
		$this->kit_color( 'st_text_color', esc_html__( 'رنگ متن', 'tekto-core' ), $f . ' .tk-ps__input' );
		$this->kit_color( 'st_ph_color', esc_html__( 'رنگ متن راهنما', 'tekto-core' ), $f . ' .tk-ps__input::placeholder' );
		$this->end_controls_section();

		$this->kit_section( 'st_icon', esc_html__( 'آیکون‌ها و انیمیشن', 'tekto-core' ) );
		$this->kit_slider( 'st_icon_size', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $f, '--tk-ps-icon: {{SIZE}}{{UNIT}};', 12, 48 );
		$this->add_responsive_control( 'st_icon_side', [
			'label'                => esc_html__( 'جای آیکون', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'end'   => [ 'title' => esc_html__( 'انتها (طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				'start' => [ 'title' => esc_html__( 'ابتدا', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
			],
			'selectors_dictionary' => [ 'end' => '--tk-ps-icon-order: 3;', 'start' => '--tk-ps-icon-order: -1;' ],
			'selectors'            => [ $f => '{{VALUE}}' ],
		] );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصله تا متن', 'tekto-core' ), $f, 'gap', 0, 32 );

		$this->add_control( 'icon_anim', [
			'label'     => esc_html__( 'انیمیشن تبدیل', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'rotate',
			'options'   => [
				'rotate' => esc_html__( 'چرخش و بزرگ‌شدن (فنری)', 'tekto-core' ),
				'flip'   => esc_html__( 'ورق خوردن', 'tekto-core' ),
				'slide'  => esc_html__( 'بالا و پایین', 'tekto-core' ),
				'fade'   => esc_html__( 'محو شدن', 'tekto-core' ),
			],
			'separator' => 'before',
		] );
		$this->kit_slider( 'st_anim_dur', esc_html__( 'سرعت (میلی‌ثانیه)', 'tekto-core' ), $f, '--tk-ps-dur: {{SIZE}}ms;', 100, 900, [ 'px' ], [ 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 100, 'max' => 900, 'step' => 20 ] ] ] );

		$this->start_controls_tabs( 'st_icon_tabs' );
		foreach ( [
			'search' => [ esc_html__( 'جستجو', 'tekto-core' ), '.tk-ps__submit' ],
			'clear'  => [ esc_html__( 'پاک کردن', 'tekto-core' ), '.tk-ps__clear' ],
			'busy'   => [ esc_html__( 'بارگذاری', 'tekto-core' ), '.tk-ps__busy' ],
		] as $key => [ $label, $el ] ) {
			$this->start_controls_tab( 'st_icon_tab_' . $key, [ 'label' => $label ] );
			$this->kit_color( 'st_icon_color_' . $key, esc_html__( 'رنگ', 'tekto-core' ), $f . ' ' . $el );
			if ( 'busy' !== $key ) {
				$this->kit_color( 'st_icon_hover_' . $key, esc_html__( 'رنگ در هاور', 'tekto-core' ), $f . ' ' . $el . ':hover' );
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$m = '{{WRAPPER}} .tk-ps__status';
		$this->kit_section( 'st_status', esc_html__( 'پیام زیر جستجو', 'tekto-core' ), [ 'status!' => 'none' ] );
		$this->kit_typo( 'st_status_typo', $m );
		$this->kit_color( 'st_status_color', esc_html__( 'رنگ', 'tekto-core' ), $m );
		$this->kit_color( 'st_status_empty', esc_html__( 'رنگ «پیدا نشد»', 'tekto-core' ), $m . '.is-empty' );
		$this->kit_slider( 'st_status_space', esc_html__( 'فاصله از کادر', 'tekto-core' ), $m, 'margin-top', 0, 40 );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$c     = Config::from_settings( $this->get_settings_for_display() );
			$ctx   = Renderer::context( $c );
			$value = List_Search::requested();
			$pages = '' !== $value && $ctx['sync'] ? List_Source::pages( $c->source, $c->query_id, $c->jet_query ) : null;

			echo Renderer::render( $c, $ctx, $value, $this->get_id(), $pages ? $pages['items'] : -1 ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.

			// فقط مدیر سایت: تعداد واقعی نتیجه تا اگر فهرست چیز دیگری نشان داد، معلوم باشد
			if ( '' !== $value && $pages && ! $this->is_edit_mode() && function_exists( 'current_user_can' ) && current_user_can( 'edit_theme_options' ) ) {
				printf(
					'<div class="tk-editor-notice tk-ps-why" role="note"><strong>%s</strong> %s</div>',
					esc_html__( 'جستجو (فقط مدیر سایت می‌بیند):', 'tekto-core' ),
					esc_html( sprintf(
						/* translators: 1: term, 2: count */
						__( 'برای «%1$s» %2$d محصول پیدا شد. اگر فهرست محصولات دیگری نشان می‌دهد، Listing Grid کوئری جداگانه‌ای دارد: «Use as Archive Template» را روشن کنید، یا «Posts number» را با تعداد محصول در هر صفحهٔ ووکامرس یکی کنید.', 'tekto-core' ),
						$value,
						$pages['items']
					) )
				);
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product search: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش جستجو؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
