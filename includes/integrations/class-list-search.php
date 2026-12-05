<?php
namespace Tekto_Core\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * جست‌وجوی داخل فهرست — پارامتر ?keyword= روی همان نشانیِ فهرست.
 *
 * عمداً جست‌وجوی خودِ وردپرس (?s=) نیست: s نوع صفحه را «نتایج جست‌وجو»
 * می‌کند (قالب، دسته و شرط‌های قالب آرشیو از دست می‌روند). keyword فقط یک
 * شرط دیگر روی همان کوئری است، پس در دسته فقط محصولات همان دسته و با همهٔ
 * فیلترهای دیگر نشانی (مرتب‌سازی، قیمت، موجودی…) «و» می‌شود.
 *
 *  - کوئری اصلی محصولات (فروشگاه، دسته، برچسب، ویژگی — wc_query=product_query)
 *  - Loop Grid المنتور با Query ID (Loop_Filter)
 *  - کوئری Query Builder جت‌انجین (List_Source)
 *
 * تطبیق: همهٔ کلمه‌ها در عنوان (یکدست: ي/ی، ك/ک، نیم‌فاصله، ارقام فارسی/
 * لاتین)، یا کل عبارت در SKU محصول/گونه. نتیجه‌هایی که کل عبارت در عنوانشان
 * است اول می‌آیند (مگر مرتب‌سازی انتخاب شده باشد).
 */
final class List_Search {

	public const PARAM = 'keyword';
	public const VAR   = 'tk_search';
	/** علامت «فهرستِ این درخواست شرط تکتو دارد» در متغیرهای درخواست */
	public const MARK  = 'tk_list';
	public const MAX   = 80;

	public static function hook(): void {
		add_filter( 'request', [ self::class, 'request' ] );
		add_action( 'pre_get_posts', [ self::class, 'main_query' ], 20 );
		add_filter( 'posts_search', [ self::class, 'where' ], 20, 2 );
		add_filter( 'posts_search_orderby', [ self::class, 'orderby' ], 20, 2 );
		add_filter( 'posts_orderby', [ self::class, 'relevance' ], 20, 2 );
		add_filter( 'wp_robots', [ self::class, 'robots' ] );
		// Listing Grid جت‌انجین که کوئری خودش را می‌سازد (Use as Archive خاموش، یا ساخت دوباره)
		add_filter( 'jet-engine/listing/grid/posts-query-args', [ self::class, 'jet_listing_args' ], 20, 3 );
		// تعداد در هر صفحهٔ کوئری اصلی = Posts number همان Listing Grid
		add_filter( 'loop_shop_per_page', [ self::class, 'shop_per_page' ], 30 );
		add_action( 'shutdown', [ self::class, 'save_per_page' ] );
	}

	/** این درخواست صفحهٔ فروشگاهی با جستجوست؟ (فیلتر request آن را علامت زده) */
	public static function active(): string {
		global $wp_query;
		$q = is_object( $wp_query ) && isset( $wp_query->query ) && is_array( $wp_query->query ) ? $wp_query->query : [];

		return isset( $q[ self::VAR ] ) && is_string( $q[ self::VAR ] ) ? $q[ self::VAR ] : '';
	}

	/**
	 * کوئری Listing Grid جت‌انجین در صفحهٔ فروشگاهِ در حال جستجو: همان شرط.
	 * فقط فهرست‌های محصول (فهرست مقاله یا برگه دست نمی‌خورد).
	 *
	 * @param array $args     آرگومان‌های WP_Query فهرست
	 * @param mixed $render   رندرکنندهٔ جت‌انجین
	 * @param array $settings تنظیمات ویجت Listing Grid
	 */
	public static function jet_listing_args( $args, $render = null, $settings = [] ) {
		if ( ! is_array( $args ) || is_admin() ) {
			return $args;
		}
		// قالب مشترک فروشگاه و دسته‌ها: کوئری خودِ Listing Grid دستهٔ صفحه را
		// نمی‌شناخت و در صفحهٔ دسته همهٔ محصولات را نشان می‌داد (و با کوئری
		// اصلی که صفحه‌بندی از آن خوانده می‌شود ناهماهنگ بود)
		$args = self::scope_args( $args );
		self::remember_per_page( $args );
		if ( ! self::marked() ) {
			return $args;
		}
		$type = $args['post_type'] ?? 'post';
		if ( 'product' === $type || ( is_array( $type ) && in_array( 'product', $type, true ) ) ) {
			$args                     = self::apply_args( $args );
			$args['suppress_filters'] = false; // شرط جستجو از posts_search اعمال می‌شود
		}

		return $args;
	}

	/** عبارت درخواست (پاک‌شده، حداکثر MAX نویسه) */
	public static function requested(): string {
		$raw = isset( $_GET[ self::PARAM ] ) && is_scalar( $_GET[ self::PARAM ] ) ? wp_unslash( (string) $_GET[ self::PARAM ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- read-only filter, sanitized below.
		$raw = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $raw ) ) );

		return function_exists( 'mb_substr' ) ? mb_substr( $raw, 0, self::MAX ) : substr( $raw, 0, self::MAX );
	}

	/**
	 * عبارت جزو «متغیرهای درخواست» صفحه‌های فروشگاه می‌شود — نه فقط
	 * کوئری اصلی. Listing Grid جت‌انجین (Use as Archive Template) و
	 * افزونه‌های دیگر کوئری را از روی همین متغیرها ($wp_query->query /
	 * query_vars) دوباره می‌سازند؛ بدون این، فهرستشان جستجو را نمی‌دید
	 * (صفحه‌بندی کار می‌کرد چون paged جزو همین متغیرهاست).
	 *
	 * فقط در صفحه‌های فروشگاه (نوع محصول، طبقه‌بندی‌های محصول، برگهٔ
	 * فروشگاه)؛ صفحهٔ اصلی و برگه‌های دیگر دست نمی‌خورند.
	 */
	public static function request( $vars ) {
		if ( ! is_array( $vars ) || is_admin() ) {
			return $vars;
		}
		if ( self::is_product_request( $vars ) ) {
			List_Terms::context_from_vars( $vars );
		}
		if ( self::has_conditions() && self::is_product_request( $vars ) ) {
			$vars = self::apply_args( self::lead( $vars ) );
			$vars[ self::MARK ] = 1;
		}

		return $vars;
	}

	/**
	 * شرط طبقه‌بندیِ خودِ صفحه (product_cat=slug و…) اولِ tax_query.
	 *
	 * وردپرس «دستهٔ صفحه» (queried object: عنوان، بردکرامپ، قالب) را از
	 * اولین شرط هر طبقه‌بندی می‌سازد و پارامتر tax_query را پیش از شرط خودِ
	 * صفحه می‌گذارد؛ بدون این، با فیلتر «زیر دسته» همان زیر دسته دستهٔ صفحه
	 * می‌شد. تکرار همان شرط در کوئری بی‌اثر است.
	 */
	public static function lead( array $vars ): array {
		$lead = [];
		foreach ( List_Terms::taxonomies() as $tax ) {
			if ( isset( $vars[ $tax ] ) && is_string( $vars[ $tax ] ) && '' !== $vars[ $tax ] ) {
				$parts  = array_filter( explode( '/', $vars[ $tax ] ) );
				$lead[] = [ 'taxonomy' => $tax, 'field' => 'slug', 'terms' => [ sanitize_title( (string) end( $parts ) ) ], 'include_children' => true ];
			}
		}
		if ( $lead ) {
			$existing          = isset( $vars['tax_query'] ) && is_array( $vars['tax_query'] ) ? $vars['tax_query'] : [];
			$vars['tax_query'] = array_merge( $lead, $existing ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}

		return $vars;
	}

	public static function is_product_request( array $vars ): bool {
		$type = $vars['post_type'] ?? '';
		if ( 'product' === $type || ( is_array( $type ) && in_array( 'product', $type, true ) ) ) {
			return true;
		}
		$taxonomies = function_exists( 'get_object_taxonomies' ) ? (array) get_object_taxonomies( 'product' ) : [];
		foreach ( $taxonomies as $tax ) {
			if ( isset( $vars[ $tax ] ) ) {
				return true;
			}
		}
		if ( isset( $vars['taxonomy'] ) && in_array( $vars['taxonomy'], $taxonomies, true ) ) {
			return true;
		}
		$shop = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		if ( $shop > 0 ) {
			if ( (int) ( $vars['page_id'] ?? 0 ) === $shop ) {
				return true;
			}
			if ( isset( $vars['pagename'] ) && function_exists( 'get_page_uri' ) && trim( (string) $vars['pagename'], '/' ) === trim( (string) get_page_uri( $shop ), '/' ) ) {
				return true;
			}
		}

		return false;
	}

	/** کوئری اصلی فهرست محصولات (هر صفحهٔ آرشیو ووکامرس) — پشتیبان */
	public static function main_query( $query ): void {
		if ( ! is_object( $query ) || ! method_exists( $query, 'is_main_query' ) || is_admin() ) {
			return;
		}
		if ( ! $query->is_main_query() ) {
			self::replica( $query );
			return;
		}
		if ( self::has_conditions() && ! $query->get( self::MARK ) && self::is_product_list( $query ) ) {
			self::apply_all( $query );
		}
	}

	/**
	 * پشتیبان برای سازنده‌های فهرستِ ناشناخته: در صفحهٔ فروشگاهِ در حال
	 * جستجو، کوئری محصولی که «همان اندازهٔ صفحه»ی فهرست اصلی را دارد نسخهٔ
	 * دیگری از همان فهرست است و شرط را می‌گیرد. ویجت‌های کوچک (محصولات مرتبط،
	 * پرفروش‌ها) اندازهٔ دیگری دارند و دست نمی‌خورند؛ کوئری با post__in یا یک
	 * محصول خاص هم.
	 */
	public static function replica( $query ): void {
		global $wp_query;
		if ( ! self::marked() || $query->get( self::MARK ) || ! is_object( $wp_query ) ) {
			return;
		}
		$type = $query->get( 'post_type' );
		if ( ! ( 'product' === $type || ( is_array( $type ) && in_array( 'product', $type, true ) ) ) ) {
			return;
		}
		if ( $query->get( 'post__in' ) || $query->get( 'p' ) || $query->get( 'name' ) || 'rand' === $query->get( 'orderby' ) ) {
			return;
		}
		$per  = (int) $query->get( 'posts_per_page' );
		$main = (int) $wp_query->get( 'posts_per_page' );
		if ( $per > 1 && $per === $main ) {
			self::apply_all( $query );
		}
	}

	public static function is_product_list( $query ): bool {
		if ( 'product_query' === $query->get( 'wc_query' ) ) {
			return true;
		}
		$type = $query->get( 'post_type' );
		if ( 'product' === $type || ( is_array( $type ) && in_array( 'product', $type, true ) ) ) {
			return true;
		}
		$taxonomies = function_exists( 'get_object_taxonomies' ) ? (array) get_object_taxonomies( 'product' ) : [];

		return $taxonomies && method_exists( $query, 'is_tax' ) && $query->is_tax( $taxonomies );
	}

	/** این درخواست جستجو یا فیلتر طبقه‌بندی دارد؟ */
	public static function has_conditions(): bool {
		return '' !== self::requested() || (bool) List_Terms::requested() || null !== List_Price::requested() || '' !== List_Sort::requested();
	}

	/** فهرست اصلی این درخواست شرط گرفته؟ (فیلتر request علامت زده) */
	public static function marked(): bool {
		global $wp_query;

		return is_object( $wp_query ) && ! empty( $wp_query->query[ self::MARK ] );
	}

	/** همهٔ شرط‌ها (جستجو + طبقه‌بندی‌ها) روی آرگومان‌های یک کوئری */
	public static function apply_args( array $args ): array {
		$term = self::requested();
		if ( '' !== $term ) {
			$args[ self::VAR ] = $term;
		}
		$clauses = List_Terms::clauses();
		if ( $clauses ) {
			$args['tax_query'] = List_Terms::merge( $args['tax_query'] ?? [], $clauses ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$price = List_Price::requested();
		if ( $price ) {
			$args[ List_Price::VAR ] = $price;
		}
		foreach ( List_Terms::vars() as $k => $v ) {
			$args[ $k ] = $v;
		}
		$sort = List_Sort::requested();
		if ( '' !== $sort ) {
			$args[ List_Sort::VAR ] = $sort;
		}

		return $args;
	}

	/* ---------------- هم‌اندازه کردن کوئری اصلی با Listing Grid ---------------- */

	public const PER_PAGE_OPTION = 'tekto_core_listing_per_page';

	/** @var int بزرگ‌ترین Posts number فهرست محصول همین درخواست */
	private static $per_page = 0;

	/**
	 * Listing Grid با کوئری خودش (Use as Archive خاموش) تعداد در هر صفحهٔ
	 * خودش را دارد، ولی صفحه‌بندی، شمارش «… کالا» و خودِ وردپرس (صفحهٔ ۲ به
	 * بعد؛ وگرنه ۴۰۴) با کوئری اصلی کار می‌کنند که تعدادش را ووکامرس می‌دهد.
	 * Posts number فهرست اصلی صفحهٔ فروشگاه/دسته یادداشت می‌شود و از
	 * درخواست بعد کوئری اصلی هم همان‌قدر می‌گیرد.
	 */
	public static function remember_per_page( array $args ): void {
		if ( ! empty( $args['post__in'] ) || 'rand' === ( $args['orderby'] ?? '' ) ) {
			return;
		}
		$type = $args['post_type'] ?? '';
		if ( ! ( 'product' === $type || ( is_array( $type ) && in_array( 'product', $type, true ) ) ) ) {
			return;
		}
		$shop = function_exists( 'is_shop' ) && is_shop();
		if ( ! $shop && ! self::page_clause() ) {
			return;
		}
		$n = (int) ( $args['posts_per_page'] ?? 0 );
		if ( $n > 0 && $n <= 200 ) {
			self::$per_page = max( self::$per_page, $n );
		}
	}

	public static function save_per_page(): void {
		if ( self::$per_page > 0 && self::$per_page !== (int) get_option( self::PER_PAGE_OPTION, 0 ) && function_exists( 'update_option' ) ) {
			update_option( self::PER_PAGE_OPTION, self::$per_page, true );
		}
	}

	/** @param int $per_page تعداد ووکامرس (ستون × ردیف) */
	public static function shop_per_page( $per_page ) {
		if ( ! apply_filters( 'tekto_core/list/sync_per_page', true ) ) {
			return $per_page;
		}
		$listing = (int) get_option( self::PER_PAGE_OPTION, 0 );

		return $listing > 0 ? $listing : $per_page;
	}

	/** برای تست */
	public static function reset_per_page(): void {
		self::$per_page = 0;
	}

	/** Posts number یادداشت‌شدهٔ Listing Grid (صفر = هنوز نه) */
	public static function listing_per_page(): int {
		return (int) get_option( self::PER_PAGE_OPTION, 0 );
	}

	/* ---------------- دستهٔ صفحه برای فهرست‌های کوئری‌دار ---------------- */

	/**
	 * شرط «دسته (یا برچسب/برند/ویژگی) همین صفحهٔ آرشیو» برای tax_query.
	 *
	 * فهرست‌هایی که کوئری خودشان را دارند (Query Builder جت‌انجین، Loop Grid
	 * با کوئری سفارشی) در قالب آرشیو مشترک فروشگاه و دسته‌ها نمی‌دانند در
	 * کدام دسته‌اند و همهٔ محصولات را نشان می‌دادند. null بیرون از آرشیو
	 * طبقه‌بندی محصول، یا وقتی با فیلتر tekto_core/list/page_scope خاموش شده.
	 */
	public static function page_clause(): ?array {
		$o = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( ! is_object( $o ) || ! isset( $o->term_id, $o->taxonomy ) || ! in_array( $o->taxonomy, List_Terms::taxonomies(), true ) ) {
			return null;
		}
		if ( ! apply_filters( 'tekto_core/list/page_scope', true, $o ) ) {
			return null;
		}

		return [ 'taxonomy' => (string) $o->taxonomy, 'field' => 'term_id', 'terms' => [ (int) $o->term_id ], 'include_children' => true ];
	}

	/**
	 * دستهٔ صفحه روی آرگومان‌های WP_Query یک فهرست محصول. کوئری‌ای که خودش
	 * شرطی روی همان طبقه‌بندی دارد (مثلاً ماکروی «ترم جاری» جت‌انجین یا
	 * product_cat در متغیرها) یا فهرست ثابت post__in دست نمی‌خورد.
	 */
	public static function scope_args( array $args, bool $wc = false ): array {
		$clause = self::page_clause();
		if ( ! $clause || ! empty( $args['post__in'] ) || ! empty( $args['include'] ) ) {
			return $args;
		}
		if ( ! $wc ) {
			$type = $args['post_type'] ?? '';
			if ( ! ( 'product' === $type || ( is_array( $type ) && in_array( 'product', $type, true ) ) ) ) {
				return $args;
			}
		}
		$tax = $clause['taxonomy'];
		if ( ! empty( $args[ $tax ] ) || ( 'product_cat' === $tax && ( ! empty( $args['product_cat_id'] ) || ( $wc && ! empty( $args['category'] ) ) ) ) || ( $wc && 'product_tag' === $tax && ! empty( $args['tag'] ) ) ) {
			return $args;
		}
		$existing = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : [];
		if ( self::has_taxonomy( $existing, $tax ) ) {
			return $args;
		}
		// دستهٔ صفحه اول، شرط‌های خود کوئری (با relation خودشان) دست‌نخورده کنارش
		$args['tax_query'] = $existing ? [ 'relation' => 'AND', $clause, $existing ] : [ 'relation' => 'AND', $clause ]; // phpcs:ignore WordPress.DB.SlowDBQuery

		return $args;
	}

	/** همان، روی یک WP_Query پیش از اجرا */
	public static function scope_query( $query ): void {
		if ( ! is_object( $query ) || ! method_exists( $query, 'get' ) || ! method_exists( $query, 'set' ) ) {
			return;
		}
		$clause = self::page_clause();
		if ( ! $clause ) {
			return;
		}
		$tax  = $clause['taxonomy'];
		$args = [
			'post_type' => $query->get( 'post_type' ),
			'post__in'  => $query->get( 'post__in' ),
			'tax_query' => $query->get( 'tax_query' ), // phpcs:ignore WordPress.DB.SlowDBQuery
			$tax        => $query->get( $tax ),
		];
		$scoped = self::scope_args( $args );
		if ( $scoped['tax_query'] !== $args['tax_query'] ) {
			$query->set( 'tax_query', $scoped['tax_query'] );
		}
	}

	private static function has_taxonomy( array $tax_query, string $tax ): bool {
		foreach ( $tax_query as $key => $clause ) {
			if ( 'relation' === $key || ! is_array( $clause ) ) {
				continue;
			}
			if ( ( $clause['taxonomy'] ?? '' ) === $tax || ( ! isset( $clause['taxonomy'] ) && self::has_taxonomy( $clause, $tax ) ) ) {
				return true;
			}
		}

		return false;
	}

	/** همهٔ شرط‌ها روی یک WP_Query (یا هر شیئی با get/set) */
	public static function apply_all( $query ): void {
		if ( ! is_object( $query ) || ! method_exists( $query, 'set' ) ) {
			return;
		}
		$term = self::requested();
		if ( '' !== $term ) {
			$query->set( self::VAR, $term );
		}
		$clauses = List_Terms::clauses();
		if ( $clauses ) {
			$query->set( 'tax_query', List_Terms::merge( $query->get( 'tax_query' ), $clauses ) );
		}
		$price = List_Price::requested();
		if ( $price ) {
			$query->set( List_Price::VAR, $price );
		}
		foreach ( List_Terms::vars() as $k => $v ) {
			$query->set( $k, $v );
		}
		$sort = List_Sort::requested();
		if ( '' !== $sort ) {
			$query->set( List_Sort::VAR, $sort );
		}
		$query->set( self::MARK, 1 );
	}

	/** شرط جست‌وجو روی یک کوئری (WP_Query یا هر شیئی با set) */
	public static function apply( $query, string $term ): void {
		if ( '' === $term || ! is_object( $query ) || ! method_exists( $query, 'set' ) ) {
			return;
		}
		$query->set( self::VAR, $term );
		$query->set( 'paged', max( 1, (int) $query->get( 'paged' ) ) );
	}

	/* ---------------- SQL ---------------- */

	/** @param \WP_Query $query */
	public static function where( $search, $query ) {
		$term = is_object( $query ) ? (string) $query->get( self::VAR ) : '';
		if ( '' === $term ) {
			return $search;
		}
		$sql = self::sql( $term, self::is_products( $query ) );

		return '' !== $sql ? (string) $search . ' AND ' . $sql : $search;
	}

	/** WP جست‌وجوی خودش را با «مرتب‌سازی مرتبط» نمی‌خواهد؛ ما خودمان */
	public static function orderby( $orderby, $query ) {
		return is_object( $query ) && '' !== (string) $query->get( self::VAR ) ? '' : $orderby;
	}

	/** کل عبارت در عنوان = اول؛ فقط وقتی کاربر مرتب‌سازی انتخاب نکرده */
	public static function relevance( $orderby, $query ) {
		global $wpdb;
		$term = is_object( $query ) ? (string) $query->get( self::VAR ) : '';
		if ( '' === $term || isset( $_GET['orderby'] ) || ! isset( $wpdb ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $orderby;
		}
		$like  = '%' . $wpdb->esc_like( self::normalize( $term ) ) . '%';
		$first = $wpdb->prepare( 'CASE WHEN ' . self::title_expr() . ' LIKE %s THEN 0 ELSE 1 END', $like ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- expression built from constants.

		return $first . ( '' !== trim( (string) $orderby ) ? ', ' . $orderby : '' );
	}

	private static function is_products( $query ): bool {
		$type = $query->get( 'post_type' );

		return 'product_query' === $query->get( 'wc_query' ) || 'product' === $type || ( is_array( $type ) && in_array( 'product', $type, true ) ) || ( '' === $type && self::is_product_list( $query ) );
	}

	/**
	 * شرط کامل: (همهٔ کلمه‌ها در عنوانِ یکدست‌شده) یا (عبارت در SKU).
	 * هر کلمه با هر دو شکل ارقامش (۱۱۷ / 117).
	 */
	public static function sql( string $term, bool $products ): string {
		global $wpdb;
		if ( ! isset( $wpdb ) ) {
			return '';
		}
		$words = self::words( $term );
		if ( ! $words ) {
			return '';
		}

		$title = self::title_expr();
		$all   = [];
		foreach ( $words as $word ) {
			$any = [];
			foreach ( self::variants( $word ) as $v ) {
				$any[] = $wpdb->prepare( "{$title} LIKE %s", '%' . $wpdb->esc_like( $v ) . '%' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			$all[] = '(' . implode( ' OR ', $any ) . ')';
		}
		$sql = '(' . implode( ' AND ', $all ) . ')';

		if ( $products ) {
			$sku = trim( $term );
			if ( self::len( $sku ) >= 2 ) {
				$like  = '%' . $wpdb->esc_like( $sku ) . '%';
				$table = $wpdb->prefix . 'wc_product_meta_lookup';
				// SKU خود محصول یا یکی از گونه‌هایش (جدول ایندکس‌دار ووکامرس)
				$sql = '(' . $sql . $wpdb->prepare( " OR {$wpdb->posts}.ID IN ( SELECT product_id FROM {$table} WHERE sku LIKE %s ) OR {$wpdb->posts}.ID IN ( SELECT v.post_parent FROM {$wpdb->posts} v INNER JOIN {$table} l ON l.product_id = v.ID WHERE v.post_type = 'product_variation' AND l.sku LIKE %s )", $like, $like ) . ')'; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}

		return $sql;
	}

	/** عنوان یکدست در SQL: بدون نیم‌فاصله و کشیده، ي→ی، ك→ک */
	private static function title_expr(): string {
		global $wpdb;
		$col = "{$wpdb->posts}.post_title";
		foreach ( [ "\u{200C}" => '', 'ـ' => '', 'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک' ] as $from => $to ) {
			$col = "REPLACE({$col}, '{$from}', '{$to}')";
		}

		return $col;
	}

	/* ---------------- متن ---------------- */

	public static function normalize( string $text ): string {
		$text = strtr( $text, [ "\u{200C}" => '', 'ـ' => '', 'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'أ' => 'ا', 'إ' => 'ا' ] );

		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}

	/** @return string[] کلمه‌های یکتا (حداکثر ۶) */
	public static function words( string $term ): array {
		$words = array_values( array_unique( array_filter( explode( ' ', self::normalize( $term ) ), static function ( $w ) {
			return '' !== $w;
		} ) ) );

		return array_slice( $words, 0, 6 );
	}

	/** کلمه با ارقام فارسی و لاتین */
	public static function variants( string $word ): array {
		$fa  = strtr( $word, [ '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ] );
		$en  = strtr( $word, [ '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ] );

		return array_values( array_unique( [ $word, $fa, $en ] ) );
	}

	private static function len( string $s ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
	}

	/** نتیجهٔ جست‌وجو صفحهٔ تکراریِ آرشیو است؛ ایندکس نشود (لینک‌ها دنبال شوند) */
	public static function robots( $robots ) {
		if ( '' !== self::requested() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}

		return $robots;
	}
}
