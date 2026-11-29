/**
 * بردکرامپ — رفتارهای کوچک:
 *  - «…» (جمع شدن آیتم‌های میانی) با کلیک باز می‌شود؛
 *  - در حالت اسکرول، صفحهٔ فعلی (انتهای مسیر) از اول دیده می‌شود و لبه‌ای
 *    که محتوای پنهان دارد محو می‌شود؛
 *  - عنوان‌های کوتاه‌شده با «…» متن کامل را در title می‌گیرند.
 * بدون جاوااسکریپت هم مسیر کامل و قابل‌استفاده است.
 */
( function () {
	'use strict';

	function isRtl( el ) {
		return window.getComputedStyle( el ).direction === 'rtl';
	}

	function Breadcrumb( el ) {
		this.el = el;
		this.list = el.querySelector( '.tk-bc__list' );
		this.more = el.querySelector( '.tk-bc__more-btn' );
		this.onScroll = this.fade.bind( this );
		this.onResize = this.refresh.bind( this );

		var self = this;
		if ( this.more ) {
			this.more.addEventListener( 'click', function () {
				self.el.classList.add( 'is-expanded' );
				self.more.setAttribute( 'aria-expanded', 'true' );
				var first = self.el.querySelectorAll( '.tk-bc__item' )[ 1 ];
				var link = first && first.querySelector( 'a' );
				if ( link ) {
					link.focus();
				}
				self.refresh();
			} );
		}

		if ( this.list ) {
			this.list.addEventListener( 'scroll', this.onScroll, { passive: true } );
		}
		window.addEventListener( 'resize', this.onResize );
		this.refresh( true );
	}

	Breadcrumb.prototype.scrollable = function () {
		return this.list && window.getComputedStyle( this.list ).overflowX === 'auto' && this.list.scrollWidth > this.list.clientWidth + 1;
	};

	/** انتهای مسیر (صفحهٔ فعلی) را نشان بده */
	Breadcrumb.prototype.toEnd = function () {
		var max = this.list.scrollWidth - this.list.clientWidth;
		this.list.scrollLeft = isRtl( this.list ) ? -max : max;
	};

	Breadcrumb.prototype.fade = function () {
		var el = this.el;
		if ( ! this.scrollable() ) {
			el.classList.remove( 'is-fade-start', 'is-fade-end' );
			return;
		}
		var max = this.list.scrollWidth - this.list.clientWidth;
		var pos = Math.abs( this.list.scrollLeft ); // RTL: منفی
		el.classList.toggle( 'is-fade-start', pos > 1 );
		el.classList.toggle( 'is-fade-end', pos < max - 1 );
	};

	Breadcrumb.prototype.titles = function () {
		Array.prototype.forEach.call( this.el.querySelectorAll( '.tk-bc__label' ), function ( label ) {
			var host = label.parentNode;
			if ( label.scrollWidth > label.clientWidth + 1 ) {
				host.setAttribute( 'title', label.textContent );
			} else if ( host.getAttribute( 'title' ) === label.textContent ) {
				host.removeAttribute( 'title' );
			}
		} );
	};

	Breadcrumb.prototype.refresh = function ( first ) {
		if ( ! this.el.isConnected ) {
			this.stop();
			return;
		}
		if ( this.scrollable() && ( first === true || this.el.classList.contains( 'is-expanded' ) ) ) {
			this.toEnd();
		}
		this.fade();
		this.titles();
	};

	Breadcrumb.prototype.stop = function () {
		if ( this.list ) {
			this.list.removeEventListener( 'scroll', this.onScroll );
		}
		window.removeEventListener( 'resize', this.onResize );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-bc[data-tk-bc]' ), function ( el ) {
			if ( ! el.tektoBreadcrumb ) {
				try {
					el.tektoBreadcrumb = new Breadcrumb( el );
				} catch ( e ) {}
			}
		} );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-breadcrumb.default', function ( $scope ) {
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

	// فونت‌ها عرض‌ها را عوض می‌کنند
	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( function () {
			Array.prototype.forEach.call( document.querySelectorAll( '.tk-bc[data-tk-bc]' ), function ( el ) {
				if ( el.tektoBreadcrumb ) {
					el.tektoBreadcrumb.refresh( true );
				}
			} );
		} );
	}

	window.tektoBreadcrumb = { init: init };
}() );
