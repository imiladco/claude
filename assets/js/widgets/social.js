/**
 * شبکه‌های اجتماعی — دکمه‌های «کپی لینک»، «اشتراک‌گذاری» (منوی اشتراک
 * سیستم‌عامل) و «ذخیره» (علاقه‌مندی‌ها با window.tektoWishlist). دکمهٔ
 * اشتراک فقط در مرورگرهایی که navigator.share دارند نمایش داده می‌شود.
 * لینک‌های شبکه‌ها بدون جاوااسکریپت هم کار می‌کنند.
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

	/** پیام کوتاه روی خود دکمه + اعلان صفحه‌خوان */
	function flash( btn, status, text ) {
		btn.setAttribute( 'data-copied', text );
		btn.classList.add( 'is-copied' );
		if ( status ) {
			status.textContent = text;
		}
		clearTimeout( btn.tektoTimer );
		btn.tektoTimer = setTimeout( function () {
			btn.classList.remove( 'is-copied' );
			if ( status ) {
				status.textContent = '';
			}
		}, 2000 );
	}

	/* ---------- ذخیره ---------- */

	function paintSave( btn, on ) {
		btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		btn.classList.toggle( 'is-saved', on );
		var tip = btn.getAttribute( on ? 'data-tip-on' : 'data-tip-off' );
		if ( tip ) {
			btn.setAttribute( 'data-tooltip', tip );
		}
	}

	function paintAll() {
		var store = window.tektoWishlist;
		if ( ! store ) {
			return;
		}
		Array.prototype.forEach.call( document.querySelectorAll( '.tk-social__save[data-id]' ), function ( btn ) {
			var id = Number( btn.getAttribute( 'data-id' ) );
			if ( id ) {
				paintSave( btn, store.has( id ) );
			}
		} );
	}

	var watching = false;

	function watch() {
		if ( watching || ! window.tektoWishlist ) {
			return;
		}
		watching = true;
		// هر تغییر (همین دکمه، دکمهٔ دیگر، صفحهٔ سبد، تب دیگر) همهٔ دکمه‌ها را هم‌گام می‌کند
		window.tektoWishlist.on( paintAll );
	}

	function setupSave( btn, el, status ) {
		var id = Number( btn.getAttribute( 'data-id' ) );
		var store = window.tektoWishlist;
		if ( store && id ) {
			paintSave( btn, store.has( id ) ); // صفحهٔ کش‌شده: وضعیت واقعی از کوکی/حساب
		}
		btn.addEventListener( 'click', function () {
			store = window.tektoWishlist;
			if ( ! id ) {
				// پیش‌نمایش ویرایشگر بدون محصول
				paintSave( btn, btn.getAttribute( 'aria-pressed' ) !== 'true' );
				return;
			}
			if ( ! store ) {
				return;
			}
			var on = ! store.has( id );
			btn.classList.remove( 'is-pop' );
			if ( on ) {
				void btn.offsetWidth; // انیمیشن از نو
				btn.classList.add( 'is-pop' );
			}
			flash( btn, status, el.getAttribute( on ? 'data-saved' : 'data-unsaved' ) || '' );
			store.set( id, on ).catch( function ( err ) {
				// فروشگاه وضعیت را برگردانده؛ پیام خطا
				flash( btn, status, ( err && err.status && err.message ) || el.getAttribute( 'data-error' ) || '' );
			} );
		} );
	}

	function setup( root ) {
		var el = root.closest ? root.closest( '.tk-social' ) : null;
		var copied = el ? el.getAttribute( 'data-copied' ) : '';
		var status = el ? el.querySelector( '.tk-social__status' ) : null;
		watch();

		Array.prototype.forEach.call( root.querySelectorAll( '[data-tk-action]' ), function ( btn ) {
			if ( btn.tektoSocial ) {
				return;
			}
			btn.tektoSocial = true;
			var action = btn.getAttribute( 'data-tk-action' );

			if ( action === 'save' ) {
				setupSave( btn, el, status );
				return;
			}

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
					flash( btn, status, copied );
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
