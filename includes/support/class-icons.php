<?php
namespace Tekto_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * آیکون‌های همهٔ ویجت‌ها از یک جا.
 *
 * هر جای آیکون در ویجت‌ها سه حالت دارد: بدون آیکون، آیکون طرح تکتو،
 * یا انتخاب از کتابخانهٔ المنتور / SVG آپلودی. خروجی همیشه داخل
 * span.tk-icon است تا قاعدهٔ رنگ مشترک (assets/css/common.css) روی SVGهایی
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
		'store'        => '<path d="M3 21h18"/><path d="M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4"/><path d="M5 21V10.85"/><path d="M19 21V10.85"/><path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/>',
		'discount'     => '<path d="M9 15l6-6"/><circle cx="9.5" cy="9.5" r=".5" fill="currentColor"/><circle cx="14.5" cy="14.5" r=".5" fill="currentColor"/><path d="M5 7.2A2.2 2.2 0 0 1 7.2 5h1a2.2 2.2 0 0 0 1.55-.64l.7-.7a2.2 2.2 0 0 1 3.12 0l.7.7c.412.41.97.64 1.55.64h1A2.2 2.2 0 0 1 19 7.2v1c0 .58.23 1.138.64 1.55l.7.7a2.2 2.2 0 0 1 0 3.12l-.7.7a2.2 2.2 0 0 0-.64 1.55v1a2.2 2.2 0 0 1-2.2 2.2h-1a2.2 2.2 0 0 0-1.55.64l-.7.7a2.2 2.2 0 0 1-3.12 0l-.7-.7a2.2 2.2 0 0 0-1.55-.64h-1A2.2 2.2 0 0 1 5 16.8v-1a2.2 2.2 0 0 0-.64-1.55l-.7-.7a2.2 2.2 0 0 1 0-3.12l.7-.7A2.2 2.2 0 0 0 5 8.2v-1"/>',
		'stopwatch'    => '<path d="M5 13a7 7 0 1 0 14 0a7 7 0 0 0-14 0z"/><path d="M14.5 10.5L12 13"/><path d="M17 8l1-1"/><path d="M14 3h-4"/>',
		'chevron-left' => '<path d="M15 6l-6 6l6 6"/>',
		'chevron-right' => '<path d="M9 6l6 6l-6 6"/>',
		'box'          => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/>',
		'award'        => '<path d="M6 9a6 6 0 1 0 12 0a6 6 0 1 0-12 0"/><path d="M12 15l3.4 5.89l1.598-3.233l3.598.232l-3.4-5.889"/><path d="M6.802 12l-3.4 5.89l3.598-.233l1.598 3.232l3.4-5.889"/>',
		'gauge'        => '<path d="M5.636 18.364a9 9 0 1 1 12.728 0"/><path d="M12 13l3-3"/>',
		'flame'        => '<path d="M12 12c2-2.96 0-7-1-8 0 3.038-1.773 4.741-3 6-1.226 1.26-2 3.24-2 5a6 6 0 1 0 12 0c0-1.532-1.056-3.94-2-5-1.786 3-2.791 3-4 2z"/>',
	];

	/** SVG خام یک آیکون طرح */
	public static function design( string $name ): string {
		return isset( self::PATHS[ $name ] ) ? self::SVG_OPEN . self::PATHS[ $name ] . '</svg>' : '';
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

	/** آیکون آمادهٔ چاپ داخل span.tk-icon؛ رشتهٔ خالی اگر آیکونی نیست */
	public static function wrap( string $inner, string $class, bool $original_colors = false ): string {
		if ( '' === $inner ) {
			return '';
		}

		$classes = trim( 'tk-icon ' . $class . ( $original_colors ? ' is-original-colors' : '' ) );

		return '<span class="' . esc_attr( $classes ) . '" aria-hidden="true">' . $inner . '</span>';
	}
}
