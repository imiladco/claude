<?php
namespace Tekto_Core\Support;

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
