<?php
namespace Darvazeh\Sms;

use Darvazeh\Sms\Gateways;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فهرست سامانه‌های پیامکی. شناسه‌ها همان شناسه‌های رایج افزونه‌های
 * ایرانی (مثل «احراز») است تا انتقال تنظیمات ساده باشد.
 */
final class Registry {

	/** @var array<string,Gateway>|null */
	private static $gateways = null;

	/** @return array<string,Gateway> */
	public static function all(): array {
		if ( null === self::$gateways ) {
			$list = [
				new Gateways\Payamak_Panel( 'melipayamak', __( 'ملی پیامک', 'darvazeh' ), 'https://www.melipayamak.com' ),
				new Gateways\Payamak_Panel( 'farapayamak', __( 'فراپیامک', 'darvazeh' ), 'https://farapayamak.ir' ),
				new Gateways\Sms_Ir( 'sms_ir', 'sms.ir', 'https://sms.ir' ),
				new Gateways\Ippanel_Edge( 'ippanel', __( 'IPPanel', 'darvazeh' ), 'https://ippanel.com' ),
				new Gateways\Ippanel( 'farazsms', __( 'فراز اس ام اس', 'darvazeh' ), 'https://farazsms.com' ),
				new Gateways\Ippanel( 'max_sms', __( 'مکث اس ام اس', 'darvazeh' ) ),
				new Gateways\Kavenegar( 'kavenegar', __( 'کاوه نگار', 'darvazeh' ), 'https://kavenegar.com' ),
				new Gateways\Parsgreen( 'parsgreen', __( 'پارس گرین', 'darvazeh' ), 'https://parsgreen.com' ),
				new Gateways\Ippanel( 'modirpayamak', __( 'مدیر پیامک', 'darvazeh' ) ),
				new Gateways\Raygan( 'raygansms', __( 'رایگان اس ام اس', 'darvazeh' ), 'https://raygansms.com' ),
				new Gateways\Ippanel( 'rangine', __( 'رنگینه', 'darvazeh' ) ),
				new Gateways\Ippanel( 'panelsmspro', 'panelsmspro.ir' ),
				new Gateways\Panelchi( 'panelchi', __( 'پنلچی', 'darvazeh' ), 'https://panelchi.com' ),
			];

			$map = [];
			foreach ( (array) apply_filters( 'darvazeh_sms_gateways', $list ) as $gateway ) {
				if ( $gateway instanceof Gateway ) {
					$map[ $gateway->id() ] = $gateway;
				}
			}
			self::$gateways = $map;
		}

		return self::$gateways;
	}

	public static function get( string $id ): ?Gateway {
		return self::all()[ $id ] ?? null;
	}

	/** برای تست */
	public static function reset(): void {
		self::$gateways = null;
	}
}
