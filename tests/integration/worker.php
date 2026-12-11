<?php
/** یک پردازهٔ هم‌زمان برای parallel(): وردپرس را بالا می‌آورد، تا لحظهٔ شروع صبر می‌کند و یک کار انجام می‌دهد. */
$task = $argv[1];
$args = json_decode( $argv[2], true );
$_SERVER['REMOTE_ADDR'] = $args['ip'] ?? '5.6.7.' . ( 10 + (int) $args['i'] );
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
$GLOBALS['dvz_sms']         = [];
$GLOBALS['dvz_sms_replies'] = [];

while ( microtime( true ) < $args['start'] ) {
	usleep( 500 );
}

switch ( $task ) {
	case 'hit':
		$out = \Darvazeh\Data\Tokens::hit( 'race', 'x', 60 );
		break;
	case 'guess':
		$r   = \Darvazeh\Auth\Flow::verify( $args['phone'], $args['code'] );
		$out = is_wp_error( $r ) ? $r->get_error_code() : ( $r['step'] ?? '?' );
		break;
	case 'start':
		$r   = \Darvazeh\Auth\Flow::start( $args['phone'] );
		$out = [ 'sms' => count( $GLOBALS['dvz_sms'] ), 'r' => is_wp_error( $r ) ? $r->get_error_code() : ( $r['sent'] ?? null ) ];
		break;
	case 'register':
		$r   = \Darvazeh\Auth\Flow::register( $args['ticket'], [ 'first_name' => 'هم‌زمان' ] );
		$out = is_wp_error( $r ) ? $r->get_error_code() : ( $r['step'] ?? '?' );
		break;
	default:
		$out = 'unknown task';
}
echo json_encode( $out );
