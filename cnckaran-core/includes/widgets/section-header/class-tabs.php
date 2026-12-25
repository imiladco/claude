<?php
namespace Cnckaran_Core\Widgets\Section_Header;

use Cnckaran_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب‌های دسته‌بندی: کدام دسته‌ها، به چه ترتیبی، با چه نام و لینکی.
 */
final class Tabs {

	/**
	 * @return array<int,array{id:int,label:string,url:string,count:int}>
	 */
	public static function build( Config $c ): array {
		if ( ! $c->categories ) {
			return [];
		}

		// ترتیب درخت همان ترتیب انتخابگر است (والد، سپس زیرشاخه‌هایش)
		$tree  = array_keys( Terms::hierarchical_options( 'product_cat' ) );
		$order = array_flip( $tree );
		$tabs  = [];

		foreach ( $c->categories as $id ) {
			$term = get_term( $id, 'product_cat' );
			if ( ! $term || is_wp_error( $term ) ) {
				continue; // دستهٔ حذف‌شده بی‌صدا کنار می‌رود
			}
			if ( $c->hide_empty && (int) $term->count <= 0 ) {
				continue;
			}

			$url    = get_term_link( $term );
			$tabs[] = [
				'id'    => (int) $term->term_id,
				'label' => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
				'url'   => is_wp_error( $url ) ? '' : (string) $url,
				'count' => (int) $term->count,
				'tree'  => $order[ (int) $term->term_id ] ?? PHP_INT_MAX,
			];
		}

		return self::sort( $tabs, $c->order );
	}

	/** جدا از build تا بدون وردپرس تست شود */
	public static function sort( array $tabs, string $order ): array {
		usort( $tabs, static function ( $a, $b ) use ( $order ) {
			if ( Config::ORDER_NAME === $order ) {
				return strcmp( $a['label'], $b['label'] );
			}
			if ( Config::ORDER_COUNT === $order && $a['count'] !== $b['count'] ) {
				return $b['count'] <=> $a['count'];
			}
			return ( $a['tree'] ?? 0 ) <=> ( $b['tree'] ?? 0 );
		} );

		return array_map( static function ( $tab ) {
			unset( $tab['tree'] );
			return $tab;
		}, $tabs );
	}
}
