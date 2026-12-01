<?php
namespace Tekto_Core\Widgets\Breadcrumb;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ساختن حلقه‌های مسیر از Context طبق قوانین سلسله‌مراتب تنظیمات.
 *
 * خروجی: فهرست ['label','url','kind']؛ آخری همیشه «صفحهٔ فعلی» است.
 * kind: home | shop | blog | archive | term | post | page | custom |
 *       search | 404 | author | date | paged | endpoint | current
 */
final class Trail {

	/** @var Config */
	private $c;

	/** @var Context */
	private $ctx;

	/** @var array<int,array{label:string,url:string,kind:string}> */
	private $crumbs = [];

	/** @return array<int,array{label:string,url:string,kind:string}> */
	public static function build( Config $c, Context $ctx ): array {
		$trail = new self();
		$trail->c   = $c;
		$trail->ctx = $ctx;

		$crumbs = Config::SOURCE_MANUAL === $c->source ? $trail->manual() : $trail->auto();
		$crumbs = array_values( array_filter( $crumbs, static function ( $crumb ) {
			return '' !== trim( (string) $crumb['label'] );
		} ) );

		/**
		 * تغییر حلقه‌های مسیر پیش از نمایش.
		 *
		 * @param array   $crumbs ['label','url','kind']
		 * @param Context $ctx
		 */
		$crumbs = (array) apply_filters( 'tekto_core/breadcrumb/items', $crumbs, $ctx, $c );

		return $trail->finish( $crumbs );
	}

	/* ---------------- دستی ---------------- */

	private function manual(): array {
		$this->home();
		foreach ( $this->c->manual_items as $item ) {
			$this->add( $item['text'], $item['url'], 'custom' );
		}

		return $this->crumbs;
	}

	/* ---------------- خودکار ---------------- */

	private function auto(): array {
		$ctx = $this->ctx;

		if ( Context::FRONT === $ctx->type ) {
			$this->home();
			return $this->crumbs;
		}

		$this->home();
		$this->extras( Config::POS_AFTER_HOME );
		$before = count( $this->crumbs );

		switch ( $ctx->type ) {
			case Context::SHOP:
				$this->add( $this->shop_label(), $this->shop_url(), 'shop' );
				break;

			case Context::BLOG:
				$this->blog( true );
				break;

			case Context::SINGULAR:
				$this->singular( $ctx->post );
				break;

			case Context::TERM:
				$this->term( $ctx->term );
				break;

			case Context::ARCHIVE:
				$object = get_post_type_object( $ctx->post_type );
				$this->add( $object && isset( $object->labels->name ) ? (string) $object->labels->name : $ctx->post_type, (string) get_post_type_archive_link( $ctx->post_type ), 'archive' );
				break;

			case Context::SEARCH:
				$this->add( sprintf( $this->c->labels['search'], $ctx->search ), '', 'search' );
				break;

			case Context::NOT_FOUND:
				$this->add( $this->c->labels['404'], '', '404' );
				break;

			case Context::AUTHOR:
				$this->add( sprintf( $this->c->labels['author'], $ctx->author['name'] ), $ctx->author['url'], 'author' );
				break;

			case Context::DATE:
				$this->date( $ctx->date );
				break;
		}

		// «قبل از صفحهٔ فعلی»: بین آخرین پله و خودِ صفحه
		$current = count( $this->crumbs ) > $before ? array_pop( $this->crumbs ) : null;
		$this->extras( Config::POS_BEFORE_CURRENT );
		if ( $current ) {
			$this->crumbs[] = $current;
		}

		if ( $ctx->endpoint ) {
			$this->add( $ctx->endpoint, '', 'endpoint' );
		}

		if ( $this->c->show_paged && $ctx->paged > 1 && Context::NOT_FOUND !== $ctx->type ) {
			$last = count( $this->crumbs ) - 1;
			if ( $last >= 0 && '' === $this->crumbs[ $last ]['url'] ) {
				$this->crumbs[ $last ]['url'] = $ctx->url;
			}
			$this->add( sprintf( $this->c->labels['paged'], self::number( $ctx->paged ) ), '', 'paged' );
		}

		return $this->crumbs;
	}

	private function singular( $post ): void {
		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$type = $post->post_type;

		if ( 'product' === $type ) {
			if ( $this->c->shop_step ) {
				$this->add( $this->shop_label(), $this->shop_url(), 'shop' );
			}
			$this->post_terms( $post, $this->c->product_taxonomy );
		} elseif ( 'post' === $type ) {
			if ( $this->c->blog_step ) {
				$this->blog();
			}
			$this->post_terms( $post, $this->c->post_taxonomy );
		} elseif ( 'page' === $type ) {
			if ( $this->c->page_ancestors ) {
				foreach ( array_reverse( (array) get_post_ancestors( $post ) ) as $ancestor ) {
					$this->add( get_the_title( $ancestor ), (string) get_permalink( $ancestor ), 'page' );
				}
			}
		} elseif ( 'attachment' === $type ) {
			$parent = (int) ( $post->post_parent ?? 0 );
			if ( $parent ) {
				$this->add( get_the_title( $parent ), (string) get_permalink( $parent ), 'post' );
			}
		} else {
			$object = get_post_type_object( $type );
			if ( $this->c->cpt_archive && $object && ! empty( $object->has_archive ) ) {
				$this->add( (string) $object->labels->name, (string) get_post_type_archive_link( $type ), 'archive' );
			}
			if ( Config::TAX_AUTO === $this->c->cpt_taxonomy ) {
				$this->post_terms( $post, self::cpt_taxonomy( $type ) );
			}
		}

		$this->add( get_the_title( $post ), (string) get_permalink( $post ), 'post' );
	}

	private function term( $term ): void {
		if ( ! is_object( $term ) || empty( $term->taxonomy ) ) {
			return;
		}

		$tax = get_taxonomy( $term->taxonomy );
		$for = $tax && isset( $tax->object_type ) ? (array) $tax->object_type : [];

		if ( in_array( 'product', $for, true ) && $this->c->shop_step ) {
			$this->add( $this->shop_label(), $this->shop_url(), 'shop' );
		} elseif ( in_array( 'post', $for, true ) && $this->c->blog_step ) {
			$this->blog();
		}

		$this->term_path( $term, true );
	}

	/** دستهٔ نوشته/محصول و (در صورت تنظیم) همهٔ والدهایش */
	private function post_terms( \WP_Post $post, string $taxonomy ): void {
		if ( '' === $taxonomy || Config::TAX_NONE === $taxonomy ) {
			return;
		}

		$term = $this->pick_term( $post, $taxonomy );
		if ( $term ) {
			$this->term_path( $term, false );
		}
	}

	private function term_path( $term, bool $is_current ): void {
		if ( $this->c->term_ancestors ) {
			foreach ( array_reverse( (array) get_ancestors( (int) $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
				$ancestor = get_term( (int) $ancestor_id, $term->taxonomy );
				if ( $ancestor && ! is_wp_error( $ancestor ) ) {
					$this->add( (string) $ancestor->name, self::term_url( $ancestor ), 'term' );
				}
			}
		}

		$this->add( (string) $term->name, self::term_url( $term ), 'term' );
	}

	/**
	 * کدام دسته؟ «اصلی» = دستهٔ اصلی Yoast / Rank Math، وگرنه عمیق‌ترین؛
	 * «عمیق‌ترین» = دسته‌ای که بیشترین والد را دارد؛ «اولین» = اولین دسته.
	 */
	private function pick_term( \WP_Post $post, string $taxonomy ) {
		$terms = get_the_terms( $post, $taxonomy );
		if ( ! is_array( $terms ) || ! $terms ) {
			return null;
		}

		if ( Config::TERM_PRIMARY === $this->c->term_choice ) {
			foreach ( [ '_yoast_wpseo_primary_' . $taxonomy, 'rank_math_primary_' . $taxonomy ] as $key ) {
				$id = (int) get_post_meta( $post->ID, $key, true );
				foreach ( $terms as $term ) {
					if ( $id && (int) $term->term_id === $id ) {
						return $term;
					}
				}
			}
		}

		if ( Config::TERM_FIRST === $this->c->term_choice ) {
			return $terms[0];
		}

		$best  = $terms[0];
		$depth = -1;
		foreach ( $terms as $term ) {
			$d = count( (array) get_ancestors( (int) $term->term_id, $taxonomy, 'taxonomy' ) );
			if ( $d > $depth ) {
				$best  = $term;
				$depth = $d;
			}
		}

		return $best;
	}

	private function date( array $date ): void {
		if ( ! $date['year'] ) {
			return;
		}

		$this->add( self::number( $date['year'] ), (string) get_year_link( $date['year'] ), 'date' );

		if ( $date['month'] ) {
			$this->add( (string) date_i18n( 'F', mktime( 0, 0, 0, $date['month'], 1, $date['year'] ) ), (string) get_month_link( $date['year'], $date['month'] ), 'date' );
		}

		if ( $date['day'] ) {
			$this->add( self::number( $date['day'] ), (string) get_day_link( $date['year'], $date['month'], $date['day'] ), 'date' );
		}
	}

	/* ---------------- اجزا ---------------- */

	private function home(): void {
		if ( $this->c->show_home ) {
			$this->add( $this->c->home_text, $this->c->home_url, 'home' );
		}
	}

	private function extras( string $position ): void {
		foreach ( $this->c->extra_items as $item ) {
			if ( $item['position'] === $position && $this->matches( $item['context'] ) ) {
				$this->add( $item['text'], $item['url'], 'custom' );
			}
		}
	}

	/** آیتم سفارشی فقط در این نوع صفحه‌ها */
	private function matches( string $context ): bool {
		$ctx  = $this->ctx;
		$type = $ctx->post instanceof \WP_Post ? $ctx->post->post_type : '';

		switch ( $context ) {
			case 'products':
				return 'product' === $type || Context::SHOP === $ctx->type || ( Context::TERM === $ctx->type && 0 === strpos( (string) ( $ctx->term->taxonomy ?? '' ), 'product' ) );
			case 'posts':
				return 'post' === $type || Context::BLOG === $ctx->type || ( Context::TERM === $ctx->type && in_array( $ctx->term->taxonomy ?? '', [ 'category', 'post_tag' ], true ) );
			case 'pages':
				return 'page' === $type;
			case 'archives':
				return in_array( $ctx->type, [ Context::TERM, Context::ARCHIVE, Context::SHOP, Context::BLOG, Context::AUTHOR, Context::DATE ], true );
		}

		return true;
	}

	/**
	 * پلهٔ «وبلاگ»: لینک دلخواه ویجت، وگرنه برگهٔ نوشته‌ها (تنظیمات › خواندن).
	 * بدون هیچ‌کدام فقط وقتی متن دلخواه داده شده (بدون لینک) — یا وقتی خودِ
	 * صفحهٔ وبلاگ است. اگر آیتم سفارشی‌ای با همین نام یا لینک قبلاً آمده،
	 * تکرار نمی‌شود.
	 */
	private function blog( bool $here = false ): void {
		$page = (int) get_option( 'page_for_posts' );
		$page = $page && 'page' === get_option( 'show_on_front' ) ? $page : 0;
		$url  = '' !== $this->c->blog_url ? $this->c->blog_url : ( $page ? (string) get_permalink( $page ) : '' );

		if ( '' !== $this->c->blog_text ) {
			$label = $this->c->blog_text;
		} elseif ( $page ) {
			$label = (string) get_the_title( $page );
		} elseif ( '' !== $url || $here ) {
			$label = __( 'وبلاگ', 'tekto-core' );
		} else {
			return;
		}

		$key = static function ( string $u ): string {
			return untrailingslashit( preg_replace( '#^https?://#', '', $u ) );
		};
		foreach ( $this->crumbs as $crumb ) {
			if ( $crumb['label'] === $label || ( '' !== $url && '' !== $crumb['url'] && $key( $crumb['url'] ) === $key( $url ) && 'home' !== $crumb['kind'] ) ) {
				return;
			}
		}

		$this->add( $label, $url, 'blog' );
	}

	private function shop_label(): string {
		if ( '' !== $this->c->shop_text ) {
			return $this->c->shop_text;
		}

		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;

		return $id > 0 ? (string) get_the_title( $id ) : __( 'فروشگاه', 'tekto-core' );
	}

	private function shop_url(): string {
		return function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '';
	}

	private function add( string $label, string $url, string $kind ): void {
		$this->crumbs[] = [ 'label' => wp_strip_all_tags( $label ), 'url' => $url, 'kind' => $kind ];
	}

	/**
	 * آخرین حلقه = صفحهٔ فعلی: برچسب سفارشی، بدون لینک (مگر خواسته شده) یا
	 * حذف‌شده با «نمایش صفحهٔ فعلی» خاموش.
	 */
	private function finish( array $crumbs ): array {
		$crumbs = array_values( array_filter( array_map( static function ( $crumb ) {
			return is_array( $crumb ) && isset( $crumb['label'] ) ? [
				'label' => (string) $crumb['label'],
				'url'   => (string) ( $crumb['url'] ?? '' ),
				'kind'  => (string) ( $crumb['kind'] ?? 'custom' ),
			] : null;
		}, $crumbs ) ) );

		$last = count( $crumbs ) - 1;
		if ( $last < 0 ) {
			return [];
		}

		$crumbs[ $last ]['current'] = true;

		if ( '' !== $this->c->current_text && $last > 0 ) {
			$crumbs[ $last ]['label'] = $this->c->current_text;
		}

		if ( ! $this->c->show_current && $last > 0 ) {
			array_pop( $crumbs );
			$crumbs[ $last - 1 ]['current'] = false;
			return $crumbs;
		}

		$crumbs[ $last ]['href'] = $crumbs[ $last ]['url'];
		if ( ! $this->c->link_current ) {
			$crumbs[ $last ]['url'] = '';
		}

		return $crumbs;
	}

	private static function term_url( $term ): string {
		$url = get_term_link( $term );

		return is_string( $url ) ? $url : '';
	}

	/** اولین طبقه‌بندی سلسله‌مراتبیِ عمومی یک پست‌تایپ */
	private static function cpt_taxonomy( string $type ): string {
		foreach ( (array) get_object_taxonomies( $type, 'objects' ) as $name => $tax ) {
			if ( ! empty( $tax->hierarchical ) && ! empty( $tax->public ) ) {
				return (string) $name;
			}
		}

		return '';
	}

	private static function number( int $n ): string {
		return function_exists( 'number_format_i18n' ) ? (string) number_format_i18n( $n ) : (string) $n;
	}
}
