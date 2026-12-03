<?php
namespace Tekto_Core\Widgets\Social;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر شبکه‌های اجتماعی.
 */
final class Config {

	public const MODE_PROFILES = 'profiles';
	public const MODE_SHARE    = 'share';

	public const LABEL_NONE    = 'none';
	public const LABEL_TEXT    = 'text';
	public const LABEL_TOOLTIP = 'tooltip';

	/** @var string */
	public $mode = self::MODE_PROFILES;

	/**
	 * @var array<int,array{id:string,network:string,value:string,message:string,label:string,icon:array,url:string}>
	 */
	public $items = [];

	/** @var string page | item (آیتم لیستینگ جت‌انجین) */
	public $share_source = 'page';

	/** @var string */
	public $share_title = '';

	/** @var bool */
	public $new_tab = true;

	/** @var bool */
	public $nofollow = false;

	/** @var string */
	public $label_mode = self::LABEL_NONE;

	/** @var bool */
	public $show_sep = true;

	/** @var bool */
	public $original_colors = false;

	/** @var string */
	public $aria_label = '';

	/** @var string */
	public $copied_text = '';

	/** @var string اعلان صفحه‌خوان پس از ذخیره / برداشتن */
	public $saved_text = '';

	/** @var string */
	public $unsaved_text = '';

	public function has_save(): bool {
		foreach ( $this->items as $item ) {
			if ( Networks::SAVE === $item['network'] ) {
				return true;
			}
		}

		return false;
	}

	public static function from_settings( array $s ): self {
		$c = new self();

		$c->mode = self::MODE_SHARE === ( $s['mode'] ?? '' ) ? self::MODE_SHARE : self::MODE_PROFILES;

		$rows = self::MODE_SHARE === $c->mode ? ( $s['share_items'] ?? [] ) : ( $s['items'] ?? [] );
		foreach ( (array) $rows as $i => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$network = (string) ( $row['network'] ?? '' );
			if ( ! Networks::exists( $network ) ) {
				continue;
			}
			$link = is_array( $row['link'] ?? null ) ? $row['link'] : [];

			$c->items[] = [
				'id'      => sanitize_html_class( (string) ( $row['_id'] ?? 'i' . $i ) ),
				'network' => $network,
				'value'   => trim( (string) ( $row['value'] ?? '' ) ),
				'message' => trim( (string) ( $row['message'] ?? '' ) ),
				'label'   => trim( (string) ( $row['label'] ?? '' ) ),
				'icon'    => is_array( $row['icon'] ?? null ) ? $row['icon'] : [],
				'url'     => trim( (string) ( $link['url'] ?? '' ) ),
				'label_saved' => trim( (string) ( $row['label_saved'] ?? '' ) ),
				'icon_saved'  => is_array( $row['icon_saved'] ?? null ) ? $row['icon_saved'] : [],
			];
		}

		$c->share_source = 'item' === ( $s['share_source'] ?? '' ) ? 'item' : 'page';
		$c->share_title  = trim( (string) ( $s['share_title'] ?? '' ) );
		$c->new_tab      = 'yes' === ( $s['new_tab'] ?? 'yes' );
		$c->nofollow     = 'yes' === ( $s['nofollow'] ?? '' );
		$c->label_mode   = in_array( $s['label_mode'] ?? '', [ self::LABEL_TEXT, self::LABEL_TOOLTIP ], true ) ? $s['label_mode'] : self::LABEL_NONE;
		$c->show_sep     = 'yes' === ( $s['show_sep'] ?? 'yes' );
		$c->original_colors = 'yes' === ( $s['original_colors'] ?? '' );
		$c->aria_label   = trim( (string) ( $s['aria_label'] ?? '' ) );
		$c->copied_text  = trim( (string) ( $s['copied_text'] ?? '' ) );
		if ( '' === $c->aria_label ) {
			$c->aria_label = self::MODE_SHARE === $c->mode ? __( 'اشتراک‌گذاری', 'tekto-core' ) : __( 'شبکه‌های اجتماعی', 'tekto-core' );
		}
		if ( '' === $c->copied_text ) {
			$c->copied_text = __( 'لینک کپی شد', 'tekto-core' );
		}
		$c->saved_text   = trim( (string) ( $s['saved_text'] ?? '' ) );
		$c->unsaved_text = trim( (string) ( $s['unsaved_text'] ?? '' ) );
		if ( '' === $c->saved_text ) {
			$c->saved_text = __( 'به علاقه‌مندی‌ها اضافه شد', 'tekto-core' );
		}
		if ( '' === $c->unsaved_text ) {
			$c->unsaved_text = __( 'از علاقه‌مندی‌ها برداشته شد', 'tekto-core' );
		}

		return $c;
	}
}
