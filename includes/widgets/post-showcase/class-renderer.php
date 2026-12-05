<?php
namespace Tekto_Core\Widgets\Post_Showcase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML ویترین مقالات:
 *
 *   div.tk-ps[data-tk-ps]
 *     style (چیدمان هر دستگاه)
 *     div.tk-ps__viewport[role=region]
 *       div.tk-ps__track
 *         div.tk-ps__slide[.is-active] > div.tk-ps__card--normal + div.tk-ps__card--featured
 *     div.tk-ps__nav > button.tk-ps__arrow--prev + div.tk-ps__dots + button.tk-ps__arrow--next
 *
 * هر اسلاید هر دو کارت (قالب معمولی و ویژه) را دارد و CSS هر دستگاه تعیین
 * می‌کند کدام دیده شود: در حالت «ویژه وسط»، اسلاید فعال کارت ویژه و
 * کناری‌ها کارت معمولی. بدون جاوااسکریپت هم چیدمان اول درست است (اسلاید
 * دوم فعال است و سه اسلاید دقیقاً عرض را پر می‌کنند).
 */
final class Renderer {

	/**
	 * @param array<int,array{normal:string,featured:string}> $slides
	 * @param array{prev:string,next:string} $icons
	 */
	public static function render( Config $c, array $slides, string $css, array $data, array $icons ): string {
		$has = self::available( $slides );

		$classes = [ 'tk-ps' ];
		foreach ( $has as $card => $yes ) {
			if ( $yes ) {
				$classes[] = 'has-' . $card;
			}
		}
		if ( ! $slides ) {
			$classes[] = 'is-empty';
		}
		if ( $c->dots ) {
			$classes[] = 'has-dots';
		}
		if ( $c->arrows ) {
			$classes[] = 'has-arrows';
		}

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-tk-ps="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
		$html .= '' !== $css ? '<style>' . $css . '</style>' : '';

		if ( ! $slides ) {
			return $html . '<div class="tk-ps__empty">' . esc_html( $c->empty_text ) . '</div></div>';
		}

		$active = $c->start_index( count( $slides ) );
		$total  = count( $slides );

		$html .= '<div class="tk-ps__viewport" role="region" aria-roledescription="' . esc_attr__( 'اسلایدر', 'tekto-core' ) . '" aria-label="' . esc_attr( $c->aria_label ) . '">';
		$html .= '<div class="tk-ps__track">';

		foreach ( $slides as $i => $slide ) {
			/* translators: 1: slide number, 2: total */
			$label = sprintf( __( '%1$d از %2$d', 'tekto-core' ), $i + 1, $total );
			$html .= '<div class="tk-ps__slide' . ( $i === $active ? ' is-active' : '' ) . '" role="group" aria-roledescription="' . esc_attr__( 'اسلاید', 'tekto-core' ) . '" aria-label="' . esc_attr( $label ) . '" data-index="' . $i . '">';
			foreach ( [ Config::CARD_NORMAL, Config::CARD_FEATURED ] as $card ) {
				if ( '' !== $slide[ $card ] ) {
					$html .= '<div class="tk-ps__card tk-ps__card--' . $card . '">' . $slide[ $card ] . '</div>';
				}
			}
			$html .= '</div>';
		}

		$html .= '</div></div>';

		$html .= '<div class="tk-ps__nav">'
			. '<button type="button" class="tk-ps__arrow tk-ps__arrow--prev" aria-label="' . esc_attr__( 'قبلی', 'tekto-core' ) . '">' . $icons['prev'] . '</button>'
			. '<div class="tk-ps__dots" role="group" aria-label="' . esc_attr__( 'انتخاب اسلاید', 'tekto-core' ) . '">' . self::dots( $c->slider_dots( $total ) ) . '</div>'
			. '<button type="button" class="tk-ps__arrow tk-ps__arrow--next" aria-label="' . esc_attr__( 'بعدی', 'tekto-core' ) . '">' . $icons['next'] . '</button>'
			. '</div>';

		return $html . '</div>';
	}

	/**
	 * نقطه‌ها از سرور (اسلاید اول فعال)، تا پیش از اجرای اسکریپت هم دیده شوند
	 * (افزونه‌های کش که جاوااسکریپت را تا اولین لمس عقب می‌اندازند)؛ اسکریپت
	 * بعداً همین‌ها را با تعداد دقیق دستگاه فعلی از نو می‌سازد.
	 */
	private static function dots( int $count ): string {
		$html = '';
		for ( $i = 0; $i < $count; $i++ ) {
			$html .= '<button type="button" class="tk-ps__dot' . ( 0 === $i ? ' is-active' : '' ) . '" aria-label="' . ( $i + 1 ) . '" data-dist="' . min( $i, 9 ) . '"'
				. ( $i > 5 ? ' data-far=""' : '' ) . ( 0 === $i ? ' aria-current="true"' : '' ) . '></button>';
		}

		return $html;
	}

	/** @return array{normal:bool,featured:bool} */
	public static function available( array $slides ): array {
		$has = [ Config::CARD_NORMAL => false, Config::CARD_FEATURED => false ];
		foreach ( $slides as $slide ) {
			foreach ( $has as $card => $yes ) {
				$has[ $card ] = $yes || '' !== ( $slide[ $card ] ?? '' );
			}
		}

		return $has;
	}

	/**
	 * CSS چیدمان هر دستگاه، هرکدام فقط در بازهٔ عرض خودش.
	 *
	 * @param array<string,int|null> $devices خروجی Responsive::devices()
	 * @param array{normal:bool,featured:bool} $has
	 */
	public static function device_css( string $scope, Config $c, array $devices, array $has ): string {
		$names = array_keys( $devices );
		$s     = $scope . ' .tk-ps';
		$css   = '';

		foreach ( $names as $i => $device ) {
			$d     = $c->devices[ $device ];
			$gap   = (int) $d['gap'];
			$rules = $s . '{--tk-ps-gap:' . $gap . 'px}';

			if ( Config::MODE_SPOTLIGHT === $d['mode'] ) {
				$center = self::num( $d['center'] );
				$rules .= $s . ' .tk-ps__slide{width:calc((100% - ' . $center . '% - ' . ( 2 * $gap ) . 'px) / 2)}';
				$rules .= $s . ' .tk-ps__slide.is-active{width:' . $center . '%}';
				$side   = $has[ Config::CARD_NORMAL ] ? Config::CARD_NORMAL : Config::CARD_FEATURED;
				$main   = $has[ Config::CARD_FEATURED ] ? Config::CARD_FEATURED : Config::CARD_NORMAL;
			} else {
				$pv     = self::num( $d['pv'] );
				$rules .= $s . ' .tk-ps__slide{width:calc((100% - ' . self::num( $gap * ( $d['pv'] - 1 ) ) . 'px) / ' . $pv . ')}';
				$side   = $has[ $d['card'] ] ? $d['card'] : ( Config::CARD_NORMAL === $d['card'] ? Config::CARD_FEATURED : Config::CARD_NORMAL );
				$main   = $side;
			}

			// نوار ناوبری با بازهٔ عرض همین دستگاه (نه کلاس اسکریپت): بدون اسکریپت هم درست
			if ( Config::MODE_SLIDER === $d['mode'] && $c->dots ) {
				$dots   = Config::dot_count( (int) $d['count'], (float) $d['pv'] );
				$rules .= $s . ' .tk-ps__dots{display:' . ( $dots ? 'flex' : 'none' ) . '}';
				$rules .= $dots ? $s . ' .tk-ps__dot:nth-child(n+' . ( $dots + 1 ) . '){display:none}' : '';
			} elseif ( Config::MODE_SPOTLIGHT === $d['mode'] ) {
				$rules .= $s . ' .tk-ps__nav{display:none}';
			}

			$rules .= $s . ' .tk-ps__slide:nth-child(n+' . ( (int) $d['count'] + 1 ) . '){display:none}';
			$rules .= $s . ' .tk-ps__card{display:none}' . $s . ' .tk-ps__slide>.tk-ps__card--' . $side . '{display:block}';
			if ( $main !== $side ) {
				$rules .= $s . ' .tk-ps__slide.is-active>.tk-ps__card--' . $side . '{display:none}' . $s . ' .tk-ps__slide.is-active>.tk-ps__card--' . $main . '{display:block}';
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

	/** پیکربندی جاوااسکریپت: بازهٔ عرض و چیدمان هر دستگاه + رفتار */
	public static function data( Config $c, array $devices ): array {
		$names = array_keys( $devices );
		$list  = [];

		foreach ( $names as $i => $device ) {
			$next   = $names[ $i + 1 ] ?? null;
			$d      = $c->devices[ $device ];
			$list[] = [
				'min'    => null !== $next ? (int) $devices[ $next ] + 1 : 0,
				'max'    => null !== $devices[ $device ] ? (int) $devices[ $device ] : null,
				'mode'   => $d['mode'],
				'pv'     => (float) $d['pv'],
				'center' => (float) $d['center'],
				'gap'    => (int) $d['gap'],
				'count'  => (int) $d['count'],
			];
		}

		return [
			'devices'  => $list,
			'loop'     => $c->loop,
			'autoplay' => (int) round( $c->autoplay * 1000 ),
			'pause'    => $c->pause_on_hover,
			'drag'     => $c->drag,
			'speed'    => $c->speed,
		];
	}

	private static function num( $n ): string {
		return rtrim( rtrim( number_format( (float) $n, 2, '.', '' ), '0' ), '.' );
	}
}
