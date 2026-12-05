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
	// فهرست شناخته‌نشده (افزونه/نسخهٔ دیگر): ویجتی که یکی از این‌ها را دارد
	var CONTENT = '.jet-listing-grid, .elementor-loop-container, ul.products, .elementor-posts-container';
	var pending = {};

	function esc( v ) {
		return window.CSS && window.CSS.escape ? window.CSS.escape( v ) : String( v ).replace( /["\\]/g, '\\$&' );
	}

	/** چرا به بارگذاری کامل برگشت — در کنسول مرورگر برای عیب‌یابی */
	function fallback( url, reason ) {
		if ( window.console && window.console.warn ) {
			window.console.warn( '[Tekto] صفحه‌بندی بی‌رفرش انجام نشد، بارگذاری کامل: ' + reason );
		}
		window.location.href = url;
	}
	var cache = {}; // نشانی → Promise<string> (حداکثر ۸ صفحه)
	var cacheKeys = [];

	/** یک درخواست برای هر نشانی؛ پیش‌بارگذاری با هاور همین را پر می‌کند */
	function fetchPage( url, signal ) {
		if ( cache[ url ] ) {
			return cache[ url ];
		}
		var p = window.fetch( url, { credentials: 'same-origin', signal: signal, headers: { 'X-Requested-With': 'tekto-loop' } } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.text();
			} );
		cache[ url ] = p;
		cacheKeys.push( url );
		if ( cacheKeys.length > 8 ) {
			delete cache[ cacheKeys.shift() ];
		}
		p.catch( function () {
			delete cache[ url ];
		} );
		return p;
	}

	/**
	 * استایل‌ها و اسکریپت‌های صفحهٔ تازه که این صفحه ندارد (CSS ویجت‌هایی که
	 * المنتور فقط هنگام نیاز بار می‌کند، CSS قالب‌های جت‌انجین و…) — وگرنه
	 * کارت‌های صفحهٔ ۲ بی‌استایل می‌مانند.
	 */
	function adoptAssets( doc ) {
		// DOMParser بدون اسکریپت می‌خواند، پس محتوای <noscript> عنصر واقعی است؛
		// استایل‌های «بدون جاوااسکریپت» (مثل نمایش دکمهٔ اعمال) نباید بیایند
		var live = function ( el ) {
			return ! ( el.closest && el.closest( 'noscript' ) );
		};
		Array.prototype.forEach.call( doc.querySelectorAll( 'link[rel="stylesheet"][href]' ), function ( link ) {
			var href = link.getAttribute( 'href' );
			if ( live( link ) && ! document.querySelector( 'link[rel="stylesheet"][href="' + esc( href ) + '"]' ) ) {
				document.head.appendChild( document.importNode( link, true ) );
			}
		} );
		Array.prototype.forEach.call( doc.querySelectorAll( 'style[id]' ), function ( style ) {
			if ( style.id && live( style ) && ! document.getElementById( style.id ) ) {
				document.head.appendChild( document.importNode( style, true ) );
			}
		} );
	}

	/** اسکریپت‌های داخل بخش تازه (importNode اجرایشان نمی‌کند) */
	function runScripts( node ) {
		Array.prototype.forEach.call( node.querySelectorAll( 'script' ), function ( old ) {
			var type = old.getAttribute( 'type' );
			if ( type && ! /javascript|module/i.test( type ) ) {
				return; // JSON داده و قالب‌ها
			}
			var s = document.createElement( 'script' );
			Array.prototype.forEach.call( old.attributes, function ( a ) {
				s.setAttribute( a.name, a.value );
			} );
			s.textContent = old.textContent;
			old.replaceWith( s );
		} );
	}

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
				el = el.closest( GRIDS ) || el.querySelector( GRIDS ) || widgetOf( el ) || el;
			}
			return el;
		}
		var all = grids( document );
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

	/**
	 * فهرست‌های اصلی سند: ویجت‌های شناخته‌شده، وگرنه ویجتی که محتوای فهرست
	 * دارد. فهرستِ داخل کارت‌های یک فهرست دیگر (مثلاً Listing Grid برند داخل
	 * کارت محصول) حساب نمی‌شود — قبلاً همان آخرین فهرست صفحه انتخاب می‌شد.
	 */
	function grids( root ) {
		var list = Array.prototype.slice.call( root.querySelectorAll( GRIDS ) );
		if ( ! list.length ) {
			list = Array.prototype.map.call( root.querySelectorAll( CONTENT ), function ( c ) {
				return c.closest( '.elementor-element[data-id]' );
			} ).filter( function ( w, i, arr ) {
				return w && arr.indexOf( w ) === i;
			} );
		}
		return list.filter( function ( g ) {
			var up = g.parentElement;
			return ! ( up && ( up.closest( GRIDS ) || ( up.closest( CONTENT ) && list.indexOf( up.closest( '.elementor-element[data-id]' ) ) !== -1 ) ) );
		} );
	}

	/** ویجت سطح اول (نه ویجتِ داخل کارت یک فهرست) */
	function topWidgets( root ) {
		return Array.prototype.filter.call( root.querySelectorAll( '.elementor-widget[data-id]' ), function ( w ) {
			return ! ( w.parentElement && w.parentElement.closest( '.elementor-widget' ) );
		} );
	}

	function normalized( el ) {
		return el ? el.innerHTML.replace( /\s+/g, ' ' ).replace( / (?:nonce|data-nonce|data-wpnonce)="[^"]*"/g, '' ) : '';
	}

	/**
	 * فهرست ناشناخته (کلاس ویجتش را نمی‌شناسیم): ویجت سطح اولی که در صفحهٔ
	 * بعد محتوایش عوض شده — نزدیک‌ترینِ پیش از صفحه‌بندی، وگرنه پس از آن.
	 */
	function changedWidget( doc, origin, direction ) {
		var mine = widgetOf( origin );
		var list = topWidgets( document ).filter( function ( w ) {
			return w !== mine && ! w.contains( origin ) && ! w.querySelector( '.tk-pg' ) && w.querySelectorAll( 'a[href]' ).length > 1;
		} );
		var changed = list.filter( function ( w ) {
			var other = doc.querySelector( '.elementor-widget[data-id="' + esc( w.getAttribute( 'data-id' ) ) + '"]' );
			return other && normalized( other ) !== normalized( w );
		} );
		var before = changed.filter( function ( w ) {
			// eslint-disable-next-line no-bitwise
			return w.compareDocumentPosition( origin ) & Node.DOCUMENT_POSITION_FOLLOWING;
		} );

		var after = changed.filter( function ( w ) {
			return before.indexOf( w ) === -1;
		} );
		// صفحه‌بندی زیر فهرست است (پیش از خودش)؛ جستجو و فیلترها بالای/کنار آن (بعد از خودش)
		if ( direction === 'after' ) {
			return after[ 0 ] || before[ before.length - 1 ] || null;
		}
		return before[ before.length - 1 ] || after[ 0 ] || null;
	}

	/** برای عیب‌یابی: ویجت‌های نزدیک صفحه‌بندی و کلاسشان */
	function describe( origin ) {
		return topWidgets( document ).map( function ( w ) {
			return w.getAttribute( 'data-widget_type' ) || ( w.className.match( /elementor-widget-[\w-]+/ ) || [ '' ] )[ 0 ];
		} ).filter( Boolean ).join( '، ' );
	}

	/** همان فهرست در صفحهٔ تازه: با data-id، وگرنه با ترتیبش بین فهرست‌های اصلی */
	function freshFor( doc, grid ) {
		var id = grid.getAttribute( 'data-id' );
		var found = id ? doc.querySelectorAll( '.elementor-element[data-id="' + esc( id ) + '"]' ) : [];
		for ( var i = 0; i < found.length; i++ ) {
			if ( ! found[ i ].parentElement || ! found[ i ].parentElement.closest( GRIDS ) ) {
				return found[ i ];
			}
		}
		var mine = grids( document );
		var theirs = grids( doc );
		return theirs[ mine.indexOf( grid ) ] || null;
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

	/**
	 * باز/بسته بودن جعبه‌های فیلتر (و «بیشتر») را پیش از گذاشتن نسخهٔ تازه روی
	 * صفحه منتقل می‌کند. سرور همه را با حالت پیش‌فرض می‌سازد؛ اگر بعد از
	 * درج اصلاح شود، کاربر می‌بیند همه باز می‌شوند و بسته‌ها با انیمیشن بسته
	 * می‌شوند. این‌جا گره هنوز در صفحه نیست، پس هیچ چیز تکان نمی‌خورد.
	 */
	function keepGroups( current, node ) {
		var old = {};
		Array.prototype.forEach.call( current.querySelectorAll( '.tk-pf__group[data-key]' ), function ( g ) {
			old[ g.getAttribute( 'data-key' ) ] = g;
		} );
		Array.prototype.forEach.call( node.querySelectorAll( '.tk-pf__group[data-key]' ), function ( g ) {
			var og = old[ g.getAttribute( 'data-key' ) ];
			if ( ! og || g.classList.contains( 'is-static' ) ) {
				return;
			}
			var open = og.classList.contains( 'is-open' );
			g.classList.toggle( 'is-open', open );
			g.classList.toggle( 'is-more', og.classList.contains( 'is-more' ) );
			g.classList.remove( 'is-closed-mobile' );
			var head = g.querySelector( '.tk-pf__head[aria-expanded]' );
			if ( head ) {
				head.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
		} );
	}

	function swap( current, fresh ) {
		var node = document.importNode( fresh, true );
		keepGroups( current, node );
		current.replaceWith( node );
		runScripts( node );
		runElementor( node );
		// ویجت‌ها حالت خود را (باز/بسته، اسکرول، فوکوس) از نسخهٔ قبلی منتقل کنند
		document.dispatchEvent( new CustomEvent( 'tekto:swap', { detail: { from: current, to: node } } ) );
		return node;
	}

	/**
	 * @param {Element} origin ویجتی که درخواست داده
	 * @param {Object}  o      {query, target, direction, url, sync, history: 'push'|'replace'|false, scroll, offset}
	 */
	function load( origin, o ) {
		var grid = gridFor( origin, o.target, o.direction );

		if ( ! window.fetch || ! window.DOMParser ) {
			fallback( o.url, 'مرورگر قدیمی' );
			return;
		}
		if ( pending[ o.query ] && pending[ o.query ].abort ) {
			pending[ o.query ].abort();
		}
		var ctrl = window.AbortController ? new AbortController() : null;
		pending[ o.query ] = ctrl;
		var height = 0;
		function busy( el ) {
			el.classList.add( 'tk-loop-loading' );
			el.setAttribute( 'aria-busy', 'true' );
			height = el.offsetHeight;
		}
		if ( grid ) {
			busy( grid );
		}

		fetchPage( o.url, ctrl ? ctrl.signal : undefined )
			.then( function ( html ) {
				if ( ctrl && ctrl.signal.aborted ) {
					return;
				}
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				if ( ! grid ) {
					grid = changedWidget( doc, origin, o.direction );
					if ( ! grid ) {
						throw new Error( 'فهرست کنار صفحه‌بندی پیدا نشد. ویجت‌های صفحه: ' + describe( origin ) + ' — در Listing Grid یک CSS ID بدهید و در صفحه‌بندی «کدام فهرست» را #همان بگذارید.' );
					}
					busy( grid );
				}
				var fresh = freshFor( doc, grid );
				if ( ! fresh ) {
					throw new Error( 'همین فهرست در پاسخ صفحهٔ بعد پیدا نشد' );
				}

				// از اینجا جابه‌جایی انجام شده؛ خطای مراحل بعد نباید صفحه را دوباره بار کند
				var node = swap( grid, fresh );
				try {
					after( doc, node );
				} catch ( e ) {
					if ( window.console && window.console.warn ) {
						window.console.warn( '[Tekto] صفحه‌بندی: ', e );
					}
				}
			} )
			.catch( function ( err ) {
				if ( err && err.name === 'AbortError' ) {
					return;
				}
				if ( grid ) {
					grid.classList.remove( 'tk-loop-loading' );
				}
				fallback( o.url, err && err.message ? err.message : String( err ) );
			} );

		function after( doc, node ) {
			if ( o.history && window.history ) {
				var state = { tkLoop: o.query, url: o.url };
				if ( o.history === 'push' && window.history.pushState ) {
					window.history.pushState( state, '', o.url );
				} else if ( window.history.replaceState ) {
					window.history.replaceState( state, '', o.url );
				}
			}

			adoptAssets( doc );
			// ارتفاع قبلی تا تصویرها برسند؛ صفحه نمی‌پرد
			if ( height ) {
				node.style.minHeight = height + 'px';
				setTimeout( function () {
					node.style.minHeight = '';
				}, 600 );
			}
			node.classList.add( 'tk-loop-loaded' );
			setTimeout( function () {
				node.classList.remove( 'tk-loop-loaded' );
			}, 400 );
			if ( doc.title ) {
				document.title = doc.title;
			}

			// همهٔ صفحه‌بندی‌های همین شناسه (تعداد صفحه با فیلتر عوض می‌شود)
			Array.prototype.forEach.call( document.querySelectorAll( '.tk-pg[data-tk-loop]' ), function ( nav ) {
				var cfg = json( nav.getAttribute( 'data-tk-loop' ), {} );
				var w = widgetOf( nav );
				var id = w && w.getAttribute( 'data-id' );
				if ( cfg.query !== o.query || ! id ) {
					return;
				}
				var next = doc.querySelector( '.elementor-element[data-id="' + esc( id ) + '"]' );
				if ( next ) {
					swap( w, next );
				}
			} );

			if ( o.scroll ) {
				var top = node.getBoundingClientRect().top + window.pageYOffset - ( o.offset || 0 );
				if ( top < window.pageYOffset ) {
					window.scrollTo( { top: Math.max( 0, top ), behavior: window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
				}
			}

			// صفحه‌بندی: صفحه‌خوان و کیبورد از ابتدای فهرست تازه ادامه دهند
			// (فیلتر و جستجو فوکوس را روی خودشان نگه می‌دارند)
			if ( o.focus ) {
				if ( ! node.hasAttribute( 'tabindex' ) ) {
					node.setAttribute( 'tabindex', '-1' );
				}
				try {
					node.focus( { preventScroll: true } );
				} catch ( e ) {}
			}

			// ویجت‌های دیگرِ همین فهرست (جستجو، تعداد، مرتب‌سازی، فیلترها…):
			// از پاسخ تازه؛ جز ویجتی که درخواست داده یا کاربر داخلش است
			// (فوکوس و جای مکان‌نما در جستجو از دست نرود) — آن‌ها فقط وضعیتشان.
			var mine = widgetOf( origin );
			Array.prototype.forEach.call( document.querySelectorAll( '[data-tk-sync]' ), function ( el ) {
				if ( el.getAttribute( 'data-tk-sync' ) !== o.query ) {
					return;
				}
				var w = widgetOf( el );
				var id = w && w.getAttribute( 'data-id' );
				var next = id ? doc.querySelector( '.elementor-element[data-id="' + esc( id ) + '"]' ) : null;
				if ( ! next ) {
					return;
				}
				// data-tk-sync-replace: خودش هم عوض شود (مثلاً فیلتری که گزینه‌هایش به انتخاب بستگی دارد)
				if ( ( w === mine || w.contains( document.activeElement ) ) && ! el.hasAttribute( 'data-tk-sync-replace' ) ) {
					Array.prototype.forEach.call( w.querySelectorAll( '[role="status"]' ), function ( status, i ) {
						var fresh = next.querySelectorAll( '[role="status"]' )[ i ];
						if ( fresh ) {
							status.textContent = fresh.textContent;
							status.className = fresh.className;
						}
					} );
					return;
				}
				// ویجت می‌تواند خودش به‌روز شود و جایگزین نشود (مثلاً سوییچی که
				// انیمیشنش هنوز در جریان است و فقط تعدادش باید عوض شود)
				if ( ! document.dispatchEvent( new CustomEvent( 'tekto:beforeswap', { cancelable: true, detail: { from: w, to: next } } ) ) ) {
					return;
				}
				swap( w, next );
			} );

			document.dispatchEvent( new CustomEvent( 'tekto:sync-loaded', {
				detail: { sync: o.sync || 'loop-' + o.query, count: node.querySelectorAll( '.e-loop-item, .elementor-post, .jet-listing-grid__item, li.product' ).length },
			} ) );
		}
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

	// مرحلهٔ capture روی window: پیش از اسکریپت‌هایی که همهٔ لینک‌ها را
	// می‌گیرند (Page Transitions المنتور، instant.page و…) و با بارگذاری کامل
	// می‌روند؛ وقتی ما کلیک را گرفتیم، به آن‌ها نمی‌رسد.
	window.addEventListener( 'click', function ( e ) {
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
		e.stopPropagation();
		load( nav, {
			query: cfg.query,
			target: cfg.target,
			direction: 'before',
			url: link.href,
			history: 'push',
			scroll: cfg.scroll,
			offset: cfg.offset,
			focus: true,
		} );
	}, true );

	// پیش‌بارگذاری صفحهٔ بعد با هاور/فوکوس (کلیک تقریباً فوری)
	function prefetch( e ) {
		var link = e.target.closest && e.target.closest( '.tk-pg[data-tk-loop] a.tk-pg__item' );
		if ( ! link || editing() || link.dataset.tkPrefetched ) {
			return;
		}
		var cfg = json( link.closest( '.tk-pg' ).getAttribute( 'data-tk-loop' ), {} );
		if ( cfg.ajax ) {
			link.dataset.tkPrefetched = '1';
			fetchPage( link.href ).catch( function () {} );
		}
	}
	document.addEventListener( 'pointerover', prefetch, { passive: true } );
	document.addEventListener( 'focusin', prefetch );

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

	/**
	 * نشانی تازهٔ همین فهرست: صفحه به ۱ برمی‌گردد (/page/N/ و paged حذف)،
	 * پارامترهای داده‌شده تنظیم/حذف (null) و بقیهٔ فیلترهای نشانی می‌مانند.
	 */
	function listUrl( params, from ) {
		var u = new URL( from || window.location.href );
		u.pathname = u.pathname.replace( /\/page\/\d+\/?$/, '/' );
		[ 'paged', 'product-page' ].forEach( function ( k ) {
			u.searchParams.delete( k );
		} );
		Object.keys( params || {} ).forEach( function ( k ) {
			var v = params[ k ];
			if ( v === null || v === '' || v === undefined ) {
				u.searchParams.delete( k );
			} else {
				u.searchParams.set( k, v );
			}
		} );
		u.hash = '';
		return u.toString();
	}

	window.tektoLoop = { load: load, gridFor: gridFor, url: listUrl, fetch: fetchPage };
}() );
