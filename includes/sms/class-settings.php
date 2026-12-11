<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات پیامک.
 *
 *   darvazeh_sms      سامانهٔ اصلی و پشتیبان، الگوها و فیلدهای غیرمحرمانه
 *   darvazeh_secrets  فقط کلیدها و رمزهای سامانه‌ها؛ هرگز به مرورگر فرستاده
 *                     نمی‌شود، در خروجی تنظیمات نیست و قابل جایگزینی با ثابت
 *                     wp-config است:
 *                       define( 'DARVAZEH_SECRET_KAVENEGAR_API_KEY', '…' );
 *
 * هر دو بدون autoload؛ صفحه‌های سایت که فرم ورود ندارند هزینه‌ای نمی‌دهند.
 * هر سامانه تنظیمات خودش را نگه می‌دارد تا جابه‌جایی بین آن‌ها چیزی را پاک نکند.
 */
final class Settings {

	public const OPTION  = 'darvazeh_sms';
	public const SECRETS = 'darvazeh_secrets';

	/** رازها در فرم نمایش داده نمی‌شوند؛ خالی گذاشتن یعنی «تغییر نده» */
	public const KEEP = '';

	public static function get(): array {
		$saved = get_option( self::OPTION, [] );
		$saved = is_array( $saved ) ? $saved : [];

		return array_merge(
			[
				'gateway'  => '',
				'backup'   => '',
				'failover' => '1',
				'gateways' => [],
			],
			$saved
		);
	}

	/** نام ثابت wp-config برای یک راز */
	public static function constant( string $id, string $field ): string {
		return 'DARVAZEH_SECRET_' . strtoupper( preg_replace( '/[^a-z0-9]+/i', '_', $id . '_' . $field ) );
	}

	/** راز از wp-config تعریف شده؟ (پیشخوان آن را فقط‌خواندنی نشان می‌دهد) */
	public static function managed( string $id, string $field ): bool {
		return defined( self::constant( $id, $field ) );
	}

	/** @return array<string,array<string,string>> */
	public static function secrets(): array {
		$saved = get_option( self::SECRETS, [] );
		return is_array( $saved ) ? $saved : [];
	}

	/** تنظیمات یک سامانه با پیش‌فرض فیلدها */
	public static function gateway( string $id ): array {
		$gateway = Registry::get( $id );
		$saved   = self::get()['gateways'][ $id ] ?? [];
		$saved   = is_array( $saved ) ? $saved : [];
		$config  = [];

		if ( $gateway ) {
			$secrets = self::secrets()[ $id ] ?? [];
			foreach ( $gateway->fields() as $key => $field ) {
				if ( 'secret' === $field['type'] ) {
					$const          = self::constant( $id, $key );
					$config[ $key ] = defined( $const ) ? (string) constant( $const ) : (string) ( $secrets[ $key ] ?? '' );
					continue;
				}
				$config[ $key ] = isset( $saved[ $key ] ) ? (string) $saved[ $key ] : (string) ( $field['default'] ?? '' );
			}
		}

		$config['events'] = [];
		foreach ( array_keys( Events::all() ) as $event ) {
			$row                        = (array) ( $saved['events'][ $event ] ?? [] );
			$config['events'][ $event ] = [
				'pattern' => (string) ( $row['pattern'] ?? '' ),
				'params'  => (string) ( $row['params'] ?? '' ),
				'text'    => (string) ( $row['text'] ?? '' ),
			];
		}

		return $config;
	}

	/** رویداد برای این سامانه پیکربندی شده؟ */
	public static function event_ready( string $id, string $event ): bool {
		$gateway = Registry::get( $id );
		if ( ! $gateway ) {
			return false;
		}
		$config = self::gateway( $id );
		$row    = $config['events'][ $event ] ?? [];

		if ( Gateway::TEXT === $gateway->mode() ) {
			// پارس‌گرین با سرویس OTP برای کدها متن لازم ندارد
			if ( ! empty( $config['otp_service'] ) && ! empty( Events::all()[ $event ]['otp'] ) ) {
				return true;
			}
			return '' !== trim( $row['text'] ?? '' );
		}

		return '' !== trim( $row['pattern'] ?? '' );
	}

	/**
	 * رازهای فرم را با رازهای ذخیره‌شده ادغام می‌کند (خالی یعنی «تغییر نده»).
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function sanitize_secrets( $input ): array {
		$input = is_array( $input ) ? $input : [];
		$out   = self::secrets();
		foreach ( (array) ( $input['gateways'] ?? [] ) as $id => $row ) {
			$gateway = Registry::get( (string) $id );
			if ( ! $gateway || ! is_array( $row ) ) {
				continue;
			}
			foreach ( $gateway->fields() as $key => $field ) {
				if ( 'secret' !== $field['type'] || self::managed( (string) $id, $key ) ) {
					continue;
				}
				$value = isset( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : self::KEEP;
				if ( self::KEEP !== $value ) {
					// کلیدها ASCII هستند؛ نویسهٔ کنترلی یا فاصله از کپی اشتباه می‌آید
					$out[ $id ][ $key ] = preg_replace( '/[\x00-\x1F\x7F]/', '', $value );
				}
			}
		}
		return $out;
	}

	/**
	 * نسخهٔ ۰٫۲ رازها را کنار بقیهٔ تنظیمات و با autoload نگه می‌داشت:
	 * جدا کردن و خاموش کردن autoload. تکرارش بی‌خطر است.
	 */
	public static function migrate(): void {
		global $wpdb;
		$saved   = get_option( self::OPTION, [] );
		$secrets = self::secrets();
		if ( is_array( $saved ) && ! empty( $saved['gateways'] ) ) {
			foreach ( (array) $saved['gateways'] as $id => $row ) {
				$gateway = Registry::get( (string) $id );
				if ( ! $gateway || ! is_array( $row ) ) {
					continue;
				}
				foreach ( $gateway->fields() as $key => $field ) {
					if ( 'secret' === $field['type'] && isset( $row[ $key ] ) ) {
						if ( '' !== (string) $row[ $key ] && empty( $secrets[ $id ][ $key ] ) ) {
							$secrets[ $id ][ $key ] = (string) $row[ $key ];
						}
						unset( $saved['gateways'][ $id ][ $key ] );
					}
				}
			}
			update_option( self::SECRETS, $secrets, false );
			update_option( self::OPTION, $saved, false );
		}
		foreach ( [ self::OPTION, self::SECRETS, \Darvazeh\Auth\Settings::OPTION ] as $name ) {
			$wpdb->update( $wpdb->options, [ 'autoload' => 'no' ], [ 'option_name' => $name ] );
		}
		wp_cache_delete( 'alloptions', 'options' );
	}

	public static function save( array $input ): void {
		update_option( self::OPTION, self::sanitize( $input ), false );
		update_option( self::SECRETS, self::sanitize_secrets( $input ), false );
	}

	/** پاک‌سازی ورودی فرم مدیریت (بدون رازها) */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : [];
		$old   = self::get();
		$ids   = array_keys( Registry::all() );

		$out = [
			'gateway'  => in_array( $input['gateway'] ?? '', $ids, true ) ? $input['gateway'] : '',
			'backup'   => in_array( $input['backup'] ?? '', $ids, true ) ? $input['backup'] : '',
			'failover' => empty( $input['failover'] ) ? '' : '1',
			'gateways' => is_array( $old['gateways'] ) ? $old['gateways'] : [],
		];
		if ( $out['backup'] === $out['gateway'] ) {
			$out['backup'] = '';
		}

		foreach ( (array) ( $input['gateways'] ?? [] ) as $id => $row ) {
			$gateway = Registry::get( (string) $id );
			if ( ! $gateway || ! is_array( $row ) ) {
				continue;
			}

			$clean = [];
			foreach ( $gateway->fields() as $key => $field ) {
				$value = isset( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : '';
				if ( 'secret' === $field['type'] ) {
					continue;
				} elseif ( 'checkbox' === $field['type'] ) {
					$clean[ $key ] = '' === $value ? '' : '1';
				} elseif ( 'number' === $field['type'] ) {
					$clean[ $key ] = '' === $value ? '' : (string) absint( $value );
				} else {
					$clean[ $key ] = sanitize_text_field( $value );
				}
			}

			$clean['events'] = [];
			foreach ( array_keys( Events::all() ) as $event ) {
				$e                          = (array) ( $row['events'][ $event ] ?? [] );
				$clean['events'][ $event ] = [
					'pattern' => sanitize_text_field( (string) ( $e['pattern'] ?? '' ) ),
					'params'  => sanitize_textarea_field( (string) ( $e['params'] ?? '' ) ),
					'text'    => sanitize_textarea_field( (string) ( $e['text'] ?? '' ) ),
				];
			}

			$out['gateways'][ $id ] = $clean;
		}

		return $out;
	}
}
