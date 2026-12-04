<?php
namespace Tekto_Core\Widgets\Reviews;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ابزار مشترک تب استایل ویجت‌های نظرات: هر بخش طرح (کارت، دکمه، فیلد…) با
 * همان چند الگوی ثابت ساخته می‌شود تا تجربهٔ تنظیمات یکدست بماند.
 *
 * همهٔ selectorها از کاربر می‌آیند ({{WRAPPER}} … یا #tk-rvm-{{ID}} برای
 * پنجره که به body منتقل می‌شود).
 */
trait Style_Kit {

	private function kit_section( string $id, string $label, array $condition = [] ): void {
		$args = [ 'label' => $label, 'tab' => Controls_Manager::TAB_STYLE ];
		if ( $condition ) {
			$args['condition'] = $condition;
		}
		$this->start_controls_section( $id, $args );
	}

	private function kit_heading( string $id, string $label ): void {
		$this->add_control( $id, [ 'label' => $label, 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
	}

	/** رنگ؛ $css مثل 'color' یا '--tk-x' یا قالب کامل با {{VALUE}} */
	private function kit_color( string $id, string $label, string $selector, string $css = 'color', array $extra = [] ): void {
		$rule = false !== strpos( $css, '{{VALUE}}' ) ? $css : $css . ': {{VALUE}};';
		$this->add_control( $id, $extra + [
			'label'     => $label,
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $selector => $rule ],
		] );
	}

	/** اسلایدر واکنش‌گرا؛ $css مثل 'width' یا 'gap' یا قالب کامل با {{SIZE}}{{UNIT}} */
	private function kit_slider( string $id, string $label, string $selector, string $css, int $min, int $max, array $units = [ 'px' ], array $extra = [] ): void {
		$rule  = false !== strpos( $css, '{{SIZE}}' ) ? $css : $css . ': {{SIZE}}{{UNIT}};';
		$range = [];
		foreach ( $units as $u ) {
			$range[ $u ] = 'px' === $u ? [ 'min' => $min, 'max' => $max ] : [ 'min' => 0, 'max' => 'em' === $u || 'rem' === $u ? 10 : 100, 'step' => 'em' === $u || 'rem' === $u ? 0.1 : 1 ];
		}
		$this->add_responsive_control( $id, $extra + [
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => $units,
			'range'      => $range,
			'selectors'  => [ $selector => $rule ],
		] );
	}

	/** چهار جهت (padding، margin، border-radius، border-width) یا یک متغیر */
	private function kit_dims( string $id, string $label, string $selector, string $css, array $units = [ 'px', '%', 'em' ], array $extra = [] ): void {
		$this->add_responsive_control( $id, $extra + [
			'label'      => $label,
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => $units,
			'selectors'  => [ $selector => $css . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
	}

	private function kit_typo( string $id, string $selector, string $label = '' ): void {
		$args = [ 'name' => $id, 'selector' => $selector ];
		if ( '' !== $label ) {
			$args['label'] = $label;
		}
		$this->add_group_control( Group_Control_Typography::get_type(), $args );
	}

	/** سایه؛ با $var به متغیر CSS می‌رود (برای قابی که جایش با چیدمان عوض می‌شود) */
	private function kit_shadow( string $id, string $selector, string $var = '', string $label = '' ): void {
		$args = [ 'name' => $id, 'selector' => $selector ];
		if ( '' !== $label ) {
			$args['label'] = $label;
		}
		if ( '' !== $var ) {
			$args['fields_options'] = [
				'box_shadow' => [ 'selectors' => [ '{{SELECTOR}}' => $var . ': {{HORIZONTAL}}px {{VERTICAL}}px {{BLUR}}px {{SPREAD}}px {{COLOR}} {{box_shadow_position.VALUE}};' ] ],
			];
		}
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), $args );
	}

	private function kit_border_style( string $id, string $selector, string $css = 'border-style', array $extra = [] ): void {
		$this->add_control( $id, $extra + [
			'label'     => esc_html__( 'نوع حاشیه', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				''       => esc_html__( 'پیش‌فرض', 'tekto-core' ),
				'solid'  => esc_html__( 'ممتد', 'tekto-core' ),
				'dashed' => esc_html__( 'خط‌چین', 'tekto-core' ),
				'dotted' => esc_html__( 'نقطه‌چین', 'tekto-core' ),
				'double' => esc_html__( 'دوخطی', 'tekto-core' ),
				'none'   => esc_html__( 'بدون حاشیه', 'tekto-core' ),
			],
			'selectors' => [ $selector => $css . ': {{VALUE}};' ],
		] );
	}

	/**
	 * کادر کامل یک بخش: پس‌زمینه، حاشیه (نوع/ضخامت/رنگ)، گردی، فاصلهٔ داخلی،
	 * سایه. $p پیشوند شناسه‌ها؛ $skip کلیدهایی که لازم نیست.
	 */
	private function kit_box( string $p, string $selector, array $skip = [] ): void {
		if ( ! in_array( 'bg', $skip, true ) ) {
			$this->kit_color( $p . '_bg', esc_html__( 'پس‌زمینه', 'tekto-core' ), $selector, 'background-color' );
		}
		if ( ! in_array( 'border', $skip, true ) ) {
			$this->kit_border_style( $p . '_border', $selector );
			$this->kit_dims( $p . '_border_w', esc_html__( 'ضخامت حاشیه', 'tekto-core' ), $selector, 'border-width', [ 'px' ], [ 'condition' => [ $p . '_border!' => 'none' ] ] );
			$this->kit_color( $p . '_border_c', esc_html__( 'رنگ حاشیه', 'tekto-core' ), $selector, 'border-color', [ 'condition' => [ $p . '_border!' => 'none' ] ] );
		}
		if ( ! in_array( 'radius', $skip, true ) ) {
			$this->kit_dims( $p . '_radius', esc_html__( 'گردی گوشه‌ها', 'tekto-core' ), $selector, 'border-radius', [ 'px', '%' ] );
		}
		if ( ! in_array( 'pad', $skip, true ) ) {
			$this->kit_dims( $p . '_pad', esc_html__( 'فاصلهٔ داخلی', 'tekto-core' ), $selector, 'padding' );
		}
		if ( ! in_array( 'shadow', $skip, true ) ) {
			$this->kit_shadow( $p . '_shadow', $selector );
		}
	}

	/**
	 * تب‌های حالت (عادی/هاور/…): برای هر حالت رنگ متن، پس‌زمینه، حاشیه و
	 * در صورت نیاز آیکون و سایه.
	 *
	 * @param array<string,array{0:string,1:string}> $states کلید => [برچسب، selector]
	 * @param string[] $props از color|bg|border|icon|shadow
	 */
	private function kit_states( string $p, array $states, array $props = [ 'color', 'bg', 'border' ], string $icon_sel = '', array $css_map = [] ): void {
		$labels = [
			'color'  => esc_html__( 'رنگ متن', 'tekto-core' ),
			'bg'     => esc_html__( 'پس‌زمینه', 'tekto-core' ),
			'border' => esc_html__( 'رنگ حاشیه', 'tekto-core' ),
			'icon'   => esc_html__( 'رنگ آیکون', 'tekto-core' ),
		];
		// $css_map: ویژگی دلخواه برای هر مورد (مثلاً متغیر CSS به‌جای color)؛
		// کلید حالت با آرایه یعنی نگاشت جدا برای همان حالت
		$base = [ 'color' => 'color', 'bg' => 'background-color', 'border' => 'border-color' ];
		foreach ( $css_map as $k => $v ) {
			if ( is_string( $v ) ) {
				$base[ $k ] = $v;
			}
		}

		$this->start_controls_tabs( $p . '_tabs' );
		foreach ( $states as $state => [ $label, $selector ] ) {
			$this->start_controls_tab( $p . '_tab_' . $state, [ 'label' => $label ] );
			$css = isset( $css_map[ $state ] ) && is_array( $css_map[ $state ] ) ? $css_map[ $state ] + $base : $base;
			foreach ( $props as $prop ) {
				if ( 'shadow' === $prop ) {
					$this->kit_shadow( $p . '_shadow_' . $state, $selector );
				} elseif ( 'icon' === $prop ) {
					$parts = array_map( static function ( $one ) use ( $icon_sel ) {
						return str_replace( '%s', trim( $one ), $icon_sel );
					}, explode( ',', $selector ) );
					$this->kit_color( $p . '_icon_' . $state, $labels['icon'], implode( ', ', $parts ), $css['icon'] ?? 'color' );
				} else {
					$this->kit_color( $p . '_' . $prop . '_' . $state, $labels[ $prop ], $selector, $css[ $prop ] );
				}
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
	}

	/** انتخاب آیکون ستاره (تب محتوا) — مشترک خلاصه و فهرست */
	private function star_controls( bool $fill_from = false ): void {
		$this->add_control( 'star_type', [
			'label'     => esc_html__( 'آیکون ستاره', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'outline',
			'options'   => [
				'outline' => esc_html__( 'ستارهٔ توخالی (طرح تکتو)', 'tekto-core' ),
				'solid'   => esc_html__( 'ستارهٔ توپُر', 'tekto-core' ),
				'custom'  => esc_html__( 'آیکون دلخواه (کتابخانه / آپلود SVG)', 'tekto-core' ),
			],
			'separator' => 'before',
		] );
		$this->add_control( 'star_icon', [
			'label'       => esc_html__( 'انتخاب آیکون', 'tekto-core' ),
			'type'        => Controls_Manager::ICONS,
			'skin'        => 'inline',
			'label_block' => false,
			'condition'   => [ 'star_type' => 'custom' ],
			'description' => esc_html__( 'ستاره‌های خالی همین آیکون با رنگ «ستارهٔ خالی» هستند؛ رنگ‌ها از تب استایل.', 'tekto-core' ),
		] );
		if ( $fill_from ) {
			$this->add_control( 'star_from', [
				'label'       => esc_html__( 'پر شدن ستاره‌ها از', 'tekto-core' ),
				'type'        => Controls_Manager::CHOOSE,
				'default'     => 'left',
				'toggle'      => false,
				'options'     => [
					'right' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
					'left'  => [ 'title' => esc_html__( 'چپ (طرح)', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
				],
				'description' => esc_html__( 'طرح: ستاره‌های پر سمت چپ، خالی‌ها سمت راست.', 'tekto-core' ),
			] );
		}
	}

	/** جا (راست/وسط/چپ) واکنش‌گرا؛ $css با {{VALUE}} */
	private function kit_align( string $id, string $label, string $selector, string $css, bool $stretch = false ): void {
		$options = [
			'flex-start' => [ 'title' => esc_html__( 'راست', 'tekto-core' ), 'icon' => 'eicon-h-align-right' ],
			'center'     => [ 'title' => esc_html__( 'وسط', 'tekto-core' ), 'icon' => 'eicon-h-align-center' ],
			'flex-end'   => [ 'title' => esc_html__( 'چپ', 'tekto-core' ), 'icon' => 'eicon-h-align-left' ],
		];
		if ( $stretch ) {
			$options['stretch'] = [ 'title' => esc_html__( 'تمام‌عرض', 'tekto-core' ), 'icon' => 'eicon-h-align-stretch' ];
		}
		$this->add_responsive_control( $id, [
			'label'     => $label,
			'type'      => Controls_Manager::CHOOSE,
			'options'   => $options,
			'selectors' => [ $selector => $css ],
		] );
	}
}
