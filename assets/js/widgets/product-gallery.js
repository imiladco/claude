/**
 * گالری محصول — تصویر اصلی، بندانگشتی‌ها، نقطه‌ها و فلش‌ها همگام.
 *
 *  - کشیدن انگشت/موس (تصویر همراه انگشت می‌آید)، کیبورد (← →، Home/End)،
 *    فلش‌ها، بندانگشتی‌ها و نقطه‌ها.
 *  - راست‌به‌چپ: تصویر بعدی سمت چپ (کشیدن به راست = بعدی).
 *  - بندانگشتی فعال همیشه در دید؛ نقطه‌های پویا (دورترها کوچک‌تر).
 *  - محصول متغیر: با انتخاب گونه (وضعیت مشترک محصول) تصویر همان گونه؛
 *    اگر جزو گالری نیست جای تصویر اول می‌نشیند و با برداشتن انتخاب
 *    برمی‌گردد.
 *  - پخش خودکار اختیاری؛ با هاور، فوکوس، کشیدن یا پنهان بودن صفحه می‌ایستد.
 */
( function () {
	'use strict';

	function json( text, fallback ) {
		try {
			return JSON.parse( text ) || fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function Gallery( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-gl' ), {} );
		this.stage = root.querySelector( '.tk-gl__stage' );
		this.track = root.querySelector( '.tk-gl__track' );
		this.slides = Array.prototype.slice.call( root.querySelectorAll( '.tk-gl__slide' ) );
		this.thumbs = Array.prototype.slice.call( root.querySelectorAll( '.tk-gl__thumb' ) );
		this.dots = Array.prototype.slice.call( root.querySelectorAll( '.tk-gl__dot' ) );
		this.ttrack = root.querySelector( '.tk-gl__ttrack' );
		this.index = 0;
		this.swapped = null;
		this.byVariation = false;
		var dirEl = root.closest( '[dir]' );
		this.rtl = window.getComputedStyle( root ).direction === 'rtl' || ( dirEl ? dirEl.getAttribute( 'dir' ) === 'rtl' : document.documentElement.dir === 'rtl' );
		root.classList.toggle( 'is-dynamic', !! this.cfg.dynamic );
		root.classList.add( 'is-js' );
		if ( this.slides.length > 1 ) {
			this.bind();
			this.go( 0, true );
			this.autoplay();
		}
		this.sync();
	}

	Gallery.prototype.count = function () {
		return this.slides.length;
	};

	/** به تصویر i (چرخشی یا با سقف) */
	Gallery.prototype.go = function ( i, instant ) {
		var n = this.count();
		if ( this.cfg.loop ) {
			i = ( ( i % n ) + n ) % n;
		} else {
			i = Math.max( 0, Math.min( n - 1, i ) );
		}
		var root = this.root;
		this.index = i;
		if ( instant ) {
			root.classList.add( 'is-instant' );
		}
		this.track.style.transform = 'translate3d(' + ( this.rtl ? i * 100 : -i * 100 ) + '%,0,0)';
		this.slides.forEach( function ( s, j ) {
			s.classList.toggle( 'is-active', j === i );
			if ( j === i ) {
				s.removeAttribute( 'aria-hidden' );
			} else {
				s.setAttribute( 'aria-hidden', 'true' );
			}
		} );
		this.thumbs.forEach( function ( t, j ) {
			t.classList.toggle( 'is-active', j === i );
			if ( j === i ) {
				t.setAttribute( 'aria-current', 'true' );
			} else {
				t.removeAttribute( 'aria-current' );
			}
		} );
		this.dots.forEach( function ( d, j ) {
			d.classList.toggle( 'is-active', j === i );
			d.setAttribute( 'data-d', String( Math.min( 5, Math.abs( j - i ) ) ) );
			if ( j === i ) {
				d.setAttribute( 'aria-current', 'true' );
			} else {
				d.removeAttribute( 'aria-current' );
			}
		} );
		this.thumbScroll();
		this.edges();
		if ( instant ) {
			void this.track.offsetWidth;
			root.classList.remove( 'is-instant' );
		}
	};

	Gallery.prototype.next = function () {
		this.go( this.index + 1 );
	};

	Gallery.prototype.prev = function () {
		this.go( this.index - 1 );
	};

	/** فلش‌های لبه بدون چرخش غیرفعال */
	Gallery.prototype.edges = function () {
		if ( this.cfg.loop ) {
			return;
		}
		var i = this.index;
		var n = this.count();
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-gl__arrow--prev, .tk-gl__tarrow--prev' ), function ( b ) {
			b.disabled = i === 0;
		} );
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-gl__arrow--next, .tk-gl__tarrow--next' ), function ( b ) {
			b.disabled = i === n - 1;
		} );
	};

	/** بندانگشتی فعال در دید (پنجره‌ای به اندازهٔ «تعداد پیدا») */
	Gallery.prototype.thumbScroll = function () {
		if ( ! this.ttrack || ! this.thumbs.length ) {
			return;
		}
		var view = this.ttrack.parentNode;
		var first = this.thumbs[ 0 ];
		var step = first.offsetWidth + parseFloat( window.getComputedStyle( this.ttrack ).columnGap || window.getComputedStyle( this.ttrack ).gap || 0 );
		if ( ! step ) {
			return;
		}
		var visible = Math.max( 1, Math.round( ( view.clientWidth + step - first.offsetWidth ) / step ) );
		var maxStart = Math.max( 0, this.thumbs.length - visible );
		var start = this.tstart || 0;
		if ( this.index < start ) {
			start = this.index;
		} else if ( this.index > start + visible - 1 ) {
			start = this.index - visible + 1;
		}
		start = Math.max( 0, Math.min( maxStart, start ) );
		this.tstart = start;
		this.ttrack.style.transform = 'translate3d(' + ( this.rtl ? start * step : -start * step ) + 'px,0,0)';
	};

	Gallery.prototype.bind = function () {
		var self = this;
		var root = this.root;

		root.addEventListener( 'click', function ( e ) {
			var t = e.target;
			if ( t.closest( '.tk-gl__arrow--prev, .tk-gl__tarrow--prev' ) ) {
				self.prev();
			} else if ( t.closest( '.tk-gl__arrow--next, .tk-gl__tarrow--next' ) ) {
				self.next();
			} else if ( t.closest( '.tk-gl__thumb' ) ) {
				self.go( parseInt( t.closest( '.tk-gl__thumb' ).getAttribute( 'data-index' ), 10 ) || 0 );
			} else if ( t.closest( '.tk-gl__dot' ) ) {
				self.go( self.dots.indexOf( t.closest( '.tk-gl__dot' ) ) );
			}
		} );

		this.stage.addEventListener( 'keydown', function ( e ) {
			var fwd = self.rtl ? 'ArrowLeft' : 'ArrowRight';
			var back = self.rtl ? 'ArrowRight' : 'ArrowLeft';
			if ( e.key === fwd ) {
				self.next();
			} else if ( e.key === back ) {
				self.prev();
			} else if ( e.key === 'Home' ) {
				self.go( 0 );
			} else if ( e.key === 'End' ) {
				self.go( self.count() - 1 );
			} else {
				return;
			}
			e.preventDefault();
		} );

		this.drag();
		window.addEventListener( 'resize', function () {
			self.go( self.index, true );
		} );
	};

	/** کشیدن: تصویر همراه انگشت؛ رها کردن = بعدی/قبلی یا برگشت */
	Gallery.prototype.drag = function () {
		var self = this;
		var stage = this.stage;
		var x0 = 0;
		var y0 = 0;
		var t0 = 0;
		var dx = 0;
		var active = false;
		var locked = false;

		stage.addEventListener( 'pointerdown', function ( e ) {
			if ( e.button !== 0 || e.target.closest( 'button' ) ) {
				return;
			}
			active = true;
			locked = false;
			x0 = e.clientX;
			y0 = e.clientY;
			t0 = Date.now();
			dx = 0;
		} );
		stage.addEventListener( 'pointermove', function ( e ) {
			if ( ! active ) {
				return;
			}
			var mx = e.clientX - x0;
			var my = e.clientY - y0;
			if ( ! locked ) {
				if ( Math.abs( mx ) < 6 && Math.abs( my ) < 6 ) {
					return;
				}
				if ( Math.abs( my ) > Math.abs( mx ) ) {
					active = false; // اسکرول عمودی صفحه
					return;
				}
				locked = true;
				self.root.classList.add( 'is-dragging' );
				self.stop();
				try {
					stage.setPointerCapture( e.pointerId );
				} catch ( err ) {}
			}
			dx = mx;
			if ( self.cfg.transition === 'fade' ) {
				return;
			}
			var w = stage.clientWidth || 1;
			var n = self.count();
			var atEdge = ! self.cfg.loop && ( ( self.index === 0 && ( self.rtl ? dx < 0 : dx > 0 ) ) || ( self.index === n - 1 && ( self.rtl ? dx > 0 : dx < 0 ) ) );
			var shown = atEdge ? dx / 3 : dx; // لبه: مقاومت
			var base = ( self.rtl ? 1 : -1 ) * self.index * w;
			self.track.style.transform = 'translate3d(' + ( base + shown ) + 'px,0,0)';
		} );
		var end = function () {
			if ( ! active ) {
				return;
			}
			active = false;
			if ( ! locked ) {
				return;
			}
			self.root.classList.remove( 'is-dragging' );
			var w = stage.clientWidth || 1;
			var fast = Math.abs( dx ) > 30 && Math.abs( dx ) / Math.max( 1, Date.now() - t0 ) > 0.4;
			if ( Math.abs( dx ) > w * 0.18 || fast ) {
				var forward = self.rtl ? dx > 0 : dx < 0;
				if ( forward ) {
					self.next();
				} else {
					self.prev();
				}
			} else {
				self.go( self.index );
			}
			self.autoplay();
		};
		stage.addEventListener( 'pointerup', end );
		stage.addEventListener( 'pointercancel', end );
		// کلیک بعد از کشیدن، کلیک حساب نشود
		stage.addEventListener( 'click', function ( e ) {
			if ( Math.abs( dx ) > 6 ) {
				e.preventDefault();
				e.stopPropagation();
				dx = 0;
			}
		}, true );
	};

	/* ---------- پخش خودکار ---------- */

	Gallery.prototype.autoplay = function () {
		var self = this;
		this.stop();
		if ( ! this.cfg.autoplay || this.paused ) {
			return;
		}
		this.timer = setInterval( function () {
			if ( ! document.hidden ) {
				self.next();
			}
		}, this.cfg.interval || 5000 );
		if ( ! this.pauseBound ) {
			this.pauseBound = true;
			var pause = function () {
				self.paused = true;
				self.stop();
			};
			var resume = function () {
				self.paused = false;
				self.autoplay();
			};
			this.root.addEventListener( 'pointerenter', pause );
			this.root.addEventListener( 'pointerleave', resume );
			this.root.addEventListener( 'focusin', pause );
			this.root.addEventListener( 'focusout', resume );
		}
	};

	Gallery.prototype.stop = function () {
		clearInterval( this.timer );
	};

	/* ---------- محصول متغیر: تصویر گونه ---------- */

	Gallery.prototype.sync = function () {
		var self = this;
		var id = this.cfg.product;
		if ( ! this.cfg.sync || ! id ) {
			return;
		}
		var attach = function ( store ) {
			if ( self.store || ! store ) {
				return;
			}
			self.store = store;
			store.on( function ( st, changed ) {
				if ( changed.indexOf( 'variation' ) > -1 ) {
					self.variation( st.variation );
				}
			} );
			if ( store.variation ) {
				self.variation( store.variation, true );
			}
		};
		attach( window.tektoProduct && window.tektoProduct.get( id ) );
		document.addEventListener( 'tekto:product-ready', function ( e ) {
			if ( e.detail && e.detail.id === id ) {
				attach( e.detail.store );
			}
		} );
	};

	Gallery.prototype.variation = function ( v, instant ) {
		var img = v && v.image;
		if ( ! img ) {
			// برداشتن انتخاب (یا گونهٔ بی‌تصویر): تصویر اصلی سر جایش
			this.restore();
			if ( this.byVariation && this.count() > 1 ) {
				this.go( 0, instant );
			}
			this.byVariation = false;
			return;
		}
		this.byVariation = true;
		for ( var i = 0; i < this.slides.length; i++ ) {
			if ( parseInt( this.slides[ i ].getAttribute( 'data-id' ), 10 ) === img.id ) {
				this.restore();
				if ( this.count() > 1 ) {
					this.go( i, instant );
				}
				return;
			}
		}
		// جزو گالری نیست: جای تصویر اول (مثل ووکامرس)
		this.swap( img );
		if ( this.count() > 1 ) {
			this.go( 0, instant );
		}
	};

	Gallery.prototype.swap = function ( img ) {
		var el = this.slides[ 0 ] && this.slides[ 0 ].querySelector( 'img' );
		var th = this.thumbs[ 0 ] && this.thumbs[ 0 ].querySelector( 'img' );
		if ( ! el ) {
			return;
		}
		if ( ! this.swapped ) {
			this.swapped = {
				src: el.getAttribute( 'src' ),
				srcset: el.getAttribute( 'srcset' ),
				sizes: el.getAttribute( 'sizes' ),
				thumb: th ? th.getAttribute( 'src' ) : null,
				thumbSet: th ? th.getAttribute( 'srcset' ) : null,
			};
		}
		this.setImg( el, img.src, img.srcset || '', null );
		if ( th ) {
			th.setAttribute( 'src', img.thumb || img.src );
			th.removeAttribute( 'srcset' );
		}
	};

	Gallery.prototype.restore = function () {
		if ( ! this.swapped ) {
			return;
		}
		var o = this.swapped;
		var el = this.slides[ 0 ].querySelector( 'img' );
		var th = this.thumbs[ 0 ] && this.thumbs[ 0 ].querySelector( 'img' );
		this.setImg( el, o.src, o.srcset, o.sizes );
		if ( th ) {
			th.setAttribute( 'src', o.thumb );
			if ( o.thumbSet ) {
				th.setAttribute( 'srcset', o.thumbSet );
			}
		}
		this.swapped = null;
	};

	/** تعویض تصویر با محو کوتاه (بعد از بار شدن، بی‌چشمک) */
	Gallery.prototype.setImg = function ( el, src, srcset, sizes ) {
		el.classList.add( 'is-swapping' );
		var show = function () {
			el.classList.remove( 'is-swapping' );
			el.removeEventListener( 'load', show );
		};
		el.addEventListener( 'load', show );
		if ( srcset ) {
			el.setAttribute( 'srcset', srcset );
		} else {
			el.removeAttribute( 'srcset' );
		}
		if ( sizes ) {
			el.setAttribute( 'sizes', sizes );
		}
		el.setAttribute( 'src', src );
		if ( el.complete ) {
			setTimeout( show, 30 );
		}
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-gl[data-tk-gl]' ) ? [ scope ] : scope.querySelectorAll( '.tk-gl[data-tk-gl]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoGallery ) {
				el.tektoGallery = new Gallery( el );
			}
		} );
	}

	window.tektoProductGallery = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-gallery.default', function ( $scope ) {
				if ( window.tektoProduct ) {
					window.tektoProduct.scan( $scope[ 0 ] );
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
}() );
