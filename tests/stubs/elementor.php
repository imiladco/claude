<?php
// phpcs:ignoreFile
namespace Elementor;

class Controls_Manager {
	const TAB_CONTENT = 'content';
	const TAB_STYLE   = 'style';
	const TEXT        = 'text';
	const NUMBER      = 'number';
	const SELECT      = 'select';
	const SWITCHER    = 'switcher';
	const HEADING     = 'heading';
	const RAW_HTML    = 'raw_html';
	const CHOOSE      = 'choose';
	const SLIDER      = 'slider';
	const COLOR       = 'color';
	const DIMENSIONS  = 'dimensions';
}

class Group_Control_Typography { public static function get_type() { return 'typography'; } }
class Group_Control_Background { public static function get_type() { return 'background'; } }
class Group_Control_Border { public static function get_type() { return 'border'; } }
class Group_Control_Box_Shadow { public static function get_type() { return 'box-shadow'; } }

/**
 * ضبط‌کنندهٔ کنترل‌ها: به‌جای ساختن پنل، ترتیب فراخوانی‌ها را نگه می‌دارد
 * تا تست ساختار را بسنجد.
 */
abstract class Widget_Base {
	public $log = [];
	public $settings = [];

	public function start_controls_section( $id, $args = [] ) { $this->log[] = [ 'section', $id, $args ]; }
	public function end_controls_section() { $this->log[] = [ 'end_section', null, [] ]; }
	public function start_controls_tabs( $id ) { $this->log[] = [ 'tabs', $id, [] ]; }
	public function end_controls_tabs() { $this->log[] = [ 'end_tabs', null, [] ]; }
	public function start_controls_tab( $id, $args = [] ) { $this->log[] = [ 'tab', $id, $args ]; }
	public function end_controls_tab() { $this->log[] = [ 'end_tab', null, [] ]; }
	public function add_control( $id, $args = [] ) { $this->log[] = [ 'control', $id, $args ]; }
	public function add_responsive_control( $id, $args = [] ) { $this->log[] = [ 'responsive', $id, $args ]; }
	public function add_group_control( $type, $args = [] ) { $this->log[] = [ 'group', $args['name'], $args ]; }
	public function get_settings_for_display() { return $this->settings; }
	public function render_public() { $this->render(); }
}

class Plugin {
	public static $instance;
	public $editor;
	public $preview;
}

Plugin::$instance          = new Plugin();
Plugin::$instance->editor  = new class() { public $edit = false; public function is_edit_mode() { return $this->edit; } };
Plugin::$instance->preview = new class() { public function is_preview_mode() { return false; } };
