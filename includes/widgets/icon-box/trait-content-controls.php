<?php
namespace Tekto_Core\Widgets\Icon_Box;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب محتوا: آیکون، متن‌ها و لینک.
 */
trait Content_Controls {

	private function register_content_controls(): void {
		$this->register_media_section();
		$this->register_text_section();
		$this->register_link_section();
	}

	private function register_media_section(): void {
		$this->start_controls_section( 'section_media', [
			'label' => esc_html__( 'آیکون', 'tekto-core' ),
		] );

		Fields::media( $this );
		Fields::stat_options( $this, [ 'media_type' => 'stat' ] );

		$this->end_controls_section();
	}

	private function register_text_section(): void {
		$this->start_controls_section( 'section_text', [
			'label' => esc_html__( 'متن', 'tekto-core' ),
		] );

		Fields::text( $this );

		$tags = [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ];

		$this->add_control( 'title_tag', [
			'label'     => esc_html__( 'تگ عنوان', 'tekto-core' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'h3',
			'options'   => $tags,
			'separator' => 'before',
		] );

		$this->add_control( 'description_tag', [
			'label'   => esc_html__( 'تگ توضیح', 'tekto-core' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'p',
			'options' => [ 'p' => 'p', 'div' => 'div', 'span' => 'span' ],
		] );

		$this->end_controls_section();
	}

	private function register_link_section(): void {
		$this->start_controls_section( 'section_link', [
			'label' => esc_html__( 'لینک', 'tekto-core' ),
		] );

		Fields::link( $this );

		$this->end_controls_section();
	}
}
