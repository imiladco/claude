<?php
use Tekto_Core\Products\Wishlist;

function wl_products( array $ids ): void {
	foreach ( $ids as $id ) {
		new WP_Post( $id, 'product' );
	}
}

test( 'wishlist: guest list lives in the cookie (oldest first), junk ignored, newest-first ids only for published products', function () {
	wl_products( [ 11, 12, 13 ] );
	new WP_Post( 14, 'product', [ 'post_status' => 'draft' ] );
	new WP_Post( 15, 'post' );
	$_COOKIE['tekto_wishlist'] = '11.12.12.14.15.13.0';
	T::eq( [ 11, 12, 14, 15, 13 ], Wishlist::raw() );
	T::eq( [ 13, 12, 11 ], Wishlist::ids() );
	T::true( Wishlist::has( 12 ) );
	T::false( Wishlist::has( 99 ) );

	$_COOKIE['tekto_wishlist'] = '11;evil=1';
	T::eq( [], Wishlist::raw(), 'malformed cookie' );
	unset( $_COOKIE['tekto_wishlist'] );
	T::eq( [], Wishlist::ids() );
} );

test( 'wishlist: add moves to the end, remove, cap at MAX; guests write the cookie, users the database', function () {
	wl_products( [ 11, 12, 13 ] );
	Wishlist::add( 11 );
	Wishlist::add( 12 );
	Wishlist::add( 11 );
	T::eq( '12.11', $_COOKIE['tekto_wishlist'] );
	Wishlist::remove( 12 );
	Wishlist::remove( 11 );
	T::false( isset( $_COOKIE['tekto_wishlist'] ), 'empty list clears the cookie' );

	$GLOBALS['wp_current_user'] = new WP_User( 5 );
	Wishlist::add( 13 );
	Wishlist::add( 12 );
	T::eq( [ 13, 12 ], get_user_meta( 5, Wishlist::META, true ) );
	T::false( isset( $_COOKIE['tekto_wishlist'] ), 'logged-in user never touches the cookie' );
	T::eq( [ 12, 13 ], Wishlist::ids() );

	Wishlist::save( range( 1, Wishlist::MAX + 20 ) );
	$list = get_user_meta( 5, Wishlist::META, true );
	T::eq( Wishlist::MAX, count( $list ) );
	T::eq( 21, $list[0], 'oldest dropped first' );
	$GLOBALS['wp_current_user'] = new WP_User();
} );

test( 'wishlist: login merges the guest list into the account (no duplicates, nothing lost) and clears the cookie', function () {
	update_user_meta( 7, Wishlist::META, [ 12, 20 ] );
	$_COOKIE['tekto_wishlist'] = '11.12.13';
	Wishlist::merge_guest( 'cookie', 0, 0, 7 );
	T::eq( [ 12, 20, 11, 13 ], get_user_meta( 7, Wishlist::META, true ) );
	T::false( isset( $_COOKIE['tekto_wishlist'] ) );

	Wishlist::merge_guest( 'cookie', 0, 0, 7 ); // بدون کوکی: دست نمی‌خورد
	T::eq( [ 12, 20, 11, 13 ], get_user_meta( 7, Wishlist::META, true ) );
	Wishlist::merge_guest( 'cookie', 0, 0, 0 );
} );

test( 'wishlist REST: add/remove/toggle, only published products can be added, bad op rejected, no-store', function () {
	wl_products( [ 11, 12 ] );
	new WP_Post( 14, 'product', [ 'post_status' => 'draft' ] );
	$GLOBALS['wp_current_user'] = new WP_User( 9 );
	$changed = [];
	add_action( 'tekto/wishlist/changed', function ( $id, $saved, $user ) use ( &$changed ) {
		$changed[] = [ $id, $saved, $user ];
	} );

	$r = Wishlist::rest_change( new WP_REST_Request( [ 'id' => 11, 'op' => 'add' ] ) );
	T::eq( [ 11 ], $r->data['ids'] );
	T::true( $r->data['saved'] );
	T::eq( 'private, no-store', $r->headers['Cache-Control'] );
	$r = Wishlist::rest_change( new WP_REST_Request( [ 'id' => 12, 'op' => 'toggle' ] ) );
	T::eq( [ 11, 12 ], $r->data['ids'] );
	$r = Wishlist::rest_change( new WP_REST_Request( [ 'id' => 11, 'op' => 'toggle' ] ) );
	T::eq( [ 12 ], $r->data['ids'] );
	T::false( $r->data['saved'] );
	T::eq( [ [ 11, true, 9 ], [ 12, true, 9 ], [ 11, false, 9 ] ], $changed );

	T::eq( 'tekto_wishlist_product', Wishlist::rest_change( new WP_REST_Request( [ 'id' => 14, 'op' => 'add' ] ) )->get_error_code() );
	T::eq( 'tekto_wishlist_product', Wishlist::rest_change( new WP_REST_Request( [ 'id' => 0, 'op' => 'add' ] ) )->get_error_code() );
	T::eq( 'tekto_wishlist_op', Wishlist::rest_change( new WP_REST_Request( [ 'id' => 11, 'op' => 'drop' ] ) )->get_error_code() );
	// محصولی که دیگر منتشر نیست هنوز برداشتنی است
	update_user_meta( 9, Wishlist::META, [ 14, 12 ] );
	T::eq( [ 12 ], Wishlist::rest_change( new WP_REST_Request( [ 'id' => 14, 'op' => 'remove' ] ) )->data['ids'] );
	T::eq( [ 'user' => true, 'ids' => [ 12 ] ], Wishlist::rest_get()->data );

	// مهمان (پشتیبان؛ جاوااسکریپت معمولاً خودش کوکی را می‌نویسد)
	$GLOBALS['wp_current_user'] = new WP_User();
	Wishlist::rest_change( new WP_REST_Request( [ 'id' => 12, 'op' => 'add' ] ) );
	T::eq( '12', $_COOKIE['tekto_wishlist'] );
} );

test( 'wishlist: browser config — users get their list and a REST nonce, guests read the cookie in the browser', function () {
	$c = Wishlist::config();
	T::false( $c['user'] );
	T::eq( [], $c['ids'] );
	T::eq( '', $c['nonce'] );
	T::eq( 'https://shop.test/wp-json/tekto/v1/wishlist', $c['rest'] );
	T::eq( 'tekto_wishlist', $c['cookie']['name'] );

	$GLOBALS['wp_current_user'] = new WP_User( 3 );
	update_user_meta( 3, Wishlist::META, [ 5, 6 ] );
	$c = Wishlist::config();
	T::true( $c['user'] );
	T::eq( [ 5, 6 ], $c['ids'] );
	T::true( '' !== $c['nonce'] );

	Wishlist::print_config();
	$inline = $GLOBALS['wp_inline_scripts']['tekto-wishlist'][0] ?? [ '', '' ];
	T::eq( 'before', $inline[0] );
	T::contains( 'window.tektoWishlistConfig={"user":true,"ids":[5,6]', $inline[1] );
	$GLOBALS['wp_current_user'] = new WP_User();
} );
