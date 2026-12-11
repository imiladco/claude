<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
foreach ( glob( __DIR__ . '/tests/*.php' ) as $file ) {
	require $file;
}
$filter = $argv[1] ?? '';
foreach ( $GLOBALS['tests'] as $name => $fn ) {
	if ( '' !== $filter && false === stripos( $name, $filter ) ) {
		continue;
	}
	T::$current = $name;
	reset_state();
	try {
		$fn();
	} catch ( \Throwable $e ) {
		T::$fail[] = $name . ': ' . get_class( $e ) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
	}
}
reset_state();
foreach ( T::$fail as $failure ) {
	fwrite( STDERR, "FAIL {$failure}\n" );
}
printf( "%d passed, %d failed\n", T::$pass, count( T::$fail ) );
exit( T::$fail ? 1 : 0 );
