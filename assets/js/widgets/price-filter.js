/**
 * فیلتر قیمت — نوار دوسر ↔ خانه‌های «از/تا»، همگام با فهرست.
 *
 *  - کشیدن: مبلغ‌ها و خانه‌ها همان لحظه؛ درخواست با رها کردن (change).
 *  - تایپ: ارقام فارسی/عربی/لاتین و جداکننده پذیرفته می‌شود؛ با Enter یا
 *    ترک خانه اعمال، و مقدار به بازهٔ مجاز و ترتیب درست برمی‌گردد.
 *  - مقدار برابر دو سرِ نوار = بدون فیلتر (پارامتر حذف، نشانی تمیز).
 *  - min_price/max_price به واحد فروشگاه (نمایش × واحد)؛ صفحه به ۱.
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

	function format( n, persian ) {
		var parts = String( Math.round( n * 10 ) / 10 ).split( '.' );
		var s = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, persian ? '٬' : ',' ) + ( parts[ 1 ] ? '.' + parts[ 1 ] : '' );
		return persian ? s.replace( /\d/g, function ( d ) {
			return FA.charAt( +d );
		} ) : s;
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
		this.slider = form.querySelector( '.tk-pr__slider' );
		this.min = form.querySelector( '.tk-pr__thumb--min' );
		this.max = form.querySelector( '.tk-pr__thumb--max' );
		this.inMin = form.querySelector( '.tk-pr__input--min' );
		this.inMax = form.querySelector( '.tk-pr__input--max' );
		this.lo = this.min ? +this.min.value : ( parse( this.inMin && this.inMin.value ) || this.cfg.min );
		this.hi = this.max ? +this.max.value : ( parse( this.inMax && this.inMax.value ) || this.cfg.max );
		this.timer = 0;
		form.classList.add( 'is-js' );
		this.setup();
		this.bind();
	}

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
				self.changed();
			} );
			range.addEventListener( 'pointerdown', function () {
				self.min.classList.toggle( 'is-top', range === self.min );
				self.max.classList.toggle( 'is-top', range === self.max );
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
					var v = ( parse( input.value ) || 0 ) + ( e.key === 'ArrowUp' ? 1 : -1 ) * ( self.cfg.step || 1 );
					input.value = format( Math.max( self.cfg.min, Math.min( self.cfg.max, v ) ), self.cfg.persian );
					self.fromInput( input, false );
				}
			} );
			input.addEventListener( 'input', function () {
				// فقط عدد و جداکننده؛ مکان‌نما سر جایش
				var clean = input.value.replace( /[^0-9۰-۹٠-٩٬,.٫]/g, '' );
				if ( clean !== input.value ) {
					input.value = clean;
				}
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

	Price.prototype.fromSlider = function ( range ) {
		var step = this.cfg.step || 1;
		var lo = +this.min.value;
		var hi = +this.max.value;
		// دو دستگیره از هم رد نشوند (حداقل یک گام فاصله)
		if ( lo > hi - step ) {
			if ( range === this.min ) {
				lo = Math.max( this.cfg.min, hi - step );
				this.min.value = lo;
			} else {
				hi = Math.min( this.cfg.max, lo + step );
				this.max.value = hi;
			}
		}
		this.set( lo, hi, true );
	};

	Price.prototype.fromInput = function ( input, commit ) {
		var v = parse( input.value );
		var lo = this.lo;
		var hi = this.hi;
		if ( input === this.inMin ) {
			lo = v === null ? this.cfg.min : v;
		} else {
			hi = v === null ? this.cfg.max : v;
		}
		lo = Math.max( this.cfg.min, Math.min( this.cfg.max, lo ) );
		hi = Math.max( this.cfg.min, Math.min( this.cfg.max, hi ) );
		if ( lo > hi ) {
			var t = lo;
			lo = hi;
			hi = t;
		}
		var changed = lo !== this.lo || hi !== this.hi;
		this.set( lo, hi, false );
		if ( commit && changed ) {
			this.changed();
		}
	};

	/** وضعیت ← نوار، مبلغ‌ها، خانه‌ها */
	Price.prototype.set = function ( lo, hi, fromSlider ) {
		this.lo = lo;
		this.hi = hi;
		var span = ( this.cfg.max - this.cfg.min ) || 1;
		if ( this.slider ) {
			this.slider.style.setProperty( '--tk-lo', ( ( lo - this.cfg.min ) / span * 100 ) + '%' );
			this.slider.style.setProperty( '--tk-hi', ( ( hi - this.cfg.min ) / span * 100 ) + '%' );
			if ( ! fromSlider ) {
				this.min.value = lo;
				this.max.value = hi;
			}
			this.min.setAttribute( 'aria-valuetext', format( lo, this.cfg.persian ) + ' ' + this.cfg.suffix );
			this.max.setAttribute( 'aria-valuetext', format( hi, this.cfg.persian ) + ' ' + this.cfg.suffix );
		}
		var loL = this.form.querySelector( '.tk-pr__lo' );
		var hiL = this.form.querySelector( '.tk-pr__hi' );
		if ( loL ) {
			loL.textContent = format( lo, this.cfg.persian ) + ' ' + this.cfg.suffix;
		}
		if ( hiL ) {
			hiL.textContent = format( hi, this.cfg.persian ) + ' ' + this.cfg.suffix;
		}
		if ( this.inMin && document.activeElement !== this.inMin ) {
			this.inMin.value = format( lo, this.cfg.persian );
		}
		if ( this.inMax && document.activeElement !== this.inMax ) {
			this.inMax.value = format( hi, this.cfg.persian );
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

	Price.prototype.params = function () {
		var unit = this.cfg.unit || 1;
		return {
			min_price: this.lo > this.cfg.min ? Math.round( this.lo * unit ) : null,
			max_price: this.hi < this.cfg.max ? Math.round( this.hi * unit ) : null,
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

	window.tektoPriceFilter = { init: init, parse: parse, format: format };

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
