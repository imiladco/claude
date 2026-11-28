<?php
namespace Tekto_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * خواندن کنترل‌های ریسپانسیو المنتور برای جاوااسکریپت (مثلاً سوایپر).
 *
 * دو دام که هرکدام قبلاً در الماسارا باگ ساخته بود:
 *  - مقدار تنظیم‌نشده «رشتهٔ خالی» است نه null؛ پس `?? ` هرگز به
 *    مقدار پشتیبان نمی‌رسد و (int) '' یعنی صفر — برای slidesPerView یعنی
 *    تقسیم بر صفر در سوایپر.
 *  - «تنظیم‌نشده» نباید به عدد تبدیل شود؛ null می‌ماند تا ارث ببرد.
 *
 * دستگاه‌ها از نقاط شکست فعال خودِ سایت خوانده می‌شوند (شامل نقاط سفارشی
 * مثل laptop یا mobile_extra)، نه عدد ثابت ۷۶۷/۱۰۲۴.
 */
final class Responsive {

	/**
	 * دستگاه‌های فعال از بزرگ به کوچک، با بیشینهٔ عرض هرکدام.
	 * desktop بیشینه ندارد (null). widescreen (کمینه‌دار) عمداً کنار
	 * گذاشته می‌شود و همان مقدار دسکتاپ را می‌گیرد.
	 *
	 * @return array<string,int|null>
	 */
	public static function devices(): array {
		$devices = [];

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->breakpoints ) ) {
			foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $name => $breakpoint ) {
				if ( 'max' === $breakpoint->get_direction() ) {
					$devices[ $name ] = (int) $breakpoint->get_value();
				}
			}
		}

		if ( ! $devices ) {
			$devices = [ 'tablet' => 1024, 'mobile' => 767 ];
		}

		arsort( $devices );

		return [ 'desktop' => null ] + $devices;
	}

	/** null یعنی تنظیم نشده؛ هم مقدار ساده و هم آرایهٔ SLIDER را می‌فهمد */
	public static function value( $raw ) {
		if ( is_array( $raw ) ) {
			$size = $raw['size'] ?? null;
			return ( '' !== $size && null !== $size ) ? $size : null;
		}

		return ( '' !== $raw && null !== $raw ) ? $raw : null;
	}

	/**
	 * مقدار هر دستگاه با ارث از دستگاه بزرگ‌تر.
	 *
	 * پیش‌فرض‌های هر دستگاه ($default آرایه‌ای، مثل tablet_default و
	 * mobile_default کنترل) باید همین‌جا اعمال شوند: در المنتور ۴ کنترل
	 * ریسپانسیو روی سرور فقط یک کنترل است و نسخه‌های تبلت/موبایل و
	 * پیش‌فرضشان فقط در ویرایشگر و CSS وجود دارند؛ پس تا کاربر مقدار موبایل را
	 * ذخیره نکرده، PHP هیچ کلید _mobile نمی‌بیند. ترتیب همان CSS المنتور است:
	 * مقدار ذخیره‌شدهٔ همان دستگاه، وگرنه پیش‌فرض همان دستگاه، وگرنه ارث.
	 *
	 * @param array<string,int|null> $devices خروجی devices()
	 * @param mixed|array<string,mixed> $default مقدار دسکتاپ، یا دستگاه => پیش‌فرض
	 * @return array<string,mixed>
	 */
	public static function resolve( array $settings, string $key, array $devices, $default = null, ?callable $cast = null ): array {
		$defaults = is_array( $default ) ? $default : [ 'desktop' => $default ];
		$out      = [];
		$previous = null;

		foreach ( array_keys( $devices ) as $device ) {
			$value    = self::value( $settings[ 'desktop' === $device ? $key : $key . '_' . $device ] ?? null );
			$value    = $value ?? ( $defaults[ $device ] ?? null );
			$previous = $value ?? $previous;
			$resolved = $previous;

			$out[ $device ] = ( null !== $resolved && null !== $cast ) ? $cast( $resolved ) : $resolved;
		}

		return $out;
	}

	/**
	 * پیکربندی هر دستگاه → breakpoints سوایپر (بر پایهٔ کمینهٔ عرض).
	 *
	 * کوچک‌ترین دستگاه پایه است؛ هر دستگاه بزرگ‌تر از «بیشینهٔ دستگاه
	 * کوچک‌تر + ۱» شروع می‌شود.
	 *
	 * @param array<string,array> $per_device  دستگاه => پارامترهای سوایپر
	 * @param array<string,int|null> $devices
	 * @return array{base:array,breakpoints:array<int,array>}
	 */
	public static function swiper_breakpoints( array $per_device, array $devices ): array {
		$names       = array_reverse( array_keys( $devices ) ); // کوچک به بزرگ
		$base        = $per_device[ $names[0] ] ?? [];
		$breakpoints = [];

		for ( $i = 1, $n = count( $names ); $i < $n; $i++ ) {
			$min                 = (int) $devices[ $names[ $i - 1 ] ] + 1;
			$breakpoints[ $min ] = $per_device[ $names[ $i ] ] ?? [];
		}

		return [ 'base' => $base, 'breakpoints' => $breakpoints ];
	}
}
