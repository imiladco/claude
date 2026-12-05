<?php
namespace Tekto_Core\Widgets\Category_Showcase;

use Tekto_Core\Integrations\Jet_Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * آیتم‌های ویجت از سه منبع، همه به یک شکل:
 *
 *   terms   دسته‌های محصول: همه / اصلی‌ها / زیرمجموعهٔ یک دسته / زیرمجموعهٔ
 *           دستهٔ صفحه / انتخاب دستی. ردیف‌های تکرارشونده (قابل کشیدن)
 *           ترتیب دلخواه‌اند: در انتخاب دستی همان فهرست، در بقیه اول
 *           می‌آیند و باقی دسته‌ها با «مرتب‌سازی» پشتشان؛ هر ردیف می‌تواند
 *           نام، تصویر، لینک و برچسب را عوض کند یا دسته را پنهان کند.
 *   custom  آیتم‌های دستی خود ویجت.
 *   jet     کوئری Query Builder جت‌انجین (ترم، نوشته، محصول یا ردیف سفارشی)
 *           با نگاشت فیلدهای متا برای نام، تصویر و لینک.
 *
 * @phpstan-type Item array{key:string,id:int,name:string,url:string,link:array,image:int,image_url:string,badge:string,count:int|null,active:bool,object:object|null}
 */
final class Source {

	public const TAX = 'product_cat';

	/** تکسونومی دسته‌ها (برای سایت‌هایی که دستهٔ دیگری دارند قابل تغییر) */
	public static function taxonomy(): string {
		return (string) apply_filters( 'tekto_core/category_showcase/taxonomy', self::TAX );
	}

	/**
	 * @param bool $preview در ویرایشگر: اگر هیچ آیتمی فعال نشد، اولی فعال نمایش داده شود
	 * @return array<int,array> Item[]
	 */
	public static function items( Config $c, bool $preview = false ): array {
		switch ( $c->source ) {
			case Config::SOURCE_CUSTOM:
				$items = self::custom( $c );
				break;
			case Config::SOURCE_JET:
				$items = self::jet( $c );
				break;
			default:
				$items = self::terms( $c );
		}

		if ( $c->limit > 0 ) {
			$items = array_slice( $items, 0, $c->limit );
		}

		return self::mark_active( $items, $c->active, $preview );
	}

	/* ---------------- دسته‌های محصول ---------------- */

	private static function terms( Config $c ): array {
		$tax = self::taxonomy();
		if ( ! taxonomy_exists( $tax ) ) {
			return [];
		}

		$args = [
			'taxonomy'   => $tax,
			'hide_empty' => false,
			'number'     => 0,
		];
		if ( in_array( $c->orderby, [ 'menu_order', 'name', 'count', 'id' ], true ) ) {
			// menu_order = ترتیب کشیدن و رها کردن ووکامرس (محصولات ← دسته‌ها)
			$args['orderby'] = $c->orderby;
			$args['order']   = $c->order;
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return [];
		}

		$index = [];
		foreach ( $terms as $t ) {
			if ( is_object( $t ) && isset( $t->term_id ) ) {
				$index[ (int) $t->term_id ] = $t;
			}
		}

		$current = self::current_term( $tax );
		$pool    = self::pool( $c, $index, $current );

		$default = $c->hide_default ? (int) get_option( 'default_product_cat', 0 ) : 0;
		$pool    = array_values( array_filter( $pool, static function ( $id ) use ( $c, $index, $default ) {
			return ! in_array( $id, $c->exclude, true )
				&& $id !== $default
				&& ( ! $c->hide_empty || self::count( $index[ $id ] ) > 0 );
		} ) );

		$pool = self::sort( $pool, $index, $c->orderby, $c->order );
		$ids  = self::arrange( $pool, $c->rows, Config::PICK_MANUAL === $c->pick, in_array( $c->pick, [ Config::PICK_ALL, Config::PICK_TOP, Config::PICK_CHILDREN ], true ) );

		$rows = [];
		foreach ( $c->rows as $row ) {
			$rows[ $row['term'] ] = $rows[ $row['term'] ] ?? $row;
		}

		$items = [];
		foreach ( $ids as $id ) {
			if ( isset( $index[ $id ] ) ) {
				$items[] = self::term_item( $c, $index[ $id ], $rows[ $id ] ?? null );
			}
		}

		return $items;
	}

	/**
	 * شناسه‌های دسته‌های «خودکار» به ترتیب کوئری (پیش از ردیف‌های دستی).
	 *
	 * @param array<int,object> $index
	 * @param object|null $current دستهٔ صفحهٔ جاری
	 * @return int[]
	 */
	private static function pool( Config $c, array $index, $current ): array {
		$children = static function ( int $parent ) use ( $index ): array {
			$out = [];
			foreach ( $index as $id => $t ) {
				if ( (int) ( $t->parent ?? 0 ) === $parent ) {
					$out[] = $id;
				}
			}
			return $out;
		};

		switch ( $c->pick ) {
			case Config::PICK_ALL:
				return array_keys( $index );
			case Config::PICK_CHILDREN:
				return $c->parent ? $children( $c->parent ) : [];
			case Config::PICK_MANUAL:
				return [];
			case Config::PICK_CURRENT:
				if ( ! $current ) {
					return $children( 0 ); // بیرون از صفحهٔ دسته: دسته‌های اصلی
				}
				$list = $children( (int) $current->term_id );
				if ( $list ) {
					return $list;
				}
				// دستهٔ آخر (بی‌زیرمجموعه)
				if ( Config::LEAF_SIBLINGS === $c->leaf ) {
					return $children( (int) ( $current->parent ?? 0 ) );
				}
				return Config::LEAF_TOP === $c->leaf ? $children( 0 ) : [];
			default:
				return $children( 0 );
		}
	}

	/**
	 * ترتیب نهایی: ردیف‌های دستی اول (به ترتیب کشیدن‌شده در پنل)، بعد باقی
	 * دسته‌ها؛ ردیف «پنهان» حذف می‌کند. جدا تا بدون وردپرس تست شود.
	 *
	 * @param int[] $pool دسته‌های خودکار، مرتب‌شده
	 * @param array $rows ردیف‌های Config::$rows
	 * @param bool $manual فقط ردیف‌ها
	 * @param bool $extend ردیفی که در فهرست خودکار نیست هم اضافه شود
	 * @return int[]
	 */
	public static function arrange( array $pool, array $rows, bool $manual, bool $extend ): array {
		$hidden = [];
		$pinned = [];
		$in     = array_flip( $pool );

		foreach ( $rows as $row ) {
			$id = (int) $row['term'];
			if ( ! empty( $row['hide'] ) ) {
				$hidden[ $id ] = true;
				continue;
			}
			if ( isset( $pinned[ $id ] ) || isset( $hidden[ $id ] ) ) {
				continue;
			}
			if ( $manual || $extend || isset( $in[ $id ] ) ) {
				$pinned[ $id ] = true;
			}
		}

		$out = array_keys( $pinned );
		if ( $manual ) {
			return $out;
		}

		foreach ( $pool as $id ) {
			if ( ! isset( $pinned[ $id ] ) && ! isset( $hidden[ $id ] ) ) {
				$out[] = $id;
			}
		}

		return $out;
	}

	/**
	 * مرتب‌سازی در PHP تا نتیجه مستقل از کوئری باشد. menu_order همان ترتیب
	 * کوئری است (ووکامرس با متای order مرتب می‌کند).
	 *
	 * @param int[] $ids
	 * @param array<int,object> $index
	 * @return int[]
	 */
	public static function sort( array $ids, array $index, string $orderby, string $order = 'ASC' ): array {
		if ( 'rand' === $orderby ) {
			shuffle( $ids );
			return $ids;
		}

		$pos = array_flip( $ids );
		$cmp = null;
		if ( 'name' === $orderby ) {
			$cmp = static function ( $a, $b ) use ( $index ) {
				return strcmp( self::name( $index[ $a ] ), self::name( $index[ $b ] ) );
			};
		} elseif ( 'count' === $orderby ) {
			$cmp = static function ( $a, $b ) use ( $index ) {
				return self::count( $index[ $a ] ) <=> self::count( $index[ $b ] );
			};
		} elseif ( 'id' === $orderby ) {
			$cmp = static function ( $a, $b ) {
				return $a <=> $b;
			};
		}

		if ( $cmp ) {
			$desc = 'DESC' === $order;
			usort( $ids, static function ( $a, $b ) use ( $cmp, $desc, $pos ) {
				$r = $cmp( $a, $b );
				return ( $desc ? -$r : $r ) ?: $pos[ $a ] <=> $pos[ $b ];
			} );
		}

		return $ids;
	}

	private static function term_item( Config $c, $term, ?array $row ): array {
		$id    = (int) $term->term_id;
		$media = self::term_image( $id, $c->image_meta );
		$url   = '';
		if ( $c->link ) {
			$link = get_term_link( $term );
			$url  = is_wp_error( $link ) ? '' : (string) $link;
		}

		$item = [
			'key'       => 'term-' . $id,
			'id'        => $id,
			'name'      => self::name( $term ),
			'url'       => $url,
			'link'      => [],
			'image'     => $media[0],
			'image_url' => $media[1],
			'badge'     => '',
			'count'     => self::count( $term ),
			'active'    => false,
			'object'    => $term,
		];

		if ( $row ) {
			if ( '' !== $row['title'] ) {
				$item['name'] = $row['title'];
			}
			if ( $row['image'] ) {
				$item['image']     = $row['image'];
				$item['image_url'] = '';
			}
			if ( $row['link'] && $c->link ) {
				$item['link'] = $row['link'];
			}
			$item['badge'] = $row['badge'];
		}

		$item['url'] = (string) apply_filters( 'tekto_core/category_showcase/url', $item['url'], $term, $c );

		return $item;
	}

	/**
	 * تصویر دسته: کلید متای دلخواه (مثلاً فیلد رسانهٔ جت‌انجین روی دسته‌ها)،
	 * وگرنه یا اگر خالی بود تصویر بندانگشتی ووکامرس.
	 *
	 * @return array{0:int,1:string} [شناسهٔ پیوست، نشانی]
	 */
	public static function term_image( int $term_id, string $meta = '' ): array {
		if ( '' !== $meta && 'thumbnail_id' !== $meta ) {
			$media = self::parse_media( get_term_meta( $term_id, $meta, true ) );
			if ( $media[0] || '' !== $media[1] ) {
				return $media;
			}
		}

		return [ absint( get_term_meta( $term_id, 'thumbnail_id', true ) ), '' ];
	}

	/**
	 * مقدار فیلد رسانه در هر قالب ذخیرهٔ جت‌انجین: شناسه، نشانی، آرایهٔ
	 * {id,url} یا JSON آن.
	 *
	 * @return array{0:int,1:string}
	 */
	public static function parse_media( $value ): array {
		if ( is_string( $value ) && '' !== $value && '{' === $value[0] ) {
			$decoded = json_decode( $value, true );
			if ( is_array( $decoded ) ) {
				$value = $decoded;
			}
		}
		if ( is_array( $value ) ) {
			$id  = absint( $value['id'] ?? $value['ID'] ?? 0 );
			$url = (string) ( $value['url'] ?? '' );
			return [ $id, $id ? '' : self::safe_url( $url ) ];
		}
		if ( is_numeric( $value ) ) {
			return [ absint( $value ), '' ];
		}
		if ( is_string( $value ) ) {
			return [ 0, self::safe_url( trim( $value ) ) ];
		}

		return [ 0, '' ];
	}

	private static function safe_url( string $url ): string {
		return preg_match( '#^(https?:)?//|^/#', $url ) ? $url : '';
	}

	/** تعداد محصول دسته؛ ووکامرس شمارش با زیرمجموعه‌ها را در متا نگه می‌دارد */
	private static function count( $term ): int {
		if ( isset( $term->term_id ) ) {
			$meta = get_term_meta( (int) $term->term_id, 'product_count_product_cat', true );
			if ( is_numeric( $meta ) ) {
				return (int) $meta;
			}
		}

		return (int) ( $term->count ?? 0 );
	}

	private static function name( $object ): string {
		return html_entity_decode( (string) ( $object->name ?? '' ), ENT_QUOTES, 'UTF-8' );
	}

	/** @return object|null دستهٔ صفحهٔ جاری (آرشیو دسته) */
	public static function current_term( string $tax ) {
		$o = function_exists( 'get_queried_object' ) ? get_queried_object() : null;

		return is_object( $o ) && isset( $o->term_id ) && $tax === ( $o->taxonomy ?? '' ) ? $o : null;
	}

	/* ---------------- آیتم‌های دستی ---------------- */

	private static function custom( Config $c ): array {
		// «همیشه فعال» بر تطبیق نشانی مقدم است
		$here  = in_array( true, array_column( $c->custom, 'active' ), true ) ? '' : self::request_path();
		$items = [];
		foreach ( $c->custom as $i => $row ) {
			$items[] = [
				'key'       => 'item-' . $i,
				'id'        => 0,
				'name'      => $row['title'],
				'url'       => '',
				'link'      => $c->link ? $row['link'] : [],
				'image'     => $row['image'],
				'image_url' => '',
				'badge'     => $row['badge'],
				'count'     => null,
				'active'    => $row['active'] || ( Config::ACTIVE_CURRENT === $c->active && '' !== $here && $row['link'] && self::path( (string) $row['link']['url'] ) === $here ),
				'object'    => null,
			];
		}

		return $items;
	}

	private static function request_path(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return '' === $uri ? '' : self::path( $uri );
	}

	private static function path( string $url ): string {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );

		return '/' . trim( rawurldecode( $path ), '/' );
	}

	/* ---------------- جت‌انجین ---------------- */

	private static function jet( Config $c ): array {
		$here    = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
		$items   = [];

		foreach ( Jet_Engine::query_items( $c->jet_query ) as $i => $object ) {
			$item = self::jet_item( $c, $object, $i );
			if ( '' === $item['name'] && ! $item['image'] && '' === $item['image_url'] ) {
				continue;
			}
			// نوشته/محصول صفحهٔ جاری فعال؛ ترم‌ها با زنجیرهٔ دستهٔ جاری (mark_active)
			if ( isset( $object->ID ) && ! isset( $object->term_id ) && $here && (int) $object->ID === $here ) {
				$item['active'] = true;
			}
			$items[] = $item;
		}

		return $items;
	}

	/** یک شیء کوئری جت‌انجین → آیتم */
	public static function jet_item( Config $c, $object, int $i = 0 ): array {
		$is_term    = isset( $object->term_id );
		$is_product = is_object( $object ) && method_exists( $object, 'get_id' ) && method_exists( $object, 'get_permalink' );
		$is_post    = ! $is_term && ! $is_product && isset( $object->ID, $object->post_type );

		$id = 0;
		if ( $is_term ) {
			$id = (int) $object->term_id;
		} elseif ( $is_product ) {
			$id = (int) $object->get_id();
		} elseif ( isset( $object->ID ) ) {
			$id = (int) $object->ID;
		} elseif ( isset( $object->id ) || isset( $object->_ID ) ) {
			$id = (int) ( $object->id ?? $object->_ID );
		}

		// پیش‌فرض‌های هر نوع
		$name  = '';
		$url   = '';
		$media = [ 0, '' ];
		$count = null;
		if ( $is_term ) {
			$name  = self::name( $object );
			$link  = get_term_link( $object );
			$url   = is_wp_error( $link ) ? '' : (string) $link;
			$media = self::term_image( $id );
			$count = self::count( $object );
		} elseif ( $is_product ) {
			$name  = (string) $object->get_name();
			$url   = (string) $object->get_permalink();
			$media = [ (int) $object->get_image_id(), '' ];
		} elseif ( $is_post ) {
			$name  = html_entity_decode( (string) $object->post_title, ENT_QUOTES, 'UTF-8' );
			$url   = (string) get_permalink( $object );
			$media = [ (int) get_post_thumbnail_id( $object ), '' ];
		} else {
			foreach ( [ 'name', 'title', 'label', 'post_title' ] as $p ) {
				if ( isset( $object->$p ) && is_scalar( $object->$p ) && '' !== (string) $object->$p ) {
					$name = (string) $object->$p;
					break;
				}
			}
			foreach ( [ 'url', 'link', 'permalink' ] as $p ) {
				if ( isset( $object->$p ) && is_string( $object->$p ) ) {
					$url = self::safe_url( $object->$p );
					break;
				}
			}
			foreach ( [ 'image', 'thumbnail', 'image_id', 'thumbnail_id' ] as $p ) {
				if ( isset( $object->$p ) ) {
					$media = self::parse_media( $object->$p );
					break;
				}
			}
		}

		// نگاشت فیلدها (متای ترم/نوشته یا ستون ردیف)
		if ( '' !== $c->jet_title ) {
			$v = self::field( $object, $c->jet_title );
			if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) {
				$name = trim( wp_strip_all_tags( (string) $v ) );
			}
		}
		if ( '' !== $c->jet_image ) {
			$m = self::parse_media( self::field( $object, $c->jet_image ) );
			if ( $m[0] || '' !== $m[1] ) {
				$media = $m;
			}
		}
		if ( '' !== $c->jet_link ) {
			$v = self::field( $object, $c->jet_link );
			if ( is_numeric( $v ) && (int) $v > 0 ) {
				$v = get_permalink( (int) $v );
			}
			if ( is_string( $v ) && '' !== self::safe_url( trim( $v ) ) ) {
				$url = trim( $v );
			}
		}

		return [
			'key'       => 'jet-' . ( $id ?: $i ),
			'id'        => $id,
			'name'      => $name,
			'url'       => $c->link ? $url : '',
			'link'      => [],
			'image'     => $media[0],
			'image_url' => $media[1],
			'badge'     => '',
			'count'     => $count,
			'active'    => false,
			'object'    => $object,
		];
	}

	/** مقدار یک فیلد: متای ترم، متای نوشته/محصول، یا ستون/ویژگی ردیف */
	private static function field( $object, string $key ) {
		if ( isset( $object->term_id ) ) {
			return get_term_meta( (int) $object->term_id, $key, true );
		}
		if ( is_object( $object ) && method_exists( $object, 'get_id' ) ) {
			return get_post_meta( (int) $object->get_id(), $key, true );
		}
		if ( isset( $object->ID, $object->post_type ) ) {
			return get_post_meta( (int) $object->ID, $key, true );
		}

		return isset( $object->$key ) ? $object->$key : null;
	}

	/* ---------------- حالت فعال ---------------- */

	private static function mark_active( array $items, string $mode, bool $preview ): array {
		if ( ! $items ) {
			return $items;
		}

		if ( Config::ACTIVE_NONE === $mode ) {
			foreach ( $items as $i => $item ) {
				$items[ $i ]['active'] = false;
			}
			return $items;
		}

		if ( Config::ACTIVE_FIRST === $mode ) {
			foreach ( $items as $i => $item ) {
				$items[ $i ]['active'] = 0 === $i;
			}
			return $items;
		}

		// دستهٔ جاری: نزدیک‌ترین آیتم در زنجیرهٔ دسته ← والدها
		$tax     = self::taxonomy();
		$current = self::current_term( $tax );
		if ( $current && ! array_filter( array_column( $items, 'active' ) ) ) {
			$items = self::mark_chain( $items, $current, $tax );
		}

		if ( $preview && ! array_filter( array_column( $items, 'active' ) ) ) {
			$items[0]['active'] = true; // پیش‌نمایش ویرایشگر: ظاهر حالت فعال دیده شود
		}

		return $items;
	}

	/** دستهٔ جاری یا نزدیک‌ترین والدش که در فهرست است */
	private static function mark_chain( array $items, $current, string $tax ): array {
		$chain = array_merge( [ (int) $current->term_id ], array_map( 'intval', (array) get_ancestors( (int) $current->term_id, $tax, 'taxonomy' ) ) );
		$by_id = [];
		foreach ( $items as $i => $item ) {
			if ( $item['id'] && ( 0 === strpos( $item['key'], 'term-' ) || isset( $item['object']->term_id ) ) ) {
				$by_id[ $item['id'] ] = $by_id[ $item['id'] ] ?? $i;
			}
		}
		foreach ( $chain as $id ) {
			if ( isset( $by_id[ $id ] ) ) {
				$items[ $by_id[ $id ] ]['active'] = true;
				break;
			}
		}

		return $items;
	}
}
