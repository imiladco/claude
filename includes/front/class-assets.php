<?php
namespace Darban\Front;

use Darban\Auth\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSS و JS فرم فقط وقتی بار می‌شوند که فرمی روی صفحه چاپ شود. پیکربندی
 * سراسری یک بار و جدا از HTML است؛ صفحهٔ کش‌شده برای مهمان چیزی وابسته به
 * کاربر ندارد (nonce فقط برای کاربر واردشده، که صفحه‌اش کش نمی‌شود).
 */
final class Assets {

	public const HANDLE = 'darban';

	public static function hook(): void {
		add_action( 'wp_enqueue_scripts', [ self::class, 'register' ], 5 );
		add_action( 'admin_enqueue_scripts', [ self::class, 'register' ], 5 );
		add_action( 'elementor/frontend/after_register_scripts', [ self::class, 'register' ] );
		add_action( 'elementor/frontend/after_register_styles', [ self::class, 'register' ] );
		add_filter( 'script_loader_tag', [ self::class, 'defer' ], 10, 2 );
	}

	public static function register(): void {
		if ( wp_script_is( self::HANDLE, 'registered' ) ) {
			return;
		}
		$v = DARBAN_VERSION;
		wp_register_style( self::HANDLE, DARBAN_URL . 'assets/front/darban.css', [], $v );
		wp_register_style( self::HANDLE . '-font', false, [], $v );
		wp_add_inline_style( self::HANDLE . '-font', self::font_face() );
		wp_register_script( self::HANDLE, DARBAN_URL . 'assets/front/darban.js', [], $v, true );
		wp_add_inline_script( self::HANDLE, 'window.darban=' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	public static function enqueue( bool $font = false ): void {
		self::register();
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
		if ( $font ) {
			wp_enqueue_style( self::HANDLE . '-font' );
		}
		// فرمی که بعد از wp_head چاپ شده (شورت‌کد وسط محتوا) استایلش را در پابرگ می‌گیرد
		if ( did_action( 'wp_head' ) && ! did_action( 'wp_footer' ) && ! wp_style_is( self::HANDLE, 'done' ) ) {
			add_action( 'wp_footer', static fn() => wp_print_styles( [ self::HANDLE ] ), 1 );
		}
	}

	public static function font_face(): string {
		$url = esc_url( DARBAN_URL . 'assets/fonts/vazirmatn.woff2' );
		return '@font-face{font-family:Vazirmatn;src:url(' . $url . ') format("woff2-variations"),url(' . $url . ') format("woff2");font-weight:100 900;font-display:swap}';
	}

	public static function config(): array {
		return [
			'api'   => esc_url_raw( Rest::url() ),
			'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			'msg'   => [
				'phone'   => __( 'شمارهٔ موبایل را درست وارد کنید؛ مثل ۰۹۱۲۱۲۳۴۵۶۷', 'darban' ),
				'code'    => __( 'کد را کامل وارد کنید.', 'darban' ),
				'empty'   => __( 'این بخش را پر کنید.', 'darban' ),
				'net'     => __( 'ارتباط برقرار نشد؛ اینترنت را بررسی کنید و دوباره تلاش کنید.', 'darban' ),
				'show'    => __( 'نمایش رمز', 'darban' ),
				'hide'    => __( 'پنهان کردن رمز', 'darban' ),
				'sent'    => __( 'کد تازه فرستاده شد.', 'darban' ),
			],
		];
	}

	/** اسکریپت فرم هیچ‌وقت رندر را معطل نمی‌کند */
	public static function defer( string $tag, string $handle ): string {
		if ( self::HANDLE === $handle && false === strpos( $tag, ' defer' ) ) {
			$tag = str_replace( '<script ', '<script defer ', $tag );
		}
		return $tag;
	}
}
