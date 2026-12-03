<?php
namespace Tekto_Core\Checkout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * صفحهٔ «نتیجهٔ سفارش» (پرداخت موفق/ناموفق).
 *
 * - برگه‌ای که ویجت «نتیجهٔ سفارش» در آن است در ووکامرس › پیکربندی ›
 *   پیشرفته انتخاب می‌شود (یا با ذخیرهٔ برگه در المنتور خودکار ثبت
 *   می‌شود). نشانی «سفارش دریافت شد» ووکامرس به همین برگه می‌رود:
 *   ‎?tk-order=ID&key=wc_order_…‎
 * - همان بررسی‌های امنیتی ووکامرس: کلید سفارش، ورود مشتری ثبت‌نامی و
 *   تأیید ایمیل مهمان.
 * - قلاب‌های woocommerce_before_thankyou / woocommerce_thankyou_{درگاه} /
 *   woocommerce_thankyou یک بار اجرا می‌شوند (اطلاعات درگاه، پیکسل‌ها).
 */
class Result {

	public const OPTION = 'tekto_order_result_page';
	public const QUERY  = 'tk-order';

	/** @var array|null نتیجهٔ resolve در همین درخواست */
	private static $resolved = null;

	/** @var array<int,array{0:string,1:string}> خروجی قلاب‌ها به‌ازای سفارش */
	private static $hooks = [];

	public static function hook(): void {
		add_filter( 'woocommerce_get_checkout_order_received_url', [ self::class, 'received_url' ], 20, 2 );
		add_filter( 'woocommerce_is_order_received_page', [ self::class, 'is_received' ] );
		add_action( 'template_redirect', [ self::class, 'template_redirect' ], 5 );
		add_filter( 'woocommerce_settings_pages', [ self::class, 'settings' ] );
		add_filter( 'display_post_states', [ self::class, 'post_states' ], 10, 2 );
		add_action( 'elementor/document/after_save', [ self::class, 'after_save' ], 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', [ self::class, 'admin_link' ] );
	}

	/* ---------- برگه ---------- */

	/** شناسهٔ برگهٔ منتشرشده یا ۰ */
	public static function page_id(): int {
		$id = (int) get_option( self::OPTION, 0 );
		if ( $id <= 0 || ! function_exists( 'get_post_status' ) || 'publish' !== get_post_status( $id ) ) {
			return 0;
		}

		return $id;
	}

	public static function url_for( $order ): string {
		$page = self::page_id();
		if ( ! $page || ! is_object( $order ) || ! method_exists( $order, 'get_order_key' ) ) {
			return '';
		}

		return add_query_arg( [ self::QUERY => (int) $order->get_id(), 'key' => (string) $order->get_order_key() ], get_permalink( $page ) );
	}

	public static function received_url( $url, $order = null ) {
		$mine = self::url_for( $order );

		return '' !== $mine ? $mine : $url;
	}

	/** در برگهٔ نتیجه هستیم؟ */
	public static function on_page(): bool {
		$page = self::page_id();

		return $page && function_exists( 'is_page' ) && is_page( $page );
	}

	/** آیا این درخواست یک سفارش را نشان می‌دهد (برگهٔ ما یا اندپوینت ووکامرس) */
	public static function is_received( $is ) {
		return $is || ( self::on_page() && isset( $_GET[ self::QUERY ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	public static function template_redirect(): void {
		// اندپوینت قدیمی ووکامرس → برگهٔ ما (مثلاً درگاهی که نشانی را دستی ساخته)
		if ( self::page_id() && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
			global $wp;
			$id  = absint( $wp->query_vars['order-received'] ?? 0 );
			$key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( $id ) {
				wp_safe_redirect( add_query_arg( [ self::QUERY => $id, 'key' => $key ], get_permalink( self::page_id() ) ) );
				exit;
			}
		}
		if ( self::on_page() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
			self::resolve();
		}
	}

	/* ---------- سفارش ---------- */

	/** شناسه و کلید از درخواست (برگهٔ ما یا اندپوینت) */
	public static function request(): array {
		// phpcs:disable WordPress.Security.NonceVerification
		$id = isset( $_GET[ self::QUERY ] ) ? absint( $_GET[ self::QUERY ] ) : 0;
		if ( ! $id && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
			global $wp;
			$id = absint( $wp->query_vars['order-received'] ?? 0 );
		}
		$key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable

		return [ (int) apply_filters( 'woocommerce_thankyou_order_id', $id ), (string) apply_filters( 'woocommerce_thankyou_order_key', $key ) ];
	}

	/**
	 * وضعیت درخواست:
	 *  none   سفارشی نیست یا کلید نادرست است (مثل ووکامرس پیام کلی، تا شناسه‌ها حدس زده نشوند)
	 *  login  سفارش مشتری ثبت‌نامی است و او وارد نشده
	 *  verify مهمان باید ایمیل سفارش را تأیید کند
	 *  ok     نمایش
	 *
	 * @return array{status:string,order:?object,failed_verify:bool}
	 */
	public static function resolve(): array {
		if ( null !== self::$resolved ) {
			return self::$resolved;
		}
		[ $id, $key ] = self::request();
		$out          = [ 'status' => 'none', 'order' => null, 'failed_verify' => false, 'preview' => false ];
		$order        = $id > 0 && function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
		if ( ! $order || ! is_a( $order, 'WC_Order' ) || '' === $key || ! hash_equals( (string) $order->get_order_key(), $key ) ) {
			$order = null;
		}

		// پیش‌نمایش مدیر فروشگاه از صفحهٔ سفارش: بدون اثر روی سبد، IP و پیکسل‌ها
		$preview = $order && self::is_preview( $order );

		if ( $id > 0 && ! $preview && function_exists( 'WC' ) && WC() ) {
			if ( isset( WC()->session ) && WC()->session ) {
				unset( WC()->session->order_awaiting_payment );
			}
			if ( $order && $order->is_created_via( 'admin' ) && class_exists( '\WC_Geolocation' ) ) {
				$order->set_customer_ip_address( \WC_Geolocation::get_ip_address() );
				$order->save();
			}
			if ( function_exists( 'wc_empty_cart' ) && isset( WC()->cart ) && WC()->cart ) {
				wc_empty_cart();
			}
		}

		if ( $order ) {
			$out['order']   = $order;
			$out['status']  = 'ok';
			$out['preview'] = $preview;
			$customer       = (int) $order->get_customer_id();
			if ( $preview ) {
				return self::$resolved = $out;
			}
			if ( apply_filters( 'woocommerce_order_received_verify_known_shoppers', true ) && $customer && get_current_user_id() !== $customer ) {
				$out['status'] = 'login';
			} elseif ( self::should_verify( $order ) ) {
				$out['status']        = 'verify';
				$out['failed_verify'] = ! empty( $_POST['email'] ); // phpcs:ignore WordPress.Security.NonceVerification
			}
		}

		return self::$resolved = $out;
	}

	/** مدیر فروشگاه با لینک «پیش‌نمایش» صفحهٔ سفارش (و خودش مشتری این سفارش نیست) */
	public static function is_preview( $order ): bool {
		if ( empty( $_GET['tk-preview'] ) || ! function_exists( 'current_user_can' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return false;
		}
		$customer = (int) $order->get_customer_id();
		if ( $customer && get_current_user_id() === $customer ) {
			return false;
		}

		return current_user_can( 'edit_shop_orders' ) || current_user_can( 'manage_woocommerce' );
	}

	/** لینک صفحهٔ نتیجه برای مدیر (برگهٔ تکتو یا اندپوینت ووکامرس) */
	public static function preview_url( $order ): string {
		$url = self::url_for( $order );
		if ( '' === $url ) {
			$url = (string) $order->get_checkout_order_received_url();
		}

		return add_query_arg( 'tk-preview', '1', $url );
	}

	/** صفحهٔ ویرایش سفارش: لینک صفحهٔ نتیجه */
	public static function admin_link( $order ): void {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_order_key' ) ) {
			return;
		}
		echo '<p class="form-field form-field-wide tk-or-admin-link"><a href="' . esc_url( self::preview_url( $order ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'نمایش صفحهٔ نتیجهٔ سفارش ↗', 'tekto-core' ) . '</a></p>';
	}

	/** برای تست: پاک کردن نتیجهٔ ذخیره‌شده */
	public static function reset(): void {
		self::$resolved = null;
		self::$hooks    = [];
	}

	private static function should_verify( $order ): bool {
		$class = '\Automattic\WooCommerce\Internal\Utilities\Users';
		if ( ! class_exists( $class ) || ! method_exists( $class, 'should_user_verify_order_email' ) ) {
			return false;
		}
		// phpcs:disable WordPress.Security.NonceVerification
		$nonce = is_string( $_POST['check_submission'] ?? null ) ? sanitize_text_field( wp_unslash( $_POST['check_submission'] ) ) : '';
		$email = null;
		if ( '' !== $nonce && wp_verify_nonce( $nonce, 'wc_verify_email' ) && is_string( $_POST['email'] ?? null ) ) {
			$email = sanitize_email( wp_unslash( $_POST['email'] ) );
		}
		// phpcs:enable

		return (bool) $class::should_user_verify_order_email( $order->get_id(), $email, 'order-received' );
	}

	/** پرداخت ناموفق؟ ناموفق/لغوشده، و «در انتظار پرداخت» اگر $pending_fail */
	public static function is_failed( $order, bool $pending_fail = true ): bool {
		if ( $order->has_status( [ 'failed', 'cancelled' ] ) ) {
			return true;
		}

		return $pending_fail && $order->has_status( 'pending' ) && $order->needs_payment();
	}

	/**
	 * دادهٔ نمایش یک سفارش.
	 *
	 * @return array{ id:int, number:string, total:float, time:int, count:int, lines:array, ship:?array, failed:bool,
	 *                pay_url:string, view_url:string, customer:int, payment:string }
	 */
	public static function view( $order, bool $pending_fail = true ): array {
		$incl  = 'incl' === get_option( 'woocommerce_tax_display_cart' );
		$lines = [];
		$count = 0;
		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$product = $item->get_product();
			$meta    = [];
			foreach ( $item->get_formatted_meta_data( '_', true ) as $m ) {
				$meta[] = [ 'label' => wp_strip_all_tags( (string) $m->display_key ), 'value' => trim( wp_strip_all_tags( (string) $m->display_value ) ) ];
			}
			$qty     = (int) $item->get_quantity();
			$count  += $qty;
			$lines[] = [
				'name'  => (string) $item->get_name(),
				'image' => $product ? (int) $product->get_image_id() : 0,
				'url'   => $product && $product->is_visible() ? (string) $product->get_permalink() : '',
				'meta'  => $meta,
				'qty'   => $qty,
				'total' => (float) $order->get_line_subtotal( $item, $incl, false ),
			];
		}

		$paid = $order->get_date_paid() ?: $order->get_date_created();

		return [
			'id'       => (int) $order->get_id(),
			'number'   => (string) $order->get_order_number(),
			'total'    => (float) $order->get_total(),
			'time'     => $paid ? (int) $paid->getTimestamp() : time(),
			'count'    => $count,
			'lines'    => $lines,
			'ship'     => self::address( $order ),
			'failed'   => self::is_failed( $order, $pending_fail ),
			'pay_url'  => $order->needs_payment() ? (string) $order->get_checkout_payment_url() : '',
			'view_url' => (string) $order->get_view_order_url(),
			'customer' => (int) $order->get_customer_id(),
			'payment'  => (string) $order->get_payment_method_title(),
			'method'   => (string) $order->get_shipping_method(),
		];
	}

	/** نشانی ارسال (یا صورتحساب اگر ارسال جدا نیست) */
	private static function address( $order ): ?array {
		$type = $order->has_shipping_address() ? 'shipping' : 'billing';
		$get  = static function ( string $f ) use ( $order, $type ): string {
			$m = 'get_' . $type . '_' . $f;

			return method_exists( $order, $m ) ? trim( (string) $order->$m() ) : '';
		};
		$name    = trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) );
		$address = trim( $get( 'address_1' ) . ( '' !== $get( 'address_2' ) ? '، ' . $get( 'address_2' ) : '' ) );
		if ( '' === $name && '' === $address ) {
			return null;
		}
		$country = $get( 'country' );
		$state   = $get( 'state' );
		if ( '' !== $state && '' !== $country && function_exists( 'WC' ) && WC() && isset( WC()->countries ) ) {
			$states = (array) WC()->countries->get_states( $country );
			$state  = isset( $states[ $state ] ) ? html_entity_decode( (string) $states[ $state ], ENT_QUOTES, 'UTF-8' ) : $state;
		}
		$state = self::local_name( $state );
		$phone = 'shipping' === $type ? $get( 'phone' ) : '';

		return [
			'name'     => $name,
			'address'  => $address,
			'state'    => $state,
			'city'     => $get( 'city' ),
			'postcode' => $get( 'postcode' ),
			'phone'    => '' !== $phone ? $phone : trim( (string) $order->get_billing_phone() ),
		];
	}

	/** «Tehran (تهران)» (نام استان‌های ووکامرس) → «تهران» */
	public static function local_name( string $name ): string {
		if ( preg_match( '/\(([^()]*\p{Arabic}[^()]*)\)\s*$/u', $name, $m ) ) {
			return trim( $m[1] );
		}

		return $name;
	}

	/**
	 * خروجی قلاب‌های صفحهٔ تشکر؛ هر سفارش فقط یک بار اجرا می‌شود.
	 * جدول جزئیات پیش‌فرض ووکامرس برداشته می‌شود (ویجت خودش نشان می‌دهد).
	 *
	 * @return array{0:string,1:string} [ پیش از صفحه، پس از خلاصه ]
	 */
	public static function hooks( $order ): array {
		$id = (int) $order->get_id();
		if ( isset( self::$hooks[ $id ] ) ) {
			return self::$hooks[ $id ];
		}
		ob_start();
		do_action( 'woocommerce_before_thankyou', $id );
		$before = (string) ob_get_clean();

		$prio = has_action( 'woocommerce_thankyou', 'woocommerce_order_details_table' );
		if ( false !== $prio ) {
			remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', (int) $prio );
		}
		ob_start();
		do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $id );
		do_action( 'woocommerce_thankyou', $id );
		$after = (string) ob_get_clean();
		if ( false !== $prio ) {
			add_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', (int) $prio );
		}

		return self::$hooks[ $id ] = [ $before, $after ];
	}

	/** دادهٔ نمونه برای ویرایشگر (طرح) */
	public static function sample( bool $failed = false ): array {
		return [
			'id'       => 0,
			'number'   => '12467891',
			'total'    => 2224000.0,
			'time'     => 1742020200, // ۲۵ اسفند ۱۴۰۳
			'count'    => 2,
			'lines'    => [
				[ 'name' => __( 'مولتی‌متر دیجیتال حرفه‌ای UNI-T', 'tekto-core' ), 'image' => 0, 'url' => '', 'meta' => [ [ 'label' => __( 'رنگ', 'tekto-core' ), 'value' => __( 'قرمز', 'tekto-core' ) ] ], 'qty' => 1, 'total' => 2224000.0 ],
			],
			'ship'     => [
				'name'     => __( 'علیرضا حکیمی', 'tekto-core' ),
				'address'  => __( 'تهران، خیابان ولیعصر، منطقه ۱۲، بلوار کاوه، کوچه ابوذر، پلاک ۱۵', 'tekto-core' ),
				'state'    => __( 'تهران', 'tekto-core' ),
				'city'     => __( 'تهران', 'tekto-core' ),
				'postcode' => '1234567890',
				'phone'    => '09123434585',
			],
			'failed'   => $failed,
			'pay_url'  => $failed ? '#' : '',
			'view_url' => '#',
			'customer' => 1,
			'payment'  => __( 'پرداخت اینترنتی', 'tekto-core' ),
			'method'   => __( 'تیپاکس', 'tekto-core' ),
		];
	}

	/* ---------- تنظیمات ووکامرس و پیشخوان ---------- */

	public static function settings( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}
		$field = [
			'title'    => __( 'نتیجهٔ سفارش (تکتو)', 'tekto-core' ),
			'desc'     => __( 'برگه‌ای که ویجت «نتیجهٔ سفارش» تکتو در آن است. بعد از پرداخت (موفق یا ناموفق) مشتری به این برگه می‌رود. خالی = صفحهٔ پیش‌فرض ووکامرس.', 'tekto-core' ),
			'id'       => self::OPTION,
			'default'  => '',
			'class'    => 'wc-page-search',
			'css'      => 'min-width:300px;',
			'type'     => 'single_select_page_with_search',
			'args'     => [ 'exclude' => function_exists( 'wc_get_page_id' ) ? [ wc_get_page_id( 'checkout' ), wc_get_page_id( 'cart' ) ] : [] ],
			'desc_tip' => true,
			'autoload' => false,
		];
		$out  = [];
		$done = false;
		foreach ( $settings as $s ) {
			$out[] = $s;
			if ( ! $done && is_array( $s ) && 'woocommerce_myaccount_page_id' === ( $s['id'] ?? '' ) ) {
				$out[] = $field;
				$done  = true;
			}
		}
		if ( ! $done ) {
			$out[] = $field;
		}

		return $out;
	}

	public static function post_states( $states, $post ) {
		if ( is_object( $post ) && (int) $post->ID === (int) get_option( self::OPTION, 0 ) ) {
			$states['tekto_order_result'] = __( 'صفحهٔ نتیجهٔ سفارش', 'tekto-core' );
		}

		return $states;
	}

	/** اولین برگه‌ای که ویجت را دارد خودکار ثبت می‌شود (اگر هنوز برگه‌ای انتخاب نشده) */
	public static function after_save( $document, $data = [] ): void {
		if ( self::page_id() || ! is_object( $document ) || ! method_exists( $document, 'get_main_id' ) ) {
			return;
		}
		$id = (int) $document->get_main_id();
		if ( 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		$elements = is_array( $data ) && isset( $data['elements'] ) ? $data['elements'] : ( method_exists( $document, 'get_elements_data' ) ? $document->get_elements_data() : [] );
		if ( self::has_widget( (array) $elements ) ) {
			update_option( self::OPTION, $id, false );
		}
	}

	public static function has_widget( array $elements ): bool {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( 'tekto-order-result' === ( $el['widgetType'] ?? '' ) || ( ! empty( $el['elements'] ) && self::has_widget( (array) $el['elements'] ) ) ) {
				return true;
			}
		}

		return false;
	}
}
