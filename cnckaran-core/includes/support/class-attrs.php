<?php
namespace Cnckaran_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** آرایهٔ ویژگی‌ها → رشتهٔ امن HTML */
final class Attrs {

	/** @param array<string,string> $attrs کلاس، استایل و رویدادهای on* پذیرفته نمی‌شوند */
	public static function html( array $attrs ): string {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			if ( ! preg_match( '/^[a-z][a-z0-9_:.-]*$/i', (string) $name ) || preg_match( '/^(on|class$|style$)/i', (string) $name ) ) {
				continue;
			}
			$out .= ' ' . $name . '="' . ( in_array( $name, [ 'href', 'data-default-href' ], true ) ? esc_url( (string) $value ) : esc_attr( (string) $value ) ) . '"';
		}

		return $out;
	}
}
