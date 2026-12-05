/**
 * ویترین مقالات — اسلایدر سبک موبایل، بدون وابستگی.
 *
 * دسکتاپ (spotlight): سه کارت ثابت؛ چیدمانش فقط CSS است و این اسکریپت
 * هیچ کاری با آن نمی‌کند (نه کشیدن، نه کلیک، نه حرکت).
 * موبایل (slider): n کارت در دید (اعشار مجاز)، کشیدن با انگشت، نقطه‌ها،
 * فلش‌ها، صفحه‌کلید، پخش خودکار با توقف؛ آخرش جای خالی نمی‌ماند.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function Showcase( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-ps' ) || '{}' );
		this.viewport = el.querySelector( '.tk-ps__viewport' );
		this.track = el.querySelector( '.tk-ps__track' );
		this.all = Array.prototype.slice.call( el.querySelectorAll( '.tk-ps__slide' ) );
		this.slides = this.all;
		this.dots = el.querySelector( '.tk-ps__dots' );
		this.prev = el.querySelector( '.tk-ps__arrow--prev' );
		this.next = el.querySelector( '.tk-ps__arrow--next' );
		this.index = 0;
		this.tx = 0;

		if ( ! this.viewport || ! this.all.length ) {
			return;
		}

		this.serverActive = Math.max( 0, this.all.findIndex( function ( s ) {
			return s.classList.contains( 'is-active' );
		} ) );
		this.el.style.setProperty( '--tk-ps-speed', ( this.cfg.speed >= 0 ? this.cfg.speed : 500 ) + 'ms' );

		this.bind();
		this.refresh();
		this.play();
	}

	Showcase.prototype.rtl = function () {
		return window.getComputedStyle( this.track ).direction === 'rtl';
	};

	/** تنظیمات دستگاه فعلی از روی عرض پنجره */
	Showcase.prototype.device = function () {
		var w = window.innerWidth;
		var list = this.cfg.devices || [];
		for ( var i = 0; i < list.length; i++ ) {
			if ( w >= ( list[ i ].min || 0 ) && ( list[ i ].max === null || w <= list[ i ].max ) ) {
				return list[ i ];
			}
		}
		return list[ 0 ] || { mode: 'slider', pv: 1, gap: 16, count: 0 };
	};

	Showcase.prototype.isSlider = function () {
		return this.d && this.d.mode === 'slider';
	};

	Showcase.prototype.pad = function () {
		return parseFloat( window.getComputedStyle( this.viewport ).paddingLeft ) || 0;
	};

	/** جابه‌جایی نوار برای اسلاید index و بیشترین index ممکن */
	Showcase.prototype.geometry = function ( index ) {
		var d = this.d;
		var vw = this.viewport.clientWidth - 2 * this.pad();
		var n = this.slides.length;
		var w = ( vw - d.gap * ( d.pv - 1 ) ) / d.pv;
		var step = w + d.gap;
		var maxTx = Math.max( 0, n * w + ( n - 1 ) * d.gap - vw );
		var max = step > 0 ? Math.max( 0, Math.ceil( maxTx / step - 0.01 ) ) : 0;
		return { tx: Math.min( index * step, maxTx ), max: max };
	};

	Showcase.prototype.maxIndex = function () {
		return this.isSlider() ? this.geometry( 0 ).max : 0;
	};

	Showcase.prototype.apply = function ( animate ) {
		var self = this;
		this.el.classList.toggle( 'no-anim', ! animate );

		this.all.forEach( function ( slide, i ) {
			slide.classList.toggle( 'is-active', i === self.index );
		} );

		if ( this.isSlider() ) {
			var g = this.geometry( this.index );
			this.tx = g.tx;
			this.track.style.transform = 'translate3d(' + ( this.rtl() ? g.tx : -g.tx ) + 'px,0,0)';
		} else {
			this.tx = 0;
			this.track.style.transform = '';
		}

		if ( ! animate ) {
			void this.track.offsetWidth;
			this.el.classList.remove( 'no-anim' );
		}

		this.updateNav();
	};

	Showcase.prototype.go = function ( index, animate ) {
		if ( ! this.isSlider() ) {
			return;
		}
		var max = this.maxIndex();
		if ( index > max ) {
			index = this.cfg.loop ? 0 : max;
		} else if ( index < 0 ) {
			index = this.cfg.loop ? max : 0;
		}
		this.index = index;
		this.apply( animate !== false && ! reduceMotion );
	};

	Showcase.prototype.step = function ( delta ) {
		this.go( this.index + delta );
	};

	Showcase.prototype.buildDots = function () {
		var count = this.isSlider() ? this.maxIndex() + 1 : 0;
		if ( ! this.dots || this.dotCount === count ) {
			return;
		}
		this.dotCount = count;
		this.dots.innerHTML = '';
		if ( count < 2 ) {
			return;
		}
		var self = this;
		for ( var i = 0; i < count; i++ ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'tk-ps__dot';
			b.setAttribute( 'aria-label', String( i + 1 ) );
			b.addEventListener( 'click', ( function ( k ) {
				return function () {
					self.go( k );
				};
			}( i ) ) );
			this.dots.appendChild( b );
		}
	};

	Showcase.prototype.updateNav = function () {
		var self = this;
		if ( this.dots ) {
			Array.prototype.forEach.call( this.dots.children, function ( dot, i ) {
				var dist = Math.abs( i - self.index );
				dot.classList.toggle( 'is-active', dist === 0 );
				dot.setAttribute( 'data-dist', String( Math.min( dist, 9 ) ) );
				if ( dist > 5 ) {
					dot.setAttribute( 'data-far', '' );
				} else {
					dot.removeAttribute( 'data-far' );
				}
				if ( dist === 0 ) {
					dot.setAttribute( 'aria-current', 'true' );
				} else {
					dot.removeAttribute( 'aria-current' );
				}
			} );
		}
		var max = this.maxIndex();
		[ this.prev, this.next ].forEach( function ( b ) {
			if ( b ) {
				b.hidden = max < 1;
			}
		} );
		if ( ! this.cfg.loop ) {
			if ( this.prev ) {
				this.prev.disabled = this.index <= 0;
			}
			if ( this.next ) {
				this.next.disabled = this.index >= max;
			}
		}
	};

	Showcase.prototype.refresh = function () {
		if ( ! this.el.isConnected ) {
			this.stop();
			return;
		}
		var d = this.device();
		var changed = ! this.d || this.d.mode !== d.mode || this.d.pv !== d.pv || this.d.count !== d.count;
		this.d = d;
		this.el.classList.toggle( 'is-spotlight', d.mode === 'spotlight' );
		this.el.classList.toggle( 'is-slider', d.mode === 'slider' );
		// هر دستگاه فقط به تعداد خودش (بقیه را CSS پنهان کرده)
		this.slides = d.count ? this.all.slice( 0, d.count ) : this.all;

		// پنهان (تب، پاپ‌آپ، آکاردئون…): عرض صفر است و هر حسابی غلط؛ نقطه‌های
		// فعلی می‌مانند و ResizeObserver با دیده شدن دوباره صدا می‌زند
		if ( this.isSlider() && ! this.viewport.clientWidth ) {
			this.d = changed ? null : d;
			return;
		}
		if ( changed ) {
			// دسکتاپ: کارت وسط (دومی) ویژه است؛ اسلایدر از اول
			this.index = this.isSlider() ? 0 : Math.min( this.serverActive, this.slides.length - 1 );
		}
		if ( this.isSlider() ) {
			this.index = Math.min( this.index, this.maxIndex() );
		}
		this.buildDots();
		this.apply( false );
	};

	Showcase.prototype.bind = function () {
		var self = this;

		if ( this.prev ) {
			this.prev.addEventListener( 'click', function () {
				self.step( -1 );
			} );
		}
		if ( this.next ) {
			this.next.addEventListener( 'click', function () {
				self.step( 1 );
			} );
		}

		// کلیکِ پایانِ کشیدن، لینک کارت را باز نکند
		this.track.addEventListener( 'click', function ( e ) {
			if ( self.dragged ) {
				e.preventDefault();
				e.stopPropagation();
				self.dragged = false;
			}
		}, true );

		// صفحه‌کلید: فوکوس روی کارتی که دیده نمی‌شود آن را می‌آورد
		this.track.addEventListener( 'focusin', function ( e ) {
			if ( ! self.isSlider() ) {
				return;
			}
			var slide = e.target.closest && e.target.closest( '.tk-ps__slide' );
			var i = slide ? self.slides.indexOf( slide ) : -1;
			if ( i > -1 && ( i < self.index || i >= self.index + Math.floor( self.d.pv ) ) ) {
				self.go( Math.min( i, self.maxIndex() ) );
			}
			self.viewport.scrollLeft = 0;
		} );

		this.viewport.addEventListener( 'keydown', function ( e ) {
			if ( ! self.isSlider() || ( e.key !== 'ArrowLeft' && e.key !== 'ArrowRight' ) ) {
				return;
			}
			var forward = ( e.key === 'ArrowLeft' ) === self.rtl();
			self.step( forward ? 1 : -1 );
		} );

		if ( this.cfg.drag ) {
			this.bindDrag();
		}

		this.onResize = function () {
			clearTimeout( self.resizeTimer );
			self.resizeTimer = setTimeout( function () {
				self.refresh();
			}, 120 );
		};
		window.addEventListener( 'resize', this.onResize );
		// تغییر عرض خود ویجت بدون تغییر پنجره (دیده شدن از حالت پنهان، ستون جمع‌شونده)
		if ( 'ResizeObserver' in window ) {
			var lastW = this.viewport.clientWidth;
			this.ro = new ResizeObserver( function () {
				var w = self.viewport.clientWidth;
				if ( w !== lastW ) {
					lastW = w;
					self.onResize();
				}
			} );
			this.ro.observe( this.viewport );
		}

		if ( this.cfg.pause ) {
			this.el.addEventListener( 'mouseenter', function () {
				self.paused = true;
			} );
			this.el.addEventListener( 'mouseleave', function () {
				self.paused = false;
			} );
			this.el.addEventListener( 'touchstart', function () {
				self.paused = true;
			}, { passive: true } );
		}
		this.el.addEventListener( 'focusin', function () {
			self.focused = true;
		} );
		this.el.addEventListener( 'focusout', function () {
			self.focused = false;
		} );
	};

	Showcase.prototype.bindDrag = function () {
		var self = this;
		var start = null;

		this.viewport.addEventListener( 'pointerdown', function ( e ) {
			if ( ! self.isSlider() || e.button !== 0 || self.maxIndex() < 1 ) {
				return;
			}
			start = { x: e.clientX, y: e.clientY, id: e.pointerId, moved: false };
		} );

		this.viewport.addEventListener( 'pointermove', function ( e ) {
			if ( ! start || e.pointerId !== start.id ) {
				return;
			}
			var dx = e.clientX - start.x;
			var dy = e.clientY - start.y;
			if ( ! start.moved ) {
				if ( Math.abs( dx ) < 6 || Math.abs( dx ) < Math.abs( dy ) ) {
					if ( Math.abs( dy ) > 10 ) {
						start = null; // اسکرول عمودی صفحه
					}
					return;
				}
				start.moved = true;
				self.el.classList.add( 'is-dragging' );
				try {
					self.viewport.setPointerCapture( e.pointerId );
				} catch ( err ) {}
			}
			var base = self.rtl() ? self.tx : -self.tx;
			self.track.style.transform = 'translate3d(' + ( base + dx ) + 'px,0,0)';
		} );

		var end = function ( e ) {
			if ( ! start || e.pointerId !== start.id ) {
				return;
			}
			var dx = e.clientX - start.x;
			var moved = start.moved;
			start = null;
			self.el.classList.remove( 'is-dragging' );
			if ( ! moved ) {
				return;
			}
			self.dragged = true;
			setTimeout( function () {
				self.dragged = false;
			}, 50 );
			if ( Math.abs( dx ) > Math.min( 80, self.viewport.clientWidth * 0.12 ) ) {
				// RTL: کشیدن به راست = بعدی
				var forward = self.rtl() ? dx > 0 : dx < 0;
				var steps = Math.max( 1, Math.round( Math.abs( dx ) / ( self.viewport.clientWidth / self.d.pv ) ) );
				self.go( self.index + ( forward ? steps : -steps ) );
			} else {
				self.apply( true );
			}
		};

		this.viewport.addEventListener( 'pointerup', end );
		this.viewport.addEventListener( 'pointercancel', end );

		Array.prototype.forEach.call( this.track.querySelectorAll( 'img, a' ), function ( node ) {
			node.setAttribute( 'draggable', 'false' );
		} );
	};

	Showcase.prototype.play = function () {
		var ms = this.cfg.autoplay;
		var self = this;
		if ( ! ms || reduceMotion ) {
			return;
		}
		this.timer = setInterval( function () {
			if ( ! self.el.isConnected ) {
				self.stop();
				return;
			}
			if ( ! self.isSlider() || self.paused || self.focused || document.hidden || self.el.classList.contains( 'is-dragging' ) ) {
				return;
			}
			self.step( 1 );
		}, Math.max( 1500, ms ) );
	};

	Showcase.prototype.stop = function () {
		clearInterval( this.timer );
		window.removeEventListener( 'resize', this.onResize );
		if ( this.ro ) {
			this.ro.disconnect();
		}
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ps[data-tk-ps]' ), function ( el ) {
			if ( el.tektoShowcase ) {
				el.tektoShowcase.stop();
			}
			try {
				el.tektoShowcase = new Showcase( el );
			} catch ( e ) {}
		} );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-post-showcase.default', function ( $scope ) {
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

	window.addEventListener( 'load', function () {
		Array.prototype.forEach.call( document.querySelectorAll( '.tk-ps[data-tk-ps]' ), function ( el ) {
			if ( el.tektoShowcase && el.tektoShowcase.d ) {
				el.tektoShowcase.refresh();
			}
		} );
	} );

	window.tektoShowcase = { init: init, Showcase: Showcase };
}() );
