<?php
namespace Tekto_Core\Widgets\Site_Header;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Number_Formatter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مارکاپ «هدر سایت».
 *
 * دو نوار جدا (دسکتاپ و موبایل) که با نقطهٔ شکست انتخابی جابه‌جا می‌شوند؛
 * لایه‌ها (پنجرهٔ جستجو/پنل موبایل، منوی پایین حساب، نوار پایین) با کلاس
 * tk-hdp-{id} که اسکریپت به body منتقل می‌کند.
 *
 * سطر سبد (line) دقیقاً با lineHtml در site-header.js یکی است.
 */
final class Renderer {

	/** @var array */
	private $c;

	/** @var Number_Formatter */
	private $fmt;

	/** @var string */
	private $uid;

	/** @var int اندیس دستهٔ صفحهٔ فعلی (۰ = اولی) */
	private $cur = -1;

	public function __construct( array $config ) {
		$this->c   = $config;
		$f         = $config['fmt'];
		$this->fmt = new Number_Formatter( (int) $f['decimals'], (string) ( $f['dsep'] ?? '.' ), (string) $f['sep'], (bool) $f['persian'] );
		$this->cur = 'terms' === ( $config['cats']['source'] ?? '' ) ? self::current( (array) $config['cats']['items'] ) : -1;
		$this->uid = 'tk-hd-' . ( '' !== (string) $config['id'] ? sanitize_html_class( (string) $config['id'] ) : substr( md5( (string) wp_json_encode( $config['cats'] ) . microtime() ), 0, 6 ) );
	}

	/** دستهٔ صفحهٔ فعلی (یا یکی از زیردسته‌هایش) در فهرست سطح ۱ */
	public static function current( array $items ): int {
		$q = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( ! is_object( $q ) || empty( $q->term_id ) || ( isset( $q->taxonomy ) && 'product_cat' !== $q->taxonomy ) ) {
			return -1;
		}
		$ids = [ (int) $q->term_id ];
		if ( function_exists( 'get_ancestors' ) ) {
			$ids = array_merge( $ids, array_map( 'intval', (array) get_ancestors( (int) $q->term_id, 'product_cat', 'taxonomy' ) ) );
		}
		foreach ( $items as $i => $it ) {
			if ( in_array( (int) ( $it['id'] ?? 0 ), $ids, true ) ) {
				return (int) $i;
			}
		}

		return -1;
	}

	public static function step_labels(): array {
		return [
			'plus'  => __( 'افزایش تعداد', 'tekto-core' ),
			'minus' => __( 'کاهش تعداد', 'tekto-core' ),
			'trash' => __( 'حذف از سبد', 'tekto-core' ),
		];
	}

	private static function svg( string $name ): string {
		return Icons::design( $name );
	}

	private static function ic( string $inner, string $class = '' ): string {
		return Icons::wrap( $inner, $class );
	}

	/**
	 * لبهٔ اشاره‌گر لایه‌های بازشو طبق طرح: برآمدگی نرم با دو شیب صاف و سر گرد.
	 * پر (همرنگ لایه) و خط دور (همرنگ کادر) جدا تا لبهٔ پایین باز بماند و
	 * به کادر لایه بچسبد.
	 */
	private static function caret(): string {
		return '<span class="tk-hd__caret" aria-hidden="true"><svg viewBox="0 0 490 276" preserveAspectRatio="none" focusable="false">'
			. '<path class="tk-hd__caret-fill" d="M0 276L175 23C200-8 290-8 315 23L490 276Z"/>'
			. '<path class="tk-hd__caret-line" d="M0 276L175 23C200-8 290-8 315 23L490 276" vector-effect="non-scaling-stroke"/>'
			. '</svg></span>';
	}

	/** آیکون رابط از بخش «آیکون‌ها» (رشتهٔ خالی اگر «بدون آیکون») */
	private function ui( string $key, string $class = '' ): string {
		return self::ic( (string) ( $this->c['icons'][ $key ] ?? '' ), $class );
	}

	private function n( $v ): string {
		return $this->fmt->digits( (string) $v );
	}

	public function money( float $v ): string {
		$cur = (string) $this->c['fmt']['currency'];

		return '<span class="tk-hd__amount">' . esc_html( $this->fmt->format( $v ) ) . '</span>' . ( '' !== $cur ? ' <span class="tk-hd__cur">' . esc_html( $cur ) . '</span>' : '' );
	}

	/** «{ابزار حرفه‌ای}، برای…» → بخش داخل آکولاد پررنگ */
	public static function bold( string $text ): string {
		$parts = preg_split( '/(\{[^{}]*\})/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
		$out   = '';
		foreach ( (array) $parts as $p ) {
			$out .= '{' === substr( $p, 0, 1 ) && '}' === substr( $p, -1 ) ? '<strong>' . esc_html( substr( $p, 1, -1 ) ) . '</strong>' : esc_html( $p );
		}

		return nl2br( $out, false );
	}

	private function portal(): string {
		return 'tk-hdp tk-hdp-' . sanitize_html_class( (string) $this->c['id'] ) . ( empty( $this->c['motion'] ) ? ' tk-hd--still' : '' );
	}

	/** اندیس ورود پله‌ای (CSS: --i) */
	private static function i( int $i ): string {
		return ' style="--i:' . $i . '"';
	}

	/* ================= کل ================= */

	public function render(): string {
		$c       = $this->c;
		$classes = [ 'tk-hd', 'tk-hd--bp-' . $c['bp'] ];
		if ( $c['mobile']['nav'] ) {
			$classes[] = 'tk-hd--has-nav';
		}
		if ( 'default' !== $c['mobile']['layout'] ) {
			$classes[] = 'tk-hd--m-' . $c['mobile']['layout'];
		}
		if ( empty( $c['motion'] ) ) {
			$classes[] = 'tk-hd--still';
		}
		$json = wp_json_encode( Site_Header::client( $c ) );

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" id="' . esc_attr( $this->uid ) . '" data-tk-hd="' . esc_attr( (string) $json ) . '">';
		$html .= $this->media();
		$html .= $this->bar_desktop();
		$html .= $this->bar_mobile();
		$html .= $this->dialog();
		$html .= $this->sheet();
		$html .= $this->nav();
		$html .= '</div>';

		return $html;
	}

	/** جابه‌جایی نوار دسکتاپ/موبایل در نقطهٔ شکست واقعی سایت (نه عدد ثابت) */
	private function media(): string {
		$px  = max( 320, (int) $this->c['bp_px'] );
		$id  = '#' . $this->uid;
		$nav = '.tk-hdp-' . sanitize_html_class( (string) $this->c['id'] ) . '.tk-hd__nav';

		$css = '@media (max-width:' . $px . 'px){' . $id . ' .tk-hd__bar--d{display:none}' . $id . ' .tk-hd__bar--m{display:flex}' . $nav . '{display:flex}' . ( $this->c['mobile']['nav'] ? 'body{padding-bottom:var(--tk-hd-nav-space,96px)}' : '' ) . '}';
		// پیش‌نمایش ویرایشگر (محصول/فروشگاه): در هر نما نوار موبایل، نه فقط در نمای موبایل
		if ( $this->preview_page() ) {
			$css .= $id . ' .tk-hd__bar--d{display:none}' . $id . ' .tk-hd__bar--m{display:flex}';
		}

		return '<style>' . $css . '</style>';
	}

	/** ویرایشگر با «پیش‌نمایش در ویرایشگر» روی محصول یا فروشگاه */
	private function preview_page(): bool {
		// فقط انتخاب صریح؛ صفحهٔ محصولی که ویرایش می‌شود نمای دسکتاپش را نگه می‌دارد
		return ! empty( $this->c['edit'] ) && ! empty( $this->c['preview'] ) && 'default' !== $this->c['mobile']['layout'];
	}

	private static function sep(): string {
		return '<span class="tk-hd__sep" aria-hidden="true"></span>';
	}

	/* ================= نوار دسکتاپ ================= */

	private function bar_desktop(): string {
		$c     = $this->c;
		$start = $this->logo( false );
		if ( $c['cats'] ) {
			$start .= self::sep() . $this->cats_trigger();
		}
		if ( $c['search'] ) {
			$start .= self::sep() . $this->field( 'd' );
		}
		$end = '';
		if ( $c['cart'] ) {
			$end .= $this->cart();
		}
		if ( $c['cart'] && $c['account'] ) {
			$end .= self::sep();
		}
		if ( $c['account'] ) {
			$end .= $this->account();
		}

		return '<div class="tk-hd__bar tk-hd__bar--d"><div class="tk-hd__start">' . $start . '</div>'
			. ( '' !== $end ? '<div class="tk-hd__end">' . $end . '</div>' : '' )
			. ( $c['cats'] ? $this->mega() : '' )
			. '</div>';
	}

	private function logo( bool $mobile ): string {
		$l   = $this->c['logo'];
		$src = $mobile && '' !== $l['src_m'] ? $l['src_m'] : $l['src'];
		if ( '' !== $src ) {
			$img = '<img class="tk-hd__logo-img" src="' . esc_url( $src ) . '" alt="' . esc_attr( $l['alt'] ) . '" decoding="async"' . ( $mobile ? ' loading="lazy"' : ' fetchpriority="high"' ) . '>';
		} elseif ( $l['custom'] && function_exists( 'wp_get_attachment_image' ) ) {
			$img = (string) wp_get_attachment_image( $l['custom'], 'full', false, [ 'class' => 'tk-hd__logo-img', 'alt' => $l['alt'] ] );
		} else {
			$img = '<span class="tk-hd__logo-text">' . esc_html( $l['site'] ) . '</span>';
		}

		return '<a class="tk-hd__logo" href="' . esc_url( $l['url'] ) . '" rel="home">' . $img . '</a>';
	}

	private function cats_trigger(): string {
		$k = $this->c['cats'];

		return '<button type="button" class="tk-hd__cats-btn" aria-expanded="false" aria-controls="' . esc_attr( $this->uid ) . '-mega" data-tk-hd-cats>'
			. self::ic( $k['icon'], 'tk-hd__cats-icon' )
			. '<span class="tk-hd__cats-label">' . esc_html( $k['label'] ) . '</span>'
			. $this->ui( 'chev', 'tk-hd__chev' )
			. '</button>';
	}

	/** فیلد ظاهری (دکمه‌ای که پنجرهٔ جستجو را باز می‌کند) */
	private function field( string $where, string $text = '' ): string {
		$s = $this->c['search'];

		return '<button type="button" class="tk-hd__field tk-hd__field--' . esc_attr( $where ) . '" aria-haspopup="dialog" aria-controls="' . esc_attr( $this->uid ) . '-dlg" data-tk-hd-open="search">'
			. '<span class="tk-hd__field-text"><span class="tk-hd__ph"' . ( '' !== $text ? ' data-fixed' : '' ) . '>' . esc_html( '' !== $text ? $text : $s['placeholder'] ) . '</span></span>'
			. $this->ui( 'search', 'tk-hd__field-icon' )
			. '</button>';
	}

	/* ---------- مگامنو ---------- */

	private function mega(): string {
		$k     = $this->c['cats'];
		$items = $k['items'];
		if ( ! $items ) {
			return '';
		}
		$chips = '';
		$subs  = '';
		foreach ( $items as $i => $it ) {
			$active = max( 0, $this->cur ) === $i;
			$chips .= '<li' . self::i( $i ) . '><a class="tk-hd__chip' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( $it['url'] ?: '#' ) . '" data-cat="' . (int) $i . '">'
				. $this->cat_img( $it )
				. '<span class="tk-hd__chip-name">' . esc_html( $it['name'] ) . '</span></a></li>';
			$subs  .= $this->sub( $it, $i, ! $active );
		}

		return '<div class="tk-hd__mega" id="' . esc_attr( $this->uid ) . '-mega" hidden>'
			. self::caret()
			. '<ul class="tk-hd__chips">' . $chips . '</ul>'
			. '<div class="tk-hd__subs">' . $subs . '</div>'
			. '</div>';
	}

	private function cat_img( array $it ): string {
		if ( ! $this->c['cats']['images'] ) {
			return '';
		}
		if ( '' === (string) $it['image'] ) {
			return '<span class="tk-hd__cat-img is-empty" aria-hidden="true"></span>';
		}

		return '<img class="tk-hd__cat-img" src="' . esc_url( $it['image'] ) . '" alt="" loading="lazy" decoding="async" width="40" height="40">';
	}

	/** زیردسته‌های یک دسته (مشترک مگامنو و پنل موبایل) */
	private function sub( array $it, int $i, bool $hidden ): string {
		$all    = (string) $this->c['cats']['all'];
		$html   = '<div class="tk-hd__sub" data-cat="' . (int) $i . '"' . ( $hidden ? ' hidden' : '' ) . '>';
		if ( '' !== trim( $all ) && '' !== (string) $it['url'] ) {
			$html .= '<a class="tk-hd__all" href="' . esc_url( $it['url'] ) . '">' . esc_html( str_replace( '{name}', $it['name'], $all ) ) . $this->ui( 'arrow', 'tk-hd__all-icon' ) . '</a>';
		}
		if ( $it['groups'] ) {
			$html .= '<div class="tk-hd__groups">';
			foreach ( array_values( $it['groups'] ) as $gi => $g ) {
				$title = '' !== (string) $g['url'] ? '<a class="tk-hd__group-title" href="' . esc_url( $g['url'] ) . '">' . esc_html( $g['name'] ) . '</a>' : '<span class="tk-hd__group-title">' . esc_html( $g['name'] ) . '</span>';
				$links = '';
				foreach ( $g['links'] as $l ) {
					$links .= '<li><a class="tk-hd__group-link" href="' . esc_url( $l['url'] ?: '#' ) . '">' . esc_html( $l['name'] ) . '</a></li>';
				}
				$html .= '<div class="tk-hd__group"' . self::i( $gi ) . '>' . $title . ( '' !== $links ? '<ul class="tk-hd__group-links">' . $links . '</ul>' : '' ) . '</div>';
			}
			$html .= '</div>';
		}

		return $html . '</div>';
	}

	/* ---------- سبد ---------- */

	private function count( array $view ): int {
		return 'lines' === $this->c['cart']['mode'] ? count( $view['lines'] ) : (int) $view['totals']['count'];
	}

	private function count_badge(): string {
		$k = $this->c['cart'];
		$n = $this->count( $k['view'] );

		return '<span class="tk-hd__count" data-tk-hd-count data-n="' . (int) $n . '"' . ( ! $n && ! $k['zero'] ? ' hidden' : '' ) . '>' . esc_html( $this->n( $n ) ) . '</span>';
	}

	private function cart(): string {
		$k    = $this->c['cart'];
		$pop  = 'link' !== $k['open'];
		$n    = $this->count( $k['view'] );
		/* translators: %s: number of items */
		$aria = sprintf( __( 'سبد خرید (%s کالا)', 'tekto-core' ), $this->n( $n ) );
		$btn  = '<a class="tk-hd__btn tk-hd__cart-btn" href="' . esc_url( $k['url'] ) . '" aria-label="' . esc_attr( $aria ) . '"'
			. ( $pop ? ' aria-haspopup="true" aria-expanded="false" aria-controls="' . esc_attr( $this->uid ) . '-cart"' : '' ) . ' data-tk-hd-cart-btn>'
			. self::ic( $k['icon'], 'tk-hd__btn-icon' ) . $this->count_badge() . '</a>';

		return '<div class="tk-hd__cart tk-hd__drop" data-open="' . esc_attr( $k['open'] ) . '">' . $btn . ( $pop ? $this->cart_pop() : '' ) . '</div>';
	}

	private function cart_pop(): string {
		$k     = $this->c['cart'];
		$view  = $k['view'];
		$n     = $this->count( $view );
		$lines = '';
		foreach ( $view['lines'] as $l ) {
			$lines .= $this->line( $l );
		}
		$empty = ! $view['lines'];
		$pill  = '' !== trim( $k['pill'] ) ? '<span class="tk-hd__pill" data-tk-hd-pill' . ( $empty ? ' hidden' : '' ) . '>' . esc_html( str_replace( '{n}', $this->n( $n ), $k['pill'] ) ) . '</span>' : '';

		return '<div class="tk-hd__pop tk-hd__cart-pop' . ( $empty ? ' is-empty' : '' ) . '" id="' . esc_attr( $this->uid ) . '-cart" data-hash="' . esc_attr( $k['hash'] ) . '" hidden>'
			. self::caret()
			. '<div class="tk-hd__cart-head"><span class="tk-hd__cart-title">' . esc_html( $k['title'] ) . '</span>' . $pill . '</div>'
			. '<ul class="tk-hd__lines" aria-live="polite">' . $lines . '</ul>'
			. '<div class="tk-hd__cart-empty"' . ( $empty ? '' : ' hidden' ) . '>'
			. $this->ui( 'cart_empty', 'tk-hd__cart-empty-icon' )
			. '<p class="tk-hd__cart-empty-text">' . esc_html( $k['empty'] ) . '</p>'
			. ( '' !== trim( $k['empty_btn'] ) ? '<a class="tk-hd__shop" href="' . esc_url( $k['shop'] ) . '">' . esc_html( $k['empty_btn'] ) . '</a>' : '' )
			. '</div>'
			. '<div class="tk-hd__cart-foot"' . ( $empty ? ' hidden' : '' ) . '>'
			. '<div class="tk-hd__total"><span class="tk-hd__total-label">' . esc_html( $k['total'] ) . '</span><span class="tk-hd__total-value" data-tk-hd-total data-val="' . esc_attr( self::num( (float) $view['totals']['total'] ) ) . '">' . $this->money( (float) $view['totals']['total'] ) . '</span></div>'
			. ( '' !== trim( $k['btn'] ) ? '<a class="tk-hd__go" href="' . esc_url( $k['btn_url'] ) . '">' . esc_html( $k['btn'] ) . '</a>' : '' )
			. '</div>'
			. '</div>';
	}

	/** یک سطر سبد (هم‌ارز lineHtml در JS) */
	public function line( array $l ): string {
		$k       = $this->c['cart'];
		$labels  = self::step_labels();
		$qty     = (int) $l['qty'];
		$mul     = $k['unit'] ? 1 : $qty;
		$price   = (float) $l['price'];
		$regular = max( $price, (float) $l['regular'] );
		$sale    = $regular > $price;
		$trash   = $qty - 1 < max( 1, (int) $l['min'] );
		$img     = '';
		if ( ! empty( $l['image'] ) && function_exists( 'wp_get_attachment_image_url' ) ) {
			$img = (string) wp_get_attachment_image_url( (int) $l['image'], 'woocommerce_thumbnail' );
		}
		if ( '' === $img && function_exists( 'wc_placeholder_img_src' ) ) {
			$img = (string) wc_placeholder_img_src( 'woocommerce_thumbnail' );
		}
		$url   = (string) $l['url'];
		$thumb = '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" decoding="async">';
		$thumb = '' !== $url ? '<a class="tk-hd__thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>' : '<span class="tk-hd__thumb">' . $thumb . '</span>';
		$name  = '' !== $url ? '<a class="tk-hd__line-name" href="' . esc_url( $url ) . '">' . esc_html( $l['name'] ) . '</a>' : '<span class="tk-hd__line-name">' . esc_html( $l['name'] ) . '</span>';
		$was   = '';
		if ( $k['old'] && $sale ) {
			$pct  = $regular > 0 ? (int) round( ( $regular - $price ) / $regular * 100 ) : 0;
			$was  = '<div class="tk-hd__was"><del class="tk-hd__old">' . esc_html( $this->fmt->format( $regular * $mul ) ) . '</del>'
				. ( '' !== trim( $k['badge'] ) && $pct > 0 ? '<span class="tk-hd__off">' . esc_html( str_replace( '{percent}', $this->n( $pct ), $k['badge'] ) ) . '</span>' : '' )
				. '</div>';
		}
		$max = (int) $l['max'];

		return '<li class="tk-hd__line" data-key="' . esc_attr( $l['key'] ) . '" data-qty="' . $qty . '" data-min="' . max( 1, (int) $l['min'] ) . '" data-max="' . $max . '" data-price="' . esc_attr( self::num( $price ) ) . '" data-regular="' . esc_attr( self::num( $regular ) ) . '">'
			. $thumb . $name
			. '<div class="tk-hd__qty">'
			. '<button type="button" class="tk-hd__step tk-hd__step--plus" aria-label="' . esc_attr( $labels['plus'] ) . '"' . ( $max > 0 && $qty + 1 > $max ? ' disabled' : '' ) . '>' . $this->ui( 'plus', 'tk-hd__step-icon' ) . '</button>'
			. '<span class="tk-hd__qty-n">' . esc_html( $this->n( $qty ) ) . '</span>'
			. '<button type="button" class="tk-hd__step tk-hd__step--minus' . ( $trash ? ' is-trash' : '' ) . '" aria-label="' . esc_attr( $trash ? $labels['trash'] : $labels['minus'] ) . '">' . $this->ui( $trash ? 'trash' : 'minus', 'tk-hd__step-icon' ) . '</button>'
			. '</div>'
			. '<div class="tk-hd__line-price">' . $was . '<div class="tk-hd__now">' . $this->money( $price * $mul ) . '</div></div>'
			. '</li>';
	}

	/** عدد برای data-* (هم‌شکل String(number) در JS) */
	private static function num( float $v ): string {
		return (string) ( floor( $v ) === $v ? (int) $v : $v );
	}

	/* ---------- حساب ---------- */

	private function account(): string {
		$a     = $this->c['account'];
		$menu  = $a['logged'] && 'link' !== $a['open'];
		$text  = '<span class="tk-hd__acc-text"><span class="tk-hd__acc-label">' . esc_html( $a['label'] ) . '</span><span class="tk-hd__acc-name">' . esc_html( $a['logged'] ? $a['name'] : $a['guest'] ) . '</span></span>';
		$icon  = '<span class="tk-hd__btn tk-hd__acc-icon"' . ( $menu ? ' aria-expanded="false"' : '' ) . '>' . self::ic( $a['icon'], 'tk-hd__btn-icon' ) . '</span>';
		$href  = $a['logged'] ? $a['dash'] : $a['login'];
		$attrs = $menu ? ' aria-haspopup="true" aria-expanded="false" aria-controls="' . esc_attr( $this->uid ) . '-acc"' : '';
		$html  = '<div class="tk-hd__acc tk-hd__drop' . ( $a['logged'] ? ' is-logged' : '' ) . '" data-open="' . esc_attr( $menu ? $a['open'] : 'link' ) . '">'
			. '<a class="tk-hd__acc-trigger" href="' . esc_url( $href ) . '"' . $attrs . ' data-tk-hd-acc-btn>' . $icon . $text . '</a>';
		if ( $menu ) {
			$html .= '<div class="tk-hd__pop tk-hd__acc-pop" id="' . esc_attr( $this->uid ) . '-acc" hidden>' . self::caret() . $this->menu() . '</div>';
		}

		return $html . '</div>';
	}

	/** منوی کاربر واردشده (کشویی دسکتاپ و پنل پایین موبایل) */
	private function menu(): string {
		$a    = $this->c['account'];
		$html = '<div class="tk-hd__menu">';
		if ( $a['head'] ) {
			$html .= '<a class="tk-hd__menu-user" href="' . esc_url( $a['dash'] ) . '"><span class="tk-hd__menu-name">' . esc_html( $a['name'] ) . '</span>' . $this->ui( 'arrow', 'tk-hd__menu-chev' ) . '</a>';
		}
		$items = '';
		$n     = $a['head'] ? 1 : 0;
		foreach ( $a['items'] as $it ) {
			$items .= '<li' . self::i( $n++ ) . '><a class="tk-hd__menu-item" href="' . esc_url( $it['url'] ?: '#' ) . '">' . self::ic( $it['icon'], 'tk-hd__menu-icon' ) . '<span>' . esc_html( $it['text'] ) . '</span></a></li>';
		}
		if ( $a['logout'] ) {
			$items .= '<li' . self::i( $n ) . '><a class="tk-hd__menu-item tk-hd__menu-item--logout" href="' . esc_url( $a['logout']['url'] ) . '">' . $this->ui( 'logout', 'tk-hd__menu-icon' ) . '<span>' . esc_html( $a['logout']['text'] ) . '</span></a></li>';
		}
		if ( '' !== $items ) {
			$html .= '<ul class="tk-hd__menu-list">' . $items . '</ul>';
		}

		return $html . '</div>';
	}

	/* ================= نوار موبایل ================= */

	private function bar_mobile(): string {
		$c = $this->c;
		$m = $c['mobile'];
		$a = $c['account'];
		if ( 'default' !== $m['layout'] ) {
			return $this->bar_page();
		}

		$right = $m['menu'] ? '<button type="button" class="tk-hd__btn tk-hd__menu-btn" aria-label="' . esc_attr__( 'دسته‌بندی کالاها', 'tekto-core' ) . '" aria-haspopup="dialog" aria-controls="' . esc_attr( $this->uid ) . '-dlg" data-tk-hd-open="cats">' . self::ic( $m['menu_icon'], 'tk-hd__btn-icon' ) . '</button>' : '<span class="tk-hd__slot"></span>';
		$left  = '';
		if ( $m['cart'] ) {
			$left .= '<a class="tk-hd__btn tk-hd__mcart" href="' . esc_url( $c['cart']['url'] ) . '" aria-label="' . esc_attr__( 'سبد خرید', 'tekto-core' ) . '">' . self::ic( $c['cart']['icon'], 'tk-hd__btn-icon' ) . $this->count_badge() . '</a>';
		}
		if ( $m['user'] ) {
			$left .= $this->user_button( 'tk-hd__btn tk-hd__muser', self::ic( $a['icon'], 'tk-hd__btn-icon' ) );
		}

		$html  = '<div class="tk-hd__bar tk-hd__bar--m">';
		$html .= '<div class="tk-hd__mrow">' . $right . $this->logo( true ) . '<div class="tk-hd__mend">' . ( '' !== $left ? $left : '<span class="tk-hd__slot"></span>' ) . '</div></div>';
		if ( $m['search'] ) {
			$html .= $this->field( 'm' );
		}

		return $html . '</div>';
	}

	/**
	 * نوار موبایل محصول تکی و فروشگاه (طرح).
	 *
	 * محصول: ✕ | (لوگو) | جستجو · سبد (· حساب)
	 * فروشگاه: ✕ | فیلد جستجو (| سبد)
	 * ✕ پیش‌فرض در ابتدای سطر (راست در فارسی)؛ «انتها» جایش را با بقیه عوض می‌کند.
	 */
	private function bar_page(): string {
		$c    = $this->c;
		$m    = $c['mobile'];
		$type = $m['layout'];
		$back = $m['back'] ? $this->back() : '';

		$tag = '';
		if ( $this->preview_page() ) {
			$tag = '<span class="tk-hd__ptag">' . esc_html( 'archive' === $type ? __( 'پیش‌نمایش موبایل: فروشگاه و دسته‌ها', 'tekto-core' ) : __( 'پیش‌نمایش موبایل: محصول تکی', 'tekto-core' ) ) . '</span>';
		}

		if ( 'archive' === $type ) {
			$main = $this->field( 'm', (string) $m['a']['text'] ) . ( $m['a']['cart'] ? $this->pcart() : '' );
			$row  = 'end' === ( $m['back']['side'] ?? 'start' ) ? $main . $back : $back . $main;

			return '<div class="tk-hd__bar tk-hd__bar--m tk-hd__bar--archive' . ( $tag ? ' is-preview' : '' ) . '">' . $tag . '<div class="tk-hd__prow">' . $row . '</div></div>';
		}

		$p     = $m['p'];
		$tools = [];
		if ( $p['search'] ) {
			$tools[] = '<button type="button" class="tk-hd__pbtn tk-hd__psearch" aria-label="' . esc_attr__( 'جستجو', 'tekto-core' ) . '" aria-haspopup="dialog" aria-controls="' . esc_attr( $this->uid ) . '-dlg" data-tk-hd-open="search">'
				. $this->ui( 'm_search', 'tk-hd__pbtn-icon' ) . '</button>';
		}
		if ( $p['cart'] ) {
			$tools[] = $this->pcart();
		}
		if ( $p['user'] ) {
			$tools[] = $this->user_button( 'tk-hd__pbtn tk-hd__puser', self::ic( $c['account']['icon'] ?: \Tekto_Core\Support\Icons::design( 'user' ), 'tk-hd__pbtn-icon' ) );
		}
		$tools = $tools ? '<div class="tk-hd__ptools">' . implode( self::sep(), $tools ) . '</div>' : '';
		$end   = 'end' === ( $m['back']['side'] ?? 'start' );
		$first = $end ? $tools : $back;
		$last  = $end ? $back : $tools;
		$logo  = $p['logo'] ? '<div class="tk-hd__plogo">' . $this->logo( true ) . '</div>' : '';

		return '<div class="tk-hd__bar tk-hd__bar--m tk-hd__bar--product' . ( $tag ? ' is-preview' : '' ) . '">' . $tag . '<div class="tk-hd__prow' . ( $logo ? ' tk-hd__prow--logo' : '' ) . '">'
			. '<div class="tk-hd__pside">' . $first . '</div>' . $logo . '<div class="tk-hd__pside tk-hd__pside--end">' . $last . '</div>'
			. '</div></div>';
	}

	/** سبد نوار محصول/فروشگاه: نقطهٔ «کالا دارد» (طرح)، شمارنده یا هیچ */
	private function pcart(): string {
		$k     = $this->c['cart'];
		$badge = $this->c['mobile']['badge'];
		$mark  = '';
		if ( 'dot' === $badge ) {
			$n    = $this->count( $k['view'] );
			$mark = '<span class="tk-hd__dot" data-tk-hd-count data-dot data-n="' . (int) $n . '" aria-hidden="true"' . ( $n ? '' : ' hidden' ) . '></span>';
		} elseif ( 'count' === $badge ) {
			$mark = $this->count_badge();
		}

		return '<a class="tk-hd__pbtn tk-hd__mcart tk-hd__pcart" href="' . esc_url( $k['url'] ) . '" aria-label="' . esc_attr__( 'سبد خرید', 'tekto-core' ) . '">'
			. $this->ui( 'm_cart', 'tk-hd__pbtn-icon' ) . $mark . '</a>';
	}

	/** ✕ = صفحهٔ قبلی مرورگر (اسکریپت)؛ href مقصد جایگزین است */
	private function back(): string {
		$b = $this->c['mobile']['back'];

		return '<a class="tk-hd__pbtn tk-hd__back" href="' . esc_url( (string) $b['url'] ) . '" aria-label="' . esc_attr( $b['label'] ) . '" data-tk-hd-back="' . esc_attr( $b['mode'] ) . '">'
			. $this->ui( 'back', 'tk-hd__back-icon' ) . '</a>';
	}

	/** دکمهٔ حساب موبایل: مهمان = لینک ورود؛ واردشده = پنل پایین */
	private function user_button( string $class, string $inner, string $label = '' ): string {
		$a     = $this->c['account'];
		$label = '' !== $label ? $label : ( $a['logged'] ? $a['name'] : $a['guest'] );
		if ( $a['logged'] && 'link' !== $a['open'] ) {
			return '<button type="button" class="' . esc_attr( $class ) . '" aria-label="' . esc_attr( $label ) . '" aria-haspopup="dialog" aria-expanded="false" aria-controls="' . esc_attr( $this->uid ) . '-sheet" data-tk-hd-open="sheet">' . $inner . '</button>';
		}

		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $a['logged'] ? $a['dash'] : $a['login'] ) . '" aria-label="' . esc_attr( $label ) . '">' . $inner . '</a>';
	}

	/* ================= پنجرهٔ جستجو / پنل موبایل ================= */

	private function dialog(): string {
		$c = $this->c;
		$s = $c['search'];
		$k = $c['cats'] && $c['cats']['mobile'] ? $c['cats'] : null;
		if ( ! $s && ! $k ) {
			return '';
		}
		$id   = $this->uid . '-dlg';
		$html = '<div class="tk-hd__dlg ' . esc_attr( $this->portal() ) . '" id="' . esc_attr( $id ) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'جستجو', 'tekto-core' ) . '" hidden>'
			. '<div class="tk-hd__backdrop" data-tk-hd-close></div>'
			. '<div class="tk-hd__dlg-box">'
			. '<div class="tk-hd__dlg-head">';
		if ( $s ) {
			$action = strtok( str_replace( '{q}', '', $s['url'] ), '?' );
			$html  .= '<form class="tk-hd__form" role="search" action="' . esc_url( (string) $action ) . '" method="get" data-tk-hd-form>'
				. '<label class="tk-hd__field tk-hd__field--input">'
				. '<span class="screen-reader-text">' . esc_html( $s['placeholder'] ) . '</span>'
				. '<input class="tk-hd__input" type="search" name="' . esc_attr( self::query_name( $s['url'] ) ) . '" placeholder="' . esc_attr( $s['placeholder'] ) . '" autocomplete="off" enterkeyhint="search" maxlength="80" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="' . esc_attr( $id ) . '-res">'
				. '<span class="tk-hd__progress" aria-hidden="true"></span>'
				. '<button type="submit" class="tk-hd__field-icon tk-hd__submit" aria-label="' . esc_attr__( 'جستجو', 'tekto-core' ) . '">' . $this->ui( 'search', 'tk-hd__submit-icon' ) . '</button>'
				. '</label>'
				. self::hidden_args( $s['url'] )
				. ( ! empty( $s['cat']['slug'] ) ? '<input type="hidden" name="product_cat" value="' . esc_attr( $s['cat']['slug'] ) . '">' : '' )
				. '</form>';
		} else {
			$html .= '<span class="tk-hd__dlg-title">' . esc_html( $k['label'] ) . '</span>';
		}
		$html .= '<button type="button" class="tk-hd__dlg-x" aria-label="' . esc_attr__( 'بستن', 'tekto-core' ) . '" data-tk-hd-close>' . $this->ui( 'close', 'tk-hd__x-icon' ) . '</button>'
			. '</div>'
			. '<div class="tk-hd__dlg-body">';

		if ( $s ) {
			$html .= '<ul class="tk-hd__v tk-hd__results" id="' . esc_attr( $id ) . '-res" role="listbox" aria-label="' . esc_attr__( 'پیشنهادها', 'tekto-core' ) . '" data-v="results" hidden></ul>';
			$html .= '<div class="tk-hd__v tk-hd__loading" data-v="loading" role="status" hidden>' . $this->ui( 'loader', 'tk-hd__spinner' ) . '<span class="screen-reader-text">' . esc_html__( 'در حال جستجو…', 'tekto-core' ) . '</span></div>';
			if ( $s['history'] ) {
				$html .= '<section class="tk-hd__v tk-hd__recent" data-v="recent" hidden>'
					. '<div class="tk-hd__sec-head"><span class="tk-hd__sec-title">' . esc_html( $s['h_title'] ) . '</span>'
					. ( '' !== trim( $s['h_clear'] ) ? '<button type="button" class="tk-hd__clear" data-tk-hd-clear>' . $this->ui( 'clear', 'tk-hd__clear-icon' ) . '<span>' . esc_html( $s['h_clear'] ) . '</span></button>' : '' )
					. '</div><ul class="tk-hd__recent-list"></ul>'
					. '<button type="button" class="tk-hd__more" data-tk-hd-more hidden><span>' . esc_html( $s['h_more'] ) . '</span>' . $this->ui( 'chev', 'tk-hd__more-icon' ) . '</button>'
					. '</section>';
			}
			if ( $s['popular'] ) {
				$tags = '';
				foreach ( $s['popular'] as $pi => $p ) {
					$url   = '' !== $p['url'] ? $p['url'] : str_replace( '{q}', rawurlencode( $p['text'] ), $s['url'] );
					$tags .= '<li' . self::i( (int) $pi ) . '><a class="tk-hd__tag" href="' . esc_url( $url ) . '" data-term="' . esc_attr( $p['text'] ) . '">' . esc_html( $p['text'] ) . '</a></li>';
				}
				$html .= '<section class="tk-hd__v tk-hd__popular" data-v="popular" hidden><div class="tk-hd__sec-head"><span class="tk-hd__sec-title">' . esc_html( $s['p_title'] ) . '</span></div><ul class="tk-hd__tags">' . $tags . '</ul></section>';
			}
			if ( $s['banner'] && isset( $s['banner']['template'] ) ) {
				$html .= $this->banner_template( (int) $s['banner']['template'] );
			} elseif ( $s['banner'] ) {
				$b     = $s['banner'];
				$tag   = '' !== $b['url'] ? 'a' : 'div';
				$html .= '<' . $tag . ' class="tk-hd__v tk-hd__banner" data-v="banner"' . ( 'a' === $tag ? ' href="' . esc_url( $b['url'] ) . '"' : '' ) . ' hidden>'
					. '<span class="tk-hd__banner-body"><span class="tk-hd__banner-title">' . self::bold( $b['title'] ) . '</span>'
					. ( '' !== trim( $b['btn'] ) ? '<span class="tk-hd__banner-btn">' . esc_html( $b['btn'] ) . self::ic( $b['icon'] ) . '</span>' : '' )
					. '</span>'
					. ( '' !== $b['image'] ? '<img class="tk-hd__banner-img" src="' . esc_url( $b['image'] ) . '" alt="" loading="lazy" decoding="async">' : '' )
					. '</' . $tag . '>';
			}
			$e     = $s['empty'];
			$img   = '' !== $e['image'] ? '<img class="tk-hd__empty-img" src="' . esc_url( $e['image'] ) . '" alt="" loading="lazy" decoding="async">' : '<span class="tk-hd__empty-img">' . self::svg( 'search-empty' ) . '</span>';
			$html .= '<div class="tk-hd__v tk-hd__empty" data-v="empty" hidden>' . $img
				. ( '' !== trim( $e['title'] ) ? '<p class="tk-hd__empty-title">' . esc_html( $e['title'] ) . '</p>' : '' )
				. ( '' !== trim( $e['text'] ) ? '<p class="tk-hd__empty-text">' . esc_html( $e['text'] ) . '</p>' : '' )
				. ( '' !== trim( $e['btn'] ) ? '<a class="tk-hd__empty-btn" href="' . esc_url( $e['url'] ) . '">' . esc_html( $e['btn'] ) . $this->ui( 'arrow' ) . '</a>' : '' )
				. '</div>';
		}

		if ( $k && $k['items'] ) {
			$rows = '';
			$subs = '';
			foreach ( $k['items'] as $i => $it ) {
				$inner = $this->cat_img( $it ) . '<span class="tk-hd__row-name">' . esc_html( $it['name'] ) . '</span>';
				$rows .= '<li' . self::i( (int) $i ) . '>' . ( $it['groups']
					? '<button type="button" class="tk-hd__row' . ( $this->cur === $i ? ' is-active' : '' ) . '" data-cat="' . (int) $i . '">' . $inner . '</button>'
					: '<a class="tk-hd__row' . ( $this->cur === $i ? ' is-active' : '' ) . '" href="' . esc_url( $it['url'] ?: '#' ) . '">' . $inner . '</a>' ) . '</li>';
				if ( $it['groups'] ) {
					$subs .= $this->sub( $it, $i, true );
				}
			}
			$html .= '<ul class="tk-hd__v tk-hd__rows" data-v="cats" hidden>' . $rows . '</ul>';
			$html .= '<div class="tk-hd__v tk-hd__msubs" data-v="sub" hidden>' . $subs . '</div>';
		}

		return $html . '</div></div></div>';
	}

	/** بنر از قالب المنتور (در ویرایشگر با CSS درون‌خطی؛ بدون قالب = راهنما) */
	private function banner_template( int $id ): string {
		$edit  = ! empty( $this->c['edit'] );
		$inner = $id ? Site_Header::template_html( $id, $edit ) : '';
		if ( '' === trim( $inner ) ) {
			if ( ! $edit ) {
				return '';
			}
			$inner = '<p class="tk-hd__tpl-hint">' . esc_html( $id ? __( 'قالب انتخاب‌شده خالی است.', 'tekto-core' ) : __( 'از تنظیمات «جستجو ← بنر» یک قالب المنتور انتخاب کنید.', 'tekto-core' ) ) . '</p>';
		}

		return '<div class="tk-hd__v tk-hd__banner tk-hd__banner--tpl" data-v="banner" data-tpl="' . (int) $id . '" hidden>' . $inner . '</div>';
	}

	/** نام فیلد جستجو از قالب نشانی (keyword، s، q…) */
	public static function query_name( string $tpl ): string {
		$query = (string) wp_parse_url( $tpl, PHP_URL_QUERY );
		parse_str( str_replace( '{q}', '__Q__', $query ), $args );
		foreach ( $args as $k => $v ) {
			if ( '__Q__' === $v ) {
				return (string) $k;
			}
		}

		return 's';
	}

	/** پارامترهای ثابت قالب (مثل post_type=product) برای فرم بدون JS */
	private static function hidden_args( string $tpl ): string {
		$query = (string) wp_parse_url( $tpl, PHP_URL_QUERY );
		parse_str( str_replace( '{q}', '__Q__', $query ), $args );
		$out = '';
		foreach ( $args as $k => $v ) {
			if ( '__Q__' !== $v && is_string( $v ) ) {
				$out .= '<input type="hidden" name="' . esc_attr( (string) $k ) . '" value="' . esc_attr( $v ) . '">';
			}
		}

		return $out;
	}

	/* ================= پنل پایین حساب (موبایل) ================= */

	private function sheet(): string {
		$a = $this->c['account'];
		if ( ! $a || ! $a['logged'] || 'link' === $a['open'] ) {
			return '';
		}

		return '<div class="tk-hd__sheet ' . esc_attr( $this->portal() ) . '" id="' . esc_attr( $this->uid ) . '-sheet" role="dialog" aria-modal="true" aria-label="' . esc_attr( $a['label'] ) . '" hidden>'
			. '<div class="tk-hd__backdrop" data-tk-hd-close></div>'
			. '<div class="tk-hd__sheet-box"><span class="tk-hd__grip" aria-hidden="true"></span>' . $this->menu() . '</div>'
			. '</div>';
	}

	/* ================= نوار پایین ================= */

	private function nav(): string {
		$c   = $this->c;
		$nav = $c['mobile']['nav'];
		if ( ! $nav ) {
			return '';
		}
		$items = [];
		foreach ( $nav as $k => $label ) {
			switch ( $k ) {
				case 'home':
					$active  = function_exists( 'is_front_page' ) && is_front_page();
					$items[] = '<a class="tk-hd__nav-item' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( $c['home'] ) . '" aria-label="' . esc_attr( $label ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . $this->ui( 'nav_home', 'tk-hd__nav-icon' ) . '</a>';
					break;
				case 'cats':
					$items[] = '<button type="button" class="tk-hd__nav-item" aria-label="' . esc_attr( $label ) . '" aria-haspopup="dialog" aria-controls="' . esc_attr( $this->uid ) . '-dlg" data-tk-hd-open="cats">' . $this->ui( 'nav_cats', 'tk-hd__nav-icon' ) . '</button>';
					break;
				case 'cart':
					$active  = function_exists( 'is_cart' ) && is_cart();
					$items[] = '<a class="tk-hd__nav-item tk-hd__nav-cart' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( $c['cart']['url'] ) . '" aria-label="' . esc_attr( $label ) . '">' . $this->ui( 'nav_cart', 'tk-hd__nav-icon' ) . $this->count_badge() . '</a>';
					break;
				case 'account':
					$active  = function_exists( 'is_account_page' ) && is_account_page();
					$items[] = $this->user_button( 'tk-hd__nav-item' . ( $active ? ' is-active' : '' ), $this->ui( 'nav_account', 'tk-hd__nav-icon' ), $label );
					break;
			}
		}

		return '<nav class="tk-hd__nav ' . esc_attr( $this->portal() ) . '" aria-label="' . esc_attr__( 'نوار پایین', 'tekto-core' ) . '">'
			. implode( '<span class="tk-hd__nav-sep" aria-hidden="true"></span>', $items )
			. '</nav>';
	}
}
