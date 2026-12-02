<?php
/**
 * ماتریس ثبت نظر روی وردپرس + ووکامرس واقعی (نه شبیه‌سازی):
 *   WP_LOAD=/path/to/wp-load.php php tests/integration/reviews-matrix.php
 * همهٔ ترکیب‌های «فقط خریداران»، «امتیاز الزامی»، «امتیازدهی فعال»، «ورود الزامی»،
 * «پاسخ تودرتو» × محصول/نوشته × چهار دسترسی ویجت × مهمان/مشتری/خریدار/مدیر ×
 * نظر/پاسخ × با/بی امتیاز را با قانون مورد انتظار مقایسه می‌کند و دیدگاه‌های
 * آزمایشی را در پایان پاک می‌کند. روی سایت واقعی اجرا نکنید.
 */
$_SERVER['HTTP_HOST'] = getenv( 'WP_HOST' ) ?: 'localhost';
require getenv( 'WP_LOAD' ) ?: exit( "WP_LOAD=/path/to/wp-load.php\n" );
use Tekto_Core\Reviews\Rest;

$_SERVER['REMOTE_ADDR'] = '10.0.0.9'; $_SERVER['HTTP_USER_AGENT'] = 'matrix';
add_filter( 'comment_flood_filter', '__return_false' ); // حلقهٔ سریع آزمایش
update_option( 'comment_previously_approved', 0 );
update_option( 'comment_moderation', 0 );
update_option( 'require_name_email', 1 );

// --- محصول و نوشته با ویجت خلاصهٔ نظرات در چهار حالت دسترسی
$mk = function ( $type, $title ) {
	$q = get_posts( [ 'post_type' => $type, 'title' => $title, 'post_status' => 'publish', 'numberposts' => 1 ] );
	if ( $q ) { return $q[0]->ID; }
	if ( 'product' === $type ) { $p = new WC_Product_Simple(); $p->set_name( $title ); $p->set_regular_price( '1000' ); $p->set_status( 'publish' ); $p->set_reviews_allowed( true ); return $p->save(); }
	return wp_insert_post( [ 'post_type' => $type, 'post_title' => $title, 'post_status' => 'publish', 'comment_status' => 'open' ] );
};
$P = $mk( 'product', 'محصول ماتریس' );
$B = $mk( 'post', 'نوشته ماتریس' );
foreach ( [ $P, $B ] as $id ) {
	wp_update_post( [ 'ID' => $id, 'comment_status' => 'open' ] );
	$els = [];
	foreach ( [ 'everyone', 'users', 'buyers', 'site' ] as $a ) { $els[] = [ 'id' => 'a' . substr( $a, 0, 3 ), 'elType' => 'widget', 'widgetType' => 'tekto-reviews-summary', 'settings' => [ 'access' => $a ], 'elements' => [] ]; }
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( [ [ 'id' => 'c1', 'elType' => 'container', 'settings' => [], 'elements' => $els ] ] ) ) );
}
// --- کاربران
$user = function ( $login, $role ) { $u = get_user_by( 'login', $login ); return $u ? $u->ID : wp_insert_user( [ 'user_login' => $login, 'user_pass' => 'x', 'user_email' => $login . '@m.test', 'role' => $role, 'display_name' => $login ] ); };
$cust  = $user( 'mx_customer', 'customer' );
$buyer = $user( 'mx_buyer', 'customer' );
if ( ! wc_customer_bought_product( '', $buyer, $P ) ) {
	$o = wc_create_order( [ 'customer_id' => $buyer ] ); $o->add_product( wc_get_product( $P ), 1 ); $o->set_billing_email( 'mx_buyer@m.test' ); $o->calculate_totals(); $o->update_status( 'completed' );
}
$bought_ok = wc_customer_bought_product( '', $buyer, $P );
$admin = 1;

// --- قانون مورد انتظار (مستقل از کد افزونه)
function expected( $c ) {
	if ( $c['product'] && 'no' === $c['reviews'] ) { return 'disabled'; }
	$login = in_array( $c['access'], [ 'users', 'buyers' ], true ) || ( 'site' === $c['access'] && $c['reg'] );
	if ( $login && 'guest' === $c['who'] ) { return 'login'; }
	if ( $c['reply'] && ! $c['thread'] ) { return 'no_threads'; }
	$buyers = 'buyers' === $c['access'] || ( 'site' === $c['access'] && 'yes' === $c['verify'] );
	if ( ! $c['reply'] && $buyers && $c['product'] && ! in_array( $c['who'], [ 'admin', 'buyer' ], true ) ) { return 'buyers'; }
	if ( ! $c['reply'] && $c['product'] && 'yes' === $c['ratings'] && 'yes' === $c['required'] && ! $c['rating'] ) { return 'rating'; }
	return 'ok';
}

$n = 0; $fail = []; $seen = [];
foreach ( [ 'yes', 'no' ] as $verify ) foreach ( [ 'yes', 'no' ] as $required ) foreach ( [ 'yes', 'no' ] as $ratings ) foreach ( [ 0, 1 ] as $reg ) foreach ( [ 0, 1 ] as $thread ) foreach ( [ 'yes' ] as $reviews ) {
	update_option( 'woocommerce_review_rating_verification_required', $verify );
	update_option( 'woocommerce_review_rating_required', $required );
	update_option( 'woocommerce_enable_review_rating', $ratings );
	update_option( 'woocommerce_enable_reviews', $reviews );
	update_option( 'comment_registration', $reg );
	update_option( 'thread_comments', $thread );
	foreach ( [ $P, $B ] as $post ) foreach ( [ 'everyone', 'users', 'buyers', 'site' ] as $access ) foreach ( [ 'guest' => 0, 'customer' => $cust, 'buyer' => $buyer, 'admin' => $admin ] as $who => $uid ) foreach ( [ false, true ] as $reply ) foreach ( [ 0, 4 ] as $rating ) {
		if ( $reply && $rating ) { continue; }
		wp_set_current_user( $uid );
		$parent = 0;
		if ( $reply ) {
			$parent = (int) ( get_comments( [ 'post_id' => $post, 'parent' => 0, 'number' => 1, 'fields' => 'ids', 'status' => 'approve' ] )[0] ?? 0 );
			if ( ! $parent ) { $parent = wp_insert_comment( [ 'comment_post_ID' => $post, 'comment_content' => 'ریشه', 'comment_approved' => 1, 'comment_type' => $post === $P ? 'review' : 'comment' ] ); }
		}
		$req = new WP_REST_Request( 'POST', '/tekto/v1/reviews' );
		$p = [ 'comment_post_ID' => $post, 'comment_parent' => $parent, 'comment' => 'متن آزمایشی ' . ( ++$n ) . ' ' . wp_generate_password( 6, false ), 'rating' => $rating, 'tk_doc' => $post, 'tk_el' => 'a' . substr( $access, 0, 3 ) ];
		if ( ! $uid ) { $p['author'] = 'مهمان'; $p['email'] = 'guest' . $n . '@m.test'; }
		foreach ( $p as $k => $v ) { $req->set_param( $k, $v ); }
		delete_transient( 'tekto_rl_' . md5( 'reviews-submit|10.0.0.9' ) );
		ob_start();
		try { $r = Rest::submit( $req ); } catch ( \Throwable $e ) { $r = new WP_Error( 'EXCEPTION', $e->getMessage() ); }
		$out = ob_get_clean();
		$case = compact( 'verify', 'required', 'ratings', 'reg', 'thread', 'reviews', 'access', 'who', 'reply', 'rating' ) + [ 'product' => $post === $P ];
		$exp  = expected( $case );
		$got  = is_wp_error( $r ) ? $r->get_error_code() : 'ok';
		$msg  = is_wp_error( $r ) ? $r->get_error_message() : '';
		$extra = '';
		if ( 'ok' === $got ) {
			$c = get_comment( $r->data['id'] );
			$meta = (string) get_comment_meta( $c->comment_ID, 'rating', true );
			if ( $post === $P && ! $reply && 'review' !== $c->comment_type ) { $extra .= ' type=' . $c->comment_type; }
			if ( $reply && '' !== $meta ) { $extra .= ' reply-has-rating'; }
			if ( ! $reply && $rating && 'yes' === $ratings && $meta !== (string) $rating ) { $extra .= ' rating-lost(' . $meta . ')'; }
			if ( ! $reply && $post === $P && 'no' === $ratings && '' !== $meta ) { $extra .= ' rating-saved-while-disabled'; }
			if ( $reply && (int) $c->comment_parent !== $parent ) { $extra .= ' parent-wrong'; }
		}
		if ( '' !== trim( $out ) ) { $extra .= ' OUTPUT:' . substr( strip_tags( $out ), 0, 80 ); }
		if ( $got !== $exp || '' !== $extra ) {
			$key = $got . '|' . $exp . '|' . $extra . '|' . $msg;
			$fail[ $key ][] = $case;
		}
	}
}
echo "bought_ok=", $bought_ok ? 'yes' : 'no', " cases=$n failures=", array_sum( array_map( 'count', $fail ) ), "\n";
foreach ( $fail as $k => $cases ) { echo "\n== $k  (", count( $cases ), ")\n"; echo json_encode( $cases[0], JSON_UNESCAPED_UNICODE ), "\n"; }
// پاک کردن دیدگاه‌های آزمایش
foreach ( get_comments( [ 'post__in' => [ $P, $B ], 'status' => 'all', 'fields' => 'ids', 'number' => 0 ] ) as $cid ) { wp_delete_comment( $cid, true ); }
