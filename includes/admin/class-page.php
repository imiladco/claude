<?php
namespace Darvazeh\Admin;

use Darvazeh\Auth\Phone;
use Darvazeh\Auth\Settings as Auth_Settings;
use Darvazeh\Plugin;
use Darvazeh\Sms\Events;
use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Log;
use Darvazeh\Sms\Registry;
use Darvazeh\Sms\Sender;
use Darvazeh\Sms\Settings as Sms_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیشخوان: «دروازه» با سه زبانه — پیامک، ورود و ثبت‌نام، گزارش ارسال.
 *
 * - بالای صفحه وضعیت راه‌اندازی با فهرست دقیق کمبودها.
 * - فقط فیلدهای سامانهٔ اصلی/پشتیبانِ انتخاب‌شده نمایش داده می‌شود.
 * - کنار هر پیامک نشان آماده/ناقص؛ ارسال آزمایشی با نمایش پاسخ خام سامانه.
 * - رمزها هرگز در صفحه چاپ نمی‌شوند؛ خالی گذاشتن یعنی بدون تغییر.
 */
final class Page {

	public const SLUG = 'darvazeh';
	public const CAP  = 'manage_options';

	public static function hook(): void {
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_init', [ self::class, 'settings' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'assets' ] );
		add_action( 'wp_ajax_darvazeh_sms_test', [ self::class, 'ajax_test' ] );
		add_action( 'admin_post_darvazeh_clear_log', [ self::class, 'clear_log' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( DARVAZEH_FILE ), [ self::class, 'action_links' ] );
	}

	public static function url( string $tab = 'sms' ): string {
		return admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $tab );
	}

	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'تنظیمات', 'darvazeh' ) . '</a>' );
		return $links;
	}

	public static function menu(): void {
		add_menu_page( __( 'دروازه', 'darvazeh' ), __( 'دروازه', 'darvazeh' ), self::CAP, self::SLUG, [ self::class, 'render' ], 'dashicons-smartphone', 71 );
	}

	public static function settings(): void {
		register_setting( 'darvazeh_sms', Sms_Settings::OPTION, [ 'type' => 'array', 'sanitize_callback' => [ Sms_Settings::class, 'sanitize' ] ] );
		register_setting( 'darvazeh_auth', Auth_Settings::OPTION, [ 'type' => 'array', 'sanitize_callback' => [ Auth_Settings::class, 'sanitize' ] ] );
	}

	public static function assets( string $hook ): void {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'darvazeh-admin', DARVAZEH_URL . 'assets/admin.css', [], DARVAZEH_VERSION );
		wp_enqueue_script( 'darvazeh-admin', DARVAZEH_URL . 'assets/admin.js', [], DARVAZEH_VERSION, true );
		wp_localize_script(
			'darvazeh-admin',
			'darvazehAdmin',
			[
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'darvazeh_sms_test' ),
				'i18n'  => [
					'sending' => __( 'در حال ارسال…', 'darvazeh' ),
					'dirty'   => __( 'تغییرات ذخیره نشده‌اند؛ ارسال آزمایشی با تنظیمات ذخیره‌شده انجام می‌شود. اول «ذخیره» را بزنید.', 'darvazeh' ),
					'phone'   => __( 'شمارهٔ موبایل گیرنده را وارد کنید.', 'darvazeh' ),
					'failed'  => __( 'درخواست انجام نشد.', 'darvazeh' ),
				],
			]
		);
	}

	/* ---------------- صفحه ---------------- */

	public static function render(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'sms'; // phpcs:ignore WordPress.Security.NonceVerification
		$tabs = [
			'sms'   => __( 'سامانهٔ پیامک', 'darvazeh' ),
			'login' => __( 'ورود و ثبت‌نام', 'darvazeh' ),
			'log'   => __( 'گزارش ارسال', 'darvazeh' ),
		];
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'sms';

		echo '<div class="wrap dvz">';
		echo '<h1 class="dvz-title">' . esc_html__( 'دروازه', 'darvazeh' ) . ' <span>' . esc_html__( 'ورود و ثبت‌نام با پیامک', 'darvazeh' ) . '</span></h1>';
		settings_errors();
		self::status();

		echo '<nav class="nav-tab-wrapper dvz-tabs">';
		foreach ( $tabs as $key => $label ) {
			printf( '<a href="%s" class="nav-tab%s">%s</a>', esc_url( self::url( $key ) ), $key === $tab ? ' nav-tab-active' : '', esc_html( $label ) );
		}
		echo '</nav>';

		if ( 'login' === $tab ) {
			self::tab_login();
		} elseif ( 'log' === $tab ) {
			self::tab_log();
		} else {
			self::tab_sms();
		}
		echo '</div>';
	}

	private static function status(): void {
		$problems = Plugin::problems();
		if ( ! $problems ) {
			echo '<div class="dvz-status is-ok"><span class="dashicons dashicons-yes-alt"></span> ' . esc_html__( 'آماده است: ورود و ثبت‌نام با پیامک کار می‌کند.', 'darvazeh' ) . '</div>';
			return;
		}
		echo '<div class="dvz-status is-warn"><span class="dashicons dashicons-warning"></span><div><strong>' . esc_html__( 'برای راه‌اندازی کامل این موارد مانده است:', 'darvazeh' ) . '</strong><ul>';
		foreach ( $problems as $problem ) {
			echo '<li>' . esc_html( $problem ) . '</li>';
		}
		echo '</ul></div></div>';
	}

	/* ---------------- زبانهٔ پیامک ---------------- */

	private static function tab_sms(): void {
		$settings = Sms_Settings::get();
		$name     = Sms_Settings::OPTION;
		$all      = Registry::all();

		echo '<form method="post" action="options.php" class="dvz-form" data-dvz-form>';
		settings_fields( 'darvazeh_sms' );

		echo '<div class="dvz-card"><h2>' . esc_html__( 'انتخاب سامانه', 'darvazeh' ) . '</h2><div class="dvz-grid">';
		self::select( $name . '[gateway]', __( 'سامانهٔ اصلی', 'darvazeh' ), $settings['gateway'], [ '' => __( '— انتخاب کنید —', 'darvazeh' ) ] + self::labels( $all ), __( 'همهٔ پیامک‌ها با این سامانه فرستاده می‌شود.', 'darvazeh' ), 'data-dvz-primary' );
		self::select( $name . '[backup]', __( 'سامانهٔ پشتیبان (اختیاری)', 'darvazeh' ), $settings['backup'], [ '' => __( 'ندارد', 'darvazeh' ) ] + self::labels( $all ), __( 'دکمهٔ «ارسال دوباره» کد را از این سامانه می‌فرستد تا اگر اولی نرسید، کاربر معطل نماند.', 'darvazeh' ), 'data-dvz-backup' );
		echo '</div>';
		self::checkbox( $name . '[failover]', __( 'اگر سامانهٔ اصلی خطا داد، همان لحظه با پشتیبان فرستاده شود', 'darvazeh' ), ! empty( $settings['failover'] ) );
		echo '</div>';

		foreach ( $all as $id => $gateway ) {
			self::gateway_card( $gateway, Sms_Settings::gateway( $id ), $settings );
		}

		echo '<p class="dvz-empty" data-dvz-empty>' . esc_html__( 'برای دیدن تنظیمات، سامانهٔ اصلی را انتخاب کنید.', 'darvazeh' ) . '</p>';
		self::variables_help();
		submit_button( __( 'ذخیرهٔ تنظیمات پیامک', 'darvazeh' ) );
		echo '</form>';
	}

	private static function gateway_card( Gateway $gateway, array $config, array $settings ): void {
		$id   = $gateway->id();
		$base = Sms_Settings::OPTION . '[gateways][' . $id . ']';
		$role = $id === $settings['gateway'] ? __( 'اصلی', 'darvazeh' ) : ( $id === $settings['backup'] ? __( 'پشتیبان', 'darvazeh' ) : '' );

		printf( '<section class="dvz-card dvz-gw" data-dvz-gw="%s">', esc_attr( $id ) );
		printf( '<h2>%s <span class="dvz-role" data-dvz-role>%s</span></h2>', esc_html( $gateway->label() ), esc_html( $role ) );

		echo '<h3>' . esc_html__( 'اتصال', 'darvazeh' ) . '</h3><div class="dvz-grid">';
		foreach ( $gateway->fields() as $key => $field ) {
			$fname = $base . '[' . $key . ']';
			if ( 'checkbox' === $field['type'] ) {
				echo '<div class="dvz-span">';
				self::checkbox( $fname, $field['label'], ! empty( $config[ $key ] ), $field['desc'] ?? '' );
				echo '</div>';
			} elseif ( 'secret' === $field['type'] ) {
				$has = '' !== (string) $config[ $key ];
				self::input( $fname, $field['label'], '', 'password', $field['desc'] ?? '', $has ? __( '•••••••• ذخیره شده — برای تغییر بنویسید', 'darvazeh' ) : '', 'autocomplete="new-password"' );
			} else {
				self::input( $fname, $field['label'], (string) $config[ $key ], 'number' === $field['type'] ? 'number' : 'text', $field['desc'] ?? '', '', 'dir="ltr"' );
			}
		}
		echo '</div>';

		$text = Gateway::TEXT === $gateway->mode();
		echo '<h3>' . esc_html__( 'پیامک‌ها', 'darvazeh' ) . '</h3>';
		echo '<p class="description">' . esc_html( $text ? __( 'متن هر پیامک را بنویسید و متغیرها را داخل [ ] بگذارید؛ مثلاً: کد ورود شما [code] — [site_name]', 'darvazeh' ) : __( 'برای هر پیامک یک الگو (پترن) در پنل سامانه بسازید و پس از تأیید، کد الگو را اینجا وارد کنید.', 'darvazeh' ) . ' ' . $gateway->params_help() ) . '</p>';

		$groups = [ 'otp' => [], 'notice' => [] ];
		foreach ( Events::all() as $event => $meta ) {
			$groups[ $meta['otp'] ? 'otp' : 'notice' ][ $event ] = $meta;
		}
		self::events_table( $gateway, $config, $groups['otp'], $base, $text );

		// پیامک‌های اطلاع‌رسانی اختیاری‌اند: بسته، مگر یکی‌شان تنظیم شده باشد
		$open = false;
		foreach ( array_keys( $groups['notice'] ) as $event ) {
			$open = $open || Sms_Settings::event_ready( $id, $event );
		}
		echo '<details class="dvz-more"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html__( 'پیامک‌های اطلاع‌رسانی (اختیاری)', 'darvazeh' ) . '</summary>';
		self::events_table( $gateway, $config, $groups['notice'], $base, $text );
		echo '</details>';

		// ارسال آزمایشی
		echo '<div class="dvz-test" data-dvz-test="' . esc_attr( $id ) . '"><strong>' . esc_html__( 'ارسال آزمایشی', 'darvazeh' ) . '</strong>';
		echo '<input type="tel" dir="ltr" placeholder="09xxxxxxxxx" data-dvz-test-phone>';
		echo '<select data-dvz-test-event>';
		foreach ( Events::all() as $event => $meta ) {
			printf( '<option value="%s">%s</option>', esc_attr( $event ), esc_html( $meta['label'] ) );
		}
		echo '</select><button type="button" class="button" data-dvz-test-send>' . esc_html__( 'بفرست', 'darvazeh' ) . '</button>';
		echo '<div class="dvz-test-out" data-dvz-test-out hidden></div></div>';

		echo '</section>';
	}

	private static function events_table( Gateway $gateway, array $config, array $events, string $base, bool $text ): void {
		$id = $gateway->id();
		echo '<table class="dvz-events"><tbody>';
		foreach ( $events as $event => $meta ) {
			$row   = $config['events'][ $event ];
			$ready = Sms_Settings::event_ready( $id, $event );
			$ename = $base . '[events][' . $event . ']';
			echo '<tr><th scope="row">' . esc_html( $meta['label'] );
			printf( '<span class="dvz-badge %s">%s</span></th><td>', $ready ? 'is-ok' : 'is-off', esc_html( $ready ? __( 'آماده', 'darvazeh' ) : __( 'تنظیم نشده', 'darvazeh' ) ) );
			if ( $text ) {
				$hint = ( $meta['otp'] && ! empty( $config['otp_service'] ) ) ? __( 'با سرویس OTP فرستاده می‌شود؛ متن لازم نیست.', 'darvazeh' ) : '';
				printf(
					'<textarea name="%s" rows="2" placeholder="%s">%s</textarea>%s',
					esc_attr( $ename . '[text]' ),
					esc_attr( $meta['otp'] ? __( 'کد تأیید شما: [code]', 'darvazeh' ) : __( '[first_name] عزیز، به [site_name] خوش آمدید.', 'darvazeh' ) ),
					esc_textarea( $row['text'] ),
					$hint ? '<p class="description">' . esc_html( $hint ) . '</p>' : ''
				);
			} else {
				echo '<div class="dvz-pair">';
				printf( '<label><span>%s</span><input type="text" dir="ltr" name="%s" value="%s"></label>', esc_html__( 'کد الگو', 'darvazeh' ), esc_attr( $ename . '[pattern]' ), esc_attr( $row['pattern'] ) );
				printf(
					'<label><span>%s</span><textarea dir="ltr" rows="2" name="%s" placeholder="%s">%s</textarea></label>',
					esc_html__( 'متغیرها (هر کدام یک خط)', 'darvazeh' ),
					esc_attr( $ename . '[params]' ),
					esc_attr( $meta['otp'] ? $gateway->params_hint() : 'first_name' ),
					esc_textarea( $row['params'] )
				);
				echo '</div>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function variables_help(): void {
		echo '<details class="dvz-card dvz-vars"><summary>' . esc_html__( 'متغیرهای قابل استفاده در پیامک‌ها', 'darvazeh' ) . '</summary><table>';
		foreach ( Events::variables() as $var => $label ) {
			printf( '<tr><td><code>%s</code></td><td>%s</td></tr>', esc_html( $var ), esc_html( $label ) );
		}
		echo '</table></details>';
	}

	/* ---------------- زبانهٔ ورود ---------------- */

	private static function tab_login(): void {
		$s    = Auth_Settings::all();
		$name = Auth_Settings::OPTION;

		echo '<form method="post" action="options.php" class="dvz-form" data-dvz-form>';
		settings_fields( 'darvazeh_auth' );

		echo '<div class="dvz-card"><h2>' . esc_html__( 'روش ورود', 'darvazeh' ) . '</h2>';
		self::radios(
			$name . '[login_method]',
			$s['login_method'],
			[
				'code'     => [ __( 'فقط کد پیامکی', 'darvazeh' ), __( 'ساده‌ترین تجربه؛ کاربر رمز لازم ندارد.', 'darvazeh' ) ],
				'password' => [ __( 'رمز عبور', 'darvazeh' ), __( 'کاربر ثبت‌شده با رمز وارد می‌شود؛ ثبت‌نام و بازیابی رمز با کد.', 'darvazeh' ) ],
				'both'     => [ __( 'هر دو', 'darvazeh' ), __( 'کاربر می‌تواند بین کد و رمز جابه‌جا شود.', 'darvazeh' ) ],
			],
			'data-dvz-method'
		);
		echo '<div data-dvz-show="method:both">';
		self::select( $name . '[priority]', __( 'برای کاربر ثبت‌شده اول چه چیزی نشان داده شود؟', 'darvazeh' ), $s['priority'], [ 'code' => __( 'کد پیامکی', 'darvazeh' ), 'password' => __( 'رمز عبور', 'darvazeh' ) ] );
		echo '</div>';
		self::select( $name . '[remember]', __( 'مرا به خاطر بسپار', 'darvazeh' ), $s['remember'], [ 'always' => __( 'همیشه (۱۴ روز)', 'darvazeh' ), 'checkbox' => __( 'به انتخاب کاربر', 'darvazeh' ), 'never' => __( 'هرگز (تا بستن مرورگر)', 'darvazeh' ) ] );
		echo '</div>';

		echo '<div class="dvz-card"><h2>' . esc_html__( 'کد تأیید و امنیت', 'darvazeh' ) . '</h2><div class="dvz-grid">';
		self::number( $name . '[code_length]', __( 'تعداد رقم کد', 'darvazeh' ), $s['code_length'], 'code_length', __( 'رقم', 'darvazeh' ) );
		self::number( $name . '[code_ttl]', __( 'اعتبار کد', 'darvazeh' ), $s['code_ttl'], 'code_ttl', __( 'ثانیه', 'darvazeh' ) );
		self::number( $name . '[resend_after]', __( 'فاصلهٔ ارسال دوباره', 'darvazeh' ), $s['resend_after'], 'resend_after', __( 'ثانیه', 'darvazeh' ) );
		self::number( $name . '[max_tries]', __( 'دفعات مجاز ورود کد اشتباه', 'darvazeh' ), $s['max_tries'], 'max_tries', __( 'بار؛ سپس کد باطل می‌شود', 'darvazeh' ) );
		self::number( $name . '[phone_hourly]', __( 'سقف ارسال به هر شماره', 'darvazeh' ), $s['phone_hourly'], 'phone_hourly', __( 'پیامک در ساعت', 'darvazeh' ) );
		self::number( $name . '[ip_hourly]', __( 'سقف ارسال از هر IP', 'darvazeh' ), $s['ip_hourly'], 'ip_hourly', __( 'پیامک در ساعت', 'darvazeh' ) );
		self::number( $name . '[lock_fails]', __( 'قفل پس از تلاش ناموفق', 'darvazeh' ), $s['lock_fails'], 'lock_fails', __( 'بار در ۱۵ دقیقه (کد یا رمز)', 'darvazeh' ) );
		echo '</div><p class="description">' . esc_html__( 'سقف‌ها جلوی پیامک‌بمباران و خالی شدن اعتبار پنل را می‌گیرند. عددها بازهٔ امن دارند و خارج از آن ذخیره نمی‌شوند.', 'darvazeh' ) . '</p></div>';

		echo '<div class="dvz-card"><h2>' . esc_html__( 'ثبت‌نام', 'darvazeh' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'اگر همهٔ فیلدها «نمایش داده نشود» باشند، کاربر جدید بلافاصله پس از تأیید کد ساخته و وارد می‌شود. در غیر این صورت یک مرحلهٔ کوتاه تکمیل اطلاعات دارد.', 'darvazeh' ) . '</p>';
		echo '<table class="dvz-fields"><tbody>';
		foreach ( [ 'first_name' => __( 'نام', 'darvazeh' ), 'last_name' => __( 'نام خانوادگی', 'darvazeh' ), 'email' => __( 'ایمیل', 'darvazeh' ), 'password' => __( 'رمز عبور', 'darvazeh' ) ] as $field => $label ) {
			echo '<tr><th>' . esc_html( $label ) . '</th><td>';
			self::segmented( $name . '[reg_' . $field . ']', $s[ 'reg_' . $field ], [ 'off' => __( 'نمایش داده نشود', 'darvazeh' ), 'optional' => __( 'اختیاری', 'darvazeh' ), 'required' => __( 'الزامی', 'darvazeh' ) ] );
			echo '</td></tr>';
		}
		echo '</tbody></table><div class="dvz-grid">';
		self::select( $name . '[username]', __( 'نام کاربری حساب جدید', 'darvazeh' ), $s['username'], [ 'phone' => __( 'شمارهٔ موبایل (09…)', 'darvazeh' ), 'random' => __( 'تصادفی (user_…)', 'darvazeh' ) ] );
		$roles = [ '' => class_exists( 'WooCommerce' ) ? __( 'خودکار (مشتری ووکامرس)', 'darvazeh' ) : __( 'خودکار (نقش پیش‌فرض سایت)', 'darvazeh' ) ];
		foreach ( wp_roles()->get_names() as $role => $label ) {
			if ( 'administrator' !== $role ) {
				$roles[ $role ] = translate_user_role( $label );
			}
		}
		self::select( $name . '[role]', __( 'نقش کاربر جدید', 'darvazeh' ), $s['role'], $roles );
		self::input( $name . '[redirect_register]', __( 'انتقال پس از ثبت‌نام (اختیاری)', 'darvazeh' ), $s['redirect_register'], 'url', __( 'خالی: همان صفحه بماند.', 'darvazeh' ), 'https://', 'dir="ltr"' );
		self::input( $name . '[redirect_login]', __( 'انتقال پس از ورود (اختیاری)', 'darvazeh' ), $s['redirect_login'], 'url', __( 'خالی: همان صفحه بماند.', 'darvazeh' ), 'https://', 'dir="ltr"' );
		echo '</div></div>';

		echo '<div class="dvz-card"><h2>' . esc_html__( 'پیامک‌های اطلاع‌رسانی', 'darvazeh' ) . '</h2>';
		self::checkbox( $name . '[welcome_register]', __( 'پیامک خوش‌آمد پس از ثبت‌نام', 'darvazeh' ), ! empty( $s['welcome_register'] ) );
		self::checkbox( $name . '[welcome_login]', __( 'پیامک اطلاع ورود به حساب', 'darvazeh' ), ! empty( $s['welcome_login'] ) );
		self::checkbox( $name . '[admin_notify]', __( 'اطلاع ثبت‌نام کاربر جدید به مدیر', 'darvazeh' ), ! empty( $s['admin_notify'] ), '', 'data-dvz-admin-notify' );
		echo '<div data-dvz-show="admin-notify">';
		self::input( $name . '[admin_phone]', __( 'شمارهٔ موبایل مدیر', 'darvazeh' ), '' !== $s['admin_phone'] ? Phone::local( $s['admin_phone'] ) : '', 'tel', '', '09xxxxxxxxx', 'dir="ltr"' );
		echo '</div></div>';

		echo '<div class="dvz-card"><h2>' . esc_html__( 'کاربران قبلی سایت', 'darvazeh' ) . '</h2>';
		self::checkbox( $name . '[legacy_keys]', __( 'شمارهٔ ذخیره‌شده در ووکامرس و افزونه‌های دیگر هم شناخته شود', 'darvazeh' ), ! empty( $s['legacy_keys'] ), __( 'مشتری قدیمی با همان شماره‌ای که در سفارش‌ها یا افزونهٔ قبلی (دیجیتس، احراز…) داشته وارد حساب خودش می‌شود، نه حساب تازه. پس از اولین ورود، شماره تأییدشده ثبت می‌شود.', 'darvazeh' ) );
		self::textarea( $name . '[extra_keys]', __( 'کلید متاهای دیگر شماره (اختیاری)', 'darvazeh' ), $s['extra_keys'], __( 'هر کدام در یک خط؛ اگر شماره را با کلید دیگری ذخیره کرده‌اید.', 'darvazeh' ) );
		if ( class_exists( 'WooCommerce' ) ) {
			self::checkbox( $name . '[woo_sync]', __( 'شماره و نام در اطلاعات صورت‌حساب ووکامرس هم ثبت شود', 'darvazeh' ), ! empty( $s['woo_sync'] ) );
		} else {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name . '[woo_sync]' ), esc_attr( $s['woo_sync'] ) );
		}
		echo '</div>';

		echo '<div class="dvz-card"><h2>' . esc_html__( 'حذف افزونه', 'darvazeh' ) . '</h2>';
		self::checkbox( $name . '[delete_data]', __( 'هنگام حذف افزونه، همهٔ تنظیمات و گزارش‌ها پاک شود', 'darvazeh' ), ! empty( $s['delete_data'] ), __( 'شمارهٔ تأییدشدهٔ کاربران نگه داشته می‌شود.', 'darvazeh' ) );
		echo '</div>';

		submit_button( __( 'ذخیرهٔ تنظیمات ورود', 'darvazeh' ) );
		echo '</form>';
	}

	/* ---------------- زبانهٔ گزارش ---------------- */

	private static function tab_log(): void {
		$list   = Log::all();
		$events = Events::all();
		$all    = Registry::all();

		echo '<div class="dvz-card"><h2>' . esc_html__( 'آخرین ارسال‌ها', 'darvazeh' ) . '</h2>';
		/* translators: %d: count */
		echo '<p class="description">' . esc_html( sprintf( __( '%d ارسال آخر نگه داشته می‌شود. کد تأیید ذخیره نمی‌شود و شماره‌ها نیمه‌پنهان هستند.', 'darvazeh' ), Log::LIMIT ) ) . '</p>';

		if ( ! $list ) {
			echo '<p>' . esc_html__( 'هنوز پیامکی فرستاده نشده است.', 'darvazeh' ) . '</p></div>';
			return;
		}

		echo '<table class="widefat striped dvz-log"><thead><tr><th>' . esc_html__( 'زمان', 'darvazeh' ) . '</th><th>' . esc_html__( 'پیامک', 'darvazeh' ) . '</th><th>' . esc_html__( 'گیرنده', 'darvazeh' ) . '</th><th>' . esc_html__( 'سامانه', 'darvazeh' ) . '</th><th>' . esc_html__( 'نتیجه', 'darvazeh' ) . '</th></tr></thead><tbody>';
		foreach ( $list as $row ) {
			$gw = isset( $all[ $row['g'] ] ) ? $all[ $row['g'] ]->label() : ( '' !== $row['g'] ? $row['g'] : '—' );
			echo '<tr>';
			echo '<td>' . esc_html( wp_date( 'Y/m/d H:i:s', (int) $row['t'] ) ) . '</td>';
			echo '<td>' . esc_html( $events[ $row['e'] ]['label'] ?? $row['e'] ) . '</td>';
			echo '<td dir="ltr">' . esc_html( $row['p'] ) . '</td>';
			echo '<td>' . esc_html( $gw ) . ( ! empty( $row['b'] ) ? ' <span class="dvz-badge">' . esc_html__( 'پشتیبان', 'darvazeh' ) . '</span>' : '' ) . '</td>';
			if ( $row['ok'] ) {
				echo '<td><span class="dvz-badge is-ok">' . esc_html__( 'ارسال شد', 'darvazeh' ) . '</span></td>';
			} else {
				echo '<td><span class="dvz-badge is-bad">' . esc_html__( 'خطا', 'darvazeh' ) . '</span> ' . esc_html( $row['m'] );
				if ( '' !== (string) $row['r'] ) {
					echo '<details><summary>' . esc_html__( 'پاسخ سامانه', 'darvazeh' ) . '</summary><code dir="ltr">' . esc_html( $row['r'] ) . '</code></details>';
				}
				echo '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="dvz-clear">';
		wp_nonce_field( 'darvazeh_clear_log' );
		echo '<input type="hidden" name="action" value="darvazeh_clear_log"><button class="button">' . esc_html__( 'پاک کردن گزارش', 'darvazeh' ) . '</button></form></div>';
	}

	public static function clear_log(): void {
		if ( ! current_user_can( self::CAP ) || ! check_admin_referer( 'darvazeh_clear_log' ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'darvazeh' ), 403 );
		}
		Log::clear();
		wp_safe_redirect( self::url( 'log' ) );
		exit;
	}

	/* ---------------- ارسال آزمایشی ---------------- */

	public static function ajax_test(): void {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( 'darvazeh_sms_test', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'دسترسی ندارید.', 'darvazeh' ) ], 403 );
		}

		$id    = isset( $_POST['gateway'] ) ? sanitize_key( wp_unslash( $_POST['gateway'] ) ) : '';
		$event = isset( $_POST['event'] ) ? sanitize_key( wp_unslash( $_POST['event'] ) ) : '';
		$phone = Phone::normalize( isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );

		if ( '' === $phone ) {
			wp_send_json_error( [ 'message' => __( 'شمارهٔ موبایل معتبر نیست.', 'darvazeh' ) ] );
		}
		if ( ! isset( Events::all()[ $event ] ) || ! Registry::get( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'درخواست نامعتبر است.', 'darvazeh' ) ] );
		}

		$user   = wp_get_current_user();
		$vars   = Events::vars( Phone::local( $phone ), $user, [ 'code' => (string) random_int( 10 ** ( Auth_Settings::int( 'code_length' ) - 1 ), 10 ** Auth_Settings::int( 'code_length' ) - 1 ) ] );
		$result = Sender::via( $id, $event, Phone::local( $phone ), $vars );
		Log::add( $event, Phone::local( $phone ), $result );

		$payload = [ 'message' => $result->message, 'raw' => $result->raw, 'code' => $result->code ];
		if ( $result->ok ) {
			/* translators: %s: test code */
			$payload['message'] = sprintf( __( 'ارسال شد. کد آزمایشی: %s', 'darvazeh' ), $vars['code'] );
			wp_send_json_success( $payload );
		}
		wp_send_json_error( $payload );
	}

	/* ---------------- اجزای فرم ---------------- */

	private static function labels( array $gateways ): array {
		$out = [];
		foreach ( $gateways as $id => $gateway ) {
			$out[ $id ] = $gateway->label();
		}
		return $out;
	}

	private static function select( string $name, string $label, string $value, array $options, string $desc = '', string $attr = '' ): void {
		printf( '<label class="dvz-field"><span class="dvz-label">%s</span><select name="%s" %s>', esc_html( $label ), esc_attr( $name ), $attr ); // phpcs:ignore WordPress.Security.EscapeOutput -- $attr is a fixed literal.
		foreach ( $options as $key => $text ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $key ), selected( (string) $key, $value, false ), esc_html( $text ) );
		}
		echo '</select>' . ( $desc ? '<small>' . esc_html( $desc ) . '</small>' : '' ) . '</label>';
	}

	private static function input( string $name, string $label, string $value, string $type = 'text', string $desc = '', string $placeholder = '', string $attr = '' ): void {
		printf(
			'<label class="dvz-field"><span class="dvz-label">%s</span><input type="%s" name="%s" value="%s" placeholder="%s" %s>%s</label>',
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
			$attr, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed literal.
			$desc ? '<small>' . esc_html( $desc ) . '</small>' : ''
		);
	}

	private static function number( string $name, string $label, $value, string $key, string $unit ): void {
		$rule = Auth_Settings::NUMBERS[ $key ];
		printf(
			'<label class="dvz-field"><span class="dvz-label">%s</span><span class="dvz-unit"><input type="number" name="%s" value="%d" min="%d" max="%d" dir="ltr"><em>%s</em></span><small>%s</small></label>',
			esc_html( $label ),
			esc_attr( $name ),
			(int) $value,
			(int) $rule[1],
			(int) $rule[2],
			esc_html( $unit ),
			/* translators: 1: min, 2: max, 3: default */
			esc_html( sprintf( __( 'بین %1$d تا %2$d — پیش‌فرض %3$d', 'darvazeh' ), $rule[1], $rule[2], $rule[0] ) )
		);
	}

	private static function textarea( string $name, string $label, string $value, string $desc = '' ): void {
		printf( '<label class="dvz-field"><span class="dvz-label">%s</span><textarea name="%s" rows="3" dir="ltr">%s</textarea>%s</label>', esc_html( $label ), esc_attr( $name ), esc_textarea( $value ), $desc ? '<small>' . esc_html( $desc ) . '</small>' : '' );
	}

	private static function checkbox( string $name, string $label, bool $checked, string $desc = '', string $attr = '' ): void {
		printf(
			'<label class="dvz-check"><input type="hidden" name="%1$s" value=""><input type="checkbox" name="%1$s" value="1"%2$s %3$s><span>%4$s%5$s</span></label>',
			esc_attr( $name ),
			checked( $checked, true, false ),
			$attr, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed literal.
			esc_html( $label ),
			$desc ? '<small>' . esc_html( $desc ) . '</small>' : ''
		);
	}

	private static function radios( string $name, string $value, array $options, string $attr = '' ): void {
		echo '<div class="dvz-radios" ' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed literal.
		foreach ( $options as $key => $texts ) {
			printf( '<label><input type="radio" name="%s" value="%s"%s><strong>%s</strong><small>%s</small></label>', esc_attr( $name ), esc_attr( $key ), checked( $key, $value, false ), esc_html( $texts[0] ), esc_html( $texts[1] ) );
		}
		echo '</div>';
	}

	private static function segmented( string $name, string $value, array $options ): void {
		echo '<div class="dvz-seg">';
		foreach ( $options as $key => $text ) {
			printf( '<label><input type="radio" name="%s" value="%s"%s><span>%s</span></label>', esc_attr( $name ), esc_attr( $key ), checked( $key, $value, false ), esc_html( $text ) );
		}
		echo '</div>';
	}
}
