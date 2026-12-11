<?php
namespace Darvazeh\Auth;

use Darvazeh\Data\Phones;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کاربر ← شماره.
 *
 * حساب فقط از جدول شماره‌های تأییدشده پیدا می‌شود. متاهای کاربر (حتی
 * billing_phone) هرگز در لحظهٔ ورود جستجو نمی‌شوند؛ هر کسی که بتواند متای
 * خودش را ویرایش کند نباید بتواند وارد حساب دیگری شود (همان کلاس باگی که
 * در افزونه‌های مشابه به تصاحب حساب رسید).
 *
 * تنها استثنا گزینهٔ «اتصال مشتری‌های قبلی ووکامرس» است و آن هم فقط بعد
 * از تأیید کد اجرا می‌شود، با شرط‌های سخت‌گیرانه (link_billing()).
 */
final class Users {

	public static function find( string $phone ): ?\WP_User {
		$id   = Phones::user( $phone );
		$user = $id ? get_user_by( 'id', $id ) : false;
		$user = apply_filters( 'darvazeh_find_user', $user instanceof \WP_User ? $user : null, $phone );
		return $user instanceof \WP_User ? $user : null;
	}

	/**
	 * پس از تأیید کد: حساب صاحب این شماره، یا اگر گزینه‌اش روشن است،
	 * مشتری قدیمی ووکامرس که همین شماره را در سفارش‌هایش داشته.
	 */
	public static function resolve( string $phone ): ?\WP_User {
		$user = self::find( $phone );
		if ( $user || ! Settings::on( 'link_billing' ) ) {
			return $user;
		}
		$user = self::link_billing( $phone );
		return $user && Phones::bind( $user->ID, $phone, 'billing' ) ? $user : null;
	}

	/**
	 * مشتری قدیمی ووکامرس فقط وقتی وصل می‌شود که:
	 *   - دقیقاً یک حساب این شماره را در billing_phone داشته باشد،
	 *   - آن حساب نقش مدیریتی نداشته باشد و شمارهٔ تأییدشدهٔ دیگری نداشته باشد،
	 *   - و در ۲۴ ماه گذشته سفارش تکمیل‌شده‌ای با همین شماره ثبت کرده باشد.
	 * سفارش تکمیل‌شده یعنی فروشگاه با همین شماره کالا را تحویل داده است؛
	 * ویرایش billing_phone در «حساب من» به‌تنهایی کافی نیست.
	 */
	public static function link_billing( string $phone ): ?\WP_User {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return null;
		}
		$ids = get_users(
			[
				'meta_key'     => 'billing_phone',
				'meta_value'   => Phone::variants( $phone ),
				'meta_compare' => 'IN',
				'number'       => 2,
				'fields'       => 'ID',
				'count_total'  => false,
				'blog_id'      => 0,
			]
		);
		if ( 1 !== count( $ids ) ) {
			return null;
		}
		$user = get_user_by( 'id', (int) $ids[0] );
		if ( ! $user || Gate::privileged( $user ) || '' !== Phones::phone( $user->ID ) ) {
			return null;
		}

		$orders = wc_get_orders(
			[
				'customer_id'  => $user->ID,
				'status'       => [ 'wc-completed' ],
				'date_created' => '>' . ( time() - 2 * YEAR_IN_SECONDS ),
				'limit'        => 20,
				'orderby'      => 'date',
				'order'        => 'DESC',
			]
		);
		foreach ( $orders as $order ) {
			if ( is_object( $order ) && method_exists( $order, 'get_billing_phone' ) && Phone::normalize( (string) $order->get_billing_phone() ) === $phone ) {
				return $user;
			}
		}
		return null;
	}

	/** فیلدهای خالی ووکامرس با شمارهٔ تأییدشده پر می‌شوند */
	public static function sync_billing( \WP_User $user, string $phone ): void {
		if ( Settings::on( 'woo_sync' ) && class_exists( 'WooCommerce' ) && '' === (string) get_user_meta( $user->ID, 'billing_phone', true ) ) {
			update_user_meta( $user->ID, 'billing_phone', Phone::local( $phone ) );
		}
	}

	/**
	 * ساخت کاربر با شمارهٔ تأییدشده.
	 *
	 * نام کاربری تصادفی است و شماره نیست: نام کاربری در نشانی نویسنده و
	 * کلاس‌های body دیده می‌شود. نام نمایشی هم هرگز شماره نیست.
	 *
	 * @param array{first_name?:string,last_name?:string,email?:string,password?:string} $data
	 * @return \WP_User|\WP_Error
	 */
	public static function create( string $phone, array $data = [] ) {
		do {
			$login = 'u' . strtolower( wp_generate_password( 9, false ) );
		} while ( username_exists( $login ) );

		$first = (string) ( $data['first_name'] ?? '' );
		$last  = (string) ( $data['last_name'] ?? '' );
		$name  = trim( $first . ' ' . $last );

		$role = (string) Settings::get( 'role' );
		if ( '' === $role ) {
			$role = class_exists( 'WooCommerce' ) ? 'customer' : (string) get_option( 'default_role', 'subscriber' );
		}
		// نقش پیش‌فرض سایت هم اگر کار مدیریتی می‌کند، به کاربر پیامکی داده نمی‌شود
		$object = get_role( $role );
		if ( ! $object || Gate::privileged_caps( (array) ( $object->capabilities ?? [] ) ) ) {
			$role = 'subscriber';
		}

		$userdata = apply_filters(
			'darvazeh_new_user_data',
			[
				'user_login'   => $login,
				'user_pass'    => '' !== (string) ( $data['password'] ?? '' ) ? (string) $data['password'] : wp_generate_password( 32, true, true ),
				'user_email'   => (string) ( $data['email'] ?? '' ),
				'first_name'   => $first,
				'last_name'    => $last,
				'display_name' => '' !== $name ? $name : __( 'کاربر', 'darvazeh' ),
				'nickname'     => '' !== $name ? $name : $login,
				'role'         => $role,
			],
			$phone,
			$data
		);

		$id = wp_insert_user( $userdata );
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		if ( ! Phones::bind( (int) $id, $phone, 'otp' ) ) {
			// شماره هم‌زمان به حساب دیگری بسته شد؛ حساب نیمه‌کاره نمی‌ماند
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( (int) $id );
			return new \WP_Error( 'phone_taken', __( 'این شماره همین حالا به حساب دیگری وصل شد؛ دوباره وارد شوید.', 'darvazeh' ) );
		}
		if ( empty( $data['password'] ) ) {
			update_user_meta( $id, 'darvazeh_no_password', 1 );
		}
		if ( 'notice' === Settings::get( 'terms_mode' ) ) {
			update_user_meta( $id, 'darvazeh_terms', [ 'version' => (string) Settings::get( 'terms_version' ), 'at' => time() ] );
		}

		if ( Settings::on( 'woo_sync' ) && class_exists( 'WooCommerce' ) ) {
			update_user_meta( $id, 'billing_phone', Phone::local( $phone ) );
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
