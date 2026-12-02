<?php
namespace Tekto_Core\Reviews;

use Tekto_Core\Support\Element_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST نظرات:
 *
 *   POST tekto/v1/reviews        ثبت نظر یا پاسخ (همهٔ قوانین وردپرس با wp_handle_comment_submission)
 *   POST tekto/v1/reviews/vote   لایک / دیسلایک
 *   GET  tekto/v1/reviews        نظرهای بیشتر برای «نمایش بیشتر» (تنظیمات از خودِ ویجت ذخیره‌شده)
 *
 * کاربر واردشده با X-WP-Nonce شناخته می‌شود؛ مهمان مثل فرم معمولی
 * دیدگاه. امتیاز محصول را خودِ ووکامرس (WC_Comments::add_comment_rating از
 * $_POST['rating']) ذخیره و میانگین را به‌روز می‌کند.
 */
final class Rest {

	public const NAMESPACE = 'tekto/v1';
	public const LIST      = 'tekto-reviews';

	public static function hook(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
		// امتیاز دیدگاه نوشته‌ها (برای محصول ووکامرس خودش ذخیره می‌کند)
		add_action( 'comment_post', [ self::class, 'save_post_rating' ], 20, 3 );
	}

	public static function url( string $path = '' ): string {
		return rest_url( self::NAMESPACE . '/reviews' . $path );
	}

	public static function register(): void {
		register_rest_route( self::NAMESPACE, '/reviews', [
			[
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => [ self::class, 'submit' ],
			],
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => [ self::class, 'more' ],
				'args'                => [
					'post_id'    => [ 'required' => true, 'sanitize_callback' => 'absint' ],
					'element_id' => [ 'required' => true, 'sanitize_callback' => 'sanitize_key' ],
					'document'   => [ 'required' => true, 'sanitize_callback' => 'absint' ],
					'page'       => [ 'default' => 2, 'sanitize_callback' => 'absint' ],
					'sort'       => [ 'default' => '' ],
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/reviews/vote', [
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => [ self::class, 'vote' ],
		] );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function submit( \WP_REST_Request $request ) {
		if ( Element_Settings::rate_limited( 'reviews-submit', 8, 60 ) ) {
			return new \WP_Error( 'too_many_requests', __( 'چند لحظه بعد دوباره تلاش کنید.', 'tekto-core' ), [ 'status' => 429 ] );
		}

		$post   = get_post( absint( $request->get_param( 'comment_post_ID' ) ) );
		$parent = absint( $request->get_param( 'comment_parent' ) );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return new \WP_Error( 'not_found', __( 'مطلب پیدا نشد.', 'tekto-core' ), [ 'status' => 404 ] );
		}

		$access  = self::access( $request, $post );
		$open    = 'everyone' === $access;
		$allowed = Store::can_review( $post, $parent > 0, $access );
		if ( ! $allowed['ok'] ) {
			return new \WP_Error( $allowed['code'], $allowed['message'], [ 'status' => 403 ] );
		}

		if ( $parent ) {
			$to = get_comment( $parent );
			if ( ! $to || (int) $to->comment_post_ID !== (int) $post->ID || '1' !== (string) $to->comment_approved ) {
				return new \WP_Error( 'bad_parent', __( 'پاسخ به این نظر ممکن نیست؛ صفحه را تازه کنید.', 'tekto-core' ), [ 'status' => 400 ] );
			}
		}

		$rating = max( 0, min( 5, (int) $request->get_param( 'rating' ) ) );
		if ( ! $parent && Store::rating_required( $post ) && ! $rating ) {
			return new \WP_Error( 'rating', __( 'لطفاً امتیاز را انتخاب کنید.', 'tekto-core' ), [ 'status' => 400 ] );
		}

		// همان مسیر فرم دیدگاه وردپرس: ورود، فلود، تکراری، اسپم، تأیید مدیر
		// پاسخ امتیاز ندارد: فیلد rating اصلاً فرستاده نشود؛ ووکامرس «rating خالی»
		// را نقدِ بی‌امتیاز می‌داند و با «لطفاً به این محصول امتیاز دهید» رد می‌کند
		if ( ! $parent && $rating && Store::ratings_enabled( $post ) ) {
			$_POST['rating'] = (string) $rating; // phpcs:ignore WordPress.Security.NonceVerification -- REST request; WooCommerce reads it.
		}
		// ووکامرس نوع «review» را از همین فیلد فرم می‌گذارد (update_comment_type)
		$_POST['comment_post_ID'] = (string) $post->ID; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $open ) {
			add_filter( 'pre_option_comment_registration', '__return_zero' );
		}
		// «فقط خریداران» را Store::can_review بالا سنجید (طبق ویجت یا تنظیمات سایت،
		// با پیام روشن و استثنای پاسخ و مدیر)؛ ووکامرس نباید دوباره در
		// pre_comment_on_post با پیام خودش (حتی برای پاسخ مدیر) رد کند.
		add_filter( 'pre_option_woocommerce_review_rating_verification_required', [ self::class, 'no' ] );
		// هر wp_die افزونه‌ای وسط ثبت (ووکامرس، ضداسپم…) ← خطای JSON با همان پیام
		foreach ( [ 'wp_die_handler', 'wp_die_json_handler', 'wp_die_ajax_handler' ] as $hook ) {
			add_filter( $hook, [ self::class, 'die_handler_name' ], 99 );
		}
		try {
			$comment = wp_handle_comment_submission( wp_unslash( [
				'comment_post_ID' => $post->ID,
				'comment_parent'  => $parent,
				'author'          => (string) $request->get_param( 'author' ),
				'email'           => (string) $request->get_param( 'email' ),
				'url'             => '',
				'comment'         => (string) $request->get_param( 'comment' ),
			] ) );
		} catch ( Died $e ) {
			$comment = new \WP_Error( 'rejected', $e->getMessage() );
		} finally {
			foreach ( [ 'wp_die_handler', 'wp_die_json_handler', 'wp_die_ajax_handler' ] as $hook ) {
				remove_filter( $hook, [ self::class, 'die_handler_name' ], 99 );
			}
		}
		unset( $_POST['rating'], $_POST['comment_post_ID'] );
		remove_filter( 'pre_option_comment_registration', '__return_zero' );
		remove_filter( 'pre_option_woocommerce_review_rating_verification_required', [ self::class, 'no' ] );

		if ( is_wp_error( $comment ) ) {
			return new \WP_Error( $comment->get_error_code(), self::message( $comment->get_error_message() ), [ 'status' => 400 ] );
		}

		$approved = '1' === (string) $comment->comment_approved;

		return rest_ensure_response( [
			'status'  => $approved ? 'approved' : 'pending',
			'message' => $approved ? __( 'نظر شما ثبت شد. ممنون!', 'tekto-core' ) : __( 'نظر شما ثبت شد و پس از تأیید نمایش داده می‌شود.', 'tekto-core' ),
			'id'      => (int) $comment->comment_ID,
			'stats'   => Store::stats( $post ),
		] );
	}

	/** @internal wp_die در حین ثبت ← استثنا (به‌جای خروج با صفحهٔ HTML) */
	public static function die_handler_name(): callable {
		return [ self::class, 'die_handler' ];
	}

	/** @internal */
	public static function die_handler( $message ): void {
		if ( is_wp_error( $message ) ) {
			$message = $message->get_error_message();
		}
		throw new Died( self::message( (string) $message ) );
	}

	/** پیام خطای وردپرس/افزونه برای نمایش: بی‌HTML، بی‌موجودیت (&#8217;)، بی‌پیشوند «خطا:» */
	public static function message( string $m ): string {
		$m = html_entity_decode( wp_strip_all_tags( $m ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$m = (string) preg_replace( '/^\s*(error|خطا)\s*[:：]\s*/iu', '', $m );

		return '' !== trim( $m ) ? trim( $m ) : __( 'ثبت نظر انجام نشد.', 'tekto-core' );
	}

	/** @internal فیلتر گزینه: «خیر» */
	public static function no(): string {
		return 'no';
	}

	/**
	 * «چه کسی می‌تواند نظر بدهد» از تنظیم همان ویجتی که فرم را ساخته؛ سند
	 * باید خود نوشته یا یک قالب المنتور باشد تا ویجتِ صفحهٔ دیگری نتواند
	 * شرطِ این نوشته را عوض کند. پیدا نشد = تنظیمات سایت.
	 */
	private static function access( \WP_REST_Request $request, \WP_Post $post ): string {
		$doc = absint( $request->get_param( 'tk_doc' ) );
		$el  = sanitize_key( (string) $request->get_param( 'tk_el' ) );
		if ( ! $doc || '' === $el || ( $doc !== $post->ID && 'elementor_library' !== get_post_type( $doc ) ) ) {
			return 'site';
		}
		$found = Element_Settings::find_any( $doc, $el, [ 'tekto-reviews-summary', self::LIST ] );

		return null === $found ? 'site' : Store::access( $found['settings']['access'] ?? 'everyone' );
	}

	/** امتیاز دیدگاه نوشته‌ها (محصول را ووکامرس ذخیره می‌کند) */
	public static function save_post_rating( $comment_id, $approved, $data ): void {
		$post_id = (int) ( $data['comment_post_ID'] ?? 0 );
		$rating  = isset( $_POST['rating'] ) ? (int) $_POST['rating'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $rating < 1 || $rating > 5 || ! empty( $data['comment_parent'] ) || 'product' === get_post_type( $post_id ) ) {
			return;
		}
		add_comment_meta( (int) $comment_id, 'rating', $rating, true );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function vote( \WP_REST_Request $request ) {
		if ( Element_Settings::rate_limited( 'reviews-vote', 30, 60 ) ) {
			return new \WP_Error( 'too_many_requests', __( 'چند لحظه بعد دوباره تلاش کنید.', 'tekto-core' ), [ 'status' => 429 ] );
		}
		$comment = get_comment( absint( $request->get_param( 'id' ) ) );
		if ( ! $comment || '1' !== (string) $comment->comment_approved ) {
			return new \WP_Error( 'not_found', __( 'نظر پیدا نشد.', 'tekto-core' ), [ 'status' => 404 ] );
		}

		$response = rest_ensure_response( Votes::vote( (int) $comment->comment_ID, (string) $request->get_param( 'vote' ) ) );
		$response->header( 'Cache-Control', 'private, no-store' );

		return $response;
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function more( \WP_REST_Request $request ) {
		if ( Element_Settings::rate_limited( 'reviews-more' ) ) {
			return new \WP_Error( 'too_many_requests', __( 'چند لحظه بعد دوباره تلاش کنید.', 'tekto-core' ), [ 'status' => 429 ] );
		}
		$found = Element_Settings::find_any( (int) $request->get_param( 'document' ), (string) $request->get_param( 'element_id' ), [ self::LIST ] );
		$post  = get_post( (int) $request->get_param( 'post_id' ) );
		if ( null === $found || ! $post || 'publish' !== $post->post_status ) {
			return new \WP_Error( 'not_found', __( 'پیدا نشد.', 'tekto-core' ), [ 'status' => 404 ] );
		}

		$c    = \Tekto_Core\Widgets\Reviews\Config::from_settings( $found['settings'] );
		$sort = in_array( $request->get_param( 'sort' ), Store::SORTS, true ) ? (string) $request->get_param( 'sort' ) : $c->sort;
		$page = max( 1, (int) $request->get_param( 'page' ) );

		$response = rest_ensure_response( \Tekto_Core\Widgets\Reviews\Renderer::page( $c, $post, $page, $sort, [ 'el' => (string) $request->get_param( 'element_id' ), 'doc' => (int) $request->get_param( 'document' ) ] ) );
		$response->header( 'Cache-Control', 'private, no-store' );

		return $response;
	}
}
