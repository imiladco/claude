<?php
namespace Tekto_Core\Widgets\Reviews;

use Tekto_Core\Reviews\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی «نظرات کاربران» (فهرست).
 */
final class Config {

	public $per_page = 5;
	public $sort = 'newest';
	public $show_sort = false;
	public $access = 'everyone';
	public $star_type = 'outline';
	public $star_icon = [];
	public $show_votes = true;
	public $show_replies = true;
	public $reply_open = false;
	public $relative_days = 7;
	public $date_format = 'Y/n/j';
	public $decimal = true;
	public $persian = true;
	public $badges = [];
	public $staff_name = '';
	public $staff_logo = '';
	public $more_text = '';
	public $empty_text = '';

	public static function from_settings( array $s ): self {
		$c  = new self();
		$on = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->per_page      = max( 1, min( 30, (int) ( $s['per_page'] ?? 5 ) ?: 5 ) );
		$c->sort          = in_array( $s['sort'] ?? '', Store::SORTS, true ) ? $s['sort'] : 'newest';
		$c->show_sort     = $on( 'show_sort', false );
		$c->access        = 'site' === ( $s['access'] ?? '' ) ? 'site' : 'everyone';
		$c->show_votes    = $on( 'show_votes', true );
		$c->show_replies  = $on( 'show_replies', true );
		$c->reply_open    = $on( 'reply_open', false );
		$c->relative_days = max( 0, min( 365, (int) ( '' !== (string) ( $s['relative_days'] ?? '' ) ? $s['relative_days'] : 7 ) ) );
		$c->date_format   = $text( 'date_format', 'Y/n/j' );
		$c->decimal       = $on( 'decimal', true );
		$c->star_type     = \Tekto_Core\Reviews\Star::type( $s['star_type'] ?? '' );
		$c->star_icon     = is_array( $s['star_icon'] ?? null ) ? $s['star_icon'] : [];
		$c->persian       = $on( 'persian_digits', true );
		$c->badges        = [
			'user'  => trim( (string) ( $s['badge_user'] ?? __( 'کاربر', 'tekto-core' ) ) ),
			'buyer' => trim( (string) ( $s['badge_buyer'] ?? __( 'خریدار', 'tekto-core' ) ) ),
			'staff' => trim( (string) ( $s['badge_staff'] ?? __( 'پشتیبانی', 'tekto-core' ) ) ),
		];
		$c->staff_name = $text( 'staff_name', (string) get_bloginfo( 'name' ) );
		$logo          = is_array( $s['staff_logo'] ?? null ) ? $s['staff_logo'] : [];
		$c->staff_logo = ! empty( $logo['id'] ) ? (string) wp_get_attachment_image_url( (int) $logo['id'], 'thumbnail' ) : trim( (string) ( $logo['url'] ?? '' ) );
		if ( '' === $c->staff_logo && function_exists( 'get_site_icon_url' ) ) {
			$c->staff_logo = (string) get_site_icon_url( 96 );
		}
		$c->more_text  = $text( 'more_text', __( 'نمایش نظرات بیشتر', 'tekto-core' ) );
		$c->empty_text = $text( 'empty_text', __( 'هنوز نظری ثبت نشده است؛ اولین نفر باشید.', 'tekto-core' ) );

		return $c;
	}

	/** گزینه‌های کارت برای Card::render */
	public function card_options( \WP_Post $post, array $ctx = [] ): array {
		return [
			'decimal'       => $this->decimal,
			'star'          => \Tekto_Core\Reviews\Star::html( $this->star_type, $this->star_icon, 'tk-rv__star' ),
			'persian'       => $this->persian,
			'relative_days' => $this->relative_days,
			'date_format'   => $this->date_format,
			'show_votes'    => $this->show_votes,
			'show_replies'  => $this->show_replies,
			'reply_open'    => $this->reply_open,
			'badges'        => $this->badges,
			'staff_name'    => $this->staff_name,
			'staff_logo'    => $this->staff_logo,
			'can_reply'     => Store::can_review( $post, true, 'everyone' === $this->access ),
			'ctx'           => $ctx,
		];
	}
}
