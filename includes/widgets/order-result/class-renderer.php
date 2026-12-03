<?php
namespace Tekto_Core\Widgets\Order_Result;

use Tekto_Core\Support\Jalali;
use Tekto_Core\Support\Number_Formatter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML ویجت «نتیجهٔ سفارش» از پیکربندی (Order_Result::build_config) و
 * دادهٔ سفارش (Checkout\Result::view یا sample).
 *
 * ساختار:
 *   div.tk-or.is-ok|is-fail
 *     section.tk-or__hero        آیکون روی خط کادر، عنوان با بخش رنگی، توضیح
 *     dl.tk-or__summary          مبلغ، کد سفارش، تاریخ، تعداد (دسکتاپ ستونی، موبایل ردیفی)
 *     div.tk-or__extra           خروجی قلاب‌های درگاه و افزونه‌ها
 *     section.tk-or__fold.tk-or__items   لیست سفارشات
 *     section.tk-or__fold.tk-or__ship    مشخصات ارسال
 *     div.tk-or__actions         فاکتور، پرداخت دوباره، پیگیری
 */
class Renderer {

	/** @var array */
	private $c;

	/** @var Number_Formatter */
	private $fmt;

	/** @var int */
	private static $uid = 0;

	public function __construct( array $cfg ) {
		$this->c   = $cfg;
		$f         = (array) ( $cfg['format'] ?? [] );
		$this->fmt = new Number_Formatter( (int) ( $f['decimals'] ?? 0 ), (string) ( $f['decimalSep'] ?? '.' ), (string) ( $f['thousandSep'] ?? '.' ), ! isset( $f['persian'] ) || ! empty( $f['persian'] ) );
	}

	private function t( string $k ): string {
		return (string) ( $this->c['texts'][ $k ] ?? '' );
	}

	private function on( string $k ): bool {
		return ! empty( $this->c['parts'][ $k ] );
	}

	private function icon( string $k, string $class ): string {
		$svg = (string) ( $this->c['icons'][ $k ] ?? '' );

		return '' === $svg ? '' : '<span class="' . esc_attr( $class ) . '" aria-hidden="true">' . $svg . '</span>';
	}

	private function n( $v ): string {
		return $this->fmt->digits( (string) $v );
	}

	public function money( float $v ): string {
		$cur = $this->t( 'currency' );

		return '<span class="tk-or__amount">' . esc_html( $this->fmt->format( $v ) ) . '</span>' . ( '' !== $cur ? '<span class="tk-or__currency">' . esc_html( $cur ) . '</span>' : '' );
	}

	/** «پرداخت با {موفقیت} انجام شد» → بخش داخل آکولاد رنگی */
	public static function highlight( string $text ): string {
		$parts = preg_split( '/(\{[^{}]*\})/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
		$out   = '';
		foreach ( (array) $parts as $p ) {
			$out .= '{' === substr( $p, 0, 1 ) && '}' === substr( $p, -1 ) ? '<span class="tk-or__hl">' . esc_html( substr( $p, 1, -1 ) ) . '</span>' : esc_html( $p );
		}

		return $out;
	}

	public function date( int $ts ): string {
		$format = (string) ( $this->c['date_format'] ?? '' );
		if ( 'wp' === ( $this->c['calendar'] ?? '' ) || ! class_exists( Jalali::class ) ) {
			$out = function_exists( 'wp_date' ) ? (string) wp_date( '' !== $format ? $format : (string) get_option( 'date_format' ), $ts ) : gmdate( 'Y-m-d', $ts );
		} else {
			$tz  = function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'Asia/Tehran' );
			$out = Jalali::format( '' !== $format ? $format : 'j F Y', ( new \DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz ) );
		}

		return $this->n( $out );
	}

	private function tag(): string {
		return in_array( $this->c['tag'] ?? '', [ 'h1', 'h2', 'h3', 'div' ], true ) ? $this->c['tag'] : 'h1';
	}

	/* ================= صفحه ================= */

	/**
	 * @param array $v     دادهٔ سفارش + track_url، invoice_url
	 * @param array $hooks [ پیش از صفحه، پس از خلاصه ]
	 */
	public function page( array $v, array $hooks ): string {
		$fail = ! empty( $v['failed'] );
		$k    = $fail ? 'fail' : 'ok';
		$tg   = $this->tag();

		$html = '<div class="tk-or ' . ( $fail ? 'is-fail' : 'is-ok' ) . '" data-tk-or>'
			. (string) ( $hooks[0] ?? '' )
			. '<section class="tk-or__hero" role="status">'
			. $this->badge( $k )
			. '<' . $tg . ' class="tk-or__title">' . self::highlight( $this->t( $k . '_title' ) ) . '</' . $tg . '>'
			. ( '' !== $this->t( $k . '_text' ) ? '<p class="tk-or__text">' . nl2br( esc_html( $this->t( $k . '_text' ) ) ) . '</p>' : '' )
			. '</section>'
			. $this->summary( $v );

		if ( '' !== trim( (string) ( $hooks[1] ?? '' ) ) ) {
			$html .= '<div class="tk-or__extra">' . $hooks[1] . '</div>';
		}
		if ( $this->on( 'items' ) && ! empty( $v['lines'] ) ) {
			$html .= $this->items( (array) $v['lines'] );
		}
		if ( $this->on( $k . '_ship' ) && ! empty( $v['ship'] ) ) {
			$html .= $this->ship( (array) $v['ship'], (string) ( $v['method'] ?? '' ) );
		}

		return $html . $this->actions( $v, $fail ) . '</div>';
	}

	private function badge( string $k ): string {
		$icon = $this->icon( $k, 'tk-or__badge-icon' );

		return '' === $icon ? '' : '<span class="tk-or__badge">' . $icon . '</span>';
	}

	private function stat( string $key, string $label, string $value, string $label_m = '' ): string {
		$lab = '' !== $label_m && $label_m !== $label
			? '<span class="tk-or__d">' . esc_html( $label ) . '</span><span class="tk-or__m">' . esc_html( $label_m ) . '</span>'
			: esc_html( $label );

		return '<div class="tk-or__stat tk-or__stat--' . esc_attr( $key ) . '"><dt class="tk-or__stat-label">' . $lab . '</dt><dd class="tk-or__stat-value">' . $value . '</dd></div>';
	}

	public function summary( array $v ): string {
		$html = '';
		if ( $this->on( 'amount' ) ) {
			$html .= $this->stat( 'amount', $this->t( 'amount' ), $this->money( (float) $v['total'] ) );
		}
		if ( $this->on( 'number' ) ) {
			$html .= $this->stat( 'number', $this->t( 'number' ), '<span dir="ltr">' . esc_html( $this->t( 'prefix' ) . $this->n( (string) $v['number'] ) ) . '</span>', $this->t( 'number_m' ) );
		}
		if ( $this->on( 'date' ) ) {
			$html .= $this->stat( 'date', $this->t( 'date' ), esc_html( $this->date( (int) $v['time'] ) ) );
		}
		if ( $this->on( 'count' ) ) {
			$n     = 'lines' === ( $this->c['count_mode'] ?? 'qty' ) ? count( (array) $v['lines'] ) : (int) $v['count'];
			$html .= $this->stat( 'count', $this->t( 'count' ), esc_html( str_replace( '{n}', $this->n( $n ), $this->t( 'count_format' ) ) ) );
		}

		return '' === $html ? '' : '<dl class="tk-or__summary">' . $html . '</dl>';
	}

	/** بخش جمع‌شونده؛ open = [d => دسکتاپ, m => موبایل] */
	private function fold( string $key, string $title, string $body, bool $foldable, array $open ): string {
		$id   = 'tk-or-' . $key . '-' . ( ++self::$uid );
		$cls  = 'tk-or__fold tk-or__' . $key . ( $foldable ? ' is-foldable' : '' ) . ( ! $foldable || ! empty( $open['d'] ) ? ' is-open-d' : '' ) . ( ! $foldable || ! empty( $open['m'] ) ? ' is-open-m' : '' );
		$head = $foldable
			? '<button type="button" class="tk-or__fold-head" aria-controls="' . esc_attr( $id ) . '" aria-expanded="' . ( ! empty( $open['d'] ) ? 'true' : 'false' ) . '"><span class="tk-or__fold-title">' . esc_html( $title ) . '</span>' . $this->icon( 'chevron', 'tk-or__chev' ) . '</button>'
			: '<div class="tk-or__fold-head"><span class="tk-or__fold-title">' . esc_html( $title ) . '</span></div>';

		return '<section class="' . esc_attr( $cls ) . '">' . $head . '<div class="tk-or__fold-body" id="' . esc_attr( $id ) . '">' . $body . '</div></section>';
	}

	public function items( array $lines ): string {
		$size = (string) ( $this->c['image_size'] ?? 'woocommerce_thumbnail' );
		$list = '';
		foreach ( $lines as $l ) {
			$url   = $this->on( 'link' ) ? (string) ( $l['url'] ?? '' ) : '';
			$img   = '';
			if ( $this->on( 'image' ) ) {
				$img = ! empty( $l['image'] ) && function_exists( 'wp_get_attachment_image' ) ? (string) wp_get_attachment_image( (int) $l['image'], $size, false, [ 'class' => 'tk-or__img', 'loading' => 'lazy', 'alt' => (string) $l['name'] ] ) : '';
				if ( '' === $img ) {
					$img = function_exists( 'wc_placeholder_img' ) ? (string) wc_placeholder_img( $size, [ 'class' => 'tk-or__img' ] ) : '';
				}
				$img = '' !== $url ? '<a class="tk-or__thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>' : '<span class="tk-or__thumb" aria-hidden="true">' . $img . '</span>';
			}
			$name = '' !== $url ? '<a class="tk-or__name" href="' . esc_url( $url ) . '">' . esc_html( (string) $l['name'] ) . '</a>' : '<span class="tk-or__name">' . esc_html( (string) $l['name'] ) . '</span>';
			$meta = '';
			if ( $this->on( 'meta' ) ) {
				foreach ( (array) ( $l['meta'] ?? [] ) as $m ) {
					$meta .= '<li>' . esc_html( $m['label'] . ' : ' . $m['value'] ) . '</li>';
				}
			}
			$list .= '<li class="tk-or__item' . ( $this->on( 'image' ) ? '' : ' no-thumb' ) . '">'
				. $img
				. '<div class="tk-or__info">' . $name . ( '' !== $meta ? '<ul class="tk-or__meta">' . $meta . '</ul>' : '' ) . '</div>'
				. '<div class="tk-or__buy">'
				. '<span class="tk-or__qty"><span class="tk-or__qty-label">' . esc_html( $this->t( 'qty_label' ) ) . '</span> <span class="tk-or__qty-value">' . esc_html( str_replace( '{n}', $this->n( (int) $l['qty'] ), $this->t( 'qty_format' ) ) ) . '</span></span>'
				. '<span class="tk-or__price">' . $this->money( (float) $l['total'] ) . '</span>'
				. '</div></li>';
		}

		return $this->fold( 'items', $this->t( 'items' ), '<ul class="tk-or__list">' . $list . '</ul>', $this->on( 'items_fold' ), (array) ( $this->c['open']['items'] ?? [] ) );
	}

	public function ship( array $a, string $method = '' ): string {
		$vals  = [ 'state' => $a['state'] ?? '', 'city' => $a['city'] ?? '', 'phone' => $this->n( (string) ( $a['phone'] ?? '' ) ), 'postcode' => $this->n( (string) ( $a['postcode'] ?? '' ) ), 'method' => $method ];
		$chips = '';
		foreach ( (array) ( $this->c['chips'] ?? [] ) as $k => $label ) {
			if ( '' !== trim( (string) ( $vals[ $k ] ?? '' ) ) ) {
				$chips .= '<li class="tk-or__chip tk-or__chip--' . esc_attr( $k ) . '"><span class="tk-or__chip-label">' . esc_html( $label ) . ' :</span> <span class="tk-or__chip-value"' . ( in_array( $k, [ 'phone', 'postcode' ], true ) ? ' dir="ltr"' : '' ) . '>' . esc_html( (string) $vals[ $k ] ) . '</span></li>';
			}
		}
		$body = '<div class="tk-or__addr">'
			. ( '' !== (string) ( $a['name'] ?? '' ) ? '<p class="tk-or__addr-name">' . esc_html( (string) $a['name'] ) . '</p>' : '' )
			. ( '' !== (string) ( $a['address'] ?? '' ) ? '<p class="tk-or__addr-text">' . esc_html( $this->n( (string) $a['address'] ) ) . '</p>' : '' )
			. ( '' !== $chips ? '<ul class="tk-or__chips">' . $chips . '</ul>' : '' )
			. '</div>';

		return $this->fold( 'ship', $this->t( 'ship' ), $body, $this->on( 'ship_fold' ), (array) ( $this->c['open']['ship'] ?? [] ) );
	}

	private function button( string $kind, string $icon, string $text, string $href, array $attrs = [] ): string {
		$a = '';
		foreach ( $attrs as $n => $val ) {
			$a .= ' ' . $n . '="' . esc_attr( $val ) . '"';
		}
		$inner = $this->icon( $icon, 'tk-or__btn-icon' ) . '<span class="tk-or__btn-text">' . esc_html( $text ) . '</span>';
		if ( '' === $href ) {
			return '<button type="button" class="tk-or__btn tk-or__btn--' . esc_attr( $kind ) . ' tk-or__btn--' . esc_attr( $icon ) . '"' . $a . '>' . $inner . '</button>';
		}

		return '<a class="tk-or__btn tk-or__btn--' . esc_attr( $kind ) . ' tk-or__btn--' . esc_attr( $icon ) . '" href="' . esc_url( $href ) . '"' . $a . '>' . $inner . '</a>';
	}

	private function actions( array $v, bool $fail ): string {
		$k    = $fail ? 'fail' : 'ok';
		$html = '';
		if ( $this->on( $k . '_invoice' ) ) {
			$mode = (string) ( $this->c['invoice_mode'] ?? 'print' );
			$href = 'view' === $mode ? (string) ( $v['view_url'] ?? '' ) : ( 'url' === $mode ? (string) ( $v['invoice_url'] ?? '' ) : '' );
			if ( 'print' === $mode ) {
				$html .= $this->button( 'ghost', 'invoice', $this->t( 'invoice' ), '', [ 'data-tk-or-print' => '1' ] );
			} elseif ( '' !== $href ) {
				$html .= $this->button( 'ghost', 'invoice', $this->t( 'invoice' ), $href, 'url' === $mode ? [ 'target' => '_blank', 'rel' => 'noopener' ] : [] );
			}
		}
		if ( $fail && $this->on( 'fail_retry' ) && '' !== (string) ( $v['pay_url'] ?? '' ) ) {
			$html .= $this->button( 'ghost', 'retry', $this->t( 'retry' ), (string) $v['pay_url'] );
		}
		if ( $this->on( $k . '_track' ) && '' !== (string) ( $v['track_url'] ?? '' ) ) {
			$html .= $this->button( 'primary', 'track', $this->t( 'track' ), (string) $v['track_url'], ! empty( $this->c['track_blank'] ) ? [ 'target' => '_blank', 'rel' => 'noopener' ] : [] );
		}

		return '' === $html ? '' : '<div class="tk-or__actions">' . $html . '</div>';
	}

	/* ================= حالت‌های بدون سفارش ================= */

	public function none( string $shop ): string {
		return '<div class="tk-or is-none">'
			. '<section class="tk-or__hero" role="status">' . $this->badge( 'none' )
			. '<' . $this->tag() . ' class="tk-or__title">' . self::highlight( $this->t( 'none_title' ) ) . '</' . $this->tag() . '>'
			. ( '' !== $this->t( 'none_text' ) ? '<p class="tk-or__text">' . nl2br( esc_html( $this->t( 'none_text' ) ) ) . '</p>' : '' )
			. '</section>'
			. ( '' !== $this->t( 'none_btn' ) ? '<div class="tk-or__actions">' . $this->button( 'primary', 'shop', $this->t( 'none_btn' ), $shop ) . '</div>' : '' )
			. '</div>';
	}

	/** ورود مشتری یا تأیید ایمیل مهمان (فرم خود ووکامرس) */
	public function gate( string $kind, string $form ): string {
		$title = 'login' === $kind ? $this->t( 'login_title' ) : '';

		return '<div class="tk-or is-gate is-' . esc_attr( $kind ) . ' woocommerce">'
			. '<section class="tk-or__hero" role="status">' . $this->badge( 'none' )
			. ( '' !== $title ? '<' . $this->tag() . ' class="tk-or__title">' . self::highlight( $title ) . '</' . $this->tag() . '>' : '' )
			. '<div class="tk-or__gate">' . $form . '</div>'
			. '</section></div>';
	}
}
