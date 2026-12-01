<?php
namespace Tekto_Core\Widgets\Price_Filter;

use Tekto_Core\Integrations\List_Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «فیلتر قیمت».
 */
final class Config {

	public $source = 'archive';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';

	public $title = '';
	public $show_title = true;
	public $collapsible = true;
	/** @var string open | closed | closed_mobile */
	public $state = 'open';

	/**
	 * شکل نمایش مبلغ:
	 *  auto     «۱۲ میلیون و ۸۰۰ هزار تومان» (هر مبلغ با واحد خودش)
	 *  compact  «۱۲٫۸ میلیون تومان»
	 *  full     «۱۲٬۸۰۰٬۰۰۰ تومان»
	 *  1000 / 1000000  همه به «هزار …» یا «میلیون …»
	 */
	public $mode = 'auto';
	/** نام واحد پول فروشگاه بدون «هزار» (تومان، ریال، $…) و ضریبِ «هزار» خودش */
	public $currency = '';
	public $currency_factor = 1;
	/** واحد خانه‌های «از/تا» نسبت به واحد پول (۱، ۱۰۰۰، ۱۰۰۰۰۰۰) */
	public $input_unit = 1;
	public $input_suffix = '';
	/** @var string smart (لگاریتمی وقتی بازه پهن است) | linear */
	public $scale = 'smart';
	public $from_label = '';
	public $to_label = '';

	public $show_slider = true;
	public $show_labels = true;
	public $show_inputs = true;
	/** گام به واحد پول (تومان)؛ ۰ = خودکار و متناسب با هر مبلغ */
	public $step = 0;
	/** @var string auto (کمترین/بیشترین همین فهرست) | fixed */
	public $bounds = 'auto';
	public $fixed_min = 0;
	public $fixed_max = 0;
	public $in_stock = true;
	/** @var string instant | button */
	public $apply = 'instant';
	public $apply_text = '';
	public $persian = true;
	public $remember = true;

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->source    = List_Source::source( $s['source'] ?? 'archive' );
		$c->query_id  = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->jet_query = absint( $s['jet_query'] ?? 0 );
		$c->target    = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );

		$c->title       = $text( 'title', __( 'محدوده قیمت', 'tekto-core' ) );
		$c->show_title  = $on( 'show_title', true );
		$c->collapsible = $on( 'collapsible', true );
		$c->state       = in_array( $s['state'] ?? '', [ 'closed', 'closed_mobile' ], true ) ? $s['state'] : 'open';

		$mode    = (string) ( $s['unit'] ?? 'auto' );
		$c->mode = '1' === $mode ? 'full' : ( in_array( $mode, [ 'auto', 'compact', 'full', '1000', '1000000' ], true ) ? $mode : 'auto' );
		[ $c->currency, $c->currency_factor ] = self::currency();
		$c->currency = $text( 'label_suffix', $c->currency );
		if ( ! self::persian( $c->currency ) && in_array( $c->mode, [ 'auto', 'compact' ], true ) ) {
			$c->mode = 'full'; // «میلیون» کنار $ معنا ندارد
		}
		$c->input_unit   = is_numeric( $c->mode ) ? (int) $c->mode : 1;
		$c->input_suffix = $text( 'input_suffix', self::unit_label( $c->input_unit, $c->currency ) );
		$c->scale        = 'linear' === ( $s['scale'] ?? '' ) ? 'linear' : 'smart';
		$c->from_label   = $text( 'from_label', __( 'از قیمت :', 'tekto-core' ) );
		$c->to_label     = $text( 'to_label', __( 'تا قیمت :', 'tekto-core' ) );

		$c->show_slider = $on( 'show_slider', true );
		$c->show_labels = $on( 'show_labels', true );
		$c->show_inputs = $on( 'show_inputs', true );
		$c->step        = max( 0, (float) ( $s['step'] ?? 0 ) );
		$c->bounds      = 'fixed' === ( $s['bounds'] ?? '' ) ? 'fixed' : 'auto';
		$c->fixed_min   = max( 0, (float) ( $s['fixed_min'] ?? 0 ) );
		$c->fixed_max   = max( 0, (float) ( $s['fixed_max'] ?? 0 ) );
		$c->in_stock    = $on( 'in_stock', true );
		$c->apply       = 'button' === ( $s['apply'] ?? '' ) ? 'button' : 'instant';
		$c->apply_text  = $text( 'apply_text', __( 'اعمال', 'tekto-core' ) );
		$c->persian     = $on( 'persian_digits', true );
		$c->remember    = $on( 'remember', true );

		return $c;
	}

	public function key(): string {
		return List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}

	/** ۱، ۲، ۵ × ۱۰ⁿ نزدیک به $x (رو به بالا) */
	public static function nice( float $x ): float {
		if ( $x <= 0 ) {
			return 1;
		}
		$pow  = pow( 10, floor( log10( $x ) ) );
		$frac = $x / $pow;

		return ( $frac <= 1.000001 ? 1 : ( $frac <= 2 ? 2 : ( $frac <= 5 ? 5 : 10 ) ) ) * $pow;
	}

	/**
	 * دقت گرد کردنِ یک مبلغ، متناسب با بزرگی خودش (حدود دو رقم معنادار):
	 * ۳۷۳٬۵۰۰ → ده‌هزار، ۱۲٬۸۰۰٬۰۰۰ → پانصدهزار. این‌طور ارزان‌ها دقیق و
	 * گران‌ها رُند می‌مانند؛ گام ثابتِ $step اگر داده شده باشد.
	 */
	public static function grain( float $m, float $step = 0 ): float {
		return $step > 0 ? $step : max( 0.01, self::nice( abs( $m ) / 50 ) );
	}

	/** نام واحد با حروف فارسی؟ (برای «هزار/میلیون») */
	public static function persian( string $currency ): bool {
		return (bool) preg_match( '/[\x{0600}-\x{06FF}]/u', $currency );
	}

	/**
	 * واحد پول فروشگاه: [نام بدون «هزار»، ضریب]. «هزار تومان» (IRHT) و
	 * «هزار ریال» (IRHR) ووکامرس فارسی: نام تومان/ریال با ضریب ۱۰۰۰.
	 *
	 * @return array{0:string,1:int}
	 */
	public static function currency(): array {
		$code   = function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : 'IRT';
		$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? trim( wp_strip_all_tags( html_entity_decode( (string) get_woocommerce_currency_symbol( $code ), ENT_QUOTES, 'UTF-8' ) ) ) : '';
		$known  = [
			'IRT'  => [ __( 'تومان', 'tekto-core' ), 1 ],
			'IRR'  => [ __( 'ریال', 'tekto-core' ), 1 ],
			'IRHT' => [ __( 'تومان', 'tekto-core' ), 1000 ],
			'IRHR' => [ __( 'ریال', 'tekto-core' ), 1000 ],
		];
		if ( isset( $known[ $code ] ) ) {
			// نمادی که مدیر سایت گذاشته (مثلاً «تومان» با فاصلهٔ دیگر) بر نام پیش‌فرض مقدم است
			$name = '' !== $symbol ? trim( str_replace( [ 'هزار', 'هزار' ], '', $symbol ) ) : '';
			return [ '' !== $name ? $name : $known[ $code ][0], $known[ $code ][1] ];
		}

		return [ '' !== $symbol ? $symbol : $code, 1 ];
	}

	/** «هزار تومان»، «میلیون ریال»… برای ضریب کلِ نسبت به واحد پایه */
	public static function unit_label( int $factor, string $currency ): string {
		$words = [ 1 => '', 1000 => __( 'هزار', 'tekto-core' ), 1000000 => __( 'میلیون', 'tekto-core' ), 1000000000 => __( 'میلیارد', 'tekto-core' ) ];

		return trim( ( $words[ $factor ] ?? '' ) . ' ' . $currency );
	}
}
