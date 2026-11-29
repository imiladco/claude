<?php
// phpcs:ignoreFile

class WP_Post {
	public $ID;
	public $post_type;
	public $post_status   = 'publish';
	public $post_password = '';
	public $post_title    = '';

	public function __construct( int $id, string $type, array $props = [] ) {
		$this->ID        = $id;
		$this->post_type = $type;
		foreach ( $props as $k => $v ) {
			$this->$k = $v;
		}
		$GLOBALS['wp_posts'][ $id ] = $this;
	}
}

/** شبیه‌ساز WP_Query: فقط محصولات ذخیره‌شده در wc_products را به ترتیب شناسه برمی‌گرداند */
class WP_Query {
	public $posts = [];
	public $args;
	public function __construct( $args ) {
		$this->args = $args;
		$GLOBALS['wp_queries'][] = $args;
		foreach ( $GLOBALS['wc_products'] as $id => $p ) {
			if ( 'variation' !== $p->type ) {
				$this->posts[] = $GLOBALS['wp_posts'][ $id ] ?? new WP_Post( $id, 'product' );
			}
		}
		$this->posts = array_slice( $this->posts, 0, $args['posts_per_page'] );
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
function esc_url( $url ) { return preg_match( '#^(https?:)?//|^/|^\?|^\##', (string) $url ) ? esc_attr( $url ) : ''; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_html_class( $class ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $class ); }
function wc_get_page_permalink( $p ) { return 'https://shop.test/shop/'; }
function get_option( $name, $default = false ) { return $GLOBALS['wp_options'][ $name ] ?? $default; }
function wp_script_is( $handle, $list = 'enqueued' ) { return 'registered' === $list ? true : in_array( $handle, $GLOBALS['wp_enqueued'], true ); }
function wp_enqueue_script( $handle ) { $GLOBALS['wp_enqueued'][] = $handle; }
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
function wp_timezone() { return new DateTimeZone( $GLOBALS['wp_tz'] ); }
function wp_timezone_string() { return $GLOBALS['wp_tz']; }
function update_option( $name, $value ) { $GLOBALS['wp_options'][ $name ] = $value; return true; }
function get_transient( $key ) { return $GLOBALS['wp_transients'][ $key ] ?? false; }
function set_transient( $key, $value, $ttl = 0 ) { $GLOBALS['wp_transients'][ $key ] = $value; $GLOBALS['wp_transient_ttl'][ $key ] = $ttl; return true; }
function add_action( $hook, $cb ) { $GLOBALS['wp_actions'][ $hook ][] = $cb; }
function do_action( $hook, ...$args ) { foreach ( $GLOBALS['wp_actions'][ $hook ] ?? [] as $cb ) { $cb( ...$args ); } }
function taxonomy_exists( $t ) { return true; }
function post_type_exists( $t ) { return true; }
function get_post( $id ) { return $GLOBALS['wp_posts'][ (int) $id ] ?? null; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['wp_meta'][ $id ][ $key ] ?? ''; }
function get_post_field( $field, $id ) { return ''; }
function setup_postdata( $p ) { return true; }
function wp_reset_postdata() {}
function get_term( $id, $tax ) {
	if ( isset( $GLOBALS['wp_term_data'][ (int) $id ] ) ) { return $GLOBALS['wp_term_data'][ (int) $id ]; }
	return in_array( (int) $id, $GLOBALS['wp_term_ids'], true ) ? (object) [ 'term_id' => (int) $id ] : null;
}
function get_term_link( $term ) { return 'https://shop.test/product-category/' . $term->term_id . '/'; }
function test_term( int $id, string $name, int $count = 1, int $parent = 0, string $slug = '' ) {
	$GLOBALS['wp_term_data'][ $id ] = (object) [ 'term_id' => $id, 'name' => $name, 'count' => $count, 'parent' => $parent, 'slug' => '' !== $slug ? $slug : 'term-' . $id ];
	$GLOBALS['wp_term_ids'][] = $id;
}
function esc_attr__( $t, $d = '' ) { return esc_attr( $t ); }
function rest_url( $path ) { return 'https://shop.test/wp-json/' . $path; }
function get_terms( $args ) {
	$terms = array_values( $GLOBALS['wp_term_data'] ?? [] );
	if ( ! empty( $args['include'] ) ) {
		$terms = array_values( array_filter( $terms, function ( $t ) use ( $args ) { return in_array( $t->term_id, $args['include'], true ); } ) );
	}
	if ( ! empty( $args['hide_empty'] ) ) {
		$terms = array_values( array_filter( $terms, function ( $t ) { return $t->count > 0; } ) );
	}
	return $terms;
}
function get_term_meta( $id, $key, $single = false ) { return $GLOBALS['wp_term_meta'][ $id ][ $key ] ?? ''; }
function wp_get_attachment_image( $id, $size, $icon = false, $attr = [] ) {
	$a = '';
	foreach ( $attr as $k => $v ) { $a .= ' ' . $k . '="' . esc_attr( $v ) . '"'; }
	return '<img src="https://shop.test/logo-' . (int) $id . '-' . $size . '.png"' . $a . '>';
}
function wp_kses( $html, $allowed ) { return strip_tags( (string) $html, '<' . implode( '><', array_keys( $allowed ) ) . '>' ); }
function is_wp_error( $x ) { return false; }
function has_term( $terms, $tax, $post ) { return (bool) array_intersect( (array) $terms, $GLOBALS['wp_terms'][ $post ] ?? [] ); }
/** شبیه‌ساز get_posts فقط برای کوئری Sale_Deadline: فیلتر و مرتب‌سازی روی متای پایان فروش */
function get_posts( $args ) {
	if ( 'jet-engine' === ( $args['post_type'] ?? '' ) ) {
		return array_values( array_filter( $GLOBALS['wp_posts'], function ( $p ) { return 'jet-engine' === $p->post_type; } ) );
	}
	$GLOBALS['wp_queries'][] = $args;
	$rows = [];
	foreach ( $GLOBALS['wc_products'] as $id => $p ) {
		if ( ! in_array( 'variation' === $p->type ? 'product_variation' : 'product', (array) $args['post_type'], true ) || 'publish' !== $p->status ) { continue; }
		$to = $p->sale_to;
		if ( null === $to || $to <= $args['meta_query'][0]['value'] ) { continue; }
		$rows[ $id ] = $to;
	}
	'ASC' === $args['order'] ? asort( $rows ) : arsort( $rows );
	return array_slice( array_keys( $rows ), 0, $args['posts_per_page'] );
}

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
	$GLOBALS['wp_options']   = [ 'woocommerce_enable_ajax_add_to_cart' => 'yes' ];
	$GLOBALS['wp_enqueued']  = [];
	$GLOBALS['wp_tz']        = 'Asia/Tehran';
	$GLOBALS['wp_transients'] = [];
	$GLOBALS['wp_transient_ttl'] = [];
	$GLOBALS['wp_actions']   = [];
	$GLOBALS['wp_terms']     = [];
	$GLOBALS['wp_queries']   = [];
	$GLOBALS['wp_posts']     = [];
	$GLOBALS['wp_meta']      = [];
	$GLOBALS['wp_term_ids']  = [];
	$GLOBALS['el_rendered']  = [];
	$GLOBALS['wc_on_sale']   = [];
	$GLOBALS['wp_term_data'] = [];
	$GLOBALS['wp_term_meta'] = [];
}
