<?php
namespace Tekto_Core\Widgets\Loop_Pagination;

use Tekto_Core\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی صفحه‌بندی.
 */
final class Config {

	/** @var string loop | archive | jet (List_Source) */
	public $source = 'loop';
	public $query_id = 'tekto_blog';
	public $jet_query = 0;
	public $target = '';
	public $ajax = true;
	public $scroll = true;
	public $scroll_offset = 100;

	public $end_size = 1;
	public $mid_size = 1;

	public $show_arrows = true;
	/** @var string text | icon */
	public $arrows_style = 'text';
	public $prev_text = '';
	public $next_text = '';
	/** @var string disable | hide */
	public $edge = 'disable';
	public $arrow_icon_type = Icons::DESIGN;
	public $arrow_icon = [];

	public $persian_digits = true;
	public $hide_single = true;
	public $counter_text = '';
	public $aria_label = '';

	public static function from_settings( array $s ): self {
		$c  = new self();
		$on = static function ( string $key, bool $default ) use ( $s ): bool {
			return array_key_exists( $key, $s ) ? 'yes' === $s[ $key ] : $default;
		};
		$text = static function ( string $key, string $default ) use ( $s ): string {
			$v = isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? trim( (string) $s[ $key ] ) : '';
			return '' !== $v ? $v : $default;
		};

		$c->source        = \Tekto_Core\Integrations\List_Source::source( $s['source'] ?? '' );
		$c->query_id      = sanitize_key( (string) ( $s['query_id'] ?? '' ) ) ?: 'tekto_blog';
		$c->jet_query     = absint( $s['jet_query'] ?? 0 );
		$c->target        = trim( wp_strip_all_tags( (string) ( $s['target'] ?? '' ) ) );
		$c->ajax          = $on( 'ajax', true );
		$c->scroll        = $on( 'scroll_top', true );
		$c->scroll_offset = max( 0, min( 400, (int) ( '' !== (string) ( $s['scroll_offset'] ?? '' ) ? $s['scroll_offset'] : 100 ) ) );

		$c->end_size = max( 0, min( 3, (int) ( '' !== (string) ( $s['end_size'] ?? '' ) ? $s['end_size'] : 1 ) ) );
		$c->mid_size = max( 0, min( 4, (int) ( '' !== (string) ( $s['mid_size'] ?? '' ) ? $s['mid_size'] : 1 ) ) );

		$c->show_arrows     = $on( 'show_arrows', true );
		$c->arrows_style    = 'icon' === ( $s['arrows_style'] ?? '' ) ? 'icon' : 'text';
		$c->prev_text       = $text( 'prev_text', __( 'قبلی', 'tekto-core' ) );
		$c->next_text       = $text( 'next_text', __( 'بعدی', 'tekto-core' ) );
		$c->edge            = 'hide' === ( $s['edge'] ?? '' ) ? 'hide' : 'disable';
		$c->arrow_icon_type = Icons::type( $s['arrow_icon_type'] ?? Icons::DESIGN );
		$c->arrow_icon      = is_array( $s['arrow_icon'] ?? null ) ? $s['arrow_icon'] : [];

		$c->persian_digits = $on( 'persian_digits', true );
		$c->hide_single    = $on( 'hide_single', true );
		$c->counter_text   = $text( 'counter_text', __( '%1$s از %2$s', 'tekto-core' ) );
		$c->aria_label     = $text( 'aria_label', __( 'صفحه‌بندی', 'tekto-core' ) );

		return $c;
	}

	/** کلید همگام‌سازی فهرست (همان در loop.js) */
	public function key(): string {
		return \Tekto_Core\Integrations\List_Source::key( $this->source, $this->query_id, $this->jet_query );
	}
}
