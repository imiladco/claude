<?php
namespace Tekto_Core\Widgets\Product_List;

use Tekto_Core\Products\Query_Options;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Responsive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پیکربندی لیست محصولات: کوئری مشترک + تعداد برای هر دستگاه + «مشاهده همه».
 */
final class Config extends Query_Options {

	/** پیش‌فرض‌های طرح: دسکتاپ ۸ کارت + کاشی «مشاهده همه»، موبایل ۵ */
	public const COUNT_DEFAULTS = [ 'desktop' => 8, 'tablet' => 6, 'mobile' => 5 ];

	/** @var array<string,int> تعداد کارت هر دستگاه */
	public $visible = [];

	/** @var bool */
	public $show_more = true;

	/** @var string */
	public $more_text = '';

	/** @var array مقدار کنترل URL */
	public $more_link = [];

	/** @var string */
	public $more_icon_type = Icons::DESIGN;

	/** @var array */
	public $more_icon = [];

	/** @var bool آیکون بعد از متن (در RTL یعنی سمت چپ، طبق طرح) */
	public $more_icon_after = true;

	/** @var bool */
	public $original_colors = false;

	public static function from_settings( array $s, ?array $devices = null ): self {
		$c       = new self();
		$devices = $devices ?? Responsive::devices();
		self::fill_query( $c, $s );

		$c->visible = Responsive::resolve( $s, 'items_count', $devices, self::COUNT_DEFAULTS, static function ( $v ) {
			return max( 1, min( self::MAX_ITEMS, (int) $v ) );
		} );

		// یک کوئری برای همه: بیشترین تعداد؛ دستگاه‌های کوچک‌تر با CSS پنهان می‌کنند
		$c->count = max( $c->visible );

		$c->show_more       = self::on( $s['show_more'] ?? 'yes' );
		$c->more_text       = is_scalar( $s['more_text'] ?? '' ) ? trim( (string) ( $s['more_text'] ?? '' ) ) : '';
		$c->more_link       = is_array( $s['more_link'] ?? null ) && '' !== trim( (string) ( $s['more_link']['url'] ?? '' ) ) ? $s['more_link'] : [];
		$c->more_icon_type  = Icons::type( $s['more_icon_type'] ?? '' );
		$c->more_icon       = is_array( $s['more_icon'] ?? null ) ? $s['more_icon'] : [];
		$c->more_icon_after = 'before' !== ( $s['more_icon_position'] ?? 'after' );
		$c->original_colors = self::on( $s['icons_original_colors'] ?? '' );

		return $c;
	}
}
