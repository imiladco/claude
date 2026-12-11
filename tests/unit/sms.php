<?php
use Darvazeh\Auth\Phone;
use Darvazeh\Sms\Events;
use Darvazeh\Sms\Registry;
use Darvazeh\Sms\Result;
use Darvazeh\Sms\Sender;
use Darvazeh\Sms\Settings;

/** تنظیم سریع یک سامانه؛ رازها در گزینهٔ جدا، مثل افزونهٔ واقعی */
function sms_setup( string $id, array $fields, array $events = [], array $top = [] ): void {
	$secret = array_intersect_key( $fields, [ 'api_key' => 1, 'password' => 1 ] );
	$row    = array_diff_key( $fields, $secret ) + [ 'events' => [] ];
	foreach ( $events as $event => $data ) {
		$row['events'][ $event ] = $data;
	}
	$GLOBALS['opts']['darvazeh_sms']     = array_merge( [ 'gateway' => $id, 'backup' => '', 'failover' => '1', 'gateways' => [ $id => $row ] ], $top );
	$GLOBALS['opts']['darvazeh_secrets'] = [ $id => $secret ];
}

test( 'phone: every common Iranian form → E.164, junk rejected', function () {
	foreach ( [ '09121234567', '9121234567', '989121234567', '+989121234567', '00989121234567', '۰۹۱۲۱۲۳۴۵۶۷', '٠٩١٢١٢٣٤٥٦٧', '0912 123 4567', '(0912) 123-4567', '+98 912 123 4567' ] as $in ) {
		T::eq( '+989121234567', Phone::normalize( $in ), $in );
	}
	foreach ( [ '', '0212345678', '091212345', '0912123456789', '08121234567', 'abc', '+19121234567' ] as $in ) {
		T::eq( '', Phone::normalize( $in ), $in );
	}
	T::eq( '09121234567', Phone::local( '+989121234567' ) );
	T::eq( '0912***4567', Phone::mask( '+989121234567' ) );
	T::true( in_array( '9121234567', Phone::variants( '+989121234567' ), true ) );
	T::true( in_array( '0912 123 4567', Phone::variants( '+989121234567' ), true ) );
} );

test( 'events: param lines (same-name, mapped, literal), text render', function () {
	$vars = [ 'code' => '12345', 'site_name' => 'شاپ' ];
	T::eq( [ 'code' => '12345' ], Events::params( 'code', $vars ) );
	T::eq( [ 'otp' => '12345', 'brand' => 'شاپ', 'x' => 'fixed' ], Events::params( "otp = code\n\nbrand=[site_name]\nx=fixed", $vars ) );
	T::eq( [ 'token' => '12345', 'token2' => 'شاپ' ], Events::params( 'token=code, token2=site_name', $vars ) );
	T::eq( 'کد 12345 از شاپ [unknown]', Events::render( 'کد [code] از {site_name} [unknown]', $vars ) );
	$v = Events::vars( '09121234567', new WP_User( 3, [ 'first_name' => 'سارا', 'user_login' => 'sara' ] ), [ 'code' => 99 ] );
	T::eq( 'فروشگاه & تست', $v['site_name'], 'entities decoded' );
	T::eq( 'سارا', $v['first_name'] );
	T::eq( '99', $v['code'] );
	T::true( (bool) preg_match( '#^14\d\d/\d\d/\d\d$#', $v['date'] ), 'jalali date ' . $v['date'] );
} );

test( 'registry: 13 gateways with the familiar ids; IPPanel itself is on Edge; filter can add one', function () {
	T::eq( [ 'melipayamak', 'farapayamak', 'sms_ir', 'ippanel', 'farazsms', 'max_sms', 'kavenegar', 'parsgreen', 'modirpayamak', 'raygansms', 'rangine', 'panelsmspro', 'panelchi' ], array_keys( Registry::all() ) );
	T::true( Registry::get( 'ippanel' ) instanceof \Darvazeh\Sms\Gateways\Ippanel_Edge );
	Registry::reset();
	add_filter( 'darvazeh_sms_gateways', function ( $list ) { $list[] = new \Darvazeh\Sms\Gateways\Ippanel( 'mypanel', 'My' ); return $list; } );
	T::true( null !== Registry::get( 'mypanel' ) );
} );

test( 'ippanel legacy (white-label): credentials in POST body, never in the URL; numeric = success', function () {
	sms_setup( 'modirpayamak', [ 'username' => 'u', 'password' => 'p&w', 'from' => '3000505' ], [ 'login_otp' => [ 'pattern' => 'abc123', 'params' => 'code' ] ] );
	http_reply( '8834521' );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '482100' ] );
	T::true( $r->ok, $r->message );
	T::eq( '8834521', $r->remote_id );
	$req = $GLOBALS['http'][0];
	T::eq( 'https://ippanel.com/patterns/pattern/', $req['url'], 'no query string' );
	T::eq( 'p&w', $req['args']['body']['password'] );
	T::eq( '["09121234567"]', $req['args']['body']['to'] );
	T::eq( '{"code":"482100"}', $req['args']['body']['input_data'] );

	http_reply( '["4","pattern not approved"]' );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '482100' ] );
	T::false( $r->ok );
	T::eq( 'pattern not approved', $r->message );
} );

test( 'ippanel edge: E.164 JSON, key in Authorization header, outbox id, 400-1 = account', function () {
	sms_setup( 'ippanel', [ 'api_key' => 'EDGE', 'from' => '3000505' ], [ 'login_otp' => [ 'pattern' => 'pt9', 'params' => 'code' ] ] );
	http_reply( [ 'data' => [ 'message_outbox_ids' => [ 1123594208 ] ], 'meta' => [ 'status' => true, 'message' => 'انجام شد', 'message_code' => '200-1' ] ] );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '123456' ] );
	T::true( $r->ok, $r->message );
	T::eq( '1123594208', $r->remote_id );
	$req = $GLOBALS['http'][0];
	T::eq( 'https://edge.ippanel.com/v1/api/send', $req['url'] );
	T::eq( 'EDGE', $req['args']['headers']['Authorization'], 'no Bearer prefix' );
	T::eq( [ 'sending_type' => 'pattern', 'from_number' => '+983000505', 'code' => 'pt9', 'recipients' => [ '+989121234567' ], 'params' => [ 'code' => '123456' ] ], json_decode( $req['args']['body'], true ) );

	http_reply( [ 'data' => null, 'meta' => [ 'status' => false, 'message' => 'توکن نامعتبر', 'message_code' => '400-1' ] ], 401 );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '123456' ] );
	T::eq( Result::ACCOUNT, $r->class );
	T::eq( 'توکن نامعتبر', $r->message );
	T::eq( '+989121234567', \Darvazeh\Sms\Gateways\Ippanel_Edge::e164( '00989121234567' ) );
	T::eq( '+9810004346', \Darvazeh\Sms\Gateways\Ippanel_Edge::e164( '10004346' ) );
} );

test( 'payamak panel (meli/fara): ordered values, error classes, short recId is success', function () {
	sms_setup( 'melipayamak', [ 'username' => 'u', 'password' => 'p' ], [ 'login_otp' => [ 'pattern' => '12345', 'params' => "code\nsite_name" ] ] );
	http_reply( [ 'Value' => '4509201837465091827', 'RetStatus' => 1, 'StrRetStatus' => 'Ok' ] );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '777', 'site_name' => 'شاپ' ] );
	T::true( $r->ok, $r->message );
	$req = $GLOBALS['http'][0];
	T::eq( 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber', $req['url'] );
	T::eq( '777;شاپ', $req['args']['body']['text'] );
	T::eq( '12345', $req['args']['body']['bodyId'] );

	http_reply( [ 'Value' => '-4', 'RetStatus' => 0, 'StrRetStatus' => 'x' ] );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '777' ] );
	T::false( $r->ok );
	T::contains( 'bodyId', $r->message );
	T::eq( Result::CONFIG, $r->class );

	// شناسهٔ ارسال کوتاه‌تر از ۱۵ رقم هم موفق است (باگ نسخهٔ قبل)
	http_reply( [ 'Value' => '83920193', 'RetStatus' => 1, 'StrRetStatus' => 'Ok' ] );
	T::true( Sender::send( 'login_otp', '09121234567', [ 'code' => '777' ] )->ok, 'short recId' );
	http_reply( [ 'Value' => '35', 'RetStatus' => 1, 'StrRetStatus' => 'Ok' ] );
	T::eq( Result::RECIPIENT, Sender::send( 'login_otp', '09121234567', [ 'code' => '777' ] )->class, 'blacklist is about the number' );
	http_reply( [ 'Value' => '2', 'RetStatus' => 0, 'StrRetStatus' => 'x' ] );
	T::eq( Result::ACCOUNT, Sender::send( 'login_otp', '09121234567', [ 'code' => '777' ] )->class, 'no credit' );
} );

test( 'sms.ir: verify JSON with api key header, message id, status → class', function () {
	sms_setup( 'sms_ir', [ 'api_key' => 'KEY' ], [ 'register_otp' => [ 'pattern' => '100200', 'params' => 'CODE=code' ] ] );
	http_reply( [ 'status' => 1, 'message' => 'موفق', 'data' => [ 'messageId' => 889911, 'cost' => 1.0 ] ] );
	$r = Sender::send( 'register_otp', '09121234567', [ 'code' => '5555' ] );
	T::true( $r->ok, $r->message );
	T::eq( '889911', $r->remote_id );
	$req  = $GLOBALS['http'][0];
	$body = json_decode( $req['args']['body'], true );
	T::eq( 'KEY', $req['args']['headers']['x-api-key'] );
	T::eq( 100200, $body['templateId'] );
	T::eq( [ [ 'name' => 'CODE', 'value' => '5555' ] ], $body['parameters'] );

	http_reply( [ 'status' => 113, 'message' => 'قالب یافت نشد' ], 400 );
	$r = Sender::send( 'register_otp', '09121234567', [ 'code' => '1' ] );
	T::eq( 'قالب یافت نشد', $r->message );
	T::eq( Result::CONFIG, $r->class );
	http_reply( [ 'status' => 104, 'message' => 'شماره اشتباه' ], 400 );
	T::eq( Result::RECIPIENT, Sender::send( 'register_otp', '09121234567', [ 'code' => '1' ] )->class );
	http_reply( [ 'status' => 20, 'message' => 'rate' ], 429 );
	T::eq( Result::TRANSIENT, Sender::send( 'register_otp', '09121234567', [ 'code' => '1' ] )->class );
	http_reply( [ 'status' => 102, 'message' => 'credit' ], 400 );
	T::eq( Result::ACCOUNT, Sender::send( 'register_otp', '09121234567', [ 'code' => '1' ] )->class );
} );

test( 'sms.ir: empty params on an OTP event fall back to the gateway hint', function () {
	sms_setup( 'sms_ir', [ 'api_key' => 'KEY' ], [ 'login_otp' => [ 'pattern' => '1', 'params' => '' ] ] );
	http_reply( [ 'status' => 1 ] );
	Sender::send( 'login_otp', '09121234567', [ 'code' => '42' ] );
	T::eq( [ [ 'name' => 'CODE', 'value' => '42' ] ], json_decode( $GLOBALS['http'][0]['args']['body'], true )['parameters'] );
} );

test( 'kavenegar: lookup with tokens, unnamed values fill token slots, no spaces in token, id and cost', function () {
	sms_setup( 'kavenegar', [ 'api_key' => 'K/1' ], [ 'welcome_login' => [ 'pattern' => 'welcome', 'params' => "first_name\ntoken10=site_name" ] ] );
	http_reply( [ 'return' => [ 'status' => 200, 'message' => 'تایید شد' ], 'entries' => [ [ 'messageid' => 8792343, 'cost' => 1200 ] ] ] );
	$r = Sender::send( 'welcome_login', '09121234567', [ 'first_name' => 'علی رضا', 'site_name' => 'شاپ تست' ] );
	T::true( $r->ok, $r->message );
	T::eq( '8792343', $r->remote_id );
	T::eq( 1200, $r->cost );
	$req = $GLOBALS['http'][0];
	T::eq( 'https://api.kavenegar.com/v1/K%2F1/verify/lookup.json', $req['url'] );
	T::eq( "علی\u{200C}رضا", $req['args']['body']['token'] );
	T::eq( 'شاپ تست', $req['args']['body']['token10'], 'token10 keeps spaces' );
	T::eq( 'welcome', $req['args']['body']['template'] );

	http_reply( [ 'return' => [ 'status' => 418, 'message' => 'اعتبار کافی نیست' ] ], 418 );
	$r = Sender::send( 'welcome_login', '09121234567', [] );
	T::eq( Result::ACCOUNT, $r->class );
	T::contains( 'اعتبار', $r->message );
	T::eq( '418', $r->code );
} );

test( 'kavenegar: every documented error lands in the right class; key never appears in messages', function () {
	$k     = new \Darvazeh\Sms\Gateways\Kavenegar( 'kavenegar', 'K' );
	$cases = [ 411 => 'recipient', 409 => 'transient', 451 => 'transient', 403 => 'account', 416 => 'account', 418 => 'account', 501 => 'account', 424 => 'config', 431 => 'config', 503 => 'transient', 499 => 'config' ];
	foreach ( $cases as $status => $class ) {
		T::eq( $class, $k->parse( [ 'code' => $status, 'body' => json_encode( [ 'return' => [ 'status' => $status, 'message' => 'x' ] ] ) ] )->class, (string) $status );
	}
	T::eq( 'ambiguous', $k->parse( [ 'code' => 200, 'body' => '<html>' ] )->class, 'garbled 200' );
	T::eq( 'transient', $k->parse( [ 'code' => 502, 'body' => '<html>bad gateway' ] )->class );

	sms_setup( 'kavenegar', [ 'api_key' => 'SECRETKEY123' ], [ 'login_otp' => [ 'pattern' => 'v' ] ] );
	$GLOBALS['http_replies'][] = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 8000 milliseconds with 0 bytes received for https://api.kavenegar.com/v1/SECRETKEY123/verify/lookup.json' );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '123456' ] );
	T::eq( 'ambiguous', $r->class, 'timeout after connect' );
	T::false( false !== strpos( $r->message, 'SECRETKEY123' ), 'key scrubbed: ' . $r->message );

	$GLOBALS['http_replies'][] = new WP_Error( 'http_request_failed', 'cURL error 28: Connection timed out after 5001 milliseconds' );
	T::eq( 'transient', Sender::send( 'login_otp', '09121234567', [ 'code' => '123456' ] )->class, 'connect timeout' );
	$GLOBALS['http_replies'][] = new WP_Error( 'http_request_failed', 'cURL error 6: Could not resolve host: api.kavenegar.com' );
	T::eq( 'transient', Sender::send( 'login_otp', '09121234567', [ 'code' => '123456' ] )->class, 'dns' );
	http_reply( '', 200 );
	T::eq( 'ambiguous', Sender::send( 'login_otp', '09121234567', [ 'code' => '123456' ] )->class, 'empty 200' );
} );

test( 'gateways: plain HTTP endpoints are refused before any request; every built-in is HTTPS', function () {
	$g = new class( 'insecure', 'X' ) extends \Darvazeh\Sms\Gateway {
		public function fields(): array { return []; }
		public function send( \Darvazeh\Sms\Message $m, array $c ): Result {
			$r = $this->http( 'POST', 'http://panel.example/api' );
			return $r instanceof Result ? $r : Result::ok();
		}
	};
	$r = $g->send( new \Darvazeh\Sms\Message( '09121234567', 'login_otp', [] ), [] );
	T::eq( 'insecure', $r->code );
	T::eq( [], $GLOBALS['http'] );
	foreach ( glob( DARVAZEH_PATH . 'includes/sms/gateways/*.php' ) as $file ) {
		T::false( (bool) preg_match( "#'http://#", (string) file_get_contents( $file ) ), basename( $file ) );
	}
} );

test( 'parsgreen: OTP via SendOtp template (text not needed), others via SendSms text', function () {
	sms_setup( 'parsgreen', [ 'api_key' => 'PG', 'otp_service' => '1', 'otp_template' => '5' ], [ 'welcome_register' => [ 'text' => 'سلام [first_name]' ] ] );
	T::true( Settings::event_ready( 'parsgreen', 'login_otp' ), 'otp event ready without text' );
	T::false( Settings::event_ready( 'parsgreen', 'welcome_login' ) );

	http_reply( [ 'R_Success' => true ] );
	T::true( Sender::send( 'login_otp', '09121234567', [ 'code' => '1234' ] )->ok );
	$req = $GLOBALS['http'][0];
	T::eq( 'https://sms.parsgreen.ir/Apiv2/Message/SendOtp', $req['url'] );
	T::eq( 'BASIC APIKEY:PG', $req['args']['headers']['Authorization'] );
	T::eq( [ 'Mobile' => '09121234567', 'SmsCode' => '1234', 'TemplateId' => 5, 'AddName' => false ], json_decode( $req['args']['body'], true ) );

	http_reply( [ 'R_Success' => false, 'R_Message' => 'کلید نامعتبر' ] );
	$r = Sender::send( 'welcome_register', '09121234567', [ 'first_name' => 'مینا' ] );
	T::eq( 'کلید نامعتبر', $r->message );
	T::eq( [ 'SmsBody' => 'سلام مینا', 'Mobiles' => [ '09121234567' ] ], json_decode( $GLOBALS['http'][1]['args']['body'], true ) );
} );

test( 'raygan: text form post, long numeric id = success', function () {
	sms_setup( 'raygansms', [ 'username' => 'u', 'password' => 'p' ], [ 'login_otp' => [ 'text' => 'کد: [code]' ] ] );
	http_reply( '209384756' );
	T::true( Sender::send( 'login_otp', '09121234567', [ 'code' => '11' ] )->ok );
	T::eq( 'کد: 11', $GLOBALS['http'][0]['args']['body']['Message'] );
	http_reply( '-3' );
	T::false( Sender::send( 'login_otp', '09121234567', [ 'code' => '11' ] )->ok );
} );

test( 'panelchi: bearer JSON pattern; explicit success:false is a failure', function () {
	sms_setup( 'panelchi', [ 'api_key' => 'T', 'from' => '5000' ], [ 'login_otp' => [ 'pattern' => 'p1', 'params' => 'code' ] ] );
	http_reply( [ 'success' => true ] );
	T::true( Sender::send( 'login_otp', '09121234567', [ 'code' => '9' ] )->ok );
	$body = json_decode( $GLOBALS['http'][0]['args']['body'], true );
	T::eq( [ 'pattern' => 'p1', 'variables' => [ 'code' => '9' ], 'recipient' => '09121234567', 'sourceNumber' => '5000' ], $body );
	T::eq( 'Bearer T', $GLOBALS['http'][0]['args']['headers']['Authorization'] );
	T::true( $GLOBALS['http'][0]['args']['timeout'] <= 8, 'its 30 s timeout is capped' );
	http_reply( [ 'success' => false, 'message' => 'خط نامعتبر' ] );
	T::eq( 'خط نامعتبر', Sender::send( 'login_otp', '09121234567', [ 'code' => '9' ] )->message );
} );

test( 'sender: no gateway / missing credentials / missing pattern are clear config errors, no HTTP', function () {
	$r = Sender::send( 'login_otp', '09121234567', [] );
	T::eq( 'no_gateway', $r->code );
	T::eq( Result::CONFIG, $r->class );
	sms_setup( 'kavenegar', [ 'api_key' => '' ], [ 'login_otp' => [ 'pattern' => 'x' ] ] );
	T::eq( 'not_configured', Sender::send( 'login_otp', '09121234567', [] )->code );
	sms_setup( 'kavenegar', [ 'api_key' => 'k' ] );
	$r = Sender::send( 'login_otp', '09121234567', [] );
	T::eq( 'not_configured', $r->code );
	T::contains( 'کد تأیید ورود', $r->message );
	T::eq( [], $GLOBALS['http'] );
} );

test( 'sender: failover only for errors the backup can fix; resend prefers backup', function () {
	$GLOBALS['opts']['darvazeh_sms']     = [
		'gateway'  => 'kavenegar',
		'backup'   => 'sms_ir',
		'failover' => '1',
		'gateways' => [
			'kavenegar' => [ 'events' => [ 'login_otp' => [ 'pattern' => 'kp' ] ] ],
			'sms_ir'    => [ 'events' => [ 'login_otp' => [ 'pattern' => '7' ] ] ],
		],
	];
	$GLOBALS['opts']['darvazeh_secrets'] = [ 'kavenegar' => [ 'api_key' => 'k' ], 'sms_ir' => [ 'api_key' => 's' ] ];
	$alerts                              = 0;
	add_action( 'darvazeh_sms_needs_admin', function () use ( &$alerts ) { $alerts++; } );

	// سامانهٔ اصلی از کار افتاده: پشتیبان همان لحظه
	http_reply( [ 'return' => [ 'status' => 500, 'message' => 'down' ] ], 500 );
	http_reply( [ 'status' => 1 ] );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] );
	T::true( $r->ok );
	T::eq( 'sms_ir', $r->gateway );

	// اعتبار تمام شده (حساب): پشتیبان
	$GLOBALS['http'] = [];
	http_reply( [ 'return' => [ 'status' => 418 ] ], 418 );
	http_reply( [ 'status' => 1 ] );
	T::true( Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] )->ok );
	T::eq( 2, count( $GLOBALS['http'] ) );

	// شمارهٔ نامعتبر: پشتیبان هم نمی‌تواند؛ اعتبارش هدر نمی‌رود
	$GLOBALS['http'] = [];
	http_reply( [ 'return' => [ 'status' => 411 ] ], 411 );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] );
	T::eq( Result::RECIPIENT, $r->class );
	T::eq( 1, count( $GLOBALS['http'] ), 'no failover on recipient' );

	// بعد از ارسال پاسخی نیامد: شاید رسیده؛ ارسال فوری دوم یعنی دو پیامک
	$GLOBALS['http']           = [];
	$GLOBALS['http_replies'][] = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 8000 milliseconds with 0 bytes received' );
	T::eq( Result::AMBIGUOUS, Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] )->class );
	T::eq( 1, count( $GLOBALS['http'] ), 'no failover on ambiguous' );

	// هر دو سامانه با خطای حساب: مدیر باید بداند
	$GLOBALS['http'] = [];
	http_reply( [ 'return' => [ 'status' => 403 ] ], 403 );
	http_reply( [ 'status' => 10, 'message' => 'bad key' ], 401 );
	T::false( Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] )->ok );
	T::eq( 1, $alerts, 'admin alert fired once' );

	$GLOBALS['http'] = [];
	http_reply( [ 'status' => 1 ] );
	Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ], true );
	T::contains( 'api.sms.ir', $GLOBALS['http'][0]['url'], 'resend goes to backup first' );

	$GLOBALS['opts']['darvazeh_sms']['failover'] = '';
	$GLOBALS['http']                             = [];
	http_reply( [ 'return' => [ 'status' => 500 ] ], 500 );
	T::false( Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] )->ok );
	T::eq( 1, count( $GLOBALS['http'] ), 'no failover when off' );
} );

test( 'sender: per-gateway timeout ≤ 8 s, no redirects, deadline cleared after the send', function () {
	sms_setup( 'kavenegar', [ 'api_key' => 'k' ], [ 'login_otp' => [ 'pattern' => 'v' ] ] );
	http_reply( [ 'return' => [ 'status' => 200 ] ] );
	Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] );
	T::true( $GLOBALS['http'][0]['args']['timeout'] <= 8, 'timeout ' . $GLOBALS['http'][0]['args']['timeout'] );
	T::eq( 0, $GLOBALS['http'][0]['args']['redirection'] );
	T::eq( null, \Darvazeh\Sms\Gateway::$deadline );
} );

test( 'settings: secrets live apart, blank keeps the saved one, wp-config constant wins', function () {
	$GLOBALS['opts']['darvazeh_sms']     = [ 'gateway' => 'kavenegar', 'gateways' => [ 'kavenegar' => [] ] ];
	$GLOBALS['opts']['darvazeh_secrets'] = [ 'sms_ir' => [ 'api_key' => 'OLD' ] ];
	$input                               = [
		'gateway'  => 'sms_ir',
		'backup'   => 'sms_ir',
		'gateways' => [
			'sms_ir' => [ 'api_key' => '', 'events' => [ 'login_otp' => [ 'pattern' => ' t1 ', 'params' => "CODE=code\n<b>x</b>" ] ] ],
			'hacker' => [ 'x' => 1 ],
		],
	];
	$out = Settings::sanitize( $input );
	T::false( isset( $out['gateways']['sms_ir']['api_key'] ), 'no secret in the public option' );
	T::eq( '', $out['backup'] );
	T::eq( 't1', $out['gateways']['sms_ir']['events']['login_otp']['pattern'] );
	T::false( isset( $out['gateways']['hacker'] ) );
	T::eq( '', $out['failover'] );
	T::eq( 'OLD', Settings::sanitize_secrets( $input )['sms_ir']['api_key'] );

	$input['gateways']['sms_ir']['api_key'] = " NEW\t";
	T::eq( 'NEW', Settings::sanitize_secrets( $input )['sms_ir']['api_key'] );

	T::eq( 'DARVAZEH_SECRET_SMS_IR_API_KEY', Settings::constant( 'sms_ir', 'api_key' ) );
	define( 'DARVAZEH_SECRET_PANELCHI_API_KEY', 'FROM-CONFIG' );
	$GLOBALS['opts']['darvazeh_secrets']['panelchi'] = [ 'api_key' => 'DB' ];
	T::eq( 'FROM-CONFIG', Settings::gateway( 'panelchi' )['api_key'] );
	T::true( Settings::managed( 'panelchi', 'api_key' ) );
	$kept = Settings::sanitize_secrets( [ 'gateways' => [ 'panelchi' => [ 'api_key' => 'TYPED' ] ] ] );
	T::eq( 'DB', $kept['panelchi']['api_key'], 'managed secrets are not overwritten from the form' );
} );

test( 'settings: 0.2 secrets move out of the public option and autoload is switched off', function () {
	global $wpdb;
	$wpdb = new class() {
		public $options = 'wp_options';
		public $updates = [];
		public function update( $t, $d, $w ) { $this->updates[] = $w['option_name']; return 1; }
	};
	$GLOBALS['opts']['darvazeh_sms'] = [ 'gateway' => 'kavenegar', 'gateways' => [ 'kavenegar' => [ 'api_key' => 'LEGACY', 'events' => [] ] ] ];
	Settings::migrate();
	T::false( isset( $GLOBALS['opts']['darvazeh_sms']['gateways']['kavenegar']['api_key'] ) );
	T::eq( 'LEGACY', $GLOBALS['opts']['darvazeh_secrets']['kavenegar']['api_key'] );
	T::eq( [ 'darvazeh_sms', 'darvazeh_secrets', 'darvazeh_auth' ], $wpdb->updates );
	$wpdb = null;
} );

test( 'sender: a gateway that throws is reported as transient, not fatal', function () {
	add_filter( 'darvazeh_sms_gateways', function ( $list ) {
		$list[] = new class( 'boom', 'Boom' ) extends \Darvazeh\Sms\Gateway {
			public function fields(): array { return []; }
			public function send( \Darvazeh\Sms\Message $m, array $c ): Result { throw new RuntimeException( 'kaput' ); }
		};
		return $list;
	} );
	sms_setup( 'boom', [], [ 'login_otp' => [ 'pattern' => '1' ] ] );
	$r = Sender::send( 'login_otp', '09121234567', [] );
	T::eq( 'exception', $r->code );
	T::eq( 'kaput', $r->message );
	T::eq( Result::TRANSIENT, $r->class );
} );
