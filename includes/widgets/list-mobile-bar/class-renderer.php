<?php
namespace Tekto_Core\Widgets\List_Mobile_Bar;

use Tekto_Core\Integrations\List_Terms;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Jalali;
use Tekto_Core\Widgets\List_Sort\Renderer as Sort_Renderer;
use Tekto_Core\Widgets\Price_Filter\Renderer as Price_Renderer;
use Tekto_Core\Widgets\Product_Filter\Renderer as Filter_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-mb[data-tk-mb][data-tk-sync][data-tk-sync-replace][data-count]
 *     div.tk-mb__bar > button.tk-mb__btn--filters + div.tk-so (مرتب‌سازی، همیشه پنل پایین صفحه)
 *     div.tk-mb__backdrop
 *     div.tk-mb__sheet--main[role=dialog]
 *       div.tk-mb__head (عنوان + ✕) · div.tk-mb__body (سوییچ‌ها، ردیف بخش‌ها و قیمت) · div.tk-mb__foot (حذف · نمایش N کالا)
 *     div.tk-mb__sheet--sub[data-sub][role=dialog] ×n
 *       head · body (فرم همان ویجت دسکتاپ، embedded) · foot (حذف · ثبت فیلتر)
 */
final class Renderer {

	public static function digits( string $s, bool $persian ): string {
		return $persian ? Jalali::digits( $s ) : $s;
	}

	/**
	 * @param array $icons filters, sort, close, chevron, check (HTML آماده)
	 */
	public static function render( Config $c, ?int $count, string $uid, array $icons ): string {
		$id     = 'tk-mb-' . $uid;
		$active = Config::active_count();
		$filters = List_Terms::requested();

		// زیرپنل‌ها: هر بخش فیلتر و قیمت؛ بخشی که گزینه‌ای ندارد ردیف هم ندارد
		$rows = '';
		$subs = '';
		if ( $c->filters ) {
			foreach ( $c->filters->groups as $g ) {
				$one         = clone $c->filters;
				$one->groups = [ $g ];
				$form        = Filter_Renderer::render( $one, $uid . '-' . $g['key'], [ 'check' => $icons['check'], 'chevron' => $icons['chevron'] ], false );
				if ( '' === $form ) {
					continue;
				}
				$n     = count( $filters[ $g['key'] ]['ids'] ?? [] );
				$rows .= self::row( $id, $g['key'], $g['title'], $n, $c, $icons );
				$subs .= self::sheet( $id . '-' . $g['key'], 'sub', $g['title'], $form, $c, $icons, $active, $g['key'] );
			}
		}
		if ( $c->price ) {
			$v = Price_Renderer::values( $c->price, false );
			if ( ! $v['empty'] ) {
				$form  = Price_Renderer::render( $c->price, $v, $uid . '-price', '', [] );
				$rows .= self::row( $id, 'price', $c->price_title, $v['filtered'] ? 1 : 0, $c, $icons );
				$subs .= self::sheet( $id . '-price', 'sub', $c->price_title, $form, $c, $icons, $active, 'price' );
			}
		}

		$toggles = '';
		foreach ( $c->toggles->toggles as $t ) {
			$toggles .= '<label class="tk-lt__toggle tk-mb__row tk-mb__row--toggle' . ( $t['on'] ? ' is-on' : '' ) . '" data-key="' . esc_attr( $t['id'] ) . '">'
				. '<span class="tk-lt__label tk-mb__row-title">' . esc_html( $t['label'] ) . '</span>'
				. '<input type="checkbox" class="tk-lt__input tk-mb__toggle" role="switch" value="' . esc_attr( $t['value'] ) . '" data-param="' . esc_attr( $t['param'] ) . '"' . ( $t['on'] ? ' checked' : '' ) . '>'
				. '<span class="tk-lt__switch" aria-hidden="true"><span class="tk-lt__knob"><svg class="tk-lt__tick" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4l8-9"/></svg></span></span>'
				. '</label>';
		}
		$body = ( '' !== $toggles ? '<div class="tk-lt tk-mb__toggles">' . $toggles . '</div>' : '' ) . $rows;

		$data = [ 'query' => $c->key(), 'target' => $c->target, 'show' => $c->show_text, 'none' => $c->none_text, 'persian' => $c->persian, 'uid' => $uid ];
		$html = '<div class="tk-mb tk-mb--on-' . esc_attr( $c->show_on ) . ( 'inline' !== $c->position ? ' tk-mb--fixed tk-mb--' . esc_attr( $c->position ) : '' ) . '" data-tk-mb="' . esc_attr( (string) wp_json_encode( $data ) ) . '" data-tk-sync="' . esc_attr( $c->key() ) . '" data-tk-sync-replace data-count="' . ( null === $count ? '' : (int) $count ) . '">';

		$html .= '<div class="tk-mb__bar">';
		if ( '' !== $body ) {
			$html .= '<button type="button" class="tk-mb__btn tk-mb__btn--filters" aria-haspopup="dialog" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '-main">'
				. $icons['filters']
				. '<span class="tk-mb__btn-text">' . esc_html( $c->filters_text ) . '</span>'
				. ( $c->show_badge && $active ? '<span class="tk-mb__badge">' . esc_html( self::digits( (string) $active, $c->persian ) ) . '</span>' : '' )
				. '</button>';
		}
		if ( $c->sort && $c->sort->options ) {
			$html .= Sort_Renderer::render( $c->sort, $uid . '-sort', $icons['sort'], $icons['check'], $icons['close'] );
		}
		$html .= '</div>';

		if ( '' !== $body ) {
			$html .= '<div class="tk-mb__backdrop" aria-hidden="true"></div>';
			$html .= self::sheet( $id . '-main', 'main', $c->sheet_title, $body, $c, $icons, $active, '', $count );
			$html .= $subs;
		}

		return $html . '</div>';
	}

	private static function row( string $id, string $key, string $title, int $n, Config $c, array $icons ): string {
		return '<button type="button" class="tk-mb__row tk-mb__row--group" data-sub="' . esc_attr( $key ) . '" aria-haspopup="dialog" aria-controls="' . esc_attr( $id . '-' . $key ) . '">'
			. '<span class="tk-mb__row-title">' . esc_html( $title ) . '</span>'
			. '<span class="tk-mb__row-badge"' . ( $n ? '' : ' hidden' ) . '>' . esc_html( self::digits( (string) $n, $c->persian ) ) . '</span>'
			. '<span class="tk-mb__chev" aria-hidden="true">' . $icons['chevron'] . '</span>'
			. '</button>';
	}

	private static function sheet( string $id, string $type, string $title, string $body, Config $c, array $icons, int $active, string $key = '', ?int $count = null ): string {
		$clear = '<button type="button" class="tk-mb__clear">' . esc_html( $c->clear_text ) . ' <span class="tk-mb__n"' . ( $active ? '' : ' hidden' ) . '>(' . esc_html( self::digits( (string) $active, $c->persian ) ) . ')</span></button>';
		$go    = 'main' === $type
			? '<button type="button" class="tk-mb__show">' . self::show_text( $c, $count ) . '</button>'
			: '<button type="button" class="tk-mb__commit">' . esc_html( $c->commit_text ) . '</button>';

		return '<div class="tk-mb__sheet tk-mb__sheet--' . $type . '" id="' . esc_attr( $id ) . '"' . ( '' !== $key ? ' data-sub="' . esc_attr( $key ) . '"' : '' ) . ' role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $id ) . '-title" tabindex="-1">'
			. '<div class="tk-mb__head"><span class="tk-mb__title" id="' . esc_attr( $id ) . '-title">' . esc_html( $title ) . '</span><button type="button" class="tk-mb__close" aria-label="' . esc_attr__( 'بستن', 'tekto-core' ) . '">' . $icons['close'] . '</button></div>'
			. '<div class="tk-mb__body">' . $body . '</div>'
			. '<div class="tk-mb__foot">' . $clear . $go . '</div>'
			. '</div>';
	}

	/**
	 * ویرایشگر: پنل انتخابی باز و درجا (زیر نوار، نه روی صفحه) تا استایل‌ها
	 * همان لحظه دیده شوند. فقط کلاس اضافه می‌شود؛ مارکاپ همان است.
	 */
	public static function editor_preview( string $html, string $which ): string {
		if ( ! in_array( $which, [ 'main', 'sub', 'sort' ], true ) ) {
			return $html;
		}
		$html = preg_replace( '/^<div class="tk-mb /', '<div class="tk-mb tk-mb--preview tk-mb--preview-' . $which . ' ', $html, 1 );
		if ( 'main' === $which ) {
			return preg_replace( '/class="tk-mb__sheet tk-mb__sheet--main"/', 'class="tk-mb__sheet tk-mb__sheet--main is-preview"', $html, 1 );
		}
		if ( 'sub' === $which ) {
			return preg_replace( '/class="tk-mb__sheet tk-mb__sheet--sub"/', 'class="tk-mb__sheet tk-mb__sheet--sub is-preview"', $html, 1 );
		}

		return preg_replace( '/<div class="tk-so /', '<div class="tk-so is-sheet is-preview ', $html, 1 );
	}

	/** «نمایش ۱۲۰ کالا» (عدد پررنگ) */
	public static function show_text( Config $c, ?int $count ): string {
		if ( 0 === $count ) {
			return esc_html( $c->none_text );
		}
		$num = null === $count ? '' : '<b class="tk-mb__count">' . esc_html( self::digits( number_format( $count ), $c->persian ) ) . '</b>';
		$parts = explode( '{count}', $c->show_text, 2 );

		return esc_html( trim( $parts[0] ) ) . ( '' !== $num ? ' ' . $num . ' ' : ' ' ) . esc_html( trim( $parts[1] ?? '' ) );
	}

	public static function icons( array $s ): array {
		$icon = static function ( string $prefix, string $design, string $class ) use ( $s ): string {
			$type = Icons::type( $s[ $prefix . '_icon_type' ] ?? Icons::DESIGN );
			return Icons::wrap( Icons::inner( $type, is_array( $s[ $prefix . '_icon' ] ?? null ) ? $s[ $prefix . '_icon' ] : [], $design ), $class . ( Icons::DESIGN === $type ? ' is-design' : '' ) );
		};

		return [
			'filters' => $icon( 'filters', 'filters', 'tk-mb__icon' ),
			'sort'    => $icon( 'sort', 'sort-lines', 'tk-so__icon' ),
			'close'   => Icons::design( 'x' ),
			'chevron' => Icons::wrap( Icons::design( 'chevron-down' ), 'tk-pf__chevron-icon' ),
			'check'   => Icons::wrap( Icons::design( 'check' ), 'tk-pf__check' ),
		];
	}
}
