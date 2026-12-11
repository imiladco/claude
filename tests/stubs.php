<?php
// phpcs:ignoreFile

class WP_Error {
	private $code; private $message; private $data;
	public function __construct( $code = '', $message = '', $data = null ) { $this->code = $code; $this->message = $message; $this->data = $data; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
	public function get_error_data() { return $this->data; }
}
class WP_User {
	public $ID = 0; public $user_login = ''; public $user_email = ''; public $display_name = ''; public $first_name = ''; public $last_name = ''; public $user_pass = ''; public $role = '';
	public function __construct( $id = 0, array $props = [] ) { $this->ID = (int) $id; foreach ( $props as $k => $v ) { $this->$k = $v; } }
}
class WP_REST_Request {
	private $p; public function __construct( array $p = [] ) { $this->p = $p; }
	public function get_param( $k ) { return $this->p[ $k ] ?? null; }
}
class WP_REST_Response {
	public $data; public $headers = [];
	public function __construct( $d ) { $this->data = $d; }
	public function header( $k, $v ) { $this->headers[ $k ] = $v; }
	public function get_data() { return $this->data; }
}

function reset_state(): void {
	$GLOBALS['opts'] = [];
	$GLOBALS['tr'] = [];
	$GLOBALS['filters'] = [];
	$GLOBALS['actions_fired'] = [];
	$GLOBALS['http'] = [];
	$GLOBALS['http_replies'] = [];
	$GLOBALS['users'] = [];
	$GLOBALS['umeta'] = [];
	$GLOBALS['current_user'] = 0;
	$GLOBALS['auth_cookie'] = null;
	$GLOBALS['routes'] = [];
	$_SERVER['REMOTE_ADDR'] = '5.6.7.8';
	\Darvazeh\Sms\Registry::reset();
	\Darvazeh\Auth\Settings::flush();
	\Darvazeh\Auth\Policy::flush();
	\Darvazeh\Support\Ip::reset();
}

function __( $t, $d = '' ) { return $t; }
function esc_html__( $t, $d = '' ) { return $t; }
function apply_filters( $hook, $value, ...$args ) { foreach ( $GLOBALS['filters'][ $hook ] ?? [] as $cb ) { $value = $cb( $value, ...$args ); } return $value; }
function add_filter( $hook, $cb ) { $GLOBALS['filters'][ $hook ][] = $cb; }
function add_action( $hook, $cb ) { $GLOBALS['filters'][ 'action:' . $hook ][] = $cb; }
function do_action( $hook, ...$args ) { $GLOBALS['actions_fired'][] = $hook; foreach ( $GLOBALS['filters'][ 'action:' . $hook ] ?? [] as $cb ) { $cb( ...$args ); } }
function get_option( $k, $d = false ) { return $GLOBALS['opts'][ $k ] ?? $d; }
function get_site_option( $k, $d = false ) { return $GLOBALS['opts'][ 'site:' . $k ] ?? $d; }
function remove_action( $hook, $cb ) { return true; }
function wp_cache_delete( $k, $g = '' ) { return true; }
function user_can( $u, $cap ) { return ! empty( $u->caps[ $cap ] ); }
function is_multisite() { return false; }
function remove_filter( $hook, $cb ) { return true; }
function update_option( $k, $v, $autoload = null ) { $GLOBALS['opts'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['opts'][ $k ] ); return true; }
function get_transient( $k ) { return $GLOBALS['tr'][ $k ] ?? false; }
function set_transient( $k, $v, $ttl = 0 ) { $GLOBALS['tr'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['tr'][ $k ] ); return true; }
function wp_salt( $s = 'auth' ) { return 'salt-' . $s; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); }
function add_query_arg( array $args, $url ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args ); }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function wp_remote_request( $url, $args ) {
	$GLOBALS['http'][] = [ 'url' => $url, 'args' => $args ];
	$reply = array_shift( $GLOBALS['http_replies'] );
	return $reply ?? [ 'response' => [ 'code' => 200 ], 'body' => '' ];
}
function http_reply( $body, int $code = 200 ) { $GLOBALS['http_replies'][] = [ 'response' => [ 'code' => $code ], 'body' => is_string( $body ) ? $body : json_encode( $body ) ]; }
function wp_remote_retrieve_response_code( $r ) { return $r['response']['code'] ?? 0; }
function wp_remote_retrieve_body( $r ) { return $r['body'] ?? ''; }
function wp_timezone() { return new DateTimeZone( 'Asia/Tehran' ); }
function home_url( $p = '' ) { return 'https://shop.test' . $p; }
function rest_url( $p = '' ) { return 'https://shop.test/wp-json/' . $p; }
function get_bloginfo( $w ) { return 'name' === $w ? 'فروشگاه &amp; تست' : ''; }
function wp_specialchars_decode( $t, $q = 0 ) { return htmlspecialchars_decode( $t, ENT_QUOTES ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function absint( $v ) { return abs( (int) $v ); }
function wp_unslash( $v ) { return $v; }
function esc_url_raw( $u ) { return (string) $u; }
function get_role( $r ) {
	$caps = [ 'customer' => [ 'read' => true ], 'subscriber' => [ 'read' => true ], 'editor' => [ 'edit_others_posts' => true ], 'administrator' => [ 'manage_options' => true ] ];
	return isset( $caps[ $r ] ) ? (object) [ 'capabilities' => $caps[ $r ] ] : null;
}
function is_ssl() { return true; }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function wp_generate_password( $len = 12, $special = true ) { return substr( bin2hex( random_bytes( 32 ) ), 0, $len ); }

/* ---- کاربران ---- */
function add_test_user( int $id, array $props = [], array $meta = [] ): WP_User {
	$u = new WP_User( $id, array_merge( [ 'user_login' => 'u' . $id, 'user_pass' => 'secret-pass' ], $props ) );
	$GLOBALS['users'][ $id ] = $u;
	foreach ( $meta as $k => $v ) { $GLOBALS['umeta'][ $id ][ $k ] = $v; }
	return $u;
}
function get_user_by( $f, $v ) { return 'id' === $f && isset( $GLOBALS['users'][ (int) $v ] ) ? $GLOBALS['users'][ (int) $v ] : false; }
function get_user_meta( $id, $k, $single = false ) { return $GLOBALS['umeta'][ (int) $id ][ $k ] ?? ''; }
function update_user_meta( $id, $k, $v ) { $GLOBALS['umeta'][ (int) $id ][ $k ] = $v; return true; }
/** شبیه‌ساز get_users برای meta_key/meta_value و meta_query OR با IN */
function get_users( $args ) {
	$GLOBALS['user_queries'][] = $args;
	$ids = [];
	foreach ( $GLOBALS['umeta'] as $id => $meta ) {
		if ( isset( $args['meta_key'] ) ) {
			if ( ( $meta[ $args['meta_key'] ] ?? null ) === $args['meta_value'] ) { $ids[] = $id; }
			continue;
		}
		foreach ( $args['meta_query'] as $k => $c ) {
			if ( 'relation' === $k ) { continue; }
			if ( isset( $meta[ $c['key'] ] ) && in_array( $meta[ $c['key'] ], $c['value'], true ) ) { $ids[] = $id; break; }
		}
	}
	sort( $ids );
	return array_slice( $ids, 0, $args['number'] ?? 10 );
}
function username_exists( $l ) { foreach ( $GLOBALS['users'] as $u ) { if ( $u->user_login === $l ) { return $u->ID; } } return false; }
function email_exists( $e ) { foreach ( $GLOBALS['users'] as $u ) { if ( '' !== $e && $u->user_email === $e ) { return $u->ID; } } return false; }
function wp_insert_user( $d ) {
	if ( username_exists( $d['user_login'] ) ) { return new WP_Error( 'existing_user_login', 'exists' ); }
	$id = $GLOBALS['users'] ? max( array_keys( $GLOBALS['users'] ) ) + 1 : 1;
	$GLOBALS['users'][ $id ] = new WP_User( $id, $d );
	return $id;
}
function wp_authenticate( $login, $pass ) {
	foreach ( $GLOBALS['users'] as $u ) { if ( $u->user_login === $login ) { return $u->user_pass === $pass ? $u : new WP_Error( 'incorrect_password', 'bad' ); } }
	return new WP_Error( 'invalid_username', 'bad' );
}
function wp_set_password( $p, $id ) { $GLOBALS['users'][ $id ]->user_pass = $p; }
function wp_clear_auth_cookie() { $GLOBALS['auth_cookie'] = null; }
function wp_set_current_user( $id ) { $GLOBALS['current_user'] = (int) $id; }
function wp_set_auth_cookie( $id, $remember = false, $secure = '' ) { $GLOBALS['auth_cookie'] = [ 'id' => $id, 'remember' => $remember ]; }
function is_user_logged_in() { return $GLOBALS['current_user'] > 0; }
function get_current_user_id() { return $GLOBALS['current_user']; }

/* ---- REST ---- */
function register_rest_route( $ns, $route, $args ) { $GLOBALS['routes'][ $ns . $route ] = $args; }
function rest_ensure_response( $d ) { return $d instanceof WP_REST_Response ? $d : new WP_REST_Response( $d ); }

/** گرفتن کد ارسال‌شده بدون سامانه */
function capture_sms(): void {
	$GLOBALS['sms'] = [];
	add_filter( 'darvazeh_sms_pre_send', function ( $r, $event, $phone, $vars ) {
		$GLOBALS['sms'][] = compact( 'event', 'phone', 'vars' );
		return \Darvazeh\Sms\Result::ok( 'captured' );
	} );
}
function last_code(): string { $l = end( $GLOBALS['sms'] ); return (string) ( $l['vars']['code'] ?? '' ); }
function wp_date( $f, $ts = null ) { return date( $f, $ts ?? time() ); }
