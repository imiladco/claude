<?php
/**
 * محیط تست بدون وردپرس: فقط توابعی که افزونه صدا می‌زند، با رفتار کمینه.
 * اجرا: php tests/run.php [فیلتر]
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'DARVAZEH_PATH', dirname( __DIR__ ) . '/' );
define( 'DARVAZEH_URL', 'https://example.test/wp-content/plugins/darvazeh/' );
define( 'DARVAZEH_VERSION', 'test' );
define( 'DARVAZEH_FILE', DARVAZEH_PATH . 'darvazeh.php' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );

require DARVAZEH_PATH . 'includes/class-autoloader.php';
\Darvazeh\Autoloader::register( 'Darvazeh', DARVAZEH_PATH . 'includes' );
require __DIR__ . '/stubs.php';

final class T {
	public static $pass = 0;
	public static $fail = [];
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
	public static function contains( string $needle, string $haystack, string $message = '' ): void { self::eq( true, false !== strpos( $haystack, $needle ), $message . ' — «' . $needle . '» in ' . substr( $haystack, 0, 300 ) ); }
	public static function error( $value, string $code, string $message = '' ): void {
		self::eq( $code, $value instanceof WP_Error ? $value->get_error_code() : 'not an error: ' . var_export( $value, true ), $message );
	}
}

$GLOBALS['tests'] = [];
function test( string $name, callable $fn ): void { $GLOBALS['tests'][ $name ] = $fn; }
