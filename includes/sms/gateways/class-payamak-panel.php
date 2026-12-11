<?php
namespace Darvazeh\Sms\Gateways;

use Darvazeh\Sms\Gateway;
use Darvazeh\Sms\Message;
use Darvazeh\Sms\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ملی‌پیامک و فراپیامک (زیرساخت payamak-panel).
 *
 * ارسال با «خط خدماتی اشتراکی» (BaseServiceNumber): شناسهٔ متن (bodyId) و
 * مقدار متغیرها به ترتیب، جداشده با «;». نسخهٔ REST به افزونهٔ SOAP روی
 * هاست نیاز ندارد.
 */
class Payamak_Panel extends Gateway {

	public const ENDPOINT = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';

	/** پیام‌های شناخته‌شدهٔ مقدار منفی/کوچک Value */
	private const ERRORS = [
		'-10' => 'متغیرها شامل لینک هستند.',
		'-7'  => 'خطا در شماره فرستنده؛ با پشتیبانی تماس بگیرید.',
		'-6'  => 'خطای داخلی سامانه.',
		'-5'  => 'متن ارسالی با متغیرهای الگو هم‌خوانی ندارد.',
		'-4'  => 'کد متن (bodyId) معتبر نیست یا هنوز تأیید نشده.',
		'-3'  => 'خط ارسالی در سیستم تعریف نشده.',
		'-2'  => 'محدودیت تعداد شماره.',
		'-1'  => 'دسترسی ارسال با این وب‌سرویس غیرفعال است.',
		'0'   => 'نام کاربری یا رمز عبور اشتباه است.',
		'2'   => 'اعتبار کافی نیست.',
		'6'   => 'سامانه در حال به‌روزرسانی است.',
		'7'   => 'متن حاوی کلمهٔ فیلترشده است.',
		'9'   => 'ارسال از خطوط عمومی از طریق وب‌سرویس ممکن نیست.',
		'10'  => 'کاربر فعال نیست.',
		'11'  => 'پیام ارسال نشد.',
		'12'  => 'مدارک کاربر کامل نیست.',
		'35'  => 'شماره گیرنده در لیست سیاه مخابرات است.',
	];

	private const CLASSES = [
		'6'     => Result::TRANSIENT,
		'11'    => Result::TRANSIENT,
		'0'     => Result::ACCOUNT,
		'2'     => Result::ACCOUNT,
		'3'     => Result::ACCOUNT,
		'4'     => Result::ACCOUNT,
		'10'    => Result::ACCOUNT,
		'12'    => Result::ACCOUNT,
		'-1'    => Result::ACCOUNT,
		'-111'  => Result::ACCOUNT,
		'-1011' => Result::ACCOUNT,
		'-1099' => Result::ACCOUNT,
		'-108'  => Result::ACCOUNT,
		'16'    => Result::RECIPIENT,
		'18'    => Result::RECIPIENT,
		'35'    => Result::RECIPIENT,
	];

	public static function classify( string $value ): string {
		return self::CLASSES[ $value ] ?? Result::CONFIG;
	}

	/**
	 * شناسهٔ ارسال (recId) عددی بزرگ است و کدهای خطا عددهای کوچک؛ طول شناسه
	 * ثابت نیست (شرط قبلی «بیشتر از ۱۵ رقم» ارسال موفق را خطا می‌گرفت).
	 */
	public static function is_rec_id( string $value ): bool {
		return 1 === preg_match( '/^\d{4,}$/', $value ) && ! isset( self::ERRORS[ $value ] );
	}

	public function fields(): array {
		return [
			'username' => [ 'label' => __( 'نام کاربری پنل', 'darvazeh' ), 'type' => 'text' ],
			'password' => [ 'label' => __( 'رمز عبور یا کلید API پنل', 'darvazeh' ), 'type' => 'secret' ],
		];
	}

	public function param_style(): string {
		return 'ordered';
	}

	public function placeholder( string $name, int $index ): string {
		return '{' . $index . '}';
	}

	/** اعتبار پنل (GetCredit) */
	public function check( array $config ): ?Result {
		$res = $this->http(
			'POST',
			'https://rest.payamak-panel.com/api/SendSMS/GetCredit',
			[ 'body' => [ 'username' => (string) $config['username'], 'password' => (string) $config['password'] ] ]
		);
		if ( $res instanceof Result ) {
			return $res;
		}
		$data = self::json( $res['body'] );
		if ( is_array( $data ) && 1 === (int) ( $data['RetStatus'] ?? 0 ) ) {
			/* translators: %s: credit */
			return Result::ok( '', 0, sprintf( __( 'اتصال برقرار است. اعتبار پنل: %s', 'darvazeh' ), number_format( (float) $data['Value'], 0 ) ) );
		}
		$value = is_array( $data ) ? (string) ( $data['Value'] ?? '' ) : '';
		return Result::fail( self::classify( $value ), $value, self::ERRORS[ $value ] ?? __( 'نام کاربری یا رمز عبور پذیرفته نشد.', 'darvazeh' ), $res['body'] );
	}

	public function params_help(): string {
		return __( 'این سامانه فقط ترتیب متغیرها را می‌شناسد: هر خط یک متغیر، به همان ترتیب {0}، {1}… در متن الگو. مثلاً برای «کد شما {0}» فقط code.', 'darvazeh' );
	}

	public function send( Message $message, array $config ): Result {
		$res = $this->http(
			'POST',
			self::ENDPOINT,
			[
				'body' => [
					'username' => (string) $config['username'],
					'password' => (string) $config['password'],
					'text'     => implode( ';', array_values( $message->values ) ),
					'to'       => $message->to,
					'bodyId'   => $message->pattern,
				],
			]
		);
		if ( $res instanceof Result ) {
			return $res;
		}

		$data  = self::json( $res['body'] );
		$value = is_array( $data ) ? (string) ( $data['Value'] ?? '' ) : '';

		if ( is_array( $data ) && 1 === (int) ( $data['RetStatus'] ?? 0 ) && self::is_rec_id( $value ) ) {
			return Result::ok( $value );
		}

		if ( isset( self::ERRORS[ $value ] ) ) {
			return Result::fail( self::classify( $value ), $value, self::ERRORS[ $value ], $res['body'] );
		}

		$text = is_array( $data ) ? (string) ( $data['StrRetStatus'] ?? '' ) : '';
		return '' !== $text ? Result::fail( self::classify( $value ), '' !== $value ? $value : 'rejected', $text, $res['body'] ) : self::http_fail( $res );
	}
}
