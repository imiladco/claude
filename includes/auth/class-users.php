<?php
namespace Darvazeh\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کاربر ← شماره.
 *
 * شمارهٔ تأییدشده در یک متا (darvazeh_phone، قالب E.164) نگه داشته می‌شود و
 * مرجع اصلی است. برای سایتی که از قبل مشتری دارد، فیلدهای رایج دیگر
 * (billing_phone ووکامرس، دیجیتس، احراز…) هم جستجو می‌شوند؛ با یک کوئری
 * روی شکل‌های مختلف همان شماره، نه پیمایش همهٔ کاربران.
 */
final class Users {

	public const META = 'darvazeh_phone';

	/** متاهای شماره در افزونه‌های رایج */
	public const LEGACY = [ 'billing_phone', 'digits_phone', 'digits_phone_no', 'eh_user_phone', 'wpap_user_phone_number', 'mobile', 'phone' ];

	/** @return string[] */
	public static function legacy_keys(): array {
		if ( ! Settings::on( 'legacy_keys' ) ) {
			return [];
		}
		$extra = array_filter( preg_split( '/\s+/', (string) Settings::get( 'extra_keys' ) ) );
		return array_values( array_unique( (array) apply_filters( 'darvazeh_phone_meta_keys', array_merge( self::LEGACY, $extra ) ) ) );
	}

	public static function find( string $phone ): ?\WP_User {
		if ( '' === $phone ) {
			return null;
		}

		// ۱) شمارهٔ تأییدشده
		$ids = get_users(
			[
				'meta_key'    => self::META,
				'meta_value'  => $phone,
				'number'      => 1,
				'fields'      => 'ID',
				'count_total' => false,
			]
		);

		// ۲) فیلدهای قدیمی، با همهٔ شکل‌های شماره
		if ( ! $ids && ( $keys = self::legacy_keys() ) ) {
			$query = [ 'relation' => 'OR' ];
			foreach ( $keys as $key ) {
				$query[] = [ 'key' => $key, 'value' => Phone::variants( $phone ), 'compare' => 'IN' ];
			}
			$ids = get_users(
				[
					'meta_query'  => $query,
					'number'      => 1,
					'orderby'     => 'ID',
					'order'       => 'ASC',
					'fields'      => 'ID',
					'count_total' => false,
				]
			);
		}

		$user = $ids ? get_user_by( 'id', (int) $ids[0] ) : false;
		$user = apply_filters( 'darvazeh_find_user', $user instanceof \WP_User ? $user : null, $phone );

		return $user instanceof \WP_User ? $user : null;
	}

	/** پس از تأیید کد: شماره را به حساب ببند و فیلدهای خالی ووکامرس را پر کن */
	public static function attach( \WP_User $user, string $phone ): void {
		update_user_meta( $user->ID, self::META, $phone );

		if ( Settings::on( 'woo_sync' ) && class_exists( 'WooCommerce' ) && '' === (string) get_user_meta( $user->ID, 'billing_phone', true ) ) {
			update_user_meta( $user->ID, 'billing_phone', Phone::local( $phone ) );
		}
	}

	/**
	 * ساخت کاربر با شمارهٔ تأییدشده.
	 *
	 * @param array{first_name?:string,last_name?:string,email?:string,password?:string} $data
	 * @return \WP_User|\WP_Error
	 */
	public static function create( string $phone, array $data = [] ) {
		$local = Phone::local( $phone );
		$login = 'phone' === Settings::get( 'username' ) ? $local : 'user_' . strtolower( wp_generate_password( 8, false ) );
		$base  = $login;
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . '_' . $i;
		}

		$first = (string) ( $data['first_name'] ?? '' );
		$last  = (string) ( $data['last_name'] ?? '' );
		$name  = trim( $first . ' ' . $last );

		$role = (string) Settings::get( 'role' );
		if ( '' === $role ) {
			$role = class_exists( 'WooCommerce' ) ? 'customer' : (string) get_option( 'default_role', 'subscriber' );
		}

		$userdata = apply_filters(
			'darvazeh_new_user_data',
			[
				'user_login'   => $login,
				'user_pass'    => '' !== (string) ( $data['password'] ?? '' ) ? (string) $data['password'] : wp_generate_password( 24 ),
				'user_email'   => (string) ( $data['email'] ?? '' ),
				'first_name'   => $first,
				'last_name'    => $last,
				'display_name' => '' !== $name ? $name : $local,
				'nickname'     => '' !== $name ? $name : $local,
				'role'         => $role,
			],
			$phone,
			$data
		);

		$id = wp_insert_user( $userdata );
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		update_user_meta( $id, self::META, $phone );

		if ( Settings::on( 'woo_sync' ) && class_exists( 'WooCommerce' ) ) {
			update_user_meta( $id, 'billing_phone', $local );
			foreach ( [ 'first_name' => $first, 'last_name' => $last, 'email' => (string) ( $data['email'] ?? '' ) ] as $key => $value ) {
				if ( '' !== $value ) {
					update_user_meta( $id, 'billing_' . $key, $value );
				}
			}
		}

		$user = get_user_by( 'id', $id );
		do_action( 'darvazeh_user_registered', $user, $phone, $data );

		return $user;
	}
}
