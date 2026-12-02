<?php
namespace Tekto_Core\Widgets\Section_Nav;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «منوی بخش‌ها»: تب‌های «توضیحات، مشخصات فنی، محصولات مشابه، سوالات
 * متداول، نظرات کاربران» که به بخش‌های صفحه می‌پرند و با اسکرول، بخشِ
 * در حال خواندن را فعال نشان می‌دهند (scrollspy).
 *
 * رفتار جدا برای هر دستگاه: سر جای خودش | چسبیده زیر هدر | ظاهر شدن بالای
 * صفحه از یک نقطه به بعد (طرح موبایل). تبی که بخشش در این صفحه نیست
 * (مثلاً محصول بی‌سوال) خودکار پنهان می‌شود.
 */
class Section_Nav extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-section-nav';
	}

	public function get_title(): string {
		return esc_html__( 'منوی بخش‌ها', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-tabs';
	}

	public function get_keywords(): array {
		return [ 'tabs', 'anchor', 'scrollspy', 'sticky', 'menu', 'section', 'منو', 'بخش', 'تب', 'لنگر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-section-nav' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-section-nav' ];
	}

	/** پیش‌فرض‌ها: کلاس ویجت‌های تکتو و ووکامرس، تا بدون تنظیم کار کند */
	public static function defaults(): array {
		return [
			[ 'label' => __( 'توضیحات', 'tekto-core' ), 'target' => '#description, .elementor-widget-tekto-content, .elementor-widget-woocommerce-product-content, #tab-description' ],
			[ 'label' => __( 'مشخصات فنی', 'tekto-core' ), 'target' => '#specs, .elementor-widget-tekto-product-specs' ],
			[ 'label' => __( 'محصولات مشابه', 'tekto-core' ), 'target' => '#related, .elementor-widget-tekto-product-slider, .related.products' ],
			[ 'label' => __( 'سوالات متداول', 'tekto-core' ), 'target' => '#faq, .elementor-widget-tekto-product-faq' ],
			[ 'label' => __( 'نظرات کاربران', 'tekto-core' ), 'target' => '#reviews, .elementor-widget-tekto-reviews-summary, .elementor-widget-tekto-reviews' ],
		];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_items', [ 'label' => esc_html__( 'بخش‌ها', 'tekto-core' ) ] );
		$r = new Repeater();
		$r->add_control( 'label', [ 'label' => esc_html__( 'عنوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'dynamic' => [ 'active' => true ] ] );
		$r->add_control( 'target', [
			'label'       => esc_html__( 'بخش مقصد', 'tekto-core' ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'placeholder' => '#faq',
			'description' => esc_html__( 'شناسهٔ CSS بخش (مثلاً #faq؛ در «پیشرفته › شناسه CSS» همان بخش یا ویجت بنویسید faq) یا هر انتخابگر CSS؛ چند مورد با ویرگول = اولین موردی که در صفحه هست.', 'tekto-core' ),
		] );
		$this->add_control( 'items', [ 'label' => esc_html__( 'تب‌ها', 'tekto-core' ), 'type' => Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ label }}}', 'default' => self::defaults() ] );
		$this->add_control( 'hide_missing', [ 'label' => esc_html__( 'پنهان کردن تبی که بخشش در صفحه نیست', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'مثلاً محصولی که سوال متداول ندارد.', 'tekto-core' ) ] );
		$this->add_control( 'dot', [ 'label' => esc_html__( 'نقطه کنار تب فعال', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'tk-sn-dot-' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_behavior', [ 'label' => esc_html__( 'رفتار اسکرول', 'tekto-core' ) ] );
		$this->add_responsive_control( 'mode', [
			'label'          => esc_html__( 'حالت', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'sticky',
			'tablet_default' => 'sticky',
			'mobile_default' => 'appear',
			'options'        => [
				'static' => esc_html__( 'سر جای خودش', 'tekto-core' ),
				'sticky' => esc_html__( 'چسبیده زیر هدر هنگام اسکرول', 'tekto-core' ),
				'appear' => esc_html__( 'ظاهر شدن بالای صفحه از یک نقطه به بعد', 'tekto-core' ),
			],
			'prefix_class'   => 'tk-sn-mode%s-',
			'description'    => esc_html__( 'طرح: دسکتاپ چسبیده، موبایل از یک نقطه به بعد بالای صفحه (پیش از آن در صفحه نیست).', 'tekto-core' ),
		] );
		$this->add_control( 'appear_at', [
			'label'   => esc_html__( 'نقطهٔ ظاهر شدن', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'widget',
			'options' => [ 'widget' => esc_html__( 'رسیدن به جای ویجت در صفحه', 'tekto-core' ), 'first' => esc_html__( 'رسیدن به اولین بخش', 'tekto-core' ) ],
		] );
		$this->add_control( 'hide_after', [ 'label' => esc_html__( 'رها کردن پس از آخرین بخش', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'description' => esc_html__( 'پس از گذشتن از انتهای آخرین بخش (مثلاً فوتر) دیگر نمی‌چسبد.', 'tekto-core' ) ] );
		$this->add_control( 'auto_offset', [ 'label' => esc_html__( 'زیر هدر چسبان قرار بگیرد (تشخیص خودکار)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'separator' => 'before' ] );
		$this->add_responsive_control( 'offset', [ 'label' => esc_html__( 'فاصلهٔ اضافه از بالا (px)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 0, 'selectors' => [ '{{WRAPPER}} .tk-sn' => '--tk-sn-offset: {{VALUE}};' ] ] );
		$this->add_control( 'hash', [ 'label' => esc_html__( 'به‌روز کردن نشانی (#بخش) با کلیک', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w    = '{{WRAPPER}} .tk-sn';
		$bar  = $w . ' .tk-sn__bar';
		$item = $w . ' .tk-sn__item';

		$this->kit_section( 'st_box', esc_html__( 'کادر', 'tekto-core' ) );
		$this->kit_box( 'st_box', $bar );
		$this->kit_align( 'st_align', esc_html__( 'جای تب‌ها', 'tekto-core' ), $w . ' .tk-sn__track', 'justify-content: {{VALUE}};' );
		$this->add_control( 'st_z', [ 'label' => esc_html__( 'z-index (چسبیده)', 'tekto-core' ), 'type' => Controls_Manager::NUMBER, 'selectors' => [ $w => '--tk-sn-z: {{VALUE}};' ] ] );
		$this->kit_heading( 'st_fixed_h', esc_html__( 'نوار «ظاهر شدن بالای صفحه»', 'tekto-core' ) );
		$this->kit_color( 'st_fixed_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $w, '--tk-sn-fixed-bg' );
		$this->kit_color( 'st_fixed_line', esc_html__( 'خط پایین', 'tekto-core' ), $w, '--tk-sn-fixed-line' );
		$this->kit_dims( 'st_fixed_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $w, '--tk-sn-fixed-pad', [ 'px' ] );
		$this->kit_shadow( 'st_fixed_shadow', $w, '--tk-sn-fixed-shadow', esc_html__( 'سایه', 'tekto-core' ) );
		$this->end_controls_section();

		$this->kit_section( 'st_items', esc_html__( 'تب‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_gap', esc_html__( 'فاصلهٔ تب‌ها', 'tekto-core' ), $w . ' .tk-sn__track', 'column-gap', 0, 120 );
		$this->kit_typo( 'st_typo', $item, esc_html__( 'تب', 'tekto-core' ) );
		$this->kit_typo( 'st_active_typo', $item . '.is-active', esc_html__( 'تب فعال', 'tekto-core' ) );
		$this->kit_dims( 'st_item_pad', esc_html__( 'فاصلهٔ داخلی تب', 'tekto-core' ), $item, 'padding' );
		$this->kit_states( 'st_item', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $item ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $item . ':hover' ],
			'active' => [ esc_html__( 'فعال', 'tekto-core' ), $item . '.is-active' ],
		], [ 'color' ] );
		$this->kit_heading( 'st_dot_h', esc_html__( 'نقطه', 'tekto-core' ) );
		$this->kit_slider( 'st_dot', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-sn-dot: {{SIZE}}{{UNIT}};', 2, 16 );
		$this->kit_color( 'st_dot_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-sn-dot-c' );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s     = $this->get_settings_for_display();
		$items = [];
		foreach ( (array) ( $s['items'] ?? [] ) as $row ) {
			$label  = trim( (string) ( $row['label'] ?? '' ) );
			$target = trim( (string) ( $row['target'] ?? '' ) );
			if ( '' !== $label ) {
				$items[] = [ 'label' => $label, 'target' => $target ];
			}
		}
		if ( ! $items ) {
			$this->editor_notice( __( 'هیچ تبی تعریف نشده است.', 'tekto-core' ) );
			return;
		}
		echo Renderer::render( $items, [ // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes.
			'hide'      => 'yes' === ( $s['hide_missing'] ?? 'yes' ),
			'appearAt'  => 'first' === ( $s['appear_at'] ?? 'widget' ) ? 'first' : 'widget',
			'hideAfter' => 'yes' === ( $s['hide_after'] ?? 'yes' ),
			'auto'      => 'yes' === ( $s['auto_offset'] ?? 'yes' ),
			'hash'      => 'yes' === ( $s['hash'] ?? '' ),
			'editor'    => $this->is_edit_mode(),
		] );
	}
}
