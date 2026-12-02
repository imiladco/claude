/**
 * «سوالات متداول» (.tk-faq) — روی details/summary بومی (بی‌جاوااسکریپت هم کار
 * می‌کند و محتوا برای موتور جست‌وجو در صفحه است)؛ اینجا فقط باز و بسته
 * شدن نرم و حالت «فقط یک سوال باز» اضافه می‌شود.
 */
( function () {
	'use strict';

	function json( s, d ) {
		try {
			return JSON.parse( s ) || d;
		} catch ( e ) {
			return d;
		}
	}

	function speed( el ) {
		var v = window.getComputedStyle( el ).getPropertyValue( '--tk-faq-speed' ).trim();
		var n = parseFloat( v );
		return isNaN( n ) ? 320 : ( /ms$/.test( v ) || ! /s$/.test( v ) ? n : n * 1000 );
	}

	function Faq( root ) {
		var self = this;
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-faq' ), {} );
		this.items = Array.prototype.slice.call( root.querySelectorAll( ':scope > .tk-faq__item' ) );
		this.items.forEach( function ( d ) {
			d.removeAttribute( 'name' ); // گروه بومی بستن دیگران را بی‌انیمیشن می‌کند؛ از اینجا با انیمیشن
			var s = d.querySelector( ':scope > .tk-faq__q' );
			s.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				self.toggle( d );
			} );
		} );
	}

	Faq.prototype.toggle = function ( d, force ) {
		var open = typeof force === 'boolean' ? force : ! d.open;
		if ( open === d.open && ! d.tkClosing ) {
			return;
		}
		if ( open && this.cfg.single ) {
			var self = this;
			this.items.forEach( function ( o ) {
				if ( o !== d && o.open ) {
					self.toggle( o, false );
				}
			} );
		}
		this.animate( d, open );
	};

	Faq.prototype.animate = function ( d, open ) {
		var a = d.querySelector( ':scope > .tk-faq__a' );
		var ms = speed( this.root );
		clearTimeout( d.tkTimer );
		if ( ! a || ms < 5 ) {
			d.open = open;
			return;
		}
		if ( open ) {
			d.tkClosing = false;
			d.open = true;
			var h = a.scrollHeight;
			a.style.height = '0px';
			void a.offsetHeight; // eslint-disable-line no-void
			a.classList.add( 'is-animating' );
			a.style.height = h + 'px';
		} else {
			d.tkClosing = true;
			a.style.height = a.scrollHeight + 'px';
			void a.offsetHeight; // eslint-disable-line no-void
			a.classList.add( 'is-animating' );
			a.style.height = '0px';
			d.classList.add( 'is-closing' );
		}
		d.tkTimer = setTimeout( function () {
			a.classList.remove( 'is-animating' );
			a.style.height = '';
			if ( ! open ) {
				d.open = false;
				d.tkClosing = false;
				d.classList.remove( 'is-closing' );
			}
		}, ms + 30 );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-faq[data-tk-faq]' ) ? [ scope ] : scope.querySelectorAll( '.tk-faq[data-tk-faq]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoFaq ) {
				el.tektoFaq = new Faq( el );
			}
		} );
	}

	window.tektoFaq = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-faq.default', function ( $scope ) {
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
