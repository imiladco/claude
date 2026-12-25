<?php
namespace Cnckaran_Core\Widgets\Product_Slider;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های تب استایل. بخش‌های کارت فقط برای «کارت طرح» اند؛ ظاهر
 * قالب Listing داخل خودِ جت‌انجین طراحی می‌شود. پیش‌فرض‌های طرح در assets/css/widgets/product-slider.css.
 */
trait Style_Controls {

	private function register_style_controls(): void {
		$this->register_card_style();
		$this->register_media_style();
		$this->register_badge_style();
		$this->register_text_style();
		$this->register_price_style();
		$this->register_add_style();
		$this->register_ask_style();
		$this->register_skeleton_style();
		$this->register_empty_style();
		$this->register_slider_style();
		$this->register_arrows_position_style();
		$this->register_arrows_style();
	}

	private function register_card_style(): void {
		$card = '{{WRAPPER}} .ck-card';
		$both = '{{WRAPPER}} .ck-card, {{WRAPPER}} .ck-ps--card .ck-sk__card';

		$this->style_section( 'section_style_card', esc_html__( 'کارت', 'cnckaran-core' ), [ 'card_source' => 'builtin' ] );
		$this->kit_padding( 'card_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $both );
		$this->kit_radius( 'card_radius', $both );
		$this->kit_states( 'card_tabs', [
			'normal' => [ esc_html__( 'عادی', 'cnckaran-core' ), function () use ( $card ) {
				$this->kit_background( 'card_bg', $card );
				$this->kit_color( 'card_ring', esc_html__( 'رنگ خط دور', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps', '--ck-card-ring: {{VALUE}};' );
				$this->kit_shadow( 'card_shadow', $card );
			} ],
			'hover'  => [ esc_html__( 'هاور', 'cnckaran-core' ), function () {
				$hover = '{{WRAPPER}} .ck-card:hover, {{WRAPPER}} .ck-card:focus-within';
				$this->kit_background( 'card_bg_hover', $hover );
				$this->kit_color( 'card_ring_hover', esc_html__( 'رنگ خط دور', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps', '--ck-card-ring-hover: {{VALUE}};' );
				$this->kit_shadow( 'card_shadow_hover', $hover );
				$this->kit_size( 'card_lift', esc_html__( 'بالا آمدن', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps', '--ck-card-lift: {{SIZE}}px;', [ 0, 30 ], [ 'size_units' => [ 'px' ] ] );
			} ],
		] );
		$this->kit_size( 'card_ring_width', esc_html__( 'ضخامت خط دور', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps', '--ck-card-ring-w: {{SIZE}}px;', [ 0, 6 ], [ 'size_units' => [ 'px' ], 'separator' => 'before' ] );
		$this->kit_number( 'card_speed', esc_html__( 'مدت حرکت (ثانیه)', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps', '--ck-card-speed: {{SIZE}}s;', [ 0, 2, 0.05 ] );
		$this->end_controls_section();
	}

	private function register_media_style(): void {
		$media = '{{WRAPPER}} .ck-card__media';

		$this->style_section( 'section_style_media', esc_html__( 'تصویر', 'cnckaran-core' ), [ 'card_source' => 'builtin' ] );
		$this->add_responsive_control( 'media_ratio', [
			'label'       => esc_html__( 'نسبت عرض به ارتفاع', 'cnckaran-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0.3,
			'max'         => 4,
			'step'        => 0.05,
			'placeholder' => '1.25',
			'selectors'   => [ $media => 'aspect-ratio: {{VALUE}};' ],
		] );
		$this->add_control( 'media_fit', [
			'label'     => esc_html__( 'جا گرفتن تصویر', 'cnckaran-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '',
			'options'   => [
				''        => esc_html__( 'پُر کردن کادر (طرح)', 'cnckaran-core' ),
				'contain' => esc_html__( 'کامل دیده شود', 'cnckaran-core' ),
			],
			'selectors' => [ $media . ' .ck-card__img' => 'object-fit: {{VALUE}};' ],
		] );
		$this->kit_padding( 'media_padding', esc_html__( 'فاصلهٔ تصویر از کادر', 'cnckaran-core' ), $media . ' .ck-card__img' );
		$this->kit_radius( 'media_radius', $media );
		$this->kit_color( 'media_bg', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $media, 'background-color: {{VALUE}};' );
		$this->kit_color( 'media_bg_hover', esc_html__( 'پس‌زمینه — هاور کارت', 'cnckaran-core' ), '{{WRAPPER}} .ck-card:hover .ck-card__media, {{WRAPPER}} .ck-card:focus-within .ck-card__media', 'background-color: {{VALUE}};' );
		$this->kit_number( 'media_zoom', esc_html__( 'بزرگ‌نمایی هاور', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps', '--ck-card-zoom: {{SIZE}};', [ 1, 1.5, 0.01 ] );
		$this->kit_color( 'blank_color', esc_html__( 'رنگ نقشهٔ محصول بی‌عکس', 'cnckaran-core' ), '{{WRAPPER}} .ck-card__blank' );
		$this->end_controls_section();
	}

	private function register_badge_style(): void {
		$badge = '{{WRAPPER}} .ck-card__badge';

		$this->style_section( 'section_style_badge', esc_html__( 'برچسب روی تصویر', 'cnckaran-core' ), [ 'card_source' => 'builtin', 'badge_type!' => 'none' ] );
		$this->kit_typography( 'badge_typography', $badge );
		$this->kit_color( 'badge_color', esc_html__( 'رنگ متن', 'cnckaran-core' ), $badge );
		$this->kit_background( 'badge_bg', $badge );
		$this->kit_border( 'badge_border', $badge );
		$this->kit_radius( 'badge_radius', $badge );
		$this->kit_padding( 'badge_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $badge );
		$this->add_responsive_control( 'badge_side', [
			'label'                => esc_html__( 'جا', 'cnckaran-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'options'              => [
				'start' => [ 'title' => esc_html__( 'ابتدا (راست)', 'cnckaran-core' ), 'icon' => 'eicon-h-align-right' ],
				'end'   => [ 'title' => esc_html__( 'انتها (چپ)', 'cnckaran-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors_dictionary' => [
				'start' => 'inset-inline-start: var(--ck-badge-x); inset-inline-end: auto;',
				'end'   => 'inset-inline-start: auto; inset-inline-end: var(--ck-badge-x);',
			],
			'selectors'            => [ $badge => '{{VALUE}}' ],
		] );
		$this->kit_size( 'badge_x', esc_html__( 'فاصله از کنار', 'cnckaran-core' ), $badge, '--ck-badge-x: {{SIZE}}{{UNIT}};', [ 0, 60 ] );
		$this->kit_size( 'badge_y', esc_html__( 'فاصله از بالا', 'cnckaran-core' ), $badge, 'top: {{SIZE}}{{UNIT}};', [ 0, 60 ] );
		$this->end_controls_section();
	}

	private function register_text_style(): void {
		$cat   = '{{WRAPPER}} .ck-card__cat';
		$title = '{{WRAPPER}} .ck-card__title';

		$this->style_section( 'section_style_text', esc_html__( 'دسته و نام', 'cnckaran-core' ), [ 'card_source' => 'builtin' ] );
		$this->kit_heading( 'heading_cat', esc_html__( 'دسته', 'cnckaran-core' ), [ 'show_category' => 'yes' ] );
		$this->kit_typography( 'cat_typography', $cat, [ 'show_category' => 'yes' ] );
		$this->kit_color( 'cat_color', esc_html__( 'رنگ', 'cnckaran-core' ), $cat, 'color: {{VALUE}};', [ 'show_category' => 'yes' ] );
		$this->kit_padding( 'cat_margin', esc_html__( 'فاصلهٔ بیرونی', 'cnckaran-core' ), $cat, 'margin', [ 'show_category' => 'yes' ] );
		$this->kit_heading( 'heading_name', esc_html__( 'نام محصول', 'cnckaran-core' ) );
		$this->kit_typography( 'name_typography', $title );
		$this->kit_color( 'name_color', esc_html__( 'رنگ', 'cnckaran-core' ), $title . ' a' );
		$this->kit_color( 'name_color_hover', esc_html__( 'رنگ — هاور کارت', 'cnckaran-core' ), '{{WRAPPER}} .ck-card:hover .ck-card__title a, {{WRAPPER}} .ck-card:focus-within .ck-card__title a' );
		$this->kit_padding( 'name_margin', esc_html__( 'فاصلهٔ بیرونی', 'cnckaran-core' ), $title, 'margin' );
		$this->add_responsive_control( 'name_lines', [
			'label'       => esc_html__( 'حداکثر خط', 'cnckaran-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 6,
			'description' => esc_html__( 'خالی = بدون محدودیت', 'cnckaran-core' ),
			'selectors'   => [ $title . ' a' => 'display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: {{VALUE}}; overflow: hidden;' ],
		] );
		$this->end_controls_section();
	}

	private function register_price_style(): void {
		$note = '{{WRAPPER}} .ck-card__note';

		$this->style_section( 'section_style_price', esc_html__( 'قیمت', 'cnckaran-core' ), [ 'card_source' => 'builtin', 'show_price' => 'yes' ] );
		$this->kit_typography( 'price_typography', '{{WRAPPER}} .ck-card__now' );
		$this->kit_color( 'price_color', esc_html__( 'رنگ', 'cnckaran-core' ), '{{WRAPPER}} .ck-card__now' );
		$this->kit_heading( 'heading_currency', esc_html__( 'واحد پول و «از»', 'cnckaran-core' ) );
		$this->kit_typography( 'currency_typography', '{{WRAPPER}} .ck-card__currency, {{WRAPPER}} .ck-card__from' );
		$this->kit_color( 'currency_color', esc_html__( 'رنگ', 'cnckaran-core' ), '{{WRAPPER}} .ck-card__currency, {{WRAPPER}} .ck-card__from' );
		$this->kit_heading( 'heading_old', esc_html__( 'قیمت پیش از تخفیف', 'cnckaran-core' ), [ 'show_old_price' => 'yes' ] );
		$this->kit_typography( 'old_typography', '{{WRAPPER}} .ck-card__old', [ 'show_old_price' => 'yes' ] );
		$this->kit_color( 'old_color', esc_html__( 'رنگ', 'cnckaran-core' ), '{{WRAPPER}} .ck-card__old', 'color: {{VALUE}};', [ 'show_old_price' => 'yes' ] );
		$this->kit_heading( 'heading_note', esc_html__( '«قیمت روز» و «ناموجود»', 'cnckaran-core' ) );
		$this->kit_typography( 'note_typography', $note );
		$this->kit_color( 'note_color', esc_html__( 'رنگ', 'cnckaran-core' ), $note );
		$this->kit_color( 'out_color', esc_html__( 'رنگ «ناموجود»', 'cnckaran-core' ), '{{WRAPPER}} .is-out .ck-card__note' );
		$this->kit_heading( 'heading_foot', esc_html__( 'ردیف قیمت و دکمه', 'cnckaran-core' ) );
		$this->kit_padding( 'foot_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), '{{WRAPPER}} .ck-card__foot' );
		$this->end_controls_section();
	}

	private function register_add_style(): void {
		$add = '{{WRAPPER}} .ck-card__add';

		$this->style_section( 'section_style_add', esc_html__( 'دکمهٔ افزودن به سبد', 'cnckaran-core' ), [ 'card_source' => 'builtin', 'show_button' => 'yes' ] );
		$this->kit_size( 'add_size', esc_html__( 'اندازهٔ دکمه', 'cnckaran-core' ), $add, 'width: {{SIZE}}px; height: {{SIZE}}px;', [ 20, 90 ], [ 'size_units' => [ 'px' ] ] );
		$this->kit_size( 'add_icon_size', esc_html__( 'اندازهٔ آیکون', 'cnckaran-core' ), $add, 'font-size: {{SIZE}}px;', [ 8, 50 ], [ 'size_units' => [ 'px' ] ] );
		$this->kit_radius( 'add_radius', $add );
		$this->kit_border( 'add_border', $add );
		$states = [
			'normal' => [ __( 'عادی', 'cnckaran-core' ), $add ],
			'card'   => [ __( 'هاور کارت', 'cnckaran-core' ), '{{WRAPPER}} .ck-card:hover .ck-card__add, {{WRAPPER}} .ck-card:focus-within .ck-card__add' ],
			'hover'  => [ __( 'هاور دکمه', 'cnckaran-core' ), '{{WRAPPER}} .ck-card .ck-card__add:hover, {{WRAPPER}} .ck-card .ck-card__add:focus-visible' ],
			'added'  => [ __( 'اضافه شد', 'cnckaran-core' ), '{{WRAPPER}} .ck-card .ck-card__add.added, {{WRAPPER}} .ck-card .ck-card__add.added:hover' ],
		];
		$tabs = [];
		foreach ( $states as $key => [ $label, $selector ] ) {
			$tabs[ $key ] = [ esc_html( $label ), function ( $suffix ) use ( $selector ) {
				$this->kit_color( 'add_color' . $suffix, esc_html__( 'رنگ آیکون', 'cnckaran-core' ), $selector );
				$this->kit_color( 'add_bg' . $suffix, esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $selector, 'background-color: {{VALUE}};' );
				$this->kit_color( 'add_edge' . $suffix, esc_html__( 'رنگ حاشیه', 'cnckaran-core' ), $selector, 'border-color: {{VALUE}};' );
			} ];
		}
		$this->kit_states( 'add_tabs', $tabs );
		$this->end_controls_section();
	}

	private function register_ask_style(): void {
		$this->style_section( 'section_style_ask', esc_html__( 'دکمهٔ استعلام', 'cnckaran-core' ), [ 'card_source' => 'builtin', 'show_button' => 'yes' ] );
		$this->button_style( 'ask', '.ck-card__ask' );
		$this->end_controls_section();
	}

	/** کنترل‌های یک دکمهٔ متنی */
	private function button_style( string $prefix, string $class ): void {
		$base = '{{WRAPPER}} ' . $class;
		$this->kit_typography( $prefix . '_typography', $base );
		$this->kit_padding( $prefix . '_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $base );
		$this->kit_radius( $prefix . '_radius', $base );
		$this->kit_border( $prefix . '_border', $base );
		$tabs = [];
		foreach ( [
			'normal' => [ __( 'عادی', 'cnckaran-core' ), $base ],
			'hover'  => [ __( 'هاور', 'cnckaran-core' ), $base . ':hover, ' . $base . ':focus-visible' ],
		] as $key => [ $label, $selector ] ) {
			$tabs[ $key ] = [ esc_html( $label ), function ( $suffix ) use ( $prefix, $selector ) {
				$this->kit_color( $prefix . '_color' . $suffix, esc_html__( 'رنگ متن', 'cnckaran-core' ), $selector );
				$this->kit_color( $prefix . '_bg' . $suffix, esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $selector, 'background-color: {{VALUE}};' );
				$this->kit_color( $prefix . '_edge' . $suffix, esc_html__( 'رنگ حاشیه', 'cnckaran-core' ), $selector, 'border-color: {{VALUE}};' );
				$this->kit_shadow( $prefix . '_shadow' . $suffix, $selector );
			} ];
		}
		$this->kit_states( $prefix . '_tabs', $tabs );
	}

	private function register_skeleton_style(): void {
		$card = '{{WRAPPER}} .ck-ps .ck-sk__card';

		$this->style_section( 'section_style_skeleton', esc_html__( 'اسکلتون', 'cnckaran-core' ) );
		$this->add_skeleton_look( '{{WRAPPER}} .ck-ps' );
		$this->kit_heading( 'heading_sk_card', esc_html__( 'کادر کارت اسکلتون', 'cnckaran-core' ) );
		$this->kit_color( 'sk_card_bg', esc_html__( 'پس‌زمینه', 'cnckaran-core' ), $card, 'background-color: {{VALUE}};' );
		$this->kit_color( 'sk_card_ring', esc_html__( 'رنگ خط دور', 'cnckaran-core' ), $card, '--ck-card-ring: {{VALUE}};' );
		$this->kit_padding( 'sk_card_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $card );
		$this->kit_radius( 'sk_card_radius', $card );
		$this->end_controls_section();
	}

	private function register_empty_style(): void {
		$box = '{{WRAPPER}} .ck-ps__empty';

		$this->style_section( 'section_style_empty', esc_html__( 'نبود محصول', 'cnckaran-core' ) );
		$this->kit_background( 'empty_bg', $box );
		$this->kit_padding( 'empty_padding', esc_html__( 'فاصلهٔ داخلی', 'cnckaran-core' ), $box );
		$this->kit_radius( 'empty_radius', $box );
		$this->kit_border( 'empty_border', $box );
		$this->kit_heading( 'heading_empty_title', esc_html__( 'عنوان', 'cnckaran-core' ) );
		$this->kit_typography( 'empty_title_typography', '{{WRAPPER}} .ck-ps__empty-title' );
		$this->kit_color( 'empty_title_color', esc_html__( 'رنگ', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps__empty-title' );
		$this->kit_heading( 'heading_empty_desc', esc_html__( 'توضیح', 'cnckaran-core' ) );
		$this->kit_typography( 'empty_desc_typography', '{{WRAPPER}} .ck-ps__empty-desc' );
		$this->kit_color( 'empty_desc_color', esc_html__( 'رنگ', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps__empty-desc' );
		$this->kit_heading( 'heading_empty_button', esc_html__( 'دکمه', 'cnckaran-core' ) );
		$this->button_style( 'empty_button', '.ck-ps__empty-button' );
		$this->end_controls_section();
	}

	private function register_slider_style(): void {
		$this->start_controls_section( 'section_style_slider', [
			'label' => esc_html__( 'اسلایدر', 'cnckaran-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'bleed_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'سایه و بالا آمدن کارت هنگام هاور بیرون از کادر اسلایدر می‌افتد و بریده می‌شود. این فضا آن را نشان می‌دهد، بی‌آنکه چیدمان صفحه جابه‌جا شود.', 'cnckaran-core' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->add_responsive_control( 'bleed_y', [
			'label'      => esc_html__( 'فضای سایه — بالا و پایین', 'cnckaran-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .ck-ps' => '--ck-ps-bleed-y: {{SIZE}}px;' ],
		] );

		$this->add_responsive_control( 'bleed_x', [
			'label'      => esc_html__( 'فضای سایه — دو طرف', 'cnckaran-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .ck-ps' => '--ck-ps-bleed-x: {{SIZE}}px;' ],
		] );

		$this->add_control( 'equal_height', [
			'label'        => esc_html__( 'هم‌ارتفاع کردن کارت‌ها', 'cnckaran-core' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'prefix_class' => 'ck-ps-equal-',
		] );

		$this->end_controls_section();
	}

	private function register_arrows_position_style(): void {
		$this->start_controls_section( 'section_style_arrows_position', [
			'label' => esc_html__( 'جای فلش‌ها', 'cnckaran-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'arrows_justify', [
			'label'     => esc_html__( 'افقی', 'cnckaran-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'space-between' => [ 'title' => esc_html__( 'دو طرف (طبق طرح)', 'cnckaran-core' ), 'icon' => 'eicon-h-align-stretch' ],
				'flex-start'    => [ 'title' => esc_html__( 'کنار هم — راست', 'cnckaran-core' ), 'icon' => 'eicon-h-align-right' ],
				'center'        => [ 'title' => esc_html__( 'کنار هم — وسط', 'cnckaran-core' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'      => [ 'title' => esc_html__( 'کنار هم — چپ', 'cnckaran-core' ), 'icon' => 'eicon-h-align-left' ],
			],
			'selectors' => [ '{{WRAPPER}} .ck-ps__nav' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'arrows_align', [
			'label'     => esc_html__( 'عمودی', 'cnckaran-core' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => esc_html__( 'بالا', 'cnckaran-core' ), 'icon' => 'eicon-v-align-top' ],
				'center'     => [ 'title' => esc_html__( 'وسط', 'cnckaran-core' ), 'icon' => 'eicon-v-align-middle' ],
				'flex-end'   => [ 'title' => esc_html__( 'پایین', 'cnckaran-core' ), 'icon' => 'eicon-v-align-bottom' ],
			],
			'selectors' => [ '{{WRAPPER}} .ck-ps__nav' => 'align-items: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'arrows_offset_x', [
			'label'       => esc_html__( 'فاصله از لبه', 'cnckaran-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => -120, 'max' => 120 ] ],
			'description' => esc_html__( 'منفی = بیرون از اسلایدر. در طرح، نصف فلش بیرون است.', 'cnckaran-core' ),
			'selectors'   => [ '{{WRAPPER}} .ck-ps' => '--ck-ps-arrows-x: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrows_offset_y', [
			'label'       => esc_html__( 'جابه‌جایی عمودی', 'cnckaran-core' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%' ],
			'range'       => [ 'px' => [ 'min' => -200, 'max' => 200 ] ],
			'description' => esc_html__( 'مثلاً برای وسط تصویر کارت به‌جای وسط کل کارت، یا بالای اسلایدر کنار عنوان بخش (منفی).', 'cnckaran-core' ),
			'selectors'   => [ '{{WRAPPER}} .ck-ps' => '--ck-ps-arrows-y: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrows_gap', [
			'label'      => esc_html__( 'فاصلهٔ دو فلش', 'cnckaran-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .ck-ps__nav' => 'gap: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'arrows_justify!' => 'space-between' ],
		] );

		$this->end_controls_section();
	}

	private function register_arrows_style(): void {
		$this->start_controls_section( 'section_style_arrows', [
			'label' => esc_html__( 'ظاهر فلش‌ها', 'cnckaran-core' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'arrow_size', [
			'label'      => esc_html__( 'اندازهٔ دکمه', 'cnckaran-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 120 ] ],
			'selectors'  => [ '{{WRAPPER}} .ck-ps__arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'arrow_icon_size', [
			'label'      => esc_html__( 'اندازهٔ آیکون', 'cnckaran-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .ck-ps__arrow' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'arrow_tabs' );

		$states = [
			'normal'   => [ esc_html__( 'عادی', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps__arrow' ],
			'hover'    => [ esc_html__( 'هاور', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps__arrow:hover, {{WRAPPER}} .ck-ps__arrow:focus-visible' ],
			'disabled' => [ esc_html__( 'ته اسلایدر', 'cnckaran-core' ), '{{WRAPPER}} .ck-ps__arrow.is-disabled' ],
		];

		foreach ( $states as $state => [ $label, $selector ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;

			$this->start_controls_tab( 'arrow_tab_' . $state, [ 'label' => $label ] );

			$this->add_control( 'arrow_bg' . $suffix, [
				'label'     => esc_html__( 'پس‌زمینه', 'cnckaran-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
			] );

			$this->add_control( 'arrow_color' . $suffix, [
				'label'     => esc_html__( 'رنگ آیکون', 'cnckaran-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'color: {{VALUE}};' ],
				'condition' => [ 'arrows_original_colors!' => 'yes' ],
			] );

			$this->add_control( 'arrow_edge_color' . $suffix, [
				'label'     => esc_html__( 'رنگ حاشیه', 'cnckaran-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
			] );

			if ( 'disabled' === $state ) {
				$this->add_control( 'arrow_disabled_opacity', [
					'label'     => esc_html__( 'شفافیت', 'cnckaran-core' ),
					'type'      => Controls_Manager::SLIDER,
					'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
					'selectors' => [ $selector => 'opacity: {{SIZE}};' ],
				] );
			} else {
				$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
					'name'     => 'arrow_shadow' . $suffix,
					'selector' => $selector,
				] );
			}

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'arrow_border',
			'selector'  => '{{WRAPPER}} .ck-ps__arrow',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'arrow_radius', [
			'label'      => esc_html__( 'گردی گوشه', 'cnckaran-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [ '{{WRAPPER}} .ck-ps__arrow' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'arrows_original_colors', [
			'label'       => esc_html__( 'حفظ رنگ‌های اصلی SVG', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'برای آیکون چندرنگ آپلودی.', 'cnckaran-core' ),
		] );

		$this->end_controls_section();
	}
}
