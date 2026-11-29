/**
 * ویجت سربرگ بخش — تب‌های دسته‌بندی.
 *
 * کلیک روی تب رویداد tekto:sync را با شناسهٔ همگام‌سازی و دستهٔ تب
 * می‌فرستد؛ اسلایدرهای هم‌شناسه گوش می‌دهند (product-slider.js). تب «همه»
 * دستهٔ خالی می‌فرستد، یعنی «برگرد به تنظیمات خودِ اسلایدر». تا اسلایدر
 * tekto:sync-loaded نفرستد، تب‌ها حالت «در حال بارگذاری» دارند.
 */
( function () {
	'use strict';

	function Header( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-sh' ) || '{}' );
		this.list = el.querySelector( '.tk-sh__tabs[role="tablist"]' );
		this.tabs = this.list ? Array.prototype.slice.call( this.list.querySelectorAll( '.tk-sh__tab[role="tab"]' ) ) : [];
		this.link = el.querySelector( 'a.tk-sh__link' );

		if ( ! this.tabs.length || ! this.cfg.sync ) {
			return;
		}

		var self = this;
		this.list.addEventListener( 'click', function ( e ) {
			var tab = e.target.closest( '.tk-sh__tab[role="tab"]' );
			if ( tab ) {
				self.select( tab, true );
			}
		} );
		this.list.addEventListener( 'keydown', function ( e ) {
			self.key( e );
		} );
	}

	Header.prototype.cat = function ( tab ) {
		return parseInt( tab.getAttribute( 'data-cat' ), 10 ) || 0;
	};

	/** فقط ظاهر؛ برای هم‌گام شدن با سربرگ دیگری با همان شناسه هم استفاده می‌شود */
	Header.prototype.mark = function ( tab ) {
		this.tabs.forEach( function ( t ) {
			var on = t === tab;
			t.classList.toggle( 'is-active', on );
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
		} );

		if ( this.link && this.cfg.followLink ) {
			this.link.setAttribute( 'href', tab.getAttribute( 'data-href' ) || this.link.getAttribute( 'data-default-href' ) || this.link.getAttribute( 'href' ) );
		}

		// تب انتخاب‌شده در نوار اسکرول‌دار موبایل دیده شود
		try {
			tab.scrollIntoView( { block: 'nearest', inline: 'nearest', behavior: 'smooth' } );
		} catch ( e ) {}
	};

	Header.prototype.select = function ( tab, focus ) {
		if ( focus ) {
			tab.focus();
		}
		if ( tab.classList.contains( 'is-active' ) ) {
			return;
		}

		this.mark( tab );
		this.busy( true );

		var cat = this.cat( tab );
		document.dispatchEvent( new CustomEvent( 'tekto:sync', {
			detail: { sync: this.cfg.sync, filters: { categories: cat ? [ cat ] : [] }, source: this.el },
		} ) );
	};

	Header.prototype.busy = function ( on ) {
		var self = this;
		clearTimeout( this.timer );
		this.list.classList.toggle( 'is-busy', on );
		if ( on ) {
			this.list.setAttribute( 'aria-busy', 'true' );
			// اگر هیچ اسلایدری پاسخ ندهد (شناسهٔ اشتباه)، تب قفل نماند
			this.timer = setTimeout( function () {
				self.busy( false );
			}, 10000 );
		} else {
			this.list.removeAttribute( 'aria-busy' );
		}
	};

	/** کیبورد طبق الگوی tablist: فلش‌ها (با توجه به راست‌به‌چپ)، Home و End */
	Header.prototype.key = function ( e ) {
		var i = this.tabs.indexOf( document.activeElement );
		if ( i === -1 ) {
			return;
		}

		// ویژگی dir نزدیک‌ترین والد؛ اگر نبود، جهت محاسبه‌شدهٔ CSS
		var holder = this.el.closest( '[dir]' );
		var rtl = holder ? holder.getAttribute( 'dir' ).toLowerCase() === 'rtl' : getComputedStyle( this.el ).direction === 'rtl';
		var next = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1 }[ e.key ];
		var target = null;

		if ( next ) {
			target = this.tabs[ ( i + next + this.tabs.length ) % this.tabs.length ];
		} else if ( e.key === 'Home' ) {
			target = this.tabs[ 0 ];
		} else if ( e.key === 'End' ) {
			target = this.tabs[ this.tabs.length - 1 ];
		}

		if ( target ) {
			e.preventDefault();
			this.select( target, true );
		}
	};

	var headers = [];

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-sh[data-tk-sh]' ), function ( el ) {
			if ( ! el.tektoHeader ) {
				try {
					el.tektoHeader = new Header( el );
					headers.push( el.tektoHeader );
				} catch ( e ) {}
			}
		} );
	}

	document.addEventListener( 'tekto:sync-loaded', function ( e ) {
		headers.forEach( function ( h ) {
			if ( h.list && e.detail && h.cfg.sync === e.detail.sync ) {
				h.busy( false );
			}
		} );
	} );

	// چند سربرگ با یک شناسه: تب فعالشان یکی بماند
	document.addEventListener( 'tekto:sync', function ( e ) {
		var d = e.detail || {};
		var cat = ( d.filters && d.filters.categories && d.filters.categories[ 0 ] ) || 0;
		headers.forEach( function ( h ) {
			if ( h.el === d.source || ! h.list || h.cfg.sync !== d.sync ) {
				return;
			}
			var tab = h.tabs.filter( function ( t ) {
				return h.cat( t ) === cat;
			} )[ 0 ];
			if ( tab ) {
				h.mark( tab );
			}
		} );
	} );

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-section-header.default', function ( $scope ) {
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

	window.tektoSectionHeader = { init: init };
}() );
