<?php
use Tekto_Core\Autoloader;
use Tekto_Core\Support\Number_Formatter;

test( 'autoloader maps namespaces to WordPress-style files', function () {
	$base = TEKTO_CORE_PATH . 'includes';
	T::eq( [ $base . '/products/class-price-calculator.php', $base . '/products/class-price-calculator.php' ][0], Autoloader::candidates( 'Tekto_Core\Products\Price_Calculator' )[0] );
	T::eq( $base . '/widgets/product-price/trait-style-controls.php', Autoloader::candidates( 'Tekto_Core\Widgets\Product_Price\Style_Controls' )[1] );
	T::eq( [], Autoloader::candidates( 'Other\Thing' ), 'foreign namespace ignored' );
} );

test( 'every class file loads and every class resolves', function () {
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( TEKTO_CORE_PATH . 'includes' ) );
	foreach ( $iterator as $file ) {
		if ( ! preg_match( '/(class|trait)-[a-z0-9-]+\.php$/', $file->getFilename() ) ) {
			continue;
		}
		$src = file_get_contents( $file->getPathname() );
		preg_match( '/namespace ([^;]+);/', $src, $ns );
		preg_match( '/^(?:final |abstract )?(?:class|trait) (\w+)/m', $src, $name );
		$fqcn = $ns[1] . '\\' . $name[1];
		T::true( class_exists( $fqcn ) || trait_exists( $fqcn ), $fqcn . ' autoloads from ' . $file->getFilename() );
	}
} );

test( 'number formatter: Persian digits and separators', function () {
	$f = new Number_Formatter( 0, '.', '.', true );
	T::eq( '۲.۲۲۴.۰۰۰', $f->format( '2224000' ) );
	T::eq( '۰', $f->format( 0 ) );
	T::eq( '', $f->format( '' ) );
	T::eq( '', $f->format( 'abc' ), 'non-numeric' );

	$en = new Number_Formatter( 0, '.', ',', false );
	T::eq( '1,234,567', $en->format( 1234567.4 ) );

	$dec = new Number_Formatter( 2, '.', ',', false );
	T::eq( '1,234.50', $dec->format( 1234.5 ) );
} );

test( 'number formatter: thousand separator equal to decimal separator is dropped', function () {
	$f = new Number_Formatter( 2, '.', '.', false );
	T::eq( '1234.50', $f->format( 1234.5 ), 'would be ambiguous as 1.234.50' );
} );

test( 'number formatter: woocommerce settings with overrides', function () {
	$GLOBALS['wc_settings']['thousand_sep'] = ',';
	T::eq( '۱,۰۰۰', Number_Formatter::from_woocommerce()->format( 1000 ) );
	T::eq( '۱٬۰۰۰', Number_Formatter::from_woocommerce( '٬' )->format( 1000 ) );
	T::eq( '۱۰۰۰', Number_Formatter::from_woocommerce( '' )->format( 1000 ) );
	T::eq( '1,000', Number_Formatter::from_woocommerce( null, false )->format( 1000 ) );
} );
