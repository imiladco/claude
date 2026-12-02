<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سوالات متداول از فیلد تکرارشوندهٔ (repeater) متاباکس جت‌انجین.
 *
 * جت‌انجین تعریف متاباکس‌ها را در گزینهٔ jet_engine_meta_boxes و مقدار
 * repeater را در متای پست (آرایهٔ item-0، item-1… از زیرفیلدها) نگه می‌دارد؛
 * مستقیم همین‌ها خوانده می‌شوند تا به API داخلی جت‌انجین (که بین نسخه‌ها
 * عوض می‌شود) وابسته نباشیم. اگر جت‌انجین نصب نباشد فقط سوالات ثابت
 * ویجت نمایش داده می‌شوند.
 */
final class Faq_Source {

	public const OPTION = 'jet_engine_meta_boxes';

	private const QUESTION_HINTS = [ 'question', 'soal', 'sual', 'title', 'q', 'سوال', 'پرسش' ];
	private const ANSWER_HINTS   = [ 'answer', 'javab', 'content', 'text', 'desc', 'a', 'جواب', 'پاسخ' ];

	/**
	 * فیلدهای repeater متاباکس‌های محصول: نام => [ 'title', 'fields' => [ نام => نوع ] ]
	 *
	 * @return array<string,array{title:string,fields:array<string,string>}>
	 */
	public static function repeaters( string $post_type = 'product' ): array {
		$out = [];
		foreach ( (array) get_option( self::OPTION, [] ) as $box ) {
			if ( ! is_array( $box ) ) {
				continue;
			}
			$args  = (array) ( $box['args'] ?? [] );
			$types = (array) ( $args['allowed_post_type'] ?? [] );
			if ( 'post' !== ( $args['object_type'] ?? 'post' ) || ( $types && ! in_array( $post_type, $types, true ) ) ) {
				continue;
			}
			foreach ( (array) ( $box['meta_fields'] ?? [] ) as $f ) {
				if ( ! is_array( $f ) || 'repeater' !== ( $f['type'] ?? '' ) || empty( $f['name'] ) ) {
					continue;
				}
				$fields = [];
				foreach ( (array) ( $f['repeater-fields'] ?? [] ) as $sub ) {
					if ( is_array( $sub ) && ! empty( $sub['name'] ) ) {
						$fields[ (string) $sub['name'] ] = (string) ( $sub['type'] ?? 'text' );
					}
				}
				$out[ (string) $f['name'] ] = [ 'title' => (string) ( $f['title'] ?? $f['name'] ), 'fields' => $fields ];
			}
		}

		return $out;
	}

	/** برای کنترل انتخاب: نام => «عنوان (نام)» */
	public static function options(): array {
		$out = [];
		foreach ( self::repeaters() as $name => $r ) {
			$out[ $name ] = $r['title'] . ' (' . $name . ')';
		}

		return $out;
	}

	/**
	 * سوال‌ها و جواب‌های یک محصول.
	 *
	 * @return array<int,array{q:string,a:string}>
	 */
	public static function items( int $post_id, string $field, string $q_key = '', string $a_key = '' ): array {
		if ( $post_id <= 0 || '' === $field ) {
			return [];
		}
		$raw = get_post_meta( $post_id, $field, true );
		if ( is_string( $raw ) && '' !== $raw ) {
			$raw = maybe_unserialize( $raw );
			if ( is_string( $raw ) ) {
				$raw = json_decode( $raw, true );
			}
		}
		if ( ! is_array( $raw ) ) {
			return [];
		}

		$def = self::repeaters()[ $field ]['fields'] ?? [];
		[ $q_key, $a_key ] = self::keys( $raw, $def, $q_key, $a_key );

		$out = [];
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$q = trim( (string) ( is_scalar( $row[ $q_key ] ?? null ) ? $row[ $q_key ] : '' ) );
			$a = trim( (string) ( is_scalar( $row[ $a_key ] ?? null ) ? $row[ $a_key ] : '' ) );
			if ( '' !== $q && '' !== $a ) {
				$out[] = [ 'q' => $q, 'a' => $a ];
			}
		}

		return $out;
	}

	/**
	 * کلید زیرفیلدهای سوال و جواب: دستی، وگرنه از تعریف متاباکس (اولین
	 * متن = سوال، اولین متن چندخطی/ویرایشگر = جواب)، وگرنه از نام کلیدها،
	 * وگرنه دو کلید اول.
	 */
	public static function keys( array $rows, array $def, string $q_key, string $a_key ): array {
		$sample = [];
		foreach ( $rows as $row ) {
			if ( is_array( $row ) ) {
				$sample = array_keys( $row );
				break;
			}
		}
		$keys = $def ? array_keys( $def ) : $sample;

		if ( '' === $q_key ) {
			foreach ( $def as $k => $t ) {
				if ( 'text' === $t ) {
					$q_key = $k;
					break;
				}
			}
			$q_key = '' !== $q_key ? $q_key : self::hint( $keys, self::QUESTION_HINTS, '' );
		}
		if ( '' === $a_key ) {
			foreach ( $def as $k => $t ) {
				if ( in_array( $t, [ 'textarea', 'wysiwyg' ], true ) && $k !== $q_key ) {
					$a_key = $k;
					break;
				}
			}
			$a_key = '' !== $a_key ? $a_key : self::hint( $keys, self::ANSWER_HINTS, $q_key );
		}
		$rest = array_values( array_diff( $keys, [ $q_key, $a_key ] ) );
		if ( '' === $q_key ) {
			$q_key = (string) array_shift( $rest );
		}
		if ( '' === $a_key ) {
			$a_key = (string) array_shift( $rest );
		}

		return [ $q_key, $a_key ];
	}

	private static function hint( array $keys, array $hints, string $not ): string {
		foreach ( $hints as $h ) {
			foreach ( $keys as $k ) {
				$k = (string) $k;
				if ( $k === $not ) {
					continue;
				}
				$l = strtolower( $k );
				if ( $l === $h || ( strlen( $h ) > 2 && false !== strpos( $l, $h ) ) ) {
					return $k;
				}
			}
		}

		return '';
	}
}
