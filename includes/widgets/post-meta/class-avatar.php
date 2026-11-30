<?php
namespace Tekto_Core\Widgets\Post_Meta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تصویر پروفایل نویسنده.
 *
 * ترتیب:
 *   ۱. تصویر افزونهٔ آواتار محلی (Simple Local Avatars، ProfilePress، …)؛
 *   ۲. Gravatar، فقط اگر نویسنده واقعاً Gravatar دارد؛
 *   ۳. تصویر پیش‌فرض ویجت (مستقیم از همین سایت)؛
 *   ۴. دایرهٔ رنگی با حرف اول نام.
 *
 * چرا Gravatar با «d=تصویر پیش‌فرض» نه: Gravatar باید خودش تصویر را از سایت
 * دانلود کند؛ روی سایت محلی/پشت فایروال نمی‌تواند و اگر Gravatar فیلتر باشد
 * حتی تصویر خاکستری هم لود نمی‌شود و تصویر شکسته می‌ماند. پس وجود Gravatar
 * یک بار روی سرور بررسی و نتیجه ذخیره می‌شود (هفته‌ای یک بار؛ خطا = یک روز)،
 * و در مرورگر هم اگر تصویر لود نشد، جایگزین نمایش داده می‌شود.
 */
final class Avatar {

	private const PALETTE = [ '#8bc34a', '#ff9763', '#9a7ed9', '#26a5e4', '#e4405f', '#00a884', '#f5b301', '#79697b' ];

	/** @return array{src:string,fallback:string} */
	public static function resolve( int $user_id, string $name, string $source, string $default_url, int $size = 96 ): array {
		$fallback = '' !== $default_url ? $default_url : self::initial( $name );

		if ( 'default' === $source || ! $user_id || ! function_exists( 'get_avatar_data' ) ) {
			return [ 'src' => $fallback, 'fallback' => '' ];
		}

		$data = get_avatar_data( $user_id, [ 'size' => $size, 'default' => '404' ] );
		$url  = is_array( $data ) && ! empty( $data['url'] ) ? (string) $data['url'] : '';

		if ( '' !== $url && ! self::is_gravatar( $url ) ) {
			return [ 'src' => $url, 'fallback' => $fallback ]; // افزونهٔ آواتار محلی
		}

		if ( '' !== $url && self::has_gravatar( $url ) ) {
			return [ 'src' => $url, 'fallback' => $fallback ];
		}

		return [ 'src' => $fallback, 'fallback' => '' ];
	}

	public static function is_gravatar( string $url ): bool {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );

		return '' !== $host && ( 'gravatar.com' === $host || '.gravatar.com' === substr( $host, -13 ) );
	}

	/** آیا این نشانی Gravatar واقعاً تصویر دارد؟ (با d=404؛ نتیجه ذخیره می‌شود) */
	public static function has_gravatar( string $url ): bool {
		$base = strtok( $url, '?' );
		$key  = 'tekto_grav_' . md5( (string) $base );

		$cached = get_transient( $key );
		if ( 'y' === $cached || 'n' === $cached ) {
			return 'y' === $cached;
		}

		/**
		 * بررسی Gravatar را خاموش کنید (مثلاً سایت بدون دسترسی بیرونی):
		 * add_filter( 'tekto_core/post_meta/check_gravatar', '__return_false' );
		 */
		if ( ! apply_filters( 'tekto_core/post_meta/check_gravatar', true ) || ! function_exists( 'wp_safe_remote_head' ) ) {
			return false;
		}

		$response = wp_safe_remote_head( $base . '?d=404&s=8', [ 'timeout' => 2, 'redirection' => 1 ] );
		if ( is_wp_error( $response ) ) {
			set_transient( $key, 'n', DAY_IN_SECONDS );
			return false;
		}

		$has = 200 === (int) wp_remote_retrieve_response_code( $response );
		set_transient( $key, $has ? 'y' : 'n', 7 * DAY_IN_SECONDS );

		return $has;
	}

	/** دایرهٔ رنگی با حرف اول نام (SVG درون‌خطی؛ بدون درخواست شبکه) */
	public static function initial( string $name ): string {
		$name   = trim( $name );
		$letter = '' !== $name ? ( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 ) ) : '?';
		$color  = self::PALETTE[ abs( crc32( $name ) ) % count( self::PALETTE ) ];
		$svg    = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="' . $color . '"/>'
			. '<text x="32" y="33" text-anchor="middle" dominant-baseline="central" font-family="Vazirmatn,Tahoma,Arial,sans-serif" font-size="30" font-weight="700" fill="#fff">'
			. htmlspecialchars( $letter, ENT_QUOTES | ENT_XML1, 'UTF-8' ) . '</text></svg>';

		return 'data:image/svg+xml;charset=utf-8,' . rawurlencode( $svg );
	}

	/** نشانی امن برای src: data:image/svg ساخت خودمان، بقیه با esc_url */
	public static function attr( string $url ): string {
		return 0 === strpos( $url, 'data:image/svg+xml;charset=utf-8,' ) ? esc_attr( $url ) : esc_url( $url );
	}
}
