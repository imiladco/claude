/**
 * ویجت برندها — اسلایدر لوگو.
 *
 * سوایپرِ خودِ المنتور (elementorFrontend.utils.swiper) و در نبودش
 * window.Swiper؛ بدون هیچ‌کدام، چیدمان CSS می‌ماند. در حالت «برند وسط»
 * کلاس swiper-slide-active سوایپر همان برند پررنگ است.
 */
( function () {
	'use strict';

	function Brands( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-brands' ) || '{}' );
		this.viewport = el.querySelector( '.tk-brands__viewport' );
		this.start();
	}

	Brands.prototype.options = function () {
		var base = this.cfg.swiper || {};
		var opts = {};
		var key;
		for ( key in base ) {
			opts[ key ] = base[ key ];
		}

		var count = this.viewport.querySelectorAll( '.swiper-wrapper > .swiper-slide' ).length;
		var maxPerView = opts.slidesPerView || 1;
		for ( key in opts.breakpoints || {} ) {
			maxPerView = Math.max( maxPerView, opts.breakpoints[ key ].slidesPerView || 1 );
		}

		// حلقه با برندهای کم، لوگوی تکراری و پرش می‌سازد
		if ( opts.loop && count <= Math.ceil( maxPerView ) + 1 ) {
			opts.loop = false;
		}

		// برند وسط بدون حلقه: از وسط فهرست شروع کن تا کنار اول خالی نماند
		if ( opts.centeredSlides && ! opts.loop ) {
			opts.initialSlide = Math.floor( count / 2 );
		}

		var prev = this.el.querySelector( '.tk-brands__arrow--prev' );
		var next = this.el.querySelector( '.tk-brands__arrow--next' );
		if ( prev && next ) {
			opts.navigation = { prevEl: prev, nextEl: next, disabledClass: 'is-disabled', lockClass: 'swiper-button-lock' };
		}

		opts.watchOverflow = true;
		opts.slideToClickedSlide = false;

		return opts;
	};

	Brands.prototype.start = function () {
		var self = this;
		var ready = function ( swiper ) {
			self.swiper = swiper;
			self.el.classList.add( 'is-ready' );
		};
		var EF = window.elementorFrontend;

		try {
			if ( EF && EF.utils && EF.utils.swiper ) {
				Promise.resolve( new EF.utils.swiper( this.viewport, this.options() ) ).then( ready ).catch( function () {} );
			} else if ( typeof window.Swiper === 'function' ) {
				ready( new window.Swiper( this.viewport, this.options() ) );
			}
		} catch ( e ) {}
	};

	Brands.prototype.stop = function () {
		if ( this.swiper && this.swiper.destroy ) {
			this.swiper.destroy( true, true );
		}
		this.el.classList.remove( 'is-ready' );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-brands[data-tk-brands]' ), function ( el ) {
			if ( ! el.tektoBrands ) {
				try {
					el.tektoBrands = new Brands( el );
				} catch ( e ) {}
			}
		} );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-brands.default', function ( $scope ) {
				var el = $scope[ 0 ].querySelector( '.tk-brands' );
				var editing = window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode();
				if ( el && el.tektoBrands && editing ) {
					el.tektoBrands.stop();
					el.tektoBrands = null;
				}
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

	window.tektoBrands = { init: init };
}() );
