<?php
namespace Tekto_Core\Widgets\Breadcrumb;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر بردکرامپ.
 */
final class Config {

	public const SOURCE_AUTO   = 'auto';
	public const SOURCE_MANUAL = 'manual';

	public const POS_AFTER_HOME     = 'after_home';
	public const POS_BEFORE_CURRENT = 'before_current';

	public const TAX_NONE = 'none';
	public const TAX_AUTO = 'auto';

	public const TERM_PRIMARY = 'primary';
	public const TERM_DEEPEST = 'deepest';
	public const TERM_FIRST   = 'first';

	public const MODES = [ 'wrap', 'scroll', 'line', 'parent' ];

	public const MODE_DEFAULTS = [ 'desktop' => 'wrap', 'mobile' => 'scroll' ];

	public const SEP_LINE = 'line';
	public const SEP_ICON = 'icon';
	public const SEP_TEXT = 'text';

	/** @var string */
	public $source = self::SOURCE_AUTO;

	/** @var string auto | product | product_cat | post | search | 404 */
	public $preview = 'auto';

	/* خانه */
	public $show_home = true;
	public $home_text = '';
	public $home_url  = '';
	public $home_icon_type = Icons::DESIGN;
	public $home_icon = [];

	/* قوانین */
	public $shop_step        = true;
	public $shop_text        = '';
	public $product_taxonomy = 'product_cat';
	public $post_taxonomy    = 'category';
	public $term_choice      = self::TERM_PRIMARY;
	public $term_ancestors   = true;
	public $blog_step        = true;
	public $blog_text        = '';
	public $blog_url         = '';
	public $page_ancestors   = true;
	public $cpt_archive      = true;
	public $cpt_taxonomy     = self::TAX_AUTO;
	public $show_paged       = true;

	/** @var array<int,array{text:string,url:string,position:string,context:string}> */
	public $extra_items = [];

	/** @var array<int,array{text:string,url:string}> */
	public $manual_items = [];

	/* صفحهٔ فعلی */
	public $show_current = true;
	public $link_current = false;
	public $current_text = '';

	/** @var array{search:string,404:string,author:string,paged:string} */
	public $labels = [];

	/* نمایش */
	/** @var array<string,string> دستگاه => حالت */
	public $modes = [];
	/** @var array<string,int> دستگاه => حداکثر آیتم (۰ = همه) */
	public $max_items = [];
	public $hide_on_front = false;

	/* جداکننده */
	public $sep_type = self::SEP_LINE;
	public $sep_icon_type = Icons::DESIGN;
	public $sep_icon = [];
	public $sep_text = '/';

	/** @var string auto | jsonld | microdata | none */
	public $schema = 'auto';

	public $aria_label = '';

	public static function from_settings( array $s, ?array $devices = null ): self {
		$c       = new self();
		$devices = $devices ?? Responsive::devices();
		$on      = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text    = static function ( string $key, string $default = '' ) use ( $s ): string {
			$value = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $value ? $value : $default;
		};

		$c->source  = self::SOURCE_MANUAL === ( $s['source'] ?? '' ) ? self::SOURCE_MANUAL : self::SOURCE_AUTO;
		$c->preview = in_array( $s['preview'] ?? '', [ 'product', 'product_cat', 'post', 'search', '404' ], true ) ? $s['preview'] : 'auto';

		$c->show_home = $on( 'show_home', true );
		$c->home_text = $text( 'home_text', function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : '' );
		if ( '' === $c->home_text ) {
			$c->home_text = __( 'خانه', 'tekto-core' );
		}
		$home         = is_array( $s['home_link'] ?? null ) ? trim( (string) ( $s['home_link']['url'] ?? '' ) ) : '';
		$c->home_url  = '' !== $home ? $home : ( function_exists( 'home_url' ) ? (string) home_url( '/' ) : '/' );
		$c->home_icon_type = Icons::type( $s['home_icon_type'] ?? Icons::NONE );
		$c->home_icon      = is_array( $s['home_icon'] ?? null ) ? $s['home_icon'] : [];

		$c->shop_step        = $on( 'shop_step', true );
		$c->shop_text        = $text( 'shop_text' );
		$c->product_taxonomy = self::slug( $s['product_taxonomy'] ?? '', 'product_cat' );
		$c->post_taxonomy    = self::slug( $s['post_taxonomy'] ?? '', 'category' );
		$c->term_choice      = in_array( $s['term_choice'] ?? '', [ self::TERM_PRIMARY, self::TERM_DEEPEST, self::TERM_FIRST ], true ) ? $s['term_choice'] : self::TERM_PRIMARY;
		$c->term_ancestors   = $on( 'term_ancestors', true );
		$c->blog_step        = $on( 'blog_step', true );
		$c->blog_text        = $text( 'blog_text' );
		$c->blog_url         = self::url( $s['blog_link'] ?? null );
		$c->page_ancestors   = $on( 'page_ancestors', true );
		$c->cpt_archive      = $on( 'cpt_archive', true );
		$c->cpt_taxonomy     = self::TAX_NONE === ( $s['cpt_taxonomy'] ?? '' ) ? self::TAX_NONE : self::TAX_AUTO;
		$c->show_paged       = $on( 'show_paged', true );

		foreach ( (array) ( $s['extra_items'] ?? [] ) as $row ) {
			if ( ! is_array( $row ) || '' === trim( (string) ( $row['text'] ?? '' ) ) ) {
				continue;
			}
			$c->extra_items[] = [
				'text'     => trim( (string) $row['text'] ),
				'url'      => self::url( $row['link'] ?? null ),
				'position' => self::POS_BEFORE_CURRENT === ( $row['position'] ?? '' ) ? self::POS_BEFORE_CURRENT : self::POS_AFTER_HOME,
				'context'  => in_array( $row['context'] ?? '', [ 'products', 'posts', 'pages', 'archives' ], true ) ? $row['context'] : 'all',
			];
		}

		foreach ( (array) ( $s['manual_items'] ?? [] ) as $row ) {
			if ( is_array( $row ) && '' !== trim( (string) ( $row['text'] ?? '' ) ) ) {
				$c->manual_items[] = [ 'text' => trim( (string) $row['text'] ), 'url' => self::url( $row['link'] ?? null ) ];
			}
		}

		$c->show_current = $on( 'show_current', true );
		$c->link_current = $on( 'link_current', false );
		$c->current_text = $text( 'current_text' );

		$c->labels = [
			'search' => self::format( $text( 'label_search', __( 'نتایج جست‌وجو برای «%s»', 'tekto-core' ) ) ),
			'404'    => $text( 'label_404', __( 'صفحه پیدا نشد', 'tekto-core' ) ),
			'author' => self::format( $text( 'label_author', __( 'نوشته‌های %s', 'tekto-core' ) ) ),
			'paged'  => self::format( $text( 'label_paged', __( 'صفحهٔ %s', 'tekto-core' ) ) ),
		];

		$c->modes = Responsive::resolve( $s, 'display_mode', $devices, self::MODE_DEFAULTS, static function ( $v ) {
			return in_array( $v, self::MODES, true ) ? $v : 'wrap';
		} );
		$c->max_items = Responsive::resolve( $s, 'max_items', $devices, 0, static function ( $v ) {
			$n = (int) $v;
			return $n >= 2 ? min( $n, 20 ) : 0;
		} );
		$c->hide_on_front = $on( 'hide_on_front', false );

		$c->sep_type      = in_array( $s['sep_type'] ?? '', [ self::SEP_ICON, self::SEP_TEXT ], true ) ? $s['sep_type'] : self::SEP_LINE;
		$c->sep_icon_type = Icons::type( $s['sep_icon_type'] ?? Icons::DESIGN );
		$c->sep_icon      = is_array( $s['sep_icon'] ?? null ) ? $s['sep_icon'] : [];
		$c->sep_text      = $text( 'sep_text', '/' );

		$c->schema     = in_array( $s['schema'] ?? '', [ 'jsonld', 'microdata', 'none' ], true ) ? $s['schema'] : 'auto';
		$c->aria_label = $text( 'aria_label', __( 'مسیر صفحه', 'tekto-core' ) );

		return $c;
	}

	/** «auto» با افزونهٔ سئوی فعال (که خودش BreadcrumbList می‌سازد) خاموش است */
	public function schema_type(): string {
		if ( 'auto' !== $this->schema ) {
			return $this->schema;
		}

		return defined( 'WPSEO_VERSION' ) || class_exists( '\RankMath' ) || defined( 'SEOPRESS_VERSION' ) ? 'none' : 'jsonld';
	}

	private static function slug( $value, string $default ): string {
		$value = sanitize_key( (string) $value );

		return '' !== $value ? $value : $default;
	}

	private static function url( $link ): string {
		return is_array( $link ) ? trim( (string) ( $link['url'] ?? '' ) ) : '';
	}

	/** برچسب بدون %s هم کار کند (فقط یک جای‌گذاری؛ % اضافه بی‌اثر) */
	private static function format( string $label ): string {
		$label = str_replace( '%', '%%', $label );

		return false !== strpos( $label, '%%s' ) ? preg_replace( '/%%s/', '%s', $label, 1 ) : $label;
	}
}
