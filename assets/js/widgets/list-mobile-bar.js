/**
 * نوار فیلتر موبایل — پنل «فیلتر ها» با انتخاب‌های در انتظار:
 *
 *  - هر تغییر (سوییچ، «ثبت فیلتر» یک بخش، قیمت، حذف) فقط «در انتظار» است؛
 *    تعدادِ کالا با همین انتخاب‌ها پیش‌نمایش می‌شود («نمایش ۸۰ کالا»):
 *    همان صفحه با همین پارامترها گرفته می‌شود (کش loop.js) و عدد خودِ
 *    این ویجت از پاسخ خوانده می‌شود — دقیقاً همان چیزی که نمایش داده خواهد شد.
 *  - «نمایش N کالا»: پنل بسته و فهرست بی‌رفرش با همان نشانی بار می‌شود
 *    (پاسخ در کش است، پس فوری).
 *  - بستن بدون اعمال: همه‌چیز به وضعیت فعلی فهرست برمی‌گردد.
 *  - پنل هر بخش روی پنل اصلی؛ ✕، Esc، کشیدن به پایین یا زدن بیرون.
 *  - فرم‌های داخل پنل همان ویجت‌های فیلتر/قیمت‌اند (embedded) و خودشان
 *    ارسال نمی‌کنند.
 */
( function () {
	'use strict';

	var FA = '۰۱۲۳۴۵۶۷۸۹';
	var FILTER = /^(pf_|min_price$|max_price$|tk_pmin$|tk_pmax$|tk_pu$)/;
	var FLAGS = [ 'pf_stock', 'pf_sale', 'pf_featured' ];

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

	function digits( s, persian ) {
		return persian ? String( s ).replace( /\d/g, function ( d ) {
			return FA.charAt( +d );
		} ) : String( s );
	}

	function esc( s ) {
		return String( s ).replace( /[&<>"]/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
		} );
	}

	/** نشانی تمیز فهرست: صفحهٔ ۱ با این پارامترها */
	function listUrl( params ) {
		var u = new URL( window.location.href );
		u.pathname = u.pathname.replace( /\/page\/\d+\/?$/, '/' );
		var p = new URLSearchParams( params.toString() );
		[ 'paged', 'product-page' ].forEach( function ( k ) {
			p.delete( k );
		} );
		u.search = p.toString();
		u.hash = '';
		return u.toString();
	}

	function lockScroll( on ) {
		var html = document.documentElement;
		if ( on ) {
			if ( ! html.hasAttribute( 'data-tk-mb-lock' ) ) {
				html.setAttribute( 'data-tk-mb-lock', html.style.overflow || '' );
				html.style.overflow = 'hidden';
			}
		} else if ( html.hasAttribute( 'data-tk-mb-lock' ) ) {
			html.style.overflow = html.getAttribute( 'data-tk-mb-lock' );
			html.removeAttribute( 'data-tk-mb-lock' );
		}
	}

	function Bar( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-mb' ), {} );
		this.btn = root.querySelector( '.tk-mb__btn--filters' );
		this.main = root.querySelector( '.tk-mb__sheet--main' );
		this.stack = [];
		this.token = 0;
		this.staged = new URLSearchParams( window.location.search );
		root.classList.add( 'is-js' );
		if ( this.main ) {
			this.bind();
		}
		if ( root.classList.contains( 'tk-mb--fixed' ) && ! editing() ) {
			this.fixed();
		}
	}

	/**
	 * نوار ثابت پایین صفحه: انتهای صفحه به اندازهٔ نوار جا باز می‌شود تا
	 * چیزی زیرش پنهان نماند؛ در حالت هوشمند با اسکرول به پایین کنار می‌رود
	 * و با اسکرول به بالا (یا نزدیک انتهای صفحه) برمی‌گردد.
	 */
	Bar.prototype.fixed = function () {
		var root = this.root;
		var bar = root.querySelector( '.tk-mb__bar' );
		var html = document.documentElement;
		var pad = function () {
			var visible = window.getComputedStyle( root ).display !== 'none';
			var h = visible && bar ? bar.offsetHeight : 0;
			// نوار پایین هدر: فضای کامل (حتی اگر الان با اسکرول کنار رفته) تا صفحه نپرد
			if ( h && html.classList.contains( 'tk-hd-has-nav' ) ) {
				var navTop = parseFloat( html.style.getPropertyValue( '--tk-hd-nav-top' ) ) || 0;
				h = h - ( parseFloat( window.getComputedStyle( bar ).paddingBottom ) || 0 ) + 12 + navTop;
			}
			document.body.style.paddingBottom = h ? Math.ceil( h ) + 'px' : '';
		};
		pad();
		window.addEventListener( 'resize', pad );
		document.addEventListener( 'tekto:bottom-ui', pad );
		if ( ! root.classList.contains( 'tk-mb--smart' ) ) {
			return;
		}
		var last = window.pageYOffset;
		var ticking = false;
		window.addEventListener( 'scroll', function () {
			if ( ticking ) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame( function () {
				var y = window.pageYOffset;
				var end = y + window.innerHeight >= document.documentElement.scrollHeight - 40;
				if ( Math.abs( y - last ) > 6 ) {
					root.classList.toggle( 'is-hidden-bar', y > last && y > 120 && ! end && ! root.classList.contains( 'is-open' ) );
					last = y;
				}
				ticking = false;
			} );
		}, { passive: true } );
	};

	Bar.prototype.bind = function () {
		var self = this;
		var root = this.root;

		this.btn.addEventListener( 'click', function () {
			self.open();
		} );

		// فرم‌های داخل پنل خودشان ارسال نکنند (Enter در جستجوی گزینه‌ها و…)
		root.addEventListener( 'submit', function ( e ) {
			if ( e.target.closest( '.tk-mb__sheet' ) ) {
				e.preventDefault();
				e.stopPropagation();
			}
		}, true );

		root.addEventListener( 'click', function ( e ) {
			var t = e.target;
			if ( t.closest( '.tk-mb__close' ) ) {
				self.back();
			} else if ( t.closest( '.tk-mb__backdrop' ) ) {
				self.closeAll( false );
			} else if ( t.closest( '.tk-mb__row--group' ) ) {
				self.openSub( t.closest( '.tk-mb__row--group' ).getAttribute( 'data-sub' ) );
			} else if ( t.closest( '.tk-mb__commit' ) ) {
				self.commit( t.closest( '.tk-mb__sheet' ) );
			} else if ( t.closest( '.tk-mb__clear' ) ) {
				self.clear();
			} else if ( t.closest( '.tk-mb__show' ) ) {
				self.apply();
			}
		} );

		root.addEventListener( 'change', function ( e ) {
			var input = e.target.closest( '.tk-mb__toggle' );
			if ( ! input ) {
				return;
			}
			var row = input.closest( '.tk-lt__toggle' );
			row.classList.toggle( 'is-on', input.checked );
			row.classList.remove( 'is-anim' );
			void row.offsetWidth;
			row.classList.add( 'is-anim' );
			setTimeout( function () {
				row.classList.remove( 'is-anim' );
			}, 700 );
			self.setToggle( input );
			self.changed();
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && self.stack.length ) {
				e.preventDefault();
				self.back();
			}
		} );

		Array.prototype.forEach.call( root.querySelectorAll( '.tk-mb__sheet' ), function ( sheet ) {
			self.drag( sheet );
		} );
	};

	/* ---------- پنل‌ها ---------- */

	Bar.prototype.show = function ( sheet ) {
		var top = this.stack[ this.stack.length - 1 ];
		if ( top ) {
			top.classList.add( 'is-under' );
		}
		this.stack.push( sheet );
		void sheet.offsetWidth;
		sheet.classList.add( 'is-open' );
		this.root.classList.add( 'is-open' );
		lockScroll( true );
		try {
			sheet.focus( { preventScroll: true } );
		} catch ( e ) {}
	};

	Bar.prototype.hide = function () {
		var sheet = this.stack.pop();
		if ( ! sheet ) {
			return;
		}
		sheet.classList.remove( 'is-open' );
		sheet.style.removeProperty( '--tk-mb-drag' );
		var top = this.stack[ this.stack.length - 1 ];
		if ( top ) {
			top.classList.remove( 'is-under' );
			try {
				top.focus( { preventScroll: true } );
			} catch ( e ) {}
		} else {
			this.root.classList.remove( 'is-open' );
			lockScroll( false );
		}
	};

	Bar.prototype.open = function () {
		if ( this.stack.length ) {
			return;
		}
		this.staged = new URLSearchParams( window.location.search );
		this.reset();
		this.btn.setAttribute( 'aria-expanded', 'true' );
		this.show( this.main );
		this.refresh( false );
	};

	/** ✕ / Esc: پنل بخش → برگشت به پنل اصلی (بدون ثبت)؛ پنل اصلی → بستن بدون اعمال */
	Bar.prototype.back = function () {
		var top = this.stack[ this.stack.length - 1 ];
		if ( ! top ) {
			return;
		}
		if ( top === this.main ) {
			this.closeAll( false );
			return;
		}
		this.resetForm( top );
		this.hide();
	};

	Bar.prototype.closeAll = function () {
		while ( this.stack.length ) {
			this.hide();
		}
		this.btn.setAttribute( 'aria-expanded', 'false' );
		try {
			this.btn.focus( { preventScroll: true } );
		} catch ( e ) {}
	};

	Bar.prototype.openSub = function ( key ) {
		var sheet = this.root.querySelector( '.tk-mb__sheet--sub[data-sub="' + key + '"]' );
		if ( ! sheet ) {
			return;
		}
		this.resetForm( sheet );
		this.show( sheet );
		this.refreshClear();
	};

	/* ---------- وضعیت در انتظار ---------- */

	Bar.prototype.setToggle = function ( input ) {
		var p = input.getAttribute( 'data-param' );
		var v = input.value;
		if ( v === '1' ) {
			if ( input.checked ) {
				this.staged.set( p, '1' );
			} else {
				this.staged.delete( p );
			}
			return;
		}
		var ids = ( this.staged.get( p ) || '' ).split( /[,.\s]+/ ).filter( function ( x ) {
			return x && x !== v;
		} );
		if ( input.checked ) {
			ids.push( v );
		}
		if ( ids.length ) {
			this.staged.set( p, ids.join( ',' ) );
		} else {
			this.staged.delete( p );
		}
	};

	/** «ثبت فیلتر» پنل یک بخش: پارامترهای همان فرم در وضعیت در انتظار */
	Bar.prototype.commit = function ( sheet ) {
		var form = sheet.querySelector( 'form' );
		var api = form && ( form.tektoFilter || form.tektoPrice );
		if ( api && api.params ) {
			var params = api.params();
			var staged = this.staged;
			Object.keys( params ).forEach( function ( k ) {
				if ( params[ k ] === null || params[ k ] === undefined || params[ k ] === '' ) {
					staged.delete( k );
				} else {
					staged.set( k, params[ k ] );
				}
			} );
		}
		this.hide();
		this.changed();
	};

	Bar.prototype.clear = function () {
		var self = this;
		Array.from( this.staged.keys() ).forEach( function ( k ) {
			if ( FILTER.test( k ) ) {
				self.staged.delete( k );
			}
		} );
		this.reset();
		this.changed();
	};

	/** رابط همهٔ بخش‌ها ← وضعیت در انتظار */
	Bar.prototype.reset = function () {
		var self = this;
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-mb__toggle' ), function ( input ) {
			var p = input.getAttribute( 'data-param' );
			var cur = ( self.staged.get( p ) || '' ).split( /[,.\s]+/ );
			input.checked = input.value === '1' ? self.staged.get( p ) === '1' : cur.indexOf( input.value ) > -1;
			input.closest( '.tk-lt__toggle' ).classList.toggle( 'is-on', input.checked );
		} );
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-mb__sheet--sub' ), function ( sheet ) {
			self.resetForm( sheet );
		} );
	};

	Bar.prototype.resetForm = function ( sheet ) {
		var staged = this.staged;
		var form = sheet.querySelector( 'form' );
		if ( ! form ) {
			return;
		}
		if ( form.tektoFilter ) {
			Array.prototype.forEach.call( form.querySelectorAll( '.tk-pf__group' ), function ( g ) {
				var vals = ( staged.get( g.getAttribute( 'data-param' ) ) || '' ).split( /[,.\s]+/ );
				Array.prototype.forEach.call( g.querySelectorAll( '.tk-pf__input:not(.tk-pf__all)' ), function ( i ) {
					i.checked = vals.indexOf( i.value ) > -1;
				} );
			} );
			form.tektoFilter.sync();
		} else if ( form.tektoPrice ) {
			var pr = form.tektoPrice;
			var f = pr.cfg.factor || 1;
			var lo = staged.get( 'min_price' );
			var hi = staged.get( 'max_price' );
			pr.set( lo ? Math.max( pr.cfg.min, Math.min( pr.cfg.max, lo * f ) ) : pr.cfg.min, hi ? Math.max( pr.cfg.min, Math.min( pr.cfg.max, hi * f ) ) : pr.cfg.max, false, true );
		}
	};

	/** تعداد فیلترهای در انتظار: هر سوییچ ۱، هر گزینه ۱، قیمت ۱ */
	Bar.prototype.active = function () {
		var n = 0;
		var price = false;
		this.staged.forEach( function ( v, k ) {
			if ( k === 'min_price' || k === 'max_price' ) {
				price = true;
			} else if ( FLAGS.indexOf( k ) > -1 ) {
				n += v === '1' ? 1 : 0;
			} else if ( k.indexOf( 'pf_' ) === 0 ) {
				n += v.split( /[,.\s]+/ ).filter( Boolean ).length;
			}
		} );
		return n + ( price ? 1 : 0 );
	};

	Bar.prototype.changed = function () {
		this.refresh( true );
	};

	/** «(۲)»ها، نشان ردیف‌ها و عدد «نمایش N کالا» */
	Bar.prototype.refresh = function ( preview ) {
		var self = this;
		this.refreshClear();
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-mb__row--group' ), function ( row ) {
			var key = row.getAttribute( 'data-sub' );
			var n = key === 'price' ? ( self.staged.has( 'min_price' ) || self.staged.has( 'max_price' ) ? 1 : 0 ) : ( self.staged.get( 'pf_' + key ) || '' ).split( /[,.\s]+/ ).filter( Boolean ).length;
			var badge = row.querySelector( '.tk-mb__row-badge' );
			if ( badge ) {
				badge.hidden = ! n;
				badge.textContent = digits( n, self.cfg.persian );
			}
		} );
		if ( preview ) {
			this.preview();
		}
	};

	Bar.prototype.refreshClear = function () {
		var n = this.active();
		var self = this;
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-mb__n' ), function ( el ) {
			el.hidden = ! n;
			el.textContent = '(' + digits( n, self.cfg.persian ) + ')';
		} );
	};

	/** پیش‌نمایش تعداد: همان صفحه با همین انتخاب‌ها (کش loop.js) */
	Bar.prototype.preview = function () {
		var self = this;
		var url = listUrl( this.staged );
		var btn = this.root.querySelector( '.tk-mb__show' );
		var token = ++this.token;
		if ( url === listUrl( new URLSearchParams( window.location.search ) ) ) {
			this.count( this.root.getAttribute( 'data-count' ) );
			return;
		}
		if ( ! ( window.tektoLoop && window.tektoLoop.fetch && window.DOMParser ) ) {
			return;
		}
		clearTimeout( this.timer );
		btn.classList.add( 'is-loading' );
		this.timer = setTimeout( function () {
			window.tektoLoop.fetch( url ).then( function ( html ) {
				if ( token !== self.token ) {
					return;
				}
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var w = self.root.closest( '.elementor-element[data-id]' );
				var id = w && w.getAttribute( 'data-id' );
				var twin = id ? doc.querySelector( '.elementor-element[data-id="' + id + '"] .tk-mb' ) : doc.querySelector( '.tk-mb' );
				self.count( twin ? twin.getAttribute( 'data-count' ) : '' );
			} ).catch( function () {
				if ( token === self.token ) {
					self.count( '' );
				}
			} );
		}, 200 );
	};

	Bar.prototype.count = function ( raw ) {
		var btn = this.root.querySelector( '.tk-mb__show' );
		if ( ! btn ) {
			return;
		}
		btn.classList.remove( 'is-loading' );
		var n = raw === '' || raw === null || raw === undefined ? null : parseInt( raw, 10 );
		var parts = String( this.cfg.show || 'نمایش {count} کالا' ).split( '{count}' );
		if ( n === 0 ) {
			btn.textContent = this.cfg.none || '';
		} else {
			var num = n === null ? '' : ' <b class="tk-mb__count">' + digits( n.toLocaleString( 'en-US' ), this.cfg.persian ) + '</b> ';
			btn.innerHTML = esc( parts[ 0 ].trim() ) + ( num || ' ' ) + esc( ( parts[ 1 ] || '' ).trim() );
		}
		btn.classList.toggle( 'is-empty', n === 0 );
		btn.classList.remove( 'is-updated' );
		void btn.offsetWidth;
		btn.classList.add( 'is-updated' );
	};

	/** «نمایش N کالا»: بستن، بعد بارگذاری بی‌رفرش (پاسخ از کش) */
	Bar.prototype.apply = function () {
		var url = listUrl( this.staged );
		var same = url === listUrl( new URLSearchParams( window.location.search ) );
		var self = this;
		this.closeAll();
		if ( same || editing() ) {
			return;
		}
		var dur = parseFloat( window.getComputedStyle( this.root ).getPropertyValue( '--tk-mb-dur' ) ) || 380;
		setTimeout( function () {
			if ( ! ( window.tektoLoop && window.fetch ) ) {
				window.location.href = url;
				return;
			}
			window.tektoLoop.load( self.root, {
				query: self.cfg.query || 'archive',
				target: self.cfg.target,
				direction: 'after',
				url: url,
				history: 'push',
			} );
		}, dur * 0.8 );
	};

	/** کشیدن سربرگ پنل به پایین = بستن همان پنل */
	Bar.prototype.drag = function ( sheet ) {
		var self = this;
		var head = sheet.querySelector( '.tk-mb__head' );
		if ( ! head ) {
			return;
		}
		var y0 = 0;
		var t0 = 0;
		var dy = 0;
		head.addEventListener( 'pointerdown', function ( e ) {
			if ( e.target.closest( '.tk-mb__close' ) || self.stack[ self.stack.length - 1 ] !== sheet ) {
				return;
			}
			y0 = e.clientY;
			t0 = Date.now();
			dy = 0;
			sheet.classList.add( 'is-dragging' );
			try {
				head.setPointerCapture( e.pointerId );
			} catch ( err ) {}
		} );
		head.addEventListener( 'pointermove', function ( e ) {
			if ( sheet.classList.contains( 'is-dragging' ) ) {
				dy = Math.max( 0, e.clientY - y0 );
				sheet.style.setProperty( '--tk-mb-drag', dy + 'px' );
			}
		} );
		var end = function () {
			if ( ! sheet.classList.contains( 'is-dragging' ) ) {
				return;
			}
			sheet.classList.remove( 'is-dragging' );
			if ( dy > 90 || ( dy > 30 && dy / Math.max( 1, Date.now() - t0 ) > 0.5 ) ) {
				self.back();
			} else {
				sheet.style.removeProperty( '--tk-mb-drag' );
			}
		};
		head.addEventListener( 'pointerup', end );
		head.addEventListener( 'pointercancel', end );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-mb[data-tk-mb]' ) ? [ scope ] : scope.querySelectorAll( '.tk-mb[data-tk-mb]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoBar ) {
				el.tektoBar = new Bar( el );
			}
		} );
		// فرم‌ها و ترتیبِ داخل نوار (اسکریپت‌های خودشان)
		[ 'tektoProductFilter', 'tektoPriceFilter', 'tektoListSort' ].forEach( function ( k ) {
			if ( window[ k ] && window[ k ].init ) {
				Array.prototype.forEach.call( nodes, function ( el ) {
					window[ k ].init( el );
				} );
			}
		} );
	}

	document.addEventListener( 'tekto:swap', function ( e ) {
		var from = e.detail && e.detail.from;
		var to = e.detail && e.detail.to;
		var old = from && from.querySelector && from.querySelector( '.tk-mb' );
		if ( old ) {
			lockScroll( false );
			init( to );
		}
	} );

	window.tektoMobileBar = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-list-mobile-bar.default', function ( $scope ) {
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
