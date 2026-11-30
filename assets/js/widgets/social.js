/**
 * شبکه‌های اجتماعی — دکمه‌های «کپی لینک» و «اشتراک‌گذاری» (منوی اشتراک
 * سیستم‌عامل). دکمهٔ اشتراک فقط در مرورگرهایی که navigator.share دارند
 * نمایش داده می‌شود. لینک‌های شبکه‌ها بدون جاوااسکریپت هم کار می‌کنند.
 */
( function () {
	'use strict';

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			try {
				if ( document.execCommand( 'copy' ) ) {
					resolve();
				} else {
					reject();
				}
			} catch ( e ) {
				reject( e );
			}
			document.body.removeChild( area );
		} );
	}

	function setup( root ) {
		var el = root.closest ? root.closest( '.tk-social' ) : null;
		var copied = el ? el.getAttribute( 'data-copied' ) : '';
		var status = el ? el.querySelector( '.tk-social__status' ) : null;

		Array.prototype.forEach.call( root.querySelectorAll( '[data-tk-action]' ), function ( btn ) {
			if ( btn.tektoSocial ) {
				return;
			}
			btn.tektoSocial = true;
			var action = btn.getAttribute( 'data-tk-action' );

			if ( action === 'native' ) {
				if ( ! navigator.share ) {
					return;
				}
				btn.hidden = false;
				btn.addEventListener( 'click', function () {
					navigator.share( { url: btn.getAttribute( 'data-url' ), title: btn.getAttribute( 'data-title' ) } ).catch( function () {} );
				} );
				return;
			}

			btn.addEventListener( 'click', function () {
				copyText( btn.getAttribute( 'data-url' ) ).then( function () {
					btn.setAttribute( 'data-copied', copied );
					btn.classList.add( 'is-copied' );
					if ( status ) {
						status.textContent = copied;
					}
					clearTimeout( btn.tektoTimer );
					btn.tektoTimer = setTimeout( function () {
						btn.classList.remove( 'is-copied' );
						if ( status ) {
							status.textContent = '';
						}
					}, 2000 );
				} ).catch( function () {} );
			} );
		} );
	}

	function init( scope ) {
		var base = scope && scope.querySelectorAll ? scope : document;
		Array.prototype.forEach.call( base.querySelectorAll( '.tk-social[data-tk-social]' ), function ( el ) {
			setup( el );
		} );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-social.default', function ( $scope ) {
				init( $scope[ 0 ] );
			} );
		}
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	window.tektoSocial = { init: init };
}() );
