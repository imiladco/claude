<?php
namespace Darvazeh\Admin;

use Darvazeh\Auth\Budget;
use Darvazeh\Front\Assets as Front_Assets;
use Darvazeh\Auth\Settings as Auth_Settings;
use Darvazeh\Support\Ip;
use Darvazeh\Sms\Events;
use Darvazeh\Sms\Log;
use Darvazeh\Sms\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیشخوان «دروازه»: یک اپ تک‌صفحه‌ای (assets/admin/app.js) روی REST
 * پیشخوان (Api). این کلاس فقط منو، پوسته و دادهٔ اولیه را می‌دهد.
 */
final class Page {

	public const SLUG = 'darvazeh';
	public const CAP  = 'manage_options';

	public static function hook(): void {
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'assets' ] );
		add_action( 'in_admin_header', [ self::class, 'quiet' ], 1 );
		add_filter( 'admin_body_class', [ self::class, 'body_class' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( DARVAZEH_FILE ), [ self::class, 'action_links' ] );
	}

	public static function url( string $section = '' ): string {
		return admin_url( 'admin.php?page=' . self::SLUG ) . ( '' !== $section ? '#' . $section : '' );
	}

	private static function ours(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'toplevel_page_' . self::SLUG === $screen->id;
	}

	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'تنظیمات', 'darvazeh' ) . '</a>' );
		return $links;
	}

	public static function menu(): void {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#a7aaad"><path d="M12 2 4 5.5V11c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5.5L12 2Zm0 4a3 3 0 0 1 1 5.83V16h-2v-4.17A3 3 0 0 1 12 6Z"/></svg>' );
		add_menu_page( __( 'دروازه', 'darvazeh' ), __( 'دروازه', 'darvazeh' ), self::CAP, self::SLUG, [ self::class, 'render' ], $icon, 71 );
	}

	/** اعلان‌های افزونه‌های دیگر این صفحه را شلوغ نکنند */
	public static function quiet(): void {
		if ( self::ours() ) {
			foreach ( [ 'admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices' ] as $hook ) {
				remove_all_actions( $hook );
			}
		}
	}

	public static function body_class( string $classes ): string {
		return self::ours() ? $classes . ' dvz-screen' : $classes;
	}

	public static function assets( string $hook ): void {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'darvazeh-app', DARVAZEH_URL . 'assets/admin/app.css', [], DARVAZEH_VERSION );
		wp_enqueue_script( 'darvazeh-app', DARVAZEH_URL . 'assets/admin/app.js', [ 'wp-element' ], DARVAZEH_VERSION, true );
		wp_enqueue_media();
		wp_add_inline_style( 'darvazeh-app', '@font-face{font-family:"Vazirmatn";src:url(' . esc_url( DARVAZEH_URL . 'assets/fonts/vazirmatn.woff2' ) . ') format("woff2-variations"),url(' . esc_url( DARVAZEH_URL . 'assets/fonts/vazirmatn.woff2' ) . ') format("woff2");font-weight:100 900;font-display:swap}' );
		wp_add_inline_script( 'darvazeh-app', 'window.DVZ=' . wp_json_encode( self::data() ) . ';', 'before' );
	}

	public static function render(): void {
		echo '<div class="dvz-root" id="dvz-app" dir="rtl"><div class="dvz-boot"><span></span></div></div>';
		echo '<noscript><p>' . esc_html__( 'برای تنظیمات «دروازه» جاوااسکریپت لازم است.', 'darvazeh' ) . '</p></noscript>';
	}

	/** دادهٔ اولیهٔ اپ */
	public static function data(): array {
		$gateways = [];
		foreach ( Registry::all() as $id => $gateway ) {
			$fields = [];
			foreach ( $gateway->fields() as $key => $field ) {
				$fields[] = [
					'key'      => $key,
					'label'    => $field['label'],
					'type'     => $field['type'],
					'desc'     => $field['desc'] ?? '',
					'optional' => ! empty( $field['optional'] ),
				];
			}
			$gateways[] = [
				'id'      => $id,
				'label'   => $gateway->label(),
				'site'    => $gateway->site(),
				'mode'    => $gateway->mode(),
				'style'   => $gateway->param_style(),
				'slots'   => $gateway->slots(),
				'hint'    => $gateway->params_hint(),
				'help'    => $gateway->params_help(),
				'syntax'  => [ $gateway->placeholder( 'NAME', 0 ), $gateway->placeholder( 'NAME', 1 ) ],
				'check'   => self::has_check( $gateway ),
				'family'  => self::family( $gateway ),
				'fields'  => $fields,
			];
		}

		$flags  = [ 'welcome_register' => 'welcome_register', 'welcome_login' => 'welcome_login', 'admin_new_user' => 'admin_notify' ];
		$events = [];
		foreach ( Events::all() as $id => $meta ) {
			$events[] = [
				'id'    => $id,
				'label' => $meta['label'],
				'otp'   => $meta['otp'],
				'flag'  => $flags[ $id ] ?? '',
			];
		}

		$user = wp_get_current_user();
		$vars = Events::vars( '09121234567', $user, [ 'code' => '48215' ] );
		$variables = [];
		foreach ( Events::variables() as $key => $label ) {
			$variables[] = [ 'key' => $key, 'label' => $label, 'sample' => (string) ( $vars[ $key ] ?? '' ) ];
		}

		$pages = [];
		foreach ( get_pages( [ 'sort_column' => 'menu_order,post_title', 'number' => 300 ] ) as $page ) {
			$pages[] = [ 'id' => (int) $page->ID, 'title' => get_the_title( $page ), 'url' => get_permalink( $page ) ];
		}

		// بازه و پیش‌فرض عددها از همان طرح‌واره‌ای که سرور با آن پاک‌سازی می‌کند
		$schema = [];
		foreach ( Auth_Settings::schema() as $key => $rule ) {
			$schema[ $key ] = array_intersect_key( $rule, array_flip( [ 'type', 'default', 'min', 'max', 'choices' ] ) );
		}

		$roles = [];
		foreach ( wp_roles()->get_names() as $role => $label ) {
			if ( 'administrator' !== $role ) {
				$roles[] = [ 'id' => $role, 'label' => translate_user_role( $label ) ];
			}
		}

		return array_merge(
			Api::state(),
			[
				'rest'      => esc_url_raw( rest_url( Api::NS . '/admin/' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'version'   => DARVAZEH_VERSION,
				'gateways'  => $gateways,
				'events'    => $events,
				'variables' => $variables,
				'schema'    => $schema,
				'front'     => self::front(),
				'elementor' => did_action( 'elementor/loaded' ) > 0,
				'privacyUrl' => (string) get_privacy_policy_url(),
				'budget'    => Budget::today(),
				'cdn'       => Ip::unconfigured_cdn(),
				'pages'     => $pages,
				'roles'     => $roles,
				'woo'       => class_exists( 'WooCommerce' ),
				'logDays'   => Log::days(),
				'site'      => [ 'name' => $vars['site_name'], 'url' => home_url( '/' ) ],
				'me'        => [ 'phone' => (string) get_user_meta( $user->ID, 'billing_phone', true ) ],
			]
		);
	}

	/** دارایی‌های فرم سایت برای iframe پیش‌نمایش (همان فایل‌هایی که کاربر می‌گیرد) */
	private static function front(): array {
		return [
			'css'    => DARVAZEH_URL . 'assets/front/darvazeh.css?ver=' . DARVAZEH_VERSION,
			'js'     => DARVAZEH_URL . 'assets/front/darvazeh.js?ver=' . DARVAZEH_VERSION,
			'font'   => Front_Assets::font_face(),
			'config' => [ 'api' => '' ] + Front_Assets::config(),
		];
	}

	private static function has_check( $gateway ): bool {
		try {
			$method = new \ReflectionMethod( $gateway, 'check' );
			return \Darvazeh\Sms\Gateway::class !== $method->getDeclaringClass()->getName();
		} catch ( \ReflectionException $e ) {
			return false;
		}
	}

	/** خانوادهٔ فنی سامانه (برای برچسب «بر پایهٔ IPPanel») */
	private static function family( $gateway ): string {
		$class = get_class( $gateway );
		return \Darvazeh\Sms\Gateways\Ippanel::class === $class ? 'IPPanel' : '';
	}
}
