<?php
namespace Darban\Support;

use Darban\Admin\Page;
use Darban\Auth\Budget;
use Darban\Auth\Policy;
use Darban\Auth\Settings;
use Darban\Data\Phones;
use Darban\Data\Schema;
use Darban\Plugin;
use Darban\Sms\Registry;
use Darban\Sms\Settings as Sms_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سلامت سایت (ابزارها ← سلامت سایت): بررسی‌ها و اطلاعات اشکال‌زدایی.
 * هر بررسی یک کار مشخص پیشنهاد می‌دهد و به همان بخش تنظیمات می‌رود.
 */
final class Health {

	public static function hook(): void {
		add_filter( 'site_status_tests', [ self::class, 'tests' ] );
		add_filter( 'debug_information', [ self::class, 'debug' ] );
	}

	public static function tests( array $tests ): array {
		foreach ( [ 'ready', 'cdn', 'https', 'budget', 'cron' ] as $name ) {
			$tests['direct'][ 'darban_' . $name ] = [
				'label' => __( 'دربان', 'darban' ),
				'test'  => [ self::class, 'test_' . $name ],
			];
		}
		return $tests;
	}

	private static function result( string $id, string $status, string $label, string $description, string $section = '' ): array {
		$actions = '' !== $section && class_exists( Page::class )
			? sprintf( '<p><a href="%s">%s</a></p>', esc_url( Page::url( $section ) ), esc_html__( 'رفتن به تنظیمات دربان', 'darban' ) )
			: '';
		return [
			'label'       => $label,
			'status'      => $status, // good | recommended | critical
			'badge'       => [ 'label' => __( 'ورود با پیامک', 'darban' ), 'color' => 'good' === $status ? 'blue' : ( 'critical' === $status ? 'red' : 'orange' ) ],
			'description' => '<p>' . $description . '</p>',
			'actions'     => $actions,
			'test'        => 'darban_' . $id,
		];
	}

	public static function test_ready(): array {
		$problems = Plugin::problems();
		if ( ! $problems ) {
			return self::result( 'ready', 'good', __( 'ورود با پیامک آماده است', 'darban' ), esc_html__( 'سامانهٔ پیامک و پیامک‌های لازم تنظیم شده‌اند.', 'darban' ) );
		}
		$list = '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $problems ) ) . '</li></ul>';
		return self::result( 'ready', 'critical', __( 'ورود با پیامک کامل تنظیم نشده است', 'darban' ), esc_html__( 'تا رفع این موارد، کاربران کد دریافت نمی‌کنند:', 'darban' ) . '</p>' . $list . '<p>', 'gateways' );
	}

	public static function test_cdn(): array {
		$cdn = Ip::unconfigured_cdn();
		if ( '' === $cdn ) {
			return self::result( 'cdn', 'good', __( 'IP واقعی کاربران درست خوانده می‌شود', 'darban' ), esc_html__( 'محدودیت‌های هر شبکه روی IP واقعی بازدیدکننده اعمال می‌شود.', 'darban' ) );
		}
		$name = 'cloudflare' === $cdn ? __( 'کلودفلر', 'darban' ) : __( 'ابر آروان', 'darban' );
		/* translators: %s: CDN name */
		return self::result( 'cdn', 'critical', sprintf( __( 'سایت پشت %s است ولی دربان نمی‌داند', 'darban' ), $name ), esc_html__( 'همهٔ درخواست‌ها با IP سرورهای CDN می‌رسند؛ محدودیت هر شبکه یا همه را با هم می‌بندد یا بی‌اثر است. در «امنیت» CDN را انتخاب کنید.', 'darban' ), 'security' );
	}

	public static function test_https(): array {
		if ( is_ssl() || 0 === strpos( home_url(), 'https://' ) ) {
			return self::result( 'https', 'good', __( 'فرم ورود روی HTTPS است', 'darban' ), esc_html__( 'کد و کوکی ورود رمزگذاری‌شده جابه‌جا می‌شوند.', 'darban' ) );
		}
		return self::result( 'https', 'critical', __( 'فرم ورود بدون HTTPS است', 'darban' ), esc_html__( 'کد تأیید و کوکی ورود روی شبکه قابل شنود است. گواهی SSL را فعال کنید.', 'darban' ) );
	}

	public static function test_budget(): array {
		if ( ! Schema::installed() ) {
			return self::result( 'budget', 'good', __( 'سقف روزانهٔ پیامک', 'darban' ), '' );
		}
		$today = Budget::today();
		$share = $today['limit'] ? $today['register'] / $today['limit'] : 0;
		/* translators: 1: used, 2: limit */
		$usage = sprintf( __( 'امروز %1$d کد ثبت‌نام از سقف %2$d فرستاده شده است.', 'darban' ), $today['register'], $today['limit'] );
		if ( $share < .8 ) {
			return self::result( 'budget', 'good', __( 'مصرف پیامک امروز عادی است', 'darban' ), esc_html( $usage ) );
		}
		return self::result( 'budget', 'recommended', __( 'مصرف پیامک ثبت‌نام نزدیک سقف روزانه است', 'darban' ), esc_html( $usage . ' ' . __( 'اگر کمپین دارید سقف را بالا ببرید؛ اگر نه، ممکن است ربات‌ها پیامک‌پمپاژ کنند.', 'darban' ) ), 'security' );
	}

	public static function test_cron(): array {
		if ( wp_next_scheduled( 'darban_weekly' ) ) {
			return self::result( 'cron', 'good', __( 'پاک‌سازی هفتگی دربان زمان‌بندی شده است', 'darban' ), esc_html__( 'کدهای منقضی و گزارش‌های قدیمی خودکار پاک می‌شوند.', 'darban' ) );
		}
		return self::result( 'cron', 'recommended', __( 'پاک‌سازی هفتگی دربان زمان‌بندی نشده است', 'darban' ), esc_html__( 'افزونه را یک بار غیرفعال و دوباره فعال کنید.', 'darban' ) );
	}

	public static function debug( array $info ): array {
		$sms     = Sms_Settings::get();
		$gateway = Registry::get( (string) $sms['gateway'] );
		$fields  = [
			'version'  => [ 'label' => __( 'نسخه', 'darban' ), 'value' => DARBAN_VERSION ],
			'schema'   => [ 'label' => __( 'جدول‌ها', 'darban' ), 'value' => Schema::installed() ? 'v' . Schema::VERSION : __( 'ساخته نشده', 'darban' ) ],
			'gateway'  => [ 'label' => __( 'سامانهٔ پیامک', 'darban' ), 'value' => $gateway ? $gateway->label() : '—' ],
			'method'   => [ 'label' => __( 'روش ورود', 'darban' ), 'value' => (string) Settings::get( 'login_method' ) ],
			'staff'    => [ 'label' => __( 'ورود حساب‌های مدیریتی', 'darban' ), 'value' => (string) Settings::get( 'staff_login' ) ],
			'proxy'    => [ 'label' => 'CDN', 'value' => (string) Settings::get( 'proxy' ) ],
			'policy'   => [ 'label' => __( 'قواعد کد', 'darban' ), 'value' => sprintf( 'length=%d ttl=%d tries=%d cooldowns=%s', Policy::get( 'length' ), Policy::get( 'ttl' ), Policy::get( 'tries' ), implode( '/', Policy::cooldowns() ) ) ],
			'phones'   => [ 'label' => __( 'شماره‌های متصل', 'darban' ), 'value' => Schema::installed() ? Phones::count() : 0, 'private' => true ],
			'woo'      => [ 'label' => __( 'ووکامرس', 'darban' ), 'value' => class_exists( 'WooCommerce' ) ? (string) Settings::get( 'woo_checkout' ) : '—' ],
		];
		$info['darban'] = [ 'label' => __( 'دربان', 'darban' ), 'fields' => $fields ];
		return $info;
	}
}
