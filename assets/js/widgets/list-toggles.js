/**
 * سوییچ فیلتر و تعداد کالا — هر سوییچ همان لحظه فهرست را (بی‌رفرش) به‌روز
 * می‌کند؛ ویجت با پاسخ سرور جایگزین می‌شود تا تعداد هم تازه باشد.
 *
 *  - pf_stock / pf_sale / pf_featured = ۱ یا حذف.
 *  - سوییچ ترم (ارسال رایگان: pf_ship=شناسه): شناسه به پارامتر اضافه/از آن
 *    کم می‌شود (بقیهٔ انتخاب‌های همان پارامتر می‌مانند).
 *  - چند کلیک پشت‌سرهم: هر درخواست روی نشانیِ درخواست قبلی ساخته می‌شود
 *    (حتی اگر هنوز جواب نیامده) و درخواست قبلی لغو می‌شود.
 *  - بعد از تعویض، فوکوس کیبورد روی همان سوییچ می‌ماند.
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

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	/** نشانیِ آخرین درخواستِ هر فهرست (تا جوابش نیامده، پایهٔ کلیک بعدی) */
	var nextUrl = {};

	function Toggles( form ) {
		this.form = form;
		this.cfg = json( form.getAttribute( 'data-tk-lt' ), {} );
		form.classList.add( 'is-js' );
		this.bind();
	}

	Toggles.prototype.bind = function () {
		var self = this;
		this.form.addEventListener( 'change', function ( e ) {
			var input = e.target.closest( '.tk-lt__input' );
			if ( ! input ) {
				return;
			}
			var toggle = input.closest( '.tk-lt__toggle' );
			toggle.classList.toggle( 'is-on', input.checked );
			// انیمیشن کشسان/موج: هر بار از نو
			toggle.classList.remove( 'is-anim' );
			void toggle.offsetWidth;
			toggle.classList.add( 'is-anim' );
			clearTimeout( toggle.tektoAnim );
			toggle.tektoAnim = setTimeout( function () {
				toggle.classList.remove( 'is-anim' );
			}, 700 );
			if ( ! editing() ) {
				self.apply( input );
			}
		} );
		this.form.addEventListener( 'submit', function ( e ) {
			if ( editing() ) {
				e.preventDefault();
			}
		} );
	};

	/** مقدار تازهٔ پارامتر این سوییچ روی نشانی پایه */
	Toggles.prototype.value = function ( input, base ) {
		var v = input.value;
		if ( v === '1' ) {
			return input.checked ? '1' : null;
		}
		var current = new URL( base ).searchParams.get( input.getAttribute( 'data-param' ) ) || '';
		var ids = current.split( /[,.\s]+/ ).filter( function ( x ) {
			return x && x !== v;
		} );
		if ( input.checked ) {
			ids.push( v );
		}
		return ids.length ? ids.join( ',' ) : null;
	};

	Toggles.prototype.apply = function ( input ) {
		var key = this.cfg.query || 'archive';
		var base = nextUrl[ key ] || window.location.href;
		var params = {};
		params[ input.getAttribute( 'data-param' ) ] = this.value( input, base );

		if ( ! ( window.tektoLoop && window.fetch && window.URL ) ) {
			var u = new URL( base );
			u.pathname = u.pathname.replace( /\/page\/\d+\/?$/, '/' );
			u.searchParams.delete( 'paged' );
			Object.keys( params ).forEach( function ( k ) {
				if ( params[ k ] === null ) {
					u.searchParams.delete( k );
				} else {
					u.searchParams.set( k, params[ k ] );
				}
			} );
			window.location.href = u.toString();
			return;
		}
		var url = window.tektoLoop.url( params, base );
		nextUrl[ key ] = url;
		this.form.classList.add( 'is-busy' );
		window.tektoLoop.load( this.form, {
			query: key,
			target: this.cfg.target,
			direction: 'after',
			url: url,
			history: 'push',
		} );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( 'form.tk-lt[data-tk-lt]' ) ? [ scope ] : scope.querySelectorAll( 'form.tk-lt[data-tk-lt]' );
		Array.prototype.forEach.call( nodes, function ( form ) {
			if ( ! form.tektoToggles ) {
				form.tektoToggles = new Toggles( form );
			}
		} );
	}

	// نشانی واقعی صفحه عوض شد (پاسخ آمد / عقب و جلو): پایهٔ کلیک بعدی همان
	window.addEventListener( 'popstate', function () {
		nextUrl = {};
	} );

	// کدام سوییچ فوکوس کیبورد داشت (بعد از تعویض، گرهٔ قدیمی دیگر :focus ندارد)
	document.addEventListener( 'focusin', function ( e ) {
		var t = e.target.closest && e.target.closest( 'form.tk-lt .tk-lt__toggle' );
		if ( t ) {
			t.closest( 'form.tk-lt' ).tektoFocus = t.getAttribute( 'data-key' );
		}
	} );
	document.addEventListener( 'focusout', function ( e ) {
		var form = e.target.closest && e.target.closest( 'form.tk-lt' );
		// فقط وقتی کاربر واقعاً جای دیگری رفته؛ حذف گره (تعویض) relatedTarget ندارد
		if ( form && e.relatedTarget && ! form.contains( e.relatedTarget ) ) {
			form.tektoFocus = '';
		}
	} );

	document.addEventListener( 'tekto:swap', function ( e ) {
		var from = e.detail && e.detail.from;
		var to = e.detail && e.detail.to;
		Object.keys( nextUrl ).forEach( function ( k ) {
			if ( nextUrl[ k ] === window.location.href ) {
				delete nextUrl[ k ];
			}
		} );
		if ( ! from || ! to ) {
			return;
		}
		var oldForm = from.matches && from.matches( 'form.tk-lt' ) ? from : from.querySelector && from.querySelector( 'form.tk-lt' );
		if ( ! oldForm ) {
			return;
		}
		init( to );
		var newForm = to.matches && to.matches( 'form.tk-lt' ) ? to : to.querySelector( 'form.tk-lt' );
		var lost = ! document.activeElement || document.activeElement === document.body;
		if ( newForm && oldForm.tektoFocus && lost ) {
			var same = newForm.querySelector( '.tk-lt__toggle[data-key="' + oldForm.tektoFocus + '"] .tk-lt__input' );
			if ( same ) {
				newForm.tektoFocus = oldForm.tektoFocus;
				try {
					same.focus( { preventScroll: true } );
				} catch ( err ) {}
			}
		}
	} );

	/** وضعیت سوییچ‌ها: کلید و روشن/خاموش */
	function signature( form ) {
		return Array.prototype.map.call( form.querySelectorAll( '.tk-lt__toggle' ), function ( t ) {
			var i = t.querySelector( '.tk-lt__input' );
			return t.getAttribute( 'data-key' ) + ':' + ( i && i.checked ? 1 : 0 );
		} ).join( '|' );
	}

	/**
	 * پاسخ سرور همان وضعیت سوییچ‌ها را دارد: به‌جای جایگزینی کل ویجت فقط
	 * تعداد و پارامترهای پنهان عوض می‌شود — سوییچی که همین الان زده شده
	 * (حتی با پاسخ پیش‌بارگذاری‌شدهٔ آنی) انیمیشنش را تا آخر اجرا می‌کند.
	 */
	document.addEventListener( 'tekto:beforeswap', function ( e ) {
		var from = e.detail && e.detail.from;
		var to = e.detail && e.detail.to;
		var form = from && from.querySelector && from.querySelector( 'form.tk-lt' );
		var fresh = to && to.querySelector && to.querySelector( 'form.tk-lt' );
		if ( ! form || ! fresh || signature( form ) !== signature( fresh ) ) {
			return;
		}
		e.preventDefault();
		[ '.tk-lt__divider', '.tk-lt__count' ].forEach( function ( sel ) {
			var a = form.querySelector( sel );
			var b = fresh.querySelector( sel );
			if ( a && b ) {
				if ( a.innerHTML !== b.innerHTML ) {
					a.innerHTML = b.innerHTML;
					a.classList.remove( 'is-updated' );
					void a.offsetWidth;
					a.classList.add( 'is-updated' );
				}
			} else if ( a ) {
				a.parentNode.removeChild( a );
			} else if ( b ) {
				form.insertBefore( document.importNode( b, true ), form.querySelector( 'input[type="hidden"], .tk-lt__apply' ) );
			}
		} );
		Array.prototype.forEach.call( form.querySelectorAll( 'input[type="hidden"]' ), function ( h ) {
			h.parentNode.removeChild( h );
		} );
		var apply = form.querySelector( '.tk-lt__apply' );
		Array.prototype.forEach.call( fresh.querySelectorAll( 'input[type="hidden"]' ), function ( h ) {
			form.insertBefore( document.importNode( h, true ), apply );
		} );
		form.setAttribute( 'data-tk-lt', fresh.getAttribute( 'data-tk-lt' ) || '' );
		form.classList.remove( 'is-busy' );
		Object.keys( nextUrl ).forEach( function ( k ) {
			if ( nextUrl[ k ] === window.location.href ) {
				delete nextUrl[ k ];
			}
		} );
	} );

	window.tektoListToggles = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-list-toggles.default', function ( $scope ) {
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
