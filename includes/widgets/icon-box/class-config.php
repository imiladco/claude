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

	public const AREA_BOX   = 'box';
	public const AREA_TITLE = 'title';

	private const TAGS = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ];

	/** @var string none | design | custom | image */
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
		$c->media = self::MEDIA_IMAGE === $media ? self::MEDIA_IMAGE : Icons::type( $media );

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

	private static function tag( $value, string $fallback ): string {
		return in_array( $value, self::TAGS, true ) ? $value : $fallback;
	}
}
