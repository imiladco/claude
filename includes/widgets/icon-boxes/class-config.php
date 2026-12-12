<?php
namespace Tekto_Core\Widgets\Icon_Boxes;

use Tekto_Core\Widgets\Icon_Box\Config as Box;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → فهرست آیتم‌ها؛ هر آیتم یک Config باکس آیکون است.
 * چیدمان و رنگ‌ها همه در CSS (selectors کنترل‌ها)؛ این‌جا فقط آن‌چه HTML را
 * عوض می‌کند.
 */
final class Config {

	/** @var array<int,array{id:string,box:Box}> */
	public $items = [];

	/** @var bool جداکننده بین آیتم‌ها ساخته شود (نمایشش برای هر دستگاه در CSS) */
	public $divider = true;

	/** @var string برچسب فهرست برای صفحه‌خوان */
	public $label = '';

	public static function from_settings( array $s ): self {
		$c = new self();

		$shared = [
			'title_tag'       => $s['title_tag'] ?? 'h3',
			'description_tag' => $s['description_tag'] ?? 'p',
			'stat_digits'     => $s['stat_digits'] ?? 'fa',
			'stat_count'      => $s['stat_count'] ?? '',
			'stat_duration'   => $s['stat_duration'] ?? 1600,
		];

		foreach ( is_array( $s['boxes'] ?? null ) ? $s['boxes'] : [] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$c->items[] = [
				'id'  => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $item['_id'] ?? '' ) ),
				'box' => Box::from_settings( $shared + $item ),
			];
		}

		$c->divider = 'yes' === ( $s['divider'] ?? 'yes' );
		$c->label   = trim( (string) ( $s['aria_label'] ?? '' ) );

		return $c;
	}
}
