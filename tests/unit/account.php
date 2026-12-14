<?php
use Tekto_Core\Account\Dashboard;
use Tekto_Core\Account\Skin;

test( 'account skin: on by default, off with the Woo checkbox', function () {
	unset( $GLOBALS['wp_options'][ Skin::OPTION ] );
	T::true( Skin::enabled() );
	$GLOBALS['wp_options'][ Skin::OPTION ] = 'no';
	T::false( Skin::enabled() );
	$GLOBALS['wp_options'][ Skin::OPTION ] = 'yes';
	T::true( Skin::enabled() );
	unset( $GLOBALS['wp_options'][ Skin::OPTION ] );
} );

test( 'account skin: setting sits right after the my-account page, untouched when that row is missing', function () {
	$rows = [ [ 'id' => 'woocommerce_cart_page_id' ], [ 'id' => 'woocommerce_myaccount_page_id' ], [ 'id' => 'woocommerce_terms_page_id' ] ];
	$out  = Skin::settings( $rows );
	T::eq( [ 'woocommerce_cart_page_id', 'woocommerce_myaccount_page_id', Skin::OPTION, 'woocommerce_terms_page_id' ], array_column( $out, 'id' ) );
	T::eq( 'checkbox', $out[2]['type'] );
	T::eq( 'yes', $out[2]['default'] );
	T::eq( [ [ 'id' => 'x' ] ], Skin::settings( [ [ 'id' => 'x' ] ] ) );
	T::eq( 'str', Skin::settings( 'str' ) );
} );

test( 'account skin: only the dashboard template is replaced', function () {
	T::eq( TEKTO_CORE_PATH . 'templates/account/dashboard.php', Skin::template( '/theme/woocommerce/myaccount/dashboard.php', 'myaccount/dashboard.php' ) );
	T::eq( '/wc/myaccount/orders.php', Skin::template( '/wc/myaccount/orders.php', 'myaccount/orders.php' ) );
	T::true( is_readable( TEKTO_CORE_PATH . 'templates/account/dashboard.php' ) );
	$tpl = file_get_contents( TEKTO_CORE_PATH . 'templates/account/dashboard.php' );
	foreach ( [ 'woocommerce_account_dashboard', 'woocommerce_before_my_account', 'woocommerce_after_my_account' ] as $hook ) {
		T::contains( "do_action( '{$hook}' )", $tpl, 'other plugins keep their dashboard hook' );
	}
} );

test( 'account skin: menu icons as CSS masks per endpoint, unknown endpoints get a fallback', function () {
	$css = Skin::icon_css( [ 'dashboard', 'orders', 'customer-logout', 'my-wishlist', 'tickets', 'custom-thing', 'bad"key' ] );
	foreach ( [ 'dashboard', 'orders', 'customer-logout', 'my-wishlist', 'tickets', 'custom-thing', 'badkey' ] as $k ) {
		T::contains( '.tk-account .woocommerce-MyAccount-navigation-link--' . $k . ' a{--tk-acc-icon:url("data:image/svg+xml,%3Csvg', $css );
	}
	T::eq( 'home', Skin::icon_for( 'dashboard' ) );
	T::eq( 'heart', Skin::icon_for( 'my-wishlist' ) );
	T::eq( 'headset', Skin::icon_for( 'tickets' ) );
	T::eq( 'folder', Skin::icon_for( 'custom-thing' ) );
	T::false( strpos( $css, '"key' ) );
	add_filter( 'tekto_account_menu_icon', fn( $n, $k ) => 'custom-thing' === $k ? 'star' : $n );
	T::eq( 'star', Skin::icon_for( 'custom-thing' ) );
	remove_all_filters( 'tekto_account_menu_icon' );
	T::true( '' !== \Tekto_Core\Support\Icons::design( 'download' ) );
} );

test( 'account skin: user card prefers real name, then Darban phone, then billing phone, then email', function () {
	$GLOBALS['wp_user_meta'][41] = [ 'darban_phone' => '09121112233', 'billing_phone' => '0999' ];
	$d = Skin::user_data( new WP_User( 41, [ 'first_name' => 'سارا', 'last_name' => 'احمدی', 'display_name' => 'sara', 'user_email' => 's@x.test' ] ) );
	T::eq( 'سارا احمدی', $d['name'] );
	T::eq( 'س', $d['initial'] );
	T::true( in_array( $d['sub'], [ '09121112233', '۰۹۱۲۱۱۱۲۲۳۳' ], true ) );
	$GLOBALS['wp_user_meta'][43] = [ 'darban_phone' => '+989351112233' ];
	T::true( in_array( Skin::user_data( new WP_User( 43, [ 'first_name' => 'a', 'last_name' => '', 'display_name' => 'a', 'user_email' => '' ] ) )['sub'], [ '09351112233', '۰۹۳۵۱۱۱۲۲۳۳' ], true ), 'Darban stores +98…; shown local' );
	T::contains( ':not(.dbn-auth *)', file_get_contents( TEKTO_CORE_PATH . 'assets/css/account.css' ), 'Darban forms keep their own look' );

	$GLOBALS['wp_user_meta'][42] = [];
	$d = Skin::user_data( new WP_User( 42, [ 'first_name' => '', 'last_name' => '', 'display_name' => '09120000000', 'user_email' => 'u@x.test' ] ) );
	T::eq( 'کاربر عزیز', $d['name'], 'a phone-number login is not a name' );
	T::eq( 'u@x.test', $d['sub'] );

	$html = Skin::card_html( [ 'name' => '<b>x</b>', 'sub' => '', 'initial' => '<' ] );
	T::contains( '<div class="tk-acc-user"><span class="tk-acc-user__avatar" aria-hidden="true">&lt;</span>', $html );
	T::false( strpos( $html, '<b>' ) );
	T::false( strpos( $html, 'tk-acc-user__sub' ), 'no empty second line' );
} );

test( 'account skin: status badge carries the status class, escaped', function () {
	T::contains( '<span class="tk-acc-status is-processing">', Skin::status_badge( 'processing' ) );
	T::contains( 'class="tk-acc-status is-wc-scriptalert1script"', Skin::status_badge( 'wc-"><script>alert(1)</script>' ) );
	T::false( strpos( Skin::status_badge( '"><script>' ), '<script>' ) );
} );

test( 'account dashboard: greeting, three counters, recent orders with status, shortcuts', function () {
	$d    = [
		'user'   => [ 'name' => 'سارا', 'sub' => '', 'initial' => 'س' ],
		'stats'  => [
			[ 'key' => 'active', 'icon' => 'truck', 'label' => 'سفارش‌های جاری', 'value' => 2, 'url' => 'https://shop.test/my/orders/' ],
			[ 'key' => 'done', 'icon' => 'rosette-check', 'label' => 'تحویل‌شده', 'value' => 5, 'url' => 'https://shop.test/my/orders/' ],
			[ 'key' => 'all', 'icon' => 'bag', 'label' => 'همهٔ سفارش‌ها', 'value' => 8, 'url' => 'https://shop.test/my/orders/' ],
		],
		'recent' => [ [ 'number' => '167', 'url' => 'https://shop.test/my/view-order/167/', 'date' => 'دی ۱۴۰۵', 'status' => 'completed', 'total' => '<span class="amount">2,344,000 تومان</span>' ] ],
		'orders' => 'https://shop.test/my/orders/',
		'shop'   => 'https://shop.test/shop/',
		'links'  => [ [ 'key' => 'edit-address', 'label' => 'آدرس‌ها', 'url' => 'https://shop.test/my/edit-address/' ] ],
		'logout' => '',
	];
	$html = Dashboard::html( $d );
	T::contains( '<h2 class="tk-acc-hello__title">سلام، سارا</h2>', $html );
	T::eq( 3, substr_count( $html, 'class="tk-acc-card tk-acc-stat is-' ) );
	T::contains( '<strong class="tk-acc-stat__value">', $html );
	T::contains( '<a class="tk-acc-order__link" href="https://shop.test/my/view-order/167/">', $html );
	T::contains( '<bdi>', $html, 'order number isolated for RTL' );
	T::contains( '<span class="tk-acc-status is-completed">', $html );
	T::contains( '<span class="amount">2,344,000 تومان</span>', $html );
	T::contains( 'tk-acc-link" href="https://shop.test/my/edit-address/"', $html );
	T::false( strpos( $html, 'tk-acc-empty' ) );

	$empty = Dashboard::html( [ 'recent' => [], 'links' => [] ] + $d );
	T::contains( '<div class="tk-acc-empty">', $empty );
	T::contains( 'href="https://shop.test/shop/">شروع خرید</a>', $empty );
	T::false( strpos( $empty, 'tk-acc-more' ), 'no «all» link without orders' );
	T::false( strpos( $empty, 'tk-acc-links' ) );

	$xss = Dashboard::html( [ 'user' => [ 'name' => '<img onerror=x>' ] + $d['user'] ] + $d );
	T::false( strpos( $xss, '<img' ) );
} );

test( 'account css: scoped to body.tk-account, mobile chips and card tables', function () {
	$css = file_get_contents( TEKTO_CORE_PATH . 'assets/css/account.css' );
	T::eq( 0, preg_match_all( '/^(?!\s*(body\.tk-account|@media|\}|\/\*|\*|\s|$|--|[a-z-]+:))[^\n{]*\{/m', $css ), 'every rule starts with body.tk-account' );
	T::contains( 'grid-template-areas: "user content" "nav content";', $css );
	T::contains( 'content: attr(data-title);', $css );
	T::contains( '-webkit-mask: var(--tk-acc-icon)', $css );
	T::eq( substr_count( $css, '{' ), substr_count( $css, '}' ) );
} );
