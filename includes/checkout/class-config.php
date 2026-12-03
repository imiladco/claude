<?php
namespace Tekto_Core\Checkout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات نرمال‌شدهٔ ویجت «صفحهٔ پرداخت» که سرور هم به آن نیاز دارد.
 *
 * درخواست‌های ووکامرس (update_order_review و ثبت سفارش) از ویجت خبر ندارند؛
 * ولی اعتبارسنجی (فیلدهای الزامی، موبایل، کد پستی) و HTML بخش‌هایی که زنده
 * عوض می‌شوند (روش‌های ارسال، جمع‌ها، روش‌های پرداخت، کالاها) باید دقیقاً
 * همان تنظیمات ویجت را داشته باشند. پس ویجت هنگام نمایش، این آرایه را با
 * یک هش ذخیره می‌کند و فرم فقط «هش + امضا» را می‌فرستد (input[name=tekto_co]).
 * سرور امضا را بررسی و همان تنظیمات را بار می‌کند؛ کاربر نمی‌تواند قواعد را
 * عوض کند (مثلاً فیلد الزامی را اختیاری کند).
 */
final class Config {

	public const FIELD  = 'tekto_co';
	private const OPTION = 'tekto_checkout_configs';
	private const KEEP   = 12;

	/** کلید فیلد ویجت ← فیلد ووکامرس */
	public const MAP = [
		'first_name' => 'billing_first_name',
		'last_name'  => 'billing_last_name',
		'phone'      => 'billing_phone',
		'email'      => 'billing_email',
		'state'      => 'billing_state',
		'city'       => 'billing_city',
		'address'    => 'billing_address_1',
		'unit'       => 'billing_address_2',
		'postcode'   => 'billing_postcode',
		'title'      => 'billing_tekto_title',
		'company'    => 'billing_company',
		'notes'      => 'order_comments',
	];

	/** فیلدهای هستهٔ ووکامرس در گروه billing (بقیه از افزونه‌های دیگرند و حفظ می‌شوند) */
	public const CORE = [ 'billing_first_name', 'billing_last_name', 'billing_company', 'billing_country', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode', 'billing_phone', 'billing_email' ];

	/** @var array|null */
	private static $current = null;

	/** @var bool */
	private static $looked = false;

	/** فیلدهای پیش‌فرض (طرح): [key, label, required, width desktop, width mobile] */
	public static function default_fields(): array {
		$f = static function ( string $key, string $label, string $req = 'yes', int $w = 50, string $extra = '' ): array {
			// _id ثابت: کلاس elementor-repeater-item-* هر فیلد (عرض جدا) حتی پیش از ذخیرهٔ ویجت
			return [ '_id' => 'tkco' . substr( md5( $key ), 0, 3 ), 'field' => $key, 'label' => $label, 'required' => $req, 'width' => [ 'unit' => '%', 'size' => $w ], 'width_mobile' => [ 'unit' => '%', 'size' => 100 ], 'heading' => $extra ];
		};

		return [
			$f( 'first_name', __( 'نام', 'tekto-core' ) ),
			$f( 'last_name', __( 'نام خانوادگی', 'tekto-core' ) ),
			$f( 'phone', __( 'شماره تماس', 'tekto-core' ) ),
			$f( 'email', __( 'آدرس ایمیل', 'tekto-core' ), 'no' ),
			$f( 'heading', '', 'no', 100, __( 'نشانی تحویل', 'tekto-core' ) ),
			$f( 'state', __( 'استان', 'tekto-core' ) ),
			$f( 'city', __( 'شهرستان', 'tekto-core' ) ),
			$f( 'address', __( 'نشانی دقیق', 'tekto-core' ), 'yes', 100 ),
			$f( 'title', __( 'نام آدرس', 'tekto-core' ), 'no', 33 ),
			$f( 'postcode', __( 'کد پستی', 'tekto-core' ), 'yes', 33 ),
			$f( 'unit', __( 'پلاک / واحد', 'tekto-core' ), 'yes', 33 ),
		];
	}

	/** فیلدهای ویجت ← فهرست نرمال‌شده (بدون تکرار؛ «عنوان» آزاد) */
	public static function fields( array $items ): array {
		$out  = [];
		$seen = [];
		foreach ( $items as $i => $it ) {
			$key = (string) ( $it['field'] ?? '' );
			$id  = isset( $it['_id'] ) && '' !== (string) $it['_id'] ? sanitize_html_class( (string) $it['_id'] ) : 'f' . $i;
			if ( 'heading' === $key ) {
				$text = trim( (string) ( $it['heading'] ?? '' ) );
				if ( '' !== $text ) {
					$out[] = [ 'type' => 'heading', 'text' => $text, 'id' => $id ];
				}
				continue;
			}
			if ( ! isset( self::MAP[ $key ] ) || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$label        = trim( (string) ( $it['label'] ?? '' ) );
			$out[]        = [
				'type'        => 'field',
				'key'         => $key,
				'wc'          => self::MAP[ $key ],
				'label'       => $label,
				'placeholder' => trim( (string) ( $it['placeholder'] ?? '' ) ),
				'required'    => 'yes' === ( $it['required'] ?? 'yes' ),
				'id'          => $id,
			];
		}

		return $out;
	}

	/* ---------- ذخیره و بازیابی ---------- */

	public static function hash( array $cfg ): string {
		return substr( md5( (string) wp_json_encode( $cfg ) ), 0, 16 );
	}

	public static function sign( string $hash ): string {
		return $hash . '.' . substr( wp_hash( 'tekto_co|' . $hash ), 0, 12 );
	}

	/** «hash.sig» ← hash یا '' */
	public static function verify( string $ref ): string {
		$ref = trim( $ref );
		if ( ! preg_match( '/^([a-f0-9]{16})\.([a-f0-9]{12})$/', $ref, $m ) ) {
			return '';
		}

		return hash_equals( substr( wp_hash( 'tekto_co|' . $m[1] ), 0, 12 ), $m[2] ) ? $m[1] : '';
	}

	/** ذخیره (فقط اگر تازه باشد) و ارجاع امضاشده */
	public static function store( array $cfg ): string {
		$hash = self::hash( $cfg );
		$all  = get_option( self::OPTION, [] );
		$all  = is_array( $all ) ? $all : [];
		if ( ! isset( $all[ $hash ] ) ) {
			$all[ $hash ] = $cfg;
			if ( count( $all ) > self::KEEP ) {
				$all = array_slice( $all, -self::KEEP, null, true );
			}
			update_option( self::OPTION, $all, false );
		}

		return self::sign( $hash );
	}

	public static function load( string $ref ): ?array {
		$hash = self::verify( $ref );
		if ( '' === $hash ) {
			return null;
		}
		$all = get_option( self::OPTION, [] );

		return is_array( $all ) && isset( $all[ $hash ] ) && is_array( $all[ $hash ] ) ? $all[ $hash ] : null;
	}

	/* ---------- تنظیمات فعال همین درخواست ---------- */

	/** ویجت هنگام نمایش، تنظیماتش را فعال می‌کند (فیلترهای فیلد همان را می‌بینند) */
	public static function activate( ?array $cfg ): void {
		self::$current = $cfg;
		self::$looked  = true;
	}

	/**
	 * تنظیمات درخواست جاری: ویجتی که الان نمایش داده می‌شود، یا ارجاع
	 * امضاشدهٔ فرم (ثبت سفارش: $_POST['tekto_co']؛ به‌روزرسانی: post_data).
	 */
	public static function current(): ?array {
		if ( self::$looked ) {
			return self::$current;
		}
		self::$looked = true;
		$ref          = self::ref_from_request();
		if ( '' !== $ref ) {
			self::$current = self::load( $ref );
		}

		return self::$current;
	}

	public static function ref_from_request(): string {
		// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن ارجاع؛ ووکامرس خودش nonce را بررسی می‌کند.
		if ( isset( $_POST[ self::FIELD ] ) && is_string( $_POST[ self::FIELD ] ) ) {
			return sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );
		}
		if ( isset( $_POST['post_data'] ) && is_string( $_POST['post_data'] ) ) {
			parse_str( wp_unslash( $_POST['post_data'] ), $data );
			if ( isset( $data[ self::FIELD ] ) && is_string( $data[ self::FIELD ] ) ) {
				return sanitize_text_field( $data[ self::FIELD ] );
			}
		}
		// phpcs:enable

		return '';
	}

	/** برای تست‌ها */
	public static function reset(): void {
		self::$current = null;
		self::$looked  = false;
	}
}
