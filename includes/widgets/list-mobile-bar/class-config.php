<?php
namespace Tekto_Core\Widgets\List_Mobile_Bar;

use Tekto_Core\Integrations\List_Price;
use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Widgets\List_Sort\Config as Sort_Config;
use Tekto_Core\Widgets\List_Toggles\Config as Toggles_Config;
use Tekto_Core\Widgets\Price_Filter\Config as Price_Config;
use Tekto_Core\Widgets\Product_Filter\Config as Filter_Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات «نوار فیلتر موبایل»: دکمهٔ «فیلتر ها» (پنل پایین صفحه با
 * سوییچ‌ها، بخش‌های فیلتر و قیمت) و دکمهٔ ترتیب.
 *
 * هر بخش همان ویجت دسکتاپ است (همان پیکربندی، همان رندر و همان
 * جاوااسکریپت) با پرچم embedded: همگام‌سازی و ارسال با این ویجت.
 */
final class Config {

	public $source = 'archive';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';

	/** @var string mobile | tablet | all */
	public $show_on = 'mobile';
	/** @var string inline | fixed (پایین صفحه) | smart (پایین؛ با اسکرول به پایین پنهان) */
	public $position = 'inline';
	public $filters_text = '';
	public $sheet_title = '';
	public $show_badge = false;
	public $show_text = '';
	public $none_text = '';
	public $clear_text = '';
	public $commit_text = '';
	public $persian = true;

	/** @var Toggles_Config */
	public $toggles;
	/** @var Filter_Config|null همهٔ بخش‌ها؛ هر کدام جدا رندر می‌شود */
	public $filters;
	/** @var Price_Config|null */
	public $price;
	public $price_title = '';
	/** @var Sort_Config|null */
	public $sort;

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$link = [
			'source'    => $s['source'] ?? 'archive',
			'query_id'  => $s['query_id'] ?? '',
			'jet_query' => $s['jet_query'] ?? 0,
			'target'    => $s['target'] ?? '',
		];
		$c->source    = List_Source::source( $link['source'] );
		$c->query_id  = sanitize_key( (string) $link['query_id'] ) ?: 'tekto_blog';
		$c->jet_query = absint( $link['jet_query'] );
		$c->target    = trim( wp_strip_all_tags( (string) $link['target'] ) );

		$c->show_on      = in_array( $s['show_on'] ?? '', [ 'tablet', 'all' ], true ) ? $s['show_on'] : 'mobile';
		$c->position     = in_array( $s['bar_position'] ?? '', [ 'fixed', 'smart' ], true ) ? $s['bar_position'] : 'inline';
		$c->filters_text = $text( 'filters_text', __( 'فیلتر ها', 'tekto-core' ) );
		$c->sheet_title  = $text( 'sheet_title', __( 'فیلتر ها', 'tekto-core' ) );
		$c->show_badge   = $on( 'show_badge', false );
		$c->show_text    = $text( 'show_text', __( 'نمایش {count} کالا', 'tekto-core' ) );
		$c->none_text    = $text( 'none_text', __( 'کالایی یافت نشد', 'tekto-core' ) );
		$c->clear_text   = $text( 'clear_text', __( 'حذف فیلتر ها', 'tekto-core' ) );
		$c->commit_text  = $text( 'commit_text', __( 'ثبت فیلتر', 'tekto-core' ) );
		$c->persian      = $on( 'persian_digits', true );

		$c->toggles = Toggles_Config::from_settings( $link + [ 'toggles' => isset( $s['toggles'] ) && is_array( $s['toggles'] ) ? $s['toggles'] : Toggles_Config::defaults() ] );

		$groups = [];
		foreach ( isset( $s['groups'] ) && is_array( $s['groups'] ) ? $s['groups'] : self::default_groups() as $row ) {
			if ( is_array( $row ) ) {
				$groups[] = [ 'collapsible' => '', 'state' => 'open', 'enabled' => 'yes' ] + $row;
			}
		}
		if ( $groups ) {
			$c->filters           = Filter_Config::from_settings( $link + [ 'groups' => $groups, 'apply' => 'button', 'chips' => '', 'zero' => 'hide', 'counts' => $s['counts'] ?? 'none', 'remember' => '' ] );
			$c->filters->embedded = true;
		}

		if ( $on( 'show_price', true ) ) {
			$c->price_title     = $text( 'price_title', __( 'محدوده قیمت', 'tekto-core' ) );
			$c->price           = Price_Config::from_settings( $link + [ 'show_title' => '', 'apply' => 'button', 'unit' => $s['price_unit'] ?? 'full', 'remember' => '', 'persian_digits' => $s['persian_digits'] ?? 'yes' ] );
			$c->price->title    = $c->price_title;
			$c->price->embedded = true;
		}

		if ( $on( 'show_sort', true ) ) {
			$c->sort           = Sort_Config::from_settings( $link + [
				'sorts'           => isset( $s['sorts'] ) && is_array( $s['sorts'] ) ? $s['sorts'] : self::default_sorts(),
				'label'           => '',
				'mobile_mode'     => 'always',
				'marker'          => 'radio',
				'sheet_title'     => $text( 'sort_title', __( 'مرتب سازی بر اساس', 'tekto-core' ) ),
				'relevance_label' => $s['relevance_label'] ?? '',
			] );
			$c->sort->embedded = true;
		}

		return $c;
	}

	/** طرح: دسته های فرعی، شاخه، برند */
	public static function default_groups(): array {
		$rows  = [
			[ '_id' => 'sub', 'type' => 'sub' ],
			[ '_id' => 'branch', 'type' => 'branch' ],
		];
		$brand = Filter_Config::brand_taxonomy();
		if ( '' !== $brand ) {
			$rows[] = [ '_id' => 'brand', 'type' => 'tax', 'taxonomy' => $brand ];
		}

		return $rows;
	}

	/** طرح موبایل: پیش فرض، جدید ترین، پرفروش ترین، تخفیف دار، ارزان ترین، گران ترین */
	public static function default_sorts(): array {
		return [
			[ 'sort' => 'menu_order', 'label' => __( 'پیش فرض', 'tekto-core' ) ],
			[ 'sort' => 'views', 'label' => __( 'پربازدید ترین', 'tekto-core' ) ],
			[ 'sort' => 'date', 'label' => __( 'جدید ترین', 'tekto-core' ) ],
			[ 'sort' => 'popularity', 'label' => __( 'پرفروش ترین', 'tekto-core' ) ],
			[ 'sort' => 'sale', 'label' => __( 'تخفیف دار', 'tekto-core' ) ],
			[ 'sort' => 'price', 'label' => __( 'ارزان ترین', 'tekto-core' ) ],
			[ 'sort' => 'price-desc', 'label' => __( 'گران ترین', 'tekto-core' ) ],
		];
	}

	/** تعداد فیلترهای فعال (هر سوییچ ۱، هر گزینهٔ بخش‌ها ۱، قیمت ۱) — برای «حذف فیلتر ها (۱)» */
	public static function active_count(): int {
		$n = 0;
		foreach ( List_Terms::requested() as $f ) {
			$n += ! empty( $f['flag'] ) ? 1 : count( $f['ids'] );
		}

		return $n + ( null !== List_Price::requested() ? 1 : 0 );
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}
}
