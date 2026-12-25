<?php
namespace Cnckaran_Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بارگذار خودکار با قرارداد نام‌گذاری وردپرس.
 *
 *   Cnckaran_Core\Products\Price_Calculator  →  includes/products/class-price-calculator.php
 *   Cnckaran_Core\Widgets\Product_Price\Style_Controls (trait) → .../trait-style-controls.php
 *
 * هر بخش فضای‌نام و نام کلاس به حروف کوچک تبدیل می‌شود و «_» به «-».
 */
final class Autoloader {

	/** @var string */
	private static $prefix = '';

	/** @var string */
	private static $base = '';

	public static function register( string $prefix, string $base ): void {
		self::$prefix = trim( $prefix, '\\' ) . '\\';
		self::$base   = rtrim( $base, '/\\' );

		spl_autoload_register( [ self::class, 'load' ] );
	}

	/**
	 * مسیرهای احتمالی یک کلاس. جدا از load() تا بدون فایل‌سیستم تست شود.
	 *
	 * @return string[]
	 */
	public static function candidates( string $class ): array {
		if ( 0 !== strpos( $class, self::$prefix ) ) {
			return [];
		}

		$parts = explode( '\\', substr( $class, strlen( self::$prefix ) ) );
		$name  = self::slug( (string) array_pop( $parts ) );
		$dir   = self::$base . '/' . ( $parts ? implode( '/', array_map( [ self::class, 'slug' ], $parts ) ) . '/' : '' );

		return [ $dir . 'class-' . $name . '.php', $dir . 'trait-' . $name . '.php' ];
	}

	public static function load( string $class ): void {
		foreach ( self::candidates( $class ) as $file ) {
			if ( is_readable( $file ) ) {
				require_once $file;
				return;
			}
		}
	}

	private static function slug( string $part ): string {
		return str_replace( '_', '-', strtolower( $part ) );
	}
}
