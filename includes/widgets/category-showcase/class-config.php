<?php
namespace Tekto_Core\Widgets\Category_Showcase;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر و تایپ‌شدهٔ ویجت «نمایش دسته‌بندی‌ها».
 *
 * چیدمان، شکل و رنگ‌ها فقط CSS‌اند (کنترل‌های واکنش‌گرا با selectors)؛
 * اینجا فقط چیزی می‌آید که روی دادهٔ آیتم‌ها یا رفتار اسکریپت اثر دارد.
 */
final class Config {

	public const SOURCE_TERMS  = 'terms';
	public const SOURCE_CUSTOM = 'custom';
	public const SOURCE_JET    = 'jet';

	public const PICK_ALL      = 'all';
	public const PICK_TOP      = 'top';
	public const PICK_CHILDREN = 'children';
	public const PICK_CURRENT  = 'current';
	public const PICK_MANUAL   = 'manual';

	public const ORDERBY = [ 'menu_order', 'name', 'count', 'id', 'rand' ];

	public const LEAF_SIBLINGS = 'siblings';
	public const LEAF_TOP      = 'top';
	public const LEAF_NONE     = 'none';

	public const ACTIVE_CURRENT = 'current';
	public const ACTIVE_FIRST   = 'first';
	public const ACTIVE_NONE    = 'none';

	public const HOVER    = [ 'zoom', 'lift', 'lift-zoom', 'none' ];
	public const ENTRANCE = [ 'fade-up', 'fade', 'zoom', 'none' ];

	/** @var string */
	public $source = self::SOURCE_TERMS;

	/** @var string */
	public $pick = self::PICK_TOP;

	/** @var int */
	public $parent = 0;

	/** @var string */
	public $leaf = self::LEAF_SIBLINGS;

	/**
	 * ردیف‌های ترتیب/انتخاب دسته‌ها.
	 *
	 * @var array<int,array{term:int,title:string,image:int,link:array,badge:string,hide:bool}>
	 */
	public $rows = [];

	/** @var string */
	public $orderby = 'menu_order';

	/** @var string ASC|DESC */
	public $order = 'ASC';

	/** @var int[] */
	public $exclude = [];

	/** @var bool */
	public $hide_empty = true;

	/** @var bool دستهٔ پیش‌فرض ووکامرس («دسته‌بندی نشده») */
	public $hide_default = true;

	/** @var int صفر = همه */
	public $limit = 0;

	/** @var string کلید متای تصویر ترم (مثلاً فیلد رسانهٔ جت‌انجین)؛ خالی = تصویر بندانگشتی ووکامرس */
	public $image_meta = '';

	/** @var array<int,array{title:string,image:int,link:array,badge:string,active:bool}> */
	public $custom = [];

	/** @var int */
	public $jet_query = 0;

	/** @var string */
	public $jet_title = '';

	/** @var string */
	public $jet_image = '';

	/** @var string */
	public $jet_link = '';

	/** @var string */
	public $image_size = 'medium';

	/** @var int شناسهٔ قالب Listing جت‌انجین؛ صفر = طرح خود ویجت */
	public $listing_id = 0;

	/** @var bool */
	public $link = true;

	/** @var bool */
	public $new_tab = false;

	/** @var string */
	public $active = self::ACTIVE_CURRENT;

	/** @var bool */
	public $show_name = true;

	/** @var bool */
	public $show_count = false;

	/** @var string */
	public $count_format = '';

	/** @var bool */
	public $placeholder = true;

	/** @var string */
	public $hover = 'zoom';

	/** @var string */
	public $entrance = 'fade-up';

	/** در ویرایشگر المنتور: ورود از اول آماده نمی‌شود (محتوا همیشه دیده شود) */
	public $editing = false;

	/** @var bool */
	public $arrows = true;

	/** @var bool */
	public $fade = true;

	/** @var bool */
	public $drag = true;

	/** @var bool */
	public $snap = false;

	/** @var bool */
	public $to_active = true;

	/** @var string */
	public $prev_icon_type = Icons::DESIGN;

	/** @var array */
	public $prev_icon = [];

	/** @var string */
	public $next_icon_type = Icons::DESIGN;

	/** @var array */
	public $next_icon = [];

	/** @var string */
	public $label = '';

	public static function from_settings( array $s ): self {
		$c = new self();

		$c->source = self::one( $s['source'] ?? '', [ self::SOURCE_TERMS, self::SOURCE_CUSTOM, self::SOURCE_JET ], self::SOURCE_TERMS );
		$c->pick   = self::one( $s['pick'] ?? '', [ self::PICK_ALL, self::PICK_TOP, self::PICK_CHILDREN, self::PICK_CURRENT, self::PICK_MANUAL ], self::PICK_TOP );
		$c->parent = absint( $s['parent'] ?? 0 );
		$c->leaf   = self::one( $s['current_leaf'] ?? '', [ self::LEAF_SIBLINGS, self::LEAF_TOP, self::LEAF_NONE ], self::LEAF_SIBLINGS );

		foreach ( (array) ( $s['terms'] ?? [] ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$term = absint( $row['term'] ?? 0 );
			if ( ! $term ) {
				continue;
			}
			$c->rows[] = [
				'term'  => $term,
				'title' => self::text( $row['title'] ?? '' ),
				'image' => self::media( $row['image'] ?? null ),
				'link'  => self::link( $row['link'] ?? null ),
				'badge' => self::text( $row['badge'] ?? '' ),
				'hide'  => self::on( $row['hide'] ?? '' ),
			];
		}

		$c->orderby      = self::one( $s['orderby'] ?? '', self::ORDERBY, 'menu_order' );
		$c->order        = 'DESC' === ( $s['order'] ?? '' ) ? 'DESC' : 'ASC';
		$c->exclude      = self::ids( $s['exclude'] ?? [] );
		$c->hide_empty   = self::on( $s['hide_empty'] ?? 'yes' );
		$c->hide_default = self::on( $s['hide_default'] ?? 'yes' );
		$c->limit        = max( 0, min( 100, (int) ( $s['limit'] ?? 0 ) ) );
		$c->image_meta   = self::key( $s['image_meta'] ?? '' );

		foreach ( (array) ( $s['items'] ?? [] ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$title = self::text( $row['title'] ?? '' );
			$image = self::media( $row['image'] ?? null );
			if ( '' === $title && ! $image ) {
				continue;
			}
			$c->custom[] = [
				'title'  => $title,
				'image'  => $image,
				'link'   => self::link( $row['link'] ?? null ),
				'badge'  => self::text( $row['badge'] ?? '' ),
				'active' => self::on( $row['active'] ?? '' ),
			];
		}

		$c->jet_query = absint( $s['jet_query'] ?? 0 );
		$c->jet_title = self::key( $s['jet_title'] ?? '' );
		$c->jet_image = self::key( $s['jet_image'] ?? '' );
		$c->jet_link  = self::key( $s['jet_link'] ?? '' );

		$c->image_size = sanitize_key( (string) ( $s['image_size'] ?? 'medium' ) ) ?: 'medium';
		$c->listing_id = 'listing' === ( $s['template'] ?? '' ) && self::SOURCE_CUSTOM !== $c->source ? absint( $s['listing_id'] ?? 0 ) : 0;
		$c->link       = 'none' !== ( $s['link_mode'] ?? '' );
		$c->new_tab    = self::on( $s['new_tab'] ?? '' );
		$c->active     = self::one( $s['active'] ?? '', [ self::ACTIVE_CURRENT, self::ACTIVE_FIRST, self::ACTIVE_NONE ], self::ACTIVE_CURRENT );

		$c->show_name    = self::on( $s['show_name'] ?? 'yes' );
		$c->show_count   = self::on( $s['show_count'] ?? '' );
		$c->count_format = self::text( $s['count_format'] ?? '' );
		$c->placeholder  = self::on( $s['placeholder'] ?? 'yes' );

		$c->hover    = self::one( $s['hover_fx'] ?? '', self::HOVER, 'zoom' );
		$c->entrance = self::one( $s['entrance'] ?? '', self::ENTRANCE, 'fade-up' );

		$c->arrows    = self::on( $s['arrows'] ?? 'yes' );
		$c->fade      = self::on( $s['fade_edges'] ?? 'yes' );
		$c->drag      = self::on( $s['drag'] ?? 'yes' );
		$c->snap      = self::on( $s['snap'] ?? '' );
		$c->to_active = self::on( $s['scroll_active'] ?? 'yes' );

		$c->prev_icon_type = Icons::type( $s['prev_icon_type'] ?? '' );
		$c->prev_icon      = is_array( $s['prev_icon'] ?? null ) ? $s['prev_icon'] : [];
		$c->next_icon_type = Icons::type( $s['next_icon_type'] ?? '' );
		$c->next_icon      = is_array( $s['next_icon'] ?? null ) ? $s['next_icon'] : [];

		$c->label = self::text( $s['aria_label'] ?? '' );

		return $c;
	}

	/** پیکربندی اسکریپت */
	public function script(): array {
		return [
			'drag'     => $this->drag,
			'toActive' => $this->to_active,
			'entrance' => 'none' !== $this->entrance,
		];
	}

	private static function one( $value, array $allowed, string $default ): string {
		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $default;
	}

	private static function on( $value ): bool {
		return 'yes' === $value;
	}

	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/** کلید متا یا نام فیلد (حروف، عدد، خط تیره و زیرخط) */
	private static function key( $value ): string {
		return is_scalar( $value ) ? (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value ) : '';
	}

	/** @return int[] */
	private static function ids( $value ): array {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
	}

	/** مقدار کنترل MEDIA → شناسهٔ پیوست */
	private static function media( $value ): int {
		return is_array( $value ) ? absint( $value['id'] ?? 0 ) : 0;
	}

	/** مقدار کنترل URL؛ آرایهٔ خالی یعنی بدون لینک دلخواه */
	private static function link( $value ): array {
		return is_array( $value ) && '' !== trim( (string) ( $value['url'] ?? '' ) ) ? $value : [];
	}
}
