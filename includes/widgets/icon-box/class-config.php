<?php
namespace Tekto_Core\Widgets\Icon_Box;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر برای باکس آیکون.
 * همهٔ ظاهر (چیدمان فلکس، رنگ، اندازه) با selectors کنترل‌ها در CSS است؛
 * این‌جا فقط چیزهایی که HTML را عوض می‌کنند.
 */
final class Config {

	public const MEDIA_IMAGE = 'image';
	public const MEDIA_STAT  = 'stat';

	public const AREA_BOX   = 'box';
	public const AREA_TITLE = 'title';

	private const TAGS = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ];

	/** @var string none | design | custom | image | stat */
	public $media = Icons::DESIGN;

	/** @var string */
	public $design_icon = 'shield-check';

	/** @var array مقدار کنترل ICONS */
	public $icon = [];

	/** @var bool */
	public $original_colors = false;

	/** @var array{id:int,url:string} */
	public $image = [ 'id' => 0, 'url' => '' ];

	/** @var string */
	public $image_alt = '';

	/** @var string عدد آمار، همان‌طور که دیده می‌شود (با ارقام انتخاب‌شده) */
	public $stat_value = '';

	/** @var string */
	public $stat_prefix = '';

	/** @var string */
	public $stat_suffix = '';

	/** @var int مدت شمارش از صفر؛ ۰ یعنی بدون شمارش */
	public $stat_count = 0;

	/** @var string */
	public $title = '';

	/** @var string */
	public $title_tag = 'h3';

	/** @var string */
	public $description = '';

	/** @var string */
	public $description_tag = 'p';

	/** @var array{url:string,is_external:bool,nofollow:bool} */
	public $link = [ 'url' => '', 'is_external' => false, 'nofollow' => false ];

	/** @var string box | title */
	public $link_area = self::AREA_BOX;

	public static function from_settings( array $s ): self {
		$c = new self();

		$media    = (string) ( $s['media_type'] ?? '' );
		$c->media = in_array( $media, [ self::MEDIA_IMAGE, self::MEDIA_STAT ], true ) ? $media : Icons::type( $media );

		if ( self::MEDIA_STAT === $c->media ) {
			$digits         = (string) ( $s['stat_digits'] ?? 'fa' );
			$c->stat_value  = self::digits( trim( (string) ( $s['stat_value'] ?? '' ) ), $digits );
			$c->stat_prefix = self::digits( trim( (string) ( $s['stat_prefix'] ?? '' ) ), $digits );
			$c->stat_suffix = self::digits( trim( (string) ( $s['stat_suffix'] ?? '' ) ), $digits );
			if ( 'yes' === ( $s['stat_count'] ?? '' ) && preg_match( '/[0-9۰-۹٠-٩]/u', $c->stat_value ) ) {
				$c->stat_count = max( 300, min( 6000, (int) ( $s['stat_duration'] ?? 1600 ) ?: 1600 ) );
			}
			if ( '' === $c->stat_value ) {
				$c->media = Icons::NONE; // عدد خالی: مثل باکس بدون آیکون
			}
		}

		$design         = (string) ( $s['design_icon'] ?? '' );
		$c->design_icon = in_array( $design, Icons::names(), true ) ? $design : 'shield-check';

		$c->icon            = is_array( $s['icon'] ?? null ) ? $s['icon'] : [];
		$c->original_colors = 'yes' === ( $s['original_colors'] ?? '' );

		$image    = is_array( $s['image'] ?? null ) ? $s['image'] : [];
		$c->image = [
			'id'  => absint( $image['id'] ?? 0 ),
			'url' => trim( (string) ( $image['url'] ?? '' ) ),
		];
		$c->image_alt = trim( (string) ( $s['image_alt'] ?? '' ) );

		$c->title       = trim( (string) ( $s['title'] ?? '' ) );
		$c->title_tag   = self::tag( $s['title_tag'] ?? '', 'h3' );
		$c->description = trim( (string) ( $s['description'] ?? '' ) );
		$c->description_tag = in_array( $s['description_tag'] ?? '', [ 'p', 'div', 'span' ], true ) ? $s['description_tag'] : 'p';

		$link    = is_array( $s['link'] ?? null ) ? $s['link'] : [];
		$c->link = [
			'url'         => trim( (string) ( $link['url'] ?? '' ) ),
			'is_external' => ! empty( $link['is_external'] ),
			'nofollow'    => ! empty( $link['nofollow'] ),
		] + $link;

		$c->link_area = self::AREA_TITLE === ( $s['link_area'] ?? '' ) ? self::AREA_TITLE : self::AREA_BOX;

		return $c;
	}

	public function has_link(): bool {
		return '' !== $this->link['url'];
	}

	/** ارقام لاتین/عربی ↔ فارسی؛ «raw» دست نمی‌زند */
	public static function digits( string $text, string $mode ): string {
		$fa = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];
		$ar = [ '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ];
		$en = [ '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ];
		if ( 'fa' === $mode ) {
			return str_replace( array_merge( $en, $ar ), array_merge( $fa, $fa ), $text );
		}
		if ( 'en' === $mode ) {
			return str_replace( array_merge( $fa, $ar ), array_merge( $en, $en ), $text );
		}
		return $text;
	}

	private static function tag( $value, string $fallback ): string {
		return in_array( $value, self::TAGS, true ) ? $value : $fallback;
	}
}
