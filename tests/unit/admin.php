<?php
use Darvazeh\Admin\Api;
use Darvazeh\Sms\Registry;

test( 'admin: state never prints secrets; saving a blank secret keeps the stored one', function () {
	$GLOBALS['opts']['darvazeh_sms']     = [ 'gateway' => 'kavenegar', 'backup' => '', 'failover' => '1', 'gateways' => [ 'kavenegar' => [ 'events' => [] ] ] ];
	$GLOBALS['opts']['darvazeh_secrets'] = [ 'kavenegar' => [ 'api_key' => 'SECRET-KEY' ] ];
	$out = Api::state();
	T::eq( '', $out['state']['sms']['gateways']['kavenegar']['api_key'] );
	T::true( $out['secrets']['kavenegar']['api_key'] );
	T::false( strpos( json_encode( $out ), 'SECRET-KEY' ) !== false, 'secret leaked' );

	$req = new WP_REST_Request( [ 'sms' => $out['state']['sms'], 'auth' => $out['state']['auth'] ] );
	Api::save( $req );
	T::eq( 'SECRET-KEY', $GLOBALS['opts']['darvazeh_secrets']['kavenegar']['api_key'] );
	T::false( isset( $GLOBALS['opts']['darvazeh_sms']['gateways']['kavenegar']['api_key'] ) );
} );

test( 'admin: every gateway exposes a placeholder syntax and a valid param style', function () {
	foreach ( Registry::all() as $id => $g ) {
		T::true( in_array( $g->param_style(), [ 'named', 'ordered', 'slots' ], true ), $id );
		$ph = $g->placeholder( 'code', 0 );
		T::true( '' === $ph || false !== stripos( $ph, 'code' ) || false !== strpos( $ph, '0' ), $id . ' placeholder' );
	}
} );
