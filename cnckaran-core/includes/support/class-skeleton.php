<?php
namespace Cnckaran_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * اسکلتونِ کارت: قطعه‌هایی که مدیر در ویجت می‌چیند → HTML.
 *
 *   .ck-sk__card
 *     .ck-sk__row[.is-push]        هر ردیف؛ قطعه‌های «کنار قبلی» در یک ردیف‌اند
 *       .ck-sk__part--image|line|block
 *
 * اندازه‌ها متغیر CSS درون‌خطی‌اند؛ مقدار فقط پس از اعتبارسنجی چاپ می‌شود.
 */
final class Skeleton {

	private const UNITS = [ 'px', '%', 'em' ];

	/** چیدمان پیش‌فرض، هم‌شکل کارت طرح (تصویر، دسته، نام، قیمت + دکمه) */
	public static function defaults(): array {
		$px  = static function ( $n ) {
			return [ 'size' => $n, 'unit' => 'px' ];
		};
		$pct = static function ( $n ) {
			return [ 'size' => $n, 'unit' => '%' ];
		};

		return [
			[ 'sk_type' => 'image', 'sk_ratio' => 1.25, 'sk_width' => $pct( 100 ), 'sk_radius' => $px( 12 ), 'sk_top' => $px( 0 ), 'sk_inset' => $px( 0 ) ],
			[ 'sk_type' => 'line', 'sk_width' => $pct( 38 ), 'sk_height' => $px( 11 ), 'sk_radius' => $px( 6 ), 'sk_top' => $px( 18 ), 'sk_inset' => $px( 8 ) ],
			[ 'sk_type' => 'line', 'sk_width' => $pct( 78 ), 'sk_height' => $px( 15 ), 'sk_radius' => $px( 7 ), 'sk_top' => $px( 12 ), 'sk_inset' => $px( 8 ) ],
			[ 'sk_type' => 'line', 'sk_width' => $pct( 45 ), 'sk_height' => $px( 17 ), 'sk_radius' => $px( 8 ), 'sk_top' => $px( 18 ), 'sk_inset' => $px( 8 ), 'sk_push' => 'yes' ],
			[ 'sk_type' => 'block', 'sk_width' => $px( 40 ), 'sk_height' => $px( 40 ), 'sk_radius' => $px( 12 ), 'sk_same_row' => 'yes' ],
		];
	}

	/** @param array<int,array> $items ردیف‌های تکرارشونده */
	public static function card( array $items ): string {
		$rows = [];
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			if ( $rows && 'yes' === ( $item['sk_same_row'] ?? '' ) ) {
				$rows[ count( $rows ) - 1 ]['parts'][] = self::part( $item );
				continue;
			}
			$rows[] = [
				'push'  => 'yes' === ( $item['sk_push'] ?? '' ),
				'style' => self::vars( [ '--ck-sk-top' => $item['sk_top'] ?? null, '--ck-sk-inset' => $item['sk_inset'] ?? null ] ),
				'parts' => [ self::part( $item ) ],
			];
		}

		$html = '<div class="ck-sk__card">';
		foreach ( $rows as $row ) {
			$html .= '<div class="ck-sk__row' . ( $row['push'] ? ' is-push' : '' ) . '"' . self::style( $row['style'] ) . '>' . implode( '', $row['parts'] ) . '</div>';
		}

		return $html . '</div>';
	}

	private static function part( array $item ): string {
		$type = in_array( $item['sk_type'] ?? '', [ 'image', 'line', 'block' ], true ) ? $item['sk_type'] : 'line';
		$vars = self::vars( [
			'--ck-sk-w' => $item['sk_width'] ?? null,
			'--ck-sk-h' => 'image' === $type ? null : ( $item['sk_height'] ?? null ),
			'--ck-sk-r' => $item['sk_radius'] ?? null,
		] );

		$ratio = $item['sk_ratio'] ?? '';
		if ( 'image' === $type && is_numeric( $ratio ) && (float) $ratio > 0 ) {
			$vars .= '--ck-sk-ratio:' . round( min( 10, max( 0.1, (float) $ratio ) ), 3 ) . ';';
		}

		return '<span class="ck-sk__part ck-sk__part--' . $type . '"' . self::style( $vars ) . '></span>';
	}

	/** @param array<string,mixed> $values نام متغیر => مقدار کنترل SLIDER */
	private static function vars( array $values ): string {
		$out = '';
		foreach ( $values as $name => $value ) {
			$size = is_array( $value ) ? ( $value['size'] ?? '' ) : '';
			if ( ! is_numeric( $size ) ) {
				continue;
			}
			$unit = in_array( $value['unit'] ?? '', self::UNITS, true ) ? $value['unit'] : 'px';
			$out .= $name . ':' . (float) $size . $unit . ';';
		}

		return $out;
	}

	private static function style( string $css ): string {
		return '' !== $css ? ' style="' . esc_attr( $css ) . '"' : '';
	}
}
