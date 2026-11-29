<?php
namespace Tekto_Core\Widgets\Sort_Header;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های گزینه‌های ترتیب (محتوا و استایل). نام کنترل‌ها در
 * tests/fixtures/sort-header-controls.txt.
 */
trait Sort_Controls {

	private function register_content_controls(): void {
		$this->register_heading_section( [
			'title'         => __( 'ابزار اندازه‌گیری و تست', 'tekto-core' ),
			'description'   => null,
			'icon_label'    => __( 'سرعت‌سنج (طرح تکتو)', 'tekto-core' ),
			'divider_label' => __( 'خط بین عنوان و گزینه‌ها', 'tekto-core' ),
		] );
		$this->register_sort_section();
		$this->register_link_section();
		$this->register_sync_section( __( 'گزینه‌ها ترتیب اسلایدر را عوض می‌کنند؛ «فروش ویژه» فقط تخفیف‌دارها را نشان می‌دهد. دستهٔ انتخاب‌شده در سربرگ فیلترِ هم‌شناسه حفظ می‌شود.', 'tekto-core' ) );
	}

	private function register_style_controls(): void {
		$this->register_head_style( false );
		$this->register_text_style( false );
		$this->register_link_style();
		$this->register_pills_style();
	}

	private function register_sort_section(): void {
		$this->start_controls_section( 'section_sort', [
			'label' => esc_html__( 'گزینه‌های ترتیب', 'tekto-core' ),
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'label', [
			'label'   => esc_html__( 'متن', 'tekto-core' ),
			'type'    => Controls_Manager::TEXT,
			'default' => esc_html__( 'جدید ترین', 'tekto-core' ),
		] );

		$repeater->add_control( 'sort', [
			'label'   => esc_html__( 'ترتیب', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'date',
			'options' => [
				'on_sale'    => esc_html__( 'فروش ویژه (فقط تخفیف‌دار)', 'tekto-core' ),
				'date'       => esc_html__( 'جدیدترین', 'tekto-core' ),
				'price'      => esc_html__( 'ارزان‌ترین', 'tekto-core' ),
				'price-desc' => esc_html__( 'گران‌ترین', 'tekto-core' ),
				'popularity' => esc_html__( 'پرفروش‌ترین', 'tekto-core' ),
				'rating'     => esc_html__( 'بیشترین امتیاز', 'tekto-core' ),
				'title'      => esc_html__( 'الفبایی', 'tekto-core' ),
				'rand'       => esc_html__( 'تصادفی', 'tekto-core' ),
			],
		] );

		$this->add_control( 'sort_options', [
			'label'       => esc_html__( 'گزینه‌ها', 'tekto-core' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ label }}}',
			'default'     => [
				[ 'label' => esc_html__( 'فروش ویژه', 'tekto-core' ), 'sort' => 'on_sale' ],
				[ 'label' => esc_html__( 'جدید ترین', 'tekto-core' ), 'sort' => 'date' ],
				[ 'label' => esc_html__( 'ارزان ترین', 'tekto-core' ), 'sort' => 'price' ],
			],
		] );

		$this->add_control( 'active_option', [
			'label'       => esc_html__( 'گزینهٔ فعال پیش‌فرض', 'tekto-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'default'     => 2,
			'description' => esc_html__( 'شمارهٔ گزینه در فهرست بالا (از ۱).', 'tekto-core' ),
		] );

		$this->add_control( 'apply_on_load', [
			'label'       => esc_html__( 'اعمال هنگام بارگذاری صفحه', 'tekto-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'description' => esc_html__( 'خاموش: اسلایدر با تنظیمات خودش بارگذاری می‌شود (سریع‌تر؛ گزینهٔ پیش‌فرض را هم‌خوان با آن انتخاب کنید). روشن: اسلایدر یک بار با گزینهٔ پیش‌فرض بارگذاری دوباره می‌شود.', 'tekto-core' ),
		] );

		$this->add_control( 'show_options', [
			'label'   => esc_html__( 'نمایش گزینه‌ها', 'tekto-core' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();
	}

	private function register_pills_style(): void {
		$this->start_controls_section( 'section_style_pills', [
			'label'     => esc_html__( 'گزینه‌های ترتیب', 'tekto-core' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_options' => 'yes' ],
		] );

		$this->add_responsive_control( 'options_display', [
			'label'                => esc_html__( 'نمایش', 'tekto-core' ),
			'type'                 => Controls_Manager::CHOOSE,
			'default'              => 'show',
			'mobile_default'       => 'hide',
			'toggle'               => false,
			'options'              => [
				'show' => [ 'title' => esc_html__( 'نمایش', 'tekto-core' ), 'icon' => 'eicon-preview-medium' ],
				'hide' => [ 'title' => esc_html__( 'پنهان', 'tekto-core' ), 'icon' => 'eicon-ban' ],
			],
			'selectors_dictionary' => [
				'show' => '--tk-sh-options: flex; --tk-sh-divider: block;',
				'hide' => '--tk-sh-options: none; --tk-sh-divider: none;',
			],
			'selectors'            => [ '{{WRAPPER}} .tk-sh' => '{{VALUE}}' ],
			'description'          => esc_html__( 'برای هر دستگاه جدا؛ پیش‌فرض موبایل پنهان.', 'tekto-core' ),
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'pill_typography',
			'selector' => '{{WRAPPER}} .tk-sh__option',
		] );

		$this->start_controls_tabs( 'pill_states' );
		foreach ( [
			'normal' => [ esc_html__( 'عادی', 'tekto-core' ), [ '{{WRAPPER}} .tk-sh__options' => '--tk-sh-idle: {{VALUE}};' ] ],
			'hover'  => [ esc_html__( 'هاور', 'tekto-core' ), [ '{{WRAPPER}} .tk-sh__option:hover, {{WRAPPER}} .tk-sh__option:focus-visible' => 'color: {{VALUE}};' ] ],
			'active' => [ esc_html__( 'فعال', 'tekto-core' ), [ '{{WRAPPER}} .tk-sh__options' => '--tk-sh-active: {{VALUE}};' ] ],
		] as $state => [ $label, $selectors ] ) {
			$suffix = 'normal' === $state ? '' : '_' . $state;
			$this->start_controls_tab( 'pill_state_' . $state, [ 'label' => $label ] );

			$this->add_control( 'pill_color' . $suffix, [
				'label'     => esc_html__( 'رنگ متن', 'tekto-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => $selectors,
			] );

			if ( 'active' === $state ) {
				$this->add_control( 'pill_active_border', [
					'label'     => esc_html__( 'رنگ کادر', 'tekto-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .tk-sh__options' => '--tk-sh-pill-border: {{VALUE}};' ],
				] );

				$this->add_control( 'pill_active_bg', [
					'label'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .tk-sh__options' => '--tk-sh-pill-bg: {{VALUE}};' ],
				] );
			}

			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_responsive_control( 'pill_padding', [
			'label'      => esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .tk-sh__option' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'pill_radius', [
			'label'      => esc_html__( 'گردی گوشه', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__option, {{WRAPPER}} .tk-sh__indicator' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'pills_gap', [
			'label'      => esc_html__( 'فاصلهٔ گزینه‌ها', 'tekto-core' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .tk-sh__options' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}
}
