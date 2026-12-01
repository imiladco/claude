<?php
namespace Tekto_Core\Suggest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تطبیق عنوان نوشته با محصولات — فقط از روی عنوان‌ها، یک بار برای هر
 * نوشته (نتیجه در متای نوشته ذخیره می‌شود؛ Finder فقط آن را می‌خواند).
 *
 *  1. عنوان نوشته → کلمه‌های کلیدی (یکدست‌سازی فارسی/عربی، ارقام، نیم‌فاصله،
 *     حذف کلمه‌های عمومی مثل «راهنمای خرید»، و جفت‌کلمه‌های چسبیده برای
 *     «مولتی متر» = «مولتی‌متر» = «مولتیمتر»).
 *  2. دسته‌های محصول: دسته‌ای که همهٔ کلمه‌های نامش در عنوان هست (از
 *     فهرست کش‌شدهٔ دسته‌ها، بدون کوئری).
 *  3. عنوان محصولات: یک کوئری سبک روی post_title فقط محصولات منتشرشده با
 *     طولانی‌ترین کلمه‌ها، امتیازدهی در PHP.
 *  4. مجموعهٔ نامزد = محصولات هم‌عنوان + محصولات موجودِ دسته‌های پیداشده
 *     (حداکثر POOL) — موجودی هنگام نمایش دوباره چک می‌شود.
 */
final class Matcher {

	public const VERSION = 1;
	public const POOL    = 40;

	private const CATS_CACHE = 'tk_suggest_cats_v1';

	private const STOP = [
		'و', 'در', 'به', 'از', 'با', 'برای', 'که', 'این', 'آن', 'را', 'تا', 'یا', 'های', 'ها', 'ای', 'هم', 'نیز', 'بر', 'یک', 'دو', 'سه',
		'چیست', 'چیه', 'چگونه', 'چطور', 'چرا', 'چه', 'کدام', 'کدوم', 'بهترین', 'راهنما', 'راهنمای', 'راهنمایی', 'خرید', 'انتخاب', 'مقایسه',
		'معرفی', 'نحوه', 'نحوهٔ', 'روش', 'روشهای', 'کار', 'استفاده', 'آموزش', 'کامل', 'جامع', 'جدید', 'سال', 'همه', 'نکته', 'نکات', 'تفاوت',
		'بررسی', 'مزایا', 'معایب', 'قیمت', 'مشخصات', 'ویژگی', 'ویژگیهای', 'انواع', 'نوع', 'کاربرد', 'کاربردهای', 'چند', 'است', 'هست', 'شود',
		'میشود', 'کنیم', 'کنید', 'باید', 'دارد', 'بیشتر', 'کمتر', 'بهتر', 'ارزان', 'حرفهای', 'مبتدی', 'ها', 'تر', 'ترین', 'vs', 'the', 'a', 'an',
		'of', 'and', 'or', 'for', 'to', 'in', 'on', 'how', 'best', 'what', 'is', 'with', 'review', 'guide',
	];

	/**
	 * محاسبه برای یک نوشته.
	 *
	 * @return array{pool:int[],cats:int[],products:int[],sig:string,at:int,v:int}
	 */
	public static function compute( \WP_Post $post ): array {
		$title  = (string) $post->post_title;
		$result = [ 'pool' => [], 'cats' => [], 'products' => [], 'sig' => self::signature( $title ), 'at' => time(), 'v' => self::VERSION ];

		$tokens = self::tokens( $title );
		if ( ! $tokens ) {
			return $result;
		}

		$result['cats']     = self::match_categories( $tokens );
		$result['products'] = self::match_products( $tokens );
		$result['pool']     = self::pool( $result['products'], $result['cats'] );

		return $result;
	}

	/** نتیجهٔ ذخیره‌شده هنوز برای همین عنوان است؟ */
	public static function signature( string $title ): string {
		return substr( md5( self::VERSION . '|' . implode( ' ', self::tokens( $title ) ) ), 0, 12 );
	}

	/* ---------------- متن ---------------- */

	public static function normalize( string $text ): string {
		$text = wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) );
		$text = strtr( $text, [
			'ي' => 'ی', 'ى' => 'ی', 'ئ' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه', 'أ' => 'ا', 'إ' => 'ا', 'ٱ' => 'ا', 'ؤ' => 'و',
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			"\u{200C}" => '', "\u{200D}" => '', "\u{064B}" => '', "\u{064C}" => '', "\u{064D}" => '', "\u{064E}" => '', "\u{064F}" => '',
			"\u{0650}" => '', "\u{0651}" => '', "\u{0652}" => '', 'ـ' => '',
		] );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		// «UNI-T»، «UT-139C»، «1.5» یکی شوند
		$text = (string) preg_replace( '/(?<=[\p{L}\p{N}])[\-_.\/](?=[\p{L}\p{N}])/u', '', $text );

		return trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $text ) );
	}

	/**
	 * کلمه‌های کلیدی یکتا + جفت‌های چسبیده (برای نیم‌فاصله و فاصله).
	 *
	 * @return string[]
	 */
	public static function tokens( string $text ): array {
		$words = array_values( array_filter( explode( ' ', self::normalize( $text ) ), static function ( $w ) {
			return self::len( $w ) >= 2 && ! in_array( $w, self::STOP, true );
		} ) );

		$out = $words;
		for ( $i = 0, $n = count( $words ) - 1; $i < $n; $i++ ) {
			$out[] = $words[ $i ] . $words[ $i + 1 ];
		}

		return array_values( array_unique( $out ) );
	}

	private static function len( string $s ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $s, 'UTF-8' ) : strlen( $s );
	}

	/* ---------------- دسته‌ها ---------------- */

	/** @return int[] دقیق‌ترین دسته‌ها (همهٔ کلمه‌های نام در عنوان)، حداکثر ۳ */
	public static function match_categories( array $tokens ): array {
		$hits = [];
		foreach ( self::categories() as $id => $cat ) {
			if ( ! $cat['t'] ) {
				continue;
			}
			$name_hit = ! array_diff( $cat['t'], $tokens ) || in_array( implode( '', $cat['t'] ), $tokens, true );
			$slug_hit = '' !== $cat['s'] && in_array( $cat['s'], $tokens, true );
			if ( $name_hit || $slug_hit ) {
				// دقیق‌تر = نام طولانی‌تر، بعد عمیق‌تر (زیردسته)
				$hits[ $id ] = self::len( implode( '', $cat['t'] ) ) * 10 + $cat['d'];
			}
		}
		arsort( $hits );

		return array_map( 'intval', array_slice( array_keys( $hits ), 0, 3 ) );
	}

	/**
	 * فهرست دسته‌های محصول، یکدست‌شده؛ تا ویرایش یک دسته کش می‌ماند.
	 *
	 * @return array<int,array{t:string[],s:string,d:int}>
	 */
	public static function categories(): array {
		$cached = get_transient( self::CATS_CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$out   = [];
		$terms = function_exists( 'taxonomy_exists' ) && taxonomy_exists( 'product_cat' )
			? get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 2000 ] )
			: [];
		$parents = [];
		foreach ( is_array( $terms ) ? $terms : [] as $t ) {
			$parents[ (int) $t->term_id ] = (int) $t->parent;
		}
		foreach ( is_array( $terms ) ? $terms : [] as $t ) {
			$depth = 0;
			for ( $p = (int) $t->parent; $p && $depth < 10; $p = $parents[ $p ] ?? 0 ) {
				$depth++;
			}
			$slug = self::normalize( urldecode( (string) $t->slug ) );
			$out[ (int) $t->term_id ] = [
				't' => array_values( array_filter( explode( ' ', self::normalize( (string) $t->name ) ), static function ( $w ) {
					return '' !== $w && ! in_array( $w, self::STOP, true );
				} ) ),
				's' => str_replace( ' ', '', $slug ),
				'd' => $depth,
			];
		}

		set_transient( self::CATS_CACHE, $out, WEEK_IN_SECONDS );

		return $out;
	}

	public static function flush_categories(): void {
		delete_transient( self::CATS_CACHE );
	}

	/* ---------------- محصولات ---------------- */

	/**
	 * محصولاتی که عنوانشان بیشترین کلمهٔ مشترک را دارد، حداکثر ۲۰.
	 * جفت چسبیده («مولتیمتر») دو کلمه حساب می‌شود؛ کافی است دو کلمه (یا
	 * همهٔ کلمه‌ها اگر عنوان یک کلمه دارد) مشترک باشد.
	 *
	 * @return int[]
	 */
	public static function match_products( array $tokens ): array {
		$pairs  = self::pairs( $tokens );
		$single = array_values( array_diff( $tokens, $pairs ) );
		$need   = min( 2, count( $single ) );
		if ( ! $need ) {
			return [];
		}

		$scores = [];
		foreach ( self::index() as $id => $title ) {
			$words = self::tokens( $title );
			$count = 0;
			$score = 0;
			foreach ( $single as $t ) {
				if ( in_array( $t, $words, true ) ) {
					$count++;
					$score += self::len( $t );
				}
			}
			foreach ( $pairs as $t ) {
				if ( in_array( $t, $words, true ) ) {
					$count += 2;
					$score += self::len( $t );
				}
			}
			if ( $count >= $need ) {
				$scores[ (int) $id ] = $score;
			}
		}
		arsort( $scores );

		return array_map( 'intval', array_slice( array_keys( $scores ), 0, 20 ) );
	}

	/** جفت‌های چسبیدهٔ ساخته‌شده در tokens() */
	private static function pairs( array $tokens ): array {
		$out = [];
		foreach ( $tokens as $t ) {
			foreach ( $tokens as $o ) {
				if ( $o !== $t && 0 === strpos( $t, $o ) && strlen( $t ) > strlen( $o ) && in_array( substr( $t, strlen( $o ) ), $tokens, true ) ) {
					$out[] = $t;
					break;
				}
			}
		}

		return array_values( array_unique( $out ) );
	}

	/* ---------------- فهرست عنوان محصولات ---------------- */

	private const INDEX = 'tk_suggest_index';

	/**
	 * عنوان یکدست‌شدهٔ محصولات منتشرشده (گزینهٔ بدون autoload). فقط هنگام
	 * محاسبهٔ یک نوشته خوانده می‌شود؛ با ذخیرهٔ هر محصول همان یک ردیف
	 * به‌روز می‌شود و ساخت کامل فقط یک بار با یک کوئری سبک است.
	 *
	 * @return array<int,string>
	 */
	public static function index(): array {
		$index = get_option( self::INDEX );
		if ( is_array( $index ) && ( $index['v'] ?? 0 ) === self::VERSION && is_array( $index['p'] ?? null ) ) {
			return $index['p'];
		}

		global $wpdb;
		$rows = isset( $wpdb ) ? (array) $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND post_password = ''" ) : []; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$list = [];
		foreach ( $rows as $row ) {
			$list[ (int) $row->ID ] = self::normalize( (string) $row->post_title );
		}
		update_option( self::INDEX, [ 'v' => self::VERSION, 'p' => $list ], false );

		return $list;
	}

	/** به‌روز کردن یک محصول در فهرست (ذخیره، انتشار، حذف) */
	public static function index_product( int $id ): void {
		$index = get_option( self::INDEX );
		if ( ! is_array( $index ) || ( $index['v'] ?? 0 ) !== self::VERSION ) {
			return; // هنوز ساخته نشده؛ اولین محاسبه کاملش می‌سازد
		}
		$post = get_post( $id );
		if ( $post && 'product' === $post->post_type && 'publish' === $post->post_status && '' === (string) $post->post_password ) {
			$index['p'][ $id ] = self::normalize( (string) $post->post_title );
		} else {
			unset( $index['p'][ $id ] );
		}
		update_option( self::INDEX, $index, false );
	}

	/** @return int[] */
	private static function pool( array $products, array $cats ): array {
		$pool = $products;
		if ( $cats && count( $pool ) < self::POOL ) {
			$more = get_posts( [
				'post_type'        => 'product',
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'posts_per_page'   => self::POOL,
				'no_found_rows'    => true,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => true,
				'tax_query'        => [ // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'AND',
					[ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $cats, 'include_children' => true ],
					Finder::visible_tax(),
				],
			] );
			$pool = array_merge( $pool, array_map( 'intval', (array) $more ) );
		}

		return array_slice( array_values( array_unique( $pool ) ), 0, self::POOL );
	}
}
