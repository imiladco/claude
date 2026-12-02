<?php
namespace Tekto_Core\Widgets\Product_Gallery;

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
 * ویجت «گالری محصول»: تصویر اصلی + بندانگشتی‌ها (دسکتاپ) یا نقطه‌ها
 * (موبایل)؛ همگام با گونهٔ انتخاب‌شدهٔ محصول متغیر (وضعیت مشترک محصول).
 */
class Product_Gallery extends Widget_Base {

	use Style_Kit;

	public function get_name(): string {
		return 'tekto-product-gallery';
	}

	public function get_title(): string {
		return esc_html__( 'گالری محصول', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-product-images';
	}

	public function get_keywords(): array {
		return [ 'gallery', 'product', 'image', 'slider', 'woocommerce', 'گالری', 'تصویر', 'محصول', 'اسلایدر', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-product-gallery', 'tekto-blog-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-product-state', 'tekto-product-gallery' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_gallery', [ 'label' => esc_html__( 'گالری', 'tekto-core' ) ] );
		$this->add_control( 'product_source', [
			'label'   => esc_html__( 'محصول', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => [ 'auto' => esc_html__( 'خودکار (محصول صفحه)', 'tekto-core' ), 'manual' => esc_html__( 'شناسهٔ دستی', 'tekto-core' ) ],
		] );
		$this->add_control( 'product_id', [ 'label' => esc_html__( 'شناسهٔ محصول', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'dynamic' => [ 'active' => true ], 'condition' => [ 'product_source' => 'manual' ] ] );
		$this->add_control( 'image_size', [
			'label'   => esc_html__( 'اندازهٔ تصویر', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'woocommerce_single',
			'options' => [ 'woocommerce_single' => esc_html__( 'تک‌محصول ووکامرس', 'tekto-core' ), 'large' => esc_html__( 'بزرگ', 'tekto-core' ), 'medium_large' => esc_html__( 'متوسط بزرگ', 'tekto-core' ), 'full' => esc_html__( 'اصلی', 'tekto-core' ) ],
		] );
		$this->add_control( 'thumb_size', [
			'label'   => esc_html__( 'اندازهٔ بندانگشتی', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'woocommerce_gallery_thumbnail',
			'options' => [ 'woocommerce_gallery_thumbnail' => esc_html__( 'بندانگشتی ووکامرس', 'tekto-core' ), 'thumbnail' => esc_html__( 'بندانگشتی', 'tekto-core' ), 'medium' => esc_html__( 'متوسط', 'tekto-core' ) ],
		] );
		$this->add_responsive_control( 'ratio', [
			'label'     => esc_html__( 'نسبت تصویر اصلی', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '1',
			'options'   => [ '1' => '1:1', '1.3333' => '4:3', '0.75' => '3:4', '1.7778' => '16:9', '0.8' => '4:5' ],
			'selectors' => [ '{{WRAPPER}} .tk-gl' => '--tk-gl-ratio: {{VALUE}};' ],
		] );
		$this->add_control( 'fit', [
			'label'     => esc_html__( 'قرار گرفتن تصویر', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'contain',
			'options'   => [ 'contain' => esc_html__( 'کامل دیده شود', 'tekto-core' ), 'cover' => esc_html__( 'قاب را پر کند', 'tekto-core' ) ],
			'selectors' => [ '{{WRAPPER}} .tk-gl' => '--tk-gl-fit: {{VALUE}};' ],
		] );
		$this->add_control( 'label', [ 'label' => esc_html__( 'برچسب صفحه‌خوان', 'tekto-core' ), 'type' => Controls_Manager::TEXT, 'placeholder' => esc_html__( 'تصاویر محصول', 'tekto-core' ) ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_nav', [ 'label' => esc_html__( 'ناوبری', 'tekto-core' ) ] );
		$this->add_responsive_control( 'nav', [
			'label'          => esc_html__( 'زیر تصویر', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'thumbs',
			'tablet_default' => 'thumbs',
			'mobile_default' => 'dots',
			'options'        => [ 'thumbs' => esc_html__( 'بندانگشتی‌ها', 'tekto-core' ), 'dots' => esc_html__( 'نقطه‌ها', 'tekto-core' ), 'both' => esc_html__( 'هر دو', 'tekto-core' ), 'none' => esc_html__( 'هیچ', 'tekto-core' ) ],
			'prefix_class'   => 'tk-gl-nav%s-',
			'description'    => esc_html__( 'طرح: دسکتاپ بندانگشتی، موبایل نقطه.', 'tekto-core' ),
		] );
		$this->add_responsive_control( 'arrows', [
			'label'          => esc_html__( 'فلش‌ها', 'tekto-core' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => 'thumbs',
			'tablet_default' => 'thumbs',
			'mobile_default' => 'stage',
			'options'        => [ 'thumbs' => esc_html__( 'کنار بندانگشتی‌ها', 'tekto-core' ), 'stage' => esc_html__( 'روی تصویر', 'tekto-core' ), 'both' => esc_html__( 'هر دو', 'tekto-core' ), 'none' => esc_html__( 'بدون فلش', 'tekto-core' ) ],
			'prefix_class'   => 'tk-gl-arrows%s-',
		] );
		$this->add_control( 'arrows_hover', [ 'label' => esc_html__( 'فلش روی تصویر فقط با هاور (دسکتاپ)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'prefix_class' => 'tk-gl-hover-' ] );
		$this->add_responsive_control( 'thumbs_count', [
			'label'          => esc_html__( 'تعداد بندانگشتی پیدا', 'tekto-core' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 2,
			'max'            => 8,
			'default'        => 3,
			'selectors'      => [ '{{WRAPPER}} .tk-gl' => '--tk-gl-tcount: {{VALUE}};' ],
		] );
		$this->add_control( 'dynamic_dots', [ 'label' => esc_html__( 'نقطه‌های پویا (دورترها کوچک‌تر)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		foreach ( [ 'prev' => esc_html__( 'آیکون قبلی', 'tekto-core' ), 'next' => esc_html__( 'آیکون بعدی', 'tekto-core' ) ] as $k => $label ) {
			$this->add_control( $k . '_icon_type', [ 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => Icons::DESIGN, 'options' => [ Icons::DESIGN => esc_html__( 'طرح تکتو', 'tekto-core' ), Icons::CUSTOM => esc_html__( 'دلخواه', 'tekto-core' ) ] ] );
			$this->add_control( $k . '_icon', [ 'label' => esc_html__( 'انتخاب آیکون', 'tekto-core' ), 'type' => Controls_Manager::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => [ $k . '_icon_type' => Icons::CUSTOM ] ] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'section_motion', [ 'label' => esc_html__( 'حرکت و گونه‌ها', 'tekto-core' ) ] );
		$this->add_control( 'transition', [
			'label'   => esc_html__( 'جابه‌جایی تصویر', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'slide',
			'options' => [ 'slide' => esc_html__( 'لغزش (با کشیدن انگشت)', 'tekto-core' ), 'fade' => esc_html__( 'محو', 'tekto-core' ) ],
		] );
		$this->add_control( 'speed', [ 'label' => esc_html__( 'سرعت (ms)', 'tekto-core' ), 'type' => Controls_Manager::SLIDER, 'range' => [ 'px' => [ 'min' => 0, 'max' => 1500, 'step' => 50 ] ], 'default' => [ 'size' => 450 ] ] );
		$this->add_control( 'loop', [ 'label' => esc_html__( 'چرخشی (بعد از آخری، اولی)', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'autoplay', [ 'label' => esc_html__( 'پخش خودکار', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->add_control( 'interval', [ 'label' => esc_html__( 'فاصلهٔ پخش (ثانیه)', 'tekto-core' ), 'type' => Controls_Manager::SLIDER, 'range' => [ 'px' => [ 'min' => 2, 'max' => 15, 'step' => 0.5 ] ], 'default' => [ 'size' => 5 ], 'condition' => [ 'autoplay' => 'yes' ] ] );
		$this->add_control( 'variation_sync', [
			'label'       => esc_html__( 'همگام با گونهٔ انتخاب‌شده', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'separator'   => 'before',
			'description' => esc_html__( 'با انتخاب رنگ/مدل (ویجت ویژگی‌ها یا فرم ووکامرس) تصویر همان گونه نمایش داده می‌شود؛ با برداشتن انتخاب به تصویر اصلی برمی‌گردد.', 'tekto-core' ),
		] );
		$this->add_control( 'variation_images', [ 'label' => esc_html__( 'تصاویر گونه‌ها هم در گالری', 'tekto-core' ), 'type' => Controls_Manager::SWITCHER ] );
		$this->end_controls_section();

		$this->style_controls();
	}

	private function style_controls(): void {
		$w = '{{WRAPPER}} .tk-gl';
		$s = $w . ' .tk-gl__stage';
		$a = $w . ' .tk-gl__arrow';
		$t = $w . ' .tk-gl__thumb';
		$d = $w . ' .tk-gl__dot';

		$this->kit_section( 'st_stage', esc_html__( 'تصویر اصلی', 'tekto-core' ) );
		$this->kit_box( 'st_stage', $s );
		$this->kit_dims( 'st_img_pad', esc_html__( 'فاصلهٔ تصویر از کادر', 'tekto-core' ), $w . ' .tk-gl__slide', 'padding' );
		$this->kit_slider( 'st_stage_max', esc_html__( 'بیشترین عرض', 'tekto-core' ), $s, 'max-width', 200, 1200, [ 'px', '%' ] );
		$this->end_controls_section();

		$this->kit_section( 'st_arrows', esc_html__( 'فلش‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_arrow_box', esc_html__( 'اندازهٔ دکمه', 'tekto-core' ), $w, '--tk-gl-arrow: {{SIZE}}{{UNIT}};', 20, 72 );
		$this->kit_slider( 'st_arrow_icon', esc_html__( 'اندازهٔ آیکون', 'tekto-core' ), $w, '--tk-gl-arrow-icon: {{SIZE}}{{UNIT}};', 10, 48 );
		$this->kit_slider( 'st_arrow_edge', esc_html__( 'فاصله از لبهٔ تصویر', 'tekto-core' ), $w, '--tk-gl-arrow-edge: {{SIZE}}{{UNIT}};', -40, 80 );
		$this->kit_dims( 'st_arrow_radius', esc_html__( 'گردی', 'tekto-core' ), $a . ', ' . $w . ' .tk-gl__tarrow', 'border-radius', [ 'px', '%' ] );
		$this->kit_states( 'st_arrow', [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $a . ', ' . $w . ' .tk-gl__tarrow' ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $a . ':hover, ' . $w . ' .tk-gl__tarrow:hover' ],
		], [ 'color', 'bg', 'border', 'shadow' ] );
		$this->kit_slider( 'st_arrow_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $a . ', ' . $w . ' .tk-gl__tarrow', 'border-width', 0, 4 );
		$this->kit_color( 'st_arrow_disabled', esc_html__( 'رنگ فلش غیرفعال (بدون چرخش)', 'tekto-core' ), $w, '--tk-gl-arrow-off' );
		$this->end_controls_section();

		$this->kit_section( 'st_thumbs', esc_html__( 'بندانگشتی‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_thumb_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-gl-thumb: {{SIZE}}{{UNIT}};', 40, 220 );
		$this->kit_slider( 'st_thumb_gap', esc_html__( 'فاصلهٔ بندانگشتی‌ها', 'tekto-core' ), $w, '--tk-gl-tgap: {{SIZE}}{{UNIT}};', 0, 40 );
		$this->kit_slider( 'st_thumbs_space', esc_html__( 'فاصله از تصویر اصلی', 'tekto-core' ), $w, '--tk-gl-tspace: {{SIZE}}{{UNIT}};', 0, 120 );
		$this->kit_slider( 'st_tarrow_gap', esc_html__( 'فاصلهٔ فلش‌ها از بندانگشتی‌ها', 'tekto-core' ), $w . ' .tk-gl__thumbs', 'gap', 0, 60 );
		$this->kit_dims( 'st_thumb_radius', esc_html__( 'گردی', 'tekto-core' ), $t, 'border-radius', [ 'px', '%' ] );
		$this->kit_dims( 'st_thumb_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $t, 'padding' );
		$this->kit_slider( 'st_thumb_bw', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $t, 'border-width', 0, 4 );
		$this->start_controls_tabs( 'st_thumb_tabs' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), $t ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), $t . ':hover' ],
			'active' => [ esc_html__( 'فعال', 'tekto-core' ), $t . '.is-active' ],
		] as $state => [ $label, $sel ] ) {
			$this->start_controls_tab( 'st_thumb_tab_' . $state, [ 'label' => $label ] );
			$this->kit_color( 'st_thumb_border_' . $state, esc_html__( 'رنگ حاشیه', 'tekto-core' ), $sel, 'border-color' );
			$this->kit_color( 'st_thumb_bg_' . $state, esc_html__( 'پس‌زمینه', 'tekto-core' ), $sel, 'background-color' );
			$this->add_control( 'st_thumb_opacity_' . $state, [
				'label'     => esc_html__( 'شفافیت تصویر', 'tekto-core' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 0.2, 'max' => 1, 'step' => 0.05 ] ],
				'selectors' => [ $sel . ' img' => 'opacity: {{SIZE}};' ],
			] );
			$this->kit_shadow( 'st_thumb_shadow_' . $state, $sel );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->kit_section( 'st_dots', esc_html__( 'نقطه‌ها', 'tekto-core' ) );
		$this->kit_slider( 'st_dot_size', esc_html__( 'اندازه', 'tekto-core' ), $w, '--tk-gl-dot: {{SIZE}}{{UNIT}};', 4, 24 );
		$this->kit_slider( 'st_dot_gap', esc_html__( 'فاصلهٔ نقطه‌ها', 'tekto-core' ), $w . ' .tk-gl__dots', 'gap', 0, 20 );
		$this->kit_slider( 'st_dot_bottom', esc_html__( 'فاصله از پایین تصویر', 'tekto-core' ), $w, '--tk-gl-dots-bottom: {{SIZE}}{{UNIT}};', -40, 80 );
		$this->kit_slider( 'st_dot_active_w', esc_html__( 'عرض نقطهٔ فعال (کشیده)', 'tekto-core' ), $w, '--tk-gl-dot-active-w: {{SIZE}}{{UNIT}};', 4, 48 );
		$this->kit_color( 'st_dot_c', esc_html__( 'رنگ', 'tekto-core' ), $w, '--tk-gl-dot-c' );
		$this->kit_color( 'st_dot_active_c', esc_html__( 'رنگ فعال', 'tekto-core' ), $w, '--tk-gl-dot-on' );
		$this->end_controls_section();
	}

	protected function render(): void {
		try {
			$s       = $this->get_settings_for_display();
			$c       = Config::from_settings( $s );
			$product = Product_Resolver::resolve( $c->product_id );
			$images  = [];
			if ( $product ) {
				foreach ( $c->images( $product ) as $i => $id ) {
					$alt      = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
					$alt      = '' !== $alt ? $alt : $product->get_name();
					$images[] = [
						'id'    => $id,
						'html'  => wp_get_attachment_image( $id, $c->size, false, [ 'class' => 'tk-gl__img', 'alt' => $alt, 'loading' => 0 === $i ? 'eager' : 'lazy', 'decoding' => 'async', 'draggable' => 'false' ] ),
						'thumb' => wp_get_attachment_image( $id, $c->thumb_size, false, [ 'class' => 'tk-gl__timg', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'draggable' => 'false' ] ),
					];
				}
			}
			if ( ! $images ) {
				if ( ! $this->is_edit_mode() && ! $product ) {
					return;
				}
				// بدون تصویر: جای‌نگهدار ووکامرس (ویرایشگر: سه نمونه برای استایل‌دادن)
				$src = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'woocommerce_single' ) : '';
				$img = '<img class="tk-gl__img" src="' . esc_url( $src ) . '" alt="">';
				$tmb = '<img class="tk-gl__timg" src="' . esc_url( $src ) . '" alt="">';
				$images = array_fill( 0, $this->is_edit_mode() ? 4 : 1, [ 'id' => 0, 'html' => $img, 'thumb' => $tmb ] );
			}

			$icon = static function ( string $k, string $design ) use ( $s ): string {
				return Icons::wrap( Icons::inner( Icons::type( $s[ $k . '_icon_type' ] ?? Icons::DESIGN ), is_array( $s[ $k . '_icon' ] ?? null ) ? $s[ $k . '_icon' ] : [], $design ) ?: Icons::design( $design ), 'tk-gl__icon' );
			};
			// راست‌به‌چپ: «قبلی» سمت راست با › و «بعدی» سمت چپ با ‹ (طرح)
			echo Renderer::render( $c, $images, $product ? (int) $product->get_id() : 0, $this->get_id(), [ 'prev' => $icon( 'prev', 'chevron-right' ), 'next' => $icon( 'next', 'chevron-left' ) ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Renderer escapes; images from WordPress.

			if ( $product && $c->sync && $product->is_type( 'variable' ) && Product_State::is_page_product( (int) $product->get_id(), $this->is_edit_mode() ) ) {
				echo Product_State::script( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with hex-escaped tags.
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Tekto Core product gallery: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			$this->editor_notice( __( 'خطا در نمایش گالری؛ جزئیات در debug.log.', 'tekto-core' ) );
		}
	}
}
