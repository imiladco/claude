<?php
namespace Tekto_Core\Checkout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * «زمان تحویل» و «برچسب» هر روش ارسال، در تنظیمات خود ووکامرس
 * (ووکامرس › تنظیمات › حمل‌ونقل › منطقه › ویرایش روش). هر روش ارسالی که
 * تنظیمات نمونه دارد (نرخ ثابت، ارسال رایگان، تحویل حضوری، افزونه‌ها…)
 * این دو فیلد را می‌گیرد، پس همیشه با روش‌های واقعی هماهنگ است.
 */
final class Shipping_Meta {

	/** @var array<string,bool> */
	private static $hooked = [];

	public const TONES = [ 'orange', 'green', 'blue', 'gray', 'red' ];

	public static function hook(): void {
		add_filter( 'woocommerce_shipping_methods', [ self::class, 'register' ], 999 );
	}

	/** @param array $methods id => class */
	public static function register( $methods ) {
		foreach ( array_keys( (array) $methods ) as $id ) {
			$id = (string) $id;
			if ( '' === $id || isset( self::$hooked[ $id ] ) ) {
				continue;
			}
			self::$hooked[ $id ] = true;
			add_filter( 'woocommerce_shipping_instance_form_fields_' . $id, [ self::class, 'fields' ] );
		}

		return $methods;
	}

	public static function fields( $fields ) {
		$fields = is_array( $fields ) ? $fields : [];

		return $fields + [
			'tekto_eta'        => [
				'title'       => __( 'زمان تحویل (صفحهٔ پرداخت تکتو)', 'tekto-core' ),
				'type'        => 'text',
				'default'     => '',
				'placeholder' => __( 'مثلاً: بین ۴ تا ۵ روز کاری', 'tekto-core' ),
				'description' => __( 'زیر نام روش ارسال نمایش داده می‌شود.', 'tekto-core' ),
				'desc_tip'    => true,
			],
			'tekto_badge'      => [
				'title'       => __( 'برچسب (صفحهٔ پرداخت تکتو)', 'tekto-core' ),
				'type'        => 'text',
				'default'     => '',
				'placeholder' => __( 'مثلاً: تحویل دو ساعته', 'tekto-core' ),
				'description' => __( 'برچسب رنگی کنار نام روش. اگر خالی باشد و هزینه صفر، «رایگان» نمایش داده می‌شود.', 'tekto-core' ),
				'desc_tip'    => true,
			],
			'tekto_badge_tone' => [
				'title'   => __( 'رنگ برچسب', 'tekto-core' ),
				'type'    => 'select',
				'default' => 'orange',
				'options' => [
					'orange' => __( 'نارنجی', 'tekto-core' ),
					'green'  => __( 'سبز', 'tekto-core' ),
					'blue'   => __( 'آبی', 'tekto-core' ),
					'gray'   => __( 'خاکستری', 'tekto-core' ),
					'red'    => __( 'قرمز', 'tekto-core' ),
				],
			],
		];
	}

	/**
	 * @param object $rate WC_Shipping_Rate
	 * @return array{eta:string,badge:string,tone:string}
	 */
	public static function info( $rate ): array {
		$out = [ 'eta' => '', 'badge' => '', 'tone' => 'orange' ];
		if ( ! is_object( $rate ) ) {
			return $out;
		}
		$meta = method_exists( $rate, 'get_meta_data' ) ? (array) $rate->get_meta_data() : [];
		$inst = method_exists( $rate, 'get_instance_id' ) ? (int) $rate->get_instance_id() : 0;
		if ( $inst && class_exists( '\WC_Shipping_Zones' ) ) {
			$method = \WC_Shipping_Zones::get_shipping_method( $inst );
			if ( $method && method_exists( $method, 'get_instance_option' ) ) {
				$out['eta']   = trim( (string) $method->get_instance_option( 'tekto_eta', '' ) );
				$out['badge'] = trim( (string) $method->get_instance_option( 'tekto_badge', '' ) );
				$out['tone']  = (string) $method->get_instance_option( 'tekto_badge_tone', 'orange' );
			}
		}
		// افزونه‌ها می‌توانند روی خود نرخ هم بگذارند
		foreach ( [ 'eta', 'badge', 'tone' ] as $k ) {
			if ( isset( $meta[ 'tekto_' . $k ] ) && '' !== (string) $meta[ 'tekto_' . $k ] ) {
				$out[ $k ] = (string) $meta[ 'tekto_' . $k ];
			}
		}
		if ( ! in_array( $out['tone'], self::TONES, true ) ) {
			$out['tone'] = 'orange';
		}

		return $out;
	}
}
