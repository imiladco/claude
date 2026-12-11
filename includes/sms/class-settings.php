<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات پیامک (گزینهٔ darvazeh_sms):
 *
 *   gateway   سامانهٔ اصلی
 *   backup    سامانهٔ پشتیبان (برای «ارسال دوباره» و وقتی اصلی خطا داد)
 *   failover  اگر اصلی خطا داد، همان لحظه با پشتیبان فرستاده شود
 *   gateways  [شناسه => [فیلدهای اتصال..., events => [رویداد => pattern|params|text]]]
 *
 * هر سامانه تنظیمات خودش را نگه می‌دارد تا جابه‌جایی بین آن‌ها چیزی را پاک نکند.
 */
final class Settings {

	public const OPTION = 'darvazeh_sms';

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

	/** تنظیمات یک سامانه با پیش‌فرض فیلدها */
	public static function gateway( string $id ): array {
		$gateway = Registry::get( $id );
		$saved   = self::get()['gateways'][ $id ] ?? [];
		$saved   = is_array( $saved ) ? $saved : [];
		$config  = [];

		if ( $gateway ) {
			foreach ( $gateway->fields() as $key => $field ) {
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

	/** پاک‌سازی ورودی فرم مدیریت */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? wp_unslash( $input ) : [];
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

			$prev  = (array) ( $old['gateways'][ $id ] ?? [] );
			$clean = [];
			foreach ( $gateway->fields() as $key => $field ) {
				$value = isset( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : '';
				if ( 'checkbox' === $field['type'] ) {
					$clean[ $key ] = '' === $value ? '' : '1';
				} elseif ( 'secret' === $field['type'] && self::KEEP === $value ) {
					$clean[ $key ] = (string) ( $prev[ $key ] ?? '' );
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
