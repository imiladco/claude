<?php
namespace Darvazeh\Front;

use Darvazeh\Auth\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * صفحهٔ ورود اختصاصی (برگه‌ای که در تنظیمات انتخاب می‌شود).
 *
 * «تمیز»: فقط کارت ورود در وسط صفحه، با wp_head/wp_footer تا فونت و
 * افزونه‌های دیگر کار کنند. «قالب»: فرم زیر محتوای برگه، اگر خود برگه
 * فرمی نداشته باشد. پیوندهای ورود و ثبت‌نام سایت به این برگه می‌روند، جز
 * آنچه به پیشخوان می‌رود: مدیر همیشه wp-login دارد.
 */
final class Login_Page {

	public static function hook(): void {
		add_filter( 'template_include', [ self::class, 'template' ], 99 );
		add_filter( 'the_content', [ self::class, 'content' ], 20 );
		add_filter( 'login_url', [ self::class, 'login_url' ], 20, 3 );
		add_filter( 'register_url', [ self::class, 'register_url' ], 20 );
		add_filter( 'logout_redirect', [ self::class, 'logout_redirect' ], 20, 2 );
		add_filter( 'wp_robots', [ self::class, 'robots' ] );
		add_filter( 'display_post_states', [ self::class, 'state' ], 10, 2 );
	}

	public static function id(): int {
		$id = (int) Settings::get( 'login_page' );
		return $id && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	public static function url( string $redirect = '' ): string {
		$id = self::id();
		if ( ! $id ) {
			return '';
		}
		$url = (string) get_permalink( $id );
		return '' !== $redirect ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url ) : $url;
	}

	private static function current(): bool {
		$id = self::id();
		return $id && is_page( $id );
	}

	public static function template( string $template ): string {
		if ( self::current() && 'clean' === Settings::get( 'page_template' ) ) {
			return DARVAZEH_PATH . 'templates/login-page.php';
		}
		return $template;
	}

	/** حالت «قالب»: فرم زیر محتوا، مگر برگه خودش فرم داشته باشد */
	public static function content( string $content ): string {
		if ( ! self::current() || ! in_the_loop() || ! is_main_query() || 'clean' === Settings::get( 'page_template' ) ) {
			return $content;
		}
		if ( false !== strpos( $content, 'dvz-auth' ) ) {
			return $content;
		}
		return $content . Form::render( [ 'context' => 'page' ] );
	}

	public static function login_url( string $url, string $redirect = '', bool $reauth = false ): string {
		if ( $reauth || ! Settings::on( 'login_links' ) || ! self::id() ) {
			return $url;
		}
		// پیشخوان، wp-login و درخواست‌های مدیریتی دست نمی‌خورند
		$admin = '' !== $redirect && ( false !== strpos( $redirect, '/wp-admin' ) || false !== strpos( $redirect, 'wp-login.php' ) );
		if ( $admin || is_admin() ) {
			return $url;
		}
		return self::url( $redirect );
	}

	public static function register_url( string $url ): string {
		return Settings::on( 'login_links' ) && self::id() ? self::url() : $url;
	}

	public static function logout_redirect( string $to, string $requested = '' ): string {
		$custom = (string) Settings::get( 'redirect_logout' );
		return '' === $requested && '' !== $custom ? $custom : $to;
	}

	public static function robots( array $robots ): array {
		if ( self::current() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}

	/** برچسب «صفحهٔ ورود» در فهرست برگه‌ها */
	public static function state( array $states, $post ): array {
		if ( $post && (int) $post->ID === self::id() ) {
			$states['darvazeh'] = __( 'صفحهٔ ورود دروازه', 'darvazeh' );
		}
		return $states;
	}
}
