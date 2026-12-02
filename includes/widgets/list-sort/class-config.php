<?php
namespace Tekto_Core\Widgets\List_Sort;

use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Sort as Sort;
use Tekto_Core\Integrations\List_Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «مرتب‌سازی فهرست».
 */
final class Config {

	public $source = 'archive';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';

	/** @var string dropdown (طرح) | inline (همهٔ گزینه‌ها کنار هم) */
	public $mode = 'dropdown';
	/** @var string sheet (پنل پایین صفحه در موبایل) | dropdown */
	public $mobile = 'sheet';
	public $label = '';
	public $sheet_title = '';
	public $show_check = true;
	/** داخل ویجت دیگر (نوار موبایل) */
	public $embedded = false;
	/** @var string auto (کشویی: تیک، پنل پایین: دایره) | check | radio */
	public $marker = 'auto';

	/** @var array<int,array{sort:string,label:string,active:bool}> */
	public $options = [];
	/** برچسب ترتیب فعلی (حتی اگر جزو گزینه‌ها نباشد) */
	public $current_label = '';
	public $current = '';

	public static function from_settings( array $s ): self {
		$c    = new self();
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->source    = List_Source::source( $s['source'] ?? 'archive' );
		$c->query_id  = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->jet_query = absint( $s['jet_query'] ?? 0 );
		$c->target    = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );

		$c->mode        = 'inline' === ( $s['mode'] ?? '' ) ? 'inline' : 'dropdown';
		$c->mobile      = in_array( $s['mobile_mode'] ?? '', [ 'dropdown', 'always' ], true ) ? $s['mobile_mode'] : 'sheet';
		$c->marker      = in_array( $s['marker'] ?? '', [ 'check', 'radio' ], true ) ? $s['marker'] : 'auto';
		$c->label       = isset( $s['label'] ) && is_scalar( $s['label'] ) ? trim( (string) $s['label'] ) : __( 'مرتب سازی :', 'tekto-core' );
		$c->sheet_title = $text( 'sheet_title', __( 'مرتب‌سازی بر اساس', 'tekto-core' ) );
		$c->show_check  = ! array_key_exists( 'show_check', $s ) || 'yes' === $s['show_check'];

		$c->current = Sort::current();
		$rows       = isset( $s['sorts'] ) && is_array( $s['sorts'] ) ? $s['sorts'] : self::defaults();
		$seen       = [];
		foreach ( $rows as $row ) {
			$sort = is_array( $row ) ? (string) ( $row['sort'] ?? '' ) : '';
			if ( ! in_array( $sort, Sort::SORTS, true ) || isset( $seen[ $sort ] ) ) {
				continue;
			}
			$seen[ $sort ] = true;
			$label         = isset( $row['label'] ) && is_scalar( $row['label'] ) && '' !== trim( (string) $row['label'] ) ? trim( (string) $row['label'] ) : self::name( $sort );
			$c->options[]  = [ 'sort' => $sort, 'label' => $label, 'active' => $sort === $c->current ];
		}
		// در جستجو «مرتبط‌ترین» اول فهرست (بدون پارامتر = ترتیب ارتباط)
		if ( '' !== List_Search::requested() ) {
			array_unshift( $c->options, [ 'sort' => 'relevance', 'label' => $text( 'relevance_label', __( 'مرتبط‌ترین', 'tekto-core' ) ), 'active' => 'relevance' === $c->current ] );
		}

		$c->current_label = self::name( $c->current );
		foreach ( $c->options as $o ) {
			if ( $o['active'] ) {
				$c->current_label = $o['label'];
			}
		}

		return $c;
	}

	/** پیش‌فرض طرح */
	public static function defaults(): array {
		return [
			[ 'sort' => 'date', 'label' => __( 'جدید ترین', 'tekto-core' ) ],
			[ 'sort' => 'popularity', 'label' => __( 'پرفروش ترین', 'tekto-core' ) ],
			[ 'sort' => 'rating', 'label' => __( 'محبوب ترین', 'tekto-core' ) ],
			[ 'sort' => 'price', 'label' => __( 'ارزان ترین', 'tekto-core' ) ],
			[ 'sort' => 'price-desc', 'label' => __( 'گران ترین', 'tekto-core' ) ],
		];
	}

	public static function names(): array {
		return [
			'date'       => __( 'جدید ترین', 'tekto-core' ),
			'popularity' => __( 'پرفروش ترین', 'tekto-core' ),
			'rating'     => __( 'محبوب ترین (امتیاز)', 'tekto-core' ),
			'price'      => __( 'ارزان ترین', 'tekto-core' ),
			'price-desc' => __( 'گران ترین', 'tekto-core' ),
			'menu_order' => __( 'پیش‌فرض فروشگاه (ترتیب دستی)', 'tekto-core' ),
			'title'      => __( 'الفبایی', 'tekto-core' ),
			'sale'       => __( 'تخفیف دار (اول تخفیف‌دارها)', 'tekto-core' ),
			'views'      => __( 'پربازدید ترین (افزونهٔ آمار بازدید)', 'tekto-core' ),
			'relevance'  => __( 'مرتبط‌ترین', 'tekto-core' ),
		];
	}

	public static function name( string $sort ): string {
		$n = self::names();

		return (string) preg_replace( '/\s*\(.*\)$/u', '', $n[ $sort ] ?? $n['menu_order'] );
	}

	/**
	 * نشانی هر گزینه: همان نشانیِ فهرست (فیلترها می‌مانند) با این ترتیب،
	 * صفحهٔ ۱. ترتیب پیش‌فرض/مرتبط‌ترین = بدون پارامتر (نشانی تمیز).
	 */
	public static function url( string $sort ): string {
		$base = (string) get_pagenum_link( 1, false );
		$base = remove_query_arg( [ 'paged', 'product-page', Sort::PARAM ], $base );
		$keep = '' === List_Search::requested() ? Sort::store_default() : 'relevance';

		return $sort === $keep ? $base : add_query_arg( Sort::PARAM, $sort, $base );
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}
}
