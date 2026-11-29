<?php
namespace Tekto_Core\Widgets\Breadcrumb;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML بردکرامپ:
 *
 *   nav.tk-bc[aria-label]
 *     ol.tk-bc__list
 *       li.tk-bc__item.is-home   > a.tk-bc__link > (span.tk-icon.tk-bc__home-icon) span.tk-bc__label
 *       li.tk-bc__more           > span.tk-bc__sep + button.tk-bc__more-btn «…»   (فقط با «جمع کردن»)
 *       li.tk-bc__item[.is-parent] > span.tk-bc__sep + (span.tk-bc__back) a.tk-bc__link > span.tk-bc__label
 *       li.tk-bc__item.is-current > span.tk-bc__sep + span.tk-bc__current[aria-current=page] > span.tk-bc__label
 *
 * جداکننده داخل همان li است تا پنهان شدن یک آیتم (جمع‌شدن، حالت «فقط والد»)
 * جداکنندهٔ یتیم باقی نگذارد.
 */
final class Renderer {

	/** @param array<int,array{label:string,url:string,kind:string,current?:bool,href?:string}> $crumbs */
	public static function render( Config $c, array $crumbs, string $mode_css, array $parts ): string {
		if ( ! $crumbs ) {
			return '';
		}

		$schema    = $c->schema_type();
		$microdata = 'microdata' === $schema;
		$parent    = self::parent_index( $crumbs );
		$collapse  = self::needs_more( $c, count( $crumbs ) );

		$html  = '<nav class="tk-bc tk-bc--sep-' . esc_attr( $c->sep_type ) . '" aria-label="' . esc_attr( $c->aria_label ) . '" data-tk-bc>';
		$html .= '' !== $mode_css ? '<style>' . $mode_css . '</style>' : '';
		$html .= '<ol class="tk-bc__list"' . ( $microdata ? ' itemscope itemtype="https://schema.org/BreadcrumbList"' : '' ) . '>';

		foreach ( $crumbs as $i => $crumb ) {
			if ( 1 === $i && $collapse ) {
				$html .= self::more( $crumbs, $parts['sep'] );
			}
			$html .= self::item( $crumb, $i, $i === $parent, $microdata, $parts );
		}

		$html .= '</ol></nav>';

		if ( 'jsonld' === $schema ) {
			$html .= self::json_ld( $crumbs );
		}

		return $html;
	}

	private static function item( array $crumb, int $i, bool $is_parent, bool $microdata, array $parts ): string {
		$current = ! empty( $crumb['current'] );
		$classes = [ 'tk-bc__item', 'tk-bc__item--' . sanitize_html_class( $crumb['kind'] ) ];
		if ( 0 === $i && 'home' === $crumb['kind'] ) {
			$classes[] = 'is-home';
		}
		if ( $current ) {
			$classes[] = 'is-current';
		}
		if ( $is_parent ) {
			$classes[] = 'is-parent';
		}

		$label = '<span class="tk-bc__label"' . ( $microdata ? ' itemprop="name"' : '' ) . '>' . esc_html( $crumb['label'] ) . '</span>';
		if ( 'home' === $crumb['kind'] && '' !== $parts['home_icon'] ) {
			$label = $parts['home_icon'] . $label;
		}

		$url = (string) $crumb['url'];
		if ( '' !== $url ) {
			$inner = '<a class="tk-bc__link" href="' . esc_url( $url ) . '"' . ( $microdata ? ' itemprop="item"' : '' ) . ( $current ? ' aria-current="page"' : '' ) . '>' . $label . '</a>';
		} elseif ( $current ) {
			$inner = '<span class="tk-bc__current" aria-current="page">' . $label . '</span>';
		} else {
			$inner = '<span class="tk-bc__text">' . $label . '</span>';
		}

		$html  = '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"' . ( $microdata ? ' itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"' : '' ) . '>';
		$html .= $i > 0 ? $parts['sep'] : '';
		$html .= $is_parent && '' !== $parts['back'] ? $parts['back'] : '';
		$html .= $inner;

		if ( $microdata ) {
			if ( '' === $url && ! empty( $crumb['href'] ) ) {
				$html .= '<meta itemprop="item" content="' . esc_url( $crumb['href'] ) . '">';
			}
			$html .= '<meta itemprop="position" content="' . ( $i + 1 ) . '">';
		}

		return $html . '</li>';
	}

	private static function more( array $crumbs, string $sep ): string {
		$names = [];
		foreach ( array_slice( $crumbs, 1, -1 ) as $crumb ) {
			$names[] = $crumb['label'];
		}

		return '<li class="tk-bc__more">' . $sep
			. '<button type="button" class="tk-bc__more-btn" aria-expanded="false" aria-label="' . esc_attr__( 'نمایش کامل مسیر', 'tekto-core' ) . '" title="' . esc_attr( implode( ' › ', $names ) ) . '">'
			. '<span aria-hidden="true">…</span></button></li>';
	}

	/** آخرین حلقهٔ لینک‌دار پیش از صفحهٔ فعلی — همان «بازگشت» حالت «فقط والد» */
	public static function parent_index( array $crumbs ): int {
		for ( $i = count( $crumbs ) - 1; $i >= 0; $i-- ) {
			if ( empty( $crumbs[ $i ]['current'] ) && '' !== $crumbs[ $i ]['url'] ) {
				return $i;
			}
		}

		return -1;
	}

	private static function needs_more( Config $c, int $count ): bool {
		foreach ( $c->max_items as $device => $max ) {
			if ( $max >= 2 && $count > $max && 'parent' !== ( $c->modes[ $device ] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * CSS حالت نمایش و «جمع کردن» برای هر دستگاه.
	 *
	 * هر دستگاه فقط در بازهٔ عرض خودش (min و max) قاعده می‌گیرد تا قواعد
	 * دسکتاپ به موبایل نشت نکند — حالت‌ها ویژگی‌های متفاوتی را عوض می‌کنند
	 * و بازنشانی‌شان در دستگاه بعدی شکننده است.
	 *
	 * @param array<string,int|null> $devices خروجی Responsive::devices()
	 */
	public static function mode_css( string $scope, Config $c, int $count, array $devices ): string {
		$names = array_keys( $devices );
		$css   = '';
		$s     = $scope . ' .tk-bc';

		foreach ( $names as $i => $device ) {
			$mode  = $c->modes[ $device ] ?? 'wrap';
			$rules = self::mode_rules( $s, $mode );

			$max = (int) ( $c->max_items[ $device ] ?? 0 );
			if ( 'parent' !== $mode && $max >= 2 && $count > $max ) {
				// حلقهٔ k (از صفر) در جای k+2 است چون li «…» جای دوم را گرفته؛
				// حلقه‌های ۱ تا count-max پنهان می‌شوند: اولی و max-1 آخری می‌مانند.
				$rules .= $s . ':not(.is-expanded) .tk-bc__list>li:nth-child(n+3):nth-child(-n+' . ( $count - $max + 2 ) . '){display:none}';
				$rules .= $s . ':not(.is-expanded) .tk-bc__more{display:flex}';
			}

			$upper = $devices[ $device ];
			$next  = $names[ $i + 1 ] ?? null;
			$lower = null !== $next ? (int) $devices[ $next ] + 1 : null;
			$query = array_filter( [
				null !== $lower ? '(min-width:' . $lower . 'px)' : '',
				null !== $upper ? '(max-width:' . (int) $upper . 'px)' : '',
			] );

			$css .= $query ? '@media ' . implode( ' and ', $query ) . '{' . $rules . '}' : $rules;
		}

		return $css;
	}

	private static function mode_rules( string $s, string $mode ): string {
		switch ( $mode ) {
			case 'scroll':
				return $s . ' .tk-bc__list{flex-wrap:nowrap;overflow-x:auto;overflow-y:hidden}' . $s . ' .tk-bc__item{flex-shrink:0}' . $s . '{--tk-bc-scroll:1}';
			case 'line':
				// پله‌های قبلی خیلی زودتر از صفحهٔ فعلی کوتاه می‌شوند (وزن ۱۰۰ به ۱)
				return $s . ' .tk-bc__list{flex-wrap:nowrap;overflow:hidden}' . $s . ' .tk-bc__item{flex-shrink:100;min-width:0}'
					. $s . ' .tk-bc__item.is-home{flex-shrink:0}'
					. $s . ' .tk-bc__item.is-current{flex-shrink:1}'
					. $s . ' .tk-bc__item .tk-bc__label{min-width:1.5em;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}';
			case 'parent':
				return $s . ' .tk-bc__list>li{display:none}' . $s . ' .tk-bc__list>li.is-parent{display:flex}'
					. $s . ' .is-parent .tk-bc__sep{display:none}' . $s . ' .is-parent .tk-bc__back{display:inline-flex}';
		}

		return $s . ' .tk-bc__list{flex-wrap:wrap}';
	}

	private static function json_ld( array $crumbs ): string {
		$items = [];
		foreach ( $crumbs as $i => $crumb ) {
			$item = [ '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb['label'] ];
			$url  = '' !== $crumb['url'] ? $crumb['url'] : (string) ( $crumb['href'] ?? '' );
			if ( '' !== $url ) {
				$item['item'] = $url;
			}
			$items[] = $item;
		}

		$json = wp_json_encode( [ '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items ] );

		return '<script type="application/ld+json">' . str_replace( '</', '<\/', (string) $json ) . '</script>';
	}
}
