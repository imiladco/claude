<?php
namespace Cnckaran_Core\Widgets\Product_Slider;

use Cnckaran_Core\Support\Element_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بارگذاری دوبارهٔ کارت‌ها با فیلتر — برای همگام‌سازی اسلایدر محصولات با
 * سربرگ‌ها.
 *
 *   GET /wp-json/cnckaran/v1/product-slider?post_id=…&element_id=…&categories[]=…&orderby=…&term=…
 *
 * فقط «کدام ویجت» و «فیلترها» از مرورگر می‌آید؛ کارت، تعداد و
 * مرتب‌سازی از تنظیمات ذخیره‌شدهٔ همان ویجت.
 */
final class Rest {

	public const NAMESPACE = 'cnckaran/v1';
	public const ROUTE     = '/product-slider';
	public const WIDGET    = 'cnckaran-product-slider';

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
				'term'       => [ 'default' => 0, 'sanitize_callback' => 'absint' ],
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
			return new \WP_Error( 'too_many_requests', __( 'درخواست‌های بیش از حد؛ کمی بعد دوباره تلاش کنید.', 'cnckaran-core' ), [ 'status' => 429 ] );
		}

		$found = Element_Settings::find_any( (int) $request->get_param( 'post_id' ), (string) $request->get_param( 'element_id' ), [ self::WIDGET ] );
		if ( null === $found ) {
			return new \WP_Error( 'widget_not_found', __( 'این ویجت پیدا نشد.', 'cnckaran-core' ), [ 'status' => 404 ] );
		}

		$config = Config::from_settings( $found['settings'] );
		// «دستهٔ محصول فعلی»: محصولِ صفحه را خودِ صفحه می‌فرستد (فقط محصول منتشرشده)
		$context = (int) $request->get_param( 'context' );
		if ( $context > 0 && 'product' === get_post_type( $context ) && 'publish' === get_post_status( $context ) ) {
			$config->context = $context;
		}
		$filters = Items::sanitize_filters( array_filter( [
			'categories' => (array) $request->get_param( 'categories' ),
			'orderby'    => $request->get_param( 'orderby' ),
			'on_sale'    => $request->get_param( 'on_sale' ),
			'term'       => $request->get_param( 'term' ),
		], static function ( $v ) {
			return null !== $v;
		} ) );
		$query   = Items::query( $config, $filters );
		$slides  = Items::render( $config, $query->posts );

		$response = rest_ensure_response( [
			'html'   => Renderer::slides( $slides ),
			'count'  => count( $slides ),
			'total'  => (int) $query->found_posts,
			// CSS المان‌های اتمیِ قالب؛ اسکریپت فقط اگر در صفحه نباشد اضافه‌اش می‌کند
			'styles' => 'listing' === $config->card_source ? Listing_Styles::late_styles( $config->listing_id ) : '',
		] );

		// خروجی قالب می‌تواند به کاربر وابسته باشد (قیمت نقش‌محور، سبد، nonce)
		$response->header( 'Cache-Control', 'private, no-store, max-age=0' );

		return $response;
	}
}
