/**
 * فهرست مطالب — باز/بسته (پیش‌فرض هر دستگاه)، پرش نرم با فاصله برای سربرگ
 * چسبان، برجسته کردن بخش فعلی هنگام اسکرول، و ساختن فهرست از تیترهای صفحه
 * (وقتی محتوای مطلب تیتر نداشت یا منبع «همین صفحه» است).
 */
( function () {
	'use strict';

	var DEFAULT_SCOPE = '.tk-ct__body, .elementor-widget-theme-post-content, .entry-content, .wp-block-post-content, article';

	function json( text, fallback ) {
		try {
			return JSON.parse( text );
		} catch ( e ) {
			return fallback;
		}
	}

	function persian( text ) {
		return String( text ).replace( /\d/g, function ( d ) {
			return '۰۱۲۳۴۵۶۷۸۹'.charAt( +d );
		} );
	}

	/** همان نامک Enhancer::slug سرور */
	function slug( text ) {
		return String( text )
			.replace( /[۰-۹]/g, function ( d ) {
				return '۰۱۲۳۴۵۶۷۸۹'.indexOf( d );
			} )
			.toLowerCase()
			.replace( /[^\p{L}\p{N}‌]+/gu, '-' )
			.replace( /-+/g, '-' )
			.replace( /^-|-$/g, '' )
			.slice( 0, 60 ) || 'section';
	}

	function device() {
		var w = window.innerWidth;
		return w <= 767 ? 'mobile' : ( w <= 1024 ? 'tablet' : 'desktop' );
	}

	function Toc( el ) {
		this.el = el;
		this.cfg = json( el.getAttribute( 'data-tk-toc' ), {} );
		this.head = el.querySelector( 'button.tk-toc__head' );
		this.panel = el.querySelector( '.tk-toc__panel' );
		this.list = el.querySelector( '.tk-toc__list' );

		if ( this.cfg.scan ) {
			this.build();
		}

		this.links = Array.prototype.slice.call( el.querySelectorAll( '.tk-toc__link' ) );
		if ( this.links.length < ( this.cfg.min || 1 ) && ! this.editing() ) {
			el.classList.add( 'is-empty' );
			return;
		}

		this.initialState();
		this.bind();
		if ( this.cfg.spy ) {
			this.spy();
		}
	}

	Toc.prototype.editing = function () {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	};

	Toc.prototype.initialState = function () {
		if ( ! this.head ) {
			return;
		}
		var open = !! ( this.cfg.open || {} )[ device() ];
		this.set( open );
	};

	Toc.prototype.set = function ( open ) {
		this.el.classList.toggle( 'is-open', open );
		if ( this.head ) {
			this.head.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( this.panel ) {
			this.panel.hidden = ! open;
		}
	};

	/** تیترهای صفحه → فهرست (و شناسه برای تیترهای بی‌شناسه) */
	Toc.prototype.build = function () {
		var scope = null;
		try {
			scope = document.querySelector( this.cfg.selector || DEFAULT_SCOPE );
		} catch ( e ) {
			scope = null;
		}
		if ( ! scope ) {
			return;
		}
		var levels = ( this.cfg.levels || [ 2, 3 ] ).map( Number );
		var sel = levels.map( function ( l ) {
			return 'h' + l;
		} ).join( ',' );
		var used = {};
		var heads = Array.prototype.filter.call( scope.querySelectorAll( sel ), function ( h ) {
			return ! h.closest( '.tk-toc, .tk-sg' ) && h.textContent.trim();
		} );
		if ( ! heads.length ) {
			return;
		}
		var top = Math.min.apply( null, heads.map( function ( h ) {
			return +h.tagName.charAt( 1 );
		} ) );
		var cfg = this.cfg;
		var counters = [ 0, 0, 0 ];
		var root = this.list;
		var stack = [ root ];
		root.innerHTML = '';

		heads.forEach( function ( h, i ) {
			if ( ! h.id ) {
				var base = slug( h.textContent.trim() );
				var id = base;
				for ( var n = 2; used[ id ] || ( document.getElementById( id ) && document.getElementById( id ) !== h ); n++ ) {
					id = base + '-' + n;
				}
				h.id = id;
			}
			used[ h.id ] = true;

			var level = Math.max( 0, Math.min( 2, +h.tagName.charAt( 1 ) - top ) );
			level = Math.min( level, i === 0 ? 0 : stack.length );
			while ( stack.length - 1 > level ) {
				stack.pop();
			}
			if ( level > stack.length - 1 ) {
				var parentLi = stack[ stack.length - 1 ].lastElementChild;
				var sub = document.createElement( 'ol' );
				sub.className = 'tk-toc__sub';
				( parentLi || stack[ stack.length - 1 ] ).appendChild( sub );
				stack.push( sub );
			}

			counters[ level ]++;
			for ( var k = level + 1; k < 3; k++ ) {
				counters[ k ] = 0;
			}

			var li = document.createElement( 'li' );
			li.className = 'tk-toc__item tk-toc__item--l' + ( level + 1 );
			var a = document.createElement( 'a' );
			a.className = 'tk-toc__link';
			a.href = '#' + encodeURIComponent( h.id );
			a.setAttribute( 'data-target', h.id );
			if ( cfg.numbering !== 'none' && ( cfg.numbering === 'nested' || level === 0 ) ) {
				var num = cfg.numbering === 'nested' ? counters.slice( 0, level + 1 ).join( '.' ) : String( counters[ 0 ] );
				var span = document.createElement( 'span' );
				span.className = 'tk-toc__num';
				span.textContent = cfg.persian ? persian( num ) : num;
				var sep = document.createElement( 'span' );
				sep.className = 'tk-toc__sep';
				sep.textContent = '.';
				span.appendChild( sep );
				a.appendChild( span );
			}
			var text = document.createElement( 'span' );
			text.className = 'tk-toc__text';
			text.textContent = h.textContent.trim();
			a.appendChild( text );
			li.appendChild( a );
			stack[ stack.length - 1 ].appendChild( li );
		} );
	};

	Toc.prototype.target = function ( link ) {
		return document.getElementById( link.getAttribute( 'data-target' ) || decodeURIComponent( link.hash.slice( 1 ) ) );
	};

	Toc.prototype.bind = function () {
		var self = this;
		if ( this.head ) {
			this.head.addEventListener( 'click', function () {
				self.set( ! self.el.classList.contains( 'is-open' ) );
			} );
		}
		this.el.addEventListener( 'click', function ( e ) {
			var link = e.target.closest && e.target.closest( '.tk-toc__link' );
			if ( ! link ) {
				return;
			}
			var t = self.target( link );
			if ( ! t ) {
				return;
			}
			e.preventDefault();
			// تیتر داخل متنِ بسته‌شده («مشاهده بیشتر»)؟ اول باز شود، بعد جایش خوانده شود
			try {
				t.dispatchEvent( new window.CustomEvent( 'tekto:reveal', { bubbles: true } ) );
			} catch ( err ) {}
			var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			var top = t.getBoundingClientRect().top + window.pageYOffset - ( self.cfg.offset || 0 );
			window.scrollTo( { top: Math.max( 0, top ), behavior: reduce ? 'auto' : 'smooth' } );
			if ( self.cfg.hash && window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + encodeURIComponent( t.id ) );
			}
			self.activate( link );
			t.setAttribute( 'tabindex', '-1' );
			t.focus( { preventScroll: true } );
		} );
	};

	Toc.prototype.activate = function ( link ) {
		this.links.forEach( function ( l ) {
			l.classList.toggle( 'is-active', l === link );
			if ( l === link ) {
				l.setAttribute( 'aria-current', 'location' );
			} else {
				l.removeAttribute( 'aria-current' );
			}
		} );
	};

	/** بخش فعلی = آخرین تیتری که از خط بالای صفحه (با فاصله) گذشته */
	Toc.prototype.spy = function () {
		var self = this;
		var pairs = this.links.map( function ( l ) {
			return { link: l, el: self.target( l ) };
		} ).filter( function ( p ) {
			return p.el;
		} );
		if ( ! pairs.length ) {
			return;
		}
		var ticking = false;
		var update = function () {
			ticking = false;
			var line = ( self.cfg.offset || 0 ) + 24;
			var current = null;
			pairs.forEach( function ( p ) {
				if ( p.el.getBoundingClientRect().top - line <= 0 ) {
					current = p;
				}
			} );
			self.activate( ( current || pairs[ 0 ] ).link );
		};
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				( window.requestAnimationFrame || setTimeout )( update );
			}
		}, { passive: true } );
		update();
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-toc[data-tk-toc]' ), function ( el ) {
			if ( ! el.tektoToc ) {
				try {
					el.tektoToc = new Toc( el );
				} catch ( e ) {}
			}
		} );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-toc.default', function ( $scope ) {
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

	window.tektoToc = { slug: slug, init: init };
}() );
