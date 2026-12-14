<?php
namespace Tekto_Core\Widgets\Text_Links;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی ویجت «لینک‌های متنی».
 * ظاهر همه متغیر CSS است؛ اینجا فقط آنچه روی مارکاپ اثر دارد.
 */
final class Config {

	/** مقصدهای ترمی: نوع لینک => طبقه‌بندی */
	public const TERM_TYPES = [ 'product_cat' => 'product_cat', 'category' => 'category' ];

	/** @var array<int,array{id:string,text:string,link:array,taxonomy:string,term:int,active:bool,page:bool}> page = لینک همین صفحه */
	public $items = [];

	/** @var string نام فهرست برای صفحه‌خوان */
	public $label = '';

	/** @var bool لینکِ صفحهٔ فعلی خودکار فعال شود */
	public $auto = true;

	public static function from_settings( array $s ): self {
		$c = new self();

		foreach ( (array) ( $s['items'] ?? [] ) as $i => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$text = trim( (string) ( $row['text'] ?? '' ) );
			if ( '' === $text ) {
				continue;
			}
			$id   = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $row['_id'] ?? '' ) );
			$type = (string) ( $row['link_type'] ?? 'url' );
			$tax  = self::TERM_TYPES[ $type ] ?? '';
			$term = '' !== $tax ? $row[ $type ] ?? 0 : 0;
			$term = is_array( $term ) ? reset( $term ) : $term; // SELECT2 تکی گاهی آرایه است
			$c->items[] = [
				'id'       => '' !== $id ? $id : 'i' . $i,
				'text'     => $text,
				'link'     => '' === $tax && is_array( $row['link'] ?? null ) ? $row['link'] : [],
				'taxonomy' => $tax,
				'term'     => max( 0, (int) $term ),
				'active' => 'yes' === ( $row['active'] ?? '' ),
				'page'   => false,
			];
		}

		$c->label = trim( (string) ( $s['aria_label'] ?? '' ) );
		$c->auto  = 'yes' === ( $s['auto_active'] ?? 'yes' );

		return $c;
	}

	/**
	 * آیا لینک همان صفحهٔ فعلی است؟ میزبان و مسیر و کوئری مقایسه می‌شوند؛
	 * پروتکل، / پایانی و #بخش نه. لینک خالی، # و لینک بیرونی هرگز.
	 */
	public static function is_current( string $href, string $current ): bool {
		$a = self::normal( $href, $current );
		$b = self::normal( $current, $current );

		return '' !== $a && $a === $b;
	}

	private static function normal( string $url, string $base ): string {
		$url = trim( $url );
		if ( '' === $url || '#' === $url[0] ) {
			return '';
		}
		$url  = strtok( $url, '#' );
		$p    = wp_parse_url( $url );
		$home = wp_parse_url( $base );
		if ( false === $p || false === $home ) {
			return '';
		}
		$host = strtolower( (string) ( $p['host'] ?? ( $home['host'] ?? '' ) ) );
		$path = '/' . trim( rawurldecode( (string) ( $p['path'] ?? '' ) ), '/' );

		return $host . $path . ( isset( $p['query'] ) && '' !== $p['query'] ? '?' . $p['query'] : '' );
	}
}
