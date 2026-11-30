/**
 * سربرگ فیلتر بلاگ ↔ Loop Grid المنتور.
 *
 * section-header.js با کلیک روی تب رویداد tekto:sync می‌فرستد (شناسه
 * loop-{Query ID}، فیلتر {term, url}). این اسکریپت همان نشانی را می‌گیرد
 * (سرور با پارامتر tkf_{id} کوئری همان لوپ گرید را فیلتر کرده)، لوپ گرید را
 * از پاسخ برمی‌دارد و جایگزین می‌کند، اسکریپت‌های المنتور را رویش اجرا می‌کند
 * و نشانی صفحه را به‌روز می‌کند. هر خطا = رفتن به همان نشانی (بدون جاوااسکریپت
 * هم همین کار می‌کند).
 */
( function () {
	'use strict';

	var GRIDS = '.elementor-widget-loop-grid, .elementor-widget-posts, .elementor-widget-archive-posts';
	var pending = {};

	function json( text, fallback ) {
		try {
			return JSON.parse( text );
		} catch ( e ) {
			return fallback;
		}
	}

	function headerFor( sync ) {
		var found = null;
		Array.prototype.forEach.call( document.querySelectorAll( '.tk-sh[data-tk-sh]' ), function ( el ) {
			var cfg = json( el.getAttribute( 'data-tk-sh' ), {} );
			if ( ! found && cfg.sync === sync && cfg.loop ) {
				found = { el: el, cfg: cfg };
			}
		} );
		return found;
	}

	/** لوپ گرید هدف: انتخابگر تنظیمات، وگرنه اولین لوپ گرید بعد از سربرگ */
	function gridFor( header ) {
		var sel = header.cfg.loop.target;
		var el = null;
		if ( sel ) {
			try {
				el = document.querySelector( sel );
			} catch ( e ) {
				el = null;
			}
			if ( el && ! el.matches( GRIDS ) ) {
				el = el.closest( GRIDS ) || el.querySelector( GRIDS ) || el;
			}
			return el;
		}
		var all = Array.prototype.slice.call( document.querySelectorAll( GRIDS ) );
		for ( var i = 0; i < all.length; i++ ) {
			// eslint-disable-next-line no-bitwise
			if ( header.el.compareDocumentPosition( all[ i ] ) & Node.DOCUMENT_POSITION_FOLLOWING ) {
				return all[ i ];
			}
		}
		return all[ 0 ] || null;
	}

	function done( sync, count ) {
		document.dispatchEvent( new CustomEvent( 'tekto:sync-loaded', { detail: { sync: sync, count: count } } ) );
	}

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	function load( header, url, sync ) {
		var grid = gridFor( header );
		var id = grid && grid.getAttribute( 'data-id' );

		if ( ! grid || ! id || ! window.fetch || ! window.DOMParser ) {
			window.location.href = url;
			return;
		}

		if ( pending[ sync ] && pending[ sync ].abort ) {
			pending[ sync ].abort();
		}
		var ctrl = window.AbortController ? new AbortController() : null;
		pending[ sync ] = ctrl;
		grid.classList.add( 'tk-loop-loading' );
		grid.setAttribute( 'aria-busy', 'true' );

		fetch( url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { 'X-Requested-With': 'tekto-loop-filter' } } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.text();
			} )
			.then( function ( html ) {
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var fresh = doc.querySelector( '.elementor-element[data-id="' + id + '"]' );
				if ( ! fresh ) {
					throw new Error( 'grid not found' );
				}
				var node = document.importNode( fresh, true );
				grid.replaceWith( node );
				node.classList.add( 'tk-loop-loaded' );
				setTimeout( function () {
					node.classList.remove( 'tk-loop-loaded' );
				}, 400 );

				// اسکریپت‌های المنتور (masonry، بارگذاری بیشتر، انیمیشن ورود…)
				var EF = window.elementorFrontend;
				if ( EF && EF.elementsHandler && EF.elementsHandler.runReadyTrigger ) {
					try {
						EF.elementsHandler.runReadyTrigger( window.jQuery ? window.jQuery( node ) : node );
					} catch ( e ) {}
				}

				if ( header.cfg.loop.updateUrl && window.history && window.history.replaceState ) {
					window.history.replaceState( window.history.state, '', url );
				}

				done( sync, node.querySelectorAll( '.e-loop-item, .elementor-post' ).length );
			} )
			.catch( function ( err ) {
				if ( err && err.name === 'AbortError' ) {
					return;
				}
				window.location.href = url;
			} );
	}

	document.addEventListener( 'tekto:sync', function ( e ) {
		var d = e.detail || {};
		if ( ! d.sync || 0 !== String( d.sync ).indexOf( 'loop-' ) || ! d.filters || ! d.filters.url ) {
			return;
		}
		var header = headerFor( d.sync );
		if ( ! header ) {
			return;
		}
		if ( editing() ) {
			done( d.sync, 0 ); // در ویرایشگر فقط ظاهر تب عوض می‌شود
			return;
		}
		load( header, d.filters.url, d.sync );
	} );

	window.tektoBlogHeader = { gridFor: gridFor };
}() );
