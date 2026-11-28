<?php
namespace Tekto_Core\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Example_Widget extends Widget_Base {

	public function get_name() {
		return 'tekto-example';
	}

	public function get_title() {
		return esc_html__( 'Tekto Example', 'tekto-core' );
	}

	public function get_icon() {
		return 'eicon-code';
	}

	public function get_categories() {
		return [ 'tekto' ];
	}

	public function get_style_depends() {
		return [ 'tekto-core-style' ];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			[
				'label' => esc_html__( 'Content', 'tekto-core' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'title',
			[
				'label'   => esc_html__( 'Title', 'tekto-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Hello Tekto', 'tekto-core' ),
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo '<div class="tekto-example">' . esc_html( $settings['title'] ) . '</div>';
	}
}
