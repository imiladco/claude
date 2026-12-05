/**
 * توضیحات و محتوا — باز و بستهٔ «مشاهده بیشتر» با انیمیشن ارتفاع و محو، و
 * نقطه‌های کارت‌های ستونی جدول در موبایل. بدون جاوااسکریپت متن کامل (استایل
 * <noscript> هدر) و کارت‌ها با اسکرول دیده می‌شوند.
 */
( function () {
	'use strict';

	var reduced = function () {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	};

	/** مدت انیمیشن از CSS (--tk-ct-dur)؛ صفر = بی‌حرکت */
	var duration = function ( el ) {
		if ( reduced() ) {
			return 0;
		}
		var v = window.getComputedStyle( el ).getPropertyValue( '--tk-ct-dur' );
		var n = parseFloat( v ) || 0;
		return /ms/.test( v ) || n > 20 ? n : n * 1000;
	};

	/**
	 * باز و بسته: .tk-ct__clip پنجره است و .tk-ct__body هیچ‌وقت بریده
	 * نمی‌شود، پس ارتفاع واقعی متن همیشه offsetHeight بدنه است و
	 * ResizeObserver روی بدنه فقط با تغییر خود متن (تصویر، فونت، عرض) صدا
	 * می‌شود — نه با برش؛ حلقهٔ اندازه‌گیری ممکن نیست.
	 */
	function Collapse( el ) {
		this.el = el;
		this.clip = el.querySelector( '.tk-ct__clip' );
		this.body = el.querySelector( '.tk-ct__body' );
		this.bar = el.querySelector( '.tk-ct__more' );
		this.btn = el.querySelector( '.tk-ct__toggle' );
		this.label = this.btn && this.btn.querySelector( '.tk-ct__toggle-text' );
		this.cfg = {};
		this.timer = 0;
		try {
			this.cfg = JSON.parse( el.getAttribute( 'data-tk-ct' ) || '{}' );
		} catch ( e ) {}
		if ( ! this.clip || ! this.body || ! this.btn ) {
			return;
		}
		this.bind();
		this.measure();
		this.fromHash();
	}

	/**
	 * ارتفاع بسته به پیکسل (vh و… را مرورگر حل می‌کند). از یک عنصر کمکیِ
	 * نامرئی خوانده می‌شود تا وسط انیمیشن به استایل پنجره دست نخورد.
	 */
	Collapse.prototype.limit = function () {
		if ( ! this.probe ) {
			this.probe = document.createElement( 'span' );
			this.probe.className = 'tk-ct__probe';
			this.probe.setAttribute( 'aria-hidden', 'true' );
			this.el.appendChild( this.probe );
		}
		return parseFloat( window.getComputedStyle( this.probe ).maxHeight ) || 0;
	};

	/**
	 * بستن فقط وقتی ارزش دارد: بخش پنهان دست‌کم حدود دو خط (و ۱۲٪ ارتفاع
	 * بسته) باشد؛ وگرنه متن کامل و بی‌دکمه.
	 */
	Collapse.prototype.measure = function () {
		if ( this.el.classList.contains( 'is-open' ) ) {
			return;
		}
		var limit = this.limit();
		var line = parseFloat( window.getComputedStyle( this.body ).lineHeight ) || 28;
		var needs = limit > 0 && this.body.offsetHeight - limit > Math.max( line * 2, limit * 0.12 );
		this.el.classList.toggle( 'is-clamped', needs );
		this.el.classList.toggle( 'is-short', ! needs );
		if ( this.bar ) {
			this.bar.hidden = ! needs;
		}
	};

	Collapse.prototype.swapLabel = function ( text ) {
		if ( ! this.label || this.label.textContent === text ) {
			return;
		}
		this.label.textContent = text;
		this.label.classList.remove( 'is-swap' );
		void this.label.offsetWidth; // eslint-disable-line no-void
		this.label.classList.add( 'is-swap' );
	};

	/** @param {boolean} animate false = فوری (فهرست مطالب، #لینک، فوکوس) */
	Collapse.prototype.open = function ( animate ) {
		var el = this.el;
		var clip = this.clip;
		if ( el.classList.contains( 'is-open' ) || ! el.classList.contains( 'is-clamped' ) ) {
			return;
		}
		var ms = animate === false ? 0 : duration( el );
		clearTimeout( this.timer );
		clip.style.maxHeight = clip.offsetHeight + 'px';
		void clip.offsetHeight; // eslint-disable-line no-void
		el.classList.add( 'is-open' );
		this.btn.setAttribute( 'aria-expanded', 'true' );
		this.swapLabel( this.cfg.less || '' );

		var release = function () {
			clip.style.maxHeight = '';
		};
		if ( ms ) {
			clip.style.maxHeight = this.body.offsetHeight + 'px';
			this.timer = setTimeout( release, ms + 50 );
		} else {
			release();
		}

		if ( ! this.cfg.showLess && this.bar ) {
			var bar = this.bar;
			bar.classList.add( 'is-leaving' );
			setTimeout( function () {
				bar.hidden = true;
				bar.classList.remove( 'is-leaving' );
			}, ms ? 300 : 0 );
		}
	};

	Collapse.prototype.close = function () {
		var el = this.el;
		var clip = this.clip;
		if ( ! el.classList.contains( 'is-open' ) ) {
			return;
		}
		var ms = duration( el );
		clearTimeout( this.timer );
		// از ارتفاع فعلی به ارتفاع بسته (CSS)، نه پرش از none
		clip.style.maxHeight = clip.offsetHeight + 'px';
		void clip.offsetHeight; // eslint-disable-line no-void
		el.classList.remove( 'is-open' );
		this.btn.setAttribute( 'aria-expanded', 'false' );
		this.swapLabel( this.cfg.more || '' );
		clip.style.maxHeight = '';

		// اگر بالای متن از صفحه بیرون رفته، همراه بسته شدن به ابتدای آن برگرد
		var top = el.getBoundingClientRect().top;
		if ( top < 0 ) {
			window.scrollBy( { top: top - 80, behavior: ms ? 'smooth' : 'auto' } );
		}
	};

	/** هدف #نشانی داخل بخش پنهان است → فوری باز شود */
	Collapse.prototype.fromHash = function () {
		var id = '';
		try {
			id = decodeURIComponent( ( window.location.hash || '' ).slice( 1 ) );
		} catch ( e ) {}
		var t = id && document.getElementById( id );
		if ( t && this.body.contains( t ) ) {
			this.open( false );
		}
	};

	Collapse.prototype.bind = function () {
		var self = this;
		var el = this.el;

		this.btn.addEventListener( 'click', function () {
			if ( el.classList.contains( 'is-open' ) ) {
				self.close();
			} else {
				self.open( true );
			}
		} );

		// فوکوس صفحه‌کلید روی لینکی که زیر برش پنهان است → باز
		this.body.addEventListener( 'focusin', function ( e ) {
			if ( el.classList.contains( 'is-open' ) || ! el.classList.contains( 'is-clamped' ) ) {
				return;
			}
			// مرورگر برای رساندن فوکوس، داخل پنجرهٔ بریده اسکرول می‌کند؛ جای
			// عنصر نسبت به خود متن سنجیده می‌شود (مستقل از آن اسکرول) و اسکرول برمی‌گردد
			var at = e.target.getBoundingClientRect().bottom - self.body.getBoundingClientRect().top;
			self.clip.scrollTop = 0;
			if ( at > self.clip.clientHeight - 4 ) {
				self.open( false );
			}
		} );

		// فهرست مطالب (یا هر اسکریپتی) پیش از اسکرول به تیتر می‌خواهد دیده شود
		el.addEventListener( 'tekto:reveal', function () {
			self.open( false );
		} );

		window.addEventListener( 'hashchange', function () {
			self.fromHash();
		} );

		var again = function () {
			self.measure();
		};
		window.addEventListener( 'load', again );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( again ).observe( this.body );
		} else {
			window.addEventListener( 'resize', again );
		}
	};

	function setup( el ) {
		if ( ! el.tektoContent ) {
			el.tektoContent = new Collapse( el );
		}
	}

	/**
	 * کارت‌های ستونی جدول در موبایل: نقطه‌ها (یکی برای هر کارت)،
	 * فقط وقتی کارت‌ها دیده می‌شوند و از عرض بیرون می‌زنند.
	 */
	function cards( wrap ) {
		if ( wrap.tektoCards ) {
			return;
		}
		wrap.tektoCards = true;
		var box = wrap.querySelector( '.tk-ct__cards' );
		var dots = wrap.querySelector( '.tk-ct__dots' );
		if ( ! box || ! dots ) {
			return;
		}
		var items = Array.prototype.slice.call( box.children );

		// یک نقطه برای هر کارت (طرح)؛ نقطهٔ فعال از جای اسکرول
		var positions = function () {
			return items.length;
		};

		var active = function () {
			var n = dots.children.length;
			var max = box.scrollWidth - box.clientWidth;
			var pos = max > 0 ? Math.abs( box.scrollLeft ) / max : 0;
			var i = Math.round( pos * ( n - 1 ) );
			Array.prototype.forEach.call( dots.children, function ( d, k ) {
				d.classList.toggle( 'is-active', k === i );
			} );
		};

		var build = function () {
			var visible = box.offsetParent !== null && box.scrollWidth > box.clientWidth + 2;
			dots.hidden = ! visible;
			if ( ! visible ) {
				return;
			}
			var n = positions();
			if ( dots.children.length !== n ) {
				dots.innerHTML = '';
				for ( var k = 0; k < n; k++ ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'tk-ct__dot';
					b.tabIndex = -1;
					b.addEventListener( 'click', ( function ( idx ) {
						return function () {
							var target = items[ Math.min( idx, items.length - 1 ) ];
							var rtl = window.getComputedStyle( box ).direction === 'rtl';
							var left = rtl ? -( box.getBoundingClientRect().right - target.getBoundingClientRect().right - box.scrollLeft ) : target.offsetLeft - box.offsetLeft;
							box.scrollTo( { left: rtl ? Math.max( -( box.scrollWidth - box.clientWidth ), left ) : left, behavior: 'smooth' } );
						};
					}( k ) ) );
					dots.appendChild( b );
				}
			}
			active();
		};

		box.addEventListener( 'scroll', active, { passive: true } );
		window.addEventListener( 'resize', build );
		build();
	}

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ct[data-tk-ct]' ), setup );
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ct__tbl.has-cards' ), cards );
	}

	window.tektoContent = { init: init, Collapse: Collapse };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-content.default', function ( $scope ) {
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
