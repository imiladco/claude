<?php
namespace Tekto_Core\Widgets\Blog_Header;

use Tekto_Core\Integrations\Loop_Filter;
use Tekto_Core\Support\Jalali;
use Tekto_Core\Support\Terms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تب‌های دسته: همهٔ دسته‌ها (به‌جز خالی‌ها و استثناها) یا انتخاب دستی.
 */
final class Tabs {

	/**
	 * @return array<int,array{id:int,label:string,count:int,link:string}>
	 */
	public static function terms( Config $c ): array {
		$args = [ 'taxonomy' => $c->taxonomy, 'hide_empty' => $c->hide_empty, 'number' => 200 ];

		if ( 'manual' === $c->source ) {
			if ( ! $c->categories ) {
				return [];
			}
			$args['include']    = $c->categories;
			$args['hide_empty'] = false;
		} else {
			if ( $c->exclude ) {
				$args['exclude'] = $c->exclude;
			}
			if ( $c->only_top ) {
				$args['parent'] = 0;
			}
		}

		$terms = get_terms( $args );
		if ( ! is_array( $terms ) ) {
			return [];
		}

		$tree = array_flip( array_keys( Terms::hierarchical_options( $c->taxonomy ) ) );
		$tabs = [];
		foreach ( $terms as $term ) {
			if ( ! is_object( $term ) || ( 'manual' === $c->source && $c->hide_empty && (int) $term->count <= 0 ) ) {
				continue;
			}
			if ( 'manual' !== $c->source && in_array( (int) $term->term_id, $c->exclude, true ) ) {
				continue;
			}
			if ( $c->only_top && 'manual' !== $c->source && (int) ( $term->parent ?? 0 ) > 0 ) {
				continue;
			}
			$link   = get_term_link( $term );
			$tabs[] = [
				'id'    => (int) $term->term_id,
				'label' => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
				'count' => (int) $term->count,
				'link'  => is_string( $link ) ? $link : '',
				'tree'  => $tree[ (int) $term->term_id ] ?? PHP_INT_MAX,
				'pick'  => array_search( (int) $term->term_id, $c->categories, true ),
			];
		}

		$order = 'selection' === $c->order && 'manual' !== $c->source ? 'tree' : $c->order;
		usort( $tabs, static function ( $a, $b ) use ( $order ) {
			if ( 'name' === $order ) {
				return strcmp( $a['label'], $b['label'] );
			}
			if ( 'count' === $order && $a['count'] !== $b['count'] ) {
				return $b['count'] <=> $a['count'];
			}
			if ( 'selection' === $order ) {
				return (int) $a['pick'] <=> (int) $b['pick'];
			}
			return $a['tree'] <=> $b['tree'];
		} );

		if ( $c->limit ) {
			$tabs = array_slice( $tabs, 0, $c->limit );
		}

		return array_map( static function ( $t ) {
			unset( $t['tree'], $t['pick'] );
			return $t;
		}, $tabs );
	}

	/**
	 * گزینه‌های آمادهٔ Header_Renderer::options: هر تب نشانی همین صفحه با
	 * پارامتر فیلتر (برای بارگذاری لوپ گرید) و لینک صفحهٔ دسته (برای «مشاهده
	 * همه») را دارد. تب فعال از پارامتر درخواست.
	 *
	 * @param string $page_url نشانی فعلی صفحه
	 * @param int    $current  دستهٔ فعال (از درخواست)
	 */
	public static function items( Config $c, array $terms, string $page_url, int $current ): array {
		$param = Loop_Filter::param( $c->query_id );
		$base  = remove_query_arg( [ $param, 'paged', 'page' ], $page_url );
		$base  = preg_replace( '#/page/\d+/?(?=$|\?)#', '/', $base );
		$items = [];

		if ( $c->show_all ) {
			$items[] = [
				'label'   => '' !== $c->all_text ? $c->all_text : __( 'همه دسته ها', 'tekto-core' ),
				'url'     => '',
				'filters' => [ 'term' => 0, 'url' => $base ],
				'active'  => 0 === $current,
			];
		}

		foreach ( $terms as $t ) {
			$label   = $t['label'] . ( $c->show_count ? ' (' . Jalali::digits( (string) $t['count'] ) . ')' : '' );
			$items[] = [
				'label'   => $label,
				'url'     => $t['link'],
				'filters' => [ 'term' => $t['id'], 'url' => add_query_arg( $param, $t['id'], $base ) ],
				'active'  => $t['id'] === $current,
			];
		}

		return $items;
	}
}
