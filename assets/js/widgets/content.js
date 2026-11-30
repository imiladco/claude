/**
 * توضیحات و محتوا — «مشاهده بیشتر»: فقط وقتی متن از ارتفاع بسته بلندتر
 * است دکمه نمایش داده می‌شود. بدون جاوااسکریپت متن کامل دیده می‌شود.
 */
( function () {
	'use strict';

	function setup( el ) {
		if ( el.tektoContent ) {
			return;
		}
		el.tektoContent = true;

		var body = el.querySelector( '.tk-ct__body' );
		var btn = el.querySelector( '.tk-ct__toggle' );
		var label = btn && btn.querySelector( '.tk-ct__toggle-text' );
		var cfg = {};
		try {
			cfg = JSON.parse( el.getAttribute( 'data-tk-ct' ) || '{}' );
		} catch ( e ) {}

		if ( ! body || ! btn ) {
			return;
		}

		var measure = function () {
			if ( el.classList.contains( 'is-open' ) ) {
				return;
			}
			el.classList.add( 'is-clamped' );
			var limit = parseFloat( window.getComputedStyle( body ).maxHeight ) || 0;
			var needs = body.scrollHeight > limit + 24;
			el.classList.toggle( 'is-clamped', needs );
			btn.hidden = ! needs;
		};

		btn.addEventListener( 'click', function () {
			var open = ! el.classList.contains( 'is-open' );
			el.classList.toggle( 'is-open', open );
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( label ) {
				label.textContent = open ? cfg.less : cfg.more;
			}
			if ( open && ! cfg.showLess ) {
				btn.hidden = true;
			}
			if ( ! open ) {
				var top = el.getBoundingClientRect().top;
				if ( top < 0 ) {
					window.scrollBy( { top: top - 80, behavior: 'smooth' } );
				}
			}
		} );

		measure();
		window.addEventListener( 'load', measure );
		if ( window.ResizeObserver ) {
			new ResizeObserver( measure ).observe( body );
		}
	}

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ct[data-tk-ct]' ), setup );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-content.default', function ( $scope ) {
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
}() );
