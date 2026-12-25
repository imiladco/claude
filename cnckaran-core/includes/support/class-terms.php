<?php
namespace Cnckaran_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * گزینه‌های ترم برای کنترل‌های انتخاب (SELECT2 جست‌وجوپذیر).
 *
 * همهٔ ترم‌ها، بدون سقف، به ترتیب درخت و با مسیر کامل («لوازم برقی ›
 * ابزار › انبردست») تا زیرشاخه‌های هم‌نام از هم تشخیص داده شوند و
 * جست‌وجو روی نام والد هم کار کند.
 */
final class Terms {

	/** @return array<int,string> شناسه => «مسیر (تعداد)» */
	public static function hierarchical_options( string $taxonomy ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return [];
		}

		$terms = get_terms( [
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'number'     => 0,
			'orderby'    => 'name',
		] );

		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return [];
		}

		return self::build( $terms );
	}

	/**
	 * گزینه‌ها فقط برای پنل ویرایشگر لازم‌اند؛ روی سایت خواندن همهٔ ترم‌ها در
	 * هر بارگذاری صفحه بیهوده است (المنتور آنجا هم کنترل‌ها را ثبت می‌کند).
	 */
	public static function editor_options( string $taxonomy ): array {
		return is_admin() ? self::hierarchical_options( $taxonomy ) : [];
	}

	/** طبقه‌بندی‌های محصول که برای فیلتر و برچسب معنا دارند (ویژگی، برچسب، برند…) */
	public static function product_taxonomies(): array {
		$out = [];
		foreach ( get_object_taxonomies( 'product', 'objects' ) as $name => $taxonomy ) {
			if ( ! in_array( $name, [ 'product_cat', 'product_type', 'product_visibility', 'product_shipping_class' ], true ) ) {
				$out[ $name ] = (string) ( $taxonomy->labels->singular_name ?? $taxonomy->label );
			}
		}

		return $out;
	}

	/** @return array<int,string> ترم‌های همهٔ آن طبقه‌بندی‌ها: شناسه => «وضعیت › نو (۱۲)» */
	public static function product_term_options(): array {
		if ( ! is_admin() ) {
			return [];
		}

		$out = [];
		foreach ( self::product_taxonomies() as $taxonomy => $label ) {
			foreach ( self::hierarchical_options( $taxonomy ) as $id => $name ) {
				$out[ $id ] = $label . ' › ' . $name;
			}
		}

		return $out;
	}

	/** ترمِ قابل فیلتر، یا null اگر شناسه نامعتبر یا از طبقه‌بندی دیگری باشد */
	public static function product_term( int $id ): ?\WP_Term {
		$term = $id > 0 ? get_term( $id ) : null;

		return $term instanceof \WP_Term && isset( self::product_taxonomies()[ $term->taxonomy ] ) ? $term : null;
	}

	/**
	 * درخت ترم‌ها → فهرست مسطح به ترتیب درخت. جدا تا بدون وردپرس تست شود.
	 *
	 * @param object[] $terms با term_id، parent، name، count
	 * @return array<int,string>
	 */
	public static function build( array $terms ): array {
		$children = [];
		$ids      = [];
		foreach ( $terms as $term ) {
			$ids[ (int) $term->term_id ] = true;
		}
		foreach ( $terms as $term ) {
			// والدی که در فهرست نیست (مثلاً حذف‌شده) = ریشه
			$parent                = isset( $ids[ (int) $term->parent ] ) ? (int) $term->parent : 0;
			$children[ $parent ][] = $term;
		}

		$out  = [];
		$walk = static function ( int $parent, string $path, array $seen ) use ( &$walk, &$out, $children ) {
			foreach ( $children[ $parent ] ?? [] as $term ) {
				$id = (int) $term->term_id;
				if ( isset( $seen[ $id ] ) ) {
					continue; // دادهٔ خراب با حلقه
				}
				$label      = ( '' !== $path ? $path . ' › ' : '' ) . html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' );
				$out[ $id ] = $label . ' (' . (int) $term->count . ')';
				$walk( $id, $label, $seen + [ $id => true ] );
			}
		};
		$walk( 0, '', [] );

		return $out;
	}
}
