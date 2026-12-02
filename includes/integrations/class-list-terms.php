<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فیلتر طبقه‌بندی‌های فهرست محصولات — پارامترهای pf_{کلید} در نشانی.
 *
 *  کلید     → طبقه‌بندی
 *  cat      → product_cat (دسته‌های اصلی)
 *  sub      → product_cat (زیر دسته‌ها)
 *  branch   → product_cat (شاخه‌ها: زیرِ زیر دسته‌ها)
 *  ship     → product_shipping_class (کلاس حمل؛ مثلاً «ارسال رایگان»)
 *  {tax}    → همان طبقه‌بندی محصول (برند، برچسب، ویژگی pa_*)
 *
 * سوییچ‌ها (مقدار ۱): pf_stock (فقط موجود)، pf_sale (تخفیف‌دار)،
 * pf_featured (ویژه). مثل بقیه با «و».
 *
 * مقدار: شناسهٔ ترم‌ها؛ «,» = یکی از این‌ها (OR)، «.» = همهٔ این‌ها (AND).
 * هر پارامتر یک شرط جدا در tax_query است، پس گروه‌ها با هم «و» می‌شوند
 * (و با جستجو، دستهٔ صفحه و بقیهٔ فیلترها). زیر دسته و شاخهٔ نامعتبر
 * (نه زیرِ دستهٔ صفحه/دستهٔ انتخاب‌شده) کنار گذاشته می‌شود.
 *
 * اعمال روی کوئری‌ها همان مسیر جستجو است (List_Search).
 */
final class List_Terms {

	public const PREFIX = 'pf_';
	public const CATS   = [ 'cat', 'sub', 'branch' ];
	public const FLAGS  = [ 'stock', 'sale', 'featured' ];
	/** متغیر کوئری «فقط تخفیف‌دار» (شرطش در List_Flags) */
	public const SALE_VAR = 'tk_sale';

	/** @var array|null کش درخواست */
	private static $cache = null;

	/** @var int|null دستهٔ صفحه از متغیرهای درخواست (پیش از آماده شدن get_queried_object) */
	private static $context = null;

	/** طبقه‌بندی یک کلید (یا '' برای کلید نامعتبر) */
	public static function taxonomy( string $key ): string {
		if ( in_array( $key, self::CATS, true ) ) {
			return 'product_cat';
		}
		if ( 'ship' === $key ) {
			return function_exists( 'taxonomy_exists' ) && ! taxonomy_exists( 'product_shipping_class' ) ? '' : 'product_shipping_class';
		}

		return in_array( $key, self::taxonomies(), true ) ? $key : '';
	}

	/** طبقه‌بندی‌های قابل فیلتر محصول (بدون نوع/نمایش/حمل) */
	public static function taxonomies(): array {
		$all = function_exists( 'get_object_taxonomies' ) ? (array) get_object_taxonomies( 'product' ) : [];

		return array_values( array_diff( $all, [ 'product_type', 'product_visibility', 'product_shipping_class' ] ) );
	}

	/**
	 * فیلترهای معتبر درخواست.
	 *
	 * @return array<string,array{taxonomy:string,ids:int[],and:bool}> کلید => شرط
	 */
	public static function requested( ?array $get = null ): array {
		if ( null === $get && null !== self::$cache ) {
			return self::$cache;
		}
		$source = null === $get ? $_GET : $get; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		$out    = [];

		foreach ( $source as $param => $raw ) {
			if ( ! is_string( $param ) || 0 !== strpos( $param, self::PREFIX ) ) {
				continue;
			}
			$key = substr( $param, strlen( self::PREFIX ) );
			if ( in_array( $key, self::FLAGS, true ) ) {
				if ( is_scalar( $raw ) && '1' === (string) $raw ) {
					$out[ $key ] = [ 'taxonomy' => '', 'ids' => [], 'and' => false, 'flag' => true ];
				}
				continue;
			}
			$tax = self::taxonomy( $key );
			if ( '' === $tax ) {
				continue;
			}
			$raw = is_array( $raw ) ? implode( ',', array_filter( $raw, 'is_scalar' ) ) : ( is_scalar( $raw ) ? (string) $raw : '' );
			$and = false !== strpos( $raw, '.' ) && false === strpos( $raw, ',' );
			$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', preg_split( '/[,.\s]+/', $raw ) ) ) ) ), 0, 30 );
			$ids = array_values( array_filter( $ids, static function ( $id ) use ( $tax ) {
				$t = get_term( $id, $tax );
				return $t && ! is_wp_error( $t );
			} ) );
			if ( $ids ) {
				$out[ $key ] = [ 'taxonomy' => $tax, 'ids' => $ids, 'and' => $and ];
			}
		}

		$out = self::valid_hierarchy( $out );
		if ( null === $get ) {
			self::$cache = $out;
		}

		return $out;
	}

	public static function reset(): void {
		self::$cache   = null;
		self::$context = null;
	}

	/**
	 * فیلتر request پیش از کوئری اجرا می‌شود و get_queried_object هنوز
	 * چیزی ندارد؛ دستهٔ صفحه از همان متغیرها (product_cat=slug یا مسیر).
	 */
	public static function context_from_vars( array $vars ): void {
		$slug = isset( $vars['product_cat'] ) && is_string( $vars['product_cat'] ) ? $vars['product_cat'] : '';
		if ( '' === $slug ) {
			return;
		}
		$parts = array_filter( explode( '/', $slug ) );
		$term  = get_term_by( 'slug', sanitize_title( (string) end( $parts ) ), 'product_cat' );
		self::$context = $term && ! is_wp_error( $term ) ? (int) $term->term_id : 0;
		self::$cache   = null;
	}

	/**
	 * زیر دسته باید زیرِ دستهٔ صفحه یا دسته‌های اصلی انتخاب‌شده باشد و شاخه
	 * زیرِ زیر دسته‌های انتخاب‌شده (اگر هست)؛ وگرنه از فیلتر می‌افتد
	 * (مثلاً بعد از برداشتن دستهٔ اصلی).
	 */
	private static function valid_hierarchy( array $out ): array {
		$context = self::context_term();
		$parents = isset( $out['cat'] ) ? $out['cat']['ids'] : ( $context ? [ $context ] : [] );
		if ( isset( $out['sub'] ) && $parents ) {
			$out['sub']['ids'] = array_values( array_filter( $out['sub']['ids'], static function ( $id ) use ( $parents ) {
				return self::under( $id, $parents );
			} ) );
			if ( ! $out['sub']['ids'] ) {
				unset( $out['sub'] );
			}
		}
		$parents = isset( $out['sub'] ) ? $out['sub']['ids'] : $parents;
		if ( isset( $out['branch'] ) && $parents ) {
			$out['branch']['ids'] = array_values( array_filter( $out['branch']['ids'], static function ( $id ) use ( $parents ) {
				return self::under( $id, $parents );
			} ) );
			if ( ! $out['branch']['ids'] ) {
				unset( $out['branch'] );
			}
		}

		return $out;
	}

	/** ترم زیرِ (نوه/نتیجهٔ) یکی از این دسته‌هاست؟ */
	public static function under( int $id, array $parents ): bool {
		$ancestors = function_exists( 'get_ancestors' ) ? (array) get_ancestors( $id, 'product_cat', 'taxonomy' ) : [];

		return (bool) array_intersect( array_map( 'intval', $ancestors ), array_map( 'intval', $parents ) );
	}

	/** دستهٔ محصولِ صفحه (در صفحهٔ دسته) */
	public static function context_term(): int {
		$object = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( is_object( $object ) && isset( $object->term_id, $object->taxonomy ) ) {
			return 'product_cat' === $object->taxonomy ? (int) $object->term_id : 0;
		}

		return (int) self::$context;
	}

	/**
	 * شرط‌های tax_query.
	 *
	 * @param string $except کلیدی که حساب نشود (برای شمارش گزینه‌های خودِ آن گروه)
	 */
	public static function clauses( string $except = '', ?array $filters = null ): array {
		$out = [];
		foreach ( $filters ?? self::requested() as $key => $f ) {
			if ( $key === $except ) {
				continue;
			}
			if ( ! empty( $f['flag'] ) ) {
				if ( 'stock' === $key ) {
					$out[] = [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'outofstock' ], 'operator' => 'NOT IN' ];
				} elseif ( 'featured' === $key ) {
					$out[] = [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'featured' ], 'operator' => 'IN' ];
				}
				continue; // sale: متغیر کوئری (vars)
			}
			$out[] = [
				'taxonomy'         => $f['taxonomy'],
				'field'            => 'term_id',
				'terms'            => $f['ids'],
				'operator'         => $f['and'] ? 'AND' : 'IN',
				// «همه» با زیرشاخه‌ها یعنی محصول در همهٔ زیرشاخه‌ها؛ فقط برای «یکی از»
				'include_children' => ! $f['and'],
			];
		}

		return $out;
	}

	/** شرط‌هایی که tax_query نیستند (متغیر کوئری)؛ همان مسیر همهٔ کوئری‌ها */
	public static function vars( string $except = '' ): array {
		$f = self::requested();

		return isset( $f['sale'] ) && 'sale' !== $except ? [ self::SALE_VAR => 1 ] : [];
	}

	/**
	 * افزودن شرط‌ها به tax_query موجود (با «و»)، به‌صورت یک گروه تودرتو.
	 *
	 * تودرتو عمداً: وردپرس «دستهٔ صفحه» (queried object، عنوان، بردکرامپ،
	 * is_tax) را از شرط‌های سطح اول tax_query می‌سازد؛ شرط «زیر دسته» در
	 * سطح اول، زیر دسته را دستهٔ صفحه می‌کرد.
	 */
	public static function merge( $tax_query, array $clauses ): array {
		$tax_query = is_array( $tax_query ) ? $tax_query : [];
		if ( ! $clauses ) {
			return $tax_query;
		}
		$tax_query[]           = array_merge( [ 'relation' => 'AND' ], array_values( $clauses ) );
		$tax_query['relation'] = 'AND';

		return $tax_query;
	}
}
