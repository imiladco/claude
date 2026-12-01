<?php
namespace Tekto_Core\Widgets\Product_Slider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * استایل قالب‌های Listing که داخل اسلایدر رندر می‌شوند.
 *
 * المنتور CSS المان‌های اتمی (Flexbox، Div block، Heading اتمی…) را برای
 * هر سند جدا می‌سازد (فایل local-{id}-…css) و فقط برای سندهایی که «اعلام
 * شده‌اند» لود می‌کند: سند خودِ صفحه، از طریق elementor/post/render و
 * سپس elementor/frontend/after_enqueue_post_styles در <head>. قالب Listing
 * سند دیگری است که هیچ‌کس اعلامش نمی‌کرد؛ پس کانتینر اتمیِ کارت فقط
 * استایل پایه می‌گرفت و چیدمانش به‌هم می‌ریخت. کانتینر کلاسیک این مشکل
 * را ندارد چون CSS آن از مسیر دیگری (Post_CSS) می‌آید.
 *
 * دو لایه، مثل کاری که ماژول Components خودِ المنتور برای سندهای تودرتو
 * می‌کند:
 *  ۱. زودهنگام: وقتی المنتور سندی را اعلام می‌کند، اسلایدرهای داخلش را
 *     پیدا و قالب Listing آن‌ها را هم اعلام می‌کنیم؛ CSS در <head> می‌آید.
 *  ۲. دیرهنگام: هرچه بعد از <head> رندر شود (رندر دوبارهٔ ویرایشگر،
 *     همگام‌سازی ایجکسی، اسلایدر داخل قالب‌های دیگر) همان‌جا اعلام و
 *     استایل‌های تازه‌اش کنار اسلایدر چاپ می‌شود.
 */
final class Listing_Styles {

	/** ویجت‌هایی که قالب Listing رندر می‌کنند => کلید(های) تنظیم قالب */
	private const WIDGET_KEYS = [
		'tekto-product-slider' => [ 'listing_id' ],
		'tekto-product-list'   => [ 'listing_id' ],
		'tekto-post-showcase'  => [ 'listing_id', 'featured_listing_id' ],
		'tekto-suggest'        => [ 'listing_id', 'listing_mobile' ],
		'tekto-content'        => [ 'suggest_listing_id', 'suggest_listing_mobile' ],
	];

	/** @var array<int,bool> قالب‌هایی که اعلام شده‌اند */
	private static $declared = [];

	/** @var array<int,bool> سندهایی که برای اسلایدر اسکن شده‌اند (جلوگیری از حلقه) */
	private static $scanned = [];

	public static function hook(): void {
		add_action( 'elementor/post/render', [ self::class, 'scan' ] );
	}

	/** اسلایدرهای یک سند را پیدا کن و قالب Listing آن‌ها را اعلام کن */
	public static function scan( $post_id ): void {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || isset( self::$scanned[ $post_id ] ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		self::$scanned[ $post_id ] = true;

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			return;
		}

		foreach ( self::listing_ids( (array) $document->get_elements_data() ) as $listing_id ) {
			self::declare_listing( $listing_id );
		}
	}

	/**
	 * شناسهٔ قالب‌های Listing همهٔ اسلایدرهای یک درخت المان.
	 *
	 * @return int[]
	 */
	public static function listing_ids( array $elements ): array {
		$ids = [];

		foreach ( $elements as $element ) {
			foreach ( self::WIDGET_KEYS[ $element['widgetType'] ?? '' ] ?? [] as $key ) {
				$id = absint( $element['settings'][ $key ] ?? 0 );
				if ( $id ) {
					$ids[ $id ] = $id;
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				foreach ( self::listing_ids( $element['elements'] ) as $nested ) {
					$ids[ $nested ] = $nested;
				}
			}
		}

		return array_values( $ids );
	}

	/**
	 * قالب را به المنتور اعلام کن. خودِ قالب هم اسکن می‌شود (از طریق همین
	 * رویداد)، پس اسلایدرِ داخل قالب هم پوشش داده می‌شود.
	 */
	public static function declare_listing( int $listing_id ): void {
		if ( $listing_id <= 0 || isset( self::$declared[ $listing_id ] ) ) {
			return;
		}
		self::$declared[ $listing_id ] = true;

		do_action( 'elementor/post/render', $listing_id );
	}

	/**
	 * لایهٔ دیرهنگام: قالب را اعلام کن و اگر <head> گذشته، استایل‌هایی را که
	 * تازه صف شدند همین‌جا چاپ کن (برمی‌گرداند، چاپ نمی‌کند).
	 *
	 * اجرای دوبارهٔ after_enqueue_post_styles امن است: مدیر استایل‌های اتمی
	 * المنتور فقط سندهایی را که هنوز صف نشده‌اند اضافه می‌کند.
	 *
	 * در ویرایشگر فقط فایل خودِ قالب (local-{id}-…) چاپ می‌شود. فایل‌های
	 * مشترک مثل base-desktop (استایل پایهٔ همهٔ المان‌های اتمی) را ویرایشگر
	 * خودش دارد؛ چاپ دوباره‌شان وسط صفحه، چون دیرتر از استایل‌های زندهٔ
	 * ویرایشگر می‌آمد، استایل المان‌های اتمی بقیهٔ صفحه را بازنویسی می‌کرد و
	 * ویجت‌های صفحه به‌هم می‌ریختند (همین باگ یک بار رخ داد).
	 *
	 * @param bool $editing رندر داخل ویرایشگر یا پیش‌نمایش آن
	 */
	public static function late_styles( int $listing_id, bool $editing = false ): string {
		if ( $listing_id <= 0 || ! function_exists( 'wp_styles' ) ) {
			return '';
		}

		$styles = wp_styles();
		$before = $styles->queue;

		self::declare_listing( $listing_id );

		$head_done = did_action( 'elementor/frontend/after_enqueue_post_styles' ) || did_action( 'wp_head' );
		$ajax      = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax();

		if ( ! $head_done && ! $ajax ) {
			return ''; // هنوز در <head> هستیم؛ مسیر عادی المنتور چاپشان می‌کند
		}

		do_action( 'elementor/frontend/after_enqueue_post_styles' );

		$new = self::printable( array_values( array_diff( $styles->queue, $before ) ), $listing_id, $editing );
		if ( ! $new ) {
			return '';
		}

		ob_start();
		wp_print_styles( $new );

		return (string) ob_get_clean();
	}

	/**
	 * کدام هندل‌های تازه چاپ شوند.
	 *
	 * @param string[] $handles
	 * @return string[]
	 */
	public static function printable( array $handles, int $listing_id, bool $editing ): array {
		if ( ! $editing ) {
			return $handles;
		}

		$own = 'local-' . $listing_id . '-';

		return array_values( array_filter( $handles, static function ( $handle ) use ( $own ) {
			return 0 === strpos( (string) $handle, $own );
		} ) );
	}

	/** برای تست */
	public static function reset(): void {
		self::$declared = [];
		self::$scanned  = [];
	}
}
