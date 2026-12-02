<?php
namespace Tekto_Core\Reviews;

use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * داده‌های نظرات، مشترک «خلاصه و ثبت نظر» و «نظرات کاربران».
 *
 * همه‌چیز روی سیستم دیدگاه خودِ وردپرس است: محصول = دیدگاه نوع review با
 * متای rating ووکامرس (میانگین و تعداد از خود ووکامرس)، نوشته = دیدگاه
 * معمولی (امتیاز اختیاری در همان متای rating). پس نظرهای قدیمی، مدیریت
 * دیدگاه‌ها، اسپم و ایمیل‌ها همه مثل قبل کار می‌کنند.
 */
final class Store {

	public const SORTS = [ 'newest', 'oldest', 'helpful', 'rating_high', 'rating_low' ];

	public static function is_product( \WP_Post $post ): bool {
		return 'product' === $post->post_type;
	}

	/** @return array{average:float,count:int} */
	public static function stats( \WP_Post $post ): array {
		if ( self::is_product( $post ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post->ID );
			if ( $product ) {
				return [ 'average' => round( (float) $product->get_average_rating(), 1 ), 'count' => (int) $product->get_review_count() ];
			}
		}

		$comments = get_comments( [ 'post_id' => $post->ID, 'status' => 'approve', 'parent' => 0, 'meta_key' => 'rating', 'fields' => 'ids', 'number' => 0 ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$sum      = 0;
		$rated    = 0;
		foreach ( (array) $comments as $id ) {
			$r = (int) get_comment_meta( (int) $id, 'rating', true );
			if ( $r > 0 ) {
				$sum += $r;
				$rated++;
			}
		}
		$count = (int) get_comments( [ 'post_id' => $post->ID, 'status' => 'approve', 'parent' => 0, 'count' => true ] );

		return [ 'average' => $rated ? round( $sum / $rated, 1 ) : 0.0, 'count' => $count ];
	}

	public const ACCESS = [ 'everyone', 'users', 'buyers', 'site' ];

	/** مقدار معتبر تنظیم «چه کسی می‌تواند نظر بدهد» (مقدار قدیمی = everyone) */
	public static function access( $value ): string {
		return in_array( $value, self::ACCESS, true ) ? (string) $value : 'everyone';
	}

	/**
	 * آیا کاربر فعلی می‌تواند نظر (یا پاسخ) بدهد؟
	 *
	 * $access از تنظیم ویجت (بر تنظیمات عمومی سایت مقدم است):
	 *   everyone  همه، حتی مهمان (حتی با «فقط خریداران» ووکامرس)
	 *   users     فقط کاربران واردشده
	 *   buyers    فقط خریداران همین محصول (نوشته: مثل users)
	 *   site      طبق تنظیمات گفت‌وگوی وردپرس و نظرات ووکامرس
	 * همیشه: دیدگاهِ بستهٔ خودِ نوشته و «نظرات محصولات» غیرفعال ووکامرس.
	 * پاسخ: فقط ورود (در users/buyers) — مدیر و کاربران دیگر پاسخ می‌دهند.
	 *
	 * @param string|bool $access (bool قدیمی: true = everyone)
	 * @return array{ok:bool,code:string,message:string}
	 */
	public static function can_review( \WP_Post $post, bool $reply = false, $access = 'site' ): array {
		$access = is_bool( $access ) ? ( $access ? 'everyone' : 'site' ) : self::access( $access );
		$no = static function ( string $code, string $message ): array {
			return [ 'ok' => false, 'code' => $code, 'message' => $message ];
		};

		if ( ! comments_open( $post ) ) {
			return $no( 'closed', __( 'ثبت نظر برای این مطلب بسته است.', 'tekto-core' ) );
		}
		if ( self::is_product( $post ) && 'no' === get_option( 'woocommerce_enable_reviews', 'yes' ) ) {
			return $no( 'disabled', __( 'نظرات محصولات غیرفعال است.', 'tekto-core' ) );
		}
		$login = 'users' === $access || 'buyers' === $access || ( 'site' === $access && get_option( 'comment_registration' ) );
		if ( $login && ! is_user_logged_in() ) {
			return $no( 'login', __( 'برای ثبت نظر وارد حساب کاربری شوید.', 'tekto-core' ) );
		}
		if ( $reply && ! get_option( 'thread_comments' ) ) {
			return $no( 'no_threads', __( 'پاسخ به نظرات فعال نیست.', 'tekto-core' ) );
		}
		$buyers = 'buyers' === $access || ( 'site' === $access && 'yes' === get_option( 'woocommerce_review_rating_verification_required' ) );
		if ( ! $reply && $buyers && self::is_product( $post ) && ! self::staff() && ! self::bought( $post ) ) {
			return $no( 'buyers', __( 'فقط خریداران این محصول می‌توانند نظر ثبت کنند.', 'tekto-core' ) );
		}

		return [ 'ok' => true, 'code' => '', 'message' => '' ];
	}

	/** امتیاز ستاره‌ای فعال است؟ (محصول: «فعال‌سازی امتیازدهی» ووکامرس) */
	public static function ratings_enabled( \WP_Post $post ): bool {
		return ! self::is_product( $post ) || 'no' !== get_option( 'woocommerce_enable_review_rating', 'yes' );
	}

	public static function rating_required( \WP_Post $post ): bool {
		return self::is_product( $post ) && self::ratings_enabled( $post ) && 'no' !== get_option( 'woocommerce_review_rating_required', 'yes' );
	}

	/** مدیر/پشتیبانی: محدودیت «فقط خریداران» شاملش نمی‌شود */
	public static function staff(): bool {
		return is_user_logged_in() && ( current_user_can( 'moderate_comments' ) || current_user_can( 'manage_woocommerce' ) );
	}

	private static function bought( \WP_Post $post ): bool {
		if ( ! is_user_logged_in() || ! function_exists( 'wc_customer_bought_product' ) ) {
			return false;
		}
		$user = wp_get_current_user();

		return (bool) wc_customer_bought_product( (string) $user->user_email, (int) $user->ID, $post->ID );
	}

	/**
	 * نظرهای سطح اول تأییدشده.
	 *
	 * @return array{comments:\WP_Comment[],total:int}
	 */
	/** نوع دیدگاه‌هایی که «نظر» حساب می‌شوند (بدون پینگ‌بک، یادداشت سفارش و…) */
	public static function types( \WP_Post $post ): array {
		return self::is_product( $post ) ? [ 'review', 'comment' ] : [ 'comment' ];
	}

	public static function query( \WP_Post $post, int $page, int $per_page, string $sort ): array {
		$args = [
			'post_id' => $post->ID,
			'status'  => 'approve',
			'parent'  => 0,
			// محصول: مثل شمارش خود ووکامرس (review، comment و خالی)؛ دیدگاهی که مدیر
			// از پیشخوان یا فرم معمولی ثبت کرده نوع comment دارد و نباید گم شود
			'type__in' => self::types( $post ),
			'number'  => $per_page,
			'offset'  => max( 0, $page - 1 ) * $per_page,
			'orderby' => 'comment_date_gmt',
			'order'   => 'oldest' === $sort ? 'ASC' : 'DESC',
		];

		if ( in_array( $sort, [ 'rating_high', 'rating_low' ], true ) ) {
			$args['meta_key'] = 'rating'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = [ 'meta_value_num' => 'rating_high' === $sort ? 'DESC' : 'ASC', 'comment_date_gmt' => 'DESC' ];
		} elseif ( 'helpful' === $sort ) {
			$args['meta_query'] = [ 'relation' => 'OR', 'likes' => [ 'key' => Votes::LIKES, 'type' => 'NUMERIC' ], [ 'key' => Votes::LIKES, 'compare' => 'NOT EXISTS' ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']    = [ 'likes' => 'DESC', 'comment_date_gmt' => 'DESC' ];
		}

		$comments = get_comments( $args );
		$total    = (int) get_comments( [ 'post_id' => $post->ID, 'status' => 'approve', 'parent' => 0, 'type__in' => $args['type__in'], 'count' => true ] );

		return [ 'comments' => is_array( $comments ) ? $comments : [], 'total' => $total ];
	}

	/**
	 * پاسخ‌های تأییدشدهٔ این نظرها (همهٔ سطح‌ها زیر نظر اصلی، به ترتیب زمان).
	 *
	 * @param int[] $ids
	 * @return array<int,\WP_Comment[]> شناسهٔ نظر اصلی => پاسخ‌ها
	 */
	public static function replies( int $post_id, array $ids ): array {
		if ( ! $ids ) {
			return [];
		}
		$all = get_comments( [ 'post_id' => $post_id, 'status' => 'approve', 'parent__not_in' => [ 0 ], 'orderby' => 'comment_date_gmt', 'order' => 'ASC', 'number' => 500 ] );
		$by  = [];
		$map = [];
		foreach ( (array) $all as $c ) {
			$map[ (int) $c->comment_ID ] = $c;
		}
		foreach ( $map as $c ) {
			$root = (int) $c->comment_parent;
			for ( $i = 0; $i < 20 && isset( $map[ $root ] ) && (int) $map[ $root ]->comment_parent > 0; $i++ ) {
				$root = (int) $map[ $root ]->comment_parent;
			}
			if ( in_array( $root, $ids, true ) ) {
				$by[ $root ][] = $c;
			}
		}

		return $by;
	}

	/** نوع نویسنده: staff (مدیر/پشتیبانی) | buyer (خریدار تأییدشده) | user */
	public static function role( \WP_Comment $c ): string {
		$user = (int) $c->user_id;
		if ( $user && ( user_can( $user, 'moderate_comments' ) || user_can( $user, 'manage_woocommerce' ) ) ) {
			return 'staff';
		}
		if ( get_comment_meta( (int) $c->comment_ID, 'verified', true ) ) {
			return 'buyer';
		}

		return 'user';
	}

	public static function rating( \WP_Comment $c ): float {
		return max( 0.0, min( 5.0, (float) get_comment_meta( (int) $c->comment_ID, 'rating', true ) ) );
	}

	/** متن نظر: HTML امن دیدگاه وردپرس، پاراگراف، لینک‌های قابل کلیک */
	public static function text( \WP_Comment $c ): string {
		return wpautop( make_clickable( wp_kses( (string) $c->comment_content, [ 'a' => [ 'href' => [], 'rel' => [] ], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'br' => [], 'p' => [], 'ul' => [], 'ol' => [], 'li' => [], 'code' => [], 'blockquote' => [] ] ) ) );
	}

	/**
	 * زمان: «۲ ساعت پیش» تا چند روز، بعد تاریخ شمسی «۱۴۰۵/۸/۲۳».
	 *
	 * @param int $relative_days تا این تعداد روز نسبی؛ ۰ = همیشه تاریخ
	 */
	public static function time( \WP_Comment $c, int $relative_days, string $format, bool $persian = true ): string {
		try {
			$dt = ( new \DateTimeImmutable( (string) $c->comment_date_gmt, new \DateTimeZone( 'UTC' ) ) )->setTimezone( wp_timezone() );
		} catch ( \Exception $e ) {
			return '';
		}
		$now  = new \DateTimeImmutable( 'now', wp_timezone() );
		$diff = $now->getTimestamp() - $dt->getTimestamp();

		$out = $relative_days > 0 && $diff < $relative_days * DAY_IN_SECONDS
			? \Tekto_Core\Widgets\Post_Meta\Items::relative( $dt, $now )
			: Jalali::format( $format, $dt );

		return $persian ? Jalali::digits( $out ) : $out;
	}

	public static function number( float $n, bool $decimal, bool $persian = true ): string {
		$s = $decimal ? number_format( $n, 1, '.', '' ) : (string) round( $n );

		return $persian ? Jalali::digits( $s ) : $s;
	}
}
