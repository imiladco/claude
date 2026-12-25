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
	const URL         = 'url';
	const ICONS       = 'icons';
	const HOVER_ANIMATION = 'hover_animation';
	const SELECT2     = 'select2';
	const DATE_TIME   = 'date_time';
	const REPEATER    = 'repeater';
	const MEDIA       = 'media';
	const TEXTAREA    = 'textarea';
	const WYSIWYG     = 'wysiwyg';
	const FONT        = 'font';
}

class Repeater {
	private $controls = [];
	public function add_control( $id, $args = [] ) { $this->controls[ $id ] = $args + [ 'name' => $id ]; }
	public function add_responsive_control( $id, $args = [] ) { $this->controls[ $id ] = $args + [ 'name' => $id, 'responsive' => true ]; }
	public function get_controls() { return $this->controls; }
}

class Group_Control_Typography { public static function get_type() { return 'typography'; } }
class Group_Control_Background { public static function get_type() { return 'background'; } }
class Group_Control_Border { public static function get_type() { return 'border'; } }
class Group_Control_Box_Shadow { public static function get_type() { return 'box-shadow'; } }
class Group_Control_Text_Shadow { public static function get_type() { return 'text-shadow'; } }

class Icons_Manager {
	public static function render_icon( $icon, $attrs = [] ) { echo '<i class="' . $icon['value'] . '" aria-hidden="true"></i>'; }
}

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
	/**
	 * زیرفیلدهایی که المنتور واقعاً برای هر گروه می‌سازد. نام کنترلی که با
	 * یکی از این‌ها یکی باشد در المنتور «Cannot redeclare control» می‌دهد.
	 */
	public const GROUP_FIELDS = [
		'typography'  => [ 'typography', 'font_family', 'font_size', 'font_weight', 'text_transform', 'font_style', 'text_decoration', 'line_height', 'letter_spacing', 'word_spacing' ],
		'background'  => [ 'background', 'color', 'color_stop', 'color_b', 'color_b_stop', 'gradient_type', 'gradient_angle', 'gradient_position', 'image', 'position', 'attachment', 'repeat', 'size' ],
		'border'      => [ 'border', 'width', 'color' ],
		'box-shadow'  => [ 'box_shadow_type', 'box_shadow', 'box_shadow_position' ],
		'text-shadow' => [ 'text_shadow_type', 'text_shadow' ],
	];

	public function add_group_control( $type, $args = [] ) {
		$this->log[] = [ 'group', $args['name'], $args ];
		foreach ( self::GROUP_FIELDS[ $type ] ?? [] as $field ) {
			$this->log[] = [ 'group_field', $args['name'] . '_' . $field, [] ];
		}
	}
	public function get_settings_for_display() { return $this->settings; }
	public function get_id() { return 'w123'; }
	public function render_public() { $this->render(); }
	public function parse_text_editor( $c ) { return wpautop( do_shortcode( $c ) ); }
	public $render_attrs = [];
	public function add_link_attributes( $key, $url ) {
		$this->render_attrs[ $key ]['href'] = [ $url['url'] ];
		if ( ! empty( $url['is_external'] ) ) { $this->render_attrs[ $key ]['target'] = [ '_blank' ]; }
		if ( ! empty( $url['nofollow'] ) ) { $this->render_attrs[ $key ]['rel'] = [ 'nofollow' ]; }
	}
	public function get_render_attributes( $key = '' ) { return $this->render_attrs[ $key ] ?? null; }
}

class Plugin {
	public static $instance;
	public $editor;
	public $preview;
	public $frontend;
	public $documents;
	public $elements_manager;
}

Plugin::$instance          = new Plugin();
/** فقط تنظیمات ذخیره‌شده (پیش‌فرض‌ها را ویجت واقعی ادغام می‌کند؛ اینجا کافی است) */
Plugin::$instance->elements_manager = new class() {
	public function create_element_instance( $data ) { return new class( $data['settings'] ?? [] ) { private $s; public function __construct( $s ) { $this->s = $s; } public function get_settings_for_display() { return $this->s; } }; }
};
Plugin::$instance->editor  = new class() { public $edit = false; public function is_edit_mode() { return $this->edit; } };
Plugin::$instance->preview = new class() { public function is_preview_mode() { return false; } };
/** رندر قالب: شناسهٔ قالب و شیء جاری جت‌انجین را چاپ می‌کند تا تست ببیند چه چیزی با چه کانتکستی رندر شد */
Plugin::$instance->frontend = new class() {
	public function get_builder_content_for_display( $id ) {
		$obj = $GLOBALS['jet_current'];
		$oid = $obj ? ( $obj->ID ?? ( isset( $obj->term_id ) ? 't' . $obj->term_id : null ) ) : null;
		$GLOBALS['el_rendered'][] = [ $id, $oid, $GLOBALS['post']->ID ?? null ];
		return '<div class="elementor elementor-' . $id . '">card ' . ( $obj ? $oid : '?' ) . '</div>';
	}
};
Plugin::$instance->documents = new class() {
	public function get_current() { return $GLOBALS['el_current_doc'] ?? null; }
	public function get( $id ) {
		if ( ! isset( $GLOBALS['el_docs'][ $id ] ) ) { return null; }
		return new class( $GLOBALS['el_docs'][ $id ] ) { private $d; public function __construct( $d ) { $this->d = $d; } public function get_elements_data() { return $this->d; } };
	}
};

namespace Elementor\Modules\NestedElements\Base;

/** ویجت تودرتو: فرزندان (کانتینرها) را تست با children می‌دهد */
abstract class Widget_Nested_Base extends \Elementor\Widget_Base {
	public $children = [];
	public function get_children() { return $this->children; }
	public function print_child( $index ) {
		if ( isset( $this->children[ $index ] ) ) { $this->children[ $index ]->print_element(); }
	}
}
