<?php
use Tekto_Core\Products\Sale_Deadline;
use Tekto_Core\Support\Countdown;
use Tekto_Core\Widgets\Offer_Timer\Config;
use Tekto_Core\Widgets\Offer_Timer\Offer_Timer;
use Tekto_Core\Widgets\Offer_Timer\Renderer;
use Tekto_Core\Widgets\Offer_Timer\Schedule;

const T_NOW = 1767225600; // 2026-01-01 00:00:00 UTC

function timer_controls(): array {
	$w = new Offer_Timer();
	$m = new ReflectionMethod( $w, 'register_controls' );
	$m->setAccessible( true );
	$m->invoke( $w );
	return $w->log;
}

function timer_defaults( array $override = [] ): array {
	$s = [];
	foreach ( timer_controls() as $c ) {
		if ( array_key_exists( 'default', $c[2] ) ) {
			$s[ $c[1] ] = $c[2]['default'];
		}
	}
	return $override + $s;
}

function timer_config( array $settings = [] ): Config {
	return Config::from_settings( timer_defaults( $settings ), new DateTimeZone( 'UTC' ) );
}

function on_sale( int $id, int $ends, array $extra = [] ): WC_Product {
	return new WC_Product( $id, $extra + [ 'price' => '90', 'regular' => '100', 'sale' => '90', 'sale_to' => $ends ] );
}

/* ---------------- ریاضی ---------------- */

test( 'countdown: split with all units', function () {
	$r = 2 * 86400 + 12 * 3600 + 56 * 60 + 32;
	T::eq( [ 'days' => 2, 'hours' => 12, 'minutes' => 56, 'seconds' => 32 ], Countdown::split( $r, [ 'days', 'hours', 'minutes', 'seconds' ] ) );
	T::eq( [ 'days' => 0, 'hours' => 0, 'minutes' => 0, 'seconds' => 0 ], Countdown::split( -5, [ 'days', 'hours', 'minutes', 'seconds' ] ) );
} );

test( 'countdown: hidden units fold into the next larger shown unit', function () {
	$r = 2 * 86400 + 2 * 3600 + 5 * 60 + 7;
	T::eq( [ 'hours' => 50, 'minutes' => 5, 'seconds' => 7 ], Countdown::split( $r, [ 'hours', 'minutes', 'seconds' ] ) );
	T::eq( [ 'days' => 2, 'minutes' => 125 ], Countdown::split( $r, [ 'days', 'minutes' ] ), 'gap in the middle' );
	T::eq( [ 'seconds' => $r ], Countdown::split( $r, [ 'seconds' ] ) );
} );

test( 'countdown: cycle end', function () {
	T::eq( 100, Countdown::cycle_end( 100, 50, 10 ), 'before anchor' );
	T::eq( 150, Countdown::cycle_end( 100, 50, 100 ), 'at anchor = first cycle end' );
	T::eq( 200, Countdown::cycle_end( 100, 50, 150 ), 'exact boundary starts next cycle' );
	T::eq( 200, Countdown::cycle_end( 100, 50, 199 ) );
} );

/* ---------------- زمان‌بندی ---------------- */

test( 'schedule: fixed date, with start and repeat', function () {
	$end = T_NOW + 3600;
	$s   = Schedule::resolve( timer_config( [ 'source' => 'date', 'end_date' => gmdate( 'Y-m-d H:i', $end ), 'restart' => '' ] ), T_NOW );
	T::eq( $end, $s->end );
	T::false( $s->expired( T_NOW ) );
	T::true( $s->expired( $end ) );

	$s = Schedule::resolve( timer_config( [ 'source' => 'date', 'end_date' => gmdate( 'Y-m-d H:i', T_NOW - 60 ), 'restart' => 'yes', 'repeat_days' => 1 ] ), T_NOW );
	T::eq( T_NOW - 60 + 86400, $s->end, 'past date rolls to the next repeat' );
	T::eq( 86400, $s->cycle );

	$s = Schedule::resolve( timer_config( [ 'source' => 'date', 'end_date' => gmdate( 'Y-m-d H:i', $end ), 'start_date' => gmdate( 'Y-m-d H:i', T_NOW + 60 ) ] ), T_NOW );
	T::true( $s->not_started );

	T::true( '' !== Schedule::resolve( timer_config( [ 'source' => 'date', 'end_date' => '' ] ), T_NOW )->problem );
} );

test( 'schedule: dates are read in the site timezone', function () {
	$c = Config::from_settings( [ 'source' => 'date', 'end_date' => '2026-01-01 03:30' ], new DateTimeZone( 'Asia/Tehran' ) );
	T::eq( T_NOW, $c->end_date, '03:30 Tehran = 00:00 UTC' );
} );

test( 'schedule: duration for everyone cycles from midnight', function () {
	$anchor = T_NOW - 86400 * 10; // نیمه‌شب ده روز پیش
	$s      = Schedule::resolve( timer_config( [ 'source' => 'duration', 'duration_days' => 1, 'restart' => 'yes' ] ), T_NOW + 3600, null, $anchor );
	T::eq( T_NOW + 86400, $s->end, 'ends at next midnight' );
	T::eq( 86400, $s->cycle );

	$once = Schedule::resolve( timer_config( [ 'source' => 'duration', 'duration_days' => 1, 'restart' => '', 'cycle_anchor' => gmdate( 'Y-m-d H:i', T_NOW ) ] ), T_NOW + 90000 );
	T::true( $once->expired( T_NOW + 90000 ), 'no restart: ends once' );

	T::true( Schedule::resolve( timer_config( [ 'source' => 'duration', 'cycle_anchor' => gmdate( 'Y-m-d H:i', T_NOW + 600 ) ] ), T_NOW )->not_started );
	T::true( '' !== Schedule::resolve( timer_config( [ 'source' => 'duration', 'duration_days' => 0 ] ), T_NOW )->problem );
} );

test( 'schedule: duration per visitor is handed to the browser', function () {
	$s = Schedule::resolve( timer_config( [ 'source' => 'duration', 'duration_per' => 'visitor', 'duration_days' => 0, 'duration_hours' => 2 ] ), T_NOW );
	T::eq( 7200, $s->visitor );
	T::eq( T_NOW + 7200, $s->end );
	T::false( $s->expired( T_NOW + 999999 ), 'server never expires a visitor timer' );
} );

test( 'schedule: sale source uses the lookup', function () {
	T::eq( T_NOW + 50, Schedule::resolve( timer_config(), T_NOW, function () { return T_NOW + 50; } )->end );
	$none = Schedule::resolve( timer_config(), T_NOW, function () { return null; } );
	T::true( $none->expired( T_NOW ) );
	T::true( '' !== $none->problem );
} );

/* ---------------- پایان تخفیف ---------------- */

test( 'sale deadline: latest and earliest across simple products and variations', function () {
	on_sale( 1, T_NOW + 100 );
	on_sale( 2, T_NOW + 900 );
	new WC_Product( 3, [ 'type' => 'variable', 'children' => [ 31, 32 ] ] );
	on_sale( 31, T_NOW + 5000, [ 'type' => 'variation', 'parent' => 3 ] );
	on_sale( 32, T_NOW + 50, [ 'type' => 'variation', 'parent' => 3 ] );
	on_sale( 4, T_NOW - 10 ); // تمام‌شده

	T::eq( T_NOW + 5000, Sale_Deadline::find( [], T_NOW ), 'a variation can hold the latest sale' );
	T::eq( T_NOW + 50, Sale_Deadline::find( [ 'pick' => 'earliest' ], T_NOW ) );
} );

test( 'sale deadline: skips hidden, drafts, not-on-sale and filters by scope', function () {
	on_sale( 1, T_NOW + 9000, [ 'is_visible' => false ] );
	on_sale( 2, T_NOW + 8000, [ 'sale' => '' ] );            // تاریخ دارد ولی تخفیف نه
	new WC_Product( 3, [ 'type' => 'variable', 'status' => 'draft', 'children' => [ 31 ] ] );
	on_sale( 31, T_NOW + 7000, [ 'type' => 'variation', 'parent' => 3 ] );
	on_sale( 5, T_NOW + 600 );
	on_sale( 6, T_NOW + 300 );
	$GLOBALS['wp_terms'] = [ 5 => [ 11 ], 6 => [ 12 ] ];

	T::eq( T_NOW + 600, Sale_Deadline::find( [], T_NOW ) );
	T::eq( T_NOW + 300, Sale_Deadline::find( [ 'categories' => [ 12 ] ], T_NOW ) );
	T::eq( T_NOW + 300, Sale_Deadline::find( [ 'products' => [ 6 ] ], T_NOW ) );
	T::eq( null, Sale_Deadline::find( [ 'categories' => [ 99 ] ], T_NOW ) );
} );

test( 'sale deadline: cached, never beyond the deadline, flushed on product save', function () {
	on_sale( 1, T_NOW + 120 );
	T::eq( T_NOW + 120, Sale_Deadline::find( [], T_NOW ) );
	T::eq( 1, count( $GLOBALS['wp_queries'] ) );
	T::eq( 120, array_values( $GLOBALS['wp_transient_ttl'] )[0], 'ttl capped at the deadline' );

	on_sale( 2, T_NOW + 5000 );
	T::eq( T_NOW + 120, Sale_Deadline::find( [], T_NOW ), 'served from cache' );

	Sale_Deadline::hook();
	do_action( 'woocommerce_update_product', 2 );
	T::eq( T_NOW + 5000, Sale_Deadline::find( [], T_NOW ), 'saving a product invalidates' );

	T::eq( T_NOW + 5000, Sale_Deadline::find( [], T_NOW + 200 ), 'expired cache entry is not served' );
} );

test( 'sale deadline: for one product', function () {
	$p = new WC_Product( 3, [ 'type' => 'variable', 'children' => [ 31, 32 ] ] );
	on_sale( 31, T_NOW + 500, [ 'type' => 'variation', 'parent' => 3 ] );
	on_sale( 32, T_NOW + 200, [ 'type' => 'variation', 'parent' => 3 ] );
	T::eq( T_NOW + 500, Sale_Deadline::for_product( $p, 'latest', T_NOW ) );
	T::eq( T_NOW + 200, Sale_Deadline::for_product( $p, 'earliest', T_NOW ) );
	T::eq( null, Sale_Deadline::for_product( new WC_Product( 9 ), 'latest', T_NOW ) );
} );

/* ---------------- مارکاپ ---------------- */

function timer_html( array $settings = [], ?int $end = null, bool $preview = false, int $now = T_NOW ): string {
	$c  = timer_config( $settings );
	$s  = new Schedule();
	$s->end = $end ?? $now + 2 * 86400 + 12 * 3600 + 56 * 60 + 32;
	return ( new Renderer( $c ) )->render( $s, $now, 'abc', [ 'title' => '<span class="tk-icon tk-offer__title-icon">T</span>', 'timer' => '<span class="tk-icon tk-offer__timer-icon">S</span>', 'link' => '<span class="tk-icon tk-offer__link-icon">L</span>' ], [ 'link' => [ 'href' => 'https://shop.test/sale' ] ], $preview );
}

test( 'render: desktop design', function () {
	$html = timer_html();
	T::contains( '<h2 class="tk-offer__title-text">تخفیف های ویژه</h2>', $html );
	T::contains( '<span class="tk-offer__units" dir="ltr">', $html, 'days on the left like the design' );
	T::contains( '<span class="tk-offer__num">۰۲</span>', $html );
	T::contains( '<span class="tk-offer__num">۱۲</span>', $html );
	T::contains( '<span class="tk-offer__num">۵۶</span>', $html );
	T::contains( '<span class="tk-offer__num">۳۲</span>', $html );
	T::eq( 3, substr_count( $html, 'tk-offer__sep' ), 'separator between units only' );
	T::contains( '<span class="tk-offer__divider" aria-hidden="true"></span>', $html );
	T::contains( '<a class="tk-offer__link" href="https://shop.test/sale">', $html );
	T::contains( '<span class="tk-offer__link-full">مشاهده همه</span><span class="tk-offer__link-short">همه</span>', $html );
	T::contains( 'role="timer"', $html );
	T::contains( 'aria-label="زمان باقی‌مانده: ۲ روز، ۱۲ ساعت، ۵۶ دقیقه، ۳۲ ثانیه"', $html );
	T::true( strpos( $html, 'tk-offer__units' ) < strpos( $html, 'tk-offer__timer-icon' ), 'timer icon after numbers' );
} );

test( 'render: number options', function () {
	$html = timer_html( [ 'digits' => 'en', 'leading_zero' => '', 'separator' => '-', 'units_order' => 'rtl', 'show_days' => '' ] );
	T::contains( '<span class="tk-offer__num">60</span>', $html, 'days folded into hours' );
	T::contains( '<span class="tk-offer__num">56</span>', $html );
	T::not_contains( 'data-unit="days"', $html );
	T::contains( '>-<', $html );
	T::contains( 'dir="rtl"', $html );

	$labels = timer_html( [ 'show_labels' => 'yes', 'label_hours' => 'hrs' ] );
	T::contains( '<span class="tk-offer__label">hrs</span>', $labels );
	T::contains( '<span class="tk-offer__label">روز</span>', $labels );

	$zero_days = timer_html( [ 'hide_empty_days' => 'yes' ], T_NOW + 3600 );
	T::contains( '<span class="tk-offer__group" data-unit="days" hidden>', $zero_days );
} );

test( 'render: end actions', function () {
	$past = T_NOW - 1;
	T::eq( '', timer_html( [], $past ), 'hide' );
	T::contains( 'tk-offer--expired', timer_html( [], $past, true ), 'editor still shows it' );

	$msg = timer_html( [ 'end_action' => 'message' ], $past );
	T::contains( '<span class="tk-offer__units" dir="ltr" hidden>', $msg );
	T::contains( '<span class="tk-offer__end">این پیشنهاد به پایان رسید</span>', $msg );

	T::contains( '<div class="tk-offer__timer" role="timer"', timer_html( [ 'end_action' => 'zero' ], $past ) );
	T::contains( '<span class="tk-offer__num">۰۰</span>', timer_html( [ 'end_action' => 'zero' ], $past ) );
	T::contains( 'aria-label="زمان باقی‌مانده: ۰ روز، ۰ ساعت، ۰ دقیقه، ۰ ثانیه" hidden>', timer_html( [ 'end_action' => 'hide_timer' ], $past ) );
} );

test( 'render: urgent state and toggles', function () {
	T::contains( 'tk-offer tk-offer--urgent', timer_html( [ 'urgent_hours' => 1 ], T_NOW + 1800 ) );
	T::not_contains( 'tk-offer--urgent', timer_html( [ 'urgent_hours' => 1 ], T_NOW + 7200 ) );
	T::not_contains( 'tk-offer__link', timer_html( [ 'show_link' => '' ] ) );
	T::not_contains( 'tk-offer__divider', timer_html( [ 'show_divider' => '' ] ) );

	$s = new Schedule();
	$s->end = T_NOW + 100;
	T::not_contains( 'tk-offer__title', ( new Renderer( timer_config( [ 'title' => '' ] ) ) )->render( $s, T_NOW, 'x' ), 'no title and no icon = no title block' );
} );

test( 'render: script data carries absolute times in ms', function () {
	$c = timer_config( [ 'urgent_hours' => 0.5 ] );
	$s = new Schedule();
	$s->end = T_NOW + 10;
	$s->cycle = 60;
	$d = ( new Renderer( $c ) )->script_data( $s, 'w1' );
	T::eq( ( T_NOW + 10 ) * 1000, $d['end'] );
	T::eq( 60000, $d['cycle'] );
	T::eq( 1800000, $d['urgent'] );
	T::eq( [ 'days', 'hours', 'minutes', 'seconds' ], $d['units'] );
} );

test( 'render: escaping', function () {
	$html = timer_html( [ 'title' => '<script>x</script>', 'separator' => '<b>', 'title_tag' => 'script' ] );
	T::not_contains( '<script', $html );
	T::not_contains( '<b>', $html );
	T::contains( '<h2 class="tk-offer__title-text">', $html, 'invalid tag falls back to h2' );
} );

/* ---------------- کنترل‌ها و ویجت ---------------- */

test( 'timer controls: balanced, unique, match fixture, Config keys exist', function () {
	$open = 0; $tabs = 0; $names = []; $list = [];
	foreach ( timer_controls() as [ $type, $name ] ) {
		if ( 'section' === $type ) { T::eq( 0, $open, "nested {$name}" ); $open++; }
		if ( 'end_section' === $type ) { $open--; }
		if ( 'tabs' === $type ) { $tabs++; }
		if ( 'end_tabs' === $type ) { $tabs--; }
		if ( in_array( $type, [ 'control', 'responsive', 'group' ], true ) ) { T::eq( 1, $open, "{$name} outside section" ); }
		if ( null !== $name ) { T::false( isset( $names[ $name ] ), "duplicate {$name}" ); $names[ $name ] = true; }
		if ( in_array( $type, [ 'control', 'responsive', 'group', 'section' ], true ) ) { $list[] = $name; }
	}
	T::eq( 0, $open );
	T::eq( 0, $tabs );

	$file = __DIR__ . '/../fixtures/offer-timer-controls.txt';
	if ( getenv( 'UPDATE_FIXTURES' ) ) {
		file_put_contents( $file, implode( "\n", $list ) . "\n" );
	}
	T::eq( array_filter( explode( "\n", (string) file_get_contents( $file ) ) ), $list );

	$src = file_get_contents( TEKTO_CORE_PATH . 'includes/widgets/offer-timer/class-config.php' );
	preg_match_all( "/\\\$s\['([a-z_]+)'\]/", $src, $m );
	preg_match_all( "/\\\$s\[ '([a-z_]+)' \. \\\$unit \]/", $src, $dyn );
	$keys = $m[1];
	foreach ( $dyn[1] as $prefix ) {
		foreach ( [ 'days', 'hours', 'minutes', 'seconds' ] as $u ) { $keys[] = $prefix . $u; }
	}
	foreach ( array_unique( $keys ) as $key ) {
		T::true( isset( $names[ $key ] ), "Config reads unknown setting {$key}" );
	}
} );

test( 'timer widget: editor shows a sample when there is no deal', function () {
	$w = new Offer_Timer();
	$w->settings = timer_defaults();
	ob_start();
	$w->render_public();
	T::eq( '', ob_get_clean(), 'frontend: no deal, hidden' );

	\Elementor\Plugin::$instance->editor->edit = true;
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	\Elementor\Plugin::$instance->editor->edit = false;
	T::contains( 'tk-editor-notice', $html );
	T::contains( 'tk-offer__num', $html );
} );

test( 'timer widget: current-product scope reads the listing item', function () {
	$GLOBALS['jet_current'] = on_sale( 50, time() + 3 * 86400 + 30 );
	$w = new Offer_Timer();
	$w->settings = timer_defaults( [ 'sale_scope' => 'current' ] );
	ob_start();
	$w->render_public();
	$html = ob_get_clean();
	T::contains( '<span class="tk-offer__num">۰۳</span>', $html );
} );
