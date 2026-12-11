<?php
namespace Darvazeh\Admin;

use Darvazeh\Auth\Phone;
use Darvazeh\Auth\Settings as Auth_Settings;
use Darvazeh\Sms\Registry;
use Darvazeh\Sms\Settings as Sms_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * انتقال تنظیمات از افزونهٔ «احراز».
 *
 * شناسهٔ سامانه‌ها، نام فیلدهای اتصال و قالب متغیرها (code و
 * «نام‌در‌سامانه=متغیر» و متن با [var]) در هر دو یکی است، پس انتقال
 * بی‌کم‌وکاست است. نتیجه فقط به فرم برمی‌گردد؛ مدیر بررسی و ذخیره می‌کند.
 */
final class Ehraz {

	private const EVENTS = [
		'login_otp_sms'         => 'login_otp',
		'register_otp_sms'      => 'register_otp',
		'reset_pass_otp_sms'    => 'reset_otp',
		'register_welcome_sms'  => 'welcome_register',
		'login_welcome_sms'     => 'welcome_login',
		'user_registration_sms' => 'admin_new_user',
	];

	public static function available(): bool {
		return is_array( get_option( 'eh_sms' ) );
	}

	/**
	 * @return array{sms:array,auth:array,summary:string[]}|null
	 */
	public static function import( array $sms, array $auth ): ?array {
		$main = get_option( 'eh_sms' );
		if ( ! is_array( $main ) ) {
			return null;
		}
		$summary = [];
		$ids     = array_keys( Registry::all() );

		foreach ( $ids as $id ) {
			$old = get_option( 'eh_sms_' . $id );
			if ( ! is_array( $old ) ) {
				continue;
			}
			$gateway = Registry::get( $id );
			$row     = (array) ( $sms['gateways'][ $id ] ?? [] );
			foreach ( array_keys( $gateway->fields() ) as $key ) {
				if ( isset( $old[ $key ] ) && '' !== (string) $old[ $key ] ) {
					$row[ $key ] = (string) $old[ $key ];
				}
			}
			foreach ( self::EVENTS as $from => $to ) {
				$row['events'][ $to ] = [
					'pattern' => (string) ( $old[ $from . '_id' ] ?? '' ),
					'params'  => (string) ( $old[ $from ] ?? '' ),
					'text'    => (string) ( $old[ $from ] ?? '' ),
				];
			}
			$sms['gateways'][ $id ] = $row;
			$summary[]              = $gateway->label();
		}

		if ( in_array( $main['provider'] ?? '', $ids, true ) ) {
			$sms['gateway'] = $main['provider'];
		}
		if ( ! empty( $main['enable_auxiliary_provider'] ) && in_array( $main['auxiliary_provider'] ?? '', $ids, true ) && $main['auxiliary_provider'] !== $sms['gateway'] ) {
			$sms['backup'] = $main['auxiliary_provider'];
		}

		$general = (array) get_option( 'eh_general_options', [] );
		if ( ! empty( $general['code_char_num'] ) ) {
			$auth['code_length'] = (int) $general['code_char_num'];
		}
		if ( ! empty( $general['expire_date'] ) ) {
			$auth['code_ttl']     = (int) $general['expire_date'];
			$auth['resend_after'] = min( (int) $general['expire_date'], 120 );
		}
		if ( ! empty( $general['admin_phone'] ) && '' !== Phone::normalize( (string) $general['admin_phone'] ) ) {
			$auth['admin_phone'] = Phone::local( Phone::normalize( (string) $general['admin_phone'] ) );
		}

		$login = (array) get_option( 'eh_login_options', [] );
		$map   = [ 'code' => 'code', 'pass' => 'password', 'both' => 'both' ];
		if ( isset( $map[ $login['phone_login_method'] ?? '' ] ) ) {
			$auth['login_method'] = $map[ $login['phone_login_method'] ];
		}
		if ( isset( $map[ $login['phone_login_priority'] ?? '' ] ) && 'both' !== $login['phone_login_priority'] ) {
			$auth['priority'] = $map[ $login['phone_login_priority'] ];
		}
		$auth['welcome_login'] = empty( $login['login_welcome'] ) ? '' : '1';

		$register                 = (array) get_option( 'eh_register_options', [] );
		$auth['welcome_register'] = empty( $register['welcome_sms'] ) ? '' : '1';
		$auth['admin_notify']     = empty( $register['user_reg_sms'] ) ? '' : '1';

		$fields = (array) ( get_option( 'eh_sms_register_fields_options', [] )['fields'] ?? [] );
		$names  = [ 'first_name' => 'first_name', 'last_name' => 'last_name', 'user_email' => 'email', 'user_pass' => 'password' ];
		foreach ( $fields as $field ) {
			$name = $names[ $field['name'] ?? '' ] ?? '';
			if ( '' !== $name ) {
				$auth[ 'reg_' . $name ] = empty( $field['display'] ) ? 'off' : ( empty( $field['required'] ) ? 'optional' : 'required' );
			}
		}

		return [ 'sms' => $sms, 'auth' => $auth, 'summary' => $summary ];
	}
}
