<?php
namespace Darban\Woo;

use Darban\Auth\Phone;
use Darban\Auth\Settings;
use Darban\Data\Phones;
use Darban\Front\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ووکامرس: حساب کاربری، تسویه‌حساب (کلاسیک و بلوکی) و شمارهٔ صورتحساب.
 *
 *   حساب کاربری   فرم ورود/ثبت‌نام ووکامرس با فرم دربان جایگزین می‌شود؛
 *                 در «جزئیات حساب» کارت تغییر شماره با تأیید پیامکی.
 *   تسویه‌حساب    suggest: پیشنهاد ورود بالای فرم (مثل «مشتری قبلی هستید؟»)
 *                 required: جای فرم پرداخت، فرم ورود همان‌جا.
 *                 redirect: مهمان به صفحهٔ ورود می‌رود و بعد خودکار برمی‌گردد.
 *                 blur:     صفحهٔ پرداخت محو و غیرفعال، با دکمهٔ ورود روی آن.
 *                 در سه حالت آخر قفل واقعی روی سرور است: ثبت سفارش مهمان، چه از
 *                 فرم کلاسیک و چه از Store API، رد می‌شود؛ برداشتن بلور با
 *                 ابزار مرورگر فقط یک فرم بی‌اثر نشان می‌دهد.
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

		// قفل سمت سرور برای required / redirect / blur
		add_action( 'woocommerce_after_checkout_validation', [ self::class, 'refuse_classic' ], 1, 2 );
		add_filter( 'rest_pre_dispatch', [ self::class, 'refuse_store_api' ], 10, 3 );
		add_action( 'template_redirect', [ self::class, 'redirect_guest' ], 5 );
		add_action( 'template_redirect', [ self::class, 'redirect_account' ], 6 );
		add_filter( 'darban_form_args', [ self::class, 'login_page_args' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'early_assets' ] );
	}

	/** پوشش محو باید از اولین نقاشی صفحه سر جایش باشد، نه وقتی CSS در پابرگ برسد */
	public static function early_assets(): void {
		if ( self::blur() && self::on_checkout() ) {
			\Darban\Front\Assets::enqueue( 'vazirmatn' === Settings::get( 'font' ) );
		}
	}

	public const LOCKED = [ 'required', 'redirect', 'blur' ];

	private static function mode(): string {
		return (string) Settings::get( 'woo_checkout' );
	}

	/** مهمانی که تا ورود نکند نمی‌تواند سفارش ثبت کند */
	public static function locked(): bool {
		return in_array( self::mode(), self::LOCKED, true ) && ! is_user_logged_in();
	}

	private static function login_message(): string {
		return __( 'برای ثبت سفارش ابتدا با شمارهٔ موبایل وارد شوید.', 'darban' );
	}

	public static function refuse_classic( $data, $errors ): void {
		if ( self::locked() && $errors instanceof \WP_Error ) {
			$errors->add( 'darban_login_required', self::login_message() );
		}
	}

	/** تسویه‌حساب بلوکی و هر کلاینت دیگری که مستقیم Store API را صدا بزند */
	public static function refuse_store_api( $result, $server, $request ) {
		if ( null !== $result || ! $request instanceof \WP_REST_Request || 'POST' !== $request->get_method() ) {
			return $result;
		}
		if ( preg_match( '#^/wc/store(/v\d+)?/checkout#', $request->get_route() ) && self::locked() ) {
			return new \WP_Error( 'darban_login_required', self::login_message(), [ 'status' => 401 ] );
		}
		return $result;
	}

	private static function on_checkout(): bool {
		return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' );
	}

	/** حالت redirect: پیش از دیدن صفحهٔ پرداخت، صفحهٔ ورود؛ بعد خودکار برمی‌گردد */
	public static function redirect_guest(): void {
		if ( 'redirect' !== self::mode() || is_user_logged_in() || ! self::on_checkout() ) {
			return;
		}
		$url = \Darban\Front\Login_Page::url( wc_get_checkout_url() );
		if ( '' === $url ) {
			return; // بدون صفحهٔ ورود، همان فرم درجا (مثل required)
		}
		wp_safe_redirect( add_query_arg( 'dbn_for', 'checkout', $url ) );
		exit;
	}

	/**
	 * «حساب کاربری من» و همهٔ زیرصفحه‌هایش (سفارش‌ها، آدرس‌ها، …) برای مهمان
	 * به صفحهٔ ورود دربان می‌روند و بعد از ورود به همان نشانی برمی‌گردند.
	 *
	 * دست نمی‌خورد: «فراموشی رمز» (پیوند بازیابی ایمیلی باید باز شود)، خروج،
	 * و وقتی صفحهٔ ورود خودِ «حساب کاربری من» است (حلقهٔ بی‌پایان).
	 */
	public static function redirect_account(): void {
		if ( ! Settings::on( 'woo_account_redirect' ) || is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return;
		}
		$login = \Darban\Front\Login_Page::id();
		if ( ! $login || (int) wc_get_page_id( 'myaccount' ) === $login || is_page( $login ) ) {
			return;
		}
		foreach ( [ 'lost-password', 'customer-logout' ] as $endpoint ) {
			if ( is_wc_endpoint_url( $endpoint ) ) {
				return;
			}
		}
		$back = wc_get_page_permalink( 'myaccount' );
		if ( isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ) {
			$here = set_url_scheme( 'http://' . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
			$back = (string) wp_validate_redirect( $here, $back );
		}
		wp_safe_redirect( add_query_arg( 'dbn_for', 'account', \Darban\Front\Login_Page::url( $back ) ) );
		exit;
	}

	/** صفحهٔ ورود وقتی از تسویه‌حساب آمده: متن مناسب همان موقعیت */
	public static function login_page_args( array $args ): array {
		if ( 'page' === $args['context'] && isset( $_GET['dbn_for'] ) && 'checkout' === $_GET['dbn_for'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$args['title']    = __( 'برای ادامهٔ خرید وارد شوید', 'darban' );
			$args['subtitle'] = __( 'سبد خرید شما محفوظ است؛ بعد از ورود خودکار به صفحهٔ پرداخت برمی‌گردید.', 'darban' );
		}
		return $args;
	}

	private static function phone(): string {
		return is_user_logged_in() ? Phones::phone( get_current_user_id() ) : '';
	}

	/* ---------------- قالب‌ها ---------------- */

	public static function template( string $located, string $name ): string {
		if ( 'myaccount/form-login.php' === $name && Settings::on( 'woo_account' ) ) {
			return DARBAN_PATH . 'templates/woo/account-login.php';
		}
		if ( 'checkout/form-checkout.php' === $name && self::checkout_gate() ) {
			return DARBAN_PATH . 'templates/woo/checkout-required.php';
		}
		return $located;
	}

	/** مهمان، وقتی فرم پرداخت جایش را به فرم ورود می‌دهد (required، یا redirect بدون صفحهٔ ورود) */
	public static function checkout_gate(): bool {
		if ( is_user_logged_in() ) {
			return false;
		}
		$mode = self::mode();
		return 'required' === $mode || ( 'redirect' === $mode && ! \Darban\Front\Login_Page::id() );
	}

	public static function blur(): bool {
		return 'blur' === self::mode() && ! is_user_logged_in();
	}

	/** «مشتری قبلی هستید؟» ووکامرس جای خود را به ورود پیامکی می‌دهد */
	public static function checkout_hooks(): void {
		$mode = self::mode();
		if ( 'off' !== $mode ) {
			remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
		}
		if ( 'suggest' === $mode ) {
			add_action( 'woocommerce_before_checkout_form', [ self::class, 'checkout_suggest' ], 10 );
		}
		if ( 'blur' === $mode ) {
			// پوشش دور تا دور فرم کلاسیک: پیش از اعلان‌ها تا بعد از فرم
			add_action( 'woocommerce_before_checkout_form', [ self::class, 'blur_open' ], 1 );
			add_action( 'woocommerce_after_checkout_form', [ self::class, 'blur_close' ], 999 );
		}
	}

	public static function blur_open(): void {
		if ( self::blur() ) {
			echo self::veil_open(); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function blur_close(): void {
		if ( self::blur() ) {
			echo self::veil_close(); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	private static function veil_open(): string {
		// inert: نه کلیک، نه تب، نه صفحه‌خوان؛ blur فقط ظاهر است
		return '<div class="dbn-gate" style="' . esc_attr( Form::vars() ) . '"><div class="dbn-gate__content" inert aria-hidden="true">';
	}

	private static function veil_close(): string {
		$id   = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'dbn-gate-' ) : uniqid( 'dbn-gate-' );
		$back = wc_get_checkout_url();
		$href = \Darban\Front\Login_Page::url( $back );
		$href = '' !== $href ? add_query_arg( 'dbn_for', 'checkout', $href ) : wp_login_url( $back );
		ob_start();
		?>
		</div>
		<div class="dbn-gate__veil">
			<div class="dbn-gate__card" role="region" aria-label="<?php esc_attr_e( 'ورود برای پرداخت', 'darban' ); ?>">
				<span class="dbn-gate__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3"/></svg></span>
				<strong class="dbn-gate__title"><?php esc_html_e( 'برای ادامهٔ خرید وارد شوید', 'darban' ); ?></strong>
				<p class="dbn-gate__text"><?php esc_html_e( 'سبد خرید شما محفوظ است. با شمارهٔ موبایل وارد شوید یا ثبت‌نام کنید؛ بعد از ورود، همین صفحهٔ پرداخت باز می‌شود.', 'darban' ); ?></p>
				<a class="dbn-gate__btn" href="<?php echo esc_url( $href ); ?>" data-dbn-gate="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'ورود / ثبت‌نام با موبایل', 'darban' ); ?></a>
			</div>
		</div>
		<dialog class="dbn-gate__dialog" id="<?php echo esc_attr( $id ); ?>" aria-label="<?php esc_attr_e( 'ورود یا ثبت‌نام', 'darban' ); ?>">
			<button type="button" class="dbn-gate__close" data-dbn-close aria-label="<?php esc_attr_e( 'بستن', 'darban' ); ?>">×</button>
			<?php
			echo Form::render( // phpcs:ignore WordPress.Security.EscapeOutput
				[
					'context'  => 'checkout',
					'title'    => __( 'ورود یا ثبت‌نام', 'darban' ),
					'subtitle' => __( 'بعد از ورود، صفحهٔ پرداخت باز می‌شود.', 'darban' ),
					'redirect' => $back,
				]
			);
			?>
		</dialog>
		</div>
		<?php
		return (string) ob_get_clean();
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
		<details class="dbn-woo-suggest">
			<summary><?php esc_html_e( 'قبلاً خرید کرده‌اید؟ با شمارهٔ موبایل وارد شوید', 'darban' ); ?></summary>
			<?php
			echo Form::render( // phpcs:ignore WordPress.Security.EscapeOutput
				[
					'context'  => 'checkout',
					'title'    => __( 'ورود سریع با پیامک', 'darban' ),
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
				'title'    => __( 'برای ادامهٔ خرید وارد شوید', 'darban' ),
				'subtitle' => __( 'سبد خرید شما محفوظ است؛ بعد از ورود همین‌جا برمی‌گردید.', 'darban' ),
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
		if ( self::blur() ) {
			return self::veil_open() . $html . self::veil_close();
		}
		return 'suggest' === self::mode() ? self::suggest_html() . $html : $html;
	}

	/* ---------------- حساب کاربری ---------------- */

	/** کارت شمارهٔ موبایل بالای «جزئیات حساب»؛ بیرون از فرم ووکامرس تا فرم تودرتو نشود */
	public static function phone_card(): void {
		if ( ! Settings::on( 'woo_phone_change' ) ) {
			return;
		}
		$phone = self::phone();
		?>
		<div class="dbn-woo-phone">
			<div class="dbn-woo-phone__row">
				<span class="dbn-woo-phone__label"><?php esc_html_e( 'شمارهٔ موبایل', 'darban' ); ?></span>
				<strong class="dbn-woo-phone__value" dir="ltr"><?php echo esc_html( $phone ? Form::fa( Phone::local( $phone ) ) : '—' ); ?></strong>
			</div>
			<details>
				<summary><?php echo esc_html( $phone ? __( 'تغییر شماره', 'darban' ) : __( 'افزودن شماره', 'darban' ) ); ?></summary>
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
			$field['description']        = __( 'شمارهٔ تأییدشدهٔ حساب شما؛ از «جزئیات حساب» تغییرش دهید.', 'darban' );
			$field['class'][]            = 'dbn-locked';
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
