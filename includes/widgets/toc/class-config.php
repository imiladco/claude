<?php
namespace Tekto_Core\Widgets\Toc;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی فهرست مطالب.
 */
final class Config {

	/** @var string post (از محتوای مطلب) | page (از صفحه با جاوااسکریپت) */
	public $source = 'post';
	public $selector = '';
	/** @var int[] سطح‌های تیتر */
	public $levels = [ 2, 3 ];
	public $min_items = 2;

	public $title = '';
	public $title_tag = 'div';
	public $icon_type = Icons::DESIGN;
	public $icon = [];

	public $collapsible = true;
	/** @var array<string,bool> دستگاه => باز در شروع */
	public $open = [ 'desktop' => false, 'tablet' => false, 'mobile' => false ];

	/** @var string none | flat | nested */
	public $numbering = 'flat';
	public $persian_digits = true;

	public $offset = 100;
	public $update_hash = false;
	public $scrollspy = true;

	public static function from_settings( array $s ): self {
		$c  = new self();
		$on = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};

		$c->source   = 'page' === ( $s['source'] ?? '' ) ? 'page' : 'post';
		$c->selector = trim( wp_strip_all_tags( (string) ( $s['selector'] ?? '' ) ) );

		$levels    = array_map( 'intval', (array) ( $s['levels'] ?? [ '2', '3' ] ) );
		$levels    = array_values( array_intersect( [ 2, 3, 4 ], $levels ) );
		$c->levels = $levels ?: [ 2 ];

		$c->min_items = max( 1, min( 10, (int) ( $s['min_items'] ?? 2 ) ?: 2 ) );

		$c->title     = trim( (string) ( $s['title'] ?? '' ) );
		$c->title_tag = in_array( $s['title_tag'] ?? '', [ 'div', 'h2', 'h3', 'h4', 'p', 'span' ], true ) ? $s['title_tag'] : 'div';
		$c->icon_type = Icons::type( $s['icon_type'] ?? Icons::DESIGN );
		$c->icon      = is_array( $s['icon'] ?? null ) ? $s['icon'] : [];

		$c->collapsible = $on( 'collapsible', true );
		foreach ( [ 'desktop', 'tablet', 'mobile' ] as $device ) {
			$c->open[ $device ] = $on( 'open_' . $device, false );
		}

		$c->numbering      = in_array( $s['numbering'] ?? '', [ 'none', 'nested' ], true ) ? $s['numbering'] : 'flat';
		$c->persian_digits = $on( 'persian_digits', true );

		$c->offset      = max( 0, min( 400, (int) ( '' !== (string) ( $s['offset'] ?? '' ) ? $s['offset'] : 100 ) ) );
		$c->update_hash = $on( 'update_hash', false );
		$c->scrollspy   = $on( 'scrollspy', true );

		return $c;
	}
}
