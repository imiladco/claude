<?php
namespace Tekto_Core\Widgets\Cart_Page;

use Tekto_Core\Support\Number_Formatter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-cart[data-tk-cart]                       (.is-empty وقتی سبد خالی است)
 *     section.tk-cart__main                          کارت «سبد خرید شما»
 *       div.tk-cart__head > h2.tk-cart__title + a.tk-cart__corner
 *       div.tk-cart__alert[role=alert]               خطاهای ووکامرس (ناموجودی…)
 *       ul.tk-cart__list > li.tk-cart__item[data-key] ×n
 *         a.tk-cart__thumb | div.tk-cart__info (نام، گونه، خطا) | div.tk-cart__buy (قیمت، تعداد)
 *       div.tk-cart__empty                           سبد خالی
 *     aside.tk-cart__summary                         «جزییات پرداخت» (موبایل: کشوی پایین)
 *     div.tk-cart__bar                               موبایل: «ثبت سفارش» + «جمع n کالا ⌄»
 *     div.tk-cart__backdrop
 *
 * ساختار همیشه کامل چاپ می‌شود (بخش بی‌معنا فقط hidden)؛ cart-page.js فقط
 * متن‌ها، hidden و حذف سطر را عوض می‌کند و مارکاپ سطر نمی‌سازد.
 */
final class Renderer {

	/** @var Number_Formatter */
	private $fmt;

	/** @var array */
	private $o;

	public function __construct( Number_Formatter $fmt, array $o ) {
		$this->fmt = $fmt;
		$this->o   = $o;
	}

	private function t( string $key ): string {
		return (string) ( $this->o['texts'][ $key ] ?? '' );
	}

	private function i( string $key ): string {
		return (string) ( $this->o['icons'][ $key ] ?? '' );
	}

	private function n( $value ): string {
		return $this->fmt->digits( (string) $value );
	}

	public function money( float $v, string $cls = '' ): string {
		return '<span class="tk-cart__amount' . ( '' !== $cls ? ' ' . $cls : '' ) . '">' . esc_html( $this->fmt->format( $v ) ) . '</span>'
			. ( '' !== $this->t( 'currency' ) ? '<span class="tk-cart__currency">' . esc_html( $this->t( 'currency' ) ) . '</span>' : '' );
	}

	/** @param array{lines:array,totals:array} $view */
	public function render( array $view, array $cfg ): string {
		$lines = $view['lines'];
		$tot   = $view['totals'];
		$empty = ! $lines;

		$html = '<div class="tk-cart' . ( $empty ? ' is-empty' : '' ) . ( $tot['errors'] ? ' has-errors' : '' ) . '" data-tk-cart="' . esc_attr( (string) wp_json_encode( $cfg ) ) . '">';

		// ---------- سبد
		$html .= '<section class="tk-cart__main" aria-labelledby="' . esc_attr( $cfg['uid'] ) . '-title">';
		$html .= '<div class="tk-cart__head"><h2 class="tk-cart__title" id="' . esc_attr( $cfg['uid'] ) . '-title"><span class="tk-cart__title-icon" aria-hidden="true">' . $this->i( 'title' ) . '</span><span>' . esc_html( $this->t( 'title' ) ) . '</span></h2>';
		if ( ! empty( $this->o['corner'] ) ) {
			$c     = $this->o['corner'];
			$html .= '<a class="tk-cart__corner" href="' . esc_url( $c['href'] ) . '"' . ( '' !== $c['jump'] ? ' data-tk-jump="' . esc_attr( $c['jump'] ) . '"' : '' ) . ' aria-label="' . esc_attr( $c['label'] ) . '"><span class="tk-cart__corner-icon" aria-hidden="true">' . $this->i( 'corner' ) . '</span>'
				. ( '' !== $c['badge'] ? '<span class="tk-cart__corner-badge">' . esc_html( $this->n( $c['badge'] ) ) . '</span>' : '' ) . '</a>';
		}
		$html .= '</div>';
		$html .= '<div class="tk-cart__alert" role="alert"' . ( $tot['errors'] ? '' : ' hidden' ) . '>' . esc_html( $this->t( 'errors' ) ) . '</div>';

		$html .= '<ul class="tk-cart__list">';
		foreach ( $lines as $l ) {
			$html .= $this->line( $l );
		}
		$html .= '</ul>';

		$html .= '<div class="tk-cart__empty"' . ( $empty ? '' : ' hidden' ) . '>'
			. '<div class="tk-cart__empty-art" aria-hidden="true">' . ( $this->o['empty_image'] ?? '' ) . '</div>'
			. '<h3 class="tk-cart__empty-title">' . esc_html( $this->t( 'empty_title' ) ) . '</h3>'
			. ( '' !== $this->t( 'empty_text' ) ? '<p class="tk-cart__empty-text">' . esc_html( $this->t( 'empty_text' ) ) . '</p>' : '' );
		if ( ! empty( $this->o['empty_btn'] ) ) {
			$b     = $this->o['empty_btn'];
			$html .= '<a class="tk-cart__empty-btn" href="' . esc_url( $b['href'] ) . '"' . ( '' !== $b['jump'] ? ' data-tk-jump="' . esc_attr( $b['jump'] ) . '"' : '' ) . '><span class="tk-cart__empty-btn-icon" aria-hidden="true">' . $this->i( 'empty_btn' ) . '</span><span>' . esc_html( $b['text'] ) . '</span></a>';
		}
		$html .= '</div></section>';

		// ---------- جزییات پرداخت
		$html .= '<aside class="tk-cart__summary" id="' . esc_attr( $cfg['uid'] ) . '-sum" aria-labelledby="' . esc_attr( $cfg['uid'] ) . '-sum-title"' . ( $empty ? ' hidden' : '' ) . '>'
			. '<div class="tk-cart__sum-head"><h2 class="tk-cart__sum-title" id="' . esc_attr( $cfg['uid'] ) . '-sum-title">' . esc_html( $this->t( 'summary' ) ) . '</h2>'
			. '<button type="button" class="tk-cart__sheet-close" aria-label="' . esc_attr__( 'بستن', 'tekto-core' ) . '">' . $this->i( 'close' ) . '</button></div>'
			. '<dl class="tk-cart__rows">'
			. $this->row( 'regular', str_replace( '{n}', $this->n( $tot['count'] ), $this->t( 'row_items' ) ), $tot['regular'] )
			. $this->row( 'coupon', $this->t( 'row_coupon' ), $tot['coupon'], $tot['coupon'] <= 0 || empty( $this->o['extra_rows'] ) )
			. $this->row( 'shipping', $this->t( 'row_shipping' ), (float) $tot['shipping'], null === $tot['shipping'] || empty( $this->o['extra_rows'] ), 0.0 === (float) $tot['shipping'] ? $this->t( 'free' ) : '' )
			. $this->row( 'fees', $this->t( 'row_fees' ), $tot['fees'], $tot['fees'] <= 0 || empty( $this->o['extra_rows'] ) )
			. $this->row( 'savings', $this->t( 'row_savings' ), $tot['savings'], $tot['savings'] <= 0 || empty( $this->o['savings'] ) )
			. $this->row( 'total', $this->t( 'row_total' ), $tot['total'] )
			. '</dl>'
			. $this->checkout( $tot, 'tk-cart__checkout' )
			. ( '' !== $this->t( 'note' ) ? '<p class="tk-cart__note"><span class="tk-cart__note-icon" aria-hidden="true">' . $this->i( 'note' ) . '</span><span>' . esc_html( $this->t( 'note' ) ) . '</span></p>' : '' )
			. '</aside>';

		// ---------- نوار موبایل
		$html .= '<div class="tk-cart__bar"' . ( $empty ? ' hidden' : '' ) . '>'
			. $this->checkout( $tot, 'tk-cart__checkout tk-cart__checkout--bar' )
			. '<button type="button" class="tk-cart__bar-toggle" aria-expanded="false" aria-controls="' . esc_attr( $cfg['uid'] ) . '-sum">'
			. '<span class="tk-cart__bar-count"><span class="tk-cart__bar-count-text">' . esc_html( str_replace( '{n}', $this->n( $tot['count'] ), $this->t( 'bar_count' ) ) ) . '</span><span class="tk-cart__bar-chevron" aria-hidden="true">' . $this->i( 'chevron' ) . '</span></span>'
			. '<span class="tk-cart__bar-total">' . $this->money( $tot['total'], 'tk-cart__total-value' ) . '</span>'
			. '</button></div>'
			. '<div class="tk-cart__backdrop" hidden></div>';

		return $html . '</div>';
	}

	private function checkout( array $tot, string $cls ): string {
		$off = $tot['errors'] > 0;

		return '<a class="' . esc_attr( $cls . ( $off ? ' is-disabled' : '' ) ) . '" href="' . esc_url( (string) $this->o['checkout_url'] ) . '"' . ( $off ? ' aria-disabled="true"' : '' ) . '>' . esc_html( $this->t( 'checkout' ) ) . '</a>';
	}

	private function row( string $key, string $label, float $value, bool $hidden = false, string $text = '' ): string {
		return '<div class="tk-cart__row tk-cart__row--' . esc_attr( $key ) . '"' . ( $hidden ? ' hidden' : '' ) . '>'
			. '<dt class="tk-cart__row-label">' . ( 'savings' === $key ? '<span class="tk-cart__row-icon" aria-hidden="true">' . $this->i( 'savings' ) . '</span>' : '' ) . '<span class="tk-cart__row-text">' . esc_html( $label ) . '</span></dt>'
			. '<dd class="tk-cart__row-value" data-row="' . esc_attr( $key ) . '">' . ( '' !== $text ? '<span class="tk-cart__amount">' . esc_html( $text ) . '</span>' : $this->money( $value ) ) . '</dd>'
			. '</div>';
	}

	public function line( array $l ): string {
		$mode    = 'unit' === ( $this->o['price_mode'] ?? 'line' ) ? 'unit' : 'line';
		$mul     = 'line' === $mode ? $l['qty'] : 1;
		$sale    = $l['regular'] > $l['price'];
		$percent = $sale && $l['regular'] > 0 ? (int) round( ( $l['regular'] - $l['price'] ) / $l['regular'] * 100 ) : 0;
		$at_min  = $l['qty'] <= $l['min'];
		$image   = $l['image'] ? wp_get_attachment_image( $l['image'], 'woocommerce_thumbnail', false, [ 'class' => 'tk-cart__img', 'loading' => 'lazy', 'alt' => $l['name'] ] ) : ( $this->o['placeholder'] ?? '' );
		$thumb   = '' !== $l['url'] ? '<a class="tk-cart__thumb" href="' . esc_url( $l['url'] ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>' : '<span class="tk-cart__thumb" aria-hidden="true">' . $image . '</span>';
		$name    = '' !== $l['url'] ? '<a class="tk-cart__name" href="' . esc_url( $l['url'] ) . '">' . esc_html( $l['name'] ) . '</a>' : '<span class="tk-cart__name">' . esc_html( $l['name'] ) . '</span>';
		$meta    = '';
		foreach ( $l['variation'] as $v ) {
			$meta .= '<li>' . esc_html( $v['label'] . ' : ' . $v['value'] ) . '</li>';
		}
		$data = [
			'key'       => $l['key'],
			'id'        => $l['id'],
			'min'       => $l['min'],
			'max'       => $l['max'],
			'step'      => $l['step'],
			'price'     => $l['price'],
			'regular'   => $l['regular'],
			'variation' => $l['raw'],
			'name'      => $l['name'],
		];

		return '<li class="tk-cart__item' . ( '' !== $l['error'] ? ' has-error' : '' ) . '" data-key="' . esc_attr( $l['key'] ) . '" data-line="' . esc_attr( (string) wp_json_encode( $data ) ) . '">'
			. $thumb
			. '<div class="tk-cart__info">' . $name
			. ( '' !== $meta ? '<ul class="tk-cart__meta">' . $meta . '</ul>' : '' )
			. '<p class="tk-cart__error" role="status"' . ( '' !== $l['error'] ? '' : ' hidden' ) . '>' . esc_html( $l['error'] ) . '</p>'
			. '</div>'
			. '<div class="tk-cart__buy">'
			. '<div class="tk-cart__price">'
			. '<div class="tk-cart__old-group"' . ( $sale ? '' : ' hidden' ) . '><span class="tk-cart__badge">' . esc_html( str_replace( '{percent}', $this->n( $percent ), $this->t( 'badge' ) ) ) . '</span><del class="tk-cart__old"><span class="tk-cart__amount">' . esc_html( $this->fmt->format( $l['regular'] * $mul ) ) . '</span></del></div>'
			. '<div class="tk-cart__now">' . $this->money( $l['price'] * $mul ) . '</div>'
			. '</div>'
			. '<div class="tk-cart__qty" role="group" aria-label="' . esc_attr( sprintf( /* translators: %s product name */ __( 'تعداد %s', 'tekto-core' ), $l['name'] ) ) . '">'
			. '<button type="button" class="tk-cart__step tk-cart__step--plus" aria-label="' . esc_attr__( 'افزایش تعداد', 'tekto-core' ) . '"' . ( $l['max'] && $l['qty'] >= $l['max'] ? ' disabled' : '' ) . '>' . $this->i( 'plus' ) . '</button>'
			. '<span class="tk-cart__num"><input class="tk-cart__num-input" type="text" inputmode="numeric" autocomplete="off" enterkeyhint="done" aria-label="' . esc_attr__( 'تعداد', 'tekto-core' ) . '" value="' . esc_attr( $this->n( $l['qty'] ) ) . '"' . ( ! empty( $this->o['readonly'] ) ? ' readonly tabindex="-1"' : '' ) . '><span class="tk-cart__spinner" aria-hidden="true"></span></span>'
			. '<button type="button" class="tk-cart__step tk-cart__step--minus' . ( $at_min ? ' is-trash' : '' ) . '" aria-label="' . esc_attr( $at_min ? __( 'حذف از سبد خرید', 'tekto-core' ) : __( 'کاهش تعداد', 'tekto-core' ) ) . '" data-label-minus="' . esc_attr__( 'کاهش تعداد', 'tekto-core' ) . '" data-label-trash="' . esc_attr__( 'حذف از سبد خرید', 'tekto-core' ) . '"><span class="tk-cart__ico tk-cart__ico--minus">' . $this->i( 'minus' ) . '</span><span class="tk-cart__ico tk-cart__ico--trash">' . $this->i( 'trash' ) . '</span></button>'
			. '</div>'
			. '</div>'
			. '</li>';
	}
}
