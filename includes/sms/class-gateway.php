<?php
namespace Darvazeh\Sms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پایهٔ هر سامانهٔ پیامکی.
 *
 * هر سامانه فقط سه چیز را می‌داند: فیلدهای اتصال (نام کاربری، کلید…)،
 * حالت پیام (الگو یا متن) و نحوهٔ ارسال یک Message. ساخت پیام از تنظیمات،
 * سامانهٔ پشتیبان و گزارش‌گیری کار Sender است.
 *
 * برای افزودن سامانهٔ تازه کلاسی از این پایه بسازید و با فیلتر
 * «darvazeh_sms_gateways» ثبتش کنید.
 */
abstract class Gateway {

	/** پیام با شناسهٔ الگو و متغیرها (خط خدماتی، مناسب کد تأیید) */
	public const PATTERN = 'pattern';

	/** پیام با متن کامل */
	public const TEXT = 'text';

	/** @var string */
	protected $id;

	/** @var string */
	protected $label;

	public function __construct( string $id, string $label ) {
		$this->id    = $id;
		$this->label = $label;
	}

	public function id(): string {
		return $this->id;
	}

	public function label(): string {
		return $this->label;
	}

	public function mode(): string {
		return self::PATTERN;
	}

	/**
	 * فیلدهای اتصال.
	 *
	 * @return array<string,array{label:string,type:string,desc?:string,default?:string,optional?:bool}>
	 *         type: text | secret | number | checkbox
	 */
	abstract public function fields(): array;

	/** متغیرهای پیش‌فرض الگوی کد (راهنمای خانهٔ «متغیرها») */
	public function params_hint(): string {
		return 'code';
	}

	/** توضیح نحوهٔ نوشتن متغیرها برای همین سامانه */
	public function params_help(): string {
		return __( 'نام متغیرهای الگو را هر کدام در یک خط بنویسید؛ مثلاً code. اگر نام متغیر در سامانه فرق دارد: نام‌در‌سامانه=متغیر، مثل otp=code.', 'darvazeh' );
	}

	abstract public function send( Message $message, array $config ): Result;

	/** همهٔ فیلدهای الزامی پر شده‌اند؟ */
	public function ready( array $config ): bool {
		foreach ( $this->fields() as $key => $field ) {
			if ( empty( $field['optional'] ) && 'checkbox' !== $field['type'] && '' === trim( (string) ( $config[ $key ] ?? '' ) ) ) {
				return false;
			}
		}
		return true;
	}

	/* ---------------- ابزار مشترک ---------------- */

	/**
	 * درخواست HTTP با API وردپرس (پراکسی، SSL و فیلترهای سایت رعایت می‌شود).
	 *
	 * @return array{code:int,body:string}|Result  Result فقط وقتی اتصال برقرار نشد
	 */
	protected function http( string $method, string $url, array $args = [] ) {
		$args = array_merge(
			[
				'method'  => $method,
				'timeout' => 15,
				'headers' => [],
			],
			$args
		);

		$response = wp_remote_request( $url, apply_filters( 'darvazeh_sms_http_args', $args, $this->id, $url ) );

		if ( is_wp_error( $response ) ) {
			return Result::fail( 'http', sprintf( /* translators: %s: error */ __( 'اتصال به سامانه برقرار نشد: %s', 'darvazeh' ), $response->get_error_message() ) );
		}

		return [
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => (string) wp_remote_retrieve_body( $response ),
		];
	}

	/** @return array<string,mixed>|null */
	protected static function json( string $body ): ?array {
		$data = json_decode( $body, true );
		return is_array( $data ) ? $data : null;
	}

	/** خطای HTTP بدون پیام مشخص */
	protected static function http_fail( array $res ): Result {
		return Result::fail( 'rejected', sprintf( /* translators: %d: HTTP status */ __( 'سامانه درخواست را نپذیرفت (کد %d).', 'darvazeh' ), $res['code'] ), $res['body'] );
	}
}
