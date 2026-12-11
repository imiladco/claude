<?php
use Darvazeh\Data\Schema;
use Darvazeh\Sms\Result;

final class T {
	public static $pass    = 0;
	public static $fail    = [];
	public static $current = '';

	public static function eq( $expected, $actual, string $message = '' ): void {
		if ( $expected === $actual ) {
			self::$pass++;
			return;
		}
		self::$fail[] = sprintf( "%s: %s\n    expected: %s\n    actual:   %s", self::$current, $message, var_export( $expected, true ), var_export( $actual, true ) );
	}
	public static function true( $actual, string $message = '' ): void { self::eq( true, (bool) $actual, $message ); }
	public static function false( $actual, string $message = '' ): void { self::eq( false, (bool) $actual, $message ); }
	public static function error( $value, string $code, string $message = '' ): void {
		self::eq( $code, $value instanceof WP_Error ? $value->get_error_code() : 'not an error: ' . json_encode( $value, JSON_UNESCAPED_UNICODE ), $message );
	}
	public static function step( $value, string $step, string $message = '' ): void {
		self::eq( $step, is_array( $value ) ? ( $value['step'] ?? '?' ) : ( $value instanceof WP_Error ? 'error:' . $value->get_error_code() : '?' ), $message );
	}
}

$GLOBALS['tests'] = [];
function test( string $name, callable $fn ): void { $GLOBALS['tests'][ $name ] = $fn; }

/** پیامک‌های ارسال‌شده در این تست: [event, phone, vars] */
function sms(): array {
	return $GLOBALS['dvz_sms'];
}

/** آخرین کد فرستاده‌شده به یک شماره */
function last_code( string $local = '09121234567' ): string {
	foreach ( array_reverse( $GLOBALS['dvz_sms'] ) as $row ) {
		if ( $row[1] === $local && isset( $row[2]['code'] ) ) {
			return (string) $row[2]['code'];
		}
	}
	return '';
}

/** پاسخ بعدی سامانهٔ پیامک (پیش‌فرض: موفق) */
function sms_reply( Result $result ): void {
	$GLOBALS['dvz_sms_replies'][] = $result;
}

/** گذر زمان برای چالش یک شماره (بدون sleep): همهٔ زمان‌ها $seconds به عقب */
function age_challenge( int $seconds ): void {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . Schema::tokens() . ' SET sent_at = sent_at - %d, expires_at = expires_at - %d, data = IF(data REGEXP \'^[0-9]+$\', CAST(CAST(data AS UNSIGNED) - %d AS CHAR), data) WHERE kind IN (1,2)', $seconds, $seconds, $seconds ) );
}

function make_user( string $role = 'customer', array $props = [] ): WP_User {
	$id = wp_insert_user(
		$props + [
			'user_login' => 't' . wp_generate_password( 8, false ),
			'user_pass'  => 'correct horse battery',
			'user_email' => wp_generate_password( 8, false ) . '@example.test',
			'role'       => $role,
		]
	);
	return get_user_by( 'id', $id );
}

function settings( array $auth ): void {
	update_option( \Darvazeh\Auth\Settings::OPTION, array_merge( \Darvazeh\Auth\Settings::defaults(), $auth ), false );
	\Darvazeh\Auth\Settings::flush();
}

function reset_state(): void {
	global $wpdb;
	foreach ( [ Schema::tokens(), Schema::log(), Schema::phones() ] as $table ) {
		$wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore
	}
	wp_cache_flush();
	foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->users} WHERE ID <> 1" ) as $id ) {
		wp_delete_user( (int) $id );
	}
	delete_option( \Darvazeh\Auth\Settings::OPTION );
	\Darvazeh\Auth\Settings::flush();
	\Darvazeh\Auth\Policy::flush();
	\Darvazeh\Support\Ip::reset();
	$GLOBALS['dvz_sms']         = [];
	$GLOBALS['dvz_sms_replies'] = [];
	$GLOBALS['dvz_failed']      = [];
	unset( $GLOBALS['dvz_cookie'] );
	$_SERVER['REMOTE_ADDR']     = '5.6.7.' . random_int( 1, 250 );
	wp_set_current_user( 0 );
}

add_filter(
	'darvazeh_sms_pre_send',
	static function ( $short, $event, $phone, $vars ) {
		$GLOBALS['dvz_sms'][] = [ $event, $phone, $vars ];
		$reply                = array_shift( $GLOBALS['dvz_sms_replies'] ) ?? null;
		return $reply ?? Result::ok( 'test-' . count( $GLOBALS['dvz_sms'] ) );
	},
	10,
	4
);
add_action(
	'wp_login_failed',
	static function ( $who, $error = null ) {
		$GLOBALS['dvz_failed'][] = [ $who, $error instanceof WP_Error ? $error->get_error_code() : '' ];
	},
	10,
	2
);
// کوکی در CLI معنایی ندارد؛ فقط ثبت کن که ساخته شد
add_action(
	'set_auth_cookie',
	static function ( $cookie, $expire, $expiration, $user_id ) {
		$GLOBALS['dvz_cookie'] = [ 'user' => (int) $user_id, 'expire' => (int) $expire, 'expiration' => (int) $expiration ];
	},
	10,
	4
);

/** اجرای موازی یک کار در چند پردازهٔ جدا (هم‌زمانی واقعی روی دیتابیس) */
function parallel( int $n, string $task, array $args = [] ): array {
	$start = microtime( true ) + 2.0;
	$procs = [];
	for ( $i = 0; $i < $n; $i++ ) {
		$cmd     = [ PHP_BINARY, __DIR__ . '/worker.php', $task, json_encode( $args + [ 'start' => $start, 'i' => $i ] ) ];
		$pipes   = [];
		$proc    = proc_open( $cmd, [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );
		$procs[] = [ $proc, $pipes ];
	}
	$out = [];
	foreach ( $procs as [ $proc, $pipes ] ) {
		$stdout = stream_get_contents( $pipes[1] );
		$stderr = stream_get_contents( $pipes[2] );
		proc_close( $proc );
		$out[] = json_decode( trim( (string) $stdout ), true ) ?? [ 'raw' => $stdout, 'err' => $stderr ];
	}
	return $out;
}

/** شمار کاربران جز مدیر، مستقیم از دیتابیس (کش درون‌حافظه‌ای از تغییرات پردازه‌های دیگر خبر ندارد) */
function customers(): int {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users} WHERE ID <> 1" );
}
