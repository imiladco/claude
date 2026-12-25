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
 *   document.dispatchEvent( new CustomEvent( 'cnckaran:sync', {
 *       detail: { sync: 'newest', filters: { categories: [ 12, 15 ] } }
 *   } ) );
 *
 *   فیلترها ادغام می‌شوند: { term: 34 } از کلید وضعیت، دستهٔ
 *   انتخاب‌شده را پاک نمی‌کند. مقدار خالی ([] یا 0) همان فیلتر را برمی‌دارد.
 *
 *   // یا مستقیم
 *   cnckaranProductSlider.reload( 'newest', { categories: [ 12 ] } );
 *
 * پس از هر بارگذاری رویداد cnckaran:sync-loaded روی document فرستاده می‌شود
 * ({ sync, element, count, total }) تا ویجت فرستنده بتواند وضعیتش را عوض کند؛
 * total تعداد کل نتیجه است، نه فقط کارت‌های نمایش‌داده‌شده.
 */
( function () {
	'use strict';

	var instances = [];
	var MIN_SKELETON = 320; // میلی‌ثانیه

	function Slider( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-ck-ps' ) );
		this.sync = el.getAttribute( 'data-ck-sync' ) || '';
		this.viewport = el.querySelector( '.ck-ps__viewport' );
		this.wrapper = el.querySelector( '.swiper-wrapper' );
		this.prev = el.querySelector( '.ck-ps__arrow--prev' );
		this.next = el.querySelector( '.ck-ps__arrow--next' );
		this.empty = el.querySelector( '.ck-ps__empty' );
		this.request = 0;
		// وضعیت فیلترهای همگام؛ هر سربرگ کلیدهای خودش را عوض می‌کند
		// (categories، term، orderby، on_sale) و بقیه حفظ می‌شوند
		this.state = {};
		this.cache = {};
		this.total = this.cfg.total || 0;
		this.watchImages();
		this.start();
	}

	/**
	 * جای تصویری که هنوز نرسیده می‌درخشد. کلاس را اسکریپت می‌گذارد، نه سرور؛
	 * پس بدون اسکریپت (یا با خطای تصویر) درخششِ بی‌پایان نمی‌ماند.
	 */
	Slider.prototype.watchImages = function () {
		if ( ! this.cfg.images ) {
			return;
		}
		Array.prototype.forEach.call( this.wrapper.querySelectorAll( '.ck-card__img' ), function ( img ) {
			if ( img.complete ) {
				return;
			}
			var box = img.parentNode;
			var done = function () {
				box.classList.remove( 'is-waiting' );
			};
			box.classList.add( 'is-waiting' );
			img.addEventListener( 'load', done, { once: true } );
			img.addEventListener( 'error', done, { once: true } );
		} );
	};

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

		// سوایپر نیامد یا خطا داد: چیدمان CSS می‌ماند، ولی اسکلتون باید کنار برود
		var fallback = function () {
			self.el.classList.add( 'is-static' );
		};

		var EF = window.elementorFrontend;

		try {
			if ( EF && EF.utils && EF.utils.swiper ) {
				Promise.resolve( new EF.utils.swiper( this.viewport, this.options() ) ).then( ready ).catch( fallback );
			} else if ( typeof window.Swiper === 'function' ) {
				ready( new window.Swiper( this.viewport, this.options() ) );
			} else {
				fallback();
			}
		} catch ( e ) {
			fallback();
		}
	};

	Slider.prototype.stop = function () {
		if ( this.swiper && this.swiper.destroy ) {
			this.swiper.destroy( true, true );
		}
		this.swiper = null;
		this.el.classList.remove( 'is-ready', 'is-static' );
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
		if ( this.state.term ) {
			params.set( 'term', this.state.term );
		}
		if ( this.cfg.context ) {
			params.set( 'context', this.cfg.context ); // «دستهٔ محصول فعلی»
		}

		var url = this.cfg.rest + ( this.cfg.rest.indexOf( '?' ) === -1 ? '?' : '&' ) + params.toString();
		var skeleton = this.el.classList.contains( 'ck-ps--sk-filter' );
		var began = Date.now();

		this.el.classList.add( 'is-loading' );
		this.el.setAttribute( 'aria-busy', 'true' );

		return this.load( url )
			.then( function ( data ) {
				// اسکلتونی که چند میلی‌ثانیه دیده شود فقط چشمک می‌زند
				var wait = skeleton ? Math.max( 0, MIN_SKELETON - ( Date.now() - began ) ) : 0;
				return wait ? new Promise( function ( resolve ) {
					setTimeout( function () {
						resolve( data );
					}, wait );
				} ) : data;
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
				self.el.classList.toggle( 'ck-ps--empty', ! data.count );
				self.watchImages();
				self.activate( self.wrapper );
				self.start();
				self.enter();
				self.total = data.total || 0;
				self.emit( data.count || 0 );
			} )
			.catch( function () {
				// خطای شبکه: همان کارت‌های قبلی می‌مانند
				if ( id === self.request ) {
					self.emit( self.count(), { failed: true } );
				}
			} )
			.then( function () {
				if ( id === self.request ) {
					self.el.classList.remove( 'is-loading' );
					self.el.removeAttribute( 'aria-busy' );
				}
			} );
	};

	/** پاسخ هر ترکیب فیلتر تا بسته شدن صفحه نگه داشته می‌شود */
	Slider.prototype.load = function ( url ) {
		var cache = this.cache;
		if ( cache[ url ] ) {
			return Promise.resolve( cache[ url ] );
		}

		return fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } ).then( function ( res ) {
			if ( ! res.ok ) {
				throw new Error( 'HTTP ' + res.status );
			}
			return res.json();
		} ).then( function ( data ) {
			cache[ url ] = data;
			return data;
		} );
	};

	/** کارت‌های تازه یکی‌یکی بالا می‌آیند (فقط CSS؛ با «کاهش حرکت» خاموش) */
	Slider.prototype.enter = function () {
		var el = this.el;
		clearTimeout( this.entering );
		el.classList.add( 'is-entering' );
		this.entering = setTimeout( function () {
			el.classList.remove( 'is-entering' );
		}, 1000 );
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

	/** @param {Object} extra initial (اعلام اول، بدون بارگذاری) یا failed */
	Slider.prototype.emit = function ( count, extra ) {
		var detail = { sync: this.sync, element: this.cfg.element, count: count, total: this.total };
		for ( var key in extra || {} ) {
			detail[ key ] = extra[ key ];
		}
		document.dispatchEvent( new CustomEvent( 'cnckaran:sync-loaded', { detail: detail } ) );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;

		instances = instances.filter( function ( s ) {
			return document.contains( s.el );
		} );

		Array.prototype.forEach.call( scope.querySelectorAll( '.ck-ps[data-ck-ps]' ), function ( el ) {
			if ( el.cnckaranSlider ) {
				return;
			}
			try {
				el.cnckaranSlider = new Slider( el );
				instances.push( el.cnckaranSlider );
				if ( el.cnckaranSlider.sync ) {
					el.cnckaranSlider.emit( el.cnckaranSlider.count(), { initial: true } );
				}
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

	document.addEventListener( 'cnckaran:sync', function ( e ) {
		if ( e.detail && e.detail.sync ) {
			reload( e.detail.sync, e.detail.filters );
		}
	} );

	// سربرگی که دیرتر از اسلایدر آماده شده تعداد محصولات را می‌پرسد
	document.addEventListener( 'cnckaran:sync-request', function ( e ) {
		instances.forEach( function ( s ) {
			if ( e.detail && s.sync && s.sync === e.detail.sync ) {
				s.emit( s.count(), { initial: true } );
			}
		} );
	} );

	/*
	 * دکمهٔ افزودن به سبد: ووکامرس پس از موفقیت کلاس added می‌گذارد و لینک
	 * «مشاهدهٔ سبد» را کنار دکمه می‌چسباند. تیک سبز کمی می‌ماند و دکمه برای
	 * افزودن دوباره آماده می‌شود. رویدادهای ووکامرس فقط با jQuery شنیده می‌شوند.
	 */
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'added_to_cart', function ( e, fragments, hash, $button ) {
			var button = $button && $button[ 0 ];
			if ( ! button || ! button.classList.contains( 'ck-card__add' ) ) {
				return;
			}
			setTimeout( function () {
				button.classList.remove( 'added' );
				Array.prototype.forEach.call( button.parentNode.querySelectorAll( '.added_to_cart' ), function ( link ) {
					link.remove();
				} );
			}, 1600 );
		} );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/cnckaran-product-slider.default', function ( $scope ) {
				var el = $scope[ 0 ].querySelector( '.ck-ps' );
				// در ویرایشگر با هر تغییر تنظیمات دوباره رندر می‌شود؛ نمونهٔ قدیمی را
				// رها کن. در سایت همان نمونهٔ DOMContentLoaded کافی است.
				var editing = window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode();
				if ( el && el.cnckaranSlider && editing ) {
					el.cnckaranSlider.stop();
					el.cnckaranSlider = null;
				}
				init( $scope[ 0 ] );
			} );
		}
	} );

	// اسکریپت‌های defer پیش از DOMContentLoaded و با readyState = interactive
	// اجرا می‌شوند؛ صبر تا آن رویداد یعنی سوایپر و سربرگ هم رسیده‌اند
	if ( document.readyState !== 'complete' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	window.cnckaranProductSlider = { init: init, reload: reload, instances: function () {
		return instances.slice();
	} };
}() );
