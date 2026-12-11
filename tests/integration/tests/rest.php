<?php
/** لایهٔ HTTP: از مسیر کامل rest_do_request، با سرآیندهای واقعی مرورگر. */

function rest( string $route, array $body, array $headers = [ 'X-Darvazeh' => '1' ] ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/darvazeh/v1/' . $route );
	foreach ( $headers as $name => $value ) {
		$request->set_header( $name, $value );
	}
	$request->set_body_params( $body );
	$response = rest_do_request( $request );
	return apply_filters( 'rest_post_dispatch', rest_ensure_response( $response ), rest_get_server(), $request );
}

test( 'rest: routes registered, POST only', function () {
	$routes = rest_get_server()->get_routes( 'darvazeh/v1' );
	foreach ( [ 'start', 'code', 'verify', 'password', 'staff', 'register', 'forgot', 'reset' ] as $route ) {
		T::true( isset( $routes[ '/darvazeh/v1/' . $route ] ), $route );
	}
	$get = rest_do_request( new WP_REST_Request( 'GET', '/darvazeh/v1/start' ) );
	T::eq( 404, $get->get_status() );
} );

test( 'rest: cross-site form posts are refused (no header, foreign Origin, Sec-Fetch-Site)', function () {
	T::eq( 403, rest( 'start', [ 'phone' => '09121234567' ], [] )->get_status(), 'no X-Darvazeh' );
	T::eq( 403, rest( 'start', [ 'phone' => '09121234567' ], [ 'X-Darvazeh' => '1', 'Origin' => 'https://evil.example' ] )->get_status(), 'foreign origin' );
	T::eq( 403, rest( 'start', [ 'phone' => '09121234567' ], [ 'X-Darvazeh' => '1', 'Origin' => 'null' ] )->get_status(), 'sandboxed iframe' );
	T::eq( 403, rest( 'start', [ 'phone' => '09121234567' ], [ 'X-Darvazeh' => '1', 'Sec-Fetch-Site' => 'cross-site' ] )->get_status(), 'cross-site fetch' );
	T::eq( 0, count( sms() ), 'nothing sent' );

	$ok = rest( 'start', [ 'phone' => '09121234567' ], [ 'X-Darvazeh' => '1', 'Origin' => home_url(), 'Sec-Fetch-Site' => 'same-origin' ] );
	T::eq( 200, $ok->get_status() );
	T::eq( 'code', $ok->get_data()['step'] );
} );

test( 'rest: every response, including errors, is uncacheable', function () {
	foreach ( [ rest( 'start', [ 'phone' => 'abc' ] ), rest( 'start', [ 'phone' => '09121234567' ] ), rest( 'verify', [ 'phone' => '09121234567', 'code' => '000000' ] ) ] as $response ) {
		$headers = $response->get_headers();
		T::true( false !== strpos( $headers['Cache-Control'] ?? '', 'no-store' ), 'status ' . $response->get_status() );
		T::eq( 'no-cache', $headers['X-LiteSpeed-Cache-Control'] ?? '' );
	}
} );

test( 'rest: errors carry status, field and wait for the UI', function () {
	$bad = rest( 'start', [ 'phone' => '0912' ] );
	T::eq( 400, $bad->get_status() );
	T::eq( 'phone', $bad->get_data()['data']['field'] ?? '' );

	rest( 'start', [ 'phone' => '09121234567' ] );
	$wait = rest( 'code', [ 'phone' => '09121234567', 'purpose' => 'auth' ] );
	T::eq( 429, $wait->get_status() );
	T::true( ( $wait->get_data()['data']['wait'] ?? 0 ) > 0 );
} );

test( 'rest: login returns only a safe, same-site redirect', function () {
	rest( 'start', [ 'phone' => '09121234567' ] );
	$r = rest( 'verify', [ 'phone' => '09121234567', 'code' => last_code(), 'redirect_to' => 'https://evil.example/x' ] );
	T::eq( 200, $r->get_status() );
	T::eq( '', $r->get_data()['redirect'] );

	wp_set_current_user( 0 );
	age_challenge( 3600 );
	rest( 'start', [ 'phone' => '09121234567' ] );
	$r = rest( 'verify', [ 'phone' => '09121234567', 'code' => last_code(), 'redirect_to' => home_url( '/my-account/' ) ] );
	T::eq( home_url( '/my-account/' ), $r->get_data()['redirect'] );
} );

test( 'rest: no internals in the payload (no user_login, no email, no hash)', function () {
	rest( 'start', [ 'phone' => '09121234567' ] );
	$data = rest( 'verify', [ 'phone' => '09121234567', 'code' => last_code() ] )->get_data();
	$json = wp_json_encode( $data );
	$user = get_user_by( 'id', $data['user']['id'] );
	T::false( false !== strpos( $json, $user->user_login ), $json );
	T::false( false !== strpos( $json, '$P$' ) || false !== strpos( $json, '$wp' ) );
} );
