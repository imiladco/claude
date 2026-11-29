<?php
namespace Tekto_Core\Widgets\Brands;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * برندهای فروشگاه: کدام تکسونومی، کدام ترم‌ها، چه تصویری، چه لینکی.
 *
 * ووکامرس از نسخهٔ ۹٫۶ برند را خودش دارد (product_brand، تصویر در متای
 * thumbnail_id). سایت‌هایی که هنوز افزونهٔ برند جدا دارند هم پوشش داده
 * می‌شوند (Perfect Brands: pwb-brand، YITH: yith_product_brand).
 */
final class Brands_Source {

	/** تکسونومی => کلیدهای متای تصویر، به ترتیب اولویت */
	public const TAXONOMIES = [
		'product_brand'      => [ 'thumbnail_id' ],
		'pwb-brand'          => [ 'pwb_brand_image', 'thumbnail_id' ],
		'yith_product_brand' => [ 'thumbnail_id', 'yith_woocommerce_brand_thumbnail_id' ],
	];

	public const ORDER_NAME     = 'name';
	public const ORDER_COUNT    = 'count';
	public const ORDER_SELECTED = 'selected';

	/** اولین تکسونومی برندی که در این سایت ثبت شده؛ رشتهٔ خالی یعنی هیچ */
	public static function taxonomy(): string {
		foreach ( array_keys( self::TAXONOMIES ) as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				return $taxonomy;
			}
		}

		return '';
	}

	/**
	 * @return array<int,array{id:int,name:string,slug:string,image:int,url:string,count:int}>
	 */
	public static function items( Config $c ): array {
		$taxonomy = self::taxonomy();
		if ( '' === $taxonomy ) {
			return [];
		}

		$args = [
			'taxonomy'   => $taxonomy,
			'hide_empty' => $c->hide_empty,
			'number'     => 0,
		];

		if ( $c->brands ) {
			$args['include'] = $c->brands;
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return [];
		}

		$items = [];
		foreach ( $terms as $term ) {
			$image = self::image_id( $taxonomy, (int) $term->term_id );
			if ( $c->only_with_logo && ! $image ) {
				continue;
			}

			$items[] = [
				'id'    => (int) $term->term_id,
				'name'  => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
				'slug'  => (string) $term->slug,
				'image' => $image,
				'url'   => self::url( $c, $term ),
				'count' => (int) $term->count,
			];
		}

		$items = self::sort( $items, $c->order, $c->brands );

		return $c->limit > 0 ? array_slice( $items, 0, $c->limit ) : $items;
	}

	/** جدا از items تا بدون وردپرس تست شود */
	public static function sort( array $items, string $order, array $selected = [] ): array {
		if ( self::ORDER_SELECTED === $order && $selected ) {
			$pos = array_flip( $selected );
			usort( $items, static function ( $a, $b ) use ( $pos ) {
				return ( $pos[ $a['id'] ] ?? PHP_INT_MAX ) <=> ( $pos[ $b['id'] ] ?? PHP_INT_MAX );
			} );
		} elseif ( self::ORDER_COUNT === $order ) {
			usort( $items, static function ( $a, $b ) {
				return $b['count'] <=> $a['count'] ?: strcmp( $a['name'], $b['name'] );
			} );
		} else {
			usort( $items, static function ( $a, $b ) {
				return strcmp( $a['name'], $b['name'] );
			} );
		}

		return $items;
	}

	private static function image_id( string $taxonomy, int $term_id ): int {
		foreach ( self::TAXONOMIES[ $taxonomy ] ?? [ 'thumbnail_id' ] as $key ) {
			$id = absint( get_term_meta( $term_id, $key, true ) );
			if ( $id ) {
				return $id;
			}
		}

		return 0;
	}

	/**
	 * لینک برند. فعلاً صفحهٔ برند؛ وقتی صفحهٔ فروشگاه با فیلتر برند ساخته شد،
	 * «الگوی لینک» (مثلاً /shop/?brand={slug}) یا فیلتر
	 * tekto_core/brands/url جایگزینش می‌شود.
	 */
	private static function url( Config $c, $term ): string {
		$url = '';

		if ( Config::LINK_PATTERN === $c->link_mode && '' !== $c->link_pattern ) {
			$url = strtr( $c->link_pattern, [
				'{slug}' => rawurlencode( (string) $term->slug ),
				'{id}'   => (string) (int) $term->term_id,
			] );
		} elseif ( Config::LINK_ARCHIVE === $c->link_mode ) {
			$link = get_term_link( $term );
			$url  = is_wp_error( $link ) ? '' : (string) $link;
		}

		return (string) apply_filters( 'tekto_core/brands/url', $url, $term, $c );
	}
}
