<?php
namespace Tekto_Core\Widgets\Reviews_Summary;

use Tekto_Core\Reviews\Store;
use Tekto_Core\Support\Icons;
use Tekto_Core\Support\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * خلاصه + پنجرهٔ ثبت نظر:
 *
 *   div.tk-rvs[data-tk-rvs]
 *     .tk-rvs__title (نقطه + «نظرات کاربران»)
 *     .tk-rvs__main > .tk-rvs__box(.tk-rvs__summary, .tk-rvs__stars) + a.tk-rvs__open
 *     div.tk-rvm#… [role=dialog]  ← بدون جاوااسکریپت با :target باز می‌شود و فرم
 *                                  به wp-comments-post.php می‌رود
 */
final class Renderer {

	public static function render( Config $c, \WP_Post $post, array $stats, array $allowed, string $uid, array $data ): string {
		$modal = 'tk-rvm-' . sanitize_html_class( $uid );
		$avg   = Store::number( $stats['average'], $c->decimal, $c->persian );
		$count = $c->persian ? Jalali::digits( (string) $stats['count'] ) : (string) $stats['count'];

		$html = '<div class="tk-rvs" data-tk-rvs="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';

		if ( $c->show_title && '' !== $c->title ) {
			$html .= '<div class="tk-rvs__title"><span class="tk-rvs__dot" aria-hidden="true"></span>' . esc_html( $c->title ) . '</div>';
		}

		$html .= '<div class="tk-rvs__main"><div class="tk-rvs__box">';
		// هر دو حالت در خروجی هستند تا بعد از اولین نظر، جاوااسکریپت فقط جابه‌جا کند
		$has   = $stats['count'] > 0;
		$html .= '<div class="tk-rvs__summary" data-full' . ( $has ? '' : ' hidden' ) . '>' . \Tekto_Core\Reviews\Star::html( $c->star_type, $c->star_icon, 'tk-rvs__star-one' )
			. '<strong class="tk-rvs__avg" data-avg>' . esc_html( $avg ) . '</strong>'
			. '<span class="tk-rvs__count" data-count>' . esc_html( sprintf( $c->count_text, $count ) ) . '</span></div>'
			. self::stars( $stats['average'], $has, $c );
		$html .= '<div class="tk-rvs__summary is-empty" data-empty' . ( $has ? ' hidden' : '' ) . '><span class="tk-rvs__count">' . esc_html( $c->empty_text ) . '</span></div>';
		$html .= '</div>';

		$show = $c->show_button && ( $allowed['ok'] || 'message' === $c->blocked );
		if ( $show ) {
			$html .= '<a class="tk-rvs__open" href="#' . esc_attr( $modal ) . '" role="button" aria-haspopup="dialog" aria-controls="' . esc_attr( $modal ) . '">'
				. Icons::wrap( Icons::design( 'plus' ), 'tk-rvs__plus' ) . '<span>' . esc_html( $c->button_text ) . '</span></a>';
		}
		$html .= '</div>';

		if ( $show ) {
			$html .= self::modal( $c, $post, $allowed, $modal, [ 'el' => $data['element'] ?? '', 'doc' => $data['document'] ?? 0 ] );
		}

		return $html . '</div>';
	}

	/** پنج ستاره با پر شدن نسبی (۴.۵ = چهار و نیم) */
	public static function stars( float $avg, bool $visible = true, ?Config $c = null ): string {
		$c     = $c ?? Config::from_settings( [] );
		$empty = \Tekto_Core\Reviews\Star::html( $c->star_type, $c->star_icon, 'tk-rvs__s-empty' );
		$full  = \Tekto_Core\Reviews\Star::html( $c->star_type, $c->star_icon, 'tk-rvs__s-full' );
		$html  = '<div class="tk-rvs__stars tk-rvs__stars--from-' . $c->star_from . '"' . ( $visible ? '' : ' hidden' ) . ' role="img" aria-label="' . esc_attr( sprintf( /* translators: %s rating */ __( 'امتیاز %s از ۵', 'tekto-core' ), Jalali::digits( number_format( $avg, 1 ) ) ) ) . '">';
		for ( $i = 1; $i <= 5; $i++ ) {
			$fill  = max( 0, min( 1, $avg - ( $i - 1 ) ) );
			$html .= '<span class="tk-rvs__s" style="--tk-fill:' . round( $fill * 100 ) . '%">' . $empty . $full . '</span>';
		}

		return $html . '</div>';
	}

	public static function modal( Config $c, \WP_Post $post, array $allowed, string $id, array $ctx = [] ): string {
		$title_id = $id . '-title';

		$html  = '<div class="tk-rvm" id="' . esc_attr( $id ) . '" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $title_id ) . '" hidden>';
		$html .= '<a class="tk-rvm__backdrop" href="#" tabindex="-1" aria-hidden="true" data-close></a>';
		$html .= '<div class="tk-rvm__panel">';
		$html .= '<div class="tk-rvm__head"><h2 class="tk-rvm__title" id="' . esc_attr( $title_id ) . '">' . esc_html( $c->form_title ) . '</h2>'
			. '<a class="tk-rvm__close" href="#" role="button" aria-label="' . esc_attr__( 'بستن', 'tekto-core' ) . '" data-close>' . Icons::wrap( Icons::design( 'x' ), 'tk-rvm__x' ) . '</a></div>';

		if ( $c->show_product ) {
			$thumb = get_the_post_thumbnail( $post, 'thumbnail', [ 'class' => 'tk-rvm__thumb', 'alt' => '' ] );
			$html .= '<div class="tk-rvm__product">' . ( $thumb ? '<span class="tk-rvm__thumb-box">' . $thumb . '</span>' : '' ) . '<span class="tk-rvm__name">' . esc_html( get_the_title( $post ) ) . '</span></div>';
		}

		$html .= $allowed['ok'] ? self::form( $c, $post, $id, $ctx ) : self::blocked( $allowed, $post, $id );

		return $html . '</div></div>';
	}

	private static function blocked( array $allowed, \WP_Post $post, string $id ): string {
		$html = '<div class="tk-rvm__blocked"><p>' . esc_html( $allowed['message'] ) . '</p>';
		if ( 'login' === $allowed['code'] ) {
			$html .= '<a class="tk-rvm__submit" href="' . esc_url( wp_login_url( (string) get_permalink( $post ) . '#' . $id ) ) . '">' . esc_html__( 'ورود / ثبت‌نام', 'tekto-core' ) . '</a>';
		}

		return $html . '</div>';
	}

	private static function form( Config $c, \WP_Post $post, string $id, array $ctx = [] ): string {
		$guest    = ! is_user_logged_in();
		$required = (bool) get_option( 'require_name_email' );
		$rating   = Store::is_product( $post ) ? Store::ratings_enabled( $post ) : $c->post_rating;
		$need     = Store::rating_required( $post );

		$html = '<form class="tk-rvm__form" method="post" action="' . esc_url( site_url( '/wp-comments-post.php' ) ) . '" novalidate>';

		if ( $guest ) {
			$html .= '<div class="tk-rvm__row">'
				. self::field( $id . '-name', 'author', 'text', __( 'نام و نام خانوادگی', 'tekto-core' ), $required, 'name' )
				. self::field( $id . '-email', 'email', 'email', __( 'ایمیل', 'tekto-core' ), $required, 'email', __( 'ایمیل خود را وارد کنید (نمایش داده نمی‌شود)', 'tekto-core' ) )
				. '</div>';
		} else {
			$user  = wp_get_current_user();
			/* translators: %s user display name */
			$html .= '<p class="tk-rvm__as">' . esc_html( sprintf( __( 'ارسال به‌عنوان %s', 'tekto-core' ), $user->display_name ) ) . '</p>';
		}

		if ( $rating ) {
			$html .= '<fieldset class="tk-rvm__rating"' . ( $need ? ' data-required' : '' ) . '><legend class="tk-rv__sr">' . esc_html__( 'امتیاز شما', 'tekto-core' ) . ( $need ? ' *' : '' ) . '</legend><div class="tk-rvm__stars tk-rvm__stars--from-' . $c->star_from . ( \Tekto_Core\Reviews\Star::CUSTOM === $c->star_type && ! empty( $c->star_icon['value'] ) ? ' is-custom' : '' ) . '">';
			for ( $i = 5; $i >= 1; $i-- ) {
				/* translators: %d stars */
				$label = sprintf( _n( '%d ستاره', '%d ستاره', $i, 'tekto-core' ), $i );
				$html .= '<input type="radio" id="' . esc_attr( $id . '-r' . $i ) . '" name="rating" value="' . $i . '"><label for="' . esc_attr( $id . '-r' . $i ) . '" title="' . esc_attr( Jalali::digits( $label ) ) . '"><span class="tk-rv__sr">' . esc_html( Jalali::digits( $label ) ) . '</span>' . \Tekto_Core\Reviews\Star::html( $c->star_type, $c->star_icon, 'tk-rvm__star' ) . '</label>';
			}
			$html .= '</div></fieldset>';
		}

		$html .= '<label class="tk-rv__sr" for="' . esc_attr( $id . '-text' ) . '">' . esc_html__( 'متن نظر', 'tekto-core' ) . '</label>'
			. '<textarea class="tk-rvm__text" id="' . esc_attr( $id . '-text' ) . '" name="comment" rows="4" required maxlength="5000" placeholder="' . esc_attr( $c->placeholder ) . '"></textarea>'
			. '<input type="hidden" name="comment_post_ID" value="' . (int) $post->ID . '"><input type="hidden" name="comment_parent" value="0">' . \Tekto_Core\Reviews\Card::context( $ctx )
			. '<p class="tk-rvm__msg" role="status" aria-live="polite"></p>'
			. '<div class="tk-rvm__actions"><button type="submit" class="tk-rvm__submit">' . esc_html( $c->submit_text ) . '</button>'
			. '<a class="tk-rvm__cancel" href="#" role="button" data-close>' . esc_html( $c->cancel_text ) . '</a></div>';

		// وردپرس برای فرم بدون جاوااسکریپت فیلدهای ضداسپم افزونه‌ها را اینجا می‌خواهد
		ob_start();
		do_action( 'comment_form', $post->ID );
		$html .= (string) ob_get_clean();

		return $html . '</form>';
	}

	private static function field( string $id, string $name, string $type, string $label, bool $required, string $auto, string $placeholder = ' ' ): string {
		return '<div class="tk-rvm__field"><input class="tk-rvm__input" id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" autocomplete="' . esc_attr( $auto ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . ( $required ? ' required' : '' ) . '>'
			. '<label class="tk-rvm__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $required ? ' *' : '' ) . '</label></div>';
	}
}
