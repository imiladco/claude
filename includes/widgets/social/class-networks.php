<?php
namespace Tekto_Core\Widgets\Social;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فهرست شبکه‌ها: نام، آیکون (بر پایهٔ Tabler Icons، MIT)، رنگ برند،
 * ساختن لینک پروفایل از شناسه و لینک اشتراک‌گذاری صفحه.
 *
 * شناسه می‌تواند نام کاربری، شماره یا لینک کامل باشد؛ لینک کامل دست
 * نمی‌خورد.
 */
final class Networks {

	public const CUSTOM = 'custom';

	/** دکمهٔ ذخیره در علاقه‌مندی‌ها (Products\Wishlist) */
	public const SAVE = 'save';

	/** آیکون حالت ذخیره‌شده (توپر) */
	private const SAVED_PATH = '<path d="M18 7v14l-6-4l-6 4V7a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4z" fill="currentColor"/>';

	/**
	 * key => [نام, path آیکون, رنگ برند, الگوی پروفایل ({v} = شناسه), الگوی اشتراک ({u} نشانی، {t} عنوان) یا '']
	 */
	private const LIST = [
		'instagram' => [ 'اینستاگرام', '<path d="M4 8a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0-6 0"/><path d="M16.5 7.5v.01"/>', '#e4405f', 'https://instagram.com/{v}', '' ],
		'whatsapp'  => [ 'واتساپ', '<path d="M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21"/><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"/>', '#25d366', 'https://wa.me/{v}', 'https://wa.me/?text={t}%20{u}' ],
		'telegram'  => [ 'تلگرام', '<path d="M15 10l-4 4l6 6l4-16l-18 7l4 2l2 6l3-4"/>', '#26a5e4', 'https://t.me/{v}', 'https://t.me/share/url?url={u}&text={t}' ],
		'facebook'  => [ 'فیسبوک', '<path d="M4 8a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M16 7.5h-1.5a2.5 2.5 0 0 0-2.5 2.5v10"/><path d="M9.5 12.5h5.5"/>', '#1877f2', 'https://facebook.com/{v}', 'https://www.facebook.com/sharer/sharer.php?u={u}' ],
		'x'         => [ 'ایکس (توییتر)', '<path d="M4 4l11.733 16H20L8.267 4z"/><path d="M4 20l6.768-6.768m2.46-2.46L20 4"/>', '#000000', 'https://x.com/{v}', 'https://x.com/intent/post?url={u}&text={t}' ],
		'linkedin'  => [ 'لینکدین', '<path d="M8 11v5"/><path d="M8 8v.01"/><path d="M12 16v-5"/><path d="M16 16v-3a2 2 0 1 0-4 0"/><path d="M3 7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4z"/>', '#0a66c2', 'https://linkedin.com/in/{v}', 'https://www.linkedin.com/sharing/share-offsite/?url={u}' ],
		'youtube'   => [ 'یوتیوب', '<path d="M2 8a4 4 0 0 1 4-4h12a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><path d="M10 9l5 3l-5 3z"/>', '#ff0000', 'https://youtube.com/@{v}', '' ],
		'tiktok'    => [ 'تیک‌تاک', '<path d="M21 7.917v4.034a9.948 9.948 0 0 1-5-1.951v4.5a6.5 6.5 0 1 1-8-6.326v4.326a2.5 2.5 0 1 0 4 2V3h4.083A6.005 6.005 0 0 0 21 7.917z"/>', '#000000', 'https://tiktok.com/@{v}', '' ],
		'pinterest' => [ 'پینترست', '<path d="M8 20l4-9"/><path d="M10.7 14c.437 1.263 1.43 2 2.55 2c2.071 0 3.75-1.554 3.75-4a5 5 0 1 0-9.7 1.7"/><path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0-18 0"/>', '#bd081c', 'https://pinterest.com/{v}', 'https://pinterest.com/pin/create/button/?url={u}&description={t}' ],
		'threads'   => [ 'تردز', '<path d="M19 7.5c-1.333-3-3.667-4.5-7-4.5c-5 0-8 2.5-8 9s3.5 9 8 9s7-3 7-5s-1-5-7-5c-2.5 0-3 1.25-3 2.5C9 15 10 16 12 16c2.5 0 4-2 4-4.5c0-3.5-1.5-4.5-4-4.5c-1.5 0-2.5.5-3 1.5"/>', '#000000', 'https://threads.net/@{v}', '' ],
		'eitaa'     => [ 'ایتا', '<path d="M8 9h8"/><path d="M8 13h6"/><path d="M18 4a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3h-5l-5 3v-3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h12z"/>', '#ef7f1a', 'https://eitaa.com/{v}', '' ],
		'bale'      => [ 'بله', '<path d="M3 20l1.3-3.9C1.976 12.663 2.874 8.228 6.4 5.726c3.526-2.501 8.59-2.296 11.845.48c3.255 2.777 3.695 7.266 1.029 10.501C16.608 19.942 11.659 20.922 7.7 19L3 20"/><path d="M9 12l2 2l4-4"/>', '#3ac4a6', 'https://ble.ir/{v}', '' ],
		'rubika'    => [ 'روبیکا', '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 8l4 2.25v4.5L12 17l-4-2.25v-4.5z"/>', '#7b3fe4', 'https://rubika.ir/{v}', '' ],
		'aparat'    => [ 'آپارات', '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0-18 0"/><path d="M10 9l5 3l-5 3z"/>', '#ed145b', 'https://aparat.com/{v}', '' ],
		'phone'     => [ 'تلفن', '<path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>', '#0c090c', 'tel:{v}', '' ],
		'email'     => [ 'ایمیل', '<path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z"/><path d="M3 7l9 6l9-6"/>', '#0c090c', 'mailto:{v}', 'mailto:?subject={t}&body={u}' ],
		'website'   => [ 'وب‌سایت', '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0-18 0"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18"/><path d="M12.5 3a17 17 0 0 1 0 18"/>', '#0c090c', '{v}', '' ],
		'location'  => [ 'نشانی روی نقشه', '<path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0-6 0"/><path d="M17.657 16.657L13.414 20.9a2 2 0 0 1-2.827 0l-4.244-4.243a8 8 0 1 1 11.314 0z"/>', '#0c090c', '{v}', '' ],
		'copy'      => [ 'کپی لینک', '<path d="M9 15l6-6"/><path d="M11 6l.463-.536a5 5 0 0 1 7.071 7.072L18 13"/><path d="M13 18l-.397.534a5.068 5.068 0 0 1-7.127 0a4.972 4.972 0 0 1 0-7.071L6 11"/>', '#0c090c', '', 'copy' ],
		'save'      => [ 'ذخیره', '<path d="M18 7v14l-6-4l-6 4V7a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4z"/>', '#0c090c', '', 'save' ],
		'share'     => [ 'اشتراک‌گذاری', '<path d="M3 12a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/><path d="M15 6a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/><path d="M15 18a3 3 0 1 0 6 0a3 3 0 1 0-6 0"/><path d="M8.7 10.7l6.6-3.4"/><path d="M8.7 13.3l6.6 3.4"/>', '#0c090c', '', 'native' ],
	];

	private const SVG_OPEN = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">';

	public static function exists( string $key ): bool {
		return isset( self::LIST[ $key ] ) || self::CUSTOM === $key;
	}

	/** @return array<string,string> key => نام (برای کنترل انتخاب) */
	public static function options( bool $with_share_actions = true ): array {
		$out = [];
		foreach ( self::LIST as $key => $row ) {
			if ( $with_share_actions || '' !== $row[3] || self::SAVE === $key ) {
				$out[ $key ] = $row[0];
			}
		}

		return $out + [ self::CUSTOM => 'سفارشی' ];
	}

	public static function label( string $key ): string {
		return self::LIST[ $key ][0] ?? '';
	}

	public static function svg( string $key ): string {
		return isset( self::LIST[ $key ] ) ? self::SVG_OPEN . self::LIST[ $key ][1] . '</svg>' : '';
	}

	public static function saved_svg(): string {
		return self::SVG_OPEN . self::SAVED_PATH . '</svg>';
	}

	public static function brand( string $key ): string {
		return self::LIST[ $key ][2] ?? '';
	}

	/** شبکه‌هایی که اشتراک‌گذاری دارند (برای کنترل‌ها و تست) */
	public static function shareable(): array {
		return array_keys( array_filter( self::LIST, static function ( $row ) {
			return '' !== $row[4];
		} ) );
	}

	/** «copy»، «native» یا «save» برای دکمه‌ها، وگرنه '' */
	public static function action( string $key ): string {
		$share = self::LIST[ $key ][4] ?? '';

		return in_array( $share, [ 'copy', 'native', 'save' ], true ) ? $share : '';
	}

	/**
	 * لینک پروفایل از شناسه / شماره / لینک کامل.
	 *
	 * @param string $message پیام آماده برای واتساپ
	 */
	public static function profile_url( string $key, string $value, string $message = '' ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '#^(https?:)?//#i', $value ) || preg_match( '#^(tel|mailto|sms|geo):#i', $value ) ) {
			return $value;
		}

		if ( self::CUSTOM === $key || ! isset( self::LIST[ $key ] ) ) {
			return preg_match( '#^[\w.-]+\.[a-z]{2,}(/.*)?$#i', $value ) ? 'https://' . $value : $value;
		}

		switch ( $key ) {
			case 'whatsapp':
				$value = self::phone( $value, true );
				$url   = 'https://wa.me/' . $value;
				return '' !== $message ? $url . '?text=' . rawurlencode( $message ) : $url;
			case 'phone':
				return 'tel:' . self::phone( $value, false );
			case 'email':
				return 'mailto:' . $value;
			case 'website':
			case 'location':
				return preg_match( '#^[\w.-]+\.[a-z]{2,}#i', $value ) ? 'https://' . $value : $value;
			case 'linkedin':
				$value = ltrim( $value, '@/' );
				return 0 === strpos( $value, 'company/' ) || 0 === strpos( $value, 'in/' ) ? 'https://linkedin.com/' . $value : 'https://linkedin.com/in/' . $value;
		}

		return str_replace( '{v}', rawurlencode( ltrim( $value, '@' ) ), self::LIST[ $key ][3] );
	}

	/** لینک اشتراک صفحه؛ '' اگر این شبکه اشتراک ندارد یا دکمه است */
	public static function share_url( string $key, string $url, string $title ): string {
		$pattern = self::LIST[ $key ][4] ?? '';
		if ( '' === $pattern || self::action( $key ) ) {
			return '';
		}

		return str_replace( [ '{u}', '{t}' ], [ rawurlencode( $url ), rawurlencode( $title ) ], $pattern );
	}

	/**
	 * شماره: ارقام فارسی/عربی → لاتین، فقط رقم و +؛ برای واتساپ بدون + و
	 * شمارهٔ ایرانی ۰۹… → ۹۸۹…
	 */
	public static function phone( string $value, bool $international ): string {
		$value = strtr( $value, [
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		] );
		$value = preg_replace( '/[^\d+]/', '', $value );

		if ( ! $international ) {
			return $value;
		}

		$value = ltrim( $value, '+' );
		if ( 0 === strpos( $value, '00' ) ) {
			$value = substr( $value, 2 );
		} elseif ( preg_match( '/^09\d{9}$/', $value ) ) {
			$value = '98' . substr( $value, 1 );
		}

		return $value;
	}
}
