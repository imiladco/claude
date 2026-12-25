<?php
namespace Cnckaran_Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * قالب‌بندی عدد بدون وابستگی به وردپرس، تا هم تست‌پذیر باشد و هم
 * دقیقاً همان کاری را بکند که نسخهٔ جاوااسکریپتی (assets/js) می‌کند.
 */
final class Number_Formatter {

	private const FA = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];

	/** @var int */
	private $decimals;

	/** @var string */
	private $decimal_sep;

	/** @var string */
	private $thousand_sep;

	/** @var bool */
	private $persian;

	public function __construct( int $decimals = 0, string $decimal_sep = '.', string $thousand_sep = ',', bool $persian = true ) {
		$this->decimals     = max( 0, $decimals );
		$this->decimal_sep  = $decimal_sep;
		// جداکنندهٔ هزارگان هم‌شکل با اعشار، عدد را دوپهلو می‌کند
		$this->thousand_sep = ( $this->decimals > 0 && $thousand_sep === $decimal_sep ) ? '' : $thousand_sep;
		$this->persian      = $persian;
	}

	/** تنظیمات ووکامرس، با امکان جایگزینی جداکنندهٔ هزارگان و نوع ارقام */
	public static function from_woocommerce( ?string $thousand_sep = null, bool $persian = true ): self {
		return new self(
			function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 0,
			function_exists( 'wc_get_price_decimal_separator' ) ? (string) wc_get_price_decimal_separator() : '.',
			null !== $thousand_sep ? $thousand_sep : ( function_exists( 'wc_get_price_thousand_separator' ) ? (string) wc_get_price_thousand_separator() : ',' ),
			$persian
		);
	}

	public function format( $value ): string {
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			return '';
		}

		$number = number_format( (float) $value, $this->decimals, $this->decimal_sep, $this->thousand_sep );

		// ووکامرس هم صفرهای انتهایی اعشار را با این فیلتر حذف می‌کند
		if ( $this->decimals > 0 && function_exists( 'apply_filters' ) && apply_filters( 'woocommerce_price_trim_zeros', false ) ) {
			$number = rtrim( rtrim( $number, '0' ), $this->decimal_sep );
		}

		return $this->digits( $number );
	}

	/** ارقام لاتین را (در صورت فعال بودن) فارسی می‌کند */
	public function digits( string $text ): string {
		return $this->persian ? self::to_persian( $text ) : $text;
	}

	public static function to_persian( string $text ): string {
		return str_replace( [ '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ], self::FA, $text );
	}

	/** برای ارسال به جاوااسکریپت */
	public function to_array(): array {
		return [
			'decimals'    => $this->decimals,
			'decimalSep'  => $this->decimal_sep,
			'thousandSep' => $this->thousand_sep,
			'persian'     => $this->persian,
		];
	}
}
