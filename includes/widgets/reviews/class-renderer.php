<?php
namespace Tekto_Core\Widgets\Reviews;

use Tekto_Core\Reviews\Card;
use Tekto_Core\Reviews\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فهرست نظرات: مرتب‌سازی (اختیاری)، کارت‌ها، «نمایش بیشتر».
 */
final class Renderer {

	/** @return array{html:string,more:bool,total:int} یک صفحه کارت (برای اولین نمایش و REST) */
	public static function page( Config $c, \WP_Post $post, int $page, string $sort, array $ctx = [] ): array {
		$result = Store::query( $post, $page, $c->per_page, $sort );
		$ids    = array_map( static function ( $cm ) {
			return (int) $cm->comment_ID;
		}, $result['comments'] );
		$tree   = Store::replies( $post->ID, $ids );
		$o      = $c->card_options( $post, $ctx );
		$html   = '';

		foreach ( $result['comments'] as $cm ) {
			$html .= Card::render( $cm, $tree[ (int) $cm->comment_ID ] ?? [], $o );
		}

		return [ 'html' => $html, 'more' => $page * $c->per_page < $result['total'], 'total' => $result['total'] ];
	}

	public static function render( Config $c, \WP_Post $post, array $data ): string {
		$page = self::page( $c, $post, 1, $c->sort, [ 'el' => $data['element'] ?? '', 'doc' => $data['document'] ?? 0 ] );

		$html = '<div class="tk-rv" data-tk-rv="' . esc_attr( (string) wp_json_encode( $data + [ 'more' => $page['more'], 'sort' => $c->sort ] ) ) . '">';

		if ( $c->show_sort && $page['total'] > 1 ) {
			$sorts = [
				'newest'      => __( 'جدیدترین', 'tekto-core' ),
				'helpful'     => __( 'مفیدترین', 'tekto-core' ),
				'rating_high' => __( 'بیشترین امتیاز', 'tekto-core' ),
				'rating_low'  => __( 'کمترین امتیاز', 'tekto-core' ),
				'oldest'      => __( 'قدیمی‌ترین', 'tekto-core' ),
			];
			$html .= '<div class="tk-rv__toolbar"><label class="tk-rv__sort"><span>' . esc_html__( 'مرتب‌سازی:', 'tekto-core' ) . '</span><select>';
			foreach ( $sorts as $key => $label ) {
				$html .= '<option value="' . esc_attr( $key ) . '"' . selected( $c->sort, $key, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select></label></div>';
		}

		$html .= '<div class="tk-rv__list" aria-live="polite">' . ( '' !== $page['html'] ? $page['html'] : '<p class="tk-rv__empty">' . esc_html( $c->empty_text ) . '</p>' ) . '</div>';
		$html .= '<button type="button" class="tk-rv__more"' . ( $page['more'] ? '' : ' hidden' ) . '>' . esc_html( $c->more_text ) . '</button>';

		return $html . '</div>';
	}
}
