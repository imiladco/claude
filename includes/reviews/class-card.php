<?php
namespace Tekto_Core\Reviews;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کارت یک نظر (و پاسخ‌هایش):
 *
 *   article.tk-rv__card#comment-{id}
 *     header.tk-rv__head > img.tk-rv__avatar + .tk-rv__who(name, badge, time) + .tk-rv__score
 *     .tk-rv__text, .tk-rv__images
 *     footer.tk-rv__foot > button.tk-rv__reply-toggle + .tk-rv__count | .tk-rv__votes(like, dislike)
 *     form.tk-rv__reply-form (بدون جاوااسکریپت هم به wp-comments-post.php می‌رود)
 *     .tk-rv__replies > .tk-rv__reply (پاسخ پشتیبانی با لوگو و نشان)
 */
final class Card {

	/**
	 * @param array{decimal:bool,persian:bool,relative_days:int,date_format:string,show_images:bool,show_votes:bool,show_replies:bool,reply_open:bool,badges:array,staff_name:string,staff_logo:string,can_reply:array,guest:bool} $o
	 * @param \WP_Comment[] $replies
	 */
	public static function render( \WP_Comment $c, array $replies, array $o ): string {
		$id     = (int) $c->comment_ID;
		$rating = Store::rating( $c );
		$votes  = Votes::counts( $id );

		$html  = '<article class="tk-rv__card" id="comment-' . $id . '" data-id="' . $id . '">';
		$html .= '<header class="tk-rv__head">' . self::who( $c, $o );
		if ( $rating > 0 ) {
			$html .= '<div class="tk-rv__score" aria-label="' . esc_attr( sprintf( /* translators: %s rating */ __( 'امتیاز %s از ۵', 'tekto-core' ), Store::number( $rating, $o['decimal'], $o['persian'] ) ) ) . '">'
				. Icons::wrap( Icons::design( 'star' ), 'tk-rv__star' ) . '<span>' . esc_html( Store::number( $rating, $o['decimal'], $o['persian'] ) ) . '</span></div>';
		}
		$html .= '</header>';

		$html .= '<div class="tk-rv__text">' . Store::text( $c ) . '</div>';

		if ( $o['show_images'] ) {
			$html .= self::images( Store::images( $c ) );
		}

		$count  = count( $replies );
		$form   = 'tk-rv-reply-' . $id;
		$html  .= '<footer class="tk-rv__foot"><div class="tk-rv__actions">';
		if ( $o['can_reply']['ok'] ) {
			$html .= '<button type="button" class="tk-rv__reply-toggle" aria-expanded="' . ( $o['reply_open'] ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $form ) . '">'
				. Icons::wrap( Icons::design( 'reply' ), 'tk-rv__reply-icon' ) . '<span>' . esc_html__( 'پاسخ به این پیام', 'tekto-core' ) . '</span></button>';
		}
		if ( $o['show_replies'] ) {
			/* translators: %s replies count */
			$html .= '<span class="tk-rv__count">' . esc_html( sprintf( __( '%s پاسخ', 'tekto-core' ), $o['persian'] ? \Tekto_Core\Support\Jalali::digits( (string) $count ) : (string) $count ) ) . '</span>';
		}
		$html .= '</div>';

		if ( $o['show_votes'] ) {
			$html .= '<div class="tk-rv__votes">'
				. self::vote( $id, 'like', $votes['likes'], 'like' === $votes['mine'], $o['persian'] )
				. self::vote( $id, 'dislike', $votes['dislikes'], 'dislike' === $votes['mine'], $o['persian'] )
				. '</div>';
		}
		$html .= '</footer>';

		if ( $o['can_reply']['ok'] ) {
			$html .= self::reply_form( $c, $form, $o );
		}

		if ( $replies && $o['show_replies'] ) {
			$html .= '<div class="tk-rv__replies">';
			foreach ( $replies as $r ) {
				$html .= '<div class="tk-rv__reply" id="comment-' . (int) $r->comment_ID . '"><header class="tk-rv__head">' . self::who( $r, $o, true ) . '</header><div class="tk-rv__text">' . Store::text( $r ) . '</div></div>';
			}
			$html .= '</div>';
		}

		return $html . '</article>';
	}

	private static function who( \WP_Comment $c, array $o, bool $reply = false ): string {
		$role  = Store::role( $c );
		$staff = 'staff' === $role;
		$name  = $staff && '' !== $o['staff_name'] ? $o['staff_name'] : (string) get_comment_author( $c );
		$src   = $staff && '' !== $o['staff_logo'] ? $o['staff_logo'] : (string) get_avatar_url( $c, [ 'size' => 96 ] );
		$badge = (string) ( $o['badges'][ $role ] ?? '' );

		$html = '<img class="tk-rv__avatar' . ( $staff ? ' is-staff' : '' ) . '" src="' . esc_url( $src ) . '" alt="" width="48" height="48" loading="lazy" decoding="async">'
			. '<div class="tk-rv__who"><div class="tk-rv__line"><span class="tk-rv__name">' . esc_html( $name ) . '</span>'
			. ( '' !== $badge ? '<span class="tk-rv__badge tk-rv__badge--' . esc_attr( $role ) . '">' . esc_html( $badge ) . '</span>' : '' ) . '</div>';

		if ( ! $reply || ! $staff ) {
			$html .= '<time class="tk-rv__time" datetime="' . esc_attr( mysql2date( 'c', (string) $c->comment_date_gmt . ' +0000', false ) ) . '">' . esc_html( Store::time( $c, $o['relative_days'], $o['date_format'], $o['persian'] ) ) . '</time>';
		}

		return $html . '</div>';
	}

	private static function vote( int $id, string $dir, int $count, bool $mine, bool $persian ): string {
		$label = 'like' === $dir ? __( 'مفید بود', 'tekto-core' ) : __( 'مفید نبود', 'tekto-core' );
		$num   = $persian ? \Tekto_Core\Support\Jalali::digits( (string) $count ) : (string) $count;

		return '<button type="button" class="tk-rv__vote tk-rv__vote--' . $dir . ( $mine ? ' is-mine' : '' ) . '" data-vote="' . $dir . '" data-id="' . $id . '" aria-pressed="' . ( $mine ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '">'
			. Icons::wrap( Icons::design( 'like' === $dir ? 'thumb-up' : 'thumb-down' ), 'tk-rv__vote-icon' ) . '<span class="tk-rv__vote-num">' . esc_html( $num ) . '</span></button>';
	}

	/** @param int[] $ids */
	private static function images( array $ids ): string {
		if ( ! $ids ) {
			return '';
		}
		$html = '<div class="tk-rv__images">';
		foreach ( $ids as $img ) {
			$full  = (string) wp_get_attachment_image_url( $img, 'large' );
			$thumb = (string) wp_get_attachment_image( $img, 'thumbnail', false, [ 'class' => 'tk-rv__image', 'loading' => 'lazy' ] );
			if ( '' !== $thumb ) {
				$html .= '<a class="tk-rv__image-link" href="' . esc_url( $full ) . '" target="_blank" rel="noopener">' . $thumb . '</a>';
			}
		}

		return $html . '</div>';
	}

	public static function reply_form( \WP_Comment $c, string $id, array $o ): string {
		$guest = ! is_user_logged_in();

		return '<form class="tk-rv__reply-form" id="' . esc_attr( $id ) . '" method="post" action="' . esc_url( site_url( '/wp-comments-post.php' ) ) . '"' . ( $o['reply_open'] ? '' : ' hidden' ) . '>'
			. '<label class="screen-reader-text tk-rv__sr" for="' . esc_attr( $id ) . '-text">' . esc_html__( 'متن پاسخ', 'tekto-core' ) . '</label>'
			. '<textarea id="' . esc_attr( $id ) . '-text" name="comment" rows="2" required maxlength="5000" placeholder="' . esc_attr__( 'پاسخ به این پیام را یادداشت کنید …', 'tekto-core' ) . '"></textarea>'
			. ( $guest ? '<div class="tk-rv__guest"><input type="text" name="author" required placeholder="' . esc_attr__( 'نام', 'tekto-core' ) . '" autocomplete="name"><input type="email" name="email" ' . ( get_option( 'require_name_email' ) ? 'required ' : '' ) . 'placeholder="' . esc_attr__( 'ایمیل', 'tekto-core' ) . '" autocomplete="email"></div>' : '' )
			. '<input type="hidden" name="comment_post_ID" value="' . (int) $c->comment_post_ID . '"><input type="hidden" name="comment_parent" value="' . (int) $c->comment_ID . '">'
			. '<div class="tk-rv__reply-bar"><span class="tk-rv__msg" role="status"></span><button type="submit" class="tk-rv__reply-submit">' . esc_html__( 'ثبت پاسخ', 'tekto-core' ) . '</button></div>'
			. '</form>';
	}
}
