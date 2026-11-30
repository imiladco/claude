<?php
namespace Tekto_Core\Widgets\Toc;

use Tekto_Core\Widgets\Content\Config as Content_Config;
use Tekto_Core\Widgets\Content\Enhancer;
use Tekto_Core\Widgets\Content\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تیترهای محتوای مطلب با همان شناسه‌هایی که ویجت «توضیحات و محتوا»
 * می‌سازد (همان مسیر پردازش و Enhancer::heading_ids)، پس لینک‌ها همیشه
 * درست‌اند و فهرست بدون جاوااسکریپت هم ساخته می‌شود.
 */
final class Headings {

	/**
	 * @param int[] $levels
	 * @return array<int,array{level:int,id:string,text:string}>
	 */
	public static function from_post( ?\WP_Post $post, array $levels ): array {
		if ( ! $post ) {
			return [];
		}

		$c       = Content_Config::from_settings( [] );
		$c->words = 0;
		$html    = Source::html( $c, $post );
		if ( $c->skip_featured ) {
			$featured = (int) get_post_thumbnail_id( $post );
			$html     = $featured ? Enhancer::without_image( $html, $featured ) : $html;
		}

		return self::from_html( Enhancer::heading_ids( $html ), $levels );
	}

	/** @return array<int,array{level:int,id:string,text:string}> */
	public static function from_html( string $html, array $levels ): array {
		preg_match_all( '#<h([2-4])\b[^>]*\sid=(["\'])([^"\']+)\2[^>]*>(.*?)</h\1>#is', $html, $m, PREG_SET_ORDER );
		$out = [];
		foreach ( $m as $h ) {
			$level = (int) $h[1];
			$text  = trim( html_entity_decode( wp_strip_all_tags( $h[4] ), ENT_QUOTES, 'UTF-8' ) );
			if ( in_array( $level, $levels, true ) && '' !== $text ) {
				$out[] = [ 'level' => $level, 'id' => html_entity_decode( $h[3], ENT_QUOTES, 'UTF-8' ), 'text' => $text ];
			}
		}

		return $out;
	}
}
