<?php
namespace Tekto_Core\Widgets\Post_Showcase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کوئری مقالات: جدیدترین، از دسته/برچسب، انتخاب دستی یا مرتبط با نوشتهٔ فعلی.
 */
final class Query {

	/** @param int $current نوشتهٔ فعلی صفحه (۰ = نیست) */
	public static function args( Config $c, int $current = 0 ): array {
		$args = [
			'post_type'           => $c->post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => $c->count,
			'offset'              => $c->offset,
			'orderby'             => $c->orderby,
			'order'               => $c->order,
			'ignore_sticky_posts' => $c->ignore_sticky,
			'no_found_rows'       => true,
			'has_password'        => false,
		];

		if ( $c->exclude_current && $current ) {
			$args['post__not_in'] = [ $current ];
		}

		switch ( $c->source ) {
			case 'manual':
				if ( $c->manual_ids ) {
					$args['post_type']      = 'any';
					$args['post__in']       = array_values( array_diff( $c->manual_ids, $args['post__not_in'] ?? [] ) ) ?: [ 0 ];
					$args['orderby']        = 'post__in';
					$args['posts_per_page'] = min( count( $args['post__in'] ), $c->count );
					$args['offset']         = 0;
					unset( $args['post__not_in'] );
				}
				break;

			case 'terms':
				$tax = [];
				if ( $c->categories ) {
					$tax[] = [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $c->categories, 'include_children' => $c->include_children ];
				}
				if ( $c->tags ) {
					$tax[] = [ 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $c->tags ];
				}
				if ( count( $tax ) > 1 ) {
					$tax['relation'] = 'AND';
				}
				if ( $tax ) {
					$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery
				}
				break;

			case 'related':
				$related = self::related_terms( $current );
				if ( $related ) {
					$args['post_type'] = (string) get_post_type( $current );
					$args['tax_query'] = [ [ 'taxonomy' => $related[0], 'field' => 'term_id', 'terms' => $related[1] ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
				}
				break;
		}

		/**
		 * تغییر کوئری ویترین مقالات.
		 *
		 * @param array  $args
		 * @param Config $c
		 */
		return (array) apply_filters( 'tekto_core/post_showcase/query_args', $args, $c );
	}

	/** @return \WP_Post[] */
	public static function posts( Config $c, int $current = 0 ): array {
		$query = new \WP_Query( self::args( $c, $current ) );

		return array_values( array_filter( (array) $query->posts, static function ( $p ) {
			return $p instanceof \WP_Post;
		} ) );
	}

	/**
	 * دسته‌های نوشتهٔ فعلی (برای «مرتبط»): category برای نوشته، اولین
	 * طبقه‌بندی سلسله‌مراتبی برای پست‌تایپ‌های دیگر.
	 *
	 * @return array{0:string,1:int[]}|null
	 */
	private static function related_terms( int $current ): ?array {
		if ( ! $current ) {
			return null;
		}

		$type = (string) get_post_type( $current );
		$tax  = 'post' === $type ? 'category' : '';
		if ( '' === $tax ) {
			foreach ( (array) get_object_taxonomies( $type, 'objects' ) as $name => $object ) {
				if ( ! empty( $object->hierarchical ) && ! empty( $object->public ) ) {
					$tax = (string) $name;
					break;
				}
			}
		}

		$terms = '' !== $tax ? wp_get_post_terms( $current, $tax, [ 'fields' => 'ids' ] ) : [];

		return is_array( $terms ) && $terms ? [ $tax, array_map( 'intval', $terms ) ] : null;
	}
}
