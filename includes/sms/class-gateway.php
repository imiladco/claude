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

	/** @var string نشانی سایت سامانه (برای پیوند «ورود به پنل») */
	protected $site;

	public function __construct( string $id, string $label, string $site = '' ) {
		$this->id    = $id;
		$this->label = $label;
		$this->site  = $site;
	}

	public function site(): string {
		return $this->site;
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

	/**
	 * نحوهٔ نام‌گذاری متغیرهای الگو در این سامانه:
	 *   named   نام آزاد (code، name…)
	 *   ordered فقط ترتیب مهم است ({0}، {1}…)
	 *   slots   نام‌های ثابت سامانه (مثل token، token2 کاوه‌نگار) — slots()
	 */
	public function param_style(): string {
		return 'named';
	}

	/** @return string[] */
	public function slots(): array {
		return [];
	}

	/**
	 * شکل متغیر در متن الگوی پنل همین سامانه، برای «متن پیشنهادی الگو».
	 * رشتهٔ خالی یعنی نحو این سامانه معلوم نیست.
	 */
	public function placeholder( string $name, int $index ): string {
		return '';
	}

	/**
	 * بررسی اتصال (و اعتبار باقی‌مانده) بدون ارسال پیامک.
	 * null یعنی این سامانه چنین امکانی ندارد.
	 */
	public function check( array $config ): ?Result {
		return null;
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

	/** سقف زمان اتصال (ثانیه) */
	public const CONNECT_TIMEOUT = 5;

	/** سقف زمان هر سامانه (ثانیه) */
	public const TIMEOUT = 8;

	/** @var float|null مهلت کل این درخواست (microtime)؛ Sender تنظیم می‌کند */
	public static $deadline = null;

	/**
	 * درخواست HTTP با API وردپرس (پراکسی، SSL و فیلترهای سایت رعایت می‌شود).
	 *
	 * فقط HTTPS: کلید پنل و شمارهٔ کاربر روی HTTP ساده لو می‌رود. زمان اتصال
	 * ۵ ثانیه، هر سامانه ۸ ثانیه و کل ارسال (با پشتیبان) ۱۲ ثانیه؛ کاربر پشت
	 * فرم بیشتر از این منتظر نمی‌ماند.
	 *
	 * @return array{code:int,body:string,ms:int}|Result  Result وقتی پاسخی نیامد
	 */
	protected function http( string $method, string $url, array $args = [] ) {
		if ( 0 !== stripos( $url, 'https://' ) ) {
			return Result::fail( Result::CONFIG, 'insecure', __( 'نشانی سامانه HTTPS نیست؛ ارسال انجام نشد.', 'darvazeh' ) );
		}

		$timeout = self::TIMEOUT;
		if ( null !== self::$deadline ) {
			$left = self::$deadline - microtime( true );
			if ( $left < 1 ) {
				return Result::fail( Result::TRANSIENT, 'deadline', __( 'زمان ارسال تمام شد.', 'darvazeh' ) );
			}
			$timeout = min( $timeout, $left );
		}

		$args = array_merge(
			[
				'method'      => $method,
				'timeout'     => $timeout,
				'headers'     => [],
				'redirection' => 0,
				'sslverify'   => true,
			],
			$args
		);
		$args['timeout'] = min( (float) $args['timeout'], $timeout );

		$connect = static function ( $handle ) {
			if ( defined( 'CURLOPT_CONNECTTIMEOUT' ) ) {
				curl_setopt( $handle, CURLOPT_CONNECTTIMEOUT, self::CONNECT_TIMEOUT );
			}
		};
		add_action( 'http_api_curl', $connect );
		$started  = microtime( true );
		$response = wp_remote_request( $url, apply_filters( 'darvazeh_sms_http_args', $args, $this->id, $url ) );
		$ms       = (int) round( ( microtime( true ) - $started ) * 1000 );
		remove_action( 'http_api_curl', $connect );

		if ( is_wp_error( $response ) ) {
			$text = $response->get_error_message();
			// timeout بعد از اتصال یعنی درخواست رفته و شاید پیامک فرستاده شده باشد
			$class = preg_match( '/cURL error 28|timed out/i', $text ) && ! preg_match( '/(Connection|Resolving) timed out|connect/i', $text )
				? Result::AMBIGUOUS
				: Result::TRANSIENT;
			$result          = Result::fail( $class, 'http', sprintf( /* translators: %s: error */ __( 'اتصال به سامانه برقرار نشد: %s', 'darvazeh' ), self::scrub( $text ) ) );
			$result->latency = $ms;
			return $result;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( $code >= 200 && $code < 300 && '' === trim( $body ) ) {
			$result          = Result::fail( Result::AMBIGUOUS, 'empty', __( 'سامانه پاسخ خالی داد؛ معلوم نیست پیامک ارسال شده یا نه.', 'darvazeh' ) );
			$result->latency = $ms;
			return $result;
		}

		return [
			'code' => $code,
			'body' => $body,
			'ms'   => $ms,
		];
	}

	/** «۱۲٬۳۴۵ ریال» */
	protected static function money( float $amount, string $unit ): string {
		return number_format( $amount ) . ' ' . $unit;
	}

	/** @return array<string,mixed>|null */
	protected static function json( string $body ): ?array {
		$data = json_decode( $body, true );
		return is_array( $data ) ? $data : null;
	}

	/** کلاس خطا از روی کد HTTP، وقتی سامانه کد خودش را نداد */
	protected static function http_class( int $code ): string {
		if ( 429 === $code || $code >= 500 || 0 === $code ) {
			return Result::TRANSIENT;
		}
		if ( 401 === $code || 402 === $code || 403 === $code ) {
			return Result::ACCOUNT;
		}
		return Result::CONFIG;
	}

	/** خطای HTTP بدون پیام مشخص */
	protected static function http_fail( array $res ): Result {
		return Result::fail( self::http_class( (int) $res['code'] ), 'http_' . (int) $res['code'], sprintf( /* translators: %d: HTTP status */ __( 'سامانه درخواست را نپذیرفت (کد %d).', 'darvazeh' ), $res['code'] ), $res['body'] );
	}

	/** کلید و رمز از متن خطا پاک می‌شود (کاوه‌نگار کلید را در نشانی دارد) */
	public static function scrub( string $text ): string {
		return (string) preg_replace( [ '#(/v1/)[^/\s]+#', '/(password|apikey|api_key|token)=[^&\s]+/i' ], [ '$1***', '$1=***' ], $text );
	}
}
