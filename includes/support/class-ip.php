<?php
namespace Darvazeh\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IP واقعی کاربر.
 *
 * پشت آروان یا کلودفلر، REMOTE_ADDR نشانی لبهٔ CDN است و همهٔ کاربران یک
 * منطقه یک IP دارند؛ محدودیت IP آن وقت یا کل سایت را می‌بندد یا بی‌اثر
 * است. سرآیند IP فقط وقتی باور می‌شود که خود درخواست از رنج همان CDN آمده
 * باشد؛ وگرنه هر کسی می‌تواند سرآیند را جعل کند.
 *
 *   none        فقط REMOTE_ADDR (پیش‌فرض؛ LiteSpeed با «Use Client IP in
 *               Header» خودش REMOTE_ADDR را درست می‌کند)
 *   cloudflare  CF-Connecting-IP از رنج‌های رسمی کلودفلر
 *   arvan       ar-real-ip از رنج‌های رسمی آروان (هفتگی از سایت آروان تازه می‌شود)
 *   custom      سرآیند و رنج‌های دلخواه مدیر
 *
 * IPv6 با پیشوند /64 شمرده می‌شود؛ هر مشترک یک /64 کامل دارد.
 */
final class Ip {

	public const CLOUDFLARE = [
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	];

	/** فهرست arvancloud.ir/fa/ips.txt (مهر ۱۴۰۵)؛ نسخهٔ تازه با Ip::refresh_arvan() */
	public const ARVAN = [
		'2.144.3.128/28', '37.32.16.0/27', '37.32.17.0/27', '37.32.18.0/27', '37.32.19.0/27',
		'78.157.36.112/28', '94.101.182.0/27', '94.101.183.0/28', '95.38.61.80/28', '178.131.120.48/28',
		'185.143.232.0/22', '185.215.232.0/22', '188.229.116.16/30', '193.24.119.0/29',
	];

	public const ARVAN_URL    = 'https://www.arvancloud.ir/en/ips.txt';
	public const ARVAN_OPTION = 'darvazeh_arvan_ranges';

	/** @var string|null */
	private static $cached = null;

	public static function hook(): void {
		add_action( 'darvazeh_weekly', [ self::class, 'refresh_arvan' ] );
	}

	/** @return array{mode:string,header:string,ranges:string[]} */
	public static function config(): array {
		$mode   = (string) \Darvazeh\Auth\Settings::get( 'proxy' );
		$header = '';
		$ranges = [];

		switch ( $mode ) {
			case 'cloudflare':
				$header = 'CF-Connecting-IP';
				$ranges = self::CLOUDFLARE;
				break;
			case 'arvan':
				$header = 'ar-real-ip';
				$saved  = get_option( self::ARVAN_OPTION );
				$ranges = is_array( $saved ) && ! empty( $saved['ranges'] ) ? $saved['ranges'] : self::ARVAN;
				break;
			case 'custom':
				$header = (string) \Darvazeh\Auth\Settings::get( 'proxy_header' );
				$ranges = preg_split( '/[\s,]+/', (string) \Darvazeh\Auth\Settings::get( 'proxy_ranges' ), -1, PREG_SPLIT_NO_EMPTY );
				break;
			default:
				$mode = 'none';
		}

		return (array) apply_filters( 'darvazeh_ip_config', [ 'mode' => $mode, 'header' => $header, 'ranges' => $ranges ] );
	}

	public static function client(): string {
		if ( null !== self::$cached ) {
			return self::$cached;
		}
		$remote = self::valid( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$ip     = $remote;
		$config = self::config();

		if ( 'none' !== $config['mode'] && '' !== $config['header'] && '' !== $remote && self::in_ranges( $remote, $config['ranges'] ) ) {
			$key   = 'HTTP_' . strtoupper( str_replace( '-', '_', $config['header'] ) );
			$value = (string) ( $_SERVER[ $key ] ?? '' );
			// X-Forwarded-For: نزدیک‌ترین نشانی به CDN آخرین نشانی است
			$parts   = array_map( 'trim', explode( ',', $value ) );
			$claimed = self::valid( (string) end( $parts ) );
			if ( '' !== $claimed ) {
				$ip = $claimed;
			}
		}

		$ip           = self::valid( (string) apply_filters( 'darvazeh_client_ip', $ip, $remote ) );
		self::$cached = '' !== $ip ? $ip : '0.0.0.0';
		return self::$cached;
	}

	/** شناسهٔ شمارش: IPv4 کامل، IPv6 با پیشوند /64 */
	public static function bucket( ?string $ip = null ): string {
		$ip  = $ip ?? self::client();
		$bin = @inet_pton( $ip );
		if ( false === $bin ) {
			return $ip;
		}
		if ( 16 === strlen( $bin ) ) {
			return inet_ntop( substr( $bin, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
		}
		return $ip;
	}

	/** REMOTE_ADDR در رنج CDN شناخته‌شده‌ای است ولی پیش‌تنظیم انتخاب نشده؟ (Site Health) */
	public static function unconfigured_cdn(): string {
		if ( 'none' !== self::config()['mode'] ) {
			return '';
		}
		$remote = self::valid( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		if ( '' === $remote ) {
			return '';
		}
		if ( self::in_ranges( $remote, self::CLOUDFLARE ) ) {
			return 'cloudflare';
		}
		$saved = get_option( self::ARVAN_OPTION );
		return self::in_ranges( $remote, is_array( $saved ) && ! empty( $saved['ranges'] ) ? $saved['ranges'] : self::ARVAN ) ? 'arvan' : '';
	}

	/** @param string[] $ranges */
	public static function in_ranges( string $ip, array $ranges ): bool {
		foreach ( $ranges as $range ) {
			if ( self::in_range( $ip, (string) $range ) ) {
				return true;
			}
		}
		return false;
	}

	public static function in_range( string $ip, string $range ): bool {
		[ $net, $bits ] = array_pad( explode( '/', trim( $range ), 2 ), 2, null );
		$ip_bin         = @inet_pton( $ip );
		$net_bin        = @inet_pton( (string) $net );
		if ( false === $ip_bin || false === $net_bin || strlen( $ip_bin ) !== strlen( $net_bin ) ) {
			return false;
		}
		$max  = strlen( $ip_bin ) * 8;
		$bits = null === $bits ? $max : max( 0, min( $max, (int) $bits ) );

		$whole = intdiv( $bits, 8 );
		if ( 0 !== strncmp( $ip_bin, $net_bin, $whole ) ) {
			return false;
		}
		$rest = $bits % 8;
		if ( 0 === $rest ) {
			return true;
		}
		$mask = 0xFF << ( 8 - $rest ) & 0xFF;
		return ( ord( $ip_bin[ $whole ] ) & $mask ) === ( ord( $net_bin[ $whole ] ) & $mask );
	}

	/** فهرست تازهٔ آروان؛ از سرور ایرانی در دسترس است. خطا یعنی همان فهرست قبلی */
	public static function refresh_arvan(): bool {
		if ( 'arvan' !== (string) \Darvazeh\Auth\Settings::get( 'proxy' ) ) {
			return false;
		}
		$response = wp_remote_get( self::ARVAN_URL, [ 'timeout' => 10 ] );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}
		$ranges = [];
		foreach ( preg_split( '/\s+/', (string) wp_remote_retrieve_body( $response ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			[ $net ] = explode( '/', $line );
			if ( false !== @inet_pton( $net ) ) {
				$ranges[] = $line;
			}
		}
		// فهرست خالی یا مشکوک (صفحهٔ خطا) جای فهرست سالم را نمی‌گیرد
		if ( count( $ranges ) < 3 ) {
			return false;
		}
		update_option( self::ARVAN_OPTION, [ 'ranges' => $ranges, 'at' => time() ], false );
		self::$cached = null;
		return true;
	}

	public static function reset(): void {
		self::$cached = null;
	}

	private static function valid( string $ip ): string {
		$ip = trim( $ip );
		return false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}
}
