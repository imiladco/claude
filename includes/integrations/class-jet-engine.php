<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنها نقطهٔ تماس افزونه با جت‌انجین.
 *
 * هر ویجتی که باید داخل Listing Item جت‌انجین کار کند، شیء جاری را از
 * اینجا می‌گیرد، نه مستقیم از API جت‌انجین. اگر جت‌انجین در نسخه‌ای
 * API را عوض کند، فقط همین فایل تغییر می‌کند.
 */
final class Jet_Engine {

	public static function is_active(): bool {
		return function_exists( 'jet_engine' ) && defined( 'JET_ENGINE_VERSION' );
	}

	public static function version(): string {
		return defined( 'JET_ENGINE_VERSION' ) ? (string) JET_ENGINE_VERSION : '0';
	}

	/**
	 * شیء جاری لیستینگ: در Listing Grid همان آیتمی است که در حال رندر
	 * است؛ بیرون از لیستینگ، جت‌انجین شیء صفحهٔ جاری را برمی‌گرداند.
	 *
	 * بسته به نوع کوئری (Posts، WC Product Query، Custom Query و…) می‌تواند
	 * WP_Post، WC_Product یا شیء دیگری باشد؛ تفسیرش با صدازننده است.
	 *
	 * @return object|null
	 */
	public static function current_object() {
		if ( ! self::is_active() ) {
			return null;
		}

		// خطای جت‌انجین (مثلاً تغییر API در نسخهٔ تازه) نباید ویجت را بشکند؛
		// در بدترین حالت منبع «خودکار» به محصول صفحه برمی‌گردد
		try {
			$engine = jet_engine();

			if ( ! is_object( $engine ) || empty( $engine->listings ) || empty( $engine->listings->data ) ) {
				return null;
			}

			$data = $engine->listings->data;

			if ( ! method_exists( $data, 'get_current_object' ) ) {
				return null;
			}

			$object = $data->get_current_object();
		} catch ( \Throwable $e ) {
			return null;
		}

		return is_object( $object ) ? $object : null;
	}
}
