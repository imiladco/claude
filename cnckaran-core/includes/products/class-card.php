<?php
namespace Cnckaran_Core\Products;

use Cnckaran_Core\Support\Icons;
use Cnckaran_Core\Support\Number_Formatter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کارت محصولِ خودِ افزونه: تصویر، برچسب، دسته، نام، قیمت و دکمه.
 *
 * سه حالت خرید:
 *   buy  محصول قیمت‌دارِ موجود: افزودن به سبد (متغیر: رفتن به صفحهٔ محصول)
 *   ask  بدون قیمت: «قیمت روز» + دکمهٔ استعلام
 *   out  ناموجود: متن ناموجود، بدون دکمه
 *
 *   article.ck-card.is-buy|is-ask|is-out
 *     .ck-card__media  img|.ck-card__blank + .ck-card__badge
 *     .ck-card__cat · .ck-card__title > a (لینکِ کشیده روی کل کارت)
 *     .ck-card__foot   .ck-card__price|.ck-card__note + .ck-card__add|.ck-card__ask
 */
final class Card {

	/** جای تصویرِ محصولِ بی‌عکس: نقشهٔ فنی یک بوش */
	private const BLANK = '<svg viewBox="0 0 200 120" fill="none" stroke="currentColor" stroke-width="1" stroke-linejoin="round" focusable="false"><path d="M30 18h20v14h120v56H50v14H30zM30 45h140M30 75h140M50 32v13M50 75v13"/><path d="M14 60h172" stroke-dasharray="12 4 2 4" opacity=".5"/></svg>';

	/** @var array تنظیمات ویجت */
	private $s;

	/** @var Number_Formatter */
	private $numbers;

	/** @var array{add:string,options:string,done:string} */
	private $icons;

	public function __construct( array $settings ) {
		$this->s       = $settings;
		$this->numbers = Number_Formatter::from_woocommerce( '٬', $this->on( 'price_persian', 'yes' ) );

		$original    = $this->on( 'add_icon_original' );
		$custom      = is_array( $settings['add_icon'] ?? null ) ? $settings['add_icon'] : [];
		$type        = 'custom' === ( $settings['add_icon_type'] ?? '' ) && ! empty( $custom['value'] ) ? Icons::CUSTOM : Icons::DESIGN;
		$this->icons = [
			'add'     => Icons::wrap( Icons::inner( $type, $custom, 'plus' ), 'ck-card__add-icon', $original ),
			'options' => Icons::wrap( Icons::design( 'chevron-left' ), 'ck-card__add-icon' ),
			'done'    => Icons::wrap( Icons::design( 'check' ), 'ck-card__done-icon' ),
		];
	}

	public function render( \WC_Product $product ): string {
		$mode = self::mode( $product );
		$url  = (string) $product->get_permalink();
		$name = (string) $product->get_name();
		$tag  = in_array( $this->s['card_title_tag'] ?? '', [ 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ], true ) ? $this->s['card_title_tag'] : 'h3';

		$html = '<article class="ck-card is-' . $mode . '">'
			. '<div class="ck-card__media">' . $this->image( $product, $name ) . $this->badge( $product ) . '</div>';

		$category = $this->on( 'show_category', 'yes' ) ? self::category_name( (int) $product->get_id() ) : '';
		if ( '' !== $category ) {
			$html .= '<p class="ck-card__cat">' . esc_html( $category ) . '</p>';
		}

		$html .= '<' . $tag . ' class="ck-card__title"><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a></' . $tag . '>';

		$foot = ( $this->on( 'show_price', 'yes' ) ? $this->price( $product, $mode ) : '' )
			. ( $this->on( 'show_button', 'yes' ) ? $this->button( $product, $mode, $url, $name ) : '' );

		return $html . ( '' !== $foot ? '<div class="ck-card__foot">' . $foot . '</div>' : '' ) . '</article>';
	}

	/** buy | ask | out */
	public static function mode( \WC_Product $product ): string {
		if ( ! $product->is_in_stock() ) {
			return 'out';
		}

		// رشتهٔ خالی یا صفر = قیمت اعلام نشده؛ خریدِ رایگان در این فروشگاه معنا ندارد
		return (float) self::raw_price( $product ) > 0 ? 'buy' : 'ask';
	}

	private static function raw_price( \WC_Product $product ) {
		return $product->is_type( 'variable' ) && method_exists( $product, 'get_variation_price' ) ? $product->get_variation_price( 'min' ) : $product->get_price();
	}

	private function image( \WC_Product $product, string $name ): string {
		$size = sanitize_key( (string) ( $this->s['image_size'] ?? '' ) ) ?: 'woocommerce_thumbnail';
		$id   = (int) $product->get_image_id();
		$id   = $id ? $id : absint( $this->s['image_blank']['id'] ?? 0 );
		$img  = $id ? wp_get_attachment_image( $id, $size, false, [ 'class' => 'ck-card__img', 'alt' => $name, 'loading' => 'lazy', 'draggable' => 'false' ] ) : '';

		return '' !== $img ? $img : '<span class="ck-card__blank" aria-hidden="true">' . self::BLANK . '</span>';
	}

	private function badge( \WC_Product $product ): string {
		$text = '';
		switch ( $this->s['badge_type'] ?? '' ) {
			case 'term':
				$taxonomy = sanitize_key( (string) ( $this->s['badge_taxonomy'] ?? '' ) );
				$terms    = '' !== $taxonomy && taxonomy_exists( $taxonomy ) ? get_the_terms( $product->get_id(), $taxonomy ) : [];
				if ( is_array( $terms ) && $terms ) {
					$text = trim( $this->text( 'badge_prefix' ) . ' ' . html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) );
				}
				break;
			case 'sale':
				$text = $product->is_on_sale() ? $this->text( 'badge_text', __( 'فروش ویژه', 'cnckaran-core' ) ) : '';
				break;
			case 'text':
				$text = $this->text( 'badge_text' );
				break;
		}

		return '' !== $text ? '<span class="ck-card__badge">' . esc_html( $text ) . '</span>' : '';
	}

	private function price( \WC_Product $product, string $mode ): string {
		if ( 'buy' !== $mode ) {
			$note = 'ask' === $mode ? $this->text( 'ask_note', __( 'قیمت روز', 'cnckaran-core' ) ) : $this->text( 'out_note', __( 'ناموجود', 'cnckaran-core' ) );

			return '<span class="ck-card__note">' . esc_html( $note ) . '</span>';
		}

		$variable = $product->is_type( 'variable' );
		$now      = $variable ? $product->get_variation_price( 'min', true ) : wc_get_price_to_display( $product );
		$range    = $variable && (float) $product->get_variation_price( 'max', true ) > (float) $now;
		$currency = $this->text( 'currency_text' );
		$currency = '' !== $currency ? $currency : html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );

		$html = '<span class="ck-card__price">';
		if ( ! $variable && $this->on( 'show_old_price', 'yes' ) && $product->is_on_sale() ) {
			$old   = wc_get_price_to_display( $product, [ 'price' => $product->get_regular_price() ] );
			$html .= '<del class="ck-card__old">' . esc_html( $this->numbers->format( $old ) ) . '</del> ';
		}
		$html .= '<span class="ck-card__now">'
			. ( $range ? '<small class="ck-card__from">' . esc_html( $this->text( 'from_text', __( 'از', 'cnckaran-core' ) ) ) . '</small> ' : '' )
			. '<bdi class="ck-card__amount">' . esc_html( $this->numbers->format( $now ) ) . '</bdi> '
			. '<small class="ck-card__currency">' . esc_html( $currency ) . '</small></span>';

		return $html . '</span>';
	}

	private function button( \WC_Product $product, string $mode, string $url, string $name ): string {
		if ( 'out' === $mode ) {
			return '';
		}

		if ( 'ask' === $mode ) {
			$link  = is_array( $this->s['ask_link'] ?? null ) ? $this->s['ask_link'] : [];
			$href  = self::fill( trim( (string) ( $link['url'] ?? '' ) ), $product, $url, $name );
			$blank = 'on' === ( $link['is_external'] ?? '' );
			$rel   = trim( ( $blank ? 'noopener ' : '' ) . ( 'on' === ( $link['nofollow'] ?? '' ) ? 'nofollow' : '' ) );
			$text  = $this->text( 'ask_text', __( 'استعلام', 'cnckaran-core' ) );

			return '<a class="ck-card__ask" href="' . esc_url( '' !== $href ? $href : $url ) . '"' . ( $blank ? ' target="_blank"' : '' ) . ( '' !== $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' )
				/* translators: 1: button text, 2: product name */
				. ' aria-label="' . esc_attr( sprintf( __( '%1$s: %2$s', 'cnckaran-core' ), $text, $name ) ) . '">' . esc_html( $text ) . '</a>';
		}

		// فقط محصول ساده یک‌کلیکی اضافه می‌شود؛ بقیه در صفحهٔ محصول انتخاب می‌خواهند
		if ( ! $product->is_type( 'simple' ) || ! $product->is_purchasable() ) {
			/* translators: %s: product name */
			return '<a class="ck-card__add is-options" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( 'انتخاب گزینه‌های %s', 'cnckaran-core' ), $name ) ) . '">' . $this->icons['options'] . '</a>';
		}

		$ajax = 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) ? ' add_to_cart_button ajax_add_to_cart' : '';

		return '<a class="ck-card__add product_type_simple' . $ajax . '" href="' . esc_url( $product->add_to_cart_url() ) . '" role="button" rel="nofollow"'
			. ' data-quantity="1" data-product_id="' . esc_attr( (string) $product->get_id() ) . '" data-product_sku="' . esc_attr( (string) $product->get_sku() ) . '"'
			/* translators: %s: product name */
			. ' aria-label="' . esc_attr( sprintf( __( 'افزودن %s به سبد خرید', 'cnckaran-core' ), $name ) ) . '">' . $this->icons['add'] . $this->icons['done'] . '</a>';
	}

	/** جای‌نگهدارهای لینک استعلام؛ مقدارها برای نشستن در متن پیام کدگذاری می‌شوند */
	private static function fill( string $href, \WC_Product $product, string $url, string $name ): string {
		return strtr( $href, [
			'{name}' => rawurlencode( $name ),
			'{sku}'  => rawurlencode( (string) $product->get_sku() ),
			'{url}'  => rawurlencode( $url ),
			'{id}'   => (string) $product->get_id(),
		] );
	}

	/** نام دقیق‌ترین دستهٔ محصول */
	private static function category_name( int $product_id ): string {
		$ids  = Query_Options::context_terms( $product_id );
		$term = $ids ? get_term( $ids[0], 'product_cat' ) : null;

		return $term instanceof \WP_Term ? html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) : '';
	}

	private function on( string $key, string $default = '' ): bool {
		return 'yes' === ( $this->s[ $key ] ?? $default );
	}

	private function text( string $key, string $default = '' ): string {
		$value = $this->s[ $key ] ?? '';
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';

		return '' !== $value ? $value : $default;
	}
}
