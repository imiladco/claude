<?php
namespace Tekto_Core\Widgets\Product_Search;

use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «جست‌وجوی محصول».
 */
final class Config {

	public $source = 'archive';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';

	/** @var string list (همین فهرست / دسته) | shop (همیشه کل فروشگاه) */
	public $scope = 'list';
	public $live = true;
	public $min_chars = 2;
	public $delay = 400;
	public $placeholder_shop = '';
	public $placeholder_term = '';
	public $label = '';
	/** @var string empty (فقط «پیدا نشد») | all (تعداد هم) | none (فقط صفحه‌خوان) */
	public $status = 'empty';

	/** @var string morph (یک جا: جستجو ↔ پاک کردن ↔ بارگذاری) | both (کنار هم) */
	public $icons = 'morph';
	/** @var string rotate | flip | fade | slide */
	public $anim = 'rotate';
	public $search_icon_type = Icons::DESIGN;
	public $search_icon = [];
	public $clear_icon_type = Icons::DESIGN;
	public $clear_icon = [];
	/** @var string spinner (حلقهٔ چرخان) | custom (آیکون دلخواهِ چرخان) */
	public $busy_icon_type = 'spinner';
	public $busy_icon = [];

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};
		$num = static function ( string $key, int $default, int $min, int $max ) use ( $s ): int {
			$v = isset( $s[ $key ] ) && '' !== (string) $s[ $key ] ? (int) $s[ $key ] : $default;
			return max( $min, min( $max, $v ) );
		};

		$c->source    = List_Source::source( $s['source'] ?? 'archive' );
		$c->query_id  = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->jet_query = absint( $s['jet_query'] ?? 0 );
		$c->target    = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );

		$c->scope            = 'shop' === ( $s['scope'] ?? '' ) ? 'shop' : 'list';
		$c->live             = $on( 'live', true );
		$c->min_chars        = $num( 'min_chars', 2, 1, 5 );
		$c->delay            = $num( 'delay', 400, 150, 1500 );
		$c->placeholder_shop = $text( 'placeholder_shop', __( 'جستجو در محصولات …', 'tekto-core' ) );
		$c->placeholder_term = $text( 'placeholder_term', __( 'جستجو در این دسته …', 'tekto-core' ) );
		$c->label            = $text( 'label', __( 'جستجوی محصول', 'tekto-core' ) );
		$c->status           = in_array( $s['status'] ?? '', [ 'all', 'none' ], true ) ? $s['status'] : 'empty';

		$c->icons            = 'both' === ( $s['icons'] ?? '' ) ? 'both' : 'morph';
		$c->anim             = in_array( $s['icon_anim'] ?? '', [ 'flip', 'fade', 'slide' ], true ) ? $s['icon_anim'] : 'rotate';
		$c->search_icon_type = Icons::CUSTOM === ( $s['search_icon_type'] ?? '' ) ? Icons::CUSTOM : Icons::DESIGN;
		$c->search_icon      = is_array( $s['search_icon'] ?? null ) ? $s['search_icon'] : [];
		$c->clear_icon_type  = Icons::CUSTOM === ( $s['clear_icon_type'] ?? '' ) ? Icons::CUSTOM : Icons::DESIGN;
		$c->clear_icon       = is_array( $s['clear_icon'] ?? null ) ? $s['clear_icon'] : [];
		$c->busy_icon_type   = 'custom' === ( $s['busy_icon_type'] ?? '' ) ? 'custom' : 'spinner';
		$c->busy_icon        = is_array( $s['busy_icon'] ?? null ) ? $s['busy_icon'] : [];

		return $c;
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}
}
