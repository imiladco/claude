<?php
namespace Tekto_Core\Widgets\Offer_Timer;

use Tekto_Core\Support\Countdown;
use Tekto_Core\Support\Number_Formatter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ تایمر آفر؛ بدون وابستگی به المنتور.
 *
 *   .tk-offer                         گرید: title | timer | divider | link
 *     .tk-offer__title                آیکون + عنوان (با لینک اختیاری)
 *     .tk-offer__timer[role=timer]    آیکون + اعداد + پیام پایان
 *       .tk-offer__units
 *         .tk-offer__group[data-unit]   (display: contents)
 *           .tk-offer__unit           .tk-offer__num + .tk-offer__label
 *           .tk-offer__sep
 *       .tk-offer__end
 *     .tk-offer__divider
 *     a.tk-offer__link                متن کامل/کوتاه + آیکون
 *
 * مثل ویجت قیمت، همهٔ بخش‌ها همیشه چاپ می‌شوند و فقط hidden می‌گیرند تا
 * اسکریپت فقط متن و hidden را عوض کند.
 */
final class Renderer {

	/** @var Config */
	private $c;

	/** @var Number_Formatter */
	private $digits;

	public function __construct( Config $c ) {
		$this->c      = $c;
		$this->digits = new Number_Formatter( 0, '.', '', $c->persian );
	}

	/**
	 * @param array{title?:string,timer?:string,link?:string}             $icons  HTML آیکون‌ها (داخل span.tk-icon)
	 * @param array{title?:array<string,string>,link?:array<string,string>} $links  ویژگی‌های لینک‌ها
	 * @param bool $preview در ویرایشگر: حالت‌های پنهان‌کننده نمایش داده می‌شوند
	 */
	public function render( Schedule $s, int $now, string $id, array $icons = [], array $links = [], bool $preview = false ): string {
		$c       = $this->c;
		$expired = $s->expired( $now );

		if ( ! $preview && ( $s->not_started || ( $expired && Config::END_HIDE === $c->end_action ) ) ) {
			return '';
		}

		$remaining = $expired ? 0 : $s->remaining( $now );
		$classes   = [ 'tk-offer' ];

		if ( $expired ) {
			$classes[] = 'tk-offer--expired';
		} elseif ( $c->urgent > 0 && $remaining <= $c->urgent ) {
			$classes[] = 'tk-offer--urgent';
		}

		$hide_timer = $expired && Config::END_HIDE_TIMER === $c->end_action && ! $preview;
		$message    = $expired && Config::END_MESSAGE === $c->end_action && '' !== $c->end_text;

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-tk-offer="' . esc_attr( (string) wp_json_encode( $this->script_data( $s, $id ) ) ) . '">';
		$html .= $this->title( $icons['title'] ?? '', $links['title'] ?? [] );
		$html .= $this->timer( $remaining, $icons['timer'] ?? '', $hide_timer, $message );

		if ( $c->show_link && '' !== $c->link_text ) {
			if ( $c->show_divider ) {
				$html .= '<span class="tk-offer__divider" aria-hidden="true"></span>';
			}
			$html .= $this->link( $icons['link'] ?? '', $links['link'] ?? [] );
		}

		return $html . '</div>';
	}

	private function title( string $icon, array $link ): string {
		$c = $this->c;

		if ( '' === $c->title && '' === $icon ) {
			return '';
		}

		$inner = $icon . ( '' !== $c->title ? '<' . $c->title_tag . ' class="tk-offer__title-text">' . esc_html( $c->title ) . '</' . $c->title_tag . '>' : '' );

		if ( $link ) {
			$inner = '<a class="tk-offer__title-link"' . self::attrs( $link ) . '>' . $inner . '</a>';
		}

		return '<div class="tk-offer__title">' . $inner . '</div>';
	}

	private function timer( int $remaining, string $icon, bool $hidden, bool $message ): string {
		$c     = $this->c;
		$parts = Countdown::split( $remaining, $c->units );

		$groups = [];
		$last   = array_key_last( $parts );
		foreach ( $parts as $unit => $value ) {
			$hide_group = 'days' === $unit && $c->hide_empty_days && 0 === $value;

			$group  = '<span class="tk-offer__group" data-unit="' . esc_attr( $unit ) . '"' . self::hidden( $hide_group ) . '>';
			$group .= '<span class="tk-offer__unit tk-offer__unit--' . esc_attr( $unit ) . '">';
			$group .= '<span class="tk-offer__num">' . esc_html( $this->number( $value ) ) . '</span>';
			if ( $c->labels ) {
				$group .= '<span class="tk-offer__label">' . esc_html( $c->label_text[ $unit ] ) . '</span>';
			}
			$group .= '</span>';
			if ( $unit !== $last && '' !== $c->separator ) {
				$group .= '<span class="tk-offer__sep" aria-hidden="true">' . esc_html( $c->separator ) . '</span>';
			}
			$groups[] = $group . '</span>';
		}

		$units = '<span class="tk-offer__units" dir="' . ( $c->ltr ? 'ltr' : 'rtl' ) . '"' . self::hidden( $message ) . '>' . implode( '', $groups ) . '</span>';
		$end   = '<span class="tk-offer__end"' . self::hidden( ! $message ) . '>' . esc_html( $c->end_text ) . '</span>';

		$body = $c->timer_icon_after ? $units . $end . $icon : $icon . $units . $end;

		return '<div class="tk-offer__timer" role="timer" aria-live="off" aria-label="' . esc_attr( $this->aria( $parts ) ) . '"' . self::hidden( $hidden ) . '>' . $body . '</div>';
	}

	private function link( string $icon, array $link ): string {
		$c     = $this->c;
		$short = '' !== $c->link_text_short ? $c->link_text_short : $c->link_text;

		$text = '<span class="tk-offer__link-text">'
			. '<span class="tk-offer__link-full">' . esc_html( $c->link_text ) . '</span>'
			. '<span class="tk-offer__link-short">' . esc_html( $short ) . '</span>'
			. '</span>';

		$tag = $link ? 'a' : 'span';

		return '<' . $tag . ' class="tk-offer__link"' . self::attrs( $link ) . '>' . $text . $icon . '</' . $tag . '>';
	}

	/** دادهٔ اسکریپت؛ زمان‌ها میلی‌ثانیه تا مستقیم با Date.now مقایسه شوند */
	public function script_data( Schedule $s, string $id ): array {
		$c = $this->c;

		return [
			'id'        => $id,
			'end'       => null === $s->end ? null : $s->end * 1000,
			'cycle'     => $s->cycle * 1000,
			'visitor'   => $s->visitor * 1000,
			'units'     => $c->units,
			'pad'       => $c->pad,
			'persian'   => $c->persian,
			'hideDays'  => $c->hide_empty_days,
			'urgent'    => $c->urgent * 1000,
			'endAction' => $c->end_action,
			'endText'   => $c->end_text,
			'labels'    => $c->label_text,
		];
	}

	private function number( int $value ): string {
		$text = (string) $value;
		if ( $this->c->pad && $value < 10 ) {
			$text = '0' . $text;
		}

		return $this->digits->digits( $text );
	}

	/** متن کامل برای صفحه‌خوان: «۲ روز، ۱۲ ساعت، …» */
	private function aria( array $parts ): string {
		$out = [];
		foreach ( $parts as $unit => $value ) {
			$out[] = $this->digits->digits( (string) $value ) . ' ' . $this->c->label_text[ $unit ];
		}

		return sprintf( /* translators: %s: remaining time */ __( 'زمان باقی‌مانده: %s', 'tekto-core' ), implode( '، ', $out ) );
	}

	/** @param array<string,string> $attrs */
	private static function attrs( array $attrs ): string {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			if ( ! preg_match( '/^[a-z][a-z0-9_:.-]*$/i', (string) $name ) || preg_match( '/^(on|class$|style$)/i', (string) $name ) ) {
				continue;
			}
			$out .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( (string) $value ) : esc_attr( (string) $value ) ) . '"';
		}

		return $out;
	}

	private static function hidden( bool $hidden ): string {
		return $hidden ? ' hidden' : '';
	}
}
