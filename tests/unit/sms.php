<?php
use Darvazeh\Auth\Phone;
use Darvazeh\Sms\Events;
use Darvazeh\Sms\Log;
use Darvazeh\Sms\Registry;
use Darvazeh\Sms\Sender;
use Darvazeh\Sms\Settings;

/** تنظیم سریع یک سامانه با الگوی همهٔ رویدادها */
function sms_setup( string $id, array $fields, array $events = [], array $top = [] ): void {
	$row = $fields + [ 'events' => [] ];
	foreach ( $events as $event => $data ) {
		$row['events'][ $event ] = $data;
	}
	$GLOBALS['opts']['darvazeh_sms'] = array_merge( [ 'gateway' => $id, 'backup' => '', 'failover' => '1', 'gateways' => [ $id => $row ] ], $top );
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

test( 'registry: 13 gateways with the familiar ids; filter can add one', function () {
	T::eq( [ 'melipayamak', 'farapayamak', 'sms_ir', 'ippanel', 'farazsms', 'max_sms', 'kavenegar', 'parsgreen', 'modirpayamak', 'raygansms', 'rangine', 'panelsmspro', 'panelchi' ], array_keys( Registry::all() ) );
	Registry::reset();
	add_filter( 'darvazeh_sms_gateways', function ( $list ) { $list[] = new \Darvazeh\Sms\Gateways\Ippanel( 'mypanel', 'My' ); return $list; } );
	T::true( null !== Registry::get( 'mypanel' ) );
} );

test( 'ippanel family: pattern request, numeric = success, error text from JSON', function () {
	sms_setup( 'farazsms', [ 'username' => 'u', 'password' => 'p&w', 'from' => '3000505' ], [ 'login_otp' => [ 'pattern' => 'abc123', 'params' => 'code' ] ] );
	http_reply( '8834521' );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '4821' ] );
	T::true( $r->ok, $r->message );
	T::eq( 'farazsms', $r->gateway );
	$url = $GLOBALS['http'][0]['url'];
	parse_str( parse_url( $url, PHP_URL_QUERY ), $q );
	T::eq( 'p&w', $q['password'] );
	T::eq( '["09121234567"]', $q['to'] );
	T::eq( '{"code":"4821"}', $q['input_data'] );
	T::eq( 'abc123', $q['pattern_code'] );
	T::eq( 'POST', $GLOBALS['http'][0]['args']['method'] );

	http_reply( '["4","pattern not approved"]' );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '4821' ] );
	T::false( $r->ok );
	T::eq( 'pattern not approved', $r->message );
} );

test( 'payamak panel (meli/fara): REST BaseServiceNumber, ordered values, error table', function () {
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
} );

test( 'sms.ir: verify JSON with api key header and name/value parameters', function () {
	sms_setup( 'sms_ir', [ 'api_key' => 'KEY' ], [ 'register_otp' => [ 'pattern' => '100200', 'params' => 'CODE=code' ] ] );
	http_reply( [ 'status' => 1, 'message' => 'موفق' ] );
	$r = Sender::send( 'register_otp', '09121234567', [ 'code' => '5555' ] );
	T::true( $r->ok, $r->message );
	$req  = $GLOBALS['http'][0];
	$body = json_decode( $req['args']['body'], true );
	T::eq( 'KEY', $req['args']['headers']['x-api-key'] );
	T::eq( 100200, $body['templateId'] );
	T::eq( [ [ 'name' => 'CODE', 'value' => '5555' ] ], $body['parameters'] );

	http_reply( [ 'status' => 0, 'message' => 'قالب یافت نشد' ], 400 );
	T::eq( 'قالب یافت نشد', Sender::send( 'register_otp', '09121234567', [ 'code' => '1' ] )->message );
} );

test( 'sms.ir: empty params on an OTP event fall back to the gateway hint', function () {
	sms_setup( 'sms_ir', [ 'api_key' => 'KEY' ], [ 'login_otp' => [ 'pattern' => '1', 'params' => '' ] ] );
	http_reply( [ 'status' => 1 ] );
	Sender::send( 'login_otp', '09121234567', [ 'code' => '42' ] );
	T::eq( [ [ 'name' => 'CODE', 'value' => '42' ] ], json_decode( $GLOBALS['http'][0]['args']['body'], true )['parameters'] );
} );

test( 'kavenegar: lookup with tokens, unnamed values fill token slots, no spaces in token', function () {
	sms_setup( 'kavenegar', [ 'api_key' => 'K/1' ], [ 'welcome_login' => [ 'pattern' => 'welcome', 'params' => "first_name\ntoken10=site_name" ] ] );
	http_reply( [ 'return' => [ 'status' => 200, 'message' => 'تایید شد' ] ] );
	$r = Sender::send( 'welcome_login', '09121234567', [ 'first_name' => 'علی رضا', 'site_name' => 'شاپ تست' ] );
	T::true( $r->ok, $r->message );
	$req = $GLOBALS['http'][0];
	T::eq( 'https://api.kavenegar.com/v1/K%2F1/verify/lookup.json', $req['url'] );
	T::eq( "علی\u{200C}رضا", $req['args']['body']['token'] );
	T::eq( 'شاپ تست', $req['args']['body']['token10'], 'token10 keeps spaces' );
	T::eq( 'welcome', $req['args']['body']['template'] );

	http_reply( [ 'return' => [ 'status' => 418, 'message' => 'اعتبار کافی نیست' ] ], 418 );
	T::eq( 'اعتبار کافی نیست', Sender::send( 'welcome_login', '09121234567', [] )->message );
} );

test( 'parsgreen: OTP via SendOtp template (text not needed), others via SendSms text', function () {
	sms_setup( 'parsgreen', [ 'api_key' => 'PG', 'otp_service' => '1', 'otp_template' => '5' ], [ 'welcome_register' => [ 'text' => 'سلام [first_name]' ] ] );
	T::true( Settings::event_ready( 'parsgreen', 'login_otp' ), 'otp event ready without text' );
	T::false( Settings::event_ready( 'parsgreen', 'welcome_login' ) );

	http_reply( [ 'R_Success' => true ] );
	T::true( Sender::send( 'login_otp', '09121234567', [ 'code' => '1234' ] )->ok );
	$req = $GLOBALS['http'][0];
	T::eq( 'http://sms.parsgreen.ir/Apiv2/Message/SendOtp', $req['url'] );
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
	http_reply( [ 'success' => false, 'message' => 'خط نامعتبر' ] );
	T::eq( 'خط نامعتبر', Sender::send( 'login_otp', '09121234567', [ 'code' => '9' ] )->message );
} );

test( 'sender: no gateway / missing credentials / missing pattern are clear errors, no HTTP', function () {
	T::eq( 'no_gateway', Sender::send( 'login_otp', '09121234567', [] )->code );
	sms_setup( 'kavenegar', [ 'api_key' => '' ], [ 'login_otp' => [ 'pattern' => 'x' ] ] );
	T::eq( 'not_configured', Sender::send( 'login_otp', '09121234567', [] )->code );
	sms_setup( 'kavenegar', [ 'api_key' => 'k' ] );
	$r = Sender::send( 'login_otp', '09121234567', [] );
	T::eq( 'not_configured', $r->code );
	T::contains( 'کد تأیید ورود', $r->message );
	T::eq( [], $GLOBALS['http'] );
} );

test( 'sender: primary fails → backup the same moment (failover); resend prefers backup', function () {
	$GLOBALS['opts']['darvazeh_sms'] = [
		'gateway'  => 'kavenegar',
		'backup'   => 'sms_ir',
		'failover' => '1',
		'gateways' => [
			'kavenegar' => [ 'api_key' => 'k', 'events' => [ 'login_otp' => [ 'pattern' => 'kp' ] ] ],
			'sms_ir'    => [ 'api_key' => 's', 'events' => [ 'login_otp' => [ 'pattern' => '7' ] ] ],
		],
	];
	http_reply( [ 'return' => [ 'status' => 500, 'message' => 'down' ] ], 500 );
	http_reply( [ 'status' => 1 ] );
	$r = Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] );
	T::true( $r->ok );
	T::eq( 'sms_ir', $r->gateway );
	T::eq( 2, count( Log::all() ), 'both attempts logged' );
	T::eq( 0, Log::all()[1]['ok'] );
	T::eq( 1, Log::all()[0]['b'], 'marked as backup' );

	$GLOBALS['http'] = [];
	http_reply( [ 'status' => 1 ] );
	Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ], true );
	T::contains( 'api.sms.ir', $GLOBALS['http'][0]['url'], 'resend goes to backup first' );

	$GLOBALS['opts']['darvazeh_sms']['failover'] = '';
	$GLOBALS['http'] = [];
	http_reply( [ 'return' => [ 'status' => 500 ] ], 500 );
	T::false( Sender::send( 'login_otp', '09121234567', [ 'code' => '1' ] )->ok );
	T::eq( 1, count( $GLOBALS['http'] ), 'no failover when off' );
} );

test( 'log: capped, masked phone, never stores the code', function () {
	capture_sms();
	for ( $i = 0; $i < Log::LIMIT + 5; $i++ ) {
		Sender::send( 'login_otp', '09121234567', [ 'code' => '98765' ] );
	}
	T::eq( Log::LIMIT, count( Log::all() ) );
	T::eq( '0912***4567', Log::all()[0]['p'] );
	T::eq( false, strpos( serialize( Log::all() ), '98765' ) );
} );

test( 'settings: blank secret keeps the saved one, backup ≠ primary, unknown ids dropped', function () {
	$GLOBALS['opts']['darvazeh_sms'] = [ 'gateway' => 'kavenegar', 'gateways' => [ 'kavenegar' => [ 'api_key' => 'OLD' ] ] ];
	$out = Settings::sanitize( [
		'gateway'  => 'kavenegar',
		'backup'   => 'kavenegar',
		'gateways' => [
			'kavenegar' => [ 'api_key' => '', 'events' => [ 'login_otp' => [ 'pattern' => ' t1 ', 'params' => "token=code\n<b>x</b>" ] ] ],
			'hacker'    => [ 'x' => 1 ],
		],
	] );
	T::eq( 'OLD', $out['gateways']['kavenegar']['api_key'] );
	T::eq( '', $out['backup'] );
	T::eq( 't1', $out['gateways']['kavenegar']['events']['login_otp']['pattern'] );
	T::false( isset( $out['gateways']['hacker'] ) );
	T::eq( '', $out['failover'] );

	$out = Settings::sanitize( [ 'gateway' => 'nope', 'gateways' => [ 'kavenegar' => [ 'api_key' => 'NEW' ] ] ] );
	T::eq( '', $out['gateway'] );
	T::eq( 'NEW', $out['gateways']['kavenegar']['api_key'] );
} );

test( 'sender: a gateway that throws is reported, not fatal', function () {
	add_filter( 'darvazeh_sms_gateways', function ( $list ) {
		$list[] = new class( 'boom', 'Boom' ) extends \Darvazeh\Sms\Gateway {
			public function fields(): array { return []; }
			public function send( \Darvazeh\Sms\Message $m, array $c ): \Darvazeh\Sms\Result { throw new RuntimeException( 'kaput' ); }
		};
		return $list;
	} );
	sms_setup( 'boom', [], [ 'login_otp' => [ 'pattern' => '1' ] ] );
	$r = Sender::send( 'login_otp', '09121234567', [] );
	T::eq( 'exception', $r->code );
	T::eq( 'kaput', $r->message );
} );
