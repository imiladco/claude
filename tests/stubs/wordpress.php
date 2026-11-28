<?php
// phpcs:ignoreFile

class WP_Post {
	public $ID;
	public $post_type;

	public function __construct( int $id, string $type ) {
		$this->ID        = $id;
		$this->post_type = $type;
	}
}

$GLOBALS['wp_filters']     = [];
$GLOBALS['wp_the_id']      = false;
$GLOBALS['wp_queried']     = null;

function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function absint( $v ) { return abs( (int) $v ); }
function wp_json_encode( $data ) { return json_encode( $data, JSON_UNESCAPED_UNICODE ); }
function get_the_ID() { return $GLOBALS['wp_the_id']; }
function get_queried_object() { return $GLOBALS['wp_queried']; }

function add_filter( $hook, $cb ) { $GLOBALS['wp_filters'][ $hook ][] = $cb; }
function remove_all_filters( $hook ) { unset( $GLOBALS['wp_filters'][ $hook ] ); }
function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['wp_filters'][ $hook ] ?? [] as $cb ) {
		$value = $cb( $value, ...$args );
	}
	return $value;
}

function wp_reset_test_state(): void {
	$GLOBALS['wp_filters'] = [];
	$GLOBALS['wp_the_id']  = false;
	$GLOBALS['wp_queried'] = null;
	$GLOBALS['product']    = null;
	$GLOBALS['wc_products']  = [];
	$GLOBALS['wc_tax_rate']  = 0.0;
	$GLOBALS['wc_settings']  = [ 'decimals' => 0, 'decimal_sep' => '.', 'thousand_sep' => '.', 'symbol' => 'تومان' ];
	$GLOBALS['jet_current']  = null;
}
