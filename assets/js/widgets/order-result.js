/**
 * نتیجهٔ سفارش: باز و بسته کردن بخش‌ها و چاپ فاکتور.
 * حالت اولیهٔ بخش‌ها با CSS است (is-open-d / is-open-m)؛ بعد از اولین
 * کلیک کلاس is-touched و is-open تعیین‌کننده‌اند.
 */
( function () {
	'use strict';

	var MOBILE = '(max-width: 767px)';

	function isOpen( fold ) {
		if ( fold.classList.contains( 'is-touched' ) ) {
			return fold.classList.contains( 'is-open' );
		}
		var mobile = window.matchMedia && window.matchMedia( MOBILE ).matches;
		return fold.classList.contains( mobile ? 'is-open-m' : 'is-open-d' );
	}

	function syncAria( root ) {
		root.querySelectorAll( '.tk-or__fold.is-foldable' ).forEach( function ( fold ) {
			var head = fold.querySelector( '.tk-or__fold-head' );
			if ( head ) {
				head.setAttribute( 'aria-expanded', isOpen( fold ) ? 'true' : 'false' );
			}
		} );
	}

	function toggle( fold ) {
		var open = ! isOpen( fold );
		fold.classList.add( 'is-touched' );
		fold.classList.toggle( 'is-open', open );
		var head = fold.querySelector( '.tk-or__fold-head' );
		if ( head ) {
			head.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
	}

	function print( root ) {
		var body = document.body;
		root.classList.add( 'tk-or-print-target' );
		body.classList.add( 'tk-or-printing' );
		var done = function () {
			body.classList.remove( 'tk-or-printing' );
			root.classList.remove( 'tk-or-print-target' );
			window.removeEventListener( 'afterprint', done );
		};
		window.addEventListener( 'afterprint', done );
		window.print();
		// مرورگرهایی که afterprint ندارند
		setTimeout( done, 1000 );
	}

	function init( scope ) {
		( scope || document ).querySelectorAll( '[data-tk-or]' ).forEach( function ( root ) {
			if ( root.tkOr ) {
				return;
			}
			root.tkOr = true;
			syncAria( root );
			root.addEventListener( 'click', function ( e ) {
				var head = e.target.closest( 'button.tk-or__fold-head' );
				if ( head && root.contains( head ) ) {
					toggle( head.closest( '.tk-or__fold' ) );
					return;
				}
				var btn = e.target.closest( '[data-tk-or-print]' );
				if ( btn && root.contains( btn ) ) {
					e.preventDefault();
					print( root );
				}
			} );
		} );
	}

	window.tektoOrderResult = { init: init };

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}

	// ویرایشگر المنتور: هر بار رندر دوباره
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-order-result.default', function ( $el ) {
				init( $el[ 0 ] || $el );
			} );
		}
	} );
}() );
