<?php
namespace Tekto_Core\Reviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * لایک و دیسلایک نظرها: هر نفر یک رأی (کاربر واردشده با شناسه، مهمان با
 * IP + مرورگر به مدت ۳۰ روز). رأی دوباره همان = برداشتن، رأی مخالف = جابه‌جایی.
 */
final class Votes {

	public const LIKES    = 'tk_likes';
	public const DISLIKES = 'tk_dislikes';
	private const VOTERS  = 'tk_voters';
	private const BASE    = 'tk_vote_base';

	/** @return array{likes:int,dislikes:int,mine:string} */
	public static function counts( int $comment_id ): array {
		return [
			'likes'    => max( 0, (int) get_comment_meta( $comment_id, self::LIKES, true ) ),
			'dislikes' => max( 0, (int) get_comment_meta( $comment_id, self::DISLIKES, true ) ),
			'mine'     => self::mine( $comment_id ),
		];
	}

	public static function mine( int $comment_id ): string {
		$voters = get_comment_meta( $comment_id, self::VOTERS, true );
		$key    = self::voter();

		return is_array( $voters ) && isset( $voters[ $key ] ) ? (string) $voters[ $key ] : '';
	}

	/** @return array{likes:int,dislikes:int,mine:string} */
	public static function vote( int $comment_id, string $dir ): array {
		if ( ! in_array( $dir, [ 'like', 'dislike' ], true ) ) {
			return self::counts( $comment_id );
		}
		$voters = get_comment_meta( $comment_id, self::VOTERS, true );
		$voters = is_array( $voters ) ? $voters : [];
		$key    = self::voter();

		// عددهای قبلی (درون‌ریزی یا افزونهٔ دیگر) یک بار پایه می‌شوند تا از دست نروند
		$base = get_comment_meta( $comment_id, self::BASE, true );
		if ( ! is_array( $base ) ) {
			$now  = self::counts( $comment_id );
			$base = $voters ? [ 'like' => 0, 'dislike' => 0 ] : [ 'like' => $now['likes'], 'dislike' => $now['dislikes'] ];
			update_comment_meta( $comment_id, self::BASE, $base );
		}

		if ( ( $voters[ $key ] ?? '' ) === $dir ) {
			unset( $voters[ $key ] );
		} else {
			$voters[ $key ] = $dir;
		}

		// شمارش = پایه + فهرست رأی‌دهنده‌ها (هرگز ناسازگار نمی‌شود)
		$values = array_count_values( $voters );
		update_comment_meta( $comment_id, self::VOTERS, $voters );
		update_comment_meta( $comment_id, self::LIKES, (int) ( $base['like'] ?? 0 ) + (int) ( $values['like'] ?? 0 ) );
		update_comment_meta( $comment_id, self::DISLIKES, (int) ( $base['dislike'] ?? 0 ) + (int) ( $values['dislike'] ?? 0 ) );

		return self::counts( $comment_id );
	}

	/** کلید رأی‌دهنده: u{شناسه} یا g{هش IP و مرورگر} */
	public static function voter(): string {
		if ( is_user_logged_in() ) {
			return 'u' . get_current_user_id();
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		return 'g' . substr( md5( $ip . '|' . $ua . '|' . wp_salt( 'nonce' ) ), 0, 16 );
	}
}
