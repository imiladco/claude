<?php
namespace Tekto_Core\Account;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پوستهٔ «حساب کاربری من» ووکامرس به زبان طراحی تکتو.
 *
 * خود صفحه‌ها همان قالب‌های ووکامرس می‌مانند (سفارش، دانلود، فاکتور و
 * افزونه‌های دیگر دست نمی‌خورند)؛ فقط:
 *  - استایل (assets/css/account.css) روی body.tk-account،
 *  - کارت کاربر بالای منو و آیکون هر بخش منو (ماسک CSS از آیکون‌های طرح)،
 *  - پیشخوان کارتی به‌جای متن پیش‌فرض (templates/account/dashboard.php)،
 *  - ستون وضعیت/جمع سفارش‌ها به شکل برچسب رنگی.
 * با یک تیک در «ووکامرس ← پیکربندی ← پیشرفته» خاموش می‌شود.
 */
final class Skin {

	public const OPTION = 'tekto_account_skin';

	/** کلید بخش منو => آیکون طرح */
	private const ICONS = [
		'dashboard'       => 'home',
		'orders'          => 'bag',
		'downloads'       => 'download',
		'edit-address'    => 'map-pin',
		'payment-methods' => 'credit-card',
		'edit-account'    => 'user',
		'customer-logout' => 'logout',
	];

	public static function hook(): void {
		add_filter( 'woocommerce_settings_pages', [ self::class, 'settings' ], 30 );
		if ( ! self::enabled() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue' ], 30 );
		add_filter( 'body_class', [ self::class, 'body_class' ] );
		add_action( 'woocommerce_before_account_navigation', [ self::class, 'user_card' ] );
		add_filter( 'wc_get_template', [ self::class, 'template' ], 20, 2 );
		add_action( 'woocommerce_my_account_my_orders_column_order-status', [ self::class, 'column_status' ] );
		add_action( 'woocommerce_my_account_my_orders_column_order-total', [ self::class, 'column_total' ] );
	}

	public static function enabled(): bool {
		return 'no' !== get_option( self::OPTION, 'yes' );
	}

	private static function is_account(): bool {
		return function_exists( 'is_account_page' ) && is_account_page();
	}

	/* ---------------- دارایی‌ها ---------------- */

	public static function enqueue(): void {
		if ( ! self::is_account() ) {
			return;
		}
		$path = 'assets/css/account.css';
		wp_enqueue_style( 'tekto-account', TEKTO_CORE_URL . $path, [], self::version( $path ) );
		wp_add_inline_style( 'tekto-account', self::icon_css( self::menu_keys() ) );
		// تب فعال منوی افقی موبایل در دید باشد
		wp_register_script( 'tekto-account', false, [], TEKTO_CORE_VERSION, true );
		wp_enqueue_script( 'tekto-account' );
		wp_add_inline_script( 'tekto-account', 'document.querySelectorAll(".tk-account .woocommerce-MyAccount-navigation .is-active").forEach(function(a){var n=a.closest("ul");if(n&&n.scrollWidth>n.clientWidth){n.scrollLeft+=a.getBoundingClientRect().left+a.offsetWidth/2-n.getBoundingClientRect().left-n.clientWidth/2;}});' );
	}

	private static function version( string $path ): string {
		$file = TEKTO_CORE_PATH . $path;

		return TEKTO_CORE_VERSION . ( is_readable( $file ) ? '.' . filemtime( $file ) : '' );
	}

	/** @return string[] */
	private static function menu_keys(): array {
		return function_exists( 'wc_get_account_menu_items' ) ? array_keys( (array) wc_get_account_menu_items() ) : array_keys( self::ICONS );
	}

	/** آیکون یک بخش منو (افزونه‌ها می‌توانند با فیلتر عوض کنند) */
	public static function icon_for( string $key ): string {
		$name = self::ICONS[ $key ] ?? ( false !== strpos( $key, 'wish' ) ? 'heart' : ( false !== strpos( $key, 'ticket' ) || false !== strpos( $key, 'support' ) ? 'headset' : 'folder' ) );

		return (string) apply_filters( 'tekto_account_menu_icon', $name, $key );
	}

	/**
	 * ماسک آیکون هر بخش منو؛ رنگ از currentColor (پس عادی/فعال/هاور هم‌رنگ متن).
	 *
	 * @param string[] $keys
	 */
	public static function icon_css( array $keys ): string {
		$css = '';
		foreach ( $keys as $key ) {
			$key = sanitize_html_class( (string) $key );
			$svg = Icons::design( self::icon_for( $key ) );
			if ( '' === $key || '' === $svg ) {
				continue;
			}
			$css .= '.tk-account .woocommerce-MyAccount-navigation-link--' . $key . ' a{--tk-acc-icon:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}';
		}

		return $css;
	}

	public static function body_class( array $classes ): array {
		if ( self::is_account() ) {
			$classes[] = 'tk-account';
			$classes[] = is_user_logged_in() ? 'tk-account--in' : 'tk-account--out';
		}

		return $classes;
	}

	/* ---------------- کارت کاربر ---------------- */

	public static function user_card(): void {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			return;
		}
		echo self::card_html( self::user_data( $user ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** @return array{name:string,sub:string,initial:string} */
	public static function user_data( \WP_User $user ): array {
		$name = trim( (string) $user->first_name . ' ' . (string) $user->last_name );
		if ( '' === $name ) {
			$name = (string) $user->display_name;
		}
		// شمارهٔ دربان (افزونهٔ ورود؛ ذخیره به شکل +98…) ← شمارهٔ صورت‌حساب ← ایمیل
		$phone = (string) get_user_meta( $user->ID, 'darban_phone', true );
		if ( '' !== $phone ) {
			$phone = class_exists( '\Darban\Auth\Phone' ) ? \Darban\Auth\Phone::local( $phone ) : ( 0 === strpos( $phone, '+98' ) ? '0' . substr( $phone, 3 ) : $phone );
		}
		if ( '' === $phone ) {
			$phone = (string) get_user_meta( $user->ID, 'billing_phone', true );
		}
		$sub = '' !== $phone ? self::fa( $phone ) : (string) $user->user_email;
		// نام کاربری که خودش شماره است، نام نیست
		if ( '' === $name || preg_match( '/^[+\d۰-۹\s]+$/u', $name ) ) {
			$name = __( 'کاربر عزیز', 'tekto-core' );
		}

		return [
			'name'    => $name,
			'sub'     => (string) apply_filters( 'tekto_account_user_sub', $sub, $user ),
			'initial' => function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 ),
		];
	}

	public static function card_html( array $d ): string {
		return '<div class="tk-acc-user">'
			. '<span class="tk-acc-user__avatar" aria-hidden="true">' . esc_html( $d['initial'] ) . '</span>'
			. '<span class="tk-acc-user__text"><strong class="tk-acc-user__name">' . esc_html( $d['name'] ) . '</strong>'
			. ( '' !== $d['sub'] ? '<span class="tk-acc-user__sub" dir="auto">' . esc_html( $d['sub'] ) . '</span>' : '' )
			. '</span></div>';
	}

	/* ---------------- پیشخوان ---------------- */

	/** فقط پیشخوان؛ بقیهٔ قالب‌ها (و بازنویسی‌های پوسته‌ها) دست‌نخورده */
	public static function template( $template, $name ) {
		if ( 'myaccount/dashboard.php' === $name ) {
			return TEKTO_CORE_PATH . 'templates/account/dashboard.php';
		}

		return $template;
	}

	/* ---------------- ستون‌های جدول سفارش‌ها ---------------- */

	/** @param \WC_Order $order */
	public static function column_status( $order ): void {
		echo self::status_badge( (string) $order->get_status() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function status_badge( string $status ): string {
		$label = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status ) : $status;

		return '<span class="tk-acc-status is-' . esc_attr( sanitize_html_class( $status ) ) . '">' . esc_html( $label ) . '</span>';
	}

	/** @param \WC_Order $order */
	public static function column_total( $order ): void {
		$count = (int) $order->get_item_count() - (int) $order->get_item_count_refunded();
		echo '<span class="tk-acc-total">' . wp_kses_post( $order->get_formatted_order_total() ) . '</span>'
			/* translators: %s: تعداد کالا */
			. '<span class="tk-acc-total__count">' . esc_html( sprintf( _n( '%s کالا', '%s کالا', $count, 'tekto-core' ), self::fa( (string) $count ) ) ) . '</span>';
	}

	/* ---------------- تنظیمات ---------------- */

	/** تیک روشن/خاموش کنار «برگهٔ حساب کاربری» در ووکامرس ← پیکربندی ← پیشرفته */
	public static function settings( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}
		$field = [
			'title'    => __( 'پوستهٔ حساب کاربری (تکتو)', 'tekto-core' ),
			'desc'     => __( 'صفحه‌های «حساب کاربری من» با ظاهر سایت (منوی آیکون‌دار، پیشخوان کارتی، سفارش‌ها و فرم‌ها)', 'tekto-core' ),
			'id'       => self::OPTION,
			'default'  => 'yes',
			'type'     => 'checkbox',
			'autoload' => true,
		];
		$out  = [];
		$done = false;
		foreach ( $settings as $s ) {
			$out[] = $s;
			if ( ! $done && is_array( $s ) && 'woocommerce_myaccount_page_id' === ( $s['id'] ?? '' ) ) {
				$out[] = $field;
				$done  = true;
			}
		}

		return $done ? $out : $settings;
	}

	/** ارقام فارسی وقتی زبان سایت فارسی است */
	public static function fa( string $text ): string {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : 'fa_IR';

		return 0 === strpos( (string) $locale, 'fa' ) ? strtr( $text, [ '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ] ) : $text;
	}
}
