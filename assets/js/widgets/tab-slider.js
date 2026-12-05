/**
 * ویجت اسلایدر تب‌دار — موتور اسلاید.
 *
 * اسلایدها در یک خانهٔ گرید روی هم‌اند و جابه‌جایی فقط چند کلاس است:
 *   is-active (دیده) · is-entering / is-leaving (انیمیشن ورود و خروج در
 *   CSS) · is-fresh (ورود پله‌ای محتوا، تا جابه‌جایی بعدی می‌ماند)
 * جهت حرکت با --tk-ts-x روی track (۱ = ورود از راست) که RTL را هم در نظر
 * می‌گیرد.
 *
 * پخش خودکار: ساعت span.tk-ts__clock یک انیمیشن CSS به طول «ماندن روی هر
 * اسلاید» است؛ پایانش = اسلاید بعد. حلقهٔ تب و نقطهٔ فعال همان‌قدر طول
 * می‌کشند، پس توقف (هاور، فوکوس، بیرون از دید، تب پنهان مرورگر، کشیدن) فقط
 * کلاس is-paused است و همه با هم می‌ایستند و ادامه می‌دهند.
 *
 * دسترس‌پذیری: الگوی تب WAI-ARIA (فلش‌ها، Home/End، فعال‌سازی خودکار)،
 * اسلایدهای پنهان inert و aria-hidden، توقف با فوکوس، و بدون پخش خودکار
 * برای «کاهش حرکت».
 */
( function () {
	'use strict';

	var reduced = function () {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	};

	var editing = function () {
		var EF = window.elementorFrontend;
		return !! ( EF && EF.isEditMode && EF.isEditMode() );
	};

	/** فرزندان مستقیم با یک کلاس — تا اسلایدر تودرتو داخل اسلاید قاطی نشود */
	function kids( parent, cls ) {
		if ( ! parent ) {
			return [];
		}
		return Array.prototype.filter.call( parent.children, function ( el ) {
			return el.classList.contains( cls );
		} );
	}

	function child( parent, cls ) {
		return kids( parent, cls )[ 0 ] || null;
	}

	function Slider( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-ts' ) || '{}' );
		this.off = [];
		this.reasons = {};
		this.timer = 0;
		this.drag = null;

		var stage = child( el, 'tk-ts__stage' );
		var viewport = child( stage, 'tk-ts__viewport' );
		var arrows = child( stage, 'tk-ts__arrows' );

		this.wrap = child( el, 'tk-ts__tabs-wrap' );
		this.list = child( this.wrap, 'tk-ts__tabs' );
		this.tabs = kids( this.list, 'tk-ts__tab' );
		this.viewport = viewport;
		this.track = child( viewport, 'tk-ts__track' );
		this.slides = kids( this.track, 'tk-ts__slide' );
		this.dots = kids( child( el, 'tk-ts__dots' ), 'tk-ts__dot' );
		this.prev = arrows ? arrows.querySelector( '.tk-ts__arrow--prev' ) : null;
		this.next = arrows ? arrows.querySelector( '.tk-ts__arrow--next' ) : null;
		this.clock = child( el, 'tk-ts__clock' );
		this.ink = child( this.list, 'tk-ts__ink' );
		this.n = this.slides.length;

		if ( ! this.n ) {
			return;
		}

		var cur = this.slides.findIndex( function ( s ) {
			return s.classList.contains( 'is-active' );
		} );
		this.cur = cur > -1 ? cur : 0;
		this.auto = !! this.cfg.autoplay && this.n > 1 && ! reduced() && ! editing() && !! this.clock;
		el.classList.toggle( 'has-autoplay', this.auto );

		this.slides.forEach( function ( s, i ) {
			this.hide( s, i !== this.cur );
		}, this );
		this.bind();
		this.updateTabs();
		this.center( false );
		this.placeInk();
		this.updateArrows();
		this.start();
	}

	Slider.prototype.on = function ( target, type, fn, opts ) {
		if ( ! target ) {
			return;
		}
		target.addEventListener( type, fn, opts || false );
		this.off.push( function () {
			target.removeEventListener( type, fn, opts || false );
		} );
	};

	Slider.prototype.rtl = function () {
		var dir = window.getComputedStyle( this.el ).direction;
		if ( dir ) {
			return dir === 'rtl';
		}
		var host = this.el.closest( '[dir]' );
		return !! host && host.getAttribute( 'dir' ) === 'rtl';
	};

	Slider.prototype.hide = function ( slide, hidden ) {
		if ( hidden ) {
			slide.setAttribute( 'aria-hidden', 'true' );
			slide.inert = true;
		} else {
			slide.removeAttribute( 'aria-hidden' );
			slide.inert = false;
		}
	};

	/* ---------------- رویدادها ---------------- */

	Slider.prototype.bind = function () {
		var self = this;

		this.tabs.forEach( function ( tab, i ) {
			self.on( tab, 'click', function () {
				self.go( i );
			} );
		} );
		this.on( this.list, 'keydown', function ( e ) {
			self.key( e );
		} );
		this.dots.forEach( function ( dot, i ) {
			self.on( dot, 'click', function () {
				self.go( i );
			} );
		} );
		this.on( this.prev, 'click', function () {
			self.pulse( self.prev );
			self.step( -1 );
		} );
		this.on( this.next, 'click', function () {
			self.pulse( self.next );
			self.step( 1 );
		} );

		// ساعت: فقط پایان انیمیشن خودش (نه انیمیشن‌های فرزندان که بالا می‌آیند)
		this.on( this.clock, 'animationend', function ( e ) {
			if ( e.target === self.clock && self.auto ) {
				self.step( 1, true );
			}
		} );

		if ( this.cfg.pause ) {
			this.on( this.el, 'mouseenter', function () {
				self.pause( 'hover' );
			} );
			this.on( this.el, 'mouseleave', function () {
				self.resume( 'hover' );
			} );
		}
		// فقط فوکوس کیبورد؛ کلیک ماوس روی فلش نباید پخش را تا ابد نگه دارد
		this.on( this.el, 'focusin', function ( e ) {
			var keyboard = true;
			try {
				keyboard = e.target.matches( ':focus-visible' );
			} catch ( err ) {}
			if ( keyboard ) {
				self.pause( 'focus' );
			}
		} );
		this.on( this.el, 'focusout', function ( e ) {
			if ( ! e.relatedTarget || ! self.el.contains( e.relatedTarget ) ) {
				self.resume( 'focus' );
			}
		} );
		this.on( document, 'visibilitychange', function () {
			if ( document.hidden ) {
				self.pause( 'page' );
			} else {
				self.resume( 'page' );
			}
		} );

		if ( this.auto && 'IntersectionObserver' in window ) {
			this.io = new IntersectionObserver( function ( entries ) {
				var seen = entries[ entries.length - 1 ].isIntersecting;
				if ( seen ) {
					self.resume( 'view' );
				} else {
					self.pause( 'view' );
				}
			}, { threshold: 0.25 } );
			this.io.observe( this.el );
		}

		if ( this.list ) {
			this.on( this.list, 'scroll', function () {
				self.updateTabs();
			}, { passive: true } );
			if ( 'ResizeObserver' in window ) {
				this.ro = new ResizeObserver( function () {
					self.updateTabs();
					self.placeInk();
				} );
				this.ro.observe( this.list );
				// پهنای تب‌ها با بارگذاری فونت عوض می‌شود؛ خط زیرین باید دنبالش برود
				if ( this.ink ) {
					this.tabs.forEach( function ( tab ) {
						self.ro.observe( tab );
					} );
				}
			}
			if ( this.ink && document.fonts && document.fonts.ready ) {
				document.fonts.ready.then( function () {
					if ( self.ink ) {
						self.placeInk();
					}
				} );
			}
		}

		if ( this.cfg.swipe && this.n > 1 && this.viewport ) {
			this.on( this.viewport, 'pointerdown', function ( e ) {
				self.down( e );
			} );
			this.on( this.viewport, 'dragstart', function ( e ) {
				if ( e.target && e.target.tagName === 'IMG' ) {
					e.preventDefault();
				}
			} );
		}
	};

	/** الگوی تب: فلش‌ها (با RTL)، Home/End؛ فوکوس و اسلاید با هم جابه‌جا می‌شوند */
	Slider.prototype.key = function ( e ) {
		var i = this.tabs.indexOf( document.activeElement );
		if ( i < 0 ) {
			return;
		}
		var fwd = this.rtl() ? 'ArrowLeft' : 'ArrowRight';
		var back = this.rtl() ? 'ArrowRight' : 'ArrowLeft';
		var to = null;

		if ( e.key === fwd ) {
			to = ( i + 1 ) % this.n;
		} else if ( e.key === back ) {
			to = ( i - 1 + this.n ) % this.n;
		} else if ( e.key === 'Home' ) {
			to = 0;
		} else if ( e.key === 'End' ) {
			to = this.n - 1;
		}

		if ( null === to ) {
			return;
		}
		e.preventDefault();
		this.go( to );
		this.tabs[ to ].focus( { preventScroll: true } );
	};

	Slider.prototype.pulse = function ( btn ) {
		if ( ! btn ) {
			return;
		}
		btn.classList.remove( 'is-pulse' );
		void btn.offsetWidth; // eslint-disable-line no-void
		btn.classList.add( 'is-pulse' );
	};

	/* ---------------- جابه‌جایی ---------------- */

	/** یک قدم جلو/عقب؛ با چرخش یا ایستادن در لبه */
	Slider.prototype.step = function ( dir, fromClock ) {
		var to = this.cur + dir;
		if ( to < 0 || to >= this.n ) {
			if ( ! this.cfg.loop ) {
				return false;
			}
			to = ( to + this.n ) % this.n;
		}
		this.go( to, { dir: dir, clock: !! fromClock } );
		return true;
	};

	/**
	 * @param {number} to
	 * @param {{dir?:number, instant?:boolean}} [opts]
	 */
	Slider.prototype.go = function ( to, opts ) {
		opts = opts || {};
		to = Math.max( 0, Math.min( this.n - 1, parseInt( to, 10 ) || 0 ) );
		if ( to === this.cur ) {
			this.snapBack();
			return;
		}

		this.settle();

		var from = this.slides[ this.cur ];
		var next = this.slides[ to ];
		var dir = opts.dir || ( to > this.cur ? 1 : -1 );
		var x = dir * ( this.rtl() ? -1 : 1 );
		var animate = ! opts.instant && ! reduced();

		this.track.style.setProperty( '--tk-ts-x', String( x ) );
		// پرده: از سمتی که اسلاید می‌آید باز شود
		this.track.style.setProperty( '--tk-ts-cl', x > 0 ? '100%' : '0%' );
		this.track.style.setProperty( '--tk-ts-cr', x > 0 ? '0%' : '100%' );

		this.slides.forEach( function ( s ) {
			s.classList.remove( 'is-fresh' );
		} );

		from.classList.remove( 'is-active' );
		this.hide( from, true );
		next.classList.add( 'is-active', 'is-fresh' );
		this.hide( next, false );

		if ( animate ) {
			from.classList.add( 'is-leaving' );
			next.classList.add( 'is-entering' );
			var self = this;
			this.timer = window.setTimeout( function () {
				self.settle();
			}, ( parseInt( this.cfg.speed, 10 ) || 700 ) + 80 );
		} else {
			from.style.translate = '';
		}

		this.cur = to;
		this.mark();
		this.placeInk( animate );
		this.center( animate );
		this.updateArrows();
		this.start();

		this.el.dispatchEvent( new CustomEvent( 'tekto:slide', { bubbles: true, detail: { index: to, auto: !! opts.clock } } ) );
	};

	/** پایان انیمیشن جابه‌جایی (یا قطع آن با جابه‌جایی بعدی) */
	Slider.prototype.settle = function () {
		window.clearTimeout( this.timer );
		this.timer = 0;
		this.slides.forEach( function ( s ) {
			s.classList.remove( 'is-leaving', 'is-entering', 'is-snapping' );
			s.style.translate = '';
		} );
	};

	/** تب‌ها و نقطه‌ها هم‌گام با اسلاید فعال */
	Slider.prototype.mark = function () {
		var cur = this.cur;

		this.tabs.forEach( function ( tab, i ) {
			var on = i === cur;
			tab.classList.toggle( 'is-active', on );
			tab.classList.toggle( 'is-fresh', on );
			tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			tab.tabIndex = on ? 0 : -1;
		} );

		this.dots.forEach( function ( dot, i ) {
			var on = i === cur;
			dot.classList.toggle( 'is-active', on );
			if ( on ) {
				dot.setAttribute( 'aria-current', 'true' );
			} else {
				dot.removeAttribute( 'aria-current' );
			}
			dot.style.setProperty( '--d', String( Math.abs( i - cur ) ) );
		} );
	};

	/**
	 * خط زیرین تب‌های متنی: جای وسط و پهنای تب فعال (و متنش) را روی ردیف
	 * می‌نویسد؛ CSS با transition جابه‌جایش می‌کند. تا اولین بار جا نگرفته،
	 * خط خودِ تب فعال (::after) دیده می‌شود، پس پیش از اسکریپت هم درست است.
	 */
	Slider.prototype.placeInk = function ( moving ) {
		var tab = this.tabs[ this.cur ];
		if ( ! this.ink || ! tab ) {
			return;
		}
		var name = tab.querySelector( '.tk-ts__name' );
		var w = tab.offsetWidth;
		if ( ! w ) {
			return; // پنهان (display:none در این دستگاه)؛ ResizeObserver بعداً صدا می‌زند
		}
		// روی ریشه، تا «عرض خط = متن/تب» در کنترل‌ها (که روی ریشه است) ببیندشان
		var st = this.el.style;
		st.setProperty( '--tk-ts-ink-x', ( tab.offsetLeft + w / 2 ) + 'px' );
		st.setProperty( '--tk-ts-ink-tw', w + 'px' );
		st.setProperty( '--tk-ts-ink-nw', ( name ? name.offsetWidth : w ) + 'px' );

		if ( ! this.list.classList.contains( 'has-ink' ) ) {
			void this.ink.offsetWidth; // eslint-disable-line no-void
			this.list.classList.add( 'has-ink' );
			return;
		}
		if ( moving ) {
			this.ink.classList.remove( 'is-moving' );
			void this.ink.offsetWidth; // eslint-disable-line no-void
			this.ink.classList.add( 'is-moving' );
		}
	};

	Slider.prototype.updateArrows = function () {
		if ( this.cfg.loop ) {
			return;
		}
		if ( this.prev ) {
			this.prev.disabled = this.cur <= 0;
		}
		if ( this.next ) {
			this.next.disabled = this.cur >= this.n - 1;
		}
	};

	/* ---------------- ردیف تب‌ها ---------------- */

	Slider.prototype.updateTabs = function () {
		if ( ! this.list || ! this.wrap ) {
			return;
		}
		var max = Math.max( 0, this.list.scrollWidth - this.list.clientWidth );
		var from = Math.min( Math.abs( this.list.scrollLeft ), max );
		var scrollable = max > 1;
		var c = this.wrap.classList;

		c.toggle( 'is-scrollable', scrollable );
		c.toggle( 'is-at-start', ! scrollable || from <= 1 );
		c.toggle( 'is-at-end', ! scrollable || from >= max - 1 );
	};

	/** تب فعال وسط ردیف اسکرولی؛ فقط خود ردیف اسکرول می‌شود، نه صفحه */
	Slider.prototype.center = function ( smooth ) {
		var tab = this.tabs[ this.cur ];
		if ( ! tab || ! this.list || this.list.scrollWidth - this.list.clientWidth <= 1 ) {
			return;
		}
		var lr = this.list.getBoundingClientRect();
		var tr = tab.getBoundingClientRect();
		var delta = ( tr.left + tr.width / 2 ) - ( lr.left + lr.width / 2 );

		if ( Math.abs( delta ) < 2 ) {
			return;
		}
		if ( typeof this.list.scrollBy === 'function' ) {
			this.list.scrollBy( { left: delta, behavior: smooth && ! reduced() ? 'smooth' : 'auto' } );
		} else {
			this.list.scrollLeft += delta;
		}
	};

	/* ---------------- پخش خودکار ---------------- */

	/** ساعت از نو؛ حلقه و نقطهٔ فعال با کلاس is-active خودشان از نو شروع می‌شوند */
	Slider.prototype.start = function () {
		if ( ! this.auto ) {
			return;
		}
		if ( ! this.cfg.loop && this.cur >= this.n - 1 ) {
			this.clock.classList.remove( 'is-running' );
			return;
		}
		this.clock.classList.remove( 'is-running' );
		if ( this.ink ) {
			this.ink.classList.remove( 'is-running' );
		}
		void this.clock.offsetWidth; // eslint-disable-line no-void
		this.clock.classList.add( 'is-running' );
		if ( this.ink ) {
			this.ink.classList.add( 'is-running' );
		}
	};

	Slider.prototype.pause = function ( why ) {
		this.reasons[ why ] = true;
		this.el.classList.add( 'is-paused' );
	};

	Slider.prototype.resume = function ( why ) {
		delete this.reasons[ why ];
		if ( ! Object.keys( this.reasons ).length ) {
			this.el.classList.remove( 'is-paused' );
		}
	};

	/* ---------------- کشیدن ---------------- */

	Slider.prototype.down = function ( e ) {
		if ( e.button > 0 || ( e.pointerType === 'mouse' && ! this.cfg.mouse ) ) {
			return;
		}
		// کنترل‌های فرم و متن قابل ویرایش داخل اسلاید کشیدن را شروع نکنند
		if ( e.target.closest && e.target.closest( 'input, textarea, select, [contenteditable="true"]' ) ) {
			return;
		}
		var self = this;
		var d = this.drag = { id: e.pointerId, x: e.clientX, y: e.clientY, t: Date.now(), dx: 0, on: false, dead: false, w: this.viewport.clientWidth || 1 };

		var move = function ( ev ) {
			if ( ev.pointerId !== d.id || d.dead ) {
				return;
			}
			var dx = ev.clientX - d.x;
			var dy = ev.clientY - d.y;

			if ( ! d.on ) {
				if ( Math.abs( dy ) > 10 && Math.abs( dy ) > Math.abs( dx ) ) {
					d.dead = true; // اسکرول عمودی صفحه
					return;
				}
				if ( Math.abs( dx ) < 8 ) {
					return;
				}
				d.on = true;
				self.settle();
				self.pause( 'drag' );
				self.el.classList.add( 'is-dragging' );
				try {
					self.viewport.setPointerCapture( d.id );
				} catch ( err ) {}
			}

			d.dx = dx;
			// در لبهٔ بدون چرخش، کش‌آمدن کم (مقاومت)
			var dir = self.dirOf( dx );
			var free = self.cfg.loop || ( self.cur + dir >= 0 && self.cur + dir < self.n );
			var shift = free ? dx * 0.5 : dx * 0.16;
			self.slides[ self.cur ].style.translate = Math.round( shift ) + 'px 0';
			if ( ev.cancelable ) {
				ev.preventDefault();
			}
		};

		var up = function ( ev ) {
			if ( ev.pointerId !== d.id ) {
				return;
			}
			self.off = self.off.filter( function ( fn ) {
				return fn !== offMove && fn !== offUp && fn !== offCancel;
			} );
			offMove();
			offUp();
			offCancel();
			self.drag = null;
			self.el.classList.remove( 'is-dragging' );
			self.resume( 'drag' );

			if ( ! d.on ) {
				return;
			}
			// کلیک روی لینک بعد از کشیدن اجرا نشود
			var swallow = function ( ce ) {
				ce.preventDefault();
				ce.stopPropagation();
			};
			self.viewport.addEventListener( 'click', swallow, { capture: true, once: true } );
			window.setTimeout( function () {
				self.viewport.removeEventListener( 'click', swallow, { capture: true } );
			}, 0 );

			var speed = Math.abs( d.dx ) / Math.max( 1, Date.now() - d.t );
			var far = Math.abs( d.dx ) > Math.min( 90, d.w * 0.18 );
			if ( ev.type !== 'pointercancel' && ( far || speed > 0.45 ) && self.step( self.dirOf( d.dx ) ) ) {
				return;
			}
			self.snapBack();
		};

		var offMove = function () {
			window.removeEventListener( 'pointermove', move );
		};
		var offUp = function () {
			window.removeEventListener( 'pointerup', up );
		};
		var offCancel = function () {
			window.removeEventListener( 'pointercancel', up );
		};

		window.addEventListener( 'pointermove', move, { passive: false } );
		window.addEventListener( 'pointerup', up );
		window.addEventListener( 'pointercancel', up );
		this.off.push( offMove, offUp, offCancel );
	};

	/** جهت منطقی از حرکت افقی انگشت: در راست‌به‌چپ کشیدن به راست = بعدی */
	Slider.prototype.dirOf = function ( dx ) {
		var physical = dx < 0 ? 1 : -1;
		return this.rtl() ? -physical : physical;
	};

	/** برگشت فنری اسلاید کشیده‌شده سر جایش */
	Slider.prototype.snapBack = function () {
		var s = this.slides[ this.cur ];
		if ( ! s || ! s.style.translate ) {
			return;
		}
		s.classList.add( 'is-snapping' );
		s.style.translate = '0px 0';
		window.setTimeout( function () {
			s.classList.remove( 'is-snapping' );
			s.style.translate = '';
		}, 400 );
	};

	Slider.prototype.destroy = function () {
		this.settle();
		this.off.forEach( function ( fn ) {
			fn();
		} );
		this.off = [];
		if ( this.io ) {
			this.io.disconnect();
		}
		if ( this.ro ) {
			this.ro.disconnect();
		}
		if ( this.clock ) {
			this.clock.classList.remove( 'is-running' );
		}
		if ( this.ink ) {
			this.ink.classList.remove( 'is-running', 'is-moving' );
		}
		this.el.classList.remove( 'is-paused', 'is-dragging' );
	};

	/* ---------------- راه‌اندازی ---------------- */

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var found = Array.prototype.slice.call( scope.querySelectorAll( '.tk-ts[data-tk-ts]' ) );
		if ( scope.matches && scope.matches( '.tk-ts[data-tk-ts]' ) ) {
			found.unshift( scope );
		}
		found.forEach( function ( el ) {
			if ( ! el.tektoTs ) {
				try {
					el.tektoTs = new Slider( el );
				} catch ( e ) {}
			}
		} );
	}

	/** ویجت‌هایی که همین موتور را دارند: اسلایدر تب‌دار و تب‌های متنی */
	var TYPES = [ 'tekto-tab-slider', 'tekto-text-tabs' ];

	/** اولین .tk-ts در ویجت = خودش (اسلایدر تودرتو داخل اسلایدها بعد از آن می‌آید) */
	function own( scope ) {
		return scope ? scope.querySelector( '.tk-ts[data-tk-ts]' ) : null;
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		var EF = window.elementorFrontend;
		if ( ! EF || ! EF.hooks ) {
			return;
		}

		var ready = function ( $scope ) {
			var el = own( $scope[ 0 ] );
			if ( el && el.tektoTs && editing() ) {
				el.tektoTs.destroy();
				el.tektoTs = null;
			}
			if ( el && ! el.tektoTs ) {
				try {
					el.tektoTs = new Slider( el );
				} catch ( e ) {}
			}
		};
		TYPES.forEach( function ( type ) {
			EF.hooks.addAction( 'frontend/element_ready/' + type + '.default', ready );
		} );

		// ویرایشگر: انتخاب ردیف اسلاید در پنل یا کانتینرش در ناوبر = همان اسلاید
		var Base = window.elementorModules && window.elementorModules.frontend && window.elementorModules.frontend.handlers && window.elementorModules.frontend.handlers.Base;
		if ( editing() && Base && EF.elementsHandler && typeof EF.elementsHandler.attachHandler === 'function' ) {
			var Handler = class extends Base {
				onInit() {
					super.onInit( ...arguments );
					// بعد از رندر دوباره (مثلاً افزودن اسلاید)، همان اسلاید انتخاب‌شده در پنل
					var index = parseInt( this.getEditSettings( 'activeItemIndex' ), 10 );
					var $el = this.$element;
					if ( index > 0 ) {
						window.setTimeout( function () {
							var el = own( $el[ 0 ] );
							if ( el && el.tektoTs ) {
								el.tektoTs.go( index - 1, { instant: true } );
							}
						}, 0 );
					}
				}

				onEditSettingsChange( name, value ) {
					if ( name !== 'activeItemIndex' ) {
						return;
					}
					var el = own( this.$element[ 0 ] );
					if ( el && el.tektoTs && value ) {
						el.tektoTs.go( value - 1 );
					}
				}
			};
			TYPES.forEach( function ( type ) {
				EF.elementsHandler.attachHandler( type, Handler );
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

	window.tektoTabSlider = { init: init, Slider: Slider };
}() );
