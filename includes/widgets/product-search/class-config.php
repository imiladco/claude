<?php
namespace Tekto_Core\Widgets\Product_Search;

use Tekto_Core\Integrations\List_Source;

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

		return $c;
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}
}
