/**
 * تایمر تخفیف محصول — شمارش زنده، همگام با گونهٔ انتخاب‌شده.
 *
 *  - هر ثانیه از روی ساعت سرور (اختلاف ساعت دستگاه جبران می‌شود) دوباره
 *    حساب می‌شود؛ تب پس‌زمینه یا خواب دستگاه عقبش نمی‌اندازد.
 *  - رقمی که عوض می‌شود می‌غلتد.
 *  - محصول متغیر: با انتخاب گونه، پایان تخفیف همان گونه؛ گونهٔ بی‌تخفیف:
 *    تایمر نرم کنار می‌رود و با گونهٔ تخفیف‌دار برمی‌گردد.
 *  - خط قرمز: مسیرش روی حاشیهٔ واقعی کادر (همان گردی گوشه‌ها) ساخته
 *    می‌شود؛ «چرخش» دور کادر یا «پیشرفت» زمان باقی‌مانده در پایین کادر.
 */
( function () {
	'use strict';

	var SIZE = { days: 86400, hours: 3600, minutes: 60, seconds: 1 };
	var ORDER = [ 'days', 'hours', 'minutes', 'seconds' ];
	var FA = '۰۱۲۳۴۵۶۷۸۹';
	var timers = [];
	var clock = 0;

	function json( text, fallback ) {
		try {
			return JSON.parse( text ) || fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function pad( n, persian ) {
		var s = ( n < 10 ? '0' : '' ) + n;
		return persian ? s.replace( /\d/g, function ( d ) {
			return FA.charAt( +d );
		} ) : s;
	}

	/** همان Countdown::split: بزرگ‌ترین واحدِ نمایش داده‌شده همهٔ باقی را می‌گیرد */
	function split( sec, units ) {
		var out = {};
		var parent = 0;
		ORDER.forEach( function ( u ) {
			if ( units.indexOf( u ) === -1 ) {
				return;
			}
			out[ u ] = Math.floor( ( parent ? sec % parent : sec ) / SIZE[ u ] );
			parent = SIZE[ u ];
		} );
		return out;
	}

	function Timer( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-pt' ), {} );
		this.offset = this.cfg.now ? this.cfg.now * 1000 - Date.now() : 0;
		this.end = this.cfg.end || null;
		this.start = this.cfg.start || null;
		this.nums = {};
		var self = this;
		Array.prototype.forEach.call( root.querySelectorAll( '.tk-pt__unit' ), function ( u ) {
			self.nums[ u.getAttribute( 'data-unit' ) ] = u;
		} );
		this.path = root.querySelector( '.tk-pt__path' );
		this.svg = root.querySelector( '.tk-pt__line' );
		root.classList.toggle( 'tk-pt--zero', this.cfg.onEnd === 'zero' );
		this.visible = ! root.classList.contains( 'is-off' );
		this.draw();
		if ( window.ResizeObserver ) {
			new ResizeObserver( function () {
				self.draw();
			} ).observe( root );
		}
		this.sync();
		this.tick();
	}

	Timer.prototype.now = function () {
		return ( Date.now() + this.offset ) / 1000;
	};

	Timer.prototype.remaining = function () {
		return this.end ? Math.max( 0, Math.floor( this.end - this.now() ) ) : 0;
	};

	Timer.prototype.show = function ( on ) {
		var root = this.root;
		if ( on === this.visible ) {
			return;
		}
		this.visible = on;
		clearTimeout( this.hideTimer );
		if ( on ) {
			root.classList.remove( 'is-off', 'is-leaving' );
			root.classList.add( 'is-entering' );
			this.draw();
			setTimeout( function () {
				root.classList.remove( 'is-entering' );
			}, 500 );
		} else {
			root.classList.add( 'is-leaving' );
			this.hideTimer = setTimeout( function () {
				root.classList.add( 'is-off' );
				root.classList.remove( 'is-leaving' );
			}, 350 );
		}
	};

	Timer.prototype.tick = function () {
		if ( ! this.end ) {
			this.show( false );
			return;
		}
		var left = this.remaining();
		var ended = left <= 0;
		if ( ended && this.cfg.onEnd === 'hide' ) {
			this.show( false );
			return;
		}
		this.show( true );
		this.root.classList.toggle( 'is-ended', ended );
		var msg = this.root.querySelector( '.tk-pt__message' );
		if ( msg ) {
			msg.hidden = ! ( ended && this.cfg.onEnd === 'message' );
		}
		var parts = split( left, this.cfg.units || ORDER );
		var self = this;
		Object.keys( this.nums ).forEach( function ( u ) {
			var cell = self.nums[ u ];
			if ( u === 'days' && self.cfg.hideDays ) {
				var hide = ! parts.days;
				cell.hidden = hide;
				var sep = cell.nextElementSibling;
				if ( sep && sep.classList.contains( 'tk-pt__sep' ) ) {
					sep.hidden = hide;
				}
			}
			self.set( cell, pad( parts[ u ] || 0, self.cfg.persian ) );
		} );
		if ( this.cfg.line === 'progress' && ( ! this.lastDraw || Date.now() - this.lastDraw > 30000 ) ) {
			this.draw();
		}
	};

	/** رقم تازه با غلتیدن */
	Timer.prototype.set = function ( cell, text ) {
		var cur = cell.querySelector( '.tk-pt__num:not(.is-old)' );
		if ( ! cur || cur.textContent === text ) {
			return;
		}
		if ( ! this.cfg.roll ) {
			cur.textContent = text;
			return;
		}
		var next = document.createElement( 'span' );
		next.className = 'tk-pt__num is-new';
		next.textContent = text;
		cur.classList.add( 'is-old' );
		cell.appendChild( next );
		setTimeout( function () {
			if ( cur.parentNode ) {
				cur.parentNode.removeChild( cur );
			}
			next.classList.remove( 'is-new' );
		}, 420 );
	};

	/** مسیر خط روی حاشیهٔ واقعی کادر */
	Timer.prototype.draw = function () {
		if ( ! this.path || ! this.visible ) {
			return;
		}
		var root = this.root;
		var cs = window.getComputedStyle( root );
		var bw = parseFloat( cs.borderTopWidth ) || 0;
		var w = root.offsetWidth;
		var h = root.offsetHeight;
		if ( ! w || ! h ) {
			return;
		}
		var i = bw / 2;
		var r = Math.max( 0, Math.min( ( parseFloat( cs.borderTopLeftRadius ) || 0 ) - i, ( h - bw ) / 2, ( w - bw ) / 2 ) );
		this.svg.style.top = -bw + 'px';
		this.svg.style.left = -bw + 'px';
		this.svg.setAttribute( 'width', w );
		this.svg.setAttribute( 'height', h );
		this.svg.setAttribute( 'viewBox', '0 0 ' + w + ' ' + h );
		var x0 = i;
		var x1 = w - i;
		var y0 = i;
		var y1 = h - i;
		var d;
		if ( this.cfg.line === 'progress' ) {
			// پایین کادر، از راست (شروع) به چپ
			d = 'M' + ( x1 - r ) + ' ' + y1 + 'H' + ( x0 + r );
			this.path.setAttribute( 'd', d );
			var len = Math.max( 0, x1 - x0 - 2 * r );
			var start = this.start || ( this.end ? this.end - ( this.cfg.window || 7 ) * 86400 : 0 );
			var total = this.end && start ? this.end - start : 0;
			var frac = total > 0 ? Math.max( 0, Math.min( 1, ( this.end - this.now() ) / total ) ) : 0;
			this.path.style.strokeDasharray = ( len * frac ) + ' ' + ( len + 1 );
			this.lastDraw = Date.now();
			return;
		}
		// چرخش: کل حاشیه (پایین ← چپ ← بالا ← راست)
		d = 'M' + ( x1 - r ) + ' ' + y1 +
			'H' + ( x0 + r ) +
			'A' + r + ' ' + r + ' 0 0 1 ' + x0 + ' ' + ( y1 - r ) +
			'V' + ( y0 + r ) +
			'A' + r + ' ' + r + ' 0 0 1 ' + ( x0 + r ) + ' ' + y0 +
			'H' + ( x1 - r ) +
			'A' + r + ' ' + r + ' 0 0 1 ' + x1 + ' ' + ( y0 + r ) +
			'V' + ( y1 - r ) +
			'A' + r + ' ' + r + ' 0 0 1 ' + ( x1 - r ) + ' ' + y1 + 'Z';
		this.path.setAttribute( 'd', d );
		var perim = this.path.getTotalLength ? this.path.getTotalLength() : 2 * ( w + h );
		var n = this.cfg.segments === 2 ? 2 : 1;
		var seg = perim * ( this.cfg.length || 33 ) / 100 / n;
		this.path.style.strokeDasharray = seg + ' ' + ( perim / n - seg );
		root.style.setProperty( '--tk-pt-perim', perim + 'px' );
		root.style.setProperty( '--tk-pt-lap', ( this.cfg.lap || 6 ) + 's' );
		root.style.setProperty( '--tk-pt-laps', this.cfg.laps ? String( this.cfg.laps ) : 'infinite' );
	};

	/* ---------- محصول متغیر ---------- */

	Timer.prototype.sync = function () {
		var self = this;
		var id = this.cfg.product;
		if ( ! id ) {
			return;
		}
		var attach = function ( store ) {
			if ( self.store || ! store ) {
				return;
			}
			self.store = store;
			var apply = function ( st ) {
				var v = st.variation;
				var b = store.data.base || {};
				if ( v ) {
					self.end = v.sale_end || null;
					self.start = v.sale_start || null;
				} else if ( self.cfg.pick === 'latest' && b.sale_end_max ) {
					self.end = b.sale_end_max;
					self.start = b.sale_start_max || null;
				} else {
					self.end = b.sale_end || null;
					self.start = b.sale_start || null;
				}
				self.lastDraw = 0;
				self.tick();
				self.draw();
			};
			store.on( function ( st, changed ) {
				if ( changed.indexOf( 'variation' ) > -1 ) {
					apply( st );
				}
			} );
			if ( store.variation ) {
				apply( store.state() );
			}
		};
		attach( window.tektoProduct && window.tektoProduct.get( id ) );
		document.addEventListener( 'tekto:product-ready', function ( e ) {
			if ( e.detail && e.detail.id === id ) {
				attach( e.detail.store );
			}
		} );
	};

	/** یک ساعت سراسری، هم‌ترازِ مرز ثانیه */
	function start() {
		if ( clock ) {
			return;
		}
		// مرز ثانیه روی ساعتِ سرور (همهٔ تایمرهای یک صفحه یک اختلاف دارند)
		var delay = function () {
			var off = timers.length ? timers[ 0 ].offset : 0;
			return 1000 - ( ( ( Date.now() + off ) % 1000 ) + 1000 ) % 1000 + 5;
		};
		var run = function () {
			timers = timers.filter( function ( t ) {
				return t.root.isConnected;
			} );
			timers.forEach( function ( t ) {
				t.tick();
			} );
			clock = setTimeout( run, delay() );
		};
		clock = setTimeout( run, delay() );
	}

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-pt[data-tk-pt]' ) ? [ scope ] : scope.querySelectorAll( '.tk-pt[data-tk-pt]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoTimer ) {
				el.tektoTimer = new Timer( el );
				timers.push( el.tektoTimer );
			}
		} );
		if ( timers.length ) {
			start();
		}
	}

	window.tektoProductTimer = { init: init, split: split };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-timer.default', function ( $scope ) {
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
