/**
 * توضیحات و محتوا — «مشاهده بیشتر» (فقط وقتی متن از ارتفاع بسته بلندتر
 * است) و نقطه‌های کارت‌های ستونی جدول در موبایل. بدون جاوااسکریپت متن کامل
 * و کارت‌ها با اسکرول دیده می‌شوند.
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

	/**
	 * کارت‌های ستونی جدول در موبایل: نقطه‌ها (یکی برای هر کارت)،
	 * فقط وقتی کارت‌ها دیده می‌شوند و از عرض بیرون می‌زنند.
	 */
	function cards( wrap ) {
		if ( wrap.tektoCards ) {
			return;
		}
		wrap.tektoCards = true;
		var box = wrap.querySelector( '.tk-ct__cards' );
		var dots = wrap.querySelector( '.tk-ct__dots' );
		if ( ! box || ! dots ) {
			return;
		}
		var items = Array.prototype.slice.call( box.children );

		// یک نقطه برای هر کارت (طرح)؛ نقطهٔ فعال از جای اسکرول
		var positions = function () {
			return items.length;
		};

		var active = function () {
			var n = dots.children.length;
			var max = box.scrollWidth - box.clientWidth;
			var pos = max > 0 ? Math.abs( box.scrollLeft ) / max : 0;
			var i = Math.round( pos * ( n - 1 ) );
			Array.prototype.forEach.call( dots.children, function ( d, k ) {
				d.classList.toggle( 'is-active', k === i );
			} );
		};

		var build = function () {
			var visible = box.offsetParent !== null && box.scrollWidth > box.clientWidth + 2;
			dots.hidden = ! visible;
			if ( ! visible ) {
				return;
			}
			var n = positions();
			if ( dots.children.length !== n ) {
				dots.innerHTML = '';
				for ( var k = 0; k < n; k++ ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'tk-ct__dot';
					b.tabIndex = -1;
					b.addEventListener( 'click', ( function ( idx ) {
						return function () {
							var target = items[ Math.min( idx, items.length - 1 ) ];
							var rtl = window.getComputedStyle( box ).direction === 'rtl';
							var left = rtl ? -( box.getBoundingClientRect().right - target.getBoundingClientRect().right - box.scrollLeft ) : target.offsetLeft - box.offsetLeft;
							box.scrollTo( { left: rtl ? Math.max( -( box.scrollWidth - box.clientWidth ), left ) : left, behavior: 'smooth' } );
						};
					}( k ) ) );
					dots.appendChild( b );
				}
			}
			active();
		};

		box.addEventListener( 'scroll', active, { passive: true } );
		window.addEventListener( 'resize', build );
		build();
	}

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ct[data-tk-ct]' ), setup );
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ct__tbl.has-cards' ), cards );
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
