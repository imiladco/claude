<?php
namespace Darban\Admin;

use Darban\Auth\Settings;
use Darban\Front\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * وزیرمتن برای کل پیشخوان وردپرس (گزینهٔ «پیشرفته»).
 *
 * فونت از داخل خود افزونه بارگذاری می‌شود؛ هیچ درخواستی به بیرون نمی‌رود.
 * فونت‌های آیکونی (dashicons، آیکون‌های المنتور و ووکامرس…) و ویرایشگرهای
 * کد دست نمی‌خورند؛ فقط متن.
 */
final class Font {

	public const HANDLE = 'darban-admin-font';

	public static function hook(): void {
		add_action( 'admin_enqueue_scripts', [ self::class, 'admin' ], 1 );
		add_action( 'enqueue_block_editor_assets', [ self::class, 'admin' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'admin_bar' ] );
	}

	public static function on(): bool {
		return Settings::on( 'admin_font' );
	}

	public static function admin(): void {
		if ( self::on() ) {
			self::print( true );
		}
	}

	/** نوار مدیریت در سایت، برای مدیری که پیشخوان را با وزیرمتن می‌بیند */
	public static function admin_bar(): void {
		if ( self::on() && is_admin_bar_showing() ) {
			self::print( false );
		}
	}

	private static function print( bool $admin ): void {
		if ( wp_style_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}
		wp_register_style( self::HANDLE, false, [], DARBAN_VERSION );
		wp_enqueue_style( self::HANDLE );
		wp_add_inline_style( self::HANDLE, Assets::font_face() . self::css( $admin ) );
	}

	/** قاعده‌ها؛ عمومی برای آزمون */
	public static function css( bool $admin = true ): string {
		$family = 'font-family:Vazirmatn,Tahoma,sans-serif!important';
		// هر چیزی که آیکون یا کد است کنار گذاشته می‌شود
		$skip = ':not([class*="dashicons"]):not([class*="icon"]):not([class*="eicon"]):not(.ab-icon):not(code):not(pre):not(kbd):not(samp):not(.CodeMirror *):not(.code-editor *):not(.cm-editor *)';
		$bar  = '#wpadminbar :is(a,span,div,li,input,label)' . $skip . '{' . $family . '}';
		if ( ! $admin ) {
			return $bar;
		}
		$text = 'body.wp-admin,body.wp-admin :is(h1,h2,h3,h4,h5,h6,p,a,span,div,label,th,td,li,dt,dd,input,select,option,textarea,button,strong,b,em,small,legend,caption,figcaption,summary)' . $skip;
		// ویرایشگر بلوک و رسانه بیرون از body.wp-admin هم رندر می‌شوند (پاپ‌اورها، مودال)
		$extra = ':is(.media-modal,.components-popover,.components-modal__frame,.block-editor,.interface-interface-skeleton) :is(h1,h2,h3,p,a,span,div,label,input,select,textarea,button)' . $skip;
		return $text . '{' . $family . '}' . $extra . '{' . $family . '}' . $bar;
	}
}
