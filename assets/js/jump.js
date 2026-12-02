/**
 * پرش نرم به یک بخش همین صفحه: a[data-tk-jump="#reviews, .elementor-widget-…"]
 * (اولین موردی که در صفحه هست). زیر هدر چسبان و منوی بخش‌ها پنهان نمی‌ماند؛
 * اگر بخش نبود، لینک رفتار عادی دارد. مشترک ویجت‌های امتیاز، کارت مشخصات و…
 */
( function () {
	'use strict';

	if ( window.tektoJump ) {
		return;
	}

	function find( list ) {
		try {
			return list ? document.querySelector( list ) : null;
		} catch ( e ) {
			return null;
		}
	}

	/** ارتفاع چیزهای چسبیده به بالای صفحه (هدر، منوی بخش‌ها) */
	function topSpace() {
		var bottom = 0;
		if ( document.elementsFromPoint ) {
			[ window.innerWidth / 2, 20, window.innerWidth - 20 ].forEach( function ( x ) {
				( document.elementsFromPoint( x, 2 ) || [] ).forEach( function ( el ) {
					for ( var n = el; n && n !== document.body && n !== document.documentElement; n = n.parentElement ) {
						var pos = window.getComputedStyle( n ).position;
						if ( pos === 'fixed' || pos === 'sticky' ) {
							var r = n.getBoundingClientRect();
							if ( r.top <= 2 && r.height < window.innerHeight / 2 ) {
								bottom = Math.max( bottom, r.bottom );
							}
							return;
						}
					}
				} );
			} );
		}
		// منوی بخش‌ها پس از اسکرول ظاهر/چسبیده می‌شود
		var nav = document.querySelector( '.tk-sn:not([hidden]) .tk-sn__bar' );
		if ( nav ) {
			var m = window.getComputedStyle( nav.closest( '.tk-sn' ) ).getPropertyValue( '--tk-sn-mode' ).trim();
			if ( m === 'sticky' || m === 'appear' ) {
				bottom += nav.offsetHeight;
			}
		}
		return bottom;
	}

	function jump( el ) {
		var y = el.getBoundingClientRect().top + window.pageYOffset - topSpace() - 12;
		window.scrollTo( { top: Math.max( 0, y ), behavior: 'smooth' } );
		if ( ! el.hasAttribute( 'tabindex' ) ) {
			el.setAttribute( 'tabindex', '-1' );
		}
		setTimeout( function () {
			if ( el.focus ) {
				el.focus( { preventScroll: true } );
			}
		}, 500 );
	}

	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[data-tk-jump]' );
		if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey || e.button > 0 ) {
			return;
		}
		var el = find( a.getAttribute( 'data-tk-jump' ) );
		if ( ! el || a.contains( el ) ) {
			return;
		}
		e.preventDefault();
		jump( el );
	} );

	window.tektoJump = { to: jump, topSpace: topSpace };
}() );
