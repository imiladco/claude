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
	public $found_posts = 0;
	public $posts = [];
	public $args;
	public function __construct( $args ) {
		$this->args = $args;
		$GLOBALS['wp_queries'][] = $args;
		if ( null !== ( $GLOBALS['wp_query_posts'] ?? null ) ) {
			$this->posts = array_slice( $GLOBALS['wp_query_posts'], 0, max( 0, (int) $args['posts_per_page'] ) );
			return;
		}
		$no_stock = false !== strpos( wp_json_encode( $args['tax_query'] ?? [] ), '"terms":["outofstock"],"operator":"NOT IN"' );
		foreach ( $GLOBALS['wc_products'] as $id => $p ) {
			if ( $no_stock && ! $p->in_stock ) {
				continue;
			}
			if ( 'variation' !== $p->type ) {
				$this->posts[] = $GLOBALS['wp_posts'][ $id ] ?? new WP_Post( $id, 'product' );
			}
		}
		$this->posts = array_slice( $this->posts, 0, $args['posts_per_page'] );
		if ( 'ids' === ( $args['fields'] ?? '' ) ) {
			$this->posts = array_map( function ( $p ) { return $p->ID; }, $this->posts );
		}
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
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ?: JSON_UNESCAPED_UNICODE ); }
function get_the_ID() { return $GLOBALS['wp_the_id']; }
function get_queried_object() { return $GLOBALS['wp_queried']; }
function esc_url( $url, $protocols = null ) { return preg_match( '#^(https?:)?//|^/|^\?|^\#|^(tel|mailto|sms|geo):#', (string) $url ) ? esc_attr( $url ) : ''; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_html_class( $class ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $class ); }
function wc_get_page_permalink( $p ) { return 'https://shop.test/shop/'; }
function get_option( $name, $default = false ) { return $GLOBALS['wp_options'][ $name ] ?? $default; }
function wp_script_is( $handle, $list = 'enqueued' ) { return 'registered' === $list ? true : in_array( $handle, $GLOBALS['wp_enqueued'], true ); }
function wp_enqueue_script( $handle ) { $GLOBALS['wp_enqueued'][] = $handle; }
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
if ( ! defined( 'WEEK_IN_SECONDS' ) ) { define( 'WEEK_IN_SECONDS', 604800 ); }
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
function get_term( $id, $tax = '' ) {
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
	// فیلتر محصولات: طبقه‌بندی (اگر ترم دارد)، والد، حذف
	if ( isset( $args['taxonomy'] ) ) {
		$terms = array_values( array_filter( $terms, function ( $t ) use ( $args ) { return ! isset( $t->taxonomy ) || $t->taxonomy === $args['taxonomy']; } ) );
	}
	if ( isset( $args['parent'] ) ) {
		$terms = array_values( array_filter( $terms, function ( $t ) use ( $args ) { return (int) $t->parent === (int) $args['parent']; } ) );
	}
	if ( ! empty( $args['exclude'] ) ) {
		$terms = array_values( array_filter( $terms, function ( $t ) use ( $args ) { return ! in_array( $t->term_id, $args['exclude'], true ); } ) );
	}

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
function is_wp_error( $x ) { return $x instanceof WP_Error; }
class WP_Error {
	public $code; public $message; public $data;
	public function __construct( $code = '', $message = '', $data = '' ) { $this->code = $code; $this->message = $message; $this->data = $data; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
	public function get_error_data() { return $this->data; }
}
function has_term( $terms, $tax, $post ) { return (bool) array_intersect( (array) $terms, $GLOBALS['wp_terms'][ $post ] ?? [] ); }
/** شبیه‌ساز get_posts فقط برای کوئری Sale_Deadline: فیلتر و مرتب‌سازی روی متای پایان فروش */
function get_posts( $args ) {
	// محصول پیشنهادی: محصولات موجود (به جای طبقه‌بندی product_visibility) و دسته
	if ( isset( $args['tax_query'] ) && 'product' === ( $args['post_type'] ?? '' ) ) {
		$GLOBALS['wp_queries'][] = $args;
		$cats = [];
		foreach ( $args['tax_query'] as $q ) {
			if ( is_array( $q ) && 'product_cat' === ( $q['taxonomy'] ?? '' ) ) { $cats = $q['terms']; }
		}
		$ids = [];
		foreach ( $GLOBALS['wc_products'] as $id => $p ) {
			if ( 'variation' === $p->type || 'publish' !== $p->status || ! $p->in_stock ) { continue; }
			if ( $cats && ! array_intersect( $cats, $GLOBALS['wp_post_terms'][ $id ]['product_cat'] ?? [] ) ) { continue; }
			$ids[] = $id;
		}
		rsort( $ids );
		return array_slice( $ids, 0, $args['posts_per_page'] );
	}
	if ( 'post' === ( $args['post_type'] ?? '' ) ) {
		return array_values( array_filter( $GLOBALS['wp_posts'], function ( $p ) { return 'post' === $p->post_type; } ) );
	}
	if ( 'elementor_library' === ( $args['post_type'] ?? '' ) ) {
		return array_values( array_filter( $GLOBALS['wp_posts'], function ( $p ) { return 'elementor_library' === $p->post_type && 'publish' === ( $p->post_status ?? 'publish' ); } ) );
	}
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


/* ---- بردکرامپ ---- */
foreach ( [ 'is_front_page', 'is_home', 'is_singular', 'is_category', 'is_tag', 'is_tax', 'is_post_type_archive', 'is_search', 'is_404', 'is_author', 'is_date', 'is_day' ] as $fn ) {
	eval( 'function ' . $fn . '() { return ! empty( $GLOBALS["wp_is"]["' . $fn . '"] ); }' );
}
function get_post_status( $id ) { $p = get_post( $id ); return $p ? ( $p->post_status ?? "publish" ) : false; }
function get_post_type( $id ) { $p = get_post( $id ); return $p ? $p->post_type : false; }
function wp_get_post_terms( $id, $tax, $args = [] ) { return $GLOBALS['wp_post_terms'][ $id ][ $tax ] ?? []; }
function get_queried_object_id() { $o = $GLOBALS['wp_queried']; return $o ? (int) ( $o->ID ?? 0 ) : 0; }
function get_post_types( $args = [], $output = 'names' ) { return [ 'post' => (object) [ 'labels' => (object) [ 'name' => 'Posts' ] ], 'projects' => (object) [ 'labels' => (object) [ 'name' => 'پروژه‌ها' ] ] ]; }
function get_the_author_meta( $field, $id ) { return $GLOBALS['wp_users'][ $id ][ $field ] ?? ''; }
function get_author_posts_url( $id ) { return 'https://shop.test/author/' . $id . '/'; }
function get_avatar_data( $id, $args = [] ) { return [ 'url' => $GLOBALS['wp_avatar_urls'][ $id ] ?? 'https://secure.gravatar.com/avatar/h' . $id . '?s=' . ( $args['size'] ?? 96 ) . '&d=' . ( $args['default'] ?? 'mm' ) ]; }
function wp_safe_remote_head( $url, $args = [] ) { $GLOBALS['wp_http'][] = $url; return $GLOBALS['wp_http_reply'] ?? [ 'response' => [ 'code' => 404 ] ]; }
function wp_remote_retrieve_response_code( $r ) { return $r['response']['code'] ?? 0; }
function wp_parse_url( $url, $c = -1 ) { return parse_url( $url, $c ); }
function get_avatar_url( $id, $args = [] ) { if ( is_object( $id ) ) { $id = 'c' . $id->comment_ID; } return 'https://gravatar.test/' . $id . '?s=' . ( $args['size'] ?? 96 ) . ( isset( $args['default'] ) ? '&d=' . rawurlencode( $args['default'] ) : '' ); }
function wp_get_attachment_image_url( $id, $size ) { return 'https://shop.test/img-' . $id . '-' . $size . '.png'; }
function get_comments_link( $post ) { return get_permalink( $post ) . '#comments'; }
function strip_shortcodes( $c ) { return preg_replace( '/\[[^\]]+\]/', '', $c ); }
function wp_date( $format, $ts ) { return ( new DateTime( '@' . $ts ) )->setTimezone( wp_timezone() )->format( $format ); }
function add_query_arg( $key, $value = null, $url = null ) { if ( is_array( $key ) ) { $u = (string) $value; foreach ( $key as $k => $v ) { $u = add_query_arg( $k, $v, $u ); } return $u; } $u = remove_query_arg( [ $key ], $url ); return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . rawurlencode( $key ) . '=' . rawurlencode( (string) $value ); }
function remove_query_arg( $keys, $url ) { $p = explode( '?', $url, 2 ); if ( 2 > count( $p ) ) { return $url; } parse_str( $p[1], $q ); foreach ( (array) $keys as $k ) { unset( $q[ $k ] ); } return $p[0] . ( $q ? '?' . http_build_query( $q ) : '' ); }
function is_taxonomy_viewable( $tax ) { return 'private_tax' !== $tax; }
function set_url_scheme( $url ) { return $url; }
function wp_doing_ajax() { return false; }
function wp_rand() { return 4242; }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function has_excerpt( $p ) { return '' !== (string) ( $p->post_excerpt ?? '' ); }
function wpautop( $t ) { $t = trim( (string) $t ); if ( '' === $t ) { return ''; } $parts = preg_split( '/\n\s*\n/', $t ); return implode( "\n", array_map( function ( $p ) { return preg_match( '#^\s*<(h[1-6]|table|ul|ol|figure|blockquote|div|pre|hr)#i', $p ) ? $p : '<p>' . $p . '</p>'; }, $parts ) ); }
function wptexturize( $t ) { return $t; }
function shortcode_unautop( $t ) { return $t; }
function do_shortcode( $t ) {
	$t = str_replace( '[year]', '2026', (string) $t );
	foreach ( $GLOBALS['wp_shortcodes'] ?? [] as $tag => $cb ) {
		$t = preg_replace_callback( '/\[' . preg_quote( $tag, '/' ) . '([^\]]*)\]/', function ( $m ) use ( $cb ) {
			preg_match_all( '/(\w+)="([^"]*)"/', $m[1], $a, PREG_SET_ORDER );
			$atts = [];
			foreach ( $a as $x ) { $atts[ $x[1] ] = $x[2]; }
			return $cb( $atts );
		}, $t );
	}
	return $t;
}
function has_blocks( $t ) { return false !== strpos( (string) $t, '<!-- wp:' ); }
function do_blocks( $t ) { return preg_replace( '#<!-- /?wp:[^>]*-->\n?#', '', (string) $t ); }
function wp_filter_content_tags( $t ) { return $t; }
function wp_trim_words( $text, $num = 55, $more = '…' ) { $w = preg_split( '/\s+/u', trim( (string) $text ), -1, PREG_SPLIT_NO_EMPTY ); return count( $w ) > $num ? implode( ' ', array_slice( $w, 0, $num ) ) . $more : implode( ' ', $w ); }
function get_post_thumbnail_id( $p ) { return (int) ( $GLOBALS['wp_meta'][ is_object( $p ) ? $p->ID : $p ]['_thumbnail_id'] ?? 0 ); }
function get_attached_file( $id ) { return $GLOBALS['wp_files'][ $id ] ?? ''; }
function in_the_loop() { return false; }
function user_trailingslashit( $p ) { return rtrim( $p, '/' ) . '/'; }
function wp_get_document_title() { return 'عنوان صفحه'; }
function get_query_var( $var ) { return $GLOBALS['wp_query_vars'][ $var ] ?? ''; }
function get_pagenum_link( $n, $escape = true ) { $base = $GLOBALS['wp_pagenum_base'] ?? 'https://shop.test/'; $q = $_GET ? '?' . http_build_query( $_GET ) : ''; return 1 === (int) $n && isset( $GLOBALS['wp_pagenum_base'] ) ? $base . $q : 'https://shop.test/page/' . $n . '/'; }
function home_url( $path = '' ) { return 'https://shop.test' . $path; }
function get_bloginfo( $what ) { return 'name' === $what ? 'تکتو' : ''; }
function get_the_title( $post ) { $p = is_object( $post ) ? $post : get_post( $post ); return $p ? (string) $p->post_title : ''; }
function get_permalink( $post ) { $p = is_object( $post ) ? $post : get_post( $post ); return $p ? 'https://shop.test/?p=' . $p->ID : ''; }
function get_post_ancestors( $post ) { $p = is_object( $post ) ? $post : get_post( $post ); $out = []; while ( $p && ! empty( $p->post_parent ) ) { $out[] = (int) $p->post_parent; $p = get_post( $p->post_parent ); } return $out; }
function get_post_type_object( $type ) { return $GLOBALS['wp_post_types'][ $type ] ?? null; }
function get_post_type_archive_link( $type ) { return 'https://shop.test/' . $type . '/'; }
function get_the_terms( $post, $tax ) { $ids = $GLOBALS['wp_post_terms'][ is_object( $post ) ? $post->ID : (int) $post ][ $tax ] ?? []; $out = []; foreach ( $ids as $id ) { $t = get_term( $id, $tax ); $t->taxonomy = $tax; $out[] = $t; } return $out ?: false; }
function get_ancestors( $id, $tax, $type = '' ) { $out = []; $t = $GLOBALS['wp_term_data'][ $id ] ?? null; while ( $t && $t->parent ) { $out[] = (int) $t->parent; $t = $GLOBALS['wp_term_data'][ $t->parent ] ?? null; } return $out; }
function get_taxonomy( $tax ) { return (object) [ 'object_type' => 0 === strpos( $tax, 'product' ) ? [ 'product' ] : [ 'post' ] ]; }
function get_object_taxonomies( $type, $output = 'names' ) { return $GLOBALS['wp_object_taxonomies'][ $type ] ?? []; }
function get_year_link( $y ) { return 'https://shop.test/' . $y . '/'; }
function get_month_link( $y, $m ) { return 'https://shop.test/' . $y . '/' . $m . '/'; }
function get_day_link( $y, $m, $d ) { return 'https://shop.test/' . $y . '/' . $m . '/' . $d . '/'; }
function date_i18n( $format, $ts ) { return date( $format, $ts ); }
function wc_get_page_id( $page ) { return (int) ( $GLOBALS['wp_options']['woocommerce_shop_page_id'] ?? 0 ); }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function number_format_i18n( $n ) { return (string) $n; }

function wp_reset_test_state(): void {
	$GLOBALS['wp_post_types'] = [];
	$GLOBALS['wp_is'] = [];
	$GLOBALS['wp_users'] = [];
	$GLOBALS['wp_avatar_urls'] = [];
	$GLOBALS['wp_http'] = [];
	$GLOBALS['wp_http_reply'] = null;
	$GLOBALS['wp_query_posts'] = null;
	$GLOBALS['wp_query_vars'] = [];
	$GLOBALS['wp_post_terms'] = [];
	$GLOBALS['wp_object_taxonomies'] = [];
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
	$GLOBALS['wp_comments']  = [];
	$_GET = [];
	$_COOKIE = [];
	$GLOBALS['wp_inline_scripts'] = [];
	unset( $GLOBALS['wp_pagenum_base'] );
	if ( class_exists( '\\Cnckaran_Core\\Integrations\\List_Terms', false ) ) {
		\Cnckaran_Core\Integrations\List_Terms::reset();
	}
	if ( class_exists( '\\Cnckaran_Core\\Integrations\\List_Search', false ) ) {
		\Cnckaran_Core\Integrations\List_Search::reset_per_page();
	}
	$GLOBALS['wp_cron'] = [];
	$GLOBALS['wp_shortcodes'] = [];
	$GLOBALS['wp_doing_filters'] = [];
	$GLOBALS['wp_comment_meta'] = [];
	$GLOBALS['wp_comment_queries'] = [];
	$GLOBALS['wp_users_caps'] = [];
	$GLOBALS['wc_bought'] = [];
	$GLOBALS['wp_site_icon'] = '';
	$GLOBALS['wp_rest_routes'] = [];
	$_POST = [];
	$_SERVER['REMOTE_ADDR'] = '1.2.3.4';
	$_SERVER['HTTP_USER_AGENT'] = 'test';
	$GLOBALS['wc_on_sale']   = [];
	$GLOBALS['wp_term_data'] = [];
	$GLOBALS['wp_term_meta'] = [];
}
function esc_url_raw( $u ) { return (string) $u; }
function maybe_unserialize( $v ) { return is_string( $v ) && false !== ( $u = @unserialize( $v ) ) ? $u : $v; }
function wp_kses_post( $h ) { return strip_tags( (string) $h, '<p><br><strong><b><em><i><a><ul><ol><li><span>' ); }
function get_comments_number( $p = 0 ) { $id = is_object( $p ) ? $p->ID : (int) $p; return count( array_filter( $GLOBALS['wp_comments'] ?? [], function ( $c ) use ( $id ) { return (int) $c->comment_post_ID === $id && '1' === (string) $c->comment_approved; } ) ); }
function get_post_time( $format = 'U', $gmt = false, $post = null ) { $p = get_post( $post ); return $p && ! empty( $p->post_date_gmt ) ? strtotime( $p->post_date_gmt . ' UTC' ) : 0; }
function get_user_meta( $u, $k = '', $single = false ) { return $GLOBALS['wp_user_meta'][ (int) $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['wp_user_meta'][ (int) $u ][ $k ] = $v; return true; }
function wp_doing_cron() { return false; }

/* ---- علاقه‌مندی‌ها ---- */
if ( ! defined( 'YEAR_IN_SECONDS' ) ) {
	define( 'YEAR_IN_SECONDS', 31536000 );
}
function is_ssl() { return true; }
function admin_url( $path = '' ) { return 'https://shop.test/wp-admin/' . $path; }
function wp_add_inline_script( $handle, $js, $pos = 'after' ) { $GLOBALS['wp_inline_scripts'][ $handle ][] = [ $pos, $js ]; return true; }

/* ---- صفحهٔ پرداخت ---- */
if ( ! function_exists( 'wp_hash' ) ) {
	function wp_hash( $data, $scheme = 'auth' ) { return hash_hmac( 'md5', (string) $data, 'test-salt' ); }
}
if ( ! function_exists( 'checked' ) ) {
	function checked( $a, $b = true, $echo = true ) { $r = (string) $a === (string) $b ? " checked='checked'" : ''; if ( $echo ) { echo $r; } return $r; }
}
if ( ! function_exists( 'esc_textarea' ) ) {
	function esc_textarea( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'wp_generate_password' ) ) {
	function wp_generate_password( $len = 12, $special = true, $extra = false ) { static $n = 0; $n++; return substr( str_pad( 'abc' . $n, $len, 'x' ), 0, $len ); }
}

function is_page( $id = null ) { return null !== $id && (int) $id === (int) ( $GLOBALS['wp_is_page'] ?? 0 ); }
function has_action( $hook, $cb = false ) { foreach ( (array) ( $GLOBALS['wp_actions'][ $hook ] ?? [] ) as $c ) { if ( $c === $cb ) { return 10; } } return false; }
function remove_action( $hook, $cb, $prio = 10 ) { $GLOBALS['wp_actions'][ $hook ] = array_values( array_filter( (array) ( $GLOBALS['wp_actions'][ $hook ] ?? [] ), function ( $c ) use ( $cb ) { return $c !== $cb; } ) ); return true; }

function is_admin() { return ! empty( $GLOBALS['wp_is_admin'] ); }
