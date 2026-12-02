<?php
namespace Tekto_Core\Widgets\Product_Slider;

use Tekto_Core\Support\Element_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بارگذاری دوبارهٔ کارت‌ها با فیلتر — برای همگام‌سازی اسلایدر و لیست محصولات
 * با سربرگ‌ها.
 *
 *   GET /wp-json/tekto/v1/product-slider?post_id=…&element_id=…&categories[]=…&orderby=…&on_sale=1
 *
 * فقط «کدام ویجت» و «فیلترها» از مرورگر می‌آید؛ قالب Listing، تعداد و
 * مرتب‌سازی از تنظیمات ذخیره‌شدهٔ همان ویجت.
 */
final class Rest {

	public const NAMESPACE = 'tekto/v1';
	public const ROUTE     = '/product-slider';
	public const WIDGET    = 'tekto-product-slider';
	public const LIST      = 'tekto-product-list';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
	}

	public static function register(): void {
		register_rest_route( self::NAMESPACE, self::ROUTE, [
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => [ self::class, 'handle' ],
			'args'                => [
				'post_id'    => [ 'required' => true, 'sanitize_callback' => 'absint' ],
				'element_id' => [ 'required' => true, 'sanitize_callback' => 'sanitize_key' ],
				'categories' => [ 'default' => [] ],
				'orderby'    => [ 'default' => null ],
				'on_sale'    => [ 'default' => null ],
				'context'    => [ 'default' => 0, 'sanitize_callback' => 'absint' ],
			],
		] );
	}

	public static function url(): string {
		return rest_url( self::NAMESPACE . self::ROUTE );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function handle( \WP_REST_Request $request ) {
		if ( Element_Settings::rate_limited( 'product-slider' ) ) {
			return new \WP_Error( 'too_many_requests', __( 'درخواست‌های بیش از حد؛ کمی بعد دوباره تلاش کنید.', 'tekto-core' ), [ 'status' => 429 ] );
		}

		$found = Element_Settings::find_any( (int) $request->get_param( 'post_id' ), (string) $request->get_param( 'element_id' ), [ self::WIDGET, self::LIST ] );
		if ( null === $found ) {
			return new \WP_Error( 'widget_not_found', __( 'این ویجت پیدا نشد.', 'tekto-core' ), [ 'status' => 404 ] );
		}

		$is_list = self::LIST === $found['type'];
		$config  = $is_list ? \Tekto_Core\Widgets\Product_List\Config::from_settings( $found['settings'] ) : Config::from_settings( $found['settings'] );
		// «دستهٔ محصول فعلی»: محصولِ صفحه را خودِ صفحه می‌فرستد (فقط محصول منتشرشده)
		$context = (int) $request->get_param( 'context' );
		if ( $context > 0 && 'product' === get_post_type( $context ) && 'publish' === get_post_status( $context ) ) {
			$config->context = $context;
		}
		$filters = Items::sanitize_filters( array_filter( [
			'categories' => (array) $request->get_param( 'categories' ),
			'orderby'    => $request->get_param( 'orderby' ),
			'on_sale'    => $request->get_param( 'on_sale' ),
		], static function ( $v ) {
			return null !== $v;
		} ) );
		$slides  = Items::render( $config, Items::posts( $config, $filters ) );

		$response = rest_ensure_response( [
			'html'   => $is_list ? \Tekto_Core\Widgets\Product_List\Renderer::items( $slides ) : Renderer::slides( $slides ),
			'count'  => count( $slides ),
			// CSS المان‌های اتمیِ قالب؛ اسکریپت فقط اگر در صفحه نباشد اضافه‌اش می‌کند
			'styles' => Listing_Styles::late_styles( $config->listing_id ),
		] );

		// خروجی قالب می‌تواند به کاربر وابسته باشد (قیمت نقش‌محور، سبد، nonce)
		$response->header( 'Cache-Control', 'private, no-store, max-age=0' );

		return $response;
	}
}
