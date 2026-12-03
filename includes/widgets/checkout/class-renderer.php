<?php
namespace Tekto_Core\Widgets\Checkout;

use Tekto_Core\Checkout\Normalize;
use Tekto_Core\Support\Number_Formatter;
use Tekto_Core\Widgets\Cart_Page\Renderer as Cart_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ صفحهٔ پرداخت. همان فرم تسویهٔ ووکامرس با کلاس‌ها و شناسه‌های
 * استاندارد (form.checkout، #billing_*_field.form-row، input[name=payment_method]،
 * #place_order…) تا checkout.js ووکامرس، درگاه‌ها و افزونه‌ها کار کنند.
 *
 *   div.tk-co[data-tk-co]
 *     form.checkout.woocommerce-checkout.tk-co__form
 *       div.tk-co__main
 *         div.tk-co__head                     «→ ارسال و پرداخت»
 *         section.tk-co__card.tk-co__address  تحویل گیرنده (دفترچهٔ آدرس + فیلدها)
 *         section.tk-co__card.tk-co__items    سبد خرید شما / خلاصه سفارش
 *       aside.tk-co__side
 *         section.tk-co__ship                 روش‌های ارسال          ⟵ زنده
 *         section.tk-co__coupon               کد تخفیف
 *         section.tk-co__totals               جمع‌ها                  ⟵ زنده
 *         section.tk-co__pay                  روش‌های پرداخت         ⟵ زنده
 *         div.tk-co__place                    مجموع + «پرداخت و تکمیل سفارش»
 *       div.tk-co__bar                        موبایل: «ثبت سفارش» + «جمع n کالا ⌄»
 *       div.tk-co__sheet                      موبایل: جزییات پرداخت
 *
 * بخش‌های «زنده» کلاس tk-co-f-* دارند و پس از هر به‌روزرسانی ووکامرس
 * (fragments) با همین کلاس از سرور جایگزین می‌شوند.
 */
final class Renderer {

	/** @var array */
	private $c;

	/** @var Number_Formatter */
	private $fmt;

	public function __construct( array $cfg ) {
		$this->c   = $cfg;
		$f         = (array) ( $cfg['format'] ?? [] );
		$this->fmt = new Number_Formatter( (int) ( $f['decimals'] ?? 0 ), (string) ( $f['decimalSep'] ?? '.' ), (string) ( $f['thousandSep'] ?? '.' ), ! empty( $f['persian'] ) || ! isset( $f['persian'] ) );
	}

	/** پاسخ به‌روزرسانی ووکامرس: انتخابگر ← HTML تازه */
	public static function fragments( array $cfg, array $view ): array {
		$r = new self( $cfg );

		return [
			'.tk-co-f-ship'    => $r->ship( $view ),
			'.tk-co-f-coupons' => $r->coupons( $view ),
			'.tk-co-f-totals'  => $r->rows( $view ),
			'.tk-co-f-pay'     => $r->pay( $view ),
			'.tk-co-f-items'   => $r->items( $view ),
			'.tk-co-f-total'   => $r->total( $view ),
			'.tk-co-f-count'   => $r->count( $view ),
		];
	}

	private function t( string $k ): string {
		return (string) ( $this->c['texts'][ $k ] ?? '' );
	}

	private function i( string $k ): string {
		return (string) ( $this->c['icons'][ $k ] ?? '' );
	}

	private function n( $v ): string {
		return $this->fmt->digits( (string) $v );
	}

	private function on( string $k, bool $default = true ): bool {
		return isset( $this->c['parts'][ $k ] ) ? (bool) $this->c['parts'][ $k ] : $default;
	}

	private function tag(): string {
		return in_array( $this->c['tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'div' ], true ) ? $this->c['tag'] : 'h2';
	}

	public function money( float $v ): string {
		$cur = $this->t( 'currency' );

		return '<span class="tk-co__amount">' . esc_html( $this->fmt->format( $v ) ) . '</span>' . ( '' !== $cur ? '<span class="tk-co__currency">' . esc_html( $cur ) . '</span>' : '' );
	}

	/* ================= صفحه ================= */

	/**
	 * @param array $ctx [ ref, uid, js, action, nonce, country, fields(html), book[], book_on, chosen, account(html),
	 *                     before(html), terms(html), hooks[before_submit, after_submit], back(url), wish[count,href], editor_state ]
	 */
	public function page( array $view, array $ctx ): string {
		$tg   = $this->tag();
		$uid  = (string) $ctx['uid'];
		$tot  = $view['totals'];
		$html = '<div class="tk-co' . ( $this->on( 'bar' ) ? ' has-bar' : '' ) . ( ! empty( $ctx['editor_state'] ) ? ' is-editor-' . esc_attr( (string) $ctx['editor_state'] ) : '' ) . '" data-tk-co="' . esc_attr( (string) wp_json_encode( $ctx['js'] ) ) . '">'
			. ( $ctx['before'] ?? '' )
			. '<form name="checkout" method="post" class="checkout woocommerce-checkout tk-co__form" action="' . esc_url( (string) $ctx['action'] ) . '" enctype="multipart/form-data" novalidate>'
			. '<input type="hidden" name="tekto_co" value="' . esc_attr( (string) $ctx['ref'] ) . '">'
			. '<input type="hidden" name="tekto_address" value="' . esc_attr( (string) ( $ctx['chosen'] ?? '' ) ) . '">'
			. ( $ctx['nonce'] ?? '' )
			. ( $ctx['country'] ?? '' );

		// ---------- ستون اصلی
		$html .= '<div class="tk-co__main">';
		if ( $this->on( 'head' ) ) {
			$html .= '<div class="tk-co__head">'
				. ( '' !== (string) ( $ctx['back'] ?? '' ) ? '<a class="tk-co__back" href="' . esc_url( (string) $ctx['back'] ) . '" aria-label="' . esc_attr( $this->t( 'back' ) ) . '">' . $this->i( 'back' ) . '</a>' : '<span class="tk-co__back" aria-hidden="true">' . $this->i( 'back' ) . '</span>' )
				. '<' . $tg . ' class="tk-co__title">' . esc_html( $this->t( 'head' ) ) . '</' . $tg . '></div>';
		}

		$html .= '<section class="tk-co__card tk-co__address" aria-labelledby="' . esc_attr( $uid ) . '-rcv">'
			. '<' . $tg . ' class="tk-co__sec-title" id="' . esc_attr( $uid ) . '-rcv">' . esc_html( $this->t( 'receiver' ) ) . '</' . $tg . '>'
			. ( ! empty( $ctx['book_on'] ) ? $this->book( (array) ( $ctx['book'] ?? [] ), (string) ( $ctx['chosen'] ?? '' ) ) : '' )
			. '<div class="tk-co__fields">' . ( $ctx['fields'] ?? '' ) . '</div>'
			. ( $ctx['account'] ?? '' )
			. '</section>';

		$wish  = (array) ( $ctx['wish'] ?? [] );
		$html .= '<section class="tk-co__card tk-co__items tk-co__fold' . ( $this->on( 'items_open' ) ? ' is-open' : '' ) . '" aria-labelledby="' . esc_attr( $uid ) . '-items">'
			. '<div class="tk-co__sec-head">'
			. '<' . $tg . ' class="tk-co__sec-title tk-co__items-title" id="' . esc_attr( $uid ) . '-items">'
			. ( '' !== $this->i( 'items' ) ? '<span class="tk-co__title-icon" aria-hidden="true">' . $this->i( 'items' ) . '</span>' : '' )
			. '<span class="tk-co__items-desk">' . esc_html( $this->t( 'items' ) ) . '</span><span class="tk-co__items-mob">' . esc_html( $this->t( 'items_mobile' ) ) . '</span></' . $tg . '>'
			. ( $wish ? '<a class="tk-co__corner" href="' . esc_url( (string) $wish['href'] ) . '" aria-label="' . esc_attr( (string) $wish['label'] ) . '"><span class="tk-co__corner-icon" aria-hidden="true">' . $this->i( 'corner' ) . '</span>'
				. ( (int) $wish['count'] > 0 ? '<span class="tk-co__corner-badge">' . esc_html( $this->n( (int) $wish['count'] ) ) . '</span>' : '' ) . '</a>' : '' )
			. $this->fold_btn( $uid . '-items-body', $this->on( 'items_open' ) )
			. '</div>'
			. '<div class="tk-co__fold-body" id="' . esc_attr( $uid ) . '-items-body">' . $this->items( $view ) . '</div>'
			. '</section>';
		$html .= '</div>';

		// ---------- ستون کناری
		$html .= '<aside class="tk-co__side">'
			. $this->ship( $view );
		if ( $this->on( 'coupon' ) && ( ! function_exists( 'wc_coupons_enabled' ) || wc_coupons_enabled() ) ) {
			$html .= '<section class="tk-co__sec tk-co__coupon tk-co__fold' . ( $this->on( 'coupon_open' ) ? ' is-open' : '' ) . '" aria-labelledby="' . esc_attr( $uid ) . '-cp">'
				. '<div class="tk-co__sec-head"><' . $tg . ' class="tk-co__sec-title" id="' . esc_attr( $uid ) . '-cp">' . esc_html( $this->t( 'coupon' ) ) . '</' . $tg . '>' . $this->fold_btn( $uid . '-cp-body', $this->on( 'coupon_open' ) ) . '</div>'
				. '<div class="tk-co__fold-body" id="' . esc_attr( $uid ) . '-cp-body">'
				. '<div class="tk-co__coupon-box"><input type="text" class="tk-co__coupon-input" id="' . esc_attr( $uid ) . '-code" autocomplete="off" enterkeyhint="go" placeholder="' . esc_attr( $this->t( 'coupon_ph' ) ) . '" aria-label="' . esc_attr( $this->t( 'coupon' ) ) . '">'
				. '<button type="button" class="tk-co__coupon-apply">' . esc_html( $this->t( 'coupon_btn' ) ) . '</button></div>'
				. '<p class="tk-co__coupon-msg" role="status" hidden></p>'
				. $this->coupons( $view )
				. '</div></section>';
		}
		$html .= '<section class="tk-co__sec tk-co__totals">' . $this->rows( $view ) . '</section>'
			. '<section class="tk-co__sec tk-co__pay" aria-labelledby="' . esc_attr( $uid ) . '-pay"><' . $tg . ' class="tk-co__sec-title tk-co__pay-title" id="' . esc_attr( $uid ) . '-pay">' . esc_html( $this->t( 'pay' ) ) . '</' . $tg . '>'
			. '<div id="payment" class="tk-co__payment">' . $this->pay( $view ) . '</div></section>'
			. '<div class="tk-co__place">'
			. ( $ctx['terms'] ?? '' )
			. '<div class="tk-co__grand"><span class="tk-co__grand-label">' . esc_html( $this->t( 'row_total' ) ) . '</span>' . $this->total( $view ) . '</div>'
			. ( $ctx['hooks']['before_submit'] ?? '' )
			. '<button type="submit" class="button alt tk-co__submit" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $this->t( 'submit' ) ) . '" data-value="' . esc_attr( $this->t( 'submit' ) ) . '">' . esc_html( $this->t( 'submit' ) ) . '</button>'
			. ( $ctx['hooks']['after_submit'] ?? '' )
			. '</div>'
			. '</aside>';

		// ---------- موبایل: نوار و کشوی جزییات
		if ( $this->on( 'bar' ) ) {
			$html .= '<div class="tk-co__bar">'
				. '<button type="submit" class="tk-co__submit tk-co__submit--bar">' . esc_html( $this->t( 'submit_bar' ) ) . '</button>'
				. '<button type="button" class="tk-co__bar-toggle" aria-expanded="false" aria-controls="' . esc_attr( $uid ) . '-sheet">'
				. '<span class="tk-co__bar-count">' . $this->count( $view ) . '<span class="tk-co__bar-chevron" aria-hidden="true">' . $this->i( 'chevron' ) . '</span></span>'
				. '<span class="tk-co__bar-total">' . $this->total( $view ) . '</span>'
				. '</button></div>'
				. '<div class="tk-co__sheet" id="' . esc_attr( $uid ) . '-sheet" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $uid ) . '-sheet-t" hidden>'
				. '<div class="tk-co__sheet-panel" tabindex="-1"><div class="tk-co__sheet-head"><span class="tk-co__sheet-title" id="' . esc_attr( $uid ) . '-sheet-t">' . esc_html( $this->t( 'sheet' ) ) . '</span>'
				. '<button type="button" class="tk-co__sheet-close" aria-label="' . esc_attr__( 'بستن', 'tekto-core' ) . '">' . $this->i( 'close' ) . '</button></div>'
				. $this->rows( $view )
				. '</div></div>'
				. '<div class="tk-co__backdrop" hidden></div>';
		}

		return $html . '</form></div>';
	}

	private function fold_btn( string $controls, bool $open = true ): string {
		return '<button type="button" class="tk-co__fold-btn" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $controls ) . '" aria-label="' . esc_attr__( 'باز و بسته کردن', 'tekto-core' ) . '">' . $this->i( 'chevron' ) . '</button>';
	}

	/* ================= دفترچهٔ آدرس ================= */

	public function book( array $list, string $chosen ): string {
		$html = '<div class="tk-co__book"' . ( $list ? '' : ' hidden' ) . '>'
			. '<p class="tk-co__book-title">' . esc_html( $this->t( 'book' ) ) . '</p>'
			. '<div class="tk-co__book-list" role="radiogroup" aria-label="' . esc_attr( $this->t( 'book' ) ) . '">';
		foreach ( $list as $a ) {
			$on    = $a['id'] === $chosen;
			$line  = implode( '، ', array_filter( [ $a['city'] ?? '', $a['address_1'] ?? '', $a['address_2'] ?? '' ] ) );
			$who   = trim( ( $a['first_name'] ?? '' ) . ' ' . ( $a['last_name'] ?? '' ) );
			$html .= '<div class="tk-co__addr' . ( $on ? ' is-active' : '' ) . '" data-id="' . esc_attr( $a['id'] ) . '" data-fields="' . esc_attr( (string) wp_json_encode( \Tekto_Core\Checkout\Address_Book::to_fields( $a ) ) ) . '">'
				. '<button type="button" class="tk-co__addr-pick" role="radio" aria-checked="' . ( $on ? 'true' : 'false' ) . '">'
				. '<span class="tk-co__radio" aria-hidden="true"></span>'
				. '<span class="tk-co__addr-body"><span class="tk-co__addr-title">' . esc_html( (string) $a['title'] ) . '</span>'
				. '<span class="tk-co__addr-line">' . esc_html( $line ) . '</span>'
				. ( '' !== $who ? '<span class="tk-co__addr-who">' . esc_html( $who . ( '' !== ( $a['phone'] ?? '' ) ? ' · ' . $this->n( $a['phone'] ) : '' ) ) . '</span>' : '' )
				. '</span></button>'
				. '<button type="button" class="tk-co__addr-del" aria-label="' . esc_attr( sprintf( /* translators: %s address title */ __( 'حذف «%s»', 'tekto-core' ), (string) $a['title'] ) ) . '">' . $this->i( 'trash' ) . '</button>'
				. '</div>';
		}
		$html .= '<div class="tk-co__addr tk-co__addr--new' . ( '' === $chosen ? ' is-active' : '' ) . '" data-id="">'
			. '<button type="button" class="tk-co__addr-pick" role="radio" aria-checked="' . ( '' === $chosen ? 'true' : 'false' ) . '"><span class="tk-co__radio" aria-hidden="true"></span>'
			. '<span class="tk-co__addr-body"><span class="tk-co__addr-title">' . esc_html( $this->t( 'book_new' ) ) . '</span></span></button></div>';

		return $html . '</div></div>';
	}

	/* ================= فیلد ================= */

	/**
	 * یک فیلد ووکامرس با طرح تکتو (برچسب شناور، ستارهٔ الزامی، فلش لیست).
	 *
	 * @param array  $def   تعریف فیلد ووکامرس (پس از فیلتر)
	 * @param string $item  کلاس آیتم تکرارشونده (عرض واکنش‌گرا)
	 * @param array  $error پیام خطای نمونهٔ ویرایشگر
	 */
	public function field( string $key, array $def, string $value, string $item = '', string $error = '' ): string {
		$type     = (string) ( $def['type'] ?? 'text' );
		$label    = trim( wp_strip_all_tags( (string) ( $def['label'] ?? '' ) ) );
		$required = ! empty( $def['required'] );
		$cls      = [ 'form-row', 'tk-co__field', 'tk-co__field--' . sanitize_html_class( str_replace( [ 'billing_', '_' ], [ '', '-' ], $key ) ) ];
		if ( '' !== $item ) {
			$cls[] = $item;
		}
		if ( $required ) {
			$cls[] = 'validate-required';
		}
		foreach ( (array) ( $def['validate'] ?? [] ) as $v ) {
			$cls[] = 'validate-' . sanitize_html_class( (string) $v );
		}
		if ( in_array( $key, [ 'billing_state', 'billing_city', 'billing_postcode', 'billing_address_1', 'billing_address_2' ], true ) ) {
			$cls[] = 'address-field';
			$cls[] = 'update_totals_on_change';
		}
		if ( '' !== $value && '-1' !== $value ) {
			$cls[] = 'is-filled';
		}
		if ( '' !== $error ) {
			$cls[] = 'woocommerce-invalid';
		}
		$id    = esc_attr( $key );
		$attrs = ' name="' . $id . '" id="' . $id . '"' . ( $required ? ' aria-required="true"' : '' ) . ( '' !== $error ? ' aria-invalid="true" aria-describedby="' . $id . '_description"' : '' );
		if ( ! empty( $def['autocomplete'] ) ) {
			$attrs .= ' autocomplete="' . esc_attr( (string) $def['autocomplete'] ) . '"';
		}
		$ph       = (string) ( $def['placeholder'] ?? '' );
		$options  = null;
		if ( 'state' === $type ) {
			$options = (array) ( $def['options'] ?? [] );
			if ( ! $options ) {
				$country = (string) ( $def['country'] ?? ( function_exists( 'WC' ) && WC() && method_exists( WC(), 'checkout' ) ? WC()->checkout()->get_value( 'billing_country' ) : 'IR' ) );
				$options = function_exists( 'WC' ) && WC() && isset( WC()->countries ) ? (array) WC()->countries->get_states( $country ?: 'IR' ) : [];
			}
			if ( ! $options ) {
				$type = 'text'; // کشوری بی‌استان
			}
		} elseif ( 'select' === $type || ( ! empty( $def['options'] ) && in_array( $type, [ 'city', 'select' ], true ) ) ) {
			$options = (array) ( $def['options'] ?? [] );
		} elseif ( '_iran_cities' === substr( $type, -12 ) ) {
			// ووکامرس فارسی: لیست شهرها را اسکریپت خودش با انتخاب استان می‌سازد؛
			// شهر فعلی را به همان اسکریپت می‌دهیم تا دوباره انتخابش کند.
			$options = (array) ( $def['options'] ?? [] );
			if ( '' !== $value ) {
				$options[ $value ] = $value;
				$GLOBALS[ $type . '_selected_value' ] = $value; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}

		if ( null !== $options ) {
			$cls[]   = 'is-select';
			$control = '<select class="tk-co__input tk-co__select"' . $attrs . ' data-placeholder="' . esc_attr( $ph ) . '"><option value="">' . esc_html( '' !== $ph ? $ph : '' ) . '</option>';
			foreach ( $options as $k => $v ) {
				if ( '' === (string) $k ) {
					continue;
				}
				$control .= '<option value="' . esc_attr( (string) $k ) . '"' . selected( (string) $k, $value, false ) . '>' . esc_html( 'state' === ( $def['type'] ?? '' ) ? Normalize::state_label( (string) $v ) : (string) $v ) . '</option>';
			}
			$control .= '</select><span class="tk-co__chevron" aria-hidden="true">' . $this->i( 'chevron' ) . '</span>';
		} elseif ( 'textarea' === $type ) {
			$control = '<textarea class="input-text tk-co__input" rows="3" placeholder=" "' . $attrs . '>' . esc_textarea( $value ) . '</textarea>';
		} else {
			$input = in_array( $type, [ 'email', 'tel', 'number', 'password' ], true ) ? $type : 'text';
			$extra = '';
			if ( in_array( $key, [ 'billing_phone', 'billing_postcode' ], true ) ) {
				$extra = ' inputmode="numeric" dir="ltr" data-latin';
			} elseif ( 'email' === $input ) {
				$extra = ' dir="ltr"';
			}
			$control = '<input type="' . $input . '" class="input-text tk-co__input" value="' . esc_attr( $value ) . '" placeholder=" "' . $attrs . $extra . '>';
		}
		$text = '' !== $label ? $label : $ph;
		$opt  = ! $required && '' !== $this->t( 'optional' ) ? ' <span class="tk-co__optional">' . esc_html( $this->t( 'optional' ) ) . '</span>' : '';

		return '<div class="' . esc_attr( implode( ' ', array_unique( $cls ) ) ) . '" id="' . $id . '_field" data-priority="' . (int) ( $def['priority'] ?? 0 ) . '">'
			. '<span class="tk-co__control">' . $control
			. '<label class="tk-co__label" for="' . $id . '">' . esc_html( $text ) . ( $required ? '<abbr class="required tk-co__req" title="' . esc_attr__( 'الزامی', 'tekto-core' ) . '">*</abbr>' : '' ) . $opt . '</label>'
			. '</span>'
			. ( '' !== $error ? '<p class="checkout-inline-error-message" id="' . $id . '_description">' . esc_html( $error ) . '</p>' : '' )
			. '</div>';
	}

	public function heading( string $text, string $item = '' ): string {
		return '<p class="tk-co__fields-head' . ( '' !== $item ? ' ' . esc_attr( $item ) : '' ) . '">' . esc_html( $text ) . '</p>';
	}

	/* ================= ارسال ================= */

	/** هر مرسوله دقیقاً یک روش انتخاب‌شده دارد (انتخاب کهنهٔ سشن ← اولین روش؛ مثل ووکامرس) */
	private static function packages( array $view ): array {
		$out = [];
		foreach ( (array) ( $view['packages'] ?? [] ) as $pkg ) {
			$rates = array_values( (array) ( $pkg['rates'] ?? [] ) );
			if ( $rates && ! in_array( true, array_map( static function ( $r ) {
				return ! empty( $r['chosen'] );
			}, $rates ), true ) ) {
				$rates[0]['chosen'] = true;
			}
			$pkg['rates'] = $rates;
			$out[]        = $pkg;
		}

		return $out;
	}

	public function ship( array $view ): string {
		$show = ! empty( $view['needs_shipping'] );
		$wait = ! $show && ! empty( $view['ship_wait'] );
		$tg   = $this->tag();
		$html = '<section class="tk-co__sec tk-co__ship tk-co-f-ship"' . ( $show || $wait ? '' : ' hidden' ) . '>'
			. '<' . $tg . ' class="tk-co__sec-title">' . esc_html( $this->t( 'ship' ) ) . '</' . $tg . '>';
		if ( $wait ) {
			return $html . '<p class="tk-co__empty-note">' . esc_html( $this->t( 'ship_address' ) ) . '</p></section>';
		}
		if ( ! $show ) {
			return $html . '</section>';
		}
		foreach ( self::packages( $view ) as $pkg ) {
			$rates = (array) $pkg['rates'];
			$i     = (int) $pkg['index'];
			if ( '' !== (string) $pkg['name'] ) {
				$html .= '<p class="tk-co__pkg">' . esc_html( (string) $pkg['name'] ) . '</p>';
			}
			if ( ! $rates ) {
				$html .= '<p class="tk-co__empty-note">' . esc_html( $this->t( 'ship_none' ) ) . '</p>';
				continue;
			}
			$html .= '<ul class="tk-co__opts" id="shipping_method_' . $i . '_list">';
			$single = 1 === count( $rates );
			foreach ( $rates as $r ) {
				$rid   = 'shipping_method_' . $i . '_' . sanitize_title( $r['id'] );
				$badge = '' !== (string) $r['badge'] ? (string) $r['badge'] : ( $r['free'] ? $this->t( 'free' ) : '' );
				$tone  = '' !== (string) $r['badge'] ? (string) $r['tone'] : 'green';
				$html .= '<li class="tk-co__opt' . ( $r['chosen'] ? ' is-checked' : '' ) . '">'
					. '<input type="' . ( $single ? 'hidden' : 'radio' ) . '" name="shipping_method[' . $i . ']" data-index="' . $i . '" id="' . esc_attr( $rid ) . '" value="' . esc_attr( $r['id'] ) . '" class="shipping_method tk-co__opt-input"' . ( $r['chosen'] || $single ? ' checked="checked"' : '' ) . '>'
					. '<label class="tk-co__opt-label" for="' . esc_attr( $rid ) . '">'
					. '<span class="tk-co__radio" aria-hidden="true"></span>'
					. '<span class="tk-co__opt-body"><span class="tk-co__opt-line"><span class="tk-co__opt-name">' . esc_html( $r['label'] ) . '</span>'
					. ( '' !== $badge ? '<span class="tk-co__tag tk-co__tag--' . esc_attr( $tone ) . '">' . esc_html( $badge ) . '</span>' : '' ) . '</span>'
					. ( '' !== (string) $r['eta'] ? '<span class="tk-co__opt-desc">' . esc_html( (string) $r['eta'] ) . '</span>' : '' )
					. '</span>'
					. ( $this->on( 'ship_cost' ) && ! ( $r['free'] && '' === (string) $r['badge'] ) ? '<span class="tk-co__opt-cost">' . ( $r['free'] ? '<span class="tk-co__amount tk-co__free">' . esc_html( $this->t( 'free' ) ) . '</span>' : $this->money( (float) $r['cost'] ) ) . '</span>' : '' )
					. '</label></li>';
			}
			$html .= '</ul>';
		}

		return $html . '</section>';
	}

	/* ================= کد تخفیف ================= */

	public function coupons( array $view ): string {
		$list = (array) ( $view['coupons'] ?? [] );
		$html = '<ul class="tk-co__chips tk-co-f-coupons"' . ( $list ? '' : ' hidden' ) . '>';
		foreach ( $list as $c ) {
			$html .= '<li class="tk-co__chip"><span class="tk-co__chip-code" dir="ltr">' . esc_html( strtoupper( (string) $c['code'] ) ) . '</span>'
				. '<button type="button" class="tk-co__chip-x" data-coupon="' . esc_attr( (string) $c['code'] ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s coupon code */ __( 'حذف کد %s', 'tekto-core' ), (string) $c['code'] ) ) . '">' . $this->i( 'close' ) . '</button></li>';
		}

		return $html . '</ul>';
	}

	/* ================= جمع‌ها ================= */

	private function row( string $key, string $label, string $value, bool $hidden = false, string $icon = '' ): string {
		return '<div class="tk-co__row tk-co__row--' . esc_attr( $key ) . '"' . ( $hidden ? ' hidden' : '' ) . '>'
			. '<dt class="tk-co__row-label">' . ( '' !== $icon ? '<span class="tk-co__row-icon" aria-hidden="true">' . $icon . '</span>' : '' ) . '<span class="tk-co__row-text">' . esc_html( $label ) . '</span></dt>'
			. '<dd class="tk-co__row-value">' . $value . '</dd></div>';
	}

	public function rows( array $view ): string {
		$tot  = (array) $view['totals'];
		$html = '<dl class="tk-co__rows tk-co-f-totals">'
			. $this->row( 'items', str_replace( '{n}', $this->n( (int) $tot['count'] ), $this->t( 'row_items' ) ), $this->money( (float) $tot['regular'] ) )
			. $this->row( 'savings', $this->t( 'row_savings' ), $this->money( (float) $tot['savings'] ), (float) $tot['savings'] <= 0 || ! $this->on( 'savings' ), $this->i( 'savings' ) );
		foreach ( (array) ( $view['coupons'] ?? [] ) as $c ) {
			$html .= $this->row( 'coupon', str_replace( '{code}', strtoupper( (string) $c['code'] ), $this->t( 'row_coupon' ) ), $this->money( (float) $c['amount'] ), ! $this->on( 'row_coupon' ) );
		}
		if ( ! empty( $view['needs_shipping'] ) ) {
			$chosen = null;
			foreach ( self::packages( $view ) as $pkg ) {
				foreach ( (array) $pkg['rates'] as $r ) {
					if ( $r['chosen'] ) {
						$chosen = ( $chosen ?? 0.0 ) + (float) $r['cost'];
					}
				}
			}
			if ( null !== $chosen ) {
				$html .= $this->row( 'shipping', $this->t( 'row_shipping' ), $chosen <= 0 ? '<span class="tk-co__amount tk-co__free">' . esc_html( $this->t( 'free' ) ) . '</span>' : $this->money( $chosen ), ! $this->on( 'row_shipping' ) );
			}
		}
		foreach ( (array) ( $view['fees'] ?? [] ) as $f ) {
			$html .= $this->row( 'fee', (string) $f['name'], $this->money( (float) $f['amount'] ) );
		}
		foreach ( (array) ( $view['taxes'] ?? [] ) as $x ) {
			$html .= $this->row( 'tax', (string) $x['name'], $this->money( (float) $x['amount'] ) );
		}
		$html .= $this->row( 'total', $this->t( 'row_total' ), $this->money( (float) $tot['total'] ) );

		return $html . '</dl>';
	}

	public function total( array $view ): string {
		return '<span class="tk-co__total tk-co-f-total">' . $this->money( (float) $view['totals']['total'] ) . '</span>';
	}

	public function count( array $view ): string {
		return '<span class="tk-co__count tk-co-f-count">' . esc_html( str_replace( '{n}', $this->n( (int) $view['totals']['count'] ), $this->t( 'bar_count' ) ) ) . '</span>';
	}

	/* ================= پرداخت ================= */

	public function pay( array $view ): string {
		$list = ! empty( $view['needs_payment'] ) ? (array) $view['gateways'] : [];
		$html = '<ul class="wc_payment_methods payment_methods methods tk-co__opts tk-co__pay-list tk-co-f-pay"' . ( ! empty( $view['needs_payment'] ) ? '' : ' hidden' ) . '>';
		if ( ! empty( $view['needs_payment'] ) && ! $list ) {
			$html .= '<li class="tk-co__empty-note woocommerce-notice woocommerce-info">' . esc_html( $this->t( 'pay_none' ) ) . '</li>';
		}
		$icons = (array) ( $this->c['pay_icons'] ?? [] );
		foreach ( $list as $g ) {
			$id    = (string) $g['id'];
			$icon  = isset( $icons[ $id ] ) && '' !== $icons[ $id ] ? '<img src="' . esc_url( $icons[ $id ] ) . '" alt="" loading="lazy">' : ( $this->on( 'pay_icons' ) ? wp_kses_post( (string) $g['icon'] ) : '' );
			$box   = '' !== (string) $g['fields'];
			$desc  = ! $box && $this->on( 'pay_desc' ) ? (string) $g['desc'] : '';
			$html .= '<li class="wc_payment_method payment_method_' . esc_attr( $id ) . ' tk-co__opt' . ( $g['chosen'] ? ' is-checked' : '' ) . '">'
				. '<input id="payment_method_' . esc_attr( $id ) . '" type="radio" class="input-radio tk-co__opt-input" name="payment_method" value="' . esc_attr( $id ) . '"' . checked( (bool) $g['chosen'], true, false ) . ' data-order_button_text="' . esc_attr( (string) $g['button'] ) . '">'
				. '<label class="tk-co__opt-label" for="payment_method_' . esc_attr( $id ) . '">'
				. '<span class="tk-co__radio" aria-hidden="true"></span>'
				. '<span class="tk-co__opt-body"><span class="tk-co__opt-line">'
				. ( '' !== $icon ? '<span class="tk-co__pay-icon">' . $icon . '</span>' : ( '' !== $this->i( 'card' ) ? '<span class="tk-co__pay-icon tk-co__pay-icon--svg">' . $this->i( 'card' ) . '</span>' : '' ) )
				. '<span class="tk-co__opt-name">' . esc_html( wp_strip_all_tags( (string) $g['title'] ) ) . '</span></span>'
				. ( '' !== $desc ? '<span class="tk-co__opt-desc">' . esc_html( $desc ) . '</span>' : '' )
				. '</span></label>'
				. ( $box ? '<div class="payment_box payment_method_' . esc_attr( $id ) . ' tk-co__pay-box"' . ( $g['chosen'] ? '' : ' style="display:none;"' ) . '>' . $g['fields'] . '</div>' : '' )
				. '</li>';
		}

		return $html . '</ul>';
	}

	/* ================= کالاها ================= */

	public function items( array $view ): string {
		$html = '<ul class="tk-co__list tk-co-f-items">';
		foreach ( (array) $view['lines'] as $l ) {
			$html .= $this->line( $l );
		}

		return $html . '</ul>';
	}

	public function line( array $l ): string {
		$sale    = $l['regular'] > $l['price'];
		$percent = $sale && $l['regular'] > 0 ? (int) round( ( $l['regular'] - $l['price'] ) / $l['regular'] * 100 ) : 0;
		$mul     = 'unit' === ( $this->c['price_mode'] ?? 'line' ) ? 1 : (int) $l['qty'];
		$url     = $this->on( 'link' ) ? (string) $l['url'] : '';
		$size    = (string) ( $this->c['image_size'] ?? 'woocommerce_thumbnail' );
		$image   = $l['image'] && function_exists( 'wp_get_attachment_image' ) ? wp_get_attachment_image( (int) $l['image'], $size, false, [ 'class' => 'tk-co__img', 'loading' => 'lazy', 'alt' => $l['name'] ] ) : (string) ( $this->c['placeholder'] ?? '' );
		$thumb   = '' !== $url ? '<a class="tk-co__thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>' : '<span class="tk-co__thumb" aria-hidden="true">' . $image . '</span>';
		$name    = '' !== $url ? '<a class="tk-co__name" href="' . esc_url( $url ) . '">' . Cart_Renderer::name( (string) $l['name'] ) . '</a>' : '<span class="tk-co__name">' . Cart_Renderer::name( (string) $l['name'] ) . '</span>';
		$meta    = '';
		foreach ( (array) $l['variation'] as $v ) {
			$meta .= '<li>' . esc_html( $v['label'] . ' : ' . $v['value'] ) . '</li>';
		}
		$at_min = (int) $l['qty'] <= (int) $l['min'];
		$data   = [ 'key' => $l['key'], 'min' => $l['min'], 'max' => $l['max'], 'qty' => $l['qty'] ];

		return '<li class="tk-co__item' . ( '' !== (string) $l['error'] ? ' has-error' : '' ) . ( $this->on( 'image' ) ? '' : ' no-thumb' ) . '" data-key="' . esc_attr( $l['key'] ) . '" data-line="' . esc_attr( (string) wp_json_encode( $data ) ) . '">'
			. ( $this->on( 'image' ) ? $thumb : '' )
			. '<div class="tk-co__info">' . $name
			. ( '' !== $meta && $this->on( 'variation' ) ? '<ul class="tk-co__meta">' . $meta . '</ul>' : '' )
			. ( '' !== (string) $l['error'] ? '<p class="tk-co__line-error">' . esc_html( (string) $l['error'] ) . '</p>' : '' )
			. '</div>'
			. '<div class="tk-co__buy"><div class="tk-co__price">'
			. ( $sale && ( $this->on( 'badge' ) || $this->on( 'old' ) ) ? '<div class="tk-co__old-group">' . ( $this->on( 'badge' ) ? '<span class="tk-co__badge">' . esc_html( str_replace( '{percent}', $this->n( $percent ), $this->t( 'badge' ) ) ) . '</span>' : '' ) . ( $this->on( 'old' ) ? '<del class="tk-co__old"><span class="tk-co__amount">' . esc_html( $this->fmt->format( $l['regular'] * $mul ) ) . '</span></del>' : '' ) . '</div>' : '' )
			. '<div class="tk-co__now">' . $this->money( (float) $l['price'] * $mul ) . '</div></div>'
			. '<div class="tk-co__qty" role="group" aria-label="' . esc_attr( sprintf( /* translators: %s product */ __( 'تعداد %s', 'tekto-core' ), $l['name'] ) ) . '">'
			. '<button type="button" class="tk-co__step tk-co__step--plus" aria-label="' . esc_attr__( 'افزایش تعداد', 'tekto-core' ) . '"' . ( $l['max'] && $l['qty'] >= $l['max'] ? ' disabled' : '' ) . '>' . $this->i( 'plus' ) . '</button>'
			. '<span class="tk-co__num">' . esc_html( $this->n( (int) $l['qty'] ) ) . '</span>'
			. '<button type="button" class="tk-co__step tk-co__step--minus' . ( $at_min ? ' is-trash' : '' ) . '" aria-label="' . esc_attr( $at_min ? __( 'حذف از سبد خرید', 'tekto-core' ) : __( 'کاهش تعداد', 'tekto-core' ) ) . '"><span class="tk-co__ico tk-co__ico--minus">' . $this->i( 'minus' ) . '</span><span class="tk-co__ico tk-co__ico--trash">' . $this->i( 'trash' ) . '</span></button>'
			. '</div>'
			. ( (int) $l['qty'] > 1 ? '<span class="tk-co__qty-static">' . esc_html( str_replace( '{n}', $this->n( (int) $l['qty'] ), $this->t( 'qty_static' ) ) ) . '</span>' : '' )
			. '</div></li>';
	}
}
