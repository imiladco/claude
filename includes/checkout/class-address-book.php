<?php
namespace Tekto_Core\Checkout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * دفترچهٔ آدرس مشتری واردشده (user meta «_tekto_addresses»).
 *
 * - با هر سفارش موفق: آدرس انتخاب‌شده به‌روز می‌شود، آدرس تکراری فقط جلو
 *   می‌آید، آدرس تازه با «نام آدرس» (یا «آدرس n») اضافه می‌شود.
 * - حذف با REST:  DELETE tekto/v1/addresses/{id}  (nonce وردپرس).
 * - حداکثر ۱۰ آدرس؛ قدیمی‌ترین کنار می‌رود.
 */
final class Address_Book {

	public const META = '_tekto_addresses';
	public const MAX  = 10;
	public const KEYS = [ 'first_name', 'last_name', 'phone', 'email', 'country', 'state', 'city', 'address_1', 'address_2', 'postcode' ];

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'routes' ] );
	}

	public static function routes(): void {
		register_rest_route( 'tekto/v1', '/addresses/(?P<id>[a-z0-9]{6,20})', [
			'methods'             => 'DELETE',
			'callback'            => [ self::class, 'rest_delete' ],
			'permission_callback' => static function () {
				return is_user_logged_in();
			},
		] );
	}

	public static function rest_delete( $request ) {
		$list = self::delete( get_current_user_id(), (string) $request['id'] );

		return rest_ensure_response( [ 'ids' => array_column( $list, 'id' ) ] );
	}

	/** @return array<int,array> تازه‌ترین اول */
	public static function all( int $user ): array {
		if ( $user <= 0 ) {
			return [];
		}
		$raw = get_user_meta( $user, self::META, true );
		$out = [];
		foreach ( is_array( $raw ) ? $raw : [] as $a ) {
			if ( ! is_array( $a ) || empty( $a['id'] ) ) {
				continue;
			}
			$row = [ 'id' => preg_replace( '/[^a-z0-9]/', '', (string) $a['id'] ), 'title' => sanitize_text_field( (string) ( $a['title'] ?? '' ) ) ];
			foreach ( self::KEYS as $k ) {
				$row[ $k ] = sanitize_text_field( (string) ( $a[ $k ] ?? '' ) );
			}
			$out[] = $row;
		}

		return array_slice( $out, 0, self::MAX );
	}

	private static function save( int $user, array $list ): array {
		$list = array_slice( array_values( $list ), 0, self::MAX );
		update_user_meta( $user, self::META, $list );

		return $list;
	}

	public static function delete( int $user, string $id ): array {
		return self::save( $user, array_filter( self::all( $user ), static function ( $a ) use ( $id ) {
			return $a['id'] !== $id;
		} ) );
	}

	/** محتوای قابل مقایسه (بی‌عنوان، بی‌شناسه) */
	private static function body( array $a ): string {
		$v = [];
		foreach ( self::KEYS as $k ) {
			$v[] = trim( mb_strtolower( (string) ( $a[ $k ] ?? '' ) ) );
		}

		return implode( '|', $v );
	}

	/**
	 * @param array  $posted داده‌های ثبت سفارش ووکامرس (billing_*)
	 * @param string $chosen شناسهٔ آدرس انتخاب‌شده در فرم ('' = آدرس جدید)
	 * @return array فهرست تازه
	 */
	public static function remember( int $user, array $posted, string $chosen = '' ): array {
		if ( $user <= 0 ) {
			return [];
		}
		$addr = [];
		foreach ( self::KEYS as $k ) {
			$addr[ $k ] = sanitize_text_field( (string) ( $posted[ 'billing_' . $k ] ?? '' ) );
		}
		if ( '' === $addr['address_1'] && '' === $addr['city'] ) {
			return self::all( $user ); // سفارش بی‌آدرس (مثلاً مجازی)
		}
		$title = sanitize_text_field( (string) ( $posted['billing_tekto_title'] ?? '' ) );
		$list  = self::all( $user );
		$hit   = null;
		foreach ( $list as $i => $a ) {
			if ( ( '' !== $chosen && $a['id'] === $chosen ) || self::body( $a ) === self::body( $addr ) ) {
				$hit = $i;
				break;
			}
		}
		if ( null !== $hit ) {
			$row = array_merge( $list[ $hit ], $addr );
			if ( '' !== $title ) {
				$row['title'] = $title;
			}
			unset( $list[ $hit ] );
		} else {
			/* translators: %s: number */
			$row = [ 'id' => strtolower( wp_generate_password( 10, false, false ) ), 'title' => '' !== $title ? $title : sprintf( __( 'آدرس %s', 'tekto-core' ), (string) ( count( $list ) + 1 ) ) ] + $addr;
		}
		array_unshift( $list, $row );

		return self::save( $user, $list );
	}

	/** برای کارت‌ها: شناسهٔ فیلد ووکامرس ← مقدار */
	public static function to_fields( array $a ): array {
		$out = [ 'billing_tekto_title' => (string) ( $a['title'] ?? '' ) ];
		foreach ( self::KEYS as $k ) {
			$out[ 'billing_' . $k ] = (string) ( $a[ $k ] ?? '' );
		}

		return $out;
	}

	/** نمونهٔ ویرایشگر */
	public static function sample(): array {
		return [
			[ 'id' => 'home001', 'title' => __( 'خانه', 'tekto-core' ), 'first_name' => 'علی', 'last_name' => 'رضایی', 'phone' => '09123456789', 'email' => '', 'country' => 'IR', 'state' => 'THR', 'city' => 'تهران', 'address_1' => 'خیابان ولیعصر، کوچه نسترن', 'address_2' => '۱۲، واحد ۳', 'postcode' => '1234567890' ],
			[ 'id' => 'work001', 'title' => __( 'محل کار', 'tekto-core' ), 'first_name' => 'علی', 'last_name' => 'رضایی', 'phone' => '09123456789', 'email' => '', 'country' => 'IR', 'state' => 'THR', 'city' => 'تهران', 'address_1' => 'میدان ونک، برج آسمان', 'address_2' => 'طبقه ۸', 'postcode' => '1987654321' ],
		];
	}
}
