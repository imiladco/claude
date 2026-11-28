<?php
namespace Tekto_Core\Widgets\Offer_Timer;

use Tekto_Core\Support\Countdown;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * «تایمر تا کِی می‌شمارد؟» — از روی پیکربندی و زمان حال.
 *
 * سرور مقدار اولیه را حساب می‌کند تا صفحه بدون جاوااسکریپت و بدون
 * پرش درست باشد؛ همین داده (end/cycle/visitor) به مرورگر می‌رود و
 * اسکریپت از آنجا ادامه می‌دهد، حتی اگر صفحه از کش آمده باشد، چون
 * مقصد یک لحظهٔ مطلق است نه «چند ثانیهٔ دیگر».
 */
final class Schedule {

	/** @var int|null مقصد دورهٔ جاری (ثانیهٔ یونیکس) */
	public $end = null;

	/** @var int طول چرخه برای شروع دوباره؛ صفر = بدون تکرار */
	public $cycle = 0;

	/** @var int مدتِ «از اولین بازدید هر کاربر»؛ صفر = غیرفعال */
	public $visitor = 0;

	/** @var bool هنوز زمان شروع نرسیده */
	public $not_started = false;

	/** @var string دلیل نبودن مقصد، برای راهنمای ویرایشگر */
	public $problem = '';

	/**
	 * @param callable|null $sale_lookup fn(): ?int — پایان تخفیف، برای منبع «تخفیف محصولات»
	 * @param int           $default_anchor شروع پیش‌فرض چرخه‌ها (نیمه‌شب به وقت سایت)
	 */
	public static function resolve( Config $c, int $now, ?callable $sale_lookup = null, int $default_anchor = 0 ): self {
		$s = new self();

		switch ( $c->source ) {
			case Config::SOURCE_SALE:
				$s->end = $sale_lookup ? $sale_lookup() : null;
				if ( null === $s->end ) {
					$s->problem = __( 'تخفیف فعالِ زمان‌دار پیدا نشد (تاریخ پایان فروش ویژه در ووکامرس).', 'tekto-core' );
				}
				break;

			case Config::SOURCE_DATE:
				if ( null === $c->end_date ) {
					$s->problem = __( 'تاریخ پایان تعیین نشده.', 'tekto-core' );
					break;
				}
				if ( null !== $c->start_date && $now < $c->start_date ) {
					$s->not_started = true;
					$s->problem     = __( 'هنوز زمان شروع نرسیده.', 'tekto-core' );
				}
				$s->end = $c->end_date;
				if ( $c->restart && $c->repeat > 0 ) {
					$s->cycle = $c->repeat;
					if ( $now >= $c->end_date ) {
						$s->end = Countdown::cycle_end( $c->end_date, $c->repeat, $now );
					}
				}
				break;

			case Config::SOURCE_DURATION:
				if ( $c->duration <= 0 ) {
					$s->problem = __( 'مدت تایمر صفر است.', 'tekto-core' );
					break;
				}
				$s->cycle = $c->restart ? $c->duration : 0;

				if ( Config::PER_VISITOR === $c->per ) {
					// شروع واقعی را مرورگر از اولین بازدید می‌داند؛ سرور فقط پیش‌نمایش
					$s->visitor = $c->duration;
					$s->end     = $now + $c->duration;
					break;
				}

				$anchor = $c->anchor ?? $default_anchor;
				if ( $now < $anchor ) {
					$s->not_started = true;
					$s->problem     = __( 'هنوز زمان شروع نرسیده.', 'tekto-core' );
					$s->end         = $anchor + $c->duration;
				} elseif ( $c->restart ) {
					$s->end = Countdown::cycle_end( $anchor, $c->duration, $now );
				} else {
					$s->end = $anchor + $c->duration;
				}
				break;
		}

		return $s;
	}

	public function expired( int $now ): bool {
		return null === $this->end || ( 0 === $this->visitor && $now >= $this->end );
	}

	public function remaining( int $now ): int {
		return null === $this->end ? 0 : max( 0, $this->end - $now );
	}
}
