<?php
namespace Tekto_Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * قیمت آمادهٔ نمایش یک محصول — بی‌خبر از المنتور و مارکاپ.
 *
 * همهٔ مبلغ‌ها «قیمت نمایشی»اند (با اعمال تنظیمات مالیاتی فروشگاه) و
 * رشتهٔ خالی یعنی «ندارد».
 */
final class Price_Data {

	/** @var string قیمتی که مشتری می‌پردازد؛ در حالت بازه، کمترین */
	public $current = '';

	/** @var string قیمت پیش از تخفیف؛ فقط وقتی فروش ویژه است */
	public $regular = '';

	/** @var string بیشترین قیمت؛ فقط در حالت بازه */
	public $max = '';

	/** @var bool */
	public $is_variable = false;

	/** @var bool */
	public $in_stock = true;

	public function has_price(): bool {
		return '' !== $this->current;
	}

	public function is_range(): bool {
		return '' !== $this->max;
	}

	public function on_sale(): bool {
		return ! $this->is_range()
			&& '' !== $this->regular
			&& (float) $this->regular > (float) $this->current;
	}

	public function is_free(): bool {
		return $this->has_price() && ! $this->is_range() && 0.0 === (float) $this->current;
	}

	/** درصد تخفیف، گردشده؛ همان فرمولی که جاوااسکریپت دارد */
	public function discount_percent(): int {
		if ( ! $this->on_sale() ) {
			return 0;
		}

		$regular = (float) $this->regular;

		return (int) round( ( $regular - (float) $this->current ) / $regular * 100 );
	}

	public static function sample(): self {
		$data          = new self();
		$data->current = '2224000';
		$data->regular = '2458000';

		return $data;
	}
}
