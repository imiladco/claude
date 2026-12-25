<?php
namespace Cnckaran_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * آیکون‌های همهٔ ویجت‌ها از یک جا.
 *
 * هر جای آیکون در ویجت‌ها سه حالت دارد: بدون آیکون، آیکون طرح سی‌ان‌سی کاران،
 * یا انتخاب از کتابخانهٔ المنتور / SVG آپلودی. خروجی همیشه داخل
 * span.ck-icon است تا قاعدهٔ رنگ مشترک (assets/css/common.css) روی SVGهایی
 * که رنگ را روی pathها ثابت کرده‌اند هم کار کند.
 *
 * آیکون‌های طرح بر پایهٔ Tabler Icons (MIT) هستند.
 */
final class Icons {

	public const NONE   = 'none';
	public const DESIGN = 'design';
	public const CUSTOM = 'custom';

	private const SVG_OPEN = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">';

	private const PATHS = [
		'globe'         => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18"/>',
		'cog'           => '<path d="M10.3 4.3c.4-1.7 3-1.7 3.4 0a1.7 1.7 0 0 0 2.6 1.1c1.5-1 3.3.8 2.4 2.4a1.7 1.7 0 0 0 1 2.5c1.8.4 1.8 3 0 3.4a1.7 1.7 0 0 0-1 2.6c.9 1.5-.9 3.3-2.4 2.4a1.7 1.7 0 0 0-2.6 1c-.4 1.8-3 1.8-3.4 0a1.7 1.7 0 0 0-2.6-1c-1.5.9-3.3-.9-2.4-2.4a1.7 1.7 0 0 0-1-2.6c-1.8-.4-1.8-3 0-3.4a1.7 1.7 0 0 0 1-2.5c-.9-1.6.9-3.4 2.4-2.4a1.7 1.7 0 0 0 2.6-1.1z"/><circle cx="12" cy="12" r="3"/>',
		'chevron-left' => '<path d="M15 6l-6 6l6 6"/>',
		'chevron-right' => '<path d="M9 6l6 6l-6 6"/>',
		'box'          => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/>',
		'shield-check' => '<path d="M12 3a12 12 0 0 0 8.5 3a12 12 0 0 1-8.5 15a12 12 0 0 1-8.5-15a12 12 0 0 0 8.5-3"/><path class="ck-icon-accent" d="M9 12l2 2l4-4"/>',
		'truck'        => '<path d="M6.2 17.5H4a1 1 0 0 1-1-1V7.5a2 2 0 0 1 2-2h8.8a2 2 0 0 1 1.8 1.1l2.1 4.4l2.4.9a1.4 1.4 0 0 1 .9 1.3v3.3a1 1 0 0 1-1 1h-3.2M9.4 17.5H14"/><path d="M14 5.7V10a1 1 0 0 0 1 1h2.7"/><path class="ck-icon-accent" d="M6.2 17.9a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M14 17.9a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0"/>',
		'plus'         => '<path d="M12 5v14"/><path d="M5 12h14"/>',
		'check'        => '<path d="M5 12l5 5l10 -10"/>',
		'flame'        => '<path d="M12 12c2-2.96 0-7-1-8 0 3.038-1.773 4.741-3 6-1.226 1.26-2 3.24-2 5a6 6 0 1 0 12 0c0-1.532-1.056-3.94-2-5-1.786 3-2.791 3-4 2z"/>',
	];

	/** SVG خام یک آیکون طرح */
	public static function design( string $name ): string {
		return isset( self::PATHS[ $name ] ) ? self::SVG_OPEN . self::PATHS[ $name ] . '</svg>' : '';
	}

	/** نام همهٔ آیکون‌های طرح */
	public static function names(): array {
		return array_keys( self::PATHS );
	}

	/** نام‌های معتبر برای کنترل انتخاب نوع آیکون */
	public static function type( $value ): string {
		return in_array( $value, [ self::NONE, self::DESIGN, self::CUSTOM ], true ) ? $value : self::DESIGN;
	}

	/**
	 * HTML داخلی آیکون (بدون span) — رشتهٔ خالی یعنی بدون آیکون.
	 *
	 * @param array $custom مقدار کنترل ICONS المنتور
	 */
	public static function inner( string $type, array $custom, string $design ): string {
		if ( self::DESIGN === $type ) {
			return self::design( $design );
		}

		if ( self::CUSTOM !== $type || empty( $custom['value'] ) || ! class_exists( '\Elementor\Icons_Manager' ) ) {
			return '';
		}

		ob_start();
		\Elementor\Icons_Manager::render_icon( $custom, [ 'aria-hidden' => 'true' ] );

		return (string) ob_get_clean();
	}

	/** آیکون آمادهٔ چاپ داخل span.ck-icon؛ رشتهٔ خالی اگر آیکونی نیست */
	public static function wrap( string $inner, string $class, bool $original_colors = false ): string {
		if ( '' === $inner ) {
			return '';
		}

		$classes = trim( 'ck-icon ' . $class . ( $original_colors ? ' is-original-colors' : '' ) );

		return '<span class="' . esc_attr( $classes ) . '" aria-hidden="true">' . $inner . '</span>';
	}
}
