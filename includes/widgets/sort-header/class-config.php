<?php
namespace Tekto_Core\Widgets\Sort_Header;

use Tekto_Core\Widgets\Header\Base_Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیکربندی سربرگ ترتیب: بخش مشترک سربرگ + گزینه‌های ترتیب.
 */
final class Config extends Base_Config {

	/**
	 * نوع گزینه → فیلترهایی که برای اسلایدر فرستاده می‌شود.
	 * «فروش ویژه» ترتیب جدیدترین است با فقط تخفیف‌دارها.
	 */
	public const SORTS = [
		'on_sale'    => [ 'orderby' => 'date', 'on_sale' => true ],
		'date'       => [ 'orderby' => 'date', 'on_sale' => false ],
		'price'      => [ 'orderby' => 'price', 'on_sale' => false ],
		'price-desc' => [ 'orderby' => 'price-desc', 'on_sale' => false ],
		'popularity' => [ 'orderby' => 'popularity', 'on_sale' => false ],
		'rating'     => [ 'orderby' => 'rating', 'on_sale' => false ],
		'title'      => [ 'orderby' => 'title', 'on_sale' => false ],
		'rand'       => [ 'orderby' => 'rand', 'on_sale' => false ],
	];

	/** @var array<int,array{label:string,sort:string,filters:array}> */
	public $options = [];

	/** @var int شمارهٔ گزینهٔ فعال پیش‌فرض (از ۰) */
	public $active = 0;

	/** @var bool گزینهٔ پیش‌فرض هنگام بارگذاری به اسلایدر اعمال شود */
	public $apply_on_load = false;

	/** @var bool */
	public $show_options = true;

	public static function from_settings( array $s ): self {
		$c = new self();
		self::fill_header( $c, $s );
		$c->description = ''; // این سربرگ جای توضیح، گزینه‌های ترتیب دارد

		foreach ( (array) ( $s['sort_options'] ?? [] ) as $row ) {
			$sort  = is_array( $row ) ? (string) ( $row['sort'] ?? '' ) : '';
			$label = is_array( $row ) ? self::text( $row['label'] ?? '' ) : '';
			if ( isset( self::SORTS[ $sort ] ) && '' !== $label ) {
				$c->options[] = [ 'label' => $label, 'sort' => $sort, 'filters' => self::SORTS[ $sort ] ];
			}
		}

		$c->active        = max( 0, min( count( $c->options ) - 1, (int) ( $s['active_option'] ?? 1 ) - 1 ) );
		$c->apply_on_load = self::on( $s['apply_on_load'] ?? '' );
		$c->show_options  = self::on( $s['show_options'] ?? 'yes' );

		return $c;
	}
}
