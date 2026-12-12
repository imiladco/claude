<?php
namespace Darvazeh\Woo;

use Darvazeh\Auth\Phone;
use Darvazeh\Auth\Settings;
use Darvazeh\Data\Phones;
use Darvazeh\Front\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ووکامرس: حساب کاربری، تسویه‌حساب (کلاسیک و بلوکی) و شمارهٔ صورتحساب.
 *
 *   حساب کاربری   فرم ورود/ثبت‌نام ووکامرس با فرم دروازه جایگزین می‌شود؛
 *                 در «جزئیات حساب» کارت تغییر شماره با تأیید پیامکی.
 *   تسویه‌حساب    suggest: پیشنهاد ورود بالای فرم (مثل «مشتری قبلی هستید؟»)
 *                 required: مهمان پیش از ورود فرم پرداخت را نمی‌بیند.
 *   صورتحساب      شمارهٔ تأییدشده پیش‌فرض است و با «قفل» در سفارش همان
 *                 ثبت می‌شود، هرچه مرورگر بفرستد.
 */
final class Integration {

	public static function hook(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'wc_get_template', [ self::class, 'template' ], 20, 2 );
		add_action( 'init', [ self::class, 'checkout_hooks' ], 20 );
		add_filter( 'render_block_woocommerce/checkout', [ self::class, 'checkout_block' ], 10 );
		add_action( 'woocommerce_before_edit_account_form', [ self::class, 'phone_card' ] );

		add_filter( 'woocommerce_checkout_get_value', [ self::class, 'checkout_value' ], 10, 2 );
		add_filter( 'woocommerce_checkout_fields', [ self::class, 'lock_field' ] );
		add_filter( 'woocommerce_checkout_posted_data', [ self::class, 'posted_data' ] );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', [ self::class, 'block_order' ], 10, 1 );
	}

	private static function phone(): string {
		return is_user_logged_in() ? Phones::phone( get_current_user_id() ) : '';
	}

	/* ---------------- قالب‌ها ---------------- */

	public static function template( string $located, string $name ): string {
		if ( 'myaccount/form-login.php' === $name && Settings::on( 'woo_account' ) ) {
			return DARVAZEH_PATH . 'templates/woo/account-login.php';
		}
		if ( 'checkout/form-checkout.php' === $name && self::checkout_gate() ) {
			return DARVAZEH_PATH . 'templates/woo/checkout-required.php';
		}
		return $located;
	}

	/** مهمان در حالت «ورود اجباری» */
	public static function checkout_gate(): bool {
		return 'required' === Settings::get( 'woo_checkout' ) && ! is_user_logged_in();
	}

	/** «مشتری قبلی هستید؟» ووکامرس جای خود را به ورود پیامکی می‌دهد */
	public static function checkout_hooks(): void {
		if ( 'suggest' !== Settings::get( 'woo_checkout' ) ) {
			return;
		}
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
		add_action( 'woocommerce_before_checkout_form', [ self::class, 'checkout_suggest' ], 10 );
	}

	public static function checkout_suggest(): void {
		if ( is_user_logged_in() ) {
			return;
		}
		echo self::suggest_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- built from Form
	}

	private static function suggest_html(): string {
		ob_start();
		?>
		<details class="dvz-woo-suggest">
			<summary><?php esc_html_e( 'قبلاً خرید کرده‌اید؟ با شمارهٔ موبایل وارد شوید', 'darvazeh' ); ?></summary>
			<?php
			echo Form::render( // phpcs:ignore WordPress.Security.EscapeOutput
				[
					'context'  => 'checkout',
					'title'    => __( 'ورود سریع با پیامک', 'darvazeh' ),
					'terms'    => false,
					'redirect' => wc_get_checkout_url(),
				]
			);
			?>
		</details>
		<?php
		return (string) ob_get_clean();
	}

	public static function required_html(): string {
		return Form::render(
			[
				'context'  => 'page',
				'title'    => __( 'برای ادامهٔ خرید وارد شوید', 'darvazeh' ),
				'subtitle' => __( 'سبد خرید شما محفوظ است؛ بعد از ورود همین‌جا برمی‌گردید.', 'darvazeh' ),
				'redirect' => wc_get_checkout_url(),
			]
		);
	}

	/** تسویه‌حساب بلوکی: همان رفتار، روی خروجی بلوک */
	public static function checkout_block( string $html ): string {
		if ( is_user_logged_in() || ! function_exists( 'wc_get_checkout_url' ) ) {
			return $html;
		}
		if ( self::checkout_gate() ) {
			return self::required_html();
		}
		return 'suggest' === Settings::get( 'woo_checkout' ) ? self::suggest_html() . $html : $html;
	}

	/* ---------------- حساب کاربری ---------------- */

	/** کارت شمارهٔ موبایل بالای «جزئیات حساب»؛ بیرون از فرم ووکامرس تا فرم تودرتو نشود */
	public static function phone_card(): void {
		if ( ! Settings::on( 'woo_phone_change' ) ) {
			return;
		}
		$phone = self::phone();
		?>
		<div class="dvz-woo-phone">
			<div class="dvz-woo-phone__row">
				<span class="dvz-woo-phone__label"><?php esc_html_e( 'شمارهٔ موبایل', 'darvazeh' ); ?></span>
				<strong class="dvz-woo-phone__value" dir="ltr"><?php echo esc_html( $phone ? Form::fa( Phone::local( $phone ) ) : '—' ); ?></strong>
			</div>
			<details>
				<summary><?php echo esc_html( $phone ? __( 'تغییر شماره', 'darvazeh' ) : __( 'افزودن شماره', 'darvazeh' ) ); ?></summary>
				<?php echo Form::render( [ 'context' => 'change' ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</details>
		</div>
		<?php
	}

	/* ---------------- شمارهٔ صورتحساب ---------------- */

	public static function checkout_value( $value, string $input ) {
		if ( 'billing_phone' === $input && ( null === $value || '' === $value ) && ( $phone = self::phone() ) ) {
			return Phone::local( $phone );
		}
		return $value;
	}

	public static function lock_field( array $fields ): array {
		if ( Settings::on( 'woo_lock_phone' ) && self::phone() && isset( $fields['billing']['billing_phone'] ) ) {
			$field                       = &$fields['billing']['billing_phone'];
			$field['custom_attributes']  = array_merge( (array) ( $field['custom_attributes'] ?? [] ), [ 'readonly' => 'readonly' ] );
			$field['default']            = Phone::local( self::phone() );
			$field['description']        = __( 'شمارهٔ تأییدشدهٔ حساب شما؛ از «جزئیات حساب» تغییرش دهید.', 'darvazeh' );
			$field['class'][]            = 'dvz-locked';
		}
		return $fields;
	}

	/** قفل واقعی سمت سرور است؛ readonly فقط راهنمای کاربر است */
	public static function posted_data( array $data ): array {
		if ( Settings::on( 'woo_lock_phone' ) && ( $phone = self::phone() ) ) {
			$data['billing_phone'] = Phone::local( $phone );
		}
		return $data;
	}

	public static function block_order( $order ): void {
		if ( Settings::on( 'woo_lock_phone' ) && ( $phone = self::phone() ) && is_object( $order ) && method_exists( $order, 'set_billing_phone' ) ) {
			$order->set_billing_phone( Phone::local( $phone ) );
		}
	}
}
