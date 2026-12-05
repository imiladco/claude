<?php
namespace Tekto_Core\Widgets\Blog_Header;

use Tekto_Core\Widgets\Header\Base_Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی سربرگ فیلتر بلاگ.
 */
final class Config extends Base_Config {

	public const ORDERS = [ 'tree', 'name', 'count', 'selection' ];

	/** @var string Query ID لوپ گرید */
	public $query_id = 'tekto_blog';

	/** @var string انتخابگر CSS لوپ گرید؛ خالی = اولین لوپ گرید بعد از سربرگ */
	public $target = '';

	public $update_url = true;

	/** @var string نشانی تب «همه» در صفحهٔ دسته؛ خالی = برگهٔ نوشته‌ها */
	public $archive_all = '';

	public $show_tabs = true;
	public $show_all = true;
	public $all_text = '';

	/** @var string auto | manual */
	public $source = 'auto';
	public $taxonomy = 'category';
	public $hide_empty = true;
	public $only_top = false;
	/** @var int[] */
	public $exclude = [];
	/** @var int[] */
	public $categories = [];
	public $order = 'tree';
	public $limit = 0;
	public $show_count = false;

	public static function from_settings( array $s ): self {
		$c = new self();
		self::fill_header( $c, $s );

		$c->query_id   = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->sync_id    = 'loop-' . $c->query_id;
		$c->target     = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );
		$c->update_url = self::on( $s['update_url'] ?? 'yes' );
		$c->archive_all = trim( (string) ( is_array( $s['archive_all'] ?? null ) ? ( $s['archive_all']['url'] ?? '' ) : '' ) );

		$c->show_tabs  = self::on( $s['show_tabs'] ?? 'yes' );
		$c->show_all   = self::on( $s['show_all'] ?? 'yes' );
		$c->all_text   = self::text( $s['all_text'] ?? '' );
		$c->source     = 'manual' === ( $s['source'] ?? '' ) ? 'manual' : 'auto';
		$c->taxonomy   = sanitize_key( (string) ( $s['taxonomy'] ?? '' ) ) ?: 'category';
		$c->hide_empty = self::on( $s['hide_empty'] ?? 'yes' );
		$c->only_top   = self::on( $s['only_top'] ?? '' );
		$c->exclude    = self::ids( $s['exclude'] ?? [] );
		$c->categories = self::ids( 'category' === $c->taxonomy ? ( $s['categories'] ?? [] ) : ( $s['tags'] ?? [] ) );
		$c->order      = in_array( $s['tabs_order'] ?? '', self::ORDERS, true ) ? $s['tabs_order'] : 'tree';
		$c->limit      = max( 0, min( 50, (int) ( $s['limit'] ?? 0 ) ) );
		$c->show_count = self::on( $s['show_count'] ?? '' );

		return $c;
	}

	private static function ids( $raw ): array {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) $raw ) ) ) );
	}
}
