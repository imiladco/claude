<?php
namespace Tekto_Core\Widgets\Site_Header;

use Tekto_Core\Header\Categories;
use Tekto_Core\Header\Search;
use Tekto_Core\Products\Cart_Lines;
use Tekto_Core\Products\Cart_View;
use Tekto_Core\Support\Icons;
use Tekto_Core\Widgets\Reviews\Style_Kit;
use Tekto_Core\Widgets\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ویجت «هدر سایت»: لوگو، دسته‌بندی کالاها (مگامنو)، جستجوی زنده با
 * پیشنهاد/سابقه/پرطرفدار، سبد خرید کوچک زنده، حساب کاربری؛ در موبایل
 * همبرگری + لوگو + حساب، ردیف جستجو، پنل تمام‌صفحهٔ دسته‌ها/جستجو و نوار
 * پایین ثابت.
 */
class Site_Header extends Widget_Base {

	use Style_Kit;
	use Controls;
	use Style_Controls;

	public function get_name(): string {
		return 'tekto-site-header';
	}

	public function get_title(): string {
		return esc_html__( 'هدر سایت', 'tekto-core' );
	}

	public function get_icon(): string {
		return 'eicon-header';
	}

	public function get_keywords(): array {
		return [ 'header', 'menu', 'mega menu', 'search', 'cart', 'account', 'هدر', 'منو', 'جستجو', 'سبد', 'حساب', 'دسته', 'تکتو' ];
	}

	public function get_style_depends(): array {
		return [ 'tekto-site-header' ];
	}

	public function get_script_depends(): array {
		return [ 'tekto-site-header' ];
	}

	protected function register_controls(): void {
		$this->content_controls();
		$this->style_controls();
	}

	private static function icon( array $s, string $id, string $design ): string {
		return Icons::inner( Icons::type( $s[ $id . '_type' ] ?? Icons::DESIGN ), is_array( $s[ $id ] ?? null ) ? $s[ $id ] : [], $design );
	}

	/**
	 * آیکون‌های رابط هدر (بخش «آیکون‌ها»).
	 * کلید => [آیکون طرح، گروه کنترل، «بدون آیکون» مجاز است؟]
	 * طرح خالی یعنی «همان آیکون اصلی» (سبد / حساب).
	 */
	public const UI_ICONS = [
		'search'      => [ 'search', 'general', false ],
		'chev'        => [ 'chevron-down', 'general', true ],
		'arrow'       => [ 'chevron-left', 'general', true ],
		'close'       => [ 'x', 'general', false ],
		'loader'      => [ 'loader', 'search', false ],
		'history'     => [ 'history', 'search', true ],
		'remove'      => [ 'x', 'search', false ],
		'clear'       => [ 'trash', 'search', true ],
		'result'      => [ 'search', 'search', true ],
		'plus'        => [ 'plus', 'cart', false ],
		'minus'       => [ 'minus', 'cart', false ],
		'trash'       => [ 'trash', 'cart', false ],
		'cart_empty'  => [ '', 'cart', true ],
		'logout'      => [ 'logout', 'account', true ],
		'back'        => [ 'x', 'mobile', false ],
		'm_cart'      => [ '', 'mobile', false ],
		'm_search'    => [ 'search', 'mobile', false ],
		'nav_home'    => [ 'home', 'nav', false ],
		'nav_cats'    => [ 'apps', 'nav', false ],
		'nav_cart'    => [ '', 'nav', false ],
		'nav_account' => [ '', 'nav', false ],
	];

	/**
	 * @param array<string,string> $main آیکون اصلی برای کلیدهای «همان آیکون اصلی»
	 * @return array<string,string> کلید => HTML داخلی آیکون (رشتهٔ خالی = بدون آیکون)
	 */
	private static function ui_icons( array $s, array $main ): array {
		$out = [];
		foreach ( self::UI_ICONS as $k => [ $design, , $none ] ) {
			$id   = 'ic_' . $k;
			$type = Icons::type( $s[ $id . '_type' ] ?? Icons::DESIGN );
			if ( ! $none && Icons::NONE === $type ) {
				$type = Icons::DESIGN;
			}
			$html = '' === $design && Icons::DESIGN === $type
				? ( $main[ $k ] ?? '' )
				: Icons::inner( $type, is_array( $s[ $id ] ?? null ) ? $s[ $id ] : [], $design );
			// آیکون ضروری که دلخواهِ خالی گرفته به طرح برمی‌گردد
			if ( '' === $html && ! $none ) {
				$html = '' !== $design ? Icons::design( $design ) : ( $main[ $k ] ?? '' );
			}
			$out[ $k ] = $html;
		}

		return $out;
	}

	private static function url( $link ): string {
		return is_array( $link ) ? trim( (string) ( $link['url'] ?? '' ) ) : '';
	}

	/* ================= تنظیمات ← پیکربندی ================= */

	/**
	 * @param array $s   تنظیمات ویجت
	 * @param array $ctx edit (bool)، id (شناسهٔ المان)، user (null|WP_User)
	 */
	public static function build_config( array $s, array $ctx = [] ): array {
		$ctx += [ 'edit' => false, 'id' => '' ];
		$edit = (bool) $ctx['edit'];
		$yes  = static function ( string $k, string $def = 'yes' ) use ( $s ): bool {
			return 'yes' === ( $s[ $k ] ?? $def );
		};
		$t = static function ( string $k, string $def = '' ) use ( $s ): string {
			return isset( $s[ $k ] ) ? (string) $s[ $k ] : $def;
		};
		$int = static function ( string $k, int $def, int $min, int $max ) use ( $s ): int {
			$v = $s[ $k ] ?? $def;
			$v = '' === $v || null === $v ? $def : (int) $v;

			return max( $min, min( $max, $v ) );
		};
		$home = function_exists( 'home_url' ) ? (string) home_url( '/' ) : '/';
		$shop = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : $home;
		$shop = '' !== $shop ? $shop : $home;
		$acct = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : ( function_exists( 'wp_login_url' ) ? (string) wp_login_url() : $home );

		/* لوگو */
		$site  = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : '';
		$logo  = [
			'url'    => self::url( $s['logo_link'] ?? null ) ?: $home,
			'alt'    => '' !== trim( $t( 'logo_alt' ) ) ? $t( 'logo_alt' ) : $site,
			'src'    => self::media( $s['logo'] ?? null ),
			'src_m'  => self::media( $s['logo_mobile'] ?? null ),
			'site'   => $site,
			'custom' => 0,
		];
		if ( '' === $logo['src'] && function_exists( 'get_theme_mod' ) ) {
			$logo['custom'] = (int) get_theme_mod( 'custom_logo' );
		}

		/* دسته‌ها */
		$cats = null;
		if ( $yes( 'cats' ) ) {
			$size  = 'woocommerce_gallery_thumbnail';
			$items = 'menu' === $t( 'cats_source', 'terms' )
				? Categories::from_menu( $t( 'cats_menu' ), $size )
				: Categories::from_terms( [
					'include'    => (array) ( $s['cats_include'] ?? [] ),
					'exclude'    => (array) ( $s['cats_exclude'] ?? [] ),
					'orderby'    => $t( 'cats_orderby', 'menu_order' ),
					'hide_empty' => $yes( 'cats_hide_empty' ),
					'limit'      => $int( 'cats_limit', 0, 0, 50 ),
					'groups'     => $int( 'cats_groups', 0, 0, 30 ),
					'links'      => $int( 'cats_links', 6, 0, 50 ),
					'image_size' => $size,
				] );
			if ( ! $items && $edit ) {
				$items = Categories::sample();
			}
			$cats = [
				'source'  => 'menu' === $t( 'cats_source', 'terms' ) ? 'menu' : 'terms',
				'label'   => $t( 'cats_label', __( 'دسته بندی کالا ها', 'tekto-core' ) ),
				'icon'    => self::icon( $s, 'cats_icon', 'grid' ),
				'trigger' => 'click' === $t( 'cats_trigger' ) ? 'click' : 'hover',
				'all'     => $t( 'cats_all', __( 'همه کالا های {name}', 'tekto-core' ) ),
				'images'  => $yes( 'cats_images' ),
				'mobile'  => $yes( 'cats_mobile' ),
				'items'   => $items,
			];
		}

		/* جستجو */
		$search = null;
		if ( $yes( 'search' ) ) {
			$target = $t( 'search_target', 'shop' );
			if ( 'custom' === $target && false !== strpos( $t( 'search_url' ), '{q}' ) ) {
				$tpl = $t( 'search_url' );
			} elseif ( 'wp' === $target ) {
				$tpl = add_query_arg( [ 's' => '{q}', 'post_type' => 'product' ], $home );
			} else {
				// پیوند یکتای ساده: ?page_id=فروشگاه به ?post_type=product می‌رود و پارامترها را می‌اندازد
				$base = $shop;
				if ( function_exists( 'get_option' ) && '' === (string) get_option( 'permalink_structure', '/' ) && function_exists( 'get_post_type_archive_link' ) ) {
					$base = (string) get_post_type_archive_link( 'product' ) ?: $shop;
				}
				$tpl = add_query_arg( [ \Tekto_Core\Integrations\List_Search::PARAM => '{q}' ], $base );
			}
			// بنر از قالب المنتور: فقط قالب منتشرشده؛ در ویرایشگر بدون انتخاب = راهنما
			$btpl = null;
			if ( $yes( 'banner' ) && 'template' === $t( 'banner_source', 'design' ) ) {
				$id   = (int) $t( 'banner_template' );
				$btpl = self::template_ok( $id ) ? [ 'template' => $id ] : ( $edit ? [ 'template' => 0 ] : null );
				$btpl = $btpl ?: false; // false = حالت قالب ولی قالب معتبر نیست → بدون بنر
			}
			$popular = [];
			foreach ( (array) ( $s['popular'] ?? [] ) as $row ) {
				$text = trim( (string) ( $row['text'] ?? '' ) );
				if ( '' !== $text ) {
					$popular[] = [ 'text' => $text, 'url' => self::url( $row['link'] ?? null ) ];
				}
			}
			$search = [
				'placeholder' => $t( 'search_placeholder', __( 'دنبال چه محصولی می گردی؟', 'tekto-core' ) ),
				'min'         => $int( 'search_min', 2, 1, 5 ),
				'count'       => $int( 'search_count', 6, 1, Search::MAX ),
				'in'          => $t( 'search_in', __( 'در دسته', 'tekto-core' ) ),
				'url'         => str_replace( [ '%7Bq%7D', '%7bq%7d' ], '{q}', $tpl ),
				'history'     => $yes( 'history' ),
				'h_title'     => $t( 'history_title', __( 'جستجو های اخیر', 'tekto-core' ) ),
				'h_clear'     => $t( 'history_clear', __( 'حذف همه', 'tekto-core' ) ),
				'h_more'      => $t( 'history_more', __( 'بارگذاری بیشتر', 'tekto-core' ) ),
				'h_page'      => $int( 'history_page', 3, 1, 20 ),
				'h_max'       => $int( 'history_max', 15, 1, 50 ),
				'p_title'     => $t( 'popular_title', __( 'جستجو های پرطرفدار', 'tekto-core' ) ),
				'popular'     => $popular,
				'p_always'    => $yes( 'popular_always', '' ),
				'rotate'      => [],
				'hint'        => trim( $t( 'search_hint', __( 'برای جستجو کلیک کنید', 'tekto-core' ) ) ),
				'rotate_ms'   => $int( 'search_rotate_ms', 3200, 1500, 10000 ),
				'banner'      => null !== $btpl ? ( $btpl ?: null ) : ( $yes( 'banner' ) && '' !== trim( $t( 'banner_title' ) . self::media( $s['banner_image'] ?? null ) ) ? [
					'image' => self::media( $s['banner_image'] ?? null ),
					'title' => $t( 'banner_title' ),
					'btn'   => $t( 'banner_btn' ),
					'icon'  => self::icon( $s, 'banner_icon', 'store' ),
					'url'   => self::url( $s['banner_link'] ?? null ),
				] : null ),
				'empty'       => [
					'image' => self::media( $s['empty_image'] ?? null ),
					'title' => $t( 'empty_title' ),
					'text'  => $t( 'empty_text' ),
					'btn'   => $t( 'empty_btn' ),
					'url'   => self::url( $s['empty_link'] ?? null ) ?: $shop,
				],
			];
		}

		if ( $search && $yes( 'search_rotate' ) && $search['popular'] ) {
			$format = $t( 'search_rotate_text', __( 'جستجو برای «{term}»', 'tekto-core' ) );
			$format = false !== strpos( $format, '{term}' ) ? $format : '{term}';
			$list   = [ $search['placeholder'] ];
			foreach ( $search['popular'] as $p ) {
				$list[] = str_replace( '{term}', $p['text'], $format );
			}
			$search['rotate'] = array_values( array_unique( array_filter( $list, 'strlen' ) ) );
		}

		/* قالب‌بندی عدد */
		$fmt = [
			'persian'  => 'en' !== $t( 'digits', 'fa' ),
			'sep'      => $t( 'thousand_separator', '.' ),
			'decimals' => function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 0,
			'dsep'     => function_exists( 'wc_get_price_decimal_separator' ) ? (string) wc_get_price_decimal_separator() : '.',
			'currency' => $t( 'currency_text', __( 'تومان', 'tekto-core' ) ),
		];

		/* سبد */
		$cart = null;
		if ( $yes( 'cart' ) && function_exists( 'wc_get_cart_url' ) ) {
			$wc_cart = function_exists( 'WC' ) && WC() && isset( WC()->cart ) ? WC()->cart : null;
			if ( $edit ) {
				$view = 'cart_empty' === $t( 'editor_state' ) ? Cart_View::build( null ) : ( $wc_cart && $wc_cart->get_cart() ? Cart_View::build( $wc_cart ) : Cart_View::sample() );
			} else {
				$view = Cart_View::build( $wc_cart );
			}
			$open = $t( 'cart_open', 'hover' );
			$cart = [
				'open'     => in_array( $open, [ 'hover', 'click', 'link' ], true ) ? $open : 'hover',
				'icon'     => self::icon( $s, 'cart_icon', 'store' ),
				'mode'     => 'lines' === $t( 'cart_count_mode' ) ? 'lines' : 'qty',
				'zero'     => $yes( 'cart_zero' ),
				'title'    => $t( 'cart_title', __( 'سبد خرید شما', 'tekto-core' ) ),
				'pill'     => $t( 'cart_pill', __( '{n} محصول', 'tekto-core' ) ),
				'old'      => $yes( 'cart_old' ),
				'badge'    => $t( 'cart_badge', '%{percent}' ),
				'unit'     => 'unit' === $t( 'cart_price' ),
				'total'    => $t( 'cart_total', __( 'مبلغ نهایی پرداخت:', 'tekto-core' ) ),
				'btn'      => $t( 'cart_btn', __( 'تکمیل خرید', 'tekto-core' ) ),
				'btn_url'  => 'cart' === $t( 'cart_btn_to' ) ? (string) wc_get_cart_url() : ( function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : (string) wc_get_cart_url() ),
				'empty'    => $t( 'cart_empty', __( 'سبد خرید شما خالی است.', 'tekto-core' ) ),
				'empty_btn' => $t( 'cart_empty_btn', __( 'مشاهده محصولات', 'tekto-core' ) ),
				'shop'     => $shop,
				'url'      => (string) wc_get_cart_url(),
				'view'     => $view,
				'hash'     => $wc_cart && method_exists( $wc_cart, 'get_cart_hash' ) && ! $edit ? (string) $wc_cart->get_cart_hash() : '',
			];
		}

		/* حساب کاربری */
		$account = null;
		if ( $yes( 'account' ) ) {
			$user = array_key_exists( 'user', $ctx ) ? $ctx['user'] : ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ? wp_get_current_user() : null );
			if ( $edit ) {
				$user = 'user' === $t( 'editor_user' ) || 'account' === $t( 'editor_state' ) ? (object) [ 'ID' => 1, 'display_name' => __( 'نیما معصومی', 'tekto-core' ), 'first_name' => __( 'نیما', 'tekto-core' ), 'last_name' => __( 'معصومی', 'tekto-core' ) ] : null;
			}
			$name = '';
			if ( $user && ! empty( $user->ID ) ) {
				$first = trim( (string) ( $user->first_name ?? '' ) );
				$full  = trim( $first . ' ' . (string) ( $user->last_name ?? '' ) );
				$mode  = $t( 'account_name', 'full' );
				$name  = 'first' === $mode ? $first : ( 'display' === $mode ? '' : $full );
				$name  = '' !== $name ? $name : (string) ( $user->display_name ?? '' );
			}
			$items = [];
			foreach ( (array) ( $s['account_items'] ?? [] ) as $row ) {
				$text = trim( (string) ( $row['text'] ?? '' ) );
				if ( '' === $text ) {
					continue;
				}
				$to  = (string) ( $row['to'] ?? 'orders' );
				$url = 'custom' === $to ? self::url( $row['url'] ?? null ) : ( 'dashboard' === $to ? $acct : ( function_exists( 'wc_get_account_endpoint_url' ) ? (string) wc_get_account_endpoint_url( $to ) : $acct ) );
				$key = (string) ( $row['icon_key'] ?? 'bag' );
				$items[] = [
					'text' => $text,
					'url'  => $url,
					'icon' => 'custom' === $key ? Icons::inner( Icons::CUSTOM, is_array( $row['icon'] ?? null ) ? $row['icon'] : [], '' ) : ( 'none' === $key ? '' : Icons::design( $key ) ),
				];
			}
			$open    = $t( 'account_open', 'hover' );
			$account = [
				'icon'   => self::icon( $s, 'account_icon', 'user' ),
				'label'  => $t( 'account_label', __( 'حساب کاربری', 'tekto-core' ) ),
				'guest'  => $t( 'account_guest', __( 'ورود یا عضویت', 'tekto-core' ) ),
				'login'  => self::url( $s['account_login'] ?? null ) ?: $acct,
				'dash'   => $acct,
				'name'   => $name,
				'logged' => '' !== $name,
				'open'   => in_array( $open, [ 'hover', 'click', 'link' ], true ) ? $open : 'hover',
				'head'   => $yes( 'account_head' ),
				'items'  => $items,
				'logout' => $yes( 'logout' ) ? [
					'text' => $t( 'logout_text', __( 'خروج از حساب کاربری', 'tekto-core' ) ),
					'url'  => $edit ? '#' : ( function_exists( 'wc_logout_url' ) ? (string) wc_logout_url() : ( function_exists( 'wp_logout_url' ) ? (string) wp_logout_url( $home ) : '#' ) ),
				] : null,
			];
		}

		/* موبایل */
		// ویرایشگر: انتخاب صریح «پیش‌نمایش» یا نوع سندی که ویرایش می‌شود (محصول، قالب محصول/آرشیو)
		$pv      = $edit ? $t( 'm_preview' ) : '';
		$forced  = $edit && in_array( $pv, [ 'product', 'archive' ], true );
		$preview = null;
		if ( $edit ) {
			$preview = $forced ? $pv : ( 'normal' === $pv ? '' : self::editor_page_type() );
		}
		$page = self::page_type( $ctx, $preview );
		$hide = $s['nav_hide'] ?? [ 'product' ];
		$hide = is_array( $hide ) ? array_map( 'strval', $hide ) : [];
		$nav  = [];
		if ( $yes( 'nav' ) && ! in_array( $page, $hide, true ) ) {
			foreach ( [ 'home', 'cats', 'cart', 'account' ] as $k ) {
				if ( ! $yes( 'nav_' . $k ) || ( 'cats' === $k && ( ! $cats || ! $cats['mobile'] ) ) || ( 'cart' === $k && ! $cart ) || ( 'account' === $k && ! $account ) ) {
					continue;
				}
				$nav[ $k ] = $t( 'nav_' . $k . '_label' );
			}
		}

		/* چیدمان نوار موبایل این صفحه (طرح: محصول = بازگشت/جستجو/سبد؛ آرشیو = بازگشت/فیلد) */
		$layout = 'default';
		if ( 'product' === $page && 'default' !== $t( 'm_product', 'compact' ) ) {
			$layout = 'product';
		} elseif ( 'archive' === $page && 'default' !== $t( 'm_archive', 'search' ) && $search ) {
			$layout = 'archive';
		}
		$term = 'archive' === $layout ? self::archive_term( $edit ) : null;
		$back = null;
		if ( 'default' !== $layout && $yes( 'mb_show' ) ) {
			$custom = self::url( $s['mb_url'] ?? null );
			$back   = [
				'url'   => $edit ? '#' : ( '' !== $custom ? $custom : self::back_url( $page, $home, $shop ) ),
				'mode'  => 'link' === $t( 'mb_mode' ) ? 'link' : 'history',
				'side'  => 'end' === $t( 'mb_side' ) ? 'end' : 'start',
				'label' => $t( 'mb_label', __( 'بازگشت', 'tekto-core' ) ) ?: __( 'بازگشت', 'tekto-core' ),
			];
		}
		$mtext = '';
		if ( 'archive' === $layout ) {
			$mtext = trim( $t( 'ma_text' ) );
			$mtext = '' !== $mtext ? trim( str_replace( '{cat}', $term ? $term['name'] : __( 'فروشگاه', 'tekto-core' ), $mtext ) ) : '';
		}
		// جستجوی محدود به دستهٔ همین صفحه
		if ( $search && $term && $yes( 'ma_cat', '' ) ) {
			$search['cat'] = $term;
		}

		$state = $edit ? $t( 'editor_state' ) : '';
		$bp    = 'mobile' === $t( 'bp', 'tablet' ) ? 'mobile' : 'tablet';

		return [
			'id'      => (string) $ctx['id'],
			'edit'    => $edit,
			'state'   => $state,
			'bp'      => $bp,
			'bp_px'   => (int) ( \Tekto_Core\Support\Responsive::devices()[ $bp ] ?? ( 'mobile' === $bp ? 767 : 1024 ) ),
			'home'    => $home,
			'page'    => $page,
			'preview' => $forced,
			'logo'    => $logo,
			'cats'    => $cats,
			'search'  => $search,
			'cart'    => $cart,
			'account' => $account,
			'fmt'     => $fmt,
			'motion'  => $yes( 'motion' ),
			'icons'   => self::ui_icons( $s, [
				'cart_empty'  => $cart ? $cart['icon'] : '',
				'm_cart'      => $cart ? ( $cart['icon'] ?: Icons::design( 'store' ) ) : '',
				'nav_cart'    => $cart ? ( $cart['icon'] ?: Icons::design( 'store' ) ) : '',
				'nav_account' => $account ? ( $account['icon'] ?: Icons::design( 'user' ) ) : '',
			] ),
			'mobile'  => [
				'menu'      => $yes( 'm_menu' ) && $cats && $cats['mobile'],
				'menu_icon' => self::icon( $s, 'm_menu_icon', 'menu' ),
				'user'      => $yes( 'm_user' ) && $account,
				'cart'      => $yes( 'm_cart', '' ) && $cart,
				'search'    => $yes( 'm_search' ) && $search,
				'nav'       => $nav,
				'autohide'  => $nav && $yes( 'nav_autohide' ),
				'layout'    => $layout,
				'back'      => $back,
				'badge'     => in_array( $t( 'm_badge', 'dot' ), [ 'count', 'none' ], true ) ? $t( 'm_badge' ) : 'dot',
				'p'         => [
					'search' => $yes( 'mp_search' ) && $search,
					'cart'   => $yes( 'mp_cart' ) && $cart,
					'user'   => $yes( 'mp_user', '' ) && $account,
					'logo'   => $yes( 'mp_logo', '' ),
					'sticky' => $yes( 'mp_sticky' ),
				],
				'a'         => [
					'cart' => $yes( 'ma_cart', '' ) && $cart,
					'text' => $mtext,
				],
			],
		];
	}

	/**
	 * نوع صفحه برای چیدمان موبایل: product (محصول تکی)، archive (فروشگاه،
	 * دسته/برچسب/ویژگی محصول، جستجوی محصول) یا '' (بقیه).
	 * در ویرایشگر صفحه‌ای در کار نیست؛ «پیش‌نمایش حالت» تعیینش می‌کند.
	 */
	public static function page_type( array $ctx = [], ?string $preview = null ): string {
		if ( isset( $ctx['page'] ) ) {
			return in_array( $ctx['page'], [ 'product', 'archive' ], true ) ? $ctx['page'] : '';
		}
		if ( null !== $preview ) {
			return in_array( $preview, [ 'product', 'archive' ], true ) ? $preview : '';
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}
		if ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) {
			return 'archive';
		}
		if ( function_exists( 'is_search' ) && is_search() && function_exists( 'get_query_var' ) && in_array( 'product', (array) get_query_var( 'post_type' ), true ) ) {
			return 'archive';
		}

		return '';
	}

	/**
	 * نوع صفحه در ویرایشگر از سندی که ویرایش می‌شود: محصولی که با المنتور
	 * ساخته شده یا قالب «محصول تکی» ← product؛ قالب «آرشیو محصولات» ← archive.
	 * وگرنه همان تشخیص صفحه (پیش‌نمایش ویرایشگر روی نشانی خود صفحه است).
	 */
	public static function editor_page_type(): string {
		$doc = class_exists( '\Elementor\Plugin' ) && ! empty( \Elementor\Plugin::$instance->documents ) ? \Elementor\Plugin::$instance->documents->get_current() : null;
		if ( is_object( $doc ) ) {
			$name = method_exists( $doc, 'get_name' ) ? (string) $doc->get_name() : '';
			if ( in_array( $name, [ 'product', 'single-product' ], true ) ) {
				return 'product';
			}
			if ( 'product-archive' === $name ) {
				return 'archive';
			}
			$post = method_exists( $doc, 'get_main_post' ) ? $doc->get_main_post() : null;
			if ( is_object( $post ) && 'product' === ( $post->post_type ?? '' ) ) {
				return 'product';
			}
			if ( '' !== $name && 'wp-page' !== $name && 'wp-post' !== $name ) {
				return ''; // قالب دیگر (سربرگ، پابرگ، صفحه…): صفحهٔ عادی
			}
		}

		return self::page_type();
	}

	/**
	 * دستهٔ محصول صفحهٔ فعلی (برای {cat} و جستجوی محدود)؛ در ویرایشگر نمونه.
	 *
	 * @return array{id:int,name:string,slug:string}|null
	 */
	public static function archive_term( bool $edit = false ): ?array {
		if ( $edit ) {
			return [ 'id' => 0, 'name' => __( 'ابزار اندازه‌گیری', 'tekto-core' ), 'slug' => '' ];
		}
		$q = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( ! is_object( $q ) || empty( $q->term_id ) || Categories::TAX !== ( $q->taxonomy ?? '' ) ) {
			return null;
		}

		return [ 'id' => (int) $q->term_id, 'name' => html_entity_decode( (string) ( $q->name ?? '' ), ENT_QUOTES, 'UTF-8' ), 'slug' => (string) ( $q->slug ?? '' ) ];
	}

	/**
	 * مقصد ✕ وقتی صفحهٔ قبلی از همین سایت نیست (ورود مستقیم، لینک بیرونی):
	 * محصول ← دستهٔ اصلی‌اش (یا فروشگاه)؛ دسته ← دستهٔ والد (یا فروشگاه)؛ فروشگاه ← خانه.
	 */
	public static function back_url( string $page, string $home, string $shop ): string {
		$q = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( 'product' === $page ) {
			$id    = is_object( $q ) && ! empty( $q->ID ) ? (int) $q->ID : 0;
			$terms = $id && function_exists( 'get_the_terms' ) ? get_the_terms( $id, 'product_cat' ) : [];
			if ( is_array( $terms ) && $terms ) {
				// عمیق‌ترین دسته (زیردسته) نزدیک‌ترین صفحهٔ قبلی محتمل است
				usort( $terms, static function ( $a, $b ) {
					$depth = static function ( $t ): int {
						return function_exists( 'get_ancestors' ) ? count( (array) get_ancestors( (int) $t->term_id, 'product_cat', 'taxonomy' ) ) : 0;
					};

					return $depth( $b ) <=> $depth( $a );
				} );
				$link = get_term_link( $terms[0] );
				if ( is_string( $link ) && '' !== $link ) {
					return $link;
				}
			}

			return $shop;
		}
		if ( is_object( $q ) && ! empty( $q->term_id ) ) {
			$parent = ! empty( $q->parent ) && function_exists( 'get_term' ) ? get_term( (int) $q->parent, (string) $q->taxonomy ) : null;
			if ( is_object( $parent ) && ! empty( $parent->term_id ) ) {
				$link = get_term_link( $parent );
				if ( is_string( $link ) && '' !== $link ) {
					return $link;
				}
			}

			return $shop;
		}
		if ( function_exists( 'is_search' ) && is_search() ) {
			return $shop;
		}

		return $home;
	}

	/** قالب ذخیره‌شدهٔ منتشرشدهٔ المنتور (نه کیت سایت) */
	public static function template_ok( int $id ): bool {
		if ( $id <= 0 || ! function_exists( 'get_post' ) ) {
			return false;
		}
		$p = get_post( $id );
		if ( ! is_object( $p ) || 'elementor_library' !== ( $p->post_type ?? '' ) || 'publish' !== ( $p->post_status ?? 'publish' ) ) {
			return false;
		}

		return 'kit' !== (string) get_post_meta( $id, '_elementor_template_type', true );
	}

	/** محتوای قالب؛ با جلوگیری از حلقه (قالبی که خودش همین هدر را دارد) */
	public static function template_html( int $id, bool $with_css ): string {
		static $stack = [];
		if ( ! $id || isset( $stack[ $id ] ) || ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->frontend ) ) {
			return '';
		}
		$stack[ $id ] = true;
		$styles = function_exists( 'wp_styles' ) ? wp_styles() : null;
		$before = $styles ? (array) $styles->queue : [];
		try {
			/*
			 * استایل ویجت‌های اتمی (المنتور ۴)، کلاس‌های سراسری و فونت‌هایشان فقط
			 * برای پست‌هایی ساخته و صف می‌شوند که elementor/post/render گرفته‌اند
			 * و بعدش after_enqueue_post_styles اجرا شده — مثل خود صفحه در head.
			 * قالبی که داخل هدر رندر می‌شود هیچ‌کدام را نمی‌گیرد؛ همین مسیر را
			 * برایش اجرا می‌کنیم.
			 */
			do_action( 'elementor/post/render', $id );
			$html = (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, $with_css );
			do_action( 'elementor/frontend/after_enqueue_post_styles' );
		} finally {
			unset( $stack[ $id ] );
		}

		// استایل‌های تازه همین‌جا چاپ می‌شوند (head گذشته و رندر ایجکسی ادیتور فوتر ندارد)
		if ( $styles && '' !== trim( $html ) ) {
			$new = array_values( array_diff( (array) $styles->queue, $before ) );
			if ( $new ) {
				ob_start();
				$styles->do_items( $new );
				$html = (string) ob_get_clean() . $html;
			}
		}

		return $html;
	}

	/** نشانی تصویر کنترل MEDIA (رشتهٔ خالی = تنظیم نشده) */
	private static function media( $m ): string {
		if ( ! is_array( $m ) ) {
			return '';
		}
		$url = trim( (string) ( $m['url'] ?? '' ) );
		if ( '' === $url && ! empty( $m['id'] ) && function_exists( 'wp_get_attachment_image_url' ) ) {
			$url = (string) wp_get_attachment_image_url( (int) $m['id'], 'full' );
		}
		// تصویر جانگهدار المنتور یعنی «انتخاب نشده»
		if ( '' !== $url && class_exists( '\Elementor\Utils' ) && method_exists( '\Elementor\Utils', 'get_placeholder_image_src' ) && $url === \Elementor\Utils::get_placeholder_image_src() ) {
			return '';
		}

		return $url;
	}

	/** نشانی‌ها و متن‌های جاوااسکریپت */
	public static function client( array $c ): array {
		$out = [
			'id'    => $c['id'],
			'bp'    => $c['bp_px'],
			'state' => $c['state'],
			'edit'  => $c['edit'],
			'fmt'   => $c['fmt'],
			'motion' => $c['motion'],
			'nav'   => [ 'autohide' => $c['mobile']['autohide'] ],
			// نوار موبایل محصول: چسبیدن بالای صفحه با اسکرول (در ویرایشگر نه)
			'stick' => 'product' === $c['mobile']['layout'] && ! empty( $c['mobile']['p']['sticky'] ) && ! $c['edit'],
			'texts' => [
				'error' => __( 'خطا در جستجو؛ دوباره تلاش کنید.', 'tekto-core' ),
			],
		];
		if ( $c['cats'] ) {
			$out['cats'] = [ 'trigger' => $c['cats']['trigger'] ];
		}
		if ( $c['search'] ) {
			$s             = $c['search'];
			$out['search'] = [
				'api'     => Search::url(),
				'min'     => $s['min'],
				'count'   => $s['count'],
				'in'      => $s['in'],
				'url'     => $s['url'],
				'history' => $s['history'],
				'page'    => $s['h_page'],
				'max'     => $s['h_max'],
				'always'  => $s['p_always'],
				'rotate'  => $s['rotate'],
				'hint'    => $s['hint'],
				'cat'     => isset( $s['cat'] ) && $s['cat']['id'] ? [ 'id' => $s['cat']['id'], 'slug' => $s['cat']['slug'] ] : null,
				'rotate_ms' => $s['rotate_ms'],
				'sample'  => $c['edit'] ? Search::sample() : [],
				'icons'   => [ 'history' => $c['icons']['history'], 'x' => $c['icons']['remove'], 'search' => $c['icons']['result'] ],
				'labels'  => [ 'remove' => __( 'حذف از جستجوهای اخیر', 'tekto-core' ) ],
			];
		}
		if ( $c['cart'] ) {
			$k           = $c['cart'];
			$out['cart'] = [
				'open'  => $k['open'],
				'mode'  => $k['mode'],
				'zero'  => $k['zero'],
				'pill'  => $k['pill'],
				'old'   => $k['old'],
				'badge' => $k['badge'],
				'unit'  => $k['unit'],
				'hash'  => $k['hash'],
				'store' => $c['edit'] ? [] : Cart_Lines::endpoints(),
				'ph'    => function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ) : '',
				'icons' => [ 'plus' => $c['icons']['plus'], 'minus' => $c['icons']['minus'], 'trash' => $c['icons']['trash'] ],
				'labels' => Renderer::step_labels(),
			];
		}
		if ( $c['account'] ) {
			$out['account'] = [ 'open' => $c['account']['open'], 'logged' => $c['account']['logged'] ];
		}

		return $out;
	}

	protected function render(): void {
		$s   = $this->get_settings_for_display();
		$cfg = self::build_config( $s, [ 'edit' => $this->is_edit_mode(), 'id' => (string) $this->get_id() ] );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes.
		echo ( new Renderer( $cfg ) )->render();
	}
}
