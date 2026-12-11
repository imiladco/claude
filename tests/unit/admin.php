<?php
use Darvazeh\Admin\Api;
use Darvazeh\Admin\Ehraz;
use Darvazeh\Sms\Registry;

test( 'admin: state never prints secrets, blank secret on save keeps the old one', function () {
	$GLOBALS['opts']['darvazeh_sms'] = [ 'gateway' => 'kavenegar', 'backup' => '', 'failover' => '1', 'gateways' => [ 'kavenegar' => [ 'api_key' => 'SECRET-KEY', 'events' => [] ] ] ];
	$out = Api::state();
	T::eq( '', $out['state']['sms']['gateways']['kavenegar']['api_key'] );
	T::true( $out['secrets']['kavenegar']['api_key'] );
	T::false( strpos( json_encode( $out ), 'SECRET-KEY' ) !== false, 'secret leaked' );

	$req = new WP_REST_Request( [ 'sms' => $out['state']['sms'], 'auth' => $out['state']['auth'] ] );
	Api::save( $req );
	T::eq( 'SECRET-KEY', $GLOBALS['opts']['darvazeh_sms']['gateways']['kavenegar']['api_key'] );
} );

test( 'admin: Ehraz import maps gateways, patterns and login options', function () {
	T::false( Ehraz::available() );
	T::eq( null, Ehraz::import( [], [] ) );
	$GLOBALS['opts']['eh_sms']             = [ 'provider' => 'kavenegar', 'enable_auxiliary_provider' => '1', 'auxiliary_provider' => 'sms_ir' ];
	$GLOBALS['opts']['eh_sms_kavenegar']   = [ 'api_key' => 'K1', 'login_otp_sms_id' => 'tk-login', 'login_otp_sms' => 'token=code' ];
	$GLOBALS['opts']['eh_general_options'] = [ 'code_char_num' => '6', 'expire_date' => '180' ];
	$GLOBALS['opts']['eh_login_options']   = [ 'phone_login_method' => 'pass', 'phone_login_priority' => 'pass' ];
	$GLOBALS['opts']['eh_sms_register_fields_options'] = [ 'fields' => [ [ 'name' => 'first_name', 'display' => '1', 'required' => '1' ], [ 'name' => 'user_email', 'display' => '' ] ] ];
	T::true( Ehraz::available() );
	$out = Ehraz::import( [ 'gateway' => '', 'backup' => '', 'gateways' => [] ], [] );
	T::eq( 'kavenegar', $out['sms']['gateway'] );
	T::eq( 'sms_ir', $out['sms']['backup'] );
	T::eq( 'K1', $out['sms']['gateways']['kavenegar']['api_key'] );
	T::eq( 'tk-login', $out['sms']['gateways']['kavenegar']['events']['login_otp']['pattern'] );
	T::eq( 'token=code', $out['sms']['gateways']['kavenegar']['events']['login_otp']['params'] );
	T::eq( 6, $out['auth']['code_length'] );
	T::eq( 180, $out['auth']['code_ttl'] );
	T::eq( 120, $out['auth']['resend_after'] );
	T::eq( 'password', $out['auth']['login_method'] );
	T::eq( 'required', $out['auth']['reg_first_name'] );
	T::eq( 'off', $out['auth']['reg_email'] );
	T::eq( [ 'کاوه نگار' ], $out['summary'] );
} );

test( 'admin: every gateway exposes a placeholder syntax and a valid param style', function () {
	foreach ( Registry::all() as $id => $g ) {
		T::true( in_array( $g->param_style(), [ 'named', 'ordered', 'slots' ], true ), $id );
		$ph = $g->placeholder( 'code', 0 );
		T::true( '' === $ph || false !== stripos( $ph, 'code' ) || false !== strpos( $ph, '0' ), $id . ' placeholder' );
	}
} );
