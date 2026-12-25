<?php
namespace Cnckaran_Core\Support;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل‌های مشترک اسکلتون (حالت بارگذاری). هر ویجت کلیدهای نمایش خودش را
 * دارد؛ رنگ، حرکت و پیش‌نمایش ویرایشگر یکی است.
 */
trait Skeleton_Controls {

	private function add_skeleton_preview(): void {
		$this->add_control( 'skeleton_preview', [
			'label'       => esc_html__( 'پیش‌نمایش در ویرایشگر', 'cnckaran-core' ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
			'description' => esc_html__( 'اسکلتون را ثابت نگه می‌دارد تا بتوانید طراحی‌اش کنید. روی سایت هیچ اثری ندارد.', 'cnckaran-core' ),
		] );
	}

	/** @param string $root انتخابگر ریشهٔ ویجت که متغیرها رویش می‌نشینند */
	private function add_skeleton_look( string $root ): void {
		$this->kit_color( 'skeleton_color', esc_html__( 'رنگ پایه', 'cnckaran-core' ), $root, '--ck-sk-base: {{VALUE}};' );
		$this->kit_color( 'skeleton_shine', esc_html__( 'رنگ درخشش', 'cnckaran-core' ), $root, '--ck-sk-shine: {{VALUE}};' );

		$this->add_control( 'skeleton_motion', [
			'label'        => esc_html__( 'حرکت', 'cnckaran-core' ),
			'type'         => Controls_Manager::SELECT,
			'default'      => 'shimmer',
			'options'      => [
				'shimmer' => esc_html__( 'درخشش عبوری', 'cnckaran-core' ),
				'pulse'   => esc_html__( 'تپش آرام', 'cnckaran-core' ),
				'none'    => esc_html__( 'ثابت', 'cnckaran-core' ),
			],
			'prefix_class' => 'ck-sk-',
		] );

		$this->kit_number( 'skeleton_speed', esc_html__( 'مدت هر دور (ثانیه)', 'cnckaran-core' ), $root, '--ck-sk-speed: {{SIZE}}s;', [ 0.5, 5, 0.1 ], [ 'skeleton_motion!' => 'none' ] );
	}
}
