<?php
namespace Tekto_Core\Widgets\Tab_Slider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ اسلایدر تب‌دار. محتوای هر اسلاید (کانتینر المنتور) و تصویر تب‌ها
 * را صدازننده آماده می‌کند؛ اینجا فقط ساختار، دسترس‌پذیری و escape.
 *
 *   .tk-ts[data-tk-ts].tk-ts--fx-{effect}.tk-ts--content-{motion}.tk-ts--progress-{p}
 *     .tk-ts__tabs-wrap > .tk-ts__tabs[role=tablist]
 *       button.tk-ts__tab[role=tab](.is-active)
 *         span.tk-ts__tile > span.tk-ts__media  img.tk-ts__img | span.tk-ts__ph
 *         span.tk-ts__name
 *     .tk-ts__stage
 *       .tk-ts__viewport > .tk-ts__track
 *         .tk-ts__slide[role=tabpanel](.is-active)   ← کانتینر المنتور
 *       .tk-ts__arrows > button.tk-ts__arrow--prev / --next
 *     .tk-ts__dots > button.tk-ts__dot > span.tk-ts__dot-fill
 *     span.tk-ts__clock   (ساعت پخش خودکار: پایان انیمیشنش = اسلاید بعد)
 *
 * فقط اسلاید شروع از سرور فعال است تا پیش از اجرای اسکریپت هم همان دیده شود.
 */
final class Renderer {

	/**
	 * @param string[]                        $children HTML محتوای هر اسلاید به ترتیب
	 * @param string[]                        $images   HTML تصویر هر تب به ترتیب
	 * @param array{prev:string,next:string}  $icons
	 */
	public static function render( Config $c, array $children, array $images, array $icons, string $uid ): string {
		$uid   = preg_replace( '/[^A-Za-z0-9_-]/', '', $uid );
		$count = count( $c->slides );
		$start = $c->start;

		$classes = [
			'tk-ts',
			'tk-ts--fx-' . $c->effect,
			'tk-ts--content-' . $c->content,
			'tk-ts--progress-' . $c->progress,
		];
		if ( $c->dots_dynamic ) {
			$classes[] = 'tk-ts--dots-dynamic';
		}
		if ( ! $c->tabs ) {
			$classes[] = 'tk-ts--no-tabs';
		}
		if ( $c->text ) {
			$classes[] = 'tk-ts--text';
		}
		if ( $c->script()['autoplay'] ) {
			$classes[] = 'has-autoplay';
		}
		// ورود هنگام بارگذاری فقط با CSS است (از اولین نقاشی، بی‌نیاز از اسکریپت)؛
		// در ویرایشگر نه، تا هر تغییر تنظیمات محتوا را دوباره نچرخاند
		$intro = $c->intro && ! $c->editing;
		if ( $intro ) {
			$classes[] = 'tk-ts--intro';
		}

		// تب‌های متنی برای صفحه‌خوان «اسلایدر» نیستند؛ فقط ناحیهٔ نام‌دار با الگوی تب
		$label = '' !== $c->label ? $c->label : ( $c->text ? __( 'تب‌ها', 'tekto-core' ) : __( 'اسلایدر', 'tekto-core' ) );
		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" role="region"' . ( $c->text ? '' : ' aria-roledescription="' . esc_attr__( 'اسلایدر', 'tekto-core' ) . '"' ) . ' aria-label="' . esc_attr( $label ) . '"'
			. ' data-tk-ts="' . esc_attr( (string) wp_json_encode( $c->script() ) ) . '" style="' . esc_attr( $c->style() ) . '">';

		if ( $c->tabs ) {
			$html .= '<div class="tk-ts__tabs-wrap"><div class="tk-ts__tabs" role="tablist" aria-label="' . esc_attr( $label ) . '">';
			foreach ( $c->slides as $i => $slide ) {
				$html .= self::tab( $c, $slide, $i, $images[ $i ] ?? '', $uid, $i === $start );
			}
			// خط زیرین متحرک؛ تا اسکریپت جایش را نگذاشته، خط خودِ تب فعال (::after) دیده می‌شود
			if ( $c->text ) {
				$html .= '<span class="tk-ts__ink" aria-hidden="true"><span class="tk-ts__ink-fill"></span></span>';
			}
			$html .= '</div></div>';
		}

		$html .= '<div class="tk-ts__stage"><div class="tk-ts__viewport"><div class="tk-ts__track">';
		foreach ( $c->slides as $i => $slide ) {
			$html .= self::slide( $c, $slide, $i, $count, (string) ( $children[ $i ] ?? '' ), $uid, $i === $start, $intro && $i === $start );
		}
		$html .= '</div></div>';

		if ( $c->arrows && $count > 1 ) {
			$html .= '<div class="tk-ts__arrows">'
				. '<button type="button" class="tk-ts__arrow tk-ts__arrow--prev" aria-label="' . esc_attr__( 'اسلاید قبلی', 'tekto-core' ) . '"' . ( ! $c->loop && 0 === $start ? ' disabled' : '' ) . '>' . $icons['prev'] . '</button>'
				. '<button type="button" class="tk-ts__arrow tk-ts__arrow--next" aria-label="' . esc_attr__( 'اسلاید بعدی', 'tekto-core' ) . '"' . ( ! $c->loop && $count - 1 === $start ? ' disabled' : '' ) . '>' . $icons['next'] . '</button>'
				. '</div>';
		}
		$html .= '</div>';

		if ( $c->dots && $count > 1 ) {
			$html .= '<div class="tk-ts__dots">';
			foreach ( $c->slides as $i => $slide ) {
				/* translators: %d: slide number */
				$name  = '' !== $slide['title'] ? $slide['title'] : sprintf( __( 'اسلاید %d', 'tekto-core' ), $i + 1 );
				$html .= '<button type="button" class="tk-ts__dot' . ( $i === $start ? ' is-active' : '' ) . '" aria-label="' . esc_attr( $name ) . '"' . ( $i === $start ? ' aria-current="true"' : '' )
					. ' style="--d:' . abs( $i - $start ) . '"><span class="tk-ts__dot-fill"></span></button>';
			}
			$html .= '</div>';
		}

		return $html . '<span class="tk-ts__clock" aria-hidden="true"></span></div>';
	}

	private static function tab( Config $c, array $slide, int $i, string $image, string $uid, bool $active ): string {
		$name  = $slide['title'];
		$media = $c->text ? '' : ( '' !== $image ? $image : self::placeholder( $c, $name ) );

		return '<button type="button" class="tk-ts__tab' . ( $active ? ' is-active' : '' ) . '" role="tab" id="tk-ts-' . esc_attr( $uid . '-t' . $i ) . '"'
			. ' aria-controls="tk-ts-' . esc_attr( $uid . '-p' . $i ) . '" aria-selected="' . ( $active ? 'true' : 'false' ) . '" tabindex="' . ( $active ? '0' : '-1' ) . '" style="--i:' . $i . '"'
			/* translators: %d: slide number */
			. ( '' === $name ? ' aria-label="' . esc_attr( sprintf( __( 'اسلاید %d', 'tekto-core' ), $i + 1 ) ) . '"' : '' ) . '>'
			. ( $c->text ? '' : '<span class="tk-ts__tile"><span class="tk-ts__media">' . $media . '</span></span>' )
			. ( '' !== $name ? '<span class="tk-ts__name">' . esc_html( $name ) . '</span>' : '' )
			. '</button>';
	}

	private static function slide( Config $c, array $slide, int $i, int $count, string $child, string $uid, bool $active, bool $fresh ): string {
		$attrs = ' id="tk-ts-' . esc_attr( $uid . '-p' . $i ) . '"';
		if ( $c->tabs ) {
			$attrs .= ' role="tabpanel" aria-labelledby="tk-ts-' . esc_attr( $uid . '-t' . $i ) . '"';
		} else {
			/* translators: 1: slide number, 2: slide count */
			$attrs .= ' role="group" aria-roledescription="' . esc_attr__( 'اسلاید', 'tekto-core' ) . '" aria-label="' . esc_attr( sprintf( __( '%1$d از %2$d', 'tekto-core' ), $i + 1, $count ) ) . '"';
		}

		return '<div class="tk-ts__slide elementor-repeater-item-' . esc_attr( $slide['id'] ) . ( $active ? ' is-active' : '' ) . ( $fresh ? ' is-fresh' : '' ) . '"' . $attrs . ( $active ? '' : ' aria-hidden="true"' ) . '>' . $child . '</div>';
	}

	private static function placeholder( Config $c, string $name ): string {
		if ( ! $c->placeholder ) {
			return '';
		}

		$initial = '' !== $name ? ( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 ) ) : '';

		return '<span class="tk-ts__ph" aria-hidden="true">' . esc_html( $initial ) . '</span>';
	}
}
