<?php
namespace Tekto_Core\Widgets\List_Toggles;

use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Integrations\List_Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «سوییچ‌های فیلتر و تعداد کالا».
 */
final class Config {

	public $source = 'archive';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';

	/**
	 * سوییچ‌های قابل نمایش.
	 *
	 * @var array<int,array{id:string,label:string,key:string,param:string,value:string,on:bool}>
	 */
	public $toggles = [];
	/** سوییچ‌هایی که شرطشان پیدا نشد (فقط برای راهنمای ویرایشگر) */
	public $missing = [];
	/** @var string before | after (کلید نسبت به برچسب) */
	public $switch_side = 'after';

	public $show_count = true;
	public $count_before = '';
	public $count_after = '';
	public $count_zero = '';
	/** @var string end | start */
	public $count_side = 'end';
	public $divider = true;
	public $persian = true;

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->source    = List_Source::source( $s['source'] ?? 'archive' );
		$c->query_id  = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->jet_query = absint( $s['jet_query'] ?? 0 );
		$c->target    = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );

		$c->switch_side  = 'before' === ( $s['switch_side'] ?? '' ) ? 'before' : 'after';
		$c->show_count   = $on( 'show_count', true );
		$c->count_before = isset( $s['count_before'] ) && is_scalar( $s['count_before'] ) ? trim( (string) $s['count_before'] ) : '';
		$c->count_after  = $text( 'count_after', __( 'کالا یافت شد', 'tekto-core' ) );
		$c->count_zero   = $text( 'count_zero', __( 'کالایی یافت نشد', 'tekto-core' ) );
		$c->count_side   = 'start' === ( $s['count_side'] ?? '' ) ? 'start' : 'end';
		$c->divider      = $on( 'divider', true );
		$c->persian      = $on( 'persian_digits', true );

		$filters = List_Terms::requested();
		$items   = isset( $s['toggles'] ) && is_array( $s['toggles'] ) ? $s['toggles'] : self::defaults();
		foreach ( $items as $i => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$type  = (string) ( $item['type'] ?? 'stock' );
			$label = isset( $item['label'] ) && is_scalar( $item['label'] ) && '' !== trim( (string) $item['label'] ) ? trim( (string) $item['label'] ) : self::label( $type );
			$id    = (string) ( $item['_id'] ?? 't' . $i );
			if ( in_array( $type, List_Terms::FLAGS, true ) ) {
				$c->toggles[] = [ 'id' => $id, 'label' => $label, 'key' => $type, 'param' => List_Terms::PREFIX . $type, 'value' => '1', 'on' => isset( $filters[ $type ] ) ];
				continue;
			}
			// سوییچ روی یک ترم: «ارسال رایگان» = کلاس حمل/برچسب «ارسال رایگان»
			$term = self::term( (string) ( $item['term'] ?? '' ) );
			if ( ! $term ) {
				$c->missing[] = $label;
				continue;
			}
			[ $key, $term_id ] = $term;
			$c->toggles[] = [ 'id' => $id, 'label' => $label, 'key' => $key, 'param' => List_Terms::PREFIX . $key, 'value' => (string) $term_id, 'on' => in_array( $term_id, $filters[ $key ]['ids'] ?? [], true ) ];
		}

		return $c;
	}

	/** پیش‌فرض طبق طرح */
	public static function defaults(): array {
		return [
			[ '_id' => 'free', 'type' => 'term', 'term' => '', 'label' => __( 'ارسال رایگان', 'tekto-core' ) ],
			[ '_id' => 'stock', 'type' => 'stock', 'label' => __( 'کالاهای موجود', 'tekto-core' ) ],
		];
	}

	public static function label( string $type ): string {
		$labels = [
			'stock'    => __( 'کالاهای موجود', 'tekto-core' ),
			'sale'     => __( 'تخفیف‌دار', 'tekto-core' ),
			'featured' => __( 'محصولات ویژه', 'tekto-core' ),
			'term'     => __( 'ارسال رایگان', 'tekto-core' ),
		];

		return $labels[ $type ] ?? $labels['stock'];
	}

	/**
	 * «key:id» → [کلید پارامتر، شناسهٔ ترم]؛ خالی = خودکار: کلاس حمل یا
	 * برچسبی که نامش «ارسال رایگان» / free shipping است.
	 *
	 * @return array{0:string,1:int}|null
	 */
	public static function term( string $value ): ?array {
		if ( preg_match( '/^([a-z0-9_\-]+):(\d+)$/', $value, $m ) ) {
			$tax  = List_Terms::taxonomy( $m[1] );
			$term = '' !== $tax ? get_term( (int) $m[2], $tax ) : null;
			return $term && ! is_wp_error( $term ) ? [ $m[1], (int) $m[2] ] : null;
		}
		if ( '' !== $value ) {
			return null;
		}
		foreach ( [ 'ship' => 'product_shipping_class', 'product_tag' => 'product_tag' ] as $key => $tax ) {
			if ( '' === List_Terms::taxonomy( $key ) ) {
				continue;
			}
			$terms = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false, 'number' => 200 ] );
			foreach ( is_array( $terms ) ? $terms : [] as $t ) {
				if ( preg_match( '/رایگان|free/iu', $t->name . ' ' . rawurldecode( $t->slug ) ) ) {
					return [ $key, (int) $t->term_id ];
				}
			}
		}

		return null;
	}

	/** گزینه‌های «کدام ترم» برای کنترل: کلاس‌های حمل، برچسب‌ها، برند، ویژگی‌ها */
	public static function term_options(): array {
		$out  = [ '' => __( 'خودکار: کلاس حمل یا برچسب «ارسال رایگان»', 'tekto-core' ) ];
		$taxes = [ 'ship' => 'product_shipping_class' ];
		foreach ( List_Terms::taxonomies() as $tax ) {
			if ( 'product_cat' !== $tax ) {
				$taxes[ $tax ] = $tax;
			}
		}
		foreach ( $taxes as $key => $tax ) {
			if ( ! function_exists( 'taxonomy_exists' ) || ! taxonomy_exists( $tax ) ) {
				continue;
			}
			$obj   = get_taxonomy( $tax );
			$name  = $obj && isset( $obj->labels->singular_name ) ? $obj->labels->singular_name : $tax;
			$terms = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false, 'number' => 200 ] );
			foreach ( is_array( $terms ) ? $terms : [] as $t ) {
				$out[ $key . ':' . $t->term_id ] = $name . ' › ' . $t->name;
			}
		}

		return $out;
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}
}
