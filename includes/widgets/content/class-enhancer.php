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

	/** @param int $featured شناسهٔ تصویر شاخص مطلب (۰ = ندارد) */
	public static function apply( string $html, Config $c, int $featured = 0 ): string {
		if ( $c->skip_featured && $featured ) {
			$html = self::without_image( $html, $featured );
		}

		if ( $c->words > 0 ) {
			return wpautop( esc_html( wp_trim_words( wp_strip_all_tags( $html ), $c->words, '…' ) ) );
		}

		if ( $c->table_scroll ) {
			$html = self::tables( $html, $c->table_cards );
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

	/**
	 * هر <table> داخل div.tk-ct__table (اسکرول افقی)، و کنارش نسخهٔ موبایل:
	 * هر ستون یک کارت (div.tk-ct__cards). CSS هر دستگاه یکی را نشان می‌دهد؛
	 * نسخهٔ پنهان display:none است و صفحه‌خوان هم آن را نمی‌خواند.
	 */
	public static function tables( string $html, bool $cards = true ): string {
		return (string) preg_replace_callback( '#<table\b.*?</table>#is', static function ( $m ) use ( $cards ) {
			$table = '<div class="tk-ct__table" tabindex="0">' . $m[0] . '</div>';
			$alt   = $cards ? self::cards( $m[0] ) : '';

			return '' !== $alt ? '<div class="tk-ct__tbl has-cards">' . $table . $alt . '</div>' : $table;
		}, $html );
	}

	/**
	 * جدول → کارت‌های ستونی. ردیف اول (سرستون) سرِ کارت‌ها می‌شود. جدول با
	 * colspan/rowspan یا ردیف‌های نابرابر کارت نمی‌گیرد (همان اسکرول می‌ماند).
	 */
	public static function cards( string $table ): string {
		if ( preg_match( '#\s(colspan|rowspan)=#i', $table ) ) {
			return '';
		}

		preg_match_all( '#<tr\b[^>]*>(.*?)</tr>#is', $table, $rows );
		$matrix = [];
		$heads  = [];
		foreach ( $rows[1] as $i => $row ) {
			preg_match_all( '#<(th|td)\b[^>]*>(.*?)</\1>#is', $row, $cells );
			if ( ! $cells[2] ) {
				continue;
			}
			$all_th   = ! array_diff( array_map( 'strtolower', $cells[1] ), [ 'th' ] );
			$matrix[] = [ 'head' => 0 === count( $matrix ) && ( $all_th || false !== stripos( $table, '<thead' ) ), 'cells' => $cells[2] ];
		}

		if ( count( $matrix ) < 2 ) {
			return '';
		}
		$cols = count( $matrix[0]['cells'] );
		foreach ( $matrix as $row ) {
			if ( count( $row['cells'] ) !== $cols ) {
				return '';
			}
		}

		$has_head = $matrix[0]['head'];
		$body     = $has_head ? array_slice( $matrix, 1 ) : $matrix;
		$out      = '<div class="tk-ct__cards" style="--tk-ct-rows:' . ( count( $body ) + ( $has_head ? 1 : 0 ) ) . '" tabindex="0">';

		for ( $col = 0; $col < $cols; $col++ ) {
			$out .= '<div class="tk-ct__card">';
			if ( $has_head ) {
				$out .= '<div class="tk-ct__card-head">' . $matrix[0]['cells'][ $col ] . '</div>';
			}
			foreach ( $body as $row ) {
				$out .= '<div class="tk-ct__card-cell">' . $row['cells'][ $col ] . '</div>';
			}
			$out .= '</div>';
		}

		return $out . '</div><div class="tk-ct__dots" aria-hidden="true"></div>';
	}

	/**
	 * تصویر شاخص را از داخل محتوا حذف کن (تکراری با تصویر بالای صفحه):
	 * با کلاس wp-image-{id} یا نام فایلش (هر اندازه)، همراه figure/لینک/پاراگراف دورش.
	 */
	public static function without_image( string $html, int $id ): string {
		$file = function_exists( 'get_attached_file' ) ? (string) get_attached_file( $id ) : '';
		$base = '' !== $file ? preg_quote( pathinfo( $file, PATHINFO_FILENAME ), '#' ) : '';
		$img  = '<img\b[^>]*(?:wp-image-' . $id . '\b' . ( '' !== $base ? '|/' . $base . '(?:-\d+x\d+)?(?:-scaled)?\.[a-z0-9]+' : '' ) . ')[^>]*>';

		// figure که همین تصویر را دارد (بلوک تصویر)، بعد لینک/پاراگرافِ فقط-تصویر، بعد خودِ img
		$html = (string) preg_replace( '#<figure\b(?:(?!</figure>).)*?' . $img . '(?:(?!</figure>).)*</figure>\s*#is', '', $html );
		$html = (string) preg_replace( '#<p>\s*(?:<a\b[^>]*>\s*)?' . $img . '\s*(?:</a>\s*)?</p>\s*#is', '', $html );

		return (string) preg_replace( '#(?:<a\b[^>]*>\s*)?' . $img . '(?:\s*</a>)?#is', '', $html );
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
