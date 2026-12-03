<?php
// phpcs:ignoreFile
/** دیدگاه‌ها، کاربر فعلی و REST — به اندازهٔ ویجت‌های نظرات */

class WP_Comment {
	public $comment_ID;
	public $comment_post_ID;
	public $comment_author       = 'کاربر';
	public $comment_author_email = '';
	public $comment_date_gmt     = '2026-11-01 10:00:00';
	public $comment_content      = '';
	public $comment_approved     = '1';
	public $comment_parent       = 0;
	public $comment_type         = 'review';
	public $user_id              = 0;

	public function __construct( int $id, int $post, array $props = [] ) {
		$this->comment_ID      = (string) $id;
		$this->comment_post_ID = (string) $post;
		foreach ( $props as $k => $v ) {
			if ( 'meta' === $k ) {
				foreach ( $v as $mk => $mv ) { $GLOBALS['wp_comment_meta'][ $id ][ $mk ] = $mv; }
				continue;
			}
			$this->$k = $v;
		}
		$GLOBALS['wp_comments'][ $id ] = $this;
	}
}

class WP_User {
	public $ID = 0; public $user_email = ''; public $display_name = ''; public $caps = [];
	public function __construct( int $id = 0, array $props = [] ) { $this->ID = $id; foreach ( $props as $k => $v ) { $this->$k = $v; } }
	public function exists() { return $this->ID > 0; }
}

class WP_REST_Request {
	private $params;
	public function __construct( array $params = [] ) { $this->params = $params; }
	public function get_param( $k ) { return $this->params[ $k ] ?? null; }
}

class WP_REST_Response {
	public $data; public $headers = [];
	public function __construct( $data ) { $this->data = $data; }
	public function header( $k, $v ) { $this->headers[ $k ] = $v; }
	public function get_data() { return $this->data; }
}

function rest_ensure_response( $data ) { return $data instanceof WP_REST_Response ? $data : new WP_REST_Response( $data ); }
function register_rest_route( $ns, $route, $args ) { $GLOBALS['wp_rest_routes'][ $ns . $route ] = $args; }

function get_comment( $id ) { return $GLOBALS['wp_comments'][ (int) $id ] ?? null; }
function get_comment_meta( $id, $key, $single = false ) { return $GLOBALS['wp_comment_meta'][ (int) $id ][ $key ] ?? ( $single ? '' : [] ); }
function update_comment_meta( $id, $key, $value ) { $GLOBALS['wp_comment_meta'][ (int) $id ][ $key ] = $value; return true; }
function add_comment_meta( $id, $key, $value, $unique = false ) { if ( $unique && isset( $GLOBALS['wp_comment_meta'][ (int) $id ][ $key ] ) ) { return false; } $GLOBALS['wp_comment_meta'][ (int) $id ][ $key ] = $value; return true; }
function get_comment_author( $c ) { $c = is_object( $c ) ? $c : get_comment( $c ); return $c ? (string) $c->comment_author : ''; }

/** شبیه‌ساز get_comments: post_id، status، parent، parent__not_in، type، count، fields، مرتب‌سازی تاریخ/امتیاز/لایک، number/offset */
function get_comments( $args ) {
	$GLOBALS['wp_comment_queries'][] = $args;
	$list = array_values( array_filter( $GLOBALS['wp_comments'], function ( $c ) use ( $args ) {
		if ( isset( $args['post_id'] ) && (int) $c->comment_post_ID !== (int) $args['post_id'] ) { return false; }
		if ( 'approve' === ( $args['status'] ?? '' ) && '1' !== (string) $c->comment_approved ) { return false; }
		if ( isset( $args['parent'] ) && (int) $c->comment_parent !== (int) $args['parent'] ) { return false; }
		if ( isset( $args['parent__not_in'] ) && in_array( (int) $c->comment_parent, $args['parent__not_in'], true ) ) { return false; }
		if ( isset( $args['type'] ) && $c->comment_type !== $args['type'] ) { return false; }
		if ( isset( $args['type__in'] ) && ! in_array( '' === (string) $c->comment_type ? 'comment' : $c->comment_type, (array) $args['type__in'], true ) ) { return false; }
		if ( isset( $args['meta_key'] ) && '' === get_comment_meta( (int) $c->comment_ID, $args['meta_key'], true ) ) { return false; }
		return true;
	} ) );
	if ( ! empty( $args['count'] ) ) { return count( $list ); }
	$orderby = $args['orderby'] ?? 'comment_date_gmt';
	$keys    = is_array( $orderby ) ? $orderby : [ $orderby => $args['order'] ?? 'DESC' ];
	usort( $list, function ( $a, $b ) use ( $keys ) {
		foreach ( $keys as $key => $dir ) {
			if ( 'meta_value_num' === $key ) { $va = (float) get_comment_meta( (int) $a->comment_ID, 'rating', true ); $vb = (float) get_comment_meta( (int) $b->comment_ID, 'rating', true ); }
			elseif ( 'likes' === $key ) { $va = (int) get_comment_meta( (int) $a->comment_ID, 'tk_likes', true ); $vb = (int) get_comment_meta( (int) $b->comment_ID, 'tk_likes', true ); }
			else { $va = $a->comment_date_gmt . sprintf( '%08d', $a->comment_ID ); $vb = $b->comment_date_gmt . sprintf( '%08d', $b->comment_ID ); }
			$cmp = $va <=> $vb;
			if ( 0 !== $cmp ) { return 'ASC' === strtoupper( $dir ) ? $cmp : -$cmp; }
		}
		return 0;
	} );
	if ( ! empty( $args['number'] ) ) { $list = array_slice( $list, (int) ( $args['offset'] ?? 0 ), (int) $args['number'] ); }
	if ( 'ids' === ( $args['fields'] ?? '' ) ) { return array_map( function ( $c ) { return (int) $c->comment_ID; }, $list ); }
	return $list;
}

function comments_open( $post ) { $p = is_object( $post ) ? $post : get_post( $post ); return $p && 'closed' !== ( $p->comment_status ?? 'open' ); }
function is_user_logged_in() { return ( $GLOBALS['wp_current_user']->ID ?? 0 ) > 0; }
function wp_get_current_user() { return $GLOBALS['wp_current_user'] ?? new WP_User(); }
function get_current_user_id() { return (int) ( $GLOBALS['wp_current_user']->ID ?? 0 ); }
function user_can( $user, $cap ) { $u = $GLOBALS['wp_users_caps'][ is_object( $user ) ? $user->ID : (int) $user ] ?? []; return in_array( $cap, $u, true ); }
function wc_customer_bought_product( $email, $user, $product ) { return in_array( (int) $product, $GLOBALS['wc_bought'][ (int) $user ] ?? [], true ); }
function make_clickable( $t ) { return preg_replace( '#(?<!["\'>])(https?://[^\s<]+)#', '<a href="$1" rel="nofollow">$1</a>', (string) $t ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function wp_salt( $scheme = 'auth' ) { return 'salt-' . $scheme; }
function wp_create_nonce( $a ) { return 'nonce-' . $a; }
function site_url( $path = '' ) { return 'https://shop.test' . $path; }
function wp_login_url( $redirect = '' ) { return 'https://shop.test/wp-login.php?redirect_to=' . rawurlencode( $redirect ); }
function get_site_icon_url( $size = 512 ) { return $GLOBALS['wp_site_icon'] ?? ''; }
function get_the_post_thumbnail( $post, $size = 'thumbnail', $attr = [] ) { $p = is_object( $post ) ? $post : get_post( $post ); return $p && ! empty( $p->thumb ) ? '<img class="' . esc_attr( $attr['class'] ?? '' ) . '" src="https://shop.test/thumb-' . $p->ID . '.png" alt="">' : ''; }
function mysql2date( $format, $date, $translate = true ) { return date_create( $date )->format( $format ); }
function _n( $single, $plural, $n ) { return 1 === (int) $n ? $single : $plural; }

/** همان مسیر وردپرس به‌صورت خلاصه: ورود لازم، متن خالی، تأیید مدیر */
function wp_handle_comment_submission( $data ) {
	if ( '' === trim( (string) $data['comment'] ) ) { return new WP_Error( 'require_valid_comment', '<strong>خطا</strong>: لطفاً متن دیدگاه را بنویسید.' ); }
	$user = wp_get_current_user();
	$reg  = apply_filters( 'pre_option_comment_registration', false );
	if ( ! $user->ID && ( false !== $reg ? $reg : get_option( 'comment_registration' ) ) ) { return new WP_Error( 'not_logged_in', 'Sorry, you must be logged in to comment.' ); }
	// ووکامرس: pre_comment_on_post ← validate_product_review_verified_owners
	$verify = null;
	foreach ( $GLOBALS['wp_filters']['pre_option_woocommerce_review_rating_verification_required'] ?? [] as $cb ) { $verify = call_user_func( $cb ); }
	if ( 'yes' === ( $verify ?? get_option( 'woocommerce_review_rating_verification_required' ) ) && 'product' === ( get_post( (int) $data['comment_post_ID'] )->post_type ?? '' ) && empty( $GLOBALS['wc_bought'] ) ) { return new WP_Error( 'wc_verified', 'فقط مشتریانی که این محصول را خریداری کرده‌اند و وارد سیستم شده‌اند می‌توانند برای این محصول دیدگاه ارسال کنند.' ); }
	// ووکامرس check_comment_rating: rating فرستاده شده ولی خالی، روی محصول
	if ( isset( $_POST['comment_post_ID'], $_POST['rating'] ) && 'product' === get_post_type( (int) $_POST['comment_post_ID'] ) && empty( $_POST['rating'] ) && 'no' !== get_option( 'woocommerce_review_rating_required', 'yes' ) ) { return new WP_Error( 'wc_rating', 'لطفا به این محصول امتیاز دهید.' ); }
	if ( ! $user->ID && get_option( 'require_name_email' ) && ( '' === $data['author'] || '' === $data['email'] ) ) { return new WP_Error( 'require_name_email', 'نام و ایمیل لازم است.' ); }
	$id = max( array_merge( [ 900 ], array_keys( $GLOBALS['wp_comments'] ) ) ) + 1;
	$c  = new WP_Comment( $id, (int) $data['comment_post_ID'], [
		'comment_parent'   => (int) $data['comment_parent'],
		'comment_content'  => $data['comment'],
		'comment_author'   => $user->ID ? $user->display_name : $data['author'],
		'comment_approved' => get_option( 'comment_moderation' ) ? '0' : '1',
		'user_id'          => $user->ID,
		// ووکامرس (update_comment_type): فقط وقتی comment_post_ID فرم، محصول است
		'comment_type'     => isset( $_POST['comment_post_ID'] ) && 'product' === get_post_type( (int) $_POST['comment_post_ID'] ) ? 'review' : 'comment',
	] );
	if ( ! empty( $_POST['rating'] ) ) { $GLOBALS['wp_comment_meta'][ $id ]['rating'] = (string) $_POST['rating']; }
	return $c;
}
function selected( $a, $b = true, $echo = true ) { $r = (string) $a === (string) $b ? ' selected=\'selected\'' : ''; if ( $echo ) { echo $r; } return $r; }
function remove_filter( $hook, $cb ) { $GLOBALS['wp_filters'][ $hook ] = array_values( array_filter( $GLOBALS['wp_filters'][ $hook ] ?? [], function ( $x ) use ( $cb ) { return $x !== $cb; } ) ); return true; }
function __return_zero() { return 0; }
function untrailingslashit( $s ) { return rtrim( (string) $s, '/\\' ); }

/* ---------- محصول پیشنهادی ---------- */
function add_shortcode( $tag, $cb ) { $GLOBALS['wp_shortcodes'][ $tag ] = $cb; }
function shortcode_atts( $pairs, $atts, $tag = '' ) { $out = []; foreach ( $pairs as $k => $v ) { $out[ $k ] = array_key_exists( $k, (array) $atts ) ? $atts[ $k ] : $v; } return $out; }
function doing_filter( $hook = null ) { return in_array( $hook, $GLOBALS['wp_doing_filters'] ?? [], true ); }
function wp_enqueue_style( $handle ) { $GLOBALS['wp_enqueued_styles'][] = $handle; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['wp_meta'][ (int) $id ][ $key ] = $value; return true; }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['wp_meta'][ (int) $id ][ $key ] ); return true; }
function delete_transient( $key ) { unset( $GLOBALS['wp_transients'][ $key ] ); return true; }
function wp_next_scheduled( $hook, $args = [] ) { return $GLOBALS['wp_cron'][ $hook . wp_json_encode( $args ) ] ?? false; }
function wp_schedule_single_event( $ts, $hook, $args = [] ) { $GLOBALS['wp_cron'][ $hook . wp_json_encode( $args ) ] = $ts; return true; }
function wp_is_post_revision( $id ) { return false; }
function wp_is_post_autosave( $id ) { return false; }

/** فقط کوئری فهرست عنوان محصولات */
class TK_Test_WPDB {
	public $posts = 'wp_posts';
	public $postmeta = 'wp_postmeta';
	public $prefix = 'wp_';
	public $term_relationships = 'wp_term_relationships';
	public $term_taxonomy = 'wp_term_taxonomy';
	public $queries = 0;
	public function get_results( $sql ) {
		$this->queries++;
		if ( false !== strpos( $sql, 'term_relationships' ) ) {
			preg_match( '/IN \(([0-9,]+)\)/', $sql, $m );
			$ids = array_map( 'intval', explode( ',', $m[1] ?? '' ) );
			return array_values( array_filter( $GLOBALS['wp_term_rel'] ?? [], function ( $r ) use ( $ids ) { return in_array( (int) $r->object_id, $ids, true ); } ) );
		}
		$rows = [];
		foreach ( $GLOBALS['wp_posts'] as $p ) {
			if ( 'product' === $p->post_type && 'publish' === $p->post_status && '' === $p->post_password ) {
				$rows[] = (object) [ 'ID' => $p->ID, 'post_title' => $p->post_title ];
			}
		}
		return $rows;
	}
	/** فقط MIN/MAX قیمت برای فیلتر قیمت (wc_prices[id] = [min, max]) */
	public function get_row( $sql ) {
		preg_match( '/IN \(([0-9,]+)\)/', $sql, $m );
		$ids = array_map( 'intval', explode( ',', $m[1] ?? '' ) );
		$lo  = null; $hi = null;
		foreach ( $ids as $id ) {
			if ( isset( $GLOBALS['wc_prices'][ $id ] ) ) {
				$p0 = $GLOBALS['wc_prices'][ $id ][0];
				if ( $p0 > 0 || false === strpos( $sql, 'min_price > 0' ) ) {
					$lo = null === $lo ? $p0 : min( $lo, $p0 );
				}
				$hi = null === $hi ? $GLOBALS['wc_prices'][ $id ][1] : max( $hi, $GLOBALS['wc_prices'][ $id ][1] );
			}
		}
		return (object) [ 'lo' => $lo, 'hi' => $hi ];
	}
	public function esc_like( $t ) { return addcslashes( $t, '_%\\' ); }
	public function prepare( $q, ...$a ) {
		if ( isset( $a[0] ) && is_array( $a[0] ) ) { $a = $a[0]; }
		$i = 0;
		return preg_replace_callback( '/%[sdf]/', function ( $m ) use ( &$i, $a ) { $v = $a[ $i++ ] ?? ''; return '%d' === $m[0] ? (string) (int) $v : ( '%f' === $m[0] ? sprintf( '%F', (float) $v ) : "'" . addslashes( (string) $v ) . "'" ); }, $q );
	}
}
function current_user_can( $cap, ...$a ) { return in_array( $cap, $GLOBALS['wp_current_caps'] ?? [], true ); }

/* ---------- جستجوی محصول ---------- */
function is_shop() { return ! empty( $GLOBALS['wp_is']['shop'] ); }
function is_product_taxonomy() { return ! empty( $GLOBALS['wp_is']['product_taxonomy'] ); }
function is_admin() { return ! empty( $GLOBALS['wp_is']['admin'] ); }
function get_page_uri( $id ) { $p = get_post( $id ); return $p ? (string) ( $p->post_name ?? '' ) : ''; }

function is_taxonomy_hierarchical( $tax ) { return in_array( $tax, [ 'product_cat', 'category' ], true ); }
function wp_list_pluck( $list, $field ) { return array_map( function ( $x ) use ( $field ) { return is_object( $x ) ? $x->$field : $x[ $field ]; }, (array) $list ); }
function get_term_by( $f, $v, $tax ) { foreach ( $GLOBALS['wp_term_data'] ?? [] as $t ) { if ( ( $t->$f ?? null ) == $v && ( ! isset( $t->taxonomy ) || $t->taxonomy === $tax ) ) { return $t; } } return false; }
function sanitize_title( $t ) { return strtolower( (string) $t ); }
function wp_verify_nonce( $n, $a = -1 ) { return 'nonce-' . $a === $n ? 1 : false; }
