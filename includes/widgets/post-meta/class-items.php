<?php
namespace Tekto_Core\Widgets\Post_Meta;

use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * هر آیتم → HTML داخلی (آیکون، آواتار، پیش‌متن، مقدار). آیتمی که مقدار
 * ندارد (مثلاً بدون دسته) '' برمی‌گرداند و نمایش داده نمی‌شود.
 */
final class Items {

	/** آیکون طرح پیش‌فرض هر نوع (auto)؛ '' = بدون آیکون */
	private const AUTO_ICON = [ 'reading_time' => 'stopwatch' ];

	/** آیکون طرح وقتی «آیکون طرح تکتو» انتخاب شود */
	private const DESIGN_ICON = [ 'category' => 'folder', 'date' => 'calendar', 'author' => 'user', 'reading_time' => 'stopwatch', 'comments' => 'message', 'custom' => 'info' ];

	/** @var Config */
	private $c;

	/** @var \DateTimeInterface|null «اکنون» برای تست */
	public static $now;

	public function __construct( Config $c ) {
		$this->c = $c;
	}

	public function render( array $item, \WP_Post $post ): string {
		switch ( $item['type'] ) {
			case 'category':
				$value = $this->category( $item, $post );
				break;
			case 'date':
				$value = $this->date( $item, $post );
				break;
			case 'author':
				$value = $this->author( $item, $post );
				break;
			case 'reading_time':
				$value = $this->reading_time( $item, $post );
				break;
			case 'comments':
				$value = $this->comments( $item, $post );
				break;
			default:
				$value = '' !== $item['text'] ? $this->link( esc_html( $item['text'] ), $item['url'], $item['new_tab'] ) : '';
		}

		if ( '' === $value ) {
			return '';
		}

		$before = '' !== $item['before'] ? '<span class="tk-pm__before">' . esc_html( $item['before'] ) . '</span>' : '';

		return self::icon( $item ) . $before . $value;
	}

	public static function icon( array $item ): string {
		$type = $item['icon_type'];
		if ( 'auto' === $type ) {
			$name = 'date' === $item['type'] && 'icon' === ( $item['date_style'] ?? '' ) ? 'calendar' : ( self::AUTO_ICON[ $item['type'] ] ?? '' );
			return '' !== $name ? Icons::wrap( Icons::design( $name ), 'tk-pm__icon' ) : '';
		}

		return Icons::wrap( Icons::inner( $type, $item['icon'], self::DESIGN_ICON[ $item['type'] ] ?? 'info' ), 'tk-pm__icon' );
	}

	/* ---------------- دسته ---------------- */

	private function category( array $item, \WP_Post $post ): string {
		$tax = 'auto' === $item['taxonomy'] ? ( 'product' === $post->post_type ? 'product_cat' : 'category' ) : $item['taxonomy'];

		$terms = get_the_terms( $post, $tax );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}

		if ( 'one' === $item['terms'] ) {
			$terms = [ self::primary( $post, $tax, $terms ) ];
		}

		$parts = [];
		foreach ( $terms as $term ) {
			$url     = $item['linked'] ? get_term_link( $term ) : '';
			$parts[] = $this->link( esc_html( $term->name ), is_string( $url ) ? $url : '', false );
		}

		return '<span class="tk-pm__value">' . implode( '<span class="tk-pm__terms-sep">' . esc_html( $item['terms_sep'] ) . '</span>', $parts ) . '</span>';
	}

	/** دستهٔ اصلی Yoast / Rank Math، وگرنه اولین */
	private static function primary( \WP_Post $post, string $tax, array $terms ) {
		foreach ( [ '_yoast_wpseo_primary_' . $tax, 'rank_math_primary_' . $tax ] as $key ) {
			$id = (int) get_post_meta( $post->ID, $key, true );
			foreach ( $terms as $term ) {
				if ( $id && (int) $term->term_id === $id ) {
					return $term;
				}
			}
		}

		return $terms[0];
	}

	/* ---------------- تاریخ ---------------- */

	private function date( array $item, \WP_Post $post ): string {
		$gmt = 'modified' === $item['date_source'] ? ( $post->post_modified_gmt ?? '' ) : ( $post->post_date_gmt ?? '' );
		if ( '' === (string) $gmt || 0 === strpos( (string) $gmt, '0000' ) ) {
			return '';
		}

		try {
			$dt = ( new \DateTimeImmutable( (string) $gmt, new \DateTimeZone( 'UTC' ) ) )->setTimezone( wp_timezone() );
		} catch ( \Exception $e ) {
			return '';
		}

		$iso = $dt->format( 'c' );

		if ( 'relative' === $item['date_format'] ) {
			return '<time class="tk-pm__value" datetime="' . esc_attr( $iso ) . '">' . esc_html( $this->digits( self::relative( $dt, self::$now ?? new \DateTimeImmutable( 'now', wp_timezone() ) ) ) ) . '</time>';
		}

		$date = $this->format( 'custom' === $item['date_format'] ? $item['date_custom'] : $item['date_format'], $dt, $item['calendar'] );
		$html = '<span class="tk-pm__date">' . esc_html( $date ) . '</span>';

		if ( $item['show_time'] ) {
			$time  = $this->format( 'custom' === $item['time_format'] ? $item['time_custom'] : $item['time_format'], $dt, $item['calendar'] );
			$html .= '<span class="tk-pm__dt-sep">' . esc_html( $item['dt_sep'] ) . '</span><span class="tk-pm__time">' . esc_html( $time ) . '</span>';
		}

		return '<time class="tk-pm__value" datetime="' . esc_attr( $iso ) . '">' . $html . '</time>';
	}

	private function format( string $format, \DateTimeImmutable $dt, string $calendar ): string {
		$out = 'jalali' === $calendar ? Jalali::format( $format, $dt ) : (string) wp_date( $format, $dt->getTimestamp() );

		return $this->digits( $out );
	}

	public static function relative( \DateTimeInterface $then, \DateTimeInterface $now ): string {
		$diff = max( 0, $now->getTimestamp() - $then->getTimestamp() );
		$units = [
			[ 31536000, __( '%d سال پیش', 'tekto-core' ) ],
			[ 2592000, __( '%d ماه پیش', 'tekto-core' ) ],
			[ 604800, __( '%d هفته پیش', 'tekto-core' ) ],
			[ 86400, __( '%d روز پیش', 'tekto-core' ) ],
			[ 3600, __( '%d ساعت پیش', 'tekto-core' ) ],
			[ 60, __( '%d دقیقه پیش', 'tekto-core' ) ],
		];
		foreach ( $units as [ $seconds, $label ] ) {
			if ( $diff >= $seconds ) {
				return sprintf( $label, intdiv( $diff, $seconds ) );
			}
		}

		return __( 'لحظاتی پیش', 'tekto-core' );
	}

	/* ---------------- نویسنده ---------------- */

	private function author( array $item, \WP_Post $post ): string {
		$user_id = (int) ( $post->post_author ?? 0 );
		$name    = $user_id ? (string) get_the_author_meta( 'display_name', $user_id ) : '';
		if ( '' === $name ) {
			return '';
		}

		$avatar = $item['avatar'] ? self::avatar( $item, $user_id, $name ) : '';
		$url    = $item['linked'] ? (string) get_author_posts_url( $user_id ) : '';

		return $avatar . $this->link( '<span class="tk-pm__value">' . esc_html( $name ) . '</span>', $url, false );
	}

	/** تصویر پروفایل؛ ترتیب و جایگزین‌ها در Avatar */
	public static function avatar( array $item, int $user_id, string $name ): string {
		$default = '';
		if ( $item['default_avatar']['id'] && function_exists( 'wp_get_attachment_image_url' ) ) {
			$default = (string) wp_get_attachment_image_url( $item['default_avatar']['id'], 'thumbnail' );
		}
		if ( '' === $default ) {
			$default = $item['default_avatar']['url'];
		}

		$img = Avatar::resolve( $user_id, $name, $item['avatar_source'], $default );
		if ( '' === $img['src'] ) {
			return '';
		}

		// اگر تصویر در مرورگر لود نشد (مثلاً Gravatar فیلتر است)، جایگزین
		$onerror = '' !== $img['fallback'] ? ' onerror="this.onerror=null;this.src=this.getAttribute(\'data-fallback\')" data-fallback="' . Avatar::attr( $img['fallback'] ) . '"' : '';

		return '<img class="tk-pm__avatar" src="' . Avatar::attr( $img['src'] ) . '" alt="" width="64" height="64" decoding="async"' . $onerror . '>';
	}

	/* ---------------- زمان مطالعه ---------------- */

	private function reading_time( array $item, \WP_Post $post ): string {
		$minutes = 0;
		if ( '' !== $item['rt_meta'] ) {
			$minutes = (int) get_post_meta( $post->ID, $item['rt_meta'], true );
		}
		if ( $minutes <= 0 ) {
			$minutes = self::minutes( (string) ( $post->post_content ?? '' ), $item['wpm'] );
		}

		$number = esc_html( $this->digits( (string) $minutes ) );

		if ( 'badge' === $item['rt_style'] ) {
			// عدد بالا، زمان‌سنج پایین (ترتیب با CSS)؛ جملهٔ کامل برای صفحه‌خوان
			$sr = esc_html( str_replace( '%s', $this->digits( (string) $minutes ), false !== strpos( $item['rt_text'], '%s' ) ? $item['rt_text'] : '%s ' . $item['rt_text'] ) );

			return '<span class="tk-pm__value tk-pm__badge-value"><strong class="tk-pm__num" aria-hidden="true">' . $number . '</strong>'
				. ( '' !== $item['rt_badge_label'] ? '<span class="tk-pm__badge-label" aria-hidden="true">' . esc_html( $item['rt_badge_label'] ) . '</span>' : '' )
				. '<span class="tk-pm__sr">' . $sr . '</span></span>';
		}

		return '<span class="tk-pm__value">' . self::template( $item['rt_text'], '<strong class="tk-pm__num">' . $number . '</strong>' ) . '</span>';
	}

	public static function minutes( string $content, int $wpm ): int {
		$text  = wp_strip_all_tags( function_exists( 'strip_shortcodes' ) ? strip_shortcodes( $content ) : $content );
		$words = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );

		return max( 1, (int) ceil( count( (array) $words ) / max( 1, $wpm ) ) );
	}

	/* ---------------- دیدگاه ---------------- */

	private function comments( array $item, \WP_Post $post ): string {
		$count = (int) ( $post->comment_count ?? 0 );
		$text  = 0 === $count ? esc_html( $item['cm_zero'] ) : self::template( $item['cm_text'], '<strong class="tk-pm__num">' . esc_html( $this->digits( (string) $count ) ) . '</strong>' );
		$url   = $item['linked'] ? (string) get_comments_link( $post ) : '';

		return $this->link( '<span class="tk-pm__value">' . $text . '</span>', $url, false );
	}

	/* ---------------- کمکی ---------------- */

	/** «%s دقیقه مطالعه» → متن امن با عدد برجسته؛ بدون %s عدد اول می‌آید */
	private static function template( string $text, string $number ): string {
		$parts = explode( '%s', $text, 2 );

		return 2 === count( $parts ) ? esc_html( $parts[0] ) . $number . esc_html( $parts[1] ) : $number . ' ' . esc_html( $text );
	}

	private function link( string $html, string $url, bool $new_tab ): string {
		if ( '' === $url ) {
			return $html;
		}

		return '<a class="tk-pm__link" href="' . esc_url( $url ) . '"' . ( $new_tab ? ' target="_blank" rel="noopener"' : '' ) . '>' . $html . '</a>';
	}

	private function digits( string $text ): string {
		return $this->c->persian_digits ? Jalali::digits( $text ) : $text;
	}
}
