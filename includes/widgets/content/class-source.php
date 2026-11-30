<?php
namespace Tekto_Core\Widgets\Content;

use Tekto_Core\Integrations\Jet_Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * از کجا: محتوای نوشته/برگه/توضیحات محصول (آیتم لیستینگ جت‌انجین یا صفحهٔ
 * فعلی)، توضیح کوتاه محصول، چکیده، یا متن دلخواه.
 *
 * محتوای نوشته به‌طور پیش‌فرض با همان مراحل وردپرس اما بدون فیلتر کامل
 * the_content آماده می‌شود: برگه‌ای که خودش با المنتور ساخته شده و این ویجت
 * داخلش است، با the_content دوباره خودش را رندر می‌کرد (حلقهٔ بی‌پایان) و
 * افزونه‌هایی که به the_content چیزی می‌چسبانند (دکمهٔ اشتراک، تبلیغ) دوبار
 * می‌آمدند. گزینهٔ «سازگاری با افزونه‌ها» the_content کامل را با محافظ حلقه
 * اجرا می‌کند.
 */
final class Source {

	/** @var bool محافظ حلقه */
	private static $rendering = false;

	public static function post( string $source ): ?\WP_Post {
		if ( 'custom' === $source ) {
			return null;
		}

		$object = Jet_Engine::current_object();
		if ( $object instanceof \WP_Post ) {
			return $object;
		}
		if ( is_object( $object ) && method_exists( $object, 'get_id' ) ) {
			$post = get_post( (int) $object->get_id() );
			if ( $post instanceof \WP_Post ) {
				return $post;
			}
		}

		$post = get_post( get_the_ID() );

		return $post instanceof \WP_Post ? $post : null;
	}

	public static function html( Config $c, ?\WP_Post $post ): string {
		if ( 'custom' === $c->source ) {
			return self::format( $c->custom, false );
		}
		if ( ! $post || self::$rendering ) {
			return '';
		}

		switch ( $c->source ) {
			case 'short':
				$raw = 'product' === $post->post_type ? (string) $post->post_excerpt : '';
				return '' !== trim( $raw ) ? self::format( (string) apply_filters( 'woocommerce_short_description', $raw ), false ) : '';

			case 'excerpt':
				$raw = has_excerpt( $post ) ? (string) $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 55 );
				return '' !== trim( $raw ) ? wpautop( esc_html( wp_strip_all_tags( $raw ) ) ) : '';
		}

		$raw = (string) $post->post_content;
		if ( '' === trim( $raw ) ) {
			return '';
		}

		self::$rendering = true;
		try {
			if ( $c->the_content && ! self::built_with_elementor( $post ) ) {
				return self::with_global( $post, static function () use ( $raw ) {
					return (string) apply_filters( 'the_content', $raw );
				} );
			}

			return self::with_global( $post, static function () use ( $raw ) {
				return self::format( $raw, true );
			} );
		} finally {
			self::$rendering = false;
		}
	}

	/**
	 * همان مراحل the_content وردپرس، بدون افزونه‌ها: بلوک‌ها، تایپوگرافی،
	 * پاراگراف، شورت‌کد، ویدیوی امبد، تصاویر واکنش‌گرا.
	 */
	public static function format( string $raw, bool $blocks ): string {
		$html = $raw;

		if ( $blocks && function_exists( 'do_blocks' ) && function_exists( 'has_blocks' ) && has_blocks( $html ) ) {
			$html = do_blocks( $html );
		} else {
			$html = wpautop( $html );
		}

		if ( isset( $GLOBALS['wp_embed'] ) && is_object( $GLOBALS['wp_embed'] ) ) {
			$html = $GLOBALS['wp_embed']->autoembed( $html );
		}

		$html = wptexturize( $html );
		$html = shortcode_unautop( $html );
		$html = do_shortcode( $html );

		if ( function_exists( 'wp_filter_content_tags' ) ) {
			$html = wp_filter_content_tags( $html );
		}

		return $html;
	}

	/** $post سراسری موقتاً همین مطلب (برای شورت‌کدها و افزونه‌ها) */
	private static function with_global( \WP_Post $target, callable $fn ): string {
		global $post;
		$original = $post;
		$post     = $target; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $post );
		try {
			return (string) $fn();
		} finally {
			$post = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			if ( $post instanceof \WP_Post ) {
				setup_postdata( $post );
			} else {
				wp_reset_postdata();
			}
		}
	}

	private static function built_with_elementor( \WP_Post $post ): bool {
		return 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true );
	}
}
