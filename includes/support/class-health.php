<?php
namespace Darvazeh\Support;

use Darvazeh\Admin\Page;
use Darvazeh\Auth\Budget;
use Darvazeh\Auth\Policy;
use Darvazeh\Auth\Settings;
use Darvazeh\Data\Phones;
use Darvazeh\Data\Schema;
use Darvazeh\Plugin;
use Darvazeh\Sms\Registry;
use Darvazeh\Sms\Settings as Sms_Settings;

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
			$tests['direct'][ 'darvazeh_' . $name ] = [
				'label' => __( 'دروازه', 'darvazeh' ),
				'test'  => [ self::class, 'test_' . $name ],
			];
		}
		return $tests;
	}

	private static function result( string $id, string $status, string $label, string $description, string $section = '' ): array {
		$actions = '' !== $section && class_exists( Page::class )
			? sprintf( '<p><a href="%s">%s</a></p>', esc_url( Page::url( $section ) ), esc_html__( 'رفتن به تنظیمات دروازه', 'darvazeh' ) )
			: '';
		return [
			'label'       => $label,
			'status'      => $status, // good | recommended | critical
			'badge'       => [ 'label' => __( 'ورود با پیامک', 'darvazeh' ), 'color' => 'good' === $status ? 'blue' : ( 'critical' === $status ? 'red' : 'orange' ) ],
			'description' => '<p>' . $description . '</p>',
			'actions'     => $actions,
			'test'        => 'darvazeh_' . $id,
		];
	}

	public static function test_ready(): array {
		$problems = Plugin::problems();
		if ( ! $problems ) {
			return self::result( 'ready', 'good', __( 'ورود با پیامک آماده است', 'darvazeh' ), esc_html__( 'سامانهٔ پیامک و پیامک‌های لازم تنظیم شده‌اند.', 'darvazeh' ) );
		}
		$list = '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $problems ) ) . '</li></ul>';
		return self::result( 'ready', 'critical', __( 'ورود با پیامک کامل تنظیم نشده است', 'darvazeh' ), esc_html__( 'تا رفع این موارد، کاربران کد دریافت نمی‌کنند:', 'darvazeh' ) . '</p>' . $list . '<p>', 'gateways' );
	}

	public static function test_cdn(): array {
		$cdn = Ip::unconfigured_cdn();
		if ( '' === $cdn ) {
			return self::result( 'cdn', 'good', __( 'IP واقعی کاربران درست خوانده می‌شود', 'darvazeh' ), esc_html__( 'محدودیت‌های هر شبکه روی IP واقعی بازدیدکننده اعمال می‌شود.', 'darvazeh' ) );
		}
		$name = 'cloudflare' === $cdn ? __( 'کلودفلر', 'darvazeh' ) : __( 'ابر آروان', 'darvazeh' );
		/* translators: %s: CDN name */
		return self::result( 'cdn', 'critical', sprintf( __( 'سایت پشت %s است ولی دروازه نمی‌داند', 'darvazeh' ), $name ), esc_html__( 'همهٔ درخواست‌ها با IP سرورهای CDN می‌رسند؛ محدودیت هر شبکه یا همه را با هم می‌بندد یا بی‌اثر است. در «امنیت» CDN را انتخاب کنید.', 'darvazeh' ), 'security' );
	}

	public static function test_https(): array {
		if ( is_ssl() || 0 === strpos( home_url(), 'https://' ) ) {
			return self::result( 'https', 'good', __( 'فرم ورود روی HTTPS است', 'darvazeh' ), esc_html__( 'کد و کوکی ورود رمزگذاری‌شده جابه‌جا می‌شوند.', 'darvazeh' ) );
		}
		return self::result( 'https', 'critical', __( 'فرم ورود بدون HTTPS است', 'darvazeh' ), esc_html__( 'کد تأیید و کوکی ورود روی شبکه قابل شنود است. گواهی SSL را فعال کنید.', 'darvazeh' ) );
	}

	public static function test_budget(): array {
		if ( ! Schema::installed() ) {
			return self::result( 'budget', 'good', __( 'سقف روزانهٔ پیامک', 'darvazeh' ), '' );
		}
		$today = Budget::today();
		$share = $today['limit'] ? $today['register'] / $today['limit'] : 0;
		/* translators: 1: used, 2: limit */
		$usage = sprintf( __( 'امروز %1$d کد ثبت‌نام از سقف %2$d فرستاده شده است.', 'darvazeh' ), $today['register'], $today['limit'] );
		if ( $share < .8 ) {
			return self::result( 'budget', 'good', __( 'مصرف پیامک امروز عادی است', 'darvazeh' ), esc_html( $usage ) );
		}
		return self::result( 'budget', 'recommended', __( 'مصرف پیامک ثبت‌نام نزدیک سقف روزانه است', 'darvazeh' ), esc_html( $usage . ' ' . __( 'اگر کمپین دارید سقف را بالا ببرید؛ اگر نه، ممکن است ربات‌ها پیامک‌پمپاژ کنند.', 'darvazeh' ) ), 'security' );
	}

	public static function test_cron(): array {
		if ( wp_next_scheduled( 'darvazeh_weekly' ) ) {
			return self::result( 'cron', 'good', __( 'پاک‌سازی هفتگی دروازه زمان‌بندی شده است', 'darvazeh' ), esc_html__( 'کدهای منقضی و گزارش‌های قدیمی خودکار پاک می‌شوند.', 'darvazeh' ) );
		}
		return self::result( 'cron', 'recommended', __( 'پاک‌سازی هفتگی دروازه زمان‌بندی نشده است', 'darvazeh' ), esc_html__( 'افزونه را یک بار غیرفعال و دوباره فعال کنید.', 'darvazeh' ) );
	}

	public static function debug( array $info ): array {
		$sms     = Sms_Settings::get();
		$gateway = Registry::get( (string) $sms['gateway'] );
		$fields  = [
			'version'  => [ 'label' => __( 'نسخه', 'darvazeh' ), 'value' => DARVAZEH_VERSION ],
			'schema'   => [ 'label' => __( 'جدول‌ها', 'darvazeh' ), 'value' => Schema::installed() ? 'v' . Schema::VERSION : __( 'ساخته نشده', 'darvazeh' ) ],
			'gateway'  => [ 'label' => __( 'سامانهٔ پیامک', 'darvazeh' ), 'value' => $gateway ? $gateway->label() : '—' ],
			'method'   => [ 'label' => __( 'روش ورود', 'darvazeh' ), 'value' => (string) Settings::get( 'login_method' ) ],
			'staff'    => [ 'label' => __( 'ورود حساب‌های مدیریتی', 'darvazeh' ), 'value' => (string) Settings::get( 'staff_login' ) ],
			'proxy'    => [ 'label' => 'CDN', 'value' => (string) Settings::get( 'proxy' ) ],
			'policy'   => [ 'label' => __( 'قواعد کد', 'darvazeh' ), 'value' => sprintf( 'length=%d ttl=%d tries=%d cooldowns=%s', Policy::get( 'length' ), Policy::get( 'ttl' ), Policy::get( 'tries' ), implode( '/', Policy::cooldowns() ) ) ],
			'phones'   => [ 'label' => __( 'شماره‌های متصل', 'darvazeh' ), 'value' => Schema::installed() ? Phones::count() : 0, 'private' => true ],
			'woo'      => [ 'label' => __( 'ووکامرس', 'darvazeh' ), 'value' => class_exists( 'WooCommerce' ) ? (string) Settings::get( 'woo_checkout' ) : '—' ],
		];
		$info['darvazeh'] = [ 'label' => __( 'دروازه', 'darvazeh' ), 'fields' => $fields ];
		return $info;
	}
}
