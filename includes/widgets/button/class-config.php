<?php
namespace Tekto_Core\Widgets\Button;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شده برای دکمه.
 */
final class Config {

	public const ACTION_LINK = 'link';
	public const ACTION_CART = 'add_to_cart';

	public const ICON_NONE   = 'none';
	public const ICON_DESIGN = 'design';
	public const ICON_CUSTOM = 'custom';

	public const OOS_LINK     = 'link';
	public const OOS_DISABLED = 'disabled';
	public const OOS_HIDE     = 'hide';

	/** @var string */
	public $text = '';

	/** @var string */
	public $action = self::ACTION_LINK;

	/** @var array{url:string,is_external:bool,nofollow:bool} */
	public $link = [ 'url' => '', 'is_external' => false, 'nofollow' => false ];

	/** @var int */
	public $product_id = 0;

	/** @var int */
	public $quantity = 1;

	/** @var bool متن را از ووکامرس بگیرد («افزودن به سبد»، «انتخاب گزینه‌ها»…) */
	public $woo_text = false;

	/** @var string */
	public $oos_mode = self::OOS_LINK;

	/** @var string */
	public $oos_text = '';

	/** @var string */
	public $icon_type = self::ICON_DESIGN;

	/** @var array مقدار کنترل ICONS المنتور */
	public $icon = [];

	/** @var bool رنگ‌های خودِ SVG حفظ شود (آیکون چندرنگ) */
	public $icon_original_colors = false;

	/** @var bool آیکون بعد از متن (در RTL یعنی سمت چپ) */
	public $icon_after = true;

	/** @var string */
	public $css_id = '';

	/** @var string */
	public $aria_label = '';

	/** @var string */
	public $hover_animation = '';

	public static function from_settings( array $s ): self {
		$c = new self();

		$c->text   = self::text( $s['text'] ?? '' );
		$c->action = self::choice( $s['action'] ?? '', [ self::ACTION_LINK, self::ACTION_CART ], self::ACTION_LINK );

		$link    = is_array( $s['link'] ?? null ) ? $s['link'] : [];
		$c->link = [
			'url'         => self::text( $link['url'] ?? '' ),
			'is_external' => ! empty( $link['is_external'] ),
			'nofollow'    => ! empty( $link['nofollow'] ),
		] + $link;

		$c->product_id = 'manual' === ( $s['product_source'] ?? 'auto' ) ? absint( $s['product_id'] ?? 0 ) : 0;
		$c->quantity   = max( 1, (int) ( $s['quantity'] ?? 1 ) );
		$c->woo_text   = 'woocommerce' === ( $s['text_source'] ?? 'custom' );
		$c->oos_mode   = self::choice( $s['oos_mode'] ?? '', [ self::OOS_LINK, self::OOS_DISABLED, self::OOS_HIDE ], self::OOS_LINK );
		$c->oos_text   = self::text( $s['oos_text'] ?? '' );

		$c->icon_type  = self::choice( $s['icon_type'] ?? '', [ self::ICON_NONE, self::ICON_DESIGN, self::ICON_CUSTOM ], self::ICON_DESIGN );
		$c->icon       = is_array( $s['icon'] ?? null ) ? $s['icon'] : [];
		$c->icon_after = 'before' !== ( $s['icon_position'] ?? 'after' );

		$c->icon_original_colors = 'yes' === ( $s['icon_original_colors'] ?? '' );

		if ( self::ICON_CUSTOM === $c->icon_type && empty( $c->icon['value'] ) ) {
			$c->icon_type = self::ICON_NONE;
		}

		$c->css_id          = sanitize_html_class( (string) ( $s['button_css_id'] ?? '' ) );
		$c->aria_label      = self::text( $s['aria_label'] ?? '' );
		$c->hover_animation = sanitize_html_class( (string) ( $s['hover_animation'] ?? '' ) );

		return $c;
	}

	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	private static function choice( $value, array $allowed, string $fallback ): string {
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}
