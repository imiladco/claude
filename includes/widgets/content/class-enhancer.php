<?php
namespace Tekto_Core\Widgets\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بهبودهای کوچک خروجی، بدون DOM سنگین (متن فارسی و تگ‌های HTML5 با
 * DOMDocument خراب می‌شوند):
 *  - جدول داخل قاب اسکرول‌شونده (جدول عریض در موبایل صفحه را نمی‌شکند)؛
 *  - شناسه برای تیترها (لینک مستقیم به بخش، فهرست مطالب)؛
 *  - لینک‌های بیرونی در تب جدید با rel امن؛
 *  - بارگذاری تنبل تصاویری که ندارند؛
 *  - کوتاه کردن به تعداد کلمه.
 */
final class Enhancer {

	public static function apply( string $html, Config $c ): string {
		if ( $c->words > 0 ) {
			return wpautop( esc_html( wp_trim_words( wp_strip_all_tags( $html ), $c->words, '…' ) ) );
		}

		if ( $c->table_scroll ) {
			$html = self::tables( $html );
		}
		if ( $c->heading_ids ) {
			$html = self::heading_ids( $html );
		}
		if ( $c->external_new_tab ) {
			$html = self::external_links( $html );
		}
		if ( $c->lazy_images ) {
			$html = preg_replace( '#<img(?![^>]*\sloading=)#i', '<img loading="lazy"', $html );
		}

		return $html;
	}

	/** هر <table> (جز جدول‌های تودرتو) داخل div.tk-ct__table */
	public static function tables( string $html ): string {
		return (string) preg_replace_callback( '#<table\b.*?</table>#is', static function ( $m ) {
			return '<div class="tk-ct__table" tabindex="0">' . $m[0] . '</div>';
		}, $html );
	}

	/** شناسهٔ یکتا برای h2 تا h4 که شناسه ندارند (از متن تیتر) */
	public static function heading_ids( string $html ): string {
		$used = [];
		preg_match_all( '#\sid=(["\'])([^"\']+)\1#i', $html, $existing );
		foreach ( $existing[2] as $id ) {
			$used[ $id ] = true;
		}

		return (string) preg_replace_callback( '#<(h[2-4])(\s[^>]*)?>(.*?)</\1>#is', static function ( $m ) use ( &$used ) {
			$attrs = $m[2] ?? '';
			if ( preg_match( '#\sid=#i', $attrs ) ) {
				return $m[0];
			}
			$text = trim( html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES, 'UTF-8' ) );
			$slug = self::slug( $text );
			if ( '' === $slug ) {
				$slug = 'section';
			}
			$id = $slug;
			for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
				$id = $slug . '-' . $i;
			}
			$used[ $id ] = true;

			return '<' . $m[1] . $attrs . ' id="' . esc_attr( $id ) . '">' . $m[3] . '</' . $m[1] . '>';
		}, $html );
	}

	/** نامک خوانا با حروف فارسی (ارقام فارسی → لاتین، فاصله → خط تیره) */
	public static function slug( string $text ): string {
		$text = strtr( $text, [ '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ] );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$text = preg_replace( '/[^\p{L}\p{N}\x{200C}]+/u', '-', $text );
		$text = trim( (string) preg_replace( '/-+/', '-', $text ), '-' );

		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 60, 'UTF-8' ) : substr( $text, 0, 60 );
	}

	/** لینک به دامنهٔ دیگر: تب جدید و rel="noopener noreferrer" (اگر خودش تعیین نکرده) */
	public static function external_links( string $html ): string {
		$home = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		return (string) preg_replace_callback( '#<a\s([^>]*href=(["\'])(https?:)?//([^/"\']+)[^"\']*\2[^>]*)>#i', static function ( $m ) use ( $home ) {
			$host = strtolower( $m[4] );
			if ( '' === $home || $host === strtolower( $home ) || preg_match( '#\starget=#i', $m[1] ) ) {
				return $m[0];
			}
			$attrs = $m[1] . ' target="_blank"';
			$attrs = preg_match( '#\srel=#i', ' ' . $m[1] ) ? $attrs : $attrs . ' rel="noopener noreferrer"';

			return '<a ' . $attrs . '>';
		}, $html );
	}
}
