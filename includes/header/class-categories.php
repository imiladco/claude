<?php
namespace Tekto_Core\Header;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * درخت دسته‌بندی هدر (مگامنوی دسکتاپ و فهرست موبایل):
 *
 *   سطح ۱ = دستهٔ اصلی (چیپ با تصویر)
 *   سطح ۲ = گروه (عنوان با نوار رنگی)
 *   سطح ۳ = لینک‌های زیر هر گروه
 *
 * دو منبع: دسته‌های محصول ووکامرس (با یک کوئری کل درخت ساخته می‌شود) یا
 * یک فهرست (منوی) وردپرس با همین سه سطح.
 *
 * @phpstan-type Node array{id:int,name:string,url:string,image:string,groups:array}
 */
final class Categories {

	public const TAX = 'product_cat';

	/**
	 * @param array $o include,exclude (شناسه‌ها)، orderby، hide_empty، limit،
	 *                 groups، links (۰ = همه)، image_size
	 * @return array<int,array>
	 */
	public static function from_terms( array $o ): array {
		$o += [ 'include' => [], 'exclude' => [], 'orderby' => 'menu_order', 'hide_empty' => true, 'limit' => 0, 'groups' => 0, 'links' => 0, 'image_size' => 'thumbnail' ];
		if ( ! function_exists( 'get_terms' ) || ! taxonomy_exists( self::TAX ) ) {
			return [];
		}
		$args = [
			'taxonomy'   => self::TAX,
			'hide_empty' => (bool) $o['hide_empty'],
		];
		switch ( $o['orderby'] ) {
			case 'name':
				$args['orderby'] = 'name';
				break;
			case 'count':
				$args['orderby'] = 'count';
				$args['order']   = 'DESC';
				break;
			default:
				$args['orderby'] = 'menu_order'; // ترتیب کشیدن‌ورها کردن ووکامرس
		}
		$terms = get_terms( $args );
		if ( ! is_array( $terms ) ) {
			return [];
		}

		$by_parent = [];
		foreach ( $terms as $t ) {
			if ( is_object( $t ) && isset( $t->term_id ) ) {
				$by_parent[ (int) ( $t->parent ?? 0 ) ][] = $t;
			}
		}
		$default = (int) get_option( 'default_product_cat', 0 );
		$include = array_values( array_filter( array_map( 'intval', (array) $o['include'] ) ) );
		$exclude = array_map( 'intval', (array) $o['exclude'] );
		$exclude[] = $default; // «دسته‌بندی نشده»

		if ( $include ) {
			// ترتیب همان انتخاب کاربر؛ هر دسته‌ای (حتی زیردسته) می‌تواند سطح ۱ باشد
			$index = [];
			foreach ( $terms as $t ) {
				$index[ (int) $t->term_id ] = $t;
			}
			$top = [];
			foreach ( $include as $id ) {
				if ( isset( $index[ $id ] ) ) {
					$top[] = $index[ $id ];
				}
			}
		} else {
			$top = array_values( array_filter( $by_parent[0] ?? [], static function ( $t ) use ( $exclude ) {
				return ! in_array( (int) $t->term_id, $exclude, true );
			} ) );
		}
		if ( (int) $o['limit'] > 0 ) {
			$top = array_slice( $top, 0, (int) $o['limit'] );
		}

		$cut = static function ( array $list, int $n ): array {
			return $n > 0 ? array_slice( $list, 0, $n ) : $list;
		};
		$out = [];
		foreach ( $top as $t ) {
			$groups = [];
			foreach ( $cut( $by_parent[ (int) $t->term_id ] ?? [], (int) $o['groups'] ) as $g ) {
				if ( in_array( (int) $g->term_id, $exclude, true ) ) {
					continue;
				}
				$links = [];
				foreach ( $cut( $by_parent[ (int) $g->term_id ] ?? [], (int) $o['links'] ) as $l ) {
					if ( ! in_array( (int) $l->term_id, $exclude, true ) ) {
						$links[] = [ 'name' => self::name( $l ), 'url' => self::link( $l ) ];
					}
				}
				$groups[] = [ 'name' => self::name( $g ), 'url' => self::link( $g ), 'links' => $links ];
			}
			$out[] = [
				'id'     => (int) $t->term_id,
				'name'   => self::name( $t ),
				'url'    => self::link( $t ),
				'image'  => self::image( (int) $t->term_id, (string) $o['image_size'] ),
				'groups' => $groups,
			];
		}

		return $out;
	}

	/**
	 * فهرست وردپرس: آیتم‌های بی‌والد = دسته، فرزندها = گروه، نوه‌ها = لینک.
	 * تصویر: تصویر شاخص دستهٔ محصولی که آیتم به آن لینک شده.
	 *
	 * @param int|string $menu
	 */
	public static function from_menu( $menu, string $image_size = 'thumbnail' ): array {
		if ( ! $menu || ! function_exists( 'wp_get_nav_menu_items' ) ) {
			return [];
		}
		$items = wp_get_nav_menu_items( $menu );
		if ( ! is_array( $items ) ) {
			return [];
		}
		$by_parent = [];
		foreach ( $items as $it ) {
			$by_parent[ (int) $it->menu_item_parent ][] = $it;
		}
		$node = static function ( $it ): array {
			return [ 'name' => wp_strip_all_tags( (string) $it->title ), 'url' => (string) $it->url ];
		};
		$out = [];
		foreach ( $by_parent[0] ?? [] as $it ) {
			$groups = [];
			foreach ( $by_parent[ (int) $it->ID ] ?? [] as $g ) {
				$links = [];
				foreach ( $by_parent[ (int) $g->ID ] ?? [] as $l ) {
					$links[] = $node( $l );
				}
				$groups[] = $node( $g ) + [ 'links' => $links ];
			}
			$image = 'taxonomy' === ( $it->type ?? '' ) && self::TAX === ( $it->object ?? '' ) ? self::image( (int) $it->object_id, $image_size ) : '';
			$out[] = [ 'id' => (int) $it->ID ] + $node( $it ) + [ 'image' => $image, 'groups' => $groups ];
		}

		return $out;
	}

	/** گزینه‌های کنترل انتخاب دسته (نام با مسیر والد) */
	public static function options(): array {
		if ( ! function_exists( 'get_terms' ) || ! taxonomy_exists( self::TAX ) ) {
			return [];
		}
		$terms = get_terms( [ 'taxonomy' => self::TAX, 'hide_empty' => false, 'number' => 500 ] );
		if ( ! is_array( $terms ) ) {
			return [];
		}
		$index = [];
		foreach ( $terms as $t ) {
			$index[ (int) $t->term_id ] = $t;
		}
		$out = [];
		foreach ( $terms as $t ) {
			$name   = self::name( $t );
			$parent = (int) ( $t->parent ?? 0 );
			$guard  = 0;
			while ( $parent && isset( $index[ $parent ] ) && $guard++ < 5 ) {
				$name   = self::name( $index[ $parent ] ) . ' › ' . $name;
				$parent = (int) ( $index[ $parent ]->parent ?? 0 );
			}
			$out[ (string) $t->term_id ] = $name;
		}
		asort( $out );

		return $out;
	}

	/** نمونهٔ ویرایشگر وقتی هنوز دسته‌ای نیست (از طرح) */
	public static function sample(): array {
		$links = static function ( array $names ): array {
			return array_map( static function ( $n ) {
				return [ 'name' => $n, 'url' => '#' ];
			}, $names );
		};
		$groups = [
			[ 'name' => __( 'مولتی‌متر و کلمپ‌متر', 'tekto-core' ), 'url' => '#', 'links' => $links( [ __( 'مولتی‌متر دیجیتال', 'tekto-core' ), __( 'مولتی‌متر آنالوگ', 'tekto-core' ), __( 'کلمپ‌متر دیجیتال', 'tekto-core' ), __( 'مولتی‌متر رومیزی', 'tekto-core' ) ] ) ],
			[ 'name' => __( 'تجهیزات تست برق', 'tekto-core' ), 'url' => '#', 'links' => $links( [ __( 'تستر ولتاژ', 'tekto-core' ), __( 'تستر کابل و شبکه', 'tekto-core' ), __( 'تستر پریز برق', 'tekto-core' ), __( 'فازمتر دیجیتال', 'tekto-core' ) ] ) ],
			[ 'name' => __( 'ابزار اندازه‌گیری صنعتی', 'tekto-core' ), 'url' => '#', 'links' => $links( [ __( 'اسیلوسکوپ', 'tekto-core' ), __( 'فرکانس‌متر', 'tekto-core' ), __( 'میگر تست عایق', 'tekto-core' ), __( 'ارت‌سنج دیجیتال', 'tekto-core' ) ] ) ],
			[ 'name' => __( 'تجهیزات اندازه‌گیری محیطی', 'tekto-core' ), 'url' => '#', 'links' => $links( [ __( 'دماسنج لیزری', 'tekto-core' ), __( 'رطوبت‌سنج دیجیتال', 'tekto-core' ), __( 'نورسنج (لوکس‌متر)', 'tekto-core' ), __( 'صوت‌سنج دیجیتال', 'tekto-core' ) ] ) ],
		];
		$names = [ __( 'ابزار اندازه گیری', 'tekto-core' ), __( 'لحیم کاری', 'tekto-core' ), __( 'قطعات الکترونیک', 'tekto-core' ), __( 'فیوز و کلید', 'tekto-core' ), __( 'کنتاکتور و رله', 'tekto-core' ), __( 'کابل و سیم', 'tekto-core' ), __( 'ابزار دستی', 'tekto-core' ), __( 'روشنایی', 'tekto-core' ), __( 'تابلو برق', 'tekto-core' ), __( 'منبع تغذیه', 'tekto-core' ) ];
		$out   = [];
		foreach ( $names as $i => $n ) {
			$out[] = [ 'id' => -( $i + 1 ), 'name' => $n, 'url' => '#', 'image' => '', 'groups' => 0 === $i ? $groups : array_slice( $groups, 0, 2 ) ];
		}

		return $out;
	}

	private static function name( $t ): string {
		return html_entity_decode( (string) $t->name, ENT_QUOTES, 'UTF-8' );
	}

	private static function link( $t ): string {
		$url = get_term_link( $t );

		return is_string( $url ) ? $url : '';
	}

	private static function image( int $term_id, string $size ): string {
		$id = (int) get_term_meta( $term_id, 'thumbnail_id', true );
		if ( ! $id || ! function_exists( 'wp_get_attachment_image_url' ) ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, $size ?: 'thumbnail' );

		return is_string( $url ) ? $url : '';
	}
}
