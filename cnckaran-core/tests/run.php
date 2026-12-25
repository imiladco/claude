<?php
/**
 * اجرای تست‌ها:  php tests/run.php [فیلتر]
 */

require __DIR__ . '/bootstrap.php';

foreach ( glob( __DIR__ . '/unit/*.php' ) as $file ) {
	require $file;
}

$filter = $argv[1] ?? '';

foreach ( $GLOBALS['cnckaran_tests'] as $name => $fn ) {
	if ( '' !== $filter && false === stripos( $name, $filter ) ) {
		continue;
	}
	T::$current = $name;
	wp_reset_test_state();
	try {
		$fn();
	} catch ( \Throwable $e ) {
		T::$fail[] = $name . ': ' . get_class( $e ) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
	}
}

foreach ( T::$fail as $failure ) {
	fwrite( STDERR, "FAIL {$failure}\n" );
}

printf( "%d passed, %d failed\n", T::$pass, count( T::$fail ) );
exit( T::$fail ? 1 : 0 );
