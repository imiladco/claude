/**
 * ویترین مقالات — اسلایدر سبک بدون وابستگی.
 *
 * دو حالت برای هر دستگاه:
 *  - spotlight: اسلاید فعال پهن‌تر و وسط است (کارت ویژه)، بقیه هم‌عرض
 *    (کارت معمولی). جابه‌جایی = تغییر عرض‌ها + جابه‌جایی نوار، هر دو با یک
 *    انیمیشن؛ مکان نهایی از روی عرض‌های نهایی حساب می‌شود (نه اندازه‌گیری
 *    وسط انیمیشن).
 *  - slider: n کارت در دید (اعشار مجاز)؛ آخرش خالی نمی‌ماند.
 * کشیدن با انگشت/ماوس، کلیک روی کارت کناری، فلش‌ها، نقطه‌ها، صفحه‌کلید
 * (فوکوس روی کارت دیگر آن را می‌آورد)، پخش خودکار با توقف.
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

		var active = this.all.findIndex( function ( s ) {
			return s.classList.contains( 'is-active' );
		} );
		this.index = active > -1 ? active : 0;
		this.el.style.setProperty( '--tk-ps-speed', ( this.cfg.speed >= 0 ? this.cfg.speed : 500 ) + 'ms' );

		this.bind();
		this.refresh( true );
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
		return list[ 0 ] || { mode: 'slider', pv: 1, gap: 16, center: 49 };
	};

	/** هندسهٔ نهایی برای اسلاید index */
	Showcase.prototype.geometry = function ( index ) {
		var d = this.d;
		var vw = this.viewport.clientWidth - 2 * this.pad();
		var n = this.slides.length;
		var gap = d.gap;

		if ( d.mode === 'spotlight' ) {
			var center = vw * d.center / 100;
			var side = ( vw - center - 2 * gap ) / 2;
			return { tx: index * ( side + gap ) + center / 2 - vw / 2, max: n - 1 };
		}

		var w = ( vw - gap * ( d.pv - 1 ) ) / d.pv;
		var maxTx = Math.max( 0, n * w + ( n - 1 ) * gap - vw );
		var step = w + gap;
		var max = step > 0 ? Math.ceil( maxTx / step - 0.01 ) : 0;
		return { tx: Math.min( index * step, maxTx ), max: Math.max( 0, max ) };
	};

	Showcase.prototype.pad = function () {
		return parseFloat( window.getComputedStyle( this.viewport ).paddingLeft ) || 0;
	};

	Showcase.prototype.maxIndex = function () {
		return this.isStatic() ? 0 : this.geometry( 0 ).max;
	};

	/**
	 * حالت چرخشی (ویژه وسط + برگشت به اول، حداقل ۳ مقاله): ترتیب نمایش با
	 * CSS order چرخانده می‌شود تا مقالهٔ فعال همیشه جای دوم باشد و دو طرفش
	 * کارت داشته باشد (هیچ‌وقت جای خالی). حرکت با FLIP: جای قبلی هر کارت
	 * اندازه گرفته و از همان‌جا به جای تازه می‌لغزد.
	 */
	/** «ویژه وسط» بدون چرخش: سه کارت ثابت، بدون هیچ حرکتی (طرح دسکتاپ) */
	Showcase.prototype.isStatic = function () {
		return this.d.mode === 'spotlight' && ! this.cfg.rotate;
	};

	Showcase.prototype.circular = function () {
		return this.d.mode === 'spotlight' && this.cfg.rotate && this.cfg.loop && this.slides.length >= 3;
	};

	Showcase.prototype.apply = function ( animate ) {
		var self = this;
		var circular = this.circular();
		var n = this.slides.length;
		var before = animate && circular ? this.slides.map( function ( s ) {
			return s.getBoundingClientRect().left;
		} ) : null;

		this.el.classList.toggle( 'is-circular', circular );
		this.el.classList.toggle( 'no-anim', ! animate || circular );

		this.all.forEach( function ( slide, i ) {
			slide.classList.toggle( 'is-active', i === self.index );
			slide.style.order = circular && i < n ? String( ( ( i - self.index + 1 ) % n + n ) % n ) : '';
			slide.style.transform = '';
		} );

		var g = circular ? { tx: this.geometry( 1 ).tx } : this.geometry( this.index );
		this.tx = g.tx;
		this.track.style.transform = 'translate3d(' + ( this.rtl() ? g.tx : -g.tx ) + 'px,0,0)';

		void this.track.offsetWidth;

		if ( before ) {
			var vw = this.viewport.clientWidth;
			this.slides.forEach( function ( slide, i ) {
				var delta = before[ i ] - slide.getBoundingClientRect().left;
				if ( ! delta ) {
					return;
				}
				if ( Math.abs( delta ) > vw * 0.6 ) {
					// کارتی که از یک سر به سر دیگر می‌رود: محو، نه عبور از زیر بقیه
					slide.classList.add( 'is-entering' );
					return;
				}
				slide.style.transform = 'translate3d(' + delta + 'px,0,0)';
			} );
			void this.track.offsetWidth;
			this.el.classList.remove( 'no-anim' );
			this.slides.forEach( function ( slide ) {
				slide.style.transform = '';
			} );
			clearTimeout( this.enterTimer );
			this.enterTimer = setTimeout( function () {
				self.slides.forEach( function ( slide ) {
					slide.classList.remove( 'is-entering' );
				} );
			}, ( this.cfg.speed >= 0 ? this.cfg.speed : 500 ) + 50 );
		} else {
			this.el.classList.remove( 'no-anim' );
		}

		this.updateNav();
	};

	Showcase.prototype.go = function ( index, animate ) {
		if ( this.isStatic() ) {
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
		var count = this.maxIndex() + 1;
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
		var none = max < 1;
		[ this.prev, this.next ].forEach( function ( b ) {
			if ( b ) {
				b.hidden = none;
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

	Showcase.prototype.refresh = function ( first ) {
		if ( ! this.el.isConnected ) {
			this.stop();
			return;
		}
		var d = this.device();
		var changed = ! this.d || this.d.mode !== d.mode || this.d.pv !== d.pv || this.d.count !== d.count;
		this.d = d;
		// هر دستگاه فقط به تعداد خودش (بقیه را CSS پنهان کرده)
		this.slides = d.count ? this.all.slice( 0, d.count ) : this.all;
		this.el.classList.toggle( 'is-spotlight', d.mode === 'spotlight' );
		this.el.classList.toggle( 'is-slider', d.mode === 'slider' );
		this.el.classList.toggle( 'is-static', this.isStatic() );
		this.el.classList.toggle( 'is-side-activate', d.mode === 'spotlight' && ! this.isStatic() && this.cfg.side !== 'link' );

		if ( first || changed ) {
			// اسلایدر از اول؛ ویژه وسط از نقطهٔ شروع تنظیمات
			var start = d.mode === 'spotlight' && ( this.cfg.start === 'second' || ! this.cfg.rotate ) && this.slides.length > 1 ? 1 : 0;
			this.index = first || changed ? start : this.index;
		}
		if ( ! this.isStatic() ) {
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

		// کلیک روی کارت کناری: آوردن به وسط به‌جای باز کردن لینک
		this.track.addEventListener( 'click', function ( e ) {
			if ( self.dragged ) {
				e.preventDefault();
				e.stopPropagation();
				self.dragged = false;
				return;
			}
			if ( self.d.mode !== 'spotlight' || self.isStatic() || self.cfg.side === 'link' ) {
				return;
			}
			var slide = e.target.closest && e.target.closest( '.tk-ps__slide' );
			if ( slide && ! slide.classList.contains( 'is-active' ) ) {
				e.preventDefault();
				e.stopPropagation();
				self.go( self.slides.indexOf( slide ) );
			}
		}, true );

		// صفحه‌کلید: فوکوس روی کارتی که دیده نمی‌شود آن را می‌آورد
		this.track.addEventListener( 'focusin', function ( e ) {
			var slide = e.target.closest && e.target.closest( '.tk-ps__slide' );
			if ( ! slide ) {
				return;
			}
			var i = self.slides.indexOf( slide );
			if ( self.isStatic() ) {
				return;
			}
			if ( self.d.mode === 'spotlight' ) {
				if ( i !== self.index ) {
					self.go( i );
				}
			} else if ( i < self.index || i >= self.index + Math.floor( self.d.pv ) ) {
				self.go( Math.min( i, self.maxIndex() ) );
			}
			self.viewport.scrollLeft = 0;
		} );

		this.viewport.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'ArrowLeft' && e.key !== 'ArrowRight' ) {
				return;
			}
			var forward = ( e.key === 'ArrowLeft' ) === self.rtl();
			self.step( forward ? 1 : -1 );
		} );

		if ( this.cfg.drag ) {
			this.bindDrag();
		}

		Array.prototype.forEach.call( this.track.querySelectorAll( 'img, a' ), function ( node ) {
			node.setAttribute( 'draggable', 'false' );
		} );

		this.onResize = function () {
			clearTimeout( self.resizeTimer );
			self.resizeTimer = setTimeout( function () {
				self.refresh( false );
			}, 120 );
		};
		window.addEventListener( 'resize', this.onResize );

		if ( this.cfg.pause ) {
			this.el.addEventListener( 'mouseenter', function () {
				self.paused = true;
			} );
			this.el.addEventListener( 'mouseleave', function () {
				self.paused = false;
			} );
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
			if ( e.button !== 0 || self.maxIndex() < 1 ) {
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
			var threshold = Math.min( 80, self.viewport.clientWidth * 0.12 );
			if ( Math.abs( dx ) > threshold ) {
				// RTL: کشیدن به راست = بعدی
				var forward = self.rtl() ? dx > 0 : dx < 0;
				var steps = self.d.mode === 'slider' ? Math.max( 1, Math.round( Math.abs( dx ) / ( self.viewport.clientWidth / self.d.pv ) ) ) : 1;
				self.go( self.index + ( forward ? steps : -steps ) );
			} else {
				self.apply( true );
			}
		};

		this.viewport.addEventListener( 'pointerup', end );
		this.viewport.addEventListener( 'pointercancel', end );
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
			if ( self.paused || self.focused || document.hidden || self.el.classList.contains( 'is-dragging' ) ) {
				return;
			}
			self.step( 1 );
		}, Math.max( 1500, ms ) );
	};

	Showcase.prototype.stop = function () {
		clearInterval( this.timer );
		window.removeEventListener( 'resize', this.onResize );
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

	// تصویرها و فونت‌ها ارتفاع را عوض می‌کنند ولی عرض‌ها نه؛ فقط پس از لود کامل یک بار دیگر
	window.addEventListener( 'load', function () {
		Array.prototype.forEach.call( document.querySelectorAll( '.tk-ps[data-tk-ps]' ), function ( el ) {
			if ( el.tektoShowcase && el.tektoShowcase.d ) {
				el.tektoShowcase.refresh( false );
			}
		} );
	} );

	window.tektoShowcase = { init: init, Showcase: Showcase };
}() );
