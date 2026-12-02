<?php
namespace Tekto_Core\Widgets\Product_Filter;

use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Integrations\List_Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «فیلتر محصولات».
 */
final class Config {

	public const TYPES = [ 'cat', 'sub', 'branch', 'tax' ];

	public $source = 'archive';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';

	/** @var string instant | button */
	public $apply = 'instant';
	/** @var string none (طرح) | context (با فیلترهای فعال) | total (کل) — فقط نمایش عدد */
	public $counts = 'none';
	/** @var string hide | disable | show — گزینهٔ بی‌نتیجه */
	public $zero = 'hide';
	public $show_all = true;
	public $chips = true;
	public $remember = true;
	public $apply_text = '';
	public $clear_text = '';
	public $chips_title = '';
	public $more_text = '';
	public $less_text = '';
	public $search_placeholder = '';

	/** داخل ویجت دیگر (نوار موبایل): همگام‌سازی و ارسال با ویجت میزبان */
	public $embedded = false;

	/** @var array<int,array> گروه‌های فعال */
	public $groups = [];

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( array $a, string $key, bool $default ): bool {
			return array_key_exists( $key, $a ) ? 'yes' === $a[ $key ] : $default;
		};
		$text = static function ( array $a, string $key, string $default ): string {
			$v = isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? trim( (string) $a[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->source    = List_Source::source( $s['source'] ?? 'archive' );
		$c->query_id  = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->jet_query = absint( $s['jet_query'] ?? 0 );
		$c->target    = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );

		$c->apply              = 'button' === ( $s['apply'] ?? '' ) ? 'button' : 'instant';
		$c->counts             = in_array( $s['counts'] ?? '', [ 'total', 'context' ], true ) ? $s['counts'] : 'none';
		$c->zero               = in_array( $s['zero'] ?? '', [ 'disable', 'show' ], true ) ? $s['zero'] : 'hide';
		$c->show_all           = $on( $s, 'show_all', true );
		$c->chips              = $on( $s, 'chips', false );
		$c->remember           = $on( $s, 'remember', true );
		$c->apply_text         = $text( $s, 'apply_text', __( 'اعمال فیلتر', 'tekto-core' ) );
		$c->clear_text         = $text( $s, 'clear_text', __( 'حذف همه', 'tekto-core' ) );
		$c->chips_title        = $text( $s, 'chips_title', __( 'فیلترهای فعال', 'tekto-core' ) );
		$c->more_text          = $text( $s, 'more_text', __( 'نمایش بیشتر', 'tekto-core' ) );
		$c->less_text          = $text( $s, 'less_text', __( 'نمایش کمتر', 'tekto-core' ) );
		$c->search_placeholder = $text( $s, 'search_placeholder', __( 'جستجو …', 'tekto-core' ) );

		$defaults = self::default_titles();
		$used     = [];
		foreach ( (array) ( $s['groups'] ?? [] ) as $row ) {
			if ( ! is_array( $row ) || ! $on( $row, 'enabled', true ) ) {
				continue;
			}
			$type = in_array( $row['type'] ?? '', self::TYPES, true ) ? $row['type'] : 'sub';
			$tax  = 'tax' === $type ? (string) ( $row['taxonomy'] ?? '' ) : 'product_cat';
			$key  = 'tax' === $type ? $tax : $type;
			if ( '' === List_Terms::taxonomy( $key ) || isset( $used[ $key ] ) ) {
				continue; // طبقه‌بندی نامعتبر یا تکراری (یک پارامتر = یک گروه)
			}
			$used[ $key ] = true;

			$and          = 'and' === ( $row['logic'] ?? '' ) && 'tax' === $type && ! is_taxonomy_hierarchical( $tax );
			$c->groups[]  = [
				'id'         => sanitize_key( (string) ( $row['_id'] ?? $key ) ) ?: $key,
				'type'       => $type,
				'taxonomy'   => $tax,
				'key'        => $key,
				'param'      => List_Terms::PREFIX . $key,
				'title'      => $text( $row, 'title', $defaults[ $type ] ),
				'all_label'  => $text( $row, 'all_label', 'tax' === $type ? __( 'همه', 'tekto-core' ) : __( 'همه دسته ها', 'tekto-core' ) ),
				'and'        => $and,
				'orderby'    => in_array( $row['orderby'] ?? '', [ 'name', 'count' ], true ) ? $row['orderby'] : 'menu',
				'limit'      => max( 0, min( 100, (int) ( $row['limit'] ?? 0 ) ) ),
				'search'     => $on( $row, 'search', false ),
				'state'      => in_array( $row['state'] ?? '', [ 'closed', 'closed_mobile' ], true ) ? $row['state'] : 'open',
				'collapsible'=> $on( $row, 'collapsible', true ),
				'exclude'    => array_values( array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) ( $row['exclude'] ?? '' ) ) ) ) ),
				'hide_empty' => $on( $row, 'hide_empty', true ),
				'only_shop'  => 'cat' === $type && $on( $row, 'only_shop', true ),
				'hide_alone' => $on( $row, 'hide_alone', true ),
			];
		}

		return $c;
	}

	public static function default_titles(): array {
		return [
			'cat'    => __( 'دسته های اصلی', 'tekto-core' ),
			'sub'    => __( 'دسته های فرعی', 'tekto-core' ),
			'branch' => __( 'شاخه', 'tekto-core' ),
			'tax'    => __( 'برند', 'tekto-core' ),
		];
	}

	/** طبقه‌بندی برند (اولین موجود از افزونه‌های رایج) */
	public static function brand_taxonomy(): string {
		$all = List_Terms::taxonomies();
		foreach ( [ 'product_brand', 'pwb-brand', 'yith_product_brand', 'berocket_brand', 'pa_brand', 'pa_berand' ] as $tax ) {
			if ( in_array( $tax, $all, true ) ) {
				return $tax;
			}
		}

		return '';
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}
}
