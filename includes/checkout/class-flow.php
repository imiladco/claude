<?php
namespace Tekto_Core\Checkout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * هماهنگی صفحهٔ پرداخت تکتو با فرایند خود ووکامرس.
 *
 * فرم همان فرم تسویهٔ کلاسیک ووکامرس است (form.checkout، checkout.js،
 * wc-ajax=update_order_review و wc-ajax=checkout)؛ پس درگاه‌ها و افزونه‌ها
 * مثل همیشه کار می‌کنند. این کلاس فقط وقتی درخواست ارجاع امضاشدهٔ ویجت را
 * دارد (Config::current()) دخالت می‌کند:
 *  - فیلدها: همان‌هایی که ویجت نشان می‌دهد، با الزامی/اختیاری ویجت؛ بقیهٔ
 *    فیلدهای هسته حذف (تا ووکامرس برای فیلد نادیده خطا ندهد)، فیلدهای
 *    افزونه‌های دیگر حفظ.
 *  - ارقام فارسی، موبایل ایران و کد پستی ۱۰ رقمی پیش از اعتبارسنجی.
 *  - HTML بخش‌های زنده (ارسال، جمع‌ها، پرداخت، کالاها) در پاسخ به‌روزرسانی.
 *  - دفترچهٔ آدرس پس از ثبت سفارش، نام آدرس روی سفارش.
 */
final class Flow {

	/** @var callable|null سازندهٔ HTML بخش‌های زنده (ویجت ثبت می‌کند) */
	private static $fragments = null;

	/** @var bool|null */
	private static $page = null;

	public static function hook(): void {
		add_filter( 'woocommerce_checkout_fields', [ self::class, 'fields' ], 9999 );
		add_filter( 'woocommerce_update_order_review_fragments', [ self::class, 'fragments' ], 20 );
		add_action( 'woocommerce_after_checkout_validation', [ self::class, 'validate' ], 10, 2 );
		add_filter( 'woocommerce_checkout_required_field_notice', [ self::class, 'required_notice' ], 10, 3 );
		add_filter( 'woocommerce_process_checkout_field_billing_phone', [ self::class, 'clean_phone' ] );
		add_filter( 'woocommerce_process_checkout_field_billing_postcode', [ self::class, 'clean_postcode' ] );
		add_action( 'woocommerce_checkout_order_processed', [ self::class, 'remember' ], 10, 3 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', [ self::class, 'admin_title' ] );
		add_filter( 'woocommerce_is_checkout', [ self::class, 'is_checkout' ] );
		add_filter( 'woocommerce_checkout_redirect_empty_cart', [ self::class, 'empty_redirect' ] );
		Shipping_Meta::hook();
		Address_Book::hook();
	}

	public static function set_fragments( callable $fn ): void {
		self::$fragments = $fn;
	}

	/* ---------- فیلدها ---------- */

	/**
	 * @param array $fields گروه‌ها: billing، shipping، account، order
	 */
	public static function fields( $fields ) {
		$cfg = Config::current();
		if ( ! $cfg || ! is_array( $fields ) ) {
			return $fields;
		}
		$billing = (array) ( $fields['billing'] ?? [] );
		$order   = (array) ( $fields['order'] ?? [] );
		$guest   = ! is_user_logged_in();
		$out     = [];
		$prio    = 10;

		foreach ( (array) ( $cfg['fields'] ?? [] ) as $f ) {
			if ( 'field' !== ( $f['type'] ?? '' ) ) {
				continue;
			}
			$key = (string) $f['wc'];
			if ( 'billing_tekto_title' === $key && ( $guest || empty( $cfg['book'] ) ) ) {
				continue; // نام آدرس فقط برای دفترچهٔ آدرس مشتری واردشده
			}
			$def = 'order_comments' === $key ? (array) ( $order['order_comments'] ?? [] ) : (array) ( $billing[ $key ] ?? [] );
			$def = array_merge( [ 'type' => 'text' ], $def );
			if ( '' !== (string) $f['label'] ) {
				$def['label'] = (string) $f['label'];
			}
			$def['placeholder'] = (string) ( $f['placeholder'] ?? '' );
			$def['required']    = ! empty( $f['required'] );
			$def['priority']    = $prio;
			$prio              += 10;
			switch ( $f['key'] ) {
				case 'phone':
					$def['type']     = 'tel';
					$def['validate'] = [ 'phone' ];
					$def['autocomplete'] = 'tel';
					break;
				case 'email':
					$def['type']     = 'email';
					$def['validate'] = [ 'email' ];
					break;
				case 'postcode':
					$def['validate'] = [ 'postcode' ];
					break;
				case 'state':
					$def['type']     = 'state';
					$def['validate'] = [ 'state' ];
					break;
				case 'city':
					if ( 'text' === ( $cfg['city'] ?? 'auto' ) ) {
						$def['type'] = 'text';
						unset( $def['options'] );
					}
					break;
				case 'notes':
					$def['type'] = 'textarea';
					break;
				case 'title':
					$def['autocomplete'] = 'off';
					break;
			}
			if ( 'order_comments' === $key ) {
				$order['order_comments'] = $def;
				continue;
			}
			$out[ $key ] = $def;
		}

		// کشور: همیشه (ووکامرس به آن نیاز دارد)؛ اگر یک کشور مجاز است پنهان
		if ( isset( $billing['billing_country'] ) ) {
			$out['billing_country']             = $billing['billing_country'];
			$out['billing_country']['priority'] = 1;
		}
		// فیلدهای افزونه‌های دیگر
		foreach ( $billing as $key => $def ) {
			if ( ! isset( $out[ $key ] ) && ! in_array( $key, Config::CORE, true ) ) {
				$def['priority'] = $prio;
				$prio           += 10;
				$out[ $key ]     = $def;
			}
		}
		if ( ! in_array( 'order_comments', array_column( array_filter( (array) $cfg['fields'], static function ( $f ) {
			return 'field' === ( $f['type'] ?? '' );
		} ), 'wc' ), true ) ) {
			unset( $order['order_comments'] );
		}

		$fields['billing'] = $out;
		$fields['order']   = $order;

		return $fields;
	}

	/* ---------- یکدست‌سازی و اعتبارسنجی ---------- */

	public static function clean_phone( $value ) {
		$cfg = Config::current();
		if ( ! $cfg ) {
			return $value;
		}

		return 'mobile' === ( $cfg['phone'] ?? 'mobile' ) ? Normalize::mobile( (string) $value ) : Normalize::digits( (string) $value );
	}

	public static function clean_postcode( $value ) {
		return Config::current() ? Normalize::postcode( (string) $value ) : $value;
	}

	/**
	 * @param array     $data   داده‌های ثبت‌شده
	 * @param \WP_Error $errors
	 */
	public static function validate( $data, $errors ): void {
		$cfg = Config::current();
		if ( ! $cfg || ! is_object( $errors ) ) {
			return;
		}
		$t      = (array) ( $cfg['texts'] ?? [] );
		$fields = (array) WC()->checkout()->get_checkout_fields( 'billing' );
		$phone  = (string) ( $data['billing_phone'] ?? '' );
		if ( isset( $fields['billing_phone'] ) && 'mobile' === ( $cfg['phone'] ?? 'mobile' ) && '' !== $phone && ! Normalize::is_mobile( $phone ) ) {
			$errors->remove( 'billing_phone_validation' );
			$errors->add( 'billing_phone_validation', esc_html( (string) ( $t['err_phone'] ?? __( 'شمارهٔ موبایل را درست وارد کنید؛ مثل ۰۹۱۲۳۴۵۶۷۸۹', 'tekto-core' ) ) ), [ 'id' => 'billing_phone' ] );
		}
		// ووکامرس فارسی: «انتخاب کنید» (‎-1) یعنی شهر انتخاب نشده
		if ( ! empty( $fields['billing_city']['required'] ) && '-1' === (string) ( $data['billing_city'] ?? '' ) ) {
			$errors->add( 'billing_city_required', self::required_notice( '', (string) ( $fields['billing_city']['label'] ?? '' ), 'billing_city' ) ?: esc_html__( 'شهر را انتخاب کنید.', 'tekto-core' ), [ 'id' => 'billing_city' ] );
		}
		$post = (string) ( $data['billing_postcode'] ?? '' );
		if ( isset( $fields['billing_postcode'] ) && 'ten' === ( $cfg['postcode'] ?? 'ten' ) && '' !== $post && ! Normalize::is_postcode( $post ) ) {
			$errors->remove( 'billing_postcode_validation' );
			$errors->add( 'billing_postcode_validation', esc_html( (string) ( $t['err_postcode'] ?? __( 'کد پستی باید ۱۰ رقم باشد.', 'tekto-core' ) ) ), [ 'id' => 'billing_postcode' ] );
		}
	}

	public static function required_notice( $notice, $label = '', $key = '' ) {
		$cfg = Config::current();
		$tpl = $cfg ? (string) ( $cfg['texts']['err_required'] ?? '' ) : '';
		if ( '' === $tpl || false === strpos( $tpl, '{label}' ) ) {
			return $notice;
		}

		// برچسب خود فیلد (ووکامرس «Billing …» / «صورتحساب …» جلویش می‌گذارد)
		$fields = function_exists( 'WC' ) && WC() && method_exists( WC(), 'checkout' ) ? (array) WC()->checkout()->get_checkout_fields() : [];
		foreach ( $fields as $group ) {
			if ( is_array( $group ) && isset( $group[ $key ]['label'] ) && '' !== trim( (string) $group[ $key ]['label'] ) ) {
				$label = (string) $group[ $key ]['label'];
				break;
			}
		}

		return str_replace( '{label}', '<strong>' . esc_html( wp_strip_all_tags( (string) $label ) ) . '</strong>', esc_html( $tpl ) );
	}

	/* ---------- بخش‌های زنده ---------- */

	public static function fragments( $fragments ) {
		$cfg = Config::current();
		if ( ! $cfg || ! self::$fragments ) {
			return $fragments;
		}
		try {
			$mine = (array) call_user_func( self::$fragments, $cfg, View::build() );
		} catch ( \Throwable $e ) {
			return $fragments;
		}

		return array_merge( (array) $fragments, $mine );
	}

	/* ---------- پس از ثبت ---------- */

	public static function remember( $order_id, $posted, $order ): void {
		$cfg = Config::current();
		if ( ! $cfg || empty( $cfg['book'] ) || ! is_object( $order ) || ! method_exists( $order, 'get_customer_id' ) ) {
			return;
		}
		$user = (int) $order->get_customer_id();
		// phpcs:ignore WordPress.Security.NonceVerification -- داخل ثبت سفارش ووکامرس (nonce بررسی‌شده).
		$chosen = isset( $_POST['tekto_address'] ) ? preg_replace( '/[^a-z0-9]/', '', (string) wp_unslash( $_POST['tekto_address'] ) ) : '';
		if ( $user > 0 ) {
			Address_Book::remember( $user, (array) $posted, (string) $chosen );
		}
	}

	public static function admin_title( $order ): void {
		$title = is_object( $order ) && method_exists( $order, 'get_meta' ) ? (string) $order->get_meta( '_billing_tekto_title' ) : '';
		if ( '' !== $title ) {
			echo '<p><strong>' . esc_html__( 'نام آدرس:', 'tekto-core' ) . '</strong> ' . esc_html( $title ) . '</p>';
		}
	}

	/* ---------- صفحه ---------- */

	/**
	 * صفحه‌ای که ویجت پرداخت تکتو دارد هم «صفحهٔ پرداخت» حساب شود (اسکریپت
	 * و رفتار تسویهٔ ووکامرس)، حتی اگر در تنظیمات به‌عنوان برگهٔ پرداخت
	 * انتخاب نشده باشد.
	 */
	public static function is_checkout( $is ) {
		if ( $is ) {
			return $is;
		}
		if ( null === self::$page ) {
			if ( ! did_action( 'wp' ) ) {
				return $is;
			}
			$id         = is_singular() ? (int) get_queried_object_id() : 0;
			$data       = $id ? (string) get_post_meta( $id, '_elementor_data', true ) : '';
			self::$page = '' !== $data && false !== strpos( $data, '"widgetType":"tekto-checkout"' );
		}

		return self::$page ? true : $is;
	}

	/**
	 * پیش‌نمایش المنتور: برگهٔ پرداخت با سبد خالی به سبد خرید هدایت نشود
	 * (وگرنه ویرایشگر برگهٔ پرداخت باز نمی‌شود).
	 */
	public static function empty_redirect( $redirect ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- فقط تشخیص پیش‌نمایش.
		if ( isset( $_GET['elementor-preview'] ) || ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) ) {
			return false;
		}

		return $redirect;
	}

	public static function reset(): void {
		self::$page = null;
	}
}
