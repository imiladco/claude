<?php
use Tekto_Core\Reviews\Rest;
use Tekto_Core\Reviews\Store;
use Tekto_Core\Reviews\Votes;
use Tekto_Core\Widgets\Reviews\Config;
use Tekto_Core\Widgets\Reviews\Renderer;
use Tekto_Core\Widgets\Reviews\Reviews;
use Tekto_Core\Widgets\Reviews_Summary\Reviews_Summary;

function rv_render( $widget, array $settings = [] ): string {
	$w = new $widget();
	$w->settings = widget_defaults( new $widget(), $settings );
	ob_start();
	$w->render_public();
	return (string) ob_get_clean();
}

/** محصول ۵۰۰ با سه نظر، یک پاسخ پشتیبانی و پاسخِ پاسخ */
function rv_fixture(): WP_Post {
	$GLOBALS['wp_the_id'] = 500;
	$post = new WP_Post( 500, 'product', [ 'post_title' => 'مولتی‌متر فلوک', 'thumb' => true ] );
	$GLOBALS['wc_products'][500] = new WC_Product( 500, [ 'average_rating' => 4.33, 'review_count' => 3 ] );
	$GLOBALS['wp_options']['thread_comments'] = 1;
	$GLOBALS['wp_users_caps'][7] = [ 'moderate_comments' ];
	new WP_Comment( 1, 500, [ 'comment_author' => 'ملیکا', 'comment_content' => "خیلی خوب بود\n\nممنون", 'comment_date_gmt' => '2026-10-01 08:00:00', 'meta' => [ 'rating' => '5', 'verified' => '1', 'tk_likes' => 2 ] ] );
	new WP_Comment( 2, 500, [ 'comment_author' => 'علی', 'comment_content' => 'معمولی', 'comment_date_gmt' => '2026-10-05 08:00:00', 'meta' => [ 'rating' => '3' ] ] );
	new WP_Comment( 3, 500, [ 'comment_author' => 'سارا', 'comment_content' => '<script>x</script>عالی https://a.test', 'comment_date_gmt' => '2026-10-03 08:00:00', 'meta' => [ 'rating' => '5', 'tk_likes' => 9 ] ] );
	new WP_Comment( 4, 500, [ 'comment_author' => 'admin', 'user_id' => 7, 'comment_parent' => 1, 'comment_type' => 'comment', 'comment_content' => 'سلام، ممنون از شما', 'comment_date_gmt' => '2026-10-02 08:00:00' ] );
	new WP_Comment( 5, 500, [ 'comment_author' => 'ملیکا', 'comment_parent' => 4, 'comment_type' => 'comment', 'comment_content' => 'خواهش', 'comment_date_gmt' => '2026-10-02 09:00:00' ] );
	new WP_Comment( 6, 500, [ 'comment_author' => 'اسپم', 'comment_approved' => '0', 'comment_content' => 'x', 'meta' => [ 'rating' => '1' ] ] );
	return $post;
}

test( 'reviews controls: balanced, unique, match fixture', function () {
	check_controls( new Reviews(), 'reviews-controls.txt', [ 'includes/widgets/reviews/class-config.php' => [ 'badge_buyer' ] ], ); // نشان خریدار برای ووکامرسِ بعدی
	check_controls( new Reviews_Summary(), 'reviews-summary-controls.txt', [ 'includes/widgets/reviews-summary/class-config.php' => [] ] );
} );

test( 'reviews store: stats, permissions per site settings, roles', function () {
	$post = rv_fixture();
	T::eq( [ 'average' => 4.3, 'count' => 3 ], Store::stats( $post ), 'product → WooCommerce numbers' );

	$blog = new WP_Post( 501, 'post' );
	new WP_Comment( 20, 501, [ 'comment_type' => 'comment', 'meta' => [ 'rating' => '4' ] ] );
	new WP_Comment( 21, 501, [ 'comment_type' => 'comment', 'meta' => [ 'rating' => '5' ] ] );
	new WP_Comment( 22, 501, [ 'comment_type' => 'comment' ] );
	T::eq( [ 'average' => 4.5, 'count' => 3 ], Store::stats( $blog ), 'post → from comment meta' );

	T::true( Store::can_review( $post )['ok'] );
	$GLOBALS['wp_options']['comment_registration'] = 1;
	T::eq( 'login', Store::can_review( $post )['code'] );
	$GLOBALS['wp_current_user'] = new WP_User( 9, [ 'user_email' => 'a@b.c' ] );
	T::true( Store::can_review( $post )['ok'] );
	$GLOBALS['wp_options']['woocommerce_review_rating_verification_required'] = 'yes';
	T::eq( 'buyers', Store::can_review( $post )['code'] );
	T::true( Store::can_review( $post, true )['ok'], 'replies are not limited to buyers' );
	$GLOBALS['wc_bought'][9] = [ 500 ];
	T::true( Store::can_review( $post )['ok'] );
	$GLOBALS['wp_options']['thread_comments'] = 0;
	T::eq( 'no_threads', Store::can_review( $post, true )['code'] );
	$GLOBALS['wp_options']['woocommerce_enable_reviews'] = 'no';
	T::eq( 'disabled', Store::can_review( $post )['code'] );
	$post->comment_status = 'closed';
	T::eq( 'closed', Store::can_review( $post )['code'] );

	T::true( Store::rating_required( $post ) );
	T::false( Store::rating_required( $blog ) );
	T::eq( 'buyer', Store::role( get_comment( 1 ) ) );
	T::eq( 'user', Store::role( get_comment( 2 ) ) );
	T::eq( 'staff', Store::role( get_comment( 4 ) ) );
	T::eq( '۴.۳', Store::number( 4.33, true ) );
	T::eq( '4', Store::number( 4.33, false, false ) );
} );

test( 'reviews store: sorting, paging and flattened replies', function () {
	$post = rv_fixture();
	$ids  = function ( $r ) { return array_map( function ( $c ) { return (int) $c->comment_ID; }, $r['comments'] ); };
	T::eq( [ 2, 3, 1 ], $ids( Store::query( $post, 1, 5, 'newest' ) ) );
	T::eq( 3, Store::query( $post, 1, 5, 'newest' )['total'], 'unapproved and replies excluded' );
	T::eq( [ 1, 3, 2 ], $ids( Store::query( $post, 1, 5, 'oldest' ) ) );
	T::eq( [ 3, 1, 2 ], $ids( Store::query( $post, 1, 5, 'helpful' ) ) );
	T::eq( [ 3, 1, 2 ], $ids( Store::query( $post, 1, 5, 'rating_high' ) ) );
	T::eq( [ 2 ], array_slice( $ids( Store::query( $post, 1, 5, 'rating_low' ) ), 0, 1 ) );
	T::eq( [ 3 ], $ids( Store::query( $post, 2, 1, 'newest' ) ) );

	$by = Store::replies( 500, [ 1, 2, 3 ] );
	T::eq( [ 1 ], array_keys( $by ) );
	T::eq( [ '4', '5' ], array_map( function ( $c ) { return $c->comment_ID; }, $by[1] ), 'reply of reply stays under the root' );

	T::eq( "<p>xعالی <a href=\"https://a.test\" rel=\"nofollow\">https://a.test</a></p>", Store::text( get_comment( 3 ) ), 'tags stripped (kses keeps text), links clickable' );
} );

test( 'reviews votes: one vote per person, toggle and switch', function () {
	rv_fixture();
	T::eq( [ 'likes' => 0, 'dislikes' => 0, 'mine' => '' ], Votes::counts( 2 ) );
	$r = Votes::vote( 2, 'like' );
	T::eq( [ 1, 0, 'like' ], [ $r['likes'], $r['dislikes'], $r['mine'] ] );
	$r = Votes::vote( 2, 'like' );
	T::eq( [ 0, 0, '' ], [ $r['likes'], $r['dislikes'], $r['mine'] ], 'second click removes' );
	Votes::vote( 2, 'like' );
	$r = Votes::vote( 2, 'dislike' );
	T::eq( [ 0, 1, 'dislike' ], [ $r['likes'], $r['dislikes'], $r['mine'] ], 'switch' );
	$_SERVER['REMOTE_ADDR'] = '5.6.7.8';
	$r = Votes::vote( 2, 'dislike' );
	T::eq( [ 0, 2, 'dislike' ], [ $r['likes'], $r['dislikes'], $r['mine'] ], 'another guest' );
	$GLOBALS['wp_current_user'] = new WP_User( 3 );
	T::eq( 'u3', Votes::voter() );
	$r = Votes::vote( 2, 'bogus' );
	T::eq( 2, $r['dislikes'], 'unknown direction ignored' );
} );

test( 'reviews list: markup like the design', function () {
	rv_fixture();
	$GLOBALS['wp_site_icon'] = 'https://shop.test/icon.png';
	$html = rv_render( Reviews::class );
	T::contains( '<div class="tk-rv" data-tk-rv="', $html );
	T::contains( '&quot;element&quot;:&quot;w123&quot;', $html );
	T::contains( '<article class="tk-rv__card" id="comment-1" data-id="1">', $html );
	T::contains( '<span class="tk-rv__name tk-rv__name--buyer">ملیکا</span><span class="tk-rv__badge tk-rv__badge--buyer">خریدار</span>', $html );
	T::contains( '<span class="tk-rv__badge tk-rv__badge--user">کاربر</span>', $html );
	T::contains( '<time class="tk-rv__time" datetime="2026-10-01T08:00:00+00:00">', $html );
	T::contains( '<span>۵.۰</span></div>', $html );
	T::contains( '<span class="tk-rv__count">۲ پاسخ</span>', $html );
	T::contains( 'aria-controls="tk-rv-reply-1"', $html );
	T::contains( '<form class="tk-rv__reply-form" id="tk-rv-reply-1" method="post" action="https://shop.test/wp-comments-post.php" hidden>', $html );
	T::contains( '<input type="hidden" name="comment_parent" value="1">', $html );
	T::contains( 'name="author" required', $html, 'guest fields' );
	T::contains( 'data-vote="like" data-id="3" aria-pressed="false"', $html );
	T::contains( '<span class="tk-rv__vote-num">۹</span>', $html );
	T::contains( '<div class="tk-rv__reply" id="comment-4">', $html );
	T::contains( '<img class="tk-rv__avatar is-staff" src="https://shop.test/icon.png"', $html );
	T::contains( '<span class="tk-rv__name tk-rv__name--staff">تکتو</span><span class="tk-rv__badge tk-rv__badge--staff">پشتیبانی</span>', $html );
	T::not_contains( 'اسپم', $html );
	T::not_contains( '<script', $html );
	T::true( strpos( $html, 'id="comment-2"' ) < strpos( $html, 'id="comment-3"' ), 'newest first' );
	T::contains( '<button type="button" class="tk-rv__more" hidden>', $html );

	$html = rv_render( Reviews::class, [ 'per_page' => 2, 'show_votes' => '', 'show_sort' => 'yes', 'badge_user' => '' ] );
	T::contains( '<button type="button" class="tk-rv__more">', $html );
	T::not_contains( 'tk-rv__vote', $html );
	T::contains( '<select', $html );
	T::not_contains( 'tk-rv__badge--user', $html, 'empty badge text hides it' );

	$GLOBALS['wp_options']['thread_comments'] = 0;
	T::not_contains( 'tk-rv__reply-form', rv_render( Reviews::class ), 'no reply form when threads are off' );

	$c = Config::from_settings( [] );
	T::eq( 3, Renderer::page( $c, get_post( 500 ), 2, 'newest' )['total'] );
} );

test( 'reviews summary: stats, stars, modal form per permissions', function () {
	rv_fixture();
	$html = rv_render( Reviews_Summary::class );
	T::contains( '<div class="tk-rvs__title"><span class="tk-rvs__dot" aria-hidden="true"></span>نظرات کاربران</div>', $html );
	T::contains( '<strong class="tk-rvs__avg" data-avg>۴.۳</strong>', $html );
	T::contains( '<span class="tk-rvs__count" data-count>از ۳ نظر کاربران</span>', $html );
	T::contains( 'style="--tk-fill:100%"', $html );
	T::contains( 'style="--tk-fill:30%"', $html );
	T::contains( 'data-empty hidden>', $html );
	T::contains( '<a class="tk-rvs__open" href="#tk-rvm-w123" role="button" aria-haspopup="dialog" aria-controls="tk-rvm-w123">', $html );
	T::contains( '<div class="tk-rvm" id="tk-rvm-w123" role="dialog" aria-modal="true"', $html );
	T::contains( '<span class="tk-rvm__name">مولتی‌متر فلوک</span>', $html );
	T::contains( '<fieldset class="tk-rvm__rating" data-required>', $html );
	T::eq( 5, substr_count( $html, 'name="rating"' ) );
	T::contains( 'name="author"', $html );
	T::contains( '<input type="hidden" name="comment_post_ID" value="500">', $html );
	T::contains( 'data-close>انصراف</a>', $html );

	$GLOBALS['wp_current_user'] = new WP_User( 9, [ 'display_name' => 'میلاد' ] );
	$html = rv_render( Reviews_Summary::class );
	T::contains( 'ارسال به‌عنوان میلاد', $html );
	T::not_contains( 'name="author"', $html );

	// «فقط خریداران» ووکامرس: در حالت «طبق تنظیمات سایت» رعایت می‌شود؛ تنظیم ویجت مقدم است
	$GLOBALS['wp_options']['woocommerce_review_rating_verification_required'] = 'yes';
	$html = rv_render( Reviews_Summary::class, [ 'access' => 'site' ] );
	T::contains( 'فقط خریداران این محصول', $html );
	T::not_contains( 'tk-rvm__form', $html );
	T::not_contains( 'tk-rvs__open', rv_render( Reviews_Summary::class, [ 'access' => 'site', 'blocked' => 'hide' ] ) );
	T::contains( 'tk-rvm__form', rv_render( Reviews_Summary::class ), '«everyone» on the widget wins over the WooCommerce setting' );
	unset( $GLOBALS['wp_options']['woocommerce_review_rating_verification_required'] );
	T::contains( 'فقط خریداران این محصول', rv_render( Reviews_Summary::class, [ 'access' => 'buyers' ] ), 'widget «buyers only» without the WooCommerce setting' );
	$GLOBALS['wp_current_user'] = null;
	T::contains( 'وارد حساب کاربری', rv_render( Reviews_Summary::class, [ 'access' => 'users' ] ), 'widget «logged-in users only»' );
	$GLOBALS['wp_current_user'] = new WP_User( 9, [ 'display_name' => 'میلاد' ] );

	$GLOBALS['wc_products'][500]->review_count = 0;
	$GLOBALS['wc_products'][500]->average_rating = 0;
	$html = rv_render( Reviews_Summary::class );
	T::contains( 'data-full hidden>', $html );
	T::contains( 'data-empty><span class="tk-rvs__count">هنوز نظری ثبت نشده است</span>', $html );
} );

test( 'reviews rest: submit through the WordPress comment path, rating rules', function () {
	rv_fixture();
	Rest::register();
	T::true( isset( $GLOBALS['wp_rest_routes']['tekto/v1/reviews'], $GLOBALS['wp_rest_routes']['tekto/v1/reviews/vote'] ) );

	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment' => 'خوب', 'author' => 'رضا', 'email' => 'r@x.y' ] ) );
	T::true( $r instanceof WP_Error );
	T::eq( 'rating', $r->get_error_code(), 'products need a rating' );

	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment' => 'خوب', 'author' => 'رضا', 'email' => 'r@x.y', 'rating' => 9 ] ) );
	T::eq( 'approved', $r->data['status'] );
	T::eq( '5', get_comment_meta( $r->data['id'], 'rating', true ), 'clamped to 5' );
	T::false( isset( $_POST['rating'] ), 'cleans up' );

	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment_parent' => 1, 'comment' => 'پاسخ', 'author' => 'رضا', 'email' => 'r@x.y' ] ) );
	T::eq( 'approved', $r->data['status'], 'replies need no rating' );
	T::eq( '', get_comment_meta( $r->data['id'], 'rating', true ) );

	$GLOBALS['wp_options']['comment_moderation'] = 1;
	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment' => 'x', 'rating' => 4, 'author' => 'a', 'email' => 'b@c.d' ] ) );
	T::eq( 'pending', $r->data['status'] );

	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment' => '  ', 'rating' => 4 ] ) );
	T::eq( 'لطفاً متن دیدگاه را بنویسید.', $r->get_error_message(), 'WordPress errors without HTML' );
	$GLOBALS['wp_options']['comment_moderation'] = 0;

	$GLOBALS['wp_options']['comment_registration'] = 1;
	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment' => 'x', 'rating' => 4 ] ) );
	T::eq( 'login', $r->get_error_code() );
	T::eq( [ 'status' => 403 ], $r->get_error_data() );

	// امتیاز دیدگاه نوشته‌ها
	new WP_Post( 501, 'post' );
	$_POST['rating'] = '4';
	Rest::save_post_rating( 30, 1, [ 'comment_post_ID' => 501, 'comment_parent' => 0 ] );
	T::eq( 4, get_comment_meta( 30, 'rating', true ) );
	Rest::save_post_rating( 31, 1, [ 'comment_post_ID' => 501, 'comment_parent' => 30 ] );
	T::eq( '', get_comment_meta( 31, 'rating', true ), 'not for replies' );

	$v = Rest::vote( new WP_REST_Request( [ 'id' => 6, 'vote' => 'like' ] ) );
	T::true( $v instanceof WP_Error, 'cannot vote on unapproved' );
	$v = Rest::vote( new WP_REST_Request( [ 'id' => 1, 'vote' => 'like' ] ) );
	T::eq( 3, $v->data['likes'], 'earlier counts (imports) are kept as a base' );
	$v = Rest::vote( new WP_REST_Request( [ 'id' => 1, 'vote' => 'like' ] ) );
	T::eq( 2, $v->data['likes'] );
} );

/** نوشتهٔ بلاگ ۶۰۰ با ویجت‌های نظرات در سند خودش */
function rv_blog( array $summary = [], array $list = [] ): WP_Post {
	$GLOBALS['wp_the_id'] = 600;
	$post = new WP_Post( 600, 'post', [ 'post_title' => 'مقایسه فلوک و یونیتی', 'thumb' => true ] );
	$GLOBALS['wp_options']['thread_comments'] = 1;
	new WP_Comment( 40, 600, [ 'comment_type' => 'comment', 'comment_author' => 'نگار', 'comment_content' => 'مقاله مفیدی بود', 'meta' => [ 'rating' => '4', 'tk_images' => '12,13' ] ] );
	new WP_Comment( 41, 600, [ 'comment_type' => 'comment', 'comment_author' => 'امیر', 'comment_content' => 'ممنون' ] );
	new WP_Comment( 42, 600, [ 'comment_type' => 'pingback', 'comment_author' => 'سایت دیگر', 'comment_content' => 'لینک' ] );
	$GLOBALS['el_docs'][600] = [ [ 'id' => 'c1', 'elType' => 'container', 'elements' => [
		[ 'id' => 'rs1', 'elType' => 'widget', 'widgetType' => 'tekto-reviews-summary', 'settings' => $summary, 'elements' => [] ],
		[ 'id' => 'rl1', 'elType' => 'widget', 'widgetType' => 'tekto-reviews', 'settings' => $list, 'elements' => [] ],
	] ] ];
	return $post;
}

test( 'reviews blog: post comments, optional rating, no images, no buyer wording', function () {
	$post = rv_blog();
	T::eq( [ 'average' => 4.0, 'count' => 3 ], Store::stats( $post ) );
	T::eq( [ 41, 40 ], array_map( function ( $c ) { return (int) $c->comment_ID; }, Store::query( $post, 1, 5, 'newest' )['comments'] ), 'pingbacks excluded' );

	$list = rv_render( Reviews::class );
	T::contains( 'id="comment-40"', $list );
	T::not_contains( 'tk-rv__image', $list, 'attached images never shown' );
	T::not_contains( 'tk-rv__score', substr( $list, strpos( $list, 'id="comment-41"' ), 600 ), 'unrated comment has no score box' );
	T::contains( '<input type="hidden" name="tk_el" value="w123"><input type="hidden" name="tk_doc" value="600">', $list );

	$sum = rv_render( Reviews_Summary::class );
	T::contains( '<span class="tk-rvm__name">مقایسه فلوک و یونیتی</span>', $sum );
	T::contains( '<fieldset class="tk-rvm__rating">', $sum, 'rating optional on posts' );
	T::contains( '<input type="hidden" name="tk_el" value="w123"><input type="hidden" name="tk_doc" value="600">', $sum );
	T::not_contains( 'name="image', $sum );
	T::not_contains( 'type="file"', $sum );
	T::not_contains( 'tk-rvm__rating', rv_render( Reviews_Summary::class, [ 'post_rating' => '' ] ) );
} );

test( 'reviews blog: everyone can comment even when WordPress requires login', function () {
	$post = rv_blog();
	$GLOBALS['wp_options']['comment_registration'] = 1;

	T::true( Store::can_review( $post, false, true )['ok'] );
	T::contains( 'tk-rvm__form', rv_render( Reviews_Summary::class ), 'default = everyone' );
	T::contains( 'name="author"', rv_render( Reviews_Summary::class ) );
	T::contains( 'tk-rv__reply-form', rv_render( Reviews::class ) );
	$blocked = rv_render( Reviews_Summary::class, [ 'access' => 'site' ] );
	T::contains( 'برای ثبت نظر وارد', $blocked );
	T::contains( rawurlencode( 'https://shop.test/?p=600#tk-rvm-w123' ), $blocked, 'back to the open form after login' );
	T::not_contains( 'tk-rv__reply-form', rv_render( Reviews::class, [ 'access' => 'site' ] ) );

	$base = [ 'comment_post_ID' => 600, 'comment' => 'سلام', 'author' => 'مهمان', 'email' => 'g@x.y' ];
	$r = Rest::submit( new WP_REST_Request( $base + [ 'tk_el' => 'rs1', 'tk_doc' => 600 ] ) );
	T::eq( 'approved', $r->data['status'], 'guest comment accepted' );
	T::eq( 'comment', get_comment( $r->data['id'] )->comment_type );
	T::eq( [], $GLOBALS['wp_filters']['pre_option_comment_registration'], 'login rule restored after' );

	$r = Rest::submit( new WP_REST_Request( $base + [ 'comment_parent' => 40, 'tk_el' => 'rl1', 'tk_doc' => 600 ] ) );
	T::eq( 'approved', $r->data['status'], 'guest reply accepted' );

	T::eq( 'login', Rest::submit( new WP_REST_Request( $base ) )->get_error_code(), 'no widget context → site rules' );
	T::eq( 'login', Rest::submit( new WP_REST_Request( $base + [ 'tk_el' => 'nope', 'tk_doc' => 600 ] ) )->get_error_code() );

	// ویجتِ «همه» در صفحهٔ دیگری نمی‌تواند شرط این نوشته را باز کند
	new WP_Post( 700, 'page' );
	$GLOBALS['el_docs'][700] = $GLOBALS['el_docs'][600];
	T::eq( 'login', Rest::submit( new WP_REST_Request( $base + [ 'tk_el' => 'rs1', 'tk_doc' => 700 ] ) )->get_error_code() );

	rv_blog( [ 'access' => 'site' ] );
	T::eq( 'login', Rest::submit( new WP_REST_Request( $base + [ 'tk_el' => 'rs1', 'tk_doc' => 600 ] ) )->get_error_code(), 'widget set to site rules' );

	$post->comment_status = 'closed';
	T::eq( 'closed', Store::can_review( $post, false, true )['code'], 'closed post stays closed' );
} );

test( 'reviews: staff reply name and logo differ from users (design)', function () {
	rv_fixture();
	$html = rv_render( Reviews::class );
	T::contains( 'tk-rv__name tk-rv__name--staff', $html );
	T::contains( 'tk-rv__name tk-rv__name--user', $html );
	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/widgets/reviews.css' );
	T::true( (bool) preg_match( '/\.tk-rv__name--staff \{[^}]*font-weight: 700/', $css ), 'staff name bold' );
	T::true( (bool) preg_match( '/\.tk-rv \.tk-rv__name \{[^}]*font-weight: 400/', $css ), 'user name regular' );
} );

test( 'reviews stars: outline by default, filled from the left, solid or custom icon', function () {
	rv_fixture();
	$sum = rv_render( Reviews_Summary::class );
	T::contains( 'class="tk-rvs__stars tk-rvs__stars--from-left"', $sum );
	T::contains( 'tk-icon tk-rvs__s-full tk-star tk-star--outline', $sum );
	T::contains( 'tk-icon tk-rvs__star-one tk-star tk-star--outline', $sum );
	T::contains( 'class="tk-rvm__stars tk-rvm__stars--from-left"', $sum );
	T::contains( 'tk-icon tk-rv__star tk-star tk-star--outline', rv_render( Reviews::class ) );

	$sum = rv_render( Reviews_Summary::class, [ 'star_type' => 'solid', 'star_from' => 'right' ] );
	T::contains( 'tk-rvs__stars--from-right', $sum );
	T::contains( 'tk-star--solid', $sum );

	// آیکون دلخواهِ خالی = ستارهٔ طرح
	T::contains( 'tk-star--outline', rv_render( Reviews_Summary::class, [ 'star_type' => 'custom', 'star_icon' => [] ] ) );
	T::contains( 'tk-star--solid', rv_render( Reviews::class, [ 'star_type' => 'solid' ] ) );
} );

test( 'reviews access: everyone / users / buyers / site — the widget setting wins; replies only need a login', function () {
	rv_fixture();
	$post = get_post( 500 );
	$GLOBALS['wp_options']['comment_registration'] = 1;
	$GLOBALS['wp_options']['woocommerce_review_rating_verification_required'] = 'yes';
	$GLOBALS['wp_current_user'] = null;
	T::true( Store::can_review( $post, false, 'everyone' )['ok'], 'guest, despite login + buyers-only site settings' );
	T::eq( 'login', Store::can_review( $post, false, 'users' )['code'] );
	T::eq( 'login', Store::can_review( $post, false, 'buyers' )['code'] );
	T::eq( 'login', Store::can_review( $post, false, 'site' )['code'] );
	T::true( Store::can_review( $post, false, true )['ok'], 'old boolean «open» still understood' );

	$GLOBALS['wp_current_user'] = new WP_User( 9, [ 'user_email' => 'nobuy@b.c' ] );
	T::true( Store::can_review( $post, false, 'users' )['ok'] );
	T::eq( 'buyers', Store::can_review( $post, false, 'buyers' )['code'] );
	T::eq( 'buyers', Store::can_review( $post, false, 'site' )['code'] );
	T::true( Store::can_review( $post, true, 'buyers' )['ok'], 'replying needs only a login' );

	unset( $GLOBALS['wp_options']['woocommerce_review_rating_verification_required'] );
	T::true( Store::can_review( $post, false, 'site' )['ok'], 'site: no buyers rule set' );
	T::eq( 'buyers', Store::can_review( $post, false, 'buyers' )['code'], 'widget buyers-only regardless' );
	T::eq( 'everyone', Store::access( 'bogus' ) );
} );

test( 'reviews product: widget access beats WooCommerce «verified owners only» (no WooCommerce block on submit)', function () {
	rv_fixture();
	$GLOBALS['wp_options']['woocommerce_review_rating_verification_required'] = 'yes';
	$GLOBALS['el_docs'][500] = [ [ 'id' => 'c1', 'elType' => 'container', 'elements' => [
		[ 'id' => 'rs1', 'elType' => 'widget', 'widgetType' => 'tekto-reviews-summary', 'settings' => [ 'access' => 'everyone' ], 'elements' => [] ],
		[ 'id' => 'rs2', 'elType' => 'widget', 'widgetType' => 'tekto-reviews-summary', 'settings' => [ 'access' => 'site' ], 'elements' => [] ],
	] ] ];
	$base = [ 'comment_post_ID' => 500, 'comment' => 'خوب بود', 'rating' => 5, 'author' => 'مهمان', 'email' => 'g@x.y' ];

	$r = Rest::submit( new WP_REST_Request( $base + [ 'tk_el' => 'rs1', 'tk_doc' => 500 ] ) );
	T::false( is_wp_error( $r ), 'everyone: accepted although WooCommerce requires verified owners' );
	T::eq( [], $GLOBALS['wp_filters']['pre_option_woocommerce_review_rating_verification_required'], 'WooCommerce option restored after' );

	$r = Rest::submit( new WP_REST_Request( $base + [ 'tk_el' => 'rs2', 'tk_doc' => 500 ] ) );
	T::eq( 'buyers', $r->get_error_code(), 'site rules: our own clear message, before WooCommerce' );
	unset( $GLOBALS['wp_options']['woocommerce_review_rating_verification_required'] );
} );

test( 'reviews product: comments added by the admin (type comment) are listed and counted; our submissions become WooCommerce reviews', function () {
	$post = rv_fixture();
	new WP_Comment( 30, 500, [ 'comment_author' => 'admin', 'user_id' => 7, 'comment_type' => 'comment', 'comment_content' => 'از پیشخوان', 'comment_date_gmt' => '2026-11-01 08:00:00' ] );
	new WP_Comment( 31, 500, [ 'comment_author' => 'قدیمی', 'comment_type' => '', 'comment_content' => 'نوع خالی', 'comment_date_gmt' => '2026-11-02 08:00:00' ] );
	new WP_Comment( 32, 500, [ 'comment_type' => 'pingback', 'comment_content' => 'پینگ' ] );
	$q = Store::query( $post, 1, 10, 'newest' );
	T::eq( [ 31, 30, 2, 3, 1 ], array_map( function ( $c ) { return (int) $c->comment_ID; }, $q['comments'] ) );
	T::eq( 5, $q['total'] );

	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment' => 'عالی', 'rating' => 5, 'author' => 'رضا', 'email' => 'r@x.y', 'tk_el' => 'x' ] ) );
	T::eq( 'review', get_comment( $r->data['id'] )->comment_type, 'WooCommerce sees it as a review (counts, rating)' );
	T::false( isset( $_POST['comment_post_ID'] ), 'form field cleaned up' );
} );

test( 'reviews product: a reply needs no rating (WooCommerce «please rate» is not triggered)', function () {
	rv_fixture();
	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment_parent' => 1, 'comment' => 'برای سیم‌کشی داخل دستگاه مناسب است.', 'author' => 'پشتیبانی', 'email' => 's@x.y', 'tk_el' => 'x' ] ) );
	T::false( is_wp_error( $r ), is_wp_error( $r ) ? $r->get_error_message() : '' );
	T::eq( 1, (int) get_comment( $r->data['id'] )->comment_parent );
	T::eq( '', (string) get_comment_meta( $r->data['id'], 'rating', true ), 'no rating on replies' );
	T::false( isset( $_POST['rating'] ) );
	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment' => 'بی‌امتیاز', 'author' => 'a', 'email' => 'b@c.d', 'tk_el' => 'x' ] ) );
	T::eq( 'rating', $r->get_error_code(), 'top-level review still needs a rating (our message)' );
} );

test( 'reviews product: ratings disabled in WooCommerce → no stars, not required; staff bypass «buyers only»', function () {
	$post = rv_fixture();
	$GLOBALS['wp_options']['woocommerce_enable_review_rating'] = 'no';
	T::false( Store::rating_required( $post ) );
	T::not_contains( 'tk-rvm__rating', rv_render( Reviews_Summary::class ) );
	unset( $GLOBALS['wp_options']['woocommerce_enable_review_rating'] );
	T::contains( 'tk-rvm__rating', rv_render( Reviews_Summary::class ) );

	$GLOBALS['wp_current_user'] = new WP_User( 8 );
	T::eq( 'buyers', Store::can_review( $post, false, 'buyers' )['code'], 'logged-in non-buyer' );
	$GLOBALS['wp_current_caps'] = [ 'moderate_comments' ];
	T::true( Store::can_review( $post, false, 'buyers' )['ok'], 'admin is not blocked by buyers-only' );
	$GLOBALS['wp_current_caps'] = [];
	$GLOBALS['wp_current_user'] = new WP_User();
} );

test( 'reviews rest: plugin wp_die during submit becomes a JSON error; reply to another post is refused clearly', function () {
	rv_fixture();
	new WP_Post( 501, 'post' );
	new WP_Comment( 60, 501, [ 'comment_type' => 'comment', 'comment_content' => 'دیگری' ] );
	$r = Rest::submit( new WP_REST_Request( [ 'comment_post_ID' => 500, 'comment_parent' => 60, 'comment' => 'x', 'author' => 'a', 'email' => 'b@c.d', 'tk_el' => 'x' ] ) );
	T::eq( 'bad_parent', $r->get_error_code() );
	T::eq( 'Duplicate comment detected; it looks as though you’ve already said that!', Rest::message( '<strong>Error:</strong> Duplicate comment detected; it looks as though you&#8217;ve already said that!' ) );
	T::eq( 'ثبت نظر انجام نشد.', Rest::message( '<b></b>' ) );
	try {
		Rest::die_handler( 'افزونه: رد شد' );
		T::true( false, 'should throw' );
	} catch ( \Tekto_Core\Reviews\Died $e ) {
		T::eq( 'افزونه: رد شد', $e->getMessage() );
	}
} );
