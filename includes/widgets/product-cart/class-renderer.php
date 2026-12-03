<?php
namespace Tekto_Core\Widgets\Product_Cart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   div.tk-pc[data-tk-pc]                     (is-in-cart وقتی گونهٔ فعلی در سبد است)
 *     div.tk-pc__bar                          در موبایل: نوار چسبیده به پایین
 *       div.tk-pc__price > .tk-price          همان ویجت قیمت (زنده با گونه)
 *       div.tk-pc__action
 *         div.tk-pc__qty[role=group]          + | عدد | − / حذف
 *         form.tk-pc__form > button.tk-pc__add   «اضافه به سبد» (بی‌جاوااسکریپت هم کار می‌کند)
 *
 *   حالت تعداد (کلاس واکنش‌گرای tk-pc-qty-*):
 *     always — کادر تعداد همیشه بالای دکمه (طرح دسکتاپ): پیش از افزودن تعداد
 *              خرید را انتخاب می‌کند، پس از افزودن تعداد سبد را؛ دکمه: «مشاهده سبد»
 *     cart   — دیجی‌کالا (طرح موبایل): دکمه، و پس از افزودن کادر تعداد به‌جایش
 *     div.tk-pc__toast.is-type-{added|updated|removed|error}[role=status]
 */
final class Renderer {

	/**
	 * @param array $a [
	 *   'cfg'      => array  تنظیمات اسکریپت,
	 *   'price'    => string HTML قیمت ('' = بدون قیمت),
	 *   'action'   => string نشانی فرم (صفحهٔ محصول),
	 *   'id'       => int    شناسهٔ محصول (۰ = نمونه),
	 *   'text'     => string متن دکمه,
	 *   'disabled' => bool   ناموجود/غیرقابل خرید,
	 *   'off_text' => string متن دکمهٔ ناموجود,
	 *   'qty'      => int    تعداد در سبد (۰ = نیست),
	 *   'min'      => int,
	 *   'icons'    => [ 'add' => …, 'plus' => …, 'minus' => …, 'trash' => …, 'toast' => …, 'error' => … ],
	 *   'labels'   => [ 'plus', 'minus', 'trash', 'qty' ],
	 *   'toast'    => string HTML پیام (با لینک سبد),
	 *   'href'     => string برای محصول خارجی: لینک به‌جای فرم,
	 *   'classes'  => string[],
	 * ]
	 */
	public static function render( array $a ): string {
		$qty      = max( 0, (int) ( $a['qty'] ?? 0 ) );
		$min      = max( 1, (int) ( $a['min'] ?? 1 ) );
		$icons    = (array) ( $a['icons'] ?? [] );
		$labels   = (array) ( $a['labels'] ?? [] );
		$disabled = ! empty( $a['disabled'] );
		$classes  = array_merge( [ 'tk-pc' ], (array) ( $a['classes'] ?? [] ) );
		if ( $qty ) {
			$classes[] = 'is-in-cart';
		}
		if ( $disabled ) {
			$classes[] = 'is-unavailable';
		}
		if ( '' === (string) ( $a['price'] ?? '' ) ) {
			$classes[] = 'tk-pc--no-price';
		}

		$in_text = (string) ( $a['in_text'] ?? '' );
		$text    = esc_html( $disabled && '' !== (string) ( $a['off_text'] ?? '' ) ? $a['off_text'] : ( $qty && '' !== $in_text ? $in_text : (string) $a['text'] ) );
		$icon = (string) ( $icons['add'] ?? '' );
		$add  = '<span class="tk-pc__add-icon">' . $icon . '<span class="tk-pc__done">' . ( $icons['done'] ?? '' ) . '</span><span class="tk-pc__spinner" aria-hidden="true"></span></span><span class="tk-pc__add-text">' . $text . '</span>';

		if ( ! empty( $a['href'] ) ) {
			// محصول خارجی: فقط لینک
			$button = '<a class="tk-pc__add" href="' . esc_url( (string) $a['href'] ) . '" rel="nofollow noopener" target="_blank">' . $add . '</a>';
		} else {
			$button = '<form class="tk-pc__form" method="post" action="' . esc_url( (string) ( $a['action'] ?? '' ) ) . '" enctype="multipart/form-data">'
				. '<input type="hidden" name="add-to-cart" value="' . (int) ( $a['id'] ?? 0 ) . '">'
				. '<input type="hidden" name="quantity" value="' . $min . '">'
				. '<button type="submit" class="tk-pc__add"' . ( $disabled ? ' disabled aria-disabled="true"' : '' ) . ' data-text="' . esc_attr( (string) $a['text'] ) . '" data-text-in="' . esc_attr( $in_text ) . '">' . $add . '</button>'
				. '</form>';
		}

		$at_min = $qty && $qty <= $min; // پیش از افزودن: منفی غیرفعال (نه حذف)
		$qty_html = '<div class="tk-pc__qty" role="group" aria-label="' . esc_attr( (string) ( $labels['qty'] ?? '' ) ) . '">'
			. '<button type="button" class="tk-pc__step tk-pc__step--plus" aria-label="' . esc_attr( (string) ( $labels['plus'] ?? '' ) ) . '">' . ( $icons['plus'] ?? '' ) . '</button>'
			. '<span class="tk-pc__num"><input class="tk-pc__num-text" type="text" inputmode="numeric" autocomplete="off" enterkeyhint="done" aria-label="' . esc_attr( (string) ( $labels['qty'] ?? '' ) ) . '" value="' . esc_attr( self::digits( (string) max( $qty, $min ), ! empty( $a['cfg']['persian'] ) ) ) . '"' . ( isset( $a['input'] ) && ! $a['input'] ? ' readonly tabindex="-1"' : '' ) . '><span class="tk-pc__spinner" aria-hidden="true"></span></span>'
			. '<button type="button" class="tk-pc__step tk-pc__step--minus' . ( $at_min ? ' is-trash' : '' ) . '"' . ( $qty ? '' : ' disabled' ) . ' aria-label="' . esc_attr( (string) ( $at_min ? ( $labels['trash'] ?? '' ) : ( $labels['minus'] ?? '' ) ) ) . '" data-label-minus="' . esc_attr( (string) ( $labels['minus'] ?? '' ) ) . '" data-label-trash="' . esc_attr( (string) ( $labels['trash'] ?? '' ) ) . '">'
			. '<span class="tk-pc__ico tk-pc__ico--minus">' . ( $icons['minus'] ?? '' ) . '</span><span class="tk-pc__ico tk-pc__ico--trash">' . ( $icons['trash'] ?? '' ) . '</span>'
			. '</button>'
			. '</div>';

		$toast = self::toast_html( $a, $qty );

		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-tk-pc="' . esc_attr( (string) wp_json_encode( (array) ( $a['cfg'] ?? [] ) ) ) . '">'
			. '<div class="tk-pc__bar">'
			. '<div class="tk-pc__price">' . ( $a['price'] ?? '' ) . '</div>'
			. '<div class="tk-pc__action">' . $qty_html . $button . '<p class="tk-pc__note" aria-live="polite" hidden></p></div>'
			. '</div>'
			. $toast
			. '</div>';
	}

	/**
	 * پیام: یک جعبه برای همهٔ نوع‌ها (افزوده / به‌روز / حذف / خطا)؛ JS متن و
	 * کلاس is-type-* را عوض می‌کند. پیش‌نمایش ویرایشگر همان نوع را باز نشان می‌دهد.
	 */
	private static function toast_html( array $a, int $qty ): string {
		$icons   = (array) ( $a['icons'] ?? [] );
		$toasts  = (array) ( $a['toasts'] ?? [] ) + [ 'added' => (string) ( $a['toast'] ?? '' ), 'updated' => '', 'removed' => '' ];
		$preview = (string) ( $a['preview'] ?? '' );
		$type    = in_array( $preview, [ 'added', 'updated', 'removed', 'error' ], true ) ? $preview : 'added';
		$allowed = [ 'a' => [ 'href' => true, 'class' => true ] ];
		if ( 'error' === $type ) {
			$text = esc_html( (string) ( $a['preview_error'] ?? '' ) );
		} else {
			$text = str_replace( '{n}', self::digits( (string) max( 1, $qty ), ! empty( $a['cfg']['persian'] ) ), wp_kses( $toasts[ $type ], $allowed ) );
		}
		$ico = '';
		foreach ( [ 'added' => 'toast', 'updated' => 'toast_updated', 'removed' => 'toast_removed', 'error' => 'error' ] as $t => $key ) {
			$ico .= '<span class="tk-pc__toast-ico tk-pc__toast-ico--' . $t . ( '' === (string) ( $icons[ $key ] ?? '' ) ? ' is-empty' : '' ) . '">' . ( $icons[ $key ] ?? '' ) . '</span>';
		}
		$close = (string) ( $a['close'] ?? '' );

		return '<div class="tk-pc__toast is-type-' . $type . ( 'error' === $type ? ' is-error' : '' ) . ( '' !== $preview ? ' is-shown' : '' ) . '" role="status" aria-live="polite"' . ( '' !== $preview ? '' : ' hidden' ) . '>'
			. '<span class="tk-pc__toast-icon">' . $ico . '</span>'
			. '<span class="tk-pc__toast-text" data-added="' . esc_attr( $toasts['added'] ) . '" data-updated="' . esc_attr( $toasts['updated'] ) . '" data-removed="' . esc_attr( $toasts['removed'] ) . '">' . $text . '</span>'
			. ( '' !== $close ? '<button type="button" class="tk-pc__toast-close" aria-label="' . esc_attr( $close ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' : '' )
			. '<span class="tk-pc__toast-bar" aria-hidden="true"></span>'
			. '</div>';
	}

	/** «کالا به {cart} شما اضافه شد !» ← HTML با لینک سبد */
	public static function toast( string $text, string $link_text, string $url ): string {
		$link = '' !== $link_text ? ( '' !== $url ? '<a class="tk-pc__toast-link" href="' . esc_url( $url ) . '">' . esc_html( $link_text ) . '</a>' : esc_html( $link_text ) ) : '';
		$parts = explode( '{cart}', $text, 2 );

		return esc_html( $parts[0] ) . ( isset( $parts[1] ) ? $link . esc_html( $parts[1] ) : '' );
	}

	public static function digits( string $s, bool $persian ): string {
		return $persian ? strtr( $s, [ '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ] ) : $s;
	}
}
