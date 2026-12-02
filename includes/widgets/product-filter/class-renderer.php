<?php
namespace Tekto_Core\Widgets\Product_Filter;

use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Integrations\Term_Facets;
use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   form.tk-pf[data-tk-pf][data-tk-sync][data-tk-sync-replace]
 *     div.tk-pf__chips (فیلترهای فعال + حذف همه)
 *     section.tk-pf__group[data-param].is-open
 *       button.tk-pf__head[aria-expanded] > span.tk-pf__title + span.tk-pf__badge + chevron
 *       div.tk-pf__body > div.tk-pf__inner > fieldset
 *         input.tk-pf__search · ul.tk-pf__list > li.tk-pf__item > label.tk-pf__opt
 *           input[type=checkbox] + span.tk-pf__box + span.tk-pf__name + span.tk-pf__count
 *         button.tk-pf__more
 *     button.tk-pf__apply (حالت «با دکمه» و بدون جاوااسکریپت)
 */
final class Renderer {

	/** @var array<string,array> گروه‌های رندرشده برای برچسب‌های فعال */
	private static $rendered = [];

	/**
	 * @param array $icons check, chevron (HTML آماده)
	 */
	public static function render( Config $c, string $uid, array $icons, bool $editing ): string {
		self::$rendered = [];
		$filters = List_Terms::requested();
		$context = List_Terms::context_term();
		$groups  = '';

		foreach ( $c->groups as $g ) {
			if ( $g['only_shop'] && $context ) {
				continue; // داخل دسته، دسته‌های اصلی معنا ندارد
			}
			$groups .= self::group( $c, $g, $filters[ $g['key'] ]['ids'] ?? [], $uid, $icons );
		}

		if ( '' === $groups && ! $editing ) {
			return '';
		}

		$base   = (string) get_pagenum_link( 1, false );
		$action = strtok( $base, '?' );
		$data   = [ 'query' => $c->key(), 'target' => $c->target, 'apply' => $c->apply, 'remember' => $c->remember, 'uid' => $uid ];

		$html  = '<form class="tk-pf tk-pf--apply-' . esc_attr( $c->apply ) . '" method="get" action="' . esc_url( $action ) . '" data-tk-pf="' . esc_attr( (string) wp_json_encode( $data ) ) . '"' . ( $c->embedded ? ' data-tk-embedded' : ' data-tk-sync="' . esc_attr( $c->key() ) . '" data-tk-sync-replace' ) . '>';
		$html .= $c->chips ? self::chips( $c ) : '';
		$html .= $groups;
		foreach ( self::kept( $_GET ) as $key => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
			$html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
		}
		$html .= '<button type="submit" class="tk-pf__apply">' . esc_html( $c->apply_text ) . '</button>';

		return $html . '</form>';
	}

	/** پارامترهای نشانی جز فیلترهای همین ویجت و شمارهٔ صفحه */
	public static function kept( array $get ): array {
		$out = [];
		foreach ( $get as $key => $value ) {
			// پارامترهای همین ویجت نه؛ سوییچ‌ها (pf_stock، pf_ship…) می‌مانند
			$own = is_string( $key ) && 0 === strpos( $key, List_Terms::PREFIX ) && ! in_array( substr( $key, strlen( List_Terms::PREFIX ) ), array_merge( List_Terms::FLAGS, [ 'ship' ] ), true );
			if ( ! is_string( $key ) || $own || in_array( $key, [ 'paged', 'page', 'product-page' ], true ) || ! preg_match( '/^[A-Za-z0-9_\-]{1,64}$/', $key ) || ! is_scalar( $value ) ) {
				continue;
			}
			$out[ $key ] = sanitize_text_field( wp_unslash( (string) $value ) );
		}

		return array_slice( $out, 0, 30, true );
	}

	private static function group( Config $c, array $g, array $selected, string $uid, array $icons ): string {
		$terms  = Term_Facets::terms( $g );
		$ids    = array_map( 'intval', wp_list_pluck( $terms, 'term_id' ) );
		// شمارش دقیق برای نمایش، یا برای غیرفعال/پنهان کردن گزینهٔ بی‌نتیجه (حتی بی‌نمایش عدد)
		$exact  = 'context' === $c->counts || 'show' !== $c->zero;
		$counts = $exact ? Term_Facets::counts( $g['key'], $g['taxonomy'], $ids ) : [];

		$items = [];
		foreach ( $terms as $t ) {
			$id    = (int) $t->term_id;
			$exact_n = $exact ? (int) ( $counts[ $id ] ?? 0 ) : -1;
			$count   = 'context' === $c->counts ? $exact_n : ( 'total' === $c->counts ? (int) $t->count : -1 );
			$on      = in_array( $id, $selected, true );
			if ( 0 === $exact_n && ! $on && 'hide' === $c->zero ) {
				continue;
			}
			$items[] = [ 'id' => $id, 'name' => (string) $t->name, 'count' => $count, 'on' => $on, 'off' => 0 === $exact_n && ! $on && 'disable' === $c->zero ];
		}

		if ( ! $items && $g['hide_alone'] ) {
			return '';
		}
		self::$rendered[ $g['key'] ] = [ 'g' => $g, 'items' => $items ];

		$id     = 'tk-pf-' . $uid . '-' . $g['key'];
		$open   = 'closed' !== $g['state'] || $selected;
		$cls    = 'tk-pf__group' . ( $open ? ' is-open' : '' ) . ( 'closed_mobile' === $g['state'] && ! $selected ? ' is-closed-mobile' : '' ) . ( $g['collapsible'] ? '' : ' is-static' );
		$badge  = $selected ? '<span class="tk-pf__badge">' . esc_html( Jalali::digits( (string) count( $selected ) ) ) . '</span>' : '';
		$head   = '<span class="tk-pf__title" id="' . esc_attr( $id ) . '-title">' . esc_html( $g['title'] ) . '</span>' . $badge;

		$html  = '<section class="' . esc_attr( $cls ) . '" data-key="' . esc_attr( $g['key'] ) . '" data-param="' . esc_attr( $g['param'] ) . '" data-logic="' . ( $g['and'] ? 'and' : 'or' ) . '">';
		$html .= $g['collapsible']
			? '<button type="button" class="tk-pf__head" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $id ) . '">' . $head . '<span class="tk-pf__chevron" aria-hidden="true">' . $icons['chevron'] . '</span></button>'
			: '<div class="tk-pf__head">' . $head . '</div>';
		$html .= '<div class="tk-pf__body" id="' . esc_attr( $id ) . '"><div class="tk-pf__inner"><fieldset class="tk-pf__fieldset" aria-labelledby="' . esc_attr( $id ) . '-title">';

		if ( $g['search'] && count( $items ) > 6 ) {
			$html .= '<input type="search" class="tk-pf__search" placeholder="' . esc_attr( $c->search_placeholder ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s group title */ __( 'جستجو در %s', 'tekto-core' ), $g['title'] ) ) . '" autocomplete="off">';
		}

		$html .= '<ul class="tk-pf__list">';
		if ( $c->show_all ) {
			$html .= '<li class="tk-pf__item tk-pf__item--all' . ( $selected ? '' : ' is-selected' ) . '"><label class="tk-pf__opt"><input type="checkbox" class="tk-pf__input tk-pf__all"' . ( $selected ? '' : ' checked' ) . '>' . self::box( $icons ) . '<span class="tk-pf__name">' . esc_html( $g['all_label'] ) . '</span></label></li>';
		}
		$extra = 0;
		foreach ( $items as $i => $it ) {
			$hidden = $g['limit'] > 0 && $i >= $g['limit'] && ! $it['on'];
			$extra += $hidden ? 1 : 0;
			$html  .= '<li class="tk-pf__item' . ( $it['on'] ? ' is-selected' : '' ) . ( $it['off'] ? ' is-disabled' : '' ) . ( $hidden ? ' is-extra' : '' ) . '" data-name="' . esc_attr( List_Search::normalize( $it['name'] ) ) . '">'
				. '<label class="tk-pf__opt"><input type="checkbox" class="tk-pf__input" name="' . esc_attr( $g['param'] ) . '[]" value="' . (int) $it['id'] . '"' . ( $it['on'] ? ' checked' : '' ) . ( $it['off'] ? ' disabled' : '' ) . '>'
				. self::box( $icons ) . '<span class="tk-pf__name">' . esc_html( $it['name'] ) . '</span>'
				. ( $it['count'] >= 0 ? '<span class="tk-pf__count">' . esc_html( Jalali::digits( (string) $it['count'] ) ) . '</span>' : '' )
				. '</label></li>';
		}
		$html .= '</ul>';
		if ( $extra ) {
			$html .= '<button type="button" class="tk-pf__more" data-more="' . esc_attr( $c->more_text ) . '" data-less="' . esc_attr( $c->less_text ) . '" aria-expanded="false">' . esc_html( $c->more_text ) . ' <span class="tk-pf__more-count">(' . esc_html( Jalali::digits( (string) $extra ) ) . ')</span></button>';
		}
		$html .= '<p class="tk-pf__none" hidden>' . esc_html__( 'موردی پیدا نشد', 'tekto-core' ) . '</p>';

		return $html . '</fieldset></div></div></section>';
	}

	private static function box( array $icons ): string {
		return '<span class="tk-pf__box" aria-hidden="true">' . $icons['check'] . '</span>';
	}

	/** برچسب‌های فعال: هر کدام با ✕، و «حذف همه» */
	private static function chips( Config $c ): string {
		$filters = List_Terms::requested();
		if ( ! $filters ) {
			return '<div class="tk-pf__chips" hidden></div>';
		}
		$html = '';
		foreach ( $c->groups as $g ) {
			foreach ( $filters[ $g['key'] ]['ids'] ?? [] as $id ) {
				$term = get_term( $id, $g['taxonomy'] );
				if ( $term && ! is_wp_error( $term ) ) {
					$html .= '<button type="button" class="tk-pf__chip" data-param="' . esc_attr( $g['param'] ) . '" data-value="' . (int) $id . '" aria-label="' . esc_attr( sprintf( /* translators: %s term */ __( 'حذف فیلتر %s', 'tekto-core' ), $term->name ) ) . '"><span>' . esc_html( $term->name ) . '</span><span class="tk-pf__chip-x" aria-hidden="true">×</span></button>';
				}
			}
		}
		if ( '' === $html ) {
			return '<div class="tk-pf__chips" hidden></div>';
		}

		return '<div class="tk-pf__chips"><div class="tk-pf__chips-head"><span class="tk-pf__chips-title">' . esc_html( $c->chips_title ) . '</span><button type="button" class="tk-pf__clear">' . esc_html( $c->clear_text ) . '</button></div><div class="tk-pf__chips-list">' . $html . '</div></div>';
	}
}
