/**
 * اتصال ویجت‌های تکتو به فهرست‌ها — Loop Grid المنتور و Listing Grid
 * جت‌انجین (فروشگاه، دسته‌ها، Query Builder) — بارگذاری بدون رفرش.
 *
 *  - سربرگ فیلتر بلاگ: section-header.js رویداد tekto:sync با شناسهٔ
 *    loop-{Query ID} و فیلتر {term, url} می‌فرستد.
 *  - صفحه‌بندی: کلیک روی لینک‌های nav.tk-pg[data-tk-loop]؛ query = کلید فهرست
 *    (Query ID لوپ گرید، archive یا jet-{شناسه}).
 *
 * هر دو نشانیِ تازه را می‌گیرند (سرور کوئری همان لوپ گرید را فیلتر و
 * صفحه‌بندی کرده)، لوپ گرید و همهٔ صفحه‌بندی‌های همان شناسه را از پاسخ
 * برمی‌دارند و جایگزین می‌کنند، اسکریپت‌های المنتور را رویشان اجرا می‌کنند و
 * نشانی صفحه را به‌روز می‌کنند. هر خطا = رفتن به همان نشانی (بدون
 * جاوااسکریپت هم همین کار انجام می‌شود).
 */
( function () {
	'use strict';

	var GRIDS = '.elementor-widget-loop-grid, .elementor-widget-posts, .elementor-widget-archive-posts, .elementor-widget-jet-listing-grid, .elementor-widget-wc-archive-products';
	var pending = {};

	function json( text, fallback ) {
		try {
			return JSON.parse( text );
		} catch ( e ) {
			return fallback;
		}
	}

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	/**
	 * لوپ گرید هدف: انتخابگر تنظیمات، وگرنه نزدیک‌ترین لوپ گرید در جهت داده‌شده
	 * (سربرگ: بعد از خودش؛ صفحه‌بندی: پیش از خودش).
	 */
	function gridFor( origin, target, direction ) {
		if ( target ) {
			var el = null;
			try {
				el = document.querySelector( target );
			} catch ( e ) {
				el = null;
			}
			if ( el && ! el.matches( GRIDS ) ) {
				el = el.closest( GRIDS ) || el.querySelector( GRIDS ) || el;
			}
			return el;
		}
		var all = Array.prototype.slice.call( document.querySelectorAll( GRIDS ) );
		var after = all.filter( function ( g ) {
			// eslint-disable-next-line no-bitwise
			return origin.compareDocumentPosition( g ) & Node.DOCUMENT_POSITION_FOLLOWING;
		} );
		var before = all.filter( function ( g ) {
			return after.indexOf( g ) === -1 && ! g.contains( origin );
		} );
		if ( direction === 'before' ) {
			return before[ before.length - 1 ] || after[ 0 ] || null;
		}
		return after[ 0 ] || before[ before.length - 1 ] || null;
	}

	function widgetOf( el ) {
		return el.closest( '.elementor-element[data-id]' );
	}

	function runElementor( node ) {
		var EF = window.elementorFrontend;
		if ( EF && EF.elementsHandler && EF.elementsHandler.runReadyTrigger ) {
			try {
				EF.elementsHandler.runReadyTrigger( window.jQuery ? window.jQuery( node ) : node );
			} catch ( e ) {}
		}
	}

	function swap( current, fresh ) {
		var node = document.importNode( fresh, true );
		current.replaceWith( node );
		runElementor( node );
		return node;
	}

	/**
	 * @param {Element} origin ویجتی که درخواست داده
	 * @param {Object}  o      {query, target, direction, url, sync, history: 'push'|'replace'|false, scroll, offset}
	 */
	function load( origin, o ) {
		var grid = gridFor( origin, o.target, o.direction );
		var gridId = grid && grid.getAttribute( 'data-id' );

		if ( ! grid || ! gridId || ! window.fetch || ! window.DOMParser ) {
			window.location.href = o.url;
			return;
		}

		if ( pending[ o.query ] && pending[ o.query ].abort ) {
			pending[ o.query ].abort();
		}
		var ctrl = window.AbortController ? new AbortController() : null;
		pending[ o.query ] = ctrl;
		grid.classList.add( 'tk-loop-loading' );
		grid.setAttribute( 'aria-busy', 'true' );

		fetch( o.url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { 'X-Requested-With': 'tekto-loop' } } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.text();
			} )
			.then( function ( html ) {
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var fresh = doc.querySelector( '.elementor-element[data-id="' + gridId + '"]' );
				if ( ! fresh ) {
					throw new Error( 'grid not found' );
				}

				var node = swap( grid, fresh );
				node.classList.add( 'tk-loop-loaded' );
				setTimeout( function () {
					node.classList.remove( 'tk-loop-loaded' );
				}, 400 );

				// همهٔ صفحه‌بندی‌های همین شناسه (تعداد صفحه با فیلتر عوض می‌شود)
				Array.prototype.forEach.call( document.querySelectorAll( '.tk-pg[data-tk-loop]' ), function ( nav ) {
					var cfg = json( nav.getAttribute( 'data-tk-loop' ), {} );
					var w = widgetOf( nav );
					var id = w && w.getAttribute( 'data-id' );
					if ( cfg.query !== o.query || ! id ) {
						return;
					}
					var next = doc.querySelector( '.elementor-element[data-id="' + id + '"]' );
					if ( next ) {
						swap( w, next );
					}
				} );

				if ( o.history && window.history ) {
					var state = { tkLoop: o.query, url: o.url };
					if ( o.history === 'push' && window.history.pushState ) {
						window.history.pushState( state, '', o.url );
					} else if ( window.history.replaceState ) {
						window.history.replaceState( state, '', o.url );
					}
				}

				if ( o.scroll ) {
					var top = node.getBoundingClientRect().top + window.pageYOffset - ( o.offset || 0 );
					if ( top < window.pageYOffset ) {
						window.scrollTo( { top: Math.max( 0, top ), behavior: window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
					}
				}

				document.dispatchEvent( new CustomEvent( 'tekto:sync-loaded', {
					detail: { sync: o.sync || 'loop-' + o.query, count: node.querySelectorAll( '.e-loop-item, .elementor-post, .jet-listing-grid__item, li.product' ).length },
				} ) );
			} )
			.catch( function ( err ) {
				if ( err && err.name === 'AbortError' ) {
					return;
				}
				window.location.href = o.url;
			} );
	}

	/* ---------- سربرگ فیلتر بلاگ ---------- */

	document.addEventListener( 'tekto:sync', function ( e ) {
		var d = e.detail || {};
		if ( ! d.sync || 0 !== String( d.sync ).indexOf( 'loop-' ) || ! d.filters || ! d.filters.url || ! d.source ) {
			return;
		}
		var cfg = json( d.source.getAttribute( 'data-tk-sh' ), {} );
		if ( ! cfg.loop ) {
			return;
		}
		if ( editing() ) {
			document.dispatchEvent( new CustomEvent( 'tekto:sync-loaded', { detail: { sync: d.sync, count: 0 } } ) );
			return;
		}
		load( d.source, {
			query: String( d.sync ).slice( 5 ),
			target: cfg.loop.target,
			direction: 'after',
			url: d.filters.url,
			sync: d.sync,
			history: cfg.loop.updateUrl ? 'replace' : false,
		} );
	} );

	/* ---------- صفحه‌بندی ---------- */

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest && e.target.closest( '.tk-pg[data-tk-loop] a.tk-pg__item' );
		if ( ! link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var nav = link.closest( '.tk-pg' );
		var cfg = json( nav.getAttribute( 'data-tk-loop' ), {} );
		if ( editing() ) {
			e.preventDefault();
			return;
		}
		if ( ! cfg.ajax ) {
			return;
		}
		e.preventDefault();
		load( nav, {
			query: cfg.query,
			target: cfg.target,
			direction: 'before',
			url: link.href,
			history: 'push',
			scroll: cfg.scroll,
			offset: cfg.offset,
		} );
	} );

	// دکمهٔ «بازگشت» مرورگر بعد از صفحه‌بندی بی‌رفرش
	window.addEventListener( 'popstate', function ( e ) {
		var s = e.state;
		if ( ! s || ! s.tkLoop ) {
			return;
		}
		var nav = document.querySelector( '.tk-pg[data-tk-loop]' );
		var origin = nav || document.querySelector( GRIDS );
		if ( ! origin ) {
			window.location.reload();
			return;
		}
		var cfg = nav ? json( nav.getAttribute( 'data-tk-loop' ), {} ) : {};
		load( origin, { query: s.tkLoop, target: cfg.target, direction: nav ? 'before' : 'after', url: window.location.href, history: false } );
	} );

	window.tektoLoop = { load: load, gridFor: gridFor };
}() );
