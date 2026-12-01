<?php
namespace Tekto_Core\Reviews;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * آیکون ستارهٔ نظرات: توخالی (طرح)، توپُر، یا آیکون دلخواه کاربر از
 * کتابخانهٔ المنتور / SVG آپلودی. همه‌جا (خلاصه، کارت، فرم) از اینجا.
 */
final class Star {

	public const OUTLINE = 'outline';
	public const SOLID   = 'solid';
	public const CUSTOM  = 'custom';

	public static function type( $value ): string {
		return in_array( $value, [ self::OUTLINE, self::SOLID, self::CUSTOM ], true ) ? $value : self::OUTLINE;
	}

	/** span.tk-icon آماده؛ آیکون دلخواهِ خالی = ستارهٔ طرح */
	public static function html( string $type, array $icon, string $class ): string {
		$inner = self::CUSTOM === $type ? Icons::inner( Icons::CUSTOM, $icon, 'star' ) : '';
		if ( '' === $inner ) {
			$inner = Icons::design( 'star' );
			$type  = self::CUSTOM === $type ? self::OUTLINE : $type;
		}

		return Icons::wrap( $inner, $class . ' tk-star tk-star--' . $type );
	}
}
