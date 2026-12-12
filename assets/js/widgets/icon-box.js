/**
 * باکس آیکون / باکس‌های آیکون — دو رفتار کوچک و اختیاری:
 *
 *  1. شمارش از صفر برای نوع «عدد» ([data-tk-count] = مدت به میلی‌ثانیه):
 *     وقتی عدد دیده شد (در اسکرول افقی هم، چون IntersectionObserver برش
 *     ظرف اسکرول را حساب می‌کند) از صفر تا خودش می‌شمارد. قالب عدد حفظ
 *     می‌شود: ارقام فارسی/لاتین، جداکنندهٔ هزارگان (۱۰.۰۰۰) و اعشار. HTML
 *     سرور همیشه عدد نهایی را دارد؛ بدون جاوااسکریپت، با «کاهش حرکت» یا
 *     بدون IntersectionObserver همان دیده می‌شود.
 *
 *  2. «اسکرول وسط‌چین» فهرست: CSS برای هر دستگاه --tk-ibs-start: middle
 *     می‌گذارد؛ این‌جا اگر فهرست واقعاً اسکرول می‌خورد، آیتم وسط را در مرکز
 *     می‌نشاند (طرح موبایل: کناری‌ها از لبه‌ها پیدا). بعد از اولین لمس کاربر
 *     دیگر جابه‌جا نمی‌کند.
 */
( function () {
	'use strict';

	var FA = '۰۱۲۳۴۵۶۷۸۹';
	var AR = '٠١٢٣٤٥٦٧٨٩';

	function latin( text ) {
		return String( text ).replace( /[۰-۹٠-٩]/g, function ( d ) {
			var i = FA.indexOf( d );
			return String( i > -1 ? i : AR.indexOf( d ) );
		} );
	}

	function persian( text ) {
		return String( text ).replace( /[0-9]/g, function ( d ) {
			return FA.charAt( +d );
		} );
	}

	/**
	 * الگوی قالب یک عدد نوشته‌شده: پیش/پس‌متن، ارقام و جای جداکننده‌ها
	 * (شمرده از راست). null یعنی رقمی ندارد.
	 */
	function pattern( text ) {
		var src = latin( text );
		var m = src.match( /^(\D*)([\d][\d\D]*\d|\d)(\D*)$/ );
		if ( ! m ) {
			return null;
		}
		var core = m[ 2 ];
		var digits = core.replace( /\D/g, '' );
		if ( digits.length > 15 ) {
			return null;
		}
		var seps = [];
		var seen = 0;
		for ( var i = core.length - 1; i >= 0; i-- ) {
			if ( /\d/.test( core.charAt( i ) ) ) {
				seen++;
			} else {
				seps.push( { at: seen, ch: core.charAt( i ) } );
			}
		}
		return {
			lead: m[ 1 ],
			trail: m[ 3 ],
			target: parseInt( digits, 10 ),
			width: digits.length,
			seps: seps,
			fa: /[۰-۹٠-٩]/.test( text ),
		};
	}

	/** عدد v با قالب p؛ جداکننده فقط وقتی رقمی سمت چپش هست */
	function format( p, v ) {
		var s = String( Math.max( 0, Math.round( v ) ) );
		// اعشار (جداکننده‌ای که بین ارقام سمت راستِ کمتر از ۳ رقم است) پهنای ثابت می‌خواهد: ۴٫۸ → ۰٫۰
		var fixed = p.seps.some( function ( x ) {
			return x.at > 0 && x.at < 3;
		} );
		if ( fixed ) {
			while ( s.length < p.width ) {
				s = '0' + s;
			}
		}
		var out = '';
		var count = 0;
		for ( var i = s.length - 1; i >= 0; i-- ) {
			out = s.charAt( i ) + out;
			count++;
			if ( i > 0 ) {
				for ( var k = 0; k < p.seps.length; k++ ) {
					if ( p.seps[ k ].at === count ) {
						out = p.seps[ k ].ch + out;
					}
				}
			}
		}
		out = p.lead + out + p.trail;
		return p.fa ? persian( out ) : out;
	}

	function reduced() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	/* ---------------- شمارش ---------------- */

	var observer = null;

	function run( stat ) {
		var num = stat.querySelector( '.tk-ib__num' );
		var p = stat.tektoCount;
		if ( ! num || ! p ) {
			return;
		}
		var duration = Math.max( 300, Math.min( 6000, parseInt( stat.getAttribute( 'data-tk-count' ), 10 ) || 1600 ) );
		var start = null;
		var raf = window.requestAnimationFrame || function ( fn ) {
			return window.setTimeout( function () {
				fn( Date.now() );
			}, 16 );
		};
		function step( now ) {
			if ( null === start ) {
				start = now;
			}
			var t = Math.min( 1, ( now - start ) / duration );
			var eased = 1 - Math.pow( 1 - t, 3 );
			num.textContent = t < 1 ? format( p, p.target * eased ) : p.final;
			if ( t < 1 ) {
				raf( step );
			} else {
				stat.classList.remove( 'is-counting' );
			}
		}
		stat.classList.add( 'is-counting' );
		raf( step );
	}

	function counter( stat ) {
		if ( stat.tektoCount !== undefined ) {
			return;
		}
		var num = stat.querySelector( '.tk-ib__num' );
		var p = num ? pattern( num.textContent ) : null;
		stat.tektoCount = p;
		if ( ! p || p.target === 0 || reduced() || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		p.final = num.textContent;
		// صفحه‌خوان همان عدد نهایی را می‌شنود، نه ارقام در حال تغییر
		num.setAttribute( 'aria-hidden', 'true' );
		stat.setAttribute( 'aria-label', stat.textContent );
		stat.setAttribute( 'role', 'text' );
		num.textContent = format( p, 0 );

		if ( ! observer ) {
			observer = new window.IntersectionObserver( function ( entries ) {
				entries.forEach( function ( e ) {
					if ( e.isIntersecting ) {
						observer.unobserve( e.target );
						run( e.target );
					}
				} );
			}, { threshold: 0.6 } );
		}
		observer.observe( stat );
	}

	/* ---------------- اسکرول وسط‌چین ---------------- */

	function middle( list ) {
		if ( list.tektoTouched || ! list.isConnected ) {
			return;
		}
		var start = window.getComputedStyle( list ).getPropertyValue( '--tk-ibs-start' ).trim();
		if ( 'middle' !== start || list.scrollWidth <= list.clientWidth + 1 ) {
			return;
		}
		var items = [];
		Array.prototype.forEach.call( list.children, function ( el ) {
			if ( el.classList.contains( 'tk-ibs__item' ) ) {
				items.push( el );
			}
		} );
		var item = items[ Math.floor( ( items.length - 1 ) / 2 ) ];
		if ( ! item ) {
			return;
		}
		var a = item.getBoundingClientRect();
		var b = list.getBoundingClientRect();
		// در RTL هم درست است: افزایش scrollLeft نما را به راست می‌برد
		var delta = ( a.left + a.width / 2 ) - ( b.left + b.width / 2 );
		if ( Math.abs( delta ) > 1 ) {
			list.scrollLeft += delta;
		}
	}

	function centred( list ) {
		if ( list.tektoCentred ) {
			middle( list );
			return;
		}
		list.tektoCentred = true;
		var touched = function () {
			list.tektoTouched = true;
		};
		[ 'pointerdown', 'touchstart', 'wheel', 'keydown' ].forEach( function ( type ) {
			list.addEventListener( type, touched, { passive: true } );
		} );
		middle( list );
	}

	/* ---------------- راه‌اندازی ---------------- */

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ib__stat[data-tk-count]' ), counter );
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-ibs' ), centred );
	}

	function refresh() {
		Array.prototype.forEach.call( document.querySelectorAll( '.tk-ibs' ), middle );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			[ 'tekto-icon-box', 'tekto-icon-boxes' ].forEach( function ( name ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + name + '.default', function ( $scope ) {
					init( $scope[ 0 ] );
				} );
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

	// تغییر دستگاه (چرخش، تغییر اندازه) و رسیدن فونت عرض‌ها را عوض می‌کند
	var timer = null;
	window.addEventListener( 'resize', function () {
		window.clearTimeout( timer );
		timer = window.setTimeout( refresh, 150 );
	} );
	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( refresh );
	}

	window.tektoIconBox = { init: init, pattern: pattern, format: format, middle: middle };
}() );
