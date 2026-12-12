<?php
namespace Darban;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سیم‌کشی افزونه. منطق در Auth (ورود)، Sms (سامانه‌ها) و Admin (پیشخوان) است.
 *
 * API عمومی برای افزونه‌ها/ویجت‌های دیگر:
 *   \Darban\Auth\Flow::start( $phone ) …         مرحله‌های ورود
 *   \Darban\Auth\Rest::url( 'start' )            نشانی REST برای فرم‌ها
 *   \Darban\Sms\Sender::send( $event, $phone, $vars )  ارسال پیامک
 *   \Darban\Plugin::ready()                       آمادهٔ ورود با پیامک است؟
 *   \Darban\Data\Phones::phone( $user_id )         شمارهٔ تأییدشدهٔ کاربر
 */
final class Plugin {

	/** @var bool */
	private static $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', [ self::class, 'textdomain' ] );
		Data\Legacy::hook();
		Data\Schema::hook();
		add_action( 'admin_init', [ self::class, 'retire_old_copy' ] );
		Data\Phones::hook();
		Support\Ip::hook();
		add_action( 'darban_weekly', [ self::class, 'maintenance' ] );
		add_filter( 'cron_schedules', [ self::class, 'schedules' ] );
		Auth\Rest::hook();
		Admin\Api::hook();
		Admin\Font::hook();
		Front\Assets::hook();
		Front\Shortcode::hook();
		Front\Block::hook();
		Front\Login_Page::hook();
		Elementor\Module::hook();
		Woo\Integration::hook();
		Support\Privacy::hook();
		Support\Health::hook();

		if ( is_admin() ) {
			Admin\Page::hook();
		}

		do_action( 'darban_loaded' );
	}

	public static function activate( $network_wide = false ): void {
		if ( is_multisite() && $network_wide ) {
			foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $id ) {
				switch_to_blog( (int) $id );
				Data\Schema::install();
				restore_current_blog();
			}
		} else {
			Data\Schema::install();
		}
		if ( ! wp_next_scheduled( 'darban_weekly' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'darban_weekly' );
		}
	}

	/** نسخهٔ قدیمی با نام «دروازه» هم‌زمان فعال نماند؛ دو فرم و دو ارسال پیامک نمی‌خواهیم */
	public static function retire_old_copy(): void {
		if ( defined( 'DARVAZEH_FILE' ) && current_user_can( 'activate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			deactivate_plugins( plugin_basename( (string) constant( 'DARVAZEH_FILE' ) ), true );
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'darban_weekly' );
	}

	/** وردپرس ۶٫۲ زمان‌بندی هفتگی را دارد؛ این فقط برای افزونه‌ای است که حذفش کرده باشد */
	public static function schedules( array $schedules ): array {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = [ 'interval' => WEEK_IN_SECONDS, 'display' => 'Once Weekly' ];
		}
		return $schedules;
	}

	/** پاک‌سازی دوره‌ای؛ اصل پاک‌سازی تنبل و روی نوشتن‌های خود افزونه است */
	public static function maintenance(): void {
		if ( Data\Schema::installed() ) {
			Data\Tokens::prune();
			Sms\Log::prune();
		}
	}

	public static function textdomain(): void {
		load_plugin_textdomain( 'darban', false, dirname( plugin_basename( DARBAN_FILE ) ) . '/languages' );
	}

	/**
	 * کمبودهای راه‌اندازی (برای نمایش در پیشخوان و تصمیم ویجت‌ها).
	 *
	 * @return string[] خالی یعنی آماده
	 */
	public static function problems(): array {
		$out      = [];
		if ( ! Data\Schema::installed() ) {
			return [ __( 'جدول‌های دربان ساخته نشده‌اند؛ میزبان اجازهٔ ساخت جدول نمی‌دهد یا ارتقا هنوز اجرا نشده. تا رفع این مشکل ورود با پیامک خاموش است.', 'darban' ) ];
		}
		$settings = Sms\Settings::get();
		$id       = (string) $settings['gateway'];
		$gateway  = Sms\Registry::get( $id );

		if ( ! $gateway ) {
			return [ __( 'سامانهٔ پیامک اصلی انتخاب نشده است.', 'darban' ) ];
		}
		if ( ! $gateway->ready( Sms\Settings::gateway( $id ) ) ) {
			/* translators: %s: gateway */
			$out[] = sprintf( __( 'اطلاعات اتصال «%s» کامل نیست.', 'darban' ), $gateway->label() );
		}

		$needed = [ Sms\Events::LOGIN_OTP, Sms\Events::REGISTER_OTP ];
		if ( 'code' !== Auth\Settings::get( 'login_method' ) ) {
			$needed[] = Sms\Events::RESET_OTP;
		}
		foreach ( [ 'welcome_register' => Sms\Events::WELCOME_REGISTER, 'welcome_login' => Sms\Events::WELCOME_LOGIN, 'admin_notify' => Sms\Events::ADMIN_NEW_USER ] as $flag => $event ) {
			if ( Auth\Settings::on( $flag ) ) {
				$needed[] = $event;
			}
		}
		foreach ( $needed as $event ) {
			if ( ! Sms\Settings::event_ready( $id, $event ) ) {
				/* translators: %s: SMS event */
				$out[] = sprintf( __( 'پیامک «%s» تنظیم نشده است.', 'darban' ), Sms\Events::all()[ $event ]['label'] );
			}
		}
		if ( Auth\Settings::on( 'admin_notify' ) && '' === (string) Auth\Settings::get( 'admin_phone' ) ) {
			$out[] = __( 'شمارهٔ مدیر برای اطلاع ثبت‌نام وارد نشده است.', 'darban' );
		}

		return $out;
	}

	public static function ready(): bool {
		return ! self::problems();
	}
}
