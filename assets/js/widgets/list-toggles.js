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
			input.closest( '.tk-lt__toggle' ).classList.toggle( 'is-on', input.checked );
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
