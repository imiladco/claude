<?php
/**
 * محیط تست بدون وردپرس: فقط همان توابعی که کد واقعاً صدا می‌زند، با
 * رفتار کمینه ولی وفادار به اصل.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'CNCKARAN_CORE_PATH', dirname( __DIR__ ) . '/' );
define( 'CNCKARAN_CORE_URL', 'https://example.test/wp-content/plugins/cnckaran-core/' );
define( 'CNCKARAN_CORE_VERSION', 'test' );

require CNCKARAN_CORE_PATH . 'includes/class-autoloader.php';
\Cnckaran_Core\Autoloader::register( 'Cnckaran_Core', CNCKARAN_CORE_PATH . 'includes' );

require __DIR__ . '/stubs/wordpress.php';
require __DIR__ . '/stubs/woocommerce.php';
require __DIR__ . '/stubs/elementor.php';

/* ---------------- اجراکنندهٔ تست ---------------- */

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

	public static function true( $actual, string $message = '' ): void {
		self::eq( true, (bool) $actual, $message );
	}

	public static function false( $actual, string $message = '' ): void {
		self::eq( false, (bool) $actual, $message );
	}

	public static function contains( string $needle, string $haystack, string $message = '' ): void {
		self::eq( true, false !== strpos( $haystack, $needle ), $message . ' — «' . $needle . '» in output' );
	}

	public static function not_contains( string $needle, string $haystack, string $message = '' ): void {
		self::eq( false, false !== strpos( $haystack, $needle ), $message . ' — «' . $needle . '» NOT in output' );
	}

	public static function match( string $pattern, string $haystack, string $message = '' ): void {
		self::true( 1 === preg_match( $pattern, $haystack ), $message ?: 'no match for ' . $pattern . ' in ' . substr( $haystack, 0, 4000 ) );
	}
}

/** @var array<string,callable> */
$GLOBALS['cnckaran_tests'] = [];

function test( string $name, callable $fn ): void {
	$GLOBALS['cnckaran_tests'][ $name ] = $fn;
}
