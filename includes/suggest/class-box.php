<?php
namespace Tekto_Core\Suggest;

use Tekto_Core\Integrations\Jet_Engine;
use Tekto_Core\Widgets\Product_Slider\Listing_Styles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * قاب «محصولات پیشنهادی» با یک محصول در قالب جت‌انجین؛ مشترک ویجت مستقل،
 * درج خودکار ویجت «توضیحات و محتوا» و شورت‌کد [tekto_suggest].
 *
 *   aside.tk-sg[data-step]
 *     div.tk-sg__frame
 *       div.tk-sg__title > span
 *       div.tk-sg__item(.tk-sg__item--desktop) + div.tk-sg__item.tk-sg__item--mobile
 */
final class Box {

	public const SHORTCODE = 'tekto_suggest';

	/** تنظیمات ویجت محتوایی که الان متن را می‌سازد (برای شورت‌کد داخل متن) */
	private static $context = null;

	/** @var string[] قاب‌های شورت‌کدِ داخل ویجت محتوا، تا بعد از Enhancer */
	private static $held = [];

	public static function hook(): void {
		add_shortcode( self::SHORTCODE, [ self::class, 'shortcode' ] );
	}

	/**
	 * @param array $o title, show_title, listing, listing_mobile, steps, editing
	 */
	public static function render( ?\WP_Post $post, array $o ): string {
		$o += [ 'title' => '', 'show_title' => true, 'listing' => 0, 'listing_mobile' => 0, 'steps' => Finder::STEPS, 'editing' => false, 'class' => '' ];
		$listing = (int) $o['listing'];
		if ( ! $listing || ! Jet_Engine::is_listing( $listing ) ) {
			return '';
		}

		$pick = Finder::pick( $post, (array) $o['steps'] );
		if ( ! $pick['id'] && $o['editing'] ) {
			$pick = Finder::pick( null, [ 'random' ] ); // پیش‌نمایش ویرایشگر
		}
		$product = $pick['id'] ? get_post( $pick['id'] ) : null;
		if ( ! $product instanceof \WP_Post ) {
			return '';
		}

		$mobile = (int) $o['listing_mobile'];
		$mobile = $mobile && $mobile !== $listing && Jet_Engine::is_listing( $mobile ) ? $mobile : 0;

		$styles = Listing_Styles::late_styles( $listing, (bool) $o['editing'] ) . ( $mobile ? Listing_Styles::late_styles( $mobile, (bool) $o['editing'] ) : '' );
		$item   = Jet_Engine::render_listing( $listing, $product );
		if ( '' === trim( $item ) ) {
			return '';
		}

		$html  = '<aside class="tk-sg' . ( '' !== $o['class'] ? ' ' . esc_attr( $o['class'] ) : '' ) . '" data-step="' . esc_attr( $pick['step'] ) . '"' . ( '' !== $o['title'] && $o['show_title'] ? ' aria-label="' . esc_attr( $o['title'] ) . '"' : '' ) . '>';
		$html .= $styles . '<div class="tk-sg__frame">';
		if ( '' !== $o['title'] && $o['show_title'] ) {
			$html .= '<div class="tk-sg__title"><span>' . esc_html( $o['title'] ) . '</span></div>';
		}
		if ( $mobile ) {
			$html .= '<div class="tk-sg__item tk-sg__item--desktop">' . $item . '</div>'
				. '<div class="tk-sg__item tk-sg__item--mobile">' . Jet_Engine::render_listing( $mobile, $product ) . '</div>';
		} else {
			$html .= '<div class="tk-sg__item">' . $item . '</div>';
		}

		return $html . '</div></aside>';
	}

	/* ---------------- داخل متن ---------------- */

	/**
	 * درج قاب بین پاراگراف‌های سطح اول متن (هیچ‌وقت داخل جدول، فهرست،
	 * نقل‌قول یا بلوک دیگر).
	 *
	 * @param array $rule mode (paragraph|percent), n, pct, min, short (end|none)
	 */
	public static function insert( string $html, string $box, array $rule ): string {
		if ( '' === $box ) {
			return $html;
		}
		$rule += [ 'mode' => 'percent', 'n' => 3, 'pct' => 40, 'min' => 4, 'short' => 'end' ];

		$ends  = self::paragraph_ends( $html );
		$count = count( $ends );

		if ( $count < max( 1, (int) $rule['min'] ) ) {
			return 'none' === $rule['short'] ? $html : $html . $box;
		}

		$after = 'paragraph' === $rule['mode']
			? max( 1, (int) $rule['n'] )
			: max( 1, (int) round( $count * max( 1, min( 100, (int) $rule['pct'] ) ) / 100 ) );

		if ( $after >= $count ) {
			return $html . $box;
		}

		$at = $ends[ $after - 1 ];

		return substr( $html, 0, $at ) . $box . substr( $html, $at );
	}

	/**
	 * محل پایان </p>های سطح اول.
	 *
	 * @return int[]
	 */
	public static function paragraph_ends( string $html ): array {
		$ends  = [];
		$depth = 0;
		if ( ! preg_match_all( '#<(/?)(p|div|table|blockquote|ul|ol|figure|section|pre|details|aside|form|dl)\b[^>]*>#i', $html, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			return $ends;
		}
		foreach ( $m as $tag ) {
			$close = '/' === $tag[1][0];
			$name  = strtolower( $tag[2][0] );
			if ( 'p' === $name ) {
				if ( $close && 0 === $depth ) {
					$ends[] = $tag[0][1] + strlen( $tag[0][0] );
				}
				continue;
			}
			if ( '/' === substr( $tag[0][0], -2, 1 ) ) {
				continue; // <div/>
			}
			$depth = max( 0, $depth + ( $close ? -1 : 1 ) );
		}

		return $ends;
	}

	/* ---------------- شورت‌کد ---------------- */

	public static function with_context( array $o, callable $fn ) {
		$previous      = self::$context;
		self::$context = $o;
		try {
			return $fn();
		} finally {
			self::$context = $previous;
		}
	}

	/** جای‌نگهدارهای شورت‌کد → قاب (بعد از پردازش متن) */
	public static function release( string $html ): string {
		$held       = self::$held;
		self::$held = [];

		return (string) preg_replace_callback( '/<!--tk-sg:(\d+)-->/', static function ( $m ) use ( $held ) {
			return $held[ (int) $m[1] ] ?? '';
		}, $html );
	}

	/**
	 * [tekto_suggest] — داخل ویجت «توضیحات و محتوا» همان تنظیمات ویجت را
	 * می‌گیرد؛ جای دیگر (the_content قالب): listing="شناسهٔ قالب" title="…".
	 * بیرون از این دو (مثلاً شمردن تیترها برای فهرست مطالب) چیزی نمی‌سازد.
	 */
	public static function shortcode( $atts ): string {
		if ( null === self::$context && ! doing_filter( 'the_content' ) ) {
			return '';
		}
		$atts = shortcode_atts( [ 'listing' => '', 'listing_mobile' => '', 'title' => null ], (array) $atts, self::SHORTCODE );
		$o    = self::$context ?? [ 'title' => __( 'محصولات پیشنهادی', 'tekto-core' ), 'show_title' => true ];
		if ( '' !== $atts['listing'] ) {
			$o['listing'] = absint( $atts['listing'] );
		}
		if ( '' !== $atts['listing_mobile'] ) {
			$o['listing_mobile'] = absint( $atts['listing_mobile'] );
		}
		if ( null !== $atts['title'] ) {
			$o['title'] = sanitize_text_field( (string) $atts['title'] );
		}
		$post = get_post( get_the_ID() );
		if ( ! empty( $o['listing'] ) && function_exists( 'wp_enqueue_style' ) ) {
			wp_enqueue_style( 'tekto-suggest' );
		}

		$html = self::render( $post instanceof \WP_Post ? $post : null, $o );
		if ( null !== self::$context && '' !== $html ) {
			self::$held[] = $html;
			return '<!--tk-sg:' . ( count( self::$held ) - 1 ) . '-->';
		}

		return $html;
	}
}
