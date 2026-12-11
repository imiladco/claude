<?php
/** هم‌زمانی واقعی: چند پردازهٔ PHP جدا، هم‌زمان روی همان ردیف‌های InnoDB. */
use Darvazeh\Auth\Flow;
use Darvazeh\Auth\Tickets;
use Darvazeh\Data\Phones;
use Darvazeh\Data\Tokens;

test( 'race: 12 parallel counter hits → exactly 12, no lost update', function () {
	$out = parallel( 12, 'hit' );
	sort( $out );
	T::eq( range( 1, 12 ), $out, 'each process saw a distinct count' );
	T::eq( 12, Tokens::count( 'race', 'x' ) );
} );

test( 'race: 12 parallel wrong guesses → exactly 5 counted, the rest refused', function () {
	Flow::start( '09121234567' );
	$code  = last_code();
	$wrong = '100000' === $code ? '100001' : '100000';
	$out   = parallel( 12, 'guess', [ 'phone' => '09121234567', 'code' => $wrong ] );
	$tally = array_count_values( array_map( 'strval', $out ) );
	T::eq( 12, ( $tally['code_invalid'] ?? 0 ) + ( $tally['code_locked'] ?? 0 ), json_encode( $tally ) );
	// شمارندهٔ اتمی: هر حدسی که شمرده شد یک شکست روزانه هم ثبت کرده است
	T::eq( 5, Tokens::count( 'phone_fail', '+989121234567' ), 'counted guesses' );
	T::error( Flow::verify( '09121234567', $code ), 'code_locked', 'the real code is dead too' );
} );

test( 'race: 8 parallel correct submissions → exactly one login', function () {
	Flow::start( '09121234567' );
	$out   = parallel( 8, 'guess', [ 'phone' => '09121234567', 'code' => last_code() ] );
	$tally = array_count_values( array_map( 'strval', $out ) );
	T::eq( 1, $tally['done'] ?? 0, json_encode( $tally ) );
	T::eq( 1, customers(), 'one account' );
} );

test( 'race: 10 parallel starts for one number → one SMS', function () {
	$out  = parallel( 10, 'start', [ 'phone' => '09121234567' ] );
	$sent = array_sum( array_column( $out, 'sms' ) );
	T::eq( 1, $sent, json_encode( $out ) );
	T::eq( 1, Tokens::count( 'phone_send', '+989121234567' ) );
} );

test( 'race: 8 parallel register submissions with one ticket → one user', function () {
	settings( [ 'reg_first_name' => 'required' ] );
	$ticket = Tickets::issue( Tickets::REGISTER, '+989121234567' );
	$out    = parallel( 8, 'register', [ 'ticket' => $ticket ] );
	$tally  = array_count_values( array_map( 'strval', $out ) );
	T::eq( 1, $tally['done'] ?? 0, json_encode( $tally ) );
	T::eq( 1, customers() );
	T::true( (bool) Phones::user( '+989121234567' ) );
} );
