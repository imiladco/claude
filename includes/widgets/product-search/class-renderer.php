<?php
namespace Tekto_Core\Widgets\Product_Search;

use Tekto_Core\Integrations\List_Search;
use Tekto_Core\Integrations\List_Source;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   form.tk-ps[role=search][data-tk-ps][data-tk-sync]
 *     label.tk-ps__label (برای صفحه‌خوان) + input.tk-ps__input[name=keyword]
 *     span.tk-ps__slot > button.tk-ps__submit + button.tk-ps__clear + span.tk-ps__busy
 *       (حالت «تبدیل»: یک جا، با انیمیشن؛ «کنار هم»: پاک کردن جدا)
 *     input[type=hidden]… (بقیهٔ فیلترهای نشانی؛ بدون جاوااسکریپت هم «و» بمانند)
 *     span.tk-ps__status[role=status]
 */
final class Renderer {

	/**
	 * کجا جست‌وجو شود: همین فهرست (در دسته = همان دسته) یا کل فروشگاه.
	 *
	 * @return array{action:string,hidden:array,term:string,sync:bool}
	 */
	public static function context( Config $c ): array {
		$shop    = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : (string) home_url( '/' );
		$on_list = List_Source::ARCHIVE === $c->source
			? ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) )
			: true;
		$on_shop = function_exists( 'is_shop' ) && is_shop();

		if ( 'shop' === $c->scope ? ! $on_shop : ! $on_list ) {
			return [ 'action' => $shop, 'hidden' => [], 'term' => '', 'sync' => false ];
		}

		// نشانی صفحهٔ ۱ همین فهرست (بدون /page/N/)؛ پارامترها جدا، به‌صورت فیلد پنهان
		$base   = (string) get_pagenum_link( 1, false );
		$action = strtok( $base, '?' );
		$term   = '';
		$object = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( $object instanceof \WP_Term || ( is_object( $object ) && isset( $object->term_id, $object->name ) ) ) {
			$term = (string) $object->name;
		}

		return [ 'action' => $action, 'hidden' => self::kept( $_GET ), 'term' => $term, 'sync' => true ]; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
	}

	/** پارامترهای فعلی نشانی جز خودِ جست‌وجو و شمارهٔ صفحه */
	public static function kept( array $get ): array {
		$out = [];
		foreach ( $get as $key => $value ) {
			if ( ! is_string( $key ) || in_array( $key, [ List_Search::PARAM, 'paged', 'page', 'product-page', 's' ], true ) ) {
				continue;
			}
			if ( ! preg_match( '/^[A-Za-z0-9_\-]{1,64}$/', $key ) ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$out[ $key ] = sanitize_text_field( wp_unslash( (string) $value ) );
			}
		}

		return array_slice( $out, 0, 30, true );
	}

	public static function render( Config $c, array $ctx, string $value, string $uid, int $total = -1 ): string {
		$id          = 'tk-ps-' . $uid;
		$placeholder = '' !== $ctx['term'] ? sprintf( str_replace( '%s', '%1$s', $c->placeholder_term ), $ctx['term'] ) : $c->placeholder_shop;
		$data        = [
			'query'  => $c->key(),
			'target' => $c->target,
			'sync'   => $ctx['sync'],
			'live'   => $c->live,
			'min'    => $c->min_chars,
			'delay'  => $c->delay,
			'param'  => List_Search::PARAM,
		];

		$html  = '<form class="tk-ps tk-ps--' . esc_attr( $c->icons ) . ' tk-ps--anim-' . esc_attr( $c->anim ) . ( '' !== $value ? ' has-value' : '' ) . '" role="search" method="get" action="' . esc_url( $ctx['action'] ) . '" data-tk-ps="' . esc_attr( (string) wp_json_encode( $data ) ) . '"' . ( $ctx['sync'] ? ' data-tk-sync="' . esc_attr( $c->key() ) . '"' : '' ) . '>';
		$html .= '<label class="tk-ps__label" for="' . esc_attr( $id ) . '">' . esc_html( $c->label ) . '</label>';
		$html .= '<input class="tk-ps__input" id="' . esc_attr( $id ) . '" type="search" name="' . esc_attr( List_Search::PARAM ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '" autocomplete="off" enterkeyhint="search" maxlength="' . (int) List_Search::MAX . '" spellcheck="false">';
		$html .= self::icons( $c );
		foreach ( $ctx['hidden'] as $key => $v ) {
			$html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
		}
		$html .= '</form>';

		// بیرون از کادر (در جریان صفحه)؛ loop.js متن و کلاسش را از پاسخ تازه می‌گیرد
		$html .= '<div class="tk-ps__status tk-ps__status--' . esc_attr( $c->status ) . ( 0 === $total && '' !== $value ? ' is-empty' : '' ) . '" role="status" aria-live="polite">' . esc_html( self::status( $value, $total ) ) . '</div>';

		return $html;
	}

	/** «۱۲ نتیجه برای «مولتی‌متر»» — برای صفحه‌خوان (و بعداً ویجت تعداد) */
	public static function status( string $value, int $total ): string {
		if ( '' === $value || $total < 0 ) {
			return '';
		}
		if ( 0 === $total ) {
			/* translators: %s search term */
			return sprintf( __( 'نتیجه‌ای برای «%s» پیدا نشد', 'tekto-core' ), $value );
		}

		/* translators: 1: count, 2: search term */
		return sprintf( __( '%1$s نتیجه برای «%2$s»', 'tekto-core' ), Jalali::digits( (string) $total ), $value );
	}

	/**
	 * آیکون‌ها. پنهان شدن با visibility (نه hidden/display) تا انیمیشن
	 * داشته باشد؛ دکمهٔ پنهان نه فوکوس می‌گیرد نه صفحه‌خوان می‌خواندش.
	 */
	public static function icons( Config $c ): string {
		$search = Icons::inner( $c->search_icon_type, $c->search_icon, 'search' ) ?: Icons::design( 'search' );
		$clear  = Icons::inner( $c->clear_icon_type, $c->clear_icon, 'x' ) ?: Icons::design( 'x' );
		$busy   = 'custom' === $c->busy_icon_type ? Icons::inner( Icons::CUSTOM, $c->busy_icon, '' ) : '';

		$submit = '<button type="submit" class="tk-ps__btn tk-ps__submit" aria-label="' . esc_attr__( 'جستجو', 'tekto-core' ) . '">' . Icons::wrap( $search, 'tk-ps__icon tk-ps__icon--search' ) . '</button>';
		$reset  = '<button type="button" class="tk-ps__btn tk-ps__clear" aria-label="' . esc_attr__( 'پاک کردن جستجو', 'tekto-core' ) . '">' . Icons::wrap( $clear, 'tk-ps__icon tk-ps__icon--clear' ) . '</button>';
		$loader = '<span class="tk-ps__busy' . ( '' !== $busy ? ' is-custom' : '' ) . '" aria-hidden="true">' . ( '' !== $busy ? Icons::wrap( $busy, 'tk-ps__icon tk-ps__icon--busy' ) : '' ) . '</span>';

		if ( 'both' === $c->icons ) {
			return '<span class="tk-ps__clear-wrap">' . $reset . '</span><span class="tk-ps__slot">' . $submit . $loader . '</span>';
		}

		return '<span class="tk-ps__slot">' . $submit . $reset . $loader . '</span>';
	}
}
