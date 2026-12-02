/**
 * فیلتر قیمت — نوار دوسر ↔ خانه‌های «از/تا»، همگام با فهرست.
 *
 *  - کشیدن: مبلغ‌ها و خانه‌ها همان لحظه؛ درخواست با رها کردن (change).
 *  - تایپ: ارقام فارسی/عربی/لاتین و جداکننده پذیرفته می‌شود؛ با Enter یا
 *    ترک خانه اعمال، و مقدار به بازهٔ مجاز و ترتیب درست برمی‌گردد.
 *  - مقدار برابر دو سرِ نوار = بدون فیلتر (پارامتر حذف، نشانی تمیز).
 *  - نوار روی «موقعیت» ۰ تا ۱۰۰۰ کار می‌کند (خطی یا لگاریتمی) و مبلغ هر
 *    موقعیت به دقتِ متناسب با بزرگی خودش گرد می‌شود (۳۷۰ هزار، ۱۲٫۵ میلیون).
 *  - مبلغ‌ها با واحد خودشان: «۱۲ میلیون و ۸۰۰ هزار تومان» (همان Renderer::money).
 *  - min_price/max_price به واحد ذخیرهٔ فروشگاه (مبلغ ÷ ضریب)؛ صفحه به ۱.
 */
( function () {
	'use strict';

	var FA = '۰۱۲۳۴۵۶۷۸۹';

	function json( text, fallback ) {
		try {
			return JSON.parse( text ) || fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	var POS = 1000;

	/** عدد با جداکننده، حداکثر دو رقم اعشار (همان Renderer::number) */
	function format( n, persian ) {
		n = Math.round( n * 100 ) / 100;
		var parts = String( n ).split( '.' );
		var s = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, ',' ) + ( parts[ 1 ] ? ( persian ? '٫' : '.' ) + parts[ 1 ] : '' );
		return persian ? s.replace( /\d/g, function ( d ) {
			return FA.charAt( +d );
		} ) : s;
	}

	function nice( x ) {
		if ( x <= 0 ) {
			return 1;
		}
		var pow = Math.pow( 10, Math.floor( Math.log( x ) / Math.LN10 ) );
		var f = x / pow;
		return ( f <= 1.000001 ? 1 : ( f <= 2 ? 2 : ( f <= 5 ? 5 : 10 ) ) ) * pow;
	}

	/** دقت گرد کردن متناسب با بزرگی مبلغ (همان Config::grain) */
	function grain( m, step ) {
		return step > 0 ? step : Math.max( 0.01, nice( Math.abs( m ) / 50 ) );
	}

	/** مبلغ به شکل انتخابی (همان Renderer::money) */
	function money( m, cfg ) {
		var w = cfg.words || [ 'میلیارد', 'میلیون', 'هزار', 'و' ];
		var sizes = [ 1e9, 1e6, 1e3 ];
		var cur = cfg.currency ? ' ' + cfg.currency : '';
		var i;
		m = Math.max( 0, m );
		if ( cfg.mode === 'auto' && m >= 1000 ) {
			var parts = [];
			var rest = Math.round( m * 100 ) / 100;
			for ( i = 0; i < 3; i++ ) {
				var n = Math.floor( rest / sizes[ i ] + 1e-9 );
				if ( n > 0 ) {
					parts.push( format( n, cfg.persian ) + ' ' + w[ i ] );
					rest -= n * sizes[ i ];
				}
			}
			if ( rest >= 0.005 ) {
				parts.push( format( rest, cfg.persian ) );
			}
			return parts.join( ' ' + w[ 3 ] + ' ' ) + cur;
		}
		return format( m, cfg.persian ) + cur;
	}

	function parse( text ) {
		var s = String( text ).replace( /[۰-۹]/g, function ( d ) {
			return FA.indexOf( d );
		} ).replace( /[٠-٩]/g, function ( d ) {
			return '٠١٢٣٤٥٦٧٨٩'.indexOf( d );
		} ).replace( /[٬,\s]/g, '' ).replace( /٫/g, '.' );
		var n = parseFloat( s );
		return isFinite( n ) ? n : null;
	}

	function Price( form ) {
		this.form = form;
		this.cfg = json( form.getAttribute( 'data-tk-pr' ), {} );
		this.cfg.min = +this.cfg.min || 0;
		this.cfg.max = +this.cfg.max || 0;
		this.cfg.step = +this.cfg.step || 0;
		this.cfg.factor = +this.cfg.factor || 1;
		this.cfg.inUnit = +this.cfg.inUnit || 1;
		this.slider = form.querySelector( '.tk-pr__slider' );
		this.min = form.querySelector( '.tk-pr__thumb--min' );
		this.max = form.querySelector( '.tk-pr__thumb--max' );
		this.inMin = form.querySelector( '.tk-pr__input--min' );
		this.inMax = form.querySelector( '.tk-pr__input--max' );
		this.lo = isFinite( +this.cfg.lo ) && this.cfg.lo !== undefined ? +this.cfg.lo : this.fromBox( this.inMin, this.cfg.min );
		this.hi = isFinite( +this.cfg.hi ) && this.cfg.hi !== undefined ? +this.cfg.hi : this.fromBox( this.inMax, this.cfg.max );
		this.timer = 0;
		form.classList.add( 'is-js' );
		this.setup();
		this.bind();
	}

	/** موقعیت نوار → مبلغ (دو سر دقیق؛ میانه گرد شده به دقت خودش) */
	Price.prototype.value = function ( pos ) {
		var c = this.cfg;
		var t = Math.max( 0, Math.min( 1, pos / POS ) );
		if ( t <= 0 ) {
			return c.min;
		}
		if ( t >= 1 ) {
			return c.max;
		}
		var m = c.scale === 'log' ? c.min * Math.pow( c.max / c.min, t ) : c.min + ( c.max - c.min ) * t;
		return this.snap( m );
	};

	/** مبلغ → موقعیت نوار */
	Price.prototype.pos = function ( m ) {
		var c = this.cfg;
		m = Math.max( c.min, Math.min( c.max, m ) );
		var t = c.scale === 'log' ? Math.log( m / c.min ) / Math.log( c.max / c.min ) : ( m - c.min ) / ( ( c.max - c.min ) || 1 );
		return t * POS;
	};

	Price.prototype.snap = function ( m ) {
		var g = grain( m, this.cfg.step );
		var v = Math.round( Math.round( m / g ) * g * 100 ) / 100;
		return Math.max( this.cfg.min, Math.min( this.cfg.max, v ) );
	};

	/** مبلغ بعدی/قبلی روی شبکهٔ گرد (کلید جهت) */
	Price.prototype.nudge = function ( m, dir ) {
		var g = grain( m + ( dir < 0 ? -1e-6 : 0 ), this.cfg.step );
		var v = dir > 0 ? ( Math.floor( m / g + 1e-9 ) + 1 ) * g : ( Math.ceil( m / g - 1e-9 ) - 1 ) * g;
		return Math.max( this.cfg.min, Math.min( this.cfg.max, Math.round( v * 100 ) / 100 ) );
	};

	Price.prototype.box = function ( m ) {
		return format( m / this.cfg.inUnit, this.cfg.persian );
	};

	Price.prototype.fromBox = function ( input, fallback ) {
		var v = input ? parse( input.value ) : null;
		return v === null ? fallback : v * this.cfg.inUnit;
	};

	Price.prototype.setup = function () {
		var g = this.form.querySelector( '.tk-pf__group' );
		var saved = null;
		try {
			saved = this.cfg.remember ? window.sessionStorage.getItem( 'tk-pr:' + this.cfg.uid ) : null;
		} catch ( e ) {}
		var filtered = this.lo > this.cfg.min || this.hi < this.cfg.max;
		if ( saved && ! filtered ) {
			this.toggle( g, saved === 'open', true );
		} else if ( ! filtered && g.classList.contains( 'is-closed-mobile' ) && window.matchMedia && window.matchMedia( '(max-width: 767px)' ).matches ) {
			this.toggle( g, false, true );
		}
	};

	Price.prototype.bind = function () {
		var self = this;
		var form = this.form;

		form.addEventListener( 'click', function ( e ) {
			var head = e.target.closest( 'button.tk-pf__head' );
			if ( head ) {
				var g = head.closest( '.tk-pf__group' );
				self.toggle( g, ! g.classList.contains( 'is-open' ) );
			}
			var box = e.target.closest( '.tk-pr__box' );
			if ( box && e.target === box ) {
				box.querySelector( 'input' ).focus();
			}
		} );

		[ this.min, this.max ].forEach( function ( range ) {
			if ( ! range ) {
				return;
			}
			range.addEventListener( 'input', function () {
				self.fromSlider( range );
			} );
			range.addEventListener( 'change', function () {
				self.settle();
				self.changed();
			} );
			range.addEventListener( 'pointerdown', function () {
				self.min.classList.toggle( 'is-top', range === self.min );
				self.max.classList.toggle( 'is-top', range === self.max );
			} );
			// کلیدها: یک گام گرد روی مبلغ (نه یک‌هزارم نوار)؛ در راست‌به‌چپ جهت‌ها برعکس
			range.addEventListener( 'keydown', function ( e ) {
				var rtl = window.getComputedStyle && window.getComputedStyle( range ).direction === 'rtl';
				var up = { ArrowUp: 1, ArrowDown: -1, ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1, PageUp: 10, PageDown: -10 }[ e.key ];
				var isMin = range === self.min;
				var cur = isMin ? self.lo : self.hi;
				var next;
				if ( e.key === 'Home' || e.key === 'End' ) {
					next = e.key === 'Home' ? self.cfg.min : self.cfg.max;
				} else if ( up ) {
					next = Math.abs( up ) === 1 ? self.nudge( cur, up ) : self.value( self.pos( cur ) + up * POS / 100 );
				} else {
					return;
				}
				e.preventDefault();
				self.place( isMin ? next : self.lo, isMin ? self.hi : next, isMin );
				self.changed();
			} );
		} );

		[ this.inMin, this.inMax ].forEach( function ( input ) {
			if ( ! input ) {
				return;
			}
			input.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' ) {
					e.preventDefault();
					self.fromInput( input, true );
				} else if ( e.key === 'ArrowUp' || e.key === 'ArrowDown' ) {
					e.preventDefault();
					var cur = self.fromBox( input, input === self.inMin ? self.lo : self.hi );
					input.value = self.box( self.nudge( Math.max( self.cfg.min, Math.min( self.cfg.max, cur ) ), e.key === 'ArrowUp' ? 1 : -1 ) );
					self.fromInput( input, false );
				}
			} );
			input.addEventListener( 'input', function () {
				self.typing( input );
			} );
			input.addEventListener( 'blur', function () {
				self.fromInput( input, true );
			} );
			input.addEventListener( 'focus', function () {
				input.select();
			} );
		} );

		form.addEventListener( 'submit', function ( e ) {
			if ( editing() ) {
				e.preventDefault();
				return;
			}
			if ( self.canSync() ) {
				e.preventDefault();
				self.apply();
			}
		} );
	};

	Price.prototype.canSync = function () {
		return !! ( window.tektoLoop && window.fetch && window.URL && ! editing() );
	};

	Price.prototype.toggle = function ( g, open, silent ) {
		if ( ! g || g.classList.contains( 'is-static' ) ) {
			return;
		}
		if ( silent && g.classList.contains( 'is-open' ) !== open ) {
			// بازگرداندن حالت ذخیره‌شده: بی‌انیمیشن (کاربر نبیند که باز و بسته می‌شود)
			g.classList.add( 'is-instant' );
			var raf = window.requestAnimationFrame || function ( f ) {
				return setTimeout( f, 16 );
			};
			raf( function () {
				raf( function () {
					g.classList.remove( 'is-instant' );
				} );
			} );
		}
		g.classList.toggle( 'is-open', open );
		var head = g.querySelector( '.tk-pf__head' );
		if ( head && head.hasAttribute( 'aria-expanded' ) ) {
			head.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( ! silent && this.cfg.remember ) {
			try {
				window.sessionStorage.setItem( 'tk-pr:' + this.cfg.uid, open ? 'open' : 'closed' );
			} catch ( e ) {}
		}
	};

	/**
	 * هنگام تایپ: فقط عدد؛ جداکنندهٔ هزارگان همان لحظه و مکان‌نما سر جایش
	 * (بعد از همان تعداد رقم)؛ مبلغ زیر نوار با حروف («۱۲ میلیون و …») هم‌زمان.
	 */
	Price.prototype.typing = function ( input ) {
		var raw = input.value;
		var caret = typeof input.selectionStart === 'number' ? input.selectionStart : raw.length;
		var digitsBefore = raw.slice( 0, caret ).replace( /[^0-9۰-۹٠-٩.٫]/g, '' ).length;
		var clean = raw.replace( /[^0-9۰-۹٠-٩.٫]/g, '' );
		var n = parse( clean );
		var text = clean;
		if ( n !== null && ! /[.٫]$/.test( clean ) ) {
			text = format( n, this.cfg.persian );
		}
		if ( text !== raw ) {
			input.value = text;
			var pos = 0;
			var seen = 0;
			while ( pos < text.length && seen < digitsBefore ) {
				if ( /[0-9۰-۹.٫]/.test( text.charAt( pos ) ) ) {
					seen++;
				}
				pos++;
			}
			try {
				input.setSelectionRange( pos, pos );
			} catch ( e ) {}
		}
		var label = this.form.querySelector( input === this.inMin ? '.tk-pr__lo' : '.tk-pr__hi' );
		if ( label && n !== null ) {
			label.textContent = money( n * this.cfg.inUnit, this.cfg );
		}
	};

	Price.prototype.fromSlider = function ( range ) {
		var isMin = range === this.min;
		var pLo = +this.min.value;
		var pHi = +this.max.value;
		// دو دستگیره از هم رد نشوند
		if ( pLo > pHi ) {
			if ( isMin ) {
				pLo = pHi;
				this.min.value = pLo;
			} else {
				pHi = pLo;
				this.max.value = pHi;
			}
		}
		this.place( this.value( pLo ), this.value( pHi ), isMin, true );
	};

	/**
	 * مبلغ‌ها را بگذار؛ اگر به هم رسیدند، طرفِ در حال تغییر یک گام عقب می‌ایستد.
	 * $live: هنگام کشیدن دستگیره همان جای انگشت می‌ماند (جای گرد شده با settle).
	 */
	Price.prototype.place = function ( lo, hi, movingMin, live ) {
		var c = this.cfg;
		lo = Math.max( c.min, Math.min( c.max, lo ) );
		hi = Math.max( c.min, Math.min( c.max, hi ) );
		if ( lo >= hi ) {
			if ( movingMin ) {
				lo = Math.max( c.min, this.nudge( hi, -1 ) );
				hi = Math.max( hi, Math.min( c.max, this.nudge( lo, 1 ) ) );
			} else {
				hi = Math.min( c.max, this.nudge( lo, 1 ) );
				lo = Math.min( lo, Math.max( c.min, this.nudge( hi, -1 ) ) );
			}
		}
		this.set( lo, hi, !! live );
	};

	/** بعد از رها کردن: دستگیره‌ها روی جای دقیق مبلغ گرد شده */
	Price.prototype.settle = function () {
		this.set( this.lo, this.hi, false );
	};

	Price.prototype.fromInput = function ( input, commit ) {
		var lo = this.lo;
		var hi = this.hi;
		if ( input === this.inMin ) {
			lo = this.fromBox( input, this.cfg.min );
		} else {
			hi = this.fromBox( input, this.cfg.max );
		}
		lo = Math.max( this.cfg.min, Math.min( this.cfg.max, lo ) );
		hi = Math.max( this.cfg.min, Math.min( this.cfg.max, hi ) );
		if ( lo > hi ) {
			var t = lo;
			lo = hi;
			hi = t;
		}
		var changed = lo !== this.lo || hi !== this.hi;
		this.set( lo, hi, false, true );
		if ( commit && changed ) {
			this.changed();
		}
	};

	/** وضعیت ← نوار، مبلغ‌ها، خانه‌ها */
	Price.prototype.set = function ( lo, hi, live, boxes ) {
		this.lo = lo;
		this.hi = hi;
		var c = this.cfg;
		if ( this.slider ) {
			var pLo = live ? +this.min.value : this.pos( lo );
			var pHi = live ? +this.max.value : this.pos( hi );
			this.slider.style.setProperty( '--tk-lo', ( Math.round( pLo / POS * 1e5 ) / 1e3 ) + '%' );
			this.slider.style.setProperty( '--tk-hi', ( Math.round( pHi / POS * 1e5 ) / 1e3 ) + '%' );
			if ( ! live ) {
				this.min.value = pLo;
				this.max.value = pHi;
			}
			this.min.setAttribute( 'aria-valuetext', money( lo, c ) );
			this.max.setAttribute( 'aria-valuetext', money( hi, c ) );
		}
		var loL = this.form.querySelector( '.tk-pr__lo' );
		var hiL = this.form.querySelector( '.tk-pr__hi' );
		if ( loL ) {
			loL.textContent = money( lo, c );
		}
		if ( hiL ) {
			hiL.textContent = money( hi, c );
		}
		if ( this.inMin && ( boxes || document.activeElement !== this.inMin ) ) {
			this.inMin.value = this.box( lo );
		}
		if ( this.inMax && ( boxes || document.activeElement !== this.inMax ) ) {
			this.inMax.value = this.box( hi );
		}
	};

	Price.prototype.changed = function () {
		if ( this.cfg.apply !== 'button' ) {
			var self = this;
			clearTimeout( this.timer );
			this.timer = setTimeout( function () {
				self.apply();
			}, 250 );
		}
	};

	/** به واحد ذخیرهٔ فروشگاه (تومان ÷ ۱۰۰۰ برای «هزار تومان» ووکامرس فارسی) */
	Price.prototype.params = function () {
		var f = this.cfg.factor;
		var store = function ( m ) {
			return Math.round( m / f * 100 ) / 100;
		};
		return {
			min_price: this.lo > this.cfg.min ? store( this.lo ) : null,
			max_price: this.hi < this.cfg.max ? store( this.hi ) : null,
			tk_pmin: null,
			tk_pmax: null,
			tk_pu: null,
		};
	};

	Price.prototype.apply = function () {
		clearTimeout( this.timer );
		var params = this.params();
		if ( ! this.canSync() ) {
			var u = new URL( window.location.href );
			u.pathname = u.pathname.replace( /\/page\/\d+\/?$/, '/' );
			Object.keys( params ).forEach( function ( k ) {
				if ( params[ k ] === null ) {
					u.searchParams.delete( k );
				} else {
					u.searchParams.set( k, params[ k ] );
				}
			} );
			u.searchParams.delete( 'paged' );
			window.location.href = u.toString();
			return;
		}
		this.form.classList.add( 'is-busy' );
		window.tektoLoop.load( this.form, {
			query: this.cfg.query,
			target: this.cfg.target,
			direction: 'after',
			url: window.tektoLoop.url( params ),
			history: 'push',
		} );
	};

	/** بعد از تعویض با پاسخ سرور: باز/بسته بودن */
	Price.prototype.restore = function ( old ) {
		var g = this.form.querySelector( '.tk-pf__group' );
		var og = old.form.querySelector( '.tk-pf__group' );
		if ( g && og ) {
			this.toggle( g, og.classList.contains( 'is-open' ), true );
		}
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( 'form.tk-pr[data-tk-pr]' ) ? [ scope ] : scope.querySelectorAll( 'form.tk-pr[data-tk-pr]' );
		Array.prototype.forEach.call( nodes, function ( form ) {
			if ( ! form.tektoPrice ) {
				form.tektoPrice = new Price( form );
			}
		} );
	}

	document.addEventListener( 'tekto:swap', function ( e ) {
		var from = e.detail && e.detail.from;
		var to = e.detail && e.detail.to;
		var oldForm = from && ( from.matches && from.matches( 'form.tk-pr' ) ? from : from.querySelector && from.querySelector( 'form.tk-pr' ) );
		if ( ! oldForm || ! oldForm.tektoPrice ) {
			return;
		}
		init( to );
		var newForm = to.matches && to.matches( 'form.tk-pr' ) ? to : to.querySelector( 'form.tk-pr' );
		if ( newForm && newForm.tektoPrice ) {
			newForm.tektoPrice.restore( oldForm.tektoPrice );
		}
	} );

	window.tektoPriceFilter = { init: init, parse: parse, format: format, money: money, grain: grain };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-price-filter.default', function ( $scope ) {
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
