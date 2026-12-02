/**
 * ویجت اسلایدر محصولات.
 *
 * سوایپرِ خودِ المنتور (elementorFrontend.utils.swiper، که در صورت نیاز
 * سوایپر را بارگذاری می‌کند) و در نبودش window.Swiper. بدون هیچ‌کدام،
 * چیدمان CSS باقی می‌ماند و محتوا از دست نمی‌رود.
 *
 * همگام‌سازی (API عمومی):
 *
 *   // از هر ویجت یا کد دیگری
 *   document.dispatchEvent( new CustomEvent( 'tekto:sync', {
 *       detail: { sync: 'offers', filters: { categories: [ 12, 15 ] } }
 *   } ) );
 *
 *   فیلترها ادغام می‌شوند: { orderby: 'price', on_sale: false } از سربرگ
 *   ترتیب، دستهٔ انتخاب‌شده از سربرگ فیلتر را پاک نمی‌کند.
 *
 *   // یا مستقیم
 *   tektoProductSlider.reload( 'offers', { categories: [ 12 ] } );
 *
 * پس از هر بارگذاری رویداد tekto:sync-loaded روی document فرستاده می‌شود
 * ({ sync, element, count }) تا ویجت فرستنده بتواند وضعیتش را عوض کند.
 */
( function () {
	'use strict';

	var instances = [];

	function Slider( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-ps' ) );
		this.sync = el.getAttribute( 'data-tk-sync' ) || '';
		this.viewport = el.querySelector( '.tk-ps__viewport' );
		this.wrapper = el.querySelector( '.swiper-wrapper' );
		this.prev = el.querySelector( '.tk-ps__arrow--prev' );
		this.next = el.querySelector( '.tk-ps__arrow--next' );
		this.empty = el.querySelector( '.tk-ps__empty' );
		this.request = 0;
		// وضعیت فیلترهای همگام؛ هر سربرگ کلیدهای خودش را عوض می‌کند
		// (دسته: categories، ترتیب: orderby و on_sale) و بقیه حفظ می‌شوند
		this.state = {};
		this.start();
	}

	Slider.prototype.count = function () {
		return this.wrapper.querySelectorAll( ':scope > .swiper-slide' ).length;
	};

	Slider.prototype.options = function () {
		var base = this.cfg.swiper;
		var opts = {};
		var key;

		for ( key in base ) {
			opts[ key ] = base[ key ];
		}

		// حلقه با کارت‌های کمتر از «تعداد در نما» اسلایدهای تکراری و پرش می‌سازد
		var maxPerView = opts.slidesPerView || 1;
		for ( key in opts.breakpoints || {} ) {
			maxPerView = Math.max( maxPerView, opts.breakpoints[ key ].slidesPerView || 1 );
		}
		if ( opts.loop && this.count() <= Math.ceil( maxPerView ) ) {
			opts.loop = false;
		}

		opts.navigation = {
			prevEl: this.prev,
			nextEl: this.next,
			disabledClass: 'is-disabled',
			lockClass: 'swiper-button-lock',
		};
		opts.watchOverflow = true;

		return opts;
	};

	Slider.prototype.start = function () {
		var self = this;
		var ready = function ( swiper ) {
			self.swiper = swiper;
			self.el.classList.add( 'is-ready' );
		};

		if ( ! this.count() ) {
			return;
		}

		var EF = window.elementorFrontend;

		try {
			if ( EF && EF.utils && EF.utils.swiper ) {
				Promise.resolve( new EF.utils.swiper( this.viewport, this.options() ) ).then( ready ).catch( function () {} );
			} else if ( typeof window.Swiper === 'function' ) {
				ready( new window.Swiper( this.viewport, this.options() ) );
			}
		} catch ( e ) {
			// چیدمان CSS باقی می‌ماند
		}
	};

	Slider.prototype.stop = function () {
		if ( this.swiper && this.swiper.destroy ) {
			this.swiper.destroy( true, true );
		}
		this.swiper = null;
		this.el.classList.remove( 'is-ready' );
	};

	/** بارگذاری دوبارهٔ اسلایدها با فیلترها؛ پاسخ‌های کهنه نادیده گرفته می‌شوند */
	Slider.prototype.reload = function ( filters ) {
		var self = this;
		var id = ++this.request;
		var params = new URLSearchParams();
		var key;

		for ( key in filters || {} ) {
			this.state[ key ] = filters[ key ];
		}

		params.set( 'post_id', this.cfg.post );
		params.set( 'element_id', this.cfg.element );
		( this.state.categories || [] ).forEach( function ( cat ) {
			params.append( 'categories[]', cat );
		} );
		if ( this.state.orderby ) {
			params.set( 'orderby', this.state.orderby );
		}
		if ( this.state.on_sale ) {
			params.set( 'on_sale', '1' );
		}
		if ( this.cfg.context ) {
			params.set( 'context', this.cfg.context ); // «دستهٔ محصول فعلی»
		}

		this.el.classList.add( 'is-loading' );
		this.el.setAttribute( 'aria-busy', 'true' );

		var url = this.cfg.rest + ( this.cfg.rest.indexOf( '?' ) === -1 ? '?' : '&' ) + params.toString();

		return fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error( 'HTTP ' + res.status );
				}
				return res.json();
			} )
			.then( function ( data ) {
				if ( id !== self.request ) {
					return; // درخواست تازه‌تری در راه است
				}
				self.addStyles( data.styles );
				self.stop();
				self.wrapper.style.transform = '';
				self.wrapper.innerHTML = data.html || '';
				self.empty.hidden = data.count > 0;
				self.el.classList.toggle( 'tk-ps--empty', ! data.count );
				self.activate( self.wrapper );
				self.start();
				self.emit( data.count || 0 );
			} )
			.catch( function () {
				// خطای شبکه: همان کارت‌های قبلی می‌مانند
			} )
			.then( function () {
				if ( id === self.request ) {
					self.el.classList.remove( 'is-loading' );
					self.el.removeAttribute( 'aria-busy' );
				}
			} );
	};

	/**
	 * CSS المان‌های اتمیِ قالب Listing که سرور فرستاده؛ فقط آن‌هایی که هنوز
	 * در صفحه نیستند (بر اساس id یا href) به <head> اضافه می‌شوند.
	 */
	Slider.prototype.addStyles = function ( html ) {
		if ( ! html ) {
			return;
		}
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = html;
		Array.prototype.forEach.call( tpl.content.querySelectorAll( 'link[rel="stylesheet"], style' ), function ( node ) {
			var exists = ( node.id && document.getElementById( node.id ) ) ||
				( node.href && document.querySelector( 'link[href="' + node.getAttribute( 'href' ) + '"]' ) );
			if ( ! exists ) {
				document.head.appendChild( node );
			}
		} );
	};

	/** ویجت‌های المنتورِ داخل کارت‌های تازه (اسلایدر تصویر، تب و…) را راه بینداز */
	Slider.prototype.activate = function ( root ) {
		var EF = window.elementorFrontend;
		if ( ! EF || ! EF.elementsHandler || ! window.jQuery ) {
			return;
		}
		Array.prototype.forEach.call( root.querySelectorAll( '.elementor-element' ), function ( el ) {
			try {
				EF.elementsHandler.runReadyTrigger( window.jQuery( el ) );
			} catch ( e ) {}
		} );
	};

	Slider.prototype.emit = function ( count ) {
		document.dispatchEvent( new CustomEvent( 'tekto:sync-loaded', {
			detail: { sync: this.sync, element: this.cfg.element, count: count },
		} ) );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;

		instances = instances.filter( function ( s ) {
			return document.contains( s.el );
		} );

		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ps[data-tk-ps]' ), function ( el ) {
			if ( el.tektoSlider ) {
				return;
			}
			try {
				el.tektoSlider = new Slider( el );
				instances.push( el.tektoSlider );
			} catch ( e ) {}
		} );
	}

	function reload( sync, filters ) {
		var targets = instances.filter( function ( s ) {
			return sync && s.sync === sync && document.contains( s.el );
		} );

		return Promise.all( targets.map( function ( s ) {
			return s.reload( filters || {} );
		} ) );
	}

	document.addEventListener( 'tekto:sync', function ( e ) {
		if ( e.detail && e.detail.sync ) {
			reload( e.detail.sync, e.detail.filters );
		}
	} );

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-slider.default', function ( $scope ) {
				var el = $scope[ 0 ].querySelector( '.tk-ps' );
				// در ویرایشگر با هر تغییر تنظیمات دوباره رندر می‌شود؛ نمونهٔ قدیمی را
				// رها کن. در سایت همان نمونهٔ DOMContentLoaded کافی است.
				var editing = window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode();
				if ( el && el.tektoSlider && editing ) {
					el.tektoSlider.stop();
					el.tektoSlider = null;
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

	window.tektoProductSlider = { init: init, reload: reload, instances: function () {
		return instances.slice();
	} };
}() );
