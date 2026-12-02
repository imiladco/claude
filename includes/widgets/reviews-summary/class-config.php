<?php
namespace Tekto_Core\Widgets\Reviews_Summary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → «خلاصه و ثبت نظر».
 */
final class Config {

	public $title = '';
	public $show_title = true;
	public $count_text = '';
	public $empty_text = '';
	public $button_text = '';
	public $show_button = true;
	public $blocked = 'message';
	public $access = 'everyone';
	public $decimal = true;
	public $persian = true;

	public $form_title = '';
	public $show_product = true;
	public $post_rating = true;
	public $star_type = 'outline';
	public $star_icon = [];
	public $star_from = 'left';
	public $placeholder = '';
	public $submit_text = '';
	public $cancel_text = '';

	public static function from_settings( array $s ): self {
		$c    = new self();
		$on   = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->title       = $text( 'title', __( 'نظرات کاربران', 'tekto-core' ) );
		$c->show_title  = $on( 'show_title', true );
		$c->count_text  = $text( 'count_text', __( 'از %s نظر کاربران', 'tekto-core' ) );
		$c->empty_text  = $text( 'empty_text', __( 'هنوز نظری ثبت نشده است', 'tekto-core' ) );
		$c->button_text = $text( 'button_text', __( 'ثبت نظر', 'tekto-core' ) );
		$c->show_button = $on( 'show_button', true );
		$c->blocked     = 'hide' === ( $s['blocked'] ?? '' ) ? 'hide' : 'message';
		$c->access      = \Tekto_Core\Reviews\Store::access( $s['access'] ?? 'everyone' );
		$c->decimal     = $on( 'decimal', true );
		$c->persian     = $on( 'persian_digits', true );

		$c->form_title   = $text( 'form_title', __( 'نظر خود را ثبت کنید', 'tekto-core' ) );
		$c->show_product = $on( 'show_product', true );
		$c->post_rating  = $on( 'post_rating', true );
		$c->star_type    = \Tekto_Core\Reviews\Star::type( $s['star_type'] ?? '' );
		$c->star_icon    = is_array( $s['star_icon'] ?? null ) ? $s['star_icon'] : [];
		$c->star_from    = 'right' === ( $s['star_from'] ?? '' ) ? 'right' : 'left';
		$c->placeholder  = $text( 'placeholder', __( 'متن توضیحات خود را وارد کنید', 'tekto-core' ) );
		$c->submit_text  = $text( 'submit_text', __( 'ثبت نظر', 'tekto-core' ) );
		$c->cancel_text  = $text( 'cancel_text', __( 'انصراف', 'tekto-core' ) );

		return $c;
	}
}
